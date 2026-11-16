# Fecha de nacimiento no futura — T30 / S62

## Contrato y alcance

Alta integral (`/infantes/alta`), inscripción en espera (`/infantes/espera/encolar`)
y edición de infantes conservan sus campos existentes. Se admiten hoy y fechas
pasadas reales en formato `Y-m-d`; se rechazan mañana, fechas inexistentes y
formatos no canónicos. Hoy se calcula en `America/Argentina/Buenos_Aires`, sin
modificar la zona horaria global ni depender del reloj del navegador.

Los tres formularios incluyen `max` escapado, calculado por el mismo helper de
servidor. El límite HTML es asistencia de entrada: la API valida también un envío
directo, antes de abrir transacción, crear tutor, infante, ficha, cola o auditoría.

Mensajes del alta/espera:
- `Fecha de nacimiento inválida.`
- `La fecha de nacimiento no puede ser futura.`

El alta conserva su redirección303 a `/infantes/alta` y error en sesión. Espera
responde422 con el mensaje exacto. Edición conserva su422 genérico existente:
`Datos inválidos o DNI ya registrado. Revisá los campos.`

No se agregan fechas a personal, tutores ni usuarios ni se afirma cobertura global
de “personas”. El lote inspeccionado solo traslada, da de baja o reactiva matrículas
existentes: no recibe ni modifica nacimiento y queda intacto. No se cambian
matriculación de infantes existentes, fechas clínicas, esquema, semilla ni migraciones.
Otros frentes quedan pausados, no cancelados; no hay cierre de CU ni del MVP.

## Evidencia del escritor

`php tests/infant-birth-date.php` usa SQLite exclusivamente en memoria,
controladores/modelos/vistas reales y funciones HTTP/CSRF/redirección de fixture.
No carga bootstrap, Database, configuración, credenciales, datos privados ni red.
La observación de fixture compara todas las filas y `sqlite_sequence`, incluidos
tutores, cupos, matrícula, ficha, cola y auditoría, y cuenta aperturas de transacción.
No acredita index/login/middleware real ni aceptación visual de navegador.

- RED inicial: exit1,21 fallos y warnings de headers por salida de progreso CLI.
  Corrección única de harness: buffer exterior antes de imprimir progreso.
- RED limpio antes de fuente productiva: exit1,21 checks/15 fallos,6 preservaciones
  PASS; sin diagnósticos stderr. Confirma futuro/calendario/HTML ausentes.
- GREEN inicial: exit0,21 checks/0 fallos. Preservaciones adicionales de matrícula
  opcional/tutor existente y edición hoy/mañana: GREEN final exit0,24 checks/0 fallos.
  En la ejecución, hoy Buenos Aires fue2026-11-16 y mañana2026-11-17; la zona del
  proceso se fuerza a Pacific/Kiritimati para evitar dependencia ambiental.
- `php tests/infant-edit-dossier-contract.php`: exit0,60 PASS; rechazos, edición,
  auditoría, legajo y roles preservados. stdout del servidor vacío y stderr solo
  transporte reconocido. Teardown normal y fallo controlado: procesos propios
  detenidos, sockets cerrados y ambos temporales retirados.
- `php -l` de helper, tres modelos, controlador, tres vistas y prueba: nueve exit0.

Presupuesto conservador: inicial + UNA corrección agrupada;1/1 consumida por
buffer del harness RED, ninguna corrección productiva posterior al GREEN.
No se ejecutan suite global, nativo, base real ni runners de tutor/lote.
Riesgo item3: contratos compartidos de modelos y dependencias de fixtures;
verificación independiente del candidato completada en alcance S62 según cierre
siguiente. Diferencial de
consumidores no solicitado no ejecutado: no hay comando autorizado; no se
presenta preservación sintética como sustituto de ese diferencial.

## Cierre acotado — evidencia del padre e independiente

Resultados comunicados por el padre, no reejecutados en este cierre documental:
- Padre `php tests/infant-birth-date.php`: exit0,24 checks/0 fallos, stderr vacío.
- Independiente `mwj7q05f2r`: S62 MET,24 checks PASS,10 comprobaciones de sintaxis
  PASS y60 de preservación de edición PASS; sin defectos accionables.
- El independiente tuvo un fallo inicial de preparación mkdir/permisos con0 probes
  de producto. Se corrigió el entorno aislado antes del PASS; no fue un primer pase
  limpio ni un fallo del producto. No reinicia el presupuesto del escritor.

T30 queda `completed_scoped_dob`: solo nacimiento existente de infantes. Lote sin
DOB y sin campos nuevos para personal/tutores/usuarios; sin DB real. No cambia
estados CU Parcial ni acredita cierre integrado. Evaluación nativa indisponible por
untracked: ninguna aprobación de revisión inferida. S61/semilla conserva prueba
nativa pendiente; todos los presupuestos históricos permanecen intactos.
