# Verificación pendiente del seed F1

Estado: diagnóstico estático; no se ejecutó el seed ni un servidor SQL. No es evidencia de un recibo emitido.

## Liquidación

En `database/datos_prueba_sgiel.txt`, LIQ-01 referencia cinco jornadas cerradas de cinco horas cada una, VOL-01 con tarifa 4200 y ajuste positivo 1500. La emisión canónica (`models/WeeklyLiquidation.php`) congela la tarifa vigente y calcula horas × tarifa + ajuste: para esos datos, 25.00 horas, tarifa 4200.00 y total 106500.00. Aunque `bin/seed-f1-ghibli40.php:877` inserta literalmente ceros, el trigger BEFORE INSERT de `database/migrations/039_liquidacion_ajuste.sql` los reemplaza por la tarifa vigente y el total con ajuste. Por tanto, los ceros no demuestran un recibo incorrecto en una base con ese trigger; falta confirmar el comportamiento aislado y la presencia del trigger en el esquema aplicable. No se corrigió producción.

## Esquema y aislamiento

`database/schema.sql:311` no incluye `ajuste_monto` ni `ajuste_concepto`, mientras que el INSERT del seed los requiere; la migración 039 los agrega. `NativeMysqlFactory::schema()` carga solamente ese esquema, por lo que no puede probar directamente esa inserción. No se ejecutaron migraciones. Las columnas nombradas por los INSERT de retiro, aviso, reapertura, incidencia y alerta coinciden con las definiciones inspeccionadas; no implica validación completa de tipos, relaciones ni de todos los bloques.

`F1Ghibli40Seeder::run()` exige un archivo de backup bajo la raíz de su propio script y el include carga bootstrap; el CLI invoca `Database::getConexion()`. El fixture `IdempotentSeeder` usa otra implementación, por lo que no prueba F1. `NativeMysqlFactory::run()` crea su raíz bajo `storage/` del repositorio, fuera de la superficie autorizada, y su esquema carece de las columnas indicadas. Una prueba real requiere una copia aislada en temp con sus dependencias explícitas y configuración sintética, un servidor propio y esquema de fixture compatible, más un snapshot sintético válido en esa copia; sin tocar configuración o backups reales. Aún no hay comando seguro preparado.

## Privacidad

El archivo se declara dataset de prueba y usa nombres numerados, pero META identifica una cuenta directora existente; direcciones, teléfonos, identificadores y referencias a efectores no pueden certificarse como inexistentes o sintéticos solo por inspección textual. También contiene contraseñas y PIN de prueba predecibles; no deben reutilizarse como credenciales reales. La revisión completa de cada valor y garantía de ausencia de coincidencias personales permanece pendiente.
