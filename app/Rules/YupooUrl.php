<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class YupooUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $url = is_string($value) ? parse_url($value) : false;
        $host = strtolower($url['host'] ?? '');
        if (! $url || ($url['scheme'] ?? '') !== 'https' ||
            ! ($host === 'yupoo.com' || str_ends_with($host, '.yupoo.com')) ||
            isset($url['user']) || isset($url['pass']) || isset($url['port']) ||
            preg_match('/[\s\x00-\x1f\x7f]/', $value)) {
            $fail('Informe um link HTTPS válido do Yupoo para cada item.');
        }
    }
}
