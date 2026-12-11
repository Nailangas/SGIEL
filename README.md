# SGIEL — Gestión institucional de Esperanza de Luz

Aplicación web para apoyar la gestión de personal, infantes y actividades de la Fundación Esperanza de Luz. Reúne legajos, asistencia, asignaciones y procesos administrativos en una interfaz con acceso según el perfil del usuario.

Proyecto académico en evolución: la existencia de un módulo en el código no implica que su despliegue, permisos de base de datos o validación operativa estén completos. Consultá la [documentación del proyecto](docs/documentacion-proyecto.md) y las [evidencias técnicas](docs/evidencias/README.md) para conocer el alcance y las limitaciones de cada entrega.

## Subsistemas y Módulos Operativos (56 Casos de Uso)

El catálogo vigente comprende 56 casos de uso organizados en 6 subsistemas y 12 módulos operativos bajo arquitectura MVC en PHP nativo (^8.2) y diseño relacional MySQL en Tercera Forma Normal (3FN / 3NF). La tabla describe alcance, no certifica implementación, despliegue ni aceptación de todos los CU; los estados pertenecen al [backlog maestro](docs/backlog-maestro.md). La [especificación de 43 CU](docs/project-specification.md) conserva la línea base histórica sin renumeración:

| Subsistema | Módulos | Alcance funcional y casos de uso |
| --- | --- | --- |
| **1. Seguridad y Auditoría** | M1: Seguridad y acceso | Inicio/cierre de sesión, roles (`SuperAdmin`, `Personal Pedagogico`), CSRF, auditoría inmutable con exportación PDF en modal, parámetros dinámicos versionados con CAS (`/configuracion`) incluyendo autodetección local de modelos Ollama (`/api/tags`) y vigencia de PIN temporal (`fichaje_codigo_vigencia_minutos`), recuperación web de cuenta, respaldo temporal de fichaje y regeneración de PIN bcrypt en `pin_fichaje` (CU01–05, CU45, CU56). |
| **2. Personal y Custodia** | M2: Padrón y personal<br>M3: Disponibilidad y ausencias<br>M4: Custodia y fichaje<br>M5: Liquidación | Alta, baja lógica, reactivación individual/masiva, búsqueda y ordenamiento por DNI/Nombre, edición sincronizada con legajo; disponibilidad y avisos; asignación de custodia; terminal kiosk con modo claro/oscuro, solicitud por DNI y fichaje con DNI y PIN temporal recibido por correo en la terminal autorizada, y regularización de jornadas; liquidación con tarifa congelada y recibos A4 (CU06–17). |
| **3. Infantes y Matrículas** | M6: Salas y tutores<br>M7: Encolado FIFO<br>M8: Movimientos y legajo | Registro de tutores y salas con ratio/cupo; lista de espera FIFO y reservas de vacantes con plazo parametrizable (120 h por defecto); movimientos en lote, archivo histórico, legajo y observaciones pedagógicas append-only (CU18–29, CU46–47, CU55). |
| **4. Cuidados y Nutrición** | M9: Asistencia y comedor | Registro de asistencia con proveniencia inmutable de custodia y retiros anticipados auditados (`retiro_infante` / `retiro_evento`); cálculo de raciones con corte de turno configurable (`comedor_corte_turno_hora`), emisión de órdenes y consulta preventiva diferenciada (`/comedor` solo Dirección y `/salud-preventiva` para Auxiliar) (CU30, CU36, CU52). |
| **5. Salud y Seguros** | M10: Salud clínica 3FN<br>M11: Pólizas institucionales | Ficha médica, vacunas por dosis, alergias tipificadas, aptos físicos (vista `certificado_apto_fisico`) y cardiogramas profesionales en 3FN; pólizas de seguros EBY con histórico versionado inmutable y control de vigencias configurable (CU31–35, CU37, CU48–49). |
| **6. Reportes e Inteligencia** | M12: Alertas y Redactor Asistente Nivel 1 | Tareas periódicas CLI (`bin/cron.php`), alertas preventivas no punitivas (aptos vencidos, omisión de asistencia, inasistencias reiteradas y seguros por vencer); Redactor Asistente (Nivel 1) con 6 plantillas legales EBY/DGPJRP (Disposición N° 25/2025 y 664/2022 ODS 2030), Volcado Crudo + Glosario Comunitario Barrio A-4 bajo anonimización Ley N° 25.326, DDJJ de pólizas M10, Checklist Legal Preventivo, fallback offline determinístico, validación humana obligatoria, reapertura auditada (`annual_report_reopenings`) y ganchos de escalabilidad Fase 2 (CU38–44, CU50–51, CU53–54). |

### Reglas del Dominio Institucional

- **Cadena de custodia ex-ante y retiros auditados:** Toda asignación (CU12), evento de toma de asistencia (CU30) y retiro anticipado de infante (`retiro_infante` / `retiro_evento`) registra de forma inmutable la responsabilidad del personal activo (`asignacion_custodia_version`, `asistencia_evento`, `retiro_evento`).
- **Parametrización dinámica sin constantes rígidas:** Los umbrales operativos (ventana de confirmación FIFO de **72 horas** por defecto, anticipación de alerta de pólizas EBY de 15 días por defecto, umbral de inasistencias reiteradas, hora de corte de comedor, vigencia de terminal de 30 días, **vigencia de PIN temporal de 10 minutos por defecto**, modelo de Ollama autodetectado vía `/api/tags` con predeterminado `llama3.1:8b` / respaldo `qwen2.5:7b`, `llama3.2:3b`, `mistral:7b` y timeout de Ollama de **45 segundos** por defecto) se configuran en tiempo real desde `/configuracion` por la Directora, protegidos mediante concurrencia optimista CAS (`parametro_sistema.version`) y registrados en `log_auditoria`.
- **Privacidad y secreto profesional (Ley N.º 25.326 y Ley N.º 26.529):** El personal de sala accede a alertas alimentarias indispensables en `/salud-preventiva` y la Dirección gestiona el tablero `/comedor`; los diagnósticos y el legajo clínico completo permanecen estrictamente reservados a la Dirección. En M12, todo prompt enviado a Ollama anonimiza DNIs y nombres propios de infantes/tutores/personal. Los PINs de 4 dígitos se almacenan exclusivamente como hash `bcrypt` en `personal_voluntario.pin_fichaje`.
- **Alertas preventivas no punitivas:** Los avisos automáticos por inasistencias reiteradas (CU39), omisión de asistencia (CU51) y aptos vencidos (CU50) orientan el acompañamiento social y la prevención operativa; no constituyen sanciones ni generan asistencias automáticas.
- **Supervisión humana obligatoria (*Human-in-the-loop*):** La redacción asistida mediante IA local (Ollama multi-modelo o fallback determinístico offline) produce borradores preliminares estructurados según 6 plantillas institucionales. Requiere revisión, edición y declaración humana obligatoria por la Directora para ser aprobada oficialmente (CU43/CU44/CU53), admitiéndose el descarte justificado (CU54) y la reapertura auditada vía modal con resguardo de snapshot JSON (`annual_report_reopenings`).
- **Diferidos formalmente delimitados:** Validación independiente pendiente del flujo actual de terminal; deep links JWT persistentes (CU10); dictado por voz `es-AR`, galería semanal EXIF y adaptador multi-proveedor (ganchos visuales Fase 2 preparados en M12); y procesamiento en cola asíncrona para IA en CU42 (actualmente síncrona con fallback).

Los permisos combinan perfiles web, estado del personal y condiciones propias de cada operación. `SuperAdmin` y `Personal Pedagogico` son los perfiles principales; no todas las acciones están habilitadas para ambos. Las **104 entradas de ruta** (**138** manejadores HTTP) declaradas pueden consultarse en [`config/routes.php`](config/routes.php) y los procedimientos en el [manual de usuario](docs/manual-usuario.md).

## Tecnologías

- **Servidor:** PHP 8.2 o superior compatible con Composer, arquitectura MVC nativa y PDO MySQL.
- **Persistencia:** diseño MySQL 8.4 en Tercera Forma Normal (3FN): **50 tablas base** en `sgiel` (**47** tablas de dominio tras migraciones `001`–`048`, **2** tablas operativas de control de semilla `seed_run`/`seed_owned` y **1** ledger `schema_migrations`), **1 vista** (`certificado_apto_fisico`), **1 procedimiento** (`sgiel_migrate_018`), **69 claves foráneas**, **27 `UNIQUE`**, **31 `CHECK` constraints** y **22 triggers** de integridad e inmutabilidad. Ver [criterios de datos y esquema](docs/diseno-sistema.md).
- **Interfaz:** plantillas PHP con escape estricto, CSS y JavaScript estructurado con paridad completa de **Modo Claro / Modo Oscuro** persistente (`sgiel-theme`), tira compacta de Agenda y Cumpleaños, ordenamiento clickeable por DNI/Nombre en listados y vista previa modal unificada para exportaciones PDF.
- **Bibliotecas:** Dompdf para PDF A4, League CSV, libphonenumber y PHPMailer.
- **Herramientas de desarrollo:** PHPStan y pruebas de navegador con Playwright/Node.js; Node.js no es una dependencia del servidor de la aplicación.

Las dependencias se declaran en [`composer.json`](composer.json) y [`package.json`](package.json). Ver [componentes reutilizados y sus límites](docs/reusable-libraries.md).

## Puesta en marcha local

### 1. Preparar el entorno

Se necesita PHP con sesiones y PDO MySQL, Composer y una instancia MySQL compatible con el esquema. Para Apache, habilitar `mod_rewrite` y la lectura de `.htaccess` (`AllowOverride All`). Laragon es una opción de entorno local, no un requisito exclusivo.

Desde la raíz del proyecto, instalar las dependencias PHP bloqueadas:

```sh
composer install --no-interaction --prefer-dist --no-plugins --no-scripts
```

### 2. Configurar la base de datos de forma privada

[`config/Database.php`](config/Database.php) admite estas variables de entorno:

| Variable | Uso |
| --- | --- |
| `SGIEL_DB_HOST` | Servidor; por defecto `127.0.0.1`. |
| `SGIEL_DB_PORT` | Puerto; por defecto `3306`. |
| `SGIEL_DB_NAME` | Base de datos; por defecto `SGIEL`. |
| `SGIEL_DB_USER` | Cuenta de ejecución dedicada, distinta de `root`. |
| `SGIEL_DB_PASSWORD` | Contraseña no vacía; sin valor predeterminado. |

Como alternativa local, el adaptador admite un archivo ignorado `config/local.php` que devuelva un array con esas mismas claves. Las variables de entorno tienen prioridad, incluso cuando están vacías. No publiques ese archivo ni credenciales en el repositorio.

La preparación de la base debe realizarla un administrador sobre un entorno controlado:

- `database/schema.sql` es un esquema para una **base vacía**, no un actualizador de instalaciones existentes. No importarlo sobre tablas con datos.
- Antes de aplicar migraciones, verificar el estado del esquema, las instrucciones de cada entrega y un respaldo privado recuperable. No asumir que todas están aplicadas ni ejecutarlas indiscriminadamente.
- Usar una cuenta de ejecución con los permisos mínimos requeridos por los módulos habilitados, sin privilegios administrativos de esquema. No hay credenciales predeterminadas para iniciar sesión; la cuenta inicial requiere un procedimiento administrativo revisado.

Consultar las [condiciones de despliegue de base de datos](docs/evidencias/despliegue-base-datos.md). El arranque web no sustituye la preparación ni la validación del esquema.

### 3. Iniciar la aplicación

Con `php` disponible en el PATH, ejecutar desde la raíz:

```sh
php -S 127.0.0.1:8080 -t . index.php
```

Abrir <http://127.0.0.1:8080/login>. Mantener `index.php` como router y el servidor de desarrollo limitado a la interfaz local; no utilizarlo como servidor público.

Con Laragon/Apache y el proyecto montado como subdirectorio, la entrada habitual es `/SGIEL/login`. En un host virtual cuyo directorio raíz sea el proyecto, es `/login`. El punto de entrada HTTP es [`index.php`](index.php).

### 4. Recuperación de contraseña local (CU-03)

Abrir `/SGIEL/recuperar-contrasena` (o sin `/SGIEL` en un host raíz). Solicitar solo con DNI de ocho dígitos: las dos pantallas no piden correo y el restablecimiento conserva el DNI enviado. API/pruebas mantienen compatibilidad con correo explícito opcional. El OTP es de seis dígitos (conservar ceros iniciales), dura 15 minutos, es de un solo uso y permite hasta cinco intentos inválidos; solo se guarda su hash SHA-256. El correo ofrece el código grande seleccionable y texto plano alternativo, sin JavaScript ni enlaces con OTP. Solo tras envío y activación confirmados se muestra prominentemente el destino parcialmente oculto; los demás resultados son genéricos. La configuración local explícita y sin secretos usa Mailpit/MailCatcher en `127.0.0.1:1025`; si falla, `MailTransport` guarda el mensaje en `storage/mail_outbox/`. Leer el OTP solo desde el explorador/editor local y enviarlo por el formulario de `/SGIEL/recuperar-contrasena/restablecer`; el alias anterior `/restablecer-contrasena` continúa disponible. El aviso es constante y no confirma cuenta ni entrega. Nunca publicar el outbox ni desplegar la configuración local. Ver [configuración y límites](docs/email-integration.md#cu-03-local-en-laragon-t35).

> Publicado en `origin/feat/functional-completion` hasta `040ce66`; ver [registro](odd/tasks/ux-findings-closure.md#log). S8/T12 siguen abiertos, sin certificación integral.

## Estado de auditoría UX

S8/T12 siguen abiertos, sin aceptación integral: el último resultado informado es job 48, exit 0 en 57 s, con disponibilidad 8/8 y matrícula 10/10 en entorno aislado. La revisión visual PDF continúa pendiente. Consultar el [checkpoint y límites](docs/evidencias/ux-current-checkpoint.md) y la [matriz de cobertura](docs/evidencias/ux-view-trace.md).

## Verificación y desarrollo

Comprobaciones declaradas por el proyecto, una vez instaladas las dependencias:

```sh
composer test:phone
composer analyse
composer audit
```

`test:phone` y `analyse` son scripts de `composer.json`; `audit` es un comando de Composer. Las herramientas de navegador se describen en `package.json`, con el script `npm run test:browser`.

Antes de ejecutar otras pruebas, consultar el [plan de pruebas](docs/testing/plan-pruebas.md): algunas necesitan Apache, extensiones adicionales o bases desechables con permisos específicos. No dirigir pruebas, semillas ni importaciones a datos reales. Una prueba con SQLite o fixtures no demuestra compatibilidad operativa con MySQL ni preparación para producción.

## Seguridad y límites de despliegue

- El sistema maneja datos personales, sanitarios y administrativos. No publicar volcados, exportaciones, respaldos, archivos de prueba con datos personales ni capturas identificables.
- Mantener secretos fuera del control de versiones; no compartir contraseñas, PIN ni hashes. Guardar respaldos fuera del directorio público y limitar su acceso.
- La aplicación incluye autorización, controles CSRF y auditoría en sus flujos; esto no constituye una certificación de seguridad ni de cumplimiento normativo.
- Antes de una exposición pública, revisar HTTPS, sesiones, permisos, restricciones de acceso HTTP, protección frente a intentos de acceso reiterados y dependencias. No servir pruebas, respaldos ni configuración privada.
- Correo, tareas programadas, PDF y generación asistida de memoria anual requieren revisar su configuración y evidencias específicas. No se garantiza que los servicios externos estén disponibles ni que las tareas estén programadas en una instalación concreta. Los borradores asistidos requieren revisión humana.
- La trazabilidad histórica y otros casos de uso conservan límites documentados; no inferir estados pasados a partir de los registros actuales. Ver [consulta de custodia y limitaciones](docs/evidencias/custodia-historica-cu29.md).

## Documentación

| Recurso | Contenido |
| --- | --- |
| [Backlog maestro](docs/backlog-maestro.md) | Agenda canónica vigente de los 56 casos de uso y estados acotados. |
| [Documentación del proyecto](docs/documentacion-proyecto.md) | Contexto y organización general del corpus documental. |
| [Requisitos](docs/relevamiento-requisitos.md) | Necesidades, alcance, 6 subsistemas, 12 módulos y reglas del dominio. |
| [Diseño del sistema](docs/diseno-sistema.md) | Arquitectura MVC, esquema MySQL en 3FN y diagramas. |
| [Manual de usuario](docs/manual-usuario.md) | Guía práctica de uso por roles y procedimientos. |
| [Plan de pruebas](docs/testing/plan-pruebas.md) | Pirámide de pruebas, suites ejecutadas, criterios de calidad y evidencias QA. |
| [Continuidad operativa](docs/backlog-maestro.md#continuidad-operativa-consolidada--corte-documental-sin-ejecución-nueva) | Prioridades, diferidos, próximos pasos y handoff único; evidencia histórica separada de aceptación. |
| [Evidencias técnicas](docs/evidencias/README.md) | Verificaciones y restricciones por entrega. |

## Estructura del repositorio

```text
index.php       Punto de entrada y despacho HTTP
config/         Conexión, bootstrap y rutas
controllers/    Coordinación de las operaciones
models/         Acceso a datos y reglas de persistencia
middleware/     Autenticación y autorización
views/          Plantillas de interfaz
public/         Recursos estáticos
services/       Servicios de apoyo
bin/            Herramientas de línea de comandos
database/       Esquema, migraciones y verificaciones de base de datos
docs/           Documentación funcional y técnica
tests/          Pruebas y fixtures
```

## Licencia

SGIEL es un proyecto académico de carácter **propietario**. No se concede una licencia de código abierto ni autorización general para redistribuirlo. Consultar el [aviso de licencia](LICENSE.md). Las bibliotecas de terceros conservan sus respectivas licencias.

**Asistencia Inteligente:** Redactor Asistente está disponible. Dirección puede enviar consultas al Consultor Asistente y recibir respuestas con registros y fuentes mediante la ruta autenticada; la disponibilidad depende de Ollama y la configuración local. Cerrar el panel conserva la conversación y el borrador durante la página; salir, recargar o cerrar la pestaña los borra. La conexión con servicios reales aún no ha sido verificada. Las rutas `/secretario-redactor` y `/memoria-anual` permanecen como alias compatibles.
