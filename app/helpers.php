<?php

declare(strict_types=1);

// Funciones de apoyo para controladores y vistas.

const MESES_CORTOS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

/* ---------- Configuración ---------- */

function env(string $clave, ?string $porDefecto = null): ?string
{
    $valor = getenv($clave);
    return ($valor === false || $valor === '') ? $porDefecto : $valor;
}

function es_demo(): bool
{
    return env('APP_DEMO') === '1';
}

function modo_depuracion(): bool
{
    return env('APP_DEBUG') === '1';
}

function nombre_negocio(): string
{
    return env('APP_NAME', es_demo() ? 'Gimnasio Demo' : 'Mi gimnasio');
}

/* ---------- Respuesta ---------- */

function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirigir(string $ruta): never
{
    header('Location: ' . $ruta, true, 303);
    exit;
}

function render(string $__vista, array $__datos = []): string
{
    extract($__datos, EXTR_SKIP);
    ob_start();
    try {
        require BASE_PATH . '/views/' . $__vista . '.php';
    } catch (Throwable $error) {
        ob_end_clean();
        throw $error;
    }
    return (string) ob_get_clean();
}

/** Muestra una vista dentro del diseño con menú (o el diseño indicado). */
function pagina(string $vista, array $datos = [], string $diseno = 'layout', int $estado = 200): void
{
    http_response_code($estado);
    $datos['contenido'] = render($vista, $datos);
    echo render($diseno, $datos);
}

function abortar(int $codigo, string $mensaje = 'La página que buscas no existe.'): never
{
    http_response_code($codigo);
    echo render('error', ['titulo' => 'Error ' . $codigo, 'codigo' => $codigo, 'mensaje' => $mensaje]);
    exit;
}

/* ---------- Petición ---------- */

function entrada(string $clave, string $porDefecto = ''): string
{
    $valor = $_POST[$clave] ?? $_GET[$clave] ?? $porDefecto;
    return is_string($valor) ? trim($valor) : $porDefecto;
}

/** Convierte "90.000", "$ 90000" o "90000" en un número. Devuelve null si no es un valor válido. */
function a_numero(string $texto): ?float
{
    $limpio = str_replace(['$', ' ', '.'], '', $texto);
    $limpio = str_replace(',', '.', $limpio);
    return is_numeric($limpio) ? (float) $limpio : null;
}

function fecha_valida(string $texto): bool
{
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
    return $fecha !== false && $fecha->format('Y-m-d') === $texto;
}

/* ---------- Sesión, mensajes y CSRF ---------- */

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function tomar_flash(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensajes;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verificar_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        abortar(419, 'La página estuvo abierta mucho tiempo. Vuelve a cargarla e inténtalo de nuevo.');
    }
}

/* ---------- Formato ---------- */

function hoy(): string
{
    return date('Y-m-d');
}

function dinero(float|int|string|null $valor): string
{
    return '$ ' . number_format((float) $valor, 0, ',', '.');
}

/** Cifra corta para ejes y resúmenes: 850 mil, 1,2 M. */
function dinero_corto(float $valor): string
{
    if ($valor >= 1_000_000) {
        return '$ ' . rtrim(rtrim(number_format($valor / 1_000_000, 2, ',', '.'), '0'), ',') . ' M';
    }
    if ($valor >= 1_000) {
        return '$ ' . number_format($valor / 1_000, 0, ',', '.') . ' mil';
    }
    return dinero($valor);
}

function fecha(?string $iso, bool $conAnio = true): string
{
    if ($iso === null || $iso === '') {
        return '';
    }
    $t = strtotime($iso);
    $texto = date('j', $t) . ' ' . MESES_CORTOS[(int) date('n', $t) - 1];
    return $conAnio ? $texto . ' ' . date('Y', $t) : $texto;
}

function fecha_larga(string $iso): string
{
    $t = strtotime($iso);
    return DIAS[(int) date('w', $t)] . ' ' . date('j', $t) . ' de ' . MESES[(int) date('n', $t) - 1];
}

function hora(string $iso): string
{
    $t = strtotime($iso);
    return date('g:i', $t) . (date('H', $t) < 12 ? ' a. m.' : ' p. m.');
}

function nombre_mes(string $mes, bool $corto = false): string
{
    [$anio, $numero] = array_map('intval', explode('-', $mes));
    return $corto ? MESES_CORTOS[$numero - 1] : MESES[$numero - 1] . ' ' . $anio;
}

function nombre_completo(array $socio): string
{
    return $socio['nombre'] . ' ' . $socio['apellido'];
}

/** Etiqueta del estado de la membresía con su marca de color (un disco de pesas). */
function estado_membresia(string $estado): string
{
    $texto = App\Membresia::ESTADOS[$estado] ?? $estado;
    return '<span class="estado estado--' . e($estado) . '"><span class="disco" aria-hidden="true"></span>' . e($texto) . '</span>';
}

function plural(int $n, string $singular, string $plural): string
{
    return number_format($n, 0, ',', '.') . ' ' . ($n === 1 ? $singular : $plural);
}
