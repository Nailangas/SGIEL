// Validador pasivo y acotado del paquete. No ejecuta SQL ni pretende parsear SQL general.
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(here, '../..');
const read = p => fs.readFileSync(path.join(root, p), 'utf8');
const errors = [];
const assert = (ok, message) => { if (!ok) errors.push(message); };

// El catálogo se extrae solo de la tabla CATALOGO canónica, no de todo el documento.
const backlog = read('docs/backlog-maestro.md');
const catalog = backlog.split('## CATALOGO')[1].split('**Lectura del corte actual:**')[0];
const canonical = new Map([...catalog.matchAll(/^\| (CU\d{2}) \| ([^|]+?) \| (M\d) \| (Completado|Parcial|Pendiente) \|/gm)]
  .map(m => [m[1], { name: m[2].trim(), module: m[3], state: m[4] }]));
assert(canonical.size === 56, `catálogo canónico: esperados 56, obtenidos ${canonical.size}`);

function sourceCases(file) {
  return [...read(file).matchAll(/^\s*\((CU\d{2}) (.+?)(?: \[(Completado|Parcial|Pendiente)\]|\) <<(Completado|Parcial|Pendiente)>>)/gm)]
    .map(m => ({ id: m[1], name: m[2], state: m[3] || m[4] }));
}
function drawioCaseIds(file) {
  return [...read(file).matchAll(/<mxCell id="u(\d{2})"/g)].map(m => `CU${m[1]}`);
}
function actorRole(value) {
  if (/Directora/i.test(value)) return 'Directora';
  if (/Auxiliar/i.test(value)) return 'Auxiliar';
  if (/Personal Voluntario/i.test(value)) return 'Personal';
  if (/Tutor/i.test(value)) return 'Tutor';
  if (/Cron|programad/i.test(value)) return 'Cron';
  if (/Ollama|IA/i.test(value)) return 'Ollama';
  if (/sin sesión/i.test(value)) return 'Persona';
  return value;
}
function sourceActorEdges(file) {
  const text = read(file);
  const aliases = new Map([...text.matchAll(/^actor "([^"]+)" as (\w+)/gm)].map(m => [m[2], actorRole(m[1])]));
  return [...text.matchAll(/^(\w+) -- U(\d{2})$/gm)]
    .filter(m => aliases.has(m[1])).map(m => `${aliases.get(m[1])}:CU${m[2]}`).sort();
}
function drawioActorEdges(file) {
  const text = read(file);
  const actors = new Map([...text.matchAll(/<mxCell id="actor-([^"]+)" value="([^"]+)"/g)].map(m => [m[1], actorRole(m[2])]));
  return [...text.matchAll(/<mxCell id="e\d+"[^>]*source="actor-([^"]+)" target="u(\d{2})"/g)]
    .map(m => `${actors.get(m[1]) || actorRole(m[1])}:CU${m[2]}`).sort();
}
function exactOnce(values, label) {
  const counts = new Map(); values.forEach(v => counts.set(v, (counts.get(v) || 0) + 1));
  assert(values.length === 56 && counts.size === 56 && [...counts.values()].every(n => n === 1), `${label}: no es una cobertura 56/56 única`);
}
const general = sourceCases('docs/diagramas/src/casos-uso-general.puml');
exactOnce(general.map(x => x.id), 'casos generales fuente');
for (const row of general) {
  const expected = canonical.get(row.id);
  assert(expected && expected.name === row.name && expected.state === row.state, `${row.id}: nombre/estado no canónico`);
}
exactOnce(drawioCaseIds('docs/diagramas/drawio/casos-uso-general.drawio'), 'casos generales Draw.io');
let subsystemSource = [], subsystemDrawio = [];
for (let i = 1; i <= 6; i++) {
  const sourceName = fs.readdirSync(path.join(here, 'src')).find(f => f.startsWith(`M${i}-`));
  const drawioName = fs.readdirSync(path.join(here, 'drawio')).find(f => f.startsWith(`M${i}-`));
  const sourcePath = `docs/diagramas/src/${sourceName}`;
  const drawioPath = `docs/diagramas/drawio/${drawioName}`;
  const rows = sourceCases(sourcePath);
  rows.forEach(row => assert(canonical.get(row.id)?.module === `M${i}`, `${row.id}: módulo incorrecto en ${sourceName}`));
  subsystemSource.push(...rows.map(x => x.id)); subsystemDrawio.push(...drawioCaseIds(drawioPath));
  assert(JSON.stringify(sourceActorEdges(sourcePath)) === JSON.stringify(drawioActorEdges(drawioPath)), `M${i}: asociaciones actor-CU difieren entre fuente y Draw.io`);
}
exactOnce(subsystemSource, 'subsistemas fuente'); exactOnce(subsystemDrawio, 'subsistemas Draw.io');

// Igualdad exacta de asociaciones actor-CU en la fuente general y su Draw.io.
const sourceActors = sourceActorEdges('docs/diagramas/src/casos-uso-general.puml');
const drawioActors = drawioActorEdges('docs/diagramas/drawio/casos-uso-general.drawio');
assert(JSON.stringify(sourceActors) === JSON.stringify(drawioActors), 'asociaciones actor-CU difieren entre fuente general y Draw.io');
assert(sourceActors.includes('Tutor:CU03') && !sourceActors.includes('Directora:CU03') && !sourceActors.includes('Auxiliar:CU03'), 'CU03 no conserva actor público/receptor');
assert(sourceActors.includes('Directora:CU55') && sourceActors.includes('Auxiliar:CU55'), 'CU55 debe incluir Directora y Auxiliar');
const m2Actors = sourceActorEdges('docs/diagramas/src/M2-personal-custodia.puml');
assert(m2Actors.includes('Personal:CU13') && m2Actors.includes('Personal:CU14') && !m2Actors.includes('Auxiliar:CU13') && !m2Actors.includes('Auxiliar:CU14'), 'M2 CU13/CU14 deben corresponder solo a Personal Voluntario');

// Bounded extractor: database/schema.sql is the declared cumulative 001–033 result.
const schema = read('database/schema.sql');
const tableBlocks = [...schema.matchAll(/CREATE TABLE\s+`([^`]+)`\s*\(([\s\S]*?)\) ENGINE=/g)].map(m => ({ name: m[1], body: m[2] }));
const tables = tableBlocks.map(t => t.name);
const uniques = tableBlocks.flatMap(table => [...table.body.matchAll(/UNIQUE KEY\s+`([^`]+)`\s*\(([^)]+)\)/g)].map(m => ({
  table: table.name, name: m[1], columns: [...m[2].matchAll(/`([^`]+)`/g)].map(x => x[1])
})));
const compositePks = tableBlocks.flatMap(table => {
  const match = table.body.match(/PRIMARY KEY\s*\(([^)]+)\)/);
  if (!match) return [];
  const columns = [...match[1].matchAll(/`([^`]+)`/g)].map(x => x[1]);
  return columns.length > 1 ? [{ table: table.name, columns }] : [];
});
const fks = [...schema.matchAll(/CONSTRAINT\s+`([^`]+)`\s+FOREIGN KEY\s*\(([^)]+)\)\s+REFERENCES\s+`([^`]+)`\s*\(([^)]+)\)/g)]
  .map(m => ({ name: m[1], child: schema.slice(0, m.index).match(/CREATE TABLE\s+`([^`]+)`\s*\([^]*$/)?.[1], parent: m[3] }));
assert(tables.length === 38 && new Set(tables).size === 38, `DDL: esperadas 38 tablas, obtenidas ${tables.length}/${new Set(tables).size}`);
assert(fks.length === 49 && new Set(fks.map(x => x.name)).size === 49, `DDL: esperadas 49 FK nombradas, obtenidas ${fks.length}`);
const mermaid = read('docs/diagramas/src/der-ddl-declarado.mmd');
const derXml = read('docs/diagramas/drawio/der-ddl-declarado.drawio');
for (const table of tables) {
  assert(mermaid.includes(`  ${table.toUpperCase()} {`), `Mermaid DER omite tabla ${table}`);
  assert(derXml.includes(`id="table-${table}"`), `Draw.io DER omite tabla ${table}`);
}
for (const fk of fks) {
  assert(mermaid.includes(`: "${fk.name}"`), `Mermaid DER omite FK ${fk.name}`);
  assert(derXml.includes(`id="fk-${fk.name}"`), `Draw.io DER omite FK ${fk.name}`);
}
for (const unique of uniques) {
  const tuple = `UNIQUE(${unique.columns.join(',')})`;
  if (unique.columns.length === 1) {
    const entity = mermaid.match(new RegExp(`  ${unique.table.toUpperCase()} \\{([\\s\\S]*?)\\n  \\}`))?.[1] || '';
    const columnLine = entity.split('\n').find(line => new RegExp(`\\s${unique.columns[0]}(?:\\s|$)`).test(line)) || '';
    assert(/\bUK\b/.test(columnLine), `Mermaid DER omite ${unique.table}.${tuple}`);
    const box = derXml.match(new RegExp(`<mxCell id="table-${unique.table}"[\\s\\S]*?</mxCell>`))?.[0] || '';
    assert(new RegExp(`${unique.columns[0]} \\[[^\\]]*\\bUK\\b[^\\]]*\\]`).test(box), `Draw.io DER omite ${unique.table}.${tuple}`);
  } else {
    assert(mermaid.includes(`"${tuple}"`), `Mermaid DER omite tupla ${unique.table}.${tuple}`);
    assert(derXml.includes(tuple), `Draw.io DER omite tupla ${unique.table}.${tuple}`);
    for (const column of unique.columns) {
      const entity = mermaid.match(new RegExp(`  ${unique.table.toUpperCase()} \\{([\\s\\S]*?)\\n  \\}`))?.[1] || '';
      assert(!new RegExp(`\\s${column} [^\\n]*UK`).test(entity), `Mermaid marca falsamente ${unique.table}.${column} como UK independiente`);
    }
  }
}
for (const pk of compositePks) {
  const tuple = `PK(${pk.columns.join(',')})`;
  assert(mermaid.includes(`"${tuple}"`), `Mermaid DER omite PK compuesta ${pk.table}.${tuple}`);
  assert(derXml.includes(tuple), `Draw.io DER omite PK compuesta ${pk.table}.${tuple}`);
}
assert(!/POLIZA_SEGURO\s+[^\n]*ALERTA_SISTEMA/.test(mermaid), 'DER contiene relación FK de póliza a alerta no declarada');

// PHP SimpleXML is the available real XML parser; regexes below only inspect parsed-file invariants.
for (const file of fs.readdirSync(path.join(here, 'drawio')).filter(f => f.endsWith('.drawio'))) {
  const absolute = path.join(here, 'drawio', file);
  try {
    execFileSync('php', ['-r', '$x=simplexml_load_file($argv[1]); if($x===false||$x->getName()!=="mxfile"||count($x->diagram)<1) exit(2);', absolute], { stdio: 'pipe' });
  } catch { errors.push(`${file}: XML no bien formado o raíz/página inválida`); continue; }
  const xml = fs.readFileSync(absolute, 'utf8');
  const ids = [...xml.matchAll(/<mxCell id="([^"]+)"/g)].map(m => m[1]);
  const set = new Set(ids);
  assert(ids.length === set.size, `${file}: IDs mxCell duplicados`);
  for (const edge of xml.matchAll(/<mxCell[^>]+edge="1"[^>]+source="([^"]+)" target="([^"]+)"/g))
    assert(set.has(edge[1]) && set.has(edge[2]), `${file}: endpoint inexistente`);
  assert(!/<image\b|data:image/i.test(xml), `${file}: imagen embebida no editable`);
}

if (errors.length) { console.error(errors.join('\n')); process.exit(1); }
console.log(`PASS: 56 CU; actor parity general+M1–M6; 9 Draw.io XML; ${tables.length} declared tables; ${fks.length} named FK; ${uniques.length} UNIQUE constraints; ${compositePks.length} composite PK`);
