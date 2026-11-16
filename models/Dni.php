<?php
declare(strict_types=1);

final class Dni
{
    public static function valid(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[0-9]{8}$/D', $value) === 1;
    }

    public static function validate(mixed $value): string
    {
        if (!self::valid($value)) throw new InvalidArgumentException('El DNI debe contener exactamente 8 dígitos.');
        return $value;
    }
}
