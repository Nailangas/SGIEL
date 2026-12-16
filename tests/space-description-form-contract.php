<?php
declare(strict_types=1);
// Render the actual view with synthetic data and exercise its public modal in Chromium.
$dir = sys_get_temp_dir() . '/sgiel-space-form-' . bin2hex(random_bytes(8));
mkdir($dir . '/spaces', 0777, true); mkdir($dir . '/layout');
copy(dirname(__DIR__) . '/views/spaces/create.php', $dir . '/spaces/create.php');
foreach (['header', 'nav', 'footer'] as $part) file_put_contents($dir . '/layout/' . $part . '.php', '');
register_shutdown_function(static function () use ($dir): void {
    foreach (['spaces/create.php', 'layout/header.php', 'layout/nav.php', 'layout/footer.php'] as $file) unlink($dir . '/' . $file);
    rmdir($dir . '/spaces'); rmdir($dir . '/layout'); rmdir($dir);
});
define('BASE_PATH', '');
function escape($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken(): string { return 'synthetic'; }
$base = ['tipo_espacio'=>'Salita Maternal', 'turno'=>'Manana', 'activo'=>'1', 'cupo_maximo'=>10, 'ocupados'=>0, 'ratio'=>10, 'perfil_espacio'=>'Perfil predeterminado'];
$spaces = [array_merge($base, ['id_espacio'=>1, 'nombre_espacio'=>'Sala vacía', 'descripcion'=>null]), array_merge($base, ['id_espacio'=>2, 'nombre_espacio'=>'Sala guardada', 'descripcion'=>'Texto & guardado'])];
ob_start(); require $dir . '/spaces/create.php'; $html = ob_get_clean();
$js = <<<'JS'
process.env.PLAYWRIGHT_BROWSERS_PATH = require('node:path').join(process.cwd(), 'storage/playwright-browsers');
const { chromium } = require('@playwright/test');
const assert = require('node:assert/strict');
let html = ''; process.stdin.setEncoding('utf8'); process.stdin.on('data', x => html += x);
process.stdin.on('end', async () => {
  let browser;
  try {
    browser = await chromium.launch({headless:true});
    const page = await browser.newPage();
    await page.evaluate(() => { window.SGIELModal = { open: ({bodyHtml, footerHtml}) => { let modal = document.getElementById('test-modal'); if (!modal) { modal = document.createElement('div'); modal.id = 'test-modal'; document.body.append(modal); } modal.innerHTML = bodyHtml + footerHtml; } }; });
    await page.setContent(html, {waitUntil:'domcontentloaded'});
    await page.addScriptTag({ content: require('node:fs').readFileSync('public/spaces-ui.js', 'utf8') });
    await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
    const rows = page.locator('.space-row');
    assert.equal(await rows.count(), 2);
    assert.equal(await rows.nth(0).locator('.spaces-profile').innerText(), 'Perfil predeterminado');
    for (const [i, value] of [[0, ''], [1, 'Texto & guardado']]) for (const button of ['.btn-space-edit', '.btn-space-detail']) {
      await rows.nth(i).locator(button).first().click();
      if (button === '.btn-space-detail') await page.locator('[data-space-tab=edit]').click();
      const form = page.locator('#modal-space-edit-form'), input = form.locator('[name=descripcion]');
      assert.equal(await input.inputValue(), value, `initial description row ${i}`);
      assert.equal(await form.evaluate(f => new FormData(f).get('descripcion')), value);
      await input.fill('Texto escrito');
      await page.locator('[data-space-tab=staff]').click();
      await page.locator('[data-space-tab=edit]').click();
      assert.equal(await input.inputValue(), 'Texto escrito');
      await input.fill('');
      assert.equal(await form.evaluate(f => new FormData(f).get('descripcion')), '');
    }
    console.log('PASS: two real view modal cases, row profile and explicit clear');
  } catch (e) { console.error(e); process.exitCode = 1; }
  finally { if (browser) await browser.close(); }
});
JS;
$process = proc_open(['node', '-e', $js], [['pipe','r'], ['pipe','w'], ['pipe','w']], $pipes, dirname(__DIR__));
if (!is_resource($process)) { fwrite(STDERR, "Could not start Node\n"); exit(1); }
fwrite($pipes[0], $html); fclose($pipes[0]);
echo stream_get_contents($pipes[1]); fclose($pipes[1]);
fwrite(STDERR, stream_get_contents($pipes[2])); fclose($pipes[2]);
exit(proc_close($process));
