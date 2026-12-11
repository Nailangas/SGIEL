'use strict';
// Synthetic loopback fixture only; no application bootstrap, login, or database.
const { spawn } = require('node:child_process');
const { chromium } = require('playwright');
const launchOptions = require('./helpers/browser-launch.cjs');

(async () => {
  const server = spawn(process.execPath, ['tests/post-cut-manual-preview.cjs'], { stdio: ['ignore', 'pipe', 'pipe'] });
  let browser, context, errors = 0, violation = false;
  const timer = setTimeout(() => { console.error('FAIL TIMEOUT'); process.exit(1); }, 25000);
  try {
    const url = await new Promise((resolve, reject) => {
      server.once('error', reject);
      server.once('exit', () => reject(new Error('fixture exited')));
      server.stdout.once('data', data => {
        const match = String(data).match(/http:\/\/127\.0\.0\.1:(\d+)\/sgiel\/memoria-anual/);
        if (!match) return reject(new Error('fixture URL missing'));
        resolve(match[0]);
      });
    });
    const origin = new URL(url).origin;
    browser = await chromium.launch({headless: true, ...launchOptions()});
    context = await browser.newContext({viewport: {width: 1280, height: 800}, serviceWorkers: 'block', acceptDownloads: false});
    context.setDefaultTimeout(15000);
    context.setDefaultNavigationTimeout(15000);
    await context.route('**/*', route => {
      const req = route.request();
      const target = new URL(req.url());
      if (target.origin !== origin || !['GET', 'HEAD'].includes(req.method()) || target.search) {
        violation = true;
        return route.abort();
      }
      return route.continue();
    });
    const page = await context.newPage();
    page.on('pageerror', error => {
      errors++;
      // Only synthetic fixture content can reach the page; strip origins and query strings.
      const message = String(error.message).replace(/https?:\/\/[^\s)]+/g, '[url]');
      const frames = String(error.stack || '').split('\n').slice(1).map(line => {
        const match = line.match(/(?:https?:\/\/[^/\s]+)?(\/[^\s?:)]+)(?:\?[^\s):]*)?:(\d+):(\d+)/);
        return match ? `${match[1]}:${match[2]}:${match[3]}` : null;
      }).filter(Boolean);
      console.error(`PAGEERROR ${error.name}: ${message}`);
      for (const frame of frames) console.error(`  ${frame}`);
    });
    const response = await page.goto(url, {waitUntil: 'domcontentloaded'});
    if (!response || response.status() !== 200) throw new Error('HTTP_STATUS');
    const heading = await page.locator('.page-module-title').innerText();
    if (!/Secretario Redactor AI/i.test(heading)) throw new Error('HEADING');
    if (!(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1))) throw new Error('LAYOUT_WIDTH');
    if (violation) throw new Error('REQUEST_BLOCKED');
    console.log(`SYNTHETIC annual status=200 heading_match=true layout=true page_errors=${errors}`);
    if (errors) process.exitCode = 1;
  } catch (error) {
    console.error(`FAIL ${['HTTP_STATUS', 'HEADING', 'LAYOUT_WIDTH', 'REQUEST_BLOCKED'].includes(error.message) ? error.message : 'FIXTURE_OR_BROWSER'}`);
    process.exitCode = 1;
  } finally {
    clearTimeout(timer);
    if (context) await context.close().catch(() => {});
    if (browser) await browser.close().catch(() => {});
    server.kill();
  }
})();
