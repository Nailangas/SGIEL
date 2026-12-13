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
const input = new Element(), form = new Element(), status = new Element(), image = new Element(), page = new Element();
const made = [], revoked = [];
const urls = {createObjectURL(file) { made.push(file.name); return 'blob:' + made.length; }, revokeObjectURL(url) { revoked.push(url); }};
attach(input, form, status, image, page, urls);
function select(name, type, size) { input.files = [{name, type, size}]; input.fire('change'); }
select('<img>.jpg', 'image/jpeg', 5242880);
assert.equal(status.textContent, '<img>.jpg — 5.00 MiB'); assert.equal(image.src, 'blob:1'); assert.equal(image.hidden, false); assert.equal(input.validity, '');
select('imagen.png', 'image/png', 1);
assert.deepEqual(revoked, ['blob:1']); assert.equal(image.src, 'blob:2');
select('archivo.pdf', 'application/pdf', 5242880);
assert.deepEqual(revoked, ['blob:1', 'blob:2']); assert.equal(image.hidden, true); assert.equal(image.src, ''); assert.equal(status.textContent, 'archivo.pdf — 5.00 MiB');
for (const [name, type, size, message] of [
    ['vacio.png', 'image/png', 0, 'El archivo está vacío.'],
    ['grande.jpg', 'image/jpeg', 5242881, 'El archivo supera el límite de 5 MiB.'],
    ['falso.png', 'application/pdf', 10, 'Elegí un archivo PDF, JPG o PNG válido.'],
    ['otro.gif', 'image/gif', 10, 'Elegí un archivo PDF, JPG o PNG válido.']
]) { select(name, type, size); assert.equal(status.textContent, message); assert.equal(input.validity, message); assert.equal(image.hidden, true); }
select('otra.jpeg', 'image/jpeg', 10); assert.equal(input.validity, ''); assert.equal(image.src, 'blob:3');
form.fire('reset'); assert.equal(input.validity, ''); assert.equal(status.textContent, ''); assert.equal(image.hidden, true); assert.deepEqual(revoked, ['blob:1', 'blob:2', 'blob:3']);
select('otra.png', 'image/png', 10); page.fire('pagehide'); assert.deepEqual(revoked, ['blob:1', 'blob:2', 'blob:3', 'blob:4']);
input.files = []; input.fire('change'); assert.equal(input.validity, ''); assert.equal(status.textContent, '');
console.log('PASS evidence preview: 10 selection/lifecycle scenarios');
