# Reproducción y límites

Esta guía no registra una nueva ejecución. Desde la raíz del proyecto, inspeccionar primero el estado y la revisión; las órdenes Git siguientes son de lectura y no cambian el árbol:

```text
git status --short
git log --oneline -6
git show --stat 78a5d84265fcf29daf2682e769f5be3485efa63c
git show 78a5d84265fcf29daf2682e769f5be3485efa63c:tests/tutor-registration.php
```

El `HEAD` histórico `78a5d84` corresponde al informe acumulativo de 138 aserciones. El árbol de trabajo incluye cambios CU20 sin commit y el informe de 179 corresponde a ese candidato, no al HEAD limpio. Registrar commit, estado y revisión exacta de prueba y archivos de código; un hash de commit por sí solo no identifica cambios sin commit. No sobrescribir salidas previas ni presentar una repetición como prueba histórica original.

## Solo con autorización humana para una ejecución nueva

La prueba enfocada usa archivos explícitos, fixture SQLite sintético en el directorio temporal del sistema, servidor local y limpieza propia. Requiere PHP 8.2 o superior, extensiones PDO SQLite, cURL y mbstring, procesos habilitados y dependencias `vendor` ya disponibles; el entorno histórico informado usó PHP 8.5.12. No instalar dependencias ni usar MySQL de ejecución para esta guía. Revisar previamente el [fixture](../../tests/tutor-registration.php), las dependencias explícitas y sus archivos opcionales del árbol; no incluir configuración local ni credenciales. Una ejecución puede fallar por diferencias de entorno o archivos pendientes.

Elegir el intérprete disponible en el entorno del proyecto. El siguiente comando funcional se muestra únicamente para una futura ejecución autorizada, no se ejecutó al escribir este documento:

```text
php tests/tutor-registration.php
```

Capturar stdout y stderr por separado en archivos **nuevos**, fuera del repositorio y en ubicación privada, verificando que no existan antes; registrar el código de salida inmediatamente. Ejemplo de captura del código tras el comando, sin redirección prescrita:

```powershell
$codigo = $LASTEXITCODE
```

```bash
codigo=$?
```

En PowerShell nativo usar `1> ruta-nueva-stdout 2> ruta-nueva-stderr`; en Bash `> ruta-nueva-stdout 2> ruta-nueva-stderr`, sustituyendo por rutas privadas nuevas y verificadas. Redactar antes de compartir: no incluir secretos, PIN reales, datos personales, identidad de base real ni configuración. Registrar los campos de la [plantilla](plantilla-resultado.md), con desconocidos como «no disponible».

No ejecutar aquí la suite amplia `tests/http.php`: el registro L26–L27 advierte copia recursiva y `nul`. No archivar recursivamente el árbol ni incluir `.env`, `config/local.php` u otros archivos sensibles. No usar comandos destructivos Git ni cambiar de revisión sobre trabajo pendiente. Una reproducción independiente de un commit requiere una copia aislada preparada y autorizada, sin modificar el árbol actual ni incorporar configuración privada; no equivale a recuperar logs históricos. Los bloqueos diferenciales y de revisión requieren su propia resolución, no un rerun automático.
