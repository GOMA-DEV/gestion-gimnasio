<?php

declare(strict_types=1);

namespace App;

use App\Models\Usuario;

/** Sesión del personal del gimnasio. */
final class Auth
{
    private static ?array $usuario = null;
    private static bool $cargado = false;

    public static function iniciarSesion(): void
    {
        // Detrás de un proxy (Vercel), el protocolo original llega en X-Forwarded-Proto.
        $https = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

        session_name('gimnasio_sesion');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    public static function usuario(): ?array
    {
        if (!self::$cargado) {
            $id = $_SESSION['usuario_id'] ?? null;
            self::$usuario = is_int($id) ? Usuario::buscar($id) : null;
            self::$cargado = true;
        }
        return self::$usuario;
    }

    public static function id(): ?int
    {
        return self::usuario()['id'] ?? null;
    }

    /** Exige una sesión activa; si no la hay, lleva al ingreso (o a crear el primer usuario). */
    public static function exigir(): array
    {
        $usuario = self::usuario();
        if ($usuario === null) {
            redirigir(Usuario::contar() === 0 ? '/configuracion-inicial' : '/login');
        }
        return $usuario;
    }

    public static function entrar(array $usuario): void
    {
        session_regenerate_id(true);
        $_SESSION = ['usuario_id' => (int) $usuario['id']];
        self::$cargado = false;
    }

    public static function salir(): void
    {
        $_SESSION = [];
        $parametros = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $parametros['path'],
            'secure' => $parametros['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_destroy();
    }
}
