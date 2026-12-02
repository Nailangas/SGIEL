# Transporte de correo: evidencia del contrato offline

> **Actualización:** los estados y flujos de este registro corresponden a su corte histórico. Para el PIN de terminal y correo actuales, consulte [evidencia vigente](kiosk-temporary-pin.md) y [configuración](../email-integration.md).

## Dictamen y procedencia

**Contrato offline MET; no integración de correo ni cierre M1/T1.** Resultado independiente comunicado por el padre, no ejecutado por este escritor documental. No se atribuyen fechas ni versiones de runtime ausentes.

| Ejecutor | Comando | Resultado informado |
| --- | --- | --- |
| Autor | `php tests/mail-transport-contract.php` | GREEN exit0, CHECKS35 / FAILURES0; precedido por RED exit1, CHECKS1 / FAILURES1 por servicio ausente |
| Padre | `php tests/mail-transport-contract.php` | Confirma 35 PASS |
| Independiente `mwjy9sca-4d-9ras` | `php tests/mail-transport-contract.php` | Una ejecución, 35 PASS / FAILURES0, exit0, stderr vacío |

El preparador independiente usó baseline Git `4d0484f` y candidato mínimo de tres archivos: `services/MailTransport.php`, `tests/mail-transport-contract.php` y `docs/email-integration.md`; preparación exit0. Autor35, padre35 e independiente35 corresponden al mismo contrato: **no sumar como cobertura ni inferir que todos los tests del proyecto pasan**.

El intento previo `mwjy55ch-4b-cutb` agotó 30 segundos copiando el workspace: 0 probes, comando offline no ejecutado. Se conserva como historia; el resultado posterior supera ese bloqueo de preparación únicamente para el candidato de correo offline. No resuelve el bloqueo independiente de seguridad M1 de otra unidad ni reinicia sus presupuestos.

## Alcance demostrado y límites

La prueba [mail-transport-contract.php](../../tests/mail-transport-contract.php) usa valores sintéticos y la API pública de [MailTransport](../../services/MailTransport.php), sin bootstrap, vendor, configuración privada ni red. Comprueba rechazo deshabilitado por defecto, configuración/destinatarios inválidos e inyección CR/LF antes de crear adaptadores, dependencia ausente controlada, argumentos SMTP seguros mediante espía, instancia nueva por mensaje y errores sanitizados sin cadena ni salida.

El factory falso es una costura offline: **no demuestra integración real con PHPMailer**. PHPMailer no está instalado; bootstrap no conectado; dependencia real, conexión SMTP, negociación TLS/certificados, entrega, credenciales y OTP no verificados. El agente nunca leyó `config/mail.local.php`. No hay envío real, aceptación integrada ni aprobación completa de M1/T1.

Esta unidad documental no ejecuta runtime, lint, red, instalación ni limpieza de scratch externo. La revisión/disposición y el commit permanecen a cargo del padre.

Referencias: [guía de correo](../email-integration.md), [inventario de pruebas](../testing/inventario.md).
