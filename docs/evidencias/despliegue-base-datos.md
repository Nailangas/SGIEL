# Desplegar cambios de base de datos sin perder historia

**Estado: autorizado por el usuario, bloqueado para ejecución por falta de acceso administrativo.** Esta actualización es solo documental: no hubo DDL, mutaciones de datos, respaldo ni restauración. No hay prueba actual de que MySQL coincida con `database/schema.sql`. No importar ese archivo sobre una base existente ni ejecutar todas las migraciones en orden numérico a ciegas.

La nueva autorización «si, porfavor ejecuta las migraciones, debe quedar todo en mysql, no hay datos sensibles.» sustituye la anterior prohibición humana de DDL solamente cuando se cumplan los prerrequisitos siguientes. No concede privilegios MySQL ni elimina la protección de datos. El [seguimiento de despliegue](../../odd/tasks/mysql-migration-deployment.md) conserva la solicitud completa y las tareas bloqueadas. No cambia el escritor activo ni su configuración.

**Próxima acción humana:** un administrador debe provisionar localmente una conexión de migración separada, con privilegios efectivos adecuados a la unidad seleccionada, sin enviar credenciales por chat ni ampliar privilegios de la cuenta web. No hace falta crear scripts ni un framework mientras falte ese acceso.

## Camino seguro

1. Identificar el entorno y la base destino sin publicar credenciales ni datos personales. Separar cuenta administrativa de migración y cuenta limitada de aplicación.
2. Obtener metadatos actuales y el registro de migraciones aplicado, si existe. Si no existe registro, reconstruir el estado con evidencia de estructura; no inventar aplicaciones históricas.
3. Generar un respaldo consistente mediante el procedimiento administrativo aprobado. Registrar ubicación protegida, fecha y checksum sin incorporar datos al repositorio.
4. Restaurar el respaldo en un entorno aislado y comprobar integridad. Un archivo de respaldo sin restauración comprobada no es recuperación validada.
5. Comparar cada migración con los metadatos restaurados y sus prerrequisitos. Resolver desconocidos antes de ejecutar DDL.
6. Probar únicamente la unidad aprobada en ese entorno aislado. Conservar comandos, versión MySQL, salida, errores y comprobaciones de integridad sin datos clínicos identificables.
7. Coordinar una ventana sin escrituras concurrentes, desplegar código compatible y esquema según el orden validado y comprobar los flujos públicos afectados.
8. Registrar resultado real y actualizar el plan; ante cualquier fallo, detener la secuencia. No ejecutar el resto para intentar compensar el error.

Ningún paso de esta lista se ejecutó como parte de T37. La consulta de metadatos de solo lectura posterior, informada por el padre, aporta evidencia parcial para los pasos 1–2, no acredita su cierre ni los pasos 3–8.

## Evidencia actual y límites

- Contexto de esta preparación: rama `feat/sprint-1-security`, HEAD `2c2fb85dbd3f9b28ec76ee585d99c94caad12347`.
- El padre consultó mediante `Database::getConexion`: MySQL 8.4.3, base `sgiel`, 25 tablas InnoDB. No se observaron rutinas visibles para la cuenta actual; su visibilidad limitada no demuestra ausencia global.
- En `vacuna_infante` existen `estado_vacunacion`, `fecha_aplicacion` nullable, `lote` y `centro_salud_efector`. Falta `id_alerta_pendiente`; el enum de `alerta_sistema.tipo_alerta` no incluye `Dosis Pendiente`. No es prueba de cumplimiento completo de 015 ni autorización para saltar sus guardas y ejecutar 016.
- La evidencia saneada de permisos confirma una cuenta limitada de aplicación, sin CREATE, ALTER ni CREATE ROUTINE ni privilegios administrativos para migrar. No se reproducen cuentas, valores de grants ni credenciales. No reintentar DDL con esa cuenta.
- Hay otras tablas faltantes por reconciliar: el delta completo contra el contrato canónico sigue pendiente. Comparar tablas, columnas, tipos, nulabilidad, defaults, claves, índices, restricciones y rutinas; no asumir que reproducir archivos históricos reconstruye todo lo faltante.
- `database/backup_sgiel_pre_migration.sql` existe, pero no se leyó su contenido ni se validó su consistencia o restauración. No tratarlo como respaldo listo. Obtener respaldo consistente protegido y restaurarlo en MySQL aislado; comparar metadatos y agregados de filas sin publicar datos personales.
- El padre informa `command -v mysqldump` exit 1: no se encontró en el PATH consultado. La búsqueda de `mysql` no llegó a ejecutarse; no se afirma que los clientes estén desinstalados. Resolver herramientas por el procedimiento administrativo, no mediante cambios de configuración en esta unidad.

## Inventario preparado, no secuencia de ejecución

Fuentes: [migraciones](../../database/migrations/) y [contrato canónico](../../database/schema.sql). Su presencia no acredita aplicación histórica. Seleccionar únicamente el delta validado, respetando dependencias y ensayándolo primero sobre la restauración aislada.

| Archivo en `database/migrations/` | Cambio preparado / cautela |
| --- | --- |
| `001_system_settings.sql` | Crea parámetros e inserta singleton; IF NOT EXISTS no valida un objeto previo. |
| `002_personnel_pin_hash.sql` | Amplía `pin_fichaje`; preservar valores y verificar tipo previo. |
| `003_aviso_inasistencia.sql` | Añade procedencia y estados de avisos; no repetir columnas existentes. |
| `004_observacion_pedagogica.sql` | Crea tabla con claves a infante/usuario; comprobar dependencias. |
| `005_dispositivo_fichaje.sql` | Crea dispositivos y token hash único con FK a usuario. |
| `006_usuario_password_change.sql` | Añade indicador de cambio de contraseña. |
| `007_vacante_72hs.sql` | Crea/llama/elimina rutina, transforma estados históricos y renombra vencimiento; guardas y resolución previa de NULL ambiguos obligatorias. |
| `008_alerta_seguro_dias.sql` | Añade parámetro y CHECK de días de alerta. |
| `009_comedor_corte_turno.sql` | Añade hora de corte y CHECK de formato. |
| `010_kiosco_token_dias.sql` | Añade duración del token y CHECK. |
| `011_ia_parametros.sql` | Añade parámetros de IA y CHECK; no modifica el proveedor del escritor. |
| `012_paginacion_filas.sql` | Añade tamaño de página y CHECK. |
| `013_cardiograma_profesional.sql` | Añade firmante/matrícula si faltan; existencia no prueba tipo correcto. |
| `014_alergia_contract.sql` | Reconcilia alergias con guardas estrictas; retiene rutina y repetir CREATE puede fallar. |
| `015_vacuna_contract.sql` | Reconcilia dosis, fecha y CHECK; retiene rutina, valida estructura/datos y puede rechazar repetición o variantes posteriores. |
| `016_vaccine_pending_alert.sql` | Tras verificar contrato 015, añade enum y vínculo de alerta UNIQUE/FK; sin backfill, retiene rutina y rechaza inventario parcial/ya migrado. |

No ejecutar ninguno ahora. Las rutinas retenidas de 014–016 requieren inspección administrativa explícita; no borrarlas automáticamente para forzar repetición. Los preflights preparados también requieren selección e inspección antes de usarlos; no se ejecutaron en esta unidad.

## Bloqueos conocidos

| Área | Estado que debe resolverse |
| --- | --- |
| Migraciones iniciales 001–003 | Aplicación histórica no establecida por completo. No inferir que nunca se ejecutaron. |
| Cambios posteriores 004–013 | Preparados en unidades distintas; esta sesión no acredita su despliegue. Revisar dependencias y variantes antes de aplicar. |
| Vacantes, migración 007 | Vencimientos activos NULL ambiguos requieren decisión respaldada por evidencia; no inventar fechas ni sobrescribir vencimientos explícitos. |
| Alergias, migración 014 | Preparada y revisada estáticamente. Falta compilación y ejecución MySQL real; revisión nativa pausada. |
| Vacunas CU32 | Hay columnas de 015 presentes, pero el contrato completo no está validado y falta el vínculo/enum de 016; no desplegar como reconciliado. |
| Permisos administrativos | El permiso humano no crea privilegios MySQL. No reintentar la antigua denegación de CREATE ni ampliar privilegios de la cuenta web. |

## Precauciones específicas de alergias

- Conservar nombres físicos `alergeno`, `severidad`, `menu_sustituto_indicado`; la aplicación conserva sus claves públicas mediante alias.
- Preservar por separado `Severa` y `Severa Anafilaxia`. No convertir registros clínicos para acomodarlos a una enum más estrecha.
- La migración preparada valida metadatos antes de DDL y exige el CHECK esperado y aplicado. Una estructura desconocida exige revisión, no adaptación silenciosa.
- La rutina `sgiel_migrate_014` queda retenida intencionalmente. Su eliminación requiere inspección y acción administrativa explícita; no ejecutar limpieza automática ni repetir el archivo suponiendo idempotencia completa.
- DDL MySQL puede confirmar cambios implícitamente. Una transacción PHP no garantiza revertir una secuencia de ALTERs.

## Recuperación y aceptación

Antes del despliegue, documentar quién puede detener escrituras, recuperar el respaldo validado y reconciliar cambios posteriores al respaldo. Una restauración que descarta escrituras nuevas es una operación con pérdida potencial: requiere decisión explícita, nunca ejecución automática. Revertir solamente PHP puede dejar código incompatible con el esquema modificado.

Aceptar la unidad solamente después de comprobar en el entorno objetivo: estructura, claves y restricciones, preservación de registros, autorización del actor, auditoría atómica y flujos públicos afectados. SQLite y comprobaciones textuales de SQL no sustituyen esa prueba.

## Referencias y continuidad

- [Origen y mapeo del esquema](reconciliacion-base-datos.md)
- [Verificación independiente S45](reconciliacion-base-datos-s45.md)
- [Revisión nativa pausada: raíz y lineage](revision-alergias-diferida.md)
- [Plan de cierre](../plan-de-cierre.md)

Este documento registra autorización humana condicionada, no concede acceso administrativo, consentimiento nativo ni presupuesto de reintentos. La ejecución real sigue bloqueada hasta cumplir acceso separado, respaldo/restauración validada, delta y ensayo aprobados, ventana de mantenimiento y recuperación explícita. No consulta ni reutiliza revisiones consumidas de alergias o vacunas.
