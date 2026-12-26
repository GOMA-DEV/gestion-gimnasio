<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Models\Asistencia;
use App\Models\Pago;
use App\Models\Socio;

/** Resumen del día para la recepción y la administración. */
final class PanelController
{
    public function __construct()
    {
        Auth::exigir();
    }

    public function index(): void
    {
        $hoy = hoy();
        $mes = substr($hoy, 0, 7);
        $inicioMes = $mes . '-01';

        // Mismo tramo del mes anterior (del día 1 al día de hoy) para comparar de forma justa.
        $inicioAnterior = date('Y-m-01', strtotime($inicioMes . ' -1 month'));
        $finAnterior = min(
            date('Y-m-d', strtotime($inicioAnterior . ' +' . ((int) date('j', strtotime($hoy)) - 1) . ' days')),
            date('Y-m-t', strtotime($inicioAnterior))
        );

        pagina('panel', [
            'titulo' => 'Panel',
            'seccion' => 'panel',
            'hoy' => $hoy,
            'estados' => Socio::resumenEstados($hoy),
            'porVencer' => Socio::porVencer($hoy),
            'ingresosMes' => Pago::totalEntre($inicioMes, $hoy),
            'ingresosAnterior' => Pago::totalEntre($inicioAnterior, $finAnterior),
            'serie' => Pago::ingresosPorMes(6, $hoy),
            'entradasHoy' => Asistencia::deHoy($hoy, 8),
            'totalEntradasHoy' => Asistencia::contarDia($hoy),
        ]);
    }
}
