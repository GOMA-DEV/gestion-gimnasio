<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Reglas de negocio de las membresías. No usa la base de datos,
 * por eso se prueba sola (tests/membresia_test.php).
 */
final class Membresia
{
    /** Días antes del vencimiento en que la membresía pasa a "por vencer". */
    public const DIAS_AVISO = 7;

    public const ESTADOS = [
        'al_dia' => 'Al día',
        'por_vencer' => 'Por vencer',
        'vencido' => 'Vencida',
        'sin_plan' => 'Sin plan',
    ];

    public static function estado(?string $vence, string $hoy): string
    {
        if ($vence === null || $vence === '') {
            return 'sin_plan';
        }
        if ($vence < $hoy) {
            return 'vencido';
        }
        if ($vence <= self::sumarDias($hoy, self::DIAS_AVISO)) {
            return 'por_vencer';
        }
        return 'al_dia';
    }

    public static function puedeEntrar(?string $vence, string $hoy): bool
    {
        return $vence !== null && $vence !== '' && $vence >= $hoy;
    }

    /**
     * Periodo que cubre un pago nuevo. Si la membresía sigue vigente el día del pago,
     * el plan empieza al día siguiente del vencimiento; si no, empieza ese mismo día.
     *
     * @return array{0: string, 1: string} [inicio, fin]
     */
    public static function periodo(?string $venceActual, int $duracionDias, string $fechaPago): array
    {
        if ($duracionDias < 1) {
            throw new InvalidArgumentException('La duración del plan debe ser de al menos un día.');
        }
        $inicio = ($venceActual !== null && $venceActual >= $fechaPago)
            ? self::sumarDias($venceActual, 1)
            : $fechaPago;

        return [$inicio, self::sumarDias($inicio, $duracionDias - 1)];
    }

    /** Días que faltan para el vencimiento (negativo si ya venció). */
    public static function diasRestantes(?string $vence, string $hoy): ?int
    {
        if ($vence === null || $vence === '') {
            return null;
        }
        return (int) (new DateTimeImmutable($hoy))->diff(new DateTimeImmutable($vence))->format('%r%a');
    }

    public static function sumarDias(string $fecha, int $dias): string
    {
        return (new DateTimeImmutable($fecha))->modify(sprintf('%+d days', $dias))->format('Y-m-d');
    }

    /** Frase corta para mostrar junto al estado. */
    public static function detalle(?string $vence, string $hoy): string
    {
        $dias = self::diasRestantes($vence, $hoy);
        return match (true) {
            $dias === null => 'Todavía no ha pagado un plan',
            $dias < 0 => 'Venció hace ' . plural(-$dias, 'día', 'días'),
            $dias === 0 => 'Vence hoy',
            $dias === 1 => 'Vence mañana',
            default => 'Vence en ' . plural($dias, 'día', 'días'),
        };
    }
}
