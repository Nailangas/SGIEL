const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const html = execFileSync('php', ['tests/fixtures/modal-focus.php'], { encoding: 'utf8', timeout: 3000 });
let browser, checks = 0, failures = 0;
function check(ok, label) { checks++; if (!ok) failures++; console.log(`${ok ? 'PASS' : 'FAIL'} ${label}`); }
const deadline = setTimeout(() => { console.error('FAIL timeout 25s'); process.exit(1); }, 25000);
(async () => {
  const preserve = process.argv[2] === '--preserve-only';
  if (preserve && (process.argv.length !== 5 || process.argv[3] !== '--baseline' || !path.isAbsolute(process.argv[4]))) throw Error('usage: --preserve-only --baseline <absolute file>');
  if (!preserve && process.argv.length !== 2) throw Error('invalid arguments');
  if (!preserve) check(fs.readFileSync('views/layout/modal.php', 'utf8').includes('tabindex="-1"'), 'dialog tabindex');
  browser = await chromium.launch({ executablePath: path.resolve('storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe'), headless: true, timeout: 5000 });
  console.log(`Chromium ${browser.version()}`);
  if (preserve) {
    const scripts = ['views/kiosk/terminal.php', 'views/insurance/index.php'].map(file => {
      const matches = [...fs.readFileSync(file, 'utf8').matchAll(/<script>\s*([\s\S]*?)<\/script>/g)];
      if (matches.length !== 1 || matches[0][1].includes('<?')) throw Error(`unexpected consumer script ${file}`);
      return matches[0][1];
    });
    const run = async script => {
      const p = await browser.newPage(); p.setDefaultTimeout(2000);
      const fixture = html.replace('</body>', '<form id="terminal-enable-form"><button>Terminal</button></form><button class="btn-policy-versions">Historial</button><script>' + scripts.join('\n') + '</script></body>');
      await p.route('**/*', async route => {
        const u = new URL(route.request().url());
        if (u.hostname === 'fixture.invalid' && u.pathname === '/') return route.fulfill({ contentType: 'text/html', body: fixture });
        if (u.hostname === 'fixture.invalid' && u.pathname === '/public/sgiel-ui.js') return route.fulfill({ contentType: 'text/javascript', body: script });
        if (u.hostname === 'fixture.invalid' && u.pathname === '/public/style.css') return route.fulfill({ contentType: 'text/css', body: fs.readFileSync('public/style.css') });
        return route.abort();
      });
      await p.goto('http://fixture.invalid/', { waitUntil: 'load', timeout: 4000 });
      const results = await p.evaluate(() => {
        const backdrop = document.querySelector('#sgiel-global-modal-backdrop'), dialog = document.querySelector('#sgiel-global-modal');
        const snap = () => ({ title: document.querySelector('#sgiel-modal-title').textContent, subtitle: document.querySelector('#sgiel-modal-subtitle').outerHTML, badge: document.querySelector('#sgiel-modal-badge').outerHTML, body: document.querySelector('#sgiel-modal-body').innerHTML, footer: document.querySelector('#sgiel-modal-footer').outerHTML, size: dialog.className, open: backdrop.classList.contains('is-open'), aria: backdrop.getAttribute('aria-hidden') });
        const output = {};
        document.querySelector('#terminal-enable-form').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })); output.terminal = snap();
        document.querySelector('#terminal-confirm').addEventListener('click', e => e.stopImmediatePropagation(), true);
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true })); output.escape = snap().open;
        const history = document.querySelector('.btn-policy-versions');
        history.dataset.policyHistory = JSON.stringify({ numero: 'SYN-1', compania: 'Seguro', desde: '2024', vencimiento: '2025', estado: 'Vigente', renew_url: '/renovar', update_url: '/editar', versions: [{ version: 1, operacion: 'Actualización', antes: { estado_poliza: 'Anterior' }, despues: { estado_poliza: 'Vigente' } }] });
        history.click(); output.history = snap(); backdrop.click(); output.backdrop = snap().open;
        openPdfOptionsModal('PDF', '/archivo.pdf?download=old&inline=old&x=1#page'); output.pdf = snap();
        SGIELModal.close();
        SGIELModal.open({ title: 'API', subtitle: 'Sub', badge: { text: 'Badge', className: 'custom' }, size: 'lg', bodyHtml: '<form method="post"></form><form method="post"><input name="csrf" value="preset"></form><form method="post"><input name="csrf" value=""></form><form method="get"></form>', footerHtml: '<button data-modal-close>Cerrar</button>' });
        output.api = snap(); document.querySelector('#sgiel-modal-body form').click(); output.inside = snap().open;
        document.querySelector('#sgiel-modal-footer button').click(); output.close = snap().open;
        SGIELModal.open({ size: 'invalid' }); output.defaults = snap(); SGIELModal.close();
        return output;
      });
      await p.close(); return results;
    };
    const before = await run(fs.readFileSync(process.argv[4])), after = await run(fs.readFileSync('public/sgiel-ui.js'));
    for (const key of Object.keys(before)) check(JSON.stringify(before[key]) === JSON.stringify(after[key]), `baseline differential ${key}`);
    check(before.terminal.title.includes('HTTPS') && before.history.body.includes('Versión 1') && before.pdf.body.includes('inline=1') && before.pdf.footer.includes('download=1') && before.api.body.includes('synthetic-csrf') && before.api.body.includes('preset') && before.inside && !before.escape && !before.backdrop && !before.close, 'consumer invocation and security assertions');
    return;
  }
  const page = await browser.newPage(); page.setDefaultTimeout(2000);
  await page.route('**/*', async route => {
    const u = new URL(route.request().url());
    if (u.hostname === 'fixture.invalid' && u.pathname === '/') return route.fulfill({ contentType: 'text/html', body: html });
    if (u.hostname === 'fixture.invalid' && u.pathname === '/public/sgiel-ui.js') return route.fulfill({ contentType: 'text/javascript', body: fs.readFileSync('public/sgiel-ui.js') });
    if (u.hostname === 'fixture.invalid' && u.pathname === '/public/style.css') return route.fulfill({ contentType: 'text/css', body: fs.readFileSync('public/style.css') });
    return route.abort();
  });
  await page.goto('http://fixture.invalid/', { waitUntil: 'load', timeout: 4000 });
  const open = () => page.evaluate(() => { document.querySelector('#trigger').focus(); SGIELModal.open({ title: 'Prueba', bodyHtml: '<button id="first">Primero</button><button disabled>Disabled</button><button tabindex="-1">Excluded</button><div style="display:none"><button>Hidden</button></div><button id="last">Último</button>' }); });
  const active = () => page.evaluate(() => document.activeElement.id);
  await open();
  check(await active() === 'sgiel-global-modal' && await page.locator('[role=dialog]').getAttribute('aria-labelledby') === 'sgiel-modal-title', 'initial dialog focus and accessible name');
  await page.keyboard.press('Shift+Tab'); check(await active() === 'last', 'Shift+Tab from initial dialog wraps to last');
  await page.keyboard.press('Tab'); check(await active() === 'sgiel-modal-close-btn', 'Tab from last wraps to first');
  await page.keyboard.press('Shift+Tab'); check(await active() === 'last', 'Shift+Tab from first excludes hidden disabled and negative tabindex');
  await page.evaluate(() => { document.querySelector('#last').remove(); document.querySelector('#first').insertAdjacentHTML('afterend', '<button id="dynamic">Dinámico</button>'); });
  await page.locator('#dynamic').focus(); await page.keyboard.press('Tab'); check(await active() === 'sgiel-modal-close-btn', 'dynamic controls recalculated on keypress');
  await page.keyboard.press('Escape'); check(await active() === 'trigger' && await page.locator('#sgiel-global-modal-backdrop').getAttribute('aria-hidden') === 'true', 'Escape closes and restores trigger');
  await page.keyboard.press('Tab'); check(await active() === 'outside', 'closed modal does not intercept Tab');
  await open(); await page.locator('#sgiel-modal-close-btn').click(); check(await active() === 'trigger', 'close button restores trigger');
  await open(); await page.locator('#sgiel-global-modal-backdrop').click({ position: { x: 1, y: 1 } }); check(await active() === 'trigger', 'backdrop restores trigger');
  await open(); await page.evaluate(() => { document.querySelector('#sgiel-modal-close-btn').disabled = true; document.querySelector('#sgiel-modal-body').innerHTML = ''; document.querySelector('#sgiel-global-modal').focus(); });
  await page.keyboard.press('Tab'); check(await active() === 'sgiel-global-modal', 'zero controls retains dialog focus');
  await page.keyboard.press('Shift+Tab'); check(await active() === 'sgiel-global-modal', 'zero controls retains reverse focus');
  await page.evaluate(() => { document.querySelector('#sgiel-modal-close-btn').disabled = false; SGIELModal.close(); });
  await open(); await page.locator('#last').focus(); await page.keyboard.press('Tab'); check(await active() === 'sgiel-modal-close-btn', 'reopen has no duplicate key binding effects');
  const preserved = await page.evaluate(() => {
    SGIELModal.close(); document.querySelector('#trigger').focus();
    SGIELModal.open({ title: 'Ficha', bodyHtml: '<form method="post"><input name="csrf" value="preset"></form><form method="post"><button>Guardar</button></form>', footerHtml: '<button data-modal-close>Cerrar</button>' });
    const d = document.querySelector('#sgiel-global-modal'); d.querySelector('form').click();
    const dossier = [d.getAttribute('role'), d.getAttribute('aria-modal'), d.querySelector('h2').textContent, ...Array.from(d.querySelectorAll('input[name=csrf]'), x => x.value), document.querySelector('#sgiel-global-modal-backdrop').classList.contains('is-open')];
    SGIELModal.close(); openPdfOptionsModal('PDF', '/test.pdf?inline=old&download=old&x=1#page');
    return { dossier, pdf: [d.querySelector('iframe').getAttribute('src'), ...Array.from(d.querySelectorAll('footer a'), a => a.getAttribute('href'))] };
  });
  check(JSON.stringify(preserved.dossier) === JSON.stringify(['dialog', 'true', 'Ficha', 'preset', 'synthetic-csrf', true]) && preserved.pdf[0].includes('inline=1') && preserved.pdf[2].includes('download=1'), 'dossier CSRF, inside click and PDF URLs preserved');
  await page.close();
})().catch(e => { failures++; console.error('ERROR', e.stack); }).finally(async () => { if (browser) await browser.close(); clearTimeout(deadline); console.log(`RESULT checks=${checks} failures=${failures}`); process.exitCode = failures ? 1 : 0; });
