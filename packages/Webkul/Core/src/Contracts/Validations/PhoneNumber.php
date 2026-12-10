<?php

namespace Webkul\Core\Contracts\Validations;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class PhoneNumber implements ValidationRule
{
    /**
     * Run the validation rule.
     * Enforces strictly 10-digit mobile number format without country code.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $clean = preg_replace('/[\s\-()]/', '', (string) $value);

        if (! preg_match('/^[6-9]\d{9}$/', $clean)) {
            $label = str_contains($attribute, 'contact_numbers') || str_contains($attribute, 'phone') ? 'Contact Number' : $attribute;

            $fail(trans('admin::app.validations.message.phone-number', ['attribute' => $label]));
        }
    }
}
