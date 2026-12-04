'use strict';

// Parent-only: real login against the owned isolated runtime, never a working database.
const path = require('path');
const assert = require('assert');
const fs = require('fs');
const os = require('os');
const { spawnSync } = require('child_process');
async function checkpoint(number) {
  const root = process.env.SGIEL_AUDIT_CHECKPOINT_DIR || '';
  assert(path.dirname(path.resolve(root)) === path.resolve(os.tmpdir()) && /^sgiel-runtime-[a-f0-9]{32}$/.test(path.basename(root)) && fs.realpathSync(root) === path.resolve(root), 'owned checkpoint directory required');
  const request = path.join(root, `checkpoint-${number}.request`), ack = path.join(root, `checkpoint-${number}.ack`);
  fs.writeFileSync(request, '', { flag: 'wx' });
  const deadline = Date.now() + 10000;
  while (Date.now() < deadline) {
    if (fs.existsSync(ack)) {
      const digest = fs.readFileSync(ack, 'utf8');
      if (/^[a-f0-9]{64}$/.test(digest)) return digest;
    }
    await new Promise(resolve => setTimeout(resolve, 50));
  }
  throw new Error('checkpoint digest required');
}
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
  // Emit only fixed browser messages or identifier-shaped JavaScript errors, never arbitrary text or URLs.
  const reference = /^(?:Uncaught )?ReferenceError: ([A-Za-z_$][\w$]{0,79}) is not defined$/.exec(message);
  if (reference) return `ReferenceError: ${reference[1]} is not defined`;
  const notFunction = /^(?:Uncaught )?TypeError: ([A-Za-z_$][\w$]{0,79}) is not a function$/.exec(message);
  if (notFunction) return `TypeError: ${notFunction[1]} is not a function`;
  const resource = /^Failed to load resource: (?:the server responded with a status of (\d{3}) \([A-Za-z ]+\)|(net::ERR_[A-Z_]+))$/.exec(message);
  if (resource) return `Failed to load resource: ${resource[1] || resource[2]}`;
  return '[console message withheld for privacy]';
}
function errorClass(error) {
  return ['TimeoutError', 'Error', 'TypeError', 'ReferenceError', 'AssertionError'].includes(error?.name) ? error.name : 'OtherError';
}
// S8 shared navigation probe, independent of the exhausted T3 modal suite.
async function navigationJourney(page) {
  const checks = [], findings = [];
  const check = (name, ok) => { checks.push({ name, ok }); if (!ok) findings.push(name); };
  try {
    await page.setViewportSize({ width: 390, height: 844 });
    const menu = page.locator('details.site-navigation'), summary = menu.locator('summary').first();
    const item = menu.locator('.nav-item').filter({ has: page.locator('.nav-dropdown-content') }).first();
    const trigger = item.locator('button.nav-item-btn'), link = item.locator('.nav-dropdown-content a').first();
    const closed = await page.waitForFunction(() => {
      const menu = document.querySelector('details.site-navigation');
      return menu && !menu.open;
    }, null, { timeout: 3000 }).then(() => true, () => false);
    check('mobile_initially_closed', closed);
    if (!closed) return { mode: 'navigation-journey', checks, findings };
    await summary.click();
    check('mobile_click_open', await menu.evaluate(el => el.open));
    await trigger.click();
    check('dropdown_click_open', await item.evaluate(el => el.classList.contains('is-open')) && await link.isVisible());
    await link.focus();
    await page.keyboard.press('Escape');
    check('first_escape_dropdown_closed', !(await item.evaluate(el => el.classList.contains('is-open'))) && await trigger.getAttribute('aria-expanded') === 'false' && !(await link.isVisible()));
    check('first_escape_navigation_open', await menu.evaluate(el => el.open));
    check('first_escape_trigger_focus', await trigger.evaluate(el => document.activeElement === el));
    await page.keyboard.press('Escape');
    check('second_escape_navigation_closed', !(await menu.evaluate(el => el.open)));
    check('second_escape_summary_focus', await summary.evaluate(el => document.activeElement === el));
    await summary.focus(); await page.keyboard.press('Enter');
    check('keyboard_reopen_navigation', await menu.evaluate(el => el.open));
    await trigger.focus(); await page.keyboard.press('Enter');
    check('keyboard_reopen_dropdown_link_visible', await item.evaluate(el => el.classList.contains('is-open')) && await link.isVisible());
    await page.setViewportSize({ width: 1440, height: 900 });
    check('desktop_navigation_open_summary_hidden', await menu.evaluate(el => el.open) && !(await summary.isVisible()));
    check('desktop_title_visible', await page.locator('title').evaluate(el => Boolean(el.textContent.trim())));
    check('desktop_single_main_visible', await page.locator('main').count() === 1 && await page.locator('main').isVisible());
    check('desktop_theme_visible', await page.locator('#theme-toggle-btn').isVisible());
    check('desktop_logout_visible', await page.locator('form[action="/logout"] button[type="submit"]').isVisible());
  } catch { findings.push('navigation_probe_error'); }
  return { mode: 'navigation-journey', checks, findings };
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
// Diagnostics are limited to the owned synthetic runtime; never emit query values other than fixture DNI.
function diagnosticUrl(raw) {
  try {
    const u = new URL(raw, origin);
    if (u.origin !== origin) return '[external URL withheld]';
    const query = new URLSearchParams();
    for (const [key, value] of u.searchParams) query.append(key, key === 'dni' && /^(?:70000002|90000001)$/.test(value) ? value : '[withheld]');
    return u.pathname + (query.size ? `?${query}` : '');
  } catch { return '[URL withheld]'; }
}
function diagnosticError(error) {
  let message = String(error?.message || '');
  for (const value of Object.values(process.env)) {
    if (value && value.length >= 4) message = message.split(value).join('[environment value withheld]');
  }
  return message
    // Playwright strict-mode diagnostics can print entire input elements, including CSRF values.
    .replace(/<input\b[^>]*>/gi, '[input withheld]')
    .replace(/\bvalue\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, 'value="[withheld]"')
    .replace(/https?:\/\/[^\s'"<>]+/gi, value => diagnosticUrl(value))
    .replace(/\b(?:token|csrf|password|secret|credential|authorization)[\w-]*\b\s*[:=]\s*['"]?[^\s,;<>]+/gi, '[credential withheld]')
    .replace(/(?:[A-Za-z]:[\\/]|\/(?:Users|home|home2)\/)[^\s'"<>]*/gi, '[user path withheld]');
}
// Additional console details are confined to the two fixture pages and contain strings only.
function consoleDiagnosticText(value) {
  return diagnosticError(value ? { message: value } : {})
    .replace(/\?[^\s'"<>]*/g, '?[query withheld]')
    .replace(/(?:[A-Za-z]:[\\/]|\/(?:Users|home|home2)\/)[^\s'"<>]*/gi, '[user path withheld]')
    .slice(0, 512);
}
function consoleSource(location) {
  try {
    const source = new URL(location.url, origin);
    if (source.origin !== origin) return { path: '[path withheld]', lineNumber: location.lineNumber };
    const safePath = ['/', '/admin'].includes(source.pathname) ? source.pathname : assetPath(source.href);
    return { path: safePath, lineNumber: location.lineNumber };
  } catch { return { path: '[path withheld]', lineNumber: location.lineNumber }; }
}
// Populated reads use only synthetic fixture IDs and visible controls; no mutation is submitted.
const fixtureIds = Object.fromEntries(['TUTOR', 'ACTIVE_INFANT', 'ASPIRANT_INFANT', 'SPACE', 'ENROLLMENT', 'PERSONNEL', 'ASSIGNMENT', 'ANNUAL_REPORT', 'ANNUAL_HISTORY'].map(key => {
  const value = process.env[`SGIEL_AUDIT_${key}_ID`] || '';
  assert(/^[1-9][0-9]*$/.test(value), `synthetic ${key} ID required`);
  return [key, value];
}));
async function populatedJourney(page, kind) {
  const checks = [], findings = [], coverageGaps = [], deadline = Date.now() + 20000;
  const check = (name, ok, detail) => { checks.push({ name, ok, ...(detail === undefined ? {} : { detail }) }); if (!ok) findings.push(name); };
  let stage = 'start', lastStatus = null, clickState = null;
  const requests = [];
  page.on('request', req => {
    if (['GET', 'POST'].includes(req.method())) {
      requests.push({ method: req.method(), path: diagnosticUrl(req.url()) });
      if (requests.length > 5) requests.shift();
    }
  });
  page.on('response', res => { if (res.request().isNavigationRequest()) lastStatus = res.status(); });
  async function diagnostics() {
    const formSelector = kind === 'infants' ? '#infant-filters' : 'form[action$="/personal"][method="get"]';
    const form = page.locator(formSelector), button = form.getByRole('button', { name: 'Buscar', exact: true });
    const state = { current: diagnosticUrl(page.url()), status: lastStatus, requests: [...requests], clickState };
    try {
      state.formCount = await form.count();
      state.buttonCount = await button.count();
      if (state.formCount === 1) state.form = await form.evaluate(el => ({
        valid: el.checkValidity(),
        patternInputs: [...el.querySelectorAll('input[pattern]')].map(input => ({ name: input.name, valid: input.validity.valid, patternMismatch: input.validity.patternMismatch })),
        invalidFields: [...el.elements].filter(input => input.willValidate && !input.validity.valid).map(input => input.name),
        submitControls: [...el.querySelectorAll('button, input[type="submit"], input[type="image"]')].map(control => {
          // Keep structure and type, but never emit arbitrary attributes or fixture values.
          const clone = control.cloneNode(true);
          for (const node of [clone, ...clone.querySelectorAll('*')]) {
            for (const attr of [...node.attributes]) if (attr.name !== 'type') node.removeAttribute(attr.name);
            for (const child of [...node.childNodes]) if (child.nodeType === Node.TEXT_NODE) child.textContent = child.textContent.trim() === 'Buscar' ? 'Buscar' : (child.textContent.trim() ? '[withheld]' : ' ');
          }
          return { tag: control.tagName.toLowerCase(), type: control.type, text: control.textContent.trim() === 'Buscar' ? 'Buscar' : '[withheld]', outerHTML: clone.outerHTML, iconPseudoContent: [...control.querySelectorAll('i')].some(icon => !['none', 'normal', ''].includes(getComputedStyle(icon, '::before').content)) };
        }),
      }));
    } catch (error) { state.inspectionError = diagnosticError(error); }
    return state;
  }
  async function step(name, fn) {
    const remaining = deadline - Date.now();
    if (remaining <= 0) { check(name, false, { stage: name, errorClass: 'flow_timeout' }); return; }
    stage = name;
    page.setDefaultTimeout(Math.min(3000, remaining)); page.setDefaultNavigationTimeout(Math.min(3000, remaining));
    try { await fn(); } catch (error) { check(name, false, { stage, errorClass: errorClass(error), message: diagnosticError(error), diagnostics: await diagnostics() }); }
  }
  const infant = kind === 'infants', id = fixtureIds[infant ? 'ACTIVE_INFANT' : 'PERSONNEL'];
  const base = infant ? '/infantes' : '/personal';
  const dni = infant ? '70000002' : '90000001';
  let row;
  await step('search', async () => {
    const response = await page.goto(origin + base, { waitUntil: 'load' });
    check('list_status', response?.status() === 200, response?.status() || 0);
    const form = page.locator(infant ? '#infant-filters' : 'form[action$="/personal"][method="get"]');
    stage = 'search.dni_input';
    await form.locator('[name="dni"]').fill(dni);
    stage = 'search.submit_or_url';
    const searchButton = form.locator('button[type="submit"]').filter({ hasText: 'Buscar' });
    const searchButtonCount = await searchButton.count();
    clickState = { selector: 'submit button containing Buscar', count: searchButtonCount, visible: searchButtonCount === 1 ? await searchButton.isVisible() : null, enabled: searchButtonCount === 1 ? await searchButton.isEnabled() : null };
    assert.strictEqual(searchButtonCount, 1, 'expected one search submit button');
    await Promise.all([page.waitForURL(u => u.pathname === base && u.searchParams.get('dni') === dni), searchButton.click()]);
    stage = 'search.result_row';
    row = page.locator('tbody tr').filter({ hasText: dni }).filter({ hasText: infant ? 'Activo' : 'Director' });
    check('search_identity', await row.count() === 1 && (await row.innerText()).includes('Fixture'));
  });
  await step('selection', async () => {
    stage = 'selection.search_row';
    if (!row || await row.count() !== 1) throw Error();
    stage = 'selection.checkbox';
    const checkbox = row.locator(infant ? '.infant-batch-check' : '.personnel-select-check');
    check('selection_identity', await checkbox.count() === 1 && await checkbox.getAttribute('value') === (infant ? `${id}:${fixtureIds.ENROLLMENT}` : id));
    await checkbox.check();
    check('selection_visible', await page.locator(infant ? '#infant-batch-bar' : '#personnel-batch-bar').isVisible() && (await page.locator(infant ? '#infant-batch-count' : '#selected-personnel-count').innerText()).trim() === '1');
    if (infant) {
      await page.locator('#btn-open-infant-batch').click();
      const select = page.locator('#batch-accion');
      check('batch_action_visible', await select.isVisible());
      await select.selectOption('trasladar');
      check('batch_space_reference', await page.locator(`#batch-espacio option[value="${fixtureIds.SPACE}"]`).count() === 1);
      await page.keyboard.press('Escape');
    }
  });
  await step('screenshots', async () => {
    for (const viewport of [{ width: 1440, height: 900, name: 'desktop' }, { width: 390, height: 844, name: 'mobile' }]) {
      await page.setViewportSize({ width: viewport.width, height: viewport.height });
      const relative = `docs/evidencias/operational-overview-screenshots/audit-populated-${kind}-${viewport.name}.png`;
      await page.screenshot({ path: path.join(__dirname, '..', relative), timeout: Math.min(3000, Math.max(1, deadline - Date.now())) });
      check(`screenshot_${viewport.name}`, true, relative);
    }
    await page.setViewportSize({ width: 1440, height: 900 });
  });
  await step('quick_detail', async () => {
    stage = 'quick_detail.search_row';
    if (!row || await row.count() !== 1) throw Error();
    stage = 'quick_detail.button';
    const button = row.locator(infant ? '.btn-infant-quick' : '.btn-personnel-ficha');
    check('detail_button_present', await button.count() === 1 && await button.isVisible());
    await button.click();
    stage = 'quick_detail.dialog';
    const dialog = page.getByRole('dialog');
    check('detail_identity', await dialog.isVisible() && (await dialog.innerText()).includes('Fixture') && (await dialog.innerText()).includes(dni));
    if (!infant) {
      coverageGaps.push('personnel_quick_card_has_no_full_detail_link');
      await page.keyboard.press('Escape');
      return;
    }
    stage = 'quick_detail.detail_link';
    const detailPath = '/infantes/legajo';
    const link = dialog.locator(`a[href="${detailPath}?id=${id}"]`);
    check('detail_link_present', await link.count() === 1 && await link.isVisible());
    if (await link.count() === 1 && await link.isVisible()) {
      const [response] = await Promise.all([page.waitForResponse(r => new URL(r.url()).pathname === detailPath), link.click()]);
      check('detail_status_identity', response.status() === 200 && new URL(page.url()).searchParams.get('id') === id && (await page.locator('main').innerText()).includes('Fixture'), response.status());
    } else {
      check('detail_manual_url_only', false, 'link_absent_no_fallback_navigation');
    }
  });
  await step(infant ? 'edit_get' : 'edit_modal', async () => {
    if (!infant) {
      stage = 'edit_modal.row_link';
      if (!row || await row.count() !== 1) throw Error('search row unavailable');
      const edit = row.locator(`a.btn-personnel-edit[href="/personal/editar?id=${id}"]`);
      check('edit_link_present', await edit.count() === 1 && await edit.isVisible());
      await edit.click();
      stage = 'edit_modal.identity';
      const dialog = page.getByRole('dialog');
      const form = dialog.locator('#modal-personnel-edit-form');
      check('edit_modal_identity', await dialog.isVisible() && await form.isVisible() && await form.locator('[name="id"]').inputValue() === id && await form.locator('[name="dni"]').inputValue() === dni);
      return;
    }
    const editPath = '/infantes/editar';
    stage = 'edit_get.visible_link';
    let link = page.locator(`a[href="${editPath}?id=${id}"]:visible`).first();
    if (!await link.count()) {
      check('edit_link_present', false);
      return;
    }
    check('edit_link_present', true);
    stage = 'edit_get.click_or_response';
    clickState = { selector: 'edit_link', count: await link.count(), visible: await link.isVisible(), enabled: await link.isEnabled() };
    const [response] = await Promise.all([page.waitForResponse(r => new URL(r.url()).pathname === editPath), link.click()]);
    stage = 'edit_get.dni_input';
    check('edit_get_status_identity', response.status() === 200 && new URL(page.url()).searchParams.get('id') === id && await page.locator('form[method="post"] [name="dni"]').inputValue() === dni, response.status());
  });
  page.setDefaultTimeout(5000); page.setDefaultNavigationTimeout(5000);
  return { mode: 'populated-journey', kind, checks, findings, coverageGaps };
}
async function boundedPopulatedJourney(context, kind) {
  const page = await context.newPage();
  let timer;
  const journey = populatedJourney(page, kind);
  try {
    return await Promise.race([journey, new Promise(resolve => { timer = setTimeout(() => resolve({ mode: 'populated-journey', kind, checks: [], findings: ['flow_timeout'] }), 20000); })]);
  } finally {
    clearTimeout(timer);
    await page.close();
    await journey.catch(() => {});
  }
}
let clinicalFichaId = null;
let ownNoticeId = null;
let roomEditFields = null;
let descriptionEditFields = null;
// Keep today's assigned morning covered, including when the audit runs on a weekday.
const availabilityDay = new Date(`${process.env.SGIEL_AUDIT_SERVER_DATE}T12:00:00Z`).getUTCDay();
const availabilitySlots = [`${['Lunes','Lunes','Martes','Miercoles','Jueves','Viernes','Lunes'][availabilityDay]}_Manana`, 'Viernes_Tarde'];
const infantBirth = new Date(`${process.env.SGIEL_AUDIT_SERVER_DATE}T12:00:00Z`);
infantBirth.setUTCFullYear(infantBirth.getUTCFullYear() - 3);
const infantFields = {dni:'70000009', nombre:'Ingreso', apellido:'Sintetico', fecha_nacimiento:infantBirth.toISOString().slice(0, 10), escuela_contra_turno:'', id_tutor:fixtureIds.TUTOR, id_espacio:'', ciclo_lectivo:process.env.SGIEL_AUDIT_SERVER_DATE.slice(0, 4)};
// Decode only the clinical component POST before applying the existing write guard.
async function decodeClinicalRequest(contentType, body) {
  if (!body || body.length > 16384 || !contentType) return null;
  if (/^application\/x-www-form-urlencoded(?:\s*;|$)/i.test(contentType)) return body.toString('utf8');
  if (!/^multipart\/form-data\s*;/i.test(contentType)) return null;
  try {
    const form = await new Request('http://localhost/', {method:'POST', headers:{'content-type':contentType}, body}).formData();
    const data = new URLSearchParams();
    for (const [key, value] of form) {
      if (typeof value !== 'string' || data.has(key)) return null;
      data.append(key, value);
    }
    return data.toString();
  } catch { return null; }
}
// Only fixture edits may add write access; reject conflicting or duplicate IDs.
function permittedMethod(role, method, target, body) {
  if (method === 'GET') return true;
  if (method !== 'POST') return false;
  if (target.pathname === '/login' || (role === 'director' && target.pathname === '/tutores/alta')) return true;
  if (role === 'director' && target.pathname === '/salas') {
    const data = new URLSearchParams(body || ''), fields = ['csrf','accion','id','cupo','ratio','activo','dias_semana','horario_inicio','horario_fin','duracion_horas','descripcion'];
    if (descriptionEditFields !== null && !target.search && [...data.keys()].every(k => fields.includes(k)) && fields.every(k => data.getAll(k).length === 1 && data.get(k) === descriptionEditFields[k])) return true;
    return !target.search && [...data.keys()].every(k => fields.includes(k)) && fields.every(k => data.getAll(k).length === 1)
      && !!data.get('csrf') && data.get('accion') === 'editar' && data.get('id') === fixtureIds.SPACE
      && ['10','1'].includes(data.get('cupo')) && data.get('ratio') === '9' && data.get('activo') === '1'
      && roomEditFields !== null && ['csrf','dias_semana','horario_inicio','horario_fin','duracion_horas','descripcion'].every(k => data.get(k) === roomEditFields[k]);
  }
  if (role === 'director' && target.pathname === '/salas/alta') {
    const data = new URLSearchParams(body || ''), fields = ['csrf','accion','nombre','tipo','turno','cupo','ratio','descripcion'];
    return !target.search && [...data.keys()].every(k => fields.includes(k)) && fields.every(k => data.getAll(k).length === 1)
      && !!data.get('csrf') && data.get('accion') === 'crear' && data.get('nombre') === 'Sala S8 Sintetica'
      && data.get('tipo') === 'Salita Maternal' && data.get('turno') === 'Manana'
      && ['3','0'].includes(data.get('cupo')) && data.get('ratio') === '2' && data.get('descripcion') === '';
  }
  if (role === 'auxiliar' && target.pathname === '/ausencias') {
    const data = new URLSearchParams(body || ''), fields = ['csrf','tipo_novedad','fecha','turno','motivo','observacion'];
    const yesterday = new Date(`${process.env.SGIEL_AUDIT_SERVER_DATE}T12:00:00Z`); yesterday.setUTCDate(yesterday.getUTCDate() - 1);
    return !target.search && [...data.keys()].every(k => fields.includes(k)) && fields.every(k => data.getAll(k).length === 1)
      && !!data.get('csrf') && data.get('tipo_novedad') === 'Inasistencia Total' && data.get('turno') === 'Tarde'
      && data.get('motivo') === 'Salud' && data.get('observacion') === 'Aviso sintetico S8'
      && [process.env.SGIEL_AUDIT_SERVER_DATE, yesterday.toISOString().slice(0, 10)].includes(data.get('fecha'));
  }
  if (role === 'auxiliar' && target.pathname === '/ausencias/anular') {
    const data = new URLSearchParams(body || ''), fields = ['csrf','id_aviso'];
    return ownNoticeId !== null && !target.search && [...data.keys()].every(k => fields.includes(k))
      && fields.every(k => data.getAll(k).length === 1) && !!data.get('csrf') && data.get('id_aviso') === ownNoticeId;
  }
  if (role === 'director' && target.pathname === '/ausencias/revision/confirmar') {
    const data = new URLSearchParams(body || ''), fields = ['csrf','id_aviso','decision'];
    return ownNoticeId !== null && !target.search && [...data.keys()].every(k => fields.includes(k))
      && fields.every(k => data.getAll(k).length === 1) && !!data.get('csrf')
      && data.get('id_aviso') === ownNoticeId && data.get('decision') === 'restaurar';
  }
  if (role === 'auxiliar' && target.pathname === '/disponibilidad') {
    const data = new URLSearchParams(body || '');
    return !target.search && [...data.keys()].every(k => ['csrf', 'snapshot', 'slots[]'].includes(k))
      && ['csrf', 'snapshot'].every(k => data.getAll(k).length === 1 && data.get(k))
      && data.getAll('slots[]').length === 2 && data.getAll('slots[]').every(s => availabilitySlots.includes(s));
  }
  if (role === 'admin' && target.pathname === '/infantes/alta') {
    const data = new URLSearchParams(body || ''), fields = ['csrf', ...Object.keys(infantFields)];
    return !target.search && [...data.keys()].every(k => fields.includes(k)) && fields.every(k => data.getAll(k).length === 1)
      && !!data.get('csrf') && Object.entries(infantFields).every(([k,v]) => data.get(k) === v);
  }
  if (role === 'admin' && target.pathname === '/infantes/matricular') {
    const data = new URLSearchParams(body || '');
    if (target.search || [...data.keys()].some(key => !['csrf', 'id_infante', 'id_espacio', 'ciclo_lectivo'].includes(key))) return false;
    return ['csrf', 'id_infante', 'id_espacio', 'ciclo_lectivo'].every(key => data.getAll(key).length === 1)
      && data.get('id_infante') === fixtureIds.ASPIRANT_INFANT && data.get('id_espacio') === fixtureIds.SPACE;
  }
  if (role === 'director' && target.pathname === '/asistencia/guardar') {
    const data = new URLSearchParams(body || ''), key = `asistencia[${fixtureIds.ENROLLMENT}]`;
    if ([...target.searchParams.keys()].some(k => /^(id_asignacion|id_espacio|turno|asistencia)(?:\[|$)/.test(k))) return false;
    if ([...data.keys()].some(k => /^(id_asignacion|id_espacio|turno|asistencia)(?:\[|$)/.test(k) && !['id_asignacion', key].includes(k))) return false;
    return data.getAll('id_asignacion').length === 1 && data.get('id_asignacion') === fixtureIds.ASSIGNMENT && data.getAll(key).length === 1 && data.get(key) === 'Presente';
  }
  if (role === 'director' && ['/infantes/medica/basica', '/infantes/medica/componente'].includes(target.pathname)) {
    const data = new URLSearchParams(body || '');
    if ([...data.keys(), ...target.searchParams.keys()].some(key => /^(id_infante|id_ficha|component_type)(?:\[|$)/.test(key) && !['id_infante', 'id_ficha', 'component_type'].includes(key))) return false;
    const exact = (key, value) => data.getAll(key).length === 1 && data.get(key) === value && !target.searchParams.has(key);
    if (!exact('id_infante', fixtureIds.ACTIVE_INFANT)) return false;
    if (target.pathname.endsWith('/basica')) return !data.has('id_ficha') && !data.has('component_type');
    if (clinicalFichaId === null || !exact('id_ficha', clinicalFichaId)) return false;
    if (exact('component_type', 'vacuna')) {
      const fields = ['csrf','id_ficha','id_infante','component_type','nombre_vacuna','dosis','estado_vacunacion','fecha_aplicacion','lote','centro_salud_efector'];
      return [...data.keys()].every(k => fields.includes(k) && data.getAll(k).length === 1);
    }
    const fields = ['csrf','id_ficha','id_infante','component_type','alergeno_prohibido','nivel_gravedad','dieta_sustituta'];
    return !target.search && exact('component_type', 'alergia') && [...data.keys()].every(k => fields.includes(k)) && fields.every(k => data.getAll(k).length === 1) && !!data.get('csrf') && data.get('alergeno_prohibido') === 'Alergeno sintetico S8' && data.get('dieta_sustituta') === 'Dieta sintetica S8' && ['Leve','__invalid__'].includes(data.get('nivel_gravedad'));
  }
  const id = target.pathname === '/infantes/editar' ? fixtureIds.ACTIVE_INFANT : target.pathname === '/personal/editar' ? fixtureIds.PERSONNEL : null;
  if (role !== 'director' || !id) return false;
  const posted = new URLSearchParams(body || '').getAll('id'), query = target.searchParams.getAll('id');
  return posted.length <= 1 && query.length <= 1 && posted.length + query.length > 0 && [...posted, ...query].every(value => value === id);
}
const absenceProbe = `csrf=x&tipo_novedad=Inasistencia+Total&fecha=${process.env.SGIEL_AUDIT_SERVER_DATE}&turno=Tarde&motivo=Salud&observacion=Aviso+sintetico+S8`;
for (const [role, method, route, body, expected] of [
  ['auxiliar','POST','/ausencias',absenceProbe,true],
  ['director','POST','/ausencias',absenceProbe,false],
  ['auxiliar','POST','/ausencias?turno=Manana',absenceProbe,false],
  ['auxiliar','POST','/ausencias',absenceProbe+'&turno=Manana',false],
  ['auxiliar','POST','/ausencias',absenceProbe.replace('turno=Tarde','turno=Manana'),false],
  ['admin','POST','/infantes/matricular',`csrf=x&id_infante=${fixtureIds.ASPIRANT_INFANT}&id_espacio=${fixtureIds.SPACE}&ciclo_lectivo=2026`,true],
  ['director','POST','/infantes/matricular',`csrf=x&id_infante=${fixtureIds.ASPIRANT_INFANT}&id_espacio=${fixtureIds.SPACE}&ciclo_lectivo=2026`,false],
  ['admin','POST','/infantes/matricular',`csrf=x&id_infante=${fixtureIds.ASPIRANT_INFANT}&id_espacio=0&ciclo_lectivo=2026`,false],
  ['admin','POST','/infantes/matricular',`csrf=x&id_infante=${fixtureIds.ASPIRANT_INFANT}&id_espacio=${fixtureIds.SPACE}&id_espacio=0&ciclo_lectivo=2026`,false],
  ['admin','POST',`/infantes/matricular?id_espacio=0`,`csrf=x&id_infante=${fixtureIds.ASPIRANT_INFANT}&id_espacio=${fixtureIds.SPACE}&ciclo_lectivo=2026`,false],
  ['director','POST','/asistencia/guardar',`id_asignacion=${fixtureIds.ASSIGNMENT}&asistencia%5B${fixtureIds.ENROLLMENT}%5D=Presente`,true],
  ['auxiliar','POST','/asistencia/guardar',`id_asignacion=${fixtureIds.ASSIGNMENT}&asistencia%5B${fixtureIds.ENROLLMENT}%5D=Presente`,false],
  ['director','POST','/asistencia/guardar?id_asignacion=0',`id_asignacion=${fixtureIds.ASSIGNMENT}&asistencia%5B${fixtureIds.ENROLLMENT}%5D=Presente`,false],
  ['director','POST','/asistencia/guardar',`id_asignacion=${fixtureIds.ASSIGNMENT}&asistencia%5B${fixtureIds.ENROLLMENT}%5D=Ausente`,false],
  ['director','POST','/asistencia/guardar',`id_asignacion=${fixtureIds.ASSIGNMENT}&asistencia%5B${fixtureIds.ENROLLMENT}%5D=Presente&asistencia%5B0%5D=Presente`,false],
  ['director','POST','/infantes/editar',`id=${fixtureIds.ACTIVE_INFANT}`,true],
  ['director','POST',`/personal/editar?id=${fixtureIds.PERSONNEL}`,'',true],
  ['director','POST','/infantes/editar','id=0',false],
  ['director','POST','/personal/editar',`id=${fixtureIds.PERSONNEL}&id=0`,false],
  ['director','POST',`/personal/editar?id=0`,`id=${fixtureIds.PERSONNEL}`,false],
  ['admin','POST','/infantes/editar',`id=${fixtureIds.ACTIVE_INFANT}`,false],
  ['director','PUT','/personal/editar',`id=${fixtureIds.PERSONNEL}`,false],
  ['director','POST','/personal/editar-extra',`id=${fixtureIds.PERSONNEL}`,false],
  ['director','POST','/personal/editar','',false],
]) assert.strictEqual(permittedMethod(role, method, new URL(route, origin), body), expected, 'write allowlist self-probe');

// Exercise real clinical triggers with keyboard only; never submit clinical forms.
async function clinicalModalKeyboardAudit(context, clinical) {
  const page = await context.newPage();
  const checks = [];
  const check = (id, ok) => checks.push({id, ok: Boolean(ok)});
  try {
    await page.route('**/*', r => r.request().method() === 'GET' ? r.continue() : r.abort());
    const response = await page.goto(`${origin}/infantes/medica?id=${fixtureIds.ACTIVE_INFANT}`);
    check('clinical_get', response?.status() === 200 && new URL(page.url()).pathname === '/infantes/medica');
    const trigger = page.locator(`[data-med-modal="${clinical}"]`);
    check('trigger_unique_visible', await trigger.count() === 1 && await trigger.isVisible());
    await trigger.focus();
    check('trigger_focused', await trigger.evaluate(el => document.activeElement === el));
    await page.keyboard.press('Enter');
    const modal = page.locator('#sgiel-global-modal');
    check('modal_visible', await modal.isVisible());
    check('dialog_role_label', await modal.getAttribute('role') === 'dialog' && await page.getByRole('dialog', {name: /\S/}).filter({has: page.locator(`#med-modal-form-${clinical}`)}).count() === 1);
    check('initial_focus_inside', await modal.evaluate(el => el.contains(document.activeElement)));
    const focusables = modal.locator('a[href], area[href], button, input, select, textarea, iframe, [tabindex], [contenteditable="true"]');
    const indices = [];
    for (let i = 0; i < await focusables.count(); i++) {
      const item = focusables.nth(i);
      if (await item.evaluate(el => el.tabIndex >= 0 && !el.matches(':disabled') && el.getClientRects().length > 0 && getComputedStyle(el).visibility === 'visible')) indices.push(i);
    }
    check('focusables_nonempty', indices.length > 0);
    if (indices.length) {
      const first = focusables.nth(indices[0]), last = focusables.nth(indices[indices.length - 1]);
      await last.focus();
      check('last_focused', await last.evaluate(el => document.activeElement === el));
      await page.keyboard.press('Tab');
      check('tab_wrap_first', await first.evaluate(el => document.activeElement === el));
      await first.focus();
      check('first_focused', await first.evaluate(el => document.activeElement === el));
      await page.keyboard.press('Shift+Tab');
      check('shift_tab_wrap_last', await last.evaluate(el => document.activeElement === el));
    } else {
      for (const id of ['last_focused', 'tab_wrap_first', 'first_focused', 'shift_tab_wrap_last']) check(id, false);
    }
    await page.keyboard.press('Escape');
    check('escape_closed', await modal.waitFor({state: 'hidden', timeout: 2000}).then(() => true, () => false));
    check('escape_exact_trigger', await trigger.evaluate(el => document.activeElement === el));
  } catch { check('journey_error', false); }
  finally { await page.close(); }
  return {mode: 'clinical-modal-keyboard-audit', clinical, checks};
}

// GET-only standalone edit page; the roster's edit button opens a modal, not this route.
async function tutorEditRead(context, role) {
  const page = await context.newPage(), checks = [];
  page.setDefaultTimeout(5000); page.setDefaultNavigationTimeout(5000);
  const check = (name, ok) => checks.push({name, ok: Boolean(ok)});
  try {
    await page.route('**/*', r => r.request().method() === 'GET' ? r.continue() : r.abort());
    const target = `/tutores/editar?id=${fixtureIds.TUTOR}`;
    const response = await page.goto(origin + target);
    check('fixture_status', response?.status() === (role === 'director' ? 200 : 403));
    if (role === 'director') {
      check('fixture_url', new URL(page.url()).pathname === '/tutores/editar' && new URL(page.url()).search === `?id=${fixtureIds.TUTOR}`);
      const form = page.locator('form[action="/tutores/editar"]');
      check('form_unique', await form.count() === 1);
      check('identity_csrf', await form.locator('[name=id]').inputValue() === fixtureIds.TUTOR && !!await form.locator('[name=csrf]').inputValue());
      for (const [name, value] of Object.entries({dni:'70000001', nombre:'Fixture', apellido:'Tutor', telefono_whatsapp:'0000000000'})) {
        const input = form.locator(`[name=${name}]`);
        check(`fixture_${name}`, await input.count() === 1 && await input.inputValue() === value);
      }
      for (const name of ['dni','nombre','apellido','parentesco','telefono_whatsapp','domicilio_barrio']) {
        const input = form.locator(`[name=${name}]`);
        check(`label_required_${name}`, await input.evaluate(el => el.required && [...el.labels].some(label => label.textContent.trim().length > 0)));
      }
      check('native_valid', await form.evaluate(el => el.checkValidity()));
      const invalid = await page.goto(origin + '/tutores/editar?id=0');
      check('invalid_id', invalid?.status() === 400 && await invalid.text() === 'Identificador inválido.');
      const missingId = fixtureIds.TUTOR === '2147483647' ? '2147483646' : '2147483647';
      const missing = await page.goto(origin + `/tutores/editar?id=${missingId}`);
      check('missing_id', missing?.status() === 404 && await missing.text() === 'Tutor no encontrado.');
    }
  } catch (error) { checks.push({name:'journey_error', ok:false, errorClass:errorClass(error)}); }
  finally { await page.close(); }
  return {mode:'tutor-edit-read', role, navigation:'not-covered-no-edit-link', checks};
}

// Bounded rendered-text sampling, not an accessibility conformance audit.
async function contrastSample(context, route, openRoom) {
  const page = await context.newPage();
  const result = {mode: 'contrast-sample', route, samples: [], coverage: 'not-met'};
  try {
    await page.route('**/*', r => r.request().method() === 'GET' ? r.continue() : r.abort());
    const response = await page.goto(origin + route);
    if (response?.status() !== 200 || new URL(page.url()).pathname !== route) throw Error();
    if (openRoom) await page.locator('#btn-open-space-create').click();
    result.samples = await page.evaluate(() => {
      const rgba = value => {
        const m = /^rgba?\(\s*(\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?\s*\)$/.exec(value);
        return m ? [+m[1], +m[2], +m[3], m[4] === undefined ? 1 : +m[4]] : null;
      };
      const luminance = color => color.slice(0, 3).reduce((sum, v, i) => {
        v /= 255;
        return sum + [0.2126, 0.7152, 0.0722][i] * (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4);
      }, 0);
      const contained = (r, b) => r.left >= b.left && r.top >= b.top && r.right <= b.right && r.bottom <= b.bottom;
      return [...document.querySelectorAll('h1, button, .btn')].flatMap((el, index) => {
        const nodes = [...el.childNodes].filter(n => n.nodeType === Node.TEXT_NODE && n.textContent.trim());
        const rect = el.getBoundingClientRect(), style = getComputedStyle(el);
        if (el.closest('label') || !nodes.length || !rect.width || !rect.height || style.visibility !== 'visible' || style.display === 'none') return [];
        const sample = {element: el.tagName.toLowerCase(), index, foreground: style.color, background: null,
          fontSize: style.fontSize, fontWeight: style.fontWeight, ratio: null, threshold: null, verdict: 'UNKNOWN', reason: ''};
        const unknown = reason => [{...sample, reason}];
        if ([...el.children].some(child => child.textContent.trim())) return unknown('child-text');
        if (style.textShadow !== 'none' || style.backgroundClip === 'text' || style.webkitTextFillColor !== style.color) return unknown('text-effect');
        const foreground = rgba(style.color);
        if (!foreground || foreground[3] !== 1) return unknown('foreground');
        const size = parseFloat(style.fontSize), weight = Number(style.fontWeight);
        if (!Number.isFinite(size) || !Number.isFinite(weight)) return unknown('font');
        sample.threshold = size >= 24 || (size >= 18.6667 && weight >= 700) ? 3 : 4.5;
        for (const node of nodes) {
          const range = document.createRange(); range.selectNodeContents(node);
          const r = range.getBoundingClientRect();
          if (!r.width || !r.height || !contained(r, rect) || !contained(r, {left: 0, top: 0, right: innerWidth, bottom: innerHeight})) return unknown('text-clipped');
          for (let a = el.parentElement; a; a = a.parentElement) {
            const s = getComputedStyle(a);
            if ((s.overflowX !== 'visible' || s.overflowY !== 'visible') && !contained(r, a.getBoundingClientRect())) return unknown('ancestor-clipped');
          }
        }
        let background = null;
        for (let a = el; a; a = a.parentElement) {
          const s = getComputedStyle(a), color = rgba(s.backgroundColor);
          for (const [property, active] of [['opacity', Number(s.opacity) !== 1], ['filter', s.filter !== 'none'], ['backdrop-filter', s.backdropFilter !== 'none'], ['mix-blend-mode', s.mixBlendMode !== 'normal'], ['clip-path', s.clipPath !== 'none'], ['mask-image', s.maskImage !== 'none']]) {
            if (active) return unknown(`ancestor-effect:${property}`);
          }
          if (!background) {
            if (s.backgroundImage !== 'none') return unknown('ancestor-effect:background-image');
            if (!color || (color[3] > 0 && color[3] < 1)) return unknown('background-alpha');
            if (color[3] === 1) background = color;
          }
        }
        if (!background) return unknown('background-unresolved');
        sample.background = `rgb(${background.slice(0, 3).join(', ')})`;
        const a = luminance(foreground), b = luminance(background);
        sample.ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
        sample.verdict = sample.ratio >= sample.threshold ? 'PASS' : 'FAIL';
        return [sample];
      });
    });
    result.coverage = result.samples.some(s => s.verdict !== 'UNKNOWN') ? 'met' : 'not-met';
  } catch { result.error = 'navigation-or-inspection-failed'; }
  finally { await page.close(); }
  return result;
}

// Inspect only source forms; this page-level guard forbids every non-GET request.
async function formLabelAudit(context, route, selector, openRoom = false, clinical = '') {
  const page = await context.newPage();
  const result = { mode: 'form-label-audit', route, ...(clinical ? { clinical } : {}), fields: [], missing: false };
  try {
    await page.route('**/*', r => r.request().method() === 'GET' ? r.continue() : r.abort());
    const target = route === '/infantes/medica' ? `${route}?id=${fixtureIds.ACTIVE_INFANT}` : route;
    const response = await page.goto(origin + target);
    if (response?.status() !== 200 || new URL(page.url()).pathname !== route) throw Error();
    if (openRoom) await page.locator('#btn-open-space-create').click();
    if (clinical && clinical !== 'basic') await page.locator(`[data-med-modal="${clinical}"]`).click();
    const form = page.locator(selector);
    if (await form.count() !== 1 || !await form.isVisible()) throw Error();
    result.fields = await form.evaluate(el => {
      const visible = node => {
        const r = node.getBoundingClientRect(), s = getComputedStyle(node);
        return r.width > 0 && r.height > 0 && s.visibility === 'visible';
      };
      const identifier = value => /^[a-zA-Z0-9_\[\]-]{1,80}$/.test(value || '') ? value : '';
      return [...el.querySelectorAll('input,select,textarea')].filter(c =>
        !c.matches('input[type=hidden],input[type=button],input[type=submit],input[type=reset],input[type=image]') &&
        !c.matches(':disabled') && visible(c)).map(c => {
        const label = [...(c.labels || [])].some(l => {
          const copy = l.cloneNode(true);
          copy.querySelectorAll('input,select,textarea,button').forEach(n => n.remove());
          return Boolean(copy.textContent.trim());
        });
        const aria = Boolean(c.getAttribute('aria-label')?.trim());
        const refs = (c.getAttribute('aria-labelledby') || '').trim().split(/\s+/).filter(Boolean);
        const labelledby = refs.some(id => document.getElementById(id)?.textContent.trim());
        const title = Boolean(c.getAttribute('title')?.trim());
        const duplicateId = Boolean(c.id && [...document.querySelectorAll('[id]')].filter(n => n.id === c.id).length > 1);
        const invalidFor = [...document.querySelectorAll('label[for]')].some(l => l.htmlFor === c.id && c.id && l.control !== c);
        return { name: identifier(c.name), id: identifier(c.id), type: c.tagName === 'INPUT' ? c.type : c.tagName.toLowerCase(), label, aria, labelledby, title, duplicateId, invalidFor, missing: !(label || aria || labelledby || title) };
      });
    });
    result.missing = !result.fields.length || result.fields.some(f => f.missing || f.duplicateId || f.invalidFor);
  } catch { result.missing = true; }
  finally { await page.close(); }
  return result;
}
async function infantRegistrationJourney(page) {
  const checks = [], check = (name, ok) => { checks.push({name, ok}); assert(ok, name); };
  try {
    const initial = await page.goto(origin + '/infantes/alta');
    const form = page.locator('form[action="/infantes/alta"]');
    check('form_and_tutor', initial?.status() === 200 && await form.count() === 1 && !!await form.locator('[name=csrf]').inputValue() && await form.locator(`option[value="${fixtureIds.TUTOR}"]`).count() === 1);
    for (const [key, value] of Object.entries(infantFields)) {
      const field = form.locator(`[name=${key}]`);
      if (['id_tutor','id_espacio'].includes(key)) await field.selectOption(value); else await field.fill(value);
    }
    check('native_valid', await form.evaluate(f => f.checkValidity()));
    const [post] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/infantes/alta'), form.locator('button[type=submit]').click()]);
    check('success_redirect', [302,303].includes(post.status()) && post.headers().location === '/infantes?dni=70000009');
    await page.waitForURL(u => u.pathname === '/infantes' && u.search === '?dni=70000009');
    check('success_flash', (await page.locator('main').innerText()).includes('¡Alta confirmada! Ingreso Sintetico (DNI 70000009) fue registrado/a correctamente.'));
    await page.goto(origin + '/infantes/alta');
    for (const [key, value] of Object.entries(infantFields)) {
      const field = form.locator(`[name=${key}]`);
      if (['id_tutor','id_espacio'].includes(key)) await field.selectOption(value); else await field.fill(value);
    }
    check('duplicate_csrf', !!await form.locator('[name=csrf]').inputValue());
    const before = await checkpoint(21);
    const [duplicate] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/infantes/alta'), form.locator('button[type=submit]').click()]);
    await page.waitForURL(u => u.pathname === '/infantes/alta');
    const after = await checkpoint(22);
    check('duplicate_redirect', [302,303].includes(duplicate.status()) && duplicate.headers().location === '/infantes/alta');
    check('duplicate_rows_audits_counters_unchanged', before === after);
    check('duplicate_flash', (await page.locator('[role=alert]').innerText()).trim() === 'Ya existe un infante registrado con el DNI 70000009.');
    for (const [key, value] of Object.entries(infantFields)) check(`retained_${key}`, await form.locator(`[name=${key}]`).inputValue() === value);
  } catch (error) { checks.push({name:'journey_error', ok:false, errorClass:errorClass(error), message:diagnosticError(error)}); }
  return {mode:'infant-registration-ui-journey', checks};
}
async function absenceReviewJourney(page, auxiliaryPage) {
  const checks = [], date = process.env.SGIEL_AUDIT_SERVER_DATE;
  const check = (name, ok) => { checks.push({name, ok}); assert(ok, name); };
  try {
    check('own_notice_available', ownNoticeId !== null);
    const path = '/ausencias/revision/confirmar', body = `csrf=x&id_aviso=${ownNoticeId}&decision=restaurar`;
    for (const [role, target, payload, expected] of [
      ['director',path,body,true], ['auxiliar',path,body,false],
      ['director',path+'?id_aviso=0',body,false], ['director',path,body+'&id_aviso=0',false],
      ['director',path,body.replace(`id_aviso=${ownNoticeId}`, 'id_aviso=0'),false],
      ['director',path,body.replace('restaurar','continuar'),false], ['director',path,body+'&decision=restaurar',false],
      ['director',path,body+'&extra=1',false],
    ]) check('allowlist_probe', permittedMethod(role, 'POST', new URL(target, origin), payload) === expected);
    const initial = await page.goto(origin + '/ausencias/revision');
    const form = page.locator(`form[action="${path}"]`).filter({has:page.locator(`input[name=id_aviso][value="${ownNoticeId}"]`)});
    const row = form.locator('xpath=..').locator('xpath=..');
    const rowText = await row.innerText(), csrf = await form.locator('[name=csrf]').inputValue();
    const button = form.getByRole('button', {name:'Restaurar cobertura original', exact:true});
    check('pending_form', initial?.status() === 200 && await form.count() === 1 && !!csrf && await button.isVisible() && await button.getAttribute('value') === 'restaurar' && await row.locator(`[data-iso="${date}"]`).count() === 1 && ['Auxiliar, Fixture','Tarde','Cancelación Pendiente de Revisión','Sin asignación'].every(v => rowText.includes(v)));
    const [post] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === path), button.click()]);
    check('redirect', post.status() === 303 && new URL(post.headers().location, origin).pathname === '/ausencias/revision');
    await page.waitForURL(u => u.pathname === '/ausencias/revision');
    const reload = await page.reload();
    check('review_reload', reload?.status() === 200 && await form.count() === 0 && await page.getByText('No hay cancelaciones pendientes de revisión.', {exact:true}).isVisible());
    const before = await checkpoint(19);
    const repeated = await page.evaluate(async ({csrf, id, path}) => {
      const response = await fetch(path, {method:'POST', redirect:'manual', body:new URLSearchParams({csrf, id_aviso:id, decision:'restaurar'})});
      return {status:response.status, text:await response.text()};
    }, {csrf, id:ownNoticeId, path});
    const after = await checkpoint(20);
    check('repeat_rejected', repeated.status === 409 && repeated.text === 'El aviso no está pendiente de revisión.');
    check('repeat_all_rows_audits_counters_unchanged', before === after);
    const auxiliaryReload = await auxiliaryPage.goto(origin + '/ausencias');
    const notice = auxiliaryPage.locator('[data-absence-notice]');
    const text = await notice.innerText();
    check('auxiliary_final', auxiliaryReload?.status() === 200 && await notice.count() === 1 && await notice.locator(`[data-iso="${date}"]`).count() === 1 && ['Tarde','Inasistencia Total','Salud','Cancelado Confirmado','Sin asignación','Sin alerta'].every(v => text.includes(v)) && await notice.locator('form[action="/ausencias/anular"]').count() === 0);
  } catch (error) { checks.push({name:'journey_error', ok:false, errorClass:errorClass(error), message:diagnosticError(error)}); }
  return {mode:'absence-review-ui-journey', checks};
}

async function absenceJourney(page) {
  const checks = [], date = process.env.SGIEL_AUDIT_SERVER_DATE;
  const check = (name, ok) => { checks.push({name, ok}); assert(ok, name); };
  try {
    const initial = await page.goto(origin + '/ausencias');
    const form = page.locator('form[action="/ausencias"]');
    check('initial_identity_csrf', initial?.status() === 200 && await form.count() === 1 && (await page.locator('main').innerText()).includes('Auxiliar, Fixture') && !!await form.locator('[name=csrf]').inputValue() && await page.locator('[data-absence-notice]').count() === 0);
    await form.locator('[name=fecha]').fill(date);
    await form.locator('[name=turno]').selectOption('Tarde');
    await form.locator('[name=tipo_novedad]').selectOption('Inasistencia Total');
    await form.locator('[name=motivo]').selectOption('Salud');
    await form.locator('[name=observacion]').fill('Aviso sintetico S8');
    await form.locator('input[type=checkbox]').check();
    check('native_valid', await form.evaluate(f => f.checkValidity()));
    const [post] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/ausencias'), form.locator('button[type=submit]').click()]);
    check('redirect', post.status() === 303 && new URL(post.headers().location, origin).pathname === '/ausencias');
    await page.waitForURL(u => u.pathname === '/ausencias');
    check('success', (await page.locator('.alert-success').innerText()).trim() === 'Aviso registrado correctamente.');
    const reload = await page.reload();
    const row = page.locator('[data-absence-notice]');
    const rowText = await row.innerText();
    check('persisted', reload?.status() === 200 && await row.count() === 1 && await row.locator(`[data-iso="${date}"]`).count() === 1 && ['Tarde','Inasistencia Total','Salud','Vigente','Sin asignación','Sin alerta'].every(v => rowText.includes(v)));
    const csrf = await form.locator('[name=csrf]').inputValue();
    const past = new Date(`${date}T12:00:00Z`); past.setUTCDate(past.getUTCDate() - 1);
    const yesterday = past.toISOString().slice(0, 10);
    const before = await checkpoint(15);
    const invalid = await page.evaluate(async ({csrf, yesterday}) => {
      const body = new URLSearchParams({csrf, fecha:yesterday, turno:'Tarde', tipo_novedad:'Inasistencia Total', motivo:'Salud', observacion:'Aviso sintetico S8'});
      const response = await fetch('/ausencias', {method:'POST', redirect:'manual', body});
      return {status:response.status, html:await response.text()};
    }, {csrf, yesterday});
    const after = await checkpoint(16);
    const retained = await page.evaluate(html => {
      const doc = new DOMParser().parseFromString(html, 'text/html'), form = doc.querySelector('form[action="/ausencias"]');
      return {error:doc.querySelector('[role=alert]')?.textContent.trim(), values:Object.fromEntries(['fecha','turno','tipo_novedad','motivo','observacion'].map(k => [k, form?.elements.namedItem(k)?.value]))};
    }, invalid.html);
    check('past_rejected_retained', invalid.status === 422 && retained.error === 'Completá los campos obligatorios con una fecha actual o futura.' && JSON.stringify(retained.values) === JSON.stringify({fecha:yesterday, turno:'Tarde', tipo_novedad:'Inasistencia Total', motivo:'Salud', observacion:'Aviso sintetico S8'}));
    check('rejection_rows_audits_counters_unchanged', before === after);
    const cancelForm = row.locator('form[action="/ausencias/anular"]');
    const id = await cancelForm.locator('[name=id_aviso]').inputValue();
    const cancelCsrf = await cancelForm.locator('[name=csrf]').inputValue();
    check('own_cancel_form', await cancelForm.count() === 1 && /^[1-9]\d*$/.test(id) && !!cancelCsrf && await cancelForm.getByRole('button', {name:'Anular y solicitar revisión'}).isVisible());
    ownNoticeId = id;
    const [cancelPost] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/ausencias/anular'), cancelForm.getByRole('button', {name:'Anular y solicitar revisión'}).click()]);
    check('cancel_redirect', cancelPost.status() === 303 && new URL(cancelPost.headers().location, origin).pathname === '/ausencias');
    await page.waitForURL(u => u.pathname === '/ausencias');
    check('cancel_success', (await page.locator('.alert-success').innerText()).trim() === 'La cancelación quedó pendiente de revisión por Dirección.');
    const cancelReload = await page.reload();
    const cancelledRow = page.locator('[data-absence-notice]');
    const cancelledText = await cancelledRow.innerText();
    check('cancel_persisted', cancelReload?.status() === 200 && await cancelledRow.count() === 1 && await cancelledRow.locator(`[data-iso="${date}"]`).count() === 1 && ['Tarde','Inasistencia Total','Salud','Cancelación Pendiente de Revisión','Sin asignación','Sin alerta'].every(v => cancelledText.includes(v)) && await cancelledRow.locator('form[action="/ausencias/anular"]').count() === 0);
    const cancelBefore = await checkpoint(17);
    const repeated = await page.evaluate(async ({csrf, id}) => {
      const response = await fetch('/ausencias/anular', {method:'POST', redirect:'manual', body:new URLSearchParams({csrf, id_aviso:id})});
      return {status:response.status, text:await response.text()};
    }, {csrf:cancelCsrf, id});
    const cancelAfter = await checkpoint(18);
    check('repeat_rejected', repeated.status === 409 && repeated.text === 'El aviso ya no puede anularse.');
    check('repeat_rows_audits_counters_unchanged', cancelBefore === cancelAfter);
  } catch (error) { checks.push({name:'journey_error', ok:false, errorClass:errorClass(error), message:diagnosticError(error)}); }
  return {mode:'absence-ui-journey', checks};
}

async function editJourney(page, infant) {
  const id = fixtureIds[infant ? 'ACTIVE_INFANT' : 'PERSONNEL'];
  const editPath = infant ? '/infantes/editar' : '/personal/editar';
  const detailPath = infant ? '/infantes/legajo' : '/personal/ficha';
  const field = infant ? 'escuela_contra_turno' : 'telefono_whatsapp';
  const value = infant ? 'Escuela Sintetica' : '+5493764123456';
  const checks = [];
  const check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  try {
    if (infant) {
      const response = await page.goto(`${origin}${editPath}?id=${id}`);
      check('edit_get_200', response?.status() === 200);
    } else {
      const response = await page.goto(origin + '/personal');
      check('list_200', response?.status() === 200);
      await page.locator(`a.btn-personnel-edit[href="/personal/editar?id=${id}"]`).click();
    }
    const form = page.locator(infant ? 'main form[method="post"][action="/infantes/editar"]' : '#modal-personnel-edit-form');
    check('edit_form_unique', await form.count() === 1);
    check('form_identity_csrf', await form.locator('[name="id"]').inputValue() === id && !!await form.locator('[name="csrf"]').inputValue() && (infant || !!await form.locator('[name="snapshot"]').inputValue()));
    check('field_changed', await form.locator(`[name="${field}"]`).inputValue() !== value);
    await form.locator(`[name="${field}"]`).fill(value);
    const [post] = await Promise.all([
      page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === editPath),
      (infant ? form.locator('button[type="submit"]') : page.locator('button[form="modal-personnel-edit-form"]')).click(),
    ]);
    check('post_redirect', post.status() === 303 && new URL(post.headers().location, origin).pathname === detailPath && new URL(post.headers().location, origin).searchParams.get('id') === id);
    await page.waitForURL(u => u.pathname === detailPath && u.searchParams.get('id') === id);
    const response = await page.reload();
    const text = await page.locator('main').innerText();
    check('detail_reload_200_identity_value', response?.status() === 200 && text.includes('Fixture') && text.includes(infant ? '70000002' : '90000001') && text.includes(value));
    const edit = await page.goto(`${origin}${editPath}?id=${id}`);
    check('edit_reload_persisted', edit?.status() === 200 && await page.locator(`form [name="${field}"]`).inputValue() === value);
  } catch (error) {
    checks.push({ name: 'journey_error', ok: false, errorClass: errorClass(error), message: diagnosticError(error) });
  }
  return { mode: 'edit-ui-journey', kind: infant ? 'infant' : 'personnel', checks };
}
async function clinicalJourney(page) {
  const checks = [], id = fixtureIds.ACTIVE_INFANT, date = process.env.SGIEL_AUDIT_SERVER_DATE;
  const check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  try {
    check('server_date', /^\d{4}-\d{2}-\d{2}$/.test(date || ''));
    const path = `/infantes/medica?id=${id}`;
    const initial = await page.goto(origin + path);
    check('initial_200_identity', initial?.status() === 200 && (await page.locator('main').innerText()).includes('Fixture'));
    const basic = page.locator('form[action="/infantes/medica/basica"]');
    check('basic_identity_csrf', await basic.count() === 1 && await basic.locator('[name=id_infante]').inputValue() === id && !!await basic.locator('[name=csrf]').inputValue());
    await basic.locator('[name=grupo_sanguineo]').selectOption('AB');
    await basic.locator('[name=factor_rh]').selectOption('-');
    await basic.locator('[name=peso_kg]').fill('17');
    await basic.locator('[name=talla_cm]').fill('105');
    await basic.locator('[name=seguimiento_escuela45]').fill('Seguimiento Sintetico');
    const [post] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/infantes/medica/basica'), basic.locator('button[type=submit]').click()]);
    check('basic_redirect', post.status() === 303 && new URL(post.headers().location, origin).pathname === '/infantes/medica' && new URL(post.headers().location, origin).searchParams.get('id') === id);
    await page.waitForURL(u => u.pathname === '/infantes/medica' && u.searchParams.get('id') === id);
    await page.locator('[data-med-modal=vacuna]').click();
    const form = page.locator('#med-modal-form-vacuna');
    const ficha = await form.locator('[name=id_ficha]').inputValue();
    check('rendered_vaccine_form', /^[1-9]\d*$/.test(ficha) && await form.locator('[name=id_infante]').inputValue() === id && await form.locator('[name=component_type]').inputValue() === 'vacuna' && !!await form.locator('[name=csrf]').inputValue());
    clinicalFichaId = ficha;
    await form.locator('[name=nombre_vacuna]').fill('Vacuna Sintetica');
    await form.locator('[name=dosis]').fill('Dosis Sintetica');
    await form.locator('[name=estado_vacunacion]').selectOption('Aplicada');
    await form.locator('[name=fecha_aplicacion]').fill(date);
    await form.locator('[name=lote]').fill('Lote Sintetico');
    await form.locator('[name=centro_salud_efector]').fill('Centro Sintetico');
    const [vaccine] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/infantes/medica/componente'), page.locator('button[form=med-modal-form-vacuna]').click()]);
    check('vaccine_redirect', vaccine.status() === 303 && new URL(vaccine.headers().location, origin).pathname === '/infantes/medica' && new URL(vaccine.headers().location, origin).searchParams.get('id') === id);
    await page.waitForURL(u => u.pathname === '/infantes/medica' && u.searchParams.get('id') === id);
    const reload = await page.reload();
    const text = await page.locator('main').innerText();
    check('reload_identity_vaccine', reload?.status() === 200 && text.includes('Fixture') && ['Vacuna Sintetica','Dosis Sintetica','Aplicada','Lote Sintetico','Centro Sintetico'].every(value => text.includes(value)) && await page.locator(`span[data-iso="${date}"]`).count() > 0);
    console.log(JSON.stringify({ mode: 'clinical-form-identity', fichaId: ficha }));
    const full = await page.goto(origin + path);
    check('rejection_reload', full?.status() === 200);
    await page.locator('[data-med-modal=vacuna]').click();
    const rejected = page.locator('#med-modal-form-vacuna');
    check('rejection_form_identity_csrf', await rejected.locator('[name=id_ficha]').inputValue() === ficha && await rejected.locator('[name=id_infante]').inputValue() === id && await rejected.locator('[name=component_type]').inputValue() === 'vacuna' && !!await rejected.locator('[name=csrf]').inputValue());
    await rejected.locator('[name=nombre_vacuna]').fill('   ');
    await rejected.locator('[name=dosis]').fill('Dosis Sintetica');
    const initialValidity = await rejected.evaluate(form => ({
      invalid: Array.from(form.elements).filter(el => el.willValidate && !el.validity.valid).map(el => el.name),
      nameValid: form.elements.namedItem('nombre_vacuna').validity.valid,
      dateRequired: form.elements.namedItem('fecha_aplicacion').required,
    }));
    check('rejection_initial_native_date_missing', initialValidity.nameValid && initialValidity.dateRequired && initialValidity.invalid.length === 1 && initialValidity.invalid[0] === 'fecha_aplicacion');
    await rejected.locator('[name=fecha_aplicacion]').fill(date);
    check('rejection_native_valid_after_date', await rejected.evaluate(form => form.checkValidity()));
    const before = await checkpoint(1);
    const [invalid] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/infantes/medica/componente'), page.locator('button[form=med-modal-form-vacuna]').click()]);
    const after = await checkpoint(2);
    check('rejection_409_exact_message', invalid.status() === 409 && (await invalid.text()).trim() === 'Nombre de vacuna y dosis son obligatorios.');
    check('rejection_rows_audits_all_counters_unchanged', before === after);
  } catch (error) { checks.push({ name: 'journey_error', ok: false, errorClass: errorClass(error), message: diagnosticError(error) }); }
  return { mode: 'clinical-ui-journey', rejectionInput: 'whitespace passes native required after filling required application date; server trim rejection, not normal valid UI', checks };
}
async function allergyJourney(page) {
  const checks = [], id = fixtureIds.ACTIVE_INFANT, path = `/infantes/medica?id=${id}`;
  const check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  try {
    const initial = await page.goto(origin + path);
    check('initial', initial?.status() === 200 && clinicalFichaId !== null);
    await page.locator('[data-med-modal=alergia]').click();
    const form = page.locator('#med-modal-form-alergia');
    const csrf = await form.locator('[name=csrf]').inputValue();
    check('identity_csrf', !!csrf && await form.locator('[name=id_ficha]').inputValue() === clinicalFichaId && await form.locator('[name=id_infante]').inputValue() === id && await form.locator('[name=component_type]').inputValue() === 'alergia');
    await form.locator('[name=alergeno_prohibido]').fill('Alergeno sintetico S8');
    await form.locator('[name=dieta_sustituta]').fill('Dieta sintetica S8');
    await form.locator('[name=nivel_gravedad]').selectOption('Leve');
    check('native_valid', await form.evaluate(el => el.checkValidity()));
    const destination = origin + '/infantes/medica/componente';
    let resolveCapture, rejectCapture, timer, captured = false;
    const capture = new Promise((resolve, reject) => { resolveCapture = resolve; rejectCapture = reject; });
    const captureRoute = async route => {
      const req = route.request();
      if (req.method() !== 'POST') return route.fallback();
      try {
        const target = new URL(req.url());
        const body = await decodeClinicalRequest(await req.headerValue('content-type'), req.postDataBuffer());
        const fields = new URLSearchParams(body || '');
        if (captured || body === null || !permittedMethod('director', req.method(), target, body)
          || fields.get('component_type') !== 'alergia' || fields.get('alergeno_prohibido') !== 'Alergeno sintetico S8'
          || fields.get('dieta_sustituta') !== 'Dieta sintetica S8' || fields.get('nivel_gravedad') !== 'Leve') {
          rejectCapture(new Error('allergy capture denied'));
          return await route.abort();
        }
        captured = true;
        const response = await route.fetch({maxRedirects:0});
        const status = response.status(), headers = response.headers();
        const payload = await response.json();
        await route.fulfill({response});
        resolveCapture({status, headers, payload});
      } catch {
        rejectCapture(new Error('allergy capture failed'));
        await route.abort().catch(() => {});
      }
    };
    await page.route(destination, captureRoute);
    try {
      const timeout = new Promise((_, reject) => { timer = setTimeout(() => reject(new Error('allergy capture timeout')), 5000); });
      const navigationPromise = page.waitForNavigation({waitUntil:'domcontentloaded', timeout:5000});
      navigationPromise.catch(() => {});
      const [result] = await Promise.all([Promise.race([capture, timeout]), page.locator('button[form=med-modal-form-alergia]').click()]);
      check('response_json', result.status === 200 && result.headers['content-type'] === 'application/json; charset=utf-8');
      check('redirect', JSON.stringify(result.payload) === JSON.stringify({redirect:path}));
      const navigation = await navigationPromise;
      check('navigation', navigation?.status() === 200 && navigation.url() === origin + path && page.url() === origin + path);
    } finally {
      clearTimeout(timer);
      await page.unroute(destination, captureRoute);
    }
    const flash = page.getByText('Alergia alimentaria registrada y sincronizada con comedor.', { exact:true });
    try {
      await flash.waitFor({state:'visible', timeout:5000});
      check('flash', await flash.isVisible());
    } catch (error) {
      console.log(JSON.stringify({statusCount:(await page.getByRole('status').count()) > 0, expectedTextPresent:(await flash.count()) > 0, readyState:await page.evaluate(() => document.readyState === 'complete')}));
      throw error;
    }
    const row = page.locator('li').filter({ hasText:'Alergeno sintetico S8' });
    check('visible_row', await row.count() === 1 && await row.isVisible() && (await row.innerText()).includes('Dieta sintetica S8') && (await row.innerText()).includes('Leve'));
    const reload = await page.reload();
    check('reload_row', reload?.status() === 200 && await row.count() === 1 && await row.isVisible() && (await row.innerText()).includes('Dieta sintetica S8') && (await row.innerText()).includes('Leve'));
    const before = await checkpoint(11);
    const invalid = await page.evaluate(async ({csrf, id, ficha}) => {
      const body = new URLSearchParams({csrf, id_infante:id, id_ficha:ficha, component_type:'alergia', alergeno_prohibido:'Alergeno sintetico S8', dieta_sustituta:'Dieta sintetica S8', nivel_gravedad:'__invalid__'});
      const response = await fetch('/infantes/medica/componente', {method:'POST', redirect:'manual', body});
      return {status:response.status, body:await response.text(), redirected:response.redirected};
    }, {csrf, id, ficha:clinicalFichaId});
    const after = await checkpoint(12);
    check('invalid_exact', invalid.status === 409 && !invalid.redirected && invalid.body === 'Nivel de gravedad de alergia inválido.');
    check('rejection_preserves_rows_audits_counters', before === after);
    const dossier = await page.goto(origin + `/infantes/legajo?id=${id}`);
    const projected = page.locator('li').filter({hasText:'Alergeno sintetico S8'});
    check('dossier_projection', dossier?.status() === 200 && await projected.count() === 1 && await projected.isVisible() && (await projected.innerText()).includes('Dieta sintetica S8') && (await projected.innerText()).includes('Leve') && (await projected.innerText()).includes('Activa'));
  } catch (error) { checks.push({ name:'journey_error', ok:false, errorClass:errorClass(error), message:diagnosticError(error) }); }
  return {mode:'allergy-ui-journey', checks};
}
async function kitchenAfterAllergyJourney(page) {
  const checks = [], date = process.env.SGIEL_AUDIT_SERVER_DATE;
  let alertDiagnostic;
  const check = (name, ok) => { checks.push({name, ok:!!ok}); assert(ok, name); };
  try {
    const before = await checkpoint(13);
    const response = await page.goto(origin + `/comedor?fecha=${encodeURIComponent(date)}&turno=Manana`);
    const after = await checkpoint(14);
    check('get_read_only', response?.status() === 200 && before === after);
    const filter = page.locator('form[method=get][action="/comedor"]');
    check('date_shift', await filter.locator('[name=fecha]').inputValue() === date && await filter.locator('[name=turno]').inputValue() === 'Manana');
    const metrics = page.locator('.k-metrics .k-num');
    check('preview_counts', await metrics.count() === 3 && await metrics.nth(0).isVisible() && await metrics.nth(1).isVisible() && await metrics.nth(2).isVisible() && (await metrics.allTextContents()).map(s => s.trim()).join(',') === '1,0,1');
    const alert = page.locator('.k-diet-alert');
    const oneAlert = await alert.count() === 1;
    const fieldDiagnostic = async (selector, expected, exact = false) => {
      const field = alert.locator(selector);
      const present = oneAlert && await field.count() === 1;
      const visible = present && await field.isVisible();
      const text = visible ? (await field.innerText()).trim() : '';
      return {present, visible, matches: visible && (exact ? text === expected : text.includes(expected))};
    };
    alertDiagnostic = {
      present: oneAlert, visible: oneAlert && await alert.isVisible(),
      infant: await fieldDiagnostic('.k-diet-person strong', 'Activo, Fixture', true),
      room: await fieldDiagnostic('.k-diet-person', 'Sala Sintetica'),
      allergen: await fieldDiagnostic('.k-diet-restriction', 'Alergeno sintetico S8'),
      diet: await fieldDiagnostic('.k-diet-substitute', 'Dieta sintetica S8'),
      severity: await fieldDiagnostic('.k-diet-severity', 'Leve'),
    };
    check('visible_diet_alert', await alert.count() === 1 && await alert.isVisible() && (await alert.locator('.k-diet-person strong').innerText()).trim() === 'Activo, Fixture' && (await alert.locator('.k-diet-person').innerText()).includes('Sala Sintetica') && (await alert.locator('.k-diet-restriction').innerText()).trim() === 'Alergeno sintetico S8' && (await alert.locator('.k-diet-substitute').innerText()).includes('Dieta sintetica S8') && (await alert.locator('.k-diet-severity').innerText()).includes('Leve'));
    const row = page.locator('table tbody tr').filter({hasText:'Mañana'}).filter({hasText:date.split('-').reverse().join('/')});
    check('stored_order_history_unchanged', await row.count() === 1 && await row.isVisible() && (await row.locator('td').allTextContents()).slice(2, 5).map(s => s.trim()).join(',') === '1,1,0');
  } catch (error) { checks.push({name:'journey_error', ok:false, errorClass:errorClass(error), message:diagnosticError(error)}); }
  return {mode:'kitchen-after-allergy-read-only', checks, alertDiagnostic};
}
async function availabilitySaveJourney(page) {
  const checks = [], check = (name, ok) => { checks.push({ name, ok: !!ok }); assert(ok, name); };
  try {
    check('get', (await page.goto(origin + '/disponibilidad'))?.status() === 200);
    const form = page.locator('main form[action$="/disponibilidad"]');
    const boxes = form.locator('input[name="slots[]"]');
    check('baseline_empty', await boxes.count() === 10 && await boxes.evaluateAll(es => es.every(e => !e.checked)));
    const csrf = await form.locator('[name=csrf]').inputValue();
    check('csrf_snapshot', !!csrf && !!(await form.locator('[name=snapshot]').inputValue()));
    for (const slot of availabilitySlots) await form.locator(`input[name="slots[]"][value="${slot}"]`).check();
    const [post] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/disponibilidad'), form.locator('button[type=submit]').click()]);
    if (post.status() !== 302 && post.status() !== 303) {
      const body = await post.text();
      console.log(JSON.stringify({ mode: 'availability-save-diagnostics', status: post.status(), invalid: body.includes('Disponibilidad inválida. Revisá los días y turnos.'), stale: body.includes('La disponibilidad o sus asignaciones cambiaron. Recargá la página.'), assignmentConflict: body.includes('No es posible modificar la disponibilidad a menos de') }));
    }
    check('save_redirect', post.status() === 302 || post.status() === 303);
    await page.waitForURL(u => u.pathname === '/disponibilidad');
    check('reload', (await page.reload())?.status() === 200);
    const state = await boxes.evaluateAll(es => es.map(e => [e.value, e.checked]));
    check('ten_exact_selected', state.length === 10 && new Set(state.map(([v]) => v)).size === 10 && state.every(([v, checked]) => checked === availabilitySlots.includes(v)) && availabilitySlots.every(v => state.some(([value]) => value === v)));
    const snapshot = await form.locator('[name=snapshot]').inputValue();
    const before = await checkpoint(5);
    const rejected = await page.evaluate(async ({ csrf, snapshot, slots }) => {
      const body = new URLSearchParams({ csrf, snapshot }); slots.forEach(s => body.append('slots[]', s));
      const r = await fetch('/disponibilidad', { method: 'POST', redirect: 'manual', body });
      const html = await r.text();
      return { status: r.status, redirected: r.redirected, alert: new DOMParser().parseFromString(html, 'text/html').querySelector('[role=alert]')?.textContent.trim() };
    }, { csrf, snapshot, slots: [availabilitySlots[0], availabilitySlots[0]] });
    const after = await checkpoint(6);
    check('duplicate_rejected', rejected.status === 422 && !rejected.redirected && rejected.alert === 'Disponibilidad inválida. Revisá los días y turnos.');
    check('rejection_state_and_counters_unchanged', before === after);
  } catch (error) { checks.push({ name: 'journey_error', ok: false, errorClass: errorClass(error), message: diagnosticError(error) }); }
  return { mode: 'availability-save-journey', checks };
}
async function roomCreationJourney(page) {
  const checks = [], check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  try {
    check('get', (await page.goto(origin + '/salas/alta'))?.status() === 200);
    check('new_room_absent', await page.getByText('Sala S8 Sintetica', { exact: true }).count() === 0);
    await page.locator('#btn-open-space-create').click();
    const form = page.locator('#modal-space-create-form');
    const csrf = await form.locator('[name=csrf]').inputValue();
    check('csrf', !!csrf);
    await form.locator('[name=nombre]').fill('Sala S8 Sintetica');
    await form.locator('[name=tipo]').selectOption('Salita Maternal');
    await form.locator('[name=turno]').selectOption('Manana');
    await form.locator('[name=cupo]').fill('3');
    await form.locator('[name=ratio]').fill('2');
    check('native_valid', await form.evaluate(el => el.checkValidity()));
    const [post] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/salas/alta'), page.locator('button[form=modal-space-create-form]').click()]);
    await page.waitForURL(u => u.pathname === '/salas/alta');
    check('redirect', post.status() === 303 && new URL(post.headers().location, origin).pathname === '/salas/alta');
    check('flash', (await page.locator('.spaces-flash[role=status]').innerText()).trim() === 'Espacio formativo registrado correctamente.');
    check('reload', (await page.reload())?.status() === 200);
    check('room_visible', await page.getByText('Sala S8 Sintetica', { exact: true }).count() === 1 && await page.getByText('Sala S8 Sintetica', { exact: true }).isVisible());
    const before = await checkpoint(7);
    const rejected = await page.evaluate(async csrf => {
      const body = new URLSearchParams({ csrf, accion:'crear', nombre:'Sala S8 Sintetica', tipo:'Salita Maternal', turno:'Manana', cupo:'0', ratio:'2', descripcion:'' });
      const response = await fetch('/salas/alta', { method:'POST', redirect:'manual', body });
      return { status:response.status, body:await response.text(), redirected:response.redirected };
    }, csrf);
    const after = await checkpoint(8);
    check('capacity_zero_rejected', rejected.status === 422 && !rejected.redirected && rejected.body === 'Datos inválidos. Revisá los campos.');
    check('rejection_rows_audits_all_counters_unchanged', before === after);
  } catch (error) { checks.push({ name:'journey_error', ok:false, errorClass:errorClass(error), message:diagnosticError(error) }); }
  return { mode:'room-creation-journey', checks };
}
async function roomEditJourney(page) {
  const checks = [], check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  try {
    check('get', (await page.goto(origin + '/salas'))?.status() === 200);
    const row = page.locator('.space-row').filter({ has: page.getByText('Sala Sintetica', { exact:true }) });
    check('fixture_row', await row.count() === 1);
    const payload = JSON.parse(await row.locator('.btn-space-edit').getAttribute('data-space'));
    check('fixture_occupancy_capacity_ratio', String(payload.id) === fixtureIds.SPACE && payload.ocupados === 2 && payload.cupo === 10 && payload.ratio === 10 && payload.activo === '1');
    await row.locator('.btn-space-edit').click();
    const form = page.locator('#modal-space-edit-form');
    check('form_identity', await form.locator('[name=id]').inputValue() === fixtureIds.SPACE && await form.locator('[name=accion]').inputValue() === 'editar');
    const action = new URL(await form.getAttribute('action'), origin);
    check('actual_action', action.origin === origin && action.pathname === '/salas' && !action.search);
    const csrf = await form.locator('[name=csrf]').inputValue();
    check('csrf', !!csrf);
    await form.locator('[name=ratio]').fill('9');
    roomEditFields = await form.evaluate(el => Object.fromEntries(new FormData(el)));
    check('native_valid', await form.evaluate(el => el.checkValidity()));
    const initialDescription = await form.locator('[name=descripcion]').inputValue();
    check('description_initial_empty', initialDescription === '');
    console.log(JSON.stringify({ mode:'room-edit-description-before-post', description_initial_empty:initialDescription === '', source_description_empty:payload.descripcion == null || payload.descripcion === '', description_matches_default_profile:typeof payload.perfil === 'string' && payload.perfil !== '' && initialDescription === payload.perfil, description_was_changed_by_driver:false }));
    const [post] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && r.url() === action.href), page.locator('#modal-space-save-btn').click()]);
    const postedDescription = new URLSearchParams(post.request().postData() || '').get('descripcion');
    check('description_post_empty', postedDescription === '');
    console.log(JSON.stringify({ mode:'room-edit-description-post', description_type:typeof postedDescription, description_nonempty:typeof postedDescription === 'string' && postedDescription !== '', description_matches_initial:postedDescription === initialDescription, description_matches_default_profile:typeof payload.perfil === 'string' && payload.perfil !== '' && postedDescription === payload.perfil }));
    await page.waitForURL(u => u.pathname === '/salas/alta');
    check('redirect', post.status() === 303 && new URL(post.headers().location, origin).pathname === '/salas/alta');
    check('flash', (await page.locator('.spaces-flash[role=status]').innerText()).trim() === 'Cambios guardados en "Sala Sintetica".');
    check('reload', (await page.reload())?.status() === 200);
    const updatedRow = page.locator('.space-row').filter({ has: page.getByText('Sala Sintetica', { exact:true }) });
    check('ratio_persisted', JSON.parse(await updatedRow.locator('.btn-space-edit').getAttribute('data-space')).ratio === 9);
    await updatedRow.locator('.btn-space-edit').click();
    const updated = page.locator('#modal-space-edit-form');
    check('ratio_in_form', await updated.locator('[name=ratio]').inputValue() === '9');
    const rejectedFields = await updated.evaluate(el => { const data = new URLSearchParams(new FormData(el)); data.set('cupo', '1'); return data.toString(); });
    check('same_csrf_and_id', new URLSearchParams(rejectedFields).get('csrf') === csrf && new URLSearchParams(rejectedFields).get('id') === fixtureIds.SPACE);
    check('positive_capacity_native_min', await updated.locator('[name=cupo]').getAttribute('min') === '2' && 1 > 0);
    const before = await checkpoint(9);
    const rejected = await page.evaluate(async ({ action, body }) => { const response = await fetch(action, { method:'POST', redirect:'manual', body:new URLSearchParams(body) }); return { status:response.status, body:await response.text(), redirected:response.redirected }; }, { action:action.href, body:rejectedFields });
    const after = await checkpoint(10);
    check('capacity_below_occupied_rejected', rejected.status === 422 && !rejected.redirected && rejected.body === 'El cupo máximo no puede ser menor que las matrículas vigentes.');
    check('rejection_rows_audits_all_counters_unchanged', before === after);
  } catch (error) { checks.push({ name:'journey_error', ok:false, errorClass:errorClass(error), message:diagnosticError(error) }); }
  return { mode:'room-edit-journey', checks };
}
async function roomDescriptionJourney(page) {
  const checks = [], check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  const marker = 'Descripcion sintetica S8 conservada';
  let capability = false;
  try {
    check('get', (await page.goto(origin + '/salas'))?.status() === 200);
    const row = page.locator('.space-row').filter({ has:page.getByText('Sala S8 Sintetica', { exact:true }) });
    check('new_room_unique', await row.count() === 1);
    const id = String(JSON.parse(await row.locator('.btn-space-edit').getAttribute('data-space')).id);
    check('new_room_id_safe', /^[1-9][0-9]*$/.test(id) && id !== fixtureIds.SPACE);
    await row.locator('.btn-space-edit').click();
    const form = page.locator('#modal-space-edit-form'), input = form.locator('[name=descripcion]');
    check('identity', await form.locator('[name=id]').inputValue() === id && await form.locator('[name=accion]').inputValue() === 'editar');
    const action = new URL(await form.getAttribute('action'), origin);
    check('action', action.origin === origin && action.pathname === '/salas' && !action.search);
    capability = await input.count() === 1 && await input.isEditable();
    checks.push({ name:'description_editable_capability', available:capability });
    if (!capability) return { mode:'room-description-journey', checks, capability };
    await input.fill(marker);
    descriptionEditFields = await form.evaluate(el => Object.fromEntries(new FormData(el)));
    check('submission_identity', !!descriptionEditFields.csrf && descriptionEditFields.id === id && descriptionEditFields.accion === 'editar' && descriptionEditFields.descripcion === marker);
    check('native_valid', await form.evaluate(el => el.checkValidity()));
    const [post] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && r.url() === action.href), page.locator('#modal-space-save-btn').click()]);
    descriptionEditFields = null;
    await page.waitForURL(u => u.pathname === '/salas/alta');
    check('redirect', post.status() === 303 && new URL(post.headers().location, origin).pathname === '/salas/alta');
    check('flash', (await page.locator('.spaces-flash[role=status]').innerText()).trim() === 'Cambios guardados en "Sala S8 Sintetica".');
    check('reload', (await page.reload())?.status() === 200);
    const updated = page.locator('.space-row').filter({ has:page.getByText('Sala S8 Sintetica', { exact:true }) });
    check('same_room', await updated.count() === 1 && String(JSON.parse(await updated.locator('.btn-space-edit').getAttribute('data-space')).id) === id);
    await updated.locator('.btn-space-edit').click();
    check('description_persisted', await page.locator('#modal-space-edit-form [name=descripcion]').inputValue() === marker);
  } catch (error) { checks.push({ name:'journey_error', ok:false, errorClass:errorClass(error), message:diagnosticError(error) }); }
  finally { descriptionEditFields = null; }
  return { mode:'room-description-journey', checks, capability };
}
async function matriculationJourney(page) {
  const checks = [], id = fixtureIds.ASPIRANT_INFANT, space = fixtureIds.SPACE;
  const check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  try {
    const date = process.env.SGIEL_AUDIT_SERVER_DATE || '', year = date.slice(0, 4);
    check('fixture_year', /^\d{4}-\d{2}-\d{2}$/.test(date) && +year >= 2020 && +year <= 2035);
    const initial = await page.goto(origin + `/infantes/matricular?id_infante=${id}`);
    const form = page.locator('form[action="/infantes/matricular"]');
    check('form_identity', initial?.status() === 200 && await form.count() === 1 && await form.locator('[name=id_infante]').inputValue() === id);
    const csrf = await form.locator('[name=csrf]').inputValue();
    check('csrf_present', !!csrf);
    await form.locator('[name=ciclo_lectivo]').fill(year);
    const option = form.locator('[name=id_espacio] option').filter({ hasText: 'Sala Sintetica' });
    check('fixture_turno', await option.count() === 1 && await option.getAttribute('value') === space && (await option.innerText()).includes('Mañana'));
    await form.locator('[name=id_espacio]').selectOption(space);
    check('native_valid', await form.evaluate(el => el.checkValidity()));
    const [post] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/infantes/matricular'), form.locator('button[type=submit]').click()]);
    const destination = new URL(post.headers().location || '/', origin);
    check('success_redirect', post.status() === 303 && destination.pathname === '/infantes/legajo' && destination.searchParams.get('id') === id);
    await page.waitForURL(u => u.pathname === '/infantes/legajo' && u.searchParams.get('id') === id);
    check('success_feedback', await page.getByRole('status').filter({ hasText: '¡Matriculación confirmada exitosamente!' }).isVisible());
    const dossierText = await page.locator('main').innerText();
    const dossierParts = { active: dossierText.includes('Activo'), current: dossierText.includes('Vigente'), date: await page.locator(`span[data-iso="${date}"]`).count() > 0 };
    console.log(JSON.stringify({ mode: 'matriculation-dossier-diagnostics', ...dossierParts }));
    check('dossier_status_date', Object.values(dossierParts).every(Boolean));
    const before = await checkpoint(3);
    const response = await page.evaluate(async ({ csrf, id, space, year }) => {
      const r = await fetch('/infantes/matricular', { method: 'POST', redirect: 'manual', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ csrf, id_infante: id, id_espacio: space, ciclo_lectivo: year }) });
      return { status: r.status, body: await r.text(), redirected: r.redirected, location: r.headers.get('location') };
    }, { csrf, id, space, year });
    const after = await checkpoint(4);
    check('duplicate_409_exact_no_redirect', response.status === 409 && response.body === `El infante ya posee una matrícula activa vigente para el ciclo lectivo ${year}.` && !response.redirected && response.location === null);
    check('duplicate_rows_audits_all_counters_unchanged', before === after);
  } catch (error) { checks.push({ name: 'journey_error', ok: false, errorClass: errorClass(error), message: diagnosticError(error) }); }
  return { mode: 'matriculation-ui-journey', checks };
}
async function attendanceJourney(page, clinicalPassed) {
  const checks = [], date = process.env.SGIEL_AUDIT_SERVER_DATE;
  const check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  try {
    check('clinical_checkpoints_completed', clinicalPassed);
    const initial = await page.goto(origin + '/asistencia');
    check('attendance_get', initial?.status() === 200);
    const shift = page.locator('#attendance-shift');
    if (await shift.inputValue() !== 'Manana') {
      await Promise.all([page.waitForURL(u => u.pathname === '/asistencia' && u.searchParams.get('turno') === 'Manana'), shift.selectOption('Manana')]);
    }
    const space = page.locator('#attendance-space');
    check('fixture_room_option', await space.locator(`option[value="${fixtureIds.SPACE}"]`).count() === 1);
    await Promise.all([page.waitForURL(u => u.pathname === '/asistencia' && u.searchParams.get('id_espacio') === fixtureIds.SPACE), space.selectOption(fixtureIds.SPACE)]);
    const form = page.locator('form[action="/asistencia/guardar"]');
    check('fixture_custody_csrf', await form.count() === 1 && await form.locator('[name=id_asignacion]').inputValue() === fixtureIds.ASSIGNMENT && !!await form.locator('[name=csrf]').inputValue());
    const radio = form.locator(`input[name="asistencia[${fixtureIds.ENROLLMENT}]"][value="Presente"]`);
    check('fixture_roster_identity', await radio.count() === 1 && (await radio.locator('xpath=ancestor::tr').innerText()).includes('70000002') && (await radio.locator('xpath=ancestor::tr').innerText()).includes('Fixture'));
    await radio.check();
    const [post] = await Promise.all([page.waitForResponse(r => r.request().method() === 'POST' && new URL(r.url()).pathname === '/asistencia/guardar'), form.locator('button[type=submit]').click()]);
    check('attendance_redirect', [302, 303].includes(post.status()) && new URL(post.headers().location, origin).pathname === '/asistencia');
    await page.waitForURL(u => u.pathname === '/asistencia');
    const success = page.locator('p.alert.alert-success');
    check('success_summary', await success.isVisible() && (await success.innerText()).trim() === '¡Asistencia guardada exitosamente! Se notificó a cocina: 1 presentes (1 menús comunes, 0 menús especiales).');
    const link = page.locator('a.btn[href="/comedor"]').filter({ hasText: 'Tablero de Comedor' });
    const [kitchen] = await Promise.all([page.waitForResponse(r => r.request().method() === 'GET' && new URL(r.url()).pathname === '/comedor'), link.click()]);
    check('kitchen_navigation', kitchen.status() === 200);
    const filter = page.locator('form[method=get][action="/comedor"]');
    await filter.locator('[name=fecha]').fill(date);
    await filter.locator('[name=turno]').selectOption('Manana');
    const [filtered] = await Promise.all([page.waitForResponse(r => r.request().method() === 'GET' && new URL(r.url()).pathname === '/comedor'), filter.locator('button[type=submit]').click()]);
    check('kitchen_date_shift', filtered.status() === 200 && await filter.locator('[name=fecha]').inputValue() === date && await filter.locator('[name=turno]').inputValue() === 'Manana');
    const numbers = await page.locator('.k-metrics .k-num').allTextContents();
    check('kitchen_counts', numbers.map(s => s.trim()).join(',') === '1,1,0');
    const row = page.locator('table tbody tr').filter({ hasText: 'Mañana' }).filter({ hasText: date.split('-').reverse().join('/') });
    check('kitchen_order_history', await row.count() === 1 && (await row.locator('td').allTextContents()).slice(2, 5).map(s => s.trim()).join(',') === '1,1,0');
  } catch (error) { checks.push({ name: 'journey_error', ok: false, errorClass: errorClass(error), message: diagnosticError(error) }); }
  return { mode: 'attendance-ui-journey', checks };
}
async function auxiliaryClinical(page) {
  const checks = [], id = fixtureIds.ACTIVE_INFANT;
  for (const [name, route, expected] of [['preventive', `/salud-preventiva?id=${id}`, 200], ['clinical_projection', `/infantes/medica?id=${id}`, 200], ['personnel_denied', '/personal', 403]]) {
    try {
      const response = await page.goto(origin + route, { timeout: 3000 });
      const status = response?.status() || 0;
      const text = await page.locator('main').innerText();
      const privateAbsent = name === 'personnel_denied' || !['Vacuna Sintetica', 'Dosis Sintetica', 'Lote Sintetico', 'Centro Sintetico', 'Seguimiento Sintetico'].some(value => text.includes(value));
      checks.push({ name, status, expectedStatus: expected, ok: status === expected && privateAbsent && (name === 'personnel_denied' || text.includes('Fixture')) });
    } catch { checks.push({ name, ok: false, error: 'navigation_failed' }); }
  }
  return { mode: 'populated-auxiliary-guards', checks };
}
async function availabilityMobileJourney(page) {
  const checks = [], controls = [];
  let initial = null;
  const check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  try {
    await page.setViewportSize({ width: 390, height: 844 });
    const response = await page.goto(origin + '/disponibilidad');
    check('availability_get', response?.status() === 200);
    await page.evaluate(async () => {
      await document.fonts.ready;
      await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
    });
    const selector = 'main form[action$="/disponibilidad"] table input[type=checkbox][name="slots[]"]';
    initial = await page.evaluate(selector => {
      const rect = el => { const r = el.getBoundingClientRect(); return { left: r.left, right: r.right, top: r.top, bottom: r.bottom, width: r.width, height: r.height }; };
      const all = [...document.querySelectorAll('main a, main button, main input:not([type=hidden]), main select, main textarea')];
      const visible = all.filter(el => { const r = el.getBoundingClientRect(), s = getComputedStyle(el); return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none'; });
      const outside = visible.filter(el => { const r = el.getBoundingClientRect(); return r.left < 0 || r.right > innerWidth; });
      const weekly = [...document.querySelectorAll(selector)];
      return { viewportWidth: innerWidth, documentWidth: document.documentElement.scrollWidth, visibleCount: visible.length, outsideCount: outside.length, outsideRects: outside.map(rect), weeklyCount: weekly.length, weeklyOutsideCount: weekly.filter(el => { const r = el.getBoundingClientRect(); return r.left < 0 || r.right > innerWidth; }).length };
    }, selector);
    check('document_no_horizontal_overflow', initial.documentWidth <= initial.viewportWidth);
    const targets = page.locator(selector);
    check('weekly_controls_present', initial.weeklyCount > 0);
    for (let index = 0; index < initial.weeklyCount; index++) {
      const target = targets.nth(index);
      // Restore horizontal position before each focus; no click or checkbox mutation.
      const before = await target.evaluate(el => {
        for (let p = el.parentElement; p; p = p.parentElement) if (p.scrollWidth > p.clientWidth) p.scrollLeft = 0;
        const r = el.getBoundingClientRect();
        return { left: r.left, right: r.right, top: r.top, bottom: r.bottom, outsideHorizontal: r.left < 0 || r.right > innerWidth };
      });
      await target.focus();
      const afterFocus = await target.evaluate(el => {
        const r = el.getBoundingClientRect();
        return { left: r.left, right: r.right, top: r.top, bottom: r.bottom, width: r.width, height: r.height };
      });
      await target.evaluate(async el => {
        el.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'instant' });
        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      });
      const detail = await target.evaluate(el => {
        const rect = node => { const r = node.getBoundingClientRect(); return { left: r.left, right: r.right, top: r.top, bottom: r.bottom, width: r.width, height: r.height }; };
        const r = rect(el), ancestors = [];
        for (let p = el.parentElement; p; p = p.parentElement) {
          const s = getComputedStyle(p), bounds = p.getBoundingClientRect();
          const clip = { left: bounds.left + p.clientLeft, top: bounds.top + p.clientTop, right: bounds.left + p.clientLeft + p.clientWidth, bottom: bounds.top + p.clientTop + p.clientHeight };
          const clipsX = ['auto', 'scroll', 'hidden', 'clip'].includes(s.overflowX), clipsY = ['auto', 'scroll', 'hidden', 'clip'].includes(s.overflowY);
          if (clipsX || clipsY) ancestors.push({ tag: p.tagName.toLowerCase(), overflowX: s.overflowX, overflowY: s.overflowY, scrollLeft: p.scrollLeft, scrollTop: p.scrollTop, bounds: clip, clipped: (clipsX && (r.left < clip.left || r.right > clip.right)) || (clipsY && (r.top < clip.top || r.bottom > clip.bottom)) });
        }
        const style = getComputedStyle(el);
        const focusStyle = { outlineStyle: style.outlineStyle, outlineWidth: style.outlineWidth, outlineColor: style.outlineColor, boxShadow: style.boxShadow };
        const visibleFocusStyle = (style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) > 0 && style.outlineColor !== 'transparent' && style.outlineColor !== 'rgba(0, 0, 0, 0)') || style.boxShadow !== 'none';
        return { label: el.labels ? [...el.labels].map(label => label.innerText.trim()).join(' ') : (el.getAttribute('aria-label') || el.innerText.trim()), role: el.getAttribute('role') || (el.matches('input[type=checkbox]') ? 'checkbox' : el.tagName.toLowerCase()), focused: document.activeElement === el, focusStyle, visibleFocusStyle, afterExplicitScroll: r, viewport: { width: innerWidth, height: innerHeight }, ancestors };
      });
      detail.beforeFocus = before;
      detail.afterFocus = afterFocus;
      detail.scrollNeeded = afterFocus.left < 0 || afterFocus.right > detail.viewport.width || afterFocus.top < 0 || afterFocus.bottom > detail.viewport.height;
      const r = detail.afterExplicitScroll;
      detail.reachable = detail.focused && detail.visibleFocusStyle && r.width > 0 && r.height > 0 && r.left >= 0 && r.right <= detail.viewport.width && r.top >= 0 && r.bottom <= detail.viewport.height && detail.ancestors.every(a => !a.clipped);
      controls.push(detail);
    }
    checks.push({ name: 'all_weekly_controls_reachable', ok: controls.length === 10 && initial.weeklyCount === 10 && controls.length === await targets.count() && controls.every(control => control.reachable) });
  } catch (error) { checks.push({ name: 'journey_error', ok: false, errorClass: errorClass(error), message: diagnosticError(error) }); }
  finally { await page.setViewportSize({ width: 1440, height: 900 }); }
  return { mode: 'availability-mobile-journey', initial, controls, classification: checks.every(check => check.ok) && controls.length === 10 && initial && initial.weeklyCount === 10 ? 'all_controls_reachable' : 'finding', checks };
}
// Read-only personnel probe: no form submission, screenshots, or credential values.
async function personnelReadJourney(page, role) {
  const checks = [], id = fixtureIds.PERSONNEL;
  const check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  try {
    if (role === 'director') {
      check('list_200', (await page.goto(origin + '/personal'))?.status() === 200);
      const link = page.locator(`a.btn-personnel-ficha[href="/personal/ficha?id=${id}"]`);
      check('row_detail_link_visible', await link.count() === 1 && await link.isVisible());
      await link.click();
      const dialog = page.getByRole('dialog');
      check('row_opens_quick_card', await dialog.isVisible());
      check('quick_card_no_full_detail_link', await dialog.locator(`a[href="/personal/ficha?id=${id}"]`).count() === 0);
      check('quick_card_pin_action', await dialog.locator('#ficha-btn-pin').isVisible());
      await dialog.locator('#ficha-btn-pin').click();
      check('pin_modal_metadata', await page.locator('#modal-pin-form[method="post"][action="/personal/pin"]').count() === 1);
      for (const [name, route, selector] of [
        ['detail', '/personal/ficha', 'main'],
        ['deactivate', '/personal/baja', 'form[method="post"][action="/personal/baja"]'],
        ['pin', '/personal/pin', 'form[method="post"][action="/personal/pin"]']
      ]) {
        const response = await page.goto(origin + route + '?id=' + id);
        check(name + '_get_200', response?.status() === 200);
        check(name + '_render', await page.locator(selector).count() > 0);
      }
      check('pin_form_metadata', await page.locator('input[name="pin"][maxlength="4"]').count() === 1 && await page.locator('#nuevo-pin, #codigo-respaldo').count() === 0);
    } else {
      for (const route of ['/personal/ficha', '/personal/baja', '/personal/pin']) {
        const response = await page.goto(origin + route + '?id=' + id);
        const expected = role === 'admin' && route !== '/personal/pin' ? 200 : 403;
        check(route.slice(10) + '_expected_' + expected, response?.status() === expected);
      }
    }
  } catch (error) { checks.push({ name: 'journey_error', ok: false, errorClass: errorClass(error) }); }
  return { mode: 'personnel-read-journey', role, checks };
}
// GET only: never inspect values or submit account forms.
async function accountReadJourney(page, role, anonymous = false) {
  const checks = [], findings = [];
  const check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  const form = async (action, labels, inputs) => {
    const target = page.locator(`form[method="post"][action="${action}"]`);
    check(action + '_form_csrf', await target.count() === 1 && await target.locator('input[type=hidden][name=csrf]').count() === 1);
    for (const [selector, label] of labels) check(action + '_label_' + selector, await target.locator(selector).count() === 1 && (await target.locator(selector).innerText()).trim().includes(label));
    for (const selector of inputs) check(action + '_input_' + selector, await target.locator(selector).count() === 1);
  };
  try {
    if (!anonymous) {
      const change = await page.goto(origin + '/cambiar-contrasena');
      check('change_get_200', change?.status() === 200 && new URL(page.url()).pathname === '/cambiar-contrasena');
      await form('/cambiar-contrasena', [['label[for=actual]', 'Contraseña actual'], ['label[for=nueva]', 'Nueva contraseña'], ['label[for=confirmar]', 'Confirmar nueva contraseña']], ['input[type=password][name=actual][autocomplete=current-password][required]', 'input[type=password][name=nueva][autocomplete=new-password][required]', 'input[type=password][name=confirmar][autocomplete=new-password][required]']);
      const reset = await page.goto(origin + '/personal/restablecer-cuenta?id=' + fixtureIds.PERSONNEL);
      const expected = role === 'director' ? 200 : 403;
      check('reset_expected_' + expected, reset?.status() === expected);
      if (expected === 200) {
        await form('/personal/restablecer-cuenta', [['label:has(input[name=confirmar])', 'Confirmo el restablecimiento']], ['input[type=checkbox][name=confirmar][required]']);
        check('reset_no_generated_password', await page.locator('#temp-web-password').count() === 0);
      } else if ((reset.headers()['content-type'] || '').includes('text/html')) {
        const main = page.locator('main');
        if (!await main.count() || !(await main.first().innerText()).trim()) findings.push({ route: '/personal/restablecer-cuenta', kind: 'bare_denial' });
        checks.push({ name: 'reset_denial_main_inspected', ok: true });
      }
    }
    const recovery = await page.goto(origin + '/recuperar-contrasena');
    check('recovery_get_200', recovery?.status() === 200 && new URL(page.url()).pathname === '/recuperar-contrasena');
    await form('/recuperar-contrasena', [['label[for=dni]', 'DNI']], ['input[name=dni][required][inputmode=numeric][pattern="[0-9]{8}"][minlength="8"][maxlength="8"][autocomplete=off]']);
    check('recovery_no_password_inputs', await page.locator('form[action="/recuperar-contrasena"] input[type=password]').count() === 0);
  } catch (error) { checks.push({ name: 'journey_error', ok: false, errorClass: errorClass(error) }); }
  return { mode: 'account-read-journey', role, checks, findings };
}
// Parse RFC-style semicolon CSV locally; never emit cells or response bodies.
function parsePersonnelCsv(input) {
  const rows = [], row = []; let field = '', quoted = false, closed = false;
  for (let i = 0; i < input.length; i++) {
    const c = input[i];
    if (quoted) {
      if (c === '"' && input[i + 1] === '"') { field += '"'; i++; }
      else if (c === '"') { quoted = false; closed = true; }
      else field += c;
    } else if (c === '"' && !field && !closed) quoted = true;
    else if (c === ';') { row.push(field); field = ''; closed = false; }
    else if (c === '\r' && input[i + 1] === '\n') { row.push(field); rows.push(row.splice(0)); field = ''; closed = false; i++; }
    else { if (closed || c === '"' || c === '\n' || c === '\r') throw new Error('invalid CSV'); field += c; }
  }
  if (quoted || field || row.length || closed) throw new Error('incomplete CSV');
  return rows;
}
// Match the actual layout table, not a projection that could discard extra columns.
function kitchenLayoutCountsMatch(input) {
  const lines = input.normalize('NFKC').split(/\r?\n/u);
  const headers = lines.filter(line => /^[ \t]*Salita[ \t]*\/[ \t]*Taller[ \t]+Turno[ \t]+Presentes[ \t]+Menú[ \t]+Estándar[ \t]+Menús[ \t]+Especiales[ \t]*$/u.test(line));
  const rows = lines.filter(line => /Sala Sintetica/u.test(line));
  return headers.length === 1 && rows.length === 1 && /^[ \t]*Sala Sintetica[ \t]+Mañana[ \t]+1[ \t]+1[ \t]+0[ \t]*$/u.test(rows[0]);
}
function selfCheckKitchenLayoutCounts() {
  const header = 'Salita / Taller    Turno    Presentes    Menú Estándar    Menús Especiales';
  const row = 'Sala Sintetica    Mañana    1    1    0';
  assert(kitchenLayoutCountsMatch(`${header}\n${row}`));
  for (const bad of ['', 'Sala Sintetica Mañana 1 1', 'Sala Sintetica Mañana 1 0 0', 'Sala Sintetica Mañana 1 1 0 2', `${row}\n${row}`]) {
    assert(!kitchenLayoutCountsMatch(`${header}\n${bad}`));
  }
  assert(!kitchenLayoutCountsMatch(`${header} Extra\n${row}`));
}
selfCheckKitchenLayoutCounts();
// Extract only synthetic fixture assertions; neither PDF bytes nor extracted text are logged.
function checkPdfText(check, name, body, expected, observations, layoutDiagnostics = null) {
  const binary = process.env.SGIEL_AUDIT_PDFTOTEXT || '';
  assert(path.isAbsolute(binary) && fs.statSync(binary).isFile(), 'extractor required');
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-pdf-text-'));
  try {
    fs.chmodSync(dir, 0o700);
    const pdf = path.join(dir, 'response.pdf'), output = path.join(dir, 'response.txt');
    fs.writeFileSync(pdf, body, { mode: 0o600, flag: 'wx' });
    const result = spawnSync(binary, ['-enc', 'UTF-8', pdf, output], { timeout: 30000, windowsHide: true });
    check(name + '_extract', result.status === 0 && !result.error && fs.existsSync(output));
    const raw = fs.readFileSync(output, 'utf8');
    const normalized = raw.normalize('NFKC').replace(/\s+/gu, ' ').trim();
    let layoutCountsMatch = false;
    if (layoutDiagnostics) {
      const layoutOutput = path.join(dir, 'layout.txt');
      const layout = spawnSync(binary, ['-layout', '-enc', 'UTF-8', pdf, layoutOutput], { timeout: 30000, windowsHide: true });
      const available = layout.status === 0 && !layout.error && fs.existsSync(layoutOutput);
      const layoutText = available ? fs.readFileSync(layoutOutput, 'utf8') : '';
      const lines = layoutText.normalize('NFKC').split(/\r?\n/u);
      layoutCountsMatch = available && kitchenLayoutCountsMatch(layoutText);
      // Only the known table header and synthetic fixture row; never emit other text.
      const tokens = line => (line.match(/\b(?:Presentes?|Comunes|Especiales)\b|Estándar|Mañana|\b\d+\b/giu) || []).slice(0, 16);
      layoutDiagnostics.push({ name: name + '_layout', available,
        header: lines.filter(line => /Presentes/i.test(line) && /Estándar/i.test(line) && /Especiales/i.test(line)).slice(0, 2).map(tokens),
        fixtureRow: lines.filter(line => /Sala Sintetica/u.test(line)).slice(0, 2).map(tokens),
        layoutCountsMatch,
      });
    }
    for (const [label, pattern] of expected) {
      const ok = pattern === null ? layoutCountsMatch : pattern.test(normalized);
      observations.push({ name: name + '_' + label, ok });
      check(name + '_' + label, ok);
    }
  } finally {
    for (const file of ['response.pdf', 'response.txt', 'layout.txt']) {
      const target = path.join(dir, file);
      if (fs.existsSync(target)) fs.unlinkSync(target);
    }
    fs.rmdirSync(dir);
  }
}
// Shared response checks; no PDF bytes are logged.
function checkPdfResponse(check, name, headers, body, dispositionType = 'attachment') {
  const disposition = headers['content-disposition'] || '';
  check(name + '_mime', /^application\/pdf(?:;|$)/i.test(headers['content-type'] || ''));
  check(name + '_safe_disposition', new RegExp(`^${dispositionType};\\s*filename="[A-Za-z0-9_-]+\\.pdf"$`, 'i').test(disposition));
  check(name + '_signature_eof_size', body.length > 1000 && body.subarray(0, 5).toString('ascii') === '%PDF-' && /%%EOF\s*$/.test(body.subarray(-64).toString('ascii')));
}
// APIRequestContext shares the authenticated browser cookies; only fixed loopback GETs.
async function personnelExportJourney(page, role) {
  const checks = [], findings = [], check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  try {
    if (role !== 'auxiliar') {
      check('filtered_list_200', (await page.goto(origin + '/personal?dni=90000001'))?.status() === 200);
      for (const route of ['/personal/plantilla-pdf', '/personal/exportar-pdf', '/personal/exportar']) {
        const link = page.locator(`a[href^="${route}"]`).first();
        const visible = await link.count() > 0 && await link.isVisible();
        findings.push({ route, visible });
        if (visible) { await link.focus(); check(route + '_keyboard_focus', await link.evaluate(el => document.activeElement === el)); }
      }
    }
    for (const [name, route] of [['template', '/personal/plantilla-pdf'], ['csv', '/personal/exportar?dni=90000001'], ['pdf', '/personal/exportar-pdf?dni=90000001']]) {
      const response = await page.context().request.get(origin + route, { maxRedirects: 0 });
      check(name + '_status', response.status() === (role === 'auxiliar' ? 403 : 200));
      if (role === 'auxiliar') continue;
      const headers = response.headers(), disposition = headers['content-disposition'] || '', body = await response.body();
      if (name === 'csv') {
        check('csv_mime', /^text\/csv(?:;|$)/i.test(headers['content-type'] || ''));
        check('csv_disposition', /^attachment;\s*filename="personal\.csv"$/i.test(disposition));
        check('csv_bom', body.subarray(0, 3).equals(Buffer.from([0xef, 0xbb, 0xbf])));
        const rows = parsePersonnelCsv(body.subarray(3).toString('utf8'));
        const expected = ['ID','DNI','Apellido','Nombre','Función','Teléfono','Sala/turno hoy','Disponibilidad semanal','Estado'];
        const credentialColumnPresent = rows[0].some(value => /password|contrase|credential|credencial|\bpin\b|secret|token/i.test(value));
        findings.push({ route: '/personal/exportar', credentialColumnPresent });
        check('csv_exact_header_no_credentials', JSON.stringify(rows[0]) === JSON.stringify(expected) && !credentialColumnPresent);
        check('csv_fixture_only', rows.length === 2 && rows[1].length === expected.length && rows[1][0] === fixtureIds.PERSONNEL && rows[1][1] === '90000001' && (rows[1][2] + ' ' + rows[1][3]).includes('Fixture'));
      } else {
        checkPdfResponse(check, name, headers, body);
      }
    }
  } catch (error) { checks.push({ name: 'journey_error', ok: false, errorClass: errorClass(error) }); }
  return { mode: 'personnel-export-read-journey', role, checks, findings };
}
// Read only, after attendance writes. Visibility is an observation, not a defect.
async function pdfReadJourney(page, role) {
  const checks = [], findings = [], diagnostics = [], textObservations = [], check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  const date = process.env.SGIEL_AUDIT_SERVER_DATE;
  const routes = [
    ['template', '/infantes/plantilla-pdf', true],
    ['infant', `/infantes/ficha-pdf?id=${fixtureIds.ACTIVE_INFANT}`, true],
    ['kitchen', `/comedor/pdf?fecha=${encodeURIComponent(date)}&turno=Manana`, role === 'director'],
  ];
  for (const [name, route, allowed] of routes) {
    for (const inline of [false, true]) {
      const url = route + (route.includes('?') ? '&' : '?') + (inline ? 'inline=1' : 'inline=0');
      const label = name + (inline ? '_inline' : '_attachment');
      try {
        const response = await page.context().request.get(origin + url, { maxRedirects: 0 });
        const status = response.status(), rawMime = response.headers()['content-type'] || '';
        const mime = /^(application\/pdf|text\/html|text\/plain)(?:\s*;|\s*$)/i.exec(rawMime)?.[1].toLowerCase() || 'other_or_missing';
        const diagnostic = { name: label, status, mime, errorCategory: 'none' };
        if (status !== (allowed ? 200 : 403) && mime !== 'application/pdf') {
          const text = (await response.body()).subarray(0, 8192).toString('utf8');
          const known = new Map([['Acceso denegado.', 'access_denied'], ['Identificador inválido.', 'invalid_identifier'], ['Infante no encontrado.', 'infant_not_found'], ['Parámetros inválidos.', 'invalid_parameters']]);
          diagnostic.errorCategory = known.get(text.trim()) || 'unclassified';
          if (mime === 'text/html') {
            const fatal = /(?:Fatal error|Uncaught)\s*:?\s*(?:Uncaught\s+)?(PDOException|TypeError|ErrorException|ParseError|Error)\b/i.exec(text.replace(/<[^>]*>/g, ''));
            if (fatal) diagnostic.phpFatalClass = fatal[1];
          }
        }
        diagnostics.push(diagnostic);
        check(label + '_status', status === (allowed ? 200 : 403));
        if (allowed) {
          const body = await response.body();
          checkPdfResponse(check, label, response.headers(), body, inline ? 'inline' : 'attachment');
          if (role === 'director' && !inline && name === 'infant') checkPdfText(check, label, body, [
            ['dni', /70000002/], ['infant', /Activo,\s*Fixture/], ['tutor', /Tutor,\s*Fixture/],
            ['school', /Escuela Sintetica/], ['blood_group', /\bAB\b/],
          ], textObservations);
          if (role === 'director' && !inline && name === 'kitchen') {
            const [year, month, day] = date.split('-');
            checkPdfText(check, label, body, [
              ['date', new RegExp(`${day}/${month}/${year}`)],
              ['counts', null],
            ], textObservations, diagnostics);
          }
        }
      } catch (error) { checks.push({ name: label + '_error', ok: false, errorClass: errorClass(error) }); }
    }
  }
  try {
    for (const [route, selector] of [
      ['/infantes', 'a[href="/infantes/plantilla-pdf"]'],
      [`/infantes/legajo?id=${fixtureIds.ACTIVE_INFANT}`, `a[href="/infantes/ficha-pdf?id=${fixtureIds.ACTIVE_INFANT}"]`],
      ...(role === 'director' ? [[`/comedor?fecha=${encodeURIComponent(date)}&turno=Manana`, 'a[href^="/comedor/pdf?"]']] : []),
    ]) {
      const response = await page.goto(origin + route);
      const link = page.locator(selector).first();
      const visible = response?.status() === 200 && await link.count() > 0 && await link.isVisible();
      let focused = false;
      if (visible) { await link.focus(); focused = await link.evaluate(el => document.activeElement === el); }
      findings.push({ route, status: response?.status() || 0, visible, focused });
    }
  } catch (error) { checks.push({ name: 'journey_error', ok: false, errorClass: errorClass(error) }); }
  return { mode: 'pdf-read-journey', role, checks, findings, diagnostics, textObservations, contentVerification: role === 'director' ? 'selected_text_assertions' : 'signature_only', visualVerification: 'pending_no_renderer' };
}
// Read-only report endpoints against the isolated fixture after all ten audit events.
async function reportReadJourney(page, role) {
  const checks = [], textObservations = [], check = (name, ok) => { checks.push({ name, ok }); assert(ok, name); };
  const date = process.env.SGIEL_AUDIT_SERVER_DATE || '';
  const year = /^\d{4}-\d{2}-\d{2}$/.test(date) ? date.slice(0, 4) : '';
  for (const inline of [false, true]) {
    const label = 'audit_' + (inline ? 'inline' : 'attachment');
    try {
      const response = await page.context().request.get(origin + '/auditoria/pdf?inline=' + (inline ? '1' : '0'), { maxRedirects: 0 });
      check(label + '_status', response.status() === (role === 'auxiliar' ? 403 : 200));
      if (role !== 'auxiliar') checkPdfResponse(check, label, response.headers(), await response.body(), inline ? 'inline' : 'attachment');
    } catch (error) { checks.push({ name: label + '_error', ok: false, errorClass: errorClass(error) }); }
  }
  for (const [name, route, allowed] of [
    ['annual', `/memoria-anual/pdf?anio=${year}&id=${fixtureIds.ANNUAL_REPORT}`, role !== 'auxiliar'],
    ['historical', `/memoria-anual/version/pdf?id=${fixtureIds.ANNUAL_HISTORY}`, role === 'director'],
  ]) {
    for (const inline of [false, true]) {
      const label = name + '_' + (inline ? 'inline' : 'attachment');
      try {
        check('server_year_available_' + label, year !== '');
        const response = await page.context().request.get(origin + route + '&inline=' + (inline ? '1' : '0'), { maxRedirects: 0 });
        check(label + '_status', response.status() === (allowed ? 200 : 403));
        if (allowed) {
          const headers = response.headers(), disposition = inline ? 'inline' : 'attachment';
          const body = await response.body();
          checkPdfResponse(check, label, headers, body, disposition);
          check(label + '_filename', headers['content-disposition'] === `${disposition}; filename="memoria_anual_${year}.pdf"`);
          if (role === 'director' && !inline) checkPdfText(check, label, body, [['fixture_marker', /Informe sintetico de prueba/]], textObservations);
        }
      } catch (error) { checks.push({ name: label + '_error', ok: false, errorClass: errorClass(error) }); }
    }
  }
  for (const [name, route, expected, body] of [
    ['annual_missing', '/memoria-anual/pdf?anio=' + (Number(year) - 1), role === 'auxiliar' ? 403 : 404, 'Memoria aprobada no encontrada.'],
    ['historical_missing', '/memoria-anual/version/pdf?id=' + (Number(fixtureIds.ANNUAL_HISTORY) + 1000000), role === 'director' ? 404 : 403, 'Versión histórica no encontrada.'],
  ]) {
    try {
      if (name === 'annual_missing') check('server_year_available', year !== '');
      const response = await page.context().request.get(origin + route, { maxRedirects: 0 });
      check(name + '_status', response.status() === expected);
      if (expected === 404) check(name + '_exact_missing_body', await response.text() === body);
    } catch (error) { checks.push({ name: name + '_error', ok: false, errorClass: errorClass(error) }); }
  }
  return { mode: 'report-read-journey', role, checks, textObservations, contentVerification: role === 'director' ? 'selected_text_assertions' : 'signature_only', visualVerification: 'pending_no_renderer', historicalSuccess: 'pending_parent_audit' };
}
// Router role checks precede controller policy; baja without an id is a 400 after policy.
function expectedStatus(role, route) {
  if (role === 'auxiliar') return !pedagogical.has(route) || ['/infantes/espera', '/infantes/lote', '/infantes/baja'].includes(route) ? 403 : 200;
  if (['/disponibilidad', '/salud-preventiva'].includes(route)) return 403;
  if (role === 'admin' && directorOnly.has(route)) return 403;
  return route === '/infantes/baja' ? 400 : 200;
}
(async () => {
  const browser = await chromium.launch({ headless: true });
  let incomplete = false;
  const pdfPages = [];
  try {
    for (const role of ['admin', 'director', 'auxiliar']) {
      const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, serviceWorkers: 'block' });
      const blocked = { external: 0, methods: 0 };
      await context.route('**/*', async route => {
        const req = route.request(), target = new URL(req.url());
        if (target.origin !== origin) { blocked.external++; return route.abort(); }
        let body = req.postData();
        if (req.method() === 'POST' && target.pathname === '/infantes/medica/componente') {
          body = await decodeClinicalRequest(await req.headerValue('content-type'), req.postDataBuffer());
          if (body === null) { blocked.methods++; return route.abort(); }
        }
        if (!permittedMethod(role, req.method(), target, body)) { blocked.methods++; return route.abort(); }
        return route.continue();
      });
      const page = await context.newPage();
      page.setDefaultTimeout(5000); page.setDefaultNavigationTimeout(5000);
      const events = [], pendingConsoleDiagnostics = [];
      page.on('console', msg => {
        if (msg.type() !== 'error') return;
        const event = { type: 'console', message: consoleMessage(msg.text()) };
        events.push(event);
        let current;
        try { current = new URL(page.url()); } catch { return; }
        if (current.origin !== origin || !['/', '/admin'].includes(current.pathname) || current.search || current.hash) return;
        event.source = consoleSource(msg.location());
        const pending = Promise.all(msg.args().map(arg => arg.evaluate(value => ({ type: value === null ? 'null' : typeof value, text: typeof value === 'string' ? value : null })).catch(() => ({ type: 'unknown', text: null }))))
          .then(values => {
            if (values.every(value => !['object', 'function', 'unknown'].includes(value.type))) event.literal = consoleDiagnosticText(msg.text());
            event.stringArgs = values.filter(value => value.type === 'string').map(value => consoleDiagnosticText(value.text));
          });
        pendingConsoleDiagnostics.push(pending);
      });
      page.on('pageerror', error => events.push({ type: 'pageerror', errorClass: errorClass(error), message: consoleMessage(`${error.name}: ${error.message}`) }));
      page.on('requestfailed', req => { if (new URL(req.url()).origin === origin && assets.has(req.resourceType())) events.push({ type: 'failed_asset', path: assetPath(req.url()), status: null, errorText: req.failure()?.errorText || 'unknown' }); });
      page.on('response', res => { if (res.status() >= 400 && new URL(res.url()).origin === origin && assets.has(res.request().resourceType())) events.push({ type: 'failed_asset', path: assetPath(res.url()), status: res.status() }); });
      const login = await page.goto(origin + '/login');
      assert(login && login.status() === 200 && await page.locator('form input[name="csrf"]').inputValue(), 'login unavailable');
      await page.locator('#username').fill({ admin: 'fixture_login', director: 'fixture_director', auxiliar: 'fixture_auxiliar' }[role]);
      await page.locator('#password').fill(password);
      await Promise.all([page.waitForURL(origin + '/', { timeout: 5000 }), page.locator('form button[type="submit"]').click()]);
      assert(!await page.locator('form input[name="password"]').count(), 'login not established');
      if (role === 'director') console.log(JSON.stringify(await navigationJourney(page)));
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
          await Promise.all(pendingConsoleDiagnostics);
          result.events = events.slice(start);
          const actionableEvents = result.events.filter(event => !(status === 403 && expected === 403 && event.type === 'console' && event.message === 'Failed to load resource: 403'));
          if (actionableEvents.length) add('medium', 'browser_errors');
          results.push(result);
        } catch { await Promise.all(pendingConsoleDiagnostics); incomplete = true; results.push({ route, error: 'navigation_or_inspection_failed', events: events.slice(start) }); findings.push({ route, severity: 'high', kind: 'inspection_failed' }); }
      }
      const accountRead = await accountReadJourney(page, role);
      console.log(JSON.stringify(accountRead));
      if (accountRead.checks.some(check => !check.ok)) incomplete = true;
      if (role === 'admin') {
        const anonymousContext = await browser.newContext({ viewport: { width: 1440, height: 900 }, serviceWorkers: 'block' });
        try {
          await anonymousContext.route('**/*', async route => {
            const req = route.request(), target = new URL(req.url());
            if (target.origin !== origin || req.method() !== 'GET') return route.abort();
            return route.continue();
          });
          const anonymousPage = await anonymousContext.newPage();
          anonymousPage.setDefaultTimeout(5000); anonymousPage.setDefaultNavigationTimeout(5000);
          const publicRead = await accountReadJourney(anonymousPage, 'anonymous', true);
          console.log(JSON.stringify(publicRead));
          if (publicRead.checks.some(check => !check.ok)) incomplete = true;
        } finally { await anonymousContext.close(); }
      }
      const personnelRead = await personnelReadJourney(page, role);
      console.log(JSON.stringify(personnelRead));
      if (personnelRead.checks.some(check => !check.ok)) incomplete = true;
      const exportsRead = await personnelExportJourney(page, role);
      console.log(JSON.stringify(exportsRead));
      if (exportsRead.checks.some(check => !check.ok)) incomplete = true;
      if (role === 'director') {
        console.log(JSON.stringify({ mode: 'tutor-ui-journey', ...await tutorJourney(page) }));
        console.log(JSON.stringify(await boundedPopulatedJourney(context, 'infants')));
        console.log(JSON.stringify(await boundedPopulatedJourney(context, 'personnel')));
        const clinical = await clinicalJourney(page);
        console.log(JSON.stringify(clinical));
        if (clinical.checks.some(check => !check.ok)) incomplete = true;
        const attendance = await attendanceJourney(page, clinical.checks.length > 0 && clinical.checks.every(check => check.ok) && clinical.checks.some(check => check.name === 'rejection_rows_audits_all_counters_unchanged'));
        console.log(JSON.stringify(attendance));
        if (attendance.checks.some(check => !check.ok)) incomplete = true;
        for (const infant of [true, false]) {
          const result = await editJourney(page, infant);
          console.log(JSON.stringify(result));
          if (result.checks.some(check => !check.ok)) incomplete = true;
        }
      }
      if (role === 'auxiliar') {
        const clinical = await auxiliaryClinical(page);
        console.log(JSON.stringify(clinical));
        if (clinical.checks.some(check => !check.ok)) incomplete = true;
        const availability = await availabilityMobileJourney(page);
        console.log(JSON.stringify(availability));
        if (availability.checks.some(check => !check.ok)) incomplete = true;
      }
      const advertisedDenied = role === 'admin' ? ['/salas', '/tutores/alta', '/infantes/espera'].filter(p => navLinks.includes(p)) : [];
      for (const route of advertisedDenied) findings.push({ route, severity: 'medium', kind: 'navigation_advertises_director_only' });
      console.log(JSON.stringify({ mode: 'real-index-browser', role, routeCount: routes.length, navLinks, advertisedDenied, results, blocked, findings, findingsCount: findings.length, severityCounts: { high: findings.filter(f => f.severity === 'high').length, medium: findings.filter(f => f.severity === 'medium').length } }));
      pdfPages.push({ page, role });
    }
    for (const { page, role } of pdfPages) {
      const pdfRead = await pdfReadJourney(page, role);
      console.log(JSON.stringify(pdfRead));
      if (pdfRead.checks.some(check => !check.ok)) incomplete = true;
      const reportRead = await reportReadJourney(page, role);
      console.log(JSON.stringify(reportRead));
      if (reportRead.checks.some(check => !check.ok)) incomplete = true;
    }
    const adminPage = pdfPages.find(entry => entry.role === 'admin').page;
    const matriculation = await matriculationJourney(adminPage);
    console.log(JSON.stringify(matriculation));
    if (matriculation.checks.some(check => !check.ok)) incomplete = true;
    const availabilitySave = await availabilitySaveJourney(pdfPages.find(entry => entry.role === 'auxiliar').page);
    console.log(JSON.stringify(availabilitySave));
    if (availabilitySave.checks.some(check => !check.ok)) incomplete = true;
    const roomCreation = await roomCreationJourney(pdfPages.find(entry => entry.role === 'director').page);
    console.log(JSON.stringify(roomCreation));
    if (roomCreation.checks.some(check => !check.ok)) incomplete = true;
    const roomEdit = await roomEditJourney(pdfPages.find(entry => entry.role === 'director').page);
    console.log(JSON.stringify(roomEdit));
    if (roomEdit.checks.some(check => !check.ok)) incomplete = true;
    const description = await roomDescriptionJourney(pdfPages.find(entry => entry.role === 'director').page);
    console.log(JSON.stringify(description));
    if (description.checks.some(check => check.ok === false)) incomplete = true;
    const allergy = await allergyJourney(pdfPages.find(entry => entry.role === 'director').page);
    console.log(JSON.stringify(allergy));
    if (allergy.checks.some(check => !check.ok)) incomplete = true;
    const kitchenAfterAllergy = await kitchenAfterAllergyJourney(pdfPages.find(entry => entry.role === 'director').page);
    console.log(JSON.stringify(kitchenAfterAllergy));
    if (kitchenAfterAllergy.checks.some(check => !check.ok)) incomplete = true;
    const absence = await absenceJourney(pdfPages.find(entry => entry.role === 'auxiliar').page);
    console.log(JSON.stringify(absence));
    if (absence.checks.some(check => !check.ok)) incomplete = true;
    const absenceReview = await absenceReviewJourney(pdfPages.find(entry => entry.role === 'director').page, pdfPages.find(entry => entry.role === 'auxiliar').page);
    console.log(JSON.stringify(absenceReview));
    if (absenceReview.checks.some(check => !check.ok)) incomplete = true;
    const infantRegistration = await infantRegistrationJourney(adminPage);
    console.log(JSON.stringify(infantRegistration));
    if (infantRegistration.checks.some(check => !check.ok)) incomplete = true;
    for (const clinical of ['vacuna', 'alergia']) {
      const audit = await clinicalModalKeyboardAudit(pdfPages.find(entry => entry.role === 'director').page.context(), clinical);
      console.log(JSON.stringify(audit));
      if (audit.checks.some(check => !check.ok)) incomplete = true;
    }
    for (const {page, role} of pdfPages) {
      const audit = await tutorEditRead(page.context(), role);
      console.log(JSON.stringify(audit));
      if (audit.checks.some(check => !check.ok)) incomplete = true;
    }
    for (const [role, route, openRoom] of [
      ['director', '/', false], ['director', '/infantes', false],
      ['director', '/salas/alta', true], ['auxiliar', '/ausencias', false],
    ]) {
      const sample = await contrastSample(pdfPages.find(entry => entry.role === role).page.context(), route, openRoom);
      console.log(JSON.stringify(sample));
      if (sample.coverage !== 'met' || sample.samples.some(s => s.verdict === 'FAIL')) incomplete = true;
    }
    for (const [role, route, selector, openRoom, clinical] of [
      ['admin', '/infantes/alta', 'form[action="/infantes/alta"]', false],
      ['director', '/salas/alta', '#modal-space-create-form', true],
      ['auxiliar', '/disponibilidad', 'form[action="/disponibilidad"]', false],
      ['auxiliar', '/ausencias', 'form[action="/ausencias"]', false],
      ['director', '/infantes/medica', 'form[action="/infantes/medica/basica"]', false, 'basic'],
      ['director', '/infantes/medica', '#med-modal-form-vacuna', false, 'vacuna'],
      ['director', '/infantes/medica', '#med-modal-form-alergia', false, 'alergia'],
    ]) {
      const audit = await formLabelAudit(pdfPages.find(entry => entry.role === role).page.context(), route, selector, openRoom, clinical);
      console.log(JSON.stringify(audit));
      if (audit.missing) incomplete = true;
    }
  } finally { await browser.close(); }
  if (incomplete) process.exitCode = 1;
})().catch(() => { console.error('AUDIT_DRIVER_FAILED'); process.exitCode = 1; });
