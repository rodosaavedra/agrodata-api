<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SolicitudProducto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SolicitudProductoController extends Controller
{
    /**
     * Listado público: solamente productos y cantidades.
     */
    public function index()
    {
        $solicitudes = SolicitudProducto::query()
            ->whereIn('estado', ['pendiente', 'aprobado'])
            ->orderByDesc('total_solicitudes')
            ->orderBy('producto_nombre')
            ->paginate(15)
            ->through(fn ($item) => [
                'id' => $item->id,
                'producto_nombre' => $item->producto_nombre,
                'total_solicitudes' => $item->total_solicitudes,
                'estado' => $item->estado,
            ]);

        return response()->json($solicitudes);
    }

    /**
     * Registrar una solicitud del usuario autenticado.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'producto_nombre' => [
                'required',
                'string',
                'min:2',
                'max:100',
            ],
        ]);

        $nombre = trim(preg_replace(
            '/\s+/u',
            ' ',
            $data['producto_nombre']
        ));

        $normalizado = Str::lower(
            Str::ascii($nombre)
        );

        if (mb_strlen($normalizado) < 2) {
            return response()->json([
                'message' => 'Nombre de producto no válido.',
            ], 422);
        }

        $user = $request->user();

        $resultado = DB::transaction(function () use (
            $normalizado,
            $nombre,
            $user
        ) {
            // firstOrCreate protege la creación ante solicitudes
            // simultáneas gracias al índice UNIQUE de la migración.
            $solicitud = SolicitudProducto::firstOrCreate(
                ['producto_normalizado' => $normalizado],
                [
                    'producto_nombre' => $nombre,
                    'total_solicitudes' => 0,
                    'estado' => 'pendiente',
                ]
            );

            // Bloqueamos la fila para serializar las nuevas solicitudes.
            $solicitud = SolicitudProducto::whereKey($solicitud->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($solicitud->estado === 'rechazado') {
                return [
                    'rechazado' => true,
                ];
            }

            // Conservamos una copia de los datos del solicitante.
            $detalle = $solicitud->usuarios()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'nombre' => $user->name,
                    'email' => $user->email,
                    'whatsapp' => $user->whatsapp,
                ]
            );

            if ($detalle->wasRecentlyCreated) {
                $solicitud->increment('total_solicitudes');
            }

            return [
                'rechazado' => false,
                'duplicada' => ! $detalle->wasRecentlyCreated,
                'solicitud' => $solicitud->fresh(),
            ];
        }, 3);

        if ($resultado['rechazado']) {
            return response()->json([
                'message' => 'Este producto fue rechazado y no admite nuevas solicitudes.',
            ], 409);
        }

        return response()->json([
            'message' => $resultado['duplicada']
                ? 'Ya habías solicitado este producto.'
                : 'Solicitud registrada correctamente.',
            'duplicada' => $resultado['duplicada'],
            'data' => [
                'id' => $resultado['solicitud']->id,
                'producto_nombre' => $resultado['solicitud']->producto_nombre,
                'total_solicitudes' => $resultado['solicitud']->total_solicitudes,
            ],
        ], $resultado['duplicada'] ? 200 : 201);
    }

    /**
     * Listado administrativo.
     * Solo admin puede acceder mediante las rutas protegidas.
     */
    public function adminIndex(Request $request)
    {
        $solicitudes = SolicitudProducto::query()
            ->with([
                'usuarios' => function ($query) {
                    $query->orderBy('created_at')->limit(1);
                },
            ])
            ->orderByDesc('created_at')
            ->paginate(20);

        $solicitudes->getCollection()->transform(
            fn ($item) => [
                'id' => $item->id,
                'producto_nombre' => $item->producto_nombre,
                'total_solicitudes' => $item->total_solicitudes,
                'estado' => $item->estado,
                'primera_solicitud' => $item->created_at,
                'usuario_inicial' => $item->usuarios->first()?->nombre,
            ]
        );

        return response()->json($solicitudes);
    }

    /**
     * Datos personales de todos los solicitantes.
     */
    public function usuarios($id)
    {
        $solicitud = SolicitudProducto::findOrFail($id);

        return response()->json([
            'producto' => $solicitud->producto_nombre,
            'total_solicitudes' => $solicitud->total_solicitudes,
            'usuarios' => $solicitud->usuarios()
                ->orderBy('created_at')
                ->get([
                    'id',
                    'nombre',
                    'email',
                    'whatsapp',
                    'created_at',
                ]),
        ]);
    }

    /**
     * Aprobar o rechazar una solicitud.
     */
    public function cambiarEstado(Request $request, $id)
    {
        $data = $request->validate([
            'estado' => [
                'required',
                Rule::in(['aprobado', 'rechazado']),
            ],
        ]);

        $solicitud = SolicitudProducto::findOrFail($id);

        if ($solicitud->estado !== 'pendiente') {
            return response()->json([
                'message' => 'Esta solicitud ya fue resuelta.',
            ], 409);
        }

        $solicitud->update([
            'estado' => $data['estado'],
            'aprobado_por' => $request->user()->id,
            'resuelto_at' => now(),
        ]);

        return response()->json([
            'message' => 'Estado actualizado correctamente.',
            'data' => $solicitud->fresh(),
        ]);
    }
}
