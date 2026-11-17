# CU50 — Aptos físicos vencidos (S2 / T2)

## Implementación acotada

- `CronAutomations::checkExpiredMedicals(?string $date)` delega en `ExpiredMedicalAlert::createPending`; `runAll()` lo ejecuta dentro de su transacción y agrega contador `alertas_aptos_vencidos` y detalle de auditoría `cu50_aptos_vencidos_alertas`. No modifica la ventana ni los estados de seguros. El comando existente `bin/cron.php` llama `runAll()`, aunque su salida textual histórica no imprime el contador nuevo.
- Fecha predeterminada: día de Buenos Aires, sin cambiar timezone global ni reloj de otros procesos. `InfantBirthDate::today()` existe pero su contrato explícito es solo natalidad; no se reutiliza como reloj clínico.
- Elegibilidad canónica observada en `InfantAttendance`: expediente `Activo` y existencia de matrícula `Vigente`, sin inferir ciclo por año calendario. Se usa explícitamente `MAX(fecha_vencimiento)` entre los aptos de sus fichas. Sin apto no se inventa vencimiento. Hoy no alerta; ayer sí. Una renovación con mayor vencimiento vigente excluye al infante.
- Tipo conforme al enum existente: `Apto Fisico Vencido`. Mensaje genérico constante, sin nombres ni observaciones; referencia nullable `id_infante_apto`, clave generada única solo para pendientes. El INSERT condicionado evita gastar identificadores al repetir secuencialmente; bloqueo de infante en MySQL y unicidad SQL protegen identidad pendiente, sin analizar mensajes.
- Migración **024 preparada, NO aplicada**. Enum ampliado conservando valores, columnas nullable y clave única sin backfill. El enlace es lógico, sin FK porque el esquema canónico crea alerta antes que infante. La aplicación requiere despliegue separado expresamente autorizado y comprobación de layout. No se verificó concurrencia ni DDL en MySQL.
- GET `/alertas/aptos-vencidos`: entrada `SuperAdmin` y verificación efectiva `DirectorPolicy` de Directora activa en el modelo. La proyección exclusiva contiene identificador, nombre/apellido y mayor vencimiento, escapados. La consulta no marca leída, no modifica expediente y recalcula elegibilidad: una renovación oculta una alerta obsoleta sin resolverla automáticamente. No se implementa nueva política de resolución.

## Auditoría estática de lectores reales

Búsqueda de `alerta_sistema` en modelos, controladores, vistas y servicios y contraste PHP: no existe feed general operativo. `InfantMatriculation` lee únicamente `Dosis Pendiente` mediante enlace de vacuna; `NoticeOfAbsence` proyecta solo prioridad mediante enlace de aviso; Cron lee tipos de seguros/inasistencias; `RoomShiftAssignment` resuelve solo `Sala Descubierta`; `MedicalRecord` resuelve solo `Dosis Pendiente`. Ninguno expone el nuevo tipo por su consulta actual. `lib/Seed/IdempotentSeeder` hace snapshots técnicos de tablas; preflight y pruebas también leen tablas completas, no son rutas públicas ni proyecciones de auxiliares. No se cambian esos lectores ni se agrega destinatario genérico.

## Evidencia observada

Único runner autorizado, fixture SQLite `:memory:`, sin bootstrap, datos reales, red ni archivos temporales:

1. RED: `php -d max_execution_time=30 tests/expired-medical-alert.php` — exit 1, `Error: Call to undefined method CronAutomations::checkExpiredMedicals()`.
2. GREEN: mismo comando — exit 0, stdout exacto `OK 22 assertions\n`, sin stderr observado; timeout externo 30 s en ambos.

Cobertura: ayer/hoy/mañana, renovación válida, sin apto, expediente inactivo, matrícula suspendida/ausente, múltiples infantes y matrícula duplicada; estado completo y contador exactos, repetición pendiente, identidad independiente del nombre, proyección mínima, escape HTML, lectura sin efectos, rechazo HTTP 403 y modelo para auxiliar/inactiva/no Directora/sin actor, renovación posterior, fecha inválida, ruta GET y despacho/integración estáticos. Preservación ejecutada del cierre previo de jornadas huérfanas. Integración `runAll` comprobada estáticamente; no se ejecutó su conjunto de automatizaciones ni el viejo suite.

## Límites y carga de revisión

Unidad fuente nueva acotada (modelo, controlador, vista) inferior a 150 líneas físicas en conjunto; test enfocado inferior a 150. Revisar especialmente enum/clave generada, privilegios efectivos, consulta MAX y transacción. SQLite sintético no prueba bloqueo/concurrencia/enum MySQL, migración aplicada, scheduler instalado, sesión HTTP real ni operación institucional. No se ejecutaron bootstrap, cron productivo, otras suites o despliegue. Revisión/disposición independiente, aceptación integrada y commit corresponden al padre. No se cierra BM-025, M12 ni el módulo completo; S3/CU51 sigue pendiente. Cambios M1 y scratch ajenos preservados.
