# Post-cut: visibilidad infantil — evidencia T1

- Alcance S1 y S2: pruebas HTTP locales con datos sintéticos SQLite; no se consultó la base real.
- La regla observada de privacidad de retiros es global para cuentas activas SuperAdmin, Directora y Personal Pedagogico: las tres ven planilla de otra sala y el motivo de retiro filtrado por fecha. El historial está limitado a 20 resultados recientes.
- Las tres cuentas consultan la custodia y ven sala, asistencia y eventos persistidos; la consulta agrega exactamente una auditoría, sin otros cambios. La equivalencia solicitada es de visibilidad: SuperAdmin/directora y Personal Pedagogico/auxiliar. La custodia operativa del auxiliar depende del voluntario activo y su asignación, no solamente del nombre del rol.
- Personal pedagógico ve otra sala sin formularios de escritura y con enlace al legajo. Los POST de asistencia y retiro a otra sala se rechazan con 409 y snapshot completo sin cambios. El POST exitoso en sala propia conserva asistencia, evento, orden de comedor y auditorías esperadas.
- Las pruebas también comprueban filtro por fecha, escape HTML y rechazo de cuentas inactivas o invitadas. No reconstruyen eventos históricos inexistentes ni garantizan todos los campos o recorridos clínicos.
- S2 queda satisfecho para la visibilidad solicitada de ubicación y eventos disponibles en esta evidencia sintética; no implica privilegios de escritura administrativa equivalentes ni aceptación visual u operativa integral.
- Límites: no se probó con datos reales ni dispositivos físicos. La aceptación manual de escritorio y móvil corresponde a T5; cron, descarga/EXIF y micrófono corresponden a T2–T4. El comportamiento global observado no prueba ausencia de filtraciones en otros recorridos.
