'use strict';
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const net = require('node:net');
const assert = require('node:assert/strict');
const { spawn } = require('node:child_process');
const repo = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(repo, 'storage/playwright-browsers');
const { chromium, expect } = require('@playwright/test');

async function main() {
  const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-aspirant-browser-'));
  const artifacts = path.join(repo, 'odd/scratch/verification-artifacts/aspirant-lookup-browser', `${Date.now()}-${process.pid}`);
  fs.mkdirSync(artifacts, { recursive: true });
  const manifest = { temp, stages: [], boundary: 'Synthetic director and per-request memory SQLite; JS disabled, CSS and all non-document requests blocked; no visual claim.', result: 'running' };
  const log = name => fs.createWriteStream(path.join(artifacts, name));
  const serverOut = log('server-stdout.log'), serverErr = log('server-stderr.log'), browserLog = log('browser-console.log');
  const env = { PATH: process.env.PATH, SystemRoot: process.env.SystemRoot, WINDIR: process.env.WINDIR,
    HOME: temp, USERPROFILE: temp, TEMP: temp, TMP: temp, TMPDIR: temp, XDG_CACHE_HOME: temp, XDG_CONFIG_HOME: temp, TZ: 'UTC' };
  for (const key of Object.keys(env)) if (env[key] === undefined) delete env[key];
  let server, browser;
  const stage = name => { manifest.stages.push(name); console.log('PASS ' + name); };
  try {
    const port = await new Promise((resolve, reject) => {
      const socket = net.createServer(); socket.on('error', reject);
      socket.listen(0, '127.0.0.1', () => { const p = socket.address().port; socket.close(() => resolve(p)); });
    });
    const origin = `http://127.0.0.1:${port}`;
    server = spawn('php', ['-d', 'display_errors=stderr', '-S', `127.0.0.1:${port}`, path.join(repo, 'tests/fixtures/aspirant-lookup-browser.php')], { cwd: temp, env });
    server.stdout.pipe(serverOut); server.stderr.pipe(serverErr);
    await new Promise((resolve, reject) => {
      const timer = setTimeout(() => reject(new Error('server readiness timeout')), 5000);
      server.once('error', reject); server.once('exit', code => reject(new Error(`server exited ${code}`)));
      server.stderr.on('data', async data => {
        if (!data.toString().includes('Development Server')) return;
        try { const r = await fetch(origin + '/fixture-state', { signal: AbortSignal.timeout(4000) }); assert.equal(r.status, 200); clearTimeout(timer); resolve(); }
        catch (e) { clearTimeout(timer); reject(e); }
      });
    });
    stage('local synthetic server ready');
    const state = async () => { const r = await fetch(origin + '/fixture-state'); assert.equal(r.status, 200); return r.json(); };
    const before = await state();
    assert.equal(before.infante[0].dni, '00001234'); assert.equal(before.tutor_responsable[0].dni, '00123456');
    assert.deepEqual(before.lista_espera, []); assert.deepEqual(before.log_auditoria, []);
    stage('initial fixed synthetic state');
    browser = await chromium.launch({ executablePath: chromium.executablePath(), env, headless: true });
    const context = await browser.newContext({ javaScriptEnabled: false, serviceWorkers: 'block' });
    context.setDefaultTimeout(3000);
    await context.route('**/*', route => {
      const req = route.request(), url = new URL(req.url());
      if (url.origin === origin && url.pathname === '/infantes/espera' && req.method() === 'GET' && req.resourceType() === 'document') return route.continue();
      return route.abort();
    });
    const page = await context.newPage();
    page.on('console', m => browserLog.write(`console ${m.type()} ${m.text()}\n`));
    page.on('pageerror', e => browserLog.write(`pageerror ${e.stack}\n`));
    const initial = await page.goto(origin + '/infantes/espera'); assert.equal(initial.status(), 200);
    const section = page.locator('section[aria-labelledby="aspirant-lookup-heading"]');
    const search = section.locator('form[method="get"]');
    await expect(section.getByRole('heading', { name: 'Buscar aspirante existente' })).toBeVisible();
    await expect(search).toHaveAttribute('action', '/infantes/espera');
    const dni = search.locator('input[name="aspirant_dni"]'); await expect(dni).toBeVisible();
    await expect(dni).toHaveAttribute('pattern', '[0-9]{8}'); await expect(dni).toHaveAttribute('minlength', '8'); await expect(dni).toHaveAttribute('maxlength', '8'); await expect(dni).toHaveAttribute('required', '');
    await expect(section.locator('form[method="post"]')).toHaveCount(0);
    stage('actual initial native search form');
    await dni.fill('00001234');
    const response = page.waitForResponse(r => r.request().isNavigationRequest() && r.request().method() === 'GET' && new URL(r.url()).pathname === '/infantes/espera');
    await search.getByRole('button', { name: 'Buscar', exact: true }).click();
    const result = await response; assert.equal(result.status(), 200);
    const url = new URL(page.url()); assert.equal(url.pathname, '/infantes/espera'); assert.equal(url.searchParams.get('aspirant_dni'), '00001234');
    stage('browser submitted exact leading-zero DNI by HTTP GET');
    const form = section.locator('form[method="post"]'); await expect(form).toBeVisible();
    for (const [label, value] of [['DNI infante','00001234'],['Nombre infante','Ana'],['Apellido infante','Original'],['Fecha nacimiento','2020-01-01']]) {
      const input = form.getByLabel(label, { exact: true }); await expect(input).toHaveValue(value); await expect(input).toHaveAttribute('readonly', '');
    }
    stage('actual infant identity rendered read-only');
    for (const [label, value] of [['DNI tutor','00123456'],['Nombre tutor','Tutor'],['Apellido tutor','Original']]) {
      const input = form.getByLabel(label, { exact: true }); await expect(input).toHaveValue(value); await expect(input).toHaveAttribute('readonly', '');
    }
    stage('actual tutor identity rendered read-only');
    await expect(form.locator('input[name="id_infante_aspirante"]')).toHaveValue('1');
    await expect(form).toHaveAttribute('action', '/infantes/espera/encolar');
    await expect(form.getByRole('button', { name: 'Encolar aspirante', exact: true })).toBeVisible();
    stage('canonical hidden ID and real enqueue target without POST');
    assert.deepEqual(await state(), before);
    stage('fixed per-request synthetic state readback unchanged');
    manifest.result = 'passed'; console.log(`OK: ${manifest.stages.length} checks; synthetic browser GET only.`);
  } catch (e) { manifest.result = 'failed'; manifest.error = e.stack; throw e; }
  finally {
    if (browser) await browser.close();
    if (server && server.exitCode === null) { server.kill(); await new Promise(resolve => { server.once('exit', resolve); setTimeout(resolve, 2000); }); }
    serverOut.end(); serverErr.end(); browserLog.end();
    fs.writeFileSync(path.join(artifacts, 'manifest.json'), JSON.stringify(manifest, null, 2));
    console.log(`ARTIFACTS ${artifacts}`); console.log(`TEMP ${temp}`);
  }
}
main().catch(e => { console.error(e); process.exitCode = 1; });
