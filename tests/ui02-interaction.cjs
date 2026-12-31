'use strict';
// Actual PHP view/layout/CSS; network interception only, no controller/auth/DB execution.
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(root, 'storage', 'playwright-browsers');
let checks = 0;
const check = (ok, label) => { assert.ok(ok, label); console.log(`PASS ${label}`); checks++; };
function render(state, date, shift) {
  const r = spawnSync('php', ['tests/ui02-markup.php', '--render', state, date, shift], { cwd: root, encoding: 'utf8', timeout: 5000 });
  assert.equal(r.status, 0, r.stderr); assert.equal(r.stderr, ''); return r.stdout;
}
(async () => {
  const { chromium } = require('playwright');
  const executablePath = chromium.executablePath();
  if (!executablePath.startsWith(root + path.sep) || !fs.existsSync(executablePath)) {
    console.error('UNAVAILABLE: project Chromium missing; no install or external browser fallback.'); process.exitCode = 2; return;
  }
  const browser = await chromium.launch({ executablePath, headless: true });
  try {
    const context = await browser.newContext({ javaScriptEnabled: false }); context.setDefaultTimeout(2000);
    const requests = []; const external = [];
    await context.route('**/*', route => {
      const request = route.request(); const url = new URL(request.url());
      if (url.origin !== 'http://127.0.0.1') { external.push(url.origin); return route.abort(); }
      if (url.pathname === '/sgiel/asignaciones' && request.method() === 'GET') {
        requests.push({ method: 'GET', query: [...url.searchParams] });
        return route.fulfill({ contentType: 'text/html', body: render(url.searchParams.get('state') || 'mixed', url.searchParams.get('fecha') || '2026-01-05', url.searchParams.get('turno') || 'Manana') });
      }
      if (url.pathname === '/sgiel/asignaciones/asignar' && request.method() === 'POST') {
        requests.push({ method: 'POST', body: Object.fromEntries(new URLSearchParams(request.postData())) });
        return route.fulfill({ contentType: 'text/plain', body: 'Interceptado: sin escritura.' });
      }
      const assets = { '/sgiel/public/style.css': 'public/style.css', '/sgiel/public/assignments-ui.css': 'public/assignments-ui.css' };
      if (assets[url.pathname] && fs.existsSync(path.join(root, assets[url.pathname]))) return route.fulfill({ contentType: 'text/css', body: fs.readFileSync(path.join(root, assets[url.pathname]), 'utf8') });
      return route.abort();
    });
    const page = await context.newPage();
    await page.goto('http://127.0.0.1/sgiel/asignaciones');
    check(await page.getByRole('button', { name: 'Actualizar', exact: true }).count() === 1, 'manual refresh available');
    const filter = page.locator('form[method=get]').filter({ has: page.locator('input[type=date]') });
    await filter.locator('[name=fecha]').fill('2026-02-09'); await filter.locator('[name=turno]').selectOption('Tarde');
    await Promise.all([page.waitForNavigation(), filter.getByRole('button', { name: 'Ver fecha', exact: true }).click()]);
    check(JSON.stringify(requests.at(-1)) === JSON.stringify({ method: 'GET', query: [['fecha','2026-02-09'],['turno','Tarde']] }), 'filter exact GET query');
    const responseContext = page.locator('.assignment-context');
    check(await responseContext.locator('time').getAttribute('datetime') === '2026-02-09'
      && await responseContext.locator('time').getAttribute('data-iso') === '2026-02-09'
      && await responseContext.innerText().then(t => t.includes('Turno Tarde')), 'response context follows GET');
    await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Actualizar', exact: true }).click()]);
    check(JSON.stringify(requests.at(-1)) === JSON.stringify({ method: 'GET', query: [['fecha','2026-02-09'],['turno','Tarde']] }), 'refresh preserves exact response context');
    check(await page.getByRole('alert').innerText().then(t => t.includes('2') && t.includes('Requiere Suplente')), 'uncovered summary from server rows');
    const form = page.locator('.assignments-ui form[method=post]').first();
    check(await form.locator('option').allTextContents().then(t => t.length === 3 && t[1].includes('(Disponible)') && t[2].includes('(Sin disponibilidad)')), 'availability options unchanged, none filtered or disabled');
    for (const forced of [false, true]) {
      if (forced) await page.goto('http://127.0.0.1/sgiel/asignaciones?fecha=2026-02-09&turno=Tarde');
      await form.locator('select').selectOption(forced ? '8' : '7'); if (forced) await form.locator('[name=forzar]').check();
      await Promise.all([page.waitForNavigation(), form.getByRole('button', { name: 'Cubrir solo por hoy', exact: true }).click()]);
      const expected = { csrf:'synthetic-csrf', id_espacio:'1', fecha:'2026-02-09', turno:'Tarde', id_auxiliar:forced ? '8' : '7', ...(forced ? { forzar:'1' } : {}) };
      check(JSON.stringify(requests.at(-1)) === JSON.stringify({ method:'POST', body:expected }), `native POST exact serialized payload force=${forced}`);
    }
    await page.goto('http://127.0.0.1/sgiel/asignaciones?state=covered');
    check(await page.getByRole('alert').count() === 0, 'covered-only response has no uncovered alert');
    await page.goto('http://127.0.0.1/sgiel/asignaciones?state=long');
    for (const width of [1280, 360]) {
      await page.setViewportSize({ width, height: 900 });
      for (const zoom of width === 360 ? [1] : [1, 2]) {
        await page.evaluate(z => { document.documentElement.style.zoom = z; }, zoom);
        check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${width}px zoom ${zoom * 100}% reflow`);
        check(await page.locator('.assignments-ui select, .assignments-ui button').evaluateAll(els => els.every(el => { const r = el.getBoundingClientRect(); return r.width > 0 && r.height >= 28; })), `${width}px zoom ${zoom * 100}% visible touch controls`);
      }
    }
    await page.evaluate(() => { document.documentElement.style.zoom = 1; });
    await filter.locator('[name=turno]').focus(); await page.keyboard.press('Tab');
    check(await filter.getByRole('button').evaluate(el => el === document.activeElement), 'native keyboard filter order (turno to submit; date has platform subfields)');
    check(await filter.getByRole('button').evaluate(el => getComputedStyle(el).outlineStyle !== 'none'), 'visible keyboard focus outline');
    check(external.every(origin => origin === 'https://cdnjs.cloudflare.com'), 'all external requests aborted (existing global icon import only)');
    await context.close(); console.log(`CHECKS ${checks} FAILURES 0; DOM geometry only, no human visual approval`);
  } finally { await browser.close(); }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
