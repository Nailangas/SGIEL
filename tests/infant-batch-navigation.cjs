'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const net = require('node:net');
const { spawn, spawnSync } = require('node:child_process');
const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(root, 'storage/playwright-browsers');
const { chromium } = require('playwright');
(async () => {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-navigation-'));
  let server, browser;
  try {
    const db = path.join(dir, 'fixture.sqlite');
    const init = spawnSync('php', ['tests/fixtures/infant-batch-navigation.php', db], { cwd: root, encoding: 'utf8' });
    assert.equal(init.status, 0, init.stderr); assert.equal(init.stderr, '');
    const listener = net.createServer();
    await new Promise(resolve => listener.listen(0, '127.0.0.1', resolve));
    const port = listener.address().port;
    await new Promise(resolve => listener.close(resolve));
    server = spawn('php', ['-S', `127.0.0.1:${port}`, 'tests/fixtures/infant-batch-router.php'], {
      cwd: root, env: { ...process.env, BATCH_FIXTURE_DB: db, BATCH_NAVIGATION_FIXTURE: '1' }, stdio: ['ignore', 'pipe', 'pipe']
    });
    let stderr = '', stdout = '';
    server.stderr.on('data', data => { stderr += data; }); server.stdout.on('data', data => { stdout += data; });
    await new Promise((resolve, reject) => { server.stderr.once('data', resolve); server.once('error', reject); server.once('exit', code => reject(Error(`server exited ${code}: ${stderr}`))); });
    const executablePath = chromium.executablePath();
    assert.equal(path.normalize(executablePath), path.normalize(path.join(root, 'storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe')));
    browser = await chromium.launch({ executablePath, headless: true });
    const page = await browser.newPage(); page.setDefaultTimeout(4000);
    page.on('pageerror', error => console.error('PAGEERROR', error.stack));
    const origin = `http://127.0.0.1:${port}`;
    await page.goto(origin + '/infantes');
    await page.evaluate(() => { window.SGIELModal = { open(o) { const box = document.createElement('div'); box.id = 'fixture-modal'; box.innerHTML = o.bodyHtml + o.footerHtml; document.body.appendChild(box); }, close() {} }; });
    await page.locator('.infant-batch-check').check();
    await page.locator('#btn-open-infant-batch').click();
    await page.locator('#batch-accion').selectOption('baja');
    await page.locator('[name=motivo]').fill('Egreso');
    await page.locator('[name=confirmar]').check();
    await page.locator('#infant-filters [name=dni]').fill('00000101');
    await page.locator('#infant-filters [name=nombre]').fill('Ana & Sol');
    await page.locator('#infant-filters [name=estado]').selectOption('Activo');
    await page.locator('#infant-filters [name=id_espacio]').selectOption('1');
    await page.locator('#infant-filters [name=turno]').selectOption('Manana');
    let posts = 0; page.on('request', req => { if (req.method() === 'POST' && new URL(req.url()).pathname === '/infantes/lote') posts++; });
    await Promise.all([page.waitForLoadState('load').catch(() => {}), page.locator('button[form=infant-modal-batch-form]').click()]);
    await page.waitForTimeout(700);
    const url = new URL(page.url());
    assert.deepEqual(Object.fromEntries(url.searchParams), { dni:'00000101', nombre:'Ana & Sol', id_espacio:'1', turno:'Manana', estado:'Activo' }, 'actual destination retains allowed filters');
    assert.equal(url.pathname, '/infantes'); assert.equal(posts, 1);
    assert.equal(await page.locator('.alert-success').textContent(), 'Se actualizaron 1 expedientes exitosamente.');
    await page.reload(); assert.equal(await page.locator('.alert-success').count(), 0);
    assert.equal(stdout, ''); assert.doesNotMatch(stderr, /PHP (Warning|Fatal|Notice|Parse)|Uncaught/);
    console.log('PASS actual destination filters, single POST, flash once'); console.log('CHECKS 1 FAILURES 0');
  } finally {
    if (browser) await browser.close();
    if (server) { server.kill(); await new Promise(resolve => server.once('exit', resolve)); }
    fs.rmSync(dir, { recursive: true, force: true });
  }
})().catch(error => { console.error(error.stack); process.exitCode = 1; });
