/**
 * SIGTUR-IMATUR Validador Global de Formularios
 * Este script intercepta e inyecta reglas de validación y formateo en tiempo real a todos los formularios.
 */

document.addEventListener('DOMContentLoaded', () => {
    initSigturValidations();
    initRowActions();
    initTablasBuscables();
    initTablasApiladas();
    initAccionesMovil();

    // Listener asíncrono para Modales (Bootstrap) en caso de que los forms se generen dinámicamente
    document.addEventListener('shown.bs.modal', function() {
        initSigturValidations();
        sigturRefreshButtons();
        initRowActions();
        initTablasApiladas();
    });
});

/**
 * Patrón unificado de botones de acción en tablas: deja SOLO el ícono y mueve
 * el texto a `title`/`aria-label` (tooltip al pasar el cursor). Así editar,
 * eliminar, ver, etc. se ven iguales en todo el sistema, sin texto redundante.
 * Idempotente; conserva el texto si el botón no tiene ícono.
 */
/**
 * Búsqueda + paginación del lado cliente para listados. Opt-in: poner
 * `data-tabla-buscable` en el contenedor `.sig-table-wrap` (opcional
 * `data-por-pagina` y `data-buscar-placeholder`). Inyecta una barra de
 * búsqueda arriba y un paginador abajo; filtra por texto y pagina las filas.
 * Idempotente. No toca tablas sin el atributo (p. ej. detalle/modales).
 */
function initTablasBuscables(root) {
    (root || document).querySelectorAll('[data-tabla-buscable]').forEach(wrap => {
        if (wrap.dataset.tablaAttached) return;
        const table = wrap.querySelector('table.sig-table');
        const tbody = table && table.tBodies[0];
        if (!tbody) return;
        wrap.dataset.tablaAttached = '1';

        const porPagina   = Math.max(1, parseInt(wrap.dataset.porPagina || '10', 10));
        const placeholder = wrap.dataset.buscarPlaceholder || 'Buscar en la lista…';

        const toolbar = document.createElement('div');
        toolbar.className = 'tabla-toolbar';
        toolbar.innerHTML =
            '<div class="tabla-search"><i class="bi bi-search"></i>' +
            '<input type="text" class="sig-input" placeholder="' + placeholder + '" aria-label="Buscar"></div>' +
            '<span class="tabla-count"></span>';
        wrap.insertBefore(toolbar, wrap.firstChild);

        const pager = document.createElement('div');
        pager.className = 'tabla-pager';
        wrap.appendChild(pager);

        const search = toolbar.querySelector('input');
        const count  = toolbar.querySelector('.tabla-count');
        let page = 1, filtro = '';

        const dataRows = () => Array.from(tbody.children).filter(
            tr => tr.tagName === 'TR' && !tr.querySelector('.sig-table-empty') && !tr.classList.contains('sig-table-empty')
        );

        const mkBtn = (label, onClick, disabled) => {
            const b = document.createElement('button');
            b.type = 'button'; b.className = 'tabla-pager__btn'; b.innerHTML = label;
            if (disabled) b.disabled = true; else b.addEventListener('click', onClick);
            return b;
        };

        const aplicar = () => {
            const rows = dataRows();
            const q = filtro.toLowerCase().trim();
            const visibles = q ? rows.filter(tr => tr.textContent.toLowerCase().includes(q)) : rows;
            const total = visibles.length;
            const paginas = Math.max(1, Math.ceil(total / porPagina));
            if (page > paginas) page = paginas;
            rows.forEach(tr => { tr.style.display = 'none'; });
            const inicio = (page - 1) * porPagina;
            visibles.slice(inicio, inicio + porPagina).forEach(tr => { tr.style.display = ''; });
            count.textContent = total
                ? ('Mostrando ' + (inicio + 1) + '–' + Math.min(total, inicio + porPagina) + ' de ' + total)
                : 'Sin resultados';

            pager.innerHTML = '';
            if (paginas > 1) {
                pager.appendChild(mkBtn('<i class="bi bi-chevron-left"></i>', () => { page--; aplicar(); }, page <= 1));
                const info = document.createElement('span');
                info.className = 'tabla-pager__info';
                info.textContent = 'Página ' + page + ' de ' + paginas;
                pager.appendChild(info);
                pager.appendChild(mkBtn('<i class="bi bi-chevron-right"></i>', () => { page++; aplicar(); }, page >= paginas));
            }
        };

        search.addEventListener('input', () => { filtro = search.value; page = 1; aplicar(); });

        // Exportación a Excel / PDF — transversal, opt-out con data-no-export.
        // Exporta el conjunto FILTRADO completo (todas las páginas), respetando el buscador.
        if (wrap.dataset.noExport === undefined) {
            const expGroup = document.createElement('div');
            expGroup.className = 'tabla-export no-print';
            const filtradas = () => {
                const q = filtro.toLowerCase().trim();
                return q ? dataRows().filter(tr => tr.textContent.toLowerCase().includes(q)) : dataRows();
            };
            const bX = document.createElement('button');
            bX.type = 'button'; bX.className = 'tabla-pager__btn tabla-export__btn';
            bX.innerHTML = '<i class="bi bi-file-earmark-excel"></i> Excel';
            bX.title = 'Descargar listado en Excel';
            bX.addEventListener('click', () => sigturExportarTabla(table, 'excel', filtradas()));
            const bP = document.createElement('button');
            bP.type = 'button'; bP.className = 'tabla-pager__btn tabla-export__btn';
            bP.innerHTML = '<i class="bi bi-file-earmark-pdf"></i> PDF';
            bP.title = 'Imprimir / guardar como PDF';
            bP.addEventListener('click', () => sigturExportarTabla(table, 'pdf', filtradas()));
            expGroup.appendChild(bX); expGroup.appendChild(bP);
            toolbar.appendChild(expGroup);
        }

        aplicar();
    });
}
window.initTablasBuscables = initTablasBuscables;

/* ──────────────────────────────────────────────────────────────────────────
 * Exportación de listados (Excel .xls + PDF vía impresión) — del lado cliente.
 * Reutilizada por initTablasBuscables; toma los datos ya renderizados en la
 * tabla, omite la columna de acciones y aplica el membrete institucional
 * (mismo encabezado que ReportesController::exportCsv). Sin librerías/CDN.
 * ────────────────────────────────────────────────────────────────────────── */
function sigturSlug(s) {
    return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 60) || 'listado';
}
/**
 * Título del documento exportado.
 *
 * El `.page__title` nombra la PANTALLA ("Módulo de Pasantes", "Gestión de
 * Personal"), que se lee bien en el sistema pero mal como encabezado de un
 * documento oficial. Por eso el listado puede declarar su propio nombre con
 * `data-titulo-export` en el `.sig-table-wrap`; si no lo trae, se cae al
 * título de la pantalla como antes.
 */
function sigturTituloListado(table) {
    const wrap = table ? table.closest('[data-titulo-export]') : null;
    const propio = wrap ? (wrap.dataset.tituloExport || '').trim() : '';
    if (propio) return propio;
    const h = document.querySelector('.page__title');
    return ((h ? h.textContent : document.title) || 'Listado').trim();
}

/** "14 de septiembre de 2026" — para el pie de los documentos. */
function sigturFechaLarga(d) {
    const meses = ['enero','febrero','marzo','abril','mayo','junio','julio',
                   'agosto','septiembre','octubre','noviembre','diciembre'];
    return d.getDate() + ' de ' + meses[d.getMonth()] + ' de ' + d.getFullYear();
}

/** "14/9/26" — formato corto para el sello de la esquina. */
function sigturFechaCorta(d) {
    return d.getDate() + '/' + (d.getMonth() + 1) + '/' + String(d.getFullYear()).slice(-2);
}

/** "9:31 a. m." */
function sigturHoraCorta(d) {
    let h = d.getHours();
    const m = String(d.getMinutes()).padStart(2, '0');
    const suf = h < 12 ? 'a. m.' : 'p. m.';
    h = h % 12 || 12;
    return h + ':' + m + ' ' + suf;
}
// Convierte la tabla en {headers, rows} de texto, saltando columnas de acciones
// (th/td con clase col-actions o atributo data-no-export).
function sigturTablaMatriz(table, trs) {
    const head = table.tHead && table.tHead.rows[0] ? Array.from(table.tHead.rows[0].cells) : [];
    const skip = new Set();
    const headers = [];
    head.forEach((th, i) => {
        if (th.classList.contains('col-actions') || th.dataset.noExport !== undefined) { skip.add(i); return; }
        headers.push(th.textContent.replace(/\s+/g, ' ').trim());
    });
    // `data-no-export` sirve también DENTRO de una celda, no solo por columna:
    // los listados jerárquicos (departamentos, cargos) anteponen un "└ " al
    // nombre para dibujar el árbol en pantalla, y ese adorno no debe viajar al
    // Excel ni al PDF. Se clona la celda y se le quitan esos nodos antes de
    // leer el texto, en vez de recortar caracteres a ciegas.
    const textoCelda = c => {
        if (!c.querySelector('[data-no-export]')) {
            return (c.innerText || c.textContent || '').replace(/\s+/g, ' ').trim();
        }
        const copia = c.cloneNode(true);
        copia.querySelectorAll('[data-no-export]').forEach(n => n.remove());
        return (copia.textContent || '').replace(/\s+/g, ' ').trim();
    };
    const rows = trs.map(tr => Array.from(tr.cells)
        .filter((c, i) => !skip.has(i))
        .map(textoCelda));
    return { headers, rows };
}
// Convierte una imagen (misma URL de origen) a data-URI base64, cacheado en
// memoria — evita volver a descargarla en cada exportación. Degrada a null
// sin romper la exportación si la imagen no está disponible.
let _sigturLogosCache = null;
function sigturLogosBase64() {
    if (_sigturLogosCache) return _sigturLogosCache;
    const aBase64 = url => url
        ? fetch(url).then(r => r.ok ? r.blob() : null)
            .then(blob => blob ? new Promise(res => {
                const fr = new FileReader();
                fr.onload = () => res(fr.result);
                fr.onerror = () => res(null);
                fr.readAsDataURL(blob);
            }) : null)
            .catch(() => null)
        : Promise.resolve(null);
    _sigturLogosCache = Promise.all([
        aBase64(window.SIGTUR_LOGO_ALCALDIA),
        aBase64(window.SIGTUR_LOGO_IMATUR),
    ]).then(([alcaldia, imatur]) => ({ alcaldia, imatur }));
    return _sigturLogosCache;
}

// `opciones.imagen` (data URI): una imagen que va entre el título y la tabla —
// la usan las gráficas de Indicadores para exportar «gráfica + datos» en un PDF.
async function sigturExportarTabla(table, modo, trs, opciones) {
    opciones = opciones || {};
    const titulo = opciones.titulo || sigturTituloListado(table);
    const { headers, rows } = sigturTablaMatriz(table, trs);
    if (!headers.length) { if (window.showToast) showToast('Exportar', 'No hay datos para exportar.', 'warning'); return; }
    const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const ahora = new Date();
    const emitido = 'Emitido en Cumaná el ' + sigturFechaLarga(ahora) + ' a las ' + sigturHoraCorta(ahora);
    const conteo = rows.length + (rows.length === 1 ? ' registro' : ' registros');
    const rif = window.SIGTUR_RIF || 'G-20008498-7';
    // Mismas cinco líneas que el membrete del servidor
    // (app/views/inc/membrete.php, XlsxMultiSheet y ReportesExportTrait).
    const membrete = ['REPÚBLICA BOLIVARIANA DE VENEZUELA',
        'ALCALDÍA BOLIVARIANA DEL MUNICIPIO SUCRE',
        'INSTITUTO MUNICIPAL AUTÓNOMO DE TURISMO (IMATUR-SUCRE)',
        'CUMANÁ, ESTADO SUCRE',
        'RIF. ' + rif];
    if (modo === 'excel') {
        // El archivo lo escribe el SERVIDOR, no el navegador.
        //
        // Antes se armaba aquí un HTML con extensión .xls. Excel lo abría, pero
        // **no dibuja imágenes en `data:` URI**: el membrete salía con dos
        // recuadros rotos donde van los logos, y las celdas que los contenían
        // estrechaban la primera y la última columna (la cédula se partía en dos
        // líneas). Mandando las filas a `ExportarController::tabla()` se obtiene
        // un .xlsx de verdad, con los logos anclados como imagen, el mismo que
        // generan los reportes de Análisis.
        //
        // Se envía lo que el usuario TIENE EN PANTALLA (ya filtrado por el
        // buscador, todas las páginas), así el servidor no tiene que rehacer la
        // consulta de cada módulo. Va por POST: una tabla completa no cabe en
        // una URL, y el listado no queda en el historial del navegador.
        const f = document.createElement('form');
        f.method = 'POST';
        f.action = (window.SIGTUR_URL_ROOT || '') + '/exportar/tabla';
        f.style.display = 'none';
        // `data-no-token`: el token de un solo uso es para evitar que un alta se
        // grabe dos veces; aquí no se escribe nada y bloquearía exportar dos
        // veces seguidas sin recargar.
        f.setAttribute('data-no-token', '');
        const campo = (n, v) => {
            const i = document.createElement('input');
            i.type = 'hidden'; i.name = n; i.value = v;
            f.appendChild(i);
        };
        campo('titulo', titulo);
        campo('headers', JSON.stringify(headers));
        campo('rows', JSON.stringify(rows));
        document.body.appendChild(f);
        f.submit();
        setTimeout(() => f.remove(), 2000);
        return;
    }

    // PDF: documento limpio en un iframe oculto → diálogo de impresión (Guardar como PDF).
    // Aquí los logos SÍ se pueden incrustar: lo pinta el navegador, no Excel.
    const logos = await sigturLogosBase64();
    const logoImg = (src, alt) => src
        ? '<img src="' + src + '" alt="' + alt + '">'
        : '<span class="lg-hueco"></span>';

    // El <title> se deja vacío A PROPÓSITO: Chrome lo imprime en el encabezado
    // de cada hoja junto a la fecha y la URL. Con @page{margin:0} no queda sitio
    // para esa franja y desaparece (ver más abajo); el título vacío es el
    // segundo cinturón, para que ni siquiera aparezca si el usuario reactiva
    // los encabezados del navegador.
    // Mismo alto de logo que el membrete PHP (ConfigSistema::ALTO_LOGO_MEMBRETE).
    const altoLogo = (window.SIGTUR_ALTO_LOGO || 84) + 'px';
    let h = '<html><head><meta charset="UTF-8"><title></title><style>'
        + 'body{font-family:Arial,Helvetica,sans-serif;color:#222;margin:0;padding:14mm 12mm}'
        // Sello de emisión en la esquina, DIBUJADO POR EL DOCUMENTO.
        // Sustituye a la fecha que ponía Chrome en su encabezado: esa venía
        // acompañada de la URL y del nombre del módulo, que no debían salir en
        // un documento oficial, y al quitar el margen de página se fue todo.
        // Al ser `position:fixed`, Chrome lo repite en TODAS las hojas — que es
        // justo lo que se quiere en un listado de varias páginas.
        + '.sello{position:fixed;top:5mm;left:12mm;font-size:8px;color:#777;letter-spacing:.02em}'
        + '.mbr{display:flex;align-items:center;gap:14px;margin-bottom:4px}'
        + '.mbr img{height:' + altoLogo + ';width:auto;object-fit:contain;flex-shrink:0}'
        + '.lg-hueco{width:' + altoLogo + ';flex-shrink:0}'
        + '.mb{flex:1;text-align:center;font-size:10px;color:#111;line-height:1.65;'
        + 'text-transform:uppercase;font-weight:700;letter-spacing:.01em}'
        + '.regla{border:none;border-top:1px solid #111;margin:4px 0 14px}'
        + 'h1{font-size:15px;text-align:center;margin:0 0 3px;letter-spacing:.01em}'
        + '.mt{text-align:center;font-size:10.5px;color:#555;margin:0}'
        + '.mt b{color:#222}'
        + '.graf{text-align:center;margin:10px 0 4px}.graf img{max-width:100%;max-height:105mm}'
        // Bloque previo a la tabla (gráficas con detalle): qué muestra + resumen.
        + '.intro{font-size:11px;line-height:1.5;margin:8px 0 6px;padding:6px 9px;background:#f3f6f3;border-left:3px solid #1b5e20}'
        + 'h2{font-size:12px;margin:12px 0 5px;color:#1b5e20}'
        + 'table.res{width:auto;min-width:50%;margin-bottom:4px}td.c{text-align:center}'
        + 'table{width:100%;border-collapse:collapse;font-size:10.5px}'
        + 'th,td{border:1px solid #999;padding:5px 7px;text-align:left}'
        + 'th{background:#1b5e20;color:#fff;text-align:center}'
        + 'tbody tr:nth-child(even) td{background:#f3f6f3}'
        // Los encabezados de columna se repiten en cada hoja.
        + 'thead{display:table-header-group}'
        + 'tfoot{display:table-footer-group}'
        // MÁRGENES DE LAS HOJAS 2 EN ADELANTE.
        // El `padding` del body solo vale para la PRIMERA hoja: en las
        // siguientes la tabla arrancaba pegada al borde del papel y encima
        // chocaba con el sello de la esquina. Estas dos filas vacías van en
        // `thead`/`tfoot`, que Chrome **repite en todas las hojas**, así que
        // hacen de margen superior e inferior en cada una.
        + 'tr.sp td{border:none;height:11mm;padding:0;background:#fff}'
        // `margin:0` en @page es lo que quita el encabezado y el pie que Chrome
        // dibuja por su cuenta (fecha · título · URL · nº de página): sin margen
        // de página no tiene dónde ponerlos.
        + '@page{size:landscape;margin:0}</style></head><body>';
    // Fecha y hora cortas en la esquina (la marca de emisión que el navegador
    // ponía antes). Va antes del membrete para que quede en la capa de arriba.
    h += '<div class="sello">' + esc(sigturFechaCorta(ahora) + ', ' + sigturHoraCorta(ahora)) + '</div>';
    h += '<div class="mbr">' + logoImg(logos.alcaldia, 'Alcaldía de Cumaná')
       + '<div class="mb">' + membrete.map(esc).join('<br>') + '</div>'
       + logoImg(logos.imatur, 'IMATUR') + '</div>';
    h += '<hr class="regla">';
    h += '<h1>' + esc(titulo) + '</h1>';
    h += '<div class="mt">' + esc(emitido) + '</div>';
    h += '<div class="mt"><b>' + esc(conteo) + '</b></div>';
    if (opciones.imagen) h += '<div class="graf"><img src="' + opciones.imagen + '" alt=""></div>';
    // HTML ya escapado por quien llama (sigtur-graficas.js): qué muestra + resumen.
    if (opciones.introHtml) h += opciones.introHtml;
    const sp = '<tr class="sp"><td colspan="' + Math.max(1, headers.length) + '"></td></tr>';
    h += '<table>'
       + '<thead>' + sp + '<tr>' + headers.map(c => '<th>' + esc(c) + '</th>').join('') + '</tr></thead>'
       + '<tfoot>' + sp + '</tfoot>'
       + '<tbody>';
    rows.forEach(r => { h += '<tr>' + r.map(c => '<td>' + esc(c) + '</td>').join('') + '</tr>'; });
    h += '</tbody></table></body></html>';
    const ifr = document.createElement('iframe');
    ifr.setAttribute('aria-hidden', 'true');
    ifr.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
    document.body.appendChild(ifr);
    const doc = ifr.contentWindow.document;
    doc.open(); doc.write(h); doc.close();
    // Esperar a que los logos estén decodificados: si se abre el diálogo antes,
    // el PDF sale con los huecos vacíos donde van las imágenes.
    const imgs = Array.from(doc.images || []);
    await Promise.all(imgs.map(im => im.complete
        ? Promise.resolve()
        : new Promise(res => { im.onload = im.onerror = res; })));
    setTimeout(() => {
        try { ifr.contentWindow.focus(); ifr.contentWindow.print(); } catch (e) {}
        setTimeout(() => ifr.remove(), 1500);
    }, 250);
}
window.sigturExportarTabla = sigturExportarTabla;

function initRowActions(root) {
    (root || document).querySelectorAll('.row-action').forEach(el => {
        if (el.dataset.iconified) return;
        el.dataset.iconified = '1';
        const icon = el.querySelector('i, svg, img');
        if (!icon) return; // sin ícono → conservar el texto tal cual
        let texto = '';
        el.childNodes.forEach(n => { if (n.nodeType === 3) texto += n.textContent; });
        texto = texto.replace(/\s+/g, ' ').trim();
        if (texto) {
            if (!el.getAttribute('title'))      el.setAttribute('title', texto);
            if (!el.hasAttribute('aria-label')) el.setAttribute('aria-label', texto);
            el.childNodes.forEach(n => { if (n.nodeType === 3) n.textContent = ''; });
        }
        el.classList.add('is-icon');
    });
}
window.initRowActions = initRowActions;

/**
 * Tablas legibles en el teléfono (2026-10-13). En pantallas angostas una tabla
 * de 6 columnas se aprieta hasta partir las palabras letra por letra. Aquí cada
 * celda de `table.sig-table` recibe `data-label` con el nombre de su columna, y
 * el CSS (`@media (max-width: 640px)`, `.is-stack`) convierte cada fila en una
 * tarjeta «etiqueta · valor». En escritorio no cambia nada.
 *
 * Se salta: tablas con `data-no-stack` (en la tabla o en su contenedor), sin
 * `thead`, o con encabezado de varias filas (columnas agrupadas: las etiquetas
 * no se podrían asignar bien y conviene más el desplazamiento horizontal).
 * Las celdas con contenido de bloque (formularios, tablas, detalles) llevan
 * `td-stack`: la etiqueta va arriba y el contenido debajo, a todo el ancho.
 * Idempotente; para filas inyectadas por AJAX, llamar `window.initTablasApiladas()`.
 */
function initTablasApiladas(root) {
    (root || document).querySelectorAll('table.sig-table').forEach(table => {
        if (table.closest('[data-no-stack]')) return;
        const thead = table.tHead;
        if (!thead || thead.rows.length !== 1) return;

        const labels = [];
        Array.from(thead.rows[0].cells).forEach(th => {
            const span = Math.max(1, th.colSpan || 1);
            const txt = (th.textContent || '').replace(/\s+/g, ' ').trim();
            const vacio = th.classList.contains('col-actions') || txt === '';
            for (let i = 0; i < span; i++) labels.push(vacio ? '' : txt);
        });

        table.classList.add('is-stack');
        const wrap = table.closest('.sig-table-wrap');
        if (wrap) wrap.classList.add('has-stack');

        Array.from(table.tBodies).forEach(tb => Array.from(tb.rows).forEach(tr => {
            if (tr.dataset.stacked) return;
            tr.dataset.stacked = '1';
            let col = 0;
            Array.from(tr.cells).forEach(td => {
                const span = Math.max(1, td.colSpan || 1);
                // Una celda que ocupa toda la fila (estado vacío, separador) no lleva etiqueta.
                if (span < labels.length && !td.hasAttribute('data-label')) td.setAttribute('data-label', labels[col] || '');
                if (td.querySelector('table, form, .collapse, ul, ol, textarea')) td.classList.add('td-stack');
                col += span;
            });
        }));

        // Filas que llegan después (AJAX, filtros que repintan el tbody).
        if (!table.dataset.stackObs && window.MutationObserver) {
            table.dataset.stackObs = '1';
            new MutationObserver(() => initTablasApiladas(table.parentNode))
                .observe(table, { childList: true, subtree: false });
            Array.from(table.tBodies).forEach(tb =>
                new MutationObserver(() => initTablasApiladas(table.parentNode)).observe(tb, { childList: true }));
        }
    });
}
window.initTablasApiladas = initTablasApiladas;

/**
 * Encabezado de página en el teléfono (2026-10-13): cuando `.page__actions`
 * tiene 4 o más botones secundarios, se pliegan en `.page__actions-more`
 * detrás de un botón «Más opciones (N)». Los principales (primary / success /
 * danger) quedan siempre a la vista.
 *
 * En escritorio no cambia nada: `.page__actions-more` es `display: contents`
 * (sus botones siguen siendo parte del mismo flex, en el mismo orden) y el
 * botón «Más opciones» está oculto. El plegado lo aplica solo el CSS móvil.
 * Opt-out: `data-no-plegar` en `.page__actions`.
 */
function initAccionesMovil(root) {
    (root || document).querySelectorAll('.page__actions:not([data-no-plegar])').forEach(acc => {
        if (acc.dataset.plegado) return;
        acc.dataset.plegado = '1';
        const esPrincipal = el => /\bbtn-sig--(primary|success|danger)\b/.test(el.className);
        const secundarios = Array.from(acc.children).filter(el =>
            el.matches('a.btn-sig, button.btn-sig') && !esPrincipal(el));
        if (secundarios.length < 4) return;

        const more = document.createElement('div');
        more.className = 'page__actions-more';
        more.id = 'pam_' + Math.random().toString(36).slice(2, 8);
        acc.insertBefore(more, secundarios[0]);       // mismo lugar: el orden de escritorio no cambia
        secundarios.forEach(el => more.appendChild(el));

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn-sig btn-sig--ghost page__actions-toggle';
        btn.setAttribute('aria-expanded', 'false');
        btn.setAttribute('aria-controls', more.id);
        const pintar = abierto => {
            btn.innerHTML = '<i class="bi bi-' + (abierto ? 'chevron-up' : 'three-dots') + '"></i> '
                + (abierto ? 'Menos opciones' : 'Más opciones (' + secundarios.length + ')');
        };
        pintar(false);
        btn.addEventListener('click', () => {
            const abierto = more.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            pintar(abierto);
        });
        acc.insertBefore(btn, more);
    });
}
window.initAccionesMovil = initAccionesMovil;

/**
 * Recalcula el estado (habilitado/deshabilitado) de los botones submit de todos
 * los formularios según su validez. Útil tras cambios programáticos o navegación.
 */
function sigturRefreshButtons() {
    document.querySelectorAll('form.needs-validation').forEach(f => {
        if (typeof f.__sigToggle === 'function') f.__sigToggle();
    });
}
window.sigturRefreshButtons = sigturRefreshButtons;

function initSigturValidations() {
    // 1. Inicializar Validaciones de Boostrap (Submits)
    const forms = document.querySelectorAll('.needs-validation, form:not(.no-validate)');
    
    Array.from(forms).forEach(form => {
        // Enforce Bootstrap validation style
        form.classList.add('needs-validation');
        form.setAttribute('novalidate', '');
        
        // Evitar duplicar el listener
        if(form.dataset.validationAttached) return;
        
        form.addEventListener('submit', event => {
            // Mismo criterio que el botón (toggleBtns): solo cuentan los campos
            // visibles y habilitados. Con form.checkValidity() un `required` de un
            // bloque oculto (p. ej. «Niño/a sin cédula» al inscribir a un adulto)
            // bloqueaba el envío en silencio: el botón activo y nada pasaba.
            let valido = true;
            form.querySelectorAll('input, select, textarea').forEach(el => {
                if (el.disabled || el.offsetParent === null) return;
                if (!el.checkValidity()) valido = false;
            });
            if (!valido) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);

        // Botón submit deshabilitado hasta que el formulario sea válido (campos requeridos OK).
        // Excepción: forms marcados data-no-toggle (p. ej. filtros) no se tocan.
        if (!form.hasAttribute('data-no-toggle')) {
            const toggleBtns = () => {
                // Validez considerando sólo campos visibles y habilitados:
                // evita que un required dentro de un bloque oculto (display:none)
                // deje el botón bloqueado para siempre.
                let ok = true;
                form.querySelectorAll('input, select, textarea').forEach(el => {
                    if (el.disabled) return;
                    if (el.offsetParent === null) return; // no visible (incluye type=hidden)
                    if (!el.checkValidity()) ok = false;
                });
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(b => {
                    b.disabled = !ok;
                });
            };
            form.__sigToggle = toggleBtns;
            form.addEventListener('input', toggleBtns);
            form.addEventListener('change', toggleBtns);
        }

        form.dataset.validationAttached = 'true';
    });

    // 2. Interceptar el tipeo (Input Formatting)
    const inputs = document.querySelectorAll('input, textarea');
    
    inputs.forEach(input => {
        if(input.dataset.formatAttached) return;

        // -- REGLAS POR NAME O ID --
        const name = (input.name || '').toLowerCase();
        const id = (input.id || '').toLowerCase();
        const type = input.type;
        
        // CÉDULAS — solo números, máximo 8 dígitos
        // Excepción: campos "libre" (ID escolar / extranjeros sin cédula venezolana)
        // que pueden contener letras u otra longitud.
        if ((name.includes('cedula') || id.includes('cedula')) && !name.includes('libre') && !id.includes('libre')) {
            input.setAttribute('pattern', '^[1-9]\\d{5,7}$');
            input.setAttribute('maxlength', '8');
            input.setAttribute('inputmode', 'numeric');
            input.title = "Solo números (6 a 8 dígitos, sin empezar en 0).";
            input.addEventListener('input', formatCedula);
            if(input.value) formatCedula({target: input}); // Format existing
        }
        
        // NOMBRES Y APELLIDOS — solo letras y espacios.
        //
        // Excepción `data-nombre-libre`: hay campos que se llaman "nombre" pero
        // NO son el nombre de una persona, sino la denominación de algo — un
        // horario ("OAC Matutino (7:00am–12:00pm)"), un departamento
        // ("Relaciones Inter-Institucionales"), un feriado ("Santa Inés
        // (Cumaná)") o un grado ("Profesional / Licenciado"). Con la regla de
        // persona, esos registros **no se pueden guardar**: el formulario se
        // niega a enviarse y el usuario solo ve "Hazlo coincidir con el formato
        // solicitado". Marcándolos, se les aplica la capitalización de texto
        // libre (B5), que respeta números y signos.
        const nombreLibre = input.hasAttribute('data-nombre-libre');
        if (!nombreLibre && (name.includes('nombre') || name.includes('apellido') || id.includes('nombre') || id.includes('apellido'))) {
            // Permitir solo letras y espacios
            input.setAttribute('pattern', '^[a-zA-ZáéíóúÁÉÍÓÚñÑ\\s]+$');
            input.title = "Solo puede contener letras y espacios.";
            input.addEventListener('input', formatNombreApellido);
        } else if (nombreLibre && (type === 'text' || input.tagName === 'TEXTAREA')) {
            input.addEventListener('input', formatCapitalizar);
            if (input.value) formatCapitalizar({ target: input });
        }

        // TELÉFONOS — prefijo venezolano (select) + 7 dígitos
        if (name.includes('telefono') || id.includes('telefono') || type === 'tel') {
            initTelefonoInput(input);
        }

        // CORREO ELECTRÓNICO — formato válido + bloqueo de símbolos especiales
        if (name.includes('correo') || name.includes('email') || id.includes('correo') || id.includes('email') || type === 'email') {
            initEmailInput(input);
        }

        // RIF VENEZOLANO — letra (V/E/J/P/G/C) + 8 dígitos + verificador
        // (evita falsos positivos como "tarifa": exige 'rif' como token).
        if (/(^|[_-])rif([_-]|$)/.test(name) || /(^|[_-])rif([_-]|$)/.test(id)) {
            initRifInput(input);
        }

        // CAPITALIZACIÓN (B5): primera letra de cada palabra en mayúscula, donde aplique.
        // Aplica a texto libre (input text / textarea con name), excluyendo identificadores,
        // códigos y credenciales, y los campos ya gobernados por reglas propias.
        const esTextoLibre = (type === 'text' || input.tagName === 'TEXTAREA');
        const yaGobernado = name.includes('nombre') || name.includes('apellido') ||
                            name.includes('cedula') || name.includes('correo') ||
                            name.includes('email')  || name.includes('telefono') ||
                            name.includes('rif')    || name.includes('codigo') ||
                            name.includes('serial')|| name.includes('url') ||
                            name.includes('password') || name.includes('clave') ||
                            name.includes('usuario') || name.includes('user') ||
                            name.includes('buscar')  || name.includes('search') ||
                            name.includes('libre');
        if (esTextoLibre && name && !yaGobernado && !input.classList.contains('js-no-capitalize')) {
            input.addEventListener('input', formatCapitalizar);
            if (input.value) formatCapitalizar({ target: input });
        }

        // FECHAS DE NACIMIENTO (incluye fecha_nac_libre de participantes)
        if (type === 'date' && (name.includes('nacimiento') || name.includes('fecha_nac') || id.includes('nacimiento') || id.includes('fecha_nac') || input.classList.contains('js-edad'))) {
            // No permitir fechas futuras — sin pisar un max más estricto ya definido
            // (p. ej. fecha_nac_libre con tope de edad 5–12 en participantes).
            if (!input.getAttribute('max')) {
                input.setAttribute('max', new Date().toISOString().split('T')[0]);
            }
            // Cálculo de edad + validación (opt-in con clase .js-edad)
            if (input.classList.contains('js-edad')) {
                initEdadInput(input);
            }
        }

        input.dataset.formatAttached = 'true';
    });

    // Selects con búsqueda (combobox)
    document.querySelectorAll('select.js-search').forEach(initSearchSelect);

    // Estado inicial de los botones submit (tras enganchar validaciones/realces)
    sigturRefreshButtons();
}

/**
 * Convierte un <select class="js-search"> en un combobox con buscador:
 * un campo de texto filtra las opciones y al elegir una se fija el valor del
 * select original (que queda oculto pero sigue enviándose en el POST).
 * Sin librerías externas. Idempotente. Mantiene la validación `required`
 * a través del campo visible (setCustomValidity) para integrarse con el
 * patrón "botón deshabilitado hasta que el formulario sea válido".
 */
function initSearchSelect(sel) {
    if (sel.dataset.searchAttached) return;
    sel.dataset.searchAttached = '1';

    const opciones = Array.from(sel.options).filter(o => o.value !== '');
    const placeholder = (sel.options[0] && sel.options[0].value === '')
        ? sel.options[0].textContent.trim() : 'Buscar...';
    const requerido = sel.hasAttribute('required');
    sel.removeAttribute('required'); // la validación la lleva el campo visible

    const wrap  = document.createElement('div');
    wrap.className = 'sig-search-select';

    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'sig-input sig-search-select__input';
    input.setAttribute('placeholder', placeholder);
    input.setAttribute('autocomplete', 'off');
    input.setAttribute('role', 'combobox');
    if (requerido) input.required = true;

    const caret = document.createElement('i');
    caret.className = 'bi bi-chevron-down sig-search-select__caret';

    const panel = document.createElement('div');
    panel.className = 'sig-search-select__panel';
    panel.style.display = 'none';

    // Setter nativo del select: para cambios internos sin disparar el sync
    // (evita que al teclear se borre el texto del buscador).
    const _selValueDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    const nativeSet = (v) => { if (_selValueDesc && _selValueDesc.set) _selValueDesc.set.call(sel, v); else sel.value = v; };

    const setValidity = () => {
        if (requerido) input.setCustomValidity(sel.value ? '' : 'Seleccione una opción de la lista.');
    };
    const pick = (val, text) => {
        nativeSet(val);
        input.value = text;
        setValidity();
        cerrar();
        sel.dispatchEvent(new Event('change', { bubbles: true }));
    };
    const render = (filtro) => {
        const f = (filtro || '').toLowerCase().trim();
        panel.innerHTML = '';
        const matches = opciones.filter(o => o.textContent.toLowerCase().includes(f));
        if (matches.length === 0) {
            const vacio = document.createElement('div');
            vacio.className = 'sig-search-select__empty';
            vacio.textContent = 'Sin coincidencias';
            panel.appendChild(vacio);
            return;
        }
        matches.forEach(o => {
            const item = document.createElement('div');
            item.className = 'sig-search-select__item';
            item.textContent = o.textContent.trim();
            if (o.value === sel.value) item.classList.add('is-selected');
            item.addEventListener('mousedown', e => { e.preventDefault(); pick(o.value, o.textContent.trim()); });
            panel.appendChild(item);
        });
    };
    // Ubica el panel (position:fixed) bajo el input; si no cabe debajo, lo abre hacia arriba.
    const posicionar = () => {
        const r = input.getBoundingClientRect();
        const alto = Math.min(panel.scrollHeight, 264);
        const espacioAbajo = window.innerHeight - r.bottom;
        panel.style.width = r.width + 'px';
        panel.style.left  = r.left + 'px';
        if (espacioAbajo < alto + 8 && r.top > espacioAbajo) {
            panel.style.top = ''; panel.style.bottom = (window.innerHeight - r.top + 4) + 'px';
        } else {
            panel.style.bottom = ''; panel.style.top = (r.bottom + 4) + 'px';
        }
    };
    const abrir  = () => { render(input.value === valorTexto() ? '' : input.value); panel.style.display = 'block'; posicionar(); wrap.classList.add('is-open'); };
    const cerrar = () => { panel.style.display = 'none'; wrap.classList.remove('is-open'); };
    const valorTexto = () => { const o = opciones.find(x => x.value === sel.value); return o ? o.textContent.trim() : ''; };
    // Reubicar mientras está abierto (scroll de cualquier contenedor / resize)
    const onReposicionar = () => { if (panel.style.display !== 'none') posicionar(); };
    window.addEventListener('resize', onReposicionar);
    window.addEventListener('scroll', onReposicionar, true);

    input.addEventListener('focus', abrir);
    input.addEventListener('input', () => { nativeSet(''); setValidity(); render(input.value); panel.style.display = 'block'; posicionar(); wrap.classList.add('is-open'); });
    input.addEventListener('keydown', e => {
        if (e.key === 'Enter') {
            const q = (input.value || '').toLowerCase().trim();
            const match = opciones.find(o => o.textContent.toLowerCase().includes(q));
            if (match) { e.preventDefault(); pick(match.value, match.textContent.trim()); }
        } else if (e.key === 'Escape') {
            cerrar();
        }
    });
    input.addEventListener('blur', () => setTimeout(cerrar, 150));

    // Sincroniza el campo visible con el valor actual del select (para prefill
    // en edición, reseteos de formulario o cambios por código).
    const syncFromSelect = () => { input.value = valorTexto(); setValidity(); };

    // Interceptar asignaciones programáticas a select.value (p. ej. prefill al editar)
    if (_selValueDesc && _selValueDesc.configurable) {
        Object.defineProperty(sel, 'value', {
            configurable: true,
            get() { return _selValueDesc.get.call(this); },
            set(v) { _selValueDesc.set.call(this, v); syncFromSelect(); }
        });
    }
    // Reseteo del formulario contenedor
    if (sel.form) sel.form.addEventListener('reset', () => setTimeout(syncFromSelect, 0));

    // Valor preseleccionado (modo edición)
    syncFromSelect();

    sel.style.display = 'none';
    sel.insertAdjacentElement('afterend', wrap);
    wrap.appendChild(input);
    wrap.appendChild(caret);
    wrap.appendChild(panel);
}
window.initSearchSelect = initSearchSelect;

/**
 * Calcula la edad (años cumplidos) a partir de una fecha 'YYYY-MM-DD'.
 * Devuelve null si la fecha es vacía o inválida.
 */
function sigturEdad(fechaStr) {
    if (!fechaStr) return null;
    const f = new Date(fechaStr + 'T00:00:00');
    if (isNaN(f.getTime())) return null;
    const h = new Date();
    let edad = h.getFullYear() - f.getFullYear();
    const m = h.getMonth() - f.getMonth();
    if (m < 0 || (m === 0 && h.getDate() < f.getDate())) edad--;
    return edad;
}
// Expuesto por si algún módulo lo necesita (no pisa definiciones locales existentes).
if (typeof window.sigturEdad === 'undefined') window.sigturEdad = sigturEdad;

/**
 * Conecta un <input type="date" class="js-edad"> con cálculo de edad en vivo
 * y validación opcional de rango (data-edad-min / data-edad-max).
 * Muestra "N años" bajo el campo (o en data-edad-target) y bloquea fuera de rango.
 */
function initEdadInput(input) {
    if (input.dataset.edadAttached) return;
    input.dataset.edadAttached = 'true';

    // Elemento donde mostrar la edad: data-edad-target, #<id>_edad, o uno creado al vuelo
    let badge = null;
    if (input.dataset.edadTarget) badge = document.getElementById(input.dataset.edadTarget);
    if (!badge && input.id) badge = document.getElementById(input.id + '_edad');
    if (!badge) {
        badge = document.createElement('small');
        if (input.id) badge.id = input.id + '_edad';
        badge.style.display = 'block';
        badge.style.marginTop = '4px';
        badge.style.fontWeight = '600';
        input.insertAdjacentElement('afterend', badge);
    }

    // update() relee data-edad-min/max en cada cambio → permite ajustar el rango en vivo
    const update = () => {
        const min = input.dataset.edadMin ? parseInt(input.dataset.edadMin, 10) : null;
        const max = input.dataset.edadMax ? parseInt(input.dataset.edadMax, 10) : null;
        const hoy = new Date();
        // Restricciones nativas del datepicker (refuerzan la validación).
        // Solo se tocan si cambian: reescribir min/max en cada tecla hace que
        // Chrome reinicie el año a medio escribir (1985 quedaba en 0005).
        const fijar = (attr, v) => {
            if (v === null) { if (input.hasAttribute(attr)) input.removeAttribute(attr); }
            else if (input.getAttribute(attr) !== v) input.setAttribute(attr, v);
        };
        fijar('max', min !== null
            ? new Date(hoy.getFullYear() - min, hoy.getMonth(), hoy.getDate()).toISOString().split('T')[0]
            : hoy.toISOString().split('T')[0]); // sin futuras
        fijar('min', max !== null
            ? new Date(hoy.getFullYear() - max - 1, hoy.getMonth(), hoy.getDate() + 1).toISOString().split('T')[0]
            : null);
        const edad = sigturEdad(input.value);
        if (edad === null) { badge.textContent = ''; input.setCustomValidity(''); return; }
        let msg = '';
        if (min !== null && edad < min) msg = 'Debe tener al menos ' + min + ' años.';
        else if (max !== null && edad > max) msg = 'No puede superar ' + max + ' años.';
        input.setCustomValidity(msg);
        badge.textContent = edad + ' año' + (edad === 1 ? '' : 's') + (msg ? ' — ' + msg : '');
        badge.style.color = msg ? 'var(--danger, #EF4444)' : 'var(--text-secondary)';
    };
    input.addEventListener('input', update);
    input.addEventListener('change', update);
    // Permite forzar revalidación tras cambiar data-edad-* externamente
    input.addEventListener('edad:refresh', update);
    update();
}

/** 
 * Lógica de Formateo de Cédulas: solo dígitos, máximo 8 (sin letras ni símbolos).
 */
function formatCedula(e) {
    // Solo dígitos, sin ceros iniciales (la cédula no empieza en 0), máx. 8.
    // Ej.: "00000000" → "" ; "020000000" → "20000000" ; "20000000" se mantiene.
    e.target.value = (e.target.value || '').replace(/\D/g, '').replace(/^0+/, '').slice(0, 8);
}

/**
 * Lógica para Capitalizar palabras y eliminar números de Nombres y Apellidos
 */
function formatNombreApellido(e) {
    const input = e.target;
    const pos = input.selectionStart;
    let val = input.value;

    // Eliminar números y caracteres prohibidos
    val = val.replace(/[^a-zA-ZáéíóúüÁÉÍÓÚÜñÑ\s]/g, '');

    // Capitalizar primera letra de cada palabra respetando caracteres acentuados
    val = val.replace(/(^|[\s])([a-záéíóúüñ])/gi, (_, sep, c) => sep + c.toUpperCase());

    input.value = val;
    // Restaurar posición del cursor para no saltar al final al editar en medio
    try { input.setSelectionRange(pos, pos); } catch(_) {}
}

/**
 * Capitaliza la primera letra de cada palabra (B5) sin eliminar números ni
 * signos — apto para direcciones, profesiones, instituciones, etc.
 */
function formatCapitalizar(e) {
    const input = e.target;
    const pos = input.selectionStart;
    input.value = input.value.replace(/(^|[\s])([a-záéíóúüñ])/gi, (_, sep, c) => sep + c.toUpperCase());
    try { input.setSelectionRange(pos, pos); } catch (_) {}
}

// ── RIF venezolano: letra (V/E/J/P/G/C) + 8 dígitos + verificador ────────────
// Mismo criterio que el back (Controller::rifValido). Formato canónico: X-XXXXXXXX-X.
const SIGTUR_RIF_RE = /^[VEJPGC]-?\d{8}-?\d$/i;
function initRifInput(input) {
    if (input.dataset.rifAttached) return;
    input.dataset.rifAttached = '1';

    input.setAttribute('maxlength', '12');           // X-XXXXXXXX-X
    input.setAttribute('inputmode', 'text');
    input.setAttribute('autocapitalize', 'characters');
    input.style.textTransform = 'uppercase';
    if (!input.getAttribute('pattern')) {
        input.setAttribute('pattern', '[VEJPGCvejpgc]-?\\d{8}-?\\d');
    }
    input.title = 'RIF venezolano: letra (V/E/J/P/G/C) + 8 dígitos + verificador. Ej: J-12345678-9.';

    // Mensaje visible en vivo bajo el campo (mismo patrón que "Cédula disponible"),
    // para que el error se vea mientras se escribe y no sólo al intentar avanzar/enviar.
    let msg = input.nextElementSibling;
    if (!msg || !msg.classList || !msg.classList.contains('sig-rif-msg')) {
        msg = document.createElement('small');
        msg.className = 'sig-rif-msg';
        msg.style.display = 'block';
        msg.style.marginTop = '4px';
        msg.style.fontWeight = '600';
        input.insertAdjacentElement('afterend', msg);
    }
    const mostrarMsg = (ok, v) => {
        if (v === '' || ok) { msg.textContent = ''; msg.style.color = ''; return; }
        msg.style.color = 'var(--danger, #dc2626)';
        msg.innerHTML = '<i class="bi bi-exclamation-triangle"></i> RIF no válido. Formato: J-12345678-9.';
    };

    // Mientras escribe: mayúsculas + solo charset válido, sin reformatear (no salta el cursor).
    const live = () => {
        const v = input.value.toUpperCase().replace(/[^VEJPGC0-9-]/g, '');
        if (v !== input.value) {
            const pos = input.selectionStart;
            input.value = v;
            try { input.setSelectionRange(pos, pos); } catch (_) {}
        }
        const ok = v === '' || SIGTUR_RIF_RE.test(v);
        input.setCustomValidity(ok ? '' : 'RIF no válido. Formato: J-12345678-9.');
        mostrarMsg(ok, v);
    };
    // Al salir: normaliza al formato canónico con guiones.
    const norm = () => {
        const limpio = input.value.toUpperCase().replace(/[^VEJPGC0-9]/g, '');
        if (/^[VEJPGC]\d{9}$/.test(limpio)) {
            input.value = limpio[0] + '-' + limpio.slice(1, 9) + '-' + limpio.slice(9);
        }
        const ok = input.value === '' || SIGTUR_RIF_RE.test(input.value);
        input.setCustomValidity(ok ? '' : 'RIF no válido. Formato: J-12345678-9.');
        mostrarMsg(ok, input.value);
        if (typeof window.sigturRefreshButtons === 'function') window.sigturRefreshButtons();
    };

    input.addEventListener('input', live);
    input.addEventListener('blur', norm);
    if (input.value) norm();
}

/**
 * Lógica de formato de teléfono (Solo admite +, -, () y números) — legado, sin uso.
 */
function formatTelefono(e) {
    let val = e.target.value;
    val = val.replace(/[^0-9+\-()\s]/g, '');
    e.target.value = val;
}

// ── Correo electrónico: formato válido + sin símbolos especiales ─────────────
// Mismo criterio que el back (Controller::emailValido).
const SIGTUR_EMAIL_RE = /^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/;
function initEmailInput(input) {
    if (input.dataset.emailAttached) return;
    input.dataset.emailAttached = '1';

    input.setAttribute('inputmode', 'email');
    input.setAttribute('autocapitalize', 'off');
    input.setAttribute('autocomplete', input.getAttribute('autocomplete') || 'email');
    input.setAttribute('spellcheck', 'false');
    if (!input.getAttribute('pattern')) {
        input.setAttribute('pattern', '[A-Za-z0-9._%+\\-]+@[A-Za-z0-9.\\-]+\\.[A-Za-z]{2,}');
    }
    input.title = 'Correo válido, sin espacios ni símbolos especiales (ej: nombre@dominio.com).';

    const validar = () => {
        // Quitar espacios y cualquier carácter fuera del set permitido en correos
        const limpio = input.value.replace(/\s+/g, '').replace(/[^A-Za-z0-9._%+\-@]/g, '');
        if (limpio !== input.value) {
            const pos = input.selectionStart;
            input.value = limpio;
            try { input.setSelectionRange(pos - 1, pos - 1); } catch (e) {}
        }
        if (limpio === '') { input.setCustomValidity(''); return; } // vacío → lo gestiona required si aplica
        input.setCustomValidity(SIGTUR_EMAIL_RE.test(limpio) ? '' : 'Correo no válido. Use el formato nombre@dominio.com, sin símbolos especiales.');
    };

    input.addEventListener('input', validar);
    input.addEventListener('blur', validar);
    if (input.value) validar();
}

// ── Teléfonos venezolanos: prefijo móvil (select) + 7 dígitos ────────────────
// Formato nacional: 0XXX + 7 dígitos = 11 dígitos.
// Solo se ofrecen prefijos MÓVILES; los fijos no se muestran. Si un registro
// guardado trae un prefijo distinto (p. ej. fijo legado), se agrega como opción
// al editar para no corromper el dato.
const TEL_MOVILES = ['0412', '0414', '0416', '0424', '0426'];
const TEL_PREFIJO_DEFAULT = '0414';
// Descriptor nativo de .value para detectar asignaciones programáticas (lookup AJAX).
const _telValueDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');

/**
 * Convierte un input de teléfono en: [select de prefijo] + [input de 7 dígitos].
 * El input original queda oculto y conserva el valor combinado (prefijo+7) para el POST.
 */
function initTelefonoInput(input) {
    if (input.dataset.telAttached) return;
    input.dataset.telAttached = 'true';

    const requerido = input.hasAttribute('required');
    input.removeAttribute('required');   // el visible (numero) llevará la validación
    input.removeAttribute('pattern');

    // Construir UI
    const combo = document.createElement('div');
    combo.style.display = 'flex';
    combo.style.gap = '6px';

    const sel = document.createElement('select');
    sel.className = 'sig-select';
    sel.style.maxWidth = '108px';
    sel.innerHTML = TEL_MOVILES.map(p => `<option value="${p}">${p}</option>`).join('');

    const num = document.createElement('input');
    num.type = 'text';
    num.className = 'sig-input';
    num.style.flex = '1';
    num.setAttribute('inputmode', 'numeric');
    num.setAttribute('maxlength', '7');
    num.setAttribute('placeholder', '7 dígitos');
    // Sin esto el navegador lo toma por «usuario» cuando el formulario tiene una
    // contraseña (Mi perfil) y lo autocompleta con el nombre de usuario.
    num.setAttribute('autocomplete', 'tel-local');
    num.setAttribute('aria-label', 'Número de teléfono (7 dígitos)');
    sel.setAttribute('aria-label', 'Prefijo del teléfono');
    if (requerido) num.setAttribute('required', '');

    combo.appendChild(sel);
    combo.appendChild(num);
    input.insertAdjacentElement('afterend', combo);
    input.type = 'hidden';

    const setOriginal = (v) => { _telValueDesc.set.call(input, v); }; // sin disparar el sync

    const aplicar = () => {
        // Sanear los 7 dígitos
        num.value = num.value.replace(/\D/g, '').slice(0, 7);
        const completo = num.value.length === 7;
        if (num.value.length === 0) {
            setOriginal('');
            num.setCustomValidity(requerido ? 'Ingrese el número (7 dígitos).' : '');
        } else if (!completo) {
            setOriginal('');
            num.setCustomValidity('El número debe tener exactamente 7 dígitos.');
        } else {
            setOriginal(sel.value + num.value);
            num.setCustomValidity('');
        }
    };

    // Parsear el valor original (incluye prefijos no listados) hacia el combo
    const sincronizar = () => {
        let d = (_telValueDesc.get.call(input) || '').replace(/\D/g, '');
        // Relleno de datos de arranque («00000000000»): no es un número, se
        // muestra vacío en vez de un prefijo «0000» inexistente.
        if (/^0+$/.test(d)) d = '';
        let pref = TEL_PREFIJO_DEFAULT, resto = '';
        if (d.length === 11 && d[0] === '0') { pref = d.slice(0, 4); resto = d.slice(4, 11); }
        else if (d.length === 10) { pref = '0' + d.slice(0, 3); resto = d.slice(3, 10); }
        else if (d.length === 7) { resto = d; }
        else if (d.length > 0) { resto = d.slice(-7); }
        // Si el prefijo guardado no está entre los móviles ofrecidos (p. ej. fijo
        // legado), se agrega como opción para no perder el dato al editar.
        if (resto && !Array.from(sel.options).some(o => o.value === pref)) {
            const opt = document.createElement('option'); opt.value = pref; opt.textContent = pref; sel.appendChild(opt);
        }
        sel.value = Array.from(sel.options).some(o => o.value === pref) ? pref : TEL_PREFIJO_DEFAULT;
        num.value = resto;
        num.setCustomValidity('');
    };

    sel.addEventListener('change', aplicar);
    num.addEventListener('input', aplicar);

    // Interceptar asignaciones programáticas a .value (p. ej. autocompletar por cédula)
    Object.defineProperty(input, 'value', {
        configurable: true,
        get() { return _telValueDesc.get.call(this); },
        set(v) { _telValueDesc.set.call(this, v); sincronizar(); }
    });

    sincronizar(); // estado inicial (modo edición / valor precargado)
}
