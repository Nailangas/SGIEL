'use strict';
// Synthetic template-render contract: no application server, database, assets or modal implementation.
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const assert = require('node:assert/strict');
const repo = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(repo, 'storage', 'playwright-browsers');
const { chromium } = require('@playwright/test');
let browser, root, checks = 0;
const deadline = setTimeout(() => { console.error('FAIL internal deadline'); process.exitCode = 1; if (browser) void browser.close(); }, 22000);
function check(value, message) { assert.ok(value, message); checks++; console.log('PASS ' + message); }
async function main() {
  root = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-selection-'));
  browser = await chromium.launch({ headless:true, timeout:10000 });
  const context = await browser.newContext({ serviceWorkers:'block' });
  context.setDefaultTimeout(1500);
  await context.route('**/*', route => route.abort());
  const page = await context.newPage();
  page.on('pageerror', error => { console.error('PAGE ERROR', error.message); process.exitCode = 1; });
  for (const kind of ['personnel','infants']) {
    const infant = kind === 'infants';
    const row = infant ? '.infant-batch-check' : '.personnel-select-check';
    const all = infant ? '#check-all-infants' : '#check-all-personnel';
    const bar = infant ? '#infant-batch-bar' : '#personnel-batch-bar';
    const count = infant ? '#infant-batch-count' : '#selected-personnel-count';
    const clear = infant ? '#btn-clear-infant-batch' : '#btn-clear-selection';
    const action = infant ? '#btn-open-infant-batch' : '#btn-copy-selected-dnis';
    for (const filter of ['all','one']) {
      const result = spawnSync('php', [path.join(repo,'tests/fixtures/person-selection.php'), root, kind, filter], { encoding:'utf8', timeout:5000 });
      assert.equal(result.status, 0, result.stderr); assert.equal(result.stderr, '');
      await page.setContent(result.stdout, { waitUntil:'load', timeout:3000 });
      const rows = page.locator(row); const expected = infant ? ['1:101','2:102'] : ['1','2'];
      const visible = filter === 'one' ? expected.slice(0,1) : expected;
      const state = async () => page.evaluate(({row,all,bar,count,action,infant}) => ({
        ids:[...document.querySelectorAll(row+':checked')].map(e=>e.value),
        total:document.querySelector(count).textContent,
        countButton:infant ? document.querySelector('#infant-batch-count-btn').textContent : null,
        shown:getComputedStyle(document.querySelector(bar)).display !== 'none',
        actionVisible:document.querySelector(action).getClientRects().length > 0,
        actionDisabled:document.querySelector(action).disabled,
        checked:document.querySelector(all).checked, partial:document.querySelector(all).indeterminate,
        table:[...document.querySelectorAll('tbody tr')].map(e=>e.textContent.trim().replace(/\s+/g,' '))
      }), {row,all,bar,count,action,infant});
      const initial = await state();
      check(initial.ids.length === 0 && initial.total === '0' && !initial.shown && !initial.actionVisible, `${kind}/${filter} initial empty`);
      if (infant && filter === 'all') check(await rows.nth(2).isDisabled() && await rows.nth(2).inputValue() === '3:0', 'infants disabled unenrolled ID');
      await rows.first().check(); let s = await state();
      check(JSON.stringify(s.ids) === JSON.stringify(visible.slice(0,1)) && s.total === '1' && s.shown && s.actionVisible && !s.actionDisabled && (!infant || s.countButton === '1'), `${kind}/${filter} individual ID and action`);
      check(s.checked === (visible.length === 1) && s.partial === (visible.length > 1), `${kind}/${filter} select-all state`);
      await rows.first().uncheck(); s = await state();
      check(s.ids.length === 0 && !s.shown && s.total === '0', `${kind}/${filter} deselect`);
      await page.locator(all).check(); s = await state();
      check(JSON.stringify(s.ids) === JSON.stringify(visible) && s.total === String(visible.length) && s.checked && !s.partial && (!infant || s.countButton === String(visible.length)), `${kind}/${filter} select all IDs and counts`);
      await page.locator(clear).click(); s = await state();
      check(s.ids.length === 0 && s.total === '0' && !s.shown && !s.checked && !s.partial && JSON.stringify(s.table) === JSON.stringify(initial.table), `${kind}/${filter} clear preserves table`);
      await rows.first().focus(); await page.keyboard.press('Space'); s = await state();
      check(s.ids[0] === visible[0] && s.total === '1', `${kind}/${filter} keyboard selection`);
    }
  }
  await context.close();
  if (process.exitCode) throw new Error('browser page error');
  console.log(`CHECKS ${checks} FAILURES 0; synthetic rerender only; modal not tested`);
}
main().catch(error => { console.error('FAIL', error.stack); process.exitCode = 1; }).finally(async () => {
  try { if (browser) await browser.close(); }
  finally { if (root) { fs.rmSync(root, { recursive:true }); console.log('CLEANUP owned fixture removed'); } clearTimeout(deadline); }
});
