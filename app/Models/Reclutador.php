<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reclutador extends Model
{
    protected $table = 'reclutador';

    protected $primaryKey = 'id_reclutador';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'id_empresa',
        'numero_documento',
        'cargo_empresa',
        'area_departamento',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'id_empresa', 'id_empresa');
    }

    public function ofertas(): BelongsToMany
    {
        return $this->belongsToMany(
            OfertaLaboral::class,
            'oferta_reclutador',
            'id_reclutador',
            'id_oferta_laboral'
        )->withPivot(['id_empresa', 'fecha_asignacion']);
    }

    public function entrevistas(): HasMany
    {
        return $this->hasMany(Entrevista::class, 'id_reclutador', 'id_reclutador');
    }
}
