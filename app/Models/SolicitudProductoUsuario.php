<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudProductoUsuario extends Model
{
    protected $table = 'solicitudes_productos_usuarios';

    protected $fillable = [
        'solicitud_producto_id',
        'user_id',
        'nombre',
        'email',
        'whatsapp',
    ];

    public function solicitudProducto(): BelongsTo
    {
        return $this->belongsTo(
            SolicitudProducto::class,
            'solicitud_producto_id'
        );
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
