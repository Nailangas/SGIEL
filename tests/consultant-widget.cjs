const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
let checks = 0;
function check(value, name) { checks++; assert.ok(value, name); }
function fixture(isMobile, actualFetch) {
  const handlers = new Map(), calls = [], timers = new Map();
  let timerId=0;
  function setTimeoutFake(fn, delay) { const id=++timerId; timers.set(id,{fn,delay}); return id; }
  function clearTimeoutFake(id) { timers.delete(id); }
  let document;
  function el(name) { return { name, hidden:false, value:'', attrs:{}, style:{}, children:[], scrollTop:0, scrollHeight:0, clientHeight:100, textContent:'', disabled:false,
    addEventListener(type, fn) { this[type]=(ev) => fn(ev || { stopPropagation() {} }); }, setAttribute(k,v) { this.attrs[k]=v; }, focus() { document.activeElement=this; },
    appendChild(child) { this.children.push(child); }, replaceChildren() { this.children=[]; },
    set innerHTML(value) { throw Error('innerHTML forbidden'); }
  }; }
  const launcher=el('launcher'), nav=el('nav'), close=el('close'), draft=el('draft'), panel=el('panel'); panel.hidden=true;
  const form=el('form'), send=el('send'), conversation=el('conversation'), status=el('status'), csrf=el('csrf');
  csrf.value='token'; form.action='/SGIEL/consultor-asistente/consultar'; form.querySelector=()=>csrf;
  const elements={'[data-consultant-close]':close,'[data-consultant-form]':form,'[data-consultant-send]':send,'[data-consultant-conversation]':conversation,'[data-consultant-status]':status};
  panel.querySelector=selector=>elements[selector];
  document={body:{style:{overflow:''}},activeElement:null,getElementById(id){return id==='consultant-panel'?panel:draft;},querySelectorAll(){return [launcher,nav];},addEventListener(type,fn){handlers.set(type,fn);},createElement:el};
  const window={innerHeight:800,matchMedia(){return {matches:isMobile};},addEventListener(type,fn){handlers.set(type,fn);}};
  function fetch(url, options) { return actualFetch ? actualFetch(url, options) : new Promise((resolve,reject)=>calls.push({url,options,resolve,reject})); }
  const source=fs.readFileSync('public/consultant.js','utf8');
  vm.runInNewContext(source,{document,window,fetch,AbortController,URLSearchParams,TextEncoder,setTimeout:setTimeoutFake,clearTimeout:clearTimeoutFake});
  check(!/localStorage|sessionStorage|cookie/.test(source),'no persistence');
  check(panel.hidden && !document.activeElement,'initially closed and no focus');
  launcher.click(); check(!panel.hidden && launcher.attrs['aria-expanded']==='true','open');
  draft.value='borrador'; panel.scrollTop=37;
  close.click(); check(panel.hidden && document.activeElement===launcher,'close returns focus');
  nav.click(); check(draft.value==='borrador' && panel.scrollTop===37,'draft and scroll retained');
  handlers.get('keydown')({key:'Escape',preventDefault(){}}); check(panel.hidden && document.activeElement===nav,'escape returns focus to opener');
  launcher.click(); handlers.get('pagehide')(); check(draft.value==='' && panel.hidden,'pagehide clears draft and closes');
  check(document.body.style.overflow==='', 'overflow restored');
  return {form, draft, send, conversation, status, handlers, calls, launcher, close, document, timers};
}
async function main() {
  fixture(false); fixture(true);
  const f=fixture(false); const submit=()=>f.form.submit({preventDefault(){}});
  check(typeof f.form.submit==='function','consultation form is connected');
  f.draft.value='¿Cuántos?'; const first=submit();
  check(f.send.disabled && f.status.textContent==='Consultando…','pending status');
  submit(); check(f.calls.length===1,'duplicate suppressed');
  const call=f.calls[0], body=new URLSearchParams(call.options.body);
  check(call.url==='/SGIEL/consultor-asistente/consultar' && call.options.method==='POST' && call.options.credentials==='same-origin','request endpoint and credentials');
  check(body.get('csrf')==='token' && body.get('question')==='¿Cuántos?' && body.get('context')==='[]','request payload');
  call.resolve({ok:true,redirected:false,headers:{get:()=> 'application/json; charset=UTF-8'},json:async()=>({status:'answer',answer:'<img src=x>',sources:['Manual <script>'],consulted_at:'2026-01-01',rows:[{nombre:'<b>Ana</b>',retirado:false,x:'<b>ignored</b>'}]})});
  await first;
  check(!f.send.disabled && f.draft.value==='' && f.conversation.children.length===2,'success rendered and draft cleared');
  check(f.conversation.children[1].children[1].textContent==='<img src=x>' && f.conversation.children[1].children[3].textContent==='Fuentes: Manual <script>' && f.conversation.children[1].children[4].textContent==='Consultado: 2026-01-01','plain text sources and timestamp');
  check(f.conversation.children[1].children.some(node => node.name === 'dl' && node.children.some(child => child.textContent === '<b>Ana</b>')), 'allowed row displayed as text');
  f.draft.value='siguiente'; const second=submit();
  check(JSON.parse(new URLSearchParams(f.calls[1].options.body).get('context')).length===2,'context sent');
  f.handlers.get('pagehide')();
  check(f.calls[1].options.signal.aborted && !f.draft.value && f.conversation.children.length===0,'pagehide aborts and clears');
  f.calls[1].resolve({ok:true,redirected:false,headers:{get:()=> 'application/json'},json:async()=>({answer:'tardía'})}); await second;
  check(f.conversation.children.length===0 && f.status.textContent==='' && !f.send.disabled,'late response ignored');
  f.draft.value='conservar'; const third=submit();
  check(new URLSearchParams(f.calls[2].options.body).get('context')==='[]','context cleared');
  f.calls[2].resolve({ok:true,redirected:true,headers:{get:()=> 'text/html'}}); await third;
  check(f.draft.value==='conservar' && f.status.textContent.includes('No se pudo') && !f.send.disabled,'session redirect preserves draft');
  const g=fixture(false); const send=()=>g.form.submit({preventDefault(){}});
  const response=(result)=>({ok:true,redirected:false,headers:{get:()=> 'application/json'},json:async()=>result});
  const good=(answer='ok')=>({status:'answer',answer,rows:[],sources:[],consulted_at:null});
  for (let i=0;i<4;i++) {
    g.draft.value='á'.repeat(600); const p=send();
    const request=g.calls[g.calls.length-1];
    request.resolve(response(good('respuesta'))); await p;
  }
  g.draft.value='última'; let p=send();
  let history=JSON.parse(new URLSearchParams(g.calls[4].options.body).get('context'));
  check(history.length===6 && history.every(item=>Buffer.byteLength(item.content)<=1000 && Object.keys(item).join(',')==='role,content'),'bounded six text turns');
  g.calls[4].resolve(response({status:'answer',answer:'Resumen\nnombre: secreto',rows:[{nombre:'<img>',retirado:true,secret:'hidden'}],sources:['javascript:alert(1)','//evil'],consulted_at:'ahora'})); await p;
  let rendered=g.conversation.children[g.conversation.children.length-1];
  check(rendered.children[1].textContent==='Resumen' && rendered.children.some(n=>n.name==='dl' && n.children.some(c=>c.textContent==='Sí')),'rows readable and repeated details omitted');
  check(!rendered.children.some(n=>n.name==='a') && !rendered.children.some(n=>n.name==='dl' && n.children.some(c=>c.textContent==='hidden')),'untrusted links and fields not rendered');
  g.conversation.scrollHeight=1000; g.conversation.clientHeight=100; g.conversation.scrollTop=10;
  g.document.activeElement=g.draft; g.draft.value='lectura'; p=send(); g.calls[5].resolve(response(good())); await p;
  check(g.conversation.scrollTop===10 && g.document.activeElement===g.draft && g.status.textContent.includes('al final'),'no focus or scroll stealing');
  for (const code of [400,403,422,503]) {
    g.draft.value='fallo'; p=send(); g.calls[g.calls.length-1].resolve({ok:false,status:code,redirected:false,headers:{get:()=> 'application/json'}}); await p;
    check(g.draft.value==='fallo' && !g.send.disabled && g.status.textContent.includes('No se pudo'),'HTTP error '+code);
  }
  for (const bad of [null,{...good(),status:'unexpected'},{...good(),rows:Array(101).fill({})},{...good(),sources:[{href:'//evil'}]},{...good(),consulted_at:'x'.repeat(101)}]) {
    g.draft.value='inválida'; p=send(); g.calls[g.calls.length-1].resolve(response(bad)); await p;
    check(g.draft.value==='inválida' && g.status.textContent.includes('No se pudo'),'invalid envelope rejected');
  }
  g.draft.value='json'; p=send(); g.calls[g.calls.length-1].resolve({ok:true,redirected:false,headers:{get:()=> 'application/json'},json:async()=>{throw Error('technical stack');}}); await p;
  check(g.draft.value==='json' && !g.status.textContent.includes('technical'),'malformed JSON sanitized');
  for (const failure of ['timeout','abort']) {
    g.draft.value='conservar'; p=send(); g.calls[g.calls.length-1].reject(new Error(failure)); await p;
    check(g.draft.value==='conservar' && !g.send.disabled && g.status.textContent.includes('No se pudo'),'network '+failure);
  }
  g.draft.value='html'; p=send(); g.calls[g.calls.length-1].resolve({ok:true,redirected:false,headers:{get:()=> 'text/html'}}); await p;
  check(g.draft.value==='html' && g.status.textContent.includes('No se pudo'),'HTML rejected');
  g.draft.value='contexto'; p=send(); history=JSON.parse(new URLSearchParams(g.calls[g.calls.length-1].options.body).get('context'));
  check(history.length===6 && !JSON.stringify(history).includes('secreto') && !JSON.stringify(history).includes('<img>'),'rows excluded from context and failures not stored');
  g.calls[g.calls.length-1].resolve(response(good())); await p;
  const h=fixture(false); h.draft.value='pendiente'; const stalled=h.form.submit({preventDefault(){}});
  check(h.timers.size===1 && [...h.timers.values()][0].delay===130000,'finite 130 second deadline installed');
  const timer=[...h.timers.values()][0]; h.timers.clear(); timer.fn(); await stalled;
  check(!h.send.disabled && h.draft.value==='pendiente' && h.conversation.children.length===0 && h.status.textContent.includes('tiempo'),'timeout unblocks and preserves draft');
  check(h.calls[0].options.signal.aborted,'timeout aborts fetch');
  h.calls[0].resolve(response(good('late'))); await Promise.resolve(); await Promise.resolve();
  check(h.conversation.children.length===0,'late timeout response ignored');
  const retry=h.form.submit({preventDefault(){}});
  check(new URLSearchParams(h.calls[1].options.body).get('context')==='[]','timeout leaves context unchanged');
  h.calls[1].resolve(response(good())); await retry;
  check(h.conversation.children.length===2 && h.timers.size===0,'retry succeeds and clears timer');
  h.draft.value='salir'; h.form.submit({preventDefault(){}});
  check(h.timers.size===1,'pagehide request timer installed'); h.handlers.get('pagehide')();
  check(h.timers.size===0 && h.calls[2].options.signal.aborted,'pagehide clears timer');
  for (const value of [NaN,Infinity,-Infinity]) {
    const x=fixture(false); x.draft.value='consulta'; const pending=x.form.submit({preventDefault(){}});
    x.calls[0].resolve(response({...good(),rows:[{nombre:value}]})); await pending;
    check(x.draft.value==='consulta' && x.conversation.children.length===0 && x.status.textContent.includes('No se pudo'),'nonfinite rejected');
  }
  const x=fixture(false); x.draft.value='consulta'; const invalid=x.form.submit({preventDefault(){}});
  x.calls[0].resolve(response({...good(),rows:[{unknown:Infinity}]})); await invalid;
  check(x.draft.value==='consulta' && x.conversation.children.length===0,'unknown nonfinite rejected');
  console.log(`PASS ${checks}/${checks} checks`);
}
if (require.main === module) main().catch(error=>{console.error(error); process.exitCode=1;});
module.exports = { fixture };
