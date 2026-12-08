<?php require_once '../app/views/inc/header.php'; ?>

<div class="page__head anim-slide-up">
    <div class="page__title-block">
        <div class="page__eyebrow">RRHH · Vacaciones</div>
        <h1 class="page__title">Calendario de Feriados</h1>
        <p class="page__subtitle">Los feriados se descuentan al contar los días hábiles de vacaciones. Los recurrentes se repiten cada año; los movibles (Carnaval, Semana Santa) se cargan por fecha puntual.</p>
    </div>
    <div class="page__actions">
        <a href="<?php echo URL_ROOT; ?>/vacaciones/index" class="btn-sig btn-sig--ghost"><i class="bi bi-arrow-left"></i> Volver</a>
        <button type="button" class="btn-sig btn-sig--ghost" data-bs-toggle="modal" data-bs-target="#modalGenerar"><i class="bi bi-calendar2-plus"></i> Generar Carnaval y Semana Santa</button>
        <button type="button" class="btn-sig btn-sig--primary" data-bs-toggle="modal" data-bs-target="#modalFeriado"><i class="bi bi-plus-lg"></i> Agregar Feriado</button>
    </div>
</div>

<?php if (!empty($data['aniosFaltan'])): ?>
<div class="sig-alert sig-alert--warning anim-slide-up">
    <i class="bi bi-exclamation-triangle"></i>
    <div>
        <strong>Faltan los feriados movibles de <?php echo implode(', ', $data['aniosFaltan']); ?>.</strong>
        Carnaval y Semana Santa cambian de fecha cada año. Mientras no estén cargados, el sistema los
        cuenta como días hábiles y <strong>descuenta vacaciones que no corresponden</strong> — sin mostrar
        ningún error. Usa «Generar Carnaval y Semana Santa» para cargarlos.
    </div>
</div>
<?php endif; ?>

<div class="sig-table-wrap anim-slide-up" data-tabla-buscable data-por-pagina="15" data-buscar-placeholder="Buscar feriado…">
    <table class="sig-table">
        <thead><tr><th>Fecha</th><th>Nombre</th><th>Tipo</th><th class="col-actions">Acciones</th></tr></thead>
        <tbody>
            <?php if (empty($data['feriados'])): ?>
                <tr><td colspan="4" class="sig-table-empty">No hay feriados registrados.</td></tr>
            <?php else: foreach ($data['feriados'] as $f): ?>
                <tr>
                    <td class="cell-strong"><?php echo $f->recurrente ? date('d/m', strtotime($f->fecha)) : date('d/m/Y', strtotime($f->fecha)); ?></td>
                    <td><?php echo htmlspecialchars($f->nombre); ?></td>
                    <td>
                        <?php if ($f->recurrente): ?>
                            <span class="sig-badge sig-badge--info">Recurrente (cada año)</span>
                        <?php else: ?>
                            <span class="sig-badge sig-badge--warning">Puntual (movible)</span>
                        <?php endif; ?>
                    </td>
                    <td class="col-actions">
                        <button type="button" class="row-action row-action--edit btn-editar-feriado" title="Editar"
                                data-bs-toggle="modal" data-bs-target="#modalEditarFeriado"
                                data-id="<?php echo (int)$f->id; ?>"
                                data-fecha="<?php echo htmlspecialchars(date('Y-m-d', strtotime($f->fecha))); ?>"
                                data-nombre="<?php echo htmlspecialchars($f->nombre); ?>"
                                data-recurrente="<?php echo $f->recurrente ? '1' : '0'; ?>"><i class="bi bi-pencil"></i></button>
                        <a href="<?php echo URL_ROOT; ?>/vacaciones/eliminarFeriado/<?php echo (int)$f->id; ?>" class="row-action row-action--del delete-btn" title="Eliminar"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<div class="modal fade" id="modalGenerar" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/vacaciones/generarFeriados" method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Generar feriados movibles</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="u-fs-13px u-mb-14px">
                    Calcula el <strong>Lunes y Martes de Carnaval</strong> y el <strong>Jueves y Viernes Santo</strong>
                    del año indicado a partir del Domingo de Resurrección, y los carga como feriados puntuales.
                </p>
                <div class="sig-field mb-3">
                    <label class="sig-field__label" for="anio_generar">Año <span class="req">*</span></label>
                    <input type="number" id="anio_generar" name="anio" class="sig-input" required
                           min="2000" max="2100" value="<?php echo (int)date('Y') + 1; ?>">
                </div>
                <p class="u-fs-12px u-m-0" style="color:var(--text-muted,#6b7280);">
                    Se puede repetir sin riesgo: si una fecha ya está registrada, se omite. Tampoco vuelve a crear
                    un feriado que se haya eliminado a propósito.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary"><i class="bi bi-calendar2-plus"></i> Generar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalFeriado" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/vacaciones/agregarFeriado" method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Nuevo Feriado</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="sig-field mb-3"><label class="sig-field__label" for="fecha">Fecha <span class="req">*</span></label>
                    <input id="fecha" type="date" name="fecha" class="sig-input" required></div>
                <div class="sig-field mb-3"><label class="sig-field__label" for="nombre">Nombre <span class="req">*</span></label>
                    <input id="nombre" type="text" name="nombre" class="sig-input" required data-nombre-libre placeholder="Ej: Lunes de Carnaval"></div>
                <label class="u-ai-center u-gap-8px u-fs-13px u-cur-pointer" style="display:flex;" for="recurrente">
                    <input id="recurrente" type="checkbox" name="recurrente" value="1">
                    Se repite cada año (mismo mes/día) — desmarca para feriados movibles
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary"><i class="bi bi-check-lg"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditarFeriado" tabindex="-1">
    <div class="modal-dialog">
        <form id="formEditarFeriado" action="<?php echo URL_ROOT; ?>/vacaciones/editarFeriado" method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Editar Feriado</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="sig-field mb-3"><label class="sig-field__label" for="ed_fecha">Fecha <span class="req">*</span></label>
                    <input id="ed_fecha" type="date" name="fecha" class="sig-input" required></div>
                <div class="sig-field mb-3"><label class="sig-field__label" for="ed_nombre">Nombre <span class="req">*</span></label>
                    <input id="ed_nombre" type="text" name="nombre" class="sig-input" required data-nombre-libre></div>
                <label class="u-ai-center u-gap-8px u-fs-13px u-cur-pointer" style="display:flex;" for="ed_recurrente">
                    <input id="ed_recurrente" type="checkbox" name="recurrente" value="1">
                    Se repite cada año (mismo mes/día) — desmarca para feriados movibles
                </label>
                <p class="u-fs-12px u-mt-sp-3 u-mb-0" style="color:var(--text-muted,#6b7280);">
                    El cambio aplica a las vacaciones que se registren de aquí en adelante; las ya registradas conservan sus días.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary"><i class="bi bi-check-lg"></i> Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('modalEditarFeriado').addEventListener('show.bs.modal', function (ev) {
    var b = ev.relatedTarget;
    if (!b) return;
    document.getElementById('formEditarFeriado').action = '<?php echo URL_ROOT; ?>/vacaciones/editarFeriado/' + b.dataset.id;
    document.getElementById('ed_fecha').value       = b.dataset.fecha;
    document.getElementById('ed_nombre').value      = b.dataset.nombre;
    document.getElementById('ed_recurrente').checked = b.dataset.recurrente === '1';
});
</script>

<?php require_once '../app/views/inc/footer.php'; ?>
