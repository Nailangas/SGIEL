<?php
declare(strict_types=1);

use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfService
{
    public static function renderHtml(string $html, string $filename = 'documento.pdf', string $orientation = 'portrait', bool $attachment = true, bool $pageNumbers = false): void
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
            $canvas->page_text(250, $canvas->get_height() - 25, 'Página {PAGE_NUM} de {PAGE_COUNT}', $font, 9);
        }

        $output = $dompdf->output();

        while (ob_get_level() > 0) {
            ob_end_clean();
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

    public static function render(string $html, string $filename = 'documento.pdf', bool $download = true, bool $pageNumbers = false): void
    {
        self::renderHtml($html, $filename, 'portrait', $download, $pageNumbers);
    }
}
