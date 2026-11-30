@extends('layouts.publico')
@section('titulo', 'Momentos que nos conectan')
@section('descripcion', 'Fotografías y videos de recorridos, aprendizaje y momentos compartidos en la naturaleza con Mil Cumbres.')
@section('contenido')
    @php
        $fotosGaleria = app(\App\Services\Contenido\BibliotecaFotografica::class)->todas();
        $albumesGaleria = config('fotografias.albumes');
        $cantidadesAlbum = array_count_values(array_column($fotosGaleria, 'album'));
        $albumGaleria = is_string(request('album')) && array_key_exists(request('album'), config('fotografias.albumes')) ? request('album') : '';
        $buscarGaleria = is_string(request('buscar')) ? mb_substr(request('buscar'), 0, 100) : '';
        $textoGaleria = fn ($foto) => $foto['titulo'].' '.$foto['alternativo'].' '.($albumesGaleria[$foto['album']] ?? '').' '.($foto['anio'] ?? '');
        $visibleGaleria = fn ($foto) => (!$albumGaleria || $foto['album'] === $albumGaleria) && \App\Services\Busqueda\TextoBusqueda::coincide($textoGaleria($foto), $buscarGaleria);
        $cantidadVideos = collect(config('videos.coleccion', []))->where('publicado', true)->count();
    @endphp
    <section class="galeria-introduccion contenedor"><x-publico.migas actual="Galería de momentos" /><p class="antetitulo"><span></span> La naturaleza se vive</p><h1>Hay momentos que<br><em>se quedan contigo.</em></h1><p>Fotografías y videos de caminos, encuentros y pequeños descubrimientos. Quédate un momento en sus historias.</p><nav class="galeria-formatos" aria-label="Explorar la galería"><a href="#fotografias">Fotografías <span>{{ count($fotosGaleria) }} momentos</span></a>@if($cantidadVideos)<a href="#videos">Videos <span>{{ $cantidadVideos }} historias</span></a>@endif</nav></section>
    <x-publico.videos />
    <section class="contenedor galeria-editorial" id="fotografias" data-galeria data-galeria-filtrable>
        <nav class="galeria-temas" aria-label="Categorías de fotografías">
            <a href="{{ route('publico.galeria', array_filter(['buscar' => $buscarGaleria])) }}" data-elegir-album="" @if(!$albumGaleria) aria-current="true" @endif>Todos los momentos <span data-cantidad-album="">{{ count($fotosGaleria) }}</span></a>
            @foreach($albumesGaleria as $clave => $nombre)
                @if($cantidadesAlbum[$clave] ?? 0)
                    <a href="{{ route('publico.galeria', array_filter(['album' => $clave, 'buscar' => $buscarGaleria])) }}" data-elegir-album="{{ $clave }}" @if($albumGaleria === $clave) aria-current="true" @endif>{{ $nombre }} <span data-cantidad-album="{{ $clave }}">{{ $cantidadesAlbum[$clave] }}</span></a>
                @endif
            @endforeach
        </nav>
        <form method="GET" action="{{ route('publico.galeria') }}" class="galeria-filtros" role="search"><label>¿Qué te gustaría descubrir?<input type="search" name="buscar" value="{{ $buscarGaleria }}" maxlength="100" placeholder="Aves, cascada, flores…" data-buscar-foto></label><label>Explora por momentos<select name="album" data-album-foto><option value="">Todos los momentos</option>@foreach(config('fotografias.albumes') as $clave => $nombre)<option value="{{ $clave }}" @selected($albumGaleria === $clave)>{{ $nombre }}</option>@endforeach</select></label><button class="boton boton-bosque" type="submit"><x-icono nombre="buscar" /> Explorar</button></form>
        <p class="galeria-contador" role="status" aria-live="polite"><strong data-total-fotos>{{ count(array_filter($fotosGaleria, $visibleGaleria)) }}</strong> fotografías para volver a mirar</p>
        <div class="galeria-mosaico">
            @foreach($fotosGaleria as $foto)
                <figure class="galeria-ficha" data-foto-galeria data-album="{{ $foto['album'] }}" data-texto="{{ $textoGaleria($foto) }}" @if(!$visibleGaleria($foto)) hidden @endif>
                    <a href="{{ $foto['url'] }}" data-abrir-foto data-titulo="{{ $foto['titulo'] }}" data-descripcion="{{ $foto['alternativo'] }}" data-album="{{ $foto['album'] }}" data-album-nombre="{{ config('fotografias.albumes.'.$foto['album']) }}" data-anio="{{ $foto['anio'] ?? '' }}" aria-label="Ampliar: {{ $foto['titulo'] }}">
                        <x-fotografia :foto="$foto" sizes="(max-width: 600px) 90vw, (max-width: 1000px) 45vw, 40vw" />
                        <span class="galeria-ampliar" aria-hidden="true">Descubrir este momento <span>+</span></span>
                    </a>
                    <figcaption><span>{{ config('fotografias.albumes.'.$foto['album']) }}</span><h2>{{ $foto['titulo'] }}</h2><p data-foto-resumen>{{ $foto['alternativo'] }}</p></figcaption>
                </figure>
            @endforeach
        </div>
        <p class="galeria-sin-resultados" data-fotos-vacio @if(count(array_filter($fotosGaleria, $visibleGaleria))) hidden @endif>No encontramos fotografías con esa búsqueda. Prueba otra palabra o explora todos los momentos.</p>
    </section>
    <section class="publico-franja"><div class="contenedor"><div><p class="antetitulo"><span></span> Tu siguiente historia</p><h2>Ahora te toca vivirlo.</h2></div><a class="boton boton-bosque" href="{{ route('publico.catalogo') }}">Descubre las experiencias <x-icono nombre="flecha" /></a></div></section>
@endsection
