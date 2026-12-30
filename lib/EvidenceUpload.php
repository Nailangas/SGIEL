<?php
declare(strict_types=1);

final class EvidenceUpload
{
    public const MAX_IMAGE_DIMENSION = 12000;
    public const MAX_IMAGE_PIXELS = 64000000;
    public const MAX_ATTACHMENTS_PER_OWNER = 15;

    public static function validate(string $filename, string $bytes): string
    {
        $size=strlen($bytes);
        $mime=(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $extensions=['application/pdf'=>['pdf'],'image/jpeg'=>['jpg','jpeg'],'image/png'=>['png']];
        $ext=strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ($size < 1 || $size > 5242880 || strlen($filename)>255 || !preg_match('/\A[\pL\pN _.-]+\z/u', $filename) || str_contains($filename, '..') || !isset($extensions[$mime]) || !in_array($ext,$extensions[$mime],true)) throw new InvalidArgumentException('Archivo inválido.');
        if ($mime === 'application/pdf') {
            if (!preg_match('/\A%PDF-[0-9]\.[0-9]/', $bytes)) throw new InvalidArgumentException('Archivo inválido.');
            return $mime;
        }
        $signature=$mime === 'image/png' ? "\x89PNG\r\n\x1a\n" : "\xff\xd8\xff";
        $image=str_starts_with($bytes,$signature) ? @getimagesizefromstring($bytes) : false;
        if ($image === false || $image[0] < 1 || $image[1] < 1) throw new InvalidArgumentException('Archivo inválido.');
        if ($image[0] > self::MAX_IMAGE_DIMENSION || $image[1] > self::MAX_IMAGE_DIMENSION || $image[0] > intdiv(self::MAX_IMAGE_PIXELS,$image[1])) {
            throw new InvalidArgumentException('La imagen supera el límite de 12000 píxeles por lado o 64000000 píxeles.');
        }
        return $mime;
    }
}
