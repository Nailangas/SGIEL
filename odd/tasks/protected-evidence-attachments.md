# Adjuntos de evidencia protegidos

Estado: T1 y T2 implementados y verificados localmente; T3 parcial y T4 parcial por cobertura independiente. Verificación y entrega bloqueadas; sin despliegue verificado.

## Specs

- S1 — «la opcion de adjuntar imagenes es complicado? adjuntar archivos, ya sea facturas de cualquier cosa.»
- S2 — «donde creas conveniente, necesario, en donde se podria adjuntarlo? en las incidencias, en el secretario redactor, ya que si hacen actividades, de talleres de huerta por ejemplo, las pruebas de que si se corto el pasto, la directora suele adjuntar fotos»
- S3 — «ok» (aprobación contextual de la propuesta indicada en el Log).

## Tasks

- T1 — S1, S2, S3: almacenamiento protegido; verificado localmente, pendiente de revisión nativa; commit pendiente.
- T2 — S1, S2, S3: subida, listado y descarga asociados a póliza existente; verificado localmente, pendiente de revisión nativa; commit pendiente.
- T3 — S1, S2, S3: selección manual y reutilización en secretario redactor; EN CURSO por fases, integración PDF local probada en SQLite sintético, sin IA; revisión independiente y nativa pendientes; commit pendiente.
- T4 — S1, S2, S3: integrar únicamente otros registros existentes confirmados y documentar; PARCIAL, cobertura independiente incompleta; commit pendiente. No crear módulos de incidencias o actividades solo para archivos.

## Log

- Punto de control final: PDF actual 28 PASS e independiente 28 PASS (job parent 113); antes PDF 25, HTML 29, modelo 44 y paridad 27, exit 0. Comparación legacy actual 28 completada por writer e independiente. Sin certificado visual ni migraciones 041–044 aplicadas en DB real.
- Subida/selección modelo y HTTP: independiente parcialmente montada; HTTP directo no disponible, sin reintento. MySQL job 109: directo y política GREEN, limpieza posterior, tras corregir el bug real del token vinculado a época. Los registros anteriores son históricos cuando difieren de este punto de control.
- ASSESS nativo: unassessable por declaración explícita de archivos untracked. INSPECT exclude ready: inicio no ejecutado por candidato incompleto que mezclaba clínica y omitía untracked. Revisión vinculada 4e6a91: STATUS actual correction_required, scope_changed, acción recover manual; forecast más reciente permite binding de selección untracked prevista, pero no se presentó selección, no hay autoridad de mutación ni recuperación ejecutada. Sin nuevo resultado de revisión. Presupuesto original 125 líneas cambiadas; corrección lógica 63 restantes.

- T3: PDF actual e histórico integrado y probado con Dompdf y fixture HTTP SQLite; autorización, épocas, imágenes, inventario y tabla ausente comprobados localmente. Sin validación visual, DB real ni despliegue; revisión independiente y nativa pendientes.

- Decisión del usuario: «las directoras son las superadmin, no deberia haber diferencias, ambos roles deben ver y controlar todo. actualmente es asi, modifica donde se diga lo contrario.» Esta decisión sustituye cualquier restricción de acceso que distinga Directora de SuperAdmin para estos adjuntos. La nueva política está aplicada a informes y la guarda de evidencia está alineada; ya no bloquea reanudar la integración PDF autorizada, sin esperar toda la unidad clínica. T3 sigue pendiente de PDF; la paridad S1 no está completa. Se conservan las demás protecciones y las Specs históricas; evidencia en `odd/tasks/admin-role-parity.md`.

- T3: servicio de anexo preparado para selección actual e histórica; PDF real aún no integrado ni renderizado. Pruebas SQLite aisladas; revisión y MySQL pendientes.

- T3: corregido token de evidencia ligado a informe y época tras reproducción MySQL job 108 (misma fila tras reapertura: token igual, época distinta, subida obsoleta aceptada). SQLite reproduce el fallo y pasa tras el cambio; MySQL GREEN y revisión nativa pendientes. La guarda de transacción del contexto queda como aviso pendiente.

- T3 selección directa: modelo, formulario y ruta HTTP preparados y probados localmente; faltan pruebas independientes y runtime de anexo. Migración 044 no aplicada; concurrencia MySQL no verificada.

- T2: evidencia parcial adicional: límite PHP HTTP, tabla ausente y proyección SQL comprobados en SQLite sintético; despacho de index comprobado solo estructuralmente. Sin MySQL ni bootstrap real. PDF validado por firma/MIME, no analizador completo ni malware.

- T2: RED previo 404; implementación HTTP/UI preparada y arnés sintético GREEN. Pendiente verificación independiente y pruebas adicionales de límites PHP y tabla ausente. El fixture usa rutas y middleware reales, pero no ejecuta el despacho real de index.php ni bootstrap de producción.

- Unidad de modelo preparada: bytes en BLOB, límite 5 MiB y máximo 10 por póliza; el modelo bloquea la póliza en MySQL y serializa escritores SQLite. Concurrencia MySQL aún sin prueba aislada, no garantizada. La migración 041 no se aplicó. Falta prueba independiente e integración HTTP autorizada; T1 sigue en curso. Riesgos ítems 2 y 4: datos sensibles y concurrencia.

- S3 aprueba contextualmente la propuesta previa: acuerdo de ingeniería para PDF, JPG y PNG, almacenamiento protegido, asociación al registro de origen y selección reutilizable; sin análisis automático por IA. Son decisiones de diseño, no citas adicionales de requisitos humanos.
- Registro confirmado: `poliza_seguro.id_poliza` es INT; seguros lista, guarda y modifica pólizas por controlador y modelo. `memoria_anual_ia.id_memoria` es INT; secretario obtiene documentos por año, plantilla y mes o por ID. Las rutas actuales de ambos módulos son SuperAdmin; los POST de seguros verifican CSRF. Detalles y límites en `docs/evidencias/protected-evidence-attachments.md`.
- `storage/.htaccess` contiene `Require all denied`, pero no demuestra protección en todos los servidores. Preferir un directorio configurado fuera del document root; no está autorizado crearlo fuera del espacio de trabajo. Una alternativa dentro de `storage` requiere demostrar denegación HTTP real en cada servidor admitido, incluido el servidor PHP integrado; no depender solo de `.htaccess` ni del despacho de `index.php`. Sin prueba de aislamiento no implementar almacenamiento allí.
- Validar tipo real, tamaño, nombres opacos, autorización por registro y descarga segura; comprobar rechazo sin efectos persistidos. Son medidas de ingeniería pendientes, no funcionalidad existente. La selección no envía archivos a IA ni implica analizarlos.
- No se presume consentimiento para publicación externa o fotos de menores. No se confirma un módulo de incidencias o actividades a partir de esta inspección; no inventarlo. La integración de otros padres requiere confirmación previa.
- Riesgo ítem 2: rutas protegidas y datos sensibles; requiere revisión/validación apropiada. Ítem 1 no se infiere por crear un registro nuevo; reconsiderar si se altera formato o migración compartida existente.
- Se observaron cambios previos sin confirmar en `config/routes.php`, `index.php`, `views/layout/nav.php` y `views/insurance/index.php` (guía de seguros), entre otros; preservarlos y no confundirlos con esta funcionalidad.
