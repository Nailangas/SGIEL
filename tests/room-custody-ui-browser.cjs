'use strict';
const { chromium } = require('@playwright/test');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const repo = path.resolve(__dirname, '..');
(async () => {
  const local = path.join(repo, 'storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe');
  const executablePath = process.env.PLAYWRIGHT_EXECUTABLE_PATH || (fs.existsSync(local) ? local : undefined);
  const browser = await chromium.launch({ headless: true, ...(executablePath ? { executablePath } : {}) });
  let failures = 0;
  try {
    for (const role of ['SuperAdmin', 'Directora', 'Personal Pedagogico']) {
      const html = execFileSync('php', [path.join(repo, 'tests/room-custody-ui-contract.php'), 'board', role], { encoding:'utf8' });
      const page = await browser.newPage(); await page.setContent(html);
      try { assert.equal(await page.locator('.assignment-context a[href="/salas"]').count(), role === 'SuperAdmin' ? 1 : 0, `room management link for ${role}`); }
      catch (e) { failures++; console.error(e.message); }
      await page.close();
    }
    for (const view of ['spaces', 'board']) {
      const html = execFileSync('php', [path.join(repo, 'tests/room-custody-ui-contract.php'), view], { encoding:'utf8' });
      for (const width of [375, 1440]) for (const dark of [false, true]) {
        const page = await browser.newPage({ viewport:{width,height:900} });
        await page.route('**/*', route => {
          const u = new URL(route.request().url());
          if (u.hostname === 'fixture.test' && u.pathname === '/') return route.fulfill({ contentType:'text/html', body:html });
          if (u.hostname === 'fixture.test' && u.pathname.startsWith('/public/') && !u.pathname.includes('..')) {
            const f = path.join(repo, u.pathname.slice(1));
            if (fs.existsSync(f) && fs.statSync(f).isFile()) return route.fulfill({path:f});
          }
          return route.abort();
        });
        await page.goto('http://fixture.test/');
        if (dark) await page.locator('html').evaluate(e => { e.classList.add('dark'); e.setAttribute('data-theme','dark'); });
        const visibleLabel = async el => {
          assert(await el.isVisible());
          const m = await el.evaluate(e => { const r = document.createRange(); r.selectNodeContents(e); const text = r.getBoundingClientRect(), box=e.getBoundingClientRect(); return { text:e.innerText.trim(), tw:text.width, th:text.height, bw:box.width, bh:box.height, sw:e.scrollWidth, sh:e.scrollHeight }; });
          assert(m.tw <= m.bw + 1 && m.th <= m.bh + 1 && m.sw <= m.bw + 1 && m.sh <= m.bh + 1, `unclipped label ${JSON.stringify(m)}`);
        };
        if (view === 'spaces') {
          const edit = page.locator('.btn-space-edit');
          const toggle = page.getByRole('button', {name:'Accesos', exact:true});
          assert.equal(await edit.count(), 1);
          assert.equal(await toggle.count(), 1);
          await edit.focus();
          assert(await edit.evaluate(e => document.activeElement === e && getComputedStyle(e).outlineStyle !== 'none'));
          await visibleLabel(edit);
          assert(await edit.evaluate(e => getComputedStyle(e).whiteSpace === 'nowrap'), 'room action remains horizontal');
          await visibleLabel(toggle);
          assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
          await toggle.focus();
          assert(await toggle.evaluate(e => document.activeElement === e && getComputedStyle(e).outlineStyle !== 'none'));
          await page.keyboard.press('Enter');
          assert.equal(await toggle.getAttribute('aria-expanded'), 'true');
          const actions = [
            ['Custodia del turno', '/asignaciones?turno=Manana'],
            ['Tomar / ver asistencia', '/asistencia?id_espacio=1&turno=Manana'],
            ['Lista de espera (0)', '/infantes/espera?id_espacio=1'],
          ];
          for (const [name, href] of actions) {
            const action = page.getByRole('menuitem', {name, exact:true});
            assert.equal(await action.count(), 1);
            assert.equal(await action.getAttribute('href'), href);
            await visibleLabel(action);
            assert(await action.evaluate(e => getComputedStyle(e).whiteSpace === 'nowrap'), 'room action remains horizontal');
          }
        } else {
          const rooms=page.locator('.assignment-room'); assert.equal(await rooms.count(), 3);
          for (let i=0;i<3;i++) {
            const room=rooms.nth(i);
            assert(await room.getByText(['Descubierta','Habitual activa','Solo por hoy (Suplente)'][i], {exact:true}).isVisible());
            assert(await room.getByText(['Sin cobertura','Pérez, Ana','Gómez, Eva'][i], {exact:true}).isVisible());
            if (i===2) assert(await room.getByText('Habitual: Pérez, Ana (conservada para otros días)').isVisible());
            assert.equal(await room.locator('[name=csrf]').inputValue(), 'synthetic-csrf');
            assert.equal(await room.locator('[name=id_espacio]').inputValue(), String(i+1));
            assert.equal(await room.locator('[name=fecha]').inputValue(), '2026-01-05');
            assert.equal(await room.locator('[name=turno]').inputValue(), 'Manana');
            assert.equal(await room.locator('[name=forzar]').count(), 1);
            assert.equal(await room.locator('[name=id_auxiliar][required]').count(), 1);
            const buttons=room.locator('button[type=submit]'); assert.equal(await buttons.count(),2);
            assert.equal((await buttons.nth(0).innerText()).trim(),'Cubrir solo por hoy');
            assert.equal((await buttons.nth(1).innerText()).trim(),'Fijar habitual');
            assert.equal(await buttons.nth(1).getAttribute('formaction'),'/asignaciones/habitual');
            for (const button of await buttons.all()) await visibleLabel(button);
            assert(await room.evaluate(e=>e.scrollWidth <= e.clientWidth + 1), 'board card must not overflow');
            await buttons.first().focus(); assert(await buttons.first().evaluate(e => document.activeElement === e && getComputedStyle(e).outlineStyle !== 'none'));
          }
        }
        console.log(`PASS ${view} ${width} ${dark ? 'dark' : 'light'}`);
        await page.close();
      }
    }
    assert.equal(failures, 0, 'role regressions');
  } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exitCode=1; });
