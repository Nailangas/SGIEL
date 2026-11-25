# Role preview — bounded implementation plan
Functional verification is met in the isolated independent final verdict and the observed parent final job 2 (exit 0). Native approval and real-environment verification are not claimed.

## Specs
S1. "1. Al cambiar el selector en `header.php`, envíe la petición (con token CSRF) y actualice el rol activo de previsualización en sesión (`$_SESSION['active_role']` o equivalente), recargando la vista actual o redirigiendo al inicio correspondiente."

S2. "2. Cuando la vista activa sea `Auxiliar de Sala`, `views/layout/nav.php`, el inicio y las vistas oculten los módulos y accesos exclusivos de Directora (`Seguridad/Auditoría`, `Liquidación`, `Seguros EBY`, `Alertas e IA / Memoria Anual`, gestión global de personal/cupos) y muestren únicamente las funciones propias de Auxiliar (Disponibilidad, Inasistencias, Asistencia Diaria en la sala/turno asignado y consulta sanitaria acotada sin diagnósticos sensibles), manteniendo el indicador visual ámbar en la cápsula para volver a `Directora`."

S3. "3. Ejecuta `php -l` en los archivos modificados y confírmame qué archivos tocaste."

## Tasks
T1 | S1-S2 | done_scoped32 | Session switching, CSRF and effective RBAC; session suite 32 PASS. Original DB role remains immutable. Risk 3; commit pending.
T2 | S1-S2 | done_scoped20 | Header/nav, auxiliary dashboard, preventive health and assigned-room/shift attendance; UI suite 20 PASS. Risk 3; commit pending.
T3 | S1-S3 | done_functional_scoped | Independent isolated final verdict S1/S2/S3 MET; parent final job 2 exit 0: UI 20, session 32, attendance 16, medical privacy 29 PASS and 17 PHP lints PASS. No native approval or browser/MySQL evidence inferred. Risk 2; commit pending. See `docs/evidencias/role-preview.md` for scoped files, reproduction and limitations.

## Log
L1. User request verbatim:

Revisa el selector de cambio de vista/rol en el encabezado (`views/layout/header.php`, `views/layout/nav.php` y el controlador/middleware de sesión en `C:\laragon\www\SGIEL`).

Actualmente, cuando la Directora (`naila.lesiw`) cambia el desplegable de vista a `Auxiliar de Sala`, la interfaz no cambia ni filtra los menús ni el panel principal, y el usuario sigue viendo opciones propias de la Directora. Ten en cuenta que la Auxiliar de Sala NO debe ver todo lo que ve la Directora: su vista debe estar acotada a su rol pedagógico/operativo y respetar la separación de funciones y la Ley N° 25.326.

Necesito que:
1. Al cambiar el selector en `header.php`, envíe la petición (con token CSRF) y actualice el rol activo de previsualización en sesión (`$_SESSION['active_role']` o equivalente), recargando la vista actual o redirigiendo al inicio correspondiente.
2. Cuando la vista activa sea `Auxiliar de Sala`, `views/layout/nav.php`, el inicio y las vistas oculten los módulos y accesos exclusivos de Directora (`Seguridad/Auditoría`, `Liquidación`, `Seguros EBY`, `Alertas e IA / Memoria Anual`, gestión global de personal/cupos) y muestren únicamente las funciones propias de Auxiliar (Disponibilidad, Inasistencias, Asistencia Diaria en la sala/turno asignado y consulta sanitaria acotada sin diagnósticos sensibles), manteniendo el indicador visual ámbar en la cápsula para volver a `Directora`.
3. Ejecuta `php -l` en los archivos modificados y confírmame qué archivos tocaste.

L2. Human authorization: «continua». Parent observed final job 2 exit 0 in 7 seconds: UI 20, session 32, attendance 16 and medical privacy 29 PASS; 17 PHP lints PASS.
