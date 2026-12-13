<?php

/** Pure technical rules supplied by the caller; they do not establish legal formats. */
final class DocumentIdentityPolicy
{
    private array $rules = [];

    public function __construct(array $rules)
    {
        if (!$rules || !array_is_list($rules)) {
            throw new InvalidArgumentException('Invalid document rules.');
        }
        foreach ($rules as $rule) {
            if (!is_array($rule) || count($rule) !== 6 ||
                array_diff(['issuer', 'type', 'minlength', 'maxlength', 'charset', 'case'], array_keys($rule)) ||
                !is_string($rule['issuer']) || $rule['issuer'] === '' || strlen($rule['issuer']) > 255 ||
                !is_string($rule['type']) || $rule['type'] === '' || strlen($rule['type']) > 255 ||
                !preg_match('/\A[\x20-\x7e]+\z/D', $rule['issuer']) || !preg_match('/\A[\x20-\x7e]+\z/D', $rule['type']) ||
                !is_int($rule['minlength']) || !is_int($rule['maxlength']) ||
                $rule['minlength'] < 1 || $rule['maxlength'] > 255 || $rule['minlength'] > $rule['maxlength'] ||
                !in_array($rule['charset'], ['digits', 'ascii_alphanumeric'], true) ||
                !in_array($rule['case'], ['preserve', 'upper'], true)) {
                throw new InvalidArgumentException('Invalid document rules.');
            }
            $key = json_encode([$rule['issuer'], $rule['type']]);
            if (isset($this->rules[$key])) {
                throw new InvalidArgumentException('Invalid document rules.');
            }
            $this->rules[$key] = $rule;
        }
    }

    public function identity($issuer, $type, $number): array
    {
        if (!is_string($issuer) || !is_string($type) ||
            !isset($this->rules[json_encode([$issuer, $type])])) {
            throw new InvalidArgumentException('Unknown document rule.');
        }
        $rule = $this->rules[json_encode([$issuer, $type])];
        $pattern = $rule['charset'] === 'digits' ? '/\A[0-9]+\z/D' : '/\A[A-Za-z0-9]+\z/D';
        if (!is_string($number) || strlen($number) < $rule['minlength'] ||
            strlen($number) > $rule['maxlength'] || !preg_match($pattern, $number)) {
            throw new InvalidArgumentException('Invalid document number.');
        }
        if ($rule['case'] === 'upper') {
            $number = strtoupper($number);
        }
        return ['issuer' => $issuer, 'type' => $type, 'number' => $number,
            'key' => json_encode([$issuer, $type, $number])];
    }
}
