#!/usr/bin/env node
/**
 * Local SMTP mail catcher + web UI.
 *
 *   SMTP  : 0.0.0.0:1025  (Laravel MAIL_HOST/MAIL_PORT point here)
 *   Web UI: 0.0.0.0:8025  (browse captured emails)
 *
 * Messages are stored as JSON in .cache/mail/.
 */
import net from 'node:net';
import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const root = process.env.MAIL_DIR || path.resolve(here, '..', '..', '.cache', 'mail');
fs.mkdirSync(root, { recursive: true });

const SMTP_PORT = Number(process.env.SMTP_PORT || 1025);
const UI_PORT = Number(process.env.MAIL_UI_PORT || 8025);

// ---------- MIME helpers (enough for Laravel Swift messages) ----------

function decodeQuotedPrintable(input) {
  return input
    .replace(/=\r?\n/g, '')
    .replace(/=([0-9A-Fa-f]{2})/g, (_, hex) => String.fromCharCode(parseInt(hex, 16)));
}

function decodeHeaderValue(value) {
  return value
    .replace(/=\?([^?]+)\?([BbQq])\?([^?]*)\?=/g, (m, charset, enc, text) => {
      try {
        if (enc.toUpperCase() === 'B') {
          return Buffer.from(text, 'base64').toString('utf8');
        }
        return decodeQuotedPrintable(text.replace(/_/g, ' '));
      } catch {
        return m;
      }
    })
    .trim();
}

function extractPart(raw, contentType) {
  // Walk multipart segments looking for the requested content type.
  const boundaryMatch = /boundary="?([^";]+)"?/i.exec(raw);
  if (!boundaryMatch) return null;
  const boundary = boundaryMatch[1];
  const segments = raw.split('--' + boundary);
  for (const seg of segments) {
    if (new RegExp(`content-type:\\s*${contentType}`, 'i').test(seg)) {
      const idx = seg.search(/\r?\n\r?\n/);
      if (idx === -1) continue;
      let body = seg.slice(idx).replace(/^\r?\n\r?\n/, '');
      if (/content-transfer-encoding:\s*quoted-printable/i.test(seg)) {
        body = decodeQuotedPrintable(body);
      } else if (/content-transfer-encoding:\s*base64/i.test(seg)) {
        body = Buffer.from(body.replace(/\s+/g, ''), 'base64').toString('utf8');
      }
      return body.replace(/\s+$/, '');
    }
  }
  return null;
}

function parseMessage(raw) {
  const splitIdx = raw.search(/\r?\n\r?\n/);
  const headerBlock = splitIdx === -1 ? raw : raw.slice(0, splitIdx);
  const body = splitIdx === -1 ? '' : raw.slice(splitIdx).replace(/^\r?\n\r?\n/, '');

  const headers = {};
  const unfolded = headerBlock.replace(/\r?\n[ \t]+/g, ' ');
  for (const line of unfolded.split(/\r?\n/)) {
    const idx = line.indexOf(':');
    if (idx > 0) headers[line.slice(0, idx).toLowerCase()] = line.slice(idx + 1).trim();
  }

  let html = null;
  let text = null;
  if (/multipart\//i.test(headers['content-type'] || '')) {
    html = extractPart(raw, 'text/html');
    text = extractPart(raw, 'text/plain');
  } else if (/text\/html/i.test(headers['content-type'] || '')) {
    html = body;
  } else {
    text = body;
  }

  return {
    from: decodeHeaderValue(headers.from || ''),
    to: decodeHeaderValue(headers.to || ''),
    subject: decodeHeaderValue(headers.subject || '(no subject)'),
    date: headers.date || new Date().toUTCString(),
    html,
    text: (text || '').trim(),
    raw,
  };
}

// ---------- SMTP server ----------

const messages = [];

function loadExisting() {
  messages.length = 0;
  for (const file of fs.readdirSync(root).filter((f) => f.endsWith('.json')).sort()) {
    try {
      messages.push(JSON.parse(fs.readFileSync(path.join(root, file), 'utf8')));
    } catch {
      /* skip corrupt */
    }
  }
}
loadExisting();

function persist(msg) {
  const file = path.join(root, `${msg.id}.json`);
  fs.writeFileSync(file, JSON.stringify(msg, null, 2));
  fs.writeFileSync(path.join(root, `${msg.id}.eml`), msg.raw);
}

const smtp = net.createServer((socket) => {
  let buffer = '';
  let state = 'greeting';
  let dataMode = false;
  let rawData = '';

  socket.write('220 checkyourkyc.local ESMTP ready\r\n');

  socket.on('data', (chunk) => {
    buffer += chunk.toString('utf8');

    if (dataMode) {
      const endIdx = buffer.indexOf('\r\n.\r\n');
      if (endIdx !== -1) {
        rawData += buffer.slice(0, endIdx);
        buffer = buffer.slice(endIdx + 5);
        dataMode = false;

        const msg = {
          id: String(Date.now()) + '-' + Math.random().toString(36).slice(2, 8),
          received_at: new Date().toISOString(),
          ...parseMessage(rawData),
        };
        messages.unshift(msg);
        persist(msg);
        console.log(`[mail] captured: "${msg.subject}" -> ${msg.to}`);
        socket.write('250 OK: queued\r\n');
      } else {
        rawData += buffer;
        buffer = '';
      }
      return;
    }

    let idx;
    while ((idx = buffer.search(/\r?\n/)) !== -1) {
      const line = buffer.slice(0, idx).replace(/\r?\n$/, '');
      buffer = buffer.slice(idx + (/^\r/.test(buffer.slice(idx)) ? 2 : 1));
      if (line === '') continue;

      const upper = line.toUpperCase();
      if (upper.startsWith('EHLO') || upper.startsWith('HELO')) {
        socket.write('250-checkyourkyc.local\r\n250-8BITMIME\r\n250 SIZE 10485760\r\n');
      } else if (upper.startsWith('MAIL FROM') || upper.startsWith('RCPT TO')) {
        socket.write('250 OK\r\n');
      } else if (upper.startsWith('DATA')) {
        dataMode = true;
        rawData = '';
        socket.write('354 End data with <CR><LF>.<CR><LF>\r\n');
      } else if (upper.startsWith('RSET')) {
        socket.write('250 OK\r\n');
      } else if (upper.startsWith('NOOP')) {
        socket.write('250 OK\r\n');
      } else if (upper.startsWith('QUIT')) {
        socket.write('221 bye\r\n');
        socket.end();
      } else if (upper.startsWith('AUTH')) {
        socket.write('235 Authentication successful\r\n');
      } else {
        socket.write('250 OK\r\n');
      }
    }
  });

  socket.on('error', () => socket.destroy());
});

smtp.listen(SMTP_PORT, '0.0.0.0', () => console.log(`[mail] SMTP catcher on 0.0.0.0:${SMTP_PORT}`));

// ---------- Web UI ----------

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const ui = http.createServer((req, res) => {
  const url = new URL(req.url, 'http://localhost');

  if (req.method === 'DELETE' && url.pathname.startsWith('/api/')) {
    const id = url.pathname.slice(4);
    const idx = messages.findIndex((m) => m.id === id);
    if (idx !== -1) {
      messages.splice(idx, 1);
      for (const ext of ['json', 'eml']) {
        try { fs.unlinkSync(path.join(root, `${id}.${ext}`)); } catch { /* ignore */ }
      }
    }
    res.writeHead(204).end();
    return;
  }

  if (url.pathname === '/' || url.pathname === '') {
    const rows = messages.map((m) => `
      <tr>
        <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-400">${esc(new Date(m.received_at).toLocaleTimeString())}</td>
        <td class="px-4 py-3 text-sm font-medium text-slate-800"><a class="hover:text-indigo-600 hover:underline" href="/${esc(m.id)}">${esc(m.subject)}</a></td>
        <td class="px-4 py-3 text-sm text-slate-500">${esc(m.to)}</td>
        <td class="px-4 py-3 text-sm text-slate-400">${esc(m.from)}</td>
      </tr>`).join('');
    res.writeHead(200, { 'content-type': 'text/html; charset=utf-8' }).end(`<!doctype html>
<html><head><meta charset="utf-8"><meta http-equiv="refresh" content="5"><title>Mail Catcher — CheckYourKYC</title>
<style>
 body{font-family:ui-sans-serif,system-ui,sans-serif;background:#f1f5f9;margin:0;color:#0f172a}
 .wrap{max-width:1000px;margin:32px auto;padding:0 16px}
 h1{font-size:20px;display:flex;align-items:center;gap:8px}
 table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.08)}
 th{background:#f8fafc;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:#94a3b8;padding:10px 16px}
 a{color:inherit;text-decoration:none}
 .badge{background:#e0e7ff;color:#4338ca;border-radius:999px;padding:2px 10px;font-size:12px;font-weight:600}
</style></head>
<body><div class="wrap">
 <h1>📬 Mail Catcher <span class="badge">${messages.length} messages</span></h1>
 <p style="color:#64748b;font-size:13px">Laravel SMTP → 127.0.0.1:1025 · auto-refreshes every 5s</p>
 <table><thead><tr><th>Time</th><th>Subject</th><th>To</th><th>From</th></tr></thead>
 <tbody>${rows || '<tr><td colspan="4" style="padding:32px;text-align:center;color:#94a3b8">No emails yet — register a account or trigger a notification.</td></tr>'}</tbody></table>
</div></body></html>`);
    return;
  }

  const id = url.pathname.slice(1);
  const msg = messages.find((m) => m.id === id);
  if (!msg) { res.writeHead(404).end('Not found'); return; }

  const body = msg.html
    ? `<iframe sandbox="allow-same-origin" style="width:100%;min-height:480px;border:1px solid #e2e8f0;border-radius:8px;background:#fff" srcdoc="${esc(msg.html)}"></iframe>
       <details style="margin-top:12px"><summary class="text-sm text-slate-500 cursor-pointer">Plain text</summary>
       <pre style="white-space:pre-wrap;background:#fff;padding:16px;border-radius:8px;font-size:13px;color:#475569">${esc(msg.text)}</pre></details>`
    : `<pre style="white-space:pre-wrap;background:#fff;padding:16px;border-radius:8px;font-size:13px;color:#475569">${esc(msg.text || msg.raw)}</pre>`;

  res.writeHead(200, { 'content-type': 'text/html; charset=utf-8' }).end(`<!doctype html>
<html><head><meta charset="utf-8"><title>${esc(msg.subject)} — Mail Catcher</title>
<style>
 body{font-family:ui-sans-serif,system-ui,sans-serif;background:#f1f5f9;margin:0;color:#0f172a}
 .wrap{max-width:900px;margin:32px auto;padding:0 16px}
 .card{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 3px rgba(0,0,0,.08)}
 h1{font-size:18px;margin:0 0 4px}
 .meta{font-size:13px;color:#64748b;display:grid;gap:2px;margin:12px 0 20px}
 a.back{color:#4f46e5;font-size:14px;text-decoration:none}
 button{background:#fee2e2;color:#b91c1c;border:0;border-radius:8px;padding:6px 12px;font-size:13px;cursor:pointer}
</style></head>
<body><div class="wrap">
 <a class="back" href="/">← All messages</a>
 <div class="card" style="margin-top:12px">
  <div style="display:flex;justify-content:space-between;align-items:start;gap:12px">
   <div><h1>${esc(msg.subject)}</h1>
   <div class="meta">
     <div><strong>From:</strong> ${esc(msg.from)}</div>
     <div><strong>To:</strong> ${esc(msg.to)}</div>
     <div><strong>Date:</strong> ${esc(msg.date)}</div>
   </div></div>
   <button onclick="fetch('/${esc(msg.id)}',{method:'DELETE'}).then(()=>location.href='/')">Delete</button>
  </div>
  ${body}
 </div>
</div></body></html>`);
});

ui.listen(UI_PORT, '0.0.0.0', () => console.log(`[mail] web UI on http://0.0.0.0:${UI_PORT}`));
