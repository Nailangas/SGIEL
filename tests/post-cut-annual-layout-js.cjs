'use strict';
// Synthetic isolated annual rendering, not production authentication or controller coverage.
const http = require('node:http');
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const { chromium } = require('playwright');
const launchOptions = require('./helpers/browser-launch.cjs');
const root = path.resolve(__dirname, '..');
const publicRoot = fs.realpathSync(path.join(root, 'public'));
const mime = {'.js':'text/javascript', '.css':'text/css', '.woff2':'font/woff2', '.woff':'font/woff', '.ttf':'font/ttf', '.svg':'image/svg+xml', '.png':'image/png'};
const server = http.createServer((req, res) => {
  if (req.method !== 'GET') { res.writeHead(405, {Allow:'GET'}); return res.end(); }
  const url = new URL(req.url, 'http://127.0.0.1');
  if (url.search) { res.writeHead(404); return res.end(); }
  if (url.pathname === '/SGIEL/memoria-anual') {
    const result = spawnSync('php', ['tests/fixtures/post-cut-annual-layout-js.php'], {cwd:root, encoding:'utf8', timeout:5000});
    if (result.status !== 0 || result.stderr) { res.writeHead(500); return res.end('Fixture render failed'); }
    res.writeHead(200, {'Content-Type':'text/html; charset=utf-8'}); return res.end(result.stdout);
  }
  if (!url.pathname.startsWith('/SGIEL/public/')) { res.writeHead(404); return res.end(); }
  try {
    const file = fs.realpathSync(path.join(publicRoot, decodeURIComponent(url.pathname.slice('/SGIEL/public/'.length))));
    if (!file.startsWith(publicRoot + path.sep) || !fs.statSync(file).isFile()) throw new Error('outside public');
    res.writeHead(200, {'Content-Type':mime[path.extname(file).toLowerCase()] || 'application/octet-stream'});
    return fs.createReadStream(file).pipe(res);
  } catch { res.writeHead(404); return res.end(); }
});
(async () => {
  let browser, errors = 0, failed = false;
  const timer = setTimeout(() => { console.error('FAIL TIMEOUT'); process.exit(1); }, 45000);
  try {
    await new Promise((resolve, reject) => { server.once('error', reject); server.listen(0, '127.0.0.1', resolve); });
    const origin = `http://127.0.0.1:${server.address().port}`;
    browser = await chromium.launch({headless:true, ...launchOptions()});
    for (const [label, viewport] of [['desktop', {width:1280, height:800}], ['mobile', {width:390, height:844}]]) {
      const context = await browser.newContext({viewport, serviceWorkers:'block', acceptDownloads:false});
      context.setDefaultNavigationTimeout(15000);
      let pageErrors = 0, blocked = 0, resourceFailures = 0;
      await context.route('**/*', route => {
        const req = route.request(); const url = new URL(req.url());
        if (url.origin !== origin || req.method() !== 'GET' || url.search) {
          blocked++; console.log(`BLOCKED ${label} ${url.origin === origin ? 'local' : 'external'} ${req.resourceType()}`); return route.abort();
        }
        return route.continue();
      });
      const page = await context.newPage();
      page.on('pageerror', error => {
        errors++; pageErrors++;
        const message = String(error.message).replace(/https?:\/\/[^\s)]+/g, '[url]');
        console.error(`PAGEERROR ${label} ${error.name}: ${message}`);
        for (const line of String(error.stack || '').split('\n').slice(1)) {
          const match = line.match(/(?:https?:\/\/[^/\s]+)?(\/[^\s?:)]+)(?:\?[^\s):]*)?:(\d+):(\d+)/);
          if (match) console.error(`  ${match[1]}:${match[2]}:${match[3]}`);
        }
      });
      page.on('response', response => { if (response.status() >= 400) { resourceFailures++; console.log(`HTTP_FAILURE ${label} ${response.status()} ${new URL(response.url()).pathname}`); } });
      const response = await page.goto(`${origin}/SGIEL/memoria-anual`, {waitUntil:'load'});
      await page.waitForTimeout(1000);
      const heading = await page.locator('.page-module-title').innerText();
      const ok = response && response.status() === 200 && /Secretario Redactor AI|Redactor Asistente/i.test(heading);
      console.log(`SYNTHETIC ${label} status=${response ? response.status() : 'none'} heading=${!!ok} page_errors=${pageErrors} blocked_requests=${blocked} http_failures=${resourceFailures}`);
      if (!ok || resourceFailures) failed = true;
      await context.close();
    }
    if (errors || failed) process.exitCode = 1;
    else console.log('NOT_REPRODUCED: synthetic annual view with real layout; live cumulative cause remains unknown');
  } catch (error) {
    console.error(`FAIL FIXTURE_OR_BROWSER ${error.name}: ${String(error.message).replace(/https?:\/\/[^\s)]+/g, '[url]')}`);
    process.exitCode = 1;
  } finally {
    if (browser) await browser.close().catch(() => {});
    await new Promise(resolve => server.close(resolve));
    clearTimeout(timer);
  }
})();
