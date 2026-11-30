<?php

namespace App\Services\Contenido;

use App\Models\EstadoReservacion;
use App\Models\Programacion;
use App\Models\Reservacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionPreReservas
{
    public function cancelar(Reservacion $solicitud, int $usuario, string $motivo): void
    {
        $this->bloqueada($solicitud, function (Reservacion $actual) use ($usuario, $motivo) {
            if ($actual->estado?->nombre_estado === 'Cancelada') {
                return; // Reenviar el formulario no reemplaza quién la canceló ni su motivo.
            }
            if (!$actual->puede_cancelar) {
                throw ValidationException::withMessages(['cancelacion' => 'Solo se puede cancelar una pre-reserva sin confirmar y sin pagos pendientes o confirmados.']);
            }
            $this->cerrar($actual, 'administrador', $usuario, $motivo);
        });
    }

    public function vencerSiCorresponde(Reservacion $solicitud): bool
    {
        if (!$solicitud->vence_at || $solicitud->vence_at->isFuture()) {
            return false;
        }

        return $this->bloqueada($solicitud, function (Reservacion $actual) {
            if (!$actual->plazo_agotado) {
                return false;
            }
            $this->cerrar($actual, 'vencimiento', null, 'Venció el plazo de la pre-reserva sin confirmación ni pagos registrados.');

            return true;
        });
    }

    public function vencerPendientes(): int
    {
        $cantidad = 0;
        Reservacion::whereHas('estado', fn ($q) => $q->where('nombre_estado', 'Pre-reserva'))
            ->whereNull('fecha_confirmacion')->whereNotNull('vence_at')->where('vence_at', '<=', now())
            ->whereDoesntHave('pagosVigentes')
            ->chunkById(100, function ($solicitudes) use (&$cantidad) {
                foreach ($solicitudes as $solicitud) {
                    $cantidad += (int) $this->vencerSiCorresponde($solicitud);
                }
            });

        return $cantidad;
    }

    private function bloqueada(Reservacion $solicitud, callable $accion): mixed
    {
        return DB::transaction(function () use ($solicitud, $accion) {
            // Mismo orden de bloqueo que al confirmar: programación y después reservación.
            Programacion::whereKey($solicitud->programacion_id)->lockForUpdate()->firstOrFail();
            $actual = Reservacion::with('estado')->whereKey($solicitud->id)->lockForUpdate()->firstOrFail();

            return $accion($actual);
        }, 3);
    }

    private function cerrar(Reservacion $solicitud, string $tipo, ?int $usuario, string $motivo): void
    {
        $estado = EstadoReservacion::firstOrCreate(['nombre_estado' => 'Cancelada']);
        $solicitud->forceFill([
            'estado_reservacion_id' => $estado->id, 'cancelada_at' => now(),
            'cancelada_por' => $usuario, 'cancelacion_tipo' => $tipo, 'motivo_cancelacion' => $motivo,
        ])->save();
    }
}
