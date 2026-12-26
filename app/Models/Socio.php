<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;
use App\Membresia;

/** Socios del gimnasio y el estado de su membresía. */
final class Socio
{
    public const POR_PAGINA = 15;

    private const COLUMNAS = 's.id, s.documento, s.nombre, s.apellido, s.telefono, s.email, s.fecha_nacimiento, s.notas, s.creado_en, m.vence';

    public static function buscar(int $id): ?array
    {
        return Database::consulta(
            'SELECT ' . self::COLUMNAS . '
             FROM socios s LEFT JOIN vista_membresias m ON m.socio_id = s.id
             WHERE s.id = ?',
            [$id]
        )->fetch() ?: null;
    }

    /**
     * Lista paginada con búsqueda por nombre o documento y filtro por estado.
     *
     * @return array{filas: list<array>, total: int, paginas: int, pagina: int}
     */
    public static function listar(string $busqueda, string $estado, int $pagina, string $hoy): array
    {
        $parametros = [];
        $condiciones = self::condicionesBusqueda($busqueda, $parametros);
        $condicionEstado = self::condicionEstado($estado, $hoy, $parametros);
        if ($condicionEstado !== '') {
            $condiciones[] = $condicionEstado;
        }
        $where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';
        $desde = 'FROM socios s LEFT JOIN vista_membresias m ON m.socio_id = s.id ' . $where;

        $total = (int) Database::consulta('SELECT COUNT(*) ' . $desde, $parametros)->fetchColumn();
        $paginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min(max(1, $pagina), $paginas);

        $filas = Database::consulta(
            'SELECT ' . self::COLUMNAS . ' ' . $desde . ' ORDER BY s.apellido, s.nombre LIMIT ? OFFSET ?',
            [...$parametros, self::POR_PAGINA, ($pagina - 1) * self::POR_PAGINA]
        )->fetchAll();

        return ['filas' => $filas, 'total' => $total, 'paginas' => $paginas, 'pagina' => $pagina];
    }

    /** Coincidencias para la recepción: documento exacto primero, luego por nombre. Incluye la entrada de hoy, si la hay. */
    public static function paraRecepcion(string $busqueda, string $hoy): array
    {
        $parametros = [];
        $condiciones = self::condicionesBusqueda($busqueda, $parametros);
        if (!$condiciones) {
            return [];
        }
        return Database::consulta(
            'SELECT ' . self::COLUMNAS . ',
                (SELECT MIN(a.entrada) FROM asistencias a WHERE a.socio_id = s.id AND a.entrada >= ?) AS entrada_hoy
             FROM socios s LEFT JOIN vista_membresias m ON m.socio_id = s.id
             WHERE ' . implode(' AND ', $condiciones) . '
             ORDER BY (s.documento = ?) DESC, s.apellido, s.nombre
             LIMIT 8',
            [$hoy . ' 00:00:00', ...$parametros, $busqueda]
        )->fetchAll();
    }

    /** Todos los socios para elegir en un formulario, con su vencimiento actual. */
    public static function opciones(): array
    {
        return Database::consulta(
            'SELECT s.id, s.nombre, s.apellido, s.documento, m.vence
             FROM socios s LEFT JOIN vista_membresias m ON m.socio_id = s.id
             ORDER BY s.apellido, s.nombre'
        )->fetchAll();
    }

    /** Cuántos socios hay en cada estado. */
    public static function resumenEstados(string $hoy): array
    {
        $aviso = Membresia::sumarDias($hoy, Membresia::DIAS_AVISO);
        $fila = Database::consulta(
            'SELECT
                COUNT(*) AS total,
                COALESCE(SUM(m.vence > ?), 0) AS al_dia,
                COALESCE(SUM(m.vence BETWEEN ? AND ?), 0) AS por_vencer,
                COALESCE(SUM(m.vence < ?), 0) AS vencido,
                COALESCE(SUM(m.vence IS NULL), 0) AS sin_plan
             FROM socios s LEFT JOIN vista_membresias m ON m.socio_id = s.id',
            [$aviso, $hoy, $aviso, $hoy]
        )->fetch();
        return array_map('intval', $fila);
    }

    public static function porVencer(string $hoy, int $limite = 8): array
    {
        return Database::consulta(
            'SELECT s.id, s.nombre, s.apellido, s.telefono, m.vence
             FROM socios s JOIN vista_membresias m ON m.socio_id = s.id
             WHERE m.vence BETWEEN ? AND ?
             ORDER BY m.vence, s.apellido
             LIMIT ?',
            [$hoy, Membresia::sumarDias($hoy, Membresia::DIAS_AVISO), $limite]
        )->fetchAll();
    }

    public static function crear(array $datos): int
    {
        Database::consulta(
            'INSERT INTO socios (documento, nombre, apellido, telefono, email, fecha_nacimiento, notas)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            self::valores($datos)
        );
        return (int) Database::connection()->lastInsertId();
    }

    public static function actualizar(int $id, array $datos): void
    {
        Database::consulta(
            'UPDATE socios SET documento = ?, nombre = ?, apellido = ?, telefono = ?, email = ?,
                fecha_nacimiento = ?, notas = ?
             WHERE id = ?',
            [...self::valores($datos), $id]
        );
    }

    /** Solo se eliminan socios sin pagos: el historial de caja no se borra. */
    public static function eliminar(int $id): bool
    {
        $pagos = (int) Database::consulta('SELECT COUNT(*) FROM pagos WHERE socio_id = ?', [$id])->fetchColumn();
        if ($pagos > 0) {
            return false;
        }
        Database::consulta('DELETE FROM socios WHERE id = ?', [$id]);
        return true;
    }

    /** @return array{0: array, 1: array<string, string>} [datos, errores] */
    public static function validar(array $entrada, ?int $id = null): array
    {
        $texto = fn (string $campo): string => trim((string) ($entrada[$campo] ?? ''));
        $datos = [
            'documento' => preg_replace('/[\s.]/', '', $texto('documento')),
            'nombre' => $texto('nombre'),
            'apellido' => $texto('apellido'),
            'telefono' => $texto('telefono'),
            'email' => mb_strtolower($texto('email')),
            'fecha_nacimiento' => $texto('fecha_nacimiento'),
            'notas' => $texto('notas'),
        ];
        $errores = [];

        if (!preg_match('/^[A-Za-z0-9-]{5,20}$/', $datos['documento'])) {
            $errores['documento'] = 'Escribe el documento sin espacios (entre 5 y 20 caracteres).';
        } elseif (self::documentoEnUso($datos['documento'], $id)) {
            $errores['documento'] = 'Ya hay un socio con ese documento.';
        }
        foreach (['nombre' => 'el nombre', 'apellido' => 'el apellido'] as $campo => $nombre) {
            if (mb_strlen($datos[$campo]) < 2 || mb_strlen($datos[$campo]) > 60) {
                $errores[$campo] = 'Escribe ' . $nombre . ' (entre 2 y 60 caracteres).';
            }
        }
        if ($datos['telefono'] !== '' && !preg_match('/^[0-9 +()-]{7,20}$/', $datos['telefono'])) {
            $errores['telefono'] = 'Escribe un teléfono válido.';
        }
        if ($datos['email'] !== '' && (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($datos['email']) > 120)) {
            $errores['email'] = 'Escribe un correo válido o deja el campo vacío.';
        }
        if ($datos['fecha_nacimiento'] !== ''
            && (!fecha_valida($datos['fecha_nacimiento']) || $datos['fecha_nacimiento'] > hoy() || $datos['fecha_nacimiento'] < '1900-01-01')) {
            $errores['fecha_nacimiento'] = 'Revisa la fecha de nacimiento.';
        }
        if (mb_strlen($datos['notas']) > 255) {
            $errores['notas'] = 'Las notas admiten hasta 255 caracteres.';
        }
        return [$datos, $errores];
    }

    private static function documentoEnUso(string $documento, ?int $excepto): bool
    {
        return (bool) Database::consulta(
            'SELECT COUNT(*) FROM socios WHERE documento = ? AND id <> ?',
            [$documento, $excepto ?? 0]
        )->fetchColumn();
    }

    private static function valores(array $datos): array
    {
        $opcional = fn (string $campo): ?string => $datos[$campo] === '' ? null : $datos[$campo];
        return [
            $datos['documento'], $datos['nombre'], $datos['apellido'],
            $opcional('telefono'), $opcional('email'), $opcional('fecha_nacimiento'), $opcional('notas'),
        ];
    }

    /** Cada palabra buscada debe aparecer en el nombre, el apellido o el documento. */
    private static function condicionesBusqueda(string $busqueda, array &$parametros): array
    {
        $condiciones = [];
        $palabras = preg_split('/\s+/', trim($busqueda), -1, PREG_SPLIT_NO_EMPTY);
        foreach (array_slice($palabras, 0, 5) as $palabra) {
            $patron = '%' . addcslashes($palabra, '%_\\') . '%';
            $condiciones[] = '(s.nombre LIKE ? OR s.apellido LIKE ? OR s.documento LIKE ?)';
            array_push($parametros, $patron, $patron, $patron);
        }
        return $condiciones;
    }

    private static function condicionEstado(string $estado, string $hoy, array &$parametros): string
    {
        $aviso = Membresia::sumarDias($hoy, Membresia::DIAS_AVISO);
        switch ($estado) {
            case 'al_dia':
                $parametros[] = $aviso;
                return 'm.vence > ?';
            case 'por_vencer':
                array_push($parametros, $hoy, $aviso);
                return 'm.vence BETWEEN ? AND ?';
            case 'vencido':
                $parametros[] = $hoy;
                return 'm.vence < ?';
            case 'sin_plan':
                return 'm.vence IS NULL';
            default:
                return '';
        }
    }
}
