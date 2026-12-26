<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;
use App\Membresia;
use Throwable;

/** Pagos de membresía. Cada pago extiende el vencimiento del socio. */
final class Pago
{
    public const METODOS = [
        'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia',
        'billetera' => 'Nequi o Daviplata',
    ];

    /**
     * Registra el pago dentro de una transacción. El periodo se calcula con el
     * vencimiento vigente, leído con bloqueo para que dos pagos simultáneos no se solapen.
     *
     * @return array{0: string, 1: string} periodo [inicio, fin]
     */
    public static function registrar(int $socioId, array $plan, float $monto, string $metodo, string $fechaPago, ?int $usuarioId): array
    {
        $db = Database::connection();
        $db->beginTransaction();
        try {
            Database::consulta('SELECT id FROM socios WHERE id = ? FOR UPDATE', [$socioId]);
            $vence = Database::consulta('SELECT MAX(periodo_fin) FROM pagos WHERE socio_id = ?', [$socioId])->fetchColumn() ?: null;
            [$inicio, $fin] = Membresia::periodo($vence, (int) $plan['duracion_dias'], $fechaPago);

            Database::consulta(
                'INSERT INTO pagos (socio_id, plan_id, monto, metodo, fecha_pago, periodo_inicio, periodo_fin, registrado_por)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$socioId, (int) $plan['id'], number_format($monto, 2, '.', ''), $metodo, $fechaPago, $inicio, $fin, $usuarioId]
            );
            $db->commit();
            return [$inicio, $fin];
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }

    public static function buscar(int $id): ?array
    {
        return Database::consulta(
            'SELECT pg.*, s.nombre, s.apellido FROM pagos pg JOIN socios s ON s.id = pg.socio_id WHERE pg.id = ?',
            [$id]
        )->fetch() ?: null;
    }

    /** Anula un pago registrado por error. El vencimiento del socio se recalcula solo. */
    public static function anular(int $id): void
    {
        Database::consulta('DELETE FROM pagos WHERE id = ?', [$id]);
    }

    public static function delMes(string $mes): array
    {
        [$desde, $hasta] = self::limitesMes($mes);
        return Database::consulta(
            'SELECT pg.*, s.nombre, s.apellido, s.documento, p.nombre AS plan
             FROM pagos pg
             JOIN socios s ON s.id = pg.socio_id
             JOIN planes p ON p.id = pg.plan_id
             WHERE pg.fecha_pago BETWEEN ? AND ?
             ORDER BY pg.fecha_pago DESC, pg.id DESC',
            [$desde, $hasta]
        )->fetchAll();
    }

    /** Total del mes y desglose por método de pago. */
    public static function resumenMes(string $mes): array
    {
        [$desde, $hasta] = self::limitesMes($mes);
        $filas = Database::consulta(
            'SELECT metodo, COUNT(*) AS cantidad, SUM(monto) AS total
             FROM pagos WHERE fecha_pago BETWEEN ? AND ?
             GROUP BY metodo ORDER BY total DESC',
            [$desde, $hasta]
        )->fetchAll();

        return [
            'total' => array_sum(array_map(fn ($f) => (float) $f['total'], $filas)),
            'cantidad' => array_sum(array_map(fn ($f) => (int) $f['cantidad'], $filas)),
            'metodos' => $filas,
        ];
    }

    public static function totalEntre(string $desde, string $hasta): float
    {
        return (float) Database::consulta(
            'SELECT COALESCE(SUM(monto), 0) FROM pagos WHERE fecha_pago BETWEEN ? AND ?',
            [$desde, $hasta]
        )->fetchColumn();
    }

    /** Ingresos de los últimos meses, incluido el actual, con ceros donde no hubo pagos. */
    public static function ingresosPorMes(int $meses, string $hoy): array
    {
        $primerMes = date('Y-m-01', strtotime(substr($hoy, 0, 7) . '-01 -' . ($meses - 1) . ' months'));
        $totales = Database::consulta(
            "SELECT DATE_FORMAT(fecha_pago, '%Y-%m') AS mes, SUM(monto) AS total
             FROM pagos WHERE fecha_pago BETWEEN ? AND ?
             GROUP BY mes",
            [$primerMes, $hoy]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);

        $serie = [];
        for ($i = 0; $i < $meses; $i++) {
            $mes = date('Y-m', strtotime($primerMes . ' +' . $i . ' months'));
            $serie[$mes] = (float) ($totales[$mes] ?? 0);
        }
        return $serie;
    }

    public static function delSocio(int $socioId): array
    {
        return Database::consulta(
            'SELECT pg.*, p.nombre AS plan
             FROM pagos pg JOIN planes p ON p.id = pg.plan_id
             WHERE pg.socio_id = ?
             ORDER BY pg.periodo_fin DESC, pg.id DESC',
            [$socioId]
        )->fetchAll();
    }

    /** @return array{0: string, 1: string} primer y último día del mes AAAA-MM */
    public static function limitesMes(string $mes): array
    {
        $desde = $mes . '-01';
        return [$desde, date('Y-m-t', strtotime($desde))];
    }
}
