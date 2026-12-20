<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfertaLaboral extends Model
{
    protected $table = 'oferta_laboral';

    protected $primaryKey = 'id_oferta_laboral';

    public $timestamps = false;

    protected $fillable = [
        'id_empresa',
        'codigo_oferta',
        'titulo_puesto',
        'id_area',
        'descripcion',
        'funciones',
        'id_nivel_formacion',
        'modalidad',
        'ubicacion',
        'anos_experiencia_minima',
        'anos_experiencia_maxima',
        'salario_minimo',
        'salario_maximo',
        'moneda_salario',
        'salario_visible',
        'beneficios',
        'estado',
        'fecha_creacion',
        'fecha_publicacion',
        'fecha_vencimiento',
    ];

    protected function casts(): array
    {
        return [
            'anos_experiencia_minima' => 'integer',
            'anos_experiencia_maxima' => 'integer',
            'salario_minimo' => 'decimal:2',
            'salario_maximo' => 'decimal:2',
            'salario_visible' => 'boolean',
            'fecha_creacion' => 'datetime',
            'fecha_publicacion' => 'datetime',
            'fecha_vencimiento' => 'datetime',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(CatalogoItem::class, 'id_area', 'id_catalogo_item');
    }

    public function nivelFormacion(): BelongsTo
    {
        return $this->belongsTo(CatalogoItem::class, 'id_nivel_formacion', 'id_catalogo_item');
    }

    public function reclutadores(): BelongsToMany
    {
        return $this->belongsToMany(
            Reclutador::class,
            'oferta_reclutador',
            'id_oferta_laboral',
            'id_reclutador'
        )->withPivot(['id_empresa', 'fecha_asignacion']);
    }

    public function requisitos(): HasMany
    {
        return $this->hasMany(RequisitoOferta::class, 'id_oferta_laboral', 'id_oferta_laboral');
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'id_oferta_laboral', 'id_oferta_laboral');
    }

    public function coincidencias(): HasMany
    {
        return $this->hasMany(Coincidencia::class, 'id_oferta_laboral', 'id_oferta_laboral');
    }

    public function guardadaPor(): BelongsToMany
    {
        return $this->belongsToMany(
            Postulante::class,
            'oferta_guardada',
            'id_oferta_laboral',
            'id_postulante'
        )->withPivot('fecha_guardado');
    }
}
