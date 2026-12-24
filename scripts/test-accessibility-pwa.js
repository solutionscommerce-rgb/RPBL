const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const signpost = require('../assets/js/eligibility-rules').signpost;
const sources = require('../assets/js/source-policy');
const approved = require('../assets/data/today_treatments.json').treatments[0];
const clinical = {...approved,name:'Synthetic clinical fixture',gene:'Gene-agnostic',status:'Clinical'};
assert.equal(signpost({testing:'No',gene:'RPE65'},[approved]).route,'genetic-testing');
assert.equal(signpost({testing:'Don’t know'},[approved]).route,'genetic-testing');
assert.deepEqual(signpost({testing:'Yes',gene:'RPE65'},[approved,clinical]).cards,[approved]);
assert.deepEqual(signpost({testing:'Yes',gene:'RPE65'},[{...approved,published:false},clinical]).cards,[]);
for(const gene of ['Other gene','Don’t know / No gene found','USH2A'])assert.deepEqual(signpost({testing:'Yes',gene},[approved,clinical]).cards,[clinical]);
assert.deepEqual(signpost({testing:'Yes',gene:'USH2A',age:'Under 18',vision:'Very low vision'},[clinical]),signpost({testing:'Yes',gene:'USH2A',age:'65 or older',vision:'Night blindness only'},[clinical]),'Age and vision stage must not decide medical eligibility');
assert.equal(sources.clean('https://bit.ly/anything'),'');
assert.equal(sources.clean('https://www.amzn.to/a'),'');
assert.equal(sources.clean('https://user:secret@example.com/'),'');
assert.equal(sources.clean('http://example.com/'),'');
assert.equal(sources.clean('https://clinicaltrials.gov/study/NCT12345678?utm_source=x&fbclid=track&ref=affiliate'),'https://clinicaltrials.gov/study/NCT12345678');
assert.equal(sources.clean('https://play.google.com/store/apps/details?id=app.test&tag=affiliate'),'https://play.google.com/store/apps/details?id=app.test');
assert.equal(sources.label('https://clinicaltrials.gov/study/NCT12345678'),'Trial Registry');
assert.equal(sources.label('https://www.fda.gov/example'),'Regulator');
assert.equal(sources.label('https://www.fightingblindness.org/'),'Official Source');
assert.equal(sources.label('https://fda.gov.evil.example/'),'Official Source');
const root=path.resolve(__dirname,'..');
const eligibilityHtml=fs.readFileSync(path.join(root,'eligibility/index.html'),'utf8');
assert.ok(eligibilityHtml.includes('onsubmit="return false"'),'Native form fallback must not submit health answers');
assert.ok(!eligibilityHtml.includes('type="email"'));
// Test the service worker lifecycle against a static host, including genuine offline fetch rejection.
const handlers={}, stores=new Map(), origin='https://rpbl.test';
let offline=false, failTreatment=false;
const key=input=>new URL(typeof input==='string'?input:input.url,origin).href;
function cache(name){if(!stores.has(name))stores.set(name,new Map());const entries=stores.get(name);return {
  async put(k,v){entries.set(key(k),v.clone());},async match(k){return entries.get(key(k))?.clone();},async delete(k){return entries.delete(key(k));}
};}
const caches={async open(name){return cache(name);},async keys(){return [...stores.keys()];},async delete(name){return stores.delete(name);},async match(k){for(const name of stores.keys()){const response=await cache(name).match(k);if(response)return response;}}};
async function fetchMock(input){
 if(offline)throw new TypeError('Offline');const u=new URL(typeof input==='string'?input:input.url,origin);
 if(u.pathname==='/api/today')return new Response('{}',{status:failTreatment?503:404,headers:{'Content-Type':'application/json'}});
 let local=path.join(root,decodeURIComponent(u.pathname));if(fs.existsSync(local)&&fs.statSync(local).isDirectory())local=path.join(local,'index.html');
 if(!fs.existsSync(local))return new Response('Not found',{status:404});
 const ext=path.extname(local),type=ext==='.html'?'text/html':ext==='.json'?'application/json':ext==='.js'?'text/javascript':'text/plain';
 return new Response(fs.readFileSync(local),{headers:{'Content-Type':type}});
}
const context={URL,Response,Headers,Request,console,Date,Promise,Array,JSON,Error,Set,caches,fetch:fetchMock,self:{location:{origin},addEventListener(type,fn){handlers[type]=fn;},skipWaiting(){},clients:{async claim(){}}}};
vm.runInNewContext(fs.readFileSync(path.join(root,'sw.js'),'utf8'),context);
async function lifecycle(type){let work;handlers[type]({waitUntil(p){work=p;}});await work;}
async function message(data){let work,result;handlers.message({data,ports:[{postMessage(value){result=value;}}],waitUntil(p){work=p;}});await work;return result;}
async function get(url,navigate=false){let result;handlers.fetch({request:{url:new URL(url,origin).href,method:'GET',mode:navigate?'navigate':'cors'},respondWith(p){result=p;}});return result&&await result;}
async function main(){
 await lifecycle('install');await lifecycle('activate');
 assert.equal((await message({type:'SAVE_PAGE',url:origin+'/',title:'Today'})).ok,true);
 assert.equal((await message({type:'SAVE_PAGE',url:origin+'/eligibility/?gene=RPE65',title:'Eligibility'})).ok,true);
 const list=(await message({type:'LIST_PAGES'})).pages;assert.equal(list.length,2);assert.equal(list[1].url,'/eligibility/','Eligibility query must never persist');
 assert.ok((await message({type:'SAVE_PAGE',url:origin+'/admin/',title:'private'})).error);
 assert.ok((await message({type:'SAVE_PAGE',url:'https://external.test/',title:'external'})).error);
 offline=true;
 assert.ok((await (await get('/',true)).text()).includes('Treatment — What can I do today?'));
 const blank=await (await get('/eligibility/',true)).text();assert.ok(!blank.includes('checked='));assert.ok(blank.includes('id="eligibility-result" aria-labelledby="result-heading" hidden'));
 const snapshot=await get('/assets/data/today_treatments.json');assert.equal(snapshot.ok,true);assert.ok(snapshot.headers.get('X-RPBL-Offline-Saved'));assert.equal((await snapshot.json()).treatments[0].name,approved.name);
 const api=await get('/api/today');assert.equal(api.status,503);assert.equal(api.headers.get('X-RPBL-Offline'),'true');
 assert.ok((await (await get('/not-saved/',true)).text()).includes('This page is not saved offline'));
 assert.equal(await get('/api/auth'),undefined,'Private APIs must never be served from cache');
 // The shared frontend loader must use saved static snapshots offline, but fail closed on a real API 503.
 const frontend={window:{},navigator:{onLine:true},URL,console,fetch:async url=>get(url)};
 vm.runInNewContext(fs.readFileSync(path.join(root,'assets/js/treatment-content.js'),'utf8'),frontend);
 const data=await frontend.window.TreatmentContent.load();assert.ok(data.offlineSavedAt);assert.equal(data.treatments[0].name,approved.name);
 offline=false;failTreatment=true;
 await assert.rejects(frontend.window.TreatmentContent.load(),/Content unavailable/);
 assert.equal((await message({type:'SAVE_PAGE',url:origin+'/treatments/',title:'Treatments'})).ok,undefined,'Failed content must not be saved');
 assert.equal((await message({type:'REMOVE_PAGE',url:'/'})).ok,true);assert.equal((await message({type:'LIST_PAGES'})).pages.length,1);
 console.log('Passed: educational signpost branches, age/stage neutrality, source sanitization and labels, saved-page lifecycle, offline content dates, blank questionnaire, private API exclusion, and failure handling.');
}
main().catch(e=>{console.error(e);process.exitCode=1;});
