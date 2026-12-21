<?php

namespace App\Traits\Common;

trait SanitizesCsvTrait
{
    /**
     * Neutralize potential CSV formula injection payloads (=, +, -, @, tab, CR).
     */
    protected function sanitizeCsvValue(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        $firstChar = $trimmed[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $trimmed;
        }

        return $trimmed;
    }
}
