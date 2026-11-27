'use strict';
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');
const repo = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(repo, 'storage', 'playwright-browsers');
const { chromium, expect } = require('@playwright/test');

async function main() {
  const executablePath = chromium.executablePath();
  assert.ok(executablePath.startsWith(path.join(repo, 'storage', 'playwright-browsers') + path.sep) && fs.existsSync(executablePath), 'project Chromium required');
  const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-departure-browser-'));
  const artifacts = path.join(repo, 'odd/scratch/verification-artifacts/infant-departure-browser', `${Date.now()}-${process.pid}`);
  fs.mkdirSync(artifacts, { recursive: true });
  const env = { PATH: process.env.PATH, SystemRoot: process.env.SystemRoot, WINDIR: process.env.WINDIR,
    HOME: temp, USERPROFILE: temp, TEMP: temp, TMP: temp, TMPDIR: temp, XDG_CACHE_HOME: temp, XDG_CONFIG_HOME: temp };
  for (const key of Object.keys(env)) if (env[key] === undefined) delete env[key];
  const html = {};
  for (const scenario of ['auxiliary', 'active', 'inactive', 'unavailable']) {
    const result = spawnSync('php', [path.join(repo, 'tests/fixtures/infant-departure-browser.php'), scenario], { cwd: temp, env, encoding: 'utf8' });
    assert.equal(result.status, 0, result.stderr); assert.equal(result.stderr, ''); html[scenario] = result.stdout;
  }
  const log = []; const posts = []; let browser; let page;
  const check = text => { log.push(`PASS ${text}`); console.log(`PASS ${text}`); };
  try {
    browser = await chromium.launch({ executablePath, env, headless: true });
    const context = await browser.newContext({ javaScriptEnabled: false, serviceWorkers: 'block' });
    context.setDefaultTimeout(3000);
    await context.route('**/*', async route => {
      const request = route.request(); const url = new URL(request.url());
      if (url.origin !== 'http://fixture.invalid') return route.abort();
      if (request.method() === 'GET' && /^\/(auxiliary|active|inactive|unavailable)$/.test(url.pathname))
        return route.fulfill({ status: 200, contentType: 'text/html; charset=utf-8', body: html[url.pathname.slice(1)] });
      if (request.method() === 'POST' && ['/asistencia/retiro', '/asistencia/retiro/anular'].includes(url.pathname)) {
        posts.push({ method: request.method(), path: url.pathname, body: Object.fromEntries(new URLSearchParams(request.postData())) });
        return route.fulfill({ status: 204, body: '' });
      }
      return route.abort();
    });
    page = await context.newPage();
    const region = page.getByRole('region', { name: 'Retiros y presencia física' });
    await page.goto('http://fixture.invalid/auxiliary');
    const register = region.getByRole('button', { name: 'Registrar Retiro / Salida anticipada', exact: true });
    await expect(register).toBeVisible(); await expect(region.getByRole('button', { name: 'Anular retiro' })).toHaveCount(0);
    check('auxiliary registration visible, annul absent');
    await register.click();
    assert.deepEqual(posts, [{ method: 'POST', path: '/asistencia/retiro', body: { csrf: 'synthetic-token', id_asistencia: '34', id_asignacion: '12' } }]);
    check('registration click sends exact synthetic POST');
    await page.goto('http://fixture.invalid/active');
    const reason = region.getByRole('textbox', { name: 'Motivo', exact: true });
    const annul = region.getByRole('button', { name: 'Anular retiro', exact: true });
    await expect(annul).toBeVisible(); await expect(reason).toHaveAttribute('required', '');
    await annul.click(); assert.equal(posts.length, 1); assert.equal(await reason.evaluate(el => el.validity.valueMissing), true);
    check('director empty reason blocked by native validation');
    await expect(region.getByText('Registro — 2026-01-01 10:00:00 — Actor <img src=x onerror=alert(1)> <script>alert(1)</script>', { exact: true })).toBeVisible();
    assert.equal(await region.locator('img, script').count(), 0);
    check('hostile actor and reason rendered as text, not markup');
    await reason.fill('Corrección ficticia'); await annul.click();
    assert.deepEqual(posts[1], { method: 'POST', path: '/asistencia/retiro/anular', body: { csrf: 'synthetic-token', id_retiro: '56', motivo: 'Corrección ficticia' } });
    assert.equal(posts.length, 2); check('valid annul click sends exact synthetic POST');
    await page.goto('http://fixture.invalid/inactive');
    await expect(region.getByText('Retiro: 2026-01-01 10:00:00 (anulado)', { exact: true })).toBeVisible();
    await expect(region.getByRole('button', { name: 'Anular retiro' })).toHaveCount(0); check('inactive history has no annul action');
    await page.goto('http://fixture.invalid/unavailable');
    await expect(page.getByRole('status')).toHaveText('Retiros no disponibles.');
    await expect(region).toHaveCount(0); check('unavailable data explains missing departure forms');
    await page.screenshot({ path: path.join(artifacts, 'unavailable.png') });
    console.log(`OK: ${log.length} checks; synthetic browser DOM and dummy 204 only.`);
  } catch (error) {
    log.push(`FAIL ${error.message}`); throw error;
  } finally {
    if (browser) await browser.close();
    fs.writeFileSync(path.join(artifacts, 'manifest.json'), JSON.stringify({ checks: log.length, log, posts, temp, note: 'Synthetic fixture; no backend. CSS and scripts blocked.' }, null, 2));
    console.log(`ARTIFACTS ${artifacts}`); console.log(`TEMP ${temp}`);
  }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
