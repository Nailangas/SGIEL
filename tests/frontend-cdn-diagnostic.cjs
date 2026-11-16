'use strict';
// Review before the single authorized execution: node tests/frontend-cdn-diagnostic.cjs
// Presentation-only diagnostic. No HTTP server, bootstrap, real session, DB, form
// submission, screenshots, downloads, persistent browser profile or dependency changes.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const root = path.resolve(__dirname, '..');
const browserRoot = path.join(root, 'storage', 'playwright-browsers');
// Deliberately override inherited browser lookup; never fall back to a system browser.
process.env.PLAYWRIGHT_BROWSERS_PATH = browserRoot;
const { chromium } = require('playwright');
const origin = 'http://127.0.0.1:48761'; // Entirely synthetic; nothing listens here.
const started = Date.now();
const deadline = started + 24000;
let checks = 0;
let browser;
let watchdog;
let timedOut = false;
function check(ok, label, detail = '') {
  assert.ok(ok, `${label}${detail ? `: ${detail}` : ''}`);
  checks++;
  console.log(`PASS ${label}`);
}
function remaining(cap = 4000) {
  const ms = deadline - Date.now();
  assert.ok(ms > 0 && !timedOut, '24s total diagnostic deadline');
  return Math.max(1, Math.min(cap, ms));
}
function render(args) {
  const result = spawnSync('php', [
    '-d', 'display_errors=stderr', '-d', 'log_errors=0', '-d', 'error_reporting=-1', ...args,
  ], { cwd: root, encoding: 'utf8', timeout: remaining(3000), maxBuffer: 1024 * 1024 });
  check(!result.error && result.status === 0 && result.stderr === '',
    `isolated PHP render ${args[0]}`, result.error?.message || result.stderr || `exit ${result.status}`);
  check(result.stdout.includes('<!doctype html>'), `HTML document ${args[0]}`);
  return result.stdout;
}
// Exact URL -> exact local file mappings, never a path derived from a request URL.
const assets = new Map([
  ['/fixture/public/style.css', ['public/style.css', 'text/css']],
  ['/fixture/public/operational-overview.css', ['public/operational-overview.css', 'text/css']],
  ['/fixture/public/theme.js', ['public/theme.js', 'text/javascript']],
  ['/sgiel/public/style.css', ['public/style.css', 'text/css']],
  ['/sgiel/public/theme.js', ['public/theme.js', 'text/javascript']],
  ['/sgiel/public/kiosk-ui.css', ['public/kiosk-ui.css', 'text/css']],
  ['/sgiel/public/kiosk-ui.js', ['public/kiosk-ui.js', 'text/javascript']],
]);
const cdnHosts = new Set(['cdn.tailwindcss.com', 'cdnjs.cloudflare.com']);
function permittedCDN(url) {
  return url.protocol === 'https:' && cdnHosts.has(url.hostname)
    && !url.username && !url.password && (!url.port || url.port === '443');
}
async function main() {
  try {
    const executable = chromium.executablePath();
    const realBrowserRoot = fs.realpathSync(browserRoot);
    const realExecutable = fs.realpathSync(executable);
    const relative = path.relative(realBrowserRoot, realExecutable);
    check(relative !== '' && relative !== '..' && !relative.startsWith(`..${path.sep}`)
      && !path.isAbsolute(relative), 'Chromium confined to existing project browser root');

    const documents = new Map([
      ['/fixture/diagnostic-layout', render(['tests/fixtures/operational-overview.php', 'SuperAdmin', 'dashboard'])],
      ['/sgiel/diagnostic-login', render(['-r',
        "define('BASE_PATH', '/sgiel'); "
        + "function escape($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); } "
        + "function csrfToken() { return 'synthetic-csrf'; } "
        + "$error = ''; require 'views/auth/login.php';",
      ])],
      ['/sgiel/diagnostic-kiosk', render(['tests/ui01-markup.php', '--render', 'idle'])],
    ]);
    browser = await chromium.launch({ executablePath: realExecutable, headless: true, timeout: remaining(4000) });
    const context = await browser.newContext({
      viewport: { width: 1280, height: 900 }, serviceWorkers: 'block',
      acceptDownloads: false, colorScheme: 'light',
    });
    context.setDefaultTimeout(3000);
    context.setDefaultNavigationTimeout(7000);
    const loaded = new Set();
    const violations = [];
    const networkErrors = [];
    const pageErrors = [];
    const consoleProblems = [];
    let expectedWarnings = 0;
    // One fetch per hop, no retry. Handle redirects ourselves: Playwright routing
    // does not re-intercept every redirected request. Never auto-follow a Location.
    async function external(route, initial) {
      let current = initial;
      for (let hop = 0; hop <= 4; hop++) {
        const response = await context.request.get(current.href, {
          timeout: remaining(6000), maxRedirects: 0, maxRetries: 0,
        });
        try {
          const status = response.status();
          if ([301, 302, 303, 307, 308].includes(status)) {
            const location = response.headers().location;
            assert.ok(location && hop < 4, 'CDN redirect location and bounded chain');
            const next = new URL(location, current);
            assert.ok(permittedCDN(next) && next.hostname === initial.hostname,
              `CDN redirect must stay HTTPS on same allowed host: ${next.href}`);
            current = next;
            continue;
          }
          assert.ok(status >= 200 && status < 300, `CDN ${current.href} HTTP ${status}`);
          const body = await response.body();
          const headers = { ...response.headers() };
          // APIResponse.body() is decoded; do not advertise transport compression.
          delete headers['content-encoding'];
          delete headers['content-length'];
          delete headers['transfer-encoding'];
          loaded.add(initial.href);
          await route.fulfill({ status, headers, body });
          return;
        } finally { await response.dispose(); }
      }
    }
    await context.route('**/*', async route => {
      const request = route.request();
      const url = new URL(request.url());
      try {
        if (request.method() !== 'GET') {
          violations.push(`blocked method ${request.method()} ${url.href}`);
          await route.abort('blockedbyclient');
          return;
        }
        if (url.origin === origin && !url.search && !url.hash) {
          if (documents.has(url.pathname) && request.isNavigationRequest()) {
            await route.fulfill({ contentType: 'text/html; charset=utf-8', body: documents.get(url.pathname) });
            return;
          }
          const asset = assets.get(url.pathname);
          if (asset) {
            await route.fulfill({ contentType: asset[1], body: fs.readFileSync(path.join(root, asset[0])) });
            loaded.add(url.pathname);
            return;
          }
          // Browser-initiated favicon is not a product asset or a real request.
          if (url.pathname === '/favicon.ico') { await route.abort('blockedbyclient'); return; }
        }
        if (permittedCDN(url) && !request.isNavigationRequest()) {
          await external(route, url);
          return;
        }
        violations.push(`blocked URL ${url.href}`);
        await route.abort('blockedbyclient');
      } catch (error) {
        networkErrors.push(error.message);
        await route.abort('failed').catch(() => {});
      }
    });
    const page = await context.newPage();
    page.on('pageerror', error => pageErrors.push(error.message));
    page.on('console', message => {
      const text = message.text();
      if (message.type() === 'warning' && text.startsWith('cdn.tailwindcss.com should not be used in production.')) {
        expectedWarnings++;
        console.log('EXPECTED WARNING Tailwind Play CDN development-only / not for production');
      } else if (['warning', 'error'].includes(message.type())) {
        consoleProblems.push(`${message.type()}: ${text}`);
      }
    });
    page.on('requestfailed', request => {
      if (request.url() !== `${origin}/favicon.ico`) {
        networkErrors.push(`${request.method()} ${request.url()}: ${request.failure()?.errorText}`);
      }
    });
    // Defense in depth only: never exercise forms, clicks or real credentials.
    await page.addInitScript(() => {
      document.addEventListener('submit', event => event.preventDefault(), true);
    });
    for (const [name, documentPath, expectedAssets] of [
      ['layout', '/fixture/diagnostic-layout', ['/fixture/public/style.css', '/fixture/public/operational-overview.css', '/fixture/public/theme.js']],
      ['login', '/sgiel/diagnostic-login', ['/sgiel/public/style.css', '/sgiel/public/theme.js']],
      ['kiosk', '/sgiel/diagnostic-kiosk', ['/sgiel/public/kiosk-ui.css', '/sgiel/public/kiosk-ui.js']],
    ]) {
      loaded.clear();
      await page.goto(origin + documentPath, { waitUntil: 'load', timeout: remaining(7000) });
      check(await page.evaluate(() => window.tailwind?.config?.corePlugins?.preflight === false
        && window.tailwind.config.prefix === 'tw-' && window.tailwind.config.important === false),
      `${name} Tailwind config: preflight=false prefix=tw- important=false`);
      await page.evaluate(() => {
        const probe = document.createElement('div');
        probe.id = 'cdn-utility-probe';
        probe.className = 'tw-grid tw-grid-cols-2';
        // Absolute probe has no layout effect on the product under inspection.
        probe.style.cssText = 'position:absolute;left:0;top:0;width:200px;visibility:hidden';
        probe.innerHTML = '<span>A</span><span>B</span><i class="fa-solid fa-seedling"></i>';
        document.body.append(probe);
      });
      await page.waitForFunction(() => {
        const style = getComputedStyle(document.getElementById('cdn-utility-probe'));
        return style.display === 'grid' && style.gridTemplateColumns === '100px 100px';
      }, null, { timeout: remaining(3000) });
      check(true, `${name} injected tw-grid tw-grid-cols-2 computes grid / 100px 100px`);
      const font = await page.evaluate(async () => {
        const faces = await document.fonts.load('900 16px "Font Awesome 6 Free"', '\uf4d8');
        const icon = document.querySelector('#cdn-utility-probe i');
        const style = getComputedStyle(icon, '::before');
        return { loaded: faces.some(face => face.status === 'loaded'),
          available: document.fonts.check('900 16px "Font Awesome 6 Free"', '\uf4d8'),
          family: style.fontFamily, weight: style.fontWeight, content: style.content };
      });
      check(font.loaded && font.available && font.family.includes('Font Awesome 6 Free')
        && font.weight === '900' && (font.content === '"\uf4d8"' || font.content === "'\uf4d8'"),
      `${name} Font Awesome solid font loaded and seedling glyph mapped`, JSON.stringify(font));
      check(expectedAssets.every(asset => loaded.has(asset)), `${name} exact local CSS/JS assets loaded`);
      check(loaded.has('https://cdn.tailwindcss.com/'), `${name} actual Tailwind CDN script loaded`);
      if (name !== 'kiosk') {
        check(await page.evaluate(() => typeof window.toggleTheme === 'function'), `${name} local theme JS executed`);
      } else {
        check(await page.locator('#kioskKeypad').isVisible(), 'kiosk local JS revealed keypad');
        for (const width of [1280, 360]) {
          await page.setViewportSize({ width, height: 900 });
          const geometry = await page.locator('.kiosk-container').evaluate(element => {
            const guide = element.querySelector('.kiosk-guide').getBoundingClientRect();
            const controls = element.querySelector('.kiosk-controls').getBoundingClientRect();
            return { display: getComputedStyle(element).display,
              columns: getComputedStyle(element).gridTemplateColumns.split(' ').length,
              sideBySide: Math.abs(guide.top - controls.top) < 1 && controls.left >= guide.right - 1,
              stacked: controls.top >= guide.bottom - 1 && Math.abs(guide.left - controls.left) < 1,
              contained: document.documentElement.scrollWidth <= innerWidth };
          });
          check(geometry.display === 'grid' && geometry.columns === (width === 1280 ? 2 : 1)
            && (width === 1280 ? geometry.sideBySide : geometry.stacked),
          `kiosk ${width}px ${width === 1280 ? 'two columns' : 'stacked'}`, JSON.stringify(geometry));
          check(geometry.contained, `kiosk ${width}px no horizontal overflow`);
          const readable = await page.locator('#kioskDni, #kioskPin, .kiosk-actions button').evaluateAll(elements =>
            elements.length === 4 && elements.every(element => {
              const box = element.getBoundingClientRect();
              const style = getComputedStyle(element);
              return box.width > 0 && box.height >= 44 && box.left >= 0 && box.right <= innerWidth
                && style.visibility === 'visible' && style.display !== 'none' && Number(style.opacity) > 0
                && parseFloat(style.fontSize) >= 13;
            }));
          check(readable, `kiosk ${width}px two inputs and two submit buttons visible/readable (geometry only)`);
        }
        check(await page.locator('.kiosk-actions button').allTextContents().then(labels =>
          labels.map(label => label.trim()).join('|') === 'FICHAR ENTRADA (CU-13)|FICHAR SALIDA (CU-14)'),
        'kiosk both exact submit labels retained; neither submitted');
        check(await page.locator('#kioskDni').inputValue() === '' && await page.locator('#kioskPin').inputValue() === '',
          'kiosk credentials remain empty');
      }
      check(networkErrors.length === 0, `${name} no network failures`, networkErrors.join('; '));
      check(violations.length === 0, `${name} no application mutations or forbidden destinations`, violations.join('; '));
      check(pageErrors.length === 0, `${name} no page errors`, pageErrors.join('; '));
      check(consoleProblems.length === 0, `${name} no unexpected console warnings/errors`, consoleProblems.join('; '));
    }
    console.log(`INFO expected Tailwind development warnings: ${expectedWarnings}; not production-readiness evidence`);
    console.log(`CHECKS ${checks} FAILURES 0; synthetic presentation only, no live app/DB/auth/forms or visual approval; ${Date.now() - started}ms`);
  } finally {
    // Includes PHP, navigation, assertion, CDN and deadline failures.
    if (browser) await browser.close();
  }
}
// Global deadline also interrupts font loading and asynchronous route work. Closing
// the browser rejects outstanding page operations; no retry or second launch.
watchdog = setTimeout(() => {
  timedOut = true;
  console.error('FAIL 24s total diagnostic deadline exceeded');
  process.exitCode = 1;
  if (browser) browser.close().catch(error => console.error(`FAIL deadline cleanup: ${error.message}`));
}, Math.max(1, deadline - Date.now()));
main().catch(error => {
  console.error(`FAIL ${error.message}`);
  console.error(`CHECKS ${checks} FAILURES 1; diagnostic/infrastructure failure is not automatically a product defect`);
  process.exitCode = 1;
}).finally(() => clearTimeout(watchdog));
