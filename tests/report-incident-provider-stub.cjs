'use strict';
// Standalone loopback protocol self-test; never connect before our fixture is READY.
const assert = require('node:assert/strict');
const { spawn } = require('node:child_process');
const net = require('node:net');
const path = require('node:path');
const fixture = path.join(__dirname, 'fixtures', 'report-incident-provider-stub.cjs');
const children = new Set();
const timeout = setTimeout(() => { console.error('FAIL: self-test exceeded 25 seconds'); for (const c of children) c.kill(); process.exit(1); }, 25000);
function start(arg) {
  const child = spawn(process.execPath, [fixture, arg], { stdio: ['ignore', 'pipe', 'pipe'] });
  children.add(child);
  let stdout = '', stderr = '', waiters = [];
  child.stdout.setEncoding('utf8'); child.stderr.setEncoding('utf8');
  child.stdout.on('data', data => { stdout += data; for (const wake of waiters.splice(0)) wake(); });
  child.stderr.on('data', data => { stderr += data; });
  const done = new Promise((resolve, reject) => {
    child.on('error', reject);
    child.on('close', (code, signal) => { children.delete(child); for (const wake of waiters.splice(0)) wake(); resolve({ code, signal }); });
  });
  return { child, done, output: () => ({ stdout, stderr }), async line() {
    while (!stdout.includes('\n')) {
      if (child.exitCode !== null || child.signalCode !== null) throw new Error(`fixture exited before line: ${stderr}`);
      await new Promise(resolve => waiters.push(resolve));
    }
    const i = stdout.indexOf('\n'); const result = stdout.slice(0, i + 1); stdout = stdout.slice(i + 1); return result;
  } };
}
async function request(method, route, body) {
  return new Promise((resolve, reject) => {
    let response = '';
    const socket = net.connect({ host: '127.0.0.1', port: 11434 });
    socket.setEncoding('utf8'); socket.setTimeout(3000, () => socket.destroy(new Error('request timeout')));
    socket.on('connect', () => socket.write(`${method} ${route} HTTP/1.1\r\nHost: 127.0.0.1\r\nContent-Length: ${Buffer.byteLength(body)}\r\nConnection: close\r\n\r\n${body}`));
    socket.on('data', data => { response += data; }); socket.on('end', () => resolve(response)); socket.on('error', reject);
  });
}
(async () => {
  let owner;
  try {
    const invalid = start('0');
    assert.deepEqual(await invalid.done, { code: 1, signal: null });
    assert.deepEqual(invalid.output(), { stdout: '', stderr: 'Usage: node report-incident-provider-stub.cjs <positive request count>\n' });
    owner = start('100');
    const first = await owner.line();
    if (first === 'UNAVAILABLE\n') { await owner.done; throw new Error('UNAVAILABLE: port occupied; no connection attempted'); }
    assert.equal(first, 'READY\n');
    const competing = start('1');
    assert.deepEqual(await competing.done, { code: 2, signal: null });
    assert.deepEqual(competing.output(), { stdout: 'UNAVAILABLE\n', stderr: '' });
    assert.deepEqual(owner.output(), { stdout: '', stderr: '' });
    owner.child.kill(); await owner.done; owner = null;
    const server = start('2'); owner = server;
    const ready = await server.line();
    if (ready === 'UNAVAILABLE\n') { await server.done; throw new Error('UNAVAILABLE: port occupied; no connection attempted'); }
    assert.equal(ready, 'READY\n');
    for (const [method, route, body, status, expectedBody] of [
      ['GET', '/api/tags', '', '200 OK', '{"models":[{"name":"synthetic:latest"}]}'],
      ['POST', '/api/generate', '{"prompt":"synthetic"}', '403 Forbidden', '{"error":"forbidden"}'],
    ]) {
      assert.equal(await request(method, route, body), `HTTP/1.1 ${status}\r\nContent-Type: application/json\r\nContent-Length: ${Buffer.byteLength(expectedBody)}\r\nConnection: close\r\n\r\n${expectedBody}`);
      assert.equal(await server.line(), JSON.stringify({ method, path: route, body }) + '\n');
    }
    assert.deepEqual(await server.done, { code: 0, signal: null });
    assert.deepEqual(server.output(), { stdout: '', stderr: '' }); owner = null;
    console.log('PASS: invalid count, occupied port, 2 responses, 2 records, clean exit');
  } finally {
    if (owner && children.has(owner.child)) { owner.child.kill(); await owner.done; }
    clearTimeout(timeout);
  }
})().catch(error => { console.error('FAIL:', error.stack); process.exitCode = 1; });
