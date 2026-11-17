# Personal: aceptación autenticada en navegador, alcance aislado

**Resultado comunicado por el padre: job13, exit0, CHECKS23/FAILURES0 y cleanup PASS.** Son 23 comprobaciones contabilizadas por el runner, no 23 casos autónomos ni el número total de aserciones de Playwright. Este documento registra la ejecución paterna; el escritor documental no ejecutó pruebas, lint, procesos ni conexiones.

## Comando y procedencia

```text
node tests/personnel-browser-acceptance.cjs --run
```

Fuentes: [runner Playwright](../../tests/personnel-browser-acceptance.cjs) y [compañero PHP/SQLite](../../tests/personnel-browser-fixture.php). Comando como registro, no permiso para repetir. Padre: ejecución job13 y resultado observado; autor: preparación del harness; ejecución independiente y revisión/disposición de entrega pendientes. Fecha exacta y versiones runtime no aportadas en esta comunicación: no se reconstruyen.

## Evidencia observada en job13

| Alcance | Resultado acotado |
| --- | --- |
| Autenticación y sesión | Login sintético por `AuthController` real, `Usuario` y `AuthMiddleware` reales; cookie de sesión con alcance `/`, HttpOnly y SameSite=Lax. No se inyecta una sesión autenticada de reemplazo. |
| CU06 | Nómina, búsqueda por DNI y navegación a ficha por controlador/vistas reales. |
| CU07 | Alta válida con DNI de ocho dígitos y contacto aceptado por validación real; ficha posterior y auditoría exacta. |
| CU08 | Edición válida desde formulario con snapshot oculto; mismo legajo, nombre actualizado, auditoría before/after y PIN preservado. No repite el ciclo agotado de borrador. |
| CU09 | Previsualización, cancelar sin cambios y luego confirmar baja lógica; ficha inactiva y mensaje de éxito, historial y auditoría preservados. |
| Roles y CSRF | Rol pedagógico rechazado en GET/POST de Personal; campos CSRF ocultos reales de sesión y rechazo de token alterado en alta/edición/baja, sin efectos almacenados. |
| Privacidad y estado | Sin PIN ni hash visible en las páginas comprobadas; checkpoints/aserciones por proceso CLI privado comparan filas completas, auditorías exactas y contadores SQLite. Sin endpoint público de volcado; rutas de estado/archivos privados rechazadas. |
| Aislamiento y retirada | PHP/SQLite y navegador sobre temporal propio con nonce, servidor loopback efímero, dependencias Composer reales restringidas, sin bootstrap/configuración privada. Sin diagnósticos PHP observados; cleanup PASS. |

## Límites y estado

Fixture enteramente sintético: sin cuenta web vinculada al objetivo ni asignaciones que requieran reemplazo. No demuestra deshabilitación de una cuenta vinculada, reasignación/alertas, DB viva, despliegue ni el `index.php` productivo; usa despacho acotado con definiciones de rutas reales y helpers de fixture. No es aceptación visual humana ni cobertura exhaustiva de Personal.

Complementa, sin sumar conteos ni repetirla, la [concurrencia MySQL aislada job12: 25 PASS/0 fallos](personal-concurrencia-mysql.md). Aquel informe conserva su contexto temporal previo a job13; la evidencia de navegador posterior queda aquí y en [T2/L14](../../odd/tasks/modules-sequential-completion.md#log).

**Documentación de esta aceptación acotada registrada; M2/T2 sigue OPEN/parcial.** Restan verificación independiente aplicable, revisión/disposición y entrega por el padre, sin presumir que estos fixtures completan S4 o todo BM-006/007. M1 continúa pausada y abierta con sus pendientes intactos; no se habilita avanzar a T3 por este documento.
