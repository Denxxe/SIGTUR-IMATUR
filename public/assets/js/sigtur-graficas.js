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
 *       detalle: { url: '/reportes/directorio', texto: 'Ver listado completo' },
 *       clave: 'emp_depto',          // opcional: registros detrás de la gráfica
 *       anio: 2026                   //   (GraficaDetalle, se piden al abrir «Detalle»)
 *   });
 *
 * Con `clave`, el botón «Detalle» explica qué muestra la gráfica, resume sus
 * valores y lista los registros que la forman; Excel y PDF llevan las tres
 * partes. Sin `clave`, el panel es la tabla de totales de siempre.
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

    // ── Detalle: los registros que forman la gráfica (2026-12-11) ─────────────
    // La tabla de totales repetía lo que ya se ve en las barras. Si la gráfica
    // declara `clave`, el panel «Datos» muestra en cambio qué representa, un
    // resumen compacto y la LISTA de registros detrás de cada barra, que se pide
    // al servidor la primera vez que hace falta (GraficaDetalle).
    const cacheDetalle = {};
    function cargarDetalle(meta) {
        const url = (window.SIGTUR_URL_ROOT || '') + '/dashboard/graficaDetalle/' + encodeURIComponent(meta.clave)
                  + (meta.anio ? '?anio=' + encodeURIComponent(meta.anio) : '');
        if (!cacheDetalle[url]) {
            cacheDetalle[url] = fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(r => r.json().then(j => { if (!r.ok || j.error) throw new Error(j.error || 'Error ' + r.status); return j; }))
                .catch(e => { delete cacheDetalle[url]; throw e; });
        }
        return cacheDetalle[url];
    }

    /** Resumen [{etiqueta, valor, pct}] a partir de las filas de la gráfica. */
    function resumenDe(meta) {
        const filas = meta.filas || [];
        const tot = filas.reduce((s, f) => s + (Number(f[f.length - 1]) || 0), 0);
        return filas.map(f => ({
            etiqueta: String(f[0]),
            valor: Number(f[f.length - 1]) || 0,
            pct: meta.porcentaje && tot > 0 ? Math.round((Number(f[f.length - 1]) || 0) * 1000 / tot) / 10 : null,
        }));
    }
    const fmtN = n => Number(n).toLocaleString('es-VE');

    function tablaDetalle(det, titulo) {
        const wrap = document.createElement('div');
        wrap.className = 'sig-table-wrap graf-datos__tabla graf-datos__tabla--det';
        wrap.dataset.tituloExport = titulo;
        wrap.setAttribute('data-tabla-buscable', '');
        wrap.setAttribute('data-no-export', '');      // se descarga con el botón de la gráfica
        wrap.dataset.porPagina = '10';
        wrap.dataset.buscarPlaceholder = 'Buscar en el detalle…';
        let h = '<table class="sig-table"><thead><tr>';
        det.columnas.forEach((c, i) => { h += '<th' + (i ? '' : ' class="graf-datos__grupo"') + '>' + esc(c) + '</th>'; });
        h += '</tr></thead><tbody>';
        if (!det.filas.length) {
            h += '<tr><td colspan="' + det.columnas.length + '" class="sig-table-empty">No hay registros para este período.</td></tr>';
        }
        det.filas.forEach(f => {
            h += '<tr>' + f.map((c, i) => '<td' + (i ? (typeof c === 'number' ? ' class="u-ta-center"' : '') : ' class="cell-strong"') + '>'
                + esc(typeof c === 'number' ? fmtN(c) : c) + '</td>').join('') + '</tr>';
        });
        wrap.innerHTML = h + '</tbody></table>';
        return wrap;
    }

    function pintarDetalle(cont, meta, det, titulo) {
        const res = resumenDe(meta);
        let h = '<div class="graf-datos__explica"><i class="bi bi-info-circle"></i><div><b>Qué muestra esta gráfica.</b> '
              + esc(det.explica) + (meta.nota ? ' ' + esc(meta.nota) : '') + '</div></div>';
        if (res.length) {
            h += '<div class="graf-datos__resumen" aria-label="Resumen de la gráfica">'
               + res.map(r => '<span class="graf-chip"><span>' + esc(r.etiqueta) + '</span><b>' + fmtN(r.valor) + '</b>'
                   + (r.pct !== null ? '<em>' + r.pct.toLocaleString('es-VE') + ' %</em>' : '') + '</span>').join('')
               + '</div>';
        }
        h += '<div class="graf-datos__sub">Detalle: ' + fmtN(det.filas.length) + (det.filas.length === 1 ? ' registro' : ' registros')
           + (det.recortado ? ' (se muestran los primeros; use el reporte completo)' : '') + '</div>';
        cont.innerHTML = h;
        const tw = tablaDetalle(det, titulo + ' — detalle');
        cont.appendChild(tw);
        if (window.initTablasBuscables) window.initTablasBuscables(cont);
        return tw;
    }

    /** Excel: qué muestra + resumen + detalle, en una hoja (ExportarController). */
    function excelDetalle(meta, det, titulo) {
        const res = resumenDe(meta);
        const cols = (meta.columnas || ['Categoría', 'Cantidad']);
        const secciones = [{ titulo: 'Qué muestra esta gráfica', nota: det.explica + (meta.nota ? ' ' + meta.nota : ''), headers: [], rows: [] }];
        if (res.length) {
            secciones.push({
                titulo: 'Resumen (lo que se ve en la gráfica)',
                headers: [cols[0], cols[cols.length - 1]].concat(meta.porcentaje ? ['% del total'] : []),
                rows: res.map(r => [r.etiqueta, String(r.valor)].concat(meta.porcentaje ? [r.pct === null ? '—' : r.pct.toLocaleString('es-VE') + ' %'] : [])),
            });
        }
        secciones.push({ titulo: 'Detalle: registros que forman la gráfica', headers: det.columnas, rows: det.filas.map(f => f.map(String)) });
        const f = document.createElement('form');
        f.method = 'POST';
        f.action = (window.SIGTUR_URL_ROOT || '') + '/exportar/tabla';
        f.style.display = 'none';
        f.setAttribute('data-no-token', '');
        [['titulo', titulo], ['secciones', JSON.stringify(secciones)]].forEach(([n, v]) => {
            const i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; f.appendChild(i);
        });
        document.body.appendChild(f);
        f.submit();
        setTimeout(() => f.remove(), 2000);
    }

    /** PDF: gráfica + qué muestra + resumen + detalle. */
    function pdfDetalle(chart, meta, det, tablaDet) {
        const res = resumenDe(meta);
        const cols = (meta.columnas || ['Categoría', 'Cantidad']);
        let intro = '<p class="intro"><b>Qué muestra esta gráfica.</b> ' + esc(det.explica) + (meta.nota ? ' ' + esc(meta.nota) : '') + '</p>';
        if (res.length) {
            intro += '<h2>Resumen</h2><table class="res"><thead><tr><th>' + esc(cols[0]) + '</th><th>' + esc(cols[cols.length - 1]) + '</th>'
                   + (meta.porcentaje ? '<th>% del total</th>' : '') + '</tr></thead><tbody>'
                   + res.map(r => '<tr><td>' + esc(r.etiqueta) + '</td><td class="c">' + fmtN(r.valor) + '</td>'
                       + (meta.porcentaje ? '<td class="c">' + (r.pct === null ? '—' : r.pct.toLocaleString('es-VE') + ' %') + '</td>' : '') + '</tr>').join('')
                   + '</tbody></table>';
        }
        intro += '<h2>Detalle: registros que forman la gráfica</h2>';
        const tabla = tablaDet.querySelector('table');
        const trs = Array.from(tabla.tBodies[0].rows).filter(tr => !tr.querySelector('.sig-table-empty'));
        return chart.dataURI().then(({ imgURI }) =>
            window.sigturExportarTabla(tabla, 'pdf', trs, { imagen: imgURI, introHtml: intro, titulo: meta.tituloDoc }));
    }

    function montar(el, opts, meta) {
        ajustarAlto(opts);
        const chart = new ApexCharts(el, opts);
        chart.render();
        if (!meta) return chart;

        const card = el.closest('.sig-card');
        const head = card ? card.querySelector('.sig-card__head') : null;
        const titulo = meta.titulo || (head ? head.textContent.trim() : 'Gráfica');
        meta = Object.assign({}, meta, { tituloDoc: titulo });

        // Panel acoplado (plegable, debajo de la gráfica).
        const datos = document.createElement('div');
        datos.className = 'graf-datos';
        datos.hidden = true;
        const cuerpo = document.createElement('div');
        datos.appendChild(cuerpo);
        let tw = null;          // tabla de totales (sin clave) o de detalle (con clave)
        let det = null;
        if (!meta.clave) {
            tw = tablaDatos(meta);
            cuerpo.appendChild(tw);
        }
        if (meta.detalle && meta.detalle.url) {
            const p = document.createElement('div');
            p.className = 'graf-datos__pie';
            p.innerHTML = '<a href="' + esc(meta.detalle.url) + '"><i class="bi bi-box-arrow-up-right"></i> '
                + esc(meta.detalle.texto || 'Ver el listado completo') + '</a>';
            datos.appendChild(p);
        }
        (el.closest('.sig-card__body') || el).insertAdjacentElement('afterend', datos);

        // Con clave: carga el detalle una sola vez y lo pinta.
        const asegurarDetalle = () => {
            if (!meta.clave) return Promise.resolve(null);
            if (det) return Promise.resolve(det);
            cuerpo.innerHTML = '<div class="graf-datos__cargando"><span class="spinner-border spinner-border-sm"></span> Cargando el detalle…</div>';
            return cargarDetalle(meta).then(d => {
                det = d;
                tw = pintarDetalle(cuerpo, meta, d, titulo);
                return d;
            }).catch(e => {
                cuerpo.innerHTML = '<div class="graf-datos__cargando text-danger"><i class="bi bi-exclamation-triangle"></i> '
                    + esc(e.message || 'No se pudo cargar el detalle.') + '</div>';
                throw e;
            });
        };

        if (!head) return chart;

        const tools = document.createElement('div');
        tools.className = 'graf-tools no-print';
        const qExcel = meta.clave ? 'Excel (resumen y detalle)' : 'Excel (datos)';
        const qPdf   = meta.clave ? 'PDF (gráfica, resumen y detalle)' : 'PDF (gráfica y datos)';
        tools.innerHTML =
            '<button type="button" class="graf-btn js-graf-datos" aria-expanded="false" title="'
          + (meta.clave ? 'Ver qué registros forman la gráfica' : 'Ver los datos de la gráfica') + '">'
          + '<i class="bi bi-table"></i><span> ' + (meta.clave ? 'Detalle' : 'Datos') + '</span></button>'
          + '<div class="dropdown">'
          + '<button type="button" class="graf-btn" data-bs-toggle="dropdown" aria-expanded="false" title="Descargar la gráfica">'
          + '<i class="bi bi-download"></i><span> Descargar</span></button>'
          + '<ul class="dropdown-menu dropdown-menu-end graf-menu">'
          + '<li><button type="button" class="dropdown-item" data-graf="pdf"><i class="bi bi-file-earmark-pdf"></i> ' + qPdf + '</button></li>'
          + '<li><button type="button" class="dropdown-item" data-graf="excel"><i class="bi bi-file-earmark-excel"></i> ' + qExcel + '</button></li>'
          + '<li><button type="button" class="dropdown-item" data-graf="png"><i class="bi bi-image"></i> Imagen PNG</button></li>'
          + '</ul></div>';
        head.appendChild(tools);

        const btnDatos = tools.querySelector('.js-graf-datos');
        btnDatos.addEventListener('click', () => {
            datos.hidden = !datos.hidden;
            btnDatos.setAttribute('aria-expanded', String(!datos.hidden));
            btnDatos.classList.toggle('graf-btn--on', !datos.hidden);
            if (!datos.hidden) asegurarDetalle().catch(() => {});
        });

        const filasTot = () => Array.from(tw.querySelector('table').tBodies[0].rows).filter(tr => !tr.querySelector('.sig-table-empty'));
        tools.querySelectorAll('[data-graf]').forEach(b => b.addEventListener('click', () => {
            const modo = b.dataset.graf;
            if (modo === 'png') { descargarPng(chart, titulo); return; }
            if (!meta.clave) {
                const tabla = tw.querySelector('table');
                if (modo === 'excel') { window.sigturExportarTabla(tabla, 'excel', filasTot()); return; }
                chart.dataURI().then(({ imgURI }) => window.sigturExportarTabla(tabla, 'pdf', filasTot(), { imagen: imgURI }));
                return;
            }
            asegurarDetalle().then(d => {
                if (modo === 'excel') excelDetalle(meta, d, titulo);
                else pdfDetalle(chart, meta, d, tw);
            }).catch(e => { if (window.showToast) showToast('Descargar', e.message || 'No se pudo cargar el detalle.', 'danger'); });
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
