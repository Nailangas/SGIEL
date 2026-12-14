const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const events={}; let focused=null;
function element(name){const handlers={};return {name,handlers,attrs:{},classList:{add(){},remove(){},contains(){return false;}},addEventListener(k,f){handlers[k]=f;},setAttribute(k,v){this.attrs[k]=v;},hasAttribute(k){return k in this.attrs;},focus(){focused=name;},getBoundingClientRect(){return {left:0,right:100};},contains(){return false;}};}
const btn=element('trigger'), a=element('first'), b=element('second'), action=element('consultant'), disabled=element('disabled'); disabled.disabled=true;
const dropdown={offsetWidth:250,classList:{add(){},remove(){}},querySelectorAll(sel){return sel==='a[href]'?[a,b]:[a,b,action,disabled].filter(x=>!x.disabled);}};
const item=element('item');item.querySelector=s=>s==='.nav-dropdown-content'?dropdown:btn;
const document={documentElement:{clientWidth:1000},querySelector(){return null;},querySelectorAll(s){return s==='.op-nav-system .nav-item'?[item]:[];},addEventListener(k,f){(events[k]??=[]).push(f);},getElementById(){return null;}};
const window={innerWidth:1000};vm.runInNewContext(fs.readFileSync('public/sgiel-ui.js','utf8'),{document,window,console});window.SgielUI.initNavDropdowns();
function key(target,key){item.handlers.keydown({target,key,preventDefault(){}});}
key(btn,'ArrowDown');assert.equal(focused,'first');key(a,'ArrowDown');assert.equal(focused,'second');key(b,'ArrowDown');assert.equal(focused,'consultant');key(action,'ArrowDown');assert.equal(focused,'first');key(btn,'ArrowUp');assert.equal(focused,'consultant');key(action,'Home');assert.equal(focused,'first');key(a,'End');assert.equal(focused,'consultant');
console.log('PASS 7/7 checks');
