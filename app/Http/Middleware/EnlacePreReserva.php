<?php

namespace App\Http\Middleware;

use App\Models\Reservacion;
use App\Services\Contenido\GestionPreReservas;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\URL;

class EnlacePreReserva
{
    public function handle(Request $request, Closure $next)
    {
        // La integridad se comprueba ANTES de consultar el folio, incluso si el enlace ya venció.
        if (!URL::hasCorrectSignature($request)) {
            throw new InvalidSignatureException;
        }

        $solicitud = Reservacion::with('estado')->findOrFail($request->route('reservacion'));
        app(GestionPreReservas::class)->vencerSiCorresponde($solicitud);
        $solicitud->refresh()->load('estado');
        if ($solicitud->estado?->nombre_estado === 'Cancelada') {
            // Un enlace antiguo auténtico solo puede mostrar el aviso genérico, nunca datos personales.
            return response()->view('errors.pre-reserva-cancelada', [
                'vencida' => $solicitud->cancelacion_tipo === 'vencimiento',
                'porAdministrador' => $solicitud->cancelacion_tipo === 'administrador',
            ], 410)
                ->withHeaders(['Cache-Control' => 'private, no-store, max-age=0', 'Pragma' => 'no-cache',
                    'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow']);
        }
        if (!URL::signatureHasNotExpired($request)) {
            throw new InvalidSignatureException;
        }

        return $next($request);
    }
}
