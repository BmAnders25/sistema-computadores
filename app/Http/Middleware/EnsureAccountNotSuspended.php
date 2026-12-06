<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();
        $sancion = $usuario?->sancionActiva();

        if (! $sancion) {
            return $next($request);
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $mensaje = $sancion->mensajeParaUsuario();

        if ($request->expectsJson()) {
            return response()->json(['message' => $mensaje], Response::HTTP_FORBIDDEN);
        }

        return redirect()->route('login')->withErrors(['email' => $mensaje]);
    }
}
