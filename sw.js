/* Public app shell and explicitly saved pages. Never cache eligibility answers or private APIs. */
const CACHE = 'rpbbl-v35';
const SAVED = 'rpbl-saved-pages-v1';
const INDEX = '/_offline/saved-index';
const SHELL = ['/assets/css/review.css', '/assets/js/video-links.js', '/assets/js/treatment-home.js', '/assets/js/guided-search.js', '/', '/saved/', '/offline.html', '/eligibility/', '/learn/genetic-testing/', '/about/transparency/', '/manifest.json', '/assets/css/styles.css', '/assets/css/treatments.css', '/assets/css/mobile-access.css', '/assets/js/app.js', '/assets/js/touch-reader.js', '/assets/js/source-policy.js', '/assets/js/offline-pages.js', '/assets/js/treatment-rules.js', '/assets/js/treatment-content.js', '/assets/js/eligibility-rules.js', '/assets/js/eligibility.js', '/assets/js/treatments.js', '/assets/img/logo.png', '/assets/img/icon-192.png'];
const EDITORIAL = ['/assets/data/today_treatments.json', '/assets/data/curated_trials.json', '/assets/data/treatments_catalog.json'];
const PUBLIC_DATA = ['/assets/data/videos.json', '/assets/data/learning_catalog.json', '/assets/data/trials.json', '/assets/data/trial_details.json', '/assets/data/trial_sites.json', '/assets/data/directory.json', '/assets/data/filters.json', '/assets/data/resources.json', '/assets/data/stats.json', '/assets/data/top_picks.json', '/assets/data/daily_living_tools.json'];
self.addEventListener('install', e => {
  e.waitUntil(caches.open(CACHE).then(cache => Promise.all(SHELL.map(async path => {try {const response = await fetch(path, {cache:'reload'});if(response.ok)await cache.put(path,response);}catch(_){}}))));self.skipWaiting();
});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith('rpbbl-')&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim()));});
async function records(){const response=await (await caches.open(SAVED)).match(INDEX);return response?response.json():[];}
async function putRecords(pages){await (await caches.open(SAVED)).put(INDEX,new Response(JSON.stringify(pages),{headers:{'Content-Type':'application/json'}}));}
function publicUrl(value){const u=new URL(value,self.location.origin);if(u.origin!==self.location.origin||/^\/(admin|api|config|database|scripts|sanity)(\/|$)/.test(u.pathname)||/\.php$/.test(u.pathname))throw new Error('Only public website pages can be saved.');u.hash='';if(u.pathname.startsWith('/eligibility'))u.search='';return u;}
async function snapshot(response){const headers=new Headers(response.headers);headers.set('X-RPBL-Offline-Saved',new Date().toISOString());return new Response(await response.clone().arrayBuffer(),{status:response.status,headers:headers});}
async function savePage(value,title){
  const u=publicUrl(value), response=await fetch(u.href,{cache:'reload'});
  if(!response.ok||!(response.headers.get('Content-Type')||'').includes('text/html'))throw new Error('Reconnect to save this page.');
  const cache=await caches.open(SAVED);const html=await response.clone().text();
  const assets=Array.from(html.matchAll(/(?:src|href)=["']([^"']+\.(?:js|css)(?:\?[^"']*)?)["']/g)).map(m=>new URL(m[1],u.href)).filter(a=>a.origin===self.location.origin);
  const datasets=[];
  if(u.pathname==='/'||u.pathname.startsWith('/treatments')||u.pathname.startsWith('/discover/trials')||u.pathname.startsWith('/eligibility')){
    const api=await fetch('/api/today',{cache:'no-store'}).catch(()=>null);
    if(api&&api.ok&&(api.headers.get('Content-Type')||'').includes('application/json'))await cache.put('/api/today',await snapshot(api));
    else if(!api||api.status===404||(api.ok&&!(api.headers.get('Content-Type')||'').includes('application/json')))datasets.push('/assets/data/today_treatments.json','/assets/data/curated_trials.json');
    else throw new Error('Verified treatment information is unavailable. Try saving again later.');
    datasets.push('/assets/data/treatments_catalog.json');
  }
  if(u.pathname.startsWith('/learn'))datasets.push('/assets/data/videos.json','/assets/data/learning_catalog.json');
  if(u.pathname.startsWith('/discover/trials'))datasets.push('/assets/data/trials.json','/assets/data/trial_details.json','/assets/data/trial_sites.json');
  else if(u.pathname.startsWith('/discover'))datasets.push('/assets/data/directory.json','/assets/data/resources.json','/assets/data/filters.json');
  if(u.pathname.startsWith('/top-picks'))datasets.push('/assets/data/top_picks.json');
  if(u.pathname.startsWith('/tools'))datasets.push('/assets/data/daily_living_tools.json');
  await Promise.all(assets.map(async a=>{const res=await fetch(a.href,{cache:'reload'});if(!res.ok)throw new Error('A reading asset could not be saved. Reconnect and retry.');await cache.put(a.pathname,res);}));
  await Promise.all(datasets.map(async path=>{const res=await fetch(path,{cache:'no-store'});if(!res.ok)throw new Error('Page information could not be saved. Reconnect and retry.');await cache.put(path,await snapshot(res));}));
  await cache.put(u.href,await snapshot(response));const pages=(await records()).filter(p=>p.url!==u.pathname+u.search);pages.push({url:u.pathname+u.search,title:String(title||u.pathname).slice(0,200),savedAt:new Date().toISOString()});await putRecords(pages);
}
self.addEventListener('message',e=>{if(!e.data||!e.ports[0])return;const port=e.ports[0];e.waitUntil((async()=>{
  try{
    if(e.data.type==='SAVE_PAGE'){await savePage(e.data.url,e.data.title);port.postMessage({ok:true});}
    else if(e.data.type==='LIST_PAGES')port.postMessage({pages:await records()});
    else if(e.data.type==='REMOVE_PAGE'){const u=publicUrl(e.data.url);const pages=(await records()).filter(p=>p.url!==u.pathname+u.search);await (await caches.open(SAVED)).delete(u.href);if(!pages.length)await caches.delete(SAVED);else await putRecords(pages);port.postMessage({ok:true});}
    else port.postMessage({error:'Unknown action.'});
  }catch(error){port.postMessage({error:error.message||'Could not save page.'});}
})());});
self.addEventListener('fetch',e=>{
  const req=e.request,u=new URL(req.url);if(req.method!=='GET'||u.origin!==self.location.origin)return;
  if(u.pathname.startsWith('/admin/')||u.pathname.startsWith('/config/')||u.pathname.startsWith('/api/')&&u.pathname!=='/api/today')return;
  if(req.mode==='navigate'){
    e.respondWith((async()=>{
      try {const res=await fetch(req);if(res.ok&&SHELL.includes(u.pathname))await (await caches.open(CACHE)).put(u.pathname,res.clone());return res;}
      catch(_){const saved=await (await caches.open(SAVED)).match(req);if(saved)return saved;return await (await caches.open(CACHE)).match(u.pathname)||await caches.match('/offline.html');}
    })());return;
  }
  if(u.pathname==='/api/today'||EDITORIAL.includes(u.pathname)||PUBLIC_DATA.includes(u.pathname)){
    e.respondWith((async()=>{try{return await fetch(req,{cache:'no-store'});}catch(_){const saved=await (await caches.open(SAVED)).match(u.pathname);if(saved)return saved;return new Response(JSON.stringify({error:'offline_not_saved'}),{status:503,headers:{'Content-Type':'application/json','X-RPBL-Offline':'true'}});}})());return;
  }
  if(u.pathname.startsWith('/assets/')||u.pathname==='/manifest.json'){
    e.respondWith((async()=>{const cache=await caches.open(CACHE),saved=await caches.open(SAVED);const existing=await cache.match(u.pathname)||await saved.match(u.pathname);if(existing)return existing;const res=await fetch(req);if(res.ok)await cache.put(u.pathname,res.clone());return res;})());
  }
});
