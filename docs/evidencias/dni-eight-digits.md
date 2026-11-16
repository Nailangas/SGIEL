# T34 / S66 — DNI de ocho dígitos

Regla de entrada: **El DNI debe contener exactamente 8 dígitos.** Solo ASCII `0`–`9`, como string; `01234567` y `00000000` son válidos por formato. No se aceptan espacios (ni se recortan), signos, puntos, letras, dígitos Unicode, enteros o arrays. No hay mínimo numérico, padding ni conversión a entero.

Se aplica en altas/ediciones existentes de personal, tutores e infantes, alta integral y espera, consultas por DNI completo y kiosco. Búsquedas vacías conservan el listado; no se elimina una búsqueda parcial: los SQL inspeccionados ya usaban igualdad exacta de DNI. IDs y nacimiento mantienen sus reglas. Tutor ya seleccionado por ID no requiere reingresar DNI vacío; si se proporciona uno, debe ser válido.

HTML usa texto, teclado numérico, pattern `[0-9]{8}`, minlength/maxlength8 y ayuda title; required solo donde ya existía. El teclado del kiosco lee `active.maxLength` del HTML, por lo que el límite efectivo cambia a8 sin tocar JS. PIN4, modal, reset3000/foco y guarda de envío duplicado no cambian.

No se migran, rellenan ni reescriben documentos históricos. Lecturas/render de filas existentes se conservan; una futura edición debe ingresar un DNI válido. No se cambia semilla ni archivo privado. Los mensajes genéricos existentes de alta/edición y kiosco se conservan; búsquedas tutor/infante devuelven422 con la regla exacta, personal400 con su respuesta existente. No se revela identidad mediante el error de formato del kiosco.

## Continuación de diagnóstico — DNI GREEN, preservación DOB fallida

Nueva continuidad humana «autorizo, continua», diagnóstico readonly y máximo UNA corrección de expectativa si se confirma desajuste sintético. Causa de los seis fallos del loop controlador (ordinales1–6): MatriculationController ahora conserva mat_create_old con campos string raw, además del mismo mat_create_error; la fixture comparaba sesión solo con error. DNI recibido sigue sin trim/cast y se rechaza antes de transacción. Se ajustó exclusivamente sesión esperada al borrador exacto y se reforzó cero consultas/transacción;273 checks, status303, cuerpo vacío, redirect/error y snapshot completo conservados.

Única ejecución GREEN `php tests/dni-contract.php`: exit0, stdout `CHECKS 273 FAILURES 0`, sin diagnósticos stderr observados. `php tests/seed-disposable.php`: exit0, stdout `PASS 184 checks`, stderr vacío. Preservación `php tests/infant-birth-date.php`: exit1, stdout `CHECKS 24 FAILURES 8`, fallan seis create rejects y dos create accepts, restantes16 PASS; sin diagnósticos stderr observados. STOP al fallo: no se diagnosticó ni corrigió DOB; UI01/lint/diff no ejecutados. Nueva corrección de expectativa1/1 consumida,0 restante; productivo1/1 y reparación turno1/1 anteriores siguen agotados sin reset. DNI ya tiene GREEN local, pero preservación actual impide completar entrega. Padre debe coordinar continuación; no cierre CU, ningún cambio productivo ni temporales propios.

## Reparación de fixture posterior — STOP histórico

Continuidad humana «autorizo, continua» concedió UNA reparación nueva solo de fixture, sin reiniciar el1/1 productivo agotado. RED comunicado por el padre: php tests/dni-contract.php exit255, PDO no such column:e.turno; no reejecutado por el escritor. Inspección confirmó SELECT e.turno actual y columna ausente en fixture. Se agregó únicamente turno TEXT NOT NULL con CHECK Manana/Tarde, equivalente al enum canónico; tabla sintética sin filas existentes,273 aserciones sin cambios.

Única ejecución posterior `php tests/dni-contract.php`: exit1, stdout `CHECKS 273 FAILURES 6` (267 PASS); los seis fallos son `integral controller preserves raw DNI; exact redirect/session; no tutor/infant writes`. Sin warnings/diagnósticos stderr observados. La columna faltante ya no impide el recorrido, pero NO hay GREEN del árbol actual. STOP inmediato: no diagnóstico/fix/retry adicional; nueva reparación1/1 consumida,0 restante; histórico productivo1/1 intacto. Seed184/DOB24/UI01 42 y lint/diff no reejecutados en esta reparación por mandato STOP al siguiente fallo; resultados históricos debajo no sustituyen validación actual. Padre debe delimitar cualquier continuación; sin cierre CU.

## Evidencia del escritor

- `php tests/dni-contract.php`: RED exit1, `CHECKS 232 FAILURES 170` (62 PASS); warning observado de conversión array→string en InfantMatriculation previo. GREEN inicial232/0 exit0; ampliación de comprobaciones de controladores256/0 exit0, sin diagnósticos observados.
- `php tests/infant-birth-date.php`:24/0 exit0. Solo DNI sintético actualizado; aserciones originales intactas.
- `php tests/ui01-markup.php`:42/0 exit0. Solo expectativa antigua DNI actualizada; PIN/POST/modal/errores intactos.
-25 PHP modificados: lint exit0 cada uno. `git diff --check`: exit0.

Fixture SQLite en memoria con modelos/controladores reales; no bootstrap ni Database/configuración real. Rechazos de APIs antes de consultas/transacciones, sin filas/auditoría/secuencias alteradas. Controladores conservan sus lecturas preexistentes de autorización/identidad: no se suprimen para fingir cero consultas. Prueba de terminal real deniega403 sin token; terminal sintética habilitada rechaza DNI inválido422 sin fichaje; PIN0123 válido y PIN3 inválido comprobados. Ediciones válidas no-op y listados vacíos preservados.

Estado inicial histórico:0/1 correcciones usadas; superado por la continuación siguiente1/1 consumida. No prueba MySQL, navegador dinámico, login/index real, ni aceptación independiente. Diferencial Git de consumidores compartidos no ejecutado: delegación no autorizó comando exacto; queda al padre junto a revisión de riesgos2/3. No cierre CU ni MVP; no commit/push. No temporales creados.

## Corrección compartida autorizada —1/1 consumida

Tras informe independiente mwj8zogz (256+24+42 PASS comunicados), se cierran solo dos bypasses: `PersonalVoluntario::search` valida DNI no vacío ANTES de resolver paginación/consultar, y las tres identidades DNI de `SeedManifest` pasan de s15 a dni8 reutilizando `Dni::valid` mediante require explícito del archivo público. Otros tipos/campos no cambian. No se lee ni transforma dataset privado; la nueva regla también gobierna futuras entradas del manifest. Generador sintético nativo produce DNI string8, sin ejecutar servidor.

RED antes de fuente: `php tests/dni-contract.php` inicialmente exit255 (15 fallos nuevos observados, luego tabla auxiliar ausente en preservación); completada únicamente la fixture, RED exit1 `CHECKS 273 FAILURES 15`, con dos warnings array→string del código anterior. `php tests/seed-disposable.php` inicialmente exit1 stderr `FAIL: seed_conflict` (paraba al aceptar DNI inválido); agregación del oráculo corregida antes de fuente: RED exit1, stdout vacío y stderr con48 etiquetas fallidas API/CLI de DNI; no emitió conteo final. Las94 aserciones anteriores se conservaron.

GREEN tras UNA corrección productiva agrupada: DNI273/0 exit0 (256 anteriores+17); seed stdout `PASS 184 checks` exit0 (94 anteriores+90); guards stdout `PASS 25 checks` exit0. DOB24/0 y UI01 42/0 exit0. Todos sin diagnósticos observados. Cinco PHP de esta continuación lint exit0; diffcheck exit0. Seed API/CLI rechaza7/9/letras/puntos/signos/espacios/newline/Unicode/tipos incorrectos; snapshot completo conserva filas/hashes/contadores. `01234567`/`00000000` sobreviven parse y persistencia en las tres familias, PIN hash válido y segunda aplicación no-op intactos.

Preservaciones realizadas en memoria y CLI sintéticos; guards solo estructural/rechazo de opciones. Ningún servidor iniciado, configuración/dataset privado leído, importación real ni Git write. Corrección1/1 consumida,0 restantes; independiente posterior riesgos2/3 y diferencial compartido siguen del padre; no cierre CU.

