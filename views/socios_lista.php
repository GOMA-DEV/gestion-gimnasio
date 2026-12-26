<?php
/**
 * @var list<array> $filas @var int $total @var int $paginas @var int $pagina
 * @var string $busqueda @var string $estado @var string $hoy
 */
use App\Membresia;

$enlacePagina = fn (int $n): string => '/socios?' . http_build_query(array_filter(['q' => $busqueda, 'estado' => $estado, 'pagina' => $n > 1 ? $n : null]));
?>
<header class="encabezado">
  <div>
    <h1>Socios</h1>
    <p><?= plural($total, 'socio', 'socios') ?><?= $busqueda !== '' || $estado !== '' ? ' con estos filtros' : '' ?>.</p>
  </div>
  <a class="boton" href="/socios/nuevo">Nuevo socio</a>
</header>

<form class="filtros" method="get" action="/socios" role="search">
  <div class="campo">
    <label for="q">Buscar</label>
    <input id="q" name="q" type="search" value="<?= e($busqueda) ?>" placeholder="Nombre, apellido o documento">
  </div>
  <div class="campo">
    <label for="estado">Membresía</label>
    <select id="estado" name="estado">
      <option value="">Todas</option>
      <?php foreach (Membresia::ESTADOS as $clave => $texto): ?>
        <option value="<?= e($clave) ?>"<?= $clave === $estado ? ' selected' : '' ?>><?= e($texto) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button class="boton boton--secundario" type="submit">Filtrar</button>
  <?php if ($busqueda !== '' || $estado !== ''): ?>
    <a class="limpiar" href="/socios">Quitar filtros</a>
  <?php endif; ?>
</form>

<?php if (!$filas): ?>
  <div class="panel vacio-grande">
    <?php if ($busqueda !== '' || $estado !== ''): ?>
      <p>Ningún socio coincide con la búsqueda.</p>
      <a class="boton boton--secundario" href="/socios">Ver todos los socios</a>
    <?php else: ?>
      <p>Todavía no hay socios registrados.</p>
      <a class="boton" href="/socios/nuevo">Registrar el primero</a>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="tabla-contenedor">
    <table>
      <thead>
        <tr>
          <th scope="col">Socio</th>
          <th scope="col" class="col-opcional">Documento</th>
          <th scope="col" class="col-opcional">Teléfono</th>
          <th scope="col">Membresía</th>
          <th scope="col">Vence</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($filas as $socio): ?>
          <tr>
            <td><a class="fila-enlace" href="/socios/<?= (int) $socio['id'] ?>"><?= e($socio['apellido'] . ', ' . $socio['nombre']) ?></a></td>
            <td class="col-opcional"><?= e($socio['documento']) ?></td>
            <td class="col-opcional"><?= e($socio['telefono'] ?? '') ?></td>
            <td><?= estado_membresia(Membresia::estado($socio['vence'], $hoy)) ?></td>
            <td><?= $socio['vence'] ? e(fecha($socio['vence'])) : '<span class="tenue">Sin pagos</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($paginas > 1): ?>
    <nav class="paginacion" aria-label="Páginas">
      <?php if ($pagina > 1): ?>
        <a class="boton boton--secundario boton--chico" href="<?= e($enlacePagina($pagina - 1)) ?>">Anterior</a>
      <?php endif; ?>
      <span>Página <?= $pagina ?> de <?= $paginas ?></span>
      <?php if ($pagina < $paginas): ?>
        <a class="boton boton--secundario boton--chico" href="<?= e($enlacePagina($pagina + 1)) ?>">Siguiente</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
