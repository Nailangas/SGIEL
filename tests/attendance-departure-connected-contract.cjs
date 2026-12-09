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
  const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-connected-'));
  const artifacts = path.join(repo, 'odd/scratch/verification-artifacts/attendance-departure-connected', `${Date.now()}-${process.pid}`);
  fs.mkdirSync(artifacts, { recursive: true });
  const manifest = { temp, stages: [], blocked: 'All CSS and scripts including theme.js, sgiel-ui.js and tailwind; no external requests.', result: 'running' };
  const log = name => fs.createWriteStream(path.join(artifacts, name));
  const serverOut = log('server-stdout.log'), serverErr = log('server-stderr.log'), browserLog = log('browser-console.log');
  let server, browser;
  const stage = s => { manifest.stages.push(s); console.log('PASS ' + s); };
  const env = { PATH: process.env.PATH, SystemRoot: process.env.SystemRoot, WINDIR: process.env.WINDIR,
    HOME: temp, USERPROFILE: temp, TEMP: temp, TMP: temp, TMPDIR: temp, XDG_CACHE_HOME: temp, XDG_CONFIG_HOME: temp,
    FIXTURE_DB: path.join(temp, 'fixture.sqlite'), FIXTURE_SESSION: temp, TZ: 'UTC' };
  for (const k of Object.keys(env)) if (env[k] === undefined) delete env[k];
  try {
    const port = await new Promise((resolve, reject) => {
      const socket = net.createServer(); socket.on('error', reject);
      socket.listen(0, '127.0.0.1', () => { const p = socket.address().port; socket.close(() => resolve(p)); });
    });
    const origin = `http://127.0.0.1:${port}`;
    server = spawn('php', ['-d', 'display_errors=stderr', '-S', `127.0.0.1:${port}`, path.join(repo, 'tests/fixtures/attendance-departure-browser-router.php')], { cwd: temp, env });
    server.stdout.pipe(serverOut); server.stderr.pipe(serverErr);
    await new Promise((resolve, reject) => {
      const timer = setTimeout(() => reject(new Error('server readiness timeout')), 5000);
      server.once('error', reject); server.once('exit', code => reject(new Error(`server exited ${code}`)));
      server.stderr.on('data', async data => {
        if (!data.toString().includes('Development Server')) return;
        try { const response = await fetch(origin + '/fixture-state', { signal: AbortSignal.timeout(4000) }); assert.equal(response.status, 200); clearTimeout(timer); resolve(); } catch (e) { clearTimeout(timer); reject(e); }
      });
    });
    stage('server ready and synthetic database initialized');
    browser = await chromium.launch({ executablePath: chromium.executablePath(), env, headless: true });
    const context = await browser.newContext({ javaScriptEnabled: false, serviceWorkers: 'block' });
    context.setDefaultTimeout(3000);
    await context.route('**/*', route => {
      const request = route.request(), url = new URL(request.url());
      if (url.origin === origin && ['document'].includes(request.resourceType()) && ['/asistencia','/asistencia/guardar','/asistencia/retiro','/asistencia/retiro/anular','/fixture/director','/fixture/auxiliary'].includes(url.pathname)) return route.continue();
      return route.abort();
    });
    const page = await context.newPage();
    page.on('console', m => browserLog.write(`console ${m.type()} ${m.text()}\n`));
    page.on('pageerror', e => browserLog.write(`pageerror ${e.stack}\n`));
    const state = async () => { const r = await fetch(origin + '/fixture-state'); assert.equal(r.status, 200); return r.json(); };
    let s = await state(); assert.equal(s.attendance.length, 0); assert.deepEqual(s.physical, []); assert.equal(s.orders.length, 0);
    await page.goto(origin + '/asistencia'); await expect(page.getByText('Presencia física actual:')).toContainText('0');
    stage('initial render and stored state have no attendance');
    const present = page.getByRole('radio', { name: 'Presente', exact: true }); await expect(present).toBeVisible(); await present.check();
    const saveResponse = page.waitForResponse(r => r.url() === origin + '/asistencia/guardar' && r.request().method() === 'POST');
    await page.getByRole('button', { name: 'Guardar Asistencia y Sincronizar Comedor' }).click();
    const savedPost = await saveResponse; assert.equal(savedPost.status(), 303); assert.equal(savedPost.headers().location, '/asistencia');
    await page.waitForURL(origin + '/asistencia'); await expect(page.getByText('Asistencia de la sala registrada.')).toBeVisible();
    stage('actual attendance POST redirects to successful render');
    s = await state(); assert.equal(s.roster[0].estado_presentismo, 'Presente'); assert.equal(s.attendance.length, 1); assert.equal(s.orders.length, 1); assert.equal(s.daily.total_presentes, 1);
    stage('actual save stores daily attendance and kitchen order');
    assert.equal(s.physical.length, 1); await expect(page.getByText('Presencia física actual:')).toContainText('1');
    stage('saved render and model show one physically present');
    const snapshot = { attendance: s.attendance, orders: s.orders, daily: s.daily };
    const before = Date.now();
    const departureResponse = page.waitForResponse(r => r.url() === origin + '/asistencia/retiro' && r.request().method() === 'POST');
    const button = page.getByRole('button', { name: 'Registrar Retiro / Salida anticipada', exact: true }); await expect(button).toBeVisible(); await button.click();
    const departurePost = await departureResponse; assert.equal(departurePost.status(), 303); assert.equal(departurePost.headers().location, '/asistencia');
    await page.waitForURL(origin + '/asistencia'); await expect(page.getByText('Retiro registrado.')).toBeVisible();
    stage('actual departure POST redirects to successful render');
    s = await state(); assert.deepEqual(s.physical, []); await expect(page.getByText('Presencia física actual:')).toContainText('0'); await expect(page.getByText('Retirado', { exact: false })).toBeVisible();
    stage('departure removes physical presence only');
    const history = page.getByText(/^Registro — /); const text = await history.textContent();
    const match = text.match(/Registro — (?:(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)|(\d\d\/\d\d\/\d{4} \d\d:\d\d)) — Actor 2/); assert.ok(match, text);
    if (match[1]) {
      const time = Date.parse(match[1].replace(' ', 'T') + 'Z'); assert.ok(time >= before - 1000 && time <= Date.now() + 1000);
    }
    stage('rendered history records synthetic actor and server time');
    assert.deepEqual({ attendance: s.attendance, orders: s.orders, daily: s.daily }, snapshot); assert.equal(s.roster[0].estado_presentismo, 'Presente');
    stage('stored attendance and orders and daily count preserved');
    const original = s.departures[0], firstHistory = s.history, firstAudits = s.audits, savedEvents = s.events;
    assert.equal(s.departures.length, 1); assert.equal(firstHistory.length, 1);
    await page.goto(origin + '/fixture/director');
    const annul = page.getByRole('button', { name: 'Anular retiro', exact: true });
    await expect(annul).toBeVisible(); await expect(page.getByText(/^Registro — /)).toBeVisible();
    stage('fixed synthetic director sees active history and annul form');
    const reason = 'Error "ficticio" <img src=x onerror=alert(1)>';
    await page.getByRole('textbox', { name: 'Motivo', exact: true }).fill(reason);
    const annulBefore = Date.now();
    const annulResponse = page.waitForResponse(r => r.url() === origin + '/asistencia/retiro/anular' && r.request().method() === 'POST');
    await annul.click(); const annulPost = await annulResponse;
    assert.equal(annulPost.status(), 303); assert.equal(annulPost.headers().location, '/asistencia');
    await page.waitForURL(origin + '/asistencia'); await expect(page.getByText('Retiro anulado.')).toBeVisible();
    await expect(page.getByText('Presencia física actual:')).toContainText('1');
    stage('director annul POST redirects and restores physical indicator');
    s = await state(); assert.deepEqual(s.physical, [Number(original.id_asistencia)]);
    assert.equal(s.departures.length, 1); assert.equal(s.departures[0].activo, null);
    assert.deepEqual({ ...s.departures[0], activo: original.activo }, original);
    assert.equal(s.history.length, 2); assert.deepEqual(s.history[0], firstHistory[0]);
    assert.equal(s.history[1].tipo, 'Anulacion'); assert.equal(Number(s.history[1].id_usuario), 3); assert.equal(s.history[1].motivo, reason);
    let eventTime = Date.parse(s.history[1].registrado_en.replace(' ', 'T') + 'Z'); assert.ok(eventTime >= annulBefore - 1000 && eventTime <= Date.now() + 1000);
    const region = page.getByRole('region', { name: 'Retiros y presencia física' });
    const arFormatted = s.history[1].registrado_en.replace(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}:\d{2}):\d{2}$/, '$3/$2/$1 $4');
    await expect(region.getByText(`Anulacion — ${arFormatted} — Actor 3 ${reason}`, { exact: true })).toBeVisible();
    assert.equal(await region.locator('img, script').count(), 0);
    stage('annul retains original record and escaped actor time and reason history');
    assert.deepEqual(s.audits.slice(0, firstAudits.length), firstAudits); assert.equal(s.audits.length, firstAudits.length + 1);
    assert.equal(s.audits.at(-1).accion, 'Anular Retiro'); assert.equal(Number(s.audits.at(-1).id_usuario), 3); assert.equal(Number(s.audits.at(-1).id_registro_afectado), Number(original.id_retiro));
    assert.equal(JSON.parse(s.audits.at(-1).detalle_cambio).motivo, reason);
    stage('annul appends exact director audit');
    await page.goto(origin + '/fixture/auxiliary');
    const laterBefore = Date.now();
    const laterResponse = page.waitForResponse(r => r.url() === origin + '/asistencia/retiro' && r.request().method() === 'POST');
    await page.getByRole('button', { name: 'Registrar Retiro / Salida anticipada', exact: true }).click();
    const laterPost = await laterResponse; assert.equal(laterPost.status(), 303); assert.equal(laterPost.headers().location, '/asistencia');
    await page.waitForURL(origin + '/asistencia'); await expect(page.getByText('Retiro registrado.')).toBeVisible();
    await expect(page.getByText('Presencia física actual:')).toContainText('0');
    s = await state(); assert.deepEqual(s.physical, []); assert.equal(s.departures.length, 2);
    assert.equal(s.departures[0].activo, null); assert.equal(Number(s.departures[1].activo), 1);
    assert.notEqual(s.departures[1].id_retiro, original.id_retiro); assert.equal(Number(s.departures[1].id_usuario), 2);
    assert.equal(s.history.length, 3); assert.equal(s.history[2].tipo, 'Registro'); assert.equal(Number(s.history[2].id_usuario), 2);
    assert.equal(s.history[2].id_retiro, s.departures[1].id_retiro); assert.equal(s.history[2].registrado_en, s.departures[1].registrado_en);
    eventTime = Date.parse(s.history[2].registrado_en.replace(' ', 'T') + 'Z'); assert.ok(eventTime >= laterBefore - 1000 && eventTime <= Date.now() + 1000);
    stage('later actual departure creates a distinct sole active record and third event');
    assert.equal(s.audits.length, firstAudits.length + 2); assert.equal(s.audits.at(-1).accion, 'Registrar Retiro');
    assert.equal(Number(s.audits.at(-1).id_usuario), 2); assert.equal(s.audits.at(-1).id_registro_afectado, s.departures[1].id_retiro);
    assert.deepEqual({ attendance: s.attendance, orders: s.orders, daily: s.daily }, snapshot); assert.deepEqual(s.events, savedEvents);
    await expect(page.getByText(/^Registro — /)).toHaveCount(2); await expect(page.getByText(/^Anulacion — /)).toHaveCount(1);
    stage('later audit and complete history preserved without changing daily records or orders');
    manifest.result = 'passed'; console.log(`OK: ${manifest.stages.length} checks; synthetic connected browser HTTP.`);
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
