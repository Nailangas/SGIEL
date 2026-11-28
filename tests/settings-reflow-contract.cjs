'use strict';
const fs = require('node:fs'), os = require('node:os'), path = require('node:path');
const { spawnSync } = require('node:child_process');
const root = fs.realpathSync(path.resolve(__dirname, '..'));
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(root, 'storage/playwright-browsers');
const { chromium } = require('playwright');
let base = root;
for (const part of ['odd', 'scratch', 'verification-artifacts', 'settings-reflow']) {
  base = path.join(base, part);
  if (!fs.existsSync(base)) fs.mkdirSync(base);
  if (fs.lstatSync(base).isSymbolicLink() || fs.realpathSync(base) !== base) throw new Error('Unsafe artifact path');
}
const artifacts = fs.mkdtempSync(path.join(base, 'diagnostic-'));
const temp = fs.mkdtempSync(path.join(fs.realpathSync(os.tmpdir()), 'settings-diagnostic-'));
const env = { ...process.env, TMP: temp, TEMP: temp, TMPDIR: temp };
const manifest = { stages: {}, cases: 0, checks: 0, failures: 0 };
const save = () => fs.writeFileSync(path.join(artifacts, 'manifest.json'), JSON.stringify(manifest, null, 2));
const log = (file, text) => fs.appendFileSync(path.join(artifacts, file), `${text}\n`);
function check(ok, label) { manifest.checks++; if (!ok) manifest.failures++; log(ok ? 'browser.stdout' : 'browser.stderr', `${ok ? 'PASS' : 'FAIL'} ${label}`); }
function stage(name, args) {
  const r = spawnSync('php', args, { cwd: root, env, encoding: 'utf8' });
  fs.writeFileSync(path.join(artifacts, `${name}.stdout`), r.stdout || '');
  fs.writeFileSync(path.join(artifacts, `${name}.stderr`), r.stderr || (r.error ? String(r.error) : ''));
  manifest.stages[name] = r.status; save();
  if (r.error || r.status !== 0) throw new Error(`${name}: ${r.error || r.status}`);
  return r.stdout;
}
const assets = ['public/style.css', 'public/operational-overview.css', 'public/assets/vendor/fontawesome/css/all.min.css',
  'public/assets/vendor/fontawesome/webfonts/fa-solid-900.woff2', 'public/assets/vendor/fontawesome/webfonts/fa-regular-400.woff2',
  'public/assets/vendor/fontawesome/webfonts/fa-brands-400.woff2', 'public/assets/vendor/tailwind/tailwind.min.js',
  'public/assets/img/select-arrow-dark.svg', 'public/assets/img/select-arrow-light.svg'];
(async () => {
  fs.writeFileSync(path.join(artifacts, 'browser.stdout'), ''); fs.writeFileSync(path.join(artifacts, 'browser.stderr'), '');
  stage('lint', ['-l', 'tests/fixtures/responsive-view.php']);
  const renders = {};
  for (const state of ['filled', 'empty']) renders[state] = stage(`render-${state}`, ['tests/fixtures/responsive-view.php', 'settings', state]).replace(/<script\b[^>]*>[\s\S]*?<\/script\s*>/gi, tag => tag.includes('/public/assets/vendor/tailwind/tailwind.min.js') ? tag : '');
  const executablePath = chromium.executablePath();
  if (!executablePath.startsWith(root + path.sep) || !fs.statSync(executablePath).isFile()) throw new Error('Project Chromium unavailable');
  const browser = await chromium.launch({ executablePath, headless: true, env });
  try {
    const context = await browser.newContext({ viewport: { width: 320, height: 900 } });
    let html = '';
    await context.route('**/*', route => {
      const u = new URL(route.request().url()), asset = u.pathname.slice(1);
      if (u.origin === 'http://fixture.invalid' && u.pathname === '/') return route.fulfill({ contentType: 'text/html', body: html });
      if (u.origin === 'http://fixture.invalid' && assets.includes(asset)) {
        const ext = path.extname(asset);
        return route.fulfill({ contentType: ext === '.css' ? 'text/css' : ext === '.js' ? 'text/javascript' : ext === '.svg' ? 'image/svg+xml' : 'font/woff2', body: fs.readFileSync(path.join(root, asset)) });
      }
      return route.abort();
    });
    const page = await context.newPage();
    for (const state of ['filled', 'empty']) for (const width of [320, 768]) {
      html = renders[state]; await page.setViewportSize({ width, height: 900 });
      await page.goto('http://fixture.invalid/', { waitUntil: 'load' }); await page.evaluate(() => document.fonts.ready);
      const obs = await page.evaluate(() => {
        const main = document.querySelector('main'); if (!main) throw new Error('Missing main');
        const selector = e => { let parts = []; for (let p = e; p && p.nodeType === 1; p = p.parentElement) { let s = p.tagName.toLowerCase(); if (p.id) { parts.unshift(s + '#' + CSS.escape(p.id)); break; } s += ':nth-of-type(' + (1 + [...p.parentElement?.children || []].filter(x => x.tagName === p.tagName).indexOf(p)) + ')'; parts.unshift(s); } return parts.join(' > '); };
        const rect = e => { const r = e.getBoundingClientRect(); return { left: r.left, right: r.right, top: r.top, bottom: r.bottom, width: r.width, height: r.height, scrollWidth: e.scrollWidth, clientWidth: e.clientWidth }; };
        const styles = e => { const s = getComputedStyle(e); return { whiteSpace: s.whiteSpace, minWidth: s.minWidth, display: s.display, flex: s.flex, flexWrap: s.flexWrap, grid: s.gridTemplateColumns, overflowX: s.overflowX }; };
        const chain = e => { const a = []; for (let p = e; p; p = p.parentElement) { a.push({ selector: selector(p), rect: rect(p), style: styles(p) }); if (p === main) break; } return a; };
        const clipped = e => { const r = e.getBoundingClientRect(), a = []; for (let p = e.parentElement; p; p = p.parentElement) { const s = getComputedStyle(p), b = p.getBoundingClientRect(); if (/(hidden|clip|auto|scroll)/.test(s.overflowX) && (r.left < b.left - 1 || r.right > b.right + 1)) a.push(selector(p) + ' horizontal'); if (/(hidden|clip|auto|scroll)/.test(s.overflowY) && (r.top < b.top - 1 || r.bottom > b.bottom + 1)) a.push(selector(p) + ' vertical'); } return a; };
        const m = rect(main), root = rect(document.documentElement), body = rect(document.body);
        const visible = e => { const s = getComputedStyle(e); return s.display !== 'none' && s.visibility !== 'hidden' && e.getClientRects().length > 0; };
        const offenders = [...main.querySelectorAll('*')].filter(e => visible(e) && !clipped(e).some(x => x.endsWith(' horizontal')) && (e.getBoundingClientRect().right > m.right + 1 || e.scrollWidth > e.clientWidth + 1)).map(e => ({ selector: selector(e), rect: rect(e), chain: chain(e) }));
        const fieldEls = [...main.querySelectorAll('input, select, textarea, button')].filter(e => e.type !== 'hidden' && visible(e));
        const initials = fieldEls.map(e => ({ el: e, initial: rect(e), clipped: clipped(e) }));
        const fields = initials.map(({ el: e, initial, clipped: clipping }) => {
          e.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'instant' });
          return { selector: selector(e), initial, after: rect(e), clipped: clipping, clippedAfter: clipped(e) };
        });
        window.scrollTo(0, 0);
        const candidates = [...main.querySelectorAll('*')].filter(e => visible(e) && getComputedStyle(e).display.includes('flex') && getComputedStyle(e).flexWrap === 'nowrap' && (e.scrollWidth > e.clientWidth + 1 || e.getBoundingClientRect().right > m.right + 1));
        const experiments = candidates.slice(0, 2).map(e => {
          const before = document.documentElement.scrollWidth, property = 'flex-wrap', old = e.style.getPropertyValue(property), priority = e.style.getPropertyPriority(property);
          e.style.setProperty(property, 'wrap', 'important'); const changed = document.documentElement.scrollWidth;
          if (old) e.style.setProperty(property, old, priority); else e.style.removeProperty(property);
          return { selector: selector(e), property, value: 'wrap', before, changed, restored: document.documentElement.scrollWidth, style: styles(e) };
        });
        return { viewport: { width: innerWidth, height: innerHeight }, root, body, main: m, fields, offenders, experiments };
      });
      manifest.cases++; fs.writeFileSync(path.join(artifacts, `${state}-${width}.json`), JSON.stringify(obs, null, 2));
      await page.screenshot({ path: path.join(artifacts, `${state}-${width}.png`), fullPage: true });
      check(obs.root.scrollWidth <= width && obs.body.scrollWidth <= width, `${state} ${width} root/body ${obs.root.scrollWidth}/${obs.body.scrollWidth}`);
      check(obs.fields.length > 0, `${state} ${width} visible controls ${obs.fields.length}`);
      for (const f of obs.fields) {
        const r = f.initial, a = f.after, m = obs.main;
        check(r.left >= m.left - 1 && r.right <= m.right + 1 && r.top >= m.top - 1 && r.bottom <= m.bottom + 1 && r.left >= -1 && r.right <= width + 1 && a.top >= -1 && a.bottom <= 901 && !f.clipped.length && !f.clippedAfter.length, `${state} ${width} ${f.selector} initial=${JSON.stringify(r)} after=${JSON.stringify(a)} clipped=${JSON.stringify(f.clippedAfter)}`);
      }
      log('browser.stdout', `${state} ${width} experiments ${JSON.stringify(obs.experiments)}`);
    }
    await context.close(); manifest.stages.browser = manifest.failures ? 1 : 0;
  } finally { await browser.close(); }
})().catch(e => { manifest.stages.error = String(e.stack); log('browser.stderr', e.stack); }).finally(() => {
  save(); fs.rmSync(temp, { recursive: true, force: true });
  console.log(`ARTIFACTS ${artifacts}\nCASES ${manifest.cases} CHECKS ${manifest.checks} FAILURES ${manifest.failures}`);
  if (manifest.failures || manifest.stages.error) process.exitCode = 1;
});
