'use strict';
const assert = require('node:assert/strict');
const https = require('node:https');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const {chromium} = require('playwright');
const launchOptions = require('./helpers/browser-launch.cjs');

const origin = 'https://retention-flatness-justifier.ngrok-free.dev';
const login = origin + '/SGIEL/login';
const assets = ['/SGIEL/public/assets/vendor/fontawesome/css/all.min.css', '/SGIEL/public/style.css', '/SGIEL/public/theme.js', '/SGIEL/public/sgiel-ui.js'];
const protectedPaths = ['/SGIEL/memoria-anual', '/SGIEL/asistencia', '/SGIEL/infantes/custodia'];

// Read response headers only: never render or consume a protected response body.
function headersOnly(url) {
  assert.equal(new URL(url).origin, origin);
  return new Promise((resolve, reject) => {
    const req = https.get(url, {headers: {'ngrok-skip-browser-warning': 'true'}, timeout: 15000}, res => {
      const result = {status: res.statusCode, location: res.headers.location};
      res.destroy();
      resolve(result);
    });
    req.on('timeout', () => req.destroy(new Error('header request timeout')));
    req.on('error', reject);
  });
}

async function configure(context, bypass, violations) {
  await context.route('**/*', async route => {
    const req = route.request();
    let url;
    try { url = new URL(req.url()); } catch { return route.abort(); }
    const safeMethod = req.method() === 'GET' || req.method() === 'HEAD';
    const safePath = url.pathname === '/SGIEL/login' || url.pathname.startsWith('/SGIEL/public/');
    if (!safeMethod || url.origin !== origin || !safePath) {
      if (!safeMethod) violations.push('non-GET/HEAD request blocked');
      return route.abort();
    }
    const headers = {...req.headers()};
    if (bypass) headers['ngrok-skip-browser-warning'] = 'true';
    await route.continue({headers});
  });
}

(async () => {
  let browser;
  try {
    browser = await chromium.launch({headless: true, ...launchOptions()});
    const regular = await browser.newContext({serviceWorkers: 'block'});
    const regularViolations = [];
    await configure(regular, false, regularViolations);
    const regularPage = await regular.newPage();
    const normalResponse = await regularPage.goto(login, {waitUntil: 'load', timeout: 30000});
    assert.ok(normalResponse && normalResponse.status() === 200, 'regular login expected HTTP 200');
    const appVisible = await regularPage.locator('#username').isVisible();
    if (!appVisible) {
      const interstitial = await regularPage.getByText(/you are about to visit|visit site|ngrok-free|ngrok warning/i).first().isVisible().catch(() => false);
      console.log(interstitial ? 'Regular browser: ngrok interstitial; user click required (not app PASS).' : 'Regular browser: login not visible; not app PASS.');
    } else console.log('Regular browser: login visible without bypass header.');
    assert.deepEqual(regularViolations, [], 'regular browser attempted a non-GET/HEAD request');
    await regular.close();

    for (const pathname of protectedPaths) {
      const response = await headersOnly(origin + pathname);
      assert.ok([301, 302, 303, 307, 308].includes(response.status), `${pathname}: expected redirect, got ${response.status}`);
      assert.ok(response.location, `${pathname}: missing redirect location`);
      const target = new URL(response.location, origin + pathname);
      assert.equal(target.origin, origin, `${pathname}: redirect origin`);
      assert.equal(target.pathname, '/SGIEL/login', `${pathname}: redirect destination`);
      console.log(`PASS anonymous ${pathname}: redirect to login (${response.status}); protected body not read`);
    }
    const missing = await headersOnly(origin + '/SGIEL/public/sgiel-smoke-nonexistent-404.css');
    assert.equal(missing.status, 404, `missing static asset: expected 404, got ${missing.status}`);
    console.log('PASS missing static asset: 404');

    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-ngrok-anonymous-'));
    for (const [name, width, height] of [['desktop', 1280, 800], ['mobile', 390, 844]]) {
      const context = await browser.newContext({viewport: {width, height}, serviceWorkers: 'block'});
      const violations = [], runtimeErrors = [], csp = [], assetResponses = new Map();
      await configure(context, true, violations);
      await context.addInitScript(() => {
        window.__smokeCspCount = 0;
        document.addEventListener('securitypolicyviolation', () => { window.__smokeCspCount++; });
      });
      const page = await context.newPage();
      page.on('pageerror', () => runtimeErrors.push('pageerror'));
      page.on('console', msg => { if (/content security policy|refused to (load|execute|apply)/i.test(msg.text())) csp.push('CSP console violation'); });
      page.on('response', response => {
        const url = new URL(response.url());
        if (url.origin === origin && assets.includes(url.pathname)) assetResponses.set(url.pathname, response.status());
      });
      const response = await page.goto(login, {waitUntil: 'networkidle', timeout: 30000});
      assert.ok(response && response.status() === 200, `${name}: login expected 200`);
      assert.equal(new URL(page.url()).pathname, '/SGIEL/login');
      assert.match((await response.allHeaders())['permissions-policy'] || '', /(?:^|,)\s*microphone=\(\)/i, `${name}: login microphone policy`);
      assert.equal(await page.evaluate(() => window.isSecureContext), true, `${name}: secure context`);
      assert.ok(await page.locator('#username').isVisible(), `${name}: username missing or interstitial`);
      const password = page.locator('#password');
      assert.ok(await password.isVisible(), `${name}: password missing`);
      assert.equal(await password.getAttribute('type'), 'password');
      for (const asset of assets) assert.equal(assetResponses.get(asset), 200, `${name}: missing or failed application asset ${asset}`);
      const dimensions = await page.evaluate(() => ({width: document.documentElement.scrollWidth, viewport: document.documentElement.clientWidth}));
      assert.ok(dimensions.width <= dimensions.viewport + 1, `${name}: horizontal overflow`);
      const screenshot = path.join(dir, name + '-login.png');
      await page.screenshot({path: screenshot, fullPage: true});
      console.log(`Screenshot: ${screenshot}`);
      await password.fill('synthetic-local-only');
      await page.locator('.sgiel-eye-toggle').click();
      assert.equal(await password.getAttribute('type'), 'text', `${name}: show password`);
      await page.locator('.sgiel-eye-toggle').click();
      assert.equal(await password.getAttribute('type'), 'password', `${name}: hide password`);
      await password.fill('');
      assert.deepEqual(violations, [], `${name}: non-GET/HEAD request attempted`);
      assert.deepEqual(runtimeErrors, [], `${name}: JavaScript runtime errors`);
      assert.deepEqual(csp, [], `${name}: CSP console violations`);
      assert.equal(await page.evaluate(() => window.__smokeCspCount), 0, `${name}: CSP violations`);
      console.log(`PASS ${name}: anonymous login, assets, policy, secure context, layout and password toggle`);
      await context.close();
    }
  } finally { if (browser) await browser.close(); }
})().catch(error => { console.error('FAIL:', error.message); process.exitCode = 1; });
