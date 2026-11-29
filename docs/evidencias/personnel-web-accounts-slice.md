# Candidato reducido: cuentas web de personal (T1, S1)

## Intención y límites

Agrupar el flujo completo de credenciales de alta, edición y restablecimiento: controladores y modelos de registro, edición y reset, helper compartido `models/PersonnelWebCredentials.php`, vistas create/edit/reset y su JavaScript, con sus pruebas y fixture pertinentes. Esta unidad no necesita el calendario ni `views/personnel/index.php`; la integración de la ficha y la cobertura integral de S1 siguen pendientes, no se declara T1 completo.

Solo `Directora` y `Auxiliar de Sala` son roles canónicos elegibles; los roles operativos y `Gabinete Profesional` no reciben credenciales web. El nombre de usuario se normaliza a `nombre.apellido` sin tildes ni caracteres especiales y las colisiones reciben sufijo numérico. Correo para recuperación OTP y contraseña de al menos 8 caracteres; contraseña guardada con `PASSWORD_DEFAULT`. La auditoría no debe contener secretos. Alta y vinculación de cuenta y personal comparten transacción.

Los formularios permiten seleccionar función por POST sin JavaScript; el reset de una cuenta inexistente solicita confirmación y correo antes de crearla. La contraseña temporal se muestra para entrega, no se registra en auditoría.

## Evidencia previa y riesgos

Según la evidencia registrada, credenciales 12, reset 8, HTTP 6, edición 57, actor 43, auto-restablecimiento 142 y recuperación 145 pasan; no se ejecutaron de nuevo en esta preparación documental. La prueba UI usa navegador real con DOM sintético, no un formulario servido; el HTTP aislado inyecta controlador y no demuestra autenticación integral. Faltan concurrencia en MySQL de producción y verificación independiente: esta última agotó el tiempo sin veredicto y no se reintenta. No se accedió a datos productivos.

El candidato puede rondar 430 líneas: es una sobrecarga explícita frente al tamaño deseado, no se comprimen cambios ni se eliminan pruebas para ocultarla. El candidato original sobredimensionado fue detenido sin autoridad de revisión; no se reintenta. La continuación autorizada es por unidades reducidas, sin implicar aprobación del nuevo candidato.
