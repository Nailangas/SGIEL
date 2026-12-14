'use strict';
const fs = require('node:fs'), os = require('node:os'), path = require('node:path'), net = require('node:net');
const assert = require('node:assert/strict');
const { spawn } = require('node:child_process');
const repo = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(repo, 'storage/playwright-browsers');
const { chromium, expect } = require('@playwright/test');
async function main() {
  const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-assignment-board-'));
  const artifacts = path.join(repo, 'odd/scratch/verification-artifacts/assignment-board-browser', `${Date.now()}-${process.pid}`);
  fs.mkdirSync(artifacts, { recursive: true });
  const manifest = { temp, stages: [], result: 'running', boundary: 'Fixed synthetic actor, not authentication; JS and non-document resources blocked, no visual claim; isolated SQLite.' };
  const out = fs.createWriteStream(path.join(artifacts, 'server-stdout.log'));
  const err = fs.createWriteStream(path.join(artifacts, 'server-stderr.log'));
  const browserLog = fs.createWriteStream(path.join(artifacts, 'browser.log'));
  const env = { PATH: process.env.PATH, SystemRoot: process.env.SystemRoot, WINDIR: process.env.WINDIR,
    HOME: temp, USERPROFILE: temp, TEMP: temp, TMP: temp, TMPDIR: temp, XDG_CACHE_HOME: temp, XDG_CONFIG_HOME: temp,
    FIXTURE_DB: path.join(temp, 'fixture.sqlite'), FIXTURE_SESSION: temp, TZ: 'UTC' };
  for (const key of Object.keys(env)) if (env[key] === undefined) delete env[key];
  let server, browser;
  const stage = name => { manifest.stages.push(name); console.log('PASS ' + name); };
  try {
    const port = await new Promise((resolve, reject) => { const socket = net.createServer(); socket.on('error', reject); socket.listen(0, '127.0.0.1', () => { const p = socket.address().port; socket.close(() => resolve(p)); }); });
    const origin = `http://127.0.0.1:${port}`;
    server = spawn('php', ['-d', 'display_errors=stderr', '-S', `127.0.0.1:${port}`, path.join(repo, 'tests/fixtures/assignment-board-browser-router.php')], { cwd: temp, env });
    server.stdout.pipe(out); server.stderr.pipe(err);
    await new Promise((resolve, reject) => {
      const timer = setTimeout(() => reject(new Error('server readiness timeout')), 5000);
      server.once('error', reject); server.once('exit', code => reject(new Error(`server exited ${code}`)));
      server.stderr.on('data', async data => { if (!data.toString().includes('Development Server')) return;
        try { const r = await fetch(origin + '/fixture-state', { signal: AbortSignal.timeout(3000) }); assert.equal(r.status, 200); clearTimeout(timer); resolve(); }
        catch (e) { clearTimeout(timer); reject(e); }
      });
    });
    stage('synthetic server ready');
    const state = async () => { const r = await fetch(origin + '/fixture-state', { signal: AbortSignal.timeout(3000) }); assert.equal(r.status, 200); return r.json(); };
    const before = await state(); assert.equal(before.board.salitas[0].asignacion, null); assert.deepEqual(before.assignments, []); assert.deepEqual(before.history, []); assert.deepEqual(before.audit, []);
    stage('initial state empty');
    browser = await chromium.launch({ executablePath: chromium.executablePath(), env, headless: true });
    const context = await browser.newContext({ javaScriptEnabled: false, serviceWorkers: 'block' }); context.setDefaultTimeout(3000);
    await context.route('**/*', route => { const r = route.request(), u = new URL(r.url());
      if (u.origin === origin && r.resourceType() === 'document' && ((r.method() === 'GET' && u.pathname === '/asignaciones') || (r.method() === 'POST' && u.pathname === '/asignaciones/asignar'))) return route.continue();
      return route.abort();
    });
    const page = await context.newPage(); page.on('console', m => browserLog.write(`console ${m.type()} ${m.text()}\n`)); page.on('pageerror', e => browserLog.write(`pageerror ${e.stack}\n`));
    const initial = await page.goto(origin + '/asignaciones?fecha=2026-11-16&turno=Manana'); assert.equal(initial.status(), 200);
    const room = page.locator('article.assignment-room'); await expect(room.getByRole('heading', { name: 'Sala Uno' })).toBeVisible();
    await expect(room.getByText('Sin cobertura')).toBeVisible(); await expect(room.locator('.assignment-state')).toHaveText('Descubierta');
    const form = room.locator('form[method="post"]');
    for (const [name, value] of Object.entries({ id_espacio:'1', fecha:'2026-11-16', turno:'Manana', csrf:'synthetic-csrf' })) await expect(form.locator(`[name="${name}"]`)).toHaveValue(value);
    await expect(form.locator('option[value="1"]')).toHaveText(/Auxiliar, Ana\s+\(Disponible\)/); await form.locator('select[name="id_auxiliar"]').selectOption('1');
    stage('real view initial state and selected available auxiliary');
    const postPromise = page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/asignaciones/asignar');
    const getPromise = page.waitForResponse(r => r.request().method() === 'GET' && new URL(r.url()).pathname === '/asignaciones' && r.request().redirectedFrom());
    await form.getByRole('button', { name: 'Cubrir solo por hoy', exact: true }).click();
    const post = await postPromise, get = await getPromise;
    assert.equal(post.status(), 303); assert.equal(post.headers().location, '/asignaciones?fecha=2026-11-16&turno=Manana');
    assert.deepEqual(Object.fromEntries(new URLSearchParams(post.request().postData())), { csrf:'synthetic-csrf', id_espacio:'1', fecha:'2026-11-16', turno:'Manana', id_auxiliar:'1' });
    assert.equal(get.status(), 200); assert.equal(page.url(), origin + '/asignaciones?fecha=2026-11-16&turno=Manana');
    stage('actual POST and 303 redirected GET');
    await expect(page.getByRole('status')).toHaveText('Cobertura "Solo por hoy" guardada correctamente.');
    await expect(room.locator('.assignment-state')).toHaveText(/Solo por hoy/); await expect(room.getByText('Auxiliar, Ana', { exact:true })).toBeVisible();
    await expect(page.locator('time[data-iso="2026-11-16"]')).toHaveText('16/11/2026'); await expect(page.getByRole('heading', { name:'Organización de salas · Turno Mañana' })).toBeVisible();
    stage('actual redirected view shows responsible, status, date and shift');
    const saved = await state(), a = saved.board.salitas[0].asignacion;
    assert.equal(a.id_auxiliar, 1); assert.equal(a.estado_cobertura, 'Activa'); assert.equal(saved.assignments.length, 1);
    assert.deepEqual(saved.assignments[0], { id_asignacion:1, id_auxiliar:1, id_espacio:1, fecha_asignacion:'2026-11-16', turno:'Manana', estado_cobertura:'Activa', asignado_por_directora:1 });
    assert.equal(saved.history.length, 1); assert.equal(saved.history[0].id_usuario, 1); assert.equal(saved.history[0].origen_anterior, 'Inexistente'); assert.deepEqual(JSON.parse(saved.history[0].posterior), saved.assignments[0]);
    assert.equal(saved.audit.length, 1); assert.equal(saved.audit[0].id_usuario, 1); assert.equal(saved.audit[0].accion, 'Asignar Auxiliar Sala'); assert.equal(saved.audit[0].id_registro_afectado, 1);
    stage('public board and history plus audit readback record synthetic actor');
    const reload = await page.reload(); assert.equal(reload.status(), 200); assert.deepEqual(await state(), saved);
    stage('subsequent GET preserves assignment, history and audit');
    manifest.result = 'passed'; console.log(`OK: ${manifest.stages.length} checks`);
  } catch (e) { manifest.result = 'failed'; manifest.error = e.stack; throw e; }
  finally {
    if (browser) await browser.close();
    if (server && server.exitCode === null) { server.kill(); await new Promise(resolve => { server.once('exit', resolve); setTimeout(resolve, 2000); }); }
    out.end(); err.end(); browserLog.end(); fs.writeFileSync(path.join(artifacts, 'manifest.json'), JSON.stringify(manifest, null, 2));
    console.log(`ARTIFACTS ${artifacts}`); console.log(`TEMP ${temp}`);
  }
}
main().catch(e => { console.error(e); process.exitCode = 1; });
