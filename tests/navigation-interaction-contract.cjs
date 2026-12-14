'use strict';
// Isolated real navigation and UI script; no bootstrap, authentication or database.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const http = require('node:http');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(root, 'storage/playwright-browsers');
const { chromium } = require('playwright');
let checks = 0;
function check(value, name) { assert.ok(value, name); checks++; console.log(`PASS ${name}`); }
(async () => {
  const executablePath = chromium.executablePath();
  assert.ok(executablePath.startsWith(root + path.sep) && fs.existsSync(executablePath), 'project browser exists');
  const rendered = spawnSync('php', ['tests/fixtures/navigation-interaction.php'], { cwd: root, encoding: 'utf8', timeout: 5000 });
  assert.equal(rendered.status, 0, rendered.stderr); assert.equal(rendered.stderr, '');
  const script = fs.readFileSync(path.join(root, 'public/sgiel-ui.js'));
  const server = http.createServer((req, res) => {
    if (req.url === '/fixture') { res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' }); res.end(rendered.stdout); }
    else if (req.url === '/sgiel-ui.js') { res.writeHead(200, { 'Content-Type': 'text/javascript' }); res.end(script); }
    else { res.writeHead(404); res.end(); }
  });
  let browser;
  try {
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    const origin = `http://127.0.0.1:${server.address().port}`;
    browser = await chromium.launch({ executablePath, headless: true, timeout: 10000 });
    console.log(`BROWSER ${browser.version()}`);
    const context = await browser.newContext();
    context.setDefaultTimeout(2500);
    let destination = '';
    await context.route('**/*', route => {
      const url = route.request().url();
      if (url === origin + '/fixture' || url === origin + '/sgiel-ui.js') return route.continue();
      if (url === origin + '/configuracion' && route.request().isNavigationRequest()) {
        destination = url;
        return route.fulfill({ status: 200, contentType: 'text/plain', body: 'intercepted' });
      }
      return route.abort();
    });
    const page = await context.newPage();
    await page.goto(origin + '/fixture');
    const first = page.locator('nav .nav-item').filter({ has: page.locator('button.nav-item-btn') }).nth(0);
    const second = page.locator('nav .nav-item').filter({ has: page.locator('button.nav-item-btn') }).nth(1);
    const firstButton = first.locator('button'); const secondButton = second.locator('button');
    const state = async (item, button, open) => (await item.evaluate(el => el.classList.contains('is-open'))) === open && (await button.getAttribute('aria-expanded')) === String(open);
    await firstButton.click(); check(await state(first, firstButton, true), 'click opens and aria-expanded true');
    await firstButton.click(); check(await state(first, firstButton, false), 'click closes and aria-expanded false');
    await firstButton.click(); await secondButton.click();
    check(await state(first, firstButton, false) && await state(second, secondButton, true), 'groups exclusive');
    await page.locator('#outside').click(); check(await state(second, secondButton, false), 'outside click closes');
    await firstButton.click(); await page.keyboard.press('Escape');
    check(await state(first, firstButton, false), 'Escape closes');
    const configItem = page.locator('nav .nav-item').filter({ has: page.locator('a[href="/configuracion"]') }).first();
    await configItem.locator('button').click();
    await Promise.all([page.waitForURL(origin + '/configuracion'), configItem.locator('a[href="/configuracion"]').click()]);
    check(destination === origin + '/configuracion' && page.url() === destination, 'native link activation intercepted');
    await context.close();
    console.log(`CHECKS ${checks} FAILURES 0`);
  } finally {
    if (browser) await browser.close();
    if (server.listening) await new Promise(resolve => server.close(resolve));
  }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
