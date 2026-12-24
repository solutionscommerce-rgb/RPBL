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
  res.setHeader('Cache-Control', 'public, s-maxage=300, stale-while-revalidate=86400');

  if (req.method === 'OPTIONS') {
    return res.status(200).end();
  }
  if (req.method !== 'GET') {
    return res.status(405).json({ error: 'method_not_allowed' });
  }

  try {
    const items = loadDirectory();
    const q = String(req.query.q || '').trim().slice(0, 200).toLowerCase();
    const country = String(req.query.country || '').trim().slice(0, 100).toLowerCase();
    const category = String(req.query.category || '').trim().slice(0, 100).toLowerCase();
    const region = String(req.query.region || '').trim().slice(0, 60);
    const group = String(req.query.group || '').trim().slice(0, 100).toLowerCase();
    const page = Math.max(1, parseInt(req.query.page || '1', 10) || 1);
    const perPage = Math.min(60, Math.max(1, parseInt(req.query.per_page || '12', 10) || 12));
    const sort = String(req.query.sort || 'name').slice(0, 24);

    let filtered = items.filter(r => {
      if (country) {
        const c1 = (r.country || '').toLowerCase();
        const c2 = (r.country_normalized || '').toLowerCase();
        if (c1 !== country && c2 !== country) return false;
      }
      if (category) {
        const cat1 = (r.source_category || '').toLowerCase();
        const cat2 = (r.provider_group || '').toLowerCase();
        const cat3 = (r.provider_type || '').toLowerCase();
        const cat4 = (r.maps_category || '').toLowerCase();
        if (cat1 !== category && cat2 !== category && cat3 !== category && cat4 !== category) return false;
      }
      if (region && r.region !== region) return false;
      if (group && (r.provider_group || '').toLowerCase() !== group) return false;

      if (q) {
        const haystack = (
          (r.organization_name || '') + ' ' +
          (r.organization_name_normalized || '') + ' ' +
          (r.parent_organization || '') + ' ' +
          (r.branch_location || '') + ' ' +
          (r.city || '') + ' ' +
          (r.country || '') + ' ' +
          (r.country_normalized || '') + ' ' +
          (r.state_province || '') + ' ' +
          (r.provider_group || '') + ' ' +
          (r.source_category || '') + ' ' +
          (r.provider_type || '') + ' ' +
          (r.maps_category || '') + ' ' +
          (r.rp_relevance || '') + ' ' +
          (r.services || '') + ' ' +
          (r.accessibility || '') + ' ' +
          (r.service_area || '') + ' ' +
          (r.public_address || '')
        ).toLowerCase();
        const words = q.split(/\s+/).filter(Boolean);
        for (let i = 0; i < words.length; i++) {
          if (haystack.indexOf(words[i]) === -1) return false;
        }
      }
      return true;
    });

    if (q) {
      filtered.sort((a, b) => {
        const aName = (a.organization_name_normalized || a.organization_name || '').toLowerCase();
        const bName = (b.organization_name_normalized || b.organization_name || '').toLowerCase();
        const aStarts = aName.indexOf(q) === 0 ? 0 : 1;
        const bStarts = bName.indexOf(q) === 0 ? 0 : 1;
        if (aStarts !== bStarts) return aStarts - bStarts;
        return aName.localeCompare(bName);
      });
    } else if (sort === 'country') {
      filtered.sort((a, b) => {
        const cComp = (a.country || '').localeCompare(b.country || '');
        if (cComp !== 0) return cComp;
        return (a.organization_name || '').localeCompare(b.organization_name || '');
      });
    } else {
      filtered.sort((a, b) => (a.organization_name || '').localeCompare(b.organization_name || ''));
    }

    const total = filtered.length;
    const offset = (page - 1) * perPage;
    const paged = filtered.slice(offset, offset + perPage);

    return res.status(200).json({
      items: paged,
      total: total,
      page: page,
      per_page: perPage,
      pages: total > 0 ? Math.ceil(total / perPage) : 0
    });
  } catch (err) {
    console.error('directory api error:', err);
    return res.status(500).json({ error: 'server_error', message: 'Internal server error' });
  }
};
