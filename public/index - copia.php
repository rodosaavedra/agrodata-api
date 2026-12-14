
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Ubicación real del proyecto Laravel
$base = '/home/kndigital7x/public_html/prdagrodata';

// Comprobar modo mantenimiento
if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Cargar Composer
require $base.'/vendor/autoload.php';

// Cargar aplicación Laravel
$app = require_once $base.'/bootstrap/app.php';

// La carpeta pública real sigue siendo public
$app->usePublicPath(__DIR__.'/public');

// Procesar solicitud
$app->handleRequest(Request::capture());
