'use strict';

// Parent-only: real login against the owned isolated runtime, never a working database.
const path = require('path');
const assert = require('assert');
const tutorDni = process.env.SGIEL_AUDIT_TUTOR_DNI || '';
assert(/^8[0-9]{7}$/.test(tutorDni), 'synthetic tutor DNI required');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(__dirname, '..', 'storage', 'playwright-browsers');
const { chromium } = require('@playwright/test');
const url = new URL(process.env.SGIEL_AUDIT_BASE_URL || '');
const password = process.env.SGIEL_AUDIT_PASSWORD || '';
assert(url.protocol === 'http:' && url.hostname === '127.0.0.1' && url.port && url.pathname === '/' && !url.search && !url.hash && !url.username && !url.password, 'loopback origin required');
assert(process.env.SGIEL_AUDIT_USERNAME === 'fixture_login' && /^[a-f0-9]{48}$/.test(password), 'synthetic credentials required');
const origin = url.origin;
const routes = ['/', '/personal', '/salas', '/tutores/alta', '/infantes', '/infantes/espera', '/asistencia', '/asignaciones', '/alertas', '/seguros', '/configuracion', '/auditoria', '/admin', '/personal/alta', '/liquidacion', '/jornadas/inconclusas', '/ausencias/revision', '/infantes/alta', '/infantes/matricular', '/infantes/lote', '/infantes/baja', '/comedor', '/memoria-anual', '/alertas/aptos-vencidos', '/alertas/asistencia-incompleta', '/disponibilidad', '/salud-preventiva'];
const pedagogical = new Set(['/', '/infantes', '/infantes/espera', '/asistencia', '/infantes/lote', '/infantes/baja', '/disponibilidad', '/salud-preventiva']);
const directorOnly = new Set(['/salas', '/tutores/alta', '/infantes/espera', '/infantes/lote', '/infantes/baja', '/ausencias/revision', '/comedor', '/alertas/aptos-vencidos', '/alertas/asistencia-incompleta']);
const assets = new Set(['script', 'stylesheet', 'image', 'font']);
// Only static public resource paths are emitted; query, fragments and arbitrary paths never are.
function assetPath(raw) {
  try {
    const u = new URL(raw);
    return u.origin === origin && /^\/(?:public\/)?[a-zA-Z0-9_./-]+\.(?:css|js|png|jpe?g|gif|svg|webp|woff2?|ttf|ico)$/i.test(u.pathname) && !/(?:token|password|secret|credential|auth)/i.test(u.pathname) ? u.pathname : '[path withheld]';
  } catch { return '[path withheld]'; }
}
function consoleMessage(message) {
  // Browser-generated resource failures are useful and contain no user-supplied data after URL removal.
  if (/^Failed to load resource:/.test(message)) return message.replace(/https?:\/\/\S+/g, '[url withheld]').slice(0, 300);
  return '[console message withheld for privacy]';
}
// S8 full-index journey, not T3 retry. All submissions use the rendered modal and CSRF.
async function tutorJourney(page) {
  const checks = [], findings = [];
  let stage = 'open';
  const fields = { dni: tutorDni, nombre: 'Zorplin', apellido: 'Ficticio', parentesco: 'Tutor', telefono_whatsapp: '+5493764123456', email: 'tutor@example.invalid', domicilio_barrio: 'Barrio Sintetico' };
  const check = (name, ok) => { checks.push({ name, ok }); if (!ok) findings.push(name); };
  async function submit(values) {
    await page.goto(origin + '/tutores/alta');
    await page.locator('#btn-open-tutor-create').click();
    const form = page.locator('#modal-tutor-create-form');
    await form.waitFor({ state: 'visible' });
    assert(await form.locator('[name="csrf"]').inputValue(), 'missing csrf');
    for (const [key, value] of Object.entries(values)) await form.locator(`[name="${key}"]`).fill(value);
    const [response] = await Promise.all([
      page.waitForResponse(res => res.request().method() === 'POST' && new URL(res.url()).pathname === '/tutores/alta'),
      page.locator('button[form="modal-tutor-create-form"][type="submit"]').click(),
    ]);
    await page.waitForLoadState('load');
    return response.status();
  }
  async function checkRecovery(prefix, values) {
    const form = page.locator('#modal-tutor-create-form');
    const alert = form.getByRole('alert');
    check(`${prefix}_message`, await alert.count() === 1 && await alert.isVisible() && (await alert.innerText()).trim() === 'Datos inválidos o DNI ya registrado. Revisá los campos.');
    let retained = true;
    for (const [key, value] of Object.entries(values)) {
      const input = form.locator(`[name="${key}"]`);
      if (await input.count() !== 1 || await input.inputValue() !== value) retained = false;
    }
    check(`${prefix}_fields_retained`, retained);
    const modal = page.getByRole('dialog');
    check(`${prefix}_modal_visible`, await modal.count() === 1 && await modal.isVisible());
    await page.keyboard.press('Tab');
    check(`${prefix}_keyboard_focus`, await modal.evaluate(el => el.contains(document.activeElement)));
  }
  try {
    stage = 'valid';
    const valid = await submit(fields);
    check('valid_post_redirect', valid === 302 || valid === 303);
    check('valid_created_view', new URL(page.url()).pathname === '/tutores/alta' && new URL(page.url()).searchParams.get('dni') === tutorDni && await page.locator('tbody tr').filter({ hasText: tutorDni }).filter({ hasText: 'Ficticio, Zorplin' }).count() === 1);
    stage = 'invalid';
    const invalidFields = { ...fields, dni: '89999999', telefono_whatsapp: '123' };
    if (invalidFields.dni === tutorDni) invalidFields.dni = '89999998';
    const invalid = await submit(invalidFields);
    check('invalid_status_422', invalid === 422);
    await checkRecovery('invalid', invalidFields);
    stage = 'duplicate';
    const duplicate = await submit(fields);
    check('duplicate_status_422', duplicate === 422);
    await checkRecovery('duplicate', fields);
    stage = 'complete';
  } catch {
    findings.push(`journey_incomplete_${stage}`);
  }
  return { scope: 'S8 full-index journey, not T3 retry', stage, checks, findings };
}
// Router role checks precede controller policy; baja without an id is a 400 after policy.
function expectedStatus(role, route) {
  if (role === 'auxiliar') return !pedagogical.has(route) || ['/infantes/espera', '/infantes/lote', '/infantes/baja', '/asistencia'].includes(route) ? 403 : 200;
  if (['/disponibilidad', '/salud-preventiva'].includes(route)) return 403;
  if (role === 'admin' && directorOnly.has(route)) return 403;
  return route === '/infantes/baja' ? 400 : 200;
}
(async () => {
  const browser = await chromium.launch({ headless: true });
  let incomplete = false;
  try {
    for (const role of ['admin', 'director', 'auxiliar']) {
      const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, serviceWorkers: 'block' });
      const blocked = { external: 0, methods: 0 };
      await context.route('**/*', async route => {
        const req = route.request(), target = new URL(req.url());
        if (target.origin !== origin) { blocked.external++; return route.abort(); }
        if (req.method() !== 'GET' && !(req.method() === 'POST' && (target.pathname === '/login' || (role === 'director' && target.pathname === '/tutores/alta')))) { blocked.methods++; return route.abort(); }
        return route.continue();
      });
      const page = await context.newPage();
      page.setDefaultTimeout(5000); page.setDefaultNavigationTimeout(5000);
      const events = [];
      page.on('console', msg => { if (msg.type() === 'error') events.push({ type: 'console', message: consoleMessage(msg.text()) }); });
      page.on('pageerror', () => events.push({ type: 'pageerror', message: '[message withheld for privacy]' }));
      page.on('requestfailed', req => { if (new URL(req.url()).origin === origin && assets.has(req.resourceType())) events.push({ type: 'failed_asset', path: assetPath(req.url()), status: null, errorText: req.failure()?.errorText || 'unknown' }); });
      page.on('response', res => { if (res.status() >= 400 && new URL(res.url()).origin === origin && assets.has(res.request().resourceType())) events.push({ type: 'failed_asset', path: assetPath(res.url()), status: res.status() }); });
      const login = await page.goto(origin + '/login');
      assert(login && login.status() === 200 && await page.locator('form input[name="csrf"]').inputValue(), 'login unavailable');
      await page.locator('#username').fill({ admin: 'fixture_login', director: 'fixture_director', auxiliar: 'fixture_auxiliar' }[role]);
      await page.locator('#password').fill(password);
      await Promise.all([page.waitForURL(origin + '/', { timeout: 5000 }), page.locator('form button[type="submit"]').click()]);
      assert(!await page.locator('form input[name="password"]').count(), 'login not established');
      const navLinks = await page.locator('nav a[href]').evaluateAll(els => [...new Set(els.map(e => new URL(e.href).pathname))].filter(p => p.startsWith('/')));
      const results = [], findings = [];
      for (const route of routes) {
        const start = events.length;
        try {
          const response = await page.goto(origin + route, { waitUntil: 'load' });
          const status = response?.status() || 0;
          const stats = await page.evaluate(() => ({ titlePresent: Boolean(document.title.trim()), mainTextLength: (document.querySelector('main')?.innerText || '').trim().length }));
          const expected = expectedStatus(role, route);
          const classification = status === expected ? `EXPECTED_${expected}` : 'UNEXPECTED_STATUS';
          const result = { route, status, expectedStatus: expected, classification, finalPath: new URL(page.url()).pathname, ...stats, viewports: [] };
          const add = (severity, kind) => findings.push({ route, severity, kind });
          if (classification.startsWith('UNEXPECTED') || result.finalPath === '/login') add('high', 'unexpected_status_or_login');
          if (status === 403 && (!stats.titlePresent || !stats.mainTextLength)) { result.blockedErrorUX = 'bare_denial'; add('medium', 'bare_denial'); }
          if (status === 200 && !stats.mainTextLength) add('high', 'empty_main');
          for (const viewport of [{ width: 1440, height: 900, name: 'desktop' }, { width: 390, height: 844, name: 'mobile' }]) {
            await page.setViewportSize({ width: viewport.width, height: viewport.height });
            const metrics = await page.evaluate(() => {
              const controls = [...document.querySelectorAll('main a, main button, main input:not([type=hidden]), main select, main textarea')];
              const visible = controls.filter(el => { const r = el.getBoundingClientRect(), s = getComputedStyle(el); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none'; });
              return { viewportWidth: innerWidth, documentWidth: document.documentElement.scrollWidth, horizontalOverflow: document.documentElement.scrollWidth > innerWidth, visibleActions: visible.length, actionsOutsideHorizontalViewport: visible.filter(el => { const r = el.getBoundingClientRect(); return r.left < 0 || r.right > innerWidth; }).length };
            });
            const view = { name: viewport.name, ...metrics };
            if (metrics.horizontalOverflow) add('medium', `horizontal_overflow_${viewport.name}`);
            if (status === 200 && ['/', '/personal', '/infantes', '/salas'].includes(route)) {
              const name = route === '/' ? 'home' : route.slice(1);
              const relative = `docs/evidencias/operational-overview-screenshots/audit-${role}-${name}-${viewport.name}.png`;
              await page.screenshot({ path: path.join(__dirname, '..', relative) }); view.screenshot = relative;
            }
            result.viewports.push(view);
          }
          await page.setViewportSize({ width: 1440, height: 900 });
          if (status === 200) {
            result.menus = [];
            const details = page.locator('main details');
            for (let i = 0; i < await details.count(); i++) {
              const detail = details.nth(i), summary = detail.locator('summary').first();
              if (!await summary.count() || !await summary.isVisible()) continue;
              await summary.focus(); await page.keyboard.press('Enter');
              const opened = await detail.evaluate(el => el.open);
              const targets = detail.locator('a, button, input[type=submit]');
              let reachable = 0, eligible = 0;
              for (let j = 0; j < await targets.count(); j++) {
                const target = targets.nth(j);
                if (!await target.isVisible() || !await target.isEnabled()) continue;
                eligible++; await target.focus();
                if (await target.evaluate(el => document.activeElement === el)) reachable++;
              }
              result.menus.push({ openedByKeyboard: opened, focusableTargets: reachable, visibleEnabledTargets: eligible, targets: await targets.count() });
              if (!opened || reachable !== eligible) add('medium', 'keyboard_menu');
              if (opened) { await summary.focus(); await page.keyboard.press('Enter'); }
            }
          }
          result.events = events.slice(start);
          const actionableEvents = result.events.filter(event => !(status === 403 && expected === 403 && event.type === 'console' && /^Failed to load resource: the server responded with a status of 403(?:\s|\b)/i.test(event.message)));
          if (actionableEvents.length) add('medium', 'browser_errors');
          results.push(result);
        } catch { incomplete = true; results.push({ route, error: 'navigation_or_inspection_failed', events: events.slice(start) }); findings.push({ route, severity: 'high', kind: 'inspection_failed' }); }
      }
      if (role === 'director') console.log(JSON.stringify({ mode: 'tutor-ui-journey', ...await tutorJourney(page) }));
      const advertisedDenied = role === 'admin' ? ['/salas', '/tutores/alta', '/infantes/espera'].filter(p => navLinks.includes(p)) : [];
      for (const route of advertisedDenied) findings.push({ route, severity: 'medium', kind: 'navigation_advertises_director_only' });
      console.log(JSON.stringify({ mode: 'real-index-browser', role, routeCount: routes.length, navLinks, advertisedDenied, results, blocked, findings, findingsCount: findings.length, severityCounts: { high: findings.filter(f => f.severity === 'high').length, medium: findings.filter(f => f.severity === 'medium').length } }));
      await context.close();
    }
  } finally { await browser.close(); }
  if (incomplete) process.exitCode = 1;
})().catch(() => { console.error('AUDIT_DRIVER_FAILED'); process.exitCode = 1; });
