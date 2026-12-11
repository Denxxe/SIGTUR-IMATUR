/**
 * sigtur-graficas.js — gráficas de indicadores con descarga y datos acoplados.
 *
 * Corrección de la pre-defensa (2026-12-09):
 *   · cada gráfica tiene un botón «Descargar» (imagen PNG, PDF con la gráfica
 *     y sus datos, o Excel con los datos);
 *   · cada gráfica lleva acoplada la tabla con los datos que la alimentan
 *     (botón «Datos», plegable debajo de la gráfica);
 *   · las barras horizontales crecen en alto según la cantidad de categorías,
 *     para que las etiquetas no se monten (p. ej. «Empleados por Departamento»).
 *
 * Uso (en la vista, dentro de DOMContentLoaded):
 *   sigturGrafica('#chartEmpDepto', opcionesApex, {
 *       titulo: 'Empleados por departamento',
 *       columnas: ['Departamento', 'Empleados'],
 *       filas: [['Presidencia', 3], ...],
 *       porcentaje: true,            // agrega «% del total» sobre la última columna
 *       detalle: { url: '/reportes/directorio', texto: 'Ver listado completo' }
 *   });
 *
 * El contenedor debe estar dentro de una `.sig-card` con `.sig-card__head`: ahí
 * se ponen los botones. Si la gráfica está en una pestaña oculta, se dibuja al
 * mostrarse la pestaña (ApexCharts mide mal un contenedor sin ancho).
 */
(function () {
    'use strict';

    const pendientes = [];

    const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const slug = s => (window.sigturSlug ? window.sigturSlug(s) : String(s).toLowerCase().replace(/[^a-z0-9]+/g, '-'));
    const visible = el => !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);

    /** Alto de una barra horizontal según sus categorías (mín. el que traía). */
    function ajustarAlto(opts) {
        const bar = opts.plotOptions && opts.plotOptions.bar;
        const cats = opts.xaxis && opts.xaxis.categories;
        if (!bar || !bar.horizontal || !Array.isArray(cats)) return;
        const alto = Math.max(Number(opts.chart.height) || 260, cats.length * 30 + 70);
        opts.chart.height = alto;
        // Etiquetas largas del eje: se cortan con «…» en vez de encimarse.
        opts.yaxis = opts.yaxis || {};
        opts.yaxis.labels = Object.assign({ maxWidth: 220 }, opts.yaxis.labels || {});
    }

    function tablaDatos(meta) {
        const cols = (meta.columnas || []).slice();
        let filas = (meta.filas || []).map(f => f.slice());
        if (meta.porcentaje && filas.length) {
            const tot = filas.reduce((s, f) => s + (Number(f[f.length - 1]) || 0), 0);
            cols.push('% del total');
            filas = filas.map(f => f.concat(tot > 0 ? (Math.round((Number(f[f.length - 1]) || 0) * 1000 / tot) / 10).toLocaleString('es-VE') + ' %' : '—'));
            const totalFila = [ 'Total' ];
            for (let i = 1; i < cols.length - 1; i++) totalFila.push(i === cols.length - 2 ? tot : '');
            totalFila.push(tot > 0 ? '100 %' : '—');
            filas.push(totalFila);
        }
        const wrap = document.createElement('div');
        wrap.className = 'sig-table-wrap graf-datos__tabla';
        wrap.dataset.tituloExport = meta.titulo || 'Datos de la gráfica';
        let h = '<table class="sig-table"><thead><tr>';
        cols.forEach((c, i) => { h += '<th' + (i ? ' class="text-center"' : '') + '>' + esc(c) + '</th>'; });
        h += '</tr></thead><tbody>';
        if (!filas.length) {
            h += '<tr><td colspan="' + Math.max(1, cols.length) + '" class="sig-table-empty">Sin datos para este período.</td></tr>';
        }
        filas.forEach((f, n) => {
            const esTotal = meta.porcentaje && n === filas.length - 1;
            h += '<tr' + (esTotal ? ' class="graf-datos__total"' : '') + '>';
            f.forEach((c, i) => {
                const v = typeof c === 'number' ? c.toLocaleString('es-VE') : c;
                h += '<td' + (i ? ' class="u-ta-center"' : ' class="cell-strong"') + '>' + esc(v) + '</td>';
            });
            h += '</tr>';
        });
        wrap.innerHTML = h + '</tbody></table>';
        return wrap;
    }

    function descargarPng(chart, nombre) {
        return chart.dataURI().then(({ imgURI }) => {
            const a = document.createElement('a');
            a.href = imgURI; a.download = slug(nombre) + '.png';
            document.body.appendChild(a); a.click(); a.remove();
        });
    }

    function montar(el, opts, meta) {
        ajustarAlto(opts);
        const chart = new ApexCharts(el, opts);
        chart.render();
        if (!meta) return chart;

        const card = el.closest('.sig-card');
        const head = card ? card.querySelector('.sig-card__head') : null;
        const titulo = meta.titulo || (head ? head.textContent.trim() : 'Gráfica');

        // Tabla de datos acoplada (plegable, debajo de la gráfica).
        const datos = document.createElement('div');
        datos.className = 'graf-datos';
        datos.hidden = true;
        const tw = tablaDatos(Object.assign({}, meta, { titulo }));
        datos.appendChild(tw);
        if (meta.detalle && meta.detalle.url) {
            const p = document.createElement('div');
            p.className = 'graf-datos__pie';
            p.innerHTML = '<a href="' + esc(meta.detalle.url) + '"><i class="bi bi-box-arrow-up-right"></i> '
                + esc(meta.detalle.texto || 'Ver el listado completo') + '</a>';
            datos.appendChild(p);
        }
        (el.closest('.sig-card__body') || el).insertAdjacentElement('afterend', datos);

        if (!head) return chart;
        const tabla = tw.querySelector('table');
        const filasTr = () => Array.from(tabla.tBodies[0].rows).filter(tr => !tr.querySelector('.sig-table-empty'));

        const tools = document.createElement('div');
        tools.className = 'graf-tools no-print';
        tools.innerHTML =
            '<button type="button" class="graf-btn js-graf-datos" aria-expanded="false" title="Ver los datos de la gráfica">'
          + '<i class="bi bi-table"></i><span> Datos</span></button>'
          + '<div class="dropdown">'
          + '<button type="button" class="graf-btn" data-bs-toggle="dropdown" aria-expanded="false" title="Descargar la gráfica">'
          + '<i class="bi bi-download"></i><span> Descargar</span></button>'
          + '<ul class="dropdown-menu dropdown-menu-end graf-menu">'
          + '<li><button type="button" class="dropdown-item" data-graf="pdf"><i class="bi bi-file-earmark-pdf"></i> PDF (gráfica y datos)</button></li>'
          + '<li><button type="button" class="dropdown-item" data-graf="excel"><i class="bi bi-file-earmark-excel"></i> Excel (datos)</button></li>'
          + '<li><button type="button" class="dropdown-item" data-graf="png"><i class="bi bi-image"></i> Imagen PNG</button></li>'
          + '</ul></div>';
        head.appendChild(tools);

        const btnDatos = tools.querySelector('.js-graf-datos');
        btnDatos.addEventListener('click', () => {
            datos.hidden = !datos.hidden;
            btnDatos.setAttribute('aria-expanded', String(!datos.hidden));
            btnDatos.classList.toggle('graf-btn--on', !datos.hidden);
        });
        tools.querySelectorAll('[data-graf]').forEach(b => b.addEventListener('click', () => {
            const modo = b.dataset.graf;
            if (modo === 'png') { descargarPng(chart, titulo); return; }
            if (modo === 'excel') { window.sigturExportarTabla(tabla, 'excel', filasTr()); return; }
            chart.dataURI().then(({ imgURI }) => window.sigturExportarTabla(tabla, 'pdf', filasTr(), { imagen: imgURI }));
        }));
        return chart;
    }

    window.sigturGrafica = function (sel, opts, meta) {
        const el = typeof sel === 'string' ? document.querySelector(sel) : sel;
        if (!el) return null;
        if (!visible(el) && el.closest('.tab-pane')) { pendientes.push([el, opts, meta]); return null; }
        return montar(el, opts, meta);
    };

    // Gráficas de una pestaña que estaba oculta: se dibujan al mostrarla.
    document.addEventListener('shown.bs.tab', () => {
        for (let i = pendientes.length - 1; i >= 0; i--) {
            const [el, opts, meta] = pendientes[i];
            if (visible(el)) { pendientes.splice(i, 1); montar(el, opts, meta); }
        }
    });
    // Al imprimir con la pestaña oculta, dibujar lo pendiente para que salga en el papel.
    window.addEventListener('beforeprint', () => {
        while (pendientes.length) { const [el, opts, meta] = pendientes.shift(); montar(el, opts, meta); }
    });
})();
