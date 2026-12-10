'use strict';
const fs=require('node:fs'), os=require('node:os'), path=require('node:path'), net=require('node:net');
const assert=require('node:assert/strict'), crypto=require('node:crypto');
const {spawn,spawnSync}=require('node:child_process');
const root=path.resolve(__dirname,'..');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(root,'storage','playwright-browsers');
const {chromium}=require('playwright');
const sha=b=>crypto.createHash('sha256').update(b).digest('hex');
// Public synthetic one-pixel JPEG. APP1 contains TIFF IFD0 -> ExifIFD -> DateTimeOriginal.
const jpeg=Buffer.from('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAgP/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwCwAB//2Q==','base64');
function exif(value) {
 const data=Buffer.alloc(64); data.write('Exif\0\0',0,'binary'); data.write('II',6); data.writeUInt16LE(42,8); data.writeUInt32LE(8,10); data.writeUInt16LE(1,14); data.writeUInt16LE(0x8769,16); data.writeUInt16LE(4,18); data.writeUInt32LE(1,20); data.writeUInt32LE(26,24); data.writeUInt16LE(1,32); data.writeUInt16LE(0x9003,34); data.writeUInt16LE(2,36); data.writeUInt32LE(Buffer.byteLength(value)+1,38); data.writeUInt32LE(44,42); data.write(value,50);
 const h=Buffer.alloc(4); h.writeUInt16BE(0xffe1); h.writeUInt16BE(data.length+2,2); return Buffer.concat([jpeg.subarray(0,2),h,data,jpeg.subarray(2)]);
}
(async()=>{
 const tmp=fs.mkdtempSync(path.join(os.tmpdir(),'sgiel-exif-')); const fixture=path.join(root,'tests/fixtures/post-cut-download-exif.php');
 const payloads=[exif('2026:01:22 12:00:00'),exif('2026:01:08 12:00:00'),Buffer.from([0xff,0xd8,0xff,0xe1,0,20,0x45,0x78,0x69,0x66,0,0]),exif('<img onerror=1>')];
 let server,browser; const env={...process.env,POST_CUT_FIXTURE_DB:path.join(tmp,'fixture.sqlite')};
 try {
  payloads.forEach((b,i)=>fs.writeFileSync(path.join(tmp,`${i+1}.jpg`),b));
  const init=spawnSync('php',[fixture],{cwd:root,env,encoding:'utf8',timeout:5000}); assert.equal(init.status,0,init.stderr);
  const port=await new Promise((resolve,reject)=>{const s=net.createServer(); s.on('error',reject); s.listen(0,'127.0.0.1',()=>{const p=s.address().port;s.close(()=>resolve(p));});});
  server=spawn('php',['-S',`127.0.0.1:${port}`,fixture],{cwd:root,env,stdio:'ignore'}); const origin=`http://127.0.0.1:${port}`;
  let ready=false; for(let i=0;i<50;i++){try{await fetch(origin+'/fixture/state');ready=true;break;}catch{await new Promise(r=>setTimeout(r,50));}} assert.ok(ready,'server ready');
  const request=(query,actor=1)=>fetch(origin+'/memoria-anual/evidencias/descargar'+query,{headers:{'X-Actor':String(actor)},redirect:'manual'});
  const state=async()=>await (await fetch(origin+'/fixture/state')).text(); const before=await state();
  for(const actor of [1,2]) { const r=await request('?id=42&adjunto=1',actor); const b=Buffer.from(await r.arrayBuffer()); assert.equal(r.status,200); assert.equal(sha(b),sha(payloads[0])); assert.equal(r.headers.get('content-type'),'image/jpeg'); assert.equal(r.headers.get('content-length'),String(b.length)); assert.equal(r.headers.get('x-content-type-options'),'nosniff'); assert.match(r.headers.get('content-disposition'),/^attachment; filename="foto1.jpg"/); }
  for(const [query,actor,status] of [['?id=42&adjunto=1',0,303],['?id=42&adjunto=1',3,403],['?adjunto=1',1,400],['?id=42',1,400],['?id=42&adjunto=../1',1,400],['?id=99&adjunto=1',1,404],['?id=42&adjunto=99',1,404]]) { const r=await request(query,actor); assert.equal(r.status,status,`${query} actor ${actor}`); assert.equal(await state(),before); }
  browser=await chromium.launch({headless:true}); const context=await browser.newContext({serviceWorkers:'block'}); const served=[];
  await context.route('**/*',async route=>{const u=new URL(route.request().url()); if(u.origin!==origin) return route.abort(); if(u.pathname==='/memoria-anual/evidencias/descargar') { const id=u.searchParams.get('adjunto'); assert.equal(u.searchParams.get('id'),'42'); const response=await route.fetch(); const body=await response.body(); served.push({id,status:response.status(),sha256:sha(body)}); return route.fulfill({response,body}); } if(u.pathname==='/fixture/gallery') return route.continue(); return route.abort();});
  const page=await context.newPage(); const errors=[]; page.on('pageerror',e=>errors.push(e.message)); await page.goto(origin+'/fixture/gallery');
  await page.waitForFunction(()=>[...document.querySelectorAll('.exif-meta-line')].filter(x=>x.textContent.startsWith('EXIF:')).length===2);
  await page.waitForFunction(()=>[...document.querySelectorAll('.exif-week-count')].map(x=>x.textContent).join(',')==='2,1,0,1,0');
  await page.waitForLoadState('networkidle');
  for(let i=0;i<4;i++) assert.ok(served.filter(x=>x.id===String(i+1)&&x.status===200&&x.sha256===sha(payloads[i])).length>=2,`image and EXIF fetch served bytes ${i+1}`);
  assert.equal(served.length,8);
  const card=id=>page.locator(`.exif-photo-card[data-img-url$="adjunto=${id}"]`);
  assert.ok(await card(1).locator('img').evaluate(img=>img.complete && img.naturalWidth===1 && img.naturalHeight===1),'synthetic JPEG decodes');
  assert.equal(await card(1).locator('.exif-meta-line').innerText(),'EXIF: 2026-01-22'); assert.equal(await card(2).locator('.exif-meta-line').innerText(),'EXIF: 2026-01-08');
  for(const i of [3,4]) assert.match(await card(i).locator('.exif-meta-line').innerText(),/Fecha subida: 2026-01-03/);
  assert.equal(await page.locator('img[src="x"]').count(),0); assert.deepEqual(errors,[]); assert.equal(await state(),before);
  console.log('PASS real controller auth/headers/hash, rejects unchanged state, gallery groups 2,1,0,1,0'); console.log('SERVED DOWNLOADS '+JSON.stringify(served));
  await context.close();
 } finally { if(browser) await browser.close(); if(server){server.kill(); await new Promise(r=>server.once('exit',r));} fs.rmSync(tmp,{recursive:true,force:true}); }
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
