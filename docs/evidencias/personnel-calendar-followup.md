# Seguimiento calendario de personal — F2

Se reutilizan el renderizador y las clases existentes; sin CSS nuevo. La elegibilidad usa el helper existente una vez por fila para ficha y detalle.

- RED `php tests/personnel-calendar-ui.php`: salida estándar 18 `PASS`; stderr `FAIL: invalid availability is empty: Domingo Manana`; salida 1.
- GREEN mismo comando: 24 `PASS`, `CHECKS 24 FAILURES 0`; stderr vacío; salida 0. Incluye días y turnos inválidos, separadores, entrada HTML y mezcla válida/inválida.
- Diferencial de función pura: cinco muestras válidas (vacía, mañana, tarde, ambos y múltiples días), proceso PHP aislado por versión; stdout, stderr y código iguales; salida `PASS differential valid samples: 5; stdout/stderr/exit identical`, código 0.
- `node tests/personnel-calendar-browser.cjs`: salida 0, stderr vacío; `PASS light`, `PASS body-dark`, `PASS data-dark`; geometría 34×34, filtros y modal comprobados con fixture sintético.
- `php tests/personnel-editing-draft.php`: `CHECKS 57 FAILURES 0`, salida 0; incluye CSRF y rutas de edición.
- `php tests/account-self-reset-contract.php`: `CHECKS 142 FAILURES 0`, salida 0; incluye CSRF y rutas de cuenta.
- `php -l views/personnel/index.php`, `php -l views/personnel/availability_pills.php`, `php -l tests/personnel-calendar-ui.php`: sin errores de sintaxis, salida 0.

Límites: riesgo ítem 3, el renderizador es compartido y el cambio afecta a todos sus consumidores para entradas sin pares válidos. El diferencial cubre muestras, no todas las entradas. No se usó base productiva ni se ejecutaron migraciones o instalaciones. Revisión y commit corresponden al padre.
