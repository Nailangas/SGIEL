<?php
declare(strict_types=1);

use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfService
{
    public static function outputHtmlToString(string $html, string $orientation = 'portrait', bool $pageNumbers = false): string
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Helvetica');
        $options->set('chroot', dirname(__DIR__));

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        if ($pageNumbers) {
            $canvas = $dompdf->getCanvas();
            $font = $dompdf->getFontMetrics()->getFont('Helvetica');
            $canvas->page_text($canvas->get_width() - 125, $canvas->get_height() - 26, 'Página {PAGE_NUM} de {PAGE_COUNT}', $font, 8.5, [0.2, 0.25, 0.33]);
        }

        return $dompdf->output();
    }

    public static function renderHtml(string $html, string $filename = 'documento.pdf', string $orientation = 'portrait', bool $attachment = true, bool $pageNumbers = false): void
    {
        $output = self::outputHtmlToString($html, $orientation, $pageNumbers);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!$attachment) {
            header('X-Frame-Options: SAMEORIGIN');
            header("Content-Security-Policy: default-src 'self'; frame-ancestors 'self'; object-src 'self'");
        }
        header('Content-Type: application/pdf');
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
        $disposition = $attachment ? 'attachment' : 'inline';
        header(sprintf('Content-Disposition: %s; filename="%s"', $disposition, addslashes($filename)));
        header('Content-Length: ' . strlen($output));

        echo $output;
        exit;
    }

    public static function buildInstitutionalHtml(array $doc): string
    {
        $year = (int)($doc['year'] ?? date('Y'));
        $approvedAt = (string)($doc['approved_at'] ?? '');
        $title = (string)($doc['title'] ?? "MEMORIA ANUAL INSTITUCIONAL — EJERCICIO {$year}");
        $subtitle = trim((string)($doc['subtitle'] ?? ''));
        $body = (string)($doc['body'] ?? '');
        $historical = (bool)($doc['historical'] ?? false);
        $traceCode = (string)($doc['trace_code'] ?? ('AUD-MEM-' . $year . '-' . strtoupper(substr(hash('sha256', $year . '|' . $approvedAt), 0, 8))));
        $emittedAt = date('d/m/Y H:i:s');

        $esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

        return "<!doctype html><html lang='es'><head><meta charset='utf-8'><title>" . $esc($title) . " — SGIEL</title><style>" .
            "@page { size: A4 portrait; margin: 3.1cm 1.5cm 2.3cm 1.5cm; }" .
            "body { font-family: Helvetica, Arial, sans-serif; font-size: 11pt; line-height: 1.55; color: #1e293b; margin: 0; padding: 0; }" .
            ".pdf-header { position: fixed; top: -2.4cm; left: 0; right: 0; border-bottom: 2px solid #1e4d2b; padding-bottom: 8px; }" .
            ".pdf-header-table { width: 100%; border-collapse: collapse; }" .
            ".pdf-header-table td { vertical-align: top; border: none; padding: 0; }" .
            ".brand-title { color: #1e4d2b; font-size: 12.5pt; font-weight: bold; margin: 0 0 2px 0; }" .
            ".brand-sub { color: #475569; font-size: 7.5pt; margin: 0; line-height: 1.3; }" .
            ".doc-badge { text-align: right; font-size: 7.5pt; color: #4a235a; font-weight: bold; line-height: 1.35; }" .
            ".pdf-footer { position: fixed; bottom: -1.65cm; left: 0; right: 0; border-top: 1px solid #cbd5e1; padding-top: 6px; font-size: 7.2pt; color: #475569; }" .
            "h1.doc-title { color: #1e4d2b; font-size: 13.5pt; text-align: center; border-bottom: 1.5px solid #4a235a; padding-bottom: 8px; margin: 0 0 8px 0; }" .
            ".meta { font-size: 9pt; color: #475569; text-align: center; margin-bottom: 8px; }" .
            ".seal-box { border: 1px solid #166534; background: #f0fdf4; color: #14532d; font-size: 8.5pt; font-weight: bold; text-align: center; padding: 5px 10px; margin: 0 auto 16px auto; border-radius: 4px; }" .
            ".content { white-space: pre-wrap; margin-bottom: 30px; }" .
            ".signatures { margin-top: 40px; text-align: right; border-top: 1px solid #333; width: 240px; float: right; padding-top: 6px; font-size: 9pt; }" .
            "</style></head><body>" .
            "<div class='pdf-header'><table class='pdf-header-table'><tr><td>" .
                "<div class='brand-title'>FUNDACI&Oacute;N &ldquo;ESPERANZA DE LUZ&rdquo;</div>" .
                "<div class='brand-sub'>Actividades Educativas, Comunitarias y Formativas &bull; Barrio A-4, Posadas, Misiones</div>" .
                "<div class='brand-sub'>Personer&iacute;a Jur&iacute;dica A-3288 &bull; Convenio Entidad Binacional Yacyret&aacute; (EBY)</div>" .
            "</td><td class='doc-badge'>" .
                "DOCUMENTO OFICIAL S.G.I.E.L.<br>" .
                "Emisi&oacute;n: " . $esc($emittedAt) . "<br>" .
                "Trazabilidad: " . $esc($traceCode) .
            "</td></tr></table></div>" .
            "<div class='pdf-footer'>" .
                "Documento resguardado bajo estricta confidencialidad institucional — <strong>Ley Nacional N&deg; 25.326 de Protecci&oacute;n de Datos Personales</strong>.<br>" .
                "Fundaci&oacute;n &ldquo;Esperanza de Luz&rdquo; &bull; C&oacute;digo de Auditor&iacute;a: " . $esc($traceCode) .
            "</div>" .
            "<h1 class='doc-title'>" . $esc($title) . "</h1>" .
            ($subtitle !== '' ? "<div class='meta'>" . $esc($subtitle) . "</div>" : '') .
            ($historical ? "<div class='meta'>COPIA OFICIAL ANTERIOR</div>" : '') .
            "<div class='seal-box'>SELLO DE REVISI&Oacute;N HUMANA OFICIAL &bull; Aprobaci&oacute;n con supervisi&oacute;n humana: " . $esc($approvedAt) . "</div>" .
            "<div class='content'>" . $esc($body) . "</div>" .
            "<div class='signatures'><strong>Direcci&oacute;n General</strong><br>Fundaci&oacute;n Esperanza de Luz<br><span style='font-size:7.5pt;color:#475569'>Personer&iacute;a Jur&iacute;dica A-3288</span></div>" .
            "</body></html>";
    }

    public static function renderInstitutionalDocument(array $doc, bool $attachment = true, ?string $filename = null): void
    {
        $year = (int)($doc['year'] ?? date('Y'));
        $resolvedFilename = $filename ?? "memoria_anual_{$year}.pdf";
        self::renderHtml(self::buildInstitutionalHtml($doc), $resolvedFilename, 'portrait', $attachment, true);
    }

    /** Only markup generated by the trusted evidence appendix service may be passed here. */
    public static function renderInstitutionalDocumentWithEvidence(array $doc, string $trustedAppendix, bool $attachment = true, ?string $filename = null): void
    {
        $year = (int)($doc['year'] ?? date('Y'));
        $html = self::buildInstitutionalHtml($doc);
        $html = substr($html, 0, -strlen('</body></html>')) . $trustedAppendix . '</body></html>';
        self::renderHtml($html, $filename ?? "memoria_anual_{$year}.pdf", 'portrait', $attachment, true);
    }

    public static function render(string $html, string $filename = 'documento.pdf', bool $download = true, bool $pageNumbers = false): void
    {
        self::renderHtml($html, $filename, 'portrait', $download, $pageNumbers);
    }
}
