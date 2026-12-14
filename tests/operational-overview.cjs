'use strict';
// Actual PHP presentation, synthetic session only. No server or DB is started.
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { pathToFileURL } = require('node:url');
const { spawnSync } = require('node:child_process');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(root, 'storage/playwright-browsers');
const { chromium } = require('playwright');
let checks = 0;
function check(ok, label) { assert.ok(ok, label); checks++; console.log(`PASS ${label}`); }
(async () => {
  const executablePath = chromium.executablePath();
  assert.ok(executablePath.startsWith(root + path.sep) && fs.existsSync(executablePath), 'installed project browser');
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-operational-'));
  let browser;
  try {
    browser = await chromium.launch({ executablePath, headless: true });
    const context = await browser.newContext(); context.setDefaultTimeout(2000);
    const external = [], errors = [];
    await context.route(/^https?:/, route => { external.push(route.request().url()); return route.abort(); });
    const page = await context.newPage(); page.on('pageerror', error => errors.push(error.message));
    const screenshots = path.join(tmp, 'screenshots');
    fs.mkdirSync(screenshots, { recursive: true });
    async function render(role, view) {
      const result = spawnSync('php', ['-d', 'display_errors=stderr', '-d', 'log_errors=0', '-d', 'error_reporting=-1', 'tests/fixtures/operational-overview.php', role, view], { cwd: root, encoding: 'utf8', timeout: 5000 });
      assert.equal(result.status, 0, result.stderr); assert.equal(result.stderr, '');
      const html = result.stdout.replaceAll('/fixture/public/', pathToFileURL(path.join(root, 'public')).href + '/');
      const file = path.join(tmp, 'fixture.html'); fs.writeFileSync(file, html);
      await page.goto(pathToFileURL(file).href);
    }
    for (const width of [320, 768, 1440]) {
      await page.setViewportSize({ width, height: 1000 });
      for (const role of ['SuperAdmin', 'Personal Pedagogico', 'Administrativo']) {
        await render(role, 'dashboard');
        check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${width} ${role} dashboard contained`);
        check(await page.locator('header.institutional-header, footer.institutional-footer').count() === 2, `${width} ${role} shared shell`);
        check(await page.locator('select[name="role"]').count() === 0 && !/SYNTHETIC_REFERENCE|cardiograma/i.test(await page.content()), `${width} ${role} no role switch or clinical payload`);
        const nav = page.getByRole('navigation', { name: 'Navegación principal', exact: true });
        const navSummary = page.locator('details.site-navigation > summary');
        check(await navSummary.isVisible() || await nav.isVisible(), `${width} ${role} navigation accessible`);
        await page.keyboard.press('Tab');
        check(await page.getByRole('link', { name: 'Ir al contenido' }).evaluate(el => el === document.activeElement && getComputedStyle(el).outlineStyle !== 'none'), `${width} ${role} keyboard skip focus visible`);
        if (role !== 'SuperAdmin') check(await page.locator('a[href="/fixture/auditoria"], a[href="/fixture/salas"]').count() === 0, `${width} ${role} no management links`);
        if (role !== 'Administrativo') await page.screenshot({ path: path.join(screenshots, `${role === 'SuperAdmin' ? 'director' : 'auxiliar'}-${width}.png`), fullPage: true });
      }
      await render('SuperAdmin', 'audit');
      check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${width} audit page contained`);
      const region = page.getByRole('region', { name: 'Historial de auditoría' });
      check(await region.evaluate(el => getComputedStyle(el).overflowX === 'auto' && (el.clientWidth >= 820 ? true : el.scrollWidth > el.clientWidth)), `${width} audit inner overflow`);
      await region.focus(); await page.keyboard.press('ArrowRight');
      check(await region.evaluate(el => el === document.activeElement), `${width} audit keyboard region`);
      await page.screenshot({ path: path.join(screenshots, `audit-${width}.png`), fullPage: true });
      for (const view of ['spaces', 'attendance']) {
        await render('SuperAdmin', view);
        check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${width} ${view} shared shell preserved`);
        check(await page.locator('main#main-content').count() === 1, `${width} ${view} one shared main`);
        check(await page.locator('header.institutional-header').count() === 1 && await page.locator('footer.institutional-footer').count() === 1, `${width} ${view} one shared header and footer`);
      }
    }
    check(errors.length === 0, 'no page script errors');
    check(external.every(url => url.startsWith('https://cdnjs.cloudflare.com/')), 'only existing icon import attempted; blocked, no application network');
    await context.close(); console.log(`CHECKS ${checks} FAILURES 0; PHP fixture only, no real auth/DB acceptance`);
  } finally { if (browser) await browser.close(); fs.rmSync(tmp, { recursive: true, force: true }); }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
