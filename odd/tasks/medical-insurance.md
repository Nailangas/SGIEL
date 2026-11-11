# MVP Medical Records and Institutional Insurance — CU-31 to CU-35, CU-37
Ficha Médica fraccionada en 3FN (datos basales CU-31, vacunas CU-32, alergias alimentarias CU-33, apto físico CU-34 y electrocardiograma CU-35) y administración de pólizas de seguro institucional EBY (CU-37).
Base 194b2bc; feature branch, local commits only.

## Specs
S1. "continua trabajando en el Mvp ahorrando tokens y guardando en la memoria lo que dejas para programar despues de terminar de armar el \"esqueleto\"...Si hay, resuelve los Fallos y Advertencia existentes...Acepto tus sugerencias y te doy la autorizacion. recuerda: reutilizar herramientas,materiales,etc, de la web para ahorrar trabajo y tokens..aplicar las funcionalidades de git... tienes la autorizacion de detectar mejoras fuera de la documentacion original base @\"Documentacion en Proceso S.I.G.E.L. .md\" ... quiero un codigo bien organizado y limpio"
S2. CU-31 a CU-35 Ficha Médica Fraccionada (3FN, RN-07):
    - Actor: Directora (`SuperAdmin`) para carga/edición; Auxiliar solo lectura de alertas en aula.
    - Ruta `/infantes/medica?id=N`:
      - CU-31 Cabecera `ficha_medica`: grupo sanguíneo (`A`,`B`,`AB`,`O`), factor RH (`+`,`-`), peso, talla, derivación CAPS 23, seguimiento Escuela Especial 45.
      - CU-32 Carnet de vacunas `vacuna_infante`: nombre vacuna, dosis, estado (`Aplicada`,`Pendiente`), fecha aplicación.
      - CU-33 Alergias alimentarias `alergia_infante`: alérgeno prohibido, dieta sustituta, severidad (`Leve`,`Moderada`,`Severa`), estado activa. Al crearse o modificarse, si el infante está presente hoy, actualiza en tiempo real el menú en `orden_comedor`.
      - CU-34 Apto físico `apto_fisico`: profesional firmante, matrícula, fecha emisión, fecha vencimiento.
      - CU-35 Electrocardiograma `estudio_cardiograma`: fecha estudio, cardiólogo firmante, matrícula, resultado diagnóstico (`Normal`,`Patologico`), indicaciones de cuidado. Constraint declarativa: indicaciones obligatorias si es patológico.
    - Secrecía clínica: las pantallas de cocina (`/comedor`) no ven grupo sanguíneo, vacunas ni diagnósticos, sólo el alérgeno y la dieta sustituta.
S3. CU-37 Pólizas de Seguro Institucional (Convenio EBY):
    - Ruta `/seguros` (GET listado) y POST `/seguros/guardar`. Exclusivo Directora (`SuperAdmin`).
    - Campos en `poliza_seguro`: `numero_poliza`, `compania_aseguradora`, `tipo_cobertura` (`Edilicio EBY`, `Responsabilidad Civil`, `Accidentes Personales Voluntariado`), `fecha_vigencia_desde`, `fecha_vencimiento`, `estado_poliza`.
    - Asienta en `log_auditoria`.
S4. Permisos mínimos:
    - SELECT, INSERT, UPDATE en `ficha_medica`, `vacuna_infante`, `alergia_infante`, `apto_fisico`, `estudio_cardiograma`, `poliza_seguro`.
    - INSERT en `log_auditoria`.
    - Sin DELETE.
S5. Pruebas y verificación:
    - Pruebas HTTP sintéticas en `tests/http.php`.
    - Pruebas MySQL scratch.
    - Commit local y documentación.

## Tasks
T1 | S2 | parent | done | MedicalRecord model y MedicalController en /infantes/medica (CU-31 a CU-35). Componentes atómicos 3FN y validación de indicaciones cardiológicas.
T2 | S3 | parent | done | InsurancePolicy model y InsuranceController en /seguros (CU-37). Pólizas edilicias EBY, responsabilidad civil y accidentes personales.
T3 | S4-S5 | parent | done | 186 checks HTTP, disponibilidad, MySQL y 19 checks Apache PASS. Permisos mínimos aplicados con verificación negativa. Ledger, backlog y commits locales. Esqueleto del MVP completado al 100%.
