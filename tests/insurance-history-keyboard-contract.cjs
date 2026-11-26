const { chromium } = require('playwright');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { execFileSync } = require('child_process');
const assert = require('assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.resolve('storage/playwright-browsers');
const root = path.resolve('.');
const scratch = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-insurance-keyboard-'));
let browser, failures = 0, checks = 0;
const check = (ok, message) => { checks++; console.log(`${ok ? 'PASS' : 'FAIL'} ${message}`); if (!ok) failures++; };
const deadline = setTimeout(() => { console.error('FAIL global 25s timeout'); process.exit(1); }, 25000);
(async () => {
  const render = (action, view = '-', versions = 'full') => execFileSync('php', ['tests/fixtures/insurance-history-keyboard.php', action, view, versions], { cwd: root, encoding: 'utf8', timeout: 2000 });
  if (process.argv[2] === '--render-only') {
    assert.equal(process.argv.length, 5, 'usage: --render-only --baseline <file>');
    assert.equal(process.argv[3], '--baseline');
    const baseline = process.argv[4];
    assert.ok(path.isAbsolute(baseline) && fs.statSync(baseline).isFile(), 'baseline must be an absolute regular file');
    const hint = '        <p id="history-hint-1" style="color: var(--text-muted); font-size: 0.85rem;">Use las flechas izquierda y derecha para desplazarse por la tabla cuando sea necesario.</p>\n';
    const attributes = ' tabindex="0" role="region" aria-label="Historial de la versión 1" aria-describedby="history-hint-1"';
    for (const [action, versions] of [['editar', 'full'], ['renovar', 'full'], ['editar', 'empty']]) {
      const before = render(action, baseline, versions);
      const after = render(action, '-', versions);
      const normalized = after.replace(hint, '').replace(attributes, '');
      check(normalized === before && (versions === 'empty' || (after.includes(hint) && after.includes(attributes))), `integral render ${action} ${versions}`);
    }
    return;
  }
  const html = render('editar'), renewal = render('renovar');
  fs.writeFileSync(path.join(scratch, 'edit.html'), html);
  for (const [name, text, action] of [['edit', html, 'editar'], ['renew', renewal, 'renovar']]) {
    check(text.includes(`name="accion" value="${action}"`) && text.includes('name="csrf" value="synthetic-csrf"') && text.includes('name="revision" value="synthetic-revision"') && text.includes('/seguros/editar'), `${name} action, CSRF and revision preserved`);
    check(text.includes('SYN-42') && text.includes('&lt;script&gt;') && text.includes('PosteriorSinEspacios') && text.includes('Versión 1') && text.includes('Campo</th>') && text.includes('Antes</th>') && text.includes('Después</th>'), `${name} version table and escaping preserved`);
  }
  browser = await chromium.launch({ executablePath: path.resolve('storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe'), headless: true, timeout: 2000 });
  console.log(`Chromium ${browser.version()}; CSS zoom 2 is not native browser zoom`);
  const page = await browser.newPage();
  page.setDefaultTimeout(2000);
  await page.route('**/*', async route => {
    const url = new URL(route.request().url());
    const allowed = ['/public/style.css', '/public/operational-overview.css'];
    if (url.hostname === 'fixture.invalid' && allowed.includes(url.pathname)) {
      await route.fulfill({ status: 200, contentType: 'text/css', body: fs.readFileSync(path.join(root, url.pathname.slice(1))) });
    } else if (url.hostname === 'fixture.invalid' && url.pathname === '/') {
      await route.fulfill({ status: 200, contentType: 'text/html', body: html });
    } else await route.abort();
  });
  for (const width of [320, 768, 1440]) for (const zoom of [1, 2]) {
    await page.setViewportSize({ width, height: 900 });
    await page.goto('http://fixture.invalid/', { waitUntil: 'domcontentloaded', timeout: 2000 });
    await page.evaluate(z => { document.documentElement.style.zoom = String(z); }, zoom);
    const actualZoom = await page.evaluate(() => getComputedStyle(document.documentElement).zoom);
    const wrapper = page.locator('section:has(h3) div[style*="overflow-x"]');
    let reached = false;
    for (let i = 0; i < 50; i++) {
      await page.keyboard.press('Tab', { timeout: 2000 });
      if (await wrapper.evaluate(el => el === document.activeElement)) { reached = true; break; }
    }
    const props = await wrapper.evaluate(el => ({ role: el.getAttribute('role'), name: el.getAttribute('aria-label') || (el.getAttribute('aria-labelledby') || '').split(/\s+/).map(id => document.getElementById(id)?.textContent.trim() || '').join(' ').trim(), description: (el.getAttribute('aria-describedby') || '').split(/\s+/).map(id => document.getElementById(id)?.textContent.trim() || '').join(' ').trim(), client: el.clientWidth, scroll: el.scrollWidth, outline: getComputedStyle(el).outlineStyle, outlineWidth: getComputedStyle(el).outlineWidth, left: el.scrollLeft }));
    if (reached && props.scroll > props.client) {
      await page.keyboard.press('ArrowRight', { timeout: 2000 });
      await page.waitForTimeout(200);
    }
    const left = await wrapper.evaluate(el => el.scrollLeft);
    let next = false;
    if (reached) for (let i = 0; i < 50; i++) { await page.keyboard.press('Tab', { timeout: 2000 }); if (await page.locator('#after-history').evaluate(el => el === document.activeElement)) { next = true; break; } }
    console.log(`OBS width=${width} CSSzoom=${actualZoom} tab=${reached} role=${props.role} name=${JSON.stringify(props.name)} hint=${JSON.stringify(props.description)} outline=${props.outline}/${props.outlineWidth} overflow=${props.scroll - props.client} scroll=${props.left}->${left} next=${next}`);
    check(Number(actualZoom) === zoom && reached && props.role === 'region' && !!props.name && !!props.description && props.outline !== 'none' && parseFloat(props.outlineWidth) > 0 && (props.scroll <= props.client || left > props.left) && next, `keyboard region ${width}px CSS zoom ${zoom}`);
  }
})().catch(e => { failures++; console.error('ERROR', e.stack); }).finally(async () => {
  if (browser) await Promise.race([browser.close(), new Promise(resolve => setTimeout(resolve, 5000))]);
  fs.rmSync(scratch, { recursive: true, force: true });
  clearTimeout(deadline);
  console.log(`RESULT ${checks - failures}/${checks} checks passed; failures=${failures}`);
  process.exitCode = failures ? 1 : 0;
});
