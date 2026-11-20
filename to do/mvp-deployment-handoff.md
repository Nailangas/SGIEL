# Handoff operativo del MVP

## Estado

M4, M5 y M8/M12 tienen recorridos funcionales verificados en instalaciones
descartables. Esto no acredita despliegue, permisos, scheduler, TLS ni aceptación
institucional humana.

## Estado local aplicado

- Respaldada y restaurada íntegramente en base temporal la base `sgiel` antes de migrar.
- Aplicadas localmente 022 a 027 en orden. No se modificaron `password_hash`, rol ni identidad
  de `naila.lesiw`.

## Migraciones pendientes

- 022: aplicada localmente; snapshots de liquidación.
- 023: aplicada localmente; descarte de borrador anual.
- 024: aplicada localmente; apto físico vencido.
- 025: aplicada localmente; carga de asistencia incompleta.
- 026: aplicada localmente; transporte SMTP/TLS real sigue pendiente.
- 027: aplicada localmente; trazabilidad CU15 y estado Anulada.

Aplicación futura obligatoria:

- respaldo completo verificable;
- restauración íntegra de una copia aislada;
- ventana de mantenimiento y exclusión de conexiones;
- ejecución ordenada sin `--force`;
- parada ante el primer error;
- revisión posterior de filas, ENUM, claves, triggers, contadores y permisos;
- autorización humana específica.

## Turno/Espacio histórico

CU17 conserva pendientes Turno/Espacio en el desglose diario porque no existe una
fuente histórica autoritativa que vincule una jornada con su asignación vigente.
No reconstruir joins ni inventar turnos o salas.

## Brechas operativas M4 (CU13–CU15)

- Resolución preparada 027: `alerta_sistema.id_jornada` con FK y unicidad, y estado
  `Anulada` preparado para `jornada.estado_jornada`. No se creó backfill histórico ni se
  inventaron vínculos para alertas existentes.
- La regularización desactiva la alerta ligada y la anulación queda marcada como
  `Anulada` cuando el esquema admite 027; permanece el fallback `Regularizada` para
  instalaciones legadas.
- Aplicación pendiente: migración 027 requiere respaldo/restauración verificables y
  autorización específica antes de cualquier entorno real.

## Operación pendiente

- scheduler externo del SO;
- aplicación y resolución real de CU50/CU51;
- aceptación visual/operacional humana;
- CU44 y CU17: comprobaciones aisladas PASS con extracción textual por `pdftotext`;
  sigue pendiente aceptación visual de páginas, márgenes y disposición de diseño;
- comprobación de concurrencia y TLS en el despliegue;
- sincronización del manual con la operación real;
- revisión de permisos y respaldos locales/operativos.

## Diferidos

- OTP/código adicional de fichaje;
- SMTP real de CU03;
- Deep Links JWT persistentes de CU10;
- cola asincrónica de CU42;
- implementación de actualizaciones offline más allá de la contingencia manual.

IA sin asincronía: conservar generación síncrona y edición manual. No presentar un
fallback determinista como generación exitosa de IA.
