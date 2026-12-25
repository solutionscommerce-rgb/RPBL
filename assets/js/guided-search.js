(function(){
'use strict';
const form=document.getElementById('guided-search');if(!form)return;
const e=s=>String(s||'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fields=Object.fromEntries(['region','country','city','help'].map(k=>[k,document.getElementById('guided-'+k)]));
const country=r=>r.country_normalized||r.country||'';
let data=[],submitted=false,page=1,active={};
function options(el,values,label,selected){el.innerHTML='<option value="">'+label+'</option>'+[...new Set(values.filter(Boolean))].sort((a,b)=>a.localeCompare(b)).map(v=>'<option value="'+e(v)+'">'+e(v)+'</option>').join('');el.value=[...el.options].some(o=>o.value===selected)?selected:'';}
function countries(){options(fields.country,data.filter(r=>!fields.region.value||r.region===fields.region.value).map(country),'All countries',fields.country.value);cities();}
function cities(){options(fields.city,data.filter(r=>(!fields.region.value||r.region===fields.region.value)&&country(r)===fields.country.value).map(r=>r.city),'All cities',fields.city.value);fields.city.disabled=!fields.country.value;}
fields.region.addEventListener('change',countries);fields.country.addEventListener('change',()=>{fields.city.value='';cities();});
// Conservative service evidence: do not promote generic advocacy into clinical care.
function matches(r,help){
 const service=String(r.services||'').toLowerCase();
 const group=String(r.provider_group||'').toLowerCase();
 const clinical=/clinical|medical specialist/.test(group)||/clinic|hospital|ophthalm/i.test(r.source_category||'');
 const evidence=[r.rp_relevance,r.services,r.evidence_notes].join(' ').toLowerCase();
 if(help==='specialist')return clinical&&!!(r.verification_source||r.primary_source_url)&&!/rp.*unverified|expertise.*unconfirmed|not.*confirmed/i.test(r.rp_relevance||'')&&/retinitis pigmentosa|inherited retinal|\bird\b|ocular genetics|rpe65/.test(evidence);
 if(help==='genetics')return /genetic testing|genetic test|genomic testing|genetic counselling|genetic counseling/.test(service)&&!/testing.*not (available|offered)/.test(service);
 if(help==='community')return /patient org/.test(group)||/peer support|support group|community support/.test(service);
 if(help==='daily')return /rehabilitation|orientation|mobility|independent living|daily living|daily tasks|assistive technology training/.test(service);
 if(help==='financial')return /funding|benefits/.test(group)||/financial (support|assistance)|grants|equipment (loan|lending)|benefits|funding|loan program/.test(service);
 return true;
}
function read(){return Object.assign({q:form.elements.q.value.trim()},Object.fromEntries(Object.entries(fields).map(([k,v])=>[k,v.value])));}
function render(){
 document.getElementById('search-prompt').hidden=submitted;document.getElementById('guided-results').hidden=!submitted;if(!submitted)return;
 const pool=data.filter(r=>matches(r,active.help));
 const found=window.RPBL.StaticData.searchDirectory(pool,{...active,page,per_page:12});
 document.getElementById('result-count').textContent=found.total+' resources found';
 let html=found.items.map(r=>window.RPBL.Directory.buildCard(r,'')).join('');
 if(!found.total){
  html='<p>No matching resources. Try All cities or a different type of help.</p>';
  const relevant=pool.filter(r=>(!active.region||r.region===active.region)&&(!active.q||r._haystack.includes(active.q.toLowerCase())));
  const alternatives=window.RPBL.StaticData.findNearestAlternatives(relevant,active);
  if(alternatives.length)html+='<section style="grid-column:1/-1"><h3>Nearby and wider-area options</h3><p>Distances are approximate between city centres; options without distances appear afterward.</p><div class="card-grid card-grid-2">'+alternatives.map(a=>window.RPBL.Directory.buildCard(a.item,a.distKm!==null?'Approx. '+a.distKm+' km from '+active.city:'Distance not available; check location')).join('')+'</div></section>';
 }
 document.getElementById('directory-grid').innerHTML=html;
 const pages=Math.ceil(found.total/12);const pg=document.getElementById('guided-pagination');
 pg.innerHTML=(page>1?'<button class="btn btn-secondary" data-page="'+(page-1)+'">Previous</button>':'')+(pages?'<span>Page '+page+' of '+pages+'</span>':'')+(page<pages?'<button class="btn btn-secondary" data-page="'+(page+1)+'">Next</button>':'');
 pg.querySelectorAll('[data-page]').forEach(b=>b.addEventListener('click',()=>{page=Number(b.dataset.page);save();render();document.getElementById('result-count').scrollIntoView({block:'start'});}));
}
function save(){const u=new URL(location.href);u.search='';Object.entries(active).forEach(([k,v])=>{if(v)u.searchParams.set(k,v);});u.searchParams.set('browse','1');if(page>1)u.searchParams.set('page',page);history.pushState(null,'',u);}
form.addEventListener('submit',event=>{event.preventDefault();active=read();page=1;submitted=true;save();render();});
document.getElementById('browse-all').addEventListener('click',()=>{form.reset();countries();active=read();submitted=true;page=1;save();render();});
function restore(){const q=new URLSearchParams(location.search);fields.region.value=q.get('region')||'';countries();fields.country.value=q.get('country')||'';cities();fields.city.value=q.get('city')||'';fields.help.value=q.get('help')||(q.get('verified')==='1'?'specialist':'');form.elements.q.value=q.get('q')||'';active=read();active.category=q.get('category')||'';active.group=q.get('group')||'';page=Math.max(1,Number(q.get('page'))||1);submitted=['q','region','country','city','help','browse','category','group','verified'].some(k=>q.has(k));render();}
window.addEventListener('popstate',restore);
window.RPBL.StaticData.directory().then(items=>{data=items;options(fields.region,data.map(r=>r.region),'All regions','');countries();restore();document.getElementById('directory-freshness').textContent='Directory update date unavailable. Check each listing’s source and review date.';}).catch(()=>{document.getElementById('search-prompt').textContent='The directory could not load. Please reload to try again.';});
})();
