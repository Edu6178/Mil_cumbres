const videos = [...document.querySelectorAll('[data-video-galeria]')];
if (videos.length) {
    const avisar = () => document.dispatchEvent(new CustomEvent('milcumbres:video', { detail: { activo: videos.some(video => !video.paused && !video.ended) } }));
    videos.forEach(video => {
        video.muted = true;
        video.volume = .55;
        video.addEventListener('play', () => {
            videos.forEach(otro => { if (otro !== video) otro.pause(); });
            avisar();
        });
        video.addEventListener('pause', avisar);
        video.addEventListener('ended', avisar);
        video.addEventListener('volumechange', () => {
            // Desactivar el silencio desde el reproductor es una elección explícita.
            if (!video.muted && video.volume > 0) document.dispatchEvent(new CustomEvent('milcumbres:audio-video'));
        });
    });
    const silenciarVideos = () => videos.forEach(video => { video.muted = true; });
    document.querySelectorAll('[data-sonidos-bosque]').forEach(control => control.addEventListener('click', () => {
        if (control.getAttribute('aria-pressed') === 'false') silenciarVideos();
    }));
    window.addEventListener('storage', evento => {
        if (evento.key === 'milcumbres-sonidos' && evento.newValue !== 'si') silenciarVideos();
    });
    const pausar = () => { videos.forEach(video => video.pause()); avisar(); };
    document.addEventListener('visibilitychange', () => { if (document.hidden) pausar(); });
    window.addEventListener('pagehide', pausar);
}
