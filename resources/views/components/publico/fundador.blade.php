@props(['compacto' => false])
@php
    $perfil = config('equipo-publico.fundador');
    $biblioteca = app(\App\Services\Contenido\BibliotecaFotografica::class);
    $retrato = $biblioteca->foto($biblioteca->estado()['espacios']['fundador'] ?? config('fotografias.espacios.fundador.foto'));
@endphp
<section class="contenedor publico-fundador {{ $compacto ? 'publico-fundador-compacto' : '' }}" id="fundador" aria-labelledby="titulo-fundador">
    <div class="fundador-marco" data-tarjeta-fundador data-entrada>
        <svg class="fundador-ramas" viewBox="0 0 360 480" preserveAspectRatio="none" fill="none" aria-hidden="true" focusable="false">
            <path d="M17 225C-4 125 16 50 115 12M245 468C335 444 365 371 343 270" stroke="currentColor" stroke-width="1.3" />
            <g fill="currentColor" fill-opacity=".75">
                <path d="M20 169Q-8 153 5 129Q31 138 20 169ZM20 139Q22 110 47 105Q51 134 20 139ZM30 98Q6 79 22 59Q45 72 30 98ZM51 68Q52 38 78 35Q82 63 51 68ZM81 33Q80 8 106 3Q111 27 81 33Z" />
                <path d="M340 306Q365 320 354 345Q328 336 340 306ZM343 344Q321 350 315 375Q343 380 343 344ZM325 389Q352 405 338 428Q311 416 325 389ZM304 430Q307 457 281 469Q267 442 304 430ZM266 459Q256 479 232 477Q236 451 266 459Z" />
            </g>
        </svg>
        <span class="fundador-sello" aria-hidden="true"><x-icono nombre="hoja" /></span>
        <div class="fundador-hojas" aria-hidden="true">@for($hoja = 0; $hoja < 5; $hoja++)<span><x-icono nombre="hoja" /></span>@endfor</div>
        <div class="fundador-giro">
            <figure class="fundador-retrato" data-fundador-frente>
                <x-fotografia :foto="$retrato" espacio="fundador" sizes="(max-width: 760px) 90vw, 40vw" />
                <figcaption>{{ $perfil['cargo'] }}</figcaption>
            </figure>
            <div class="fundador-datos" id="datos-fundador" data-fundador-datos>
                <p class="antetitulo">Una vida al aire libre</p>
                <h3>Conoce a<br><em>Alejandro.</em></h3>
                <dl>@foreach($perfil['datos'] as $dato)<div><dt>{{ $dato['valor'] }}</dt><dd>{{ $dato['detalle'] }}</dd></div>@endforeach</dl>
                <p class="fundador-datos-pie">Una mirada que conecta personas y territorio.</p>
            </div>
        </div>
        <button class="fundador-voltear" type="button" data-voltear-fundador aria-controls="datos-fundador" aria-expanded="false" hidden><x-icono nombre="hoja" /><span>Conoce a Alejandro</span><span aria-hidden="true">↗</span></button>
    </div>
    <div class="fundador-relato" data-entrada>
        <p class="antetitulo"><span></span> La persona detrás del propósito</p>
        <h2 id="titulo-fundador">{{ $perfil['nombre'] }}</h2>
        <p class="fundador-formacion">{{ $perfil['formacion'] }}</p>
        <p>{{ $perfil['presentacion'] }}</p>
        @unless($compacto)
            <p>{{ $perfil['enfoque'] }}</p>
            <p class="fundador-trayectoria">{{ $perfil['trayectoria'] }}</p>
        @endunless
        <div class="fundador-enlaces">
            <a class="enlace-texto" href="{{ $perfil['linkedin'] }}" target="_blank" rel="noopener noreferrer">Conoce su trayectoria en LinkedIn <x-icono nombre="flecha-diagonal" /></a>
            @if($compacto)
                <a class="enlace-texto" href="{{ route('publico.nosotros') }}#fundador">Su mirada sobre Mil Cumbres <x-icono nombre="flecha" /></a>
            @else
                <a class="enlace-texto" href="{{ $perfil['publicacion'] }}" target="_blank" rel="noopener noreferrer">Lee su artículo sobre liderazgo regenerativo <x-icono nombre="flecha-diagonal" /></a>
            @endif
        </div>
    </div>
</section>
