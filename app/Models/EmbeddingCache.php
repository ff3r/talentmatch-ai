<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmbeddingCache extends Model
{
    protected $table = 'embedding_cache';

    protected $primaryKey = 'hash_texto';

    public $incrementing = false;

    protected $keyType = 'string';

    public const UPDATED_AT = null;

    protected $fillable = [
        'hash_texto',
        'modelo',
        'dimensiones',
        'vector_json',
    ];

    protected function casts(): array
    {
        return [
            'dimensiones' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
