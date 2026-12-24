(function(){
 'use strict';
 var form=document.getElementById('eligibility-form');if(!form)return;
 var result=document.getElementById('eligibility-result'),gene=document.getElementById('eligibility-gene');
 var generation=0, savedKey='rpbl.signpost.consented.v1';
 var esc=window.TreatmentContent.esc;
 function clearResult(){generation++;result.hidden=true;result.innerHTML='';}
 form.addEventListener('change',function(){
   var tested=form.querySelector('input[name="testing"]:checked');var yes=tested&&tested.value==='Yes';
   document.getElementById('gene-question').hidden=!yes;gene.disabled=!yes;gene.required=!!yes;if(!yes)gene.value='';clearResult();
 });
 form.addEventListener('reset',function(){clearResult();gene.disabled=true;gene.required=false;document.getElementById('gene-question').hidden=true;});
 form.addEventListener('submit',async function(e){
   e.preventDefault();if(!form.reportValidity())return;
   var token=++generation;
   var answers=Object.fromEntries(new FormData(form).entries());
   result.hidden=false;result.innerHTML='<h2 id="result-heading">Your next steps</h2><p>Loading verified information…</p>';result.focus();
   var data={treatments:[]},unavailable=false;
   if(answers.testing==='Yes'){try {data=await window.TreatmentContent.load();}catch(_){unavailable=true;}}
   if(token!==generation)return;
   var signpost=window.EligibilityRules.signpost(answers,data.treatments);
   var text=signpost.route==='genetic-testing'?'How to find your RP gene':signpost.route==='rpe65'?'Discuss RPE65 treatment information with your retina specialist':'Explore gene-agnostic clinical research';
   var info='<article class="card"><h3>How to find your RP gene</h3><p>Ask your retina specialist or a genetic counsellor about testing and how to understand a report, including when no gene is found.</p><a href="/learn/genetic-testing/">How to find your RP gene</a></article>';
   var approvedMessage=signpost.route==='rpe65'?'<p>An RPE65 gene name alone does not confirm the specific mutations, viable retinal cells, or other requirements in an approved label. The card names the country of approval; it does not confirm availability in your country.</p>':'';
   result.innerHTML='<h2 id="result-heading">Your next steps</h2>'+(data.offlineSavedAt?'<p>Offline snapshot saved '+esc(new Date(data.offlineSavedAt).toLocaleDateString())+'. Reconnect to verify current status.</p>':'')+'<p class="education-note">This is education only, not medical advice. Talk to your retina specialist.</p><h3>'+text+'</h3>'+approvedMessage+(unavailable?'<p>Verified cards could not be loaded. Try again when connected. This is not an eligibility result.</p>':'')+(signpost.cards.length?'<div class="treatment-grid">'+signpost.cards.map(window.TreatmentContent.card).join('')+'</div>':signpost.route==='genetic-testing'?'':'<p>No verified '+(signpost.route==='rpe65'?'RPE65 approved treatment':'gene-agnostic Clinical')+' cards are currently published. This does not determine your eligibility.</p>')+(signpost.route!=='rpe65'?info:'')+'<p>Your self-reported vision stage, country, and age group have not been used to make a medical decision.</p><a class="btn btn-primary" href="/discover/">Talk to your specialist</a> <a class="btn btn-secondary" href="/discover/trials/">View Trial</a><div class="result-consent"><h3>Optional private save</h3><p>No result has been stored. No email is required.</p><label class="consent-label"><input type="checkbox" id="result-save-consent"> I consent to saving my answers and this educational signpost on this device.</label><button type="button" class="btn btn-secondary" id="save-signpost">Save result on this device</button> <button type="button" class="btn btn-secondary" id="delete-signpost">Delete saved result</button><p id="save-result-status" role="status"></p></div>';
   document.getElementById('save-signpost').addEventListener('click',function(){
     var status=document.getElementById('save-result-status');
     if(!document.getElementById('result-save-consent').checked){status.textContent='Select the consent checkbox before saving.';return;}
     try{localStorage.setItem(savedKey,JSON.stringify({savedAt:new Date().toISOString(),answers:answers,route:signpost.route,cardNames:signpost.cards.map(function(t){return t.name;})}));status.textContent='Saved on this device only. You can delete it below.';}catch(_){status.textContent='This browser could not save the result.';}
   });
   document.getElementById('delete-signpost').addEventListener('click',function(){try{localStorage.removeItem(savedKey);localStorage.removeItem('rpbbl.eligibility.private');document.getElementById('save-result-status').textContent='Saved eligibility results deleted from this device.';}catch(_){document.getElementById('save-result-status').textContent='Could not access device storage.';}});
 });
 document.getElementById('view-saved-signpost').addEventListener('click',function(){
   var output=document.getElementById('saved-signpost-content');
   try{var saved=JSON.parse(localStorage.getItem(savedKey)||'null');if(!saved){output.textContent='No result is saved on this device.';return;}
   var labels={testing:'Genetic testing',gene:'Gene',vision:'Self-reported vision stage',country:'Country',age:'Age group'};
   output.innerHTML='<h3>Saved educational signpost</h3><p>Saved '+esc(new Date(saved.savedAt).toLocaleString())+'. This copy does not reflect current treatment availability. Run the guide again for current cards.</p><dl>'+Object.keys(labels).filter(function(k){return saved.answers&&saved.answers[k];}).map(function(k){return '<dt>'+labels[k]+'</dt><dd>'+esc(saved.answers[k])+'</dd>';}).join('')+'</dl><p>This is education only, not medical advice. Talk to your retina specialist.</p>';
   }catch(_){output.textContent='The saved result could not be read.';}
 });
 document.getElementById('remove-saved-signpost').addEventListener('click',function(){try{localStorage.removeItem(savedKey);localStorage.removeItem('rpbbl.eligibility.private');document.getElementById('saved-signpost-content').textContent='Saved eligibility results deleted from this device.';}catch(_){document.getElementById('saved-signpost-content').textContent='Could not access device storage.';}});
 window.addEventListener('pagehide' ,function(){form.reset();clearResult();});
})();
