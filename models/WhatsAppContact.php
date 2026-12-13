<?php
declare(strict_types=1);

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

final class WhatsAppContact
{
    /** Numbering-plan validation does not prove ownership or WhatsApp membership. */
    public static function url(string $input, string $region = 'AR'): ?string
    {
        $number = self::normalize($input, $region);
        return $number === null ? null : 'https://wa.me/' . substr($number, 1);
    }

    public static function normalize(string $input, string $region = 'AR'): ?string
    {
        if (!in_array($region, PhoneNumberUtil::getInstance()->getSupportedRegions(), true)
            || strlen($input) > 100 || !preg_match('/^\+?[0-9 ()-]+$/D', trim($input))) {
            return null;
        }
        $phones = PhoneNumberUtil::getInstance();
        try {
            $number = $phones->parse($input, $region);
        } catch (NumberParseException) {
            return null;
        }
        if ($number->hasExtension() || !$phones->isValidNumber($number)) {
            return null;
        }
        return $phones->format($number, PhoneNumberFormat::E164);
    }

    public static function example(string $region): string
    {
        $phones = PhoneNumberUtil::getInstance();
        $example = $phones->getExampleNumber($region);
        return $example ? $phones->format($example, PhoneNumberFormat::NATIONAL) : '';
    }
}
