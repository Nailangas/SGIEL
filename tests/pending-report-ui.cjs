'use strict';
// Synthetic browser, real PHP view: no controller, private configuration or database.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');
const { spawnSync } = require('node:child_process');
const root = path.resolve(__dirname, '..');
process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(root, 'storage', 'playwright-browsers');
const { chromium } = require('playwright');
const fixture = `<?php
error_reporting(E_ALL);
set_error_handler(function($severity, $message, $file, $line) { throw new ErrorException($message, 0, $severity, $file, $line); });
define('BASE_PATH', '/sgiel');
function escape($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken() { return 'synthetic-csrf'; }
class AnnualReportAI { static function formatPeriodLabel($year, $key, $month) { return (string)$year; } }
$templateKey = 'synthetic'; $month = 0;
$templateMeta = ['periodicidad'=>'Anual', 'destinatario'=>'Institución', 'normativa'=>'Norma', 'label'=>'Memoria', 'short_label'=>'Memoria', 'pdf_title'=>'Memoria', 'default_ddjj'=>false, 'needs_meeting'=>false];
$templatesCatalog = ['synthetic'=>$templateMeta]; $communityGlossary = []; $monthNames = [];
$year = 2026; $report = null; $canDiscard = false; $error = ''; $success = '';
$metrics = ['infantes_matriculados'=>0, 'horas_voluntarias'=>0, 'raciones_comedor'=>0, 'raciones_especiales'=>0];
$_SERVER['REQUEST_URI'] = '/sgiel/memoria-anual';
require 'views/reports/annual.php';`;
const evidenceFixture = `<?php
error_reporting(E_ALL);
set_error_handler(function($severity, $message, $file, $line) { throw new ErrorException($message, 0, $severity, $file, $line); });
define('BASE_PATH', '/sgiel');
function escape($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrfToken() { return 'synthetic-csrf'; }
$id=42; $snapshot=['status'=>'Borrador Preliminar','report_token'=>'r','selection_token'=>'s','selected'=>[]];
$directSnapshot=['report_token'=>'r','selection_token'=>'s','selected'=>[]];
$directSubmitted=null; $directSubmittedIds=[]; $submitted=null; $submittedIds=[]; $attachments=[];
$directAttachments=[];
foreach ([1,2,3,4,5] as $i) $directAttachments[]=['id'=>$i,'filename'=>$i===4 ? '<img src=x onerror=alert(1)>.jpg' : "foto$i.jpg",'mime'=>'image/jpeg','size'=>100,'created_at'=>'2026-01-03 12:00:00'];
$_SERVER['REQUEST_URI']='/sgiel/memoria-anual/evidencias';
require 'views/reports/evidence.php';`;
const insuranceFixture = `<?php
error_reporting(E_ALL);
set_error_handler(function($s,$m,$f,$l){throw new ErrorException($m,0,$s,$f,$l);});
define('BASE_PATH','/sgiel');
function escape($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function csrfToken(){return 'synthetic-csrf';}
$policy=42; $attachments=[['id'=>7,'filename'=>'<img src=x onerror=alert(1)>.pdf','size'=>123,'created_at'=>'<hostile>']];
$_SERVER['REQUEST_URI']='/sgiel/seguros/adjuntos';
require 'views/insurance/attachments.php';`;
const settingsFixture = `<?php
error_reporting(E_ALL);
set_error_handler(function($s,$m,$f,$l){throw new ErrorException($m,0,$s,$f,$l);});
define('BASE_PATH','/sgiel');
function escape($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function csrfToken(){return 'synthetic-csrf';}
$settings=['version'=>9,'disponibilidad_horas_time'=>'12:00']; $ollamaStatus=['models'=>[],'online'=>false];
$_SERVER['REQUEST_URI']='/sgiel/configuracion';
require 'views/settings/index.php';`;
// Minimal synthetic TIFF with a DateTime tag; parser runs unmodified application code.
function exif(date) {
  const b = Buffer.alloc(64); b.writeUInt16BE(0xffd8,0); b.writeUInt16BE(0xffe1,2);
  b.writeUInt16BE(60,4); b.write('Exif',6); b.write('II',12); b.writeUInt16LE(42,14);
  b.writeUInt32LE(8,16); b.writeUInt16LE(1,20); b.writeUInt16LE(0x0132,22);
  b.writeUInt16LE(2,24); b.writeUInt32LE(Buffer.byteLength(date)+1,26); b.writeUInt32LE(26,30);
  b.write(date,38); return b;
}
(async () => {
  const html = spawnSync('php', [], { cwd: root, input: fixture, encoding: 'utf8', timeout: 5000 });
  assert.equal(html.status, 0, `PHP render failed: ${html.stderr}`);
  assert.equal(html.stderr, '', `PHP render warnings: ${html.stderr}`);
  const browser = await chromium.launch({ headless: true });
  let checks = 0;
  const check = (value, message) => { assert.ok(value, message); checks++; console.log('PASS ' + message); };
  try {
    for (const supported of [false, true]) {
      const context = await browser.newContext({ viewport: { width: 1000, height: 800 }, serviceWorkers: 'block' });
      context.setDefaultTimeout(2000);
      const posts = [];
      await context.addInitScript(({ supported }) => {
        delete window.SpeechRecognition; delete window.webkitSpeechRecognition;
        if (supported) {
          window.SpeechRecognition = class {
            constructor() { window.mockRecognition = this; this.starts = 0; this.stops = 0; this.results = []; }
            start() { this.starts++; if (!window.silentStart) this.onstart(); }
            stop() { this.stops++; this.onend(); }
            result(text) { const i = this.results.length; this.results.push(Object.assign([{ transcript: text }], { isFinal: true })); this.onresult({ resultIndex: i, results: this.results }); }
            error() { this.onerror({ error: 'not-allowed' }); }
          };
        }
      }, { supported });
      await context.route('**/*', route => {
        const req = route.request(), url = new URL(req.url());
        if (req.method() === 'POST') posts.push(req.url());
        if (url.origin !== 'http://fixture.invalid') return route.abort();
        if (url.pathname === '/sgiel/memoria-anual') return route.fulfill({ contentType: 'text/html', body: html.stdout });
        if (url.pathname === '/sgiel/public/sgiel-ui.js' || url.pathname === '/sgiel/public/theme.js') return route.fulfill({ contentType: 'application/javascript', body: fs.readFileSync(path.join(root, url.pathname.slice('/sgiel/'.length))) });
        return route.abort();
      });
      const page = await context.newPage();
      await page.goto('http://fixture.invalid/sgiel/memoria-anual');
      const notes = page.locator('#txt-notas-crudas'), button = page.locator('#btn-voice-dictation');
      check(await page.locator('#voice-local-check').count() === 1, 'control explícito de español local disponible');
      await notes.fill('Notas previas');
      await button.click();
      if (!supported) {
        check((await page.locator('#sgiel-modal-body').innerText()).includes('También podés escribir o pegar tus notas'), 'sin API se informa la alternativa manual');
        await page.locator('#sgiel-modal-close-btn').click();
        await notes.fill('Edición manual');
        check(await notes.inputValue() === 'Edición manual', 'sin API se puede editar manualmente');
      } else {
        await page.evaluate(() => mockRecognition.onresult({resultIndex:0, results:[Object.assign([{transcript:'frase sensible privada'}], {isFinal:false})]}));
        check((await page.locator('#voice-trace').inputValue()).includes('result count=1 final=false') && !(await page.locator('#voice-trace').inputValue()).includes('frase sensible privada'), 'diagnóstico registra resultado sin transcripción');
        await page.evaluate(() => { mockRecognition.onsoundstart(); mockRecognition.onsoundend(); mockRecognition.onaudioend(); mockRecognition.onnomatch(); });
        check(await page.evaluate(() => ['startattempt','start','soundstart','soundend','audioend','nomatch'].every(x => document.querySelector('#voice-trace').value.includes(x))), 'diagnóstico registra secuencia de eventos');
        await page.evaluate(() => { Object.defineProperty(navigator, 'clipboard', {value:{writeText:()=>Promise.reject(new Error('denied'))}, configurable:true}); });
        await page.locator('#voice-trace-details summary').click(); await page.locator('#voice-copy').click();
        check((await page.locator('#voice-copy-status').innerText()).includes('manualmente') && await page.evaluate(() => document.activeElement.id === 'voice-trace'), 'copia denegada selecciona texto');
        await page.evaluate(() => mockRecognition.onresult({resultIndex:0, results:[Object.assign([{transcript:'avance'}], {isFinal:false})]}));
        check((await page.locator('#voice-interim').innerText()).includes('avance'), 'resultado interino visible antes del final');
        check(await page.evaluate(() => mockRecognition.lang === 'es-AR' && mockRecognition.continuous === true && mockRecognition.interimResults === true && mockRecognition.starts === 1), 'inicio configura reconocimiento es-AR continuo');
        check((await page.locator('#voice-btn-label').innerText()) === 'Detener dictado' && (await page.locator('#voice-btn-badge').innerText()) === 'Grabando', 'inicio muestra estado de grabación');
        await page.evaluate(() => mockRecognition.result('texto dictado'));
        check(await notes.inputValue() === 'Notas previas texto dictado', 'dictado se agrega a las notas existentes');
        await page.evaluate(() => mockRecognition.result('<img src=x onerror=alert(1)>'));
        check((await notes.inputValue()) === 'Notas previas texto dictado <img src=x onerror=alert(1)>' && await page.locator('img[src="x"]').count() === 0, 'transcripción HTML permanece texto plano');
        await button.click();
        check(await page.evaluate(() => mockRecognition.stops === 1 && !window._sgielVoiceActive) && (await page.locator('#voice-btn-label').innerText()) === 'Dictar por voz (Micrófono)' && (await page.locator('#voice-btn-badge').innerText()) === 'es-AR', 'detener restaura estado inactivo');
        await notes.fill('Manual después de detener');
        check(await notes.inputValue() === 'Manual después de detener', 'edición manual tras detener');
        await button.click();
        await page.evaluate(() => mockRecognition.error());
        check(await page.evaluate(() => !window._sgielVoiceActive) && (await page.locator('#voice-btn-label').innerText()) === 'Dictar por voz (Micrófono)' && (await page.locator('#voice-btn-badge').innerText()) === 'es-AR', 'error restaura estado inactivo');
        check((await page.locator('#voice-status').innerText()).includes('denegado'), 'permiso denegado explicado');
        await notes.fill('Manual después del error');
        check(await notes.inputValue() === 'Manual después del error', 'edición manual tras error');
        await button.click();
        await page.evaluate(() => { window.oldRec = mockRecognition; oldRec.onerror({error:'network'}); });
        check((await page.locator('#voice-status').innerText()).includes('red') && await button.isEnabled(), 'error de red permite reintento');
        check(await page.locator('#voice-trace-details').evaluate(e => e.open) && (await page.locator('#voice-trace').inputValue()).includes('error code=network'), 'error abre diagnóstico con código exacto');
        await button.click();
        await page.evaluate(() => oldRec.onend());
        check(await page.evaluate(() => window._sgielVoiceActive), 'onend tardío no cancela reintento');
        check(!(await page.locator('#voice-trace').inputValue()).includes('code=network'), 'reintento inicia nueva traza');
        await page.evaluate(() => mockRecognition.onaudiostart());
        check((await page.locator('#voice-status').innerText()).includes('Audio'), 'audio iniciado visible');
        await page.evaluate(() => mockRecognition.onspeechstart());
        check((await page.locator('#voice-status').innerText()).includes('Voz detectada'), 'voz detectada visible');
        await page.evaluate(() => mockRecognition.onspeechend());
        check((await page.locator('#voice-status').innerText()).includes('Procesando'), 'procesamiento visible');
        await page.evaluate(() => mockRecognition.onend());
        check((await page.locator('#voice-status').innerText()).includes('sin texto'), 'fin sin resultado no declara éxito');
        check((await page.locator('#voice-trace').inputValue()).includes('end') && await page.locator('#voice-trace-details').evaluate(e => e.open), 'fin sin resultado conserva y abre traza');
        await button.click(); await page.evaluate(() => { for (let i=0;i<70;i++) mockRecognition.onsoundstart(); });
        check((await page.locator('#voice-trace').inputValue()).split('\n').filter(x => /\+\d+ms /.test(x)).length === 60, 'traza limitada a 60 eventos'); await button.click();
        await button.click(); await page.evaluate(() => mockRecognition.onerror({error:'no-speech'}));
        check((await page.locator('#voice-status').innerText()).includes('No se detectó voz') && await button.isEnabled(), 'sin voz permite reintento');
        await button.click();
        await page.evaluate(() => { window.stoppedRec = mockRecognition; mockRecognition.result('final'); mockRecognition.onresult({resultIndex:0, results:mockRecognition.results}); });
        check(await notes.inputValue() === 'Manual después del error final', 'resultado final duplicado no se agrega');
        await button.click();
        await page.evaluate(() => stoppedRec.result('fantasma'));
        check(await notes.inputValue() === 'Manual después del error final', 'resultado tardío tras detener se ignora');
        await page.clock.install();
        await page.clock.pauseAt(await page.evaluate(() => Date.now()));
        await page.evaluate(() => { window.silentStart = true; });
        await button.click();
        await page.evaluate(() => { window.timedOutRec = mockRecognition; });
        check((await page.locator('#voice-status').innerText()).includes('Iniciando') && (await page.locator('#voice-btn-label').innerText()) === 'Detener dictado', 'inicio sin eventos muestra espera y permite detener');
        await page.clock.fastForward(9999);
        check(await page.evaluate(() => window._sgielVoiceActive), 'inicio espera antes del límite');
        await page.clock.fastForward(1);
        check((await page.locator('#voice-status').innerText()).includes('No inició el reconocimiento') && await button.isEnabled() && (await page.locator('#voice-btn-label').innerText()) === 'Dictar por voz (Micrófono)' && (await page.locator('#voice-btn-badge').innerText()) === 'es-AR' && await page.evaluate(() => !window._sgielVoiceActive && timedOutRec.stops === 1), 'timeout cancela y habilita reintento con mensaje');
        await page.evaluate(() => timedOutRec.result('tardío'));
        check(await notes.inputValue() === 'Manual después del error final' && posts.length === 0, 'resultado tras timeout no agrega texto ni envía POST');
        await page.evaluate(() => { window.silentStart = false; });
        await button.click();
        await page.evaluate(() => mockRecognition.result('reintento'));
        check(await page.evaluate(() => mockRecognition !== timedOutRec && window._sgielVoiceActive) && await notes.inputValue() === 'Manual después del error final reintento', 'nueva instancia acepta resultado tras timeout');
        await button.click();
      }
      check(posts.length === 0, 'dictado y edición no envían POST');
      await context.close();
    }
    for (const scenario of ['ar', 'es', 'downloadable', 'denied', 'reject', 'downloading', 'unsupported', 'noinstall', 'checkreject']) {
      const context = await browser.newContext({serviceWorkers:'block'});
      context.setDefaultTimeout(2000);
      await context.addInitScript(scenario => {
        delete window.webkitSpeechRecognition;
        window.calls = []; window.installCalls = []; window.starts = [];
        class Recognition {
          constructor() { this.processLocally = false; }
          start() { window.activeRecognition = this; window.starts.push({lang:this.lang, local:this.processLocally}); this.onstart(); }
          stop() { this.onend(); }
        }
        if (scenario !== 'unsupported') Recognition.available = async options => {
          window.calls.push(options);
          if (scenario === 'checkreject') throw Error('synthetic');
          const lang = options.langs[0];
          if (scenario === 'ar' && lang === 'es-AR' || scenario === 'es' && lang === 'es-ES') return 'available';
          if (['downloadable','denied','reject','noinstall'].includes(scenario) && lang === 'es-AR') return 'downloadable';
          if (scenario === 'downloading' && lang === 'es-AR') return 'downloading';
          return 'unavailable';
        };
        if (scenario !== 'noinstall') Recognition.install = options => {
          window.installCalls.push(options);
          return scenario === 'reject' ? Promise.reject(Error('synthetic')) : Promise.resolve(scenario !== 'denied');
        };
        window.SpeechRecognition = Recognition;
      }, scenario);
      await context.route('**/*', route => {
        const url = new URL(route.request().url());
        if (url.origin === 'http://fixture.invalid' && url.pathname === '/sgiel/memoria-anual') return route.fulfill({contentType:'text/html',body:html.stdout});
        return route.abort();
      });
      const p = await context.newPage(); await p.goto('http://fixture.invalid/sgiel/memoria-anual');
      await p.locator('#voice-local-check').click();
      await p.waitForFunction(() => !document.querySelector('#voice-local-status').textContent.includes('Comprobando'));
      const info = p.locator('#voice-local-status'), mic = p.locator('#btn-voice-dictation');
      check(await p.locator('#voice-mode').inputValue() === 'local' && await p.evaluate(() => installCalls.length === 0), scenario + ': comprobación explícita sin instalación');
      if (scenario === 'ar' || scenario === 'es') {
        const lang = scenario === 'ar' ? 'es-AR' : 'es-ES';
        check((await info.innerText()).includes(lang) && await p.evaluate(lang => calls.every(x => x.processLocally === true) && calls.at(-1).langs[0] === lang, lang), scenario + ': idioma preparado y consulta local');
        await mic.click();
        check(await p.evaluate(lang => starts.length === 1 && starts[0].lang === lang && starts[0].local === true, lang) && (await p.locator('#voice-trace').inputValue()).includes('processLocally efectivo: true'), scenario + ': inicio local y traza');
        await p.evaluate(() => activeRecognition.onerror({error:'network'}));
        check((await p.locator('#voice-status').innerText()).includes('no se cambió') && await p.evaluate(() => starts.length === 1 && !window._sgielVoiceActive), scenario + ': error local sin fallback');
        await mic.click();
        await p.locator('#voice-mode').selectOption('browser');
        check(await p.evaluate(() => !window._sgielVoiceActive), scenario + ': cambio de modo detiene reconocimiento');
      } else {
        await mic.click();
        check(await p.evaluate(() => starts.length === 0) && (await p.locator('#voice-status').innerText()).includes('Comprobá'), scenario + ': no inicia ni recurre a nube');
        if (['downloadable','denied','reject'].includes(scenario)) {
          check(await p.locator('#voice-local-install').isVisible() && (await info.innerText()).includes('700 MB'), scenario + ': aviso antes de solicitud');
          await p.locator('#voice-local-install').click();
          await p.waitForFunction(() => !document.querySelector('#voice-local-status').textContent.includes('Solicitud enviada'));
          check(await p.evaluate(() => installCalls.length === 1 && installCalls[0].processLocally && installCalls[0].langs[0] === 'es-AR') && await p.evaluate(() => starts.length === 0), scenario + ': solo gesto explícito solicita modelo sin micrófono');
          if (scenario === 'denied' || scenario === 'reject') {
            check((await info.innerText()).includes(scenario === 'denied' ? 'no se instaló' : 'Falló') && await p.locator('#voice-local-check').isEnabled(), scenario + ': fallo visible y reintento');
          }
        } else check(await p.locator('#voice-local-install').isHidden(), scenario + ': sin botón de instalación');
        if (scenario === 'unsupported' || scenario === 'noinstall') check((await info.innerText()).includes(scenario === 'unsupported' ? 'available: no' : 'install: no'), scenario + ': capacidades explícitas');
      }
      await context.close();
    }
    const rendered = spawnSync('php', [], { cwd: root, input: evidenceFixture, encoding: 'utf8', timeout: 5000 });
    assert.equal(rendered.status, 0, `evidence render failed: ${rendered.stderr}`);
    assert.equal(rendered.stderr, '', `evidence render warnings: ${rendered.stderr}`);
    const context = await browser.newContext({ serviceWorkers: 'block' });
    context.setDefaultTimeout(2000);
    const posts = [], requests = [], errors = [], servedDownloads = [];
    await context.route('**/*', route => {
      const req = route.request(), url = new URL(req.url()); requests.push(req.url());
      if (req.method() === 'POST') posts.push(req.url());
      if (url.origin !== 'http://fixture.invalid') return route.abort();
      if (url.pathname === '/sgiel/memoria-anual/evidencias') return route.fulfill({contentType:'text/html',body:rendered.stdout});
      if (url.pathname === '/sgiel/public/sgiel-ui.js' || url.pathname === '/sgiel/public/theme.js') return route.fulfill({contentType:'application/javascript',body:fs.readFileSync(path.join(root,url.pathname.slice('/sgiel/'.length)))});
      if (url.pathname === '/sgiel/memoria-anual/evidencias/descargar' && url.searchParams.get('id') === '42') {
        const id = url.searchParams.get('adjunto');
        const payloads = {'1':exif('2026:01:22 12:00:00'),'2':Buffer.from('not a jpeg'),'3':Buffer.from([0xff,0xd8,0xff,0xe1,0,20,0x45,0x78,0x69,0x66,0,0]),'4':exif('<img onerror=alert(1)>'),'5':exif('2026:01:08 12:00:00')};
        if (payloads[id]) {
          servedDownloads.push({ id, sha256: createHash('sha256').update(payloads[id]).digest('hex') });
          return route.fulfill({contentType:'image/jpeg',body:payloads[id]});
        }
      }
      return route.abort();
    });
    const page = await context.newPage(); page.on('pageerror', e => errors.push(e.message));
    await page.goto('http://fixture.invalid/sgiel/memoria-anual/evidencias');
    await page.waitForFunction(() => document.querySelectorAll('.exif-meta-line')[0] && [...document.querySelectorAll('.exif-meta-line')].filter(x => x.textContent.startsWith('EXIF:')).length === 2);
    await page.waitForFunction(() => [...document.querySelectorAll('.exif-meta-line')].filter(x => x.textContent.startsWith('EXIF:')).length === 2);
    const expectedPayloads = {'1':exif('2026:01:22 12:00:00'),'2':Buffer.from('not a jpeg'),'3':Buffer.from([0xff,0xd8,0xff,0xe1,0,20,0x45,0x78,0x69,0x66,0,0]),'4':exif('<img onerror=alert(1)>'),'5':exif('2026:01:08 12:00:00')};
    check(Object.keys(expectedPayloads).every(id => servedDownloads.some(entry => entry.id === id && entry.sha256 === createHash('sha256').update(expectedPayloads[id]).digest('hex'))), 'interceptor sirve los cinco adjuntos con SHA-256 esperado');
    console.log('SERVED DOWNLOADS ' + JSON.stringify(servedDownloads));
    const card = id => page.locator(`.exif-photo-card[data-img-url$="adjunto=${id}"]`);
    check(await page.locator('.exif-week-col').count() === 5 && JSON.stringify(await page.locator('.exif-week-count').allTextContents()) === JSON.stringify(['3','1','0','1','0']), 'galería agrupa EXIF y conserva fecha de carga');
    check(await card(1).locator('.exif-meta-line').innerText() === 'EXIF: 2026-01-22' && await card(5).locator('.exif-meta-line').innerText() === 'EXIF: 2026-01-08', 'leyendas muestran fecha EXIF');
    check((await card(2).locator('.exif-meta-line').innerText()).includes('2026-01-03') && (await card(3).locator('.exif-meta-line').innerText()).includes('2026-01-03') && errors.length === 0, 'bytes inválidos conservan fecha y no causan error visible');
    check(await page.locator('img[src="x"]').count() === 0 && (await card(4).innerText()).includes('<img src=x onerror=alert(1)>') && (await card(4).locator('.exif-meta-line').innerText()).includes('Fecha subida'), 'metadatos y nombre hostiles no ejecutan HTML');
    check(await page.locator('.exif-photo-card a[target="_blank"][rel="noopener"]').count() === 5 && await page.locator('.exif-photo-card img[src^="/sgiel/memoria-anual/evidencias/descargar?id=42&adjunto="]').count() === 5, 'enlaces e imágenes usan descarga protegida');
    check(posts.length === 0 && requests.every(url => new URL(url).origin === 'http://fixture.invalid'), 'galería sin POST ni red externa');
    await context.close();
    const fixtures = {};
    for (const [name, input] of Object.entries({insurance:insuranceFixture, settings:settingsFixture})) {
      const result = spawnSync('php', [], {cwd:root,input,encoding:'utf8',timeout:5000});
      assert.equal(result.status,0,`${name}: ${result.stderr}`); assert.equal(result.stderr,''); fixtures[name]=result.stdout;
    }
    const ui02 = spawnSync('php',['tests/ui02-markup.php','--render','mixed'],{cwd:root,encoding:'utf8',timeout:5000});
    assert.equal(ui02.status,0,ui02.stderr); assert.equal(ui02.stderr,'');
    const ctx = await browser.newContext({viewport:{width:360,height:800},serviceWorkers:'block'});
    await ctx.route('**/*', route => {
      const u = new URL(route.request().url());
      if (u.origin !== 'http://fixture.invalid') return route.abort();
      if (u.pathname === '/insurance') return route.fulfill({contentType:'text/html',body:fixtures.insurance});
      if (u.pathname === '/settings') return route.fulfill({contentType:'text/html',body:fixtures.settings});
      if (u.pathname === '/assignment') return route.fulfill({contentType:'text/html',body:ui02.stdout});
      const assets = ['/sgiel/public/style.css','/sgiel/public/operational-overview.css','/sgiel/public/assignments-ui.css','/sgiel/public/theme.js','/sgiel/public/sgiel-ui.js'];
      if (assets.includes(u.pathname)) return route.fulfill({contentType:u.pathname.endsWith('.css')?'text/css':'application/javascript',body:fs.readFileSync(path.join(root,u.pathname.slice('/sgiel/'.length)))});
      return route.abort();
    });
    const p = await ctx.newPage();
    await p.goto('http://fixture.invalid/insurance');
    check(await p.locator('a[href="/sgiel/seguros/adjuntos/descargar?id=42&adjunto=7"]').count() === 1 && (await p.locator('main.container').innerText()).includes('<img src=x onerror=alert(1)>.pdf') && await p.locator('img[src="x"]').count() === 0 && (await p.locator('main.container').innerText()).includes('<hostile>'), 'seguro descarga protegida y escapa nombre y fecha');
    check(await p.locator('form[action="/sgiel/seguros/adjuntos?id=42"][method="post"][enctype="multipart/form-data"] input[name="csrf"][value="synthetic-csrf"]').count() === 1 && await p.locator('input[name="archivo"][accept=".pdf,.jpg,.jpeg,.png"][required]').count() === 1, 'seguro carga conserva ruta y CSRF');
    check(await p.locator('form[action*="eliminar"]').count() === 0, 'seguro no inventa formulario de eliminación');
    await p.goto('http://fixture.invalid/settings');
    check(await p.locator('.sgiel-settings-actions a[href="/sgiel/auditoria"]').count() === 1 && await p.locator('form[method="post"][action="/sgiel/configuracion"] input[name="csrf"][value="synthetic-csrf"]').count() === 1 && await p.locator('input[name="version"][value="9"]').count() === 1, 'configuración enlaza auditoría y preserva POST con CSRF y versión');
    await p.goto('http://fixture.invalid/assignment');
    const scriptPolicy = input => spawnSync('php',['tests/ui02-markup.php','--check-scripts'],{cwd:root,input,encoding:'utf8',timeout:5000});
    const policyCheck = (input, expected, label) => {
      const result = scriptPolicy(input);
      check(result.status === expected && result.stdout === '' && result.stderr === '', label);
    };
    policyCheck(ui02.stdout, 0, 'UI02 real acepta solo scripts compartidos conocidos');
    policyCheck(ui02.stdout.replace('</body>', '<script>window.rogue=1</script></body>'), 1, 'UI02 rechaza inline ajeno fuera de main');
    policyCheck(ui02.stdout.replace('</body>', '<script src="/rogue.js"></script></body>'), 1, 'UI02 rechaza externo ajeno');
    policyCheck(ui02.stdout.replace('</body>', '<script src="/sgiel/public/sgiel-ui.js"></script></body>'), 1, 'UI02 rechaza duplicado compartido');
    await ctx.close();
    console.log(`CHECKS ${checks} FAILURES 0`);
  } finally { await browser.close(); }
})().catch(e => { console.error(e.stack); process.exitCode = 1; });
