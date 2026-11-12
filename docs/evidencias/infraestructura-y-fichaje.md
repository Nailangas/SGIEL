# Infraestructura y fichaje: evidencia y propuesta para el MVP

## ¿Dónde están las tablas y por qué se habló de bloqueo?

En una ejecución anterior se confirmó el esquema `sgiel` en MySQL 8.4.3. El archivo [`database/schema.sql`](../../database/schema.sql) es una definición estática del esquema: no prueba quién creó inicialmente las tablas ni que todas existan actualmente en el servidor. Las migraciones SQL 001, 002 y 003 tienen estado de aplicación desconocido; la 004 no se aplicó según [L54](../../odd/tasks/post-skeleton-completion.md). No se realizó una conexión nueva para este documento.

La cuenta de ejecución histórica tenía permisos `SELECT`, `INSERT` y `UPDATE` acotados; esto no demuestra que todas las escrituras funcionen actualmente. El error MySQL 1044 ocurrió al intentar `CREATE DATABASE` para un esquema desechable: no demuestra que la base esté bloqueada ni que todas las escrituras estén denegadas. La autorización de la usuaria para trabajar no equivale a un `GRANT` de MySQL.

La aplicación usa `Database::getConexion()` con una guarda para una cuenta dedicada no root. Esa guarda no impide técnicamente que un operador use una herramienta administrativa separada para migrar. Antes de desplegar, el operador debe verificar un respaldo, usar una cuenta administrativa separada para aplicar y validar la migración necesaria y después mantener permisos mínimos para ejecución. No se solicitan ni leen credenciales root ni se amplían permisos de ejecución aquí.

## Situación actual y recomendación

El controlador observado expone `GET` y `POST /fichaje` públicamente y comprueba DNI y PIN, sin guarda de terminal observada. **La propuesta siguiente no está implementada ni desplegada.**

- Ubicar computadora o tablet institucional en la LAN; restringir exposición a Internet mediante firewall y segmentación Wi-Fi. La configuración real de red aún no está verificada. Esto reduce el acceso desde fuera, pero la LAN por sí sola no identifica el dispositivo.
- La Directora inicia sesión y activa un terminal compartido mediante una capacidad limitada y revocable; luego cierra su sesión administrativa. Tanto GET como POST deben exigir esa capacidad en el servidor, además del DNI y PIN individual. Usar reloj del servidor para la hora y una clave de idempotencia o mecanismo antirrepetición para evitar fichajes duplicados; CSRF por sí solo no evita dobles fichajes.
- Recomendar una tabla `dispositivo_fichaje` dedicada para identidad, múltiples PC/tablets y revocación individual, en vez de un token singleton en `parametros`. Es diseño futuro sujeto a migración validada, no un atajo ya implementado.
- Generar un token aleatorio de 256 bits, guardar solo su hash en servidor y entregarlo como cookie `Secure`, `HttpOnly` y `SameSite` sobre HTTPS confidencial, nunca en la URL. Definir vencimiento como decisión técnica de configuración; 24 horas no es un requisito de la usuaria. No habilitar flags de navegador ni excepciones TLS inseguras para la LAN.
- El token es una credencial de portador: puede clonarse si el terminal se compromete y no acredita hardware ni presencia física absoluta. Un PIN también puede compartirse con un compañero; estas medidas reducen riesgos, no prometen eliminar todo fraude.

Si se cae Internet pero la LAN y el servidor siguen accesibles, el fichaje puede seguir funcionando sin WAN. Si el servidor no está disponible, aún no existe una cola offline: una captura pendiente no está autenticada ni firmada y necesita una política futura de validación y sincronización. No guardar PIN ni hashes de contraseñas en el cliente como solución improvisada.

## Próximo paso y consulta pendiente

Antes de implementar: confirmar el host/origen real, si usa HTTP o HTTPS y la topología LAN; diseñar HTTPS y el ciclo de alta, vencimiento y revocación del terminal. Ya se eligieron computadora o tablet institucional: no hace falta volver a preguntar el tipo de hardware. Si no se puede determinar la información de despliegue sin acceder a datos sensibles, consultar al final cuál es el host/origen y si usa HTTP o HTTPS.

## Fuentes oficiales consultadas

El coordinador consultó estas tres fuentes (respuesta `mwdnpt0ib0htdd`); las siguientes interpretaciones se basan en su lectura informada:

- [Odoo 19: quioscos de asistencia](https://www.odoo.com/documentation/19.0/applications/hr/attendances/kiosks.html): contempla PC, tablet o móvil dedicado; entrar al quiosco requiere permisos restringidos y cierra la sesión administrativa. Para volver al backend hay que iniciar sesión. Advierte que quien tenga la URL única puede entrar: no es un código de acceso. La capacidad mediante cookie propuesta arriba es un diseño propio, no una descripción exacta de Odoo; no se recomienda enviar el token en la URL.
- [MDN: cabecera Set-Cookie](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Set-Cookie): `Secure` requiere HTTPS salvo localhost; `HttpOnly` impide el acceso desde JavaScript. El prefijo `__Host-` requiere `Secure`, `Path=/` y ausencia de `Domain`.
- [MySQL 8.4: CREATE DATABASE](https://dev.mysql.com/doc/refman/8.4/en/create-database.html): `CREATE DATABASE` requiere el privilegio `CREATE`; esto contextualiza el error histórico sin probar otros permisos.

Referencia complementaria no verificada en esta unidad: [OWASP: gestión de sesiones](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html).
