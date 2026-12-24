const fs = require('fs');
const path = require('path');

let cachedItems = null;

function loadDirectory() {
  if (!cachedItems) {
    const filePath = path.join(process.cwd(), 'assets', 'data', 'directory.json');
    const raw = fs.readFileSync(filePath, 'utf8');
    cachedItems = JSON.parse(raw).items || [];
  }
  return cachedItems;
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
    const slug = String(req.query.slug || '').trim().slice(0, 120);
    if (!slug) {
      return res.status(404).json({ error: 'not_found', message: 'Missing resource slug' });
    }

    const items = loadDirectory();
    const item = items.find(r => r.slug === slug || r.record_id === slug || String(r.id) === slug);

    if (!item) {
      return res.status(404).json({ error: 'not_found', message: 'Resource not found' });
    }

    return res.status(200).json(item);
  } catch (err) {
    console.error('resource api error:', err);
    return res.status(500).json({ error: 'server_error', message: 'Internal server error' });
  }
};
