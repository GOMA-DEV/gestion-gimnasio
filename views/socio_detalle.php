<?php
/**
 * @var array $socio @var string $hoy @var array $pagos @var array $entradas @var int $entradasMes
 */
use App\Membresia;
use App\Models\Pago;

$estado = Membresia::estado($socio['vence'], $hoy);
$periodo = fn (string $inicio, string $fin): string => fecha($inicio, substr($inicio, 0, 4) !== substr($fin, 0, 4)) . ' al ' . fecha($fin);
$edad = $socio['fecha_nacimiento'] ? (new DateTimeImmutable($socio['fecha_nacimiento']))->diff(new DateTimeImmutable($hoy))->y : null;
?>
<header class="encabezado">
  <div>
    <p class="migas"><a href="/socios">Socios</a></p>
    <h1><?= e(nombre_completo($socio)) ?></h1>
    <p>Documento <?= e($socio['documento']) ?><?= $edad !== null ? ', ' . $edad . ' años' : '' ?>. Socio desde el <?= e(fecha($socio['creado_en'])) ?>.</p>
  </div>
  <div class="encabezado-acciones">
    <a class="boton boton--secundario" href="/socios/<?= (int) $socio['id'] ?>/editar">Editar datos</a>
    <a class="boton" href="/pagos/nuevo?socio=<?= (int) $socio['id'] ?>">Registrar pago</a>
  </div>
</header>

<section class="membresia membresia--<?= e($estado) ?>" aria-label="Membresía">
  <span class="disco disco--grande" aria-hidden="true"></span>
  <div>
    <p class="membresia-estado"><?= e(Membresia::ESTADOS[$estado]) ?></p>
    <p><?= e(Membresia::detalle($socio['vence'], $hoy)) ?><?= $socio['vence'] ? ' (' . e(fecha($socio['vence'])) . ')' : '' ?>.</p>
  </div>
  <dl class="membresia-datos">
    <div><dt>Entradas en 30 días</dt><dd><?= $entradasMes ?></dd></div>
    <div><dt>Pagos registrados</dt><dd><?= count($pagos) ?></dd></div>
  </dl>
</section>

<div class="paneles">
  <section class="panel" aria-labelledby="pagos-titulo">
    <div class="panel-cabeza">
      <h2 id="pagos-titulo">Pagos</h2>
    </div>
    <?php if (!$pagos): ?>
      <p class="vacio">Aún no tiene pagos. <a href="/pagos/nuevo?socio=<?= (int) $socio['id'] ?>">Registrar el primero</a></p>
    <?php else: ?>
      <div class="tabla-contenedor tabla-contenedor--plana">
        <table>
          <thead>
            <tr>
              <th scope="col">Plan</th>
              <th scope="col">Cubre</th>
              <th scope="col" class="numero">Valor</th>
              <th scope="col"><span class="solo-lectores">Acciones</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pagos as $pago): ?>
              <tr>
                <td><?= e($pago['plan']) ?><small class="tenue bloque">Pagó el <?= e(fecha($pago['fecha_pago'])) ?> (<?= e(Pago::METODOS[$pago['metodo']] ?? $pago['metodo']) ?>)</small></td>
                <td><?= e($periodo($pago['periodo_inicio'], $pago['periodo_fin'])) ?></td>
                <td class="numero"><?= dinero($pago['monto']) ?></td>
                <td class="numero">
                  <form method="post" action="/pagos/<?= (int) $pago['id'] ?>/anular" data-confirmar="¿Anular el pago de <?= e(dinero($pago['monto'])) ?> del <?= e(fecha($pago['fecha_pago'])) ?>? El vencimiento se recalculará.">
                    <?= campo_csrf() ?>
                    <input type="hidden" name="volver" value="socio">
                    <button class="enlace-peligro" type="submit">Anular</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <div>
    <section class="panel" aria-labelledby="contacto-titulo">
      <div class="panel-cabeza"><h2 id="contacto-titulo">Contacto</h2></div>
      <dl class="ficha">
        <div><dt>Teléfono</dt><dd><?= $socio['telefono'] ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $socio['telefono'])) . '">' . e($socio['telefono']) . '</a>' : '<span class="tenue">Sin registrar</span>' ?></dd></div>
        <div><dt>Correo</dt><dd><?= $socio['email'] ? e($socio['email']) : '<span class="tenue">Sin registrar</span>' ?></dd></div>
        <?php if ($socio['notas']): ?>
          <div><dt>Notas</dt><dd><?= nl2br(e($socio['notas'])) ?></dd></div>
        <?php endif; ?>
      </dl>
    </section>

    <section class="panel" aria-labelledby="entradas-titulo">
      <div class="panel-cabeza"><h2 id="entradas-titulo">Últimas entradas</h2></div>
      <?php if (!$entradas): ?>
        <p class="vacio">Sin entradas registradas.</p>
      <?php else: ?>
        <ul class="lista lista--compacta">
          <?php foreach ($entradas as $entrada): ?>
            <li><span><?= e(ucfirst(fecha_larga($entrada))) ?></span><span class="hora"><?= e(hora($entrada)) ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <form class="zona-peligro" method="post" action="/socios/<?= (int) $socio['id'] ?>/eliminar" data-confirmar="¿Eliminar a <?= e(nombre_completo($socio)) ?>? Esta acción no se puede deshacer.">
      <?= campo_csrf() ?>
      <button class="enlace-peligro" type="submit">Eliminar socio</button>
      <?php if ($pagos): ?><span class="ayuda">Solo se puede eliminar si no tiene pagos.</span><?php endif; ?>
    </form>
  </div>
</div>
