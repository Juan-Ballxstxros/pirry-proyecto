<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un usuario con sesión iniciada pero sin correo verificado solo puede ver la
 * pantalla de verificación (y cerrar sesión). Todo lo demás lo redirige ahí.
 * Se registra en el grupo "web" (bootstrap/app.php).
 */
class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = Auth::user();

        if (! $usuario) {
            return $next($request);
        }

        // Si la migración aún no se ejecutó, la columna no existe: no se bloquea a nadie.
        if (! array_key_exists('correo_verificado_at', $usuario->getAttributes())
            || $usuario->correo_verificado_at !== null) {
            return $next($request);
        }

        if ($request->routeIs('verificacion.*', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Debes verificar tu correo para continuar.',
                'verificar_url' => route('verificacion.aviso'),
            ], 403);
        }

        return redirect()->route('verificacion.aviso');
    }
}
