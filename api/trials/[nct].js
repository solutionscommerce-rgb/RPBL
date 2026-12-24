const fs = require('fs');
const path = require('path');

let cachedTrials = null;
let cachedDetails = null;

function loadData() {
  if (!cachedTrials) {
    const trialsPath = path.join(process.cwd(), 'assets', 'data', 'trials.json');
    cachedTrials = JSON.parse(fs.readFileSync(trialsPath, 'utf8')).items || [];
  }
  if (!cachedDetails) {
    const detailsPath = path.join(process.cwd(), 'assets', 'data', 'trial_details.json');
    cachedDetails = JSON.parse(fs.readFileSync(detailsPath, 'utf8')).items || {};
  }
  return { trials: cachedTrials, details: cachedDetails };
}

module.exports = (req, res) => {
  res.setHeader('Access-Control-Allow-Origin', '*');
  res.setHeader('Access-Control-Allow-Methods', 'GET, OPTIONS');
  res.setHeader('Cache-Control', 'public, s-maxage=3600, stale-while-revalidate=86400');

  if (req.method === 'OPTIONS') {
    return res.status(200).end();
  }
  if (req.method !== 'GET') {
    return res.status(405).json({ error: 'method_not_allowed' });
  }

  try {
    const nct = String(req.query.nct || '').trim().toUpperCase();
    if (!nct || !/^NCT[A-Z0-9]{4,12}$/.test(nct)) {
      return res.status(400).json({ error: 'invalid_nct', message: 'A valid NCT ID is required' });
    }

    const { trials, details } = loadData();
    const trial = trials.find(t => (t.nct_id || '').toUpperCase() === nct);

    if (!trial) {
      return res.status(404).json({ error: 'not_found', message: 'Trial not found' });
    }

    const sites = details[trial.nct_id] || details[nct] || [];

    return res.status(200).json({
      trial: trial,
      sites: sites
    });
  } catch (err) {
    console.error('trial detail api error:', err);
    return res.status(500).json({ error: 'server_error', message: 'Internal server error' });
  }
};
