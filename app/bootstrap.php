<?php

declare(strict_types=1);

// Arranque común para la web y la línea de comandos: autoload, configuración y errores.

const BASE_PATH = __DIR__ . '/..';

spl_autoload_register(function (string $clase): void {
    $prefijo = 'App\\';
    if (strncmp($clase, $prefijo, strlen($prefijo)) !== 0) {
        return;
    }
    $archivo = __DIR__ . '/' . str_replace('\\', '/', substr($clase, strlen($prefijo))) . '.php';
    if (is_file($archivo)) {
        require $archivo;
    }
});

require __DIR__ . '/helpers.php';

date_default_timezone_set(env('APP_TIMEZONE', 'America/Bogota'));
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', modo_depuracion() ? '1' : '0');

set_exception_handler(function (Throwable $error): void {
    error_log((string) $error);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $error->getMessage() . PHP_EOL);
        exit(1);
    }

    if (!headers_sent()) {
        http_response_code(500);
    }
    echo render('error', [
        'titulo' => 'Algo salió mal',
        'codigo' => 500,
        'mensaje' => modo_depuracion()
            ? $error->getMessage()
            : 'No pudimos completar la operación. Intenta de nuevo en unos segundos.',
    ]);
});
