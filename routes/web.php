
<?php

use Illuminate\Support\Facades\Route;

// Ruta de comprobación del backend
Route::get('/', function () {
    return response()->json([
        'app' => config('app.name'),
        'status' => 'Laravel funcionando correctamente'
    ]);
});
