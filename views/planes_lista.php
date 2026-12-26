<?php /** @var array $planes */ ?>
<header class="encabezado">
  <div>
    <h1>Planes</h1>
    <p>Lo que vendes y cuánto dura. Los planes desactivados no aparecen al registrar pagos.</p>
  </div>
  <a class="boton" href="/planes/nuevo">Nuevo plan</a>
</header>

<?php if (!$planes): ?>
  <div class="panel vacio-grande">
    <p>Todavía no hay planes. Crea al menos uno para poder registrar pagos.</p>
    <a class="boton" href="/planes/nuevo">Crear el primer plan</a>
  </div>
<?php else: ?>
  <div class="tabla-contenedor">
    <table>
      <thead>
        <tr>
          <th scope="col">Plan</th>
          <th scope="col">Duración</th>
          <th scope="col" class="numero">Precio</th>
          <th scope="col" class="numero col-opcional">Vendidos</th>
          <th scope="col">Estado</th>
          <th scope="col"><span class="solo-lectores">Acciones</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($planes as $plan): ?>
          <tr<?= $plan['activo'] ? '' : ' class="inactivo"' ?>>
            <td>
              <strong><?= e($plan['nombre']) ?></strong>
              <?php if ($plan['descripcion']): ?><small class="tenue bloque"><?= e($plan['descripcion']) ?></small><?php endif; ?>
            </td>
            <td><?= plural((int) $plan['duracion_dias'], 'día', 'días') ?></td>
            <td class="numero"><?= dinero($plan['precio']) ?></td>
            <td class="numero col-opcional"><?= (int) $plan['ventas'] ?></td>
            <td><?= $plan['activo'] ? 'Disponible' : 'Desactivado' ?></td>
            <td class="numero acciones-fila">
              <a href="/planes/<?= (int) $plan['id'] ?>/editar">Editar</a>
              <form method="post" action="/planes/<?= (int) $plan['id'] ?>/estado">
                <?= campo_csrf() ?>
                <button class="enlace-boton" type="submit"><?= $plan['activo'] ? 'Desactivar' : 'Activar' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
