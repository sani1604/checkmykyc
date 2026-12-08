// Local stand-in for api.sandbox.co.in — outbound egress to that host is
// blocked from this sandbox, so live smoke tests run against this mock.
// Wire format mirrors the documented sandbox PAN-verify contract exactly.
//
//   node tools/php/mock-sandbox.mjs        (PORT=8100 default)
//
// Rules: valid-format PANs verify unless they start with ZZZZZ or equal
// AAAAA0000A (test fixtures for the "invalid" path).

import http from 'node:http';
import { randomUUID } from 'node:crypto';

const PORT = Number(process.env.MOCK_PORT || 8100);

const PAN_RE = /^[A-Z]{5}[0-9]{4}[A-Z]$/;

function verificationBody(input) {
  const pan = String(input.pan || '').toUpperCase();
  const formatOk = PAN_RE.test(pan);
  const denied = pan === 'AAAAA0000A' || pan.startsWith('ZZZZZ');
  const valid = formatOk && !denied;

  return {
    code: 200,
    timestamp: new Date().toISOString(),
    transaction_id: randomUUID(),
    data: {
      pan,
      category: 'Individual',
      status: valid ? 'valid' : 'invalid',
      status_code: valid ? 'E' : 'I',
      status_description: valid
        ? 'PAN is valid and details match'
        : 'PAN not found or details mismatch',
      remarks: valid ? '' : 'Name / date of birth do not match PAN records',
      name_as_per_pan_match: valid,
      date_of_birth_match: valid,
      aadhaar_seeding_status: valid ? 'linked' : 'not_checked',
    },
  };
}

const server = http.createServer((req, res) => {
  const send = (status, body) => {
    res.writeHead(status, { 'content-type': 'application/json' });
    res.end(JSON.stringify(body));
  };

  // Humans landing here by accident (this port is an API mock, not the site).
  if (req.method === 'GET' && (req.url === '/' || req.url === '')) {
    const site = process.env.E2B_SANDBOX_ID
      ? `https://8000-${process.env.E2B_SANDBOX_ID}.e2b.app`
      : 'http://127.0.0.1:8000';
    res.writeHead(200, { 'content-type': 'text/html; charset=utf-8' });
    res.end(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>Sandbox mock API</title></head>
<body style="font-family:system-ui;max-width:40rem;margin:4rem auto;padding:0 1rem;color:#1e293b">
<h1>Sandbox mock API (port 8100)</h1>
<p>This is the local stand-in for <code>api.sandbox.co.in</code> — not the website.</p>
<p>The CheckYourKYC site lives here: <a href="${site}">${site}</a></p>
<p>API endpoint on the site: <code>POST /v1/kyc/pan/verify</code></p>
</body></html>`);
    return;
  }

  if (req.method !== 'POST' || !req.url.includes('/kyc/pan/verify')) {
    return send(404, { code: 404, message: 'Not found' });
  }

  const apiKey = req.headers['x-api-key'];
  const authorization = req.headers['authorization'];
  const apiVersion = req.headers['x-api-version'];
  if (!apiKey || !authorization) {
    return send(401, { code: 401, message: 'Unauthorized: x-api-key and Authorization headers required' });
  }
  if (apiVersion !== '1.0.0') {
    return send(400, { code: 400, message: 'Unsupported x-api-version' });
  }

  let raw = '';
  req.on('data', (chunk) => (raw += chunk));
  req.on('end', () => {
    let input = {};
    try {
      input = JSON.parse(raw || '{}');
    } catch {
      return send(400, { code: 400, message: 'Invalid JSON body' });
    }
    if (input['@entity'] !== 'in.co.sandbox.kyc.pan_verification.request') {
      return send(400, { code: 400, message: 'Invalid @entity' });
    }
    if (input.consent !== 'Y') {
      return send(400, { code: 400, message: 'Consent is required (consent=Y)' });
    }
    return send(200, verificationBody(input));
  });
});

server.listen(PORT, '0.0.0.0', () => {
  console.log(`mock-sandbox: api.sandbox.co.in stand-in listening on :${PORT}`);
});
