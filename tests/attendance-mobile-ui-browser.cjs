'use strict';
const { chromium } = require('@playwright/test');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const repo = path.resolve(__dirname, '..');
(async () => {
  const browser = await chromium.launch({headless:true, executablePath:path.join(repo,'storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe')});
  let count = 0;
  try {
    const emptyHtml = execFileSync('php',[path.join(repo,'tests/fixtures/attendance-mobile-ui.php'),'empty'],{encoding:'utf8'});
    const emptyPage = await browser.newPage({viewport:{width:320,height:900}});
    await emptyPage.setContent(emptyHtml);
    assert(await emptyPage.getByText('No hay infantes matriculados con estado activo en esta salita.').isVisible(), 'empty roster state');
    assert.equal(await emptyPage.locator('form[action="/asistencia/guardar"]').count(),0);
    await emptyPage.close();
    for (const mode of ['covered','uncovered','readonly','no-restrictions','unavailable','history']) {
      const html = execFileSync('php',[path.join(repo,'tests/fixtures/attendance-mobile-ui.php'),mode],{encoding:'utf8'});
      for (const width of [320,375,768]) {
        const page = await browser.newPage({viewport:{width,height:900}});
        const posts = []; const diningRequests = [];
        await page.route('**/*', async route => {
          const u = new URL(route.request().url());
          if (u.hostname !== 'fixture.test') return route.abort();
          if (u.pathname.startsWith('/comedor')) diningRequests.push(u.pathname);
          if (route.request().method() === 'POST') { posts.push({method:route.request().method(),path:u.pathname,data:route.request().postData()}); return route.fulfill({body:'captured'}); }
          if (u.pathname === '/') return route.fulfill({contentType:'text/html',body:html});
          if (u.pathname.startsWith('/public/') && !u.pathname.includes('..')) {
            const f = path.join(repo,u.pathname.slice(1));
            if (fs.existsSync(f) && fs.statSync(f).isFile()) return route.fulfill({path:f});
          }
          return route.abort();
        });
        await page.goto('http://fixture.test/');
        assert.equal(await page.locator('script:not([src])').filter({hasText:'alert(1)'}).count(),0);
        assert.equal(await page.locator('img[onerror]').count(),0);
        assert(await page.getByText(mode === 'no-restrictions' ? 'Sin restricciones' : 'Dieta Ejemplo',{exact:false}).isVisible());
        assert(await page.getByText(['uncovered','readonly'].includes(mode) ? 'Sala Descubierta' : 'Custodia Cubierta',{exact:false}).first().isVisible());
        assert(await page.getByText(mode === 'unavailable' ? 'Retiros no disponibles.' : 'Presencia física actual:',{exact:false}).isVisible());
        if (mode === 'history') {
          assert(await page.getByText('Retiro: 02/01/2025 10:30').isVisible());
          assert(await page.getByText('Retiro: 01/01/2025 09:00 (anulado)').isVisible());
          assert(await page.getByText('Registro — 02/01/2025 10:30 — Actor 5').isVisible());
          assert.equal(await page.locator('form[action="/asistencia/retiro/anular"]').count(),1);
        }
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1),`page overflow ${mode} ${width}`);
        for (const cell of await page.locator('.attendance-roster td').all()) {
          const metrics = await cell.evaluate(e => ({ label:e.dataset.label, sw:e.scrollWidth, cw:e.clientWidth, sh:e.scrollHeight, ch:e.clientHeight }));
          assert(metrics.sw <= metrics.cw + 1 && metrics.sh <= metrics.ch + 1, `roster content remains readable ${mode} ${width} ${JSON.stringify(metrics)}`);
        }
        if (mode !== 'readonly') {
          const get = page.locator('form.attendance-filters[method=get][action="/asistencia"]');
          assert.equal(await get.locator('[name=turno]').count(),1); assert.equal(await get.locator('[name=id_espacio]').count(),1);
          const form = page.locator('form[action="/asistencia/guardar"]');
          assert.equal(await form.locator('[name=csrf]').inputValue(),'synthetic-csrf');
          if (mode === 'covered') {
            const departure = page.locator('form[action="/asistencia/retiro"]');
            assert.equal(await departure.locator('[name=csrf]').inputValue(),'synthetic-csrf');
            assert.equal(await departure.locator('[name=id_asistencia]').inputValue(),'4');
            assert.equal(await departure.locator('[name=id_asignacion]').inputValue(),'9');
          }
          const radios = form.locator('[name="asistencia[3]"]');
          assert.deepEqual(await radios.evaluateAll(es => es.map(e => e.value)),['Presente','Ausente','Justificado']);
          assert.equal(await form.locator('[name="asistencia[3]"]:checked').inputValue(),'Ausente');
          assert.equal(await get.getByLabel('Turno').count(),1); assert.equal(await get.getByLabel('Salita').count(),1);
          if (mode === 'covered') {
            await page.locator('form[action="/asistencia/retiro"] button').click();
            assert.deepEqual(posts.pop(),{method:'POST',path:'/asistencia/retiro',data:'csrf=synthetic-csrf&id_asistencia=4&id_asignacion=9'});
            await page.goBack();
          }
          if (mode === 'history') {
            await page.getByLabel('Motivo').fill('Correccion');
            await page.getByRole('button',{name:'Anular retiro'}).click();
            assert.deepEqual(posts.pop(),{method:'POST',path:'/asistencia/retiro/anular',data:'csrf=synthetic-csrf&id_retiro=7&motivo=Correccion'});
            await page.goBack();
          }
          for (const el of await page.locator('main form button, main form select, main form label:has(input[type=radio])').all()) {
            const box = await el.boundingBox(); assert(box && box.height >= 44 && box.width >= 44,`touch target ${mode} ${width} ${await el.innerText()}`);
          }
          const button = form.locator('button'); await button.focus();
          assert(await button.evaluate(e => document.activeElement===e && getComputedStyle(e).outlineStyle !== 'none'));
          await form.locator('input[value=Justificado]').check();
          assert.equal(await form.locator('[name="asistencia[3]"]:checked').count(),1);
          await button.click();
          assert.deepEqual(posts.pop(),{method:'POST',path:'/asistencia/guardar',data:mode === 'uncovered' ? 'csrf=synthetic-csrf&id_espacio=1&turno=Manana&asistencia%5B3%5D=Justificado' : 'csrf=synthetic-csrf&id_asignacion=9&asistencia%5B3%5D=Justificado'});
        } else { assert.equal(await page.locator('form[action="/asistencia/guardar"]').count(),0); assert.equal(await page.locator('input[type=radio]').count(),0); assert(await page.getByText('Ausente',{exact:true}).isVisible()); }
        assert.deepEqual(diningRequests,[]); assert.deepEqual(posts,[]);
        console.log(`PASS ${mode} ${width}`); count++; await page.close();
      }
    }
    console.log(`${count} scenarios passed`);
  } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exitCode=1; });
