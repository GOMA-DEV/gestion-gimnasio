<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/** Planes de membresía que vende el gimnasio. */
final class Plan
{
    public static function todos(): array
    {
        return Database::consulta(
            'SELECT p.*, COUNT(pg.id) AS ventas
             FROM planes p
             LEFT JOIN pagos pg ON pg.plan_id = p.id
             GROUP BY p.id
             ORDER BY p.activo DESC, p.duracion_dias, p.precio'
        )->fetchAll();
    }

    public static function activos(): array
    {
        return Database::consulta('SELECT * FROM planes WHERE activo = 1 ORDER BY duracion_dias, precio')->fetchAll();
    }

    public static function buscar(int $id): ?array
    {
        return Database::consulta('SELECT * FROM planes WHERE id = ?', [$id])->fetch() ?: null;
    }

    public static function crear(array $datos): int
    {
        Database::consulta(
            'INSERT INTO planes (nombre, duracion_dias, precio, descripcion) VALUES (?, ?, ?, ?)',
            [$datos['nombre'], $datos['duracion_dias'], $datos['precio'], $datos['descripcion']]
        );
        return (int) Database::connection()->lastInsertId();
    }

    public static function actualizar(int $id, array $datos): void
    {
        Database::consulta(
            'UPDATE planes SET nombre = ?, duracion_dias = ?, precio = ?, descripcion = ? WHERE id = ?',
            [$datos['nombre'], $datos['duracion_dias'], $datos['precio'], $datos['descripcion'], $id]
        );
    }

    public static function cambiarEstado(int $id): void
    {
        Database::consulta('UPDATE planes SET activo = 1 - activo WHERE id = ?', [$id]);
    }

    /** @return array{0: array, 1: array<string, string>} [datos, errores] */
    public static function validar(array $entrada): array
    {
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $duracion = filter_var($entrada['duracion_dias'] ?? '', FILTER_VALIDATE_INT);
        $precio = a_numero((string) ($entrada['precio'] ?? ''));
        $descripcion = trim((string) ($entrada['descripcion'] ?? ''));
        $errores = [];

        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 60) {
            $errores['nombre'] = 'Escribe un nombre de entre 2 y 60 caracteres.';
        }
        if ($duracion === false || $duracion < 1 || $duracion > 730) {
            $errores['duracion_dias'] = 'La duración va de 1 a 730 días.';
        }
        if ($precio === null || $precio < 0 || $precio > 99_999_999) {
            $errores['precio'] = 'Escribe el precio en pesos, sin decimales.';
        }
        if (mb_strlen($descripcion) > 160) {
            $errores['descripcion'] = 'La descripción admite hasta 160 caracteres.';
        }

        return [[
            'nombre' => $nombre,
            'duracion_dias' => $duracion === false ? (string) ($entrada['duracion_dias'] ?? '') : $duracion,
            'precio' => $precio === null ? (string) ($entrada['precio'] ?? '') : round($precio),
            'descripcion' => $descripcion === '' ? null : $descripcion,
        ], $errores];
    }
}
