<?php /** @var string $titulo @var string $contenido */ ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> | <?= e(nombre_negocio()) ?></title>
  <meta name="description" content="Sistema de gestión para gimnasios: socios, planes, pagos y control de entradas. Hecho en PHP y MySQL.">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..800&display=swap">
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="acceso">
  <main class="acceso-caja">
    <p class="marca marca--oscura">
      <svg viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="16" r="15" fill="#1d5fbf"/><circle cx="16" cy="16" r="9.5" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="1.5"/><circle cx="16" cy="16" r="3.5" fill="#eef0f3"/></svg>
      <span><?= e(nombre_negocio()) ?></span>
    </p>
    <?php foreach (tomar_flash() as $aviso): ?>
      <p class="aviso aviso--<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['mensaje']) ?></p>
    <?php endforeach; ?>
    <?= $contenido ?>
  </main>
</body>
</html>
