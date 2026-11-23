# Diseño del sistema: cómo está construido SGIEL

SGIEL es una aplicación web de PHP que organiza información institucional de personal, infantes, salas y cuidados. El navegador muestra formularios; PHP comprueba permisos y reglas; MySQL guarda los registros relacionados. Este documento explica el **código disponible**, no certifica que todos sus módulos estén desplegados o terminados.

**Artefacto de diseño UP:** debe leerse junto al [mapa canónico](documentacion-proyecto.md) y los [requisitos de los 6 subsistemas, 12 módulos y 56 CU](relevamiento-requisitos.md). Las decisiones de estructura no certifican despliegue; ejecución, diagnóstico e historia corresponden a evidencias.

## Lectura rápida

1. Para entender el recorrido de una solicitud, leer el diagrama y las capas.
2. Para ubicar la información, consultar las entidades y sus relaciones.
3. Antes de instalar o cambiar algo, leer los límites de despliegue y las diferencias con el diseño propuesto.

El [índice del proyecto](documentacion-proyecto.md) orienta la lectura general. La [especificación](project-specification.md) conserva los requisitos; el [backlog maestro](backlog-maestro.md) conserva los estados canónicos. El [paquete versionado de diagramas](diagramas/README.md) aporta fuentes PlantUML/Mermaid y equivalentes Draw.io editables. Este documento no crea otro catálogo de avance ni cierra módulos.

## 1. Arquitectura en una imagen

La arquitectura se mantiene como [fuente Mermaid](diagramas/src/arquitectura.mmd) y [Draw.io editable](diagramas/drawio/arquitectura.drawio). El [índice del paquete](diagramas/README.md) explica cómo editar/importar y cómo validar la correspondencia; se enlaza en vez de duplicar aquí el cuerpo del diagrama.

**La misma explicación, sin diagrama:** una persona pide una pantalla o envía un formulario. `index.php` identifica la ruta y el método HTTP. En una ruta protegida se revisan la cuenta y el rol. El controlador coordina la acción; el modelo consulta o modifica MySQL mediante PDO. La vista devuelve HTML al navegador. Algunas acciones generan PDF. La tarea de mantenimiento entra por CLI, sin pasar por una pantalla. El borrador anual puede solicitar texto a Ollama local.

Las flechas describen responsabilidades, no servidores separados. Es una aplicación integrada, no una arquitectura de microservicios. Tampoco representan todos los controles internos de cada módulo.

### Qué significa MVC aquí

MVC separa tres responsabilidades: **modelo** (datos y reglas), **vista** (lo que se muestra) y **controlador** (coordinar la solicitud). La separación es práctica, no absoluta: algunos controladores reciben PDO además de un modelo. No se identificó en estas fuentes una capa universal de repositorios o una API REST independiente.

| Pieza | Para qué sirve | Fuente contrastada |
| --- | --- | --- |
| Entrada HTTP | Normaliza la ruta, distingue GET/POST, devuelve 404 o 405 y despacha acciones. Adapta el prefijo de una instalación en subcarpeta. | [index.php](../index.php) y [rutas](../config/routes.php) |
| Preparación común | Carga Composer y clases; aporta escape HTML, CSRF, redirecciones y renderizado. | [bootstrap](../config/bootstrap.php) |
| Controladores | Procesan formularios y eligen respuesta o vista. | [ejemplo: autenticación](../controllers/AuthController.php) |
| Modelos y políticas | Ejecutan consultas preparadas, reglas y transacciones; algunas políticas comprueban la función operativa. | [parámetros](../models/ParametroSistema.php), [Directora](../models/DirectorPolicy.php) |
| Vistas | Plantillas PHP con HTML; el escape común evita interpretar como HTML el texto que se imprime mediante esa función. No implica auditoría exhaustiva de todas las vistas. | [cabecera compartida](../views/layout/header.php) |
| Servicio PDF | Convierte HTML a PDF A4 mediante Dompdf; deshabilita recursos remotos y delimita el acceso local con `chroot`. | [PdfService](../services/PdfService.php) |
| Tarea CLI | Invoca automatizaciones de jornadas, seguros, inasistencias y vacantes; rechaza acceso que no sea CLI. Su existencia no demuestra que esté programada. | [bin/cron.php](../bin/cron.php) |

## 2. Tecnologías y su propósito

| Tecnología | Uso observado | Límite importante |
| --- | --- | --- |
| PHP nativo, requisito `^8.2` | Ejecuta controladores, modelos, vistas y sesiones en el servidor. | No hay un framework MVC completo declarado en Composer. |
| PDO y MySQL/InnoDB | Comunican PHP con la base; permiten consultas preparadas y transacciones. El SQL usa claves foráneas, restricciones y triggers. | Una transacción de aplicación no vuelve transaccional una migración DDL. |
| Composer | Declara dependencias y carga `vendor/autoload.php`; el archivo lock fija versiones. | No se instaló ni verificó el entorno en esta unidad. |
| Dompdf | Produce documentos PDF desde plantillas. | Está declarado y usado por el servicio actual, aunque una sección antigua de bibliotecas aún lo llama diferido. |
| libphonenumber y League CSV | Validan teléfonos/generan enlaces y producen exportaciones CSV de personal. | Un enlace WhatsApp no envía mensajes automáticamente ni prueba titularidad. |
| HTML, CSS y JavaScript | Presentan formularios, navegación y ayudas de interfaz; hay recursos locales y scripts dentro de vistas. | El servidor debe repetir las comprobaciones: el navegador no es una frontera de seguridad. |
| Tailwind por CDN y Font Awesome | Las vistas cargan Tailwind remoto; el kiosco también referencia iconos desde cdnjs. | No es correcto afirmar funcionamiento visual totalmente sin Internet. |
| Ollama local | Apoya la redacción del borrador anual a partir de métricas agregadas. | La llamada observada es síncrona, con timeout configurable y texto alternativo ante fallo de transporte. No demuestra una cola asíncrona operativa. |

Fuentes: [composer.json](../composer.json), [composer.lock](../composer.lock), [bibliotecas y límites](reusable-libraries.md), [cabecera](../views/layout/header.php), [vista de kiosco](../views/kiosk/index.php) y [AnnualReportAI](../models/AnnualReportAI.php). PHPStan es una herramienta de desarrollo, no una función para usuarios.

**Diseño visual no equivale a arquitectura técnica.** [design/system.md](../design/system.md) captura colores, tipografía y componentes de una maqueta institucional acotada. Su declaración de no usar CDN corresponde a esa captura, no a todas las vistas productivas actuales. Tampoco acredita accesibilidad global o revisión visual independiente.

## 3. Identidad, permisos y credenciales distintas

### Cuenta web

El inicio de sesión usa nombre de usuario, contraseña y token CSRF. PHP verifica la contraseña con `password_verify`, registra el acceso y cambia el identificador de sesión. La cookie de sesión es HttpOnly, SameSite=Lax y Secure cuando la solicitud llega por HTTPS. No es un token JWT de acceso persistente.

En cada solicitud protegida, el [middleware](../middleware/AuthMiddleware.php) vuelve a leer la cuenta, su estado y rol. También compara una vinculación con el hash de contraseña; un cambio de contraseña invalida la vinculación anterior. Si la cuenta debe cambiar la contraseña, restringe el recorrido hasta hacerlo. El cierre de sesión es **POST `/logout`**, con CSRF; no existe GET de cierre.

| Identidad institucional | Perfil técnico | Qué implica |
| --- | --- | --- |
| Directora | `SuperAdmin` | Acceso administrativo según ruta. Algunas acciones exigen además un legajo activo vinculado cuya función sea Directora. |
| Auxiliar de Sala | `Personal Pedagogico` | Acceso a rutas pedagógicas; los módulos pueden exigir vínculo y asignación adicional. |
| Otros colaboradores | Sin perfil web admitido por el mapeo actual | Un legajo o un PIN no crea por sí solo una cuenta administrativa. |

Fuentes: [mapeo de Usuario](../models/Usuario.php), [autenticación](../controllers/AuthController.php), [DirectorPolicy](../models/DirectorPolicy.php) y [lista de rutas](../config/routes.php). La lista de rutas es un primer filtro: no reemplaza las políticas de cada acción. No se debe deducir acceso universal a partir del nombre del perfil.

### PIN de fichaje, recuperación web y OTP: no son lo mismo

- **PIN existente en código:** credencial de cuatro dígitos para fichaje. La regeneración administrativa está en GET/POST `/personal/pin`; el [modelo](../models/PersonnelPinReset.php) guarda un hash con `password_hash`, junto con auditoría en una transacción. No guarda el PIN en el texto de auditoría.
- **Terminal de fichaje:** `/fichaje` no exige sesión web en el registro de rutas, pero eso no significa terminal libre de controles. [KioskTerminal](../models/KioskTerminal.php) valida una cookie propia frente a un hash almacenado, vencimiento y revocación; requiere HTTPS salvo excepciones locales delimitadas. La habilitación pasa por `/terminal` y controles del módulo.
- **Restablecimiento administrativo de cuenta web:** existen `/personal/restablecer-cuenta` y `/cambiar-contrasena`. La [evidencia de esa unidad](evidencias/restablecimiento-cuenta-web.md) y el plan vigente mantienen pendiente la aceptación independiente de seguridad de M1. No se presenta aquí como aprobado.
- **Recuperación por correo/OTP (CU03):** solicitud en `/recuperar-contrasena`, canje en `/recuperar-contrasena/restablecer` y alias `/restablecer-contrasena`. `PasswordRecovery` debe conservar respuesta uniforme y `MailTransport` separar SMTP local `127.0.0.1:1025` con fallback privado de SMTP real autenticado por STARTTLS en puerto 587. El modo local solo se debe habilitar en loopback explícito; el modo real no debe escribir OTP en outbox ante fallo. Ni el PIN ni CU56 sustituyen este flujo. T35 registra prueba local atribuida; no acredita SMTP institucional.
- **Cambio de contraseña:** GET `/cambiar-contrasena` debe mostrar la vista tanto para cambio voluntario como obligatorio. CU56 debe generar exactamente ocho dígitos temporales y forzar el cambio; ambos recorridos deben conservar verificación de clave actual, CSRF y renovación de la sesión.

## 4. Datos principales y relaciones comprobables

Una **clave primaria** identifica un registro. Una **clave foránea** enlaza ese registro con otro y permite a MySQL impedir referencias inexistentes. El [DDL canónico](../database/schema.sql), sus migraciones y el [DER versionado](diagramas/src/der-ddl-declarado.mmd) ([Draw.io editable](diagramas/drawio/der-ddl-declarado.drawio)) describen estructura preparada, no datos vivos. No se debe usar el número de tablas o FK como prueba de normalización o despliegue.

### Criterios de tercera forma normal (3FN / 3NF)

Las tablas deben mantener atributos atómicos, claves identificables y atributos no clave dependientes de la clave completa, sin dependencias transitivas evitables. Cuenta, persona, tutor, infante, matrícula y ficha médica deben permanecer separadas; vacunas, alergias y estudios deben ser filas relacionadas, no listas incrustadas ni repetición de filiación. Las relaciones uno-a-muchos y sus FK deben preservar identidad e integridad.

Los snapshots históricos (tarifa congelada, pertenencia de jornadas, versiones de póliza y custodia) deben conservar el valor del hecho capturado. No deben actualizarse desde el estado actual ni interpretarse como duplicación accidental que pueda eliminarse para «normalizar». Los agregados congelados legados no autorizan reconstruir detalle desconocido. La tabla siguiente resume responsabilidades; una revisión formal de dependencias y restricciones debe usar el DDL concreto.

| Conjunto | Entidades clave | Relación y finalidad |
| --- | --- | --- |
| Acceso | `rol`, `usuario`, `personal_voluntario` | Muchos usuarios pueden compartir rol. Un legajo puede vincularse a una cuenta; el vínculo es opcional y único cuando existe. Cuenta y persona no son la misma entidad. |
| Equipo pedagógico | `auxiliar_sala`, `disponibilidad_auxiliar`, `asignacion_sala_turno` | La especialización auxiliar enlaza un legajo único. Disponibilidad indica día/turno; asignación enlaza auxiliar, espacio, fecha y usuario que asignó. |
| Familias | `tutor_responsable`, `infante` | Un tutor puede ser responsable de varios infantes; cada infante tiene un tutor referenciado. Registrar tutor no crea cuenta web. |
| Inscripción | `espacio_formativo`, `matricula`, `lista_espera` | Matrícula vincula infante, espacio y ciclo. Espera vincula infante y espacio solicitado, con estado y fechas. El cupo se guarda en el espacio. |
| Asistencia y cuidados | `asistencia_infante`, `ficha_medica`, `observacion_pedagogica` | Asistencia enlaza matrícula y asignación de custodia. La ficha médica es única por infante; observaciones enlazan infante y autor. |
| Salud | `vacuna_infante`, `alergia_infante`, `apto_fisico`, `estudio_cardiograma` | Son registros dependientes de una ficha médica. Separarlos permite varias dosis, alergias o estudios sin repetir toda la identidad del infante. |
| Trabajo y honorarios | `jornada`, `liquidacion` | Ambos enlazan al colaborador. Jornada registra entrada, salida y estado; liquidación conserva período, horas, tarifa congelada y monto. |
| Apoyo institucional | `orden_comedor`, `poliza_seguro`, `alerta_sistema`, `memoria_anual_ia` | Guardan raciones, coberturas, avisos y borradores/aprobaciones. No se inventa una FK directa entre comedor y ficha médica: no figura en esa tabla. |
| Control | `log_auditoria`, `parametro_sistema`, `dispositivo_fichaje` | Auditoría referencia al usuario cuando consta; parámetros usan una fila con versión; dispositivo enlaza al usuario habilitante. |

Ejemplo de lectura: **tutor → infante → matrícula → asistencia** permite comprender de quién es el legajo, en qué espacio está inscrito y qué asistencia se registró. La ficha médica se enlaza al infante, no a cada asistencia.

### Historia y reglas que no deben suponerse

El SQL incorpora `asistencia_evento`, `poliza_seguro_version`, `asignacion_custodia_version` y `liquidacion_jornada`. Guardan procedencia, versiones o pertenencia exacta de jornadas con snapshots (copias de valores en ese momento). Se incorporan además las migraciones 023–027: descarte de memoria (023, CU54), alerta de apto vencido (024, CU50), alerta de omisión de asistencia (025, CU51), recuperación web de cuenta (026, CU03) y trazabilidad de alertas por jornada con estado Anulada (027, CU15). Los bloques preparados incluyen restricciones y triggers contra cambios; su presencia en código **no prueba aplicación a la base real institucional**, ni reconstruye automáticamente la historia anterior sin un respaldo y verificación específica.

El diseño debe preservar las [reglas esenciales del dominio](relevamiento-requisitos.md#reglas-esenciales-del-dominio-institucional) y las RN de la [línea base histórica](project-specification.md):
- **MySQL en 3FN:** las operaciones críticas deben conservar integridad referencial, atomicidad y restricciones de inmutabilidad declaradas. Un trigger o una transacción no constituyen por sí solos certificación legal ni prueba de operación instalada.
- **Cadena de custodia ex-ante:** Toda asignación (CU12) y evento de asistencia (CU30) registra previamente la persona activa a cargo antes de asumir el cuidado físico del menor, garantizando procedencia inmutable.
- **Privacidad y secreto profesional:** la proyección del legajo CU28 debe distinguir Directora completa, Auxiliar preventivo y otros perfiles admitidos sin nueva clínica. Cocina solo debe recibir información alimentaria pertinente. No se debe extrapolar esta proyección a una garantía de RBAC clínico global; los límites de otras rutas se registran en su evidencia.
- **Alertas no punitivas:** Las notificaciones automáticas por omisión de asistencia (CU51) o aptos vencidos (CU50) operan como recordatorios preventivos y no alteran unilateralmente la asistencia ni aplican sanciones.
- **Validación humana (*Human-in-the-loop*):** La redacción de memorias institucionales mediante IA local (Ollama) produce borradores preliminares basados en agregados anónimos, requiriendo revisión, edición y declaración humana obligatoria por la Directora (CU44/CU53), con opción de descarte justificado (CU54).

Las evidencias de [historiales 019–021](evidencias/mysql-historiales-019-021.md) y [liquidación 022](evidencias/mysql-liquidacion-022.md) registran aceptación nativa **acotada**, atribuida al padre, sobre entornos sintéticos. No son prueba de migración productiva, integración global o custodia histórica completa del legado.

## 5. Dos recorridos para entender el movimiento de datos

### A. Abrir sesión y consultar una pantalla

1. GET `/login` entrega el formulario, incluso sin conexión sana a la base.
2. POST `/login` verifica CSRF y credenciales. Una cuenta inválida recibe 422; no obtiene sesión autenticada.
3. El acceso válido requiere insertar auditoría; después se rota la sesión y se redirige al inicio o al cambio obligatorio de contraseña.
4. Una petición posterior, por ejemplo GET `/personal`, pasa por el middleware y el filtro de rol antes de consultar y presentar datos.

### B. Guardar parámetros sin sobrescribir un cambio ajeno

1. GET `/configuracion` presenta valores y una versión del formulario.
2. El controlador recibe POST, comprueba permisos, CSRF y formato de los campos.
3. [ParametroSistema](../models/ParametroSistema.php) compara la versión y usa una actualización condicionada a esa versión: es un control optimista, también llamado CAS, «guardar solo si sigue siendo la versión que leí».
4. Si cambia algo, valores y auditoría se confirman juntos; ante error se revierte la transacción. Un envío sin cambios no incrementa versión ni agrega auditoría.
5. Un formulario obsoleto debe recargarse; el contrato documenta 409 en lugar de sobrescribir silenciosamente.

Esto explica la intención del código; no acredita una carrera concurrente MySQL de M1/CU04 en esta unidad. Transacción y CAS no equivalen a prueba de integración.

### Ejemplos reales de rutas

`N` significa identificador interno, no un dato personal de ejemplo. GET suele leer o mostrar; POST envía una acción. No deben invocarse estas rutas como pruebas sobre datos reales.

| Método y ruta | Para qué existe | Primer filtro de perfil |
| --- | --- | --- |
| GET `/personal/ficha?id=N` | Consultar un legajo de personal. | SuperAdmin |
| GET/POST `/personal/pin` | Mostrar/confirmar regeneración de PIN. | SuperAdmin, más política del módulo |
| GET `/infantes/legajo?id=N` | Abrir legajo de infante. | SuperAdmin o Personal Pedagogico |
| GET `/asistencia` → POST `/asistencia/guardar` | Mostrar y enviar asistencia. | Ambos perfiles; autorización específica adicional |
| GET `/comedor` → POST `/comedor/emitir` | Consultar y emitir orden de comedor. | Ambos perfiles; autorización específica adicional |
| GET `/auditoria` | Consultar historial. | SuperAdmin |
| GET `/memoria-anual` → POST `/memoria-anual/generar` | Consultar y generar borrador anual. | SuperAdmin |

Fuente de métodos exactos: [config/routes.php](../config/routes.php). Por ejemplo, el envío de asistencia **no** es POST `/asistencia`, aunque una descripción antigua del README lo agrupe así.

## 6. Despliegue: estructura disponible frente a estado instalado

La [guía principal](../README.md) documenta PHP con PDO MySQL y sesiones, MySQL 8 o superior y Apache con reescritura; también un servidor PHP de desarrollo con `index.php` como router. Los requisitos de extensiones de bibliotecas se deben comprobar para el entorno elegido. No se inició ningún servicio aquí.

- **Configuración privada:** la guía describe variables de entorno para conexión y un archivo local opcional ignorado. No se abrió ese archivo ni se publican valores, cuentas o contraseñas. Separar cuenta limitada de aplicación de cuenta administrativa.
- **Dependencias:** preparar desde el lock aprobado antes de servir; no confundir código presente con dependencias instaladas. Este documento no ejecuta instalación alguna.
- **Frontera web:** [.htaccess](../.htaccess) bloquea directorios internos, SQL y otros archivos; `index.php` permite rutas y recursos explícitos. La protección depende del servidor real. No se debe publicar todo el árbol confiando solo en que las rutas internas «no se enlazan».
- **Base nueva:** `database/schema.sql` describe estructura y contiene una inicialización explícita de parámetros; no es un respaldo de personas, cuentas o historia. Importarlo sobre una base existente no es una actualización segura.
- **Base existente:** revisar metadatos, migraciones y compatibilidad, obtener respaldo privado y comprobar su restauración antes de DDL. No ejecutar todas las migraciones numéricamente a ciegas ni asumir que son todas repetibles.
- **Operación:** programar y supervisar cron por separado; proteger respaldos fuera de exposición web y usar HTTPS y permisos de archivos adecuados. La etiqueta visual «Red LAN Activa» no es una medición de conectividad.

La [evidencia de despliegue](evidencias/despliegue-base-datos.md) contiene historia de despliegue y recuperación de un delta concreto; no se extrapola a todas las migraciones posteriores. **El plan vigente mantiene desconocido el estado vivo de la migración 006**, aunque textos históricos afirmen estados diferentes. Resolverlo exige comprobación administrativa autorizada; este pase documental no la realiza.

## 7. Diferencias y pendientes que cambian cómo leer el diseño

| Tema | Qué se puede afirmar | Qué no queda acreditado |
| --- | --- | --- |
| Docker, JWT y recuperación OTP | Docker/JWT no sustituyen sesiones PHP. CU03 admite correo local explícito y SMTP real configurado; sin habilitación, falla cerrado. | Despliegue Docker/JWT o entrega institucional SMTP/TLS. La evidencia local T35 no acredita otras instalaciones. |
| Sin conexión externa | MySQL y la URL de Ollama son locales en el diseño observado; hay bibliotecas locales. | Funcionamiento totalmente offline: existen CDN y enlaces externos. |
| IA | El modelo consulta métricas agregadas y pide un borrador a Ollama local; dispone de texto alternativo ante fallo de transporte y aprobación humana en código. | Cola asíncrona efectiva, disponibilidad de Ollama, calidad institucional del texto o tiempos garantizados. |
| Protección de datos | Hay roles, hashes de credenciales, CSRF, escape HTML y controles SQL concretos. | Cifrado general de datos clínicos en reposo, auditoría exhaustiva o cumplimiento legal integral. |
| Migraciones | Hay archivos versionados hasta 027 y evidencia histórica delimitada; 023–027 preparan CU54, CU50, CU51, CU03 y CU15 respectivamente. | Aplicación de 023–027 a base viva institucional, estado vivo completo —incluida 006— o paridad de despliegue por inferencia documental. |
| Concurrencia | Hay transacciones y comparaciones de versión; existen pruebas históricas acotadas para algunos componentes. | Concurrencia MySQL/CAS e integración de M1 acreditadas; aceptación de todo el sistema. |
| Cierre funcional | Este documento ayuda a revisar el diseño disponible. | Cierre de M1 o activación/cierre de los módulos posteriores del orden T1–T12. |

## 8. Control del diseño y continuidad

El diseño debe mantener trazabilidad requisito → CU/BM → componente → tabla/restricción → prueba. Las diferencias entre propuesta histórica, código y esquema instalado deben registrarse sin renumerar los 43 CU históricos ni modificar estados del catálogo actual. Para verificar, consultar la [metodología](testing/metodologia.md) y las [evidencias](evidencias/README.md); para navegar, volver al [mapa canónico](documentacion-proyecto.md).
