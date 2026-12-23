<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class EmployeePassSignature {
    public static function profilePath($employee) {
        $path = $employee->signature ?? null;
        if (blank($path)) {
            return null;
        }

        $file = public_path($path);
        return is_file($file) && is_readable($file) && @getimagesize($file) ? $path : null;
    }

    // The browser sends only a new drawing. Resolve saved signatures from the signer.
    public static function forPass($employee, $drawing) {
        return filled($drawing) ? self::saveDrawing($drawing) : self::profilePath($employee);
    }

    public static function saveDrawing($drawing) {
        $prefix = 'data:image/png;base64,';
        $invalid = ['signature' => 'Please draw a valid signature on the pass.'];
        if (!is_string($drawing) || strlen($drawing) > 512000 || strpos($drawing, $prefix) !== 0) {
            throw ValidationException::withMessages($invalid);
        }

        $png = base64_decode(substr($drawing, strlen($prefix)), true);
        $size = $png ? @getimagesizefromstring($png) : false;
        if (!$size || $size[2] !== IMAGETYPE_PNG || $size[0] !== 900 || $size[1] !== 360) {
            throw ValidationException::withMessages($invalid);
        }

        // Re-encode only the pad pixels, never the original uploaded bytes.
        $image = @imagecreatefromstring($png);
        if (!$image || !self::hasSignatureInk($image)) {
            throw ValidationException::withMessages($invalid);
        }

        $path = 'signatures/employee_pass_' . bin2hex(random_bytes(16)) . '.png';
        if (!File::isDirectory(public_path('signatures'))) {
            File::makeDirectory(public_path('signatures'), 0755, true, true);
        }
        imagesavealpha($image, true);
        if (!imagepng($image, public_path($path))) {
            throw ValidationException::withMessages(['signature' => 'Unable to save the signature. Please try again.']);
        }

        return $path;
    }

    private static function hasSignatureInk($image) {
        for ($y = 0; $y < imagesy($image); $y += 2) {
            for ($x = 0; $x < imagesx($image); $x += 2) {
                $pixel = imagecolorsforindex($image, imagecolorat($image, $x, $y));
                if ($pixel['alpha'] < 64 && $pixel['red'] < 128 && $pixel['green'] < 128 && $pixel['blue'] < 128) {
                    return true;
                }
            }
        }
        return false;
    }
}
