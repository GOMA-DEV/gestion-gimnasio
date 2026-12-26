<?php

declare(strict_types=1);

namespace App;

/** Enrutador mínimo: método HTTP + ruta con parámetros numéricos {id}. */
final class Router
{
    /** @var list<array{0: string, 1: string, 2: array{0: class-string, 1: string}}> */
    private array $rutas = [];

    public function get(string $ruta, array $accion): void
    {
        $this->agregar('GET', $ruta, $accion);
    }

    public function post(string $ruta, array $accion): void
    {
        $this->agregar('POST', $ruta, $accion);
    }

    public function despachar(string $metodo, string $uri): void
    {
        $ruta = parse_url($uri, PHP_URL_PATH) ?: '/';
        if ($ruta !== '/') {
            $ruta = rtrim($ruta, '/');
        }

        $otroMetodo = false;
        foreach ($this->rutas as [$metodoRuta, $patron, $accion]) {
            if (!preg_match($patron, $ruta, $coincidencias)) {
                continue;
            }
            if ($metodoRuta !== $metodo) {
                $otroMetodo = true;
                continue;
            }
            if ($metodo === 'POST') {
                verificar_csrf();
            }
            $parametros = array_map('intval', array_filter($coincidencias, 'is_string', ARRAY_FILTER_USE_KEY));
            [$clase, $metodoClase] = $accion;
            (new $clase())->$metodoClase(...array_values($parametros));
            return;
        }

        if ($otroMetodo) {
            abortar(405, 'Esta dirección no admite esa acción.');
        }
        abortar(404);
    }

    private function agregar(string $metodo, string $ruta, array $accion): void
    {
        $patron = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[1-9][0-9]{0,9})', $ruta) . '$#';
        $this->rutas[] = [$metodo, $patron, $accion];
    }
}
