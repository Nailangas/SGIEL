# Verificación pendiente del seed F1

Estado: el coordinador ejecutó el intento 15 aislado con éxito para el fixture mínimo; no es evidencia de un recibo real ni de cobertura completa.

## Liquidación

En `database/datos_prueba_sgiel.txt`, LIQ-01 referencia cinco jornadas cerradas de cinco horas cada una, VOL-01 con tarifa 4200 y ajuste positivo 1500. La emisión canónica (`models/WeeklyLiquidation.php`) congela la tarifa vigente y calcula horas × tarifa + ajuste: para esos datos, 25.00 horas, tarifa 4200.00 y total 106500.00. Aunque `bin/seed-f1-ghibli40.php:877` inserta literalmente ceros, el trigger BEFORE INSERT de `database/migrations/039_liquidacion_ajuste.sql` los reemplaza por la tarifa vigente y el total con ajuste. Por tanto, los ceros no demuestran un recibo incorrecto en una base con ese trigger; falta confirmar el comportamiento aislado y la presencia del trigger en el esquema aplicable. No se corrigió producción.

## Esquema y aislamiento

`database/schema.sql:311` no incluye `ajuste_monto` ni `ajuste_concepto`, mientras que el INSERT del seed los requiere; la migración 039 los agrega. `NativeMysqlFactory::schema()` carga solamente ese esquema, por lo que no puede probar directamente esa inserción. No se ejecutaron migraciones. Las columnas nombradas por los INSERT de retiro, aviso, reapertura, incidencia y alerta coinciden con las definiciones inspeccionadas; no implica validación completa de tipos, relaciones ni de todos los bloques.

`F1Ghibli40Seeder::run()` exige un archivo de backup bajo la raíz de su propio script y el include carga bootstrap; el CLI invoca `Database::getConexion()`. El fixture `IdempotentSeeder` usa otra implementación, por lo que no prueba F1. `NativeMysqlFactory::run()` crea su raíz bajo `storage/` del repositorio, fuera de la superficie autorizada, y su esquema carece de las columnas indicadas. Una prueba real requiere una copia aislada en temp con sus dependencias explícitas y configuración sintética, un servidor propio y esquema de fixture compatible, más un snapshot sintético válido en esa copia; sin tocar configuración o backups reales. Aún no hay comando seguro preparado.

## Preparación adicional (sin ejecución)

El CLI F1 (`bin/seed-f1-ghibli40.php:998`) no procesa opciones ni ofrece modo dry-run: conecta y llama a `run()` incluso si se le pasan argumentos. No se debe presentar una invocación con `--dry-run` como prueba sin escrituras. `bin/seed-local.php` sí valida sin escribir, pero utiliza otro manifest/importador y no demuestra el comportamiento F1.

La fábrica existente fija su raíz en `storage/seed-native-*` relativa a su propia copia (`lib/Seed/NativeMysqlFactory.php:59-64`), no acepta una raíz como parámetro y aplica solo `database/schema.sql`. Una vía aislada requiere copiar sus fuentes públicas y el esquema a una raíz temporal sintética con `storage/` propio, aplicar allí 039 una sola vez sobre la conexión de la fábrica y ejecutar la copia F1 con bootstrap y dataset sintéticos. La prueba debe mantener las comprobaciones de identidad y limpieza de la fábrica y el archivo de respaldo sintético no vacío; esto todavía no está implementado ni ejecutado. No existe todavía comando funcional preparado ni estimación fiable de duración.

El CLI F1 y su parser de secciones no son el importador narrativo `GhibliManifest`; el test debe construir explícitamente un dataset sintético de la forma que consume `F1Ghibli40Manifest` y verificar los totales reales y la ausencia de cambios en rollback. La revisión anterior de columnas INSERT sigue siendo parcial, no prueba compatibilidad integral de esquema.

## Fixture aislado: intento 14 y preparación

El comando funcional pendiente es `php tests/pending-seed-contract.php` sin argumentos; la fábrica usa su binario fijo y no admite selección mediante `--mysqld`. El modo sin base es `php tests/pending-seed-contract.php --prepare-only`.

El intento 14 ejecutado por el coordinador confirmó identidad del servidor propio, detención y limpieza, pero el CLI terminó con código 255: faltaba `models/PersonnelWebCredentials.php`, requerido por `models/PersonnelRegistration.php:4`. La copia de dependencias era incompleta; esta falla cerrada no demuestra un defecto de la aplicación ni un resultado exitoso del seed. No se afirma GREEN.

El fixture ahora copia recursivamente los `require_once` públicos alcanzables desde F1 y la fábrica, sin copiar `config/local.php` real ni `storage`; genera su propia configuración y comprueba las escrituras sintéticas. `--prepare-only` verifica el cierre y carga el bootstrap copiado sin iniciar MySQL. Las secciones opcionales de retiros, avisos, reportes, incidencias y alertas están vacías en el dataset mínimo: sus bucles no consultan tablas, por lo que esta prueba no verifica esas familias. El intento 15 del coordinador terminó con código 0 y `PASS synthetic F1 CLI counts and LIQ-01`; informó que el servidor propio se detuvo y se limpió. Solo cubrió un voluntario, cinco jornadas y LIQ-01; las demás familias estaban vacías. El fixture ampliado agrega secciones sintéticas y comprobaciones de valores y relaciones; su ejecución MySQL queda pendiente del coordinador y no se afirma que pase.

## Privacidad

La inspección del archivo completo encontró etiquetas numeradas de prueba para voluntarios, tutores e infantes, profesionales con nombres de prueba y contenido clínico presentado como escenario de prueba. META identifica una cuenta directora existente; también hay números con formato de DNI y teléfono, domicilios concretos y referencias a instituciones sanitarias y educativas. Sus etiquetas no prueban que no coincidan con personas, cuentas, números o lugares reales: no se certifica anonimización ni ausencia de datos identificables y corresponde revisar la cuenta y coincidencias antes de publicar. Contiene contraseñas y PIN predecibles; usar exclusivamente en entornos aislados no productivos, sin reutilización ni acceso real. No se modificaron credenciales.
