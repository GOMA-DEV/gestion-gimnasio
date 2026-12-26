<?php /** @var int $codigo @var string $mensaje @var string $titulo */ ?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?></title>
  <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="acceso">
  <main class="acceso-caja">
    <p class="codigo-error"><?= (int) $codigo ?></p>
    <h1><?= $codigo === 404 ? 'No encontramos esa página' : e($titulo) ?></h1>
    <p class="subtitulo"><?= e($mensaje) ?></p>
    <p><a class="boton" href="/">Ir al panel</a></p>
  </main>
</body>
</html>
