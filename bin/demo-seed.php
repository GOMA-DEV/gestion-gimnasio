<?php

declare(strict_types=1);

// Prepara la base de la demo: esquema y datos ficticios si todavía está vacía.
// php bin/demo-seed.php

require __DIR__ . '/../app/bootstrap.php';

use App\Database;
use App\DemoSeeder;
use App\Models\Usuario;

Database::crearBaseSiNoExiste();
Database::instalarEsquema();

if (Usuario::contar() > 0) {
    echo 'La base ya tiene datos; no se cambió nada.' . PHP_EOL;
    exit(0);
}

DemoSeeder::sembrar(Database::connection(), hoy());
echo 'Datos de demostración cargados.' . PHP_EOL;
