<?php require_once '../app/views/inc/header.php';
$ver     = $data['ver'] ?? 'activos';
$egView  = ($ver === 'egresados');
$motivos = $data['motivos'] ?? [];
$origen  = $data['origen'] ?? '';
$departamento  = (int)($data['departamento'] ?? 0);
$departamentos = $data['departamentos'] ?? [];
$cargoSel      = (int)($data['cargo'] ?? 0);
$cargosOpts    = $data['cargos'] ?? [];
$nivelSel      = $data['nivel_academico'] ?? '';
$nivelesOpts   = $data['niveles'] ?? [];
$ts = fn($ing, $eg) => Empleado::tiempoServicio($ing, $eg);
$esCom = fn($e) => (($e->institucion_origen ?? 'IMATUR') !== 'IMATUR');
// Badge de vencimiento del contrato (activos): Fijos sin vencimiento; Contratados con semáforo.
$vencBadge = function ($e) {
    if (!Empleado::contratoVence($e->tipo_contrato ?? '')) return '<span class="sig-badge sig-badge--neutral" title="Sin vencimiento por tiempo">Indefinido</span>';
    if (empty($e->fecha_vencimiento_contrato)) return '<span class="sig-badge sig-badge--neutral">—</span>';
    $f = strtotime($e->fecha_vencimiento_contrato);
    $dias = floor(($f - strtotime(date('Y-m-d'))) / 86400);
    $fecha = date('d/m/Y', $f);
    if ($dias < 0)   return '<span class="sig-badge sig-badge--danger" title="Contrato vencido">Vencido · ' . $fecha . '</span>';
    if ($dias <= 30) return '<span class="sig-badge sig-badge--warning" title="Por vencer">' . $fecha . ' · ' . (int)$dias . ' d</span>';
    return '<span class="sig-badge sig-badge--info">' . $fecha . '</span>';
};
// Conteo disciplinario: amonestaciones (rojo si llega al límite de despido) + faltas.
$discBadge = function ($e) {
    $am = (int)($e->amonestaciones ?? 0);
    $fa = (int)($e->faltas ?? 0);
    if ($am === 0 && $fa === 0) return '<span class="u-c-text-tertiary">—</span>';
    $cls = $am >= 3 ? 'sig-badge--danger' : ($am > 0 ? 'sig-badge--warning' : 'sig-badge--neutral');
    $out = '<span class="sig-badge ' . $cls . '" title="Amonestaciones"><i class="bi bi-flag"></i> ' . $am . '</span>';
    if ($fa > 0) $out .= ' <span class="sig-badge sig-badge--neutral" title="Faltas injustificadas"><i class="bi bi-exclamation-circle"></i> ' . $fa . '</span>';
    return $out;
};
// Badge de elegibilidad a Fijo (3C): solo señal visual para Contratados con tiempo suficiente.
$fijoBadge = function ($e) {
    if (!Empleado::elegibleParaFijo($e)) return '';
    $a = Empleado::aniosServicio($e);
    return ' <span class="sig-badge sig-badge--success" title="Tiempo de servicio suficiente para pasar a Fijo (' . $a . ' años). Requiere carta de asignación y aprobación de Presidencia."><i class="bi bi-patch-check"></i> Elegible a fijo</span>';
};
// Badge de tipo de contrato (Fijo / Contratado / Suplente / Comisión de Servicio).
$contratoBadge = function ($e) {
    $tc  = $e->tipo_contrato ?? '';
    $map = [
        'Fijo'                 => ['sig-badge--success', 'bi-shield-check'],
        'Contratado'           => ['sig-badge--info',    'bi-file-earmark-text'],
        'Libre Nombramiento'   => ['sig-badge--brand',   'bi-award'],
        'Suplente'             => ['sig-badge--warning',  'bi-arrow-repeat'],
        'Comisión de Servicio' => ['sig-badge--neutral',  'bi-arrow-left-right'],
    ];
    [$cls, $ico] = $map[$tc] ?? ['sig-badge--neutral', 'bi-question-circle'];
    return '<span class="sig-badge ' . $cls . '"><i class="bi ' . $ico . '"></i> ' . htmlspecialchars($tc ?: '—') . '</span>';
};
// Opciones del filtro de origen
$origenOpciones = ['' => 'Todos los orígenes', 'comision' => 'Comisión de servicio'];
foreach (Empleado::INSTITUCIONES_ORIGEN as $o) $origenOpciones[$o] = $o;
$colspanBase = ($egView ? 8 : 8) + 3; // +1 Origen, +1 Contrato, +1 Contacto (activos suman Disciplina y Vencimiento)
?>

<div class="page__head anim-slide-up">
    <div class="page__title-block">
        <div class="page__eyebrow">RRHH · Gestión de Personal</div>
        <h1 class="page__title"><?php echo $data['titulo'] ?? 'Gestión de Personal'; ?></h1>
        <p class="page__subtitle">
            <?php echo $egView
                ? 'Histórico de personal egresado (renuncias, despidos, jubilaciones). Su expediente se conserva para constancias y tiempo de servicio.'
                : 'Registro y administración del personal activo de la institución.'; ?>
        </p>
    </div>
    <div class="page__actions">
        <a href="<?php echo URL_ROOT; ?>/empleados/nuevo" class="btn-sig btn-sig--primary">
            <i class="bi bi-person-plus"></i> Registrar Empleado
        </a>
    </div>
</div>

<!-- Pestañas Activos / Egresados -->
<div class="anim-slide-up u-gap-8px" style="display:flex; margin-bottom:16px;">
    <a href="<?php echo URL_ROOT; ?>/empleados/index" class="btn-sig btn-sig--sm <?php echo $egView ? 'btn-sig--ghost' : 'btn-sig--primary'; ?>">
        <i class="bi bi-people"></i> Activos
    </a>
    <a href="<?php echo URL_ROOT; ?>/empleados/index?ver=egresados" class="btn-sig btn-sig--sm <?php echo $egView ? 'btn-sig--primary' : 'btn-sig--ghost'; ?>">
        <i class="bi bi-archive"></i> Egresados (histórico)
    </a>
</div>

<!-- Filtro por origen / comisión de servicio -->
<form method="GET" action="<?php echo URL_ROOT; ?>/empleados/index" class="anim-slide-up" style="display:flex;gap:var(--sp-2);align-items:flex-end;margin-bottom:var(--sp-4);flex-wrap:wrap;">
    <?php if ($egView): ?><input type="hidden" name="ver" value="egresados"><?php endif; ?>
    <div class="sig-field u-m-0">
        <label for="emplinde_departamento" class="sig-field__label u-fs-11px">Departamento</label>
        <select id="emplinde_departamento" name="departamento" class="sig-select js-search" style="min-width:200px;" onchange="this.form.submit()">
            <option value="0">Todos los departamentos</option>
            <?php foreach ($departamentos as $d): ?>
                <option value="<?php echo $d->id; ?>" <?php echo $departamento === (int)$d->id ? 'selected' : ''; ?>><?php echo htmlspecialchars($d->nombre); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="sig-field u-m-0">
        <label for="emplinde_cargo" class="sig-field__label u-fs-11px">Cargo</label>
        <select id="emplinde_cargo" name="cargo" class="sig-select js-search" style="min-width:200px;" onchange="this.form.submit()">
            <option value="0">Todos los cargos</option>
            <?php foreach ($cargosOpts as $c): ?>
                <option value="<?php echo $c->id; ?>" <?php echo $cargoSel === (int)$c->id ? 'selected' : ''; ?>><?php echo htmlspecialchars($c->nombre); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="sig-field u-m-0">
        <label for="emplinde_nivel" class="sig-field__label u-fs-11px">Nivel académico</label>
        <select id="emplinde_nivel" name="nivel_academico" class="sig-select js-search" style="min-width:200px;" onchange="this.form.submit()">
            <option value="">Todos los niveles</option>
            <?php foreach ($nivelesOpts as $val => $lbl): ?>
                <option value="<?php echo htmlspecialchars($val); ?>" <?php echo $nivelSel === (string)$val ? 'selected' : ''; ?>><?php echo htmlspecialchars($lbl); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="sig-field u-m-0">
        <label for="emplinde_origen" class="sig-field__label u-fs-11px">Origen / Comisión de servicio</label>
        <select id="emplinde_origen" name="origen" class="sig-select" style="min-width:220px;" onchange="this.form.submit()">
            <?php foreach ($origenOpciones as $val => $lbl): ?>
                <option value="<?php echo $val; ?>" <?php echo $origen === $val ? 'selected' : ''; ?>><?php echo htmlspecialchars($lbl); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn-sig btn-sig--primary"><i class="bi bi-funnel"></i> Filtrar</button>
    <?php if ($origen !== '' || $departamento > 0 || $cargoSel > 0 || $nivelSel !== ''): ?>
        <a href="<?php echo URL_ROOT; ?>/empleados/index<?php echo $egView ? '?ver=egresados' : ''; ?>" class="btn-sig btn-sig--ghost" title="Limpiar filtros"><i class="bi bi-x-lg"></i></a>
    <?php endif; ?>
</form>

<div class="sig-table-wrap anim-slide-up" data-tabla-buscable data-por-pagina="10" data-buscar-placeholder="Buscar por nombre, cédula, cargo o departamento…"
     data-titulo-export="<?php echo $egView ? 'Listado de Personal Egresado' : 'Listado de Personal Activo'; ?>">
    <table class="sig-table">
        <thead>
            <tr>
                <th>Expediente</th>
                <th>Cédula</th>
                <th>Nombre</th>
                <th>Contacto</th>
                <th>Cargo</th>
                <th>Contrato</th>
                <th>Origen</th>
                <?php if ($egView): ?>
                    <th>F. Egreso</th>
                    <th>Motivo</th>
                    <th>Tiempo de servicio</th>
                <?php else: ?>
                    <th>Departamento</th>
                    <th>Disciplina</th>
                    <th>Vencimiento</th>
                <?php endif; ?>
                <th class="col-actions">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($data['empleados'])): ?>
                <tr><td colspan="<?php echo $colspanBase; ?>" class="sig-table-empty">
                    <?php echo $egView ? 'No hay empleados egresados.' : 'No hay empleados activos registrados.'; ?>
                    <?php echo $origen !== '' ? ' (para el filtro seleccionado)' : ''; ?>
                </td></tr>
            <?php else: ?>
                <?php foreach ($data['empleados'] ?? [] as $emp): ?>
                    <tr>
                        <td class="cell-strong"><?php echo $emp->nro_expediente ?? 'N/A'; ?></td>
                        <td><?php echo $emp->cedula ?? 'N/A'; ?></td>
                        <td><?php echo ($emp->nombre ?? 'N/A') . ' ' . ($emp->apellido ?? ''); echo $fijoBadge($emp); ?></td>
                        <td class="u-fs-12px u-c-text-secondary">
                            <?php if (!empty($emp->telefono)): ?><div><i class="bi bi-telephone u-c-text-tertiary"></i> <?php echo htmlspecialchars($emp->telefono); ?></div><?php endif; ?>
                            <?php if (!empty($emp->correo)): ?><div class="u-wb-break-all"><i class="bi bi-envelope u-c-text-tertiary"></i> <?php echo htmlspecialchars($emp->correo); ?></div><?php endif; ?>
                            <?php if (empty($emp->telefono) && empty($emp->correo)): ?>—<?php endif; ?>
                        </td>
                        <td><span class="sig-badge sig-badge--info"><?php echo $emp->cargo ?? 'Sin cargo'; ?></span></td>
                        <td><?php echo $contratoBadge($emp); ?></td>
                        <td>
                            <?php if ($esCom($emp)): ?>
                                <span class="sig-badge sig-badge--warning" title="Comisión de servicio"><i class="bi bi-arrow-left-right"></i> <?php echo htmlspecialchars($emp->institucion_origen); ?></span>
                            <?php else: ?>
                                <span class="sig-badge sig-badge--neutral">IMATUR</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($egView): ?>
                            <td><?php echo !empty($emp->fecha_egreso) ? date('d/m/Y', strtotime($emp->fecha_egreso)) : '—'; ?></td>
                            <td><span class="sig-badge sig-badge--warning"><?php echo htmlspecialchars($emp->motivo_egreso ?? '—'); ?></span></td>
                            <td><?php echo htmlspecialchars($ts($emp->fecha_ingreso ?? null, $emp->fecha_egreso ?? null)); ?></td>
                        <?php else: ?>
                            <td>
                                <?php echo $emp->departamento ?? 'Sin dpto.'; ?>
                                <?php if (!empty($emp->grupo_rotacion)): ?>
                                    <span class="sig-badge sig-badge--neutral" title="Grupo de rotación (días alternos)">Grupo <?php echo htmlspecialchars($emp->grupo_rotacion); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $discBadge($emp); ?></td>
                            <td><?php echo $vencBadge($emp); ?></td>
                        <?php endif; ?>
                        <td class="col-actions">
                            <a href="<?php echo URL_ROOT; ?>/empleados/detalle/<?php echo $emp->id; ?>" class="row-action">
                                <i class="bi bi-folder2-open"></i> Expediente
                            </a>
                            <?php if ($egView): ?>
                                <button type="button" class="row-action js-reingreso"
                                        data-id="<?php echo $emp->id; ?>"
                                        data-nombre="<?php echo htmlspecialchars($emp->nombre . ' ' . $emp->apellido); ?>">
                                    <i class="bi bi-arrow-counterclockwise"></i> Reingreso
                                </button>
                            <?php else: ?>
                                <a href="<?php echo URL_ROOT; ?>/empleados/editar/<?php echo $emp->id; ?>" class="row-action row-action--edit">
                                    <i class="bi bi-pencil"></i> Editar
                                </a>
                                <?php if ((int)($data['mi_empleado'] ?? 0) === (int)$emp->id): ?>
                                    <span class="row-action" style="opacity:.5;cursor:not-allowed;"
                                          title="No puedes procesar tu propio egreso. Debe registrarlo otro usuario con permisos sobre personal.">
                                        <i class="bi bi-person-fill-check"></i> Tu registro
                                    </span>
                                <?php else: ?>
                                    <button type="button" class="row-action row-action--del js-egreso"
                                            data-id="<?php echo $emp->id; ?>"
                                            data-nombre="<?php echo htmlspecialchars($emp->nombre . ' ' . $emp->apellido); ?>"
                                            data-ingreso="<?php echo htmlspecialchars($emp->fecha_ingreso ?? ''); ?>">
                                        <i class="bi bi-box-arrow-right"></i> Egresar
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Modal: Procesar egreso -->
<div class="modal fade" id="modalEgreso" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/empleados/egresar" method="POST" class="modal-content needs-validation" novalidate>
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-box-arrow-right"></i> Procesar egreso</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_empleado" id="eg_id">
                <p class="text-muted" style="font-size:13px;">
                    Vas a dar de baja a <strong id="eg_nombre"></strong>. El expediente se conserva en el histórico
                    de egresados (no se elimina) y seguirá disponible para constancias.
                </p>
                <div class="sig-field mb-3">
                    <label for="eg_fecha" class="sig-field__label">Fecha de egreso <span class="req">*</span></label>
                    <input type="date" name="fecha_egreso" id="eg_fecha" class="sig-input" required max="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="sig-field mb-3">
                    <label for="emplinde_motivo_egreso" class="sig-field__label">Motivo <span class="req">*</span></label>
                    <select id="emplinde_motivo_egreso" name="motivo_egreso" class="sig-input" required>
                        <option value="">— Seleccione —</option>
                        <?php foreach ($motivos as $m): ?>
                            <option value="<?php echo htmlspecialchars($m); ?>"><?php echo htmlspecialchars($m); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="sig-field mb-2">
                    <label for="emplinde_observacion_egreso" class="sig-field__label">Observación</label>
                    <textarea id="emplinde_observacion_egreso" name="observacion_egreso" class="sig-input" rows="2" placeholder="N° de oficio, detalle del motivo, etc. (opcional)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--danger"><i class="bi bi-box-arrow-right"></i> Confirmar egreso</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Reingreso -->
<div class="modal fade" id="modalReingreso" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/empleados/reingresar" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-counterclockwise"></i> Reingreso de empleado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_empleado" id="re_id">
                <p class="text-muted" style="font-size:13px;">
                    Vas a reincorporar a <strong id="re_nombre"></strong> a la nómina activa.
                    El egreso anterior queda guardado en su historial.
                </p>
                <div class="sig-field mb-2">
                    <label for="emplinde_reingreso_observacion" class="sig-field__label">Observación</label>
                    <textarea id="emplinde_reingreso_observacion" name="reingreso_observacion" class="sig-input" rows="2" placeholder="Motivo del reingreso (opcional)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary"><i class="bi bi-arrow-counterclockwise"></i> Confirmar reingreso</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const mEg = new bootstrap.Modal(document.getElementById('modalEgreso'));
    const mRe = new bootstrap.Modal(document.getElementById('modalReingreso'));

    document.querySelectorAll('.js-egreso').forEach(btn => btn.addEventListener('click', () => {
        document.getElementById('eg_id').value = btn.dataset.id;
        document.getElementById('eg_nombre').textContent = btn.dataset.nombre;
        const f = document.getElementById('eg_fecha');
        if (btn.dataset.ingreso) f.min = btn.dataset.ingreso;
        f.value = '';
        mEg.show();
    }));

    document.querySelectorAll('.js-reingreso').forEach(btn => btn.addEventListener('click', () => {
        document.getElementById('re_id').value = btn.dataset.id;
        document.getElementById('re_nombre').textContent = btn.dataset.nombre;
        mRe.show();
    }));
});
</script>

<?php require_once '../app/views/inc/footer.php'; ?>
