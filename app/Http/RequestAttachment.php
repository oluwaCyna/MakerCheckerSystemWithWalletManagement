<?php

namespace App\Http;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RequestAttachment
{
    public static function rules(): array
    {
        return ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,gif,webp', 'max:5120'];
    }

    public static function save(?UploadedFile $file, Closure $persist): mixed
    {
        $path = null;
        if ($file) {
            $path = $file->store('request-attachments', 'local');
            if ($path === false) {
                throw ValidationException::withMessages([
                    'attachment' => 'The attachment could not be saved. Please try again.',
                ]);
            }
        }

        try {
            return $persist($path);
        } catch (Throwable $exception) {
            if ($path && ! Storage::disk('local')->delete($path)) {
                report(new RuntimeException("Failed to remove an attachment after request creation failed: $path"));
            }

            throw $exception;
        }
    }
}
