<?php
/** @var ?int $id @var array $datos @var array $errores */
$valor = fn (string $campo): string => e($datos[$campo] ?? '');
$campo = function (string $nombre, string $etiqueta, string $tipo = 'text', array $extra = []) use ($valor, $errores): string {
    $error = $errores[$nombre] ?? null;
    $atributos = '';
    foreach ($extra as $clave => $v) {
        $atributos .= $v === true ? ' ' . $clave : ' ' . $clave . '="' . e($v) . '"';
    }
    $opcional = !isset($extra['required']) ? ' <span class="opcional">(opcional)</span>' : '';
    return '<div class="campo' . ($error ? ' campo--error' : '') . '">'
        . '<label for="' . $nombre . '">' . e($etiqueta) . $opcional . '</label>'
        . '<input id="' . $nombre . '" name="' . $nombre . '" type="' . $tipo . '" value="' . $valor($nombre) . '"' . $atributos
        . ($error ? ' aria-invalid="true" aria-describedby="' . $nombre . '-error"' : '') . '>'
        . ($error ? '<span class="error" id="' . $nombre . '-error">' . e($error) . '</span>' : '')
        . '</div>';
};
?>
<header class="encabezado">
  <div>
    <h1><?= $id === null ? 'Nuevo socio' : 'Editar socio' ?></h1>
    <p><?= $id === null ? 'Después de guardarlo podrás registrar su primer pago.' : 'Los cambios no afectan sus pagos ni sus entradas.' ?></p>
  </div>
</header>

<form class="formulario" method="post" action="<?= $id === null ? '/socios' : '/socios/' . $id ?>" novalidate>
  <?= campo_csrf() ?>
  <?php if ($errores): ?>
    <p class="aviso aviso--error" role="alert">Revisa los campos marcados.</p>
  <?php endif; ?>
  <div class="campos">
    <?= $campo('nombre', 'Nombre', 'text', ['required' => true, 'maxlength' => 60, 'autocomplete' => 'off']) ?>
    <?= $campo('apellido', 'Apellido', 'text', ['required' => true, 'maxlength' => 60, 'autocomplete' => 'off']) ?>
    <?= $campo('documento', 'Documento de identidad', 'text', ['required' => true, 'maxlength' => 20, 'inputmode' => 'numeric']) ?>
    <?= $campo('fecha_nacimiento', 'Fecha de nacimiento', 'date', ['max' => hoy()]) ?>
    <?= $campo('telefono', 'Teléfono', 'tel', ['maxlength' => 20]) ?>
    <?= $campo('email', 'Correo', 'email', ['maxlength' => 120]) ?>
    <div class="campo campo--ancho<?= isset($errores['notas']) ? ' campo--error' : '' ?>">
      <label for="notas">Notas <span class="opcional">(opcional)</span></label>
      <textarea id="notas" name="notas" maxlength="255" placeholder="Lesiones, objetivos o cualquier dato útil para el entrenador"><?= $valor('notas') ?></textarea>
      <?php if (isset($errores['notas'])): ?><span class="error"><?= e($errores['notas']) ?></span><?php endif; ?>
    </div>
  </div>
  <div class="acciones">
    <button class="boton" type="submit"><?= $id === null ? 'Guardar socio' : 'Guardar cambios' ?></button>
    <a class="boton boton--secundario" href="<?= $id === null ? '/socios' : '/socios/' . $id ?>">Cancelar</a>
  </div>
</form>
