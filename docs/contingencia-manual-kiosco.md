# Contingencia manual del kiosco de fichaje

> En operación normal, el PIN recibido por correo se ingresa con DNI en la terminal autorizada; consulte el [manual](manual-usuario.md).

Guía operativa para interrupciones del servidor o de la red local (LAN).
No habilita fichaje offline ni cambia las autorizaciones del sistema.
El registro manual queda bajo control humano y conforme al procedimiento institucional.

## 1. Identificar el problema sin repetir marcas

- La falta de Internet no implica pérdida de acceso al servidor por LAN: comprobar el acceso institucional habitual a `/fichaje`. No se requiere suponer un servicio en la nube.
- Si no se puede acceder al servidor, se corta la LAN o aparece HTTP503, detener los intentos y pasar a contingencia manual. El 503 no es una aceptación del fichaje.
- Un timeout o una conexión interrumpida dejan el resultado **desconocido**: no prueban que la solicitud no llegó ni que no se guardó. Incluso podría haberse confirmado la operación antes de perderse la respuesta.
- **No reenviar a ciegas**, recargar un POST ni volver a fichar para “probar”: el kiosco alterna entrada y salida y podría cerrar una entrada ya registrada.
- HTTP409 `Credenciales de fichaje incorrectas.` indica rechazo de DNI/PIN, no una caída. No anotar ni pedir que se revele el PIN para resolverlo.
- HTTP409 `Su jornada ya está cerrada.` indica jornada del día Cerrada o Regularizada: no insistir ni intentar abrir otra por contingencia.
- HTTP403 `Terminal no habilitada.` requiere que la Directora activa acceda al flujo existente `/terminal` y habilite el navegador institucional mediante HTTPS. No copiar tokens ni desactivar controles. Otros 403 no prueban una caída: comunicar el mensaje sin credenciales.

El sistema existente rechaza fallos sin aceptar marcas offline: los errores de la transacción de fichaje provocan rollback y el manejador global puede responder 503. Esto no elimina la incertidumbre de una respuesta perdida después de un commit.

## 2. Registrar la contingencia fuera de la aplicación

Utilizar el soporte manual previsto por la institución, por ejemplo papel, sin crear archivos de credenciales ni almacenamiento local del kiosco. Registrar solo lo necesario para revisar la asistencia:

| Campo mínimo | Qué consignar |
| --- | --- |
| Fecha y persona | Identificación institucional suficiente, sin duplicar datos personales innecesarios. |
| Movimiento observado | Entrada o salida real; no deducirlo por la alternancia del kiosco. |
| Hora observada | Hora y fecha reales del movimiento; señalar si son aproximadas. |
| Incidencia | Servidor/LAN no disponible, 503 o resultado desconocido; hora del intento si lo hubo. |
| Constancia humana | Identificación de quien deja la constancia según el procedimiento institucional. |
| Revisión | Pendiente o revisado por la Directora; referencia de jornada si luego se confirma. |

Distinguir hechos observados de datos por confirmar. No convertir la hora de recuperación en hora de asistencia ni inventar una marca faltante.
No incluir PIN, contraseña, token de terminal o sesión, cookies, hashes, capturas con credenciales ni cachés de autenticación.
La custodia y el acceso al soporte siguen el procedimiento institucional; esta guía no fija plazos legales ni crea roles nuevos.
**SGIEL no persiste ni sincroniza automáticamente el papel o este registro externo.**

## 3. Recuperación y revisión por la Directora

1. Comprobar que volvió el acceso al servidor institucional. Si la terminal perdió su habilitación, usar el flujo de Directora de `/terminal`, no una credencial copiada.
2. Antes de cualquier nuevo fichaje tras un resultado desconocido, verificar con la Directora el estado autoritativo de la jornada en el sistema y contrastarlo con la constancia manual. No usar la pantalla anterior o el papel como prueba de que no existe una marca.
3. El panel existente `/jornadas/inconclusas` muestra **solo** jornadas en estado Inconclusa; una lista vacía no demuestra que el intento falló ni permite consultar por sí sola todas las jornadas. Si no puede confirmarse el estado, mantener el caso pendiente y no reenviar a ciegas.
4. Para una Inconclusa existente, la Directora puede usar su formulario de regularización (POST `/jornadas/regularizar`): completar la salida real posterior a la entrada, o dejar salida vacía **solo para anular un fichaje por error**, con horas cero. La justificación es obligatoria y admite hasta 255 caracteres; queda auditoría.
5. Expresar en la justificación el origen manual y la incertidumbre que corresponda. No presentar la evidencia manual como marca biométrica ni como fichaje capturado originalmente por el kiosco: el flujo actual usa DNI y PIN, no biometría.
6. Ese panel no crea jornadas pasadas ni permite retrofechar entradas, reabrir Cerradas/Regularizadas o modificar cualquier jornada Abierta. No se promete que toda contingencia sea reconstruible con la interfaz actual.
7. Si no existe la jornada necesaria, falta certeza sobre la entrada/salida o el flujo no permite reconstruir el pasado fielmente, conservar la constancia **externa como evidencia pendiente** y escalar a la Directora. No fabricar fichajes actuales para simular el pasado, modificar la base de datos ni dar por resuelta la diferencia.

## Lista rápida para operar

- [ ] Distinguir Internet de LAN/servidor y rechazo de credenciales de indisponibilidad.
- [ ] Detener reenvíos; marcar como desconocido todo intento sin resultado confirmado.
- [ ] Anotar movimiento real, fecha/hora, identificación mínima y constancia humana, sin secretos.
- [ ] Tras recuperar acceso, verificar la jornada autoritativa antes de volver a fichar.
- [ ] Regularizar únicamente lo que permite el flujo existente, con justificación de origen manual.
- [ ] Conservar y escalar lo no reconstruible; no asumir sincronización automática.

## Alcance y referencias

Esta guía cubre la porción documental de contingencia manual de [S4/T7](../odd/tasks/functional-completion.md); no acredita aceptación funcional de T7, T4 ni cierre global.
El [diseño offline del dispositivo — BM-038](backlog-maestro.md#bm-038) queda diferido hasta terminar la programación del sistema, sin implementación de ese backlog aquí.

Contraste técnico del flujo existente: [controlador de kiosco](../controllers/KioskController.php), [modelo de jornadas](../models/KioskAttendance.php), [controlador de regularización](../controllers/JornadaController.php), [panel de inconclusas](../views/jornadas/inconclusas.php), [rutas](../config/routes.php) y [manejador global](../index.php).
