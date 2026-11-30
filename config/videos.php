<?php

return [
    'coleccion' => json_decode(file_get_contents(__DIR__.'/videos-coleccion.json'), true, flags: JSON_THROW_ON_ERROR),
];
