<?php

declare(strict_types=1);

// Pruebas de las reglas de membresía. No necesitan base de datos.
// php tests/membresia_test.php

require __DIR__ . '/../app/bootstrap.php';

use App\Membresia;

$pruebas = [
    'sin pagos queda sin plan' => fn () => igual('sin_plan', Membresia::estado(null, '2026-12-26')),
    'vence hoy: por vencer y todavía puede entrar' => function () {
        igual('por_vencer', Membresia::estado('2026-12-26', '2026-12-26'));
        igual(true, Membresia::puedeEntrar('2026-12-26', '2026-12-26'));
    },
    'venció ayer: no puede entrar' => function () {
        igual('vencido', Membresia::estado('2026-12-25', '2026-12-26'));
        igual(false, Membresia::puedeEntrar('2026-12-25', '2026-12-26'));
    },
    'faltan 7 días: por vencer; 8 días: al día' => function () {
        igual('por_vencer', Membresia::estado('2027-01-02', '2026-12-26'));
        igual('al_dia', Membresia::estado('2027-01-03', '2026-12-26'));
    },
    'pago sin membresía vigente empieza el día del pago' => fn () => igual(
        ['2026-12-26', '2027-01-24'],
        Membresia::periodo(null, 30, '2026-12-26')
    ),
    'renovación anticipada empieza al día siguiente del vencimiento' => fn () => igual(
        ['2027-01-04', '2027-02-02'],
        Membresia::periodo('2027-01-03', 30, '2026-12-26')
    ),
    'si renueva el mismo día que vence, no pierde ese día' => fn () => igual(
        ['2026-12-27', '2027-01-25'],
        Membresia::periodo('2026-12-26', 30, '2026-12-26')
    ),
    'renovación tardía no cobra los días vencidos' => fn () => igual(
        ['2026-12-26', '2027-03-25'],
        Membresia::periodo('2026-11-30', 90, '2026-12-26')
    ),
    'pase de un día cubre solo ese día' => fn () => igual(
        ['2026-12-26', '2026-12-26'],
        Membresia::periodo(null, 1, '2026-12-26')
    ),
    'cruza febrero de año bisiesto' => fn () => igual(
        ['2028-02-15', '2028-03-15'],
        Membresia::periodo(null, 30, '2028-02-15')
    ),
    'días restantes, también negativos' => function () {
        igual(9, Membresia::diasRestantes('2027-01-04', '2026-12-26'));
        igual(-3, Membresia::diasRestantes('2026-12-23', '2026-12-26'));
        igual(null, Membresia::diasRestantes(null, '2026-12-26'));
    },
    'textos de vencimiento' => function () {
        igual('Vence hoy', Membresia::detalle('2026-12-26', '2026-12-26'));
        igual('Vence mañana', Membresia::detalle('2026-12-27', '2026-12-26'));
        igual('Vence en 5 días', Membresia::detalle('2026-12-31', '2026-12-26'));
        igual('Venció hace 1 día', Membresia::detalle('2026-12-25', '2026-12-26'));
    },
    'una duración de cero días es un error' => function () {
        try {
            Membresia::periodo(null, 0, '2026-12-26');
        } catch (InvalidArgumentException) {
            return;
        }
        throw new RuntimeException('Se esperaba InvalidArgumentException');
    },
];

function igual(mixed $esperado, mixed $obtenido): void
{
    if ($esperado !== $obtenido) {
        throw new RuntimeException('Se esperaba ' . var_export($esperado, true) . ' y se obtuvo ' . var_export($obtenido, true));
    }
}

$fallas = 0;
foreach ($pruebas as $nombre => $prueba) {
    try {
        $prueba();
        echo "  ok   {$nombre}\n";
    } catch (Throwable $error) {
        $fallas++;
        echo "  FALLA {$nombre}: {$error->getMessage()}\n";
    }
}

$total = count($pruebas);
echo PHP_EOL . ($fallas === 0 ? "Las {$total} pruebas pasaron." : "{$fallas} de {$total} pruebas fallaron.") . PHP_EOL;
exit($fallas === 0 ? 0 : 1);
