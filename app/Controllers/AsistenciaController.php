<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Membresia;
use App\Models\Asistencia;
use App\Models\Socio;

/** Recepción: buscar al socio y registrar su entrada si tiene la membresía vigente. */
final class AsistenciaController
{
    public function __construct()
    {
        Auth::exigir();
    }

    public function index(): void
    {
        $busqueda = mb_substr(entrada('q'), 0, 80);
        $resultado = $_SESSION['resultado_entrada'] ?? null;
        unset($_SESSION['resultado_entrada']);

        pagina('asistencia', [
            'titulo' => 'Recepción',
            'seccion' => 'asistencia',
            'busqueda' => $busqueda,
            'coincidencias' => $busqueda !== '' ? Socio::paraRecepcion($busqueda, hoy()) : [],
            'resultado' => $resultado,
            'entradas' => Asistencia::deHoy(hoy()),
            'total' => Asistencia::contarDia(hoy()),
            'hoy' => hoy(),
        ]);
    }

    public function registrar(): void
    {
        $socio = Socio::buscar((int) entrada('socio_id')) ?? abortar(404, 'Ese socio no existe.');
        $hoy = hoy();
        $previa = Asistencia::entradaDeHoy((int) $socio['id'], $hoy);

        if (!Membresia::puedeEntrar($socio['vence'], $hoy)) {
            $tipo = 'denegada';
        } elseif ($previa !== null) {
            $tipo = 'repetida';
        } else {
            Asistencia::registrar((int) $socio['id'], date('Y-m-d H:i:s'));
            $tipo = 'permitida';
        }

        $_SESSION['resultado_entrada'] = [
            'tipo' => $tipo,
            'socio_id' => (int) $socio['id'],
            'nombre' => nombre_completo($socio),
            'vence' => $socio['vence'],
            'previa' => $previa,
        ];
        $busqueda = mb_substr(entrada('q'), 0, 80);
        redirigir('/asistencia' . ($busqueda !== '' ? '?q=' . rawurlencode($busqueda) : ''));
    }
}
