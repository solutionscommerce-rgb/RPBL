const { isSanityConfigured, sanityQuery, sanityMutate } = require('./_lib/sanity');
const { applyCors, getSessionFromRequest, hashPassword } = require('./_lib/auth');

const STAFF_ROLES = new Set(['owner', 'editor', 'reviewer', 'support']);
const ALL_ROLES = new Set(['owner', 'editor', 'reviewer', 'support', 'member']);
const TICKET_STATUSES = new Set(['new', 'in_progress', 'resolved']);
const USER_STATUSES = new Set(['active', 'suspended']);

function isSafeHttpUrl(u) {
  try {
    const parsed = new URL(String(u || '').trim());
    return parsed.protocol === 'https:' || parsed.protocol === 'http:';
  } catch (e) {
    return false;
  }
}

module.exports = async (req, res) => {
  applyCors(req, res, 'GET, POST, OPTIONS');

  if (req.method === 'OPTIONS') {
    return res.status(200).end();
  }

  const session = getSessionFromRequest(req);
  if (!session) {
    return res.status(401).json({ ok: false, error: 'unauthorized', message: 'Admin authentication required.' });
  }
  if (!STAFF_ROLES.has(session.role)) {
    return res.status(403).json({ ok: false, error: 'forbidden', message: 'Staff or owner role required.' });
  }

  const sanityReady = isSanityConfigured();

  if (req.method === 'GET') {
    const view = String(req.query.view || 'overview').trim();
    if (!sanityReady) {
      return res.status(200).json({
        ok: true,
        sanityConfigured: false,
        sessionUser: { email: session.email, displayName: session.displayName, role: session.role },
        users: [],
        tickets: [],
        counts: { users: 0, tickets: 0, specialists: 0, updates: 0, lessons: 0, picks: 0 },
        message: 'Signed in via Vercel owner bootstrap. Connect SANITY_PROJECT_ID and SANITY_API_TOKEN to store and manage users, tickets, and CMS documents in Sanity.io.'
      });
    }

    try {
      const [users, tickets, counts] = await Promise.all([
        (session.role === 'owner' || view === 'users')
          ? sanityQuery('*[_type == "userAccount"] | order(createdAt desc)[0...100]{_id, email, displayName, role, status, communityOptIn, createdAt, lastLoginAt}')
          : Promise.resolve([]),
        (session.role === 'owner' || session.role === 'support' || view === 'tickets')
          ? sanityQuery('*[_type == "supportTicket"] | order(receivedAt desc)[0...100]{_id, name, email, subject, message, status, receivedAt}')
          : Promise.resolve([]),
        sanityQuery('{ "users": count(*[_type == "userAccount"]), "tickets": count(*[_type == "supportTicket"]), "specialists": count(*[_type == "specialistCentre"]), "updates": count(*[_type == "treatmentUpdate"]), "lessons": count(*[_type == "learningLesson"]), "picks": count(*[_type == "topPick"]) }')
      ]);

      return res.status(200).json({
        ok: true,
        sanityConfigured: true,
        sessionUser: { email: session.email, displayName: session.displayName, role: session.role },
        users: users || [],
        tickets: tickets || [],
        counts: counts || { users: 0, tickets: 0, specialists: 0, updates: 0, lessons: 0, picks: 0 }
      });
    } catch (err) {
      console.error('admin_manage GET error:', err.message);
      return res.status(502).json({ ok: false, error: 'sanity_error', message: 'Failed to query Sanity.io backend.' });
    }
  }

  if (req.method !== 'POST') {
    return res.status(405).json({ ok: false, error: 'method_not_allowed' });
  }

  if (!sanityReady) {
    return res.status(503).json({
      ok: false,
      error: 'sanity_not_configured',
      message: 'SANITY_PROJECT_ID and SANITY_API_TOKEN must be configured in Vercel Environment Variables before writing records to Sanity.io.'
    });
  }

  const body = (req.body && typeof req.body === 'object' && !Array.isArray(req.body)) ? req.body : {};
  const action = String(body.action || '').trim();

  try {
    if (action === 'create_user' || action === 'update_user_role' || action === 'update_user_status') {
      if (session.role !== 'owner') {
        return res.status(403).json({ ok: false, error: 'forbidden', message: 'Only an Owner account can modify user accounts or roles.' });
      }
      if (action === 'create_user') {
        const email = String(body.email || '').trim().toLowerCase().slice(0, 254);
        const password = String(body.password || '');
        const displayName = String(body.displayName || '').trim().slice(0, 80) || email.split('@')[0];
        const role = ALL_ROLES.has(body.role) ? body.role : 'member';
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email) || password.length < 8) {
          return res.status(400).json({ ok: false, error: 'validation', message: 'Valid email and password (8+ chars) are required.' });
        }
        const existing = await sanityQuery('*[_type == "userAccount" && lower(email) == $email][0]{_id}', { email });
        if (existing && existing._id) {
          return res.status(409).json({ ok: false, error: 'email_exists', message: 'A user with that email already exists.' });
        }
        const created = await sanityMutate([{
          create: {
            _type: 'userAccount',
            email,
            displayName,
            role,
            status: 'active',
            communityOptIn: false,
            passwordHash: hashPassword(password),
            createdAt: new Date().toISOString()
          }
        }]);
        return res.status(201).json({ ok: true, id: created.results?.[0]?.id });
      }
      const userId = String(body.userId || '').trim();
      if (!userId) return res.status(400).json({ ok: false, error: 'missing_user_id' });
      if (action === 'update_user_role') {
        const role = String(body.role || '');
        if (!ALL_ROLES.has(role)) return res.status(400).json({ ok: false, error: 'invalid_role' });
        await sanityMutate([{ patch: { id: userId, set: { role } } }]);
        return res.status(200).json({ ok: true });
      }
      const status = String(body.status || '');
      if (!USER_STATUSES.has(status)) return res.status(400).json({ ok: false, error: 'invalid_status' });
      await sanityMutate([{ patch: { id: userId, set: { status } } }]);
      return res.status(200).json({ ok: true });
    }

    if (action === 'update_ticket_status') {
      if (session.role !== 'owner' && session.role !== 'support') {
        return res.status(403).json({ ok: false, error: 'forbidden', message: 'Support or Owner role required.' });
      }
      const ticketId = String(body.ticketId || '').trim();
      const status = String(body.status || '').trim();
      if (!ticketId || !TICKET_STATUSES.has(status)) {
        return res.status(400).json({ ok: false, error: 'validation' });
      }
      await sanityMutate([{ patch: { id: ticketId, set: { status } } }]);
      return res.status(200).json({ ok: true });
    }

    if (action === 'create_specialist') {
      if (session.role !== 'owner' && session.role !== 'editor' && session.role !== 'reviewer') {
        return res.status(403).json({ ok: false, error: 'forbidden' });
      }
      const orgName = String(body.organization_name || '').trim().slice(0, 200);
      const country = String(body.country || '').trim().slice(0, 100);
      const website = String(body.website || '').trim();
      if (!orgName || !country || !isSafeHttpUrl(website)) {
        return res.status(400).json({ ok: false, error: 'validation', message: 'Organisation name, country, and valid https/http URL required.' });
      }
      const slug = orgName.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 80);
      const created = await sanityMutate([{
        create: {
          _type: 'specialistCentre',
          organizationName: orgName,
          slug: { _type: 'slug', current: `${slug}-${Date.now().toString(36)}` },
          country,
          city: String(body.city || '').trim().slice(0, 100),
          providerGroup: 'Medical & Clinical Specialists',
          rpSpecialistVerified: true,
          publicPhone: String(body.public_phone || '').trim().slice(0, 100),
          publicEmail: String(body.public_email || '').trim().slice(0, 160),
          publicAddress: String(body.public_address || '').trim().slice(0, 300),
          website,
          primarySourceUrl: website,
          checkedDate: new Date().toISOString().slice(0, 10)
        }
      }]);
      return res.status(201).json({ ok: true, id: created.results?.[0]?.id });
    }

    if (action === 'create_update') {
      if (session.role !== 'owner' && session.role !== 'editor' && session.role !== 'reviewer') {
        return res.status(403).json({ ok: false, error: 'forbidden' });
      }
      const headline = String(body.headline || '').trim().slice(0, 240);
      const significance = String(body.significance || '').trim().slice(0, 1200);
      const sourceLabel = String(body.source_label || '').trim().slice(0, 120);
      const sourceUrl = String(body.source_url || '').trim();
      if (!headline || !significance || !sourceLabel || !isSafeHttpUrl(sourceUrl)) {
        return res.status(400).json({ ok: false, error: 'validation' });
      }
      const created = await sanityMutate([{
        create: {
          _type: 'treatmentUpdate',
          headline,
          category: 'Credible RP News',
          date: new Date().toISOString().slice(0, 10),
          significance,
          sourceLabel,
          sourceUrl,
          published: true
        }
      }]);
      return res.status(201).json({ ok: true, id: created.results?.[0]?.id });
    }

    return res.status(400).json({ ok: false, error: 'unknown_action' });
  } catch (err) {
    console.error('admin_manage POST error:', err.message);
    return res.status(502).json({ ok: false, error: 'sanity_error', message: 'Could not save changes to Sanity.io right now.' });
  }
};
