(function(){
 'use strict';
 function esc(s){return String(s||'').replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
 async function load(){
   var response;
   try { response=await fetch('/api/today',{cache:'no-store'}); }
   catch(e){ if(navigator.onLine!==false) throw e; }
   if(response && response.ok){
     var type=response.headers.get('Content-Type')||'';
     if(type.includes('application/json')){var d=await response.json();if(!d||!Array.isArray(d.treatments)||!Array.isArray(d.trials))throw new Error('Invalid content');d.offlineSavedAt=response.headers.get('X-RPBL-Offline-Saved')||'';return d;}
   }else if(response && response.status!==404 && response.headers.get('X-RPBL-Offline')!=='true')throw new Error('Content unavailable');
   var results=await Promise.all(['/assets/data/today_treatments.json','/assets/data/curated_trials.json'].map(async function(url){var res=await fetch(url,{cache:'no-store'});if(!res.ok)throw new Error('Content unavailable');var d=await res.json();d.offlineSavedAt=res.headers.get('X-RPBL-Offline-Saved')||'';return d;}));
   return {treatments:results[0].treatments||[],trials:results[1].trials||[],offlineSavedAt:results[0].offlineSavedAt||results[1].offlineSavedAt||''};
 }
 function card(t){
   if(!window.TreatmentRules.treatment(t))return '';
   var url=window.SourcePolicy?window.SourcePolicy.clean(t.sourceUrl):t.sourceUrl;
   if(!url)return '';
   var label=window.SourcePolicy?window.SourcePolicy.label(url):'Official Source';
   return '<article class="card treatment-card"><span class="treatment-status">'+esc(t.status)+'</span><h3>'+esc(t.name)+'</h3><p><strong>Gene / condition:</strong> '+esc(t.gene)+'</p>'+(t.status==='Approved'?'<p><strong>Approved use:</strong> '+esc(t.approvedUse)+'</p>':'')+'<p>'+esc(t.summary)+'</p><dl><dt>Regulator</dt><dd>'+esc(t.regulator)+'</dd><dt>Country</dt><dd>'+esc(t.country)+'</dd><dt>Last updated</dt><dd>'+esc(t.lastVerified)+'</dd>'+(t.status==='Awaiting / Filed'?'<dt>Application filed</dt><dd>'+esc(t.filingDate)+'</dd>':'')+'</dl><a class="source-link" href="'+esc(url)+'" target="_blank" rel="noopener noreferrer">['+label+']</a><a class="btn btn-secondary" href="/discover/">Talk to your specialist</a></article>';
 }
 window.TreatmentContent={load:load,card:card,esc:esc};
})();
