'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
const launchOptions = require('./helpers/browser-launch.cjs');

(async () => {
  let browser;
  const deadline = setTimeout(() => { console.error('Browser test timed out'); process.exit(1); }, 60000);
  try {
    browser = await chromium.launch({ ...launchOptions(), headless: true, timeout: 15000 });
    const page = await browser.newPage();
    page.setDefaultTimeout(5000);
    await page.route('**/*', route => route.abort());
    await page.setContent('<form id="form"><input name="dni" data-dni-display pattern="[0-9]{8}" minlength="8" maxlength="8" required><button>Submit</button></form>');
    await page.addScriptTag({ content: fs.readFileSync('public/js/dni-display.js', 'utf8') });
    const input = page.locator('[name=dni]');
    await input.pressSequentially('00123456');
    assert.equal(await input.inputValue(), '00.123.456');
    assert.equal(await input.evaluate(el => el.maxLength), 10);
    assert.equal(await page.evaluate(() => new FormData(document.querySelector('form')).get('dni')), '00123456');
    assert.equal(await input.evaluate(el => el.validity.valid), true);
    await input.fill('12.345.678');
    assert.equal(await input.inputValue(), '12.345.678');
    await input.evaluate(el => el.setSelectionRange(3, 3));
    await input.press('Backspace');
    assert.equal(await input.inputValue(), '1.345.678');
    await input.evaluate(el => el.setSelectionRange(2, 2));
    await input.press('Delete');
    assert.equal(await input.inputValue(), '145.678');
    await input.evaluate(el => el.setSelectionRange(1, 1));
    await input.pressSequentially('9');
    assert.equal(await input.inputValue(), '1.945.678');
    await input.fill('123x4567');
    assert.equal(await page.evaluate(() => new FormData(document.querySelector('form')).get('dni')), '123x4567');
    assert.equal(await input.evaluate(el => el.validity.valid), false);
    await input.fill('123');
    assert.equal(await input.evaluate(el => el.validity.valid), false);
    await input.fill('');
    assert.equal(await input.evaluate(el => el.validity.valid), false);
    await page.evaluate(() => { document.body.insertAdjacentHTML('beforeend', '<div role="dialog"><form id="dynamic"><input name="dni" data-dni-display pattern="[0-9]{8}" maxlength="8" required></form></div>'); });
    const dynamic = page.locator('#dynamic input');
    await dynamic.pressSequentially('12345678');
    assert.equal(await dynamic.inputValue(), '12.345.678');
    assert.equal(await page.evaluate(() => new FormData(document.querySelector('#dynamic')).get('dni')), '12345678');
    // Render actual PHP views with inert synthetic values; no bootstrap or database.
    for (const view of ['personnel/create', 'personnel/edit', 'tutors/create', 'tutors/edit', 'infants/create', 'infants/edit']) {
      let html;
      try {
        html = execFileSync('php', ['-d', 'display_errors=stderr', '-d', 'log_errors=0', 'tests/fixtures/dni-display-views.php', view], { encoding: 'utf8', maxBuffer: 1024 * 1024 });
      } catch (error) {
        throw new Error(`PHP fixture ${view} failed (exit ${error.status}, signal ${error.signal})\nstdout:\n${error.stdout ?? ''}\nstderr:\n${error.stderr ?? ''}`, { cause: error });
      }
      await page.setContent(html);
      await page.addScriptTag({ content: fs.readFileSync('public/js/dni-display.js', 'utf8') });
      if (view === 'tutors/create') {
        await page.evaluate(() => { window.SGIELModal = { open: options => { const host = document.createElement('div'); host.id = 'test-modal'; host.innerHTML = options.bodyHtml + options.footerHtml; document.body.append(host); } }; });
        const inline = await page.locator('script:not([src])').allTextContents();
        const handler = inline.find(s => s.includes('btn-open-tutor-create'));
        assert.ok(handler);
        await page.addScriptTag({ content: handler });
        await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
        await page.locator('#btn-open-tutor-create').click();
      }
      const form = page.locator(view === 'tutors/create' ? '#modal-tutor-create-form' : 'form:has([data-dni-display])').first();
      const field = form.locator('[data-dni-display]').first();
      // Other controls receive synthetic valid data; their validators remain enabled.
      await form.evaluate(f => {
        for (const el of f.querySelectorAll('input[required]:not([data-dni-display])')) {
          if (el.type === 'date') el.value = '2020-01-01';
          else if (el.type === 'email') el.value = 'test@example.test';
          else el.value = el.name === 'pin' ? '1234' : 'Test';
        }
        for (const el of f.querySelectorAll('[data-dni-display]')) { el.value = '00123456'; el.dispatchEvent(new Event('input', { bubbles: true })); }
        f.addEventListener('submit', e => { e.preventDefault(); window.captured = Array.from(new FormData(f).entries()); });
      });
      await field.fill('00123456');
      assert.equal(await field.inputValue(), '00.123.456', view);
      assert.equal(await form.evaluate(f => f.checkValidity()), true, view);
      await form.evaluate(f => { window.captured = null; f.requestSubmit(); });
      assert.ok(await page.evaluate(() => window.captured), view);
      assert.equal(await page.evaluate(() => window.captured.find(([k]) => k === 'dni')[1]), '00123456', view);
      await field.fill('123x4567');
      assert.equal(await form.evaluate(f => f.checkValidity()), false, view);
      await form.evaluate(f => { window.captured = null; f.requestSubmit(); });
      assert.equal(await page.evaluate(() => window.captured), null, view);
      console.log(`PASS ${view}`);
    }
    console.log('OK DNI display browser (synthetic page and six rendered PHP views)');
  } finally {
    clearTimeout(deadline);
    if (browser) await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
