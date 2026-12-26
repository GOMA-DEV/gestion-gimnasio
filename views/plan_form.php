<?php
/** @var ?int $id @var array $datos @var array $errores */
$valor = fn (string $campo): string => e($datos[$campo] ?? '');
$precio = isset($datos['precio']) && is_numeric($datos['precio']) ? number_format((float) $datos['precio'], 0, ',', '.') : $valor('precio');
?>
<header class="encabezado">
  <div>
    <h1><?= $id === null ? 'Nuevo plan' : 'Editar plan' ?></h1>
    <p>La duración define hasta cuándo queda al día el socio que lo paga.</p>
  </div>
</header>

<form class="formulario" method="post" action="<?= $id === null ? '/planes' : '/planes/' . $id ?>" novalidate>
  <?= campo_csrf() ?>
  <?php if ($errores): ?>
    <p class="aviso aviso--error" role="alert">Revisa los campos marcados.</p>
  <?php endif; ?>
  <div class="campos">
    <div class="campo campo--ancho<?= isset($errores['nombre']) ? ' campo--error' : '' ?>">
      <label for="nombre">Nombre del plan</label>
      <input id="nombre" name="nombre" value="<?= $valor('nombre') ?>" maxlength="60" placeholder="Por ejemplo: Mensual" required>
      <?php if (isset($errores['nombre'])): ?><span class="error"><?= e($errores['nombre']) ?></span><?php endif; ?>
    </div>
    <div class="campo<?= isset($errores['duracion_dias']) ? ' campo--error' : '' ?>">
      <label for="duracion_dias">Duración en días</label>
      <input id="duracion_dias" name="duracion_dias" type="number" min="1" max="730" value="<?= $valor('duracion_dias') ?>" required>
      <?php if (isset($errores['duracion_dias'])): ?><span class="error"><?= e($errores['duracion_dias']) ?></span><?php else: ?><span class="ayuda">30 para un mes, 90 para tres meses.</span><?php endif; ?>
    </div>
    <div class="campo<?= isset($errores['precio']) ? ' campo--error' : '' ?>">
      <label for="precio">Precio en pesos</label>
      <input id="precio" name="precio" inputmode="numeric" value="<?= $precio ?>" placeholder="90.000" required>
      <?php if (isset($errores['precio'])): ?><span class="error"><?= e($errores['precio']) ?></span><?php endif; ?>
    </div>
    <div class="campo campo--ancho<?= isset($errores['descripcion']) ? ' campo--error' : '' ?>">
      <label for="descripcion">Descripción <span class="opcional">(opcional)</span></label>
      <input id="descripcion" name="descripcion" value="<?= $valor('descripcion') ?>" maxlength="160" placeholder="Qué incluye">
      <?php if (isset($errores['descripcion'])): ?><span class="error"><?= e($errores['descripcion']) ?></span><?php endif; ?>
    </div>
  </div>
  <div class="acciones">
    <button class="boton" type="submit"><?= $id === null ? 'Crear plan' : 'Guardar cambios' ?></button>
    <a class="boton boton--secundario" href="/planes">Cancelar</a>
  </div>
</form>
