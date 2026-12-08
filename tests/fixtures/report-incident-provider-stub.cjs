'use strict';
/* Synthetic loopback provider. Usage: node report-incident-provider-stub.cjs
 * <positive request count> (safe integer). READY is emitted only after an
 * exclusive listen on 127.0.0.1:11434. An occupied port emits UNAVAILABLE and
 * exits 2 without connecting. Each completed request emits one JSON line with
 * method, path and body. GET /api/tags returns 200; all others return 403.
 * The process exits after the request count or a ten-second deadline. No
 * forwarding or external network access occurs. Terminate the owned process
 * to stop it early.
 */
const http = require('node:http');
const arg = process.argv[2];
if (process.argv.length !== 3 || !/^[1-9]\d*$/.test(arg || '') || !Number.isSafeInteger(Number(arg))) {
  process.stderr.write('Usage: node report-incident-provider-stub.cjs <positive request count>\n');
  process.exit(1);
}
const max = Number(arg);
let count = 0;
const sockets = new Set();
const server = http.createServer((req, res) => {
  let chunks = [];
  req.on('data', chunk => chunks.push(chunk));
  req.on('end', () => {
    if (count >= max) { res.destroy(); return; }
    count++;
    process.stdout.write(JSON.stringify({ method: req.method, path: req.url, body: Buffer.concat(chunks).toString('utf8') }) + '\n');
    const allowed = req.method === 'GET' && req.url === '/api/tags';
    const body = allowed ? '{"models":[{"name":"synthetic:latest"}]}' : '{"error":"forbidden"}';
    res.sendDate = false;
    res.writeHead(allowed ? 200 : 403, { 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(body), Connection: 'close' });
    res.end(body);
    if (count === max) server.close();
  });
});
server.on('connection', socket => { sockets.add(socket); socket.on('close', () => sockets.delete(socket)); });
server.on('error', error => {
  if (error.code === 'EADDRINUSE' || error.code === 'EACCES') { process.stdout.write('UNAVAILABLE\n'); process.exitCode = 2; }
  else { console.error(error); process.exitCode = 1; }
  clearTimeout(deadline);
});
const deadline = setTimeout(() => { server.close(); for (const socket of sockets) socket.destroy(); }, 10000);
server.on('close', () => clearTimeout(deadline));
server.listen({ host: '127.0.0.1', port: 11434, exclusive: true }, () => process.stdout.write('READY\n'));
