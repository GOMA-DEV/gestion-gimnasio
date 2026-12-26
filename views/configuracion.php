<?php
/** @var array $datos @var array $errores */
$valor = fn (string $campo): string => e($datos[$campo] ?? '');
?>
<h1>Crea la cuenta de administración</h1>
<p class="subtitulo">Es la primera vez que se abre el sistema. Con esta cuenta entrarás a partir de ahora.</p>

<form method="post" action="/configuracion-inicial" class="pila" novalidate>
  <?= campo_csrf() ?>
  <div class="campo<?= isset($errores['nombre']) ? ' campo--error' : '' ?>">
    <label for="nombre">Tu nombre</label>
    <input id="nombre" name="nombre" value="<?= $valor('nombre') ?>" autocomplete="name" required>
    <?php if (isset($errores['nombre'])): ?><span class="error"><?= e($errores['nombre']) ?></span><?php endif; ?>
  </div>
  <div class="campo<?= isset($errores['email']) ? ' campo--error' : '' ?>">
    <label for="email">Correo</label>
    <input id="email" name="email" type="email" value="<?= $valor('email') ?>" autocomplete="username" required>
    <?php if (isset($errores['email'])): ?><span class="error"><?= e($errores['email']) ?></span><?php endif; ?>
  </div>
  <div class="campo<?= isset($errores['clave']) ? ' campo--error' : '' ?>">
    <label for="clave">Contraseña</label>
    <input id="clave" name="clave" type="password" autocomplete="new-password" minlength="8" required>
    <?php if (isset($errores['clave'])): ?><span class="error"><?= e($errores['clave']) ?></span><?php else: ?><span class="ayuda">Mínimo 8 caracteres.</span><?php endif; ?>
  </div>
  <div class="campo<?= isset($errores['confirmacion']) ? ' campo--error' : '' ?>">
    <label for="confirmacion">Repite la contraseña</label>
    <input id="confirmacion" name="confirmacion" type="password" autocomplete="new-password" required>
    <?php if (isset($errores['confirmacion'])): ?><span class="error"><?= e($errores['confirmacion']) ?></span><?php endif; ?>
  </div>
  <button class="boton" type="submit">Crear cuenta y entrar</button>
</form>
