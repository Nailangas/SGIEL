# PDF-01 receipt — urgent1.3 scoped evidence

## Scope and result

T29 / S59 verifies the existing implementation; no production behavior was changed. CU16/17 and BM-012 remain **Parcial**. Actual PDF generation, page dimensions and extracted receipt content passed; visual acceptance remains unproven.

The existing `LiquidationController::receipt` selects PDF with `pdf=1`, names the attachment `recibo_liquidacion_%06d.pdf`, and calls the existing `renderPdf` helper with portrait orientation. The helper renders the existing receipt template and delegates to `PdfService::renderHtml`. The service uses installed Dompdf, A4, disabled remote resources and private/no-store response headers. Neither helper nor service was edited. Existing HTML already exposes the download link and `@page A4 portrait`.

## Safety and method

The new runner requires only the public model, service, template and installed Composer autoloader. It creates synthetic SQLite in memory, calls the public emit/receipt APIs and renders via the actual PdfService in a child PHP process (the service exits after output). It never loads bootstrap, Database or project DB configuration. PDF bytes live only in memory and a fresh system temporary directory removed in finally. The fixture uses invented identities and numbers. No real DB, seeder, migration execution, installation or private input was used.

The existing model/HTML contract and HTTP runner were inspected before execution. The HTTP runner copies an explicit public manifest into a fresh temporary directory, uses synthetic SQLite and its own loopback process, and removes it. The existing annual-report PDF runner was inspected as well: synthetic SQLite, own loopback fixture and installed dependencies only. Its 44 checks are shared-service preservation, not receipt HTTP authorization proof.

## Observed commands

All commands below exited0 with empty command stderr unless noted:

- `php tests/pdf01-receipt.php`: final stdout10 PASS, `CHECKS: 10`, `FAILURES: 0`. Public membership [1,2], Cerrada2h + Regularizada1.5h =3.5h, frozen12.50/hour and43.75 total; Inconclusa rejects with exact existing message and unchanged rows/audit/counters. Original and mutated PDFs are complete `%PDF-...%%EOF`, all actual MediaBoxes595.280 x841.890 points (A4 portrait). Extracted content contains letterhead, locality, nonfiscal note, dates, times, states, daily/total hours, frozen rate/money and signatures, excludes unfinished rows and download controls. Changing current rate, source hours and source state does not change extracted PDF content. Owned temporary directory removed.
- `php tests/liquidation-receipt-contract.php`: stdout26 PASS, `CHECKS: 26`, `FAILURES: 0`.
- `php tests/liquidation-receipt-contract.php --public-http`: stdout7 PASS, `CHECKS: 7`, `FAILURES: 0`; owned process/socket/temp cleanup passed. Covers existing HTML/global503/CSRF contracts, not receipt binary HTTP headers.
- `php tests/annual-report-pdf.php`: stdout44 PASS, `CHECKS: 44`, `FAILURES: 0`; includes shared service binary/HTTP/cache/disposition preservation.

Initial new-runner execution exited1:8 PASS,2 FAIL, `CHECKS: 10`, `FAILURES: 2`, stderr empty. It incorrectly required exactly one page. Diagnostic command `php tests/pdf01-receipt.php --render-fixture original | php -r '$pdf=stream_get_contents(STDIN); preg_match_all("~/MediaBox\\s*\\[[^]]+\\]~",$pdf,$m); echo json_encode($m[0]),PHP_EOL;'` exited0 and returned two identical A4 MediaBoxes. One grouped harness correction now checks every page; no requirement specified a one-page receipt, so no production fix was justified. Budget1/1 correction used; no further corrections authorized.

TDD exception: acceptance-only of already implemented behavior, not an invented product RED/GREEN. The observed failing page-count assertion was a harness assumption, not a demonstrated production defect.

## Missing proof and risks

The small two-row synthetic receipt spans **two pages**. Actual dimensions are verified, but extracted text cannot establish absence of clipping, overlap, blank areas or acceptable signature placement. No screenshot or visual approval is claimed. Tool probe found PHP and pdftotext; pdftoppm, mutool and magick were not on PATH. No installation or external rendering service was attempted. This unit remains partial pending visual/layout evidence with an available authorized rasterizer/browser.

The receipt-specific binary branch was inspected but not exercised over HTTP in this unit; the actual service/template were exercised directly, and the existing HTTP runner exercises HTML only. Full authenticated index/login, role enforcement for this endpoint, browser download acceptance and integrated CU closure remain outside this proof. Financial/day snapshots are proven; personal identity fields remain live joins by existing design (not an immutable identity snapshot claim). Shared production code was read and executed but not changed; other PdfService consumers retain cross-consumer risk, with the existing44-check synthetic suite passing.
