const path = require('node:path');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(__dirname, '..', 'storage', 'playwright-browsers');
const { chromium } = require('@playwright/test');

const php = `
const BASE_PATH = '/synthetic';
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'fresh-token'; }
require $argv[1];
$row = ['id_voluntario'=>42, 'id_usuario'=>null, 'nombre'=>'Test', 'apellido'=>'Fixture', 'activo'=>1, 'assignments'=>[], 'jornadas'=>[]];
$error = 'Ingresá un motivo válido y confirmá la baja.';
$formReason = 'Reason " & <tag>';
ob_start(); require $argv[2]; $html = ob_get_clean();
echo json_encode(['html'=>$html, 'snapshot'=>PersonnelDeactivation::snapshot($row)], JSON_THROW_ON_ERROR);
`;
(async () => {
  const root = path.join(__dirname, '..');
  const rendered = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', ['-r', php,
    path.join(root, 'models/PersonnelDeactivation.php'),
    path.join(root, 'views/personnel/deactivate.php')], { encoding: 'utf8', timeout: 5000 }));
  assert.ok(rendered.html.includes('Reason &quot; &amp; &lt;tag&gt;'));
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    await page.route('**/*', route => route.abort());
    await page.setContent(rendered.html);
    const form = page.locator('form');
    const reason = form.locator('[name="motivo"]');
    const confirm = form.locator('[name="confirmar"]');
    const cancel = form.getByRole('link', { name: 'Cancelar', exact: true });
    const submit = form.getByRole('button', { name: 'Confirmar Baja Lógica', exact: true });
    assert.equal(await form.count(), 1);
    assert.equal(await reason.inputValue() === 'Reason " & <tag>', true);
    assert.equal(await reason.getAttribute('required'), '');
    assert.equal(await confirm.isChecked(), false);
    assert.equal(await confirm.getAttribute('required'), '');
    assert.equal(await form.evaluate(el => el.checkValidity()), false);
    assert.equal(await confirm.evaluate(el => el.validity.valueMissing), true);
    assert.equal(await form.locator('input[type="hidden"][name="id"]').evaluateAll(els => els.length === 1 && els[0].value === '42'), true);
    assert.equal(await form.locator('input[type="hidden"][name="snapshot"]').evaluateAll((els, value) => els.length === 1 && els[0].value === value, rendered.snapshot), true);
    assert.equal(await form.locator('input[type="hidden"][name="csrf"]').evaluateAll(els => els.length === 1 && els[0].value.length > 0), true);
    assert.equal(await page.getByRole('alert').count(), 1);
    assert.equal(await page.getByRole('alert').innerText(), 'Ingresá un motivo válido y confirmá la baja.');
    await confirm.check();
    assert.equal(await form.evaluate(el => el.checkValidity()), true);
    await reason.focus();
    assert.equal(await reason.evaluate(el => document.activeElement === el), true);
    for (const target of [confirm, cancel, submit]) {
      await page.keyboard.press('Tab');
      assert.equal(await target.evaluate(el => document.activeElement === el), true);
    }
    console.log('PASS: escaped reason, hidden fixture fields, confirmation, validity, alert, Tab');
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
