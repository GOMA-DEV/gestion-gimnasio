<?php
/** @var string $titulo @var string $contenido */
$seccion = $seccion ?? '';
$usuario = App\Auth::usuario();
$menu = [
    'panel' => ['/', 'Panel', '<path d="M3 3h6v8H3zM11 3h6v5h-6zM11 10h6v7h-6zM3 13h6v4H3z"/>'],
    'asistencia' => ['/asistencia', 'Recepción', '<path d="M4 17V4.5L11 3v14M11 17h5V6h-5M8 10.5v1"/>'],
    'socios' => ['/socios', 'Socios', '<circle cx="7.5" cy="6.5" r="2.75"/><path d="M2.5 16.5c.6-3 2.5-4.5 5-4.5s4.4 1.5 5 4.5M13 4.2a2.6 2.6 0 0 1 0 5M14.5 12.3c1.6.5 2.6 1.9 3 4.2"/>'],
    'pagos' => ['/pagos', 'Pagos', '<rect x="2.5" y="5" width="15" height="10" rx="1.5"/><circle cx="10" cy="10" r="2.2"/><path d="M5.5 8v4M14.5 8v4"/>'],
    'planes' => ['/planes', 'Planes', '<path d="M4 3.5h12v13H4zM7 7.5h6M7 10.5h6M7 13.5h3.5"/>'],
];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> | <?= e(nombre_negocio()) ?></title>
  <meta name="robots" content="noindex">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..800&display=swap">
  <link rel="stylesheet" href="/assets/app.css">
  <script src="/assets/app.js" defer></script>
</head>
<body>
  <a class="saltar" href="#contenido">Saltar al contenido</a>
  <?php if (es_demo()): ?>
    <p class="barra-demo">Estás viendo una demo con datos ficticios. Los cambios se borran solos cuando el servidor se reinicia.</p>
  <?php endif; ?>

  <div class="shell">
    <aside class="sidebar">
      <a class="marca" href="/">
        <svg viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="16" r="15" fill="#1d5fbf"/><circle cx="16" cy="16" r="9.5" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="1.5"/><circle cx="16" cy="16" r="3.5" fill="#1e2329"/></svg>
        <span><?= e(nombre_negocio()) ?></span>
      </a>

      <nav aria-label="Secciones">
        <ul class="menu">
          <?php foreach ($menu as $clave => [$ruta, $texto, $icono]): ?>
            <li>
              <a href="<?= $ruta ?>"<?= $clave === $seccion ? ' aria-current="page"' : '' ?>>
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icono ?></svg>
                <?= e($texto) ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </nav>

      <?php if ($usuario !== null): ?>
        <div class="cuenta">
          <span class="cuenta-nombre"><?= e($usuario['nombre']) ?></span>
          <form method="post" action="/salir">
            <?= campo_csrf() ?>
            <button class="enlace-claro" type="submit">Cerrar sesión</button>
          </form>
        </div>
      <?php endif; ?>
    </aside>

    <main class="main" id="contenido">
      <?php foreach (tomar_flash() as $aviso): ?>
        <p class="aviso aviso--<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['mensaje']) ?></p>
      <?php endforeach; ?>
      <?= $contenido ?>
    </main>
  </div>

  <dialog class="confirmacion" id="confirmacion" aria-labelledby="confirmacion-texto">
    <form method="dialog">
      <p id="confirmacion-texto"></p>
      <div class="acciones">
        <button class="boton boton--peligro" value="si" type="submit">Sí, continuar</button>
        <button class="boton boton--secundario" value="no" type="submit" autofocus>Cancelar</button>
      </div>
    </form>
  </dialog>
</body>
</html>
