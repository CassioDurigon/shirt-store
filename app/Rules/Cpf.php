<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Cpf implements ValidationRule
{
    public static function valid(string $v): bool
    {
        if (! preg_match('/^\d{11}$/D', $v) || preg_match('/^(\d)\1{10}$/D', $v)) {
            return false;
        }for ($n = 9; $n < 11; $n++) {
            $s = 0;
            for ($i = 0; $i < $n; $i++) {
                $s += (int) $v[$i] * ($n + 1 - $i);
            }
            $d = ($s * 10) % 11;
            if (($d === 10 ? 0 : $d) !== (int) $v[$n]) {
                return false;
            }
        }

        return true;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::valid($value)) {
            $fail('Informe um CPF válido.');
        }
    }
}
