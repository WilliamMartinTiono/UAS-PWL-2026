<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    /**
     * Serve an uploaded file to signed-in users only.
     */
    public function __invoke(string $folder, string $file): StreamedResponse
    {
        $path = "uploads/{$folder}/{$file}";
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['X-Content-Type-Options' => 'nosniff']);
    }
}
