<?php

if (! function_exists('foto_url')) {
    // Devuelve la dirección de una foto: si ya es de Cloudinary (https://...) la usa tal cual,
    // y si es una foto local la busca en /storage como antes.
    function foto_url(?string $ruta): string
    {
        if (! $ruta) {
            return '';
        }

        return str_starts_with($ruta, 'http') ? $ruta : asset('storage/' . $ruta);
    }
}