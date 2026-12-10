'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const {spawn} = require('node:child_process');
const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(root, 'storage', 'playwright-browsers');
const {chromium} = require('playwright');
(async () => {
  const server = spawn('node', ['tests/post-cut-manual-preview.cjs'], {cwd:root, stdio:['ignore','pipe','pipe']});
  let errors = ''; server.stderr.on('data', d => errors += d);
  const url = await new Promise((resolve,reject) => {
    const timer = setTimeout(() => reject(new Error('preview startup timeout: '+errors)),5000);
    server.stdout.once('data', d => { clearTimeout(timer); const m=String(d).match(/http:\/\/127\.0\.0\.1:\d+/); m ? resolve(m[0]) : reject(new Error(String(d))); });
    server.once('exit', code => { clearTimeout(timer); reject(new Error('preview exited '+code+': '+errors)); });
  }).catch(e => { server.kill(); throw e; });
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'sgiel-viewport-'));
  console.log('Synthetic screenshots retained: '+dir);
  let browser;
  try {
    const routes=['/sgiel/memoria-anual','/sgiel/memoria-anual/evidencias?id=1','/sgiel/asistencia?id_espacio=2&turno=Manana'];
    for (const route of routes) {
      let r=await fetch(url+route); assert.equal(r.status,200,route); assert.match(r.headers.get('content-type'),/text\/html/);
      r=await fetch(url+route,{method:'POST'}); assert.equal(r.status,405,route);
    }
    browser=await chromium.launch({headless:true});
    for (const [name,width,height] of [['desktop',1280,800],['mobile',390,844]]) {
      const context=await browser.newContext({viewport:{width,height},serviceWorkers:'block'});
      await context.route('**/*', r => new URL(r.request().url()).origin===url ? r.continue() : r.abort());
      const page=await context.newPage();
      for (const [i,route] of routes.entries()) {
        const response = await page.goto(url+route);
        assert.ok(await page.locator('h1').first().isVisible());
        if (i===2) { const html=await response.text(); assert.ok(html.includes('Niño&lt;script&gt;') && html.includes('motivo&lt;script&gt;')); assert.ok(!html.includes('Niño<script>') && !html.includes('motivo<script>')); }
        if(i===0) { await page.locator('#txt-notas-crudas').fill('Texto sintético'); assert.equal(await page.locator('#txt-notas-crudas').inputValue(),'Texto sintético'); assert.equal(await page.locator('#btn-voice-dictation').count(),1); }
        if(i===1) { assert.equal(await page.getByText('Galería Semanal EXIF', {exact:false}).count(),1); assert.equal(await page.locator('.exif-photo-card img').count(),2); assert.ok(await page.locator('.exif-photo-card img').first().evaluate(e=>e.complete && e.naturalWidth>0)); await page.getByRole('link',{name:'Volver a informes'}).click(); assert.equal(new URL(page.url()).pathname,routes[0]); await page.goto(url+route); }
        if(i===2) { assert.ok(await page.getByText('Solo consulta.',{exact:false}).count()); assert.equal(await page.locator('form[method="post"]').count(),0); assert.ok(await page.getByText('Retirado',{exact:true}).count()); assert.ok(await page.getByText('motivo<script>',{exact:false}).count()); await page.getByRole('link',{name:/Sala Uno/}).click(); assert.match(page.url(),/id_espacio=1/); await page.goto(url+route); }
        await page.screenshot({path:path.join(dir,name+'-'+['annual','gallery','attendance'][i]+'.png'),fullPage:true});
        const d=await page.evaluate(()=>({viewport:document.documentElement.clientWidth,width:document.documentElement.scrollWidth}));
        assert.ok(d.width<=d.viewport+1,`${name} ${route} document overflow: ${JSON.stringify(d)}`);
        console.log(`PASS ${name} ${route} controls and width`);
      }
      await context.close();
    }
  } finally { if(browser) await browser.close(); server.kill(); await new Promise(resolve=>server.once('exit',resolve)); }
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
