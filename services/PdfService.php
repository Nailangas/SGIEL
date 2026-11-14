<?php
declare(strict_types=1);

use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfService
{
    public static function renderHtml(string $html, string $filename = 'documento.pdf', string $orientation = 'portrait', bool $attachment = true): void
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

        $output = $dompdf->output();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/pdf');
        header('Cache-Control: private, must-revalidate, post-check=0, pre-check=0, max-age=1');
        header('Pragma: public');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
        $disposition = $attachment ? 'attachment' : 'inline';
        header(sprintf('Content-Disposition: %s; filename="%s"', $disposition, addslashes($filename)));
        header('Content-Length: ' . strlen($output));

        echo $output;
        exit;
    }

    public static function render(string $html, string $filename = 'documento.pdf', bool $download = true): void
    {
        self::renderHtml($html, $filename, 'portrait', $download);
    }
}
