# Desplegar cambios de base de datos sin perder historia

**Estado: preparación documental, no ejecución.** No hay prueba actual de que MySQL coincida con `database/schema.sql`. No importar ese archivo sobre una base existente ni ejecutar todas las migraciones en orden numérico a ciegas.

## Camino seguro

1. Identificar el entorno y la base destino sin publicar credenciales ni datos personales. Separar cuenta administrativa de migración y cuenta limitada de aplicación.
2. Obtener metadatos actuales y el registro de migraciones aplicado, si existe. Si no existe registro, reconstruir el estado con evidencia de estructura; no inventar aplicaciones históricas.
3. Generar un respaldo consistente mediante el procedimiento administrativo aprobado. Registrar ubicación protegida, fecha y checksum sin incorporar datos al repositorio.
4. Restaurar el respaldo en un entorno aislado y comprobar integridad. Un archivo de respaldo sin restauración comprobada no es recuperación validada.
5. Comparar cada migración con los metadatos restaurados y sus prerrequisitos. Resolver desconocidos antes de ejecutar DDL.
6. Probar únicamente la unidad aprobada en ese entorno aislado. Conservar comandos, versión MySQL, salida, errores y comprobaciones de integridad sin datos clínicos identificables.
7. Coordinar una ventana sin escrituras concurrentes, desplegar código compatible y esquema según el orden validado y comprobar los flujos públicos afectados.
8. Registrar resultado real y actualizar el plan; ante cualquier fallo, detener la secuencia. No ejecutar el resto para intentar compensar el error.

Ningún paso de esta lista se ha ejecutado como parte de T37.

## Bloqueos conocidos

| Área | Estado que debe resolverse |
| --- | --- |
| Migraciones iniciales 001–003 | Aplicación histórica no establecida por completo. No inferir que nunca se ejecutaron. |
| Cambios posteriores 004–013 | Preparados en unidades distintas; esta sesión no acredita su despliegue. Revisar dependencias y variantes antes de aplicar. |
| Vacantes, migración 007 | Vencimientos activos NULL ambiguos requieren decisión respaldada por evidencia; no inventar fechas ni sobrescribir vencimientos explícitos. |
| Alergias, migración 014 | Preparada y revisada estáticamente. Falta compilación y ejecución MySQL real; revisión nativa pausada. |
| Vacunas CU32 | Contrato físico y aplicación todavía divergentes; no desplegar como reconciliado. |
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

Este documento no concede acceso administrativo, consentimiento nativo, presupuesto de reintentos ni permiso para modificar datos reales.
