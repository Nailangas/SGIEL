# Reused components

> Correo para recuperación y PIN de terminal: consulte [configuración actual](email-integration.md); el archivo privado externo es la opción recomendada.

SGIEL now uses Composer-managed phone metadata and PHPStan instead of writing a telephone parser or relying only on runtime error discovery. No cloud account, token, paid service or stored-record migration is required.

## Installed and used

| Component | Use | Scope / limitation | License |
| --- | --- | --- | --- |
| giggsey/libphonenumber-for-php-lite 9.0.43 | Parse/validate national AR and international telephone numbers; generate E.164 `wa.me` links in personnel list/detail | Runtime. Original displayed/stored text preserved; invalid values remain escaped text. Does not prove ownership or WhatsApp membership. Extensions are not linked. No automatic messages. | Apache-2.0 |
| league/csv 9.29.0 | Filtered personnel CSV attachment using Writer and EscapeFormula | Runtime. SuperAdmin only; UTF8 BOM/semicolon;1000-row maximum; not a substitute for PDF reports. Spreadsheet protection depends on consumer import settings. | MIT |
| PHPStan 2.3.5 | Detect invalid calls/types before execution | Development only. `phpstan.neon` initially checks `models/WhatsAppContact.php` at maximum level; not a whole-project analysis claim. | MIT |
| symfony/polyfill-mbstring 1.43.3 | Compatibility dependency required by phone library | Transitive, not a new product feature | MIT |
| dompdf/dompdf ^3.0 (v3.1.6) | Offline generation of institutional A4 PDFs (`services/PdfService.php`): weekly liquidation receipts, audit logs and approved annual reports | Runtime. Local execution with HTML escaping and remote resource restrictions (`isRemoteEnabled = false`). | LGPL-2.1 |
| phpmailer/phpmailer ^7.2 (v7.2.0) | Institutional SMTP/STARTTLS email transport for CU-03 OTP recovery (`services/MailTransport.php`) | Runtime. Private external production configuration is recommended; local Mailpit is restricted to trusted local use. Never commit credentials. | LGPL-2.1 |
| Composer (existing Laragon executable) | Reproducible installation/autoload, dependency audit and platform checks | `composer.lock` freezes actual versions; `vendor/` ignored and HTTP blocked | MIT |

Playwright was already installed before this unit; it remains a development browser-testing tool, not a new runtime dependency.

## Run locally

Use PHP8.5 and the existing Laragon Composer (`C:/laragon/bin/composer/composer.phar`), or `composer` when correctly configured on PATH:

```sh
composer install --no-interaction --prefer-dist --no-plugins --no-scripts
composer test:phone
composer analyse
composer audit
composer check-platform-reqs
```

Production installations use `composer install --no-dev --prefer-dist --no-plugins --no-scripts --optimize-autoloader`. Install before serving the application: the bootstrap requires the project's own `vendor/autoload.php`, with no fallback to another installation. Do not run `update` as a deployment step. To update deliberately, review metadata/release notes, regenerate the lock, audit and rerun tests.

The local package install disabled dependency scripts/plugins; Composer scripts above are explicit developer commands. Packages run locally; only a human clicking a contact link opens WhatsApp. That click sends the destination number to WhatsApp; no automatic request or message occurs on rendering. No generated link contains PIN, account token or JWT.

`tests/http.php` and `tests/apache.php` exclude secrets; their disposable fixtures use a test-only autoload shim pointing at installed packages instead of copying vendor/node_modules. Application bootstrap has no test environment toggle. Apache blocks vendor, composer manifests and PHPStan configuration; the development router rejects unknown file routes.

## Deliberately not installed

- **Dompdf** and **League CSV** were subsequently approved in `composer.json` and are now installed and active for official A4 PDF documents (`services/PdfService.php`) and administrative personnel CSV exports.
- **Full PHP framework / replacement auth stack:** no demonstrated benefit to replacing functioning MVC/session controls.
- **Custom PIN crypto:** PHP's native password hashing (`password_hash` / bcrypt in `pin_fichaje`) is already available and active.

## Official sources

- [Phone library Lite](https://github.com/giggsey/libphonenumber-for-php-lite)
- [Phone validation API and limitations](https://giggsey.github.io/libphonenumber-for-php/docs/PhoneNumberUtil.html)
- [PHPStan installation](https://phpstan.org/user-guide/getting-started) and [rule levels](https://phpstan.org/user-guide/rule-levels)
- [Composer lock/install](https://getcomposer.org/doc/01-basic-usage.md) and [audit](https://getcomposer.org/doc/03-cli.md#audit)
- Evaluated: [League CSV](https://csv.thephpleague.com/9.0/installation/), [Dompdf](https://github.com/dompdf/dompdf)
