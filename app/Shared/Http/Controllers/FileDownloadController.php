<?php

namespace App\Shared\Http\Controllers;

use App\Shared\Actions\Files\ServeStoredFile;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * GET /berkas/{id}: unduh berkas setelah hak akses diperiksa.
 */
final class FileDownloadController
{
    public function __invoke(Request $request, string $file, ServeStoredFile $serve): StreamedResponse
    {
        return $serve($request->user(), $file);
    }
}
