# Resúmenes históricos, no logs crudos

Fuente: [registro canónico, sección Log](../../../odd/tasks/post-skeleton-completion.md). Son reportes allí atribuidos, no salidas originales conservadas ni ejecuciones nuevas de esta unidad. Cuando el registro no documenta una fecha, duración o salida completa, se desconoce; no se inventa.

| Referencia | Informe y contexto |
|---|---|
| L4–L6 | Verificador independiente: flujo HTTP amplio 208 PASS y modelo enfocado PASS para CU43; revisión nativa aprobada para ese cambio; commit `39f101e`. |
| L35 | Verificador independiente: CU19, 43 PASS, salida 0, stderr vacío; candidato selectivo, commit `656137f`. Revisión RDD bloqueada, no aprobada. |
| L37 | Verificador independiente: CU21 y regresión CU19, 75 PASS, salida 0, stderr vacío; commit `3455fec`. |
| L39 | Verificador independiente: CU25 parcial y anteriores, 110 PASS, salida 0, stderr vacío; commit `71dc538`. |
| L40 | Verificador independiente: CU03 PIN administrativo y anteriores, 138 PASS, salida 0, stderr vacío; commit `78a5d84`. |
| L44 | Verificador independiente: árbol con CU20 pendiente, 179 PASS, salida 0, stderr vacío; no existe commit CU20. No es un resultado del HEAD limpio. |
| L54 | Verificador independiente `mwdmgpsg-2y-yi93`: T17 S27/S28 funcional en SQLite, 220 PASS, salida 0, stdout 8464 bytes, stderr 0; ocho lints PHP y diff PASS. Migración 004 solo estática, sin aplicar; revisión RDD y despliegue pendientes. |
| L53 | Implementación T17: fixture SQLite ampliado, 220 PASS acumulados, salida 0, stderr vacío; no es verificación independiente ni prueba MySQL. |
| L52 | Implementación T17: RED en la ruta ausente tras 44 PASS; GREEN del fixture ampliado en SQLite. No constituye verificación independiente ni prueba MySQL. |
| L50 | Implementación T18: RED al intentar corregir DNI con la regla anterior; GREEN del fixture actualizado. No es verificación independiente y no resuelve el diferencial de L44–L45. |
| L24 | Verificador independiente: CU11, 22 PASS de revisión y 22 de alta en fixtures separados; suite amplia 208 PASS. Solo SQLite para reglas; MySQL y despliegue pendientes. |
| L27 | Equipo de implementación: CU29, 13 PASS; verificación independiente pendiente. |

Los 43/75/110/138/179 son acumulativos, incluyen aserciones de login y no son cobertura porcentual. Los 208 pertenecen a una suite distinta, no a un número adicional de casos de uso probados.

## Fallos y omisiones relevantes

- L43: faltó una dependencia del fixture (`SettingsController.php`); salida 255 durante preparación, **cero pruebas ejecutadas**. No fue un defecto demostrado de aplicación.
- L44: diferencial de búsqueda falló en parser, salida 255 y sin cinco registros válidos; reparación con Python no disponible, salida 49; reintento no autorizado sobre tabla ya existente, salida 255. No demuestra ni aprueba el diferencial.
- L45: heredoc incompleto impidió crear script válido; **cero probes nuevos**, sin lint del script, preflight, SQLite ni servidor. Los cinco casos diferenciales siguen sin verificar.
- L26–L28: la suite amplia se omitió en la continuación de CU29 por copia recursiva insegura y entrada `nul`; su verificación independiente fue diferida tras denegación. No repetir ni eludir esa denegación.
- L16 y L24: prueba aislada de migración MySQL bloqueada por provisión administrativa. SQLite no prueba permisos ni concurrencia MySQL. Los avisos de limpieza Windows registrados en L4 y L24 no son prueba adicional.

Los informes completos no fueron exportados al repositorio. No se dispone aquí de transcripciones, JUnit, fechas o duraciones verificables para reconstruirlas; consultar el registro para detalles y estado actualizado.
