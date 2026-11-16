'use strict';
// Isolated file-page acceptance of a synthetic design; no production server or DB.
const fs = require('node:fs');
const path = require('node:path');
const { pathToFileURL } = require('node:url');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(root, 'storage', 'playwright-browsers');
const { chromium } = require('playwright');
let checks = 0;
function check(ok, label) { assert.ok(ok, label); checks++; console.log(`PASS ${label}`); }
(async () => {
  const executablePath = chromium.executablePath();
  assert.ok(executablePath.startsWith(root + path.sep) && fs.existsSync(executablePath), 'installed project Chromium required');
  const browser = await chromium.launch({ executablePath, headless: true });
  try {
    const context = await browser.newContext(); context.setDefaultTimeout(1800);
    const requests = [], errors = [];
    await context.route(/^https?:/, route => { requests.push(route.request().url()); return route.abort(); });
    context.on('request', request => { if (request.method() !== 'GET') requests.push(request.method()); });
    const page = await context.newPage(); page.on('pageerror', error => errors.push(error.message));
    const url = pathToFileURL(path.join(root, 'design/operational-overview/01-operational-overview.html')).href;
    const go = async name => page.getByRole('navigation').getByRole('link', { name, exact: true }).click();
    const preview = async role => { await page.locator('#views').click(); await page.locator('#role').selectOption(role); await page.locator('#applyView').click(); };
    const screenshots = path.join(root, 'design/operational-overview/screenshots');
    fs.mkdirSync(screenshots, { recursive: true });
    await page.goto(url);
    check((await page.locator('header').innerText()).includes('DEMONSTRACIÓN SIN DATOS REALES'), 'explicit demonstration banner');
    for (const width of [320, 768, 1440]) {
      await page.setViewportSize({ width, height: 1000 });
      check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${width}px document contained`);
      check(await page.locator('#audit .table-scroll').evaluate(el => el.scrollWidth > el.clientWidth && getComputedStyle(el).overflowX === 'auto'), `${width}px audit inner scroll`);
      await page.screenshot({ path: path.join(screenshots, `overview-${width}.png`), fullPage: true });
      for (const name of ['Salas y Cupos', 'Lista de Espera', 'Asistencia diaria', 'Comedor']) {
        await go(name);
        check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${width}px ${name} contained`);
      }
      await go('Resumen');
    }
    check((await page.locator('#content').innerText()).includes('13 matrículas activas / ratio 5 = 3 auxiliares'), 'staffing ceil without truncation');
    await page.locator('#views').click(); check(await page.locator('#role').evaluate(el => el === document.activeElement), 'dialog entry focus');
    await page.keyboard.press('Escape'); check(await page.locator('#views').evaluate(el => el === document.activeElement), 'Escape returns focus');
    await go('Salas y Cupos'); check((await page.locator('#content').innerText()).includes('/salas'), 'intended route annotated only');
    await page.locator('#roomList button').first().click(); await page.locator('#capacity').fill('12'); await page.locator('#roomForm button').first().click();
    check(await page.locator('#roomError').innerText() === 'El cupo no puede ser menor que las matrículas activas de demostración.', 'invalid capacity rejected in dialog');
    await page.locator('#capacity').fill('20'); await page.locator('#active').selectOption('false'); await page.locator('#roomForm button').first().click();
    check((await page.locator('#roomList').innerText()).includes('Cupo máximo: 20 · Inactiva'), 'capacity and state simulated');
    await page.locator('#createRoom').click(); await page.locator('#roomName').fill('Taller Nuevo · DEMO'); await page.locator('#roomForm button').first().click();
    check(await page.locator('#roomList article').count() === 3, 'new synthetic room only in memory');
    await go('Lista de Espera'); await page.locator('#search').fill('NO-DEMO');
    check((await page.locator('#searchHint').innerText()).includes('Sin coincidencias') && await page.locator('#queue').isDisabled(), 'no-match feedback and disabled action');
    await page.locator('#search').fill('DEMO-001'); await page.locator('#choose').click();
    check(await page.locator('#infant').inputValue() === 'Aspirante A · DEMO' && await page.locator('#tutor').inputValue() === 'Tutor A · DEMO', 'synthetic aspirant and tutor autofill');
    await page.locator('#queue').click(); check((await page.locator('#feedback').innerText()).includes('no se creó ninguna entrada'), 'queue simulation does not claim saving');
    await go('Asistencia diaria'); await page.locator('#children button').first().click(); await page.locator('#exitTime').fill('11:42:09'); await page.locator('#exitForm button').first().click();
    check(await page.locator('#presentCount').innerText() === '1' && (await page.locator('#children').innerText()).includes('Retirado · 11:42:09'), 'retirement exact time and computed presence');
    await go('Comedor');
    for (const service of ['Desayuno', 'Almuerzo', 'Merienda']) {
      await page.locator('#service').selectOption(service);
      check(await page.locator('#mealSummary').innerText() === `${service} · 1 raciones`, `${service} summary reflects presence`);
    }
    await preview('Auxiliar'); check(await page.getByRole('navigation').getByText('Salas y Cupos').isHidden(), 'auxiliary preview omits management navigation');
    await go('Asistencia diaria'); check(await page.locator('#presentCount').innerText() === '1', 'preview preserves simulated presence');
    await preview('Cocina');
    const kitchen = await page.locator('main').innerText();
    check(!/Infante|Aspirante|Tutor|DNI|diagnóstico|estudio|clínic/i.test(kitchen), 'kitchen renders no affiliation or medical fields');
    check(await page.locator('#content input, #children, #search, #tutor').count() === 0, 'kitchen has no hidden nominal controls');
    check((await page.locator('nav a:visible').count()) === 1, 'kitchen only meal navigation');
    await page.screenshot({ path: path.join(screenshots, 'kitchen-1440.png'), fullPage: true });
    await page.reload(); await go('Asistencia diaria'); check(await page.locator('#presentCount').innerText() === '2', 'reload discards retirement');
    await go('Salas y Cupos'); check(await page.locator('#roomList article').count() === 2 && (await page.locator('#roomList').innerText()).includes('Cupo máximo: 15 · Activa'), 'reload discards room changes');
    check(await page.evaluate(() => localStorage.length === 0 && sessionStorage.length === 0), 'no browser storage');
    check(requests.length === 0, 'no network or saving requests'); check(errors.length === 0, 'no page errors');
    await context.close(); console.log(`CHECKS ${checks} FAILURES 0; synthetic UI only, no production/CU acceptance`);
  } finally { await browser.close(); }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
