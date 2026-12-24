const fs = require('fs');
const path = require('path');

let cachedFilters = null;

function loadFilters() {
  if (!cachedFilters) {
    const filePath = path.join(process.cwd(), 'assets', 'data', 'filters.json');
    const raw = fs.readFileSync(filePath, 'utf8');
    cachedFilters = JSON.parse(raw);
  }
  return cachedFilters;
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
    const data = loadFilters();
    return res.status(200).json(data);
  } catch (err) {
    console.error('filters api error:', err);
    return res.status(500).json({ error: 'server_error', message: 'Internal server error' });
  }
};
