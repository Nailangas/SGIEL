<?php
declare(strict_types=1);

/** Birth-date rule only; never changes enrollment, clinical dates or global timezone. */
final class InfantBirthDate
{
    public static function today(): string
    {
        return (new DateTimeImmutable('today', new DateTimeZone('America/Argentina/Buenos_Aires')))->format('Y-m-d');
    }

    public static function validate(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)
            || !checkdate((int)substr($value, 5, 2), (int)substr($value, 8, 2), (int)substr($value, 0, 4))) {
            throw new InvalidArgumentException('Fecha de nacimiento inválida.');
        }
        if ($value > self::today()) throw new InvalidArgumentException('La fecha de nacimiento no puede ser futura.');
        return $value;
    }
}
