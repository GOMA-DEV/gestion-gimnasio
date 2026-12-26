<?php

declare(strict_types=1);

// Controlador frontal: todas las páginas pasan por aquí.

// Con el servidor de desarrollo de PHP, los archivos estáticos se sirven tal cual.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Auth;
use App\Controllers\AsistenciaController;
use App\Controllers\AuthController;
use App\Controllers\PagosController;
use App\Controllers\PanelController;
use App\Controllers\PlanesController;
use App\Controllers\SociosController;
use App\Router;

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

Auth::iniciarSesion();

$router = new Router();

$router->get('/login', [AuthController::class, 'formulario']);
$router->post('/login', [AuthController::class, 'entrar']);
$router->post('/demo', [AuthController::class, 'demo']);
$router->post('/salir', [AuthController::class, 'salir']);
$router->get('/configuracion-inicial', [AuthController::class, 'configuracion']);
$router->post('/configuracion-inicial', [AuthController::class, 'crearAdministrador']);

$router->get('/', [PanelController::class, 'index']);

$router->get('/socios', [SociosController::class, 'index']);
$router->get('/socios/nuevo', [SociosController::class, 'nuevo']);
$router->post('/socios', [SociosController::class, 'crear']);
$router->get('/socios/{id}', [SociosController::class, 'ver']);
$router->get('/socios/{id}/editar', [SociosController::class, 'editar']);
$router->post('/socios/{id}', [SociosController::class, 'actualizar']);
$router->post('/socios/{id}/eliminar', [SociosController::class, 'eliminar']);

$router->get('/planes', [PlanesController::class, 'index']);
$router->get('/planes/nuevo', [PlanesController::class, 'nuevo']);
$router->post('/planes', [PlanesController::class, 'crear']);
$router->get('/planes/{id}/editar', [PlanesController::class, 'editar']);
$router->post('/planes/{id}', [PlanesController::class, 'actualizar']);
$router->post('/planes/{id}/estado', [PlanesController::class, 'cambiarEstado']);

$router->get('/pagos', [PagosController::class, 'index']);
$router->get('/pagos/nuevo', [PagosController::class, 'nuevo']);
$router->post('/pagos', [PagosController::class, 'crear']);
$router->get('/pagos/exportar', [PagosController::class, 'exportar']);
$router->post('/pagos/{id}/anular', [PagosController::class, 'anular']);

$router->get('/asistencia', [AsistenciaController::class, 'index']);
$router->post('/asistencia', [AsistenciaController::class, 'registrar']);

$router->despachar($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
