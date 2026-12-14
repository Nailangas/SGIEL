'use strict';

// Real-system smoke: reads only, except the single login and server-side audit/session effects.
// Never log browser errors, URLs with queries, page content, cookies, or credentials.
if (!process.env.SGIEL_E2E_PASSWORD) {
  console.error('FAIL PASSWORD_REQUIRED');
  process.exit(1);
}
const { chromium } = require('playwright');
const launchOptions = require('./helpers/browser-launch.cjs');
const origin = 'https://retention-flatness-justifier.ngrok-free.dev';
const base = origin + '/SGIEL';
const routes = [
  ['dashboard', '/', /Tablero de Control y Dirección/i],
  ['asistencia', '/asistencia', /Control y Toma de Asistencia Diaria/i],
  ['infantes', '/infantes', /infantes/i],
  ['memoria', '/memoria-anual', /Secretario Redactor AI|Redactor Asistente/i],
  ['seguros', '/seguros', /Pólizas de Seguro Institucional/i],
  ['auditoria', '/auditoria', /Historial de Auditoría Inmutable/i],
];
const paths = new Set(routes.map(([, p]) => '/SGIEL' + p));
let stage = 'START', violation = '', postCount = 0, jsErrors = 0;
function check(condition, code) { if (!condition) throw new Error(code); }

(async () => {
  let browser, context;
  try {
    // Chromium must not inherit the ephemeral credential from the parent process.
    const browserEnv = { ...process.env };
    delete browserEnv.SGIEL_E2E_PASSWORD;
    browser = await chromium.launch({headless: true, ...launchOptions(), env: browserEnv});
    context = await browser.newContext({viewport: {width: 1280, height: 800}, serviceWorkers: 'block', acceptDownloads: false});
    context.setDefaultTimeout(15000);
    context.setDefaultNavigationTimeout(15000);
    await context.route('**/*', async route => {
      const req = route.request();
      let url;
      try { url = new URL(req.url()); } catch { violation = 'INVALID_URL'; return route.abort(); }
      const method = req.method();
      const sameOrigin = url.origin === origin;
      const navigation = req.isNavigationRequest();
      const loginPost = sameOrigin && url.pathname === '/SGIEL/login' && !url.search && method === 'POST' && navigation && stage === 'LOGIN_SUBMIT' && postCount === 0;
      const isAsset = !navigation && url.pathname.startsWith('/SGIEL/public/');
      const validSearch = !url.search || (isAsset && /^\?v=\d+$/.test(url.search));
      const safeGet = (method === 'GET' || method === 'HEAD') && sameOrigin && validSearch &&
        (url.pathname === '/SGIEL/login' || paths.has(url.pathname) || isAsset);
      if (!loginPost && !safeGet) {
        violation = url.pathname === '/SGIEL/cambiar-contrasena' ? 'PASSWORD_CHANGE_REQUIRED' : 'REQUEST_BLOCKED';
        return route.abort();
      }
      if (loginPost) postCount++;
      const headers = {...req.headers(), 'ngrok-skip-browser-warning': 'true'};
      await route.continue({headers});
    });
    const page = await context.newPage();
    page.on('pageerror', () => { jsErrors++; });
    stage = 'LOGIN_FORM';
    const login = await page.goto(base + '/login', {waitUntil: 'domcontentloaded'});
    check(login && login.status() === 200 && new URL(page.url()).pathname === '/SGIEL/login', 'LOGIN_FORM');
    check(await page.locator('form.login-form input[name="csrf"]').count() === 1, 'LOGIN_CSRF');
    check(await page.locator('form.login-form').getAttribute('action') === '/SGIEL/login', 'LOGIN_ACTION');
    await page.locator('#login-help-btn').click();
    check(await page.locator('#login-help-btn').getAttribute('aria-expanded') === 'true', 'HELP_TOGGLE');
    await page.locator('#login-help-close').click();
    check(await page.locator('#login-help-btn').getAttribute('aria-expanded') === 'false', 'HELP_TOGGLE');
    await page.locator('#username').fill('andrea.motte');
    try { await page.locator('#password').fill(process.env.SGIEL_E2E_PASSWORD); }
    finally { delete process.env.SGIEL_E2E_PASSWORD; }
    stage = 'LOGIN_SUBMIT';
    await Promise.all([
      page.waitForNavigation({waitUntil: 'domcontentloaded'}),
      page.locator('form.login-form button[type="submit"]').click(),
    ]);
    check(!violation, violation || 'REQUEST_BLOCKED');
    check(postCount === 1, 'LOGIN_POST_COUNT');
    check(new URL(page.url()).origin === origin && new URL(page.url()).pathname === '/SGIEL/', 'LOGIN_DENIED_OR_REDIRECT');
    check((await page.locator('.user-role-capsule__name').innerText()).trim() === 'andrea.motte', 'IDENTITY');
    check(await page.locator('form[action="/SGIEL/logout"] button[type="submit"]').isVisible(), 'SESSION_CONTROL');
    console.log('AUTH account_match=true session_control=true');

    for (const [viewport, width, height] of [['desktop', 1280, 800], ['mobile', 390, 844]]) {
      await page.setViewportSize({width, height});
      for (const [name, routePath, heading] of routes) {
        stage = 'ROUTE_' + name.toUpperCase();
        const response = await page.goto(base + routePath, {waitUntil: 'domcontentloaded'});
        check(!violation, violation || 'REQUEST_BLOCKED');
        check(response && response.status() === 200, 'HTTP_STATUS');
        const current = new URL(page.url());
        check(current.origin === origin && current.pathname === '/SGIEL' + routePath && !current.search, 'AUTH_REDIRECT');
        check((await page.locator('.user-role-capsule__name').innerText()).trim() === 'andrea.motte', 'IDENTITY');
        check(await page.locator('form[action="/SGIEL/logout"] button[type="submit"]').isVisible(), 'SESSION_CONTROL');
        const headingMatch = heading.test(await page.locator('.page-module-title').innerText());
        check(headingMatch, 'HEADING');
        const layout = await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1);
        check(layout, 'LAYOUT_WIDTH');
        check(jsErrors === 0, 'JAVASCRIPT_ERROR');
        if (name === 'memoria') {
          const headers = await response.allHeaders();
          check(/(?:^|,)\s*microphone=\(self\)/i.test(headers['permissions-policy'] || ''), 'MICROPHONE_POLICY');
          const capabilities = await page.evaluate(() => ({secure: window.isSecureContext, speech: !!(window.SpeechRecognition || window.webkitSpeechRecognition)}));
          check(capabilities.secure, 'INSECURE_CONTEXT');
          console.log(`${viewport} ${name} secure=true speech_recognition=${capabilities.speech} microphone_self=true`);
        }
        if (name === 'infantes') {
          const dni = page.locator('#infant-filters input[name="dni"]');
          check(await dni.getAttribute('pattern') === '[0-9]{8}', 'FORM_PATTERN');
          await dni.fill('123');
          check(await dni.evaluate(el => !el.validity.valid), 'FORM_VALIDATION');
          await dni.fill('');
        }
        console.log(`${viewport} ${name} status=200 heading_match=true auth=true layout=true js_errors=0`);
      }
    }
    check(!violation && postCount === 1 && jsErrors === 0, 'FINAL_GUARD');
    console.log('PASS READ_ONLY_SMOKE session_and_read_audits_possible; evidence_route_skipped_no_report_id');
  } catch (error) {
    // Errors may contain credentials, URLs or DOM excerpts: emit only predefined stage and guard code.
    const allowed = new Set(['LOGIN_FORM','LOGIN_CSRF','LOGIN_ACTION','HELP_TOGGLE','LOGIN_POST_COUNT','LOGIN_DENIED_OR_REDIRECT','IDENTITY','SESSION_CONTROL','HTTP_STATUS','AUTH_REDIRECT','HEADING','LAYOUT_WIDTH','JAVASCRIPT_ERROR','MICROPHONE_POLICY','INSECURE_CONTEXT','FORM_PATTERN','FORM_VALIDATION','FINAL_GUARD']);
    const code = violation || (allowed.has(error.message) ? error.message : 'BROWSER_OR_TIMEOUT');
    console.error(`FAIL ${stage} ${code}`);
    process.exitCode = 1;
  } finally {
    delete process.env.SGIEL_E2E_PASSWORD;
    if (context) await context.close().catch(() => {});
    if (browser) await browser.close().catch(() => {});
  }
})();
