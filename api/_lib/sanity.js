const DEFAULT_API_VERSION = '2025-02-01';

function getSanityConfig() {
  const projectId = (process.env.SANITY_PROJECT_ID || '').trim();
  const dataset = (process.env.SANITY_DATASET || 'production').trim() || 'production';
  const token = (process.env.SANITY_API_TOKEN || '').trim();
  const apiVersion = (process.env.SANITY_API_VERSION || DEFAULT_API_VERSION).trim();
  return { projectId, dataset, token, apiVersion };
}

function isSanityConfigured() {
  const cfg = getSanityConfig();
  return Boolean(cfg.projectId && cfg.token && /^[a-z0-9-]+$/i.test(cfg.projectId));
}

async function sanityQuery(groq, params = {}) {
  const cfg = getSanityConfig();
  if (!isSanityConfigured()) {
    throw new Error('sanity_not_configured');
  }
  const url = `https://${cfg.projectId}.api.sanity.io/v${cfg.apiVersion}/data/query/${encodeURIComponent(cfg.dataset)}`;
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), 8000);
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${cfg.token}`
      },
      signal: controller.signal,
      body: JSON.stringify({ query: groq, params })
    });
    const data = await res.json();
    if (!res.ok || data.error) {
      throw new Error(data.error?.description || data.message || `Sanity HTTP ${res.status}`);
    }
    return data.result;
  } finally {
    clearTimeout(timer);
  }
}

async function sanityMutate(mutations) {
  const cfg = getSanityConfig();
  if (!isSanityConfigured()) {
    throw new Error('sanity_not_configured');
  }
  const url = `https://${cfg.projectId}.api.sanity.io/v${cfg.apiVersion}/data/mutate/${encodeURIComponent(cfg.dataset)}`;
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), 8000);
  try {
    const res = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${cfg.token}`
      },
      signal: controller.signal,
      body: JSON.stringify({ mutations })
    });
    const data = await res.json();
    if (!res.ok || data.error) {
      throw new Error(data.error?.description || data.message || `Sanity HTTP ${res.status}`);
    }
    return data;
  } finally {
    clearTimeout(timer);
  }
}

module.exports = {
  getSanityConfig,
  isSanityConfigured,
  sanityQuery,
  sanityMutate
};
