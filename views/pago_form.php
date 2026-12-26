<?php
/** @var array $datos @var array $errores @var array $socios @var array $planes @var string $hoy */
use App\Models\Pago;

$elegido = (int) ($datos['socio_id'] ?? 0);
$planElegido = (int) ($datos['plan_id'] ?? 0);
$error = fn (string $campo): string => isset($errores[$campo]) ? '<span class="error">' . e($errores[$campo]) . '</span>' : '';
$clase = fn (string $campo): string => 'campo' . (isset($errores[$campo]) ? ' campo--error' : '');
?>
<header class="encabezado">
  <div>
    <h1>Registrar pago</h1>
    <p>Si la membresía sigue vigente, el plan nuevo empieza cuando termina el actual.</p>
  </div>
</header>

<?php if (!$planes): ?>
  <div class="panel vacio-grande">
    <p>No hay planes disponibles. Crea o activa un plan antes de registrar pagos.</p>
    <a class="boton" href="/planes">Ir a planes</a>
  </div>
<?php else: ?>
  <form class="formulario" method="post" action="/pagos" data-pago novalidate>
    <?= campo_csrf() ?>
    <?php if ($errores): ?>
      <p class="aviso aviso--error" role="alert">Revisa los campos marcados.</p>
    <?php endif; ?>
    <div class="campos">
      <div class="<?= $clase('socio_id') ?> campo--ancho">
        <label for="socio_id">Socio</label>
        <select id="socio_id" name="socio_id" required>
          <option value="">Elige un socio</option>
          <?php foreach ($socios as $socio): ?>
            <option value="<?= (int) $socio['id'] ?>" data-vence="<?= e($socio['vence'] ?? '') ?>"<?= (int) $socio['id'] === $elegido ? ' selected' : '' ?>>
              <?= e($socio['apellido'] . ', ' . $socio['nombre'] . ' (' . $socio['documento'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?= $error('socio_id') ?>
      </div>

      <div class="<?= $clase('plan_id') ?>">
        <label for="plan_id">Plan</label>
        <select id="plan_id" name="plan_id" required>
          <option value="">Elige un plan</option>
          <?php foreach ($planes as $plan): ?>
            <option value="<?= (int) $plan['id'] ?>" data-dias="<?= (int) $plan['duracion_dias'] ?>" data-precio="<?= (int) round((float) $plan['precio']) ?>"<?= (int) $plan['id'] === $planElegido ? ' selected' : '' ?>>
              <?= e($plan['nombre'] . ' (' . plural((int) $plan['duracion_dias'], 'día', 'días') . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?= $error('plan_id') ?>
      </div>

      <div class="<?= $clase('monto') ?>">
        <label for="monto">Valor recibido</label>
        <input id="monto" name="monto" inputmode="numeric" value="<?= e($datos['monto'] ?? '') ?>" placeholder="90.000" required>
        <?= $error('monto') ?: '<span class="ayuda">Se llena con el precio del plan; cámbialo si hubo descuento.</span>' ?>
      </div>

      <div class="<?= $clase('metodo') ?>">
        <label for="metodo">Método de pago</label>
        <select id="metodo" name="metodo" required>
          <?php foreach (Pago::METODOS as $clave => $texto): ?>
            <option value="<?= e($clave) ?>"<?= ($datos['metodo'] ?? '') === $clave ? ' selected' : '' ?>><?= e($texto) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $error('metodo') ?>
      </div>

      <div class="<?= $clase('fecha_pago') ?>">
        <label for="fecha_pago">Fecha del pago</label>
        <input id="fecha_pago" name="fecha_pago" type="date" max="<?= e($hoy) ?>" value="<?= e($datos['fecha_pago'] ?? $hoy) ?>" required>
        <?= $error('fecha_pago') ?>
      </div>
    </div>

    <p class="vista-previa" data-vista-previa aria-live="polite" hidden></p>

    <div class="acciones">
      <button class="boton" type="submit">Registrar pago</button>
      <a class="boton boton--secundario" href="<?= $elegido ? '/socios/' . $elegido : '/pagos' ?>">Cancelar</a>
    </div>
  </form>
<?php endif; ?>
