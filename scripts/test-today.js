const assert = require('node:assert/strict');
const fs = require('node:fs');
const rules = require('../assets/js/treatment-rules');
const approved = require('../assets/data/today_treatments.json').treatments[0];
assert.equal(rules.treatment(approved), true);
for (const field of ['status', 'regulator', 'country', 'lastVerified', 'sourceUrl']) {
  const incomplete = { ...approved }; delete incomplete[field];
  assert.equal(rules.treatment(incomplete), false, `Missing ${field} must stay draft`);
}
assert.equal(rules.treatment({...approved, published:false}), false);
assert.equal(rules.treatment({...approved, sourceUrl:'javascript:alert(1)'}), false);
assert.equal(rules.treatment({...approved, lastVerified:'2026-02-30'}), false);
assert.equal(rules.treatment({...approved, lastVerified:'2099-01-01'}), false);
const awaiting = {...approved, status:'Awaiting / Filed'};
assert.equal(rules.treatment(awaiting), false, 'Filing evidence required');
assert.equal(rules.treatment({...awaiting, filingDate:'2026-12-01', clientConfirmedFiling:true}), true);
assert.equal(rules.treatment({...awaiting, filingDate:'2026-12-01'}), false);
const trial = {name:'Test fixture only', phase:'Phase 2', gene:'Gene-agnostic', visionStage:'Verified stage', ageRange:'18–65', recruitmentStatus:'Recruiting', nctId:'NCT12345678', lastVerified:'2026-12-22', position:1, published:true};
assert.equal(rules.trial(trial), true);
for (const field of ['name','phase','gene','visionStage','ageRange','recruitmentStatus','nctId','lastVerified']) {
 const incomplete={...trial}; delete incomplete[field]; assert.equal(rules.trial(incomplete), false, `${field} required`);
}
assert.equal(rules.trial({...trial,nctId:'NCT<script>'}),false);
assert.equal(rules.trial({...trial,recruitmentStatus:'Approved'}),false);
assert.equal(rules.curated([trial,trial]).length,1);
const list = Array.from({length:12},(_,i)=>({...trial,nctId:'NCT'+String(i).padStart(8,'0'),position:i%10+1})).reverse();
const sorted=rules.curated(list);assert.equal(sorted.length,10);assert.ok(sorted.every((t,i)=>i===0||sorted[i-1].position<=t.position));
const expected=['Treatments','Search','Learn','Top Picks','Profile'];
for (const file of ['index.html','treatments/index.html','eligibility/index.html','discover/trials/index.html','learn/index.html']) {
 const html=fs.readFileSync(file,'utf8');
 for(const cls of ['primary-nav','bottom-nav']) {
  const nav=html.match(new RegExp(`<nav class="${cls}"[\\s\\S]*?</nav>`))[0];
  assert.deepEqual([...nav.matchAll(/<span>(.*?)<\/span>/g)].map(m=>m[1]),expected,`${file}: ${cls}`);
 }
 assert.ok(!html.includes('App Overview'));
}
const api = require('../api/today');
async function run() {
 delete process.env.SANITY_PROJECT_ID;
 const response = {setHeader(){},status(n){this.code=n;return this;},json(body){this.body=body;return this;}};
 await api({method:'GET'},response);assert.equal(response.code,200);assert.equal(response.body.treatments.length,1);assert.deepEqual(response.body.trials,[]);
 await api({method:'POST'},response);assert.equal(response.code,405);
 console.log('Passed: treatment publication gates, filing evidence, trial field validation, curated ordering/cap/deduplication, navigation consistency, API fallback and method checks.');
}
run().catch(e=>{console.error(e);process.exitCode=1;});
