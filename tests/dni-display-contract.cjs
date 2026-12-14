'use strict';
const assert = require('node:assert/strict');
const dni = require('../public/js/dni-display.js');
assert.equal(dni.format('12345678'), '12.345.678');
assert.equal(dni.format('00123456'), '00.123.456');
assert.equal(dni.format(''), '');
assert.equal(dni.format('12.3'), '123');
assert.equal(dni.format(dni.format('12345678')), '12.345.678');
assert.equal(dni.format('A12345678'), 'A12345678');
class Input {
  constructor(value) { this.value = value; this.selectionStart = value.length; this.selectionEnd = value.length; this.listeners = {}; this.form = null; this.name = 'dni'; }
  removeAttribute() {}
  addEventListener(k, f) { this.listeners[k] = f; }
  setSelectionRange(a, b) { this.selectionStart = a; this.selectionEnd = b; }
  event(k) { this.listeners[k]({target:this}); }
}
class Form {
  constructor(input) { this.input = input; input.form = this; this.listeners = {}; }
  addEventListener(k, f) { this.listeners[k] = f; }
  submitData() { const data = {value:this.input.value, set(k,v) { this.value=v; }}; this.listeners.formdata({formData:data}); return data.value; }
}
const input = new Input('01234567'), form = new Form(input);
dni.attach(input);
assert.equal(input.value, '01.234.567');
assert.equal(form.submitData(), '01234567');
input.value='01.2954.567'; input.selectionStart=input.selectionEnd=5; input.event('input');
assert.equal(input.value,'012.954.567'); assert.equal(input.selectionStart,5);
input.value='012.95.567'; input.selectionStart=input.selectionEnd=6; input.event('input');
assert.equal(input.value,'01.295.567'); assert.notEqual(input.selectionStart,input.value.length);
input.value='A12345678'; input.selectionStart=input.selectionEnd=1; input.event('input');
assert.equal(form.submitData(),'A12345678');
input.value='12.345.678'; input.selectionStart=input.selectionEnd=10; input.event('input');
assert.equal(form.submitData(),'12345678');

// Configurable bounds and standalone input without form.
const custom = new Input('123456789');
custom.getAttribute = (k) => k === 'data-dni-min' ? '7' : (k === 'data-dni-max' ? '9' : null);
dni.attach(custom);
assert.equal(custom.maxLength, 11);
assert.equal(custom.value, '123.456.789');
console.log('OK dni display contract');
