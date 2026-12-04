<?php

namespace App\Nafasi;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A plain decimal latitude or longitude. Used instead of the "numeric" rule,
 * which accepts exponent notation that no real coordinate needs.
 */
class Coordinate implements ValidationRule
{
    private function __construct(private int $limit) {}

    public static function latitude(): self
    {
        return new self(90);
    }

    public static function longitude(): self
    {
        return new self(180);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $plain = (is_string($value) || is_int($value) || is_float($value))
            && preg_match('/^-?\d{1,3}(\.\d{1,20})?$/D', (string) $value);

        if (! $plain || abs((float) $value) > $this->limit) {
            $fail("The {$attribute} must be a decimal number between -{$this->limit} and {$this->limit}.");
        }
    }
}
