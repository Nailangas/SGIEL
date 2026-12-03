const path = require('node:path');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(__dirname, '..', 'storage', 'playwright-browsers');
const { chromium } = require('@playwright/test');

const php = `
const BASE_PATH = '/synthetic';
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
$error = 'Ingresá un motivo válido y confirmá la reactivación.';
$formReason = 'Synthetic & <reason>';
$ids = [42, 43];
$allInactive = $argv[1] === 'todos';
require $argv[2];
`;
const view = path.join(__dirname, '..', 'views', 'personnel', 'reactivate-batch.php');
(async () => {
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    await page.route('**/*', route => route.abort());
    for (const branch of ['ids', 'todos']) {
      const html = execFileSync(process.env.PHP_BINARY || 'php', ['-r', php, branch, view], { encoding: 'utf8', timeout: 5000 });
      await page.setContent(html);
      const form = page.locator('form');
      const reason = form.locator('[name="motivo"]');
      const confirm = form.locator('[name="confirmar"]');
      const cancel = form.getByRole('link', { name: 'Cancelar', exact: true });
      const submit = form.getByRole('button', { name: 'Confirmar reactivación', exact: true });
      assert.equal(await form.count(), 1);
      assert.equal(await reason.inputValue(), 'Synthetic & <reason>');
      assert.equal(await reason.getAttribute('required'), '');
      assert.equal(await confirm.isChecked(), false);
      assert.equal(await confirm.getAttribute('required'), '');
      assert.equal(await form.evaluate(el => el.checkValidity()), false);
      assert.equal(await confirm.evaluate(el => el.validity.valueMissing), true);
      const ids = await form.locator('input[type="hidden"][name="ids[]"]').evaluateAll(els => els.map(el => el.value));
      const todos = await form.locator('input[type="hidden"][name="todos"]').evaluateAll(els => els.map(el => el.value));
      assert.deepEqual(ids, branch === 'ids' ? ['42', '43'] : []);
      assert.deepEqual(todos, branch === 'todos' ? ['1'] : []);
      assert.equal(await page.getByRole('alert').count(), 1);
      assert.equal(await page.getByRole('alert').innerText(), 'Ingresá un motivo válido y confirmá la reactivación.');
      await confirm.check();
      assert.equal(await form.evaluate(el => el.checkValidity()), true);
      await reason.focus();
      assert.equal(await reason.evaluate(el => document.activeElement === el), true);
      for (const target of [confirm, cancel, submit]) {
        await page.keyboard.press('Tab');
        assert.equal(await target.evaluate(el => document.activeElement === el), true);
      }
      console.log(`PASS ${branch}: reason, selection, required confirmation, native validity, alert, Tab reason/checkbox/cancel/submit`);
    }
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
