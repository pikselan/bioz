<?php

declare(strict_types=1);

namespace Bioz\Core;

/**
 * Small rule based validator. Rules are arrays, e.g.
 * ['required', 'email', ['max', 190]]. Fields that are empty and not required
 * skip the remaining rules.
 */
final class Validator
{
    /** @var array */
    private $errors = [];
    /** @var array */
    private $valid = [];

    public static function make(array $data, array $rules, array $labels = []): self
    {
        $validator = new self();
        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            if (is_string($value)) {
                $value = in_array('raw', $fieldRules, true) ? $value : trim($value);
            }
            $empty = $value === null || $value === '' || $value === [];
            if ($empty) {
                if (in_array('required', $fieldRules, true)) {
                    $validator->errors[$field][] = $label . ' wajib diisi.';
                } else {
                    $validator->valid[$field] = null;
                }
                continue;
            }
            foreach ($fieldRules as $rule) {
                $name = is_array($rule) ? $rule[0] : $rule;
                $message = self::check($name, is_array($rule) ? array_slice($rule, 1) : [], $value, $field, $data, $label);
                if ($message !== null) {
                    $validator->errors[$field][] = $message;
                    break;
                }
            }
            if (!isset($validator->errors[$field])) {
                $validator->valid[$field] = $value;
            }
        }
        return $validator;
    }

    private static function check(string $rule, array $args, $value, string $field, array $data, string $label): ?string
    {
        if (!is_scalar($value) && $rule !== 'array') {
            return $label . ' tidak valid.';
        }
        switch ($rule) {
            case 'required':
            case 'raw':
                return null;
            case 'string':
                return is_string($value) ? null : $label . ' harus berupa teks.';
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) ? null : $label . ' harus berupa alamat email yang valid.';
            case 'integer':
                return preg_match('/^-?\d+$/', (string) $value) ? null : $label . ' harus berupa angka bulat.';
            case 'numeric':
                return is_numeric($value) ? null : $label . ' harus berupa angka.';
            case 'boolean':
                return in_array($value, [true, false, 0, 1, '0', '1', 'on', 'off'], true) ? null : $label . ' harus bernilai ya/tidak.';
            case 'min':
                return mb_strlen((string) $value) >= $args[0] ? null : $label . ' minimal ' . $args[0] . ' karakter.';
            case 'max':
                return mb_strlen((string) $value) <= $args[0] ? null : $label . ' maksimal ' . $args[0] . ' karakter.';
            case 'between':
                return is_numeric($value) && $value >= $args[0] && $value <= $args[1]
                    ? null : $label . ' harus antara ' . $args[0] . ' dan ' . $args[1] . '.';
            case 'in':
                return in_array((string) $value, array_map('strval', $args[0]), true) ? null : $label . ' tidak termasuk pilihan yang tersedia.';
            case 'regex':
                return preg_match($args[0], (string) $value) ? null : ($args[1] ?? $label . ' memiliki format yang tidak valid.');
            case 'confirmed':
                return ($data[$field . '_confirmation'] ?? null) === $value ? null : 'Konfirmasi ' . strtolower($label) . ' tidak cocok.';
            case 'color':
                return preg_match('/^#[0-9a-fA-F]{6}$/', (string) $value) ? null : $label . ' harus berupa warna hex, contoh #7c3aed.';
        }
        throw new \InvalidArgumentException('Unknown validation rule ' . $rule);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        if ($this->fails()) {
            throw new ValidationException($this->errors);
        }
        return $this->valid;
    }
}
