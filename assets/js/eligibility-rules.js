(function(root,factory){if(typeof module==='object'&&module.exports)module.exports=factory(require('./treatment-rules'));else root.EligibilityRules=factory(root.TreatmentRules);})(typeof globalThis!=='undefined'?globalThis:this,function(rules){
  'use strict';
  function signpost(answers, treatments) {
    var verified = (Array.isArray(treatments) ? treatments : []).filter(rules.treatment);
    if (answers.testing !== 'Yes') return { route:'genetic-testing', cards:[] };
    if (answers.gene === 'RPE65') return { route:'rpe65', cards:verified.filter(function(t){return t.status==='Approved' && /\bRPE65\b/i.test(t.gene);}) };
    return { route:'gene-agnostic', cards:verified.filter(function(t){return t.status==='Clinical' && /^gene[ -]agnostic$/i.test(t.gene.trim());}) };
  }
  return { signpost:signpost };
});
