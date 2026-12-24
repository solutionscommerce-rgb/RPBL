const fs = require('fs');
const path = require('path');

let cachedStats = null;

function loadStats() {
  if (!cachedStats) {
    const filePath = path.join(process.cwd(), 'assets', 'data', 'stats.json');
    const raw = fs.readFileSync(filePath, 'utf8');
    cachedStats = JSON.parse(raw);
  }
  return cachedStats;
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
    const data = loadStats();
    return res.status(200).json(data);
  } catch (err) {
    console.error('stats api error:', err);
    return res.status(500).json({ error: 'server_error', message: 'Internal server error' });
  }
};
