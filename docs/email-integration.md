# Preparar los datos locales de correo sin activar envíos

Esta guía permite al responsable preparar, solo en su equipo, los datos de una futura integración de correo de SGIEL. **Hoy solo existe una plantilla: SMTP no está configurado ni activado y OTP no está implementado.** No se ha instalado una biblioteca de correo, conectado esta configuración al bootstrap ni probado un envío. Tampoco se da por configurado el entorno.

## Pasos en Windows: solo los ejecuta el responsable

1. **Revocar primero cualquier credencial expuesta anteriormente** desde la seguridad de la cuenta de Google. No reutilizarla ni volver a compartir sus valores.
2. En la cuenta institucional de Gmail que se usará para enviar, activar la verificación en dos pasos (2FA) y generar una **contraseña de aplicación**. Si Google o el administrador institucional no permite esta opción, detenerse y consultar al administrador; no sustituirla por la contraseña habitual.
3. Desde la raíz del proyecto, copiar la plantilla pública a la ruta privada **solo si esta última aún no existe**. En PowerShell, el responsable puede ejecutar:

   ```powershell
   if (Test-Path -LiteralPath .\config\mail.local.php) {
       Write-Host 'El archivo privado ya existe; no se sobrescribió.'
   } else {
       Copy-Item -LiteralPath .\config\mail.example.php -Destination .\config\mail.local.php
   }
   ```

   Este comando es una instrucción manual para el responsable: el agente no lo ejecuta. La plantilla pública es `config/mail.example.php`; el archivo privado exacto es **`config/mail.local.php`**.

4. Abrir `config/mail.local.php` en un editor local de confianza y completar los campos indicados abajo. **INTRODUCIR LAS CREDENCIALES SOLO LOCALMENTE, NUNCA EN EL CHAT.** No incluirlas en comandos, capturas, tickets, registros ni salidas de terminal. No pedir al agente que lea ese archivo. Mantener la sintaxis PHP válida al editar las cadenas.
5. Guardar el archivo privado conservando **`enabled => false`**. Preparar datos no habilita correo: no intentar un envío ni cambiar el valor a `true` en esta etapa.

## Campos y contrato futuro

La plantilla devuelve un array PHP. Sus claves son un **contrato propuesto para una integración futura**, no opciones que el sistema ya consuma.

| Campo | Valor o acción local |
| --- | --- |
| `enabled` | Mantener `false`; el servicio no está activado. |
| `host` | `smtp.gmail.com`. |
| `port` | `587`. |
| `encryption` | `starttls`: SMTP con actualización explícita a TLS. No es TLS implícito ni una constante nativa de PHP; una integración futura deberá traducirlo a la opción de la biblioteca elegida. |
| `username` | La dirección institucional completa, verificada en Gmail, de la cuenta que enviará los mensajes. |
| `password` | La contraseña de aplicación generada para **esa misma cuenta institucional**; no la contraseña habitual ni la dirección de correo. |
| `from_address` | La misma dirección institucional verificada que se indicó en `username`. |
| `from_name` | `SGIEL`. |

Los campos `username`, `password` y `from_address` están vacíos en la plantilla pública deliberadamente. No copiar datos reales a ella.

## Protección del archivo privado

La raíz del repositorio contiene esta línea exacta en `.gitignore`:

```gitignore
/config/mail.local.php
```

La regla excluye ese archivo local de Git, pero no cifra su contenido ni revoca credenciales. No forzar su incorporación con Git ni compartirlo. Si una credencial se expone, revocarla en Google y reemplazarla únicamente en el editor local, sin repetir el valor expuesto.

## Comprobación manual sin revelar secretos

- [ ] La cuenta institucional tiene 2FA y una contraseña de aplicación permitida por su política.
- [ ] Solo el responsable completó `config/mail.local.php` en su equipo; no compartió su contenido.
- [ ] La plantilla pública sigue sin credenciales y el archivo privado no se incorpora a Git.
- [ ] `enabled` continúa en `false`; no se ha intentado enviar correo.

Esta lista es para el responsable; no acredita que el entorno, las credenciales o SMTP hayan sido verificados por el agente.

## Siguiente paso: otra tarea autorizada

La selección e instalación de **PHPMailer o Symfony Mailer**, la carga segura de la configuración privada, el transporte SMTP, el manejo de errores y las pruebas de envío requieren una tarea separada. No se considera que `mail()` de PHP resuelva por sí solo esta integración. El flujo OTP también queda pendiente: esta plantilla no genera, envía ni valida códigos.

Volver a la [documentación del proyecto](documentacion-proyecto.md).
