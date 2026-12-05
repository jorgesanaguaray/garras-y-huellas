<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class PasswordByteLength implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && strlen($value) > 72) {
            $fail('La contraseña es demasiado larga. Usa una más corta, especialmente si contiene letras acentuadas o caracteres especiales.');
        }
    }
}
