# Simulación integral: fuentes y política institucional

**Decisión vigente:** «Simular cálculo y excepciones, sin pagos reales». Se aprobó la política también como diseño para el futuro real, pero eso no clasifica jurídicamente la relación ni autoriza pagos reales o cambios en bases de datos reales. Este documento es evidencia de trabajo, no certificación legal. La ejecución simulada requiere un entorno aislado autorizado y listo.

## Política y escenarios

- Concepto: **liquidación académica simulada por horas**, sin afirmar que sea salario, voluntariado u otra clasificación jurídica, y sin transferencia real.
- Regla aprobada para el diseño: período lunes a domingo y emisión el lunes siguiente. No se presenta como plazo legal; la programación automática no se observó en el contrato actual.
- Tarifa: parámetro fabricado explícito de cada escenario, no mínimo legal; total de referencia = horas elegibles × tarifa ficticia, más ajustes aprobados y documentados.
- Sólo jornadas cerradas o regularizadas; excepciones de calendario y ajustes con motivo, responsable y auditoría. Sin adicionales automáticos por horas extra o feriados. El recibo describe el cálculo, no prueba un pago.
- Un feriado o día no laborable puede trabajarse mediante excepción explícita, sin bloqueo global. Los calendarios de actividad de niños y de personal son distintos; el calendario escolar no determina los horarios institucionales.
- Un estado de pago es distinto de una liquidación emitida. No se identificó soporte de estado de pago en el contrato inspeccionado; no inventar esa función ni inferir pago efectivo.

| Escenario a diseñar y simular | Cautela y resultado esperado del diseño |
|---|---|
| Ausencia en la fecha de cobro | Conservar la obligación y la fecha original; registrar la situación y una eventual nueva fecha, sin asumir que la ausencia extingue la deuda. |
| Falta de fondos | Registrar incidencia y fecha original; evaluar alternativas y nueva fecha sin presumir que la postergación sea legalmente automática. |
| Pago parcial hipotético | Sólo contemplarlo si el régimen aplicable y las condiciones lo permiten; conservar saldo y trazabilidad. No efectuar pagos. |
| Tercero hipotético | Exigir autorización válida y comprobación de requisitos legales aplicables; no asumir que cualquiera puede cobrar. |
| Reintento o duplicado | Diseñar idempotencia y detección de duplicados; no reescribir auditorías anteriores, registrar correcciones como nuevos eventos trazables. |

Estas son pautas de diseño, no funciones existentes verificadas ni instrucciones para operar pagos. La clasificación y reglas reales requieren revisión humana especializada y comprobación de vigencia y aplicabilidad.

## Catálogo histórico candidato para la temática familiar

Fuentes de la Royal Society of Chemistry (RSC) recibidas como verificadas por el padre; esta unidad no volvió a descargarlas. Es un catálogo histórico candidato, **no un mapeo verificado de los 54 tutores y 92 niños** ni una identificación de nombres de la base de datos. Conservar exactamente los vínculos familiares existentes; no reasignarlos por una teoría histórica. La verificación de su significado queda pendiente.

| Elemento | Descubrimiento según la ficha RSC | Distinción histórica |
|---|---|---|
| [Polonio](https://periodic-table.rsc.org/element/84/polonium) | 1898, Marie Curie | La ficha estructurada nombra a Marie; su narración histórica describe la extracción por Marie y Pierre Curie. |
| [Radio](https://periodic-table.rsc.org/element/88/radium) | 1898, Pierre y Marie Curie | El aislamiento del metal en 1911 por Marie Curie y André Debierne es un hecho distinto del descubrimiento. |
| [Sodio](https://periodic-table.rsc.org/element/11/sodium) | 1807, Humphry Davy | Candidato histórico, no vínculo familiar comprobado. |
| [Potasio](https://periodic-table.rsc.org/element/19/potassium) | 1807, Humphry Davy | Candidato histórico, no vínculo familiar comprobado. |
| [Escandio](https://periodic-table.rsc.org/element/21/scandium) | 1879, Lars Frederik Nilson | Candidato histórico, no vínculo familiar comprobado. |

La persona homenajeada en el nombre de un elemento no es necesariamente quien lo descubrió: el mendelevio no fue descubierto por Mendeléyev; véase la [historia de la tabla periódica de la RSC](https://periodic-table.rsc.org/history). No inferir descubrimientos ni modificar vínculos a partir del nombre.

## Contrato observado en código, sin base de datos

En `models/WeeklyLiquidation.php`, `weeklySummary` resume horas y jornadas; `preview` requiere almacenamiento de membresía, rechaza fichajes inconclusos y calcula horas cerradas/regularizadas no liquidadas por la tarifa del colaborador. `emit` vuelve a comprobar la elegibilidad, congela la tarifa, registra jornadas y auditoría y admite ajustes cuando existen las columnas correspondientes. `receipt` devuelve el cálculo y desglose disponible; no acredita transferencia. El resumen tiene una alternativa histórica si falta el almacenamiento de membresía, pero la vista previa y emisión lo requieren. Los rangos se validan por formato y orden; no se establece aquí un calendario semanal obligatorio.

En `controllers/LiquidationController.php`, el formulario propone por defecto lunes a domingo, pero acepta fechas; la emisión invoca al modelo y el recibo puede presentarse en pantalla o PDF. El lunes siguiente es una regla aprobada de diseño, no una capacidad de programación observada. No se ejecutaron estos contratos ni se inspeccionó una base de datos; auditoría de excepciones de calendario y estado de pago quedan por verificar o implementar en una unidad autorizada.

## Documentos y telefonía: investigación y límites

El padre informó descarga directa y lectura de [DNI para extranjeros](https://www.argentina.gob.ar/interior/dni/extranjeros) y [código de telefonía](https://www.argentina.gob.ar/pais/codigo-telefonia). La primera fuente no acredita una regla oficial de ocho dígitos para todos los documentos; investigar tipos, emisor y número sin inventar longitudes ni formatos legales. Antes de almacenar nuevos tipos se necesita un plan de identidad y unicidad que preserve los contratos existentes; no se autoriza DDL. El agrupamiento visual de DNI en alta y edición conserva el contrato de ocho dígitos; no implementa documentos no DNI, longitudes variables ni identidad tipada. La prueba offline con DOM simulado no demuestra comportamiento en navegador.

El helper offline `models/DocumentIdentityPolicy.php` recibe reglas técnicas explícitas del llamador (emisor, tipo, longitudes, charset y mayúsculas); no establece reglas legales ni longitudes oficiales. Su máximo de 255 es un límite técnico. Conserva ceros iniciales, rechaza puntuación y espacios y codifica la identidad como tupla JSON; no integra formularios, almacenamiento ni búsquedas. Sus errores estables son `Invalid document rules.`, `Unknown document rule.` e `Invalid document number.`. Las reglas de las pruebas son sintéticas, no afirmaciones oficiales. La unidad de política pura está completa; T8 sigue parcial y la integración de documentos extranjeros no está hecha y requiere verificación separada de riesgos 2 y 3.

La fuente telefónica argentina distingue el **0** para llamadas nacionales, el **15** para llamar desde un teléfono fijo a un móvil dentro del país y el **9** en el formato internacional de móviles. Son contextos de marcación, no una instrucción de quitar 0 o 15 globalmente. Para Paraguay, el extracto de una página de CONATEL de 2017 fue incompleto y no verifica una regla vigente; usar los metadatos incluidos de libphonenumber y mantener la investigación abierta. El selector implementado ofrece Argentina por defecto y Paraguay; libphonenumber normaliza los números nacionales e internacionales explícitos, incluyendo Reino Unido, y aporta ejemplos nacionales. El enlace manual `wa.me` continúa sin API ni tokens. Un arnés offline con dobles tipados ejecuta ambos controladores en subprocesos: comprueba el borrador rechazado, el registro sintético y los contadores de intento, además de la selección de función de personal. Una comparación de 14 casos contrasta la URL de un argumento con la base inmutable `f6713656fc915a897b58397c34f3c62f086d7b57`. El verificador independiente de telefonía terminó la preparación sin ejecutar pruebas (cero probes); no hay aprobación independiente. Una prueba de navegador headless sin servidor carga cuatro vistas PHP sintéticas: verifica selector accesible con AR inicial, PY y borrador sin transformar en FormData y envío nativo interceptado, y ayuda sobre prefijos internacionales. No prueba rerender de error del servidor ni retención en el modal del índice de personal; la fixture existente no los representa. Estos dobles no prueban contadores ni persistencia en una base real; no se envían notificaciones externas. T9 sigue parcial.

## Fuentes oficiales y confianza

El padre informó cinco descargas exitosas en la respuesta `mxl3e9oyvdgedi` y lectura de los pasajes de calendarios identificados abajo. Es evidencia de esa lectura, no una descarga realizada por este redactor ni confirmación de calendarios completos, cambios posteriores o aplicación institucional. Las referencias legales provenían de un informe de investigación; no se afirma que el padre las haya descargado. Posteriormente, un explorador de fuentes de solo lectura informó haber verificado directamente los pasajes primarios de las leyes 25.855 y 27.399, el decreto 1027/2024 y la resolución 164/2025 descritos abajo. Este redactor no los descargó ni los leyó directamente; esa atribución no verifica vigencia posterior ni aplicación institucional.

| Ámbito / período | Fuente | Evidencia y límites |
|---|---|---|
| Provincial, 2024 | [Calendario escolar de Misiones](https://edu.misiones.gob.ar/calendario-escolar-2024/) | Lectura informada por el padre: resolución 010 modifica 491/23; actividades 4 de marzo–23 de diciembre de 2024, siendo esta última fecha cierre administrativo; personal desde el 26 de febrero. No tratar todo el período como días de clase. |
| Provincial, 2025 | [Calendario escolar de Misiones](https://edu.misiones.gob.ar/calendario-escolar-2025/) | Lectura informada por el padre: resolución 0655; ciclo lectivo 5 de marzo de 2025–27 de febrero de 2026; ciclo escolar 5 de marzo–22 de diciembre de 2025; clases inicial, primaria y secundaria 5 de marzo–19 de diciembre; personal desde el 24 de febrero. |
| Provincial, 2026 | [Calendario nacional con datos de Misiones](https://www.argentina.gob.ar/capital-humano/educacion/calendario-escolar-2026) | Lectura informada por el padre: inicio 2 de marzo, receso 13–24 de julio y fin 18 de diciembre. Verificar cambios provinciales. |
| Nacional, régimen general | [Ley 27.399](https://www.argentina.gob.ar/normativa/nacional/norma-281835/texto) | Según el explorador, publicada el 18 de octubre de 2017: artículo 1 distingue feriados y días no laborables, artículos 2–4 tratan días religiosos y artículo 7 la designación turística. Aplicación y vigencia posterior pendientes. |
| Nacional, 2025 | [Decreto 1027/2024](https://www.argentina.gob.ar/normativa/nacional/decreto-1027-2024-406417/texto); [anuncio oficial](https://www.argentina.gob.ar/noticias/el-gobierno-nacional-oficializo-el-calendario-de-feriados-y-dias-no-laborables-del-2025) | Según el explorador, firmado el 20 de noviembre y publicado el 21 de noviembre de 2024: 2 de mayo, 15 de agosto y 21 de noviembre de 2025 son días no laborables turísticos, **no feriados nacionales**. La lectura informada es del explorador, no del padre ni de este redactor. |
| Nacional, 2026 | [Resolución 164/2025, Boletín Oficial](https://www.boletinoficial.gob.ar/detalleAviso/primera/336753/20251226) | Según el explorador, fechada el 23 y publicada el 26 de diciembre de 2025: 23 de marzo, 10 de julio y 7 de diciembre de 2026 son días no laborables turísticos. El enlace primario antes pendiente queda identificado; falta verificar cambios posteriores y aplicación. |
| Municipal, Posadas, 2024–2027 | Fuente oficial municipal pendiente; [compendio provincial de conmemoraciones](https://digestomisiones.gob.ar/administracion/main_app/administrador/compendios/archivo/conmemoraciones.pdf) | Disposiciones locales sin verificar; el compendio no basta para un calendario local operativo completo de 2024–2027. No presumirlas. |
| Provincial e institucional, 2027 | Fuente oficial y decisión institucional pendientes | La búsqueda oficial acotada del explorador no encontró un calendario 2027 de Misiones verificado; no prueba que no exista. La página provincial de 2025 citada arriba no es calendario 2027 ni calendario laboral institucional. Horarios desconocidos; enero–marzo 2027 es planificación futura, no actividad observada. |

### Regímenes legales: investigación informada, aplicación no establecida

- [Ley 25.855, texto](https://www.argentina.gob.ar/normativa/nacional/ley-25855-91604/texto): el informe de investigación señaló los artículos 3, 4, 6 inciso e y 8. El explorador informó verificación directa: sancionada el 4 de diciembre de 2003 y publicada el 8 de enero de 2004; artículo 3, tareas gratuitas y no remuneradas; artículo 4, no deben sustituir trabajo remunerado; artículo 6 inciso e, reintegro de gastos de la actividad previamente acordados en forma expresa, sin carácter remuneratorio. Esto no clasifica a la institución ni a sus colaboradores en el régimen.
- [Ley 20.744, texto](https://www.argentina.gob.ar/normativa/nacional/ley-20744-25552/texto): el informe identifica, si existiera relación laboral, artículo 128 sobre pago semanal y máximo de tres días hábiles, artículo 129 sobre condiciones, y artículos 125 y 138–140 sobre recibos. Confirmar versión consolidada vigente, condiciones y aplicabilidad antes de usar estos criterios; no trasladarlos automáticamente a voluntariado o simulación.

No se deducen de la web los horarios reales, días de funcionamiento ni reglas de esta institución. Faltan la verificación nacional y provincial completa por año y de cambios posteriores, disposiciones municipales, calendario 2027 y clasificación aplicable. No interpretar la aprobación del diseño como asesoramiento jurídico o autorización de pago real.
