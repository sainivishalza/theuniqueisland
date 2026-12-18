<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A 360 degree photo is a flat picture exactly twice as wide as it is tall. Anything else shows up stretched inside the viewer. */
class EquirectangularImage implements ValidationRule
{
    public const MIN_WIDTH = 2000;

    public const MAX_BYTES = 12 * 1024 * 1024;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $path = is_object($value) && method_exists($value, 'getRealPath') ? $value->getRealPath() : null;
        $size = $path ? @getimagesize($path) : false;

        if (! $size) {
            $fail('The :attribute must be a JPG, PNG or WebP picture.');

            return;
        }

        [$width, $height] = $size;

        if ($width < self::MIN_WIDTH) {
            $fail("The :attribute is only {$width} pixels wide. A 360 photo needs at least ".self::MIN_WIDTH.' (a phone panorama or 360 camera photo is usually 6000 or more).');
        } elseif ($height === 0 || abs($width / $height - 2.0) > 0.06) {
            $fail("The :attribute is {$width} x {$height}. A 360 photo must be twice as wide as it is tall (for example 6000 x 3000). Use the 360 or sphere mode of your camera, not a normal wide panorama.");
        }
    }
}
