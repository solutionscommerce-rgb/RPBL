const { isSanityConfigured, sanityQuery, sanityMutate } = require('./_lib/sanity');
const {
  applyCors,
  isSessionConfigured,
  hashPassword,
  verifyPassword,
  safeEqualText,
  getSessionFromRequest,
  setSessionCookie,
  clearSessionCookie
} = require('./_lib/auth');

function normalizeEmail(raw) {
  return String(raw || '').trim().toLowerCase().slice(0, 254);
}

function isValidEmail(email) {
  return Boolean(email && /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email));
}

function getMissingEnvList() {
  const missing = [];
  if (!isSessionConfigured()) missing.push('SESSION_SECRET (min 24 chars)');
  if (!process.env.SANITY_PROJECT_ID) missing.push('SANITY_PROJECT_ID');
  if (!process.env.SANITY_API_TOKEN) missing.push('SANITY_API_TOKEN');
  return missing;
}

module.exports = async (req, res) => {
  applyCors(req, res, 'GET, POST, OPTIONS');

  if (req.method === 'OPTIONS') {
    return res.status(200).end();
  }

  const sanityReady = isSanityConfigured();
  const sessionReady = isSessionConfigured();
  const adminBootstrapReady = Boolean(sessionReady && (process.env.ADMIN_ACCESS_PASSWORD || '').trim().length >= 8);

  if (req.method === 'GET') {
    const user = getSessionFromRequest(req);
    return res.status(200).json({
      ok: true,
      configured: {
        sanity: sanityReady,
        session: sessionReady,
        adminBootstrap: adminBootstrapReady,
        fullAuth: Boolean(sanityReady && sessionReady)
      },
      missing: getMissingEnvList(),
      authenticated: Boolean(user),
      user: user ? {
        id: user.sub,
        email: user.email,
        displayName: user.displayName,
        role: user.role
      } : null
    });
  }

  if (req.method !== 'POST') {
    return res.status(405).json({ ok: false, error: 'method_not_allowed' });
  }

  const body = (req.body && typeof req.body === 'object' && !Array.isArray(req.body)) ? req.body : {};
  const action = String(body.action || 'login').trim().toLowerCase();

  if (action === 'logout') {
    clearSessionCookie(req, res);
    return res.status(200).json({ ok: true, authenticated: false, message: 'Signed out cleanly.' });
  }

  if (!sessionReady) {
    return res.status(503).json({
      ok: false,
      error: 'backend_not_configured',
      missing: getMissingEnvList(),
      message: 'Authentication backend is not configured on Vercel yet. Add SESSION_SECRET, SANITY_PROJECT_ID, and SANITY_API_TOKEN (or ADMIN_ACCESS_PASSWORD for owner admin sign-in) in Vercel Project Settings.'
    });
  }

  const email = normalizeEmail(body.email);
  const password = String(body.password || '');

  if (action === 'login') {
    if (!password || password.length > 200) {
      return res.status(400).json({ ok: false, error: 'validation', message: 'Password is required.' });
    }

    // 1. Optional owner bootstrap login via Vercel env vars (ADMIN_ACCESS_PASSWORD + optional ADMIN_EMAIL)
    const adminPass = (process.env.ADMIN_ACCESS_PASSWORD || '').trim();
    const adminEmail = normalizeEmail(process.env.ADMIN_EMAIL || '');
    if (adminPass && adminPass.length >= 8) {
      const emailMatches = !adminEmail || (email && safeEqualText(email, adminEmail));
      if (emailMatches && safeEqualText(password, adminPass)) {
        const userPayload = {
          sub: 'env-owner',
          email: email || adminEmail || 'owner@rpbeyondlimits.com',
          displayName: 'Site Owner',
          role: 'owner'
        };
        setSessionCookie(req, res, userPayload);
        return res.status(200).json({
          ok: true,
          authenticated: true,
          user: { id: userPayload.sub, email: userPayload.email, displayName: userPayload.displayName, role: userPayload.role }
        });
      }
    }

    if (!sanityReady) {
      return res.status(503).json({
        ok: false,
        error: 'backend_not_configured',
        missing: getMissingEnvList(),
        message: 'Sanity.io database credentials (SANITY_PROJECT_ID and SANITY_API_TOKEN) are not configured on Vercel yet. No account sign-in was processed.'
      });
    }

    if (!isValidEmail(email)) {
      return res.status(400).json({ ok: false, error: 'validation', message: 'Enter a valid email address.' });
    }

    try {
      const doc = await sanityQuery(
        '*[_type == "userAccount" && lower(email) == $email][0]{_id, email, displayName, role, status, passwordHash}',
        { email }
      );
      if (!doc || !verifyPassword(password, doc.passwordHash)) {
        return res.status(401).json({ ok: false, error: 'invalid_credentials', message: 'Incorrect email or password.' });
      }
      if (doc.status === 'suspended') {
        return res.status(403).json({ ok: false, error: 'account_suspended', message: 'This account has been suspended. Contact support.' });
      }

      // Non-blocking lastLoginAt update
      sanityMutate([{ patch: { id: doc._id, set: { lastLoginAt: new Date().toISOString() } } }]).catch(() => {});

      const userPayload = {
        sub: doc._id,
        email: doc.email,
        displayName: doc.displayName || doc.email.split('@')[0],
        role: doc.role || 'member'
      };
      setSessionCookie(req, res, userPayload);
      return res.status(200).json({
        ok: true,
        authenticated: true,
        user: { id: userPayload.sub, email: userPayload.email, displayName: userPayload.displayName, role: userPayload.role }
      });
    } catch (err) {
      console.error('auth login error:', err.message);
      return res.status(502).json({ ok: false, error: 'sanity_error', message: 'Could not verify credentials against Sanity.io right now.' });
    }
  }

  if (action === 'register') {
    if (!sanityReady) {
      return res.status(503).json({
        ok: false,
        error: 'backend_not_configured',
        missing: getMissingEnvList(),
        message: 'Account creation requires SANITY_PROJECT_ID, SANITY_API_TOKEN, and SESSION_SECRET in Vercel Project Settings. No account was created.'
      });
    }
    if (!isValidEmail(email)) {
      return res.status(400).json({ ok: false, error: 'validation', message: 'A valid email address is required.' });
    }
    if (password.length < 8 || password.length > 128) {
      return res.status(400).json({ ok: false, error: 'validation', message: 'Password must be between 8 and 128 characters.' });
    }
    const displayName = String(body.displayName || body.name || '').trim().slice(0, 80) || email.split('@')[0];

    try {
      const existing = await sanityQuery('*[_type == "userAccount" && lower(email) == $email][0]{_id}', { email });
      if (existing && existing._id) {
        return res.status(409).json({ ok: false, error: 'email_exists', message: 'An account with this email already exists. Please sign in.' });
      }

      const now = new Date().toISOString();
      const created = await sanityMutate([
        {
          create: {
            _type: 'userAccount',
            email,
            displayName,
            role: 'member',
            status: 'active',
            communityOptIn: false,
            passwordHash: hashPassword(password),
            createdAt: now,
            lastLoginAt: now
          }
        }
      ]);
      const createdId = created.results?.[0]?.id || `member-${Date.now()}`;
      const userPayload = {
        sub: createdId,
        email,
        displayName,
        role: 'member'
      };
      setSessionCookie(req, res, userPayload);
      return res.status(201).json({
        ok: true,
        authenticated: true,
        user: { id: userPayload.sub, email: userPayload.email, displayName: userPayload.displayName, role: userPayload.role }
      });
    } catch (err) {
      console.error('auth register error:', err.message);
      return res.status(502).json({ ok: false, error: 'sanity_error', message: 'Could not create account in Sanity.io right now.' });
    }
  }

  return res.status(400).json({ ok: false, error: 'unknown_action', message: 'Unsupported action.' });
};
