<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UploadService
{
    /** Validation for pictures that may also be a PDF scan. */
    public const DOCUMENT = ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];

    public const IMAGE = ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'];

    /**
     * Store a new upload privately and remove the file it replaces.
     */
    public function store(?UploadedFile $file, string $folder, ?string $previous = null): ?string
    {
        if (! $file) {
            return $previous;
        }

        $path = $file->store("uploads/{$folder}", 'local');
        $this->delete($previous);

        return $path;
    }

    /**
     * URL for a stored upload. The route only serves signed-in users.
     */
    public static function url(string $path): string
    {
        return route('files.show', ['folder' => basename(dirname($path)), 'file' => basename($path)]);
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }
}
