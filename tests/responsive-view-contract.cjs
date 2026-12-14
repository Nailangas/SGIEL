'use strict';
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');
const root = path.resolve('.');
const executablePath = path.join(root, 'storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe');
let browser, failures = 0, checks = 0;
const check = (ok, label) => { checks++; if (!ok) failures++; console.log(`${ok ? 'PASS' : 'FAIL'} ${label}`); };
const timer = setTimeout(() => { console.error('FAIL deadline 25s'); process.exit(1); }, 25000);
(async () => {
  check(fs.existsSync(executablePath), 'Chromium executable exists');
  if (!fs.existsSync(executablePath)) return;
  const renders = {};
  for (const view of ['settings', 'spaces', 'absences']) for (const state of ['filled', 'empty']) {
    renders[`${view}/${state}`] = execFileSync('php', ['tests/fixtures/responsive-view.php', view, state], { cwd: root, encoding: 'utf8', timeout: 3000 });
  }
  browser = await chromium.launch({ executablePath, headless: true, timeout: 5000 });
  console.log(`Chromium ${browser.version()}; native zoom 200% UNAVAILABLE; sgiel-ui.js blocked; modal and scripted nav interactions unavailable`);
  const page = await browser.newPage({ viewport: { width: 320, height: 900 } });
  page.setDefaultTimeout(1500);
  let html = '', loaded = new Set(), errors = new Set();
  const allowed = new Set(['/public/style.css', '/public/operational-overview.css', '/public/spaces-ui.css', '/public/consultant.css', '/public/consultant.js', '/public/assets/vendor/fontawesome/css/all.min.css', '/public/assets/vendor/tailwind/tailwind.min.js', '/public/theme.js', '/public/assets/img/select-arrow-dark.svg', '/public/assets/img/select-arrow-light.svg']);
  const fonts = new Set(['fa-solid-900.woff2', 'fa-regular-400.woff2', 'fa-brands-400.woff2']);
  await page.route('**/*', async route => {
    const u = new URL(route.request().url());
    if (u.origin === 'http://fixture.invalid' && u.pathname === '/') return route.fulfill({ status: 200, contentType: 'text/html', body: html });
    if (u.origin === 'http://fixture.invalid' && u.pathname === '/public/sgiel-ui.js') { console.log('BLOCK intentional /public/sgiel-ui.js'); return route.abort(); }
    const font = u.pathname.startsWith('/public/assets/vendor/fontawesome/webfonts/') && fonts.has(path.posix.basename(u.pathname));
    if (u.origin === 'http://fixture.invalid' && (allowed.has(u.pathname) || font)) {
      try {
        const body = fs.readFileSync(path.join(root, u.pathname.slice(1)));
        loaded.add(u.pathname);
        const ext = path.extname(u.pathname);
        return route.fulfill({ status: 200, contentType: ext === '.css' ? 'text/css' : ext === '.js' ? 'text/javascript' : ext === '.svg' ? 'image/svg+xml' : 'font/woff2', body });
      } catch (e) { errors.add(`${u.pathname}: ${e.message}`); return route.abort(); }
    }
    errors.add(`blocked ${u.href}`); return route.abort();
  });
  for (const view of ['settings', 'spaces', 'absences']) for (const state of ['filled', 'empty']) for (const width of [320, 768, 1440]) {
    html = renders[`${view}/${state}`]; loaded = new Set(); errors = new Set();
    await page.setViewportSize({ width, height: 900 });
    await page.goto('http://fixture.invalid/', { waitUntil: 'load', timeout: 4000 });
    await page.evaluate(() => document.fonts.ready);
    const geometry = await page.evaluate(() => {
      const fields = [...document.querySelectorAll('main input:not([type=hidden]), main select, main textarea')].filter(e => e.getClientRects().length).map(e => {
        const r = e.getBoundingClientRect(), s = getComputedStyle(e);
        let clipped = false; for (let p = e.parentElement; p; p = p.parentElement) { const ps = getComputedStyle(p), pr = p.getBoundingClientRect(); if (/(hidden|clip)/.test(ps.overflowX) && (r.left < pr.left - 1 || r.right > pr.right + 1)) clipped = true; }
        return { name: e.name, left: Math.round(r.left), right: Math.round(r.right), width: Math.round(r.width), border: `${s.borderLeftWidth}/${s.borderRightWidth}`, clipped };
      });
      const tables = [...document.querySelectorAll('main table')].map(t => { const p = t.parentElement; return { client: p.clientWidth, scroll: p.scrollWidth, tabindex: p.getAttribute('tabindex') }; });
      return { root: document.documentElement.scrollWidth, body: document.body.scrollWidth, viewport: innerWidth, fields, tables };
    });
    console.log(`OBS ${view}/${state}/${width} ${JSON.stringify(geometry)} assets=${JSON.stringify([...loaded])} resourceFailures=${JSON.stringify([...errors])}`);
    check(geometry.root <= width + 1 && geometry.body <= width + 1, `${view}/${state}/${width} root width`);
    for (const f of geometry.fields) check(f.left >= -1 && f.right <= width + 1 && !f.clipped && f.width > 0, `${view}/${state}/${width} field ${f.name} bounds`);
    for (const required of ['/public/style.css', '/public/operational-overview.css', '/public/assets/vendor/fontawesome/css/all.min.css', '/public/assets/vendor/tailwind/tailwind.min.js']) check(loaded.has(required), `${view}/${state}/${width} resource ${required}`);
    check(errors.size === 0, `${view}/${state}/${width} unexpected resource failures`);
    const focus = [];
    for (let i = 0; i < 65; i++) {
      await page.keyboard.press('Tab');
      const f = await page.evaluate(() => { const e = document.activeElement, r = e.getBoundingClientRect(), s = getComputedStyle(e); return { tag: e.tagName, name: e.name || e.id || '', x: Math.round(r.x), right: Math.round(r.right), y: Math.round(r.y), bottom: Math.round(r.bottom), outline: `${s.outlineStyle}/${s.outlineWidth}`, shadow: s.boxShadow, visibility: s.visibility }; });
      if (f.tag === 'BODY') break;
      focus.push(f);
      check(f.x >= -1 && f.right <= width + 1 && f.y >= -1 && f.bottom <= 901 && f.visibility === 'visible', `${view}/${state}/${width} tab ${i + 1} onscreen ${f.name}`);
    }
    console.log(`FOCUS ${view}/${state}/${width} ${JSON.stringify(focus)}`);
  }
})().catch(e => { failures++; console.error('ERROR', e.stack); }).finally(async () => {
  clearTimeout(timer);
  if (browser) await Promise.race([browser.close(), new Promise(resolve => setTimeout(resolve, 5000))]);
  console.log(`RESULT checks=${checks} failures=${failures}`);
  process.exitCode = failures ? 1 : 0;
});
