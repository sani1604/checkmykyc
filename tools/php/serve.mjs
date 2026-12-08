#!/usr/bin/env node
/**
 * Laravel dev server bridge: Node HTTP → PHP-WASM → public/index.php.
 *
 *   node tools/php/serve.mjs   (PORT env, default 8000)
 *
 * Static files under public/ are served directly; everything else runs
 * through Laravel. The public origin (https://{port}-{sandboxId}.e2b.app)
 * is reconstructed from preview-proxy headers so generated URLs — assets,
 * links, redirects, signed email URLs — always match what the browser sees.
 */
import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';

const here = path.dirname(fileURLToPath(import.meta.url));
const projectRoot = process.env.PHP_WASM_ROOT || path.resolve(here, '..', '..');
const publicRoot = path.join(projectRoot, 'public');
const port = Number(process.env.PORT || 8000);

const MIME = {
  '.html': 'text/html; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.js': 'application/javascript; charset=utf-8',
  '.mjs': 'application/javascript; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.gif': 'image/gif',
  '.webp': 'image/webp',
  '.ico': 'image/x-icon',
  '.woff': 'font/woff',
  '.woff2': 'font/woff2',
  '.ttf': 'font/ttf',
  '.map': 'application/json',
  '.txt': 'text/plain; charset=utf-8',
  '.xml': 'application/xml',
  '.pdf': 'application/pdf',
};

const php = new PHP(
  await loadNodeRuntime('8.4', { emscriptenOptions: { processId: process.pid } })
);
useHostFilesystem(php);

// Quiet deprecations / keep errors out of response buffers.
php.writeFile(
  '/internal/shared/php.ini',
  '[PHP]\ndisplay_errors = Off\nlog_errors = On\nerror_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT\n'
);

await php.setSpawnHandler((command, args = []) => {
  const opts = { cwd: projectRoot, env: process.env, stdio: ['pipe', 'pipe', 'pipe'] };
  if (Array.isArray(command)) return spawn(command[0], [...command.slice(1), ...args], opts);
  if (!args || args.length === 0) return spawn(command, { ...opts, shell: true });
  return spawn(command, args, opts);
});

import { spawn } from 'node:child_process';

function readBody(req) {
  return new Promise((resolve, reject) => {
    const chunks = [];
    req.on('data', (c) => chunks.push(c));
    req.on('end', () => resolve(Buffer.concat(chunks)));
    req.on('error', reject);
  });
}

const server = http.createServer(async (req, res) => {
  try {
    const url = new URL(req.url, `http://${req.headers.host || 'localhost'}`);
    const pathname = decodeURIComponent(url.pathname);

    // Static files from public/ (skip PHP scripts).
    const candidate = path.normalize(path.join(publicRoot, pathname));
    if (
      candidate.startsWith(publicRoot) &&
      pathname !== '/' &&
      fs.existsSync(candidate) &&
      fs.statSync(candidate).isFile() &&
      !candidate.endsWith('.php')
    ) {
      const ext = path.extname(candidate).toLowerCase();
      res.writeHead(200, {
        'content-type': MIME[ext] || 'application/octet-stream',
        'cache-control': 'no-cache',
      });
      res.end(fs.readFileSync(candidate));
      return;
    }

    const body = ['GET', 'HEAD'].includes(req.method) ? Buffer.alloc(0) : await readBody(req);

    // ── Public origin reconstruction ────────────────────────────────────────
    // The platform proxies https://{port}-{sandboxId}.e2b.app → this server.
    // Proxies may rewrite Host to 127.0.0.1 and/or drop X-Forwarded-* headers;
    // Laravel builds absolute URLs (assets, links, redirects) from them, so a
    // wrong origin makes the browser load http://127.0.0.1:8000/... — mixed
    // content on the https preview and a machine that isn't the sandbox
    // (page shows as unstyled text with dead links). Reconstruct the origin.
    const sandboxId = process.env.E2B_SANDBOX_ID || '';
    const previewHost = sandboxId ? `${port}-${sandboxId}.e2b.app` : '';
    const rawHost = String(req.headers.host || `localhost:${port}`).trim();
    const fwdHost = String(req.headers['x-forwarded-host'] || '').split(',')[0].trim();
    const internalHost = /^(127\.0\.0\.1|localhost|0\.0\.0\.0|\[::1\])(:\d+)?$/i;

    let host;
    if (fwdHost) {
      host = fwdHost; // explicit forwarded host always wins (incl. internal test override)
    } else if (rawHost && !internalHost.test(rawHost)) {
      host = rawHost; // proxy preserved the public Host
    } else {
      host = previewHost || rawHost || `localhost:${port}`; // rewrite internal → preview origin
    }

    // NOTE: never send a bare HTTPS key to php.run — its merge turns any
    // value into "on". Scheme reaches PHP via X-Forwarded-Proto only.
    const fwdProto = String(req.headers['x-forwarded-proto'] || '')
      .split(',')[0]
      .trim();
    const isHttps = fwdProto === 'https' || /\.e2b\.app$/i.test(host);

    // Normalised header set for PHP: one coherent origin, no stale port.
    const outboundHeaders = {
      ...req.headers,
      host,
      'x-forwarded-host': host,
      'x-forwarded-proto': isHttps ? 'https' : 'http',
    };
    delete outboundHeaders['x-forwarded-port'];

    const serverVars = {
      REQUEST_METHOD: req.method,
      REQUEST_URI: req.url,
      QUERY_STRING: url.search.replace(/^\?/, ''),
      SCRIPT_NAME: '/index.php',
      SCRIPT_FILENAME: path.join(publicRoot, 'index.php'),
      DOCUMENT_ROOT: publicRoot,
      SERVER_PROTOCOL: 'HTTP/1.1',
      SERVER_SOFTWARE: 'checkmykyc-php-wasm-bridge',
      SERVER_NAME: host.split(':')[0],
      // getPort() falls back to SERVER_PORT only when no Host header exists;
      // scheme-aware default (443/80) covers the preview, keep the real port
      // for plain-http internal access.
      SERVER_PORT: String(isHttps ? 443 : port),
      REMOTE_ADDR: req.socket.remoteAddress || '127.0.0.1',
      HTTP_HOST: host,
      CONTENT_TYPE: req.headers['content-type'] || '',
      CONTENT_LENGTH: String(body.length),
    };
    for (const [key, value] of Object.entries(outboundHeaders)) {
      if (['content-type', 'content-length', 'host'].includes(key)) continue;
      serverVars['HTTP_' + key.toUpperCase().replace(/-/g, '_')] = Array.isArray(value)
        ? value.join(', ')
        : String(value);
    }
    // Force Symfony's host/port/scheme precedence chain onto the origin we
    // reconstructed (x-forwarded-host → port parsed from it / scheme default).
    serverVars['HTTP_HOST'] = host;
    serverVars['HTTP_X_FORWARDED_HOST'] = host;
    serverVars['HTTP_X_FORWARDED_PROTO'] = isHttps ? 'https' : 'http';

    const response = await php.run({
      scriptPath: path.join(publicRoot, 'index.php'),
      relativeUri: req.url,
      method: req.method,
      headers: outboundHeaders,
      body: new Uint8Array(body),
      env: {
        ...process.env,
        APP_URL: `${isHttps ? 'https' : 'http'}://${host}`,
      },
      $_SERVER: serverVars,
    });

    const headers = {};
    for (const [name, values] of Object.entries(response.headers || {})) {
      headers[name] = values;
    }
    res.writeHead(response.httpStatusCode || 200, headers);
    res.end(Buffer.from(response.bytes));
  } catch (err) {
    console.error('[serve] error:', err);
    res.writeHead(500, { 'content-type': 'text/plain; charset=utf-8' });
    res.end('Internal Server Error\n' + (process.env.APP_DEBUG === 'true' ? String(err?.stack || err) : ''));
  }
});

server.listen(port, '0.0.0.0', () => {
  console.log(`[serve] Laravel on http://0.0.0.0:${port} (PHP-WASM)`);
});
