# Ausencias: borrador tras rechazo — T7 parcial

HEAD inicial `27a6c10`. Contrato aislado HTTP con controlador, modelo y vista reales, SQLite sintético y funciones de infraestructura de prueba; no utiliza configuración ni bootstrap de aplicación. No es una prueba de navegador ni certificación del módulo.

- RED `php tests/absence-draft-contract.php`: salida `CHECKS: 15 FAILURES: 5`, exit 1. HTTP 422 y alerta exacta presentes, filas públicas y cantidad visibles sin cambios; fecha, turno, tipo, motivo y observación se perdían. PHP 8.5 emitió avisos de deprecación de `curl_close`, eliminada del test antes de GREEN.
- GREEN mismo comando: `CHECKS: 15 FAILURES: 0`, exit 0. Sin salida de error observada. Verifica escape de observación, opciones admitidas, entradas array, autorización, CSRF, redirect válido y avisos/cancelación visibles.
- El contador comprobado es la cantidad pública de avisos, no secuencias internas ni contadores de auditoría o cobertura; estas no quedan certificadas. No se ejerció cancelación mediante POST ni se ejecutaron las pruebas antiguas: sus fixtures leen `config/bootstrap.php`, fuera de la restricción de esta tarea.
- Confirmación sin marcar después del rechazo; su validación exclusivamente del lado cliente preexistente no se modificó. No se cambiaron validaciones de modelo ni política de seguridad.
- El parent observó 15/15, tres lint PHP aprobados y diff acotado limpio (exit 0). Revisión de fuente: comprobaciones de legajo y CSRF preceden la proyección del borrador; cambio local de presentación, sin helper compartido ni validadores modificados. No se ejercieron carreras ni cancelación POST.
- Unidad `done_http_scoped_parent`; T7 global sigue parcial. Los directorios temporales creados por el test se limpiaron en ambos ciclos.
