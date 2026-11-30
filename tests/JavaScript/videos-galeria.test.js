import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const codigo = readFileSync(new URL('../../resources/js/videos-galeria.js', import.meta.url), 'utf8');

function escenario() {
    class Video extends EventTarget {
        paused = true;
        ended = false;
        muted = false;
        play() { this.paused = false; this.dispatchEvent(new Event('play')); }
        pause() {
            if (!this.paused) { this.paused = true; this.dispatchEvent(new Event('pause')); }
        }
    }
    const videos = [new Video(), new Video()];
    const control = new EventTarget();
    control.getAttribute = () => 'false';
    const document = Object.assign(new EventTarget(), { hidden: false, querySelectorAll: selector => selector === '[data-video-galeria]' ? videos : [control] });
    const window = new EventTarget();
    vm.runInNewContext(codigo, { document, window, CustomEvent });
    return { videos, control, document, window };
}

test('los videos empiezan silenciados y solo se reproduce uno a la vez', () => {
    const e = escenario();
    assert(e.videos.every(v => v.paused && v.muted));
    e.videos[0].play();
    let activo;
    e.document.addEventListener('milcumbres:video', event => { activo = event.detail.activo; });
    e.videos[1].play();
    assert.equal(e.videos[0].paused, true);
    assert.equal(e.videos[1].paused, false);
    assert.equal(activo, true);
    e.videos[1].pause();
    assert.equal(activo, false);
});

test('apagar el sonido en el pie silencia el reproductor y ocultar la pestaña pausa el video', () => {
    const e = escenario();
    e.videos[0].play();
    e.videos[0].muted = false;
    e.control.dispatchEvent(new Event('click'));
    assert(e.videos.every(v => v.muted));
    e.document.hidden = true;
    e.document.dispatchEvent(new Event('visibilitychange'));
    assert(e.videos.every(v => v.paused));
});
