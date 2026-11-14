# Baja lógica de matrícula (CU26)

La Directora activa selecciona expresamente una matrícula vigente y confirma su baja. La operación conserva el legajo y sus vínculos e historial; no elimina registros ni implementa un plazo de retención. Si otra matrícula sigue vigente, el expediente permanece activo. Se libera una plaza física y las reservas disponibles se asignan por FIFO con el plazo configurado.

Esta implementación es parcial: las pruebas del autor son SQLite a nivel de modelo; faltan pruebas completas del controlador y HTTP, concurrencia MySQL y verificación independiente. La documentación de origen puede contener errores y no se afirma aquí ningún plazo legal de conservación.
