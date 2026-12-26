<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOStatement;
use RuntimeException;

/** Conexión PDO a MySQL y utilidades de consulta. */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        return self::$pdo ??= self::conectar(self::nombreBase());
    }

    /**
     * Ejecuta una consulta preparada. Los enteros se envían como enteros,
     * así LIMIT y OFFSET funcionan con sentencias preparadas nativas.
     */
    public static function consulta(string $sql, array $parametros = []): PDOStatement
    {
        $sentencia = self::connection()->prepare($sql);
        foreach (array_values($parametros) as $i => $valor) {
            $tipo = match (true) {
                is_int($valor) => PDO::PARAM_INT,
                $valor === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $sentencia->bindValue($i + 1, $valor, $tipo);
        }
        $sentencia->execute();
        return $sentencia;
    }

    /** Crea las tablas y la vista que falten a partir de database/schema.sql. */
    public static function instalarEsquema(): void
    {
        $sql = (string) file_get_contents(BASE_PATH . '/database/schema.sql');
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (preg_split('/;\s*$/m', $sql) as $sentencia) {
            if (trim($sentencia) !== '') {
                self::connection()->exec($sentencia);
            }
        }
    }

    /** Crea la base de datos si no existe (útil en la demo y en instalaciones nuevas). */
    public static function crearBaseSiNoExiste(): void
    {
        $nombre = self::nombreBase();
        self::conectar(null)->exec(
            'CREATE DATABASE IF NOT EXISTS `' . $nombre . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
        );
    }

    private static function nombreBase(): string
    {
        $nombre = env('DB_NAME', 'gimnasio');
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $nombre)) {
            throw new RuntimeException('DB_NAME solo puede tener letras, números y guiones bajos.');
        }
        return $nombre;
    }

    private static function conectar(?string $base): PDO
    {
        $socket = env('DB_SOCKET');
        $dsn = $socket !== null
            ? 'mysql:unix_socket=' . $socket
            : 'mysql:host=' . env('DB_HOST', '127.0.0.1') . ';port=' . env('DB_PORT', '3306');
        $dsn .= ($base !== null ? ';dbname=' . $base : '') . ';charset=utf8mb4';

        $opciones = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];
        // Servicios administrados (por ejemplo TiDB Cloud o Aiven) exigen conexión cifrada.
        if (env('DB_SSL') === '1') {
            $atributo = class_exists(\Pdo\Mysql::class) ? \Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA;
            $opciones[$atributo] = env('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
        }

        $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), $opciones);
        // Fechas y horas en la zona del negocio, no en la del servidor.
        $pdo->exec("SET time_zone = '" . date('P') . "'");
        return $pdo;
    }
}
