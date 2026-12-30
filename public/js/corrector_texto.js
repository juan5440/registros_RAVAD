/**
 * Autocorrector simple para el campo "Detalle / Concepto".
 * Corrige errores comunes de escritura (sin cambiar nombres propios) y limpia espacios.
 * Diseñado para el uso diario del secretario de Ríos de Agua Viva.
 */
(function () {
  'use strict';

  // Reemplazos comunes (palabra/frase completa, sin distinguir mayúsculas/minúsculas)
  const REEMPLAZOS = [
    // Ortografía común vista en los registros
    [/\biglecia\b/gi, 'Iglesia'],
    [/\bresivo\b/gi, 'recibo'],
    [/\brecivo\b/gi, 'recibo'],
    [/\bofreda\b/gi, 'Ofrenda'],
    [/\bofrenda\s+por\s+botos\b/gi, 'Ofrenda por votos'],
    [/\bbotos\b/gi, 'votos'],
    [/\benbajadores\b/gi, 'Embajadores'],
    [/\bconsilio\b/gi, 'Concilio'],
    [/\bmicionero\b/gi, 'Misionero'],
    [/\bdonacion\b/gi, 'Donación'],
    [/\bcentralizacion\b/gi, 'Centralización'],
    [/\belectrica\b/gi, 'eléctrica'],
    [/\benergia\b/gi, 'energía'],
    [/\bconstruccion\b/gi, 'construcción'],
    [/\bacarrear\b/gi, 'acarrear'],
    [/\bmiercoles\b/gi, 'miércoles'],
    [/\bsabado\b/gi, 'sábado'],
    [/\brefigerio\b/gi, 'refrigerio'],
    [/\bdezmo\b/gi, 'diezmo'],
    [/\bdiesmo\b/gi, 'diezmo'],
    [/\bhrna\.?\b/gi, 'Hna.'],
    [/\bhrno\.?\b/gi, 'Hno.'],
    [/\bhermana\b/gi, 'Hna.'],
    [/\bhermano\b/gi, 'Hno.']
  ];

  function corregirTexto(texto) {
    if (!texto) return texto;
    let resultado = String(texto);

    // Normalizar espacios
    resultado = resultado.replace(/\s+/g, ' ').trim();

    // Reemplazos conocidos
    REEMPLAZOS.forEach(function (par) {
      resultado = resultado.replace(par[0], par[1]);
    });

    // Mayúscula inicial si empieza en minúscula
    if (resultado.length > 0) {
      resultado = resultado.charAt(0).toUpperCase() + resultado.slice(1);
    }

    // Quitar espacios antes de puntuación
    resultado = resultado.replace(/\s+([,.;:])/g, '$1');

    return resultado;
  }

  function mostrarAvisoCorreccion(input, antes, despues) {
    if (antes === despues) return;
    // Aviso discreto (toast de SweetAlert2 si está disponible)
    if (window.Swal) {
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'info',
        title: 'Texto corregido automáticamente',
        showConfirmButton: false,
        timer: 1800,
        timerProgressBar: true
      });
    }
    // Marcar brevemente el campo
    input.classList.add('is-valid');
    setTimeout(function () { input.classList.remove('is-valid'); }, 1200);
  }

  function aplicarCorreccion(input, interactivo) {
    const antes = input.value;
    const despues = corregirTexto(antes);
    if (antes !== despues) {
      input.value = despues;
      mostrarAvisoCorreccion(input, antes, despues);
    } else if (interactivo && window.Swal) {
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'No se encontraron correcciones',
        showConfirmButton: false,
        timer: 1400
      });
    }
  }

  function mejorarCampo(input) {
    if (input.dataset.autocorrector === '1') return;
    input.dataset.autocorrector = '1';
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('spellcheck', 'true');

    // Botón "Corregir" junto al campo
    const wrapper = document.createElement('div');
    wrapper.className = 'input-group';
    input.parentNode.insertBefore(wrapper, input);
    wrapper.appendChild(input);

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-outline-secondary';
    btn.title = 'Corregir ortografía del concepto';
    btn.innerHTML = '<i class="fas fa-magic"></i>';
    btn.addEventListener('click', function () { aplicarCorreccion(input, true); });
    wrapper.appendChild(btn);

    // Corrección automática al salir del campo
    input.addEventListener('blur', function () { aplicarCorreccion(input, false); });
  }

  function inicializar() {
    const campos = document.querySelectorAll('input[name="detalle"]');
    campos.forEach(mejorarCampo);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializar);
  } else {
    inicializar();
  }

  // Exponer para uso manual
  window.RAVADCorrector = { corregirTexto: corregirTexto, aplicar: aplicarCorreccion };
})();
