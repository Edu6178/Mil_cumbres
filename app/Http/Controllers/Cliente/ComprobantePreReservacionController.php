<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Models\Reservacion;
use Barryvdh\DomPDF\Facade\Pdf;

class ComprobantePreReservacionController extends Controller
{
    public function descargar(int $reservacion)
    {
        // La firma del enlace se valida antes de consultar los datos privados de la solicitud.
        $solicitud = Reservacion::with([
            'cliente.persona', 'acompanantes', 'estado',
            'programacion.servicioRegion.servicio', 'programacion.servicioRegion.region',
        ])->findOrFail($reservacion);

        return $this->documento($solicitud);
    }

    public function administracion(Reservacion $reservacion)
    {
        // La ruta administrativa exige sesión y permiso; permite consultar el historial sin un enlace público.
        if (app(\App\Services\Contenido\GestionPreReservas::class)->vencerSiCorresponde($reservacion)) {
            $reservacion->refresh();
        }
        $reservacion->load(['cliente.persona', 'acompanantes', 'estado',
            'programacion.servicioRegion.servicio', 'programacion.servicioRegion.region']);

        return $this->documento($reservacion, true);
    }

    private function documento(Reservacion $solicitud, bool $enLinea = false)
    {

        // El documento usa recursos locales y texto escapado; no ejecuta código ni descarga imágenes externas.
        $documento = Pdf::loadView('pdf.pre-reservacion', [
            'solicitud' => $solicitud,
            'simbolo' => 'data:image/svg+xml;base64,'.base64_encode(file_get_contents(public_path('imagenes/simbolo.svg'))),
        ])->setPaper('a4')->setOptions([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'isFontSubsettingEnabled' => true,
        ]);
        $nombre = 'Pre-reserva-'.$solicitud->folio.'.pdf';

        return ($enLinea ? $documento->stream($nombre) : $documento->download($nombre))->withHeaders([
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
