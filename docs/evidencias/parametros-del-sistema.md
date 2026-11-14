# Parámetros del sistema

## Estado consolidado S36

| Unidad | Implementado | Evidencia actual | Pendiente |
| --- | --- | --- | --- |
| T25 comedor | Corte editable; 13:00 predeterminado; código confirmado en `c28ef12` | Índice exacto independiente: 21 PASS, stderr 0 y cuatro lint; 001 sin cambios, 009 único ADD y dos controles estáticos. | Integración HTTP/MySQL, revisión y cierre. |
| T26 kiosco | Duración editable para nuevas habilitaciones | Independiente anterior `mwdxv3d5-4d-79fa`: token 16 y HTTP selectivo 42 en alcance previo. Candidato nuevo: 16 y HTTP 49 solo del escritor; verificador `mwe16alf-4v-v3gp` falló en preparación con cero pruebas. | Corregir preparación y solicitar explícitamente nueva verificación acotada; prueba pública de guardar y conservar expiración anterior, MySQL y despliegue. |
| T27 IA | Modelo y timeout configurables | Escritor: 17 pruebas herméticas IA y las mismas seis regresiones PASS; no son independientes. | Aislamiento de call graph, prueba independiente acotada autorizada, HTTP, MySQL y despliegue. |

La migración 009 está confirmada y 010 preparada; ninguna está aplicada ni validada en MySQL; no hubo prueba real de privilegios. Las pruebas no demuestran que todo el sistema sea parametrizable ni esté terminado. Ver seguimiento [canónico](../../odd/tasks/post-skeleton-completion.md#log).

## Paginación de cuatro listados (T28)

La Directora puede configurar `paginacion_filas` entre 5 y 100, con 20 por defecto, para auditoría, personal, búsqueda de infantes y observaciones pedagógicas. Un cliente antiguo que omite el campo conserva el valor guardado. El esquema anterior se lee con 20, pero guardar falla cerrado si falta la columna. La migración 012 está preparada, no aplicada ni validada en MySQL. La exportación de personal conserva su límite técnico explícito, independiente de esta preferencia. Se reutiliza LIMIT/OFFSET existente; no se añade dependencia.

El verificador independiente `mwdzj64v-4m-3fje` informó 48 comprobaciones de paginación y regresiones de token 16, HTTP selectivo de kiosco 42, comedor 19, seguro 16, configuración de vacantes 28 y reservas 27; todos exit 0 y stderr 0. La prueba SQLite cubre defecto 20, rango 5–100, búsqueda, lookahead 5+1 y navegación con filtros de las cuatro vistas reales; exportar explícitamente 1001 conserva el tope 1000. Usa helpers y callbacks de actor, no HTTP completo ni MySQL. DNI/PIN de solicitud son ajenos; otros límites semánticos 1 no cambiaron. Una comparación de disponibilidad 12/24 contra HEAD coincide en stdout, stderr y salida; HEAD precede otros cambios pendientes y no es la instantánea exacta anterior a T28. El job 9 del padre seguía pendiente. No se confirmó una regresión en páginas enormes o malformadas ni se requiere inventar una decisión de producto. Faltan aislamiento del candidato, HTTP real, MySQL y RDD nativo. No se afirma cobertura de toda la aplicación ni despliegue.

Durante esa verificación una comprobación recursiva de capacidad hizo stat de un `nul` desconocido pese a la instrucción de no hacerlo; se informó que no se leyeron contenidos y se continuó con aislamiento tar. No se atribuye al aplicativo. No repetir intentos en esta unidad; verificaciones futuras deben usar exclusivamente un manifiesto explícito y selectivo de archivos, sin stat recursivo.

## Generación local de memorias con IA

La Directora puede elegir el identificador del modelo local (predeterminado `llama3`) y el tiempo máximo de espera (45 segundos, rango técnico 1–300). Elegir un modelo no lo descarga ni garantiza que esté instalado; la disponibilidad depende del servidor local. El destino permanece en localhost y solo se envían métricas anónimas. Los campos omitidos conservan valores guardados; con columnas antiguas la lectura usa los valores predeterminados y guardar falla cerrado. La revisión humana sigue siendo obligatoria. La migración 011 está preparada, no aplicada ni validada en MySQL. El endpoint localhost es configuración operativa, no una opción para que la Directora lo cambie a un servicio externo; hacerlo requeriría resolver privacidad. La instalación de modelos disponibles no está automatizada.

Incidente: el RED inicial intentó el transporte real Ollama localhost antes de existir el seam inyectable, violando la delegación sin llamadas reales; se desconoce si se recibieron datos. El verificador `mwdy7qkb-4g-5s0e0` bloqueó sus pruebas porque `index.php` construye el objeto sin Closure y la producción recurre a cURL; también confirmó que la línea 9 de la prueba enfocada inyecta Closure. Esto no demuestra que esa prueba sea insegura: antes de una nueva prueba acotada autorizada hay que verificar aislamiento y call graph. No quitar el transporte legítimo de producción para satisfacer ese criterio ni repetir el escritor.

## Duración de habilitación de terminal

La Directora puede configurar `kiosco_token_dias` entre 1 y 365; el valor inicial es 30. Solo afecta habilitaciones futuras: los vencimientos ya guardados no se modifican. Clientes antiguos que omiten el campo conservan el valor guardado. Si falta la columna, la lectura usa 30 y guardar falla cerrado; si falta la tabla no se simula un valor. El guardado utiliza la misma versión y auditoría de parámetros. La migración 010 está preparada, no aplicada ni validada en MySQL. Las pruebas usan SQLite y un router HTTP aislado; no prueban despliegue ni TLS real. La conservación de un token ya emitido tras guardar mediante HTTP sigue sin prueba pública.

## Corte de turno del comedor

El turno predeterminado del informe de cocina pasa de `Manana` a `Tarde` a la hora configurada, inclusive; por defecto es 13:00 y se usa la hora del servidor. La Directora puede seleccionar cualquier hora HH:MM entre 00:00 y 23:59. Una selección explícita de turno no cambia. El campo omitido por clientes antiguos conserva el valor almacenado; en un esquema anterior se lee 13:00, pero guardar falla si falta la columna. La migración 009 está confirmada en `c28ef12`, no aplicada ni validada en MySQL. La prueba aislada usa SQLite y el controlador real con reloj inyectado: 19 comprobaciones incluyen turnos explícitos, extremos y preservación de asistencia y hora observada por `rollCall`; observa `rollCall` de lectura, no un POST de asistencia; no verifica HTTP ni despliegue. La comparación de validación de disponibilidad 12/24 contra HEAD coincidió en salida y código, pero HEAD no es el estado exacto inmediatamente anterior a T25.

## Alerta de seguro

La Directora puede configurar la anticipación de la alerta interna de vencimiento de pólizas entre 1 y 365 días. El valor inicial 7 conserva el comportamiento anterior; el límite es técnico, no una nueva política institucional. No se envían mensajes automáticos y no cambia una política de salud o ciclos anuales.

El campo `alerta_seguro_dias` es opcional para clientes existentes: al omitirlo se conserva el valor vigente, por ejemplo 14, sin restaurar 7. Las lecturas con esquema anterior usan 7; guardar requiere la columna y falla de forma cerrada si falta. La migración estática 008 está preparada, no aplicada ni validada en MySQL. El guardado conserva versión y auditoría.

La verificación independiente `mwdwjs0p-45-hzl6` informó 16 PASS de seguro, 28 de configuración y 27 de reservas, con exit 0 y stderr 0 para reservas, además de seis lint PHP. En su copia sin `.git` no pudo ejecutar `git diff --check`. El job 7 del padre ejecutó `php tests/insurance-alert-parameters.php && git diff --check`, exit 0 y 16 PASS inmediatos; registro en `C:/Users/naila/AppData/Local/Temp/gpdbTYcE/gentle-jobs-X7Dm9V/job-7.log`. Falta verificar el candidato Git aislado, HTTP, MySQL y revisión RDD nativa; no implica despliegue.

## Inventario acotado

El plazo de vacantes tiene valor inicial 72 horas, editable por la Directora entre 1 y 9999; un valor configurado de 120 es válido y los vencimientos explícitos se conservan. Ver [vacantes](vacantes-72-horas.md). Disponibilidad 12, tarifa, horario y límite de ausencias ya son configurables; ratio y cupo son atributos existentes por sala, no parámetros globales. La duración del kiosco es configurable para nuevas habilitaciones, con 30 días por defecto. PIN de cuatro dígitos, límite bcrypt de 72 bytes, HTTPS y controles de auditoría son límites de seguridad, no simples interruptores ordinarios. Roles, CSRF, criptografía, HTTPS y atomicidad son garantías, no flags de negocio. Este inventario no afirma que todo el sistema esté parametrizado.

## Pendientes y decisiones sin inventar

- Investigar la normativa aplicable antes de afirmar un plazo legal general de diez años; no se aceptó una purga automática a diez años.
- El cupo de sala existente se ingresa manualmente: no inventar un valor inicial 10. El ratio 10 por registro ya es configurable.
- Revisar otros listados fuera de los cuatro incluidos en T28; no se afirma cobertura de todo el sistema.
- Revisar progresivamente otros avisos, alertas y valores de negocio; mantener límites de seguridad y pruebas específicas. Agrupar decisiones que dependan de política institucional.
