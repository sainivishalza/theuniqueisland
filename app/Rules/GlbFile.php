<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A binary glTF 3D model: a .glb file whose first four bytes say "glTF", at most 25 MB. Checked by content, not by the name the browser reports. */
class GlbFile implements ValidationRule
{
    public const MAX_BYTES = 25 * 1024 * 1024;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $path = is_object($value) && method_exists($value, 'getRealPath') ? $value->getRealPath() : null;
        $name = is_object($value) && method_exists($value, 'getClientOriginalName') ? $value->getClientOriginalName() : '';

        if (! $path || strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'glb') {
            $fail('The :attribute must be a .glb file.');

            return;
        }

        if (filesize($path) > self::MAX_BYTES) {
            $fail('The :attribute is bigger than 25 MB. Compress it first (see the 3D guide for hosts).');

            return;
        }

        $handle = fopen($path, 'rb');
        $magic = $handle ? fread($handle, 4) : '';
        $handle && fclose($handle);

        if ($magic !== 'glTF') {
            $fail('The :attribute is not a valid .glb 3D model.');
        }
    }
}
