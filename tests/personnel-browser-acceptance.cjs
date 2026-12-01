'use strict';
// PREPARED ONLY. Review before ONE authorized execution:
// node tests/personnel-browser-acceptance.cjs --run
// Synthetic browser integration, not deployed/native DB acceptance or M2 closure.
// No screenshots/traces/storage dumps; all mutable state and browser caches live in owned OS temp.
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const crypto = require('node:crypto');
const net = require('node:net');
const assert = require('node:assert/strict');
const { spawn, spawnSync } = require('node:child_process');
const repo = path.resolve(__dirname, '..');
const fixture = path.join(__dirname, 'personnel-browser-fixture.php');
let checks = 0;
function check(ok, label) { assert.ok(ok, label); ++checks; console.log(`PASS ${label}`); }
const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
async function port() {
  const socket = net.createServer();
  await new Promise((resolve, reject) => { socket.once('error', reject); socket.listen(0, '127.0.0.1', resolve); });
  const number = socket.address().port;
  await new Promise((resolve, reject) => socket.close(error => error ? reject(error) : resolve()));
  assert.notEqual(number, 3000); // No fallback/retry against an occupied address.
  return number;
}
function owned(root, nonce) {
  assert.equal(fs.realpathSync(path.dirname(root)), fs.realpathSync(os.tmpdir()));
  assert.ok(path.basename(root).startsWith('sgiel-personnel-browser-'));
  assert.equal(fs.realpathSync(root), root);
  assert.equal(fs.readFileSync(path.join(root, 'owner'), 'utf8'), nonce);
  // Validate the complete tree before any cleanup; refuse links or special files.
  function inspect(dir) {
    for (const name of fs.readdirSync(dir)) {
      const entry = path.join(dir, name); const stat = fs.lstatSync(entry);
      assert.ok(!stat.isSymbolicLink() && (stat.isDirectory() || stat.isFile()));
      if (stat.isDirectory()) inspect(entry);
    }
  }
  inspect(root);
}
async function stop(child) {
  if (!child || child.exitCode !== null || child.signalCode !== null) return;
  child.kill();
  const ended = await Promise.race([new Promise(resolve => child.once('exit', () => resolve(true))), delay(5000).then(() => false)]);
  assert.ok(ended || child.exitCode !== null || child.signalCode !== null, 'owned PHP process termination');
}
async function run() {
  if (process.argv.length !== 3 || process.argv[2] !== '--run') {
    console.log('Preparation only. After review/authorization: node tests/personnel-browser-acceptance.cjs --run'); return;
  }
  // Existing installed browser only; never download or use live application server.
  process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(repo, 'storage', 'playwright-browsers');
  const { chromium, expect } = require('@playwright/test');
  const executablePath = chromium.executablePath();
  assert.ok(executablePath.startsWith(repo + path.sep) && fs.existsSync(executablePath), 'installed project Chromium required');
  const root = fs.realpathSync(fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-personnel-browser-')));
  const nonce = crypto.randomBytes(24).toString('hex');
  fs.writeFileSync(path.join(root, 'owner'), nonce, { flag: 'wx' });
  fs.mkdirSync(path.join(root, 'sessions'));
  const env = { PATH: process.env.PATH, SystemRoot: process.env.SystemRoot, WINDIR: process.env.WINDIR,
    TEMP: root, TMP: root, TMPDIR: root, SGIEL_FIXTURE_ROOT: root, SGIEL_FIXTURE_NONCE: nonce };
  for (const key of Object.keys(env)) if (env[key] === undefined) delete env[key];
  // PHP's canonical system temp guard must use the same approved OS temp, not browser cache subdir.
  const phpArgs = ['-d', `sys_temp_dir=${fs.realpathSync(os.tmpdir())}`, '-d', 'display_errors=0'];
  function privateCheck(mode) {
    owned(root, nonce);
    const result = spawnSync('php', [...phpArgs, fixture, mode, root, nonce], {
      cwd: root, env, encoding: 'utf8', timeout: 10000, maxBuffer: 4096,
    });
    check(!result.error && result.status === 0 && result.signal === null && result.stderr === ''
      && result.stdout === 'PASS private fixture assertion\n', `private ${mode} (rows, audit, counters)`);
  }
  let server, browser, serverError = false, serverDiagnostics = false;
  let deadline;
  try {
    privateCheck('init');
    const listenPort = await port();
    const origin = `http://127.0.0.1:${listenPort}`;
    server = spawn('php', [...phpArgs, '-S', `127.0.0.1:${listenPort}`, '-t', root, fixture], {
      cwd: root, env, stdio: ['ignore', 'pipe', 'pipe'],
    });
    server.on('error', () => { serverError = true; });
    server.stdout.on('data', () => { serverDiagnostics = true; });
    server.stderr.on('data', chunk => {
      // Never echo server output (requests can contain synthetic input); only flag diagnostics.
      if (/PHP (?:Warning|Fatal|Notice|Deprecated)|Uncaught/.test(chunk.toString())) serverDiagnostics = true;
    });
    const identity = crypto.createHash('sha256').update(nonce).digest('hex');
    let ready = false;
    for (let i = 0; i < 50; ++i) {
      assert.ok(!serverError && server.exitCode === null && server.signalCode === null, 'owned server remains running');
      try {
        const response = await fetch(origin + '/login', { signal: AbortSignal.timeout(500), redirect: 'manual' });
        // An unrelated listener must never receive credentials or browser traffic.
        assert.equal(response.headers.get('x-sgiel-fixture'), identity);
        assert.equal(response.status, 200); await response.arrayBuffer(); ready = true; break;
      } catch (error) { if (error instanceof assert.AssertionError) throw error; await delay(50); }
    }
    check(ready, 'owned nonce-bound loopback ephemeral server');
    browser = await chromium.launch({ executablePath, headless: true, env, timeout: 15000 });
    deadline = setTimeout(() => { void browser.close(); }, 120000);
    const context = await browser.newContext({ javaScriptEnabled: false, serviceWorkers: 'block' });
    context.setDefaultTimeout(5000); context.setDefaultNavigationTimeout(5000);
    await context.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
    const page = await context.newPage();
    async function go(url, status = 200) {
      const response = await page.goto(origin + url);
      expect(response.status()).toBe(status);
      expect(response.headers()['x-sgiel-fixture']).toBe(identity);
    }
    async function hidden(form) {
      await expect(form.locator('input[name=csrf]')).toHaveAttribute('type', 'hidden');
      await expect(form.locator('input[name=csrf]')).toHaveValue(/^[a-f0-9]{64}$/);
    }
    async function submit(form, name) {
      await hidden(form);
      const [response] = await Promise.all([page.waitForNavigation(), form.getByRole('button', { name, exact: true }).click()]);
      expect(response.status()).toBe(200);
    }
    async function privacy() {
      const html = await page.content();
      check(!html.includes('7391') && !html.includes('8642') && !/\$2[aby]\$|password_hash|pin_fichaje/.test(html), 'no PIN/hash rendered');
    }
    async function login(username) {
      await go('/login'); const form = page.locator('form[action="/login"]');
      await form.locator('[name=username]').fill(username);
      await form.locator('[name=password]').fill('Fiction-only-password-42!');
      await submit(form, 'Ingresar'); expect(page.url()).toBe(origin + '/');
      const cookie = (await context.cookies()).find(c => c.name === 'SGIELSESSID');
      expect(cookie).toMatchObject({ httpOnly: true, sameSite: 'Lax', path: '/' });
      check(true, 'real AuthController login and scoped session cookie');
    }
    await go('/personal'); expect(page.url()).toBe(origin + '/login');
    await login('ficticia_auxiliar'); privateCheck('checkpoint');
    for (const url of ['/personal','/personal/ficha?id=1','/personal/alta','/personal/editar?id=1','/personal/baja?id=1']) {
      await go(url,403); expect(await page.locator('body').innerText()).toBe('Acceso denegado.');
    }
    // POST denials too: route roles must precede controller mutation/CSRF handling.
    for (const url of ['/personal/alta','/personal/editar','/personal/baja']) {
      const response = await context.request.post(origin + url, { form: { id:'1', csrf:'invalid' } });
      expect(response.status()).toBe(403); expect(await response.text()).toBe('Acceso denegado.');
    }
    privateCheck('unchanged');
    await context.clearCookies(); await login('ficticia_directora'); privateCheck('checkpoint');
    await go('/personal');
    await expect(page.locator('[data-personnel-row]')).toHaveCount(1);
    const search=page.locator('form[method=get]'); await search.locator('[name=dni]').fill('30000001');
    await Promise.all([page.waitForNavigation(), search.getByRole('button',{name:'Buscar',exact:true}).click()]);
    await expect(page.locator('[data-personnel-row]')).toHaveCount(1);
    await expect(page.locator('[data-personnel-row]')).toContainText('Cometa, Ficticia');
    await page.getByRole('link',{name:'Ver ficha',exact:true}).click();
    expect(page.url()).toBe(origin + '/personal/ficha?id=1'); await privacy(); privateCheck('unchanged');
    // Actual form tokens; reject one deliberately corrupted token per mutation endpoint, before business validation.
    for (const [url, action] of [['/personal/alta','/personal/alta'],['/personal/editar?id=1','/personal/editar'],['/personal/baja?id=1','/personal/baja']]) {
      await go(url); const form=page.locator(`form[action="${action}"]`); await hidden(form);
      const payload=await form.evaluate(el => Object.fromEntries(new FormData(el)));
      const response=await context.request.post(origin + action,{ form:{ ...payload, csrf:'invalid' } });
      expect(response.status()).toBe(403); expect(await response.text()).toBe('Solicitud inválida.'); privateCheck('unchanged');
    }
    await go('/personal/alta');
    const create=page.locator('form[action="/personal/alta"]');
    for(const [name,value] of Object.entries({dni:'30000009',nombre:'Ficticia',apellido:'Nebulosa',telefono_whatsapp:'+5491123456789',valor_hora:'25.00',pin:'7391'})) await create.locator(`[name=${name}]`).fill(value);
    await expect(create.locator('[name=pin]')).toHaveAttribute('type','password');
    await create.locator('[name=funcion_operativa]').selectOption('Cocina y Comedor');
    await submit(create,'Registrar Personal'); expect(page.url()).toBe(origin + '/personal/ficha?id=2');
    await expect(page.locator('[data-personnel-row]')).toContainText('Nebulosa, Ficticia'); await privacy(); privateCheck('created');
    await page.getByRole('link',{name:'Editar datos',exact:true}).last().click();
    const edit=page.locator('form[action="/personal/editar"]');
    await expect(edit.locator('[name=snapshot]')).toHaveAttribute('type','hidden');
    await expect(edit.locator('[name=snapshot]')).toHaveValue(/^[a-f0-9]{64}$/);
    await edit.locator('[name=nombre]').fill('Ficticia Editada'); await submit(edit,'Guardar cambios');
    expect(page.url()).toBe(origin + '/personal/ficha?id=2');
    await expect(page.locator('[data-personnel-row]')).toContainText('Nebulosa, Ficticia Editada'); await privacy(); privateCheck('edited');
    await page.getByRole('link',{name:/Dar de [Bb]aja/}).last().click();
    await expect(page.getByRole('heading',{name:'Dar de baja personal voluntario'})).toBeVisible();
    await expect(page.locator('form[action="/personal/baja"] [name=snapshot]')).toHaveValue(/^[a-f0-9]{64}$/);
    await privacy(); privateCheck('unchanged');
    await page.getByRole('link',{name:'Cancelar',exact:true}).click();
    expect(page.url()).toBe(origin + '/personal/ficha?id=2'); privateCheck('unchanged');
    await page.getByRole('link',{name:/Dar de [Bb]aja/}).last().click();
    const deactivate=page.locator('form[action="/personal/baja"]');
    await deactivate.locator('[name=motivo]').fill('Fin de colaboración ficticia');
    await deactivate.locator('[name=confirmar]').check(); await submit(deactivate,'Confirmar Baja Lógica');
    expect(page.url()).toBe(origin + '/personal/ficha?id=2');
    await expect(page.getByRole('status')).toHaveText('El colaborador ha sido dado de baja correctamente conservando su historial');
    await expect(page.locator('[data-personnel-row]')).toContainText('Inactivo');
    await expect(page.getByRole('link',{name:'Editar datos',exact:true})).toHaveCount(0);
    await privacy(); privateCheck('deactivated');
    for(const url of ['/state','/fixture.sqlite','/checkpoint.json','/owner']) await go(url,404);
    privateCheck('unchanged'); check(!serverDiagnostics && !serverError,'no PHP diagnostics');
    await context.close();
    console.log(`CHECKS ${checks} FAILURES 0; synthetic isolated integration only; no module closure`);
  } finally {
    clearTimeout(deadline);
    // Nested finally ensures PHP shutdown even if browser close fails; cleanup only after handles have ended.
    try { if(browser) await browser.close(); }
    finally {
      try { await stop(server); }
      finally {
        if (!server || server.exitCode !== null || server.signalCode !== null) {
          owned(root,nonce); fs.rmSync(root,{recursive:true}); console.log('CLEANUP owned fixture removed');
        } else { console.error('RESIDUAL owned fixture retained: server still running'); }
      }
    }
  }
}
run().catch(() => { console.error('FAIL personnel browser acceptance (details suppressed; no input/token/DB dump)'); process.exitCode=1; });
