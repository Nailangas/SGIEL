<?php
declare(strict_types=1);

final class EvidenceUpload
{
    public static function validate(string $filename, string $bytes): string
    {
        $size=strlen($bytes);
        $mime=(new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $extensions=['application/pdf'=>['pdf'],'image/jpeg'=>['jpg','jpeg'],'image/png'=>['png']];
        $ext=strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ($size < 1 || $size > 5242880 || strlen($filename)>255 || !preg_match('/\A[\pL\pN _.-]+\z/u', $filename) || str_contains($filename, '..') || !isset($extensions[$mime]) || !in_array($ext,$extensions[$mime],true)) throw new InvalidArgumentException('Archivo inválido.');
        $valid = match ($mime) {
            'application/pdf' => (bool)preg_match('/\A%PDF-[0-9]\.[0-9]/', $bytes),
            'image/png' => str_starts_with($bytes,"\x89PNG\r\n\x1a\n") && @getimagesizefromstring($bytes) !== false,
            'image/jpeg' => str_starts_with($bytes,"\xff\xd8\xff") && @getimagesizefromstring($bytes) !== false,
        };
        if (!$valid) throw new InvalidArgumentException('Archivo inválido.');
        return $mime;
    }
}
