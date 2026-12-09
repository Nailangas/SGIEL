const path = require('node:path');
const assert = require('node:assert/strict');
const http = require('node:http');
const { execFileSync } = require('node:child_process');
const { readFileSync } = require('node:fs');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(__dirname, '..', 'storage', 'playwright-browsers');
const { chromium } = require('@playwright/test');
const root = path.join(__dirname, '..');
const php = `
const BASE_PATH = '';
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
require $argv[1];
$r = ['infante'=>['id_infante'=>1,'nombre'=>'Fixture','apellido'=>'Synthetic','dni'=>'1'],
 'ficha'=>['id_ficha'=>1], 'vacunas'=>[], 'alergias'=>[], 'aptos'=>[], 'cardio'=>[]];
$error = $success = ''; $canAddApto = $canAddVaccine = true;
ob_start(); require $argv[2]; echo ob_get_clean();
`;
(async () => {
  const html = execFileSync(process.env.PHP_BINARY || 'php', ['-r', php,
    path.join(root, 'models/MedicalRecord.php'), path.join(root, 'views/medical/index.php')],
    { encoding: 'utf8', timeout: 5000 });
  const script = readFileSync(path.join(root, 'public/sgiel-ui.js'));
  const malicious = '<img src=x onerror=alert(1)> synthetic';
  let scenario, requests = [], payload = '', release, received;
  const server = http.createServer((req, res) => {
    const url = new URL(req.url, 'http://127.0.0.1');
    const send = (status, type, body, headers = {}) => {
      requests.push({ method: req.method, path: url.pathname, status });
      res.writeHead(status, { 'content-type': type, ...headers }); res.end(body);
    };
    if (req.method === 'GET' && url.pathname === '/view') return send(200, 'text/html', html);
    if (req.method === 'GET' && url.pathname === '/public/sgiel-ui.js') return send(200, 'application/javascript', script);
    if (req.method === 'GET' && url.pathname === '/saved') return send(200, 'text/html', 'saved');
    if (req.method === 'POST' && url.pathname === '/infantes/medica/componente') {
      req.setEncoding('utf8'); req.on('data', chunk => { payload += chunk; });
      req.on('end', async () => {
        if (['pending', 'lifecycle'].includes(scenario)) { received(); await new Promise(resolve => { release = resolve; }); }
        if (scenario === 'redirect') return send(200, 'application/json', JSON.stringify({ redirect: '/saved' }));
        if (scenario === 'bad-json') return send(200, 'application/json', '{');
        if (scenario === 'bad-schema') return send(200, 'application/json', JSON.stringify({ redirect: 1 }));
        if (scenario === 'external') return send(200, 'application/json', JSON.stringify({ redirect: 'https://example.invalid/' }));
        const status = ['markup', 'pending', 'lifecycle'].includes(scenario) ? 409 : Number(scenario);
        send(status, 'text/plain; charset=utf-8', scenario === '409' ? 'Nivel de gravedad de alergia inválido.' : malicious);
      });
      return;
    }
    send(404, 'text/plain', 'not found');
  });
  await new Promise((resolve, reject) => { server.once('error', reject); server.listen(0, '127.0.0.1', resolve); });
  const origin = `http://127.0.0.1:${server.address().port}`;
  let browser;
  try {
    browser = await chromium.launch({ headless: true });
    for (scenario of ['409', 'markup', '403', '500', 'network', '200', 'bad-json', 'bad-schema', 'external', 'redirect', 'pending', 'lifecycle']) {
      requests = []; payload = '';
      const page = await browser.newPage();
      let attemptedPosts = 0;
      await page.route('**/*', async route => {
        const req = route.request(), url = new URL(req.url());
        if (url.origin !== origin) return route.abort();
        if (url.pathname === '/infantes/medica/componente' && req.method() === 'POST') {
          attemptedPosts++;
          assert.equal(req.headers().accept, 'application/json');
          if (scenario === 'network') return route.abort('failed');
        }
        return route.continue();
      });
      await page.goto(`${origin}/view`);
      await page.locator('[data-med-modal=alergia]').click();
      const form = page.locator('#med-modal-form-alergia');
      await form.locator('[name=alergeno_prohibido]').fill('Synthetic allergen');
      await form.locator('[name=dieta_sustituta]').fill('Synthetic diet');
      await form.locator('[name=nivel_gravedad]').evaluate(el => { el.add(new Option('Synthetic invalid', '__invalid__')); el.value = '__invalid__'; });
      assert.equal(await form.evaluate(el => el.checkValidity()), true);
      const started = new Promise(resolve => { received = resolve; });
      await page.locator('button[form=med-modal-form-alergia]').click();
      if (scenario === 'pending') {
        await started;
        await form.evaluate(el => el.requestSubmit());
        assert.equal(attemptedPosts, 1);
        release();
      }
      if (scenario === 'lifecycle') {
        await started;
        await page.locator('[data-modal-close]:visible').click();
        await page.locator('[data-med-modal=alergia]').click();
        const response = page.waitForResponse(r => r.url().endsWith('/infantes/medica/componente'));
        release();
        assert.equal((await response).status(), 409);
        await assert.doesNotReject(() => form.locator('[role=alert]').waitFor({ state: 'hidden', timeout: 3000 }));
        assert.equal(await page.locator('button[form=med-modal-form-alergia]').isEnabled(), true);
        assert.equal(await form.locator('[name=alergeno_prohibido]').inputValue(), '');
      } else if (scenario === 'redirect') {
        await page.waitForURL(`${origin}/saved`, { timeout: 3000 });
        assert.deepEqual(requests.filter(r => ['/infantes/medica/componente', '/saved'].includes(r.path)), [
          { method: 'POST', path: '/infantes/medica/componente', status: 200 },
          { method: 'GET', path: '/saved', status: 200 },
        ]);
      } else {
        const alert = form.locator('[role=alert]');
        await alert.waitFor({ state: 'visible', timeout: 3000 });
        assert.equal(page.url(), `${origin}/view`);
        assert.equal(await form.isVisible(), true);
        assert.equal(await form.locator('[name=alergeno_prohibido]').inputValue(), 'Synthetic allergen');
        assert.equal(await form.locator('[name=dieta_sustituta]').inputValue(), 'Synthetic diet');
        assert.equal(await form.locator('[name=nivel_gravedad]').inputValue(), '__invalid__');
        assert.equal(await alert.textContent(), scenario === '409' ? 'Nivel de gravedad de alergia inválido.' : ['markup', 'pending'].includes(scenario) ? malicious : 'No se pudo guardar la alergia. Intentá nuevamente.');
        assert.equal(await alert.locator('img').count(), 0);
        assert.equal(await alert.evaluate(el => el === document.activeElement || el.closest('form').querySelector('[name=nivel_gravedad]') === document.activeElement), true);
        assert.equal(await page.locator('button[form=med-modal-form-alergia]').isEnabled(), true);
      }
      assert.equal(attemptedPosts, 1);
      if (scenario !== 'network') for (const value of ['synthetic-token', 'alergia', '__invalid__', 'Synthetic allergen', 'Synthetic diet']) assert.ok(payload.includes(value));
      console.log('PASS:', scenario);
      await page.close();
    }
  } finally {
    if (release) release();
    if (browser) await browser.close();
    await new Promise(resolve => server.close(resolve));
  }
})().catch(err => { console.error('FAIL:', err); process.exitCode = 1; });
