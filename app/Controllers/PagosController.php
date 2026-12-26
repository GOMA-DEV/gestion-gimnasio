<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Models\Pago;
use App\Models\Plan;
use App\Models\Socio;

final class PagosController
{
    public function __construct()
    {
        Auth::exigir();
    }

    public function index(): void
    {
        $mes = $this->mesSolicitado();
        pagina('pagos_lista', [
            'titulo' => 'Pagos',
            'seccion' => 'pagos',
            'mes' => $mes,
            'mesActual' => substr(hoy(), 0, 7),
            'pagos' => Pago::delMes($mes),
            'resumen' => Pago::resumenMes($mes),
        ]);
    }

    public function nuevo(): void
    {
        $socioId = (int) entrada('socio');
        $this->formulario([
            'socio_id' => $socioId > 0 ? $socioId : '',
            'fecha_pago' => hoy(),
            'metodo' => 'efectivo',
        ]);
    }

    public function crear(): void
    {
        $datos = [
            'socio_id' => (int) entrada('socio_id'),
            'plan_id' => (int) entrada('plan_id'),
            'monto' => entrada('monto'),
            'metodo' => entrada('metodo'),
            'fecha_pago' => entrada('fecha_pago'),
        ];
        $errores = [];

        $socio = $datos['socio_id'] > 0 ? Socio::buscar($datos['socio_id']) : null;
        $plan = $datos['plan_id'] > 0 ? Plan::buscar($datos['plan_id']) : null;
        $monto = a_numero($datos['monto']);

        if ($socio === null) {
            $errores['socio_id'] = 'Elige el socio que paga.';
        }
        if ($plan === null || !$plan['activo']) {
            $errores['plan_id'] = 'Elige un plan disponible.';
        }
        if ($monto === null || $monto <= 0 || $monto > 99_999_999) {
            $errores['monto'] = 'Escribe el valor recibido en pesos.';
        }
        if (!array_key_exists($datos['metodo'], Pago::METODOS)) {
            $errores['metodo'] = 'Elige cómo pagó.';
        }
        if (!fecha_valida($datos['fecha_pago']) || $datos['fecha_pago'] > hoy()) {
            $errores['fecha_pago'] = 'La fecha del pago no puede ser posterior a hoy.';
        }

        if ($errores) {
            $this->formulario($datos, $errores);
            return;
        }

        [$inicio, $fin] = Pago::registrar((int) $socio['id'], $plan, $monto, $datos['metodo'], $datos['fecha_pago'], Auth::id());
        flash('exito', sprintf(
            'Pago de %s registrado. %s queda al día del %s al %s.',
            dinero($monto), nombre_completo($socio), fecha($inicio), fecha($fin)
        ));
        redirigir('/socios/' . $socio['id']);
    }

    public function anular(int $id): void
    {
        $pago = Pago::buscar($id) ?? abortar(404, 'Ese pago no existe.');
        Pago::anular($id);
        flash('exito', 'Pago de ' . dinero($pago['monto']) . ' anulado. El vencimiento de ' . nombre_completo($pago) . ' se recalculó.');
        $volver = entrada('volver');
        redirigir($volver === 'socio' ? '/socios/' . $pago['socio_id'] : '/pagos?mes=' . substr($pago['fecha_pago'], 0, 7));
    }

    /** Descarga los pagos del mes en CSV (se abre en Excel). */
    public function exportar(): void
    {
        $mes = $this->mesSolicitado();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="pagos-' . $mes . '.csv"');

        $salida = fopen('php://output', 'w');
        fwrite($salida, "\xEF\xBB\xBF"); // BOM para que Excel reconozca las tildes
        fputcsv($salida, ['Fecha', 'Documento', 'Socio', 'Plan', 'Desde', 'Hasta', 'Método', 'Valor'], ';', '"', '');
        foreach (Pago::delMes($mes) as $pago) {
            fputcsv($salida, [
                $pago['fecha_pago'], $pago['documento'], nombre_completo($pago), $pago['plan'],
                $pago['periodo_inicio'], $pago['periodo_fin'],
                Pago::METODOS[$pago['metodo']] ?? $pago['metodo'], (int) round((float) $pago['monto']),
            ], ';', '"', '');
        }
        fclose($salida);
    }

    private function mesSolicitado(): string
    {
        $mes = entrada('mes', substr(hoy(), 0, 7));
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) ? $mes : substr(hoy(), 0, 7);
    }

    private function formulario(array $datos, array $errores = []): void
    {
        pagina('pago_form', [
            'titulo' => 'Registrar pago',
            'seccion' => 'pagos',
            'datos' => $datos,
            'errores' => $errores,
            'socios' => Socio::opciones(),
            'planes' => Plan::activos(),
            'hoy' => hoy(),
        ], 'layout', $errores ? 422 : 200);
    }
}
