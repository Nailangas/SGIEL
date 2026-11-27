'use strict';
// Synthetic public renders only; durable artifacts and separate browser-stage logs.
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(root, 'storage/playwright-browsers');
const { chromium } = require('playwright');
const mode = process.argv[2];
if (!['--prepare-only', '--run', '--browser-stage'].includes(mode) || (mode !== '--browser-stage' && process.argv.length !== 3) || (mode === '--browser-stage' && process.argv.length !== 5)) {
  console.error('Usage: node tests/diagnose-responsive-320.cjs --prepare-only|--run'); process.exit(2);
}
const deps = [
  'tests/fixtures/responsive-view.php', 'views/spaces/create.php', 'views/absences/form.php',
  'views/layout/header.php', 'views/layout/nav.php', 'views/layout/footer.php',
  'views/layout/particles.php', 'views/layout/modal.php', 'public/style.css',
  'public/operational-overview.css', 'public/assets/vendor/fontawesome/css/all.min.css',
  'public/assets/vendor/fontawesome/webfonts/fa-solid-900.woff2',
  'public/assets/vendor/fontawesome/webfonts/fa-regular-400.woff2',
  'public/assets/vendor/fontawesome/webfonts/fa-brands-400.woff2',
  'public/assets/vendor/tailwind/tailwind.min.js',
  'public/assets/img/select-arrow-dark.svg', 'public/assets/img/select-arrow-light.svg'
];
// Each existing component must be a real directory, never a symlink.
const canonicalRoot = fs.realpathSync(root);
let base = canonicalRoot;
for (const part of ['odd', 'scratch', 'verification-artifacts', 'responsive-320']) {
  base = path.join(base, part);
  if (!fs.existsSync(base)) fs.mkdirSync(base);
  if (fs.lstatSync(base).isSymbolicLink() || !fs.statSync(base).isDirectory() || fs.realpathSync(base) !== base) throw new Error(`Unsafe artifact directory: ${base}`);
}
const artifacts = mode === '--browser-stage' ? fs.realpathSync(process.argv[3]) : fs.mkdtempSync(path.join(base, 'run-'));
if (path.dirname(artifacts) !== base || fs.lstatSync(artifacts).isSymbolicLink()) throw new Error('Unsafe artifact path');
const temp = mode === '--browser-stage' ? fs.realpathSync(process.argv[4]) : fs.mkdtempSync(path.join(fs.realpathSync(os.tmpdir()), 'sgiel-responsive-320-'));
const env = { ...process.env, TMP: temp, TEMP: temp, TMPDIR: temp };
const manifest = { mode, stages: {} };
function record(name, code) { manifest.stages[name] = code; fs.writeFileSync(path.join(artifacts, 'manifest.json'), JSON.stringify(manifest, null, 2)); }
console.log(`ARTIFACTS ${artifacts}\nTEMP ${temp}`);
function stage(name, program, args) {
  const r = spawnSync(program, args, { cwd: root, env, encoding: 'utf8', maxBuffer: 16 * 1024 * 1024 });
  fs.writeFileSync(path.join(artifacts, `${name}.stdout`), r.stdout || '');
  fs.writeFileSync(path.join(artifacts, `${name}.stderr`), r.stderr || (r.error ? String(r.error) : ''));
  record(name, r.status);
  console.log(`STAGE ${name} exit=${r.status} stdout=${name}.stdout stderr=${name}.stderr`);
  if (r.error || r.status !== 0) throw new Error(`${name} failed: ${r.error || r.status}`);
  return r.stdout;
}
async function main() {
  const executablePath = chromium.executablePath();
  if (mode !== '--browser-stage') {
    for (const dep of deps) if (!fs.statSync(path.join(root, dep)).isFile()) throw new Error(`Missing public dependency ${dep}`);
    if (!executablePath.startsWith(root + path.sep) || !fs.statSync(executablePath).isFile()) throw new Error('Project Chromium unavailable');
    console.log(`NODE ${process.execPath}\nBROWSER ${executablePath}`);
    stage('php-version', 'php', ['-v']);
    stage('fixture-lint', 'php', ['-l', 'tests/fixtures/responsive-view.php']);
    if (mode === '--prepare-only') return;
    for (const view of ['spaces', 'absences']) stage(`render-${view}`, 'php', ['tests/fixtures/responsive-view.php', view, 'filled']);
    const out = fs.openSync(path.join(artifacts, 'browser.stdout'), 'w');
    const err = fs.openSync(path.join(artifacts, 'browser.stderr'), 'w');
    let result;
    try { result = spawnSync(process.execPath, [__filename, '--browser-stage', artifacts, temp], { cwd: root, env, stdio: ['ignore', out, err] }); }
    finally { fs.closeSync(out); fs.closeSync(err); }
    record('browser', result.status);
    if (result.error || result.status !== 0) throw new Error(`browser failed: ${result.error || result.status}`);
    console.log('STAGE browser exit=0; see browser.stdout and browser.stderr');
    return;
  }
  const renders = {};
  for (const view of ['spaces', 'absences']) {
    const html = fs.readFileSync(path.join(artifacts, `render-${view}.stdout`), 'utf8');
    // Permit only local Tailwind styling; never execute application UI or inline scripts.
    renders[view] = html.replace(/<script\b[^>]*>[\s\S]*?<\/script\s*>/gi, tag =>
      tag.includes('/public/assets/vendor/tailwind/tailwind.min.js') ? tag : '');
  }
  let browser;
  try {
    browser = await chromium.launch({ executablePath, headless: true, env, dumpio: true });
    console.log(`CHROMIUM ${browser.version()}`);
    const context = await browser.newContext({ viewport: { width: 320, height: 900 } });
    const assets = new Set(deps.filter(p => p.startsWith('public/')));
    let html = '';
    await context.route('**/*', async route => {
      const u = new URL(route.request().url());
      if (u.origin === 'http://fixture.invalid' && u.pathname === '/') return route.fulfill({ contentType: 'text/html', body: html });
      const asset = u.pathname.slice(1);
      if (u.origin === 'http://fixture.invalid' && assets.has(asset)) {
        const ext = path.extname(asset);
        return route.fulfill({ contentType: ext === '.css' ? 'text/css' : ext === '.js' ? 'text/javascript' : ext === '.svg' ? 'image/svg+xml' : 'font/woff2', body: fs.readFileSync(path.join(root, asset)) });
      }
      return route.abort();
    });
    const page = await context.newPage();
    for (const view of ['spaces', 'absences']) {
      html = renders[view];
      await page.goto('http://fixture.invalid/', { waitUntil: 'load' });
      await page.evaluate(() => document.fonts.ready);
      await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
      const geometry = await page.evaluate(() => {
        const selector = e => { const parts = []; for (; e && e.nodeType === 1; e = e.parentElement) { let n = 1; for (let p = e.previousElementSibling; p; p = p.previousElementSibling) if (p.tagName === e.tagName) n++; parts.unshift(`${e.tagName.toLowerCase()}:nth-of-type(${n})`); } return parts.join(' > '); };
        const describe = e => {
          const r = e.getBoundingClientRect(), s = getComputedStyle(e);
          const pseudo = Object.fromEntries(['::before', '::after'].map(p => { const x = getComputedStyle(e, p); return [p, { content: x.content, position: x.position, transform: x.transform, width: x.width, left: x.left, right: x.right }]; }));
          return { selector: selector(e), tag: e.tagName, id: e.id, class: typeof e.className === 'string' ? e.className : '', rect: { x: r.x, y: r.y, width: r.width, height: r.height, left: r.left, right: r.right, top: r.top, bottom: r.bottom }, width: s.width, minWidth: s.minWidth, padding: s.padding, boxSizing: s.boxSizing, gridColumns: s.gridTemplateColumns, overflowX: s.overflowX, scrollWidth: e.scrollWidth, clientWidth: e.clientWidth, pseudo };
        };
        const all = [...document.querySelectorAll('*')];
        const raw = all.map(describe);
        const unclipped = e => { for (let p = e.parentElement; p && p !== document.documentElement && p !== document.body; p = p.parentElement) if (/^(auto|scroll|hidden|clip)$/.test(getComputedStyle(p).overflowX)) return false; return true; };
        const candidates = all.filter(e => e !== document.body && e !== document.documentElement && unclipped(e) && (() => { const r = e.getBoundingClientRect(); const s = getComputedStyle(e); return r.width > 0 && (r.left < -1 || r.right > innerWidth + 1 || (s.overflowX === 'visible' && e.scrollWidth > e.clientWidth + 1)); })());
        const outer = candidates.filter(e => !candidates.some(p => p !== e && p.contains(e)));
        return { viewport: innerWidth, rootWidth: document.documentElement.scrollWidth, bodyWidth: document.body.scrollWidth, raw, outer: outer.map(describe) };
      });
      const experiments = await page.evaluate(() => {
        const e = document.querySelector('.user-role-capsule__name');
        if (!e) throw new Error('Missing username');
        const snapshot = () => {
          const describe = el => { const r = el.getBoundingClientRect(), s = getComputedStyle(el); return { left: r.left, right: r.right, width: r.width, height: r.height, computedWidth: s.width, minWidth: s.minWidth, whiteSpace: s.whiteSpace, overflowWrap: s.overflowWrap, scrollWidth: el.scrollWidth, clientWidth: el.clientWidth, visibility: s.visibility, display: s.display }; };
          const range = document.createRange(); range.selectNodeContents(e);
          return { root: document.documentElement.scrollWidth, name: describe(e), parent: describe(e.parentElement), text: e.textContent, textRects: [...range.getClientRects()].map(r => ({ left: r.left, right: r.right, top: r.top, bottom: r.bottom })), nav: describe(document.querySelector('nav')), table: describe(document.querySelector('table')) };
        };
        const original = e.getAttribute('style'), animations = document.getAnimations().filter(a => a.playState === 'running');
        const before = snapshot(); animations.forEach(a => a.pause());
        let candidate;
        try { e.style.setProperty('white-space', 'normal', 'important'); candidate = snapshot(); }
        finally { if (original === null) e.removeAttribute('style'); else e.setAttribute('style', original); animations.forEach(a => a.play()); }
        const restored = snapshot();
        if (restored.root !== before.root) throw new Error('Baseline root not restored');
        return [{ selector: '.user-role-capsule__name', variant: 'white-space: normal !important', before, candidate, restored }];
      });
      geometry.experiments = experiments;
      await page.screenshot({ path: path.join(artifacts, `${view}.png`), fullPage: true });
      fs.writeFileSync(path.join(artifacts, `${view}.json`), JSON.stringify(geometry, null, 2));
      console.log(`OBS ${view} root=${geometry.rootWidth} body=${geometry.bodyWidth} outer=${JSON.stringify(geometry.outer)} experiments=${JSON.stringify(experiments)}`);
    }
    await context.close();
  } finally { if (browser) await browser.close(); }
}
main().then(() => { if (mode !== '--browser-stage') record('overall', 0); }).catch(e => {
  console.error(e.stack);
  if (mode !== '--browser-stage') record('overall', 1);
  process.exitCode = 1;
});
