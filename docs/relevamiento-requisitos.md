# Relevamiento y análisis de requerimientos de SGIEL

SGIEL busca reunir la información administrativa, educativa y sanitaria de la Fundación Esperanza de Luz. Este documento explica **qué se necesita, para quién y cómo reconocer su aceptación**. Es una síntesis de fuentes existentes: no es una entrevista nueva, un manual de operación ni una declaración de sistema terminado.

## Lectura rápida

1. Lea el problema y los objetivos para entender la necesidad.
2. Busque el proceso de su interés en la tabla de trazabilidad. Sus enlaces llevan al trabajo y a los límites vigentes.
3. Consulte el [catálogo canónico de los 56 casos de uso](backlog-maestro.md#catalogo--cobertura-completa-de-56-cu) para conocer nombres, estados y dependencias exactos.
4. Antes de dar algo por aceptado, revise la evidencia y lo pendiente en el BM correspondiente. **Una ruta existente no demuestra que una función esté aceptada.**

## 1. Ficha y fuentes

| Dato | Valor y límite |
| --- | --- |
| Entregable | D2 del [plan documental](../odd/tasks/daily-closure-documentation.md), ampliación S3. |
| Tipo | Relevamiento documental y análisis de requerimientos. Borrador para revisión documental independiente D6. |
| Fuente de necesidades | [Especificación del proyecto](project-specification.md): contexto, entrevistas atribuidas, OBJ-01–06, RF-01–10, RNF-01–05 y RN-01–09. |
| Fuente de alcance y estados vigentes | [Backlog maestro](backlog-maestro.md): 56 CU, seis subsistemas y trabajo identificado por BM. |
| Contraste estático | [Tabla pública de rutas](../config/routes.php): métodos y roles declarados; no ejecución de controladores, sesiones ni base de datos. |
| Orden funcional | [Plan secuencial](../odd/tasks/modules-sequential-completion.md). Sus 12 agrupaciones no son los seis subsistemas del maestro. M1 sigue abierta; esta redacción transversal no activa ni cierra módulos. |
| Entrada de lectura | [Documentación del proyecto](documentacion-proyecto.md). Su integración y actualización corresponden al padre. |

**Cómo interpretar las afirmaciones:**

- **Solicitado/documentado:** una fuente define la necesidad. No demuestra implementación.
- **Implementado según fuente:** el maestro atribuye una construcción existente o se observa una declaración en rutas. No demuestra funcionamiento en producción.
- **Verificado en alcance acotado:** existe evidencia atribuida de una comprobación concreta. Su resultado vale para ese entorno y esos casos, no para todo el sistema.
- **Pendiente:** falta una decisión, construcción o prueba identificada en el BM. Falta de prueba no significa necesariamente falta de código.

El maestro registra **56 CU: 33 Completado, 20 Parcial y 3 Pendiente**, con el significado acotado definido allí; consulte sus [recuentos derivados](backlog-maestro.md#recuentos-derivados). No se crea aquí otro registro de estados. Estos estados describen resultados acotados, no despliegue ni aceptación integral; esta última sigue en [BM-030](backlog-maestro.md#bm-030).

### Método y procedencia del relevamiento

Se contrastaron la especificación, el maestro, el índice documental, el plan documental y la tabla pública de rutas. La especificación, en [Planificación de entrevistas](project-specification.md#planificación-de-entrevistas), relata dos sesiones semiestructuradas con la Presidencia: diagnóstico inicial y profundización operativa. **Son antecedentes atribuidos a esa fuente. Esta unidad no realizó entrevistas ni validó esos relatos con la institución.**

No se consultaron expedientes, datos de prueba privados, credenciales ni configuración privada. No se ejecutaron servicios ni pruebas de producto. Las síntesis de procesos y criterios de este documento son análisis documental, no respuestas nuevas de la Fundación ni reglas adicionales aprobadas.

## 2. Problema y objetivos

Según [Problemas detectados](project-specification.md#problemas-detectados), los registros manuales y separados dificultan cinco tareas:

| Problema documentado | Objetivo de la solución | Referencia |
| --- | --- | --- |
| Cuadernos y listas de espera sin seguimiento suficiente de vacantes. | Organizar cupos, ofertas y matrículas por orden de llegada. | OBJ-02; RF-01 y RF-10. |
| Fichajes y cálculo semanal manual de horas, con riesgo de discrepancias. | Registrar jornadas y liquidar con historia de horas y tarifa. | OBJ-04; RF-02–04. |
| Información clínica y alimentaria fragmentada. | Centralizar salud infantil y prevenir incidentes en comedor. | OBJ-03. |
| Dificultad para controlar vencimientos de seguros institucionales. | Advertir a Dirección antes del vencimiento. | OBJ-05; RF-05. |
| Sobrecarga al preparar memorias institucionales. | Ayudar a redactar borradores sin reemplazar la decisión humana. | OBJ-06; RF-06–07. |

El objetivo transversal es vincular personas, roles, infantes y tutores con acceso controlado e historia auditable (OBJ-01 y RF-08). Los [objetivos originales](project-specification.md#objetivos-del-sistema) y su matriz de rastreabilidad permanecen en la especificación. No se afirma que estos beneficios ya se hayan medido en la institución.

## 3. Alcance y exclusiones

### Qué comprende la necesidad

- Acceso, parámetros, auditoría y recuperación de credenciales, distinguiendo cuenta web y PIN.
- Personal, disponibilidad, avisos, asignación de responsables, fichaje y liquidación.
- Tutores, infantes, salas, lista de espera, matrícula, movimientos e historia pedagógica.
- Asistencia, componentes de salud y prevención alimentaria en comedor.
- Seguros, alertas y documentos institucionales con supervisión humana.

El universo vigente está delimitado por los **56 CU del maestro**, no por el antiguo catálogo de 43 CU de la especificación versionada. Esta última sigue siendo fuente de necesidades; sus agrupaciones antiguas no deben usarse para renumerar el maestro.

### Mapeo de los 6 subsistemas y 12 módulos operativos

1. **Subsistema 1: Seguridad y Auditoría**
   - **M1:** Seguridad, acceso, auditoría y parámetros versionados (CU01, CU02, CU03, CU04, CU05, CU45, CU56).
2. **Subsistema 2: Personal y Custodia**
   - **M2:** Personal y padrón de voluntarios (CU06, CU07, CU08, CU09).
   - **M3:** Disponibilidad y aviso de inasistencias (CU10, CU11).
   - **M4:** Asignación de custodia, terminal de fichaje y jornadas (CU12, CU13, CU14, CU15).
   - **M5:** Liquidación de honorarios y recibos A4 (CU16, CU17).
3. **Subsistema 3: Infantes y Matrículas**
   - **M6:** Tutores, infantes, salas y cupos (CU18, CU19, CU21).
   - **M7:** Lista de espera FIFO, reservas de vacantes y matrículas (CU22, CU23, CU24, CU26).
   - **M8:** Movimientos en lote, legajo y observaciones pedagógicas (CU20, CU25, CU27, CU28, CU29, CU46, CU47, CU55).
4. **Subsistema 4: Cuidados y Nutrición**
   - **M9:** Asistencia infantil y comedor preventivo (CU30, CU36, CU52).
5. **Subsistema 5: Salud y Seguros**
   - **M10:** Salud infantil y componentes clínicos normalizados en 3FN (CU31, CU32, CU33, CU34, CU35).
   - **M11:** Pólizas de seguro institucionales y versionado inmutable (CU37, CU48, CU49).
6. **Subsistema 6: Reportes e Inteligencia**
   - **M12:** Alertas operativas automáticas y memoria anual asistida por IA (CU38, CU39, CU40, CU41, CU42, CU43, CU44, CU50, CU51, CU53, CU54).

### Reglas esenciales del dominio institucional

- **Cadena de custodia ex-ante:** Toda asignación de auxiliar (CU12) y registro de asistencia (CU30) requiere la designación explícita previa de la Directora o Auxiliar responsable antes de asumir la guarda física del menor. La proveniencia queda inmutablemente registrada en `asignacion_custodia_version` y `asistencia_evento` con actor activo.
- **Privacidad y secreto profesional (Ley N.º 25.326 y Ley N.º 26.529):** El personal pedagógico y de cocina sólo tiene acceso a los datos indispensables para su función (alérgenos, dietas sustitutas, indicaciones de emergencia alimentaria y toma de asistencia). Los diagnósticos, estudios cardiológicos y el legajo clínico integral permanecen estrictamente reservados a la Dirección.
- **Alertas no punitivas:** Los avisos por inasistencias reiteradas (CU39), omisión de asistencia (CU51) y aptos físicos vencidos (CU50) tienen propósito de acompañamiento social y resguardo operativo; no constituyen sanciones disciplinarias contra familias ni infantes, ni generan asistencias automáticas.
- **Validación humana obligatoria (*Human-in-the-loop*):** La redacción de la memoria anual por IA local (Ollama, CU42/CU43) opera sobre métricas agregadas anónimas y entrega un borrador preliminar. Ningún informe puede publicarse, emitirse en PDF ni darse por aprobado sin la revisión, edición y declaración expresa de supervisión humana por parte de la Directora (CU44/CU53), admitiéndose el descarte formal justificado (CU54).
- **Diferidos formalmente identificados:** OTP/segundo factor en terminal física; transporte SMTP/TLS productivo para recuperación web (CU03, probado en contrato y MIME offline); deep links JWT persistentes (CU10); procesamiento asíncrono en colas para IA (CU42, actualmente síncrono con timeout y fallback); y programador externo del sistema operativo para tareas periódicas (bin/cron.php).

### Qué no debe prometerse

| Fuera de alcance o diferido | Fundamento y límite |
| --- | --- |
| Facturación electrónica AFIP/ARCA. | La especificación prevé comprobantes internos, no integración fiscal. |
| Lectores biométricos, molinetes o escáneres QR para fichar. | El informe de relevamiento plantea fichaje web sin periféricos dedicados. |
| Inventario físico de alimentos. | El comedor se plantea como prevención alimentaria, no control de stock. |
| Portal completo de autogestión para tutores. | Son receptores externos según el modelo de actores; no inferir una cuenta interna. |
| WhatsApp automático o correo de recuperación ya operativo. | [BM-016](backlog-maestro.md#bm-016) describe `wa.me` manual. CU03 tiene flujo OTP y transporte implementados y verificados offline, pero SMTP/TLS, recepción, configuración privada y despliegue siguen sin comprobarse; por eso no se promete operación real. |
| Operar sin servidor mediante una cola local ya construida. | [BM-038](backlog-maestro.md#bm-038) es diseño futuro. La contingencia manual no es sincronización automática. |
| Despliegue, respaldo restaurable y scheduler actuales garantizados. | Requieren comprobaciones operativas en [BM-032](backlog-maestro.md#bm-032) y [BM-033](backlog-maestro.md#bm-033). |

## 4. Actores y responsabilidades

La [definición original de actores](project-specification.md#definición-de-actores) expresa la necesidad. La columna final indica lo contrastado; no es una matriz completa de permisos efectivos.

| Actor | Para qué necesita el sistema | Contraste y cautela |
| --- | --- | --- |
| Directora | Organizar personas, salas y cupos; revisar jornadas; administrar salud, seguros e informes; consultar auditoría. | Rutas administrativas declaran `SuperAdmin`. Eso no prueba por sí solo autorización dentro de cada operación. |
| Auxiliar de Sala | Declarar disponibilidad y avisos; fichar; consultar información pertinente y tomar asistencia de su asignación. | Rutas de disponibilidad y ausencias declaran `Personal Pedagogico`. La pertenencia a una sala debe comprobarse más allá del rol de ruta. |
| Personal Voluntario de soporte | Registrar entrada y salida, sin requerir panel administrativo en el modelo documental. | `/fichaje` declara lista de roles vacía. No significa ausencia de validación de terminal, identidad o PIN. |
| Tutor Responsable | Estar vinculado al infante y recibir comunicaciones sobre su vacante. | El maestro describe confirmación manual y enlace `wa.me`; no se acreditó autoservicio por token. |
| Sistema programado (Cronjob) | Ejecutar controles periódicos y transiciones temporales. | La presencia de lógica documentada no acredita un programador de tareas instalado; BM-023/033. |
| Motor local de IA (Ollama) | Recibir estadísticas anónimas y devolver un borrador. | Actor de apoyo previsto. Cola, timeout y transporte real tienen límites en BM-026. |

Cocina necesita restricciones alimentarias pertinentes, no expedientes clínicos completos. Que exista esa necesidad no crea un nuevo rol autenticado: debe respetarse el contrato de acceso vigente.

## 5. Procesos y trazabilidad a los 56 CU

**Cómo usar la tabla:** identifique el proceso, abra el BM y luego la fila exacta del CU en el catálogo. Los grupos siguientes cubren los 56 identificadores sin copiar sus fichas, nombres ni estados. Son un índice de lectura, no otro backlog. Los vínculos RF/RN sintetizan temas de la especificación; donde esta no tiene un RF dedicado se indica expresamente.

| Proceso y resultado esperado | CU de referencia | Necesidad documental | Dueño canónico |
| --- | --- | --- | --- |
| Acceder, salir y consultar auditoría con permisos. | CU01, CU02, CU05 | OBJ-01; RF-08. | [BM-001](backlog-maestro.md#bm-001), BM-030. |
| Configurar parámetros sin perder su trazabilidad. | CU04 | RN-02. | [BM-002](backlog-maestro.md#bm-002). |
| Recuperar acceso web, restablecer cuenta y restablecer PIN como procesos distintos. | CU03, CU45, CU56 | Separación vigente del antiguo CU-03. | [BM-003](backlog-maestro.md#bm-003), [BM-004](backlog-maestro.md#bm-004), [BM-005](backlog-maestro.md#bm-005). |
| Buscar, registrar, modificar e inactivar personal conservando historia. | CU06, CU07, CU08, CU09 | OBJ-01/04; RF-08; RN-08. | [BM-006](backlog-maestro.md#bm-006), [BM-007](backlog-maestro.md#bm-007). |
| Declarar disponibilidad y avisar una ausencia para organizar reemplazos. | CU10, CU11 | RN-06. | [BM-008](backlog-maestro.md#bm-008), [BM-009](backlog-maestro.md#bm-009). |
| Asignar responsables y consultar su historia sin inferirla de un fichaje. | CU12, CU29 | RN-05. | [BM-010](backlog-maestro.md#bm-010). |
| Fichar, detectar jornada inconclusa y regularizarla antes de liquidar. | CU13, CU14, CU15 | RF-02/03; RN-03. | [BM-011](backlog-maestro.md#bm-011). |
| Liquidar honorarios y obtener recibo conservando tarifa e historia. | CU16, CU17 | RF-04; RN-03/04. | [BM-012](backlog-maestro.md#bm-012). |
| Localizar infantes, registrar tutor y configurar sala. | CU18, CU19, CU21 | OBJ-01/02; catálogo base. | [BM-013](backlog-maestro.md#bm-013). |
| Editar tutor e infante y consultar legajo según autorización. | CU20, CU25, CU28 | OBJ-01/03; RN-07/08. | [BM-014](backlog-maestro.md#bm-014). |
| Registrar observaciones pedagógicas sin sobrescribir historia. | CU55 | Extensión vigente del catálogo; sin RF dedicado en la lista base. | [BM-015](backlog-maestro.md#bm-015). |
| Encolar aspirante, registrar respuesta, matricular e inactivar individualmente. | CU22, CU23, CU24, CU26 | RF-01; RN-01/08. Confirmar oferta no equivale a matricular. | [BM-016](backlog-maestro.md#bm-016). |
| Trasladar, inactivar o reactivar en lote sin exceder cupos ni perder origen. | CU27, CU46, CU47 | RF-10; RN-08; separación vigente del antiguo CU-27. | [BM-017](backlog-maestro.md#bm-017). |
| Registrar asistencia conservando quién actuó y la asignación correspondiente. | CU30 | OBJ-03; RN-05. | [BM-018](backlog-maestro.md#bm-018). |
| Registrar componentes clínicos y dosis, sin mezclar sus historias. | CU31, CU32, CU33, CU34, CU35 | OBJ-03; RN-07. | [BM-019](backlog-maestro.md#bm-019), [BM-020](backlog-maestro.md#bm-020). |
| Consultar comedor y emitir una orden explícita sin divulgar clínica ajena a cocina. | CU36, CU52 | RN-07; contrato vigente distingue consulta de emisión. | [BM-021](backlog-maestro.md#bm-021). |
| Registrar, modificar y renovar pólizas conservando versiones. | CU37, CU48, CU49 | OBJ-05; separación del antiguo CU-37. | [BM-022](backlog-maestro.md#bm-022). |
| Alertar vencimientos de seguros, cerrar jornadas y vencer ofertas. | CU38, CU40, CU41 | RF-05/03/01. | [BM-023](backlog-maestro.md#bm-023). |
| Detectar inasistencias para acompañamiento social. | CU39 | RF-09; RN-02; semántica pendiente de reconciliación. | [BM-024](backlog-maestro.md#bm-024). |
| Alertar aptos vencidos y omisiones de asistencia. | CU50, CU51 | Desagregación vigente de automatizaciones; no deducir cumplimiento desde CU38/39. | [BM-025](backlog-maestro.md#bm-025). |
| Generar y editar borrador, aprobar con revisión humana y descargar PDF. | CU42, CU53, CU43, CU44 | RF-06/07; RN-09. | [BM-026](backlog-maestro.md#bm-026), [BM-027](backlog-maestro.md#bm-027), [BM-028](backlog-maestro.md#bm-028). |
| Descartar borrador mediante un flujo definido. | CU54 | Extensión vigente; sin RF dedicado en la lista base. | [BM-029](backlog-maestro.md#bm-029). |

Las rutas contrastan algunos límites del proceso: `/comedor` usa GET y `/comedor/emitir` POST; `/recuperar-contrasena` y `/restablecer-contrasena` corresponden a CU03; `/memoria-anual/guardar`, `/memoria-anual/descartar`, `/memoria-anual/aprobar` y `/memoria-anual/pdf` son operaciones separadas; `/alertas/aptos-vencidos` y `/alertas/asistencia-incompleta` exponen consultas distintas; `/personal/pin` y `/personal/restablecer-cuenta` no son el mismo flujo. Esto es evidencia estática de la tabla actual, no prueba de migraciones aplicadas, scheduler instalado, SMTP real ni despliegue.

## 6. Calidad, seguridad, privacidad y restricciones

Estos puntos son **exigencias documentadas o brechas de aceptación**, no certificaciones del producto.

| Tema | Qué exige o plantea la fuente | Qué falta acreditar o decidir |
| --- | --- | --- |
| Arquitectura e integridad | RNF-01/02: capas MVC y base MySQL normalizada con integridad. | El diseño construido corresponde a D3. BM-031 tiene prueba nativa acotada; no sustituye inventario real BM-032 ni integración BM-030. |
| Portabilidad y operación local | RNF-03: contenedores y ejecución local/offline. | No confundir servidor local con cliente autónomo sin LAN. El despliegue actual no se comprobó aquí. |
| Rendimiento | RNF-04: transacciones en menos de 2 segundos y cota de IA de 15 segundos antes de encolar. | Sin mediciones nuevas de carga o latencia; BM-026 registra discrepancia con default de 45 segundos configurable y cola pendiente. |
| Usabilidad | RNF-05: adaptación a móvil, tablet y escritorio. La factibilidad propone pocos pasos y apoyo documental. | Comprobación por tareas y lector independiente pendiente D6. Accesibilidad y aceptación visual permanecen delimitadas en BM-030/037; no se declara cumplimiento de un estándar. |
| Acceso y auditoría | RF-08: roles y registro inmutable de cambios sensibles. | Probar sesiones, permisos, CSRF, revocación y efectos rechazados en BM-030. Una lista de roles de ruta no prueba todas las guardas. |
| Datos clínicos mínimos | RN-07: cocina ve restricciones alimentarias y alternativas necesarias, no diagnósticos ajenos a su tarea. | BM-014 limita la proyección del legajo; conserva una lectura médica preexistente para Auxiliar fuera de ese alcance. No afirmar privacidad clínica global resuelta. |
| Conservación | RN-08 y factibilidad legal plantean baja lógica y conservación; la especificación menciona diez años y leyes 25.326/26.529. | Es una afirmación atribuida, no dictamen jurídico ni plazo operativo validado aquí. BM-033 exige decidir retención, cifrado, acceso y responsables. |
| Cifrado y respaldos | La factibilidad legal afirma cifrado de datos sensibles y trazabilidad. | No se inspeccionó almacenamiento ni claves; no se acredita cifrado efectivo, auditoría de toda lectura sensible ni respaldo actual restaurable. BM-032/033. |
| IA y revisión humana | RN-09: estadísticas anonimizadas y aprobación explícita antes de emisión institucional. | BM-026–029 y BM-030 delimitan generación, edición, aprobación, PDF y descarte; no enviar datos clínicos ni personales para ilustrar este documento. |
| Enfoque social | RN-02: acompañamiento, sin castigar al infante por ausencias o documentación pendiente; factibilidad extiende el criterio a mora comunitaria. | No convertir alertas en exclusión automática ni deducir un módulo financiero adicional por esa mención. |

**Cuidado documental:** no publicar DNI, teléfonos, diagnósticos, contraseñas, PIN, tokens, capturas de expedientes ni contenido de respaldos. Para una validación futura, usar información sintética autorizada y evidencias sin datos personales. Esta medida no autoriza preparar ni cargar datos en esta unidad.

## 7. Cómo reconocer la aceptación

La aceptación debe comparar un resultado esperado con una observación reproducible. La siguiente tabla orienta la lectura de evidencia; **no sustituye los criterios exactos de cada BM ni añade pruebas ya realizadas**.

| Familia | Condición documental que debe contrastarse | Evidencia y límite a consultar |
| --- | --- | --- |
| Acceso y recuperación | Cada mecanismo opera por separado, con actor autorizado, revocación y auditoría; rechazo sin efectos indebidos. | BM-001–005 y BM-030. CU03 tiene implementación y evidencia offline; SMTP/configuración privada/despliegue permanecen sin verificar. PIN y CU56 no lo sustituyen. |
| Personal, asignación y fichaje | Historia del responsable preservada; ausencia y reemplazo trazables; jornada inválida no habilita liquidación. | BM-006–012. La contingencia trata timeout como resultado desconocido, no invita a reenviar. |
| Vacantes y lotes | Respeta orden, vigencia, cupo e historia; una operación rechazada no deja cambios parciales. | BM-013–017 y BM-030/032; conservar la diferencia entre oferta confirmada y matrícula. |
| Salud y comedor | Asistencia con procedencia; componentes clínicos separados; consulta no emite orden; cocina recibe solo lo pertinente. | BM-018–021 y BM-014/030; no extender una prueba de proyección a toda ruta médica. |
| Seguros y automatizaciones | Versiones conservadas y transiciones temporales repetibles sin duplicar efectos; scheduler efectivo comprobado aparte. | BM-022–025/033. Alertas previstas no se aceptan por semejanza de nombres. |
| Documentos con IA | Estadísticas anónimas, borrador editable, aprobación explícita y descarga autorizada; límites de cola y descarte resueltos. | BM-026–029/030; extracción textual de PDF no prueba ausencia de cortes o superposición. |
| Calidad y operación | Evidencia del candidato y entorno exactos para privacidad, rendimiento, uso, migraciones, restauración y continuidad. | BM-030–033/035/037; ningún conteo de aserciones equivale a cobertura global. |

Para seguir una aceptación:

1. Abra el CU en el maestro y localice el BM dueño de su brecha.
2. Lea el alcance y los límites de su evidencia atribuida. Separe comprobación del autor, del padre e independiente.
3. Busque esperado, observado, comando, fecha, entorno y resultado en la [plantilla de evidencia](evidencias/plantilla-resultado.md) y el [índice de evidencias](evidencias/README.md). Si un dato falta, regístrelo como no disponible.
4. Deje pendiente lo que la evidencia no cubre. Un fallo de preparación con cero comprobaciones de producto no es una prueba funcional fallida ni una aprobación.

## 8. Lagunas y decisiones pendientes

No se agregan tareas nuevas: cada punto remite a su dueño existente.

| Laguna o diferencia entre fuentes | Quién la concentra / siguiente acción documental |
| --- | --- |
| La especificación local mantiene 43 CU, mezcla recuperación/PIN y agrupa procesos que el maestro separa en 56. | BM-035 y padre: reconciliar artefactos sin renumerar ni sobrescribir fuentes históricas. Este índice enlaza el catálogo vigente. |
| Entrevistas institucionales relatadas sin nueva confirmación en esta unidad. | D6/padre: mantener atribución; cualquier validación con personas requiere una actividad posterior delimitada. No inventar actas ni aprobaciones. |
| CU03: flujo OTP, transporte y migración 026 preparados, con evidencia offline; no se verificaron SMTP/TLS, recepción, configuración privada ni aplicación de 026 en una base viva. | BM-003/BM-032/BM-033; no inferir operación real ni aprovisionar secretos. |
| CU56/M1: corrección de seguridad no aceptada integralmente; preparación independiente fallida con cero comprobaciones de producto. | BM-004 y plan documental/secuencial. Autocomprobaciones comunicadas no sustituyen la independiente ni prueban concurrencia MySQL. |
| Deep Link JWT descrito, no aceptado como construido. | BM-008; definir y verificar el enlace sin reemplazar sesiones globales por inferencia. |
| CU39: consecutivas en especificación frente a acumuladas actuales de `Ausente`, con propuesta aceptada posteriormente según maestro. | BM-024; reconciliación canónica pendiente. No incluir `Justificado` ni declarar cumplimiento integral. |
| Especificación describe cruce automático de comedor; maestro distingue consulta y emisión explícita. | BM-021 vigente; BM-035 para alineación documental. No enseñar GET como emisión. |
| CU50/51, guardado CU53 y descarte CU54 tienen rutas, modelos, migraciones 023–025 y pruebas/evidencias acotadas en el árbol actual. | BM-025/026/029. La presencia de código y DDL preparado no acredita migraciones aplicadas, scheduler, despliegue ni aceptación integrada; la cola asíncrona de IA sigue fuera de lo demostrado. |
| Retención legal, cifrado, disponibilidad y hardware son afirmaciones o metas de la especificación, no constataciones actuales. | BM-030/032/033; confirmación institucional, técnica o jurídica según corresponda. |
| No hay demostración nueva de legibilidad por otra persona ni aceptación integrada. | D6 y BM-030. La revisión y disposición del padre siguen pendientes. |

## 9. Comprobación de esta entrega y siguiente paso

La preparación de D2 es documental: lectura de fuentes públicas, contraste estático de rutas y revisión de referencias. No cambia estados CU/BM, no certifica seguridad de M1 y no habilita saltos en el orden funcional.

- La trazabilidad remite a todos los 56 identificadores del maestro sin duplicar sus estados.
- Los enlaces relativos y sus destinos se comprueban como estructura documental, no como prueba de funcionamiento ni validación externa de su contenido.
- La revisión de lenguaje por una persona independiente, la integración del índice y la disposición final siguen pendientes del padre/D6.
- No hubo entrevistas, pruebas de producto, instalaciones, cambios de base de datos ni publicaciones en esta unidad.

**Siguiente paso:** el padre integra este entregable en la [entrada documental](documentacion-proyecto.md) y dispone su revisión D6. Las decisiones funcionales permanecen en el maestro y en el plan secuencial; esta síntesis no las resuelve por sí sola.
