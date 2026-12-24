(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory();
  else root.TreatmentRules = factory();
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';
  function text(v) { return typeof v === 'string' && v.trim().length > 0; }
  function date(v) { return text(v) && /^\d{4}-\d{2}-\d{2}$/.test(v) && !isNaN(Date.parse(v)) && new Date(v).toISOString().slice(0,10) === v && v <= new Date().toISOString().slice(0,10); }
  function url(v) { try { var u = new URL(v); return u.protocol === 'https:' && !u.username && !u.password && !['bit.ly','tinyurl.com','t.co','amzn.to','amzn.eu','goo.gl','shorturl.at'].includes(u.hostname.replace(/^www\./,'')) && !Array.from(u.searchParams.keys()).some(function(k){ return /^(utm_.+|fbclid|gclid|tag|aff.*|ref|ref_|tracking.*|clickid)$/i.test(k); }); } catch (_) { return false; } }
  function treatment(t) {
    return !!t && t.published === true && ['Approved', 'Awaiting / Filed', 'Clinical'].includes(t.status)
      && ['name', 'regulator', 'country', 'gene', 'summary'].every(function (k) { return text(t[k]); })
      && date(t.lastVerified) && url(t.sourceUrl)
      && (t.status !== 'Awaiting / Filed' || (date(t.filingDate) && t.clientConfirmedFiling === true))
      && (t.status !== 'Approved' || text(t.approvedUse));
  }
  function trial(t) {
    return !!t && t.published === true && ['name','phase','gene','visionStage','ageRange'].every(function (k) { return text(t[k]); })
      && ['Recruiting','Not yet recruiting','Active','Completed'].includes(t.recruitmentStatus)
      && /^NCT\d{8}$/.test(t.nctId || '') && date(t.lastVerified)
      && Number.isInteger(t.position) && t.position >= 1 && t.position <= 10;
  }
  function curated(items) {
    var ids = new Set();
    return (Array.isArray(items) ? items : []).filter(trial).sort(function (a,b) { return a.position - b.position; }).filter(function(t) {
      if (ids.has(t.nctId)) return false; ids.add(t.nctId); return true;
    }).slice(0,10);
  }
  return { treatment: treatment, trial: trial, curated: curated };
});
