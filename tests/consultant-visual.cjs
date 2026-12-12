'use strict';
const { spawn } = require('node:child_process');
const { chromium } = require('@playwright/test');
const launchOptions = require('./helpers/browser-launch.cjs');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const net = require('node:net');
const http = require('node:http');

(async () => {
  const root = path.resolve(__dirname, '..');
  let server, browser;
  const deadline = setTimeout(() => {
    console.error('Visual suite exceeded 85 seconds; terminating fixture and browser.');
    process.exitCode = 1;
    if (server) server.kill();
    if (browser) browser.close().catch(() => {});
    setTimeout(() => process.exit(1), 3000).unref();
  }, 85000);
  try {
    const socket = net.createServer();
    await new Promise((resolve, reject) => { socket.once('error', reject); socket.listen(0, '127.0.0.1', resolve); });
    const port = socket.address().port;
    await new Promise(resolve => socket.close(resolve));
    const origin = `http://127.0.0.1:${port}`;
    server = spawn('php', ['-S', `127.0.0.1:${port}`, 'tests/fixtures/consultant-visual.php'], { cwd: root, stdio: ['ignore', 'ignore', 'pipe'] });
    let serverError = '', serverFailure;
    server.stderr.on('data', data => { serverError = (serverError + data.toString().replace(/[^\x20-\x7e\n]/g, '?')).slice(-2000); });
    server.on('error', error => { serverFailure = error.message; });
    const health = () => new Promise(resolve => {
      const req = http.get(origin + '/health', { timeout: 300 }, res => { res.resume(); resolve(res.statusCode === 200); });
      req.on('error', () => resolve(false)); req.on('timeout', () => req.destroy());
    });
    let ready = false;
    for (let i = 0; i < 50 && !ready; i++) { ready = await health(); if (!ready) await new Promise(resolve => setTimeout(resolve, 100)); }
    if (!ready) throw new Error(`fixture health failed: ${serverFailure || serverError}`);
    browser = await chromium.launch(launchOptions());
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-consultant-visual-'));
    console.log(`Screenshots (absolute native path): ${dir}`);
    for (const viewport of [{ width: 1366, height: 900 }, { width: 390, height: 844 }]) for (const theme of ['light', 'dark']) {
      const page = await browser.newPage({ viewport });
      page.setDefaultTimeout(5000);
      await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.origin !== origin) return route.abort();
        if (url.pathname === '/consultor-asistente/consultar') return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ status: 'answer', answer: 'Respuesta sintética', rows: [{ nombre: 'Ejemplo', sala: 'Sala de prueba' }], sources: ['Fixture sintético'], consulted_at: null }) });
        return route.continue();
      });
      await page.goto(origin + '/', { timeout: 5000 });
      if (theme === 'dark') await page.evaluate(() => document.body.classList.add('dark-mode'));
      const launcher = page.locator('[data-consultant-open]'), panel = page.locator('#consultant-panel');
      const initiallyHidden = await panel.isHidden(), initialExpanded = await launcher.getAttribute('aria-expanded');
      await page.locator('#page-draft').fill('Borrador conservado');
      // Screenshot caret cleanup can leave an empty style attribute; retain every
      // nonempty style and all other markup when comparing the form.
      const formSnapshot = el => {
        const canonical = node => {
          const clone = node.cloneNode(true);
          for (const element of [clone, ...clone.querySelectorAll('[style]')]) {
            if (element.hasAttribute('style') && element.getAttribute('style').trim() === '') element.removeAttribute('style');
          }
          return clone.outerHTML;
        };
        const draft = el.querySelector('#page-draft');
        const changed = el.cloneNode(true);
        changed.querySelector('#page-draft').setAttribute('style', 'color: red');
        return { html: canonical(el), styledHtml: canonical(changed), cssText: draft.style.cssText,
          value: draft.value, selectionStart: draft.selectionStart, selectionEnd: draft.selectionEnd,
          selectionDirection: draft.selectionDirection, disabled: draft.disabled, name: draft.name, id: draft.id };
      };
      const originalForm = await page.locator('#page-form').evaluate(formSnapshot);
      assert.equal(originalForm.cssText, '');
      assert.notEqual(originalForm.html, originalForm.styledHtml, 'canonical form must retain nonempty styles');
      const traceScroll = async stage => {
        const value = await page.evaluate(() => window.scrollY);
        console.log(`SCROLL ${viewport.width} ${theme} ${stage} ${value}`);
        return value;
      };
      const dimensions = await page.evaluate(() => ({ height: document.documentElement.scrollHeight, viewport: innerHeight }));
      console.log(`DOCUMENT ${viewport.width} ${theme} ${JSON.stringify(dimensions)}`);
      assert.ok(dimensions.height - dimensions.viewport >= 450, 'fixture must allow a 450px scroll');
      await page.evaluate(() => window.scrollTo(0, 450));
      assert.equal(await traceScroll('pointer-before-open'), 450);
      await launcher.click();
      const scroll = await traceScroll('pointer-after-open');
      const initialScreenshot = path.join(dir, `${viewport.width}-${theme}-open.png`);
      await page.screenshot({ path: initialScreenshot });
      console.log(`OPEN ${viewport.width}x${viewport.height} ${theme} screenshot ${initialScreenshot} scroll ${scroll}`);
      assert.equal(scroll, 450);
      assert.equal(initiallyHidden, true); assert.equal(initialExpanded, 'false');
      assert.equal(await panel.isVisible(), true); assert.equal(await launcher.getAttribute('aria-expanded'), 'true');
      const bounds = await page.evaluate(() => { const r = document.querySelector('#consultant-panel').getBoundingClientRect(); return { left: r.left, top: r.top, right: r.right, bottom: r.bottom, width: innerWidth, height: innerHeight, doc: document.documentElement.scrollWidth }; });
      assert.ok(bounds.left >= 0 && bounds.top >= 0 && bounds.right <= bounds.width && bounds.bottom <= bounds.height && bounds.doc <= bounds.width, JSON.stringify(bounds));
      console.log(`BOUNDS ${viewport.width} ${theme} ${JSON.stringify(bounds)}`);
      await page.locator('#consultant-draft').fill('Consulta sintética');
      assert.equal(await traceScroll('pointer-before-send'), 450);
      await page.locator('[data-consultant-send]').click();
      await page.getByText('Respuesta sintética', { exact: true }).waitFor();
      assert.equal(await traceScroll('pointer-after-send'), 450);
      await page.locator('#consultant-draft').fill('Consulta pendiente');
      assert.equal(await traceScroll('pointer-before-close'), 450);
      await page.locator('[data-consultant-close]').click();
      assert.equal(await traceScroll('pointer-after-close'), 450);
      assert.equal(await panel.isHidden(), true);
      assert.equal(await page.locator('#page-draft').inputValue(), 'Borrador conservado');
      const afterForm = await page.locator('#page-form').evaluate(formSnapshot);
      assert.equal(afterForm.cssText, '');
      assert.notEqual(afterForm.html, afterForm.styledHtml, 'canonical form must retain nonempty styles');
      assert.deepEqual(afterForm, originalForm);
      assert.equal(await page.locator('main h1').textContent(), 'Documento sintético');
      assert.equal(await traceScroll('keyboard-before-open'), 450);
      await launcher.click();
      assert.equal(await traceScroll('keyboard-after-open'), 450);
      assert.equal(await page.locator('#consultant-draft').inputValue(), 'Consulta pendiente');
      // Start from the textarea and use only real keyboard traversal to reach close.
      // On mobile the send-to-close wrap is provided by the widget's focus loop.
      await page.locator('#consultant-draft').click();
      let reachedClose = false;
      const traversal = [];
      for (let i = 0; i < 20; i++) {
        await traceScroll(`keyboard-before-tab-${i + 1}`);
        await page.keyboard.press('Tab');
        await traceScroll(`keyboard-after-tab-${i + 1}`);
        const active = await page.evaluate(() => ({ tag: document.activeElement.tagName, id: document.activeElement.id, close: document.activeElement.matches('[data-consultant-close]') }));
        traversal.push(active);
        if (active.close) { reachedClose = true; break; }
      }
      const focus = await page.locator('[data-consultant-close]').evaluate(el => { const s = getComputedStyle(el); return { active: document.activeElement === el, focusVisible: el.matches(':focus-visible'), outline: s.outlineStyle, width: s.outlineWidth, color: s.outlineColor }; });
      console.log(`KEYBOARD ${viewport.width} ${theme} traversal ${JSON.stringify(traversal)} focus ${JSON.stringify(focus)}`);
      assert.ok(reachedClose, 'Tab traversal did not reach close');
      assert.equal(focus.active, true); assert.equal(focus.focusVisible, true);
      assert.notEqual(focus.outline, 'none'); assert.ok(parseFloat(focus.width) > 0);
      // Compute opaque effective backgrounds by compositing ancestor colors. Gradient
      // stops are checked separately: their minimum bounds the outline contrast.
      const measure = selector => page.locator(selector).first().evaluate(el => {
        const parse = value => { const m = value.match(/^rgba?\(([^)]+)\)$/); if (!m) throw new Error(`Unsupported computed color ${value}`); const v = m[1].split(/[,\s/]+/).filter(Boolean).map(Number); return [v[0], v[1], v[2], v.length > 3 ? v[3] : 1]; };
        const over = (a, b) => { const alpha = a[3] + b[3] * (1 - a[3]); return alpha ? [0, 1, 2].map(i => (a[i] * a[3] + b[i] * b[3] * (1 - a[3])) / alpha).concat(alpha) : [0, 0, 0, 0]; };
        const ratio = (a, b) => { const lum = c => c.slice(0, 3).map(v => { v /= 255; return v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4; }).reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0); const x = lum(a), y = lum(b); return (Math.max(x, y) + .05) / (Math.min(x, y) + .05); };
        let layers = [[255, 255, 255, 1]], chain = [];
        for (let node = el; node; node = node.parentElement) chain.unshift(node);
        for (const node of chain) {
          const s = getComputedStyle(node), color = parse(s.backgroundColor);
          layers = layers.map(bg => over(color, bg));
          if (s.backgroundImage !== 'none') {
            if (!s.backgroundImage.startsWith('linear-gradient(')) throw new Error(`Unsupported background image: ${s.backgroundImage}`);
            const stops = s.backgroundImage.match(/rgba?\([^)]*\)/g);
            if (!stops || stops.length < 2) throw new Error(`Cannot resolve gradient: ${s.backgroundImage}`);
            layers = layers.flatMap(bg => stops.map(stop => over(parse(stop), bg)));
          }
        }
        const style = getComputedStyle(el), foreground = parse(style.color), outline = parse(style.outlineColor);
        return { color: style.color, background: style.backgroundColor, image: getComputedStyle(el.parentElement).backgroundImage, effectiveBackgrounds: layers, textRatios: layers.map(bg => ratio(over(foreground, bg), bg)), outlineRatios: layers.map(bg => ratio(over(outline, bg), bg)) };
      });
      const focusContrast = await measure('[data-consultant-close]');
      assert.ok(focusContrast.outlineRatios.every(value => value >= 3), `focus contrast ${JSON.stringify(focusContrast)}`);
      await page.locator('[data-consultant-close]').hover();
      const hover = await measure('[data-consultant-close]');
      console.log(`HOVER ${viewport.width} ${theme} ${JSON.stringify(hover)}`);
      assert.ok(hover.textRatios.every(value => value >= 4.5), `hover contrast ${JSON.stringify(hover)}`);
      const textContrast = [];
      for (const selector of ['.consultant__message p:not(.consultant__source)', '.consultant__source', '.consultant__row', '[data-consultant-send]']) {
        const result = await measure(selector); textContrast.push({ selector, ...result });
        assert.ok(result.textRatios.every(value => value >= 4.5), `text contrast ${selector} ${JSON.stringify(result)}`);
      }
      const screenshot = path.join(dir, `${viewport.width}-${theme}.png`); await page.screenshot({ path: screenshot, fullPage: true });
      // Tab may legitimately scroll to the external page draft. Reset only as an
      // explicit close-test setup, after proving genuine keyboard focus above.
      await page.evaluate(() => window.scrollTo(0, 450));
      assert.equal(await traceScroll('keyboard-reset-before-close'), 450);
      assert.equal(await page.locator('[data-consultant-close]').evaluate(el => document.activeElement === el), true);
      await page.locator('[data-consultant-close]').click();
      assert.equal(await traceScroll('keyboard-after-close'), 450);
      assert.equal(await panel.isHidden(), true);
      assert.equal(await page.locator('#page-draft').inputValue(), 'Borrador conservado');
      await traceScroll('reopen-before-open'); await launcher.click(); await traceScroll('reopen-after-open');
      assert.equal(await page.locator('#consultant-draft').inputValue(), 'Consulta pendiente');
      if (viewport.width > 900) {
        await traceScroll('launcher-before-close'); await launcher.click(); await traceScroll('launcher-after-close');
        assert.equal(await panel.isHidden(), true);
        await traceScroll('launcher-before-open'); await launcher.click(); await traceScroll('launcher-after-open');
      } else {
        console.log('API CASE: programmatic launcher click while mobile panel overlays it; not a user pointer interaction');
        await traceScroll('api-before-close'); await page.evaluate(() => document.querySelector('[data-consultant-open]').click()); await traceScroll('api-after-close');
        assert.equal(await panel.isHidden(), true);
        await traceScroll('api-before-open'); await launcher.click(); await traceScroll('api-after-open');
      }
      await page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pagehide')));
      assert.equal(await panel.isHidden(), true); assert.equal(await page.locator('#consultant-draft').inputValue(), ''); assert.equal(await page.locator('[data-consultant-conversation]').textContent(), '');
      console.log(`PASS ${viewport.width}x${viewport.height} ${theme}: focusContrast ${JSON.stringify(focusContrast)} textContrast ${JSON.stringify(textContrast)} screenshot ${screenshot}`);
      await page.close();
    }
  } finally {
    if (browser) await browser.close();
    if (server) server.kill();
    clearTimeout(deadline);
  }
})().catch(error => { console.error(error.stack || error); process.exitCode = 1; });
