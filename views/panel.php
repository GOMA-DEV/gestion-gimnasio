<?php
/**
 * @var string $hoy @var array $estados @var array $porVencer @var float $ingresosMes
 * @var float $ingresosAnterior @var array $serie @var array $entradasHoy @var int $totalEntradasHoy
 */
use App\Membresia;

$pueden = $estados['al_dia'] + $estados['por_vencer'];

// Escala del gráfico: un paso "limpio" (1, 2, 2,5 o 5 por potencia de 10) que deje entre 2 y 5 divisiones.
$maximo = max($serie);
$paso = 1;
$divisiones = 1;
for ($exponente = 0; $exponente <= 9; $exponente++) {
    foreach ([1, 2, 2.5, 5] as $base) {
        $paso = $base * 10 ** $exponente;
        $divisiones = (int) ceil(max($maximo, 1) / $paso);
        if ($divisiones <= 5) {
            break 2;
        }
    }
}
$divisiones = max($divisiones, 2);
$tope = $paso * $divisiones;
$mesActual = substr($hoy, 0, 7);

$variacion = $ingresosAnterior > 0 ? ($ingresosMes - $ingresosAnterior) / $ingresosAnterior * 100 : null;
?>
<header class="encabezado">
  <div>
    <h1>Hoy, <?= e(fecha_larga($hoy)) ?></h1>
    <p><?= plural($estados['total'], 'socio registrado', 'socios registrados') ?>, <?= plural($pueden, 'con la membresía vigente', 'con la membresía vigente') ?>.</p>
  </div>
  <div class="encabezado-acciones">
    <a class="boton boton--secundario" href="/socios/nuevo">Nuevo socio</a>
    <a class="boton" href="/asistencia">Registrar entrada</a>
  </div>
</header>

<section class="tablero" aria-label="Resumen">
  <div class="dato">
    <p class="dato-etiqueta">Entradas de hoy</p>
    <p class="dato-valor"><?= number_format($totalEntradasHoy, 0, ',', '.') ?></p>
    <p class="dato-nota"><a href="/asistencia">Ver la lista</a></p>
  </div>
  <div class="dato">
    <p class="dato-etiqueta">Ingresos de <?= e(MESES[(int) substr($hoy, 5, 2) - 1]) ?></p>
    <p class="dato-valor"><?= dinero($ingresosMes) ?></p>
    <p class="dato-nota">
      <?php if ($variacion === null): ?>
        Sin pagos en el mismo tramo del mes pasado
      <?php else: ?>
        <?= ($variacion >= 0 ? '+' : '−') . number_format(abs($variacion), 0, ',', '.') ?> % frente al mismo tramo del mes pasado
      <?php endif; ?>
    </p>
  </div>
  <div class="dato">
    <p class="dato-etiqueta"><span class="disco disco--por_vencer" aria-hidden="true"></span>Vencen esta semana</p>
    <p class="dato-valor"><?= number_format($estados['por_vencer'], 0, ',', '.') ?></p>
    <p class="dato-nota"><a href="/socios?estado=por_vencer">Ver quiénes son</a></p>
  </div>
  <div class="dato">
    <p class="dato-etiqueta"><span class="disco disco--vencido" aria-hidden="true"></span>Membresías vencidas</p>
    <p class="dato-valor"><?= number_format($estados['vencido'], 0, ',', '.') ?></p>
    <p class="dato-nota"><a href="/socios?estado=vencido">Ver la lista</a></p>
  </div>
</section>

<div class="paneles">
  <section class="panel" aria-labelledby="vencen-titulo">
    <div class="panel-cabeza">
      <h2 id="vencen-titulo">Por renovar en los próximos <?= Membresia::DIAS_AVISO ?> días</h2>
    </div>
    <?php if (!$porVencer): ?>
      <p class="vacio">Nadie vence esta semana.</p>
    <?php else: ?>
      <ul class="lista">
        <?php foreach ($porVencer as $socio): ?>
          <li>
            <div>
              <a class="fila-enlace" href="/socios/<?= (int) $socio['id'] ?>"><?= e(nombre_completo($socio)) ?></a>
              <small><?= e(Membresia::detalle($socio['vence'], $hoy)) ?><?= $socio['telefono'] ? '. Teléfono ' . e($socio['telefono']) : '' ?></small>
            </div>
            <a class="boton boton--chico boton--secundario" href="/pagos/nuevo?socio=<?= (int) $socio['id'] ?>">Cobrar</a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <div>
    <section class="panel" aria-labelledby="ingresos-titulo">
      <div class="panel-cabeza">
        <h2 id="ingresos-titulo">Ingresos por mes</h2>
        <a href="/pagos">Ver pagos</a>
      </div>
      <?php if ($maximo <= 0): ?>
        <p class="vacio">Todavía no hay pagos registrados en los últimos meses.</p>
      <?php else: ?>
      <figure class="grafica" data-grafica>
        <div class="grafica-cuerpo">
          <div class="grafica-eje" aria-hidden="true">
            <?php for ($i = $divisiones; $i >= 0; $i--): ?>
              <span><?= e(dinero_corto($paso * $i)) ?></span>
            <?php endfor; ?>
          </div>
          <div class="grafica-area" style="background-size: 100% <?= round(100 / $divisiones, 4) ?>%">
            <?php foreach ($serie as $mes => $total): ?>
              <div class="grafica-columna">
                <div class="barra<?= $mes === $mesActual ? ' barra--actual' : '' ?>"
                     style="height: <?= round($total / $tope * 100, 2) ?>%"
                     tabindex="0"
                     data-etiqueta="<?= e(ucfirst(nombre_mes($mes)) . ': ' . dinero($total)) ?>"
                     aria-label="<?= e(ucfirst(nombre_mes($mes)) . ': ' . dinero($total)) ?>">
                  <?php if ($mes === $mesActual): ?>
                    <span class="barra-valor"><?= e(dinero_corto($total)) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="grafica-meses" aria-hidden="true">
          <?php foreach (array_keys($serie) as $mes): ?>
            <span><?= e(nombre_mes($mes, true)) ?></span>
          <?php endforeach; ?>
        </div>
        <figcaption class="ayuda">Pagos recibidos cada mes. El último mes va hasta hoy.</figcaption>
        <table class="solo-lectores">
          <caption>Ingresos por mes</caption>
          <thead><tr><th scope="col">Mes</th><th scope="col">Ingresos</th></tr></thead>
          <tbody>
            <?php foreach ($serie as $mes => $total): ?>
              <tr><td><?= e(ucfirst(nombre_mes($mes))) ?></td><td><?= dinero($total) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </figure>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="entradas-titulo">
      <div class="panel-cabeza">
        <h2 id="entradas-titulo">Últimas entradas</h2>
        <a href="/asistencia">Recepción</a>
      </div>
      <?php if (!$entradasHoy): ?>
        <p class="vacio">Todavía no ha entrado nadie hoy.</p>
      <?php else: ?>
        <ul class="lista lista--compacta">
          <?php foreach ($entradasHoy as $entrada): ?>
            <li>
              <a class="fila-enlace" href="/socios/<?= (int) $entrada['id'] ?>"><?= e(nombre_completo($entrada)) ?></a>
              <span class="hora"><?= e(hora($entrada['entrada'])) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</div>
