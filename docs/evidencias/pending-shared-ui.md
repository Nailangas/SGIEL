# Verificación UI pendiente — T3 (S1–S3)

El fixture `node tests/pending-report-ui.cjs` renderiza vistas PHP reales con datos sintéticos, sin controlador, configuración privada ni base de datos. Resultado observado en esta corrección: **26 PASS, 0 fallas**. Incluye 12 comprobaciones de voz simulada: alternativa manual sin API, configuración es-AR, texto plano, ausencia de POST, parada y error con edición manual posterior. No usa micrófono ni servicio de voz real.

La galería de evidencias usa cinco adjuntos y bytes JPEG/TIFF sintéticos, con red interceptada: se comprueban agrupación EXIF y fecha de carga, contadores, leyendas, bytes inválidos, datos hostiles, descargas y ausencia de POST. No hay controles de navegación, eliminación ni vista previa de selección nuevos en la galería; no se inventaron pruebas para ellos. También se verifican enlaces y formularios cambiados de seguros y configuración.

La comprobación UI02 ahora examina todo el documento real: permite únicamente las dos rutas externas compartidas exactas y los dos scripts inline del layout mediante hashes canónicos fijos; no admite scripts en `main` ni duplicados. El fixture verifica aceptación del documento y rechazo de inline fuera de `main`, externo ajeno y duplicado compartido. Los hashes corresponden al rol y BASE_PATH sintéticos; cambios legítimos del layout requieren revisión explícita. No se ejecutó el runner antiguo de UI02.

El contexto entregado informa previamente 42 comprobaciones frontend y 6 de asignaciones aprobadas; no se ejecutaron de nuevo aquí. Esa evidencia, junto con estas pruebas, cubre los comportamientos funcionales cambiados de T3, no una certificación global de formularios sin cambios. No se ejecutó el instalador cron: la inspección de fuente y defaults de parámetros de máquina es evidencia documental, no prueba de plataforma.

Quedan fuera de la prueba automática el micrófono físico, permisos y reconocimiento real, el acceso autorizado al endpoint, archivos reales y la aceptación visual física; no se afirma aceptación visual global. No se modificó código de aplicación ni se ejecutaron pruebas one-shot restringidas.
