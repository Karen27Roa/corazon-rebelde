<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    use HasFactory;

    /**
     * Categorías de la carta de servicios.
     * La clave es la dirección de la página (/servicio/manicure) y el valor el nombre que se muestra.
     */
    public const CATEGORIAS = [
        'manicure'                 => 'Manicure',
        'pedicure-spa'             => 'Pedicure Spa',
        'unas-acrilicas'           => 'Uñas Acrílicas',
        'esmaltado-semipermanente' => 'Esmaltado Semipermanente',
        'nail-art'                 => 'Nail Art',
        'tratamientos-spa'         => 'Tratamientos Spa',
        'maquillaje'               => 'Maquillaje',
    ];

    protected $fillable = [
        'nombre',
        'descripcion',
        'precio',
        'imagen',
        'activo',
        'categoria',
        'duracion',
    ];

    public function citas()
    {
        return $this->hasMany(Cita::class);
    }

    public function especialistas()
    {
        return $this->belongsToMany(Especialista::class, 'especialista_servicio');
    }

    public function galeria()
    {
        return $this->hasMany(Galeria::class);
    }

    /** Precio en pesos colombianos: $25.000 */
    public function getPrecioFormateadoAttribute(): string
    {
        return '$' . number_format((float) $this->precio, 0, ',', '.');
    }
}