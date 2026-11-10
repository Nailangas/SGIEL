<?php
declare(strict_types=1);

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

final class WhatsAppContact
{
    /** Numbering-plan validation does not prove ownership or WhatsApp membership. */
    public static function url(string $input): ?string
    {
        if (strlen($input) > 100 || !preg_match('/^\+?[0-9 ()-]+$/D', trim($input))) {
            return null;
        }
        $phones = PhoneNumberUtil::getInstance();
        try {
            $number = $phones->parse($input, 'AR');
        } catch (NumberParseException) {
            return null;
        }
        if ($number->hasExtension() || !$phones->isValidNumber($number)) {
            return null;
        }
        return 'https://wa.me/' . ltrim($phones->format($number, PhoneNumberFormat::E164), '+');
    }
}
