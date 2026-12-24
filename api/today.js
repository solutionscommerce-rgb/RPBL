const { isSanityConfigured, sanityQuery } = require('./_lib/sanity');
const rules = require('../assets/js/treatment-rules');
const fallback = require('../assets/data/today_treatments.json');
const curatedFallback = require('../assets/data/curated_trials.json');
module.exports = async function (req, res) {
  if (req.method !== 'GET') return res.status(405).json({ error: 'method_not_allowed' });
  res.setHeader('Cache-Control', 'no-store');
  try {
    const data = isSanityConfigured() ? await sanityQuery(`{
      "treatments": *[_type == "treatmentOption" && !(_id in path("drafts.**")) && published == true]{name,status,regulator,country,gene,summary,approvedUse,lastVerified,sourceUrl,filingDate,clientConfirmedFiling,published},
      "trials": *[_type == "curatedTrial" && !(_id in path("drafts.**")) && published == true] | order(position asc){name,phase,gene,visionStage,ageRange,recruitmentStatus,nctId,lastVerified,position,published}
    }`) : { treatments: fallback.treatments, trials: curatedFallback.trials };
    return res.status(200).json({ treatments: (data.treatments || []).filter(rules.treatment), trials: rules.curated(data.trials) });
  } catch (_) { return res.status(503).json({ error: 'content_unavailable' }); }
};
