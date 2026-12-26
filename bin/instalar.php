<?php

declare(strict_types=1);

// Crea la base de datos y las tablas que falten: php bin/instalar.php

require __DIR__ . '/../app/bootstrap.php';

App\Database::crearBaseSiNoExiste();
App\Database::instalarEsquema();

echo 'Base de datos lista. Abre la aplicación para crear la primera cuenta.' . PHP_EOL;
