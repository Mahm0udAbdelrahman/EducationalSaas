<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * An Egyptian mobile number in local format: 010, 011, 012 or 015 followed by 8 digits.
 */
class EgyptianPhone implements ValidationRule
{
    private const string PATTERN = '/^01[0125]\d{8}$/';

    /**
     * Clean a number typed by hand or read from a spreadsheet: Arabic digits, spaces, dashes,
     * an international prefix, or the leading zero that Excel drops from numeric cells.
     */
    public static function normalize(mixed $value): string
    {
        $digits = preg_replace('/\D/', '', strtr((string) $value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]));

        return match (true) {
            str_starts_with($digits, '0020') => substr($digits, 3),
            str_starts_with($digits, '20') && strlen($digits) === 12 => '0'.substr($digits, 2),
            str_starts_with($digits, '1') && strlen($digits) === 10 => '0'.$digits,
            default => $digits,
        };
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(self::PATTERN, $value)) {
            $fail('The :attribute must be a valid Egyptian mobile number.')->translate();
        }
    }
}
