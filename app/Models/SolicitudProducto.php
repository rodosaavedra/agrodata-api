<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudProducto extends Model
{
    protected $table = 'solicitudes_productos';

    protected $fillable = [
        'producto_nombre',
        'producto_normalizado',
        'total_solicitudes',
        'estado',
        'aprobado_por',
        'resuelto_at',
    ];

    protected function casts(): array
    {
        return [
            'resuelto_at' => 'datetime',
        ];
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(
            SolicitudProductoUsuario::class,
            'solicitud_producto_id'
        );
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprobado_por');
    }
}
