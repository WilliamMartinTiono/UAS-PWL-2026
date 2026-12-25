<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    /** Folders with financial documents, and the module that may open them. */
    private const RESTRICTED = ['purchases' => 'purchases', 'accounting' => 'accounting'];

    /**
     * Serve an uploaded file to signed-in users only. Receipts and payment proofs also need access to their module.
     */
    public function __invoke(Request $request, string $folder, string $file): StreamedResponse
    {
        $module = self::RESTRICTED[$folder] ?? null;
        abort_if($module && ! $request->user()->canAccess($module), 403);

        $path = "uploads/{$folder}/{$file}";
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['X-Content-Type-Options' => 'nosniff']);
    }
}
