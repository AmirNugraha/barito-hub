<?php

namespace App\Modules\Hub\Http\Middleware;

use App\Modules\Hub\Catalog\VisitSource;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menyimpan ?src=wordpress|qr|web di sesi.
 */
final class CaptureVisitSource
{
    public function __construct(private readonly VisitSource $source) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query->has('src')) {
            $this->source->remember($request->query->getString('src'));
        }

        return $next($request);
    }
}
