const { isSanityConfigured, sanityMutate } = require('./_lib/sanity');
const { applyCors } = require('./_lib/auth');

function escHtml(s) {
  return String(s || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function isSafeWebhookUrl(rawUrl) {
  try {
    const u = new URL(rawUrl);
    if (u.protocol !== 'https:') return false;
    const host = (u.hostname || '').toLowerCase();
    if (!host || host === 'localhost' || host.endsWith('.local') || host.endsWith('.internal')) return false;
    // Block literal private / loopback / link-local IPv4 ranges
    if (/^(127\.|10\.|192\.168\.|169\.254\.|0\.|172\.(1[6-9]|2\d|3[0-1])\.)/.test(host)) return false;
    return true;
  } catch (e) {
    return false;
  }
}

module.exports = async (req, res) => {
  applyCors(req, res, 'POST, OPTIONS');

  if (req.method === 'OPTIONS') {
    return res.status(200).end();
  }

  if (req.method !== 'POST') {
    return res.status(405).json({ error: 'method_not_allowed' });
  }

  const body = (req.body && typeof req.body === 'object' && !Array.isArray(req.body)) ? req.body : {};

  // Simple automated bot honeypot check
  if (String(body.website_url || body.hp_field || '').trim()) {
    return res.status(400).json({ ok: false, error: 'invalid_submission' });
  }

  const name = String(body.name || '').trim();
  const email = String(body.email || '').trim();
  const subject = String(body.subject || '').trim();
  const message = String(body.message || '').trim();

  const errors = {};
  if (!name || name.length > 190) errors.name = 'Name is required (max 190 characters).';
  if (!email || email.length > 254 || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
    errors.email = 'A valid email address is required.';
  }
  if (!subject || subject.length > 160) errors.subject = 'Subject is required (max 160 characters).';
  if (!message || message.length < 10 || message.length > 4000) {
    errors.message = 'Message must be between 10 and 4,000 characters.';
  }

  const isJson = (req.headers['accept'] || '').includes('application/json') ||
    (req.headers['content-type'] || '').includes('application/json');

  if (Object.keys(errors).length > 0) {
    if (isJson) {
      return res.status(422).json({ ok: false, error: 'validation', fields: errors });
    }
    return res.status(422).send(`
      <!DOCTYPE html>
      <html lang="en">
      <head>
        <meta charset="utf-8">
        <title>Form Error | RP Beyond Limits</title>
        <link rel="stylesheet" href="/assets/css/styles.css">
      </head>
      <body>
        <main class="container" style="padding-top:4rem">
          <div class="state">
            <h1 style="color:var(--navy-800)">Please check your submission</h1>
            <p>${Object.values(errors).map(escHtml).join('<br>')}</p>
            <p><a class="btn btn-primary" href="/about/contact/">← Back to Help &amp; Contact</a></p>
          </div>
        </main>
      </body>
      </html>
    `);
  }

  // Truthful delivery: save to Sanity.io supportTicket and/or forward to SUPPORT_WEBHOOK_URL.
  const webhookUrl = (process.env.SUPPORT_WEBHOOK_URL || '').trim();
  const hasWebhook = Boolean(webhookUrl && isSafeWebhookUrl(webhookUrl));
  const hasSanity = isSanityConfigured();

  if (!hasWebhook && !hasSanity) {
    const msg = 'Online support form delivery is not connected on this deployment yet. Nothing was sent. Please use the Copy message button on the Help & Contact page to keep your message.';
    if (isJson) {
      return res.status(503).json({
        ok: false,
        error: 'delivery_not_configured',
        message: msg
      });
    }
    return res.status(503).send(`
      <!DOCTYPE html>
      <html lang="en">
      <head>
        <meta charset="utf-8">
        <title>Delivery Not Yet Active | RP Beyond Limits</title>
        <link rel="stylesheet" href="/assets/css/styles.css">
      </head>
      <body>
        <main class="container" style="padding-top:4rem">
          <div class="state">
            <h1 style="color:var(--navy-800)">Message not sent yet</h1>
            <p>${escHtml(msg)}</p>
            <p><a class="btn btn-primary" href="/about/contact/">← Return to Help &amp; Contact</a></p>
          </div>
        </main>
      </body>
      </html>
    `);
  }

  try {
    if (hasSanity) {
      await sanityMutate([{
        create: {
          _type: 'supportTicket',
          name,
          email,
          subject,
          message,
          status: 'new',
          receivedAt: new Date().toISOString()
        }
      }]);
    }
    if (hasWebhook) {
      const controller = new AbortController();
      const timeout = setTimeout(() => controller.abort(), 6000);
      try {
        const upstream = await fetch(webhookUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          signal: controller.signal,
          body: JSON.stringify({
            name,
            email,
            subject,
            message,
            received_at: new Date().toISOString()
          })
        });
        if (!upstream.ok) throw new Error('Upstream status ' + upstream.status);
      } finally {
        clearTimeout(timeout);
      }
    }
    if (isJson) {
      return res.status(200).json({
        ok: true,
        message: 'Your message has been delivered to our support queue.'
      });
    }
    return res.status(200).send(`
      <!DOCTYPE html>
      <html lang="en">
      <head>
        <meta charset="utf-8">
        <title>Message Sent | RP Beyond Limits</title>
        <link rel="stylesheet" href="/assets/css/styles.css">
      </head>
      <body>
        <main class="container" style="padding-top:4rem">
          <div class="state">
            <h1 style="color:var(--navy-800)">Message sent</h1>
            <p>Thank you, ${escHtml(name)}. Your message was delivered to our support queue.</p>
            <p><a class="btn btn-primary" href="/">Back to home</a></p>
          </div>
        </main>
      </body>
      </html>
    `);
  } catch (err) {
    const failMsg = 'We could not deliver your message right now. Nothing was sent. Please copy your message and try again later.';
    if (isJson) {
      return res.status(502).json({ ok: false, error: 'delivery_failed', message: failMsg });
    }
    return res.status(502).send(`
      <!DOCTYPE html>
      <html lang="en">
      <head>
        <meta charset="utf-8">
        <title>Delivery Failed | RP Beyond Limits</title>
        <link rel="stylesheet" href="/assets/css/styles.css">
      </head>
      <body>
        <main class="container" style="padding-top:4rem">
          <div class="state">
            <h1 style="color:var(--navy-800)">Message not delivered</h1>
            <p>${escHtml(failMsg)}</p>
            <p><a class="btn btn-primary" href="/about/contact/">← Back to Help &amp; Contact</a></p>
          </div>
        </main>
      </body>
      </html>
    `);
  }
};
