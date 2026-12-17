<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Port security headers & CSP report-only dari next.config.ts (Phase 45).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // pdf-proxy harus tetap bisa di-embed di iframe pada halaman koleksi dokumen.
        if (! $request->is('api/v1/pdf-proxy')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        }

        $response->headers->set(
            'Content-Security-Policy-Report-Only',
            "default-src 'self'; ".
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'; ".
            "style-src 'self' 'unsafe-inline'; ".
            "img-src 'self' data: https:; ".
            "font-src 'self' data:; ".
            "connect-src 'self' https:; ".
            "frame-src 'self' https:; ".
            "object-src 'none'; base-uri 'self'; ".
            'report-uri /api/csp-report'
        );

        return $response;
    }
}
