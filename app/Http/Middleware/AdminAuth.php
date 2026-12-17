<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! AuthService::current()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'code' => 'unauthenticated',
                    'message' => 'Tidak terautentikasi. Silakan login sebagai pengelola data.',
                ], 401);
            }

            $callback = '/'.ltrim($request->path(), '/');

            return redirect('/admin/login?callbackUrl='.urlencode($callback));
        }

        return $next($request);
    }
}
