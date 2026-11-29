const { spawn } = require('node:child_process');
const path = require('node:path');
const os = require('node:os');
const fs = require('node:fs');
const net = require('node:net');
const { chromium } = require('@playwright/test');
const darkTheme = theme => theme !== 'light';
(async () => {
  const root = path.resolve(__dirname, '..');
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-annual-visual-'));
  const socket = net.createServer();
  await new Promise(resolve => socket.listen(0, '127.0.0.1', resolve));
  const port = socket.address().port;
  await new Promise(resolve => socket.close(resolve));
  const server = spawn('php', ['-S', '127.0.0.1:' + port, '-t', root], { cwd: root, stdio: 'ignore' });
  let browser;
  try {
    const executablePath = process.env.SGIEL_BROWSER_EXECUTABLE || path.join(root, 'storage', 'playwright-browsers', 'chromium-1254', 'chrome-win64', 'chrome.exe');
    browser = await chromium.launch({ executablePath });
    const page = await browser.newPage({ viewport: { width: 1366, height: 900 } });
    for (const theme of ['light', 'body-dark', 'data-dark']) for (const state of ['draft', 'approved']) for (const preview of [false, true]) {
      let loaded = false;
      for (let i = 0; i < 40 && !loaded; i++) { try { await page.goto(`http://127.0.0.1:${port}/tests/fixtures/annual-preview-visual.php?state=${state}&preview=${+preview}`); loaded = true; } catch { await new Promise(r => setTimeout(r, 100)); } }
      if (!loaded) throw new Error('fixture server unavailable');
      await page.evaluate(t => { document.body.classList.toggle('dark-mode', t === 'body-dark'); document.documentElement.removeAttribute('data-theme'); if (t === 'data-dark') document.documentElement.setAttribute('data-theme', 'dark'); }, theme);
      const result = await page.evaluate(() => {
        const controls = [...document.querySelectorAll('.header-utilities button, .header-utilities a, .role-capsule-select, .user-role-capsule')];
        const color = (selector, property = 'color') => { const e = document.querySelector(selector); return e ? getComputedStyle(e)[property] : null; };
        return { heights: controls.map(e => [e.className || e.name, e.getBoundingClientRect().height]), right: Math.max(...controls.map(e => e.getBoundingClientRect().right)), name: document.querySelector('.user-role-capsule__name')?.textContent, selected: document.querySelector('.role-capsule-select')?.value, returnButton: !!document.querySelector('button[name="role"][value="Directora"]'), main: color('.annual-main'), help: color('.annual-help'), warning: color('.annual-warning'), warningBg: color('.annual-warning', 'backgroundColor'), paper: color('#sgiel-a4-print-sheet', 'backgroundColor'), paperText: color('#sgiel-a4-print-sheet div'), textarea: color('#txt-notas-crudas'), select: color('#sel-plantilla-nav'), badge: color('.annual-badge') };
      });
      if (state === 'draft' && darkTheme(theme)) {
        await page.locator('button[onclick="window.previewDraftInModal()"]').first().click();
        const modal = await page.evaluate(() => {
          const backdrop = document.querySelector('#sgiel-global-modal-backdrop');
          const surface = backdrop?.querySelector('.annual-preview-surface');
          const help = backdrop?.querySelector('.annual-preview-help');
          return { open: backdrop?.getAttribute('aria-hidden') === 'false', outsideRoot: !!surface && !surface.closest('#sgiel-m12-root'), main: surface && getComputedStyle(surface).color, help: help && getComputedStyle(help).color, background: surface && getComputedStyle(surface).backgroundColor };
        });
        await page.screenshot({ path: path.join(dir, `modal-${theme}-${preview}.png`), fullPage: true });
        if (!modal.open || !modal.outsideRoot || modal.main !== 'rgb(248, 250, 252)' || modal.help !== 'rgb(203, 213, 225)' || modal.background !== 'rgb(51, 65, 85)') throw new Error(`modal ${theme}/${preview}: ${JSON.stringify(modal)}`);
        console.log(`PASS modal ${theme}/${preview} ${JSON.stringify(modal)}`);
        await page.locator('[data-sgiel-modal-close]').first().click();
      }
      await page.screenshot({ path: path.join(dir, `${theme}-${state}-${preview}.png`), fullPage: true });
      const dark = theme !== 'light';
      if (result.heights.some(([, h]) => h !== 38) || result.right > 1350 || result.name !== 'naila.lesiw' || result.selected !== (preview ? 'Auxiliar de Sala' : 'Directora') || result.returnButton !== preview || !result.main || !result.help || !result.badge || (dark && (result.main !== 'rgb(248, 250, 252)' || result.help !== 'rgb(203, 213, 225)' || result.warning !== 'rgb(253, 230, 138)' || result.warningBg !== 'rgba(245, 158, 11, 0.14)' || result.select !== 'rgb(248, 250, 252)' || result.badge !== 'rgb(248, 250, 252)' || (state === 'draft' && result.textarea !== 'rgb(248, 250, 252)'))) || result.paper !== 'rgb(255, 255, 255)' || result.paperText !== 'rgb(17, 24, 39)') throw new Error(`${theme}/${state}/${preview}: ${JSON.stringify(result)}`);
      console.log(`PASS ${theme}/${state}/${preview} ${JSON.stringify(result)}`);
    }
  } finally { if (browser) await browser.close(); server.kill(); fs.rmSync(dir, { recursive: true, force: true }); }
})().catch(e => { console.error(e); process.exitCode = 1; });
