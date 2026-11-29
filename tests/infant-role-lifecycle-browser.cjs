'use strict';
if (process.argv.length !== 3 || process.argv[2] !== '--isolated-only') {
  console.error('Usage: node tests/infant-role-lifecycle-browser.cjs --isolated-only'); process.exit(2);
}
const assert = require('node:assert/strict');
const path = require('node:path');
const { spawn } = require('node:child_process');
const { chromium } = require('playwright');
const browserLaunchOptions = require('./helpers/browser-launch.cjs');
const root = path.resolve(__dirname, '..');
(async () => {
  let fixture, browser, fixtureError = '', exit;
  try {
    fixture = spawn('php', ['tests/infant-role-lifecycle-acceptance.php', '--browser-fixture'], {
      cwd: root, env: { PATH: process.env.PATH || '', SYSTEMROOT: process.env.SYSTEMROOT || '', TEMP: require('node:os').tmpdir(), TMP: require('node:os').tmpdir() },
      stdio: ['pipe', 'pipe', 'pipe']
    });
    fixture.stderr.on('data', data => { fixtureError += data; });
    exit = new Promise(resolve => fixture.once('exit', (code, signal) => resolve({ code, signal })));
    const address = await new Promise((resolve, reject) => {
      let output = ''; const timer = setTimeout(() => reject(Error('Fixture startup timed out')), 10000);
      fixture.on('error', reject);
      fixture.once('exit', code => reject(Error(`Fixture exited before ready: ${code} ${fixtureError}`)));
      fixture.stdout.on('data', data => {
        output += data;
        if (!output.includes('\n')) return;
        clearTimeout(timer);
        const match = /^READY (127\.0\.0\.1:[0-9]+)\r?\n$/.exec(output);
        if (!match) reject(Error('Invalid fixture ready response')); else resolve(match[1]);
      });
    });
    const origin = `http://${address}`;
    browser = await chromium.launch({ ...browserLaunchOptions(), headless: true });
    const page = await browser.newPage(); page.setDefaultTimeout(5000);
    await page.route('**/*', route => {
      const url = new URL(route.request().url());
      return url.origin === origin ? route.continue() : route.abort();
    });
    await page.goto(origin + '/login');
    await page.locator('#username').fill('fixture.admin');
    await page.locator('#password').fill('FixtureAdmin42!');
    await Promise.all([page.waitForURL(origin + '/'), page.locator('button[type=submit]').click()]);
    await page.goto(origin + '/infantes?dni=00000101&nombre=Uno');
    assert.equal(await page.locator('#infant-filters [name=dni]').inputValue(), '00000101');
    assert.equal(await page.locator('#infant-filters [name=nombre]').inputValue(), 'Uno');
    const expected = [['dni', '00000101'], ['nombre', 'Uno']];
    const exactFilters = location => {
      const url = new URL(location, origin);
      assert.equal(url.origin, origin); assert.equal(url.pathname, '/infantes');
      assert.deepEqual([...url.searchParams.entries()].sort(), expected);
    };
    let posts = 0;
    page.on('request', request => { if (request.method() === 'POST' && new URL(request.url()).pathname === '/infantes/lote') posts++; });
    for (const [action, state] of [['baja', 'Baja Logica'], ['reactivar', 'Activo']]) {
      await page.locator('.infant-batch-check').check();
      await page.locator('#btn-open-infant-batch').click();
      await page.locator('#batch-accion').selectOption(action);
      if (action === 'baja') await page.locator('#infant-modal-batch-form [name=motivo]').fill('Motivo ficticio');
      else {
        await page.locator('#batch-espacio').selectOption('1');
        await page.locator('#batch-turno').selectOption('Manana');
        await page.locator('#infant-modal-batch-form [name=ciclo]').fill('2027');
      }
      await page.locator('#infant-modal-batch-form [name=confirmar]').check();
      const before = posts;
      const [response] = await Promise.all([
        page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/infantes/lote'),
        page.waitForNavigation({ waitUntil: 'load' }),
        page.locator('button[form=infant-modal-batch-form]').click()
      ]);
      assert.equal(response.status(), 303); exactFilters(response.headers().location);
      exactFilters(page.url()); assert.equal(posts, before + 1);
      const row = page.locator('tr').filter({ hasText: 'Prueba, Uno' });
      assert.equal(await row.count(), 1); assert.equal(await row.locator('td').nth(7).innerText(), state);
      assert.equal(await page.locator('.alert-success').count(), 1);
      assert.equal((await page.locator('.alert-success').innerText()).trim(), 'Se actualizaron 1 expedientes exitosamente.');
      assert.equal(await page.locator('#infant-filters [name=dni]').inputValue(), '00000101');
      assert.equal(await page.locator('#infant-filters [name=nombre]').inputValue(), 'Uno');
      await page.reload(); assert.equal(await page.locator('.alert-success').count(), 0);
      console.log(`PASS native ${action} POST, filters, state and single flash`);
    }
    console.log('CHECKS 2 FAILURES 0');
  } finally {
    if (browser) await browser.close();
    if (fixture) {
      fixture.stdin.end('\n');
      const result = await exit;
      if (result.code !== 0 || fixtureError) throw Error(`Fixture shutdown: ${JSON.stringify(result)} ${fixtureError}`);
    }
  }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
