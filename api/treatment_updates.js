// Source-backed registry changes. These are record updates, not treatment news or approvals.
module.exports = async (req, res) => {
  res.setHeader('Cache-Control', 'public, s-maxage=3600, stale-while-revalidate=3600');
  if (req.method !== 'GET') return res.status(405).json({ error: 'method_not_allowed' });
  try {
    const url = 'https://clinicaltrials.gov/api/v2/studies?query.cond=retinitis%20pigmentosa&pageSize=50&sort=LastUpdatePostDate:desc';
    const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(10000) });
    if (!response.ok) throw new Error('registry_unavailable');
    const data = await response.json();
    const items = (data.studies || []).map(study => {
      const p = study.protocolSection || {};
      const id = p.identificationModule?.nctId || '';
      const date = p.statusModule?.lastUpdatePostDateStruct?.date || '';
      const conditions = p.conditionsModule?.conditions || [];
      if (!/^NCT\d{8}$/.test(id) || !/^\d{4}-\d{2}-\d{2}$/.test(date) ||
          p.designModule?.studyType !== 'INTERVENTIONAL' ||
          !conditions.some(c => /retinitis pigmentosa/i.test(c))) return null;
      return {
        nctId: id,
        date,
        title: String(p.identificationModule?.briefTitle || '').slice(0, 240),
        status: String(p.statusModule?.overallStatus || '').replace(/_/g, ' ').toLowerCase(),
        sourceUrl: `https://clinicaltrials.gov/study/${id}`
      };
    }).filter(Boolean).slice(0, 5);
    return res.status(200).json({ source: 'ClinicalTrials.gov', kind: 'registry_record_updates', items });
  } catch (error) {
    return res.status(502).json({ error: 'registry_unavailable', items: [] });
  }
};
