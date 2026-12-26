<?php
/** @var string $mes @var string $mesActual @var array $pagos @var array $resumen */
use App\Models\Pago;

$anterior = date('Y-m', strtotime($mes . '-01 -1 month'));
$siguiente = date('Y-m', strtotime($mes . '-01 +1 month'));
?>
<header class="encabezado">
  <div>
    <h1>Pagos de <?= e(nombre_mes($mes)) ?></h1>
    <p><?= plural($resumen['cantidad'], 'pago', 'pagos') ?> por <?= dinero($resumen['total']) ?>.</p>
  </div>
  <div class="encabezado-acciones">
    <a class="boton boton--secundario" href="/pagos/exportar?mes=<?= e($mes) ?>">Descargar CSV</a>
    <a class="boton" href="/pagos/nuevo">Registrar pago</a>
  </div>
</header>

<form class="filtros" method="get" action="/pagos">
  <a class="boton boton--secundario boton--chico" href="/pagos?mes=<?= e($anterior) ?>">Mes anterior</a>
  <div class="campo campo--en-linea">
    <label for="mes">Mes</label>
    <input id="mes" name="mes" type="month" value="<?= e($mes) ?>" max="<?= e($mesActual) ?>" data-enviar-al-cambiar>
  </div>
  <?php if ($siguiente <= $mesActual): ?>
    <a class="boton boton--secundario boton--chico" href="/pagos?mes=<?= e($siguiente) ?>">Mes siguiente</a>
  <?php endif; ?>
  <noscript><button class="boton boton--secundario boton--chico" type="submit">Ver</button></noscript>
</form>

<?php if ($resumen['metodos']): ?>
  <section class="metodos" aria-label="Recaudo por método de pago">
    <?php foreach ($resumen['metodos'] as $fila): ?>
      <div class="metodo">
        <p class="dato-etiqueta"><?= e(Pago::METODOS[$fila['metodo']] ?? $fila['metodo']) ?></p>
        <p class="metodo-valor"><?= dinero($fila['total']) ?></p>
        <p class="dato-nota"><?= plural((int) $fila['cantidad'], 'pago', 'pagos') ?></p>
      </div>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<?php if (!$pagos): ?>
  <div class="panel vacio-grande">
    <p>No hay pagos registrados en <?= e(nombre_mes($mes)) ?>.</p>
    <a class="boton" href="/pagos/nuevo">Registrar un pago</a>
  </div>
<?php else: ?>
  <div class="tabla-contenedor">
    <table>
      <thead>
        <tr>
          <th scope="col">Fecha</th>
          <th scope="col">Socio</th>
          <th scope="col">Plan</th>
          <th scope="col" class="col-opcional">Cubre hasta</th>
          <th scope="col" class="col-opcional">Método</th>
          <th scope="col" class="numero">Valor</th>
          <th scope="col"><span class="solo-lectores">Acciones</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pagos as $pago): ?>
          <tr>
            <td><?= e(fecha($pago['fecha_pago'], false)) ?></td>
            <td><a class="fila-enlace" href="/socios/<?= (int) $pago['socio_id'] ?>"><?= e(nombre_completo($pago)) ?></a></td>
            <td><?= e($pago['plan']) ?></td>
            <td class="col-opcional"><?= e(fecha($pago['periodo_fin'])) ?></td>
            <td class="col-opcional"><?= e(Pago::METODOS[$pago['metodo']] ?? $pago['metodo']) ?></td>
            <td class="numero"><?= dinero($pago['monto']) ?></td>
            <td class="numero">
              <form method="post" action="/pagos/<?= (int) $pago['id'] ?>/anular" data-confirmar="¿Anular el pago de <?= e(dinero($pago['monto'])) ?> de <?= e(nombre_completo($pago)) ?>? Su vencimiento se recalculará.">
                <?= campo_csrf() ?>
                <button class="enlace-peligro" type="submit">Anular</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <th scope="row" colspan="5">Total del mes</th>
          <td class="numero"><strong><?= dinero($resumen['total']) ?></strong></td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>
<?php endif; ?>
