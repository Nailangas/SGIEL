'use strict';
const fs = require('node:fs'), os = require('node:os'), path = require('node:path');
const { spawnSync } = require('node:child_process');
const root = fs.realpathSync(path.resolve(__dirname, '..'));
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(root, 'storage/playwright-browsers');
const { chromium } = require('playwright');
const phase = process.argv[2];
if (!['before', 'after'].includes(phase) || process.argv.length !== 3) throw new Error('Specify before or after');
let base = root;
for (const component of ['odd', 'scratch', 'verification-artifacts', 'header-reflow']) {
  base = path.join(base, component);
  if (!fs.existsSync(base)) fs.mkdirSync(base);
  if (fs.lstatSync(base).isSymbolicLink() || fs.realpathSync(base) !== base) throw new Error('Unsafe artifact path');
}
const artifacts = fs.mkdtempSync(path.join(base, `${phase}-`));
const temp = fs.mkdtempSync(path.join(fs.realpathSync(os.tmpdir()), 'header-reflow-'));
const env = { ...process.env, TMP: temp, TEMP: temp, TMPDIR: temp };
const manifest = { phase, stages: {}, checks: 0, failures: 0 };
const save = () => fs.writeFileSync(path.join(artifacts, 'manifest.json'), JSON.stringify(manifest, null, 2));
const log = (file, message) => fs.appendFileSync(path.join(artifacts, file), `${message}\n`);
function check(ok, label) { manifest.checks++; if (!ok) manifest.failures++; log(ok ? 'browser.stdout' : 'browser.stderr', `${ok ? 'PASS' : 'FAIL'} ${label}`); }
function stage(name, command, args) {
  const r = spawnSync(command, args, { cwd: root, env, encoding: 'utf8' });
  fs.writeFileSync(path.join(artifacts, `${name}.stdout`), r.stdout || '');
  fs.writeFileSync(path.join(artifacts, `${name}.stderr`), r.stderr || (r.error ? String(r.error) : ''));
  manifest.stages[name] = r.status; save();
  if (r.error || r.status !== 0) throw new Error(`${name}: ${r.error || r.status}`);
  return r.stdout;
}
const assets = [
  'public/style.css', 'public/operational-overview.css', 'public/assets/vendor/fontawesome/css/all.min.css',
  'public/assets/vendor/fontawesome/webfonts/fa-solid-900.woff2', 'public/assets/vendor/fontawesome/webfonts/fa-regular-400.woff2',
  'public/assets/vendor/fontawesome/webfonts/fa-brands-400.woff2', 'public/assets/vendor/tailwind/tailwind.min.js',
  'public/assets/img/select-arrow-dark.svg', 'public/assets/img/select-arrow-light.svg'
];
(async () => {
  fs.writeFileSync(path.join(artifacts, 'browser.stdout'), ''); fs.writeFileSync(path.join(artifacts, 'browser.stderr'), '');
  stage('lint', 'php', ['-l', 'tests/fixtures/responsive-view.php']);
  const renders = {};
  for (const view of ['spaces', 'absences']) renders[view] = stage(`render-${view}`, 'php', ['tests/fixtures/responsive-view.php', view, 'filled']).replace(/<script\b[^>]*>[\s\S]*?<\/script\s*>/gi, tag => tag.includes('/public/assets/vendor/tailwind/tailwind.min.js') ? tag : '');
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
    for (const view of ['spaces', 'absences']) for (const width of [320, 768, 1280]) {
      html = renders[view]; await page.setViewportSize({ width, height: 900 });
      await page.goto('http://fixture.invalid/', { waitUntil: 'load' }); await page.evaluate(() => document.fonts.ready);
      const obs = await page.evaluate(() => {
        const name = document.querySelector('.user-role-capsule__name'), parent = name.parentElement, nav = document.querySelector('nav'), table = document.querySelector('table');
        const rect = e => { const r = e.getBoundingClientRect(), s = getComputedStyle(e); return { left: r.left, right: r.right, width: r.width, height: r.height, scroll: e.scrollWidth, client: e.clientWidth, overflow: s.overflowX, visibility: s.visibility, display: s.display, textOverflow: s.textOverflow, whiteSpace: s.whiteSpace }; };
        const range = document.createRange(); range.selectNodeContents(name);
        return { root: document.documentElement.scrollWidth, body: document.body.scrollWidth, name: rect(name), parent: rect(parent), nav: rect(nav), table: rect(table), text: name.textContent, lines: [...range.getClientRects()].map(r => ({ left: r.left, right: r.right, top: r.top, bottom: r.bottom })) };
      });
      fs.writeFileSync(path.join(artifacts, `${view}-${width}.json`), JSON.stringify(obs, null, 2));
      if (width === 320) {
        await page.screenshot({ path: path.join(artifacts, `${phase}-${view}.png`), fullPage: true });
        check(obs.root <= 320 && obs.body <= 320, `${view} root fits`);
        check(obs.name.left >= obs.parent.left && obs.name.right <= obs.parent.right + 1 && obs.lines.every(r => r.left >= 0 && r.right <= 320), `${view} name bounds`);
        check(obs.text === 'Usuario Sintético con Nombre Institucional Muy Extenso' && obs.name.visibility === 'visible' && obs.name.display !== 'none' && obs.name.overflow === 'visible' && obs.name.textOverflow === 'clip' && obs.lines.length === 2, `${view} complete visible wrapped text`);
        check(obs.nav.width === 320 && obs.nav.scroll === 320 && Math.abs(obs.table.width - 229.59375) < 1 && obs.table.scroll === (view === 'spaces' ? 1651 : 1123), `${view} nav/table geometry preserved`);
      } else check(obs.name.whiteSpace === 'nowrap', `${view} ${width} desktop nowrap preserved`);
    }
    await context.close();
    manifest.stages.browser = manifest.failures ? 1 : 0;
  } finally { await browser.close(); }
})().catch(e => { manifest.stages.browser = 1; manifest.failures++; log('browser.stderr', e.stack); }).finally(() => {
  save(); console.log(`ARTIFACTS ${artifacts}\nTEMP ${temp}\nCHECKS ${manifest.checks} FAILURES ${manifest.failures}`);
  if (manifest.failures) process.exitCode = 1;
});
