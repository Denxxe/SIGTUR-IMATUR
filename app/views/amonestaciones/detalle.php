<?php require_once '../app/views/inc/header.php';
$e = $data['empleado'];
$eid = (int)$e->id;
$limite = (int)($data['limite'] ?? 3);
$nAmones = count($data['amonestaciones'] ?? []);
$nFaltas = count($data['faltas'] ?? []);
$ffecha = fn($f) => !empty($f) ? date('d/m/Y', strtotime($f)) : '—';
$egresado = !empty($e->fecha_egreso);
// Faltas que ya originaron una amonestación activa: no se escalan dos veces.
$faltasEscaladas = [];
foreach ($data['amonestaciones'] ?? [] as $a) {
    if (!empty($a->id_falta_origen)) $faltasEscaladas[(int)$a->id_falta_origen] = true;
}
?>

<?php
// Selector del fundamento legal (art. 79 LOTTT, mig. 099). $__sug = literal preseleccionado.
$selectFundamento = function (string $id, string $sug = '') {
    $h = '<select id="' . $id . '" name="articulo" class="sig-select" required>';
    $h .= '<option value="">— Elija el literal del art. 79 —</option>';
    foreach (Amonestacion::FUNDAMENTOS as $cod => $txt) {
        $h .= '<option value="' . $cod . '"' . ($cod === $sug ? ' selected' : '') . '>'
            . htmlspecialchars(Amonestacion::etiquetaArticulo($cod) . ' — ' . mb_strimwidth($txt, 0, 80, '…', 'UTF-8')) . '</option>';
    }
    return $h . '</select>';
};
?>
<div class="page__head anim-slide-up">
    <div class="page__title-block">
        <div class="page__eyebrow">RRHH · Disciplina</div>
        <h1 class="page__title"><?php echo htmlspecialchars($e->nombre . ' ' . $e->apellido); ?></h1>
        <p class="page__subtitle"><?php echo htmlspecialchars($e->tipo_contrato ?? ''); ?> · <?php echo htmlspecialchars($e->departamento ?? ''); ?> · C.I. <?php echo htmlspecialchars($e->cedula ?? ''); ?></p>
    </div>
    <div class="page__actions">
        <a href="<?php echo URL_ROOT; ?>/amonestaciones/index" class="btn-sig btn-sig--ghost"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<?php if ($nAmones >= $limite): ?>
    <div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-4);border-left:4px solid var(--danger,#EF4444)">
        <div class="sig-card__body u-p-sp-4 u-jc-space-between u-ai-center u-gap-12px u-fwr-wrap" style="display:flex;">
            <div>
                <strong style="color:var(--danger,#EF4444)"><i class="bi bi-exclamation-octagon"></i> Causa de despido:</strong>
                este empleado acumula <?php echo $nAmones; ?> amonestaciones (límite <?php echo $limite; ?>).
                La desincorporación es una <strong>acción manual</strong> de RRHH.
            </div>
            <?php if (!$egresado): ?>
                <a href="<?php echo URL_ROOT; ?>/empleados/detalle/<?php echo $eid; ?>?egreso=despido" class="btn-sig btn-sig--danger btn-sig--sm" style="white-space:nowrap;">
                    <i class="bi bi-box-arrow-right"></i> Procesar despido
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($nAmones === $limite - 1): ?>
    <div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-4);border-left:4px solid var(--warning,#F59E0B)">
        <div class="sig-card__body u-p-sp-4">
            <strong style="color:var(--warning,#D97706)"><i class="bi bi-exclamation-triangle"></i> En riesgo:</strong>
            una amonestación más alcanza el límite de <?php echo $limite; ?>.
        </div>
    </div>
<?php endif; ?>

<div class="row g-4 anim-slide-up">
    <!-- Faltas -->
    <div class="col-md-6">
        <div class="sig-table-wrap">
            <div class="u-jc-space-between u-ai-center u-p-12px-16px" style="display:flex;">
                <h5 class="u-m-0"><i class="bi bi-exclamation-circle"></i> Faltas (<?php echo $nFaltas; ?>)</h5>
                <button type="button" class="btn-sig btn-sig--ghost btn-sig--sm" data-bs-toggle="modal" data-bs-target="#modalFalta"><i class="bi bi-plus-lg"></i> Agregar</button>
            </div>
            <table class="sig-table">
                <thead><tr><th>Fecha</th><th>Tipo</th><th>Motivo</th><th class="col-actions">Acción</th></tr></thead>
                <tbody>
                    <?php if (empty($data['faltas'])): ?>
                        <tr><td colspan="4" class="sig-table-empty">Sin faltas registradas.</td></tr>
                    <?php else: foreach ($data['faltas'] as $f): ?>
                        <tr>
                            <td class="cell-strong"><?php echo $ffecha($f->fecha); ?></td>
                            <td><?php $ti = $f->tipo ?? Falta::TIPO_DEFAULT; $tc = $ti === 'Incumplimiento de reglas' ? 'sig-badge--warning' : 'sig-badge--neutral'; ?>
                                <span class="sig-badge <?php echo $tc; ?>" style="font-size:10px"><?php echo htmlspecialchars($ti); ?></span></td>
                            <td class="u-fs-13px"><?php echo htmlspecialchars($f->motivo ?? '—'); ?></td>
                            <td class="col-actions">
                                <?php if (isset($faltasEscaladas[(int)$f->id])): ?>
                                <span class="sig-badge sig-badge--neutral u-fs-10px" title="Ya generó una amonestación. Si se anula, podrá escalarse de nuevo."><i class="bi bi-flag-fill"></i> Amonestada</span>
                                <?php elseif (!$egresado): ?>
                                <button type="button" class="row-action js-escalar" title="Generar amonestación a partir de esta falta"
                                        data-falta="<?php echo (int)$f->id; ?>"
                                        data-articulo="<?php echo htmlspecialchars(Amonestacion::FUNDAMENTO_POR_FALTA[$f->tipo ?? Falta::TIPO_DEFAULT] ?? ''); ?>"
                                        data-desc="<?php echo htmlspecialchars($ffecha($f->fecha) . ' · ' . ($f->tipo ?? Falta::TIPO_DEFAULT) . (!empty($f->motivo) ? ' · ' . $f->motivo : '')); ?>"><i class="bi bi-flag"></i></button>
                                <?php endif; ?>
                                <button type="button" class="row-action row-action--del js-anular" title="Anular falta" data-action="<?php echo URL_ROOT; ?>/amonestaciones/eliminarFalta/<?php echo $f->id; ?>/<?php echo $eid; ?>" data-tipo="falta"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Amonestaciones -->
    <div class="col-md-6">
        <div class="sig-table-wrap">
            <div class="u-jc-space-between u-ai-center u-p-12px-16px" style="display:flex;">
                <h5 class="u-m-0"><i class="bi bi-flag"></i> Amonestaciones (<?php echo $nAmones; ?>/<?php echo $limite; ?>)</h5>
                <button type="button" class="btn-sig btn-sig--primary btn-sig--sm" data-bs-toggle="modal" data-bs-target="#modalAmonestacion"><i class="bi bi-plus-lg"></i> Agregar</button>
            </div>
            <table class="sig-table">
                <thead><tr><th>Fecha</th><th>Motivo</th><th class="col-actions">Acción</th></tr></thead>
                <tbody>
                    <?php if (empty($data['amonestaciones'])): ?>
                        <tr><td colspan="3" class="sig-table-empty">Sin amonestaciones.</td></tr>
                    <?php else: foreach ($data['amonestaciones'] as $a): ?>
                        <tr>
                            <td class="cell-strong"><?php echo $ffecha($a->fecha); ?></td>
                            <td class="u-fs-13px">
                                <?php if (!empty($a->id_falta_origen)): ?><span class="sig-badge sig-badge--neutral u-fs-10px" title="Generada a partir de una falta"><i class="bi bi-arrow-up-right"></i> desde falta</span> <?php endif; ?>
                                <?php echo htmlspecialchars($a->motivo ?? ''); ?>
                                <?php if (!empty($a->articulo)): ?>
                                    <div class="u-fs-11px u-c-text-tertiary u-mt-2px"><i class="bi bi-bank"></i> LOTTT <?php echo htmlspecialchars(Amonestacion::etiquetaArticulo($a->articulo)); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="col-actions"><a class="row-action" title="Acta de amonestación (PDF)" target="_blank" rel="noopener"
                                   href="<?php echo URL_ROOT; ?>/amonestaciones/acta/<?php echo (int)$a->id; ?>"><i class="bi bi-file-earmark-pdf"></i></a>
                                <button type="button" class="row-action row-action--del js-anular" title="Anular amonestación" data-action="<?php echo URL_ROOT; ?>/amonestaciones/eliminarAmonestacion/<?php echo $a->id; ?>/<?php echo $eid; ?>" data-tipo="amonestación"><i class="bi bi-trash"></i></button></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Falta (empleado fijo) -->
<div class="modal fade" id="modalFalta" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/amonestaciones/registrarFalta" method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Registrar falta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="id_empleado" value="<?php echo $eid; ?>">
                <div class="sig-field mb-3"><label class="sig-field__label" for="tipo">Tipo de falta <span class="req">*</span></label>
                    <select id="tipo" name="tipo" class="sig-select" required>
                        <?php foreach (Falta::TIPOS as $t): ?>
                            <option value="<?php echo $t; ?>"><?php echo $t; ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="sig-field mb-3"><label class="sig-field__label" for="fecha">Fecha <span class="req">*</span></label>
                    <input id="fecha" type="date" name="fecha" class="sig-input" required value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="sig-field"><label class="sig-field__label" for="motivo">Motivo / observación</label>
                    <textarea id="motivo" name="motivo" class="sig-textarea" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary"><i class="bi bi-check-lg"></i> Registrar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Amonestación (empleado fijo) -->
<div class="modal fade" id="modalAmonestacion" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/amonestaciones/registrarAmonestacion" method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Registrar amonestación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="id_empleado" value="<?php echo $eid; ?>">
                <div class="sig-field mb-3"><label class="sig-field__label" for="fecha_2">Fecha <span class="req">*</span></label>
                    <input id="fecha_2" type="date" name="fecha" class="sig-input" required value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="sig-field mb-3"><label class="sig-field__label" for="motivo_2">Motivo <span class="req">*</span></label>
                    <textarea id="motivo_2" name="motivo" class="sig-textarea" rows="3" required></textarea></div>
                <div class="sig-field"><label class="sig-field__label" for="articulo_2">Fundamento legal (LOTTT) <span class="req">*</span></label>
                    <?php echo $selectFundamento('articulo_2'); ?>
                    <div class="u-fs-11px u-c-text-tertiary u-mt-4px">Sale citado en el Acta de Amonestación. Texto según la G.O. N° 6.076 Ext.</div></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary"><i class="bi bi-check-lg"></i> Registrar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: confirmar escalado falta → amonestación -->
<?php
$amonActivas = count($data['amonestaciones'] ?? []);
$amonTras    = $amonActivas + 1;
?>
<div class="modal fade" id="modalEscalar" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/amonestaciones/amonestarDesdeFalta" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-flag"></i> Generar amonestación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_empleado" value="<?php echo $eid; ?>">
                <input type="hidden" name="id_falta" id="escalarFalta" value="">
                <p class="u-fs-13px" style="margin-bottom:8px;">Se registrará una amonestación a partir de esta falta:</p>
                <p id="escalarDesc" style="font-size:13px;font-weight:600;margin-bottom:12px"></p>
                <div class="sig-field mb-3"><label class="sig-field__label" for="articulo_esc">Fundamento legal (LOTTT) <span class="req">*</span></label>
                    <?php echo $selectFundamento('articulo_esc'); ?></div>
                <p style="font-size:13px;margin:0;color:<?php echo $amonTras >= Amonestacion::limiteDespido() ? 'var(--danger-600)' : 'var(--text-secondary)'; ?>">
                    El empleado quedará con <strong><?php echo $amonTras; ?>/<?php echo Amonestacion::limiteDespido(); ?></strong> amonestaciones activas<?php
                    echo $amonTras >= Amonestacion::limiteDespido() ? ' — <strong>causa de despido</strong>.' : '.'; ?>
                    Una falta se escala una sola vez.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary"><i class="bi bi-flag"></i> Generar amonestación</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Anular falta / amonestación (con motivo) -->
<div class="modal fade" id="modalAnular" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content" id="formAnular">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-trash"></i> Anular <span id="anularTipo">registro</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="u-fs-13px u-c-text-secondary">Indique el motivo por el cual se anula este registro. Quedará en el histórico y la auditoría.</p>
                <div class="sig-field">
                    <label class="sig-field__label" for="motivo_anulacion">Motivo de la anulación <span class="req">*</span></label>
                    <textarea id="motivo_anulacion" name="motivo_anulacion" class="sig-textarea" rows="3" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--danger"><i class="bi bi-trash"></i> Anular</button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalEsc = new bootstrap.Modal(document.getElementById('modalEscalar'));
    document.querySelectorAll('.js-escalar').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('escalarFalta').value = btn.dataset.falta;
            document.getElementById('escalarDesc').textContent = btn.dataset.desc || '';
            document.getElementById('articulo_esc').value = btn.dataset.articulo || '';
            modalEsc.show();
        });
    });

    var modal = new bootstrap.Modal(document.getElementById('modalAnular'));
    var form  = document.getElementById('formAnular');
    document.querySelectorAll('.js-anular').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.setAttribute('action', btn.dataset.action);
            document.getElementById('anularTipo').textContent = btn.dataset.tipo || 'registro';
            var ta = form.querySelector('[name="motivo_anulacion"]');
            if (ta) ta.value = '';
            modal.show();
        });
    });
});
</script>

<?php require_once '../app/views/inc/footer.php'; ?>
