const fs = require('fs');
const path = require('path');

let cachedTrials = null;

function loadTrials() {
  if (!cachedTrials) {
    const filePath = path.join(process.cwd(), 'assets', 'data', 'trials.json');
    const raw = fs.readFileSync(filePath, 'utf8');
    cachedTrials = JSON.parse(raw).items || [];
  }
  return cachedTrials;
}

module.exports = (req, res) => {
  res.setHeader('Access-Control-Allow-Origin', '*');
  res.setHeader('Access-Control-Allow-Methods', 'GET, OPTIONS');
  res.setHeader('Cache-Control', 'public, s-maxage=300, stale-while-revalidate=86400');

  if (req.method === 'OPTIONS') {
    return res.status(200).end();
  }
  if (req.method !== 'GET') {
    return res.status(405).json({ error: 'method_not_allowed' });
  }

  try {
    const allTrials = loadTrials();
    const q = String(req.query.q || '').trim().slice(0, 200).toLowerCase();
    const status = String(req.query.status || '').trim().slice(0, 60);
    const page = Math.max(1, parseInt(req.query.page || '1', 10) || 1);
    const perPage = Math.min(60, Math.max(1, parseInt(req.query.per_page || '10', 10) || 10));

    let filtered = allTrials.filter(t => {
      if (status && t.overall_status !== status) return false;
      if (q) {
        const haystack = (
          (t.nct_id || '') + ' ' +
          (t.study_title || '') + ' ' +
          (t.lead_sponsor || '') + ' ' +
          (t.conditions || '') + ' ' +
          (t.interventions || '')
        ).toLowerCase();
        const words = q.split(/\s+/).filter(Boolean);
        for (let i = 0; i < words.length; i++) {
          if (haystack.indexOf(words[i]) === -1) return false;
        }
      }
      return true;
    });

    filtered.sort((a, b) => {
      if (a.overall_status === 'RECRUITING' && b.overall_status !== 'RECRUITING') return -1;
      if (b.overall_status === 'RECRUITING' && a.overall_status !== 'RECRUITING') return 1;
      return (a.nct_id || '').localeCompare(b.nct_id || '');
    });

    const total = filtered.length;
    const offset = (page - 1) * perPage;
    const items = filtered.slice(offset, offset + perPage);

    return res.status(200).json({
      items: items,
      total: total,
      page: page,
      per_page: perPage,
      pages: total > 0 ? Math.ceil(total / perPage) : 0
    });
  } catch (err) {
    console.error('trials api error:', err);
    return res.status(500).json({ error: 'server_error', message: 'Internal server error' });
  }
};
