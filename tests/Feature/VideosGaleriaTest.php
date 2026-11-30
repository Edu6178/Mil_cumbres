<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class VideosGaleriaTest extends TestCase
{
    public function test_la_galeria_ofrece_videos_locales_sin_reproduccion_automatica(): void
    {
        $this->withoutVite();
        $respuesta = $this->get('/galeria')->assertOk()->assertSee('Mariposas, bosque y nuevas miradas');
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$respuesta->getContent());
        $xpath = new DOMXPath($dom);
        $videos = $xpath->query('//video[@data-video-galeria]');
        $this->assertCount(4, $videos);
        foreach ($videos as $video) {
            $this->assertTrue($video->hasAttribute('controls'));
            $this->assertTrue($video->hasAttribute('muted'));
            $this->assertTrue($video->hasAttribute('playsinline'));
            $this->assertFalse($video->hasAttribute('autoplay'));
            $this->assertFalse($video->hasAttribute('loop'));
            $this->assertSame('none', $video->getAttribute('preload'));
        }
        foreach (config('videos.coleccion') as $video) {
            $this->assertFileExists(public_path($video['archivo']));
            $this->assertFileExists(public_path($video['portada']));
            $respuesta->assertSee(asset($video['archivo']), false);
        }
        $respuesta->assertSee('href="#fotografias"', false)->assertSee('href="#videos"', false)
            ->assertDontSee('drive.google.com')->assertDontSee('photos.app.goo.gl');
    }

    public function test_solo_aparecen_los_videos_marcados_como_publicados(): void
    {
        $this->withoutVite();
        config(['videos.coleccion' => array_map(fn ($video) => [...$video, 'publicado' => false], config('videos.coleccion'))]);
        $this->get('/galeria')->assertOk()->assertDontSee('data-video-galeria', false)
            ->assertDontSee('href="#videos"', false)->assertSee('data-foto-galeria', false);
    }
}
