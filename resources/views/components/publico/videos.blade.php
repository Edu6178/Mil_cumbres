@php
    $videos = collect(config('videos.coleccion', []))->filter(fn ($video) => $video['publicado'] ?? false)->values();
    $principal = $videos->firstWhere('principal', true);
@endphp
@if($videos->isNotEmpty())
    <section class="contenedor galeria-videos" id="videos" aria-labelledby="titulo-videos" data-videos-galeria>
        <div class="videos-encabezado">
            <div><p class="antetitulo"><span></span> Momentos en movimiento</p><h2 id="titulo-videos">El bosque también<br><em>tiene su propio ritmo.</em></h2></div>
            <p>Mira a tu ritmo. Los videos se reproducen cuando tú los eliges y empiezan sin sonido. En el reel puedes activar el audio desde el reproductor.</p>
        </div>
        @if($principal)
            <article class="video-destacado">
                <div class="video-marco">
                    <video controls playsinline muted preload="none" poster="{{ asset($principal['portada']) }}" width="{{ $principal['ancho'] }}" height="{{ $principal['alto'] }}" data-video-galeria aria-labelledby="video-titulo-{{ $principal['id'] }}" aria-describedby="video-descripcion-{{ $principal['id'] }}">
                        <source src="{{ asset($principal['archivo']) }}" type="video/mp4">
                        Tu navegador no admite este reproductor. <a href="{{ asset($principal['archivo']) }}">Abrir video</a>.
                    </video>
                </div>
                <div class="video-relato">
                    <p class="antetitulo"><span></span> {{ $principal['categoria'] }} · {{ gmdate('i:s', (int) ceil($principal['duracion'])) }}</p>
                    <h3 id="video-titulo-{{ $principal['id'] }}">{{ $principal['titulo'] }}</h3>
                    <p id="video-descripcion-{{ $principal['id'] }}">{{ $principal['descripcion'] }}</p>
                    <p class="video-nota">Reel de Mil Cumbres · Audio opcional</p>
                    <a class="enlace-texto" href="{{ route('publico.catalogo') }}">Encuentra tu próxima experiencia <x-icono nombre="flecha" /></a>
                </div>
            </article>
        @endif
        <div class="videos-cuadricula">
            @foreach($videos->reject(fn ($video) => $video['principal'] ?? false) as $video)
                <article class="video-ficha">
                    <div class="video-marco">
                        <video controls playsinline muted preload="none" poster="{{ asset($video['portada']) }}" width="{{ $video['ancho'] }}" height="{{ $video['alto'] }}" data-video-galeria aria-labelledby="video-titulo-{{ $video['id'] }}" aria-describedby="video-descripcion-{{ $video['id'] }}">
                            <source src="{{ asset($video['archivo']) }}" type="video/mp4">
                            Tu navegador no admite este reproductor. <a href="{{ asset($video['archivo']) }}">Abrir video</a>.
                        </video>
                    </div>
                    <div class="video-ficha-texto"><span>{{ $video['categoria'] }} · {{ gmdate('i:s', (int) ceil($video['duracion'])) }}</span><h3 id="video-titulo-{{ $video['id'] }}">{{ $video['titulo'] }}</h3><p id="video-descripcion-{{ $video['id'] }}">{{ $video['descripcion'] }}</p><small>Clip sin audio</small></div>
                </article>
            @endforeach
        </div>
    </section>
@endif
