<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** An IP address only, so a company cannot point the server at a service by name. */
class RouterAddress implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $ip = filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_RES_RANGE);
        if ($ip === false) {
            $fail('সঠিক IP ঠিকানা দিন।');
        }
    }
}
