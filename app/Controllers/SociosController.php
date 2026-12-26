<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Membresia;
use App\Models\Asistencia;
use App\Models\Pago;
use App\Models\Socio;

final class SociosController
{
    public function __construct()
    {
        Auth::exigir();
    }

    public function index(): void
    {
        $estado = entrada('estado');
        if (!array_key_exists($estado, Membresia::ESTADOS)) {
            $estado = '';
        }
        $busqueda = mb_substr(entrada('q'), 0, 80);
        $resultado = Socio::listar($busqueda, $estado, (int) entrada('pagina', '1'), hoy());

        pagina('socios_lista', [
            'titulo' => 'Socios',
            'seccion' => 'socios',
            'busqueda' => $busqueda,
            'estado' => $estado,
            'hoy' => hoy(),
        ] + $resultado);
    }

    public function nuevo(): void
    {
        $this->formulario(null, []);
    }

    public function crear(): void
    {
        [$datos, $errores] = Socio::validar($_POST);
        if ($errores) {
            $this->formulario(null, $datos, $errores);
            return;
        }
        $id = Socio::crear($datos);
        flash('exito', 'Socio registrado. Ahora puedes registrar su primer pago.');
        redirigir('/socios/' . $id);
    }

    public function ver(int $id): void
    {
        $socio = Socio::buscar($id) ?? abortar(404, 'Ese socio no existe o fue eliminado.');
        $hoy = hoy();

        pagina('socio_detalle', [
            'titulo' => nombre_completo($socio),
            'seccion' => 'socios',
            'socio' => $socio,
            'hoy' => $hoy,
            'pagos' => Pago::delSocio($id),
            'entradas' => Asistencia::delSocio($id),
            'entradasMes' => Asistencia::contarDesde($id, Membresia::sumarDias($hoy, -29)),
        ]);
    }

    public function editar(int $id): void
    {
        $socio = Socio::buscar($id) ?? abortar(404, 'Ese socio no existe o fue eliminado.');
        $this->formulario($id, $socio);
    }

    public function actualizar(int $id): void
    {
        Socio::buscar($id) ?? abortar(404, 'Ese socio no existe o fue eliminado.');
        [$datos, $errores] = Socio::validar($_POST, $id);
        if ($errores) {
            $this->formulario($id, $datos, $errores);
            return;
        }
        Socio::actualizar($id, $datos);
        flash('exito', 'Cambios guardados.');
        redirigir('/socios/' . $id);
    }

    public function eliminar(int $id): void
    {
        $socio = Socio::buscar($id) ?? abortar(404, 'Ese socio no existe o fue eliminado.');
        if (!Socio::eliminar($id)) {
            flash('error', 'No se puede eliminar a ' . nombre_completo($socio) . ' porque tiene pagos registrados. El historial de caja se conserva.');
            redirigir('/socios/' . $id);
        }
        flash('exito', nombre_completo($socio) . ' fue eliminado.');
        redirigir('/socios');
    }

    private function formulario(?int $id, array $datos, array $errores = []): void
    {
        pagina('socio_form', [
            'titulo' => $id === null ? 'Nuevo socio' : 'Editar socio',
            'seccion' => 'socios',
            'id' => $id,
            'datos' => $datos,
            'errores' => $errores,
        ], 'layout', $errores ? 422 : 200);
    }
}
