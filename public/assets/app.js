// Mejoras pequeñas sobre páginas que funcionan sin JavaScript.

document.addEventListener('DOMContentLoaded', () => {
  confirmaciones();
  envioAlCambiar();
  formularioDePago();
  tooltipsDelGrafico();
  seleccionarBusqueda();
});

/** En la recepción, la búsqueda anterior queda seleccionada: se escribe la siguiente encima. */
function seleccionarBusqueda() {
  const campo = document.querySelector('[data-seleccionar]');
  if (campo && campo.value) campo.select();
}

/** Pide confirmación antes de enviar los formularios marcados con data-confirmar. */
function confirmaciones() {
  const dialogo = document.getElementById('confirmacion');
  if (!dialogo || typeof dialogo.showModal !== 'function') return;
  const texto = document.getElementById('confirmacion-texto');

  document.querySelectorAll('form[data-confirmar]').forEach((formulario) => {
    formulario.addEventListener('submit', (evento) => {
      if (formulario.dataset.confirmado === '1') return;
      evento.preventDefault();
      texto.textContent = formulario.dataset.confirmar;
      dialogo.returnValue = '';
      dialogo.showModal();
      dialogo.addEventListener('close', () => {
        if (dialogo.returnValue === 'si') {
          formulario.dataset.confirmado = '1';
          formulario.requestSubmit();
        }
      }, { once: true });
    });
  });
}

function envioAlCambiar() {
  document.querySelectorAll('[data-enviar-al-cambiar]').forEach((campo) => {
    campo.addEventListener('change', () => campo.form.submit());
  });
}

/** Llena el valor con el precio del plan y muestra qué periodo cubrirá el pago. */
function formularioDePago() {
  const formulario = document.querySelector('form[data-pago]');
  if (!formulario) return;

  const socio = formulario.querySelector('#socio_id');
  const plan = formulario.querySelector('#plan_id');
  const monto = formulario.querySelector('#monto');
  const fecha = formulario.querySelector('#fecha_pago');
  const vista = formulario.querySelector('[data-vista-previa]');
  let montoEditado = monto.value !== '';

  const meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
  const aFecha = (iso) => new Date(iso + 'T12:00:00');
  const aIso = (d) => d.toISOString().slice(0, 10);
  const sumarDias = (iso, dias) => {
    const d = aFecha(iso);
    d.setDate(d.getDate() + dias);
    return aIso(d);
  };
  const legible = (iso) => {
    const d = aFecha(iso);
    return d.getDate() + ' ' + meses[d.getMonth()] + ' ' + d.getFullYear();
  };
  const pesos = (n) => '$ ' + Number(n).toLocaleString('es-CO');

  monto.addEventListener('input', () => { montoEditado = monto.value !== ''; });

  function actualizar() {
    const opcionPlan = plan.selectedOptions[0];
    const opcionSocio = socio.selectedOptions[0];

    if (opcionPlan && opcionPlan.dataset.precio && !montoEditado) {
      monto.value = Number(opcionPlan.dataset.precio).toLocaleString('es-CO');
    }
    if (!opcionPlan || !opcionPlan.dataset.dias || !opcionSocio || !opcionSocio.value || !fecha.value) {
      vista.hidden = true;
      return;
    }

    const dias = Number(opcionPlan.dataset.dias);
    const vence = opcionSocio.dataset.vence;
    const inicio = vence && vence >= fecha.value ? sumarDias(vence, 1) : fecha.value;
    const fin = sumarDias(inicio, dias - 1);
    const precio = opcionPlan.dataset.precio ? ' Precio del plan: ' + pesos(opcionPlan.dataset.precio) + '.' : '';
    vista.textContent = 'Este pago cubre del ' + legible(inicio) + ' al ' + legible(fin) + '.' + precio;
    vista.hidden = false;
  }

  plan.addEventListener('change', () => { montoEditado = false; actualizar(); });
  socio.addEventListener('change', actualizar);
  fecha.addEventListener('change', actualizar);
  actualizar();
}

/** Muestra el mes y el valor al pasar el puntero o el foco por una barra. */
function tooltipsDelGrafico() {
  document.querySelectorAll('[data-grafica]').forEach((grafica) => {
    const eje = grafica.querySelector('.grafica-eje');
    const meses = grafica.querySelector('.grafica-meses');
    if (eje && meses) {
      meses.style.setProperty('--ancho-eje', (eje.offsetWidth + 10) + 'px');
    }

    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.hidden = true;
    tooltip.setAttribute('aria-hidden', 'true');
    grafica.appendChild(tooltip);

    const mostrar = (barra) => {
      const caja = grafica.getBoundingClientRect();
      const rect = barra.getBoundingClientRect();
      tooltip.textContent = barra.dataset.etiqueta;
      tooltip.style.left = (rect.left - caja.left + rect.width / 2) + 'px';
      tooltip.style.top = (rect.top - caja.top) + 'px';
      tooltip.hidden = false;
    };
    const ocultar = () => { tooltip.hidden = true; };

    grafica.querySelectorAll('.grafica-columna').forEach((columna) => {
      const barra = columna.querySelector('.barra');
      columna.addEventListener('mouseenter', () => mostrar(barra));
      columna.addEventListener('mouseleave', ocultar);
      barra.addEventListener('focus', () => mostrar(barra));
      barra.addEventListener('blur', ocultar);
    });
  });
}
