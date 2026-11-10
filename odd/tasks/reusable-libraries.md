# Reusable libraries for SGIEL
Integrate maintained components with a concrete use, without replacing the PHP MVC stack or modifying stored records.
Branch feat/sprint-1-security; base4a054da. Local commits only. Engram unavailable (contract validation failed).

## Specs
S1. "busca en internet herramientas, bibliotecas, etc, que puedan servir y facilitar el flujo del sistema, para no programar algo que ya existe y se pueda reutilizar.Busca e incorporalos. una vez ya incorporados dime cuales son y para que sirven"
S2. Scope derived from S1: Composer reproducible install, giggsey/libphonenumber-for-php-lite used for safe WhatsApp links in personnel list/detail (AR default, international supported, invalid numbers remain escaped plain text, no stored updates/no automatic messages); PHPStan dev-only on the new typed service initially, no fabricated whole-project coverage.
S3. Preserve existing routes, permissions, data and login. Block HTTP vendor/manifests, no secrets copied to fixtures, no runtime fallback to another project. Verify packages/licenses/audit, HTTP/Apache regression and isolated independent checks. Explain installed vs deferred tools and limitations with official sources.
Risk: item2 (dependency HTTP boundary, contact external links); item5 (new dependency installation).

## Tasks
T1 | S1-S3 | parent | done | Installed phone-lite9.0.43/PHPStan2.3.5/polyfill1.43.3 with scripts/plugins off. RED missing service exit255; GREEN8 phone/60 HTTP/17 Apache/4 config and PHPStan max on service. Composer audit0 advisories/platform passed; validate exit0 warning undeclared application license (not invented). Commit none.
T2 | S1-S3 | independent verify | done | Verifier mwazcam5-j-j53t:60 HTTP17 Apache4 config8 phone and PHPStan max PASS. Initial wrong payload-local PHPStan path failed, exact source binary succeeded; no setup copy or source changes. Parent8-phone spot-check PASS. No real browser claim; Composer audit/platform parent-only. Commit none.
T3 | S1-S3 | parent | done | Commit8c9cdbd. Native review-9347deed284e2a78 approved4 lenses; exact acknowledgement burned revision sha256:df8633ae9010bc5c9faa6c88d870fd427f3e843b7e404bfe08806d07769920b1 before staging. R2-001 readability suggestion views/personnel/index.php:10 informational only, deferred. Cohesive dependency unit420 logical lines includes generated lock; no artificial split/code compression. Local commit complete; no push.

## Log
L1. User: busca en internet herramientas, bibliotecas, etc, que puedan servir y facilitar el flujo del sistema, para no programar algo que ya existe y se pueda reutilizar.Busca e incorporalos. una vez ya incorporados dime cuales son y para que sirven
L2. Research: https://github.com/giggsey/libphonenumber-for-php-lite and https://giggsey.github.io/libphonenumber-for-php/docs/PhoneNumberUtil.html. Lite avoids unused geolocation/carrier modules. Validity means numbering pattern, not active account or WhatsApp membership. CSV rejected as undocumented reporting; dompdf deferred to actual institutional PDF workflow. Password hashing remains PHP native; no custom PIN cryptography or schema changes here.
