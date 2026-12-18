<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class BmcProofStorage
{
    private const DIRECTORY = 'bmc_module';
    private const UPLOAD_PATTERN = '#\A' . self::DIRECTORY . '/[A-Za-z0-9]{40}\.(?:jpe?g|png|pdf)\z#';
    private const LEGACY_PAYMENT_DIRECTORY = 'bmc_payment_proofs';
    private const LEGACY_REFUND_DIRECTORY = 'bmc_refund_proofs';

    public static function store(UploadedFile $file)
    {
        $path = $file->hashName(self::DIRECTORY);
        abort_unless(preg_match(self::UPLOAD_PATTERN, $path), 422);
        $file->move(public_path(self::DIRECTORY), basename($path));

        return $path;
    }

    public static function paymentResponse($path)
    {
        return self::proofResponse($path, self::LEGACY_PAYMENT_DIRECTORY);
    }

    public static function refundResponse($path)
    {
        return self::proofResponse($path, self::LEGACY_REFUND_DIRECTORY);
    }

    private static function proofResponse($path, $legacyDirectory)
    {
        if (self::isLegacyPath($path, $legacyDirectory)) {
            $disk = Storage::disk('local');
            abort_unless($disk->exists($path), 404);
            return $disk->response($path);
        }

        abort_unless(is_string($path) && preg_match(self::UPLOAD_PATTERN, $path), 404);
        abort_unless(is_file(public_path($path)), 404);

        return new BinaryFileResponse(public_path($path), 200, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], false, 'inline');
    }

    public static function delete($path)
    {
        if (is_string($path) && preg_match(self::UPLOAD_PATTERN, $path)) {
            File::delete(public_path($path));
        } elseif (self::isLegacyPath($path, self::LEGACY_PAYMENT_DIRECTORY)) {
            // A replacement payment may still reference a proof on the old local disk.
            Storage::disk('local')->delete($path);
        }
    }

    private static function isLegacyPath($path, $directory)
    {
        return is_string($path) && preg_match('#\A' . $directory . '/[A-Za-z0-9_-][A-Za-z0-9._-]*\z#', $path);
    }
}
