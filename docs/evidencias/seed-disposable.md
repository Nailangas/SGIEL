# T28 / S47 — contrato e importación exclusivamente descartable

## Frontera

Preparación sintética, **no importador listo para producción ni seeder del dataset privado**.
No se leyó el dataset, respaldo, configuración DB ni credenciales reales. El respaldo
humano declarado no acredita restauración ni concede acceso a la base real.

`php bin/seed-disposable.php --help` explica las únicas opciones. Sin opciones,
lee JSON por STDIN, valida y devuelve `{"status":"valid"}` más LF, sin crear PDO.
`--fixture` crea su propia SQLite `:memory:` fresca, importa y devuelve
`{"status":"created"}` más LF; la memoria desaparece al terminar el proceso.
No acepta rutas, DSN, variables ambientales de conexión, SQL ni credenciales por argv.
No carga bootstrap, Database ni modelos mutadores. Reutiliza únicamente DirectorPolicy
para la comprobación operativa. El constructor privado no acepta conexiones externas.

Errores: exit 2, stdout vacío, stderr una línea JSON `{"error":"invalid_manifest"}`,
`{"error":"invalid_option"}` o `{"error":"fixture_conflict"}`, sin eco del input,
claves privadas, valores, SQL, hashes ni excepciones del driver. Éxito: exit 0 y stderr
vacío. Entrada CLI limitada a 1 MiB; profundidad JSON máxima 64.

## Entrada runtime

Objeto con **exactamente** `version` (entero 1), `seed_id` (clave estable), `as_of`
(fecha YYYY-MM-DD explícita), `director_id` (entero 2), `families` y `secrets`.
La referencia 2 se representa con una cuenta y Directora sintéticas preexistentes:
identidades y secreto aleatorios generados en memoria antes de importar. No copia una
cuenta real. Se exige usuario activo, rol SuperAdmin y función Directora activa.
El importador nunca actualiza usuario, personal, roles, contraseñas ni permisos existentes.

`families` requiere todas las familias de la tabla siguiente, cada una como lista;
pueden estar vacías para preparar subconjuntos. No exige cantidades del dataset privado.
Cada fila tiene `key` estable y **todos y solamente** los campos declarados por
`SeedManifest::SHAPES`. Ese mapa público es la referencia exhaustiva ejecutable de
columnas, longitudes, tipos, nulabilidad y enums. Las claves usan letras ASCII seguidas
de letras, dígitos, `_` o `-`, máximo 40 caracteres. Una referencia FK se expresa con
la `key` de la familia destino, no con un ID de una base ajena. Solo actores usan el
entero externo 2; `usuario.id_rol` selecciona explícitamente `SuperAdmin` o
`Personal Pedagogico`, sin crear roles. No se admiten IDs primarios de entrada.

| Familia | Contrato específico |
| --- | --- |
| usuario | Identidad username/email única, activo, creado_en y debe_cambiar_password explícitos; secreto separado |
| personal_voluntario | Usuario nullable, DNI único, nombre/apellido/contacto, función exacta, tarifa no negativa y activo |
| auxiliar_sala | Personal activo con función Auxiliar de Sala; especialidad nullable |
| espacio_formativo | Nombre/tipo/turno, capacidad máxima/disponible, ratio y activo explícitos |
| tutor_responsable | DNI único y todos los datos de responsable/contacto/domicilio |
| infante | Tutor, identidad, nacimiento, escuela nullable y estado explícito |
| matricula | Infante/espacio, ciclo/alta coherentes, estado y motivo nullable; una vigente por infante/ciclo |
| lista_espera | Solo En Cola FIFO, aspirante sin matrícula vigente, sala llena, inscripción explícita ordenada |
| ficha_medica | Grupo/RH, peso/talla positivos, derivación, seguimiento nullable y ultima_actualizacion explícita |
| vacuna_infante | Ficha/nombre/dosis únicos; Aplicada requiere fecha no anterior al nacimiento; Pendiente exige NULL; lote/centro nullable |
| alergia_infante | Ficha, alérgeno, severidad exacta, dieta obligatoria y activa |
| estudio_cardiograma | Fecha obligatoria, profesional/matrícula explícitos pero nullable conforme al DDL canónico, resultado exacto; no Normal exige indicaciones |
| asignacion_sala_turno | Auxiliar/espacio/fecha/turno/estado/actor; sin doble sala ni auxiliar activo simultáneo |
| asignacion_custodia_version | Captura inicial explícita únicamente: versión 1, origen Inexistente, anterior NULL, actor y fecha de captura; posterior derivado de la fila importada |
| asistencia_infante | Matrícula/asignación de misma sala/fecha, cobertura Activa, estado/hora; matrícula vigente y fecha no anterior al alta |
| orden_comedor | Fecha/turno y generación explícitos, presentes/raciones coherentes con asistencia/alergias; detalle nominal NULL |
| jornada | Personal/fecha pasada respecto de as_of; entrada/salida/horas/estado coherentes; regularizada requiere justificación |
| poliza_seguro | Número único, compañía, tipo exacto, inicio/vencimiento ordenados y estado explícito |

Los enums aceptan los valores canónicos con espacios, NO los nombres internos del DSL
que separan palabras con `_`. Por ejemplo, los tipos de póliza admitidos son `Edilicio
EBY`, `Responsabilidad Civil` y `Accidentes Personales Voluntariado`. No hay traducción
de etiquetas narrativas ni coerción de strings a números. Fechas reales de calendario,
horas HH:MM:SS y datetimes YYYY-MM-DD HH:MM:SS; nunca reemplazo por reloj actual.
Fechas futuras se rechazan salvo vencimiento de póliza. Capacidad disponible debe ser
máxima menos matrículas vigentes del manifest. FIFO solo representa cola inicial llena,
no ofertas, reservas, tokens ni promociones. Jornadas del mismo día de as_of se rechazan.

Peso/talla: DECIMAL(5,2) positivo, máximo 999.99; horas: DECIMAL(5,2) no negativo,
máximo 999.99 (además se exige coherencia con entrada/salida); valor_hora:
DECIMAL(10,2) no negativo, máximo 99999999.99. Se rechaza escala superior a dos
decimales (por ejemplo 1.234) y overflow antes del SQL, sin redondear input. La
comparación se realiza sobre el número JSON decodificado; no pretende conservar
precisión arbitraria del lexema JSON más allá del tipo numérico PHP.
`seguimiento_escuela45` permite NULL o texto UTF-8 hasta **65535 bytes**, no caracteres;
los VARCHAR mantienen sus límites en caracteres UTF-8. Los límites comprobados en el
validador no convierten el DDL SQLite reducido en prueba de tipos/restricciones MySQL.

`secrets` contiene exactamente `passwords` y `pins`: objetos indexados por las claves
de los nuevos usuarios/personales, sin entradas extra ni faltantes. Contraseña de
12–72 bytes; PIN string de cuatro dígitos, incluidos ceros iniciales. Se crean mediante
`password_hash(PASSWORD_DEFAULT)` y se prueban con `password_verify`. No hay secretos
estáticos ni archivo de ejemplo con cuentas. El runner genera todo en memoria.

## Atomicidad e idempotencia

Una transacción engloba filas, relaciones, captura explícita de asignación, propiedad
y auditoría sintética de importación. SQL parametrizado, identificadores solo del mapa
cerrado/literales internos. No upsert, adopción de coincidencias ni limpieza de filas
ajenas. Cualquier colisión de unicidad del destino hace rollback completo.

`seed_run` persiste fingerprint canónico del input con secretos previamente digeridos,
no texto claro; `seed_owned` relaciona semilla/familia/clave/ID y prohíbe doble propiedad.
El digest no sale por CLI ni snapshot. Un seed_id repetido con contenido idéntico
omite toda escritura, incluso password_hash, auditoría y contadores. Cambio de input,
incluido secreto, rechaza `seed_conflict` por API. Orden de propiedades JSON no importa;
orden de listas sí importa. Esta propiedad dura dentro de la misma fixture/API, NO entre
dos procesos CLI que siempre crean memorias nuevas. No hay modo de reabrir otra DB.

Snapshot público de pruebas incluye filas/hashes almacenados, auditoría, mappings y
secuencias SQLite, pero no secretos plaintext ni fingerprint; nunca se imprime. No es
un endpoint productivo. `failAtInsert` es solo costura pública de fallo en esta fixture,
no opción CLI, para demostrar rollback tardío y posibilidad de reintento posterior.

## Evidencia y límites

RED inicial: `php tests/seed-disposable.php`, exit 1, `FAIL: CLI rejects invalid manifest
exactly`, antes de crear módulos/CLI. Primer GREEN: 42 checks, exit 0, con aviso Broken
pipe en runner; corrección agrupada 1/2 elimina el input innecesario al rechazo de opción
y amplía casos. GREEN final: `php tests/seed-disposable.php`, exit 0, `PASS 63 checks`,
sin diagnósticos. Los cuatro `php -l` exit 0; ayuda pública exit 0 en esa fase.

Corrección **final 2/2 consumida**, históricos intactos: hallazgos estáticos de revisión
sobre escala/magnitud DECIMAL, límite de bytes TEXT y nulabilidad del firmante/matrícula
cardiológicos confirmados contra schema.sql. RED de regresión antes de modificar módulos:
`php tests/seed-disposable.php` exit 1; fallos observados para 1.234 clínico/monetario/horas,
overflow clínico/monetario, TEXT multibyte 65536 bytes y cardio nullable válido rechazado.
El overflow horario ya fallaba por coherencia entrada/salida, y queda preservado.
El runner mantiene los 63 controles anteriores y agrega límites API/CLI con rechazo
`invalid_manifest`, exit 2/stdout vacío/stderr saneado y estado completo intacto, más
máximos válidos, TEXT 65535 bytes, NULL cardiológicos persistidos y repetición no-op.
La ejecución independiente mwiucsgs-1o-ydgw quedó UNAVAILABLE por dos fallos de
preparación aislada, cero probes válidos; no equivale a fallo funcional del producto.
GREEN final de esta corrección: `php tests/seed-disposable.php` ejecutado una vez tras
los cambios, exit 0, `PASS 86 checks` (63 previos + 23 nuevos), sin diagnósticos.
Los cuatro lints PHP y `php bin/seed-disposable.php --help` exit 0.
No se autoriza ni realiza otro ciclo de corrección.

El runner cubre seis personal (tres auxiliares y tres cuentas), tres salas, cinco tutores,
seis infantes (uno FIFO), cinco matrículas, seis fichas/vacunas/jornadas, alergia,
cardiograma, asignaciones y captura inicial, asistencia, comedor y tres coberturas.
Compara estado íntegro tras no-op, rechazos y fallo tardío; verifica hashes, Director
intacto, colisiones con filas ajenas, no adopción, fechas/enum/referencias/capacidad y
salidas/códigos exactos por CLI. No crea archivos temporales ni servidores.

**Pendiente deliberado:** MySQL022 real (DDL, collation, restricciones/triggers,
concurrencia), validación del manifest privado real, límites/rangos de negocio completos,
integración de todos los modelos productivos, eventos de aplicación de asistencia,
alertas de vacuna pendiente, disponibilidad/forzado de asignación y toda historia de
mutaciones posterior a la captura inicial. No se inventan eventos ni historias clínicas.
La auditoría aquí registra solo importación sintética, no simula auditorías de comandos
productivos. SQLite reducido no certifica importación productiva ni cierre BM-032/MVP.
