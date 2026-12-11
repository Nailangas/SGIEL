const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
let checks = 0;
function check(value, name) { checks++; assert.ok(value, name); }
function fixture(isMobile) {
  const handlers = new Map();
  function el(name) { return { name, hidden:false, value:'', attrs:{}, scrollTop:0, addEventListener(type, fn) { this[type]=fn; }, setAttribute(k,v) { this.attrs[k]=v; }, focus() { document.activeElement=this; } }; }
  const launcher=el('launcher'), nav=el('nav'), close=el('close'), draft=el('draft'), panel=el('panel'); panel.hidden=true;
  panel.querySelector=()=>close;
  const document={body:{style:{overflow:''}},activeElement:null,getElementById(id){return id==='consultant-panel'?panel:draft;},querySelectorAll(){return [launcher,nav];},addEventListener(type,fn){handlers.set(type,fn);}};
  const window={matchMedia(){return {matches:isMobile};},addEventListener(type,fn){handlers.set(type,fn);}};
  const source=fs.readFileSync('public/consultant.js','utf8');
  vm.runInNewContext(source,{document,window});
  check(!/localStorage|sessionStorage|cookie|fetch\s*\(/.test(source),'no persistence or network');
  check(panel.hidden && !document.activeElement,'initially closed and no focus');
  launcher.click(); check(!panel.hidden && launcher.attrs['aria-expanded']==='true','open');
  draft.value='borrador'; panel.scrollTop=37;
  close.click(); check(panel.hidden && document.activeElement===launcher,'close returns focus');
  nav.click(); check(draft.value==='borrador' && panel.scrollTop===37,'draft and scroll retained');
  handlers.get('keydown')({key:'Escape',preventDefault(){}}); check(panel.hidden && document.activeElement===nav,'escape returns focus to opener');
  launcher.click(); handlers.get('pagehide')(); check(draft.value==='' && panel.hidden,'pagehide clears draft and closes');
  check(document.body.style.overflow==='', 'overflow restored');
}
fixture(false); fixture(true);
console.log(`PASS ${checks}/${checks} checks`);
