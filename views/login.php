<?php $email = $email ?? ''; ?>
<h1>Iniciar sesión</h1>
<p class="subtitulo">Control de socios, pagos y entradas del gimnasio.</p>

<?php if (es_demo()): ?>
  <form class="demo-entrada" method="post" action="/demo">
    <?= campo_csrf() ?>
    <button class="boton boton--grande" type="submit">Entrar a la demo</button>
    <p class="ayuda">No necesitas cuenta. Los socios, pagos y entradas son ficticios.</p>
  </form>
  <p class="separador"><span>o con una cuenta del gimnasio</span></p>
<?php endif; ?>

<form method="post" action="/login" class="pila" novalidate>
  <?= campo_csrf() ?>
  <?php if (!empty($error)): ?>
    <p class="aviso aviso--error" role="alert"><?= e($error) ?></p>
  <?php endif; ?>
  <div class="campo">
    <label for="email">Correo</label>
    <input id="email" name="email" type="email" autocomplete="username" value="<?= e($email) ?>" required>
  </div>
  <div class="campo">
    <label for="clave">Contraseña</label>
    <input id="clave" name="clave" type="password" autocomplete="current-password" required>
  </div>
  <button class="boton <?= es_demo() ? 'boton--secundario' : '' ?>" type="submit">Entrar</button>
</form>
