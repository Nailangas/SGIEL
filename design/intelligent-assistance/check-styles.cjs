const fs = require('fs');
const path = require('path');
const files = ['01-panel-superpuesto.html', '02-panel-acoplado.html', '03-lanzador-compacto.html'];
let failures = 0, checks = 0;
function check(ok, message) { checks++; if (!ok) { failures++; console.error('FAIL ' + message); } }
// Small deterministic cascade fixture for the simple button selectors used here; not a browser.
function cascade(css, classes, hover, ancestor) {
  const vars = Object.fromEntries([...css.matchAll(/(--[\w-]+)\s*:\s*([^;{}]+);/g)].map(m => [m[1], m[2].trim()]));
  const out = {};
  for (const m of css.matchAll(/([^{}]+)\{([^{}]*)\}/g)) for (const raw of m[1].split(',')) {
    const s = raw.trim(); if (!/^(?:button|\.[\w-]+)(?::hover)?$|^\.compose button(?::hover)?$/.test(s)) continue;
    if (s.startsWith('.compose ') && ancestor !== 'compose') continue;
    const target = s.replace('.compose ', '');
    if (target.startsWith('.') && !classes.includes(target.slice(1).replace(':hover',''))) continue;
    if (target.includes(':hover') && !hover) continue;
    const specificity = (s.match(/\.[\w-]+|:hover/g) || []).length * 10 + (s.match(/\bbutton\b/g) || []).length;
    for (const d of m[2].split(';')) { const i=d.indexOf(':'); if(i<0) continue; const key=d.slice(0,i).trim(); let value=d.slice(i+1).trim().replace(/var\((--[\w-]+)\)/g,(_,v)=>vars[v]||''); if (!out[key] || specificity >= out[key].specificity) out[key]={value,specificity,selector:s}; }
  }
  return out;
}
for (const file of files) {
  const html=fs.readFileSync(path.join(__dirname,file),'utf8'), css=html.match(/<style>([\s\S]*?)<\/style>/)[1];
  for (const [label, classes, ancestor, expected] of [['launcher',['launch','btn-accent'],'','#633078'],['submit',['btn-primary'],'compose','#14361e']]) {
    const x=cascade(css,classes,true,ancestor), bg=x.background?.value, color=x.color?.value;
    console.log(`${file} ${label} hover: background=${bg} (${x.background?.selector}); color=${color} (${x.color?.selector})`);
    check(bg?.toLowerCase()===expected && /^(#fff|#ffffff)$/i.test(color||''), `${file} ${label} hover`);
  }
  check(/class="[^"]*launch[^\"]*btn-accent/.test(html),file+' launcher class');
  check(/class="btn-primary" type="submit"|type="submit" class="btn-primary"/.test(html),file+' submit class');
  check(/\.assistant-head\{background:var\(--ginura-gradient\)/.test(css),file+' light gradient');
  check(/button:focus-visible/.test(css) && /outline:3px solid/.test(css),file+' focus preserved');
  check(/if\(e.key==='Escape'/.test(html) && /id="notes"/.test(html),file+' interactions preserved');
}
console.log(`${checks-failures}/${checks} checks passed`); process.exitCode=failures?1:0;
