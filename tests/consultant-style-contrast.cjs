'use strict';
const fs = require('node:fs');
const assert = require('node:assert/strict');
const css = fs.readFileSync('public/consultant.css', 'utf8');
const base = fs.readFileSync('public/style.css', 'utf8');

function rule(source, selector) {
  const escaped = selector.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const match = source.replace(/\/\*[\s\S]*?\*\//g, '').match(new RegExp(`(?:^|})\\s*${escaped}\\s*\\{([^}]*)\\}`));
  assert.ok(match, `missing rule: ${selector}`);
  return Object.fromEntries([...match[1].matchAll(/([\w-]+)\s*:\s*([^;]+)(?:;|$)/g)].map(m => [m[1], m[2].trim()]));
}
const light = rule(base, ':root');
const dark = { ...light, ...rule(base, 'html.dark, body.dark,\nhtml.dark-mode, body.dark-mode') };
function resolve(value, tokens) {
  assert.ok(value, 'missing color');
  return value.replace(/var\((--[\w-]+)\)/g, (_, name) => resolve(tokens[name], tokens));
}
function rgb(value) {
  const match = value.match(/^#([\da-f]{3}|[\da-f]{6})$/i);
  assert.ok(match, `unsupported color ${value}`);
  const hex = match[1].length === 3 ? [...match[1]].map(c => c + c).join('') : match[1];
  return [0, 2, 4].map(i => parseInt(hex.slice(i, i + 2), 16) / 255);
}
function luminance(color) {
  return rgb(color).map(x => x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4)
    .reduce((sum, x, i) => sum + x * [0.2126, 0.7152, 0.0722][i], 0);
}
function check(label, fg, bg, min) {
  const a = luminance(fg), b = luminance(bg);
  const ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
  console.log(`${label}: ${fg} / ${bg} = ${ratio.toFixed(2)}:1`);
  assert.ok(ratio >= min, `${label} must be >= ${min}:1`);
}
// The visual fixture loads style.css before consultant.css; source text sits on a message.
const source = rule(css, '.consultant__message .consultant__source');
const message = rule(css, '.consultant__message');
for (const [name, tokens] of [['light', light], ['dark', dark]]) {
  check(`${name} message source`, resolve(source.color, tokens), resolve(message.background, tokens), 4.5);
}
const submit = rule(css, '.consultant__compose button');
const hover = rule(css, '.consultant__compose button:hover:not(:disabled)');
// Global dark submit and .btn-accent declarations are !important and win the cascade.
function darkGlobal(hovered) {
  const marker = hovered ? 'body.dark-mode .btn-accent:hover' : 'body.dark-mode .btn-accent';
  const start = base.indexOf(marker + ' {');
  assert.ok(start >= 0, `missing global dark rule ${marker}`);
  const declarations = base.slice(start, base.indexOf('}', start));
  const bg = declarations.match(/background:\s*(#[\da-f]+)\s*!important/i);
  const color = declarations.match(/color:\s*(#[\da-f]+)\s*!important/i);
  assert.ok(bg && color, `missing important colors in ${marker}`);
  return { background: bg[1], color: color[1] };
}
const darkNormal = darkGlobal(false), darkHover = darkGlobal(true);
for (const [name, tokens] of [['dark', dark], ['light', light]]) {
  const normal = name === 'dark' ? darkNormal : submit;
  const active = name === 'dark' ? darkHover : { ...submit, ...hover };
  check(`${name} submit normal`, resolve(normal.color, tokens), resolve(normal.background, tokens), 4.5);
  check(`${name} submit hover`, resolve(active.color, tokens), resolve(active.background, tokens), 4.5);
  check(`${name} submit focus`, resolve(normal.color, tokens), resolve(normal.background, tokens), 4.5);
}
const focus = rule(css, '.consultant button:focus-visible,.consultant textarea:focus-visible');
const closeFocus = rule(css, '.consultant .consultant__close:focus-visible');
const launcher = rule(css, '.consultant__launcher');
const launcherHover = rule(css, '.consultant__launcher:hover,.consultant__launcher:focus-visible');
for (const [name, tokens] of [['light', light], ['dark', dark]]) {
  const outline = resolve(focus.outline.split(/\s+/).at(-1), tokens);
  check(`${name} submit focus outline on surface`, outline, resolve(tokens['--surface'], tokens), 3);
  const launcherNormal = name === 'dark' ? darkNormal : launcher;
  const launcherActive = name === 'dark' ? darkHover : launcherHover;
  check(`${name} launcher normal`, resolve(launcherNormal.color, tokens), resolve(launcherNormal.background, tokens), 4.5);
  check(`${name} launcher hover`, resolve(launcherActive.color, tokens), resolve(launcherActive.background, tokens), 4.5);
  const launcherFocused = name === 'dark' ? darkNormal : launcherHover;
  check(`${name} launcher focus`, resolve(launcherFocused.color, tokens), resolve(launcherFocused.background, tokens), 4.5);
  check(`${name} launcher focus outline`, outline, resolve(tokens['--bg'], tokens), 3);
  const closeColor = resolve(closeFocus.outline.split(/\s+/).at(-1), tokens);
  for (const stop of tokens['--ginura-gradient'].match(/#[\da-f]{6}/gi)) {
    check(`${name} close focus at ${stop}`, closeColor, stop, 3);
  }
}
console.log('Static contrast checks passed; browser rendering not verified.');
