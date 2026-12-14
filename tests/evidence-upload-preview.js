'use strict';
const assert = require('node:assert/strict');
const {attach} = require('../public/evidence-upload.js');
class Element {
    constructor() { this.listeners = {}; this.files = []; this.textContent = ''; this.hidden = true; this.validity = ''; this.src = ''; }
    addEventListener(name, fn) { this.listeners[name] = fn; }
    fire(name) { this.listeners[name](); }
    setCustomValidity(value) { this.validity = value; }
    removeAttribute(name) { if (name === 'src') this.src = ''; }
}
const readers = [];
class Reader {
    constructor() { readers.push(this); this.aborted = false; }
    readAsDataURL(file) { this.file = file; }
    abort() { this.aborted = true; }
    load(value) { this.result = value; this.onload(); }
    fail() { this.onerror(); }
}
const input = new Element(), form = new Element(), status = new Element(), image = new Element(), page = new Element();
page.FileReader = Reader;
attach(input, form, status, image, page);
function select(name, type, size) { input.files = [{name, type, size}]; input.fire('change'); return readers.at(-1); }
const first = select('<img>.jpg', 'image/jpeg', 5242880);
assert.equal(status.textContent, '<img>.jpg — 5.00 MiB'); assert.equal(image.hidden, true); assert.equal(input.validity, '');
const second = select('imagen.png', 'image/png', 1);
assert.equal(first.aborted, true); first.load('data:old'); first.fail();
assert.equal(image.hidden, true); assert.equal(status.textContent, 'imagen.png — 0.00 MiB');
second.load('data:new'); assert.equal(image.src, 'data:new'); assert.equal(image.hidden, false);
select('archivo.pdf', 'application/pdf', 5242880);
assert.equal(image.hidden, true); assert.equal(image.src, ''); assert.equal(status.textContent, 'archivo.pdf — 5.00 MiB');
for (const [name, type, size, message] of [
    ['vacio.png', 'image/png', 0, 'El archivo está vacío.'],
    ['grande.jpg', 'image/jpeg', 5242881, 'El archivo supera el límite de 5 MiB.'],
    ['falso.png', 'application/pdf', 10, 'Elegí un archivo PDF, JPG o PNG válido.'],
    ['otro.gif', 'image/gif', 10, 'Elegí un archivo PDF, JPG o PNG válido.']
]) { select(name, type, size); assert.equal(status.textContent, message); assert.equal(input.validity, message); assert.equal(image.hidden, true); }
const failed = select('otra.jpeg', '', 10); failed.fail();
assert.equal(status.textContent, 'otra.jpeg — No se pudo mostrar la vista previa.'); assert.equal(input.validity, ''); assert.equal(image.hidden, true);
const reset = select('reset.png', 'image/png', 10); form.fire('reset'); assert.equal(reset.aborted, true); reset.load('data:stale'); reset.fail();
assert.equal(input.validity, ''); assert.equal(status.textContent, ''); assert.equal(image.hidden, true); assert.equal(image.src, '');
const hiding = select('hide.png', 'image/png', 10); page.fire('pagehide'); assert.equal(hiding.aborted, true); hiding.load('data:stale'); hiding.fail();
assert.equal(status.textContent, ''); assert.equal(image.hidden, true); assert.equal(image.src, '');
input.files = []; input.fire('change'); assert.equal(input.validity, ''); assert.equal(status.textContent, '');
console.log('PASS evidence preview: selection, validation, read errors and lifecycle races');
