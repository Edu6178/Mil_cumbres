@extends('administracion.layout')
@section('titulo', 'Detalle de la venta')
@use('App\Services\Finanzas\Dinero')
@section('contenido')
<a class="adm-enlace adm-volver" href="{{ route('administracion.ventas.indice') }}"><x-icono nombre="atras" /> Volver a solicitudes y ventas</a>
<header class="adm-encabezado adm-revelar"><div><p class="adm-antetitulo">{{ $venta->folio }}</p><h1>{{ $venta->programacion?->servicioRegion?->servicio?->nombre_servicio }}</h1><p>{{ $venta->programacion?->fecha_inicio?->format('d/m/Y · H:i') }} · {{ $venta->programacion?->servicioRegion?->region?->nombre_region }}</p></div><span class="fin-estado {{ $venta->estado?->nombre_estado === 'Confirmada' ? 'fin-estado-confirmado' : '' }}">{{ $venta->estado?->nombre_estado }}</span></header>
<div class="fin-herramientas-solicitud"><a class="adm-boton adm-boton-contorno" href="{{ route('administracion.ventas.pdf', $venta) }}" target="_blank" rel="noopener noreferrer"><x-icono nombre="descargar" /> Revisar PDF de la solicitud</a></div>
<div class="fin-distribucion">
    <div class="fin-columna">
        <section class="adm-panel"><div class="adm-panel-titulo"><div><h2>La solicitud</h2><p>Datos de la persona responsable y su grupo.</p></div><x-icono nombre="personas" /></div><dl class="fin-datos"><div><dt>Cliente</dt><dd>{{ $venta->cliente?->persona?->nombre }} {{ $venta->cliente?->persona?->apellido_paterno }} {{ $venta->cliente?->persona?->apellido_materno }}</dd></div><div><dt>Teléfono</dt><dd>{{ $venta->cliente?->persona?->telefono ?: 'Sin teléfono registrado' }}</dd></div><div><dt>Correo electrónico</dt><dd>{{ $venta->cliente?->persona?->correo ?: 'No proporcionado' }}</dd></div><div><dt>Tamaño del grupo</dt><dd>{{ $venta->numero_personas }} personas · {{ $venta->tipo_grupo ?: 'Grupo sin clasificar' }}</dd></div><div><dt>Propósito</dt><dd>{{ $venta->proposito_visita ?: 'No indicado' }}</dd></div></dl></section>
        <x-administracion.tarifa-reserva :venta="$venta" />
        <x-administracion.grupo-reserva :venta="$venta" />
        <section class="adm-panel">
            <div class="adm-panel-titulo"><div><h2>WhatsApp</h2><p>Seguimiento del aviso al cliente.</p></div><x-icono nombre="informacion" /></div>
            <div class="fin-panel-contenido">
                <span class="fin-estado {{ $venta->whatsapp_estado === 'aceptado' ? 'fin-estado-confirmado' : 'fin-estado-anulado' }}">{{ ['sin_solicitar' => 'No solicitado', 'no_configurado' => 'Conexión pendiente', 'enviando' => 'En proceso', 'aceptado' => 'Envío aceptado', 'fallido' => 'Envío sin completar'][$venta->whatsapp_estado ?? 'sin_solicitar'] ?? 'Por revisar' }}</span>
                <p>{{ ['sin_solicitar' => 'No se solicitó un envío automático.', 'no_configurado' => 'La API todavía no está configurada. La solicitud quedó guardada.', 'enviando' => 'Se inició un intento de envío; su resultado todavía no está confirmado.', 'aceptado' => 'WhatsApp aceptó el envío. Este estado no confirma que el destinatario lo haya recibido.', 'fallido' => 'El envío automático no se completó. La solicitud quedó guardada.'][$venta->whatsapp_estado ?? 'sin_solicitar'] ?? 'Estado no disponible.' }}</p>
                @if($venta->whatsapp_error_codigo)<p class="fin-suave">Código: {{ $venta->whatsapp_error_codigo }}</p>@endif
            </div>
        </section>
        <section class="adm-panel"><div class="adm-panel-titulo"><div><h2>Historial de pagos</h2><p>Solo los cobros confirmados reducen el saldo.</p></div><x-icono nombre="pago" /></div>
        @forelse($venta->pagos->sortByDesc('id') as $pago)<a class="fin-movimiento" href="{{ route('pagos.show', $pago) }}"><span><strong>{{ $pago->metodoPago?->metodo }}</strong><small>Registro #{{ $pago->id }} · {{ $pago->fecha_pago?->format('d/m/Y') ?: 'Sin fecha de cobro' }}</small></span><span><strong>{{ Dinero::mostrar(Dinero::centavos($pago->monto)) }} {{ $pago->moneda }}</strong><span class="fin-estado fin-estado-{{ $pago->estado }}">{{ ucfirst($pago->estado) }}</span></span><x-icono nombre="flecha" /></a>@empty<div class="adm-vacio fin-vacio-corto"><x-icono nombre="pago" /><h3>Sin pagos registrados</h3><p>Después de confirmar la venta podrás registrar enlaces y abonos.</p></div>@endforelse
        </section>
    </div>
    <aside class="fin-columna">
        @if($venta->estado?->nombre_estado === 'Cancelada')
            <section class="adm-panel">
                <div class="adm-panel-titulo"><div><h2>{{ $venta->cancelacion_tipo === 'vencimiento' ? 'Plazo vencido' : 'Pre-reserva cancelada' }}</h2><p>El enlace público está desactivado.</p></div><x-icono nombre="cancelar" /></div>
                <div class="fin-panel-contenido">
                    <p>El cliente verá el aviso y podrá crear otra pre-reservación. El PDF público está desactivado.</p>
                    @if($venta->cancelada_at)<p class="fin-suave">{{ $venta->cancelada_at->copy()->timezone(config('pre-reservas.zona_horaria'))->format('d/m/Y · H:i') }} · Hora CDMX</p>@endif
                    @if($venta->motivo_cancelacion)<div class="fin-motivo-interno"><span>Motivo interno</span><p>{{ $venta->motivo_cancelacion }}</p></div>@endif
                </div>
            </section>
        @elseif($venta->estado?->nombre_estado === 'Pre-reserva' && $venta->vence_at)
            <section class="adm-panel">
                <div class="adm-panel-titulo"><div><h2>Plazo de la pre-reserva</h2><p>Tiempo disponible para dar seguimiento.</p></div><x-icono nombre="calendario" /></div>
                <div class="fin-panel-contenido fin-plazo-solicitud"><span>Vence el</span><strong>{{ $venta->plazo_local }}</strong><small>Hora de Ciudad de México</small><p class="fin-ayuda">Al terminar el plazo se cancela si sigue sin confirmar y sin pagos registrados.</p></div>
            </section>
        @endif
        @if($venta->estado?->nombre_estado === 'Pre-reserva')
        <form class="adm-panel" method="POST" action="{{ route('administracion.ventas.confirmar', $venta) }}" data-formulario-administracion>@csrf<div class="adm-panel-titulo"><div><h2>Confirmar la venta</h2><p>Guarda el precio acordado para este grupo.</p></div></div><div class="fin-formulario"><div class="adm-campo"><label for="monto_total">Importe total pactado</label><input id="monto_total" name="monto_total" inputmode="decimal" pattern="[0-9]{1,10}(\.[0-9]{1,2})?" maxlength="13" value="{{ old('monto_total', $venta->monto_total ?? $venta->tarifa_catalogo['importe']) }}" required placeholder="0.00"><small>Importe del grupo completo. Se propone la tarifa del catálogo; puedes ajustarla al acuerdo con el cliente.</small></div><div class="adm-campo"><label for="moneda">Moneda acordada</label><select id="moneda" name="moneda" required>@foreach($monedas as $moneda)<option @selected(old('moneda', $venta->monto_total !== null ? $venta->moneda : $venta->tarifa_catalogo['moneda']) === $moneda)>{{ $moneda }}</option>@endforeach</select></div><label class="fin-casilla"><input type="checkbox" name="aceptar" value="1" required><span>Revisé los datos y el importe acordado con el cliente.</span></label><p class="fin-ayuda">Confirmar la venta conserva este precio aunque cambie el catálogo. No registra un cobro.</p><button type="submit" class="adm-boton adm-boton-principal"><x-icono nombre="correcto" /><span>Confirmar venta</span></button></div></form>
            @if($venta->puede_cancelar)
                <details class="adm-panel fin-cancelacion" @if($errors->hasAny(['motivo_cancelacion', 'aceptar_cancelacion', 'cancelacion'])) open @endif>
                    <summary class="fin-cancelacion-cabecera">
                        <span class="fin-cancelacion-icono"><x-icono nombre="cancelar" /></span>
                        <span class="fin-cancelacion-titulo"><strong>Cancelar pre-reserva</strong><small>Cerrar la solicitud y liberar sus lugares.</small></span>
                        <x-icono nombre="chevron" class="fin-cancelacion-flecha" />
                    </summary>
                    <form method="POST" action="{{ route('administracion.ventas.cancelar', $venta) }}" data-formulario-administracion class="fin-formulario fin-cancelacion-formulario">
                        @csrf
                        <div class="fin-cancelacion-aviso"><x-icono nombre="informacion" /><p>El enlace y el PDF del cliente quedarán <strong>desactivados al cancelar</strong>, aunque aún no pasen las 24 horas.</p></div>
                        <div class="adm-campo">
                            <label for="motivo_cancelacion">¿Por qué se cancela?</label>
                            <textarea id="motivo_cancelacion" name="motivo_cancelacion" rows="3" maxlength="500" required placeholder="Por ejemplo: el cliente solicitó cambiar su fecha." aria-describedby="motivo-cancelacion-ayuda" @error('motivo_cancelacion') aria-invalid="true" @enderror>{{ old('motivo_cancelacion') }}</textarea>
                            <small id="motivo-cancelacion-ayuda">Solo para el equipo. El cliente verá un aviso de cancelación sin este motivo interno.</small>
                            @error('motivo_cancelacion')<small class="fin-error">{{ $message }}</small>@enderror
                        </div>
                        <label class="fin-casilla fin-cancelacion-confirmacion"><input type="checkbox" name="aceptar_cancelacion" value="1" required @checked(old('aceptar_cancelacion'))><span>Confirmo que quiero cancelar esta pre-reserva y desactivar su enlace.</span></label>
                        <button type="submit" class="adm-boton fin-boton-cancelar"><x-icono nombre="cancelar" /><span>Cancelar y desactivar enlace</span></button>
                        <p class="fin-cancelacion-pie">La solicitud se conserva en el historial.</p>
                    </form>
                </details>
            @else
                <p class="adm-aviso adm-aviso-atencion">Hay pagos o datos de confirmación que deben revisarse. La cancelación de esta pre-reserva está protegida.</p>
            @endif
        @elseif($venta->estado?->nombre_estado === 'Confirmada')
        <section class="fin-resumen"><p class="adm-antetitulo">Importe acordado</p><h2>{{ Dinero::mostrar(Dinero::centavos($venta->monto_total)) }} <small>{{ $venta->moneda }}</small></h2><dl><div><dt>Cobrado</dt><dd>{{ Dinero::mostrar(Dinero::centavos($venta->monto_total) - $saldo) }} {{ $venta->moneda }}</dd></div><div><dt>Por cobrar</dt><dd>{{ Dinero::mostrar($saldo) }} {{ $venta->moneda }}</dd></div><div><dt>Confirmación</dt><dd>{{ $venta->fecha_confirmacion?->format('d/m/Y · H:i') ?: 'Registro anterior sin fecha de confirmación' }}</dd></div></dl>@if($saldo > 0)<a class="adm-boton" href="{{ route('pagos.create', ['reservacion' => $venta->id]) }}"><x-icono nombre="mas" /> Registrar pago</a>@else<p class="fin-saldo-cubierto"><x-icono nombre="correcto" /> Saldo cubierto</p>@endif</section>
        @else<div class="adm-aviso adm-aviso-atencion"><x-icono nombre="informacion" /><p>Esta reservación se conserva para consulta. Su estado no permite registrar una nueva venta o un pago.</p></div>@endif
    </aside>
</div>
@endsection
