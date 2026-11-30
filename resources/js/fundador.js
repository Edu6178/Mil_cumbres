document.querySelectorAll('[data-tarjeta-fundador]').forEach(tarjeta => {
    if (document.querySelector('[data-editor-fotos-vista]')) return;
    const boton = tarjeta.querySelector('[data-voltear-fundador]');
    const frente = tarjeta.querySelector('[data-fundador-frente]');
    const datos = tarjeta.querySelector('[data-fundador-datos]');
    if (!boton || !frente || !datos) return;
    tarjeta.classList.add('fundador-interactivo');
    boton.hidden = false;
    let volteada = false;
    const mostrar = valor => {
        volteada = valor;
        tarjeta.classList.toggle('fundador-volteado', volteada);
        boton.setAttribute('aria-expanded', String(volteada));
        boton.querySelector('span').textContent = volteada ? 'Volver al retrato' : 'Conoce a Alejandro';
        frente.inert = volteada;
        datos.inert = !volteada;
        frente.setAttribute('aria-hidden', String(volteada));
        datos.setAttribute('aria-hidden', String(!volteada));
    };
    boton.addEventListener('click', () => mostrar(!volteada));
    // El retrato y el reverso también admiten el toque; el botón conserva el acceso con teclado.
    tarjeta.addEventListener('click', evento => {
        if (!evento.target.closest('[data-voltear-fundador]')) mostrar(!volteada);
    });
    tarjeta.addEventListener('keydown', evento => {
        if (evento.key === 'Escape' && volteada) { mostrar(false); boton.focus(); }
    });
    mostrar(false);
    if ('IntersectionObserver' in window) {
        const observar = new IntersectionObserver(entradas => entradas.forEach(entrada => {
            tarjeta.classList.toggle('fundador-visible', entrada.isIntersecting);
        }), { threshold: .1 });
        observar.observe(tarjeta);
    } else tarjeta.classList.add('fundador-visible');
});
