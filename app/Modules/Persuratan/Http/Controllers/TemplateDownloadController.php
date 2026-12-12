<?php

namespace App\Modules\Persuratan\Http\Controllers;

use App\Modules\Persuratan\Actions\Templates\DownloadTemplate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * GET /persuratan/template/{template}/unduh: versi aktif sebuah template.
 * GET /persuratan/template/versi/{version}/unduh: versi tertentu (operator).
 */
final class TemplateDownloadController
{
    public function current(Request $request, string $template, DownloadTemplate $download): StreamedResponse
    {
        return $download->current($request->user(), $template);
    }

    public function version(Request $request, string $version, DownloadTemplate $download): StreamedResponse
    {
        return $download->version($request->user(), $version);
    }
}
