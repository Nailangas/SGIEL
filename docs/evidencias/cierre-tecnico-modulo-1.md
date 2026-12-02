# M1 — handoff técnico y bloqueo operativo

> **Actualización:** los estados y flujos de este registro corresponden a su corte histórico. Para el PIN de terminal y correo actuales, consulte [evidencia vigente](kiosk-temporary-pin.md) y [configuración](../email-integration.md).

Corte documental: **2026-11-17**. Estado: **OPEN/parcial, bloqueado operativamente**. No significa «todo terminado» ni autoriza despliegue. El [maestro](../backlog-maestro.md#bm-003) conserva los estados canónicos; este informe separa lo implementado de lo que necesita responsable y entorno real.

## Implementado y verificado en aislamiento

| Entrega / commit comprobado en Git | Evidencia recibida del padre | Límite |
| --- | --- | --- |
| CU03 dominio `ef9c098`, persistencia/migración026 `940fe3b`, web `c476c56` | Independientes SQLite53, MySQL41 con026 real en servidor descartable y HTTP73 (incluye nueve diferenciales autenticados); [detalle](password-recovery-cu03.md) | S1–S5 verificados offline, no SMTP ni navegador/producción |
| Factory `e74d2d9` | Guardas28 y prueba nativa de identidad/parada/cleanup; [detalle](native-mysql-factory-cu03.md) | No acredita limpieza de procesos/residuos históricos |
| CU04/kiosco `8d514d8` | Independiente25 runtime MySQL; configuración y consumidores vacantes, auditoría, comedor y kiosco, IP del peer ignorando XFF; [detalle](parametros-mysql-runtime.md) | Seguros/IA y demás paginadores no recorridos;70 sintéticos anteriores son historia, no cobertura total |
| Acceso/auditoría `49c3ceb` | Independiente135: login/logout, roles, auditoría y CU56 público con rechazo de sesión anterior en siguiente solicitud; [detalle](acceso-auditoria-integracion-m1.md) | No revocación instantánea ni concurrencia/CAS completa; baja externa solo simulada |
| Actor CU56 | Independiente43 SQLite; [detalle](restablecimiento-cuenta-web.md) | Resuelve el pendiente independiente acotado, no locking MySQL completo |

Los conteos describen aserciones de cada ejecución, **no se suman como cobertura**. En esta unidad no se ejecutaron tests, runtime ni revisión nativa. La indisponibilidad de revisión nativa ya documentada no equivale a aprobación; disposición y acciones Git corresponden al padre.

CU03 ya dispone de OTP de **15 minutos**, **tres solicitudes cada15 minutos por cuenta y por IP** y **cinco intentos por código**. Respuesta uniforme, reemplazo solo tras envío exitoso, consumo único, validación de contraseña y auditoría/rollback tienen evidencia offline. No queda una decisión de política OTP por inventar ni un flujo por reimplementar.

## Pendiente operativo y dueño de la continuación

1. **Responsable institucional de correo:** verificar preparación local y autorizar personalmente un envío a dirección propia. Comando exacto de la [guía pública](../email-integration.md) y de `scripts/test-mail.php`, **no ejecutado aquí**:

   ```powershell
   php scripts/test-mail.php --send --recipient="DESTINATARIO"
   ```

   `DESTINATARIO` es una dirección propia autorizada, nunca una contraseña. El responsable mantiene toda configuración privada exclusivamente local; no pegar credenciales en chat, comandos ni evidencia. La herramienta exige consentimiento `--send` y configuración habilitada; `SUCCESS: Mail test submitted.`/exit0 solo acredita aceptación del transporte, no recepción. Debe comprobar personalmente entrada/spam y registrar un resultado saneado, sin direcciones ni secretos. La guía contiene etapas históricas anteriores a CU03: sus frases «OTP no implementado» no describen este corte.
2. **Padre + operador de despliegue explícitamente designado:** acordar ventana, permisos, inventario de migraciones reales y respaldo actual con restauración aislada demostrada antes de aplicar cambios. **026 no se aplicó a base viva en las unidades documentadas**; situación real no inspeccionada. No ejecutar migraciones a ciegas. El operador debe confirmar el estado de006 y pendientes reales bajo BM-032; esta entrega no incluye comandos de migración ni permiso de ejecución.
3. **Dueño M4 del esquema:** sincronización estructural de `database/schema.sql` con026 pendiente de coordinación. Reserva respetada, sin ediciones de esquema en este handoff.
4. **Responsable operativo + padre:** aceptar el flujo en el entorno autorizado, SMTP/TLS/recepción, HTTPS y comportamiento de sesiones, permisos y auditoría tras despliegue. BM-030/032/033 siguen siendo sus dueños; evidencia aislada no certifica operación institucional. Brechas consumidoras seguros/IA se conservan sin exigir implementación de todos los módulos para reconocer CU04 acotado.

## Preservación y entrega

El manual ya incorpora CU03: prefijo y apéndice se preservan íntegros, sin editarlo. IA sigue al final del plan; este documento no cierra M1 ni activa automáticamente otro módulo.

Residuos runtime históricos y scratch informados por las evidencias del factory/CU03 permanecen sin inspección ni limpieza; el éxito del runtime nuevo no prueba que los anteriores estén detenidos. Untracked observados por nombres: `NUL`, `database/datos_prueba_ghibli_sgiel.txt`, `design/operational-overview/screenshots/`, `docs/evidencias/operational-overview-screenshots/`, `gemini-code-1794806499080.txt`, `odd/scratch/kitchen-b986bb3b23e4/`, `odd/scratch/module4-cron-verifier/`, `odd/scratch/module4-cu50-cu51-verifier/`, `odd/scratch/module4-director-verifier/`, `pidiendograficos.txt` y `promp de descanso.txt`. Se preservaron sin leer su contenido ni borrar nada; propiedad/limpieza requieren alcance separado.

Sin acceso privado, conexiones, SMTP, migraciones, instalaciones, publicación, stage ni commit. El padre dispone revisión/entrega; ningún porcentaje automático ni aprobación global se deduce de este cierre documental.


---

## Actualización de Cierre — Unificación Visual y Migración Controlada (2026-11-20)

### 1. Unificación Estética Institucional (Paleta Ginura)
- **Referencia:** `C:\laragon\www\NAILA\prototipo_interactivo_s_g_i_e_l_ui_01_a_ui_05_y_maquetas_pdf_a4 (1).html`
- **Paleta aplicada:**
  - Encabezados y cabeceras: Verde bosque profundo `#1E4D2B`
  - Botones principales y acciones primarias: Púrpura terciopelo `#4A235A`
  - Fondo general: Gris claro `#F8F9FA`
  - Tarjetas y contenedores: Fondo blanco con bordes limpios `border-slate-200` y sombras suaves.
- **Vistas actualizadas:**
  - `views/auth/login.php` (CU-01)
  - `views/auth/change_password.php` (CU-02)
  - `views/auth/password_recovery.php` (CU-03)
  - `views/auth/password_recovery_reset.php` (CU-03)
  - `views/settings/index.php` (CU-04)
  - `views/audit/index.php` (CU-05)
  - `views/personnel/pin.php` (CU-45)
  - `views/personnel/reset_web.php` (CU-56)
  - `views/personnel/index.php` (botones y acciones para CU-45 y CU-56)
- **Contratos preservados:** Tokens CSRF, nombres de campo, identificadores (`id`), roles semánticos (`role="alert"`, `role="status"`), rutas backend y estructuras DOM autoritativas intactas.

### 2. Respaldo y Migración en Base Local (`sgiel`)
- **Respaldo generado:** `storage/backups/sgiel_backup_subsistema1_20261120.sql` (77 KB) vía `mysqldump`, excluido de Git.
- **Migración 026:** Verificada en `sgiel`. Tablas `password_recovery_quota`, `password_recovery_state` y `password_recovery_request` activas y con permisos otorgados a `sgiel_app_8f197b2d`.
- **Cuenta Directora:** `naila.lesiw` (`id_usuario: 2`, `email: lesiwnaila@gmail.com`, `activo: 1`, `debe_cambiar_password: 0`) preservada íntegramente.
- **Transporte de Correo CU-03:** Mantenido en modo simulado/acotado (sin envíos SMTP externos ni diferidos).

### 3. Resultados de Pruebas Ejecutadas
- `tests/access-module-acceptance.php`: **PASS** (135 checks, 0 failures)
- `tests/password-recovery.php`: **PASS** (53 checks, 0 failures)
- `tests/password-recovery-http.php`: **PASS** (64 checks, 0 failures)
- `tests/account-reset-actor-transaction.php`: **PASS** (43 checks, 0 failures)
- `tests/account-self-reset-contract.php`: **PASS** (70 checks, 0 failures)
- `tests/settings-mvp-acceptance.php`: **PASS** (70 checks, 0 failures)
- `tests/http.php`: **PASS** (239 checks, 0 failures)
- **Total:** 674 verificaciones ejecutadas — 0 fallos. Procesos y sockets cerrados y temporales limpiados.
