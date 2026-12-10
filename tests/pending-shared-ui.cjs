'use strict';
// Current-delta browser check: actual synthetic assignment view, intercepted network only.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(root, 'storage', 'playwright-browsers');
const { chromium } = require('playwright');
(async () => {
  const html = spawnSync('php', ['tests/ui02-markup.php', '--render', 'mixed'], { cwd: root, encoding: 'utf8', timeout: 5000 });
  assert.equal(html.status, 0, html.stderr);
  const browser = await chromium.launch({ headless: true });
  let checks = 0;
  const check = (value, message) => { assert.ok(value, message); checks++; console.log('PASS ' + message); };
  try {
    const context = await browser.newContext({ viewport: { width: 360, height: 800 }, serviceWorkers: 'block' });
    context.setDefaultTimeout(2000);
    const posts = [];
    await context.route('**/*', route => {
      const req = route.request(), u = new URL(req.url());
      if (u.origin !== 'http://fixture.invalid') return route.abort();
      if (u.pathname === '/sgiel/asignaciones/asignar' && req.method() === 'POST') {
        posts.push(Object.fromEntries(new URLSearchParams(req.postData())));
        return route.fulfill({ contentType: 'text/html', body: '<p>Interceptado</p>' });
      }
      if (u.pathname === '/sgiel/asignaciones') return route.fulfill({ contentType: 'text/html', body: html.stdout });
      const assets = { '/sgiel/public/sgiel-ui.js': 'public/sgiel-ui.js', '/sgiel/public/style.css': 'public/style.css', '/sgiel/public/assignments-ui.css': 'public/assignments-ui.css', '/sgiel/public/theme.js': 'public/theme.js' };
      if (assets[u.pathname]) return route.fulfill({ body: fs.readFileSync(path.join(root, assets[u.pathname])), contentType: u.pathname.endsWith('.js') ? 'application/javascript' : 'text/css' });
      return route.abort();
    });
    const page = await context.newPage();
    await page.goto('http://fixture.invalid/sgiel/asignaciones');
    const cards = page.locator('.assignment-board .assignment-room');
    check(await cards.count() === 3, 'actual synthetic view renders three cards');
    const uncovered = page.locator('[data-coverage-filter="uncovered"]');
    await uncovered.focus(); await page.keyboard.press('Enter');
    check(await cards.nth(0).isHidden() && await cards.nth(1).isVisible() && await cards.nth(2).isVisible(), 'keyboard filter shows uncovered cards only');
    check((await page.locator('#assignment-filter-counter').textContent()).includes('2 de 3'), 'counter reflects filtered cards');
    await page.locator('[data-coverage-filter="covered"]').click();
    check(await cards.nth(0).isVisible() && await cards.nth(1).isHidden() && await cards.nth(2).isHidden(), 'covered filter works');
    await page.locator('[data-coverage-filter="all"]').click();
    check(await cards.nth(0).isVisible() && await cards.nth(1).isVisible() && await cards.nth(2).isVisible(), 'all filter restores cards');
    const form = cards.first().locator('form[method="post"]');
    await form.locator('select[name="id_auxiliar"]').selectOption('7');
    await Promise.all([page.waitForNavigation(), form.getByRole('button', { name: 'Cubrir solo por hoy', exact: true }).click()]);
    check(posts.length === 1 && JSON.stringify(posts[0]) === JSON.stringify({ csrf:'synthetic-csrf', id_espacio:'1', fecha:'2026-01-05', turno:'Manana', id_auxiliar:'7' }), 'exactly one intercepted native POST retains CSRF');
    await context.close();
    console.log(`CHECKS ${checks} FAILURES 0`);
  } finally { await browser.close(); }
})().catch(e => { console.error(e.stack); process.exitCode = 1; });
