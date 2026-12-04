# Seguros y presencia diaria

Estado: planificación en curso; implementación y commits pendientes.

## Specs

- S1 — Seguros: «1) poder agregar las incidencias que sucedan con respecto a los seguros,toca investigar los seguros y ver que clases de seguros puedo añadir, asi el ''secretario redactor'' añade a sus redacciones segun corresponda...» Decisiones UI: «También problemas de las pólizas»; «Elegir incidencias para cada informe»; «Posadas, Misiones, Argentina»; «Catálogo orientativo, separado de las contratadas».
- S2 — Comedor: «2) el comedor no me dice la lista de todos los niños presentes, solo de los que tienen menu especial.»
- S3 — Horarios: «3) como yo veo todas las horas y salidas de los empleados?»
- S4 — Presencia por fecha: «4)como/donde puedo ver todos los presentes, ya sean niños o empleados.en el dia X».
- S5 — Canvas: «ya puedo cerrar eso? ya se implemento?»; responder según evidencia, sin confundir el canvas con implementación aceptada.

## Tasks

- T1 — S1, S5: documentar investigación y respuestas existentes; EN CURSO; commit pendiente.
- T2 — S2: implementar lista de presentes para comedor; COMPLETADA por el writer y verificada por el responsable en job 97; commit pendiente a cargo del responsable. Reproducción del fallo HTTP del job 96: fixture sin `AuthMiddleware` causaba 500 al rechazar; corregido en el fixture aislado y comprobado con 403. Evidencia y alcance en `docs/evidencias/insurance-daily-presence.md`.
- T3 — S3, S4: planificar lectura histórica de horas de personal y presencia por fecha de niños y personal; PENDIENTE; commit pendiente.
- T4 — S1: planificar catálogo orientativo separado de pólizas contratadas e incidencias; PENDIENTE; commit pendiente.
- T5 — S1: planificar selección manual de incidencias por informe y privacidad; evaluar afirmación de ausencia de siniestralidad sin sustento; PENDIENTE; commit pendiente.

## Log

- L1 — Solicitud original, con URL local omitida para no persistir su token de capacidad: «recien llego a mi domicilio y veo que hay un canvas, [local canvas URL omitted]  , ya puedo cerrar eso? ya se implemento? y por otro lado, me dieron dos correcciones, 1) poder agregar las incidencias que sucedan con respecto a los seguros,toca investigar los seguros y ver que clases de seguros puedo añadir, asi el ''secretario redactor'' añade a sus redacciones segun corresponda... 2) el comedor no me dice la lista de todos los niños presentes, solo de los que tienen menu especial. 3) como yo veo todas las horas y salidas de los empleados? 4)como/donde puedo ver todos los presentes, ya sean niños o empleados.en el dia X». Respuestas UI: «También problemas de las pólizas»; «Elegir incidencias para cada informe»; «Posadas, Misiones, Argentina»; «Catálogo orientativo, separado de las contratadas».
- Investigación indicada en el encargo, pendiente de comprobación documental independiente: [Ordenanza III - N° 229 de Posadas, artículo 19](https://digesto.hcdposadas.gob.ar/uploads/textos_definitivos_consolidacion/III%20-%20N%C2%BA%20229.pdf): cobertura integral de menores y personal, incluso fuera del establecimiento. Reglamento 440/2025 identificado, no leído. Ley nacional 25.855, art. 6 inc. g: accidentes y enfermedad de voluntarios. ART y seguro de vida dependen de la relación laboral; no presumir que toda persona es empleada. Categorías patrimoniales SSN: catálogo opcional y orientativo; contratar un seguro no garantiza cobertura para un caso concreto.
- No es certificación legal ni afirmación de que esta institución encuadre jurídicamente: confirmar inscripción y situación aplicable. Evaluar retirar la afirmación no sustentada de ausencia de siniestralidad es una decisión de ingeniería, no un requisito adicional del usuario.
- Separado de la revisión médica bloqueada `4e6a91`; no cambia su autoridad ni estado. Sin acceso a DB privada, migraciones aplicadas, dependencias nuevas ni permiso de push. El canvas y el estado de implementación requieren evidencia; ver `docs/evidencias/insurance-daily-presence.md`.
