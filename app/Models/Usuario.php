<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/** Personal que usa el sistema (recepción y administración). */
final class Usuario
{
    public static function buscar(int $id): ?array
    {
        return Database::consulta('SELECT id, nombre, email FROM usuarios WHERE id = ?', [$id])->fetch() ?: null;
    }

    public static function buscarPorEmail(string $email): ?array
    {
        return Database::consulta('SELECT * FROM usuarios WHERE email = ?', [mb_strtolower($email)])->fetch() ?: null;
    }

    public static function primero(): ?array
    {
        return Database::consulta('SELECT id, nombre, email FROM usuarios ORDER BY id LIMIT 1')->fetch() ?: null;
    }

    public static function contar(): int
    {
        return (int) Database::consulta('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    }

    public static function crear(string $nombre, string $email, string $clave): int
    {
        Database::consulta(
            'INSERT INTO usuarios (nombre, email, password_hash) VALUES (?, ?, ?)',
            [$nombre, mb_strtolower($email), password_hash($clave, PASSWORD_DEFAULT)]
        );
        return (int) Database::connection()->lastInsertId();
    }

    public static function actualizarHash(int $id, string $clave): void
    {
        Database::consulta('UPDATE usuarios SET password_hash = ? WHERE id = ?', [password_hash($clave, PASSWORD_DEFAULT), $id]);
    }

    /** @return array{0: array, 1: array<string, string>} [datos, errores] */
    public static function validar(array $entrada): array
    {
        $datos = [
            'nombre' => trim((string) ($entrada['nombre'] ?? '')),
            'email' => mb_strtolower(trim((string) ($entrada['email'] ?? ''))),
        ];
        $clave = (string) ($entrada['clave'] ?? '');
        $confirmacion = (string) ($entrada['confirmacion'] ?? '');
        $errores = [];

        if (mb_strlen($datos['nombre']) < 2 || mb_strlen($datos['nombre']) > 80) {
            $errores['nombre'] = 'Escribe tu nombre (entre 2 y 80 caracteres).';
        }
        if (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($datos['email']) > 120) {
            $errores['email'] = 'Escribe un correo válido.';
        }
        if (mb_strlen($clave) < 8) {
            $errores['clave'] = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($clave !== $confirmacion) {
            $errores['confirmacion'] = 'Las dos contraseñas no coinciden.';
        }
        return [$datos + ['clave' => $clave], $errores];
    }
}
