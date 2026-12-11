const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const net = require('node:net');
const { spawn } = require('node:child_process');
const { fixture } = require('./consultant-widget.cjs');

let checks = 0;
function check(value, label) { checks++; assert.ok(value, label); }
const pause = ms => new Promise(resolve => setTimeout(resolve, ms));
async function port() {
  const server = net.createServer();
  await new Promise((resolve, reject) => server.once('error', reject).listen(0, '127.0.0.1', resolve));
  const value = server.address().port;
  await new Promise(resolve => server.close(resolve));
  return value;
}
async function main() {
  const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'consultant-integrated-'));
  let child;
  try {
    const base = `http://127.0.0.1:${await port()}`;
    const log = fs.openSync(path.join(tmp, 'server.log'), 'w');
    child = spawn('php', ['-S', base.slice(7), 'tests/fixtures/consultant-http.php'], {
      cwd: process.cwd(), stdio: ['ignore', log, log],
      env: {...process.env, CONSULTANT_INTEGRATED:'1', CONSULTANT_HTTP_STATE:path.join(tmp,'state.json'), CONSULTANT_HTTP_CALLS:path.join(tmp,'calls.log')}
    });
    fs.closeSync(log);
    let spawnError;
    child.on('error', error => { spawnError = error; });
    let ready = false;
    for (let i=0; i<50; i++) {
      if (spawnError || child.exitCode !== null) break;
      try { await fetch(base + '/SGIEL/consultor-asistente/consultar'); ready = true; break; }
      catch { await pause(50); }
    }
    if (!ready) throw spawnError || Error('Fixture server did not become ready: ' + fs.readFileSync(path.join(tmp,'server.log'),'utf8'));
    let scenario = 'data', actor = '1', hold = false, release;
    const requests = [];
    const f = fixture(false, async (url, options) => {
      requests.push({body:new URLSearchParams(options.body), signal:options.signal});
      const response = await fetch(base + url, {...options, redirect:'manual', headers:{...options.headers,
        'X-Fixture-Actor':actor, 'X-Fixture-Scenario':scenario,
        ...(scenario === 'failure' ? {'X-Fixture-Unavailable':'1'} : {})}});
      if (hold) await new Promise(resolve => { release = resolve; });
      return response;
    });
    f.form.querySelector().value = 'fixture-csrf';
    const submit = async (question, selected) => {
      scenario = selected; f.draft.value = question;
      await f.form.submit({preventDefault(){}});
      return f.conversation.children.at(-1);
    };
    let message = await submit('Buscar Uno', 'data');
    check(f.conversation.children.length === 2, 'real data response rendered');
    check(message.children.some(n => n.name === 'dl' && n.children.some(v => v.textContent === 'Uno')), 'data row rendered');
    check(message.children.some(n => n.textContent.startsWith('Fuentes: ')), 'data source rendered');
    check(message.children.some(n => n.textContent.startsWith('Consultado: ')), 'data timestamp rendered');
    message = await submit('Cuántos alumnos presentes', 'unique');
    check(message.children.some(n => n.textContent.includes('Infantes únicos con presencia registrada: 2.')), 'unique exact count rendered');
    check(message.children.filter(n => n.name === 'dl').length === 2 && message.children.some(n => n.textContent.startsWith('Fuentes: ')), 'unique rows and source rendered');
    f.close.click(); f.launcher.click();
    check(f.conversation.children.length === 4, 'close and reopen retain conversation');
    message = await submit('Cómo tomar asistencia', 'guide');
    check(message.children.some(n => n.textContent.includes('Manual de usuario: 3.2')), 'guide source rendered');
    check(message.children.some(n => n.textContent.includes('Guardar Asistencia')), 'actual guide text rendered');
    check(JSON.parse(requests.at(-1).body.get('context')).length === 4, 'context crosses HTTP on next request');
    message = await submit('Buscar Ana', 'ambiguous');
    check(message.children.filter(n => n.name === 'dl').length === 2, 'ambiguity renders both matches');
    message = await submit('Dominio desconocido', 'unsupported');
    check(message.children.some(n => n.textContent === 'Esta consulta no está soportada.'), 'unsupported response rendered');
    const before = f.conversation.children.length;
    await submit('Fallo', 'failure');
    check(f.draft.value === 'Fallo' && f.conversation.children.length === before && f.status.textContent.includes('No se pudo'), 'backend failure preserves draft and conversation');
    actor = '2'; await submit('Denegado', 'unsupported');
    check(f.draft.value === 'Denegado' && f.conversation.children.length === before && f.status.textContent.includes('No se pudo'), 'authorization failure rendered');
    actor = '1'; scenario = 'unsupported'; hold = true; f.draft.value = 'Pendiente';
    const pending = f.form.submit({preventDefault(){}});
    for (let i=0; i<100 && !release; i++) await pause(20);
    check(typeof release === 'function', 'actual HTTP response received before pagehide');
    f.handlers.get('pagehide')();
    check(requests.at(-1).signal.aborted && f.conversation.children.length === 0 && f.draft.value === '', 'pagehide aborts and clears');
    release(); await pending;
    check(f.conversation.children.length === 0 && f.status.textContent === '', 'late actual response cannot resurrect');
    hold = false; await submit('Nueva página', 'unsupported');
    check(requests.at(-1).body.get('context') === '[]', 'pagehide clears request context');
    console.log(`consultant-integrated: ${checks} checks OK`);
  } finally {
    if (child && child.exitCode === null && child.pid) {
      const exited = new Promise(resolve => child.once('exit', resolve));
      child.kill();
      await Promise.race([exited, pause(2000)]);
      if (child.exitCode === null && child.signalCode === null) { child.kill('SIGKILL'); await exited; }
    }
    fs.rmSync(tmp, {recursive:true, force:true});
  }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
