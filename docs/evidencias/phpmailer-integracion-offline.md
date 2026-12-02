# PHPMailer real: integración MIME offline acotada

> **Actualización:** los estados y flujos de este registro corresponden a su corte histórico. Para el PIN de terminal y correo actuales, consulte [evidencia vigente](kiosk-temporary-pin.md) y [configuración](../email-integration.md).

## Procedencia y resultado

Evidencia independiente comunicada por el padre: verificador **`mwjyure4-4p-jiex`**, preparación válida vinculada a Git, baseline **`f634307`**. Ejecutó exactamente una vez:

```text
php tests/phpmailer-integration.php
exit0
CHECKS 20 FAILURES 0
stderr vacío
```

El escritor ya había obtenido 20/0, exit0, con límite30s. **Escritor20 e independiente20 son atribuciones separadas del mismo alcance; no suman 40 comprobaciones de cobertura.** Esta unidad documental recibe esa evidencia: no ejecuta pruebas, PHP ni instalaciones.

## Dependencia y alcance

Entorno de instalación observado previamente por el escritor: Composer2.10.3, PHP8.5.12; `phpmailer/phpmailer` **v7.2.0**, restricción `^7.2`. La operación dirigida `require phpmailer/phpmailer --no-interaction --no-plugins --no-scripts` añadió solo ese paquete: cero actualizaciones y cero eliminaciones ajenas. El lock incorporó el paquete y actualizó su content-hash. HOME/cache propios y entorno limpio sin autenticación global heredada; `vendor/` ignorado, no versionado. No se reinstaló nada aquí.

La [prueba pública](../../tests/phpmailer-integration.php) carga Composer autoload real. Una subclase real de PHPMailer reemplaza `send()` por construcción MIME con `preSend()`, sin `postSend()` ni conexión SMTP. Cubre texto plano UTF-8, asunto, remitente/destinatarios aislados, instancia nueva por mensaje y configuración STARTTLS. El servicio fija Timeout15 y `getSMTPInstance()->Timelimit=30`, dejando opciones de certificados predeterminadas; no demuestra plazo global de entrega.

Para fallos por excepción, retorno false y cuerpo vacío, comprueba separadamente silencio, mensaje `Mail delivery failed.`, ausencia de excepción previa y redacción del trace público. Si el frame de `send()` contiene argumentos exige tres `SensitiveParameterValue`; admite que PHP los omita. Nunca llama a `getValue()` ni serializa la excepción sensible; comprueba ausencia de marcadores sintéticos en su representación textual sin imprimirla. No registrar trazas/configuración en consumidores futuros.

## Límites y conservación

- Valores exclusivamente sintéticos; sin lectura de configuración privada, credenciales ni bootstrap de aplicación.
- No prueba negociación TLS, certificados, autenticación SMTP, entrega real, despliegue ni OTP.
- El [contrato anterior35](mail-transport-offline.md) mantiene su evidencia histórica separada. Su espía fue adaptado a la API SMTP real, **sin reejecutar35** ni trasladar su aprobación histórica al árbol modificado.
- Se conservan los fallos anteriores del nuevo runner (14/4 y 12/1), documentados en la [guía](../email-integration.md); el resultado final20/0 no borra esa historia.
- La evidencia independiente acredita solo este comando offline; no cierra M1/T1, CU03, seguridad general ni aceptación integrada. Revisión/disposición del candidato y commit corresponden al padre, excluyendo cambios ajenos de cuenta/seguridad y plan.
