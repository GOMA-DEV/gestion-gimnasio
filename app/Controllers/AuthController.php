<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Models\Usuario;

/** Ingreso, salida y creación de la primera cuenta. */
final class AuthController
{
    public function formulario(): void
    {
        if (Auth::usuario() !== null) {
            redirigir('/');
        }
        if (Usuario::contar() === 0) {
            redirigir('/configuracion-inicial');
        }
        pagina('login', ['titulo' => 'Iniciar sesión'], 'layout_acceso');
    }

    public function entrar(): void
    {
        $email = entrada('email');
        $clave = $_POST['clave'] ?? '';
        $usuario = $email !== '' ? Usuario::buscarPorEmail($email) : null;

        if ($usuario === null || !is_string($clave) || !password_verify($clave, $usuario['password_hash'])) {
            usleep(400_000); // frena los intentos de adivinar contraseñas
            pagina('login', [
                'titulo' => 'Iniciar sesión',
                'email' => $email,
                'error' => 'El correo o la contraseña no coinciden.',
            ], 'layout_acceso', 422);
            return;
        }

        if (password_needs_rehash($usuario['password_hash'], PASSWORD_DEFAULT)) {
            Usuario::actualizarHash((int) $usuario['id'], $clave);
        }
        Auth::entrar($usuario);
        redirigir('/');
    }

    /** Solo en la demo: entra con la cuenta de ejemplo, sin contraseña. */
    public function demo(): void
    {
        if (!es_demo()) {
            abortar(404);
        }
        $usuario = Usuario::primero() ?? abortar(500, 'La demo no tiene una cuenta de ejemplo.');
        Auth::entrar($usuario);
        flash('info', 'Entraste a la demo. Puedes crear, editar y borrar sin miedo: los datos son ficticios.');
        redirigir('/');
    }

    public function salir(): void
    {
        Auth::salir();
        redirigir('/login');
    }

    public function configuracion(): void
    {
        if (Usuario::contar() > 0) {
            redirigir('/login');
        }
        pagina('configuracion', ['titulo' => 'Configuración inicial', 'datos' => [], 'errores' => []], 'layout_acceso');
    }

    public function crearAdministrador(): void
    {
        if (Usuario::contar() > 0) {
            redirigir('/login');
        }
        [$datos, $errores] = Usuario::validar($_POST);
        if ($errores) {
            pagina('configuracion', ['titulo' => 'Configuración inicial', 'datos' => $datos, 'errores' => $errores], 'layout_acceso', 422);
            return;
        }

        $id = Usuario::crear($datos['nombre'], $datos['email'], $datos['clave']);
        Auth::entrar(['id' => $id]);
        flash('exito', 'Cuenta creada. Empieza por registrar los planes que vendes.');
        redirigir('/planes');
    }
}
