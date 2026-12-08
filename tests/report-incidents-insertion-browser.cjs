const assert = require('node:assert/strict');
const http = require('node:http');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(__dirname, '..', 'storage', 'playwright-browsers');
const { chromium } = require('@playwright/test');
const fixture = path.join(__dirname, 'fixtures/report-incident-integration.php');
(async () => {
  const pages = Object.fromEntries(['selected','empty','approved','unavailable'].map(s => [s, execFileSync('php', [fixture,s], {encoding:'utf8'})]));
  let posts=0;
  const server=http.createServer((req,res)=>{ if(req.method!=='GET') posts++; res.end(pages[req.url.slice(1)] || ''); });
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
  const origin=`http://127.0.0.1:${server.address().port}`; let browser;
  try {
    browser=await chromium.launch({headless:true});
    const page=await browser.newPage();
    await page.route('**/*',r=>new URL(r.request().url()).origin===origin ? r.continue() : r.abort());
    await page.goto(origin+'/selected');
    const editor=page.locator('#txt-approve-final'), button=page.getByRole('button',{name:'Incorporar incidencias seleccionadas'});
    await button.click();
    let value=await editor.inputValue();
    assert.ok(value.startsWith('Texto humano')); assert.ok(value.includes('Responsabilidad Civil')); assert.equal((value.match(/Responsabilidad Civil/g)||[]).length,1);
    await editor.fill(value+' edición humana'); await button.click();
    assert.equal(await editor.inputValue(),value+' edición humana');
    assert.equal(await page.locator('#incident-status').textContent(),'Ya hay una sección de incidencias; revisala en el borrador');
    assert.equal(posts,0); assert.equal(await editor.getAttribute('name'),'texto_final');
    await page.goto(origin+'/empty'); await page.getByRole('button',{name:'Incorporar incidencias seleccionadas'}).click();
    assert.equal(await page.locator('#txt-approve-final').inputValue(),'Texto humano');
    assert.equal(await page.locator('#incident-status').textContent(),'No hay incidencias seleccionadas');
    await page.goto(origin+'/approved'); assert.equal(await page.getByRole('button',{name:'Incorporar incidencias seleccionadas'}).count(),0); assert.ok((await page.locator('#incident-summaries').textContent()).includes('Responsabilidad Civil'));
    await page.goto(origin+'/unavailable'); assert.ok((await page.locator('#incident-status').textContent()).includes('Incidencias no disponibles'));
    assert.equal(posts,0); console.log('PASS selected, repeat, empty, approved, unavailable; no submissions');
  } finally { if(browser) await browser.close(); await new Promise(resolve=>server.close(resolve)); }
})().catch(e=>{console.error(e); process.exitCode=1;});
