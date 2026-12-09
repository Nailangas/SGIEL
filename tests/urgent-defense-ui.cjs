const { chromium } = require('playwright');
const { spawn, spawnSync } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const net = require('net');
let passed = 0, failed = 0;
function check(ok, label, detail = '') { console.log(`${ok ? 'PASS' : 'FAIL'} ${label}${detail ? ': ' + detail : ''}`); ok ? passed++ : failed++; }
async function test(label, fn) { try { await fn(); } catch (e) { check(false, label, e.message); } }
async function main() {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-ui-'));
  const env = { ...process.env, URGENT_HTTP_DIR: dir };
  let server, browser;
  try {
    const seed = spawnSync('php', ['tests/fixtures/urgent-defense-ui.php', '--seed'], { env, encoding: 'utf8' });
    if (seed.status !== 0) throw Error(`seed exit ${seed.status}: ${seed.stderr}`);
    const probe = net.createServer(); await new Promise(r => probe.listen(0, '127.0.0.1', r)); const port = probe.address().port; await new Promise(r => probe.close(r));
    const base = `http://127.0.0.1:${port}`;
    server = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', '.', 'tests/fixtures/urgent-defense-ui.php'], { env, stdio: ['ignore', 'ignore', 'pipe'] });
    let log = ''; server.stderr.on('data', b => { log += b; });
    let ready = false; for (let i = 0; i < 100; i++) { try { await fetch(base + '/login'); ready = true; break; } catch { await new Promise(r => setTimeout(r, 50)); } }
    if (!ready) throw Error('server did not start: ' + log);
    browser = await chromium.launch({ executablePath: path.resolve('storage/playwright-browsers/chromium-1254/chrome-win64/chrome.exe'), headless: true, timeout: 5000 });
    async function login(page, user) {
      const response = await page.goto(base + '/login'); if (response.status() !== 200) throw Error('GET login ' + response.status());
      await page.fill('[name=username]', user); await page.fill('[name=password]', 'synthetic-password');
      const post = page.waitForResponse(r => r.url() === base + '/login' && r.request().method() === 'POST');
      await page.click('button[type=submit]'); const result = await post;
      check(result.status() === 303, `${user} real POST login`, `HTTP ${result.status()}`);
      await page.waitForURL(base + '/');
    }
    for (const user of ['director', 'aux']) await test(user + ' desktop', async () => {
      const page = await browser.newPage({ viewport: { width: 1366, height: 768 } }); page.setDefaultTimeout(3000);
      try {
        await login(page, user);
        const desktopPage = await page.goto(base + '/infantes');
        check(desktopPage.status() === 200, `${user} authenticated desktop page`, `HTTP ${desktopPage.status()}`);
        for (const theme of ['light', 'dark']) {
          if (theme === 'dark') await page.click('#theme-toggle-btn');
          await page.mouse.move(0, 700);
          const result = await page.evaluate(() => {
            const nodes = [...document.querySelectorAll('.header-utilities a, .header-utilities button, .header-utilities select')].filter(e => e.getClientRects().length);
            const header = document.querySelector('.institutional-header').getBoundingClientRect();
            const bounds = nodes.map(e => { const r=e.getBoundingClientRect(); return {text:e.textContent.trim() || e.getAttribute('aria-label'), ok:r.width>0 && r.height>0 && r.left>=0 && r.right<=innerWidth && r.top>=header.top && r.bottom<=header.bottom}; });
            const contrast = nodes.filter(e => e.tagName !== 'SELECT').map(e => {
              const parse = s => (s.match(/[\d.]+/g) || []).map(Number); const fg=parse(getComputedStyle(e).color); let bg=[255,255,255,1];
              for (let n=e;n;n=n.parentElement) { const c=parse(getComputedStyle(n).backgroundColor); if(c.length>=3 && (c[3] === undefined || c[3] >= 0.99)) { bg=c; break; } }
              const lum = c => c.slice(0,3).map(v=>v/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4).reduce((a,v,i)=>a+v*[.2126,.7152,.0722][i],0);
              const a=lum(fg),b=lum(bg), style=getComputedStyle(e), size=parseFloat(style.fontSize), large=size>=24 || (size>=18.67 && parseInt(style.fontWeight)>=700);
              return {text:e.textContent.trim(), ratio:(Math.max(a,b)+.05)/(Math.min(a,b)+.05), threshold:large?3:4.5, fg, bg, image:getComputedStyle(e).backgroundImage};
            }); return {bounds,contrast};
          });
          const minBounds = user === 'director' ? 3 : 2;
          check(result.bounds.length >= minBounds && result.bounds.every(x=>x.ok), `${user} ${theme} header bounds`, JSON.stringify(result.bounds));
          for (const c of result.contrast) check(c.ratio >= c.threshold, `${user} ${theme} contrast ${c.text}`, `${c.ratio.toFixed(2)} >= ${c.threshold} ${JSON.stringify({fg:c.fg,bg:c.bg,image:c.image})}`);
        }
        await page.evaluate(() => { document.querySelector('#theme-toggle-btn').focus(); SGIELModal.open({title:'Prueba',bodyHtml:'<button id="modal-test">Aceptar</button>'}); });
        check(await page.evaluate(() => document.activeElement.id === 'sgiel-global-modal'), `${user} modal open focus`);
        await page.keyboard.press('Escape'); check(await page.evaluate(() => document.activeElement.id === 'theme-toggle-btn' && document.querySelector('#sgiel-global-modal-backdrop').getAttribute('aria-hidden') === 'true'), `${user} modal escape restores focus`);
      } finally { await page.close(); }
    });
    await test('aux mobile journey', async () => {
      const page = await browser.newPage({ viewport: { width: 375, height: 812 } }); page.setDefaultTimeout(3000);
      try {
        await login(page, 'aux');
        async function layout(label, selector) {
          const result = await page.evaluate(selector => { const e=document.querySelector(selector), r=e?.getBoundingClientRect(); return {root:document.documentElement.scrollWidth, width:innerWidth, control:!!r && r.width>0 && r.height>0 && r.left>=0 && r.right<=innerWidth, rect:r && {left:r.left,right:r.right,width:r.width}}; }, selector);
          check(result.root <= result.width && result.control, `${label} no root overflow and key control visible`, JSON.stringify(result));
        }
        await layout('dashboard', 'a[href*="/asistencia"]');
        await page.locator('a[href*="/asistencia"]:visible').first().click();
        await page.waitForLoadState('load');
        check(new URL(page.url()).pathname === '/asistencia', 'dashboard to attendance');
        await layout('attendance', 'form[action$="/asistencia/guardar"] button[type=submit]');
        await page.locator('input[name="asistencia[1]"][value="Ausente"]').check();
        const post = page.waitForResponse(r => r.url().endsWith('/asistencia/guardar') && r.request().method() === 'POST');
        await page.locator('form[action$="/asistencia/guardar"] button[type=submit]').click();
        const response = await post; check(response.status() === 303, 'attendance POST', `HTTP ${response.status()}`);
        if (response.status() === 303) { await page.waitForURL(/\/asistencia$/); check(await page.locator('input[name="asistencia[1]"][value="Ausente"]').isChecked() && await page.getByText('Asistencia de la sala registrada.').isVisible(), 'attendance saved public UI'); }
        for (const [route, selector] of [['/disponibilidad','form[action$="/disponibilidad"] button'],['/ausencias','form[action$="/ausencias"] button'],['/salud-preventiva','a[href*="/salud-preventiva?id="]']]) {
          const r=await page.goto(base+route); check(r.status()===200, `GET ${route}`, `HTTP ${r.status()}`); await layout(route,selector);
        }
      } finally { await page.close(); }
    });
    if (/PHP (?:Warning|Fatal error|Parse error)/.test(log)) check(false, 'server PHP diagnostics', log);
  } finally {
    if (browser) await browser.close();
    if (server) { server.kill(); await new Promise(r => server.once('exit', r)); }
    fs.rmSync(dir, { recursive: true, force: true });
  }
}
main().catch(e => { failed++; console.error('ERROR', e.stack); }).finally(() => { console.log(`RESULT ${passed} passed, ${failed} failed`); process.exitCode = failed ? 1 : 0; });
