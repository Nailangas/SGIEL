const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

function setup() {
  const html = fs.readFileSync(path.join(__dirname, '03-lanzador-compacto.html'), 'utf8');
  const script = html.match(/<script>([\s\S]*?)<\/script>/)[1];
  const document = { activeElement: null, handlers: {}, addEventListener(type, fn) { this.handlers[type] = fn; } };
  function element(id) {
    return { id, hidden: false, value: '', textContent: '', children: [], attrs: {}, handlers: {},
      addEventListener(type, fn) { this.handlers[type] = fn; },
      setAttribute(name, value) { this.attrs[name] = value; },
      focus() { document.activeElement = this; },
      append(child) { this.children.push(child); },
      click() { this.handlers.click({ currentTarget: this }); }
    };
  }
  const elements = Object.fromEntries(['assistant', 'trigger', 'close', 'launcher', 'question', 'status', 'log', 'form'].map(id => [id, element(id)]));
  elements.trigger.attrs['aria-expanded'] = elements.launcher.attrs['aria-expanded'] = 'true';
  document.querySelector = selector => elements[selector.slice(1)];
  document.querySelectorAll = () => [];
  document.createElement = () => element('created');
  vm.runInNewContext(script, { document, setTimeout: fn => fn() });
  return { ...elements, document };
}
function state(e, hidden, focus) {
  assert.equal(e.assistant.hidden, hidden);
  assert.equal(e.trigger.attrs['aria-expanded'], String(!hidden));
  assert.equal(e.launcher.attrs['aria-expanded'], String(!hidden));
  assert.equal(e.document.activeElement, focus);
}
test('launcher toggles twice and preserves conversation and draft', () => {
  const e = setup();
  e.question.value = 'Consulta enviada';
  e.form.handlers.submit({ preventDefault() {} });
  const conversation = e.log.children.slice();
  assert.equal(conversation.length, 2);
  e.question.value = 'Borrador pendiente';
  e.close.click();
  state(e, true, e.trigger);
  e.launcher.click();
  state(e, false, e.close);
  e.launcher.click();
  state(e, true, e.launcher);
  e.launcher.click();
  state(e, false, e.close);
  assert.deepEqual(e.log.children, conversation);
  assert.equal(e.question.value, 'Borrador pendiente');
});
test('navigation opener, minimize and Escape retain their focus behavior', () => {
  const e = setup();
  e.close.click();
  state(e, true, e.trigger);
  e.trigger.click();
  state(e, false, e.close);
  e.document.handlers.keydown({ key: 'Escape' });
  state(e, true, e.trigger);
  e.launcher.click();
  e.close.click();
  state(e, true, e.launcher);
  e.launcher.click();
  e.document.handlers.keydown({ key: 'Escape' });
  state(e, true, e.launcher);
});
