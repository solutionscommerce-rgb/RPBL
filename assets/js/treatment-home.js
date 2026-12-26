(function(){
  'use strict';
  const esc=window.TreatmentContent.esc;
  const valid=window.RPBL.safeUrl;
  const buttons=[...document.querySelectorAll('[data-home-panel]')];
  function select(key,update){
    if(!buttons.some(b=>b.dataset.homePanel===key))key='approved';
    buttons.forEach(b=>{const on=b.dataset.homePanel===key;b.classList.toggle('is-active',on);b.setAttribute('aria-expanded',String(on));document.getElementById('panel-'+b.dataset.homePanel).hidden=!on;});
    if(update){const u=new URL(location.href);u.searchParams.set('tab',key);history.pushState(null,'',u);}
  }
  function current(){const q=new URLSearchParams(location.search);return q.get('tab')||({'Approved':'approved','Awaiting / Filed':'awaiting','Clinical':'clinical'}[q.get('filter')])||(q.has('q')||q.has('status')||q.has('page')?'clinical':'approved');}
  buttons.forEach(b=>b.addEventListener('click',()=>select(b.dataset.homePanel,true)));
  window.addEventListener('popstate',()=>select(current(),false));select(current(),false);
  function detail(t){
    const fields=[['Gene / condition','gene_condition'],['Who it is for','eligibility'],['Treatment provider','sponsor_company'],['Where it is available','locations'],['Results and limitations','results_and_limitations'],['How to get treatment','how_to_access'],['Who to contact','centres_contacts'],['Cost and coverage','cost_coverage']];
    return '<article class="card treatment-card"><h2>'+esc(t.name)+'</h2>'+fields.filter(x=>t[x[1]]).map(x=>'<h3>'+x[0]+'</h3><p>'+esc(t[x[1]])+'</p>').join('')+'<p class="card-meta">Last checked: '+esc(t.last_verified)+'</p><p class="treatment-note">Approval does not guarantee local availability, insurance coverage or eligibility. Confirm with your treatment centre.</p><div class="source-links">'+(t.registry_links||[]).filter(l=>valid(l.url)).map(l=>'<p><a href="'+esc(valid(l.url))+'" target="_blank" rel="noopener noreferrer">'+esc(l.url.includes('fda.gov')?'U.S. approval and prescribing information':l.url.includes('ema.europa.eu')?'European review and medicine information':l.label)+'</a></p>').join('')+'</div></article>';
  }
  Promise.all([window.TreatmentContent.load(),fetch('/assets/data/treatments_catalog.json').then(r=>{if(!r.ok)throw Error();return r.json();})]).then(([live,catalog])=>{
    const approved=live.treatments.filter(window.TreatmentRules.treatment).filter(t=>t.status==='Approved');
    document.getElementById('approved-details').innerHTML=approved.map(t=>{
      const more=(catalog.approved_treatments||[]).find(c=>c.name===t.name&&c.published!==false);
      return more?detail(more):window.TreatmentContent.card(t);
    }).join('')||'<p>No approved treatment entries are available.</p>';
    const pending=live.treatments.filter(window.TreatmentRules.treatment).filter(t=>t.status==='Awaiting / Filed'&&/\bFDA\b/i.test(t.regulator));
    document.getElementById('awaiting-details').innerHTML=pending.map(window.TreatmentContent.card).join('')||'<p>No confirmed FDA decisions are currently pending in this directory.</p>';
    const updates=(catalog.latest_updates||[]).filter(u=>u.published!==false&&u.date&&u.headline).sort((a,b)=>b.date.localeCompare(a.date));
    const published=updates.map(u=>'<article class="card"><time>'+esc(u.date)+'</time><h3>'+esc(u.headline)+'</h3><p>'+esc(u.significance||u.summary||'')+'</p>'+(valid(u.source_url)?'<a href="'+esc(valid(u.source_url))+'" target="_blank" rel="noopener noreferrer">Read source</a>':'')+'</article>').join('');
    const target=document.getElementById('latest-treatment-updates');
    target.innerHTML=published+'<div id="official-registry-updates"><p>Checking official trial records…</p></div>';
    fetch('/api/treatment_updates').then(r=>{if(!r.ok)throw Error();return r.json();}).then(data=>{
      const items=Array.isArray(data.items)?data.items:[];
      document.getElementById('official-registry-updates').innerHTML='<h3>Recent changes to official trial records</h3><p>These dates show when a trial record changed. They do not mean a treatment was approved or that new results were published.</p>'+(
        items.map(item=>'<article class="card"><time>'+esc(item.date)+'</time><h4>'+esc(item.title)+'</h4><p>Registry status: '+esc(item.status)+'.</p><a href="'+esc(valid(item.sourceUrl))+'" target="_blank" rel="noopener noreferrer">View official trial record</a></article>').join('')||'<p>No recent RP trial-record changes are available.</p>'
      )+'<p><a href="https://www.fda.gov/vaccines-blood-biologics/cellular-gene-therapy-products/approved-cellular-and-gene-therapy-products" target="_blank" rel="noopener noreferrer">FDA approved cell and gene therapies</a> · <a href="https://www.ema.europa.eu/en/medicines" target="_blank" rel="noopener noreferrer">European medicine decisions</a></p>';
    }).catch(()=>{document.getElementById('official-registry-updates').innerHTML='<p>Official trial records are temporarily unavailable. <a href="https://clinicaltrials.gov/search?cond=Retinitis%20Pigmentosa" target="_blank" rel="noopener noreferrer">Search ClinicalTrials.gov directly</a>.</p>';});
  }).catch(()=>{['approved-details','awaiting-details','latest-treatment-updates'].forEach(id=>document.getElementById(id).textContent='Could not load this information. Please reconnect and reload.');});
})();
