const { spawn } = require('node:child_process');
const path = require('node:path');
const net = require('node:net');
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
const browserLaunchOptions = require('./helpers/browser-launch.cjs');

(async () => {
  const root = path.resolve(__dirname, '..');
  const socket = net.createServer();
  await new Promise((resolve, reject) => { socket.once('error', reject); socket.listen(0, '127.0.0.1', resolve); });
  const port = socket.address().port;
  await new Promise(resolve => socket.close(resolve));
  const server = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', root], { cwd: root, stdio: 'ignore' });
  let browser;
  try {
    browser = await chromium.launch({ ...browserLaunchOptions(), timeout: 15000 });
    const page = await browser.newPage({ viewport: { width: 1600, height: 900 } });
    page.setDefaultTimeout(5000);
    for (const theme of ['light', 'body-dark', 'data-dark']) {
      let loaded = false;
      for (let i=0; i<40 && !loaded; i++) {
        try { const response = await page.goto(`http://127.0.0.1:${port}/tests/fixtures/personnel-calendar-ui.php`, { timeout: 1000 }); loaded = response.ok(); }
        catch { await new Promise(resolve => setTimeout(resolve, 100)); }
      }
      assert.ok(loaded, 'fixture server unavailable');
      await page.evaluate(theme => { document.body.classList.toggle('dark-mode', theme === 'body-dark'); document.documentElement.removeAttribute('data-theme'); if (theme === 'data-dark') document.documentElement.setAttribute('data-theme', 'dark'); }, theme);
      const result = await page.evaluate(() => {
        const rows = [...document.querySelectorAll('[data-personnel-row]')];
        const pill = rows[0].querySelector('.personnel-availability__day.is-active');
        const actions = rows[0].querySelector('.personnel-actions');
        const rect = e => { const r=e.getBoundingClientRect(); return { x:r.x, y:r.y, width:r.width, height:r.height }; };
        const style=getComputedStyle(pill), astyle=getComputedStyle(actions);
        const icon = actions.querySelector('.personnel-action-icon');
        const iconStyle = getComputedStyle(icon);
        const matchedRules = [];
        const collect = rules => { for (const rule of rules) { try { if (rule.selectorText && icon.matches(rule.selectorText) && /(?:min-height|height|padding|border|box-sizing)/.test(rule.style.cssText)) matchedRules.push(rule.cssText); if (rule.cssRules && (!rule.conditionText || matchMedia(rule.conditionText).matches)) collect(rule.cssRules); } catch {} } };
        const sheets = [];
        for (const sheet of document.styleSheets) { try { sheets.push({href: sheet.href, count: sheet.cssRules.length}); collect(sheet.cssRules); } catch (e) { sheets.push({href: sheet.href, error: String(e)}); } }
        const iconDiagnostics = { sheets, minHeight: iconStyle.minHeight, height: iconStyle.height, boxSizing: iconStyle.boxSizing, padding: iconStyle.padding, border: iconStyle.border, matchedRules };
        return { iconDiagnostics, count: rows.length, pills: rows[0].querySelectorAll('.personnel-availability__day').length, text:pill.textContent, title:pill.title, bg:style.backgroundColor, border:style.borderTopColor, empty:rows[1].textContent.includes('No cargada'), display:astyle.display, nowrap:astyle.whiteSpace, align:astyle.alignItems, justify:astyle.justifyContent, gap:astyle.gap, controls:[...actions.querySelectorAll('a,button')].map(e=>({title:e.title,rect:rect(e)})), inactive:[...rows[2].querySelectorAll('.personnel-actions a, .personnel-actions button')].map(e=>e.className), links:[...document.querySelectorAll('nav[aria-label="Filtrar por día"] a')].map(a=>({text:a.textContent.trim(),href:a.href})), payloads:[...document.querySelectorAll('[data-personnel-payload]')].map(e=>e.getAttribute('data-personnel-payload')) };
      });
      console.log(`STYLES ${theme} ${JSON.stringify({bg:result.bg,border:result.border,display:result.display,nowrap:result.nowrap,align:result.align,justify:result.justify,gap:result.gap,controls:result.controls,iconDiagnostics:result.iconDiagnostics})}`);
      assert.equal(result.count,3); assert.equal(result.pills,5); assert.ok(result.text.includes('M·T')); assert.equal(result.title,'Lunes: Mañana y Tarde'); assert.ok(result.empty);
      assert.equal(result.bg,theme==='light'?'rgb(232, 245, 233)':'rgb(20, 51, 34)'); assert.equal(result.border,theme==='light'?'rgb(46, 125, 50)':'rgb(52, 211, 153)');
      assert.equal(result.display,'flex'); assert.equal(result.nowrap,'nowrap'); assert.equal(result.align,'center'); assert.ok(['flex-end','flow-end'].includes(result.justify)); assert.equal(result.gap,'6.4px'); assert.equal(result.controls.length,3);
      for (const c of result.controls.slice(1)) { assert.equal(c.rect.width,34); assert.equal(c.rect.height,34); }
      assert.deepEqual(result.controls.slice(1).map(c=>c.title),['Editar datos','Dar de baja']);
      assert.ok(result.controls.every(c=>Math.abs((c.rect.y+c.rect.height/2)-(result.controls[0].rect.y+result.controls[0].rect.height/2))<1));
      assert.equal(result.inactive.length,2); assert.ok(result.inactive[0].includes('btn-personnel-ficha')); assert.ok(result.inactive[1].includes('btn-personnel-reactivate'));
      assert.equal(result.links.length,6);
      for (const link of result.links) { const u=new URL(link.href); assert.equal(u.searchParams.get('q'),'alice'); assert.equal(u.searchParams.get('turno'),'Tarde'); assert.equal(u.searchParams.has('pagina'),false); assert.equal(u.searchParams.get('dia'),({Todos:null,Lunes:'Lunes',Martes:'Martes','Miércoles':'Miercoles',Jueves:'Jueves',Viernes:'Viernes'})[link.text]); }
      for (const p of result.payloads) { assert.ok(!p.includes('fixture-secret')); assert.ok(!/password|pin_hash/i.test(p)); }
      for (let i=0;i<3;i++) {
        await page.locator('[data-personnel-row]').nth(i).locator('.btn-personnel-ficha').click();
        const modal=page.locator('#sgiel-global-modal-backdrop'); await modal.waitFor({state:'visible'});
        const body=modal.locator('#sgiel-modal-body'), footer=modal.locator('#sgiel-modal-footer');
        assert.ok((await body.innerText()).includes(i===0?'@alice.ejemplo':(i===1?'No requiere cuenta web':'Sin cuenta web')));
        assert.equal(await body.locator('.personnel-availability__day').count(),i===1?0:5);
        assert.equal(await footer.getByText(/Restablecer cuenta web/).count(),i===0?1:0);
        assert.equal(await footer.getByText('Editar datos').count(),i===2?0:1);
        assert.equal(await footer.getByText('Regenerar PIN').count(),i===2?0:1);
        assert.equal(await footer.getByText('Cerrar').count(),1);
        await footer.getByText('Cerrar').click();
      }
      console.log(`PASS ${theme}`);
    }
  } finally { if (browser) await browser.close(); server.kill(); }
})().catch(e=>{ console.error(e); process.exitCode=1; });
