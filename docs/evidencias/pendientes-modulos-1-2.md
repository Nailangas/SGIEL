# Módulos 1 y 2: checkpoint y pendientes verificables

> **Actualización:** los estados y flujos de este registro corresponden a su corte histórico. Para el PIN de terminal y correo actuales, consulte [evidencia vigente](kiosk-temporary-pin.md) y [configuración](../email-integration.md).

> **Checkpoint histórico, no agenda vigente.** El OTP/CU03 y los consumidores nativos tienen avances posteriores en el [maestro](../backlog-maestro.md); «OTP no implementado» describe únicamente este corte. Conservar evidencia válida, no repetir programación ni usar las próximas unidades inferiores como prioridades actuales.

## Alcance y prioridad de aquel corte

Corte documental sobre HEAD `c001166` (registro de verificación independiente CU56). Se inspeccionaron backlog, plan secuencial, evidencias de cuentas/correo/Personal y el modelo de baja. **No se ejecutaron tests, PHP, navegador, SMTP ni MySQL; no se consultaron datos privados ni configuración viva.** Los resultados siguientes son evidencia histórica atribuida, no nuevas ejecuciones.

La decisión registrada en `1a468c0` es **retomar M1 y dejar IA al final**. Se conserva el trabajo versionado, incluido CU53 `19c8e83`, CU51 `fc6f1c7` y manual `a929961`; ninguno equivale a aceptación global. Este checkpoint no cambia estados del maestro, no sustituye su agenda ni modifica registros históricos. No restaura archivos de continuidad ni incorpora privados/untracked.

### Qué significa «módulo»

El [backlog maestro](../backlog-maestro.md) conserva **6 subsistemas canónicos y 56 CU**; el [plan secuencial](../../odd/tasks/modules-sequential-completion.md) los organiza en **12 agrupaciones operativas** (S3). Aquí M1 y M2 designan las agrupaciones operativas:

- **M1: Acceso, administración y auditoría** — CU01–05, CU45 y CU56; coincide con Seguridad canónica.
- **M2: Personal** — CU06–09, no todo el subsistema canónico «Personal y custodia».
- En particular, CU10–12 (disponibilidad, ausencias, asignaciones) pertenecen al **M3 operativo**; su Deep Link pendiente no es una falta del M2 operativo. CU13–15 (fichaje y jornadas) pertenecen al **M4 operativo**. CU16–17 quedan en el M5 operativo. Todos siguen dentro del M2 canónico; no se renumeran CU.

## M1 — Qué existe y qué falta

| Alcance / dueño vigente | Trabajo preservado | Pendiente concreto |
| --- | --- | --- |
| CU01 login, CU02 logout, CU05 auditoría — BM-001 | Implementados en alcance histórico acotado. | Aceptación autenticada actual del conjunto, permisos, sesiones y consulta efectiva de auditoría en BM-030; no reimplementar la base. |
| CU45 PIN — BM-005 | Restablecimiento de PIN implementado, separado de contraseña web. | Integración con sesión/terminal y operación (BM-030/033); no usar PIN para dar por cumplido CU03. |
| CU03 recuperación propia — BM-003 | Hay infraestructura de correo offline, no flujo de recuperación terminado. | Decidir canal/proveedor, entrega segura, privacidad/abuso y ciclo de token: emisión, caducidad, uso único, invalidación y reintentos. Implementar el flujo solo tras delimitar esas decisiones. **OTP no implementado ni demostrado.** |
| CU04 parámetros — BM-002 | 70 PASS sintéticos y supervisor cleanup PASS históricos (`7feee1c`). | Prueba nativa, consumidores runtime e integración: un inventario estático no acredita todos los consumidores. No repetir ciclos agotados ni quitar restricciones por inferencia. |
| CU56 cuenta web administrativa — BM-004 | Restablecimiento y cambio obligatorio; 96 comprobaciones aisladas del padre sobre restablecimiento propio/sesiones. Corrección del actor en `a023d0f`; prueba independiente posterior registrada en `c001166`. | Integración completa, auditoría visible y bloqueos/concurrencia MySQL, incluida delimitación de la semántica del destino. Estado vivo de migración `006_usuario_password_change.sql` desconocido: inventariar con autorización BM-032 antes de cualquier aplicación. |

**Pendiente CU56 superado, solo en su alcance:** independiente `mwkn9lr5-6p-83w6`, baseline `1a468c0`, ejecutó una vez `php tests/account-reset-actor-transaction.php`: exit0, stderr vacío, **CHECKS43/FAILURES0**, cleanup PASS. Demuestra el actor transaccional con SQLite sintético (revocaciones, actor ausente, válido/propio, rechazos y rollback). Ya no falta esa prueba independiente; **no prueba locking ni concurrencia MySQL, CAS del destino, despliegue de006 ni cierre de CU56/M1**. Los fallos anteriores de preparación quedan como historia, no como pendientes vigentes de esa prueba ni como PASS retrospectivos.

**Correo: distinguir evidencia y entrega.** El [contrato offline35](mail-transport-offline.md) tuvo autor/padre/independiente35 PASS. Después se instaló PHPMailer real y la [integración MIME offline20](phpmailer-integracion-offline.md) obtuvo independiente20/0 con autoload real y `preSend()`, sin conexión SMTP. La afirmación antigua «PHPMailer no instalado» quedó superada; el35 no fue reejecutado tras adaptar su espía. No sumar35+20 como cobertura global ni afirmar entrega real: faltan autenticación SMTP, TLS/certificados y recepción comprobada. Tener un comando smoke preparado no es haber enviado correo ni completar CU03.

## M2 operativo — Personal CU06–09

**ABM implementado, aceptación incompleta; no falta reprogramarlo.** Buscar/registrar/editar/dar de baja tienen código y evidencia acotada, incluido el borrador inválido de CU08. En `4d0484f` quedaron registrados:

- [Concurrencia MySQL aislada](personal-concurrencia-mysql.md), padre job12: **25 PASS/0 fallos**, exit0, cleanup PASS. Dos conexiones realmente esperando locks; un guardado, un rechazo stale y una auditoría exacta, con preservación/no-op. No es prueba de DB viva ni ejecución independiente; los fallos previos permanecen documentados.
- [Navegador autenticado aislado](personal-aceptacion-navegador.md), padre job13: **23 PASS/0 fallos**, exit0, cleanup PASS. Login real sobre fixture SQLite, CU06–09, roles, CSRF y privacidad del alcance. No sumar25+23 como aceptación total ni atribuirlos al independiente.

### Baja: código existente frente a prueba pendiente

La inspección estática de [`PersonnelDeactivation::deactivate()`](../../models/PersonnelDeactivation.php) confirma que ya existe, en una transacción con rollback:

1. Baja lógica de personal y `UPDATE usuario SET activo=0` para la cuenta vinculada, con guardas de actor/último administrador.
2. Asignaciones activas afectadas pasan a `Requiere Suplente`; se agrega historia mediante `AssignmentHistory`, alerta `Sala Descubierta` y auditoría de baja antes del commit.

**Esto no asigna automáticamente una persona suplente.** El fixture browser23 no tenía cuenta vinculada al objetivo ni asignaciones que requirieran reemplazo: no demuestra esos efectos integrados. La brecha es **aceptación integrada de cuenta vinculada y cobertura/historia/alertas/auditoría atómicas**, no código ausente. Restan verificación independiente aplicable, disposición/revisión del candidato y entrega del padre; BM-006/007 y BM-030 conservan sus alcances. No se declara M2 cerrado ni avance automático a M3.

## Próximas unidades seguras, a delimitar por el padre

No son autorización de runtime, migraciones, nuevas funciones o reintentos; no reinician presupuestos históricos.

1. **M1/CU03 — decisión acotada de contrato (BM-003):** acordar canal/proveedor y ciclo de credencial/token, límites de abuso y entrega; después separar implementación del flujo y prueba SMTP. Bloqueo actual: decisiones pendientes y falta de entrega real acreditada, no ausencia de PHPMailer.
2. **M1/CU56 — prueba nativa aislada (BM-004/030):** delimitar bloqueos y carreras esperadas por API pública, preservando actor válido/propio, rollback y sesiones. No repetir el43 SQLite como sustituto. Para despliegue, unidad separada BM-032 con operador, inventario de006, respaldo y permisos; sin aplicar migraciones a ciegas.
3. **M1/CU04 — consumidores (BM-002/030):** seleccionar consumidores concretos y demostrar cambio versionado de parámetros en runtime/nativo, preservando auditoría y rechazos. No reabrir el runner agotado por continuidad genérica.
4. **M2/CU09 — ampliar aceptación integrada (BM-006/030):** fixture sintético con cuenta vinculada y asignaciones afectadas; comprobar por interfaces públicas baja, acceso posterior rechazado, estado `Requiere Suplente`, historia/alerta/auditoría y rollback sin efectos indebidos. Luego verificación independiente/disposición del alcance CU06–09, sin rehacer ABM ni la concurrencia ya demostrada.

**Conclusión:** M1 y M2 siguen abiertos por brechas identificadas, no por ausencia general de implementación. La aceptación global permanece en BM-030; inventario/despliegue y operación real en BM-032/033. Este documento solo consolida evidencia y límites de S3/S4 del plan secuencial; no certifica módulos al100 %.
