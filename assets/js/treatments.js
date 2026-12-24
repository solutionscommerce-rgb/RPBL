(function () {
  'use strict';
  var rules = window.TreatmentRules;
  var cards = document.getElementById('treatment-cards');
  var meaning = document.getElementById('treatment-meaning');
  var trials = document.querySelectorAll('[data-curated-trials]');
  var data = { treatments: [], trials: [] };
  var selected = new URLSearchParams(location.search).get('filter') || 'Approved';
  var descriptions = {
    'Approved': 'Approved by the named regulator for the stated gene or use in that country. Your specialist confirms whether it can be prescribed for you.',
    'Awaiting / Filed': 'An application has been filed with a regulator and a decision is pending. Not available as an approved treatment. Filing or acceptance is not approval.',
    'Clinical': 'In a clinical trial. Investigational only; not an approved treatment.',
    'eligibility': 'Find your next step with the private eligibility guide.'
  };
  if (!descriptions[selected]) selected = 'Approved';
  function esc(s) { return String(s || '').replace(/[&<>"']/g, function(c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function render() {
    if (cards) {
      document.querySelectorAll('[data-treatment-filter]').forEach(function(b) { b.setAttribute('aria-pressed', String(b.dataset.treatmentFilter === selected)); });
      meaning.textContent = descriptions[selected] + (data.offlineSavedAt ? ' Offline snapshot saved '+new Date(data.offlineSavedAt).toLocaleDateString()+'. Reconnect to verify current status.' : '');
      var items = data.treatments.filter(rules.treatment).filter(function(t) { return t.status === selected; });
      cards.innerHTML = selected === 'eligibility' ? '<article class="card"><h3>Check Your Eligibility</h3><p>Review genetic testing information and educational next steps. Your retina specialist or trial team confirms eligibility.</p><a class="btn btn-primary" href="/eligibility/">Check Eligibility</a></article>' : items.map(window.TreatmentContent.card).join('') || '<div class="card"><h3>No verified '+esc(selected === 'Awaiting / Filed' ? 'pending applications' : selected.toLowerCase()+' treatments')+' published yet</h3><p>Entries appear after their status, regulator, country, verification date, and source have been checked.</p>'+(selected === 'Clinical' ? '<a href="/discover/trials/">Explore the clinical trial registry →</a>' : '')+'</div>';
      cards.setAttribute('aria-busy','false');
    }
    var rows = rules.curated(data.trials);
    trials.forEach(function(el) {
      el.innerHTML = rows.length ? '<div class="table-wrap"><table class="data-table"><caption class="sr-only">Client-curated clinical trials</caption><thead><tr><th scope="col">Trial / Therapy</th><th scope="col">Phase</th><th scope="col">Gene</th><th scope="col">Who it is for</th><th scope="col">Status</th><th scope="col">NCT number</th><th scope="col">Last verified</th></tr></thead><tbody>'+rows.map(function(t) {
        return '<tr><th scope="row">'+esc(t.name)+'</th><td data-label="Phase">'+esc(t.phase)+'</td><td data-label="Gene">'+esc(t.gene)+'</td><td data-label="Who it is for">Vision: '+esc(t.visionStage)+'<br>Age: '+esc(t.ageRange)+'</td><td data-label="Status">'+esc(t.recruitmentStatus)+'</td><td data-label="NCT number"><a href="https://clinicaltrials.gov/study/'+esc(t.nctId)+'" target="_blank" rel="noopener noreferrer">'+esc(t.nctId)+'</a></td><td data-label="Last verified">'+esc(t.lastVerified)+'</td></tr>';
      }).join('')+'</tbody></table></div>' : '<div class="card"><p>No curated trials published yet. The selection will appear after the client has selected and verified the trial details.</p></div>';
    });
  }
  document.querySelectorAll('[data-treatment-filter]').forEach(function(b) { b.addEventListener('click',function() {
    selected = b.dataset.treatmentFilter; var u = new URL(location.href); u.searchParams.set('filter',selected); history.replaceState(null,'',u); render();
  }); });
  async function load() {
    try { data=await window.TreatmentContent.load(); render(); }
    catch (_) {
      if(cards){cards.innerHTML='<p>Could not load verified treatment options. Please reconnect and reload.</p>';cards.setAttribute('aria-busy','false');}
      trials.forEach(function(el){el.textContent='Could not load curated trials. Please reconnect and reload.';});
    }
  }
  load();
})();
