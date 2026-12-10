
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Ruta real del proyecto Laravel
$base = '/home/kndigital7x/public_html/prdagrodata';

// Modo mantenimiento
if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Cargar Composer
require $base.'/vendor/autoload.php';

// Cargar aplicación Laravel
$app = require_once $base.'/bootstrap/app.php';

// Establecer carpeta pública
$app->usePublicPath(__DIR__);

// Atender solicitudes
$app->handleRequest(Request::capture());
