'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
const launchOptions = require('./helpers/browser-launch.cjs');

(async () => {
  let browser;
  const deadline = setTimeout(() => { console.error('Browser test timed out'); process.exit(1); }, 25000);
  try {
    browser = await chromium.launch({ ...launchOptions(), headless: true, timeout: 15000 });
    const page = await browser.newPage();
    page.setDefaultTimeout(5000);
    await page.route('**/*', route => route.abort());
    for (const view of ['personnel/create', 'personnel/edit', 'tutors/create', 'tutors/edit']) {
      const html = execFileSync('php', ['-d', 'display_errors=stderr', '-d', 'log_errors=0', 'tests/fixtures/dni-display-views.php', view], { encoding: 'utf8', maxBuffer: 1024 * 1024 });
      await page.setContent(html);
      await page.addScriptTag({ content: fs.readFileSync('public/js/dni-display.js', 'utf8') });
      if (view === 'tutors/create') {
        await page.evaluate(() => { window.SGIELModal = { open: options => { const host = document.createElement('div'); host.id = 'test-modal'; host.innerHTML = options.bodyHtml + options.footerHtml; document.body.append(host); } }; });
        const scripts = await page.locator('script:not([src])').allTextContents();
        const handler = scripts.find(s => s.includes('btn-open-tutor-create'));
        assert.ok(handler, view);
        await page.addScriptTag({ content: handler });
        await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
        await page.locator('#btn-open-tutor-create').click();
      }
      const form = page.locator(view === 'tutors/create' ? '#modal-tutor-create-form' : 'form:has([name=telefono_region])').first();
      const region = form.getByLabel('País para número nacional');
      const phone = form.locator('[name=telefono_whatsapp]');
      assert.equal(await region.inputValue(), 'AR', view);
      const help = await region.getAttribute('aria-describedby');
      assert.match(await form.locator(`[id="${help}"]`).innerText(), /Un número con \+ usa su propio país\./, view);
      await region.selectOption('PY');
      await phone.fill('draft 123');
      assert.deepEqual(await form.evaluate(f => [new FormData(f).get('telefono_region'), new FormData(f).get('telefono_whatsapp')]), ['PY', 'draft 123'], view);
      await region.selectOption('AR');
      for (const draft of ['+595 000 000 000', '+44 0000 000000']) {
        await phone.fill(draft);
        assert.equal(await form.evaluate(f => new FormData(f).get('telefono_whatsapp')), draft, view);
      }
      await region.selectOption('PY');
      await phone.fill('draft 123');
      await form.evaluate(f => {
        for (const el of f.querySelectorAll('input[required]:not([data-dni-display]):not([name=telefono_whatsapp])')) {
          if (el.type === 'date') el.value = '2020-01-01';
          else if (el.type === 'email') el.value = 'test@example.test';
          else el.value = el.name === 'pin' ? '1234' : 'Test';
        }
        for (const el of f.querySelectorAll('[data-dni-display]')) { el.value = '00123456'; el.dispatchEvent(new Event('input', { bubbles: true })); }
        f.addEventListener('submit', e => { e.preventDefault(); window.captured = Array.from(new FormData(f).entries()); });
      });
      assert.equal(await form.evaluate(f => f.checkValidity()), true, view);
      await form.evaluate(f => { window.captured = null; f.requestSubmit(); });
      assert.deepEqual(await page.evaluate(() => [window.captured.find(([k]) => k === 'telefono_region')[1], window.captured.find(([k]) => k === 'telefono_whatsapp')[1]]), ['PY', 'draft 123'], view);
      console.log(`PASS ${view}: AR default, PY/raw FormData and submit, explicit drafts and help`);
    }
    // Empty registry: add only a synthetic trigger/payload; execute the view's actual handler.
    const render = (view, mode) => execFileSync('php', ['-d', 'display_errors=stderr', '-d', 'log_errors=0', 'tests/fixtures/dni-display-views.php', view, mode], { encoding: 'utf8', maxBuffer: 1024 * 1024 });
    await page.setContent(render('personnel/index', ''));
    await page.addScriptTag({ content: fs.readFileSync('public/js/dni-display.js', 'utf8') });
    await page.evaluate(() => {
      window.SGIELModal = { open: options => { const host = document.createElement('div'); host.id = 'test-modal'; host.innerHTML = options.bodyHtml + options.footerHtml; document.body.append(host); } };
      const trigger = document.createElement('a');
      trigger.href = '#'; trigger.className = 'btn-personnel-edit'; trigger.textContent = 'Editar';
      trigger.dataset.personnelPayload = JSON.stringify({ id: 1, dni: '00123456', nombre: 'Test', apellido: 'Test', telefono: '123', rol: 'Otra', valor_hora_raw: '5000', edit_snapshot: 'synthetic' });
      document.body.append(trigger);
    });
    const personnelUiSource = fs.readFileSync('public/personnel-ui.js', 'utf8');
    assert.ok(personnelUiSource.includes("querySelectorAll('.btn-personnel-edit')"), 'personnel index handler');
    await page.addScriptTag({ content: personnelUiSource });
    await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
    await page.locator('.btn-personnel-edit').click();
    const modal = page.locator('#modal-personnel-edit-form');
    const modalRegion = modal.getByLabel('País para número nacional');
    assert.equal(await modalRegion.inputValue(), 'AR');
    await modalRegion.selectOption('PY');
    await modal.locator('[name=telefono_whatsapp]').fill('0981 123456');
    assert.equal(await modal.evaluate(f => f.checkValidity()), true);
    assert.deepEqual(await modal.evaluate(f => [new FormData(f).get('telefono_region'), new FormData(f).get('telefono_whatsapp')]), ['PY', '0981 123456']);
    console.log('PASS personnel/index: synthetic edit modal AR default and PY draft');
    // Inject controller-shaped rejected drafts; this does not invoke a server.
    for (const view of ['personnel/edit', 'tutors/edit']) {
      await page.setContent(render(view, 'rejected'));
      const form = page.locator('form:has([name=telefono_region])').first();
      assert.equal(await page.getByRole('alert').first().innerText(), 'WhatsApp inválido', view);
      assert.deepEqual(await form.evaluate(f => [new FormData(f).get('telefono_region'), new FormData(f).get('telefono_whatsapp')]), ['PY', 'bad phone !'], view);
      console.log(`PASS ${view}: injected rejected draft retained`);
    }
    console.log('OK phone country browser (synthetic views; no server)');
  } finally {
    clearTimeout(deadline);
    if (browser) await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
