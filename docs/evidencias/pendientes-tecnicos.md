# Dependencias técnicas pendientes

Este registro reúne solo las dependencias identificadas en el trabajo reciente; no afirma que se hayan visitado ni completado todos los casos. Las decisiones importantes se difieren y se continúa con otras tareas según S33. El detalle histórico está en [el seguimiento canónico](../../odd/tasks/post-skeleton-completion.md).

| Alcance | Estado y siguiente paso técnico |
| --- | --- |
| T16 — cuenta web | Implementación parcial; regresión de tutor falló en preparación aislada y faltan pruebas de seguridad y concurrencia. Ver [evidencia](restablecimiento-cuenta-web.md). No repetir dentro del presupuesto agotado. |
| CU23 — lista de espera | Directora puede aceptar o rechazar manualmente. `wa.me` abre comunicación, no acredita entrega automatizada. El flujo público por token y privacidad se difieren; no se necesita un proveedor externo para el flujo interno. Resolver antes la contabilización compartida de reservas. |
| CU24 — matrícula | La integración parcial usa un helper compartido de reservas; la verificación independiente más reciente informó 27 PASS. Faltan diferencial y concurrencia real: ver [evidencia](reservas-vacantes.md). |
| CU26 — baja lógica | La matrícula explícita ya fue aceptada: previsualizar sala y ciclo, conservar historial y liberar una vez atómicamente. Aún no hay implementación CU26. Los estados observados permiten matrícula `Inactiva` e infante `Baja Logica`; el dossier selecciona solo la última vigente. |
| CU27 — traslado | Trabajo separado: traslado atómico y posterior ciclo de liberación/FIFO conforme al contrato compartido. No se afirma implementación ni verificación. |

## Parámetros: siguientes pasos

T25 tiene código confirmado y verificación independiente acotada; T26 conserva prueba independiente anterior, pero el candidato nuevo falló antes de ejecutar pruebas independientes. T27 solo tiene prueba del escritor. La tabla y resultados concretos están en [parámetros](parametros-del-sistema.md). Antes de otra prueba IA autorizada, verificar el aislamiento del call graph de la fixture, sin llamadas reales ni repetir el escritor; no eliminar el cURL legítimo de producción. Persisten las pruebas MySQL y de despliegue, además de la prueba pública de guardar el plazo de kiosco preservando la expiración anterior. No se ha hecho una nueva prueba de privilegios.

La retención legal requiere investigación: no afirmar una obligación general de diez años ni una purga automática. No inventar un cupo predeterminado de 10; el ratio 10 por registro ya es configurable. T28 tiene 48 comprobaciones independientes acotadas para cuatro listados y enlaces de vistas reales; faltan aislamiento del candidato, HTTP real, validación MySQL de la migración 012 preparada pero no desplegada y revisión RDD nativa. El job 9 del padre seguía pendiente; ver [evidencia y precaución de manifiesto selectivo](parametros-del-sistema.md#paginación-de-cuatro-listados-t28). Estas cuestiones no cambian controles de roles, CSRF, criptografía, HTTPS o atomicidad.

## Alerta de seguro configurable

La migración 008 está preparada, no aplicada ni validada en MySQL. La verificación independiente más reciente informó 16 PASS de seguro, 28 de configuración y 27 de reservas; faltan candidato Git aislado, HTTP, MySQL, revisión RDD nativa y despliegue. Véase [parámetros](parametros-del-sistema.md).

## Capacidad y reservas: implementación parcial

`InfantRegistry` lista y encola; `CronAutomations` y `InfantMatriculation` usan ahora un helper compartido para contabilizar reservas sin descontarlas del cupo físico. El plazo es configurable por la Directora, con 72 horas por defecto; el despliegue requiere migrar los nombres legados como se describe en [la evidencia](vacantes-72-horas.md). Su contrato de reservas tiene 27 PASS independientes en el alcance probado; liberación y FIFO aún requieren prueba diferencial y de concurrencia real; CU26 sigue sin implementación de negocio. No se acepta incrementar solo cuando la cola esté vacía. La dependencia es técnica, no una decisión de producto pendiente.

La liberación/FIFO es una dependencia técnica compartida, no prueba de que CU23, CU24, CU26 o CU27 estén completos. Orden propuesto: integrar primero lo probado y sus dependencias; fixture y CAS de contraseñas; FIFO y ciclo de vida CU26–CU27; CU11 y custodia histórica; inventario de parametrización y migraciones. No se impone una puerta general de verificadores. Para T26, una nueva verificación acotada requiere solicitud humana explícita después de corregir su preparación; no repetir automáticamente. No hay porcentaje restante sustentado sin inventario y medición de todos los CU. No hubo ejecución funcional nueva en esta actualización.
