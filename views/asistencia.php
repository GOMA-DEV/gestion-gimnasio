<?php
/**
 * @var string $busqueda @var array $coincidencias @var ?array $resultado
 * @var array $entradas @var int $total @var string $hoy
 */
use App\Membresia;
?>
<header class="encabezado">
  <div>
    <h1>Recepción</h1>
    <p>Busca al socio por documento o nombre y registra su entrada.</p>
  </div>
</header>

<?php if ($resultado !== null): ?>
  <?php
    $estadoResultado = match ($resultado['tipo']) {
        'permitida' => Membresia::estado($resultado['vence'], $hoy),
        'repetida' => 'al_dia',
        default => $resultado['vence'] ? 'vencido' : 'sin_plan',
    };
  ?>
  <section class="resultado resultado--<?= e($resultado['tipo']) ?> membresia--<?= e($estadoResultado) ?>" role="status" aria-live="polite">
    <span class="disco disco--grande" aria-hidden="true"></span>
    <div>
      <?php if ($resultado['tipo'] === 'permitida'): ?>
        <h2>Puede entrar</h2>
        <p><strong><?= e($resultado['nombre']) ?></strong>. <?= e(Membresia::detalle($resultado['vence'], $hoy)) ?> (<?= e(fecha($resultado['vence'])) ?>).</p>
      <?php elseif ($resultado['tipo'] === 'repetida'): ?>
        <h2>Ya había entrado hoy</h2>
        <p><strong><?= e($resultado['nombre']) ?></strong> registró su entrada a las <?= e(hora($resultado['previa'])) ?>. No se contó de nuevo.</p>
      <?php else: ?>
        <h2>No puede entrar</h2>
        <p><strong><?= e($resultado['nombre']) ?></strong>. <?= $resultado['vence'] ? 'Su membresía venció el ' . e(fecha($resultado['vence'])) . '.' : 'Todavía no ha pagado ningún plan.' ?> Registra un pago para habilitar la entrada.</p>
      <?php endif; ?>
    </div>
    <?php if ($resultado['tipo'] === 'denegada'): ?>
      <a class="boton" href="/pagos/nuevo?socio=<?= (int) $resultado['socio_id'] ?>">Registrar pago</a>
    <?php else: ?>
      <a class="boton boton--secundario" href="/socios/<?= (int) $resultado['socio_id'] ?>">Ver socio</a>
    <?php endif; ?>
  </section>
<?php endif; ?>

<div class="recepcion">
  <section>
    <form class="buscador" method="get" action="/asistencia" role="search">
      <label class="solo-lectores" for="q">Documento o nombre del socio</label>
      <input id="q" name="q" type="search" value="<?= e($busqueda) ?>" placeholder="Documento o nombre" autocomplete="off" autofocus data-seleccionar>
      <button class="boton" type="submit">Buscar</button>
    </form>

    <?php if ($busqueda !== ''): ?>
      <?php if (!$coincidencias): ?>
        <div class="panel vacio-grande">
          <p>No encontramos a nadie con «<?= e($busqueda) ?>».</p>
          <a class="boton boton--secundario" href="/socios/nuevo">Registrar socio nuevo</a>
        </div>
      <?php else: ?>
        <ul class="coincidencias">
          <?php foreach ($coincidencias as $socio): ?>
            <?php $estado = Membresia::estado($socio['vence'], $hoy); ?>
            <li>
              <div>
                <a class="fila-enlace" href="/socios/<?= (int) $socio['id'] ?>"><?= e(nombre_completo($socio)) ?></a>
                <small class="tenue bloque">Documento <?= e($socio['documento']) ?></small>
              </div>
              <div class="coincidencia-estado">
                <?= estado_membresia($estado) ?>
                <small class="tenue bloque"><?= e(Membresia::detalle($socio['vence'], $hoy)) ?></small>
              </div>
              <?php if ($socio['entrada_hoy'] !== null): ?>
                <p class="ya-entro">Entró a las <?= e(hora($socio['entrada_hoy'])) ?></p>
              <?php elseif (Membresia::puedeEntrar($socio['vence'], $hoy)): ?>
                <form method="post" action="/asistencia">
                  <?= campo_csrf() ?>
                  <input type="hidden" name="socio_id" value="<?= (int) $socio['id'] ?>">
                  <input type="hidden" name="q" value="<?= e($busqueda) ?>">
                  <button class="boton" type="submit">Registrar entrada</button>
                </form>
              <?php else: ?>
                <a class="boton boton--secundario" href="/pagos/nuevo?socio=<?= (int) $socio['id'] ?>">Registrar pago</a>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    <?php endif; ?>
  </section>

  <section class="panel" aria-labelledby="hoy-titulo">
    <div class="panel-cabeza">
      <h2 id="hoy-titulo">Entradas de hoy</h2>
      <span class="contador"><?= $total ?></span>
    </div>
    <?php if (!$entradas): ?>
      <p class="vacio">Todavía no ha entrado nadie hoy.</p>
    <?php else: ?>
      <ul class="lista lista--compacta">
        <?php foreach ($entradas as $entrada): ?>
          <li>
            <a class="fila-enlace" href="/socios/<?= (int) $entrada['id'] ?>"><?= e(nombre_completo($entrada)) ?></a>
            <span class="hora"><?= e(hora($entrada['entrada'])) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
