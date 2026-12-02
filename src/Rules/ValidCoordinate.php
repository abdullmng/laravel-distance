<?php

namespace Abdullmng\Distance\Rules;

use Abdullmng\Distance\DTOs\Coordinate;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidCoordinate implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value instanceof Coordinate) {
            return;
        }

        if (is_string($value)) {
            if (! preg_match('/^(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)$/', trim($value), $matches)) {
                $fail('The :attribute must be a valid geographic coordinate.');

                return;
            }

            $lat = (float) $matches[1];
            $lon = (float) $matches[2];

            if (! $this->isInRange($lat, $lon)) {
                $fail('The :attribute must have a latitude between -90 and 90 and a longitude between -180 and 180.');
            }

            return;
        }

        if (is_array($value)) {
            $lat = $value['latitude'] ?? $value['lat'] ?? null;
            $lon = $value['longitude'] ?? $value['lng'] ?? $value['lon'] ?? null;

            if (! is_numeric($lat) || ! is_numeric($lon)) {
                $fail('The :attribute must be a valid geographic coordinate.');

                return;
            }

            if (! $this->isInRange((float) $lat, (float) $lon)) {
                $fail('The :attribute must have a latitude between -90 and 90 and a longitude between -180 and 180.');
            }

            return;
        }

        $fail('The :attribute must be a valid geographic coordinate.');
    }

    private function isInRange(float $latitude, float $longitude): bool
    {
        return $latitude >= -90.0 && $latitude <= 90.0
            && $longitude >= -180.0 && $longitude <= 180.0;
    }
}
