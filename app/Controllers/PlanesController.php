<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Models\Plan;

final class PlanesController
{
    public function __construct()
    {
        Auth::exigir();
    }

    public function index(): void
    {
        pagina('planes_lista', ['titulo' => 'Planes', 'seccion' => 'planes', 'planes' => Plan::todos()]);
    }

    public function nuevo(): void
    {
        $this->formulario(null, []);
    }

    public function crear(): void
    {
        [$datos, $errores] = Plan::validar($_POST);
        if ($errores) {
            $this->formulario(null, $datos, $errores);
            return;
        }
        Plan::crear($datos);
        flash('exito', 'Plan "' . $datos['nombre'] . '" creado.');
        redirigir('/planes');
    }

    public function editar(int $id): void
    {
        $plan = Plan::buscar($id) ?? abortar(404, 'Ese plan no existe.');
        $this->formulario($id, $plan);
    }

    public function actualizar(int $id): void
    {
        Plan::buscar($id) ?? abortar(404, 'Ese plan no existe.');
        [$datos, $errores] = Plan::validar($_POST);
        if ($errores) {
            $this->formulario($id, $datos, $errores);
            return;
        }
        Plan::actualizar($id, $datos);
        flash('exito', 'Cambios guardados. Los pagos anteriores conservan el precio con el que se cobraron.');
        redirigir('/planes');
    }

    public function cambiarEstado(int $id): void
    {
        $plan = Plan::buscar($id) ?? abortar(404, 'Ese plan no existe.');
        Plan::cambiarEstado($id);
        flash('exito', $plan['activo']
            ? 'El plan "' . $plan['nombre'] . '" ya no aparece al registrar pagos.'
            : 'El plan "' . $plan['nombre'] . '" está disponible otra vez.');
        redirigir('/planes');
    }

    private function formulario(?int $id, array $datos, array $errores = []): void
    {
        pagina('plan_form', [
            'titulo' => $id === null ? 'Nuevo plan' : 'Editar plan',
            'seccion' => 'planes',
            'id' => $id,
            'datos' => $datos,
            'errores' => $errores,
        ], 'layout', $errores ? 422 : 200);
    }
}
