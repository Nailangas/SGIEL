# SGIEL — Gestión institucional de Esperanza de Luz

SGIEL es una aplicación web de apoyo a la gestión de la Fundación Esperanza de Luz. Está orientada al personal y a la Dirección: reúne información de personas, infantes y actividades para acompañar tareas administrativas y de cuidado, con acceso según el perfil y la operación.

Es un proyecto académico en evolución. Que una función aparezca en el código o en la documentación no garantiza que esté desplegada, validada o lista para producción.

## ¿Qué permite hacer?

- Consultar y gestionar información de personal, infantes, tutores y salas, según los permisos disponibles.
- Registrar asistencia, asignaciones de custodia, calendario infantil editable (`/calendario-infantil`) y otras actividades institucionales; consultar alertas y reportes.
- Registrar pagos operativos sobre liquidaciones emitidas (`/liquidacion/pagos`, reservado a `SuperAdmin`) y adjuntos probatorios en seguros e informes.
- Preparar borradores con el **Redactor Asistente**. Su resultado requiere revisión humana antes de cualquier uso oficial.
- Usar el **Consultor Asistente**, destinado a Dirección, para consultar la guía y datos autorizados en modo de lectura. Para responder necesita Ollama instalado, configurado y con el servicio disponible; su conversación es temporal y se borra al salir o recargar la página.

El [manual de usuario](docs/manual-usuario.md) explica los recorridos y el [backlog maestro](docs/backlog-maestro.md) reúne el seguimiento y los pendientes. No se debe interpretar esta presentación como una garantía de CRUD completo ni de cobertura de todos los procesos.

## Requisitos

- PHP compatible con `^8.2`, con sesiones y PDO MySQL, y Composer para instalar las dependencias PHP.
- Una instancia MySQL compatible con el esquema del proyecto. La evidencia de base de datos documenta ensayos con MySQL 8.4.3; no implica que cualquier instalación esté preparada o migrada.
- Apache es una opción para servir la aplicación: habilitar `mod_rewrite` y permitir la lectura de `.htaccess`. También puede usarse el servidor de desarrollo de PHP para trabajar localmente.
- Node.js y Playwright son opcionales y se usan para pruebas de navegador, no para ejecutar la aplicación. Ollama es opcional para la aplicación en general, pero necesario para las consultas del Consultor.

Las dependencias declaradas están en [composer.json](composer.json) y [package.json](package.json).

## Primeros pasos locales

1. Obtener el repositorio y abrir una terminal en su directorio raíz. Instalar las dependencias PHP:

   ```sh
   composer install --no-interaction --prefer-dist --no-plugins --no-scripts
   ```

2. Preparar una base de datos en un entorno controlado. [`database/schema.sql`](database/schema.sql) está pensado para una base vacía: no lo importes sobre tablas con datos. Para una instalación existente, un administrador debe comprobar el estado, contar con un respaldo recuperable y revisar las migraciones incrementales aplicables (incluyendo las recientes `049_calendario_actividad_infantil.sql` y `050_liquidation_payments.sql`); no ejecutarlas todas a ciegas. La [guía de base de datos](docs/evidencias/despliegue-base-datos.md) conserva procedimientos y evidencia por etapas, algunos históricos, no una instrucción para repetirlos.
3. Configurar la conexión mediante `SGIEL_DB_HOST`, `SGIEL_DB_PORT`, `SGIEL_DB_NAME`, `SGIEL_DB_USER` y `SGIEL_DB_PASSWORD`. Se requiere una cuenta dedicada distinta de `root` y una contraseña no vacía. Como alternativa local, [`config/Database.php`](config/Database.php) admite `config/local.php`; las variables de entorno tienen prioridad. Mantén ese archivo y las credenciales fuera del repositorio. La cuenta inicial de acceso a la aplicación necesita un procedimiento administrativo revisado; no se proporcionan credenciales predeterminadas.
4. Revisar los permisos mínimos de la cuenta de ejecución y la configuración necesaria para los módulos habilitados. El arranque web no prepara ni certifica el esquema, los permisos o la seguridad del despliegue.

Si se necesitan datos ficticios para pruebas, usarlos únicamente en un entorno aislado y desechable; no importar datos reales ni apuntar pruebas o semillas a una base operativa.

## Ejecutar en desarrollo

Desde la raíz, con PHP disponible en el PATH:

```sh
php -S 127.0.0.1:8080 -t . index.php
```

Abrir <http://127.0.0.1:8080/login>. Mantén el servidor de desarrollo limitado a la máquina local; no es un servidor público. Con Apache, la ruta depende del montaje: por ejemplo, `/SGIEL/login` como subdirectorio o `/login` en un host virtual cuya raíz sea el proyecto. El punto de entrada es [index.php](index.php).

## Documentación

- [Índice de documentación](docs/README.md) y [contexto del proyecto](docs/documentacion-proyecto.md).
- [Manual de usuario](docs/manual-usuario.md), [requisitos](docs/relevamiento-requisitos.md) y [diseño del sistema](docs/diseno-sistema.md).
- [Plan de pruebas](docs/testing/plan-pruebas.md) e [índice de evidencias](docs/evidencias/README.md).
- [Seguimiento del Consultor](odd/tasks/local-consultant.md) y [diagnóstico acotado con servicios reales](docs/evidencias/system-live-acceptance.md).

## Pruebas y comprobaciones

Con las dependencias PHP instaladas, el proyecto declara estas comprobaciones:

```sh
composer test:phone
composer analyse
php vendor/bin/phpunit --no-coverage
```

- `composer test:phone` ejecuta la prueba de teléfonos.
- `composer analyse` ejecuta PHPStan Nivel 5 sobre `models/`, `controllers/`, `services/`, `middleware/` y `lib/`.
- `php vendor/bin/phpunit --no-coverage` ejecuta la suite unitaria PHPUnit (22 tests).
- Para navegador, `npm run test:e2e-browser` (18 rutas + Dark Mode en Chromium sobre SQLite aislado) y `npm run test:browser` requieren Node.js y Playwright configurados en [package.json](package.json).
- `php tests/run-all.php` ejecuta la suite orquestada de 30 pruebas (las pruebas de PDF requieren `pdftotext` en el `PATH` y la fase nativa requiere MySQL).

Otras suites pueden necesitar servicios, extensiones o bases aisladas con permisos específicos: revisa sus requisitos antes de ejecutarlas. No se afirma que todas pasen en cualquier entorno.

## Límites y seguridad

El diagnóstico real documentado inicialmente observó 12 visitas HTTP 200 y dos consultas del Consultor con HTTP 200 (ver [condiciones y límites](docs/evidencias/system-live-acceptance.md)). En la verificación posterior sobre instancia local Apache/Laragon con cuenta `Directora` se recorrieron también 20 rutas en escritorio y móvil sin errores JavaScript ni desbordamientos horizontales; no obstante, esa comprobación no cubre todos los recorridos CRUD ni sustituye la aceptación visual y operativa humana completa ni la revisión visual de PDFs.

El sistema incluye endurecimiento en puntos de entrada (retiro de rutas de prototipo públicas, páginas de error `404`/`500` dedicadas, tokens CSRF en formularios del kiosco y separación de scripts/estilos de vistas hacia `public/`), pero maneja datos personales, sanitarios y administrativos. No publiques credenciales, respaldos, volcados ni capturas identificables. Antes de exponer una instalación, revisa accesos, HTTPS, sesiones, permisos y protección de archivos privados. Los controles existentes no constituyen una certificación de seguridad o cumplimiento. El calendario tampoco debe tomarse como certificación oficial de feriados; consulta las fuentes oficiales correspondientes.

## Licencia

SGIEL es un proyecto académico propietario; no se concede una licencia abierta ni autorización general de redistribución. Consulta [LICENSE.md](LICENSE.md). Las bibliotecas de terceros conservan sus propias licencias.
