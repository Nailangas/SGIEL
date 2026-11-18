# SGIEL — Gestión institucional de Esperanza de Luz

Aplicación web para apoyar la gestión de personal, infantes y actividades de la Fundación Esperanza de Luz. Reúne legajos, asistencia, asignaciones y procesos administrativos en una interfaz con acceso según el perfil del usuario.

Proyecto académico en evolución: la existencia de un módulo en el código no implica que su despliegue, permisos de base de datos o validación operativa estén completos. Consultá la [documentación del proyecto](docs/documentacion-proyecto.md) y las [evidencias técnicas](docs/evidencias/README.md) para conocer el alcance y las limitaciones de cada entrega.

## Funcionalidades

| Área | Alcance disponible en el código |
| --- | --- |
| Acceso y administración | Inicio y cierre de sesión, perfiles, configuración del sistema y consulta de auditoría. |
| Personal | Registro, búsqueda, edición, baja lógica, exportaciones, disponibilidad y avisos de ausencia. |
| Organización diaria | Asignación de sala y turno, terminal de fichaje, jornadas y regularización de registros inconclusos. |
| Gestión infantil | Tutores, legajos, salas, matrículas, lista de espera, asistencia y observaciones pedagógicas. |
| Salud y comedor | Ficha médica, vacunas, alergias, aptos físicos, estudios y planificación de raciones. |
| Administración institucional | Liquidaciones, comprobantes, seguros, alertas y memoria anual con exportación PDF. |

Los permisos combinan perfiles web, estado del personal y condiciones propias de cada operación. `SuperAdmin` y `Personal Pedagogico` son los perfiles principales; no todas las acciones están habilitadas para ambos. Las rutas declaradas pueden consultarse en [`config/routes.php`](config/routes.php) y los procedimientos en el [manual de usuario](docs/manual-usuario.md).

## Tecnologías

- **Servidor:** PHP 8.2 o superior compatible con Composer, arquitectura MVC nativa y PDO MySQL.
- **Persistencia:** MySQL; el esquema y las migraciones se mantienen en `database/`.
- **Interfaz:** plantillas PHP, HTML, CSS y JavaScript.
- **Bibliotecas:** Dompdf para PDF, League CSV, libphonenumber y PHPMailer.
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

## Verificación y desarrollo

Comprobaciones declaradas por el proyecto, una vez instaladas las dependencias:

```sh
composer test:phone
composer analyse
composer audit
```

`test:phone` y `analyse` son scripts de `composer.json`; `audit` es un comando de Composer. Las herramientas de navegador se describen en `package.json`, con el script `npm run test:browser`.

Antes de ejecutar otras pruebas, consultar el [inventario](docs/testing/inventario.md) y la [metodología](docs/testing/metodologia.md): algunas necesitan Apache, extensiones adicionales o bases desechables con permisos específicos. No dirigir pruebas, semillas ni importaciones a datos reales. Una prueba con SQLite o fixtures no demuestra compatibilidad operativa con MySQL ni preparación para producción.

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
| [Documentación del proyecto](docs/documentacion-proyecto.md) | Contexto y organización general. |
| [Requisitos](docs/relevamiento-requisitos.md) | Necesidades y alcance funcional. |
| [Diseño del sistema](docs/diseno-sistema.md) | Arquitectura y decisiones de diseño. |
| [Manual de usuario](docs/manual-usuario.md) | Uso de las funciones por perfil. |
| [Registro de implementación](docs/implementation-ledger.md) | Entregas y diferencias respecto de la base documental. |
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
