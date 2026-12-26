<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Datos ficticios para la demo pública: planes, socios con historial de pagos
 * y entradas del último mes. Las fechas se calculan a partir de hoy.
 */
final class DemoSeeder
{
    private const NOMBRES = [
        'Laura', 'Andrés', 'Valentina', 'Camilo', 'Daniela', 'Santiago', 'Juliana', 'Sebastián',
        'Natalia', 'Felipe', 'Mariana', 'Juan David', 'Paula', 'Alejandro', 'Carolina', 'Diego',
        'Manuela', 'Esteban', 'Isabella', 'Mateo', 'Sara', 'Nicolás', 'Catalina', 'Julián',
        'Luisa', 'Cristian', 'Ana María', 'Kevin', 'Tatiana', 'Óscar', 'Melissa', 'Jhon',
        'Angie', 'Brayan', 'Yuliana', 'Diana', 'Fernando', 'Lina', 'Ricardo', 'Viviana',
    ];

    private const APELLIDOS = [
        'Martínez', 'Rojas', 'Ospina', 'García', 'López', 'Rodríguez', 'Hernández', 'Cardona',
        'Zapata', 'Restrepo', 'Muñoz', 'Vargas', 'Ramírez', 'Torres', 'Mejía', 'Salazar',
        'Arango', 'Quintero', 'Valencia', 'Moreno', 'Giraldo', 'Patiño', 'Ríos', 'Bedoya',
        'Londoño', 'Cifuentes', 'Velasco', 'Herrera', 'Castaño', 'Montoya',
    ];

    private const PLANES = [
        ['Mensual', 30, 90000, 'Acceso a la sala de pesas y a las clases grupales.', 1],
        ['Trimestral', 90, 240000, 'Tres meses con precio preferencial.', 1],
        ['Semestral', 180, 450000, 'Seis meses. Incluye una valoración física.', 1],
        ['Estudiante', 30, 70000, 'Mensual con carné estudiantil vigente.', 1],
        ['Pase de un día', 1, 12000, 'Una entrada para visitantes.', 1],
        ['Quincenal', 15, 50000, 'Plan de prueba que ya no se vende.', 0],
    ];

    public static function sembrar(PDO $db, string $hoy): void
    {
        mt_srand(20261226);
        $ahora = date('H:i:s');
        $db->beginTransaction();

        // La cuenta de la demo no tiene una contraseña conocida: se entra con el botón de la demo.
        $db->prepare('INSERT INTO usuarios (nombre, email, password_hash) VALUES (?, ?, ?)')
            ->execute(['Recepción demo', 'demo@gimnasio.test', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
        $usuarioId = (int) $db->lastInsertId();

        $planes = [];
        $insertarPlan = $db->prepare('INSERT INTO planes (nombre, duracion_dias, precio, descripcion, activo) VALUES (?, ?, ?, ?, ?)');
        foreach (self::PLANES as $plan) {
            $insertarPlan->execute($plan);
            $planes[$plan[0]] = ['id' => (int) $db->lastInsertId(), 'dias' => $plan[1], 'precio' => $plan[2]];
        }

        $insertarSocio = $db->prepare(
            'INSERT INTO socios (documento, nombre, apellido, telefono, email, fecha_nacimiento, creado_en)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insertarPago = $db->prepare(
            'INSERT INTO pagos (socio_id, plan_id, monto, metodo, fecha_pago, periodo_inicio, periodo_fin, registrado_por)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertarEntrada = $db->prepare('INSERT INTO asistencias (socio_id, entrada) VALUES (?, ?)');

        $usados = [];
        for ($i = 0; $i < 46; $i++) {
            do {
                $nombre = self::NOMBRES[mt_rand(0, count(self::NOMBRES) - 1)];
                $apellido = self::APELLIDOS[mt_rand(0, count(self::APELLIDOS) - 1)];
            } while (isset($usados[$nombre . $apellido]));
            $usados[$nombre . $apellido] = true;

            do {
                $documento = (string) mt_rand(1000000000, 1199999999);
            } while (isset($usados[$documento]));
            $usados[$documento] = true;

            $alta = Membresia::sumarDias($hoy, -mt_rand(3, 230));
            $correo = self::slug($nombre) . '.' . self::slug($apellido) . '@example.com';
            $insertarSocio->execute([
                $documento,
                $nombre,
                $apellido,
                '3' . mt_rand(0, 2) . mt_rand(0, 9) . ' ' . mt_rand(100, 999) . ' ' . mt_rand(1000, 9999),
                mt_rand(1, 10) <= 7 ? $correo : null,
                Membresia::sumarDias($hoy, -mt_rand(16 * 365, 55 * 365)),
                $alta . ' 08:00:00',
            ]);
            $socioId = (int) $db->lastInsertId();

            // Uno de cada diez se inscribió y todavía no ha pagado.
            if (mt_rand(1, 10) === 1) {
                continue;
            }

            $periodos = self::historialDePagos($alta, $hoy, $planes);
            foreach ($periodos as [$plan, $inicio, $fin]) {
                $insertarPago->execute([
                    $socioId, $plan['id'], $plan['precio'], self::metodo(), $inicio, $inicio, $fin, $usuarioId,
                ]);
            }
            self::entradas($insertarEntrada, $socioId, $periodos, $hoy, $ahora);
        }

        $db->commit();
    }

    /** Simula renovaciones: unos renuevan a tiempo, otros se atrasan y algunos se retiran. */
    private static function historialDePagos(string $alta, string $hoy, array $planes): array
    {
        $periodos = [];
        $inicio = $alta;
        while ($inicio <= $hoy) {
            $plan = $planes[self::elegirPlan()];
            $fin = Membresia::sumarDias($inicio, $plan['dias'] - 1);
            $periodos[] = [$plan, $inicio, $fin];

            $suerte = mt_rand(1, 100);
            if ($suerte <= 12) {
                break; // se retiró
            }
            $inicio = Membresia::sumarDias($fin, $suerte <= 32 ? mt_rand(4, 35) : 1);
        }
        return $periodos;
    }

    private static function elegirPlan(): string
    {
        $n = mt_rand(1, 100);
        return match (true) {
            $n <= 58 => 'Mensual',
            $n <= 78 => 'Estudiante',
            $n <= 92 => 'Trimestral',
            $n <= 97 => 'Semestral',
            default => 'Pase de un día',
        };
    }

    private static function metodo(): string
    {
        $n = mt_rand(1, 100);
        return match (true) {
            $n <= 38 => 'efectivo',
            $n <= 68 => 'billetera',
            $n <= 86 => 'transferencia',
            default => 'tarjeta',
        };
    }

    /** Entradas de los últimos 30 días en los que la membresía estaba vigente. */
    private static function entradas(\PDOStatement $insertar, int $socioId, array $periodos, string $hoy, string $ahora): void
    {
        $constancia = mt_rand(25, 70); // probabilidad diaria de ir, en %
        for ($d = 29; $d >= 0; $d--) {
            $dia = Membresia::sumarDias($hoy, -$d);
            $cubierto = false;
            foreach ($periodos as [, $inicio, $fin]) {
                if ($dia >= $inicio && $dia <= $fin) {
                    $cubierto = true;
                    break;
                }
            }
            $esDomingo = date('w', strtotime($dia)) === '0';
            if (!$cubierto || mt_rand(1, 100) > ($esDomingo ? 12 : $constancia)) {
                continue;
            }
            $hora = sprintf('%02d:%02d:00', mt_rand(5, 20), mt_rand(0, 59));
            if ($d === 0 && $hora > $ahora) {
                continue;
            }
            $insertar->execute([$socioId, $dia . ' ' . $hora]);
        }
    }

    private static function slug(string $texto): string
    {
        $texto = strtr(mb_strtolower($texto), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', ' ' => '']);
        return preg_replace('/[^a-z]/', '', $texto);
    }
}
