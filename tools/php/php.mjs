#!/usr/bin/env node
/**
 * PHP CLI wrapper backed by PHP-WASM (@php-wasm/node).
 *
 * Usage:
 *   node tools/php/php.mjs <php-args...>
 *   e.g. node tools/php/php.mjs artisan migrate
 *        node tools/php/php.mjs tools/php/composer.phar install
 *
 * The runtime mounts the host filesystem, so PHP sees the real project
 * directories. Outbound TCP is bridged through a local WebSocket->TCP proxy,
 * so curl / stream sockets work for allowed hosts.
 */
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { spawn } from 'node:child_process';
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';

process.on('uncaughtException', (err) => {
  process.stderr.write(`${err?.stack || err}\n`);
  process.exit(1);
});
process.on('unhandledRejection', (err) => {
  process.stderr.write(`${err?.stack || err}\n`);
  process.exit(1);
});

const here = dirname(fileURLToPath(import.meta.url));
const projectRoot = process.env.PHP_WASM_ROOT || resolve(here, '..', '..');
const phpVersion = process.env.PHP_WASM_VERSION || '8.4';

const args = process.argv.slice(2);
if (args.length === 0) {
  process.stderr.write('usage: php.mjs <php-args...>\n');
  process.exit(2);
}

const php = new PHP(
  await loadNodeRuntime(phpVersion, {
    emscriptenOptions: { processId: process.pid },
  })
);
useHostFilesystem(php);

// Quiet deprecations / keep errors out of output buffers (read per-execution via -c).
php.writeFile(
  '/internal/shared/php.ini',
  '[PHP]\ndisplay_errors = Off\nlog_errors = On\nerror_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT\n'
);

// Bridge popen()/proc_open() to real host processes (git, unzip, ...).
await php.setSpawnHandler((command, args = []) => {
  const opts = {
    cwd: process.cwd(),
    env: process.env,
    stdio: ['pipe', 'pipe', 'pipe'],
  };
  if (Array.isArray(command)) {
    return spawn(command[0], [...command.slice(1), ...args], opts);
  }
  if (!args || args.length === 0) {
    // A raw shell command string (may contain pipes/redirections).
    return spawn(command, { ...opts, shell: true });
  }
  return spawn(command, args, opts);
});

const env = { ...process.env };
// Keep composer cache inside the workspace so it persists.
env.COMPOSER_HOME = env.COMPOSER_HOME || resolve(projectRoot, '.cache', 'composer');
env.COMPOSER_CACHE_DIR = env.COMPOSER_CACHE_DIR || resolve(projectRoot, '.cache', 'composer', 'cache');

const response = await php.cli(['php', ...args], {
  cwd: process.cwd(),
  env,
});

const forward = (readable, sink) =>
  readable.pipeTo(
    new WritableStream({
      write(chunk) {
        sink.write(chunk);
      },
    })
  );

await Promise.all([
  forward(response.stdout, process.stdout),
  forward(response.stderr, process.stderr),
]);

const exitCode = await response.exitCode;
process.exit(exitCode ?? 0);
