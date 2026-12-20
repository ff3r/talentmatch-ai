<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Postulante extends Model
{
    protected $table = 'postulante';

    protected $primaryKey = 'id_postulante';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_usuario',
        'numero_documento',
        'tipo_documento',
        'titular_profesional',
        'resumen_biografico',
        'ciudad',
        'pais',
        'url_portafolio',
        'puesto_deseado',
        'salario_minimo',
        'moneda_salario',
        'modalidad_preferida',
        'disponibilidad',
    ];

    protected function casts(): array
    {
        return [
            'salario_minimo' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function formaciones(): HasMany
    {
        return $this->hasMany(Formacion::class, 'id_postulante', 'id_postulante');
    }

    public function experiencias(): HasMany
    {
        return $this->hasMany(Experiencia::class, 'id_postulante', 'id_postulante');
    }

    public function competencias(): BelongsToMany
    {
        return $this->belongsToMany(
            CatalogoItem::class,
            'postulante_competencia',
            'id_postulante',
            'id_catalogo_item'
        )->withPivot('nivel');
    }

    public function certificaciones(): HasMany
    {
        return $this->hasMany(CertificacionPostulante::class, 'id_postulante', 'id_postulante');
    }

    public function cursos(): HasMany
    {
        return $this->hasMany(CursoPostulante::class, 'id_postulante', 'id_postulante');
    }

    public function proyectos(): HasMany
    {
        return $this->hasMany(ProyectoPostulante::class, 'id_postulante', 'id_postulante');
    }

    public function curriculums(): HasMany
    {
        return $this->hasMany(Curriculum::class, 'id_postulante', 'id_postulante');
    }

    public function curriculumActual(): HasOne
    {
        return $this->hasOne(Curriculum::class, 'id_postulante', 'id_postulante')
            ->where('es_actual', true);
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'id_postulante', 'id_postulante');
    }

    public function ofertasGuardadas(): BelongsToMany
    {
        return $this->belongsToMany(
            OfertaLaboral::class,
            'oferta_guardada',
            'id_postulante',
            'id_oferta_laboral'
        )->withPivot('fecha_guardado');
    }

    public function coincidencias(): HasMany
    {
        return $this->hasMany(Coincidencia::class, 'id_postulante', 'id_postulante');
    }
}
