<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/** Entradas de los socios al gimnasio. */
final class Asistencia
{
    public static function registrar(int $socioId, string $momento): void
    {
        Database::consulta('INSERT INTO asistencias (socio_id, entrada) VALUES (?, ?)', [$socioId, $momento]);
    }

    /** Hora de la entrada de hoy, si el socio ya entró. */
    public static function entradaDeHoy(int $socioId, string $hoy): ?string
    {
        $entrada = Database::consulta(
            'SELECT MIN(entrada) FROM asistencias WHERE socio_id = ? AND entrada >= ? AND entrada < ?',
            [$socioId, $hoy . ' 00:00:00', self::manana($hoy)]
        )->fetchColumn();
        return $entrada ?: null;
    }

    public static function deHoy(string $hoy, int $limite = 30): array
    {
        return Database::consulta(
            'SELECT a.entrada, s.id, s.nombre, s.apellido
             FROM asistencias a JOIN socios s ON s.id = a.socio_id
             WHERE a.entrada >= ? AND a.entrada < ?
             ORDER BY a.entrada DESC
             LIMIT ?',
            [$hoy . ' 00:00:00', self::manana($hoy), $limite]
        )->fetchAll();
    }

    public static function contarDia(string $dia): int
    {
        return (int) Database::consulta(
            'SELECT COUNT(*) FROM asistencias WHERE entrada >= ? AND entrada < ?',
            [$dia . ' 00:00:00', self::manana($dia)]
        )->fetchColumn();
    }

    public static function delSocio(int $socioId, int $limite = 8): array
    {
        return Database::consulta(
            'SELECT entrada FROM asistencias WHERE socio_id = ? ORDER BY entrada DESC LIMIT ?',
            [$socioId, $limite]
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function contarDesde(int $socioId, string $desde): int
    {
        return (int) Database::consulta(
            'SELECT COUNT(*) FROM asistencias WHERE socio_id = ? AND entrada >= ?',
            [$socioId, $desde . ' 00:00:00']
        )->fetchColumn();
    }

    private static function manana(string $dia): string
    {
        return date('Y-m-d 00:00:00', strtotime($dia . ' +1 day'));
    }
}
