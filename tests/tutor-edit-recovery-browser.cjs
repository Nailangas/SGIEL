const path = require('node:path');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(__dirname, '..', 'storage', 'playwright-browsers');
const { chromium } = require('@playwright/test');
const php = `
const BASE_PATH = '/synthetic';
function escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'synthetic-token'; }
$row = ['id_tutor'=>42, 'dni'=>'87654321', 'nombre'=>'Stored', 'apellido'=>'Stored', 'parentesco'=>'Stored', 'telefono_whatsapp'=>'123', 'domicilio_barrio'=>'Stored', 'email'=>'stored@example.invalid'];
$formData = ['id'=>'99', 'dni'=>'12345678', 'nombre'=>'Name & <test>', 'apellido'=>'Surname & <test>', 'parentesco'=>'Relation & <test>', 'telefono_whatsapp'=>'bad & <test>', 'domicilio_barrio'=>'Address & <test>', 'email'=>'test@example.invalid'];
$error = 'Datos inválidos o DNI ya registrado. Revisá los campos.';
ob_start(); require $argv[1]; echo ob_get_clean();
`;
(async () => {
  const html = execFileSync(process.env.PHP_BINARY || 'php', ['-r', php,
    path.join(__dirname, '..', 'views/tutors/edit.php')], { encoding: 'utf8', timeout: 5000 });
  for (const value of ['Name', 'Surname', 'Relation', 'bad', 'Address'])
    assert.ok(html.includes(`${value} &amp; &lt;test&gt;`));
  const browser = await chromium.launch({ headless: true });
  try {
    const page = await browser.newPage();
    await page.route('**/*', route => route.abort());
    await page.setContent(html);
    const form = page.locator('form');
    assert.equal(await form.count(), 1);
    const values = { dni: '12345678', nombre: 'Name & <test>', apellido: 'Surname & <test>',
      parentesco: 'Relation & <test>', telefono_whatsapp: 'bad & <test>',
      domicilio_barrio: 'Address & <test>', email: 'test@example.invalid' };
    assert.deepEqual(await form.locator('input:not([type=hidden])').evaluateAll(els => els.map(el => el.name)), Object.keys(values));
    for (const [name, value] of Object.entries(values)) {
      const input = form.locator(`input[name="${name}"]`);
      assert.equal(await input.inputValue(), value);
      assert.equal(await input.evaluate(el => el.required), name !== 'email');
    }
    assert.equal(await form.locator('input[type=hidden][name=id]').evaluateAll(els => els.length === 1 && els[0].value === '42'), true);
    assert.equal(await form.locator('input[type=hidden][name=csrf]').evaluateAll(els => els.length === 1 && els[0].value.length > 0), true);
    assert.equal(await page.getByRole('alert').count(), 1);
    assert.equal(await page.getByRole('alert').innerText(), 'Datos inválidos o DNI ya registrado. Revisá los campos.');
    assert.equal(await form.evaluate(el => el.checkValidity()), true);
    const name = form.locator('[name=nombre]');
    await name.fill('');
    assert.equal(await name.evaluate(el => el.validity.valueMissing), true);
    assert.equal(await form.evaluate(el => el.checkValidity()), false);
    await name.fill(values.nombre);
    assert.equal(await form.locator('[name=email]').evaluate(el => el.validity.valid && !el.required), true);
    assert.equal(await form.evaluate(el => el.checkValidity()), true);
    const controls = form.locator('input:not([type=hidden]), button, a[href]');
    assert.equal(await controls.count(), 9);
    assert.equal(await form.getByRole('button', { name: 'Guardar', exact: true }).count(), 1);
    assert.equal(await form.getByRole('link', { name: 'Cancelar', exact: true }).count(), 1);
    await controls.first().focus();
    for (let i = 1; i < await controls.count(); i++) {
      await page.keyboard.press('Tab');
      assert.equal(await controls.nth(i).evaluate(el => document.activeElement === el), true);
    }
    console.log('PASS: tutor recovery browser render, fields, identity, alert, validity and DOM-order Tab');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
