const ALLOWED_ORIGINS = new Set([
  'https://www.rpbeyondlimits.com',
  'https://rpbeyondlimits.com',
  'https://admin.rpbeyondlimits.com',
  'https://publichtml-two-pi.vercel.app'
]);

module.exports = (req, res) => {
  const origin = req.headers.origin || '';
  if (ALLOWED_ORIGINS.has(origin)) {
    res.setHeader('Access-Control-Allow-Origin', origin);
    res.setHeader('Vary', 'Origin');
  }
  res.setHeader('Access-Control-Allow-Methods', 'POST, OPTIONS');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type');
  res.setHeader('Cache-Control', 'no-store');

  if (req.method === 'OPTIONS') {
    return res.status(200).end();
  }

  if (req.method !== 'POST') {
    return res.status(405).json({ error: 'method_not_allowed' });
  }

  // Analytics event accepted (fire-and-forget beacon, no PII stored)
  return res.status(200).json({ ok: true });
};
