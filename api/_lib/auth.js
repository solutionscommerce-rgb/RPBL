const crypto = require('crypto');

const COOKIE_NAME = 'rpbl_session';
const SESSION_TTL_SEC = 60 * 60 * 24 * 7; // 7 days

const ALLOWED_ORIGINS = new Set([
  'https://www.rpbeyondlimits.com',
  'https://rpbeyondlimits.com',
  'https://admin.rpbeyondlimits.com',
  'https://publichtml-two-pi.vercel.app'
]);

function applyCors(req, res, methods) {
  const origin = req.headers.origin || '';
  if (ALLOWED_ORIGINS.has(origin)) {
    res.setHeader('Access-Control-Allow-Origin', origin);
    res.setHeader('Access-Control-Allow-Credentials', 'true');
    res.setHeader('Vary', 'Origin');
  }
  res.setHeader('Access-Control-Allow-Methods', methods || 'GET, POST, OPTIONS');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type');
  res.setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private');
}

function getSessionSecret() {
  return (process.env.SESSION_SECRET || '').trim();
}

function isSessionConfigured() {
  return getSessionSecret().length >= 24;
}

function hashPassword(password) {
  const salt = crypto.randomBytes(16).toString('hex');
  const derived = crypto.scryptSync(String(password), salt, 64).toString('hex');
  return `scrypt$${salt}$${derived}`;
}

function verifyPassword(password, storedHash) {
  if (!storedHash || typeof storedHash !== 'string') return false;
  const parts = storedHash.split('$');
  if (parts.length !== 3 || parts[0] !== 'scrypt') return false;
  const salt = parts[1];
  const expectedHex = parts[2];
  try {
    const derived = crypto.scryptSync(String(password), salt, 64);
    const expected = Buffer.from(expectedHex, 'hex');
    if (derived.length !== expected.length) return false;
    return crypto.timingSafeEqual(derived, expected);
  } catch (e) {
    return false;
  }
}

function safeEqualText(a, b) {
  const ha = crypto.createHash('sha256').update(String(a || '')).digest();
  const hb = crypto.createHash('sha256').update(String(b || '')).digest();
  return crypto.timingSafeEqual(ha, hb);
}

function signSession(payload) {
  const secret = getSessionSecret();
  if (!secret) throw new Error('session_not_configured');
  const data = {
    ...payload,
    exp: Math.floor(Date.now() / 1000) + SESSION_TTL_SEC
  };
  const body = Buffer.from(JSON.stringify(data), 'utf8').toString('base64url');
  const sig = crypto.createHmac('sha256', secret).update(body).digest('base64url');
  return `${body}.${sig}`;
}

function verifySessionToken(token) {
  const secret = getSessionSecret();
  if (!secret || !token || typeof token !== 'string') return null;
  const idx = token.indexOf('.');
  if (idx <= 0) return null;
  const body = token.slice(0, idx);
  const sig = token.slice(idx + 1);
  const expected = crypto.createHmac('sha256', secret).update(body).digest('base64url');
  if (!safeEqualText(sig, expected)) return null;
  try {
    const parsed = JSON.parse(Buffer.from(body, 'base64url').toString('utf8'));
    if (!parsed.exp || parsed.exp < Math.floor(Date.now() / 1000)) return null;
    return parsed;
  } catch (e) {
    return null;
  }
}

function parseCookies(req) {
  const header = req.headers.cookie || '';
  const out = {};
  header.split(';').forEach((part) => {
    const i = part.indexOf('=');
    if (i > 0) {
      const k = part.slice(0, i).trim();
      const v = part.slice(i + 1).trim();
      try { out[k] = decodeURIComponent(v); } catch (e) { out[k] = v; }
    }
  });
  return out;
}

function getSessionFromRequest(req) {
  const cookies = parseCookies(req);
  return verifySessionToken(cookies[COOKIE_NAME] || '');
}

function buildCookieHeader(req, value, maxAgeSec) {
  const host = String(req.headers.host || '').toLowerCase().split(':')[0];
  const domainPart = (host === 'rpbeyondlimits.com' || host.endsWith('.rpbeyondlimits.com'))
    ? '; Domain=.rpbeyondlimits.com'
    : '';
  return `${COOKIE_NAME}=${encodeURIComponent(value)}; Path=/; HttpOnly; Secure; SameSite=Lax; Max-Age=${maxAgeSec}${domainPart}`;
}

function setSessionCookie(req, res, payload) {
  const token = signSession(payload);
  res.setHeader('Set-Cookie', buildCookieHeader(req, token, SESSION_TTL_SEC));
}

function clearSessionCookie(req, res) {
  res.setHeader('Set-Cookie', buildCookieHeader(req, '', 0));
}

module.exports = {
  applyCors,
  isSessionConfigured,
  hashPassword,
  verifyPassword,
  safeEqualText,
  getSessionFromRequest,
  setSessionCookie,
  clearSessionCookie
};
