'use strict';
// Actual PHP view + actual JS/CSS, synthetic responses; never starts production bootstrap.
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const assert = require('node:assert/strict');
let checks = 0;
const check = (ok, label) => { assert.ok(ok, label); console.log(`PASS ${label}`); checks++; };
const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(root, 'storage', 'playwright-browsers');
function render(state) {
  const r = spawnSync('php', ['tests/ui01-markup.php', '--render', state], { cwd: root, encoding: 'utf8', timeout: 5000 });
  assert.equal(r.status, 0, r.stderr); assert.equal(r.stderr, ''); return r.stdout;
}
(async () => {
  const { chromium } = require('playwright');
  const executablePath = chromium.executablePath();
  if (!executablePath.startsWith(root + path.sep) || !fs.existsSync(executablePath)) {
    console.error('UNAVAILABLE: no Playwright Chromium in project browser storage; no external browser lookup or installation.');
    process.exitCode = 2; return;
  }
  const browser = await chromium.launch({ executablePath, headless: true });
  try {
    const context = await browser.newContext();
    context.setDefaultTimeout(2500);
    let posts = 0;
    await context.route('**/*', route => {
      const url = new URL(route.request().url());
      if (url.origin !== 'http://127.0.0.1') return route.abort();
      if (url.pathname === '/sgiel/fichaje') {
        if (route.request().method() === 'POST') posts++;
        return route.fulfill({ contentType: 'text/html', body: render(url.searchParams.get('state') || 'idle') });
      }
      const files = { '/sgiel/public/kiosk-ui.js': 'public/kiosk-ui.js', '/sgiel/public/kiosk-ui.css': 'public/kiosk-ui.css' };
      if (files[url.pathname]) return route.fulfill({ contentType: url.pathname.endsWith('.js') ? 'text/javascript' : 'text/css', body: fs.readFileSync(path.join(root, files[url.pathname]), 'utf8') });
      return route.abort();
    });
    const page = await context.newPage();
    await page.clock.install({ time: new Date('2026-01-01T08:00:00') });
    await page.clock.pauseAt(new Date('2026-01-01T08:00:00'));
    for (const state of ['ENTRADA', 'SALIDA']) {
      await page.goto(`http://127.0.0.1/sgiel/fichaje?state=${state}`);
      const dialog = page.locator('#kioskConfirmation');
      check(await dialog.evaluate(el => el.open && el.contains(document.activeElement)), `${state} modal focus`);
      await page.evaluate(() => { document.querySelector('[name=dni]').value = '123'; document.querySelector('[name=pin]').value = '1234'; });
      await page.clock.runFor(2999);
      check(await dialog.evaluate(el => el.open), `${state} open at 2999ms`);
      check(await page.locator('[name=pin]').inputValue() === '1234', `${state} not cleared early`);
      await page.clock.runFor(1);
      check(await dialog.evaluate(el => !el.open && el.textContent.trim() === ''), `${state} closed and confirmation erased at 3000ms`);
      check(await page.locator('[name=dni]').inputValue() === '' && await page.locator('[name=pin]').inputValue() === '', `${state} both values cleared`);
      check(await page.locator('[name=dni]').evaluate(el => el === document.activeElement), `${state} DNI refocused`);
    }
    await page.goto('http://127.0.0.1/sgiel/fichaje');
    await page.locator('[name=pin]').focus();
    for (const digit of ['1', '2', '3', '4', '5']) await page.locator(`[data-key="${digit}"]`).click();
    check(await page.locator('[name=pin]').inputValue() === '1234' && posts === 0, 'touch keypad enforces PIN limit without submitting');
    await page.locator('[data-key=borrar]').click();
    check(await page.locator('[name=pin]').inputValue() === '123', 'keypad backspace');
    await page.locator('[data-key=limpiar]').click();
    check(await page.locator('[name=pin]').inputValue() === '' && await page.locator('[name=dni]').evaluate(el => el === document.activeElement), 'keypad clears and returns DNI focus');
    await page.locator('[name=dni]').fill('12345678'); await page.locator('[name=pin]').fill('1234');
    // Arm both waits before submission: the old document is already 'load'.
    // Count stays at the request route boundary, not inside the production guard.
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'load', timeout: 5000 }),
      page.waitForResponse(response => response.url() === 'http://127.0.0.1/sgiel/fichaje'
        && response.request().method() === 'POST', { timeout: 5000 }),
      page.evaluate(() => { const f = document.querySelector('form'); f.requestSubmit(); f.requestSubmit(); })
    ]);
    check(posts === 1, 'double submit produces exactly one real POST');
    for (const width of [360, 1280]) {
      await page.setViewportSize({ width, height: 900 });
      check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${width}px no horizontal overflow (DOM geometry only)`);
      check(await page.locator('button').evaluateAll(els => els.every(el => el.getBoundingClientRect().height >= 44)), `${width}px touch targets`);
    }
    const plain = await browser.newContext({ javaScriptEnabled: false });
    plain.setDefaultTimeout(2500);
    await plain.route('**/*', route => route.request().url().includes('/fichaje')
      ? route.fulfill({ contentType: 'text/html', body: render('idle') }) : route.abort());
    const nojs = await plain.newPage(); await nojs.goto('http://127.0.0.1/sgiel/fichaje');
    await nojs.locator('[name=dni]').fill('12345678'); await nojs.locator('[name=pin]').fill('1234');
    check(await nojs.locator('form').evaluate(el => el.checkValidity() && el.method === 'post'), 'JS-disabled usable native POST form');
    await plain.close(); await context.close();
    console.log(`CHECKS ${checks} FAILURES 0; no screenshot or human visual inspection claimed`);
  } finally { await browser.close(); }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
