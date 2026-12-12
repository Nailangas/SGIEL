'use strict';

// No browser import, launch or network access before checking both credentials.
if (!process.env.SGIEL_E2E_USER || !process.env.SGIEL_E2E_PASSWORD) {
  console.error('FAIL MISSING_SGIEL_E2E_USER_OR_PASSWORD');
  process.exit(1);
}
const { chromium } = require('playwright');
const launchOptions = require('./helpers/browser-launch.cjs');
const user = process.env.SGIEL_E2E_USER, password = process.env.SGIEL_E2E_PASSWORD;
delete process.env.SGIEL_E2E_USER;
delete process.env.SGIEL_E2E_PASSWORD;
const report = { auth: {}, routes: [], consultant: [], pageerrors: [], blockedRequests: 0, result: 'incomplete' };
const routes = [['dashboard', '/'], ['asistencia', '/asistencia'], ['infantes', '/infantes'], ['memoria', '/memoria-anual'], ['seguros', '/seguros'], ['auditoria', '/auditoria']];
let browser, context, stage = 'setup', postCount = 0, allowedPost = '', timedOut = false;
let contextClose, browserClose, emergency, emitted = false;
function cleanup() {
  // Start each close at most once, including when deadline races with finally.
  if (context && !contextClose) contextClose = Promise.resolve().then(() => context.close()).catch(() => {});
  if (browser && !browserClose) browserClose = Promise.resolve().then(() => browser.close()).catch(() => {});
  return Promise.all([contextClose, browserClose]);
}
function emitReport() {
  if (emitted) return;
  emitted = true;
  clearTimeout(deadline);
  clearTimeout(emergency);
  if (timedOut) { report.result = 'deadline'; process.exitCode = 1; }
  console.log(JSON.stringify(report));
}
const deadline = setTimeout(() => {
  timedOut = true;
  cleanup();
  emergency = setTimeout(() => { emitReport(); process.exit(1); }, 5000);
}, 300000);
function requireCheck(value, code) { if (!value) throw new Error(code); }
async function boundedBody(response) {
  let timer;
  try {
    return await Promise.race([
      response.body(),
      new Promise((_, reject) => { timer = setTimeout(() => reject(new Error('BODY_TIMEOUT')), 10000); }),
    ]);
  } finally { clearTimeout(timer); }
}

(async () => {
  try {
    const base = new URL(process.env.SGIEL_E2E_BASE || 'http://localhost/SGIEL/');
    requireCheck(['http:', 'https:'].includes(base.protocol) && !base.username && !base.password && !base.search && !base.hash, 'INVALID_BASE');
    const prefix = base.pathname.replace(/\/+$/, '');
    const target = path => base.origin + prefix + path;
    const paths = new Set(['/login', ...routes.map(([, path]) => path)].map(path => prefix + path));
    browser = await chromium.launch({headless: true, ...launchOptions(), env: {...process.env}});
    context = await browser.newContext({viewport: {width: 1280, height: 800}, serviceWorkers: 'block', acceptDownloads: false});
    context.setDefaultTimeout(15000);
    context.setDefaultNavigationTimeout(15000);
    await context.route('**/*', async route => {
      const req = route.request();
      let url;
      try { url = new URL(req.url()); } catch { report.blockedRequests++; return route.abort(); }
      const same = url.origin === base.origin && !url.search && !url.hash;
      const get = same && ['GET', 'HEAD'].includes(req.method()) &&
        (paths.has(url.pathname) || (!req.isNavigationRequest() && url.pathname.startsWith(prefix + '/public/')));
      const post = same && req.method() === 'POST' && url.pathname === prefix + allowedPost &&
        ((allowedPost === '/login' && req.isNavigationRequest() && postCount === 0) ||
         (allowedPost === '/consultor-asistente/consultar' && !req.isNavigationRequest() && postCount >= 1 && postCount < 3));
      if (!get && !post) { report.blockedRequests++; return route.abort(); }
      if (post) { postCount++; allowedPost = ''; }
      await route.continue();
    });
    const page = await context.newPage();
    // Exception text can contain personal data, credentials or tokens. Preserve only
    // a fixed sanitized message, not raw text, URLs, stack traces or DOM excerpts.
    page.on('pageerror', () => report.pageerrors.push({stage, message: '[redacted pageerror]'}));
    stage = 'login';
    const login = await page.goto(target('/login'), {waitUntil: 'domcontentloaded'});
    requireCheck(login?.status() === 200 && new URL(page.url()).pathname === prefix + '/login', 'LOGIN_GET');
    const form = page.locator('form.login-form');
    requireCheck(await form.locator('[name=csrf]').count() === 1 && !!await form.locator('[name=csrf]').inputValue(), 'LOGIN_CSRF');
    requireCheck(new URL(await form.getAttribute('action'), page.url()).href === target('/login'), 'LOGIN_ACTION');
    await page.locator('#username').fill(user);
    await page.locator('#password').fill(password);
    allowedPost = '/login';
    const [response] = await Promise.all([
      page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === prefix + '/login'),
      page.locator('form.login-form button[type=submit]').click(),
    ]);
    await page.waitForLoadState('domcontentloaded');
    report.auth = {loginStatus: response.status(), redirect: [302, 303].includes(response.status()), session: new URL(page.url()).pathname === prefix + '/' && (await page.locator('.user-role-capsule__name').textContent())?.trim() === user};
    requireCheck(report.auth.redirect && report.auth.session && postCount === 1, 'LOGIN_SESSION');
    for (const [viewport, width, height] of [['desktop', 1280, 800], ['mobile', 390, 844]]) {
      await page.setViewportSize({width, height});
      for (const [name, path] of routes) {
        stage = viewport + ':' + name;
        const res = await page.goto(target(path), {waitUntil: 'domcontentloaded'});
        const current = new URL(page.url());
        const session = current.origin === base.origin && current.pathname === prefix + path && !current.search && (await page.locator('.user-role-capsule__name').textContent().catch(() => ''))?.trim() === user;
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
        const item = {viewport, route: name, status: res?.status() || null, session, overflow};
        report.routes.push(item);
      }
    }
    stage = 'consultant';
    await page.setViewportSize({width: 1280, height: 800});
    await page.goto(target('/'), {waitUntil: 'domcontentloaded'});
    // The nav menu contains another data-consultant-open trigger; select the
    // floating launcher specifically rather than suppressing strict-mode errors.
    const launcher = page.locator('.consultant__launcher[data-consultant-open]');
    report.consultantVisible = await launcher.isVisible();
    if (report.consultantVisible) {
      await launcher.click();
      for (const [kind, question] of [['guide', '¿Cómo uso el Consultor Asistente?'], ['unique_people', '¿Cuántos infantes distintos asistieron hoy?']]) {
        stage = 'consultant:' + kind;
        const result = {kind, status: null, responseStatus: null, grounded: false, uiReceived: false};
        report.consultant.push(result);
        await page.locator('#consultant-draft').fill(question);
        allowedPost = '/consultor-asistente/consultar';
        try {
          const [res] = await Promise.all([
            page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === prefix + '/consultor-asistente/consultar', {timeout: 110000}),
            page.locator('[data-consultant-send]').click(),
          ]);
          result.status = res.status();
          result.contentType = /^application\/json(?:\s*;|\s*$)/i.test(res.headers()['content-type'] || '') ? 'application/json' : 'other_or_missing';
          result.bodyBytes = null;
          result.jsonParse = 'not_attempted';
          let body;
          try { body = await boundedBody(res); }
          catch (error) { result.bodyError = error.message === 'BODY_TIMEOUT' ? 'timeout' : 'unavailable'; }
          if (body) {
            result.bodyBytes = body.length;
            try {
              const data = JSON.parse(body.toString('utf8'));
              result.jsonParse = 'ok';
              result.responseStatus = ['answer', 'clarify', 'unsupported', 'unavailable'].includes(data?.status) ? data.status : 'other';
              result.grounded = data?.status === 'answer' && Array.isArray(data.sources) && data.sources.length > 0;
            } catch { result.jsonParse = 'invalid'; }
          }
          await page.locator('[data-consultant-send]:not([disabled])').waitFor({timeout: 5000});
          result.uiReceived = (await page.locator('[data-consultant-status]').textContent()).includes('Respuesta');
          if (result.status !== 200 || result.bodyError) break;
        } catch { result.error = 'response_or_timeout'; allowedPost = ''; break; }
      }
    }
    report.result = report.auth.session && report.routes.every(r => r.status === 200 && r.session && !r.overflow) && !report.pageerrors.length && !report.blockedRequests && report.consultantVisible && report.consultant.length === 2 && report.consultant.every(r => r.status === 200 && r.grounded && r.uiReceived) ? 'smoke_ok' : 'issues_or_incomplete';
    if (report.result !== 'smoke_ok') process.exitCode = 1;
  } catch (error) {
    report.result = timedOut ? 'deadline' : 'error';
    report.error = {stage, code: timedOut ? 'DEADLINE' : (['INVALID_BASE', 'LOGIN_GET', 'LOGIN_CSRF', 'LOGIN_ACTION', 'LOGIN_SESSION'].includes(error.message) ? error.message : 'BROWSER_OR_TIMEOUT')};
    process.exitCode = 1;
  } finally {
    await cleanup();
    emitReport();
  }
})();
