<?php require_once '../app/views/inc/header.php';
$e = $data['empleado'] ?? null;
$isEdit = $e !== null;
$val = function ($f, $d = '') use ($e) { return ($e && isset($e->$f) && $e->$f !== null) ? htmlspecialchars($e->$f) : $d; };
$sel = function ($f, $o) use ($e) { return ($e && ($e->$f ?? null) == $o) ? 'selected' : ''; };
$chk = function ($f) use ($e) { $v = $e->$f ?? null; return ($v === true || $v === 't' || $v === '1' || $v === 1) ? 'checked' : ''; };
$pasos = ['Datos personales', 'Formación', 'Datos institucionales', 'Carga familiar', 'Resumen'];
?>

<div class="page__head anim-slide-up">
    <div class="page__title-block">
        <div class="page__eyebrow">RRHH · <?php echo $isEdit ? 'Edición' : 'Registro'; ?> de Personal</div>
        <h1 class="page__title"><?php echo $data['titulo'] ?? 'Empleado'; ?></h1>
    </div>
    <div class="page__actions">
        <a href="<?php echo URL_ROOT; ?>/empleados/index" class="btn-sig btn-sig--ghost"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<?php if (!$isEdit): ?>
<!-- Aviso de borrador recuperado. El asistente guarda lo escrito en localStorage
     para que no se pierda si el navegador se cierra; hasta ahora lo restauraba en
     silencio y parecía que el formulario "venía con datos de otro". -->
<div id="wzAvisoBorrador" class="sig-card anim-slide-up"
     style="display:none;margin-bottom:var(--sp-4);border-left:3px solid var(--warning-500,#f59e0b);">
    <div class="sig-card__body u-p-sp-3-sp-4 u-ai-center u-gap-14px u-fwr-wrap"
         style="display:flex;">
        <i class="bi bi-file-earmark-text u-fs-1_4rem u-c-warning-600xd97706"></i>
        <div class="u-flex-1 u-minw-240px">
            <strong>Recuperamos un registro sin terminar</strong><br>
            <span class="u-fs-13px u-c-text-secondary">
                Quedó a medias <span id="wzBorradorFecha"></span> &middot; puedes continuarlo o empezar de cero.
            </span>
        </div>
        <button type="button" id="wzDescartarBorrador" class="btn-sig btn-sig--ghost">
            <i class="bi bi-x-circle"></i> Descartar y empezar de cero
        </button>
    </div>
</div>
<?php endif; ?>

<!-- Stepper -->
<div class="wz-stepper anim-slide-up" id="wzStepper" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:var(--sp-5)">
    <?php foreach ($pasos as $i => $p): ?>
        <div class="wz-pill" data-pill="<?php echo $i; ?>"
             style="display:flex;align-items:center;gap:6px;padding:6px 12px;border-radius:20px;font-size:12px;font-weight:600;background:var(--bg-muted);color:var(--text-secondary);border:1px solid var(--border-subtle)">
            <span class="wz-num" style="width:18px;height:18px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:11px;background:var(--text-tertiary);color:#fff"><?php echo $i + 1; ?></span>
            <?php echo $p; ?>
        </div>
    <?php endforeach; ?>
</div>

<form action="<?php echo URL_ROOT; ?>/empleados/store" method="POST" id="wzForm" class="sig-card" data-edit="<?php echo $isEdit ? '1' : '0'; ?>">
  <div class="sig-card__body" style="padding:var(--sp-5) var(--sp-6)">
    <input type="hidden" name="id" value="<?php echo $isEdit ? (int)$e->id : ''; ?>">
    <input type="hidden" name="id_persona" value="<?php echo $isEdit ? (int)$e->id_persona : ''; ?>">

    <!-- ───────── PASO 1: Datos personales ───────── -->
    <div class="wz-step" data-step="0">
        <h5 class="mb-4"><i class="bi bi-person-vcard"></i> Datos personales</h5>
        <div class="row g-3">
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="emp_cedula">Cédula <span class="req">*</span></label>
                <input type="text" name="cedula" id="emp_cedula" class="sig-input" required value="<?php echo $val('cedula'); ?>">
                <small id="emp_cedula_msg" style="display:block;margin-top:4px;font-weight:600;"></small></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="nombre">Nombres <span class="req">*</span></label>
                <input id="nombre" type="text" name="nombre" class="sig-input" required value="<?php echo $val('nombre'); ?>"></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="apellido">Apellidos <span class="req">*</span></label>
                <input id="apellido" type="text" name="apellido" class="sig-input" required value="<?php echo $val('apellido'); ?>"></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="genero">Género <span class="req">*</span></label>
                <select id="genero" name="genero" class="sig-select" required>
                    <option value="M" <?php echo $sel('genero','M'); ?>>Masculino</option>
                    <option value="F" <?php echo $sel('genero','F'); ?>>Femenino</option>
                </select></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="emp_fecha_nac">Fecha de nacimiento <span class="req">*</span></label>
                <input type="date" name="fecha_nacimiento" id="emp_fecha_nac" class="sig-input js-edad" required
                       data-edad-min="18" data-edad-max="65" data-edad-target="emp_edad_badge"
                       value="<?php echo $val('fecha_nacimiento'); ?>">
                <small id="emp_edad_badge" style="display:block;margin-top:4px;font-weight:600;"></small>
                <small class="u-c-text-tertiary">18–65 años · comisión de servicio: 18–70.</small></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="telefono">Teléfono <span class="req">*</span></label>
                <input id="telefono" type="text" name="telefono" class="sig-input" required value="<?php echo $val('telefono'); ?>"></div></div>
            <div class="col-md-6"><div class="sig-field"><label class="sig-field__label" for="correo">Correo electrónico</label>
                <input id="correo" type="email" name="correo" class="sig-input" value="<?php echo $val('correo'); ?>"></div></div>
            <div class="col-md-6"><div class="sig-field"><label class="sig-field__label" for="parroquia_id">Parroquia <span class="req">*</span></label>
                <select id="parroquia_id" name="parroquia_id" class="sig-select" required>
                    <option value="">— Seleccione —</option>
                    <?php foreach ($data['parroquias'] ?? [] as $pq): ?>
                        <option value="<?php echo $pq->id; ?>" <?php echo $sel('parroquia_id',$pq->id); ?>><?php echo htmlspecialchars($pq->nombre); ?></option>
                    <?php endforeach; ?>
                </select></div></div>
            <div class="col-md-12"><div class="sig-field"><label class="sig-field__label" for="direccion">Dirección de habitación <span class="req">*</span></label>
                <textarea id="direccion" name="direccion" class="sig-textarea" rows="2" required><?php echo $val('direccion'); ?></textarea></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="rif">RIF <span class="req">*</span></label>
                <input id="rif" type="text" name="rif" class="sig-input" placeholder="V-XXXXXXXXX" required value="<?php echo $val('rif'); ?>"></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="estado_civil">Estado civil</label>
                <select id="estado_civil" name="estado_civil" class="sig-select">
                    <option value="">— Seleccione —</option>
                    <?php foreach (Empleado::ESTADOS_CIVILES as $ec): ?>
                        <option value="<?php echo $ec; ?>" <?php echo $sel('estado_civil',$ec); ?>><?php echo $ec; ?></option>
                    <?php endforeach; ?>
                </select></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="wz_disc">¿Discapacidad?</label>
                <div class="form-check u-pt-8px"><input class="form-check-input" type="checkbox" name="discapacidad" id="wz_disc" value="1" <?php echo $chk('discapacidad'); ?> onchange="wzToggleDisc()">
                    <label class="form-check-label" for="wz_disc">Sí, posee discapacidad</label></div></div></div>
            <div class="col-md-12" id="wz_disc_wrap" style="display:none"><div class="sig-field"><label class="sig-field__label" for="discapacidad_detalle">Detalle de la discapacidad / ajuste de horario</label>
                <input id="discapacidad_detalle" type="text" name="discapacidad_detalle" class="sig-input" value="<?php echo $val('discapacidad_detalle'); ?>"></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="centro_votacion">Centro de votación</label>
                <input id="centro_votacion" type="text" name="centro_votacion" class="sig-input" value="<?php echo $val('centro_votacion'); ?>"></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="consejo_comunal">Consejo comunal</label>
                <input id="consejo_comunal" type="text" name="consejo_comunal" class="sig-input" value="<?php echo $val('consejo_comunal'); ?>"></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="comuna">Comuna</label>
                <input id="comuna" type="text" name="comuna" class="sig-input" value="<?php echo $val('comuna'); ?>"></div></div>
        </div>
    </div>

    <!-- ───────── PASO 2: Formación ───────── -->
    <div class="wz-step" data-step="1" style="display:none">
        <h5 class="mb-4"><i class="bi bi-mortarboard"></i> Formación académica</h5>
        <div class="row g-3">
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="nivel_academico">Nivel académico</label>
                <select id="nivel_academico" name="nivel_academico" class="sig-select js-search">
                    <option value="">— Seleccione —</option>
                    <?php $nivActual = $e->nivel_academico ?? null;
                          if (!empty($nivActual) && !in_array($nivActual, Empleado::NIVELES_ACADEMICOS, true)): ?>
                        <option value="<?php echo htmlspecialchars($nivActual); ?>" selected><?php echo htmlspecialchars($nivActual); ?> (actual)</option>
                    <?php endif; ?>
                    <?php foreach (Empleado::NIVELES_ACADEMICOS as $na): ?>
                        <option value="<?php echo $na; ?>" <?php echo $sel('nivel_academico',$na); ?>><?php echo $na; ?></option>
                    <?php endforeach; ?>
                </select></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="profesion">Profesión</label>
                <input id="profesion" type="text" name="profesion" class="sig-input" value="<?php echo $val('profesion'); ?>"></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="fecha_graduacion">Fecha del título</label>
                <input id="fecha_graduacion" type="date" name="fecha_graduacion" class="sig-input" value="<?php echo $val('fecha_graduacion'); ?>"></div></div>
            <div class="col-md-6"><div class="sig-field"><label class="sig-field__label" for="institucion_academica">Institución académica</label>
                <input id="institucion_academica" type="text" name="institucion_academica" class="sig-input" value="<?php echo $val('institucion_academica'); ?>"></div></div>
        </div>
        <p class="u-c-text-tertiary u-fs-12px u-mt-sp-3"><i class="bi bi-info-circle"></i> Los cursos realizados se gestionan en el expediente tras crear el empleado.</p>
    </div>

    <!-- ───────── PASO 3: Datos institucionales ───────── -->
    <div class="wz-step" data-step="2" style="display:none">
        <h5 class="mb-4"><i class="bi bi-building"></i> Datos institucionales</h5>
        <div class="row g-3">
            <div class="col-md-6"><div class="sig-field"><label class="sig-field__label" for="id_cargo">Cargo <span class="req">*</span></label>
                <select id="id_cargo" name="id_cargo" class="sig-select" required onchange="wzCargoCambio()">
                    <option value="">— Seleccione —</option>
                    <?php
                    // Alto nivel (Presidencia/Dirección) aparte: son de libre nombramiento (mig. 100).
                    $gruposCargo = ['Alto nivel (libre nombramiento)' => [], 'Coordinación' => [], 'Adscritos' => [], 'Otros' => []];
                    foreach ($data['cargos'] ?? [] as $c) {
                        $nv = $c->nivel_jerarquico ?? '';
                        $g  = Empleado::nivelEsLibreNombramiento($nv) ? 'Alto nivel (libre nombramiento)'
                            : ($nv === 'Coordinación' ? 'Coordinación' : ($nv === 'Adscrito' ? 'Adscritos' : 'Otros'));
                        $gruposCargo[$g][] = $c;
                    }
                    foreach ($gruposCargo as $grupo => $lista): if (!$lista) continue; ?>
                        <optgroup label="<?php echo htmlspecialchars($grupo); ?>">
                        <?php foreach ($lista as $c): ?>
                            <option value="<?php echo $c->id; ?>" data-libre="<?php echo Empleado::nivelEsLibreNombramiento($c->nivel_jerarquico ?? '') ? '1' : '0'; ?>" <?php echo $sel('id_cargo',$c->id); ?>><?php echo htmlspecialchars($c->nombre); ?></option>
                        <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select></div></div>
            <div class="col-md-6"><div class="sig-field"><label class="sig-field__label" for="id_departamento">Departamento <span class="req">*</span></label>
                <select id="id_departamento" name="id_departamento" class="sig-select" required>
                    <option value="">— Seleccione —</option>
                    <?php foreach ($data['departamentos'] ?? [] as $d): ?>
                        <option value="<?php echo $d->id; ?>" <?php echo $sel('id_departamento',$d->id); ?>><?php echo htmlspecialchars($d->nombre); ?></option>
                    <?php endforeach; ?>
                </select></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="nro_expediente">Nro. Expediente</label>
                <?php if ($isEdit): ?>
                    <input id="nro_expediente" type="text" name="nro_expediente" class="sig-input" readonly value="<?php echo $val('nro_expediente'); ?>">
                    <small class="u-c-text-tertiary">Folio permanente del expediente.</small>
                <?php else: ?>
                    <input type="text" name="nro_expediente" class="sig-input" readonly value="<?php echo htmlspecialchars($data['proximo_expediente'] ?? ''); ?>"
                           style="background:var(--bg-muted);color:var(--text-secondary)">
                    <small class="u-c-text-tertiary"><i class="bi bi-magic"></i> Asignado automáticamente por el sistema al registrar.</small>
                <?php endif; ?></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="clasificacion">Clasificación <span class="req">*</span></label>
                <select id="clasificacion" name="clasificacion" class="sig-select" required>
                    <option value="">— Seleccione —</option>
                    <?php foreach (Empleado::CLASIFICACIONES as $cl): ?>
                        <option value="<?php echo $cl; ?>" <?php echo $sel('clasificacion',$cl); ?>><?php echo $cl; ?></option>
                    <?php endforeach; ?>
                </select></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="wz_tipo_contrato">Tipo de contrato <span class="req">*</span></label>
                <select name="tipo_contrato" id="wz_tipo_contrato" class="sig-select" required onchange="wzVencToggle()">
                    <?php foreach (Empleado::TIPOS_CONTRATO as $tc): ?>
                        <option value="<?php echo $tc; ?>" <?php echo $isEdit ? $sel('tipo_contrato',$tc) : ($tc === Empleado::TIPO_CONTRATO_DEFAULT ? 'selected' : ''); ?>><?php echo $tc === Empleado::LIBRE_NOMBRAMIENTO ? 'Libre nombramiento' : $tc; ?></option>
                    <?php endforeach; ?>
                </select>
                <small id="wz_libre_info" class="u-c-text-tertiary" style="display:none;margin-top:4px;">Cargo de alto nivel: lo nombra la Presidencia, sin tiempo de contrato.</small></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="wz_origen">Institución / Nómina <span class="req">*</span></label>
                <select name="institucion_origen" id="wz_origen" class="sig-select" required onchange="wzOrigenCambio()">
                    <?php foreach (Empleado::INSTITUCIONES_ORIGEN as $io): ?>
                        <option value="<?php echo $io; ?>" <?php echo $isEdit ? $sel('institucion_origen',$io) : ($io === Empleado::INSTITUCION_ORIGEN_DEFAULT ? 'selected' : ''); ?>><?php echo $io; ?></option>
                    <?php endforeach; ?>
                </select></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" id="wz_comision_lbl">Comisión de servicio</label>
                <div class="u-pt-8px"><span id="wz_comision_info" class="sig-badge sig-badge--neutral" aria-labelledby="wz_comision_lbl">—</span>
                    <small class="u-c-text-tertiary u-mt-2px" style="display:block;">Se determina por la institución de origen.</small></div></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="id_horario">Horario asignado</label>
                <select id="id_horario" name="id_horario" class="sig-select">
                    <option value="">— Sin horario —</option>
                    <?php foreach ($data['horarios'] ?? [] as $h): ?>
                        <option value="<?php echo $h->id; ?>" <?php echo $sel('id_horario',$h->id); ?>><?php echo htmlspecialchars($h->nombre); ?> (<?php echo substr($h->hora_entrada,0,5); ?>–<?php echo substr($h->hora_salida,0,5); ?>)</option>
                    <?php endforeach; ?>
                </select></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="grupo_rotacion">Grupo (Servicios Generales)</label>
                <select id="grupo_rotacion" name="grupo_rotacion" class="sig-select">
                    <option value="">— No aplica —</option>
                    <?php foreach (Empleado::GRUPOS_ROTACION as $g): ?>
                        <option value="<?php echo $g; ?>" <?php echo $sel('grupo_rotacion',$g); ?>>Grupo <?php echo $g; ?></option>
                    <?php endforeach; ?>
                </select></div></div>
            <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="wz_fecha_ingreso">Fecha de ingreso <span class="req">*</span></label>
                <input type="date" name="fecha_ingreso" id="wz_fecha_ingreso" class="sig-input" required value="<?php echo $val('fecha_ingreso', date('Y-m-d')); ?>" oninput="wzVencCalc(); wzSyncIngAdm()"></div></div>
            <?php
            // Ingreso a la administración pública: para TODO el personal, no solo comisión.
            // Quien llegó a IMATUR con años previos en otro ente público los conserva para
            // la antigüedad (vacaciones y prima de antigüedad de Nómina). Si no los tiene,
            // coincide con el ingreso a IMATUR: por eso se precarga con esa fecha.
            $ingAdm = $val('fecha_ingreso_administracion') ?: $val('fecha_ingreso', date('Y-m-d'));
            ?>
            <div class="col-md-4" id="wz_ingadm_wrap"><div class="sig-field"><label class="sig-field__label" for="wz_fecha_ingadm">Ingreso a la administración pública</label>
                <input type="date" name="fecha_ingreso_administracion" id="wz_fecha_ingadm" class="sig-input" value="<?php echo htmlspecialchars($ingAdm); ?>"
                       data-auto="<?php echo $val('fecha_ingreso_administracion') ? '0' : '1'; ?>" oninput="this.dataset.auto='0'">
                <small class="u-c-text-tertiary">Base de la antigüedad (vacaciones y prima de antigüedad). Cámbiela si trabajó antes en otro ente público (Alcaldía, Gobernación, ministerio…).</small></div></div>
            <div class="col-md-4" id="wz_venc_wrap"><div class="sig-field"><label class="sig-field__label" for="wz_fecha_venc">Vencimiento del contrato <span class="req" id="wz_venc_req">*</span> <small class="u-c-text-secondary">(contratados)</small></label>
                <input type="date" name="fecha_vencimiento_contrato" id="wz_fecha_venc" class="sig-input" value="<?php echo $val('fecha_vencimiento_contrato'); ?>" oninput="wzVencCalc()">
                <small id="wz_venc_info" style="display:block;margin-top:4px;color:var(--text-tertiary)">Mínimo 3 meses desde el ingreso.</small></div></div>
            <div class="col-md-12"><div class="sig-field"><label class="sig-field__label" for="wz_uniforme">¿Usa uniforme?</label>
                <div class="form-check u-pt-8px"><input class="form-check-input" type="checkbox" name="uniforme" id="wz_uniforme" value="1" <?php echo $chk('uniforme'); ?> onchange="wzToggleUniforme()">
                    <label class="form-check-label" for="wz_uniforme">Sí, registrar tallas</label></div></div></div>
            <div class="col-12" id="wz_tallas_wrap" style="display:none"><div class="row g-3">
                <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="talla_camisa">Talla camisa</label>
                    <input id="talla_camisa" type="text" name="talla_camisa" class="sig-input" value="<?php echo $val('talla_camisa'); ?>"></div></div>
                <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="talla_pantalon">Talla pantalón</label>
                    <input id="talla_pantalon" type="text" name="talla_pantalon" class="sig-input" value="<?php echo $val('talla_pantalon'); ?>"></div></div>
                <div class="col-md-4"><div class="sig-field"><label class="sig-field__label" for="talla_zapato">Talla zapato</label>
                    <input id="talla_zapato" type="text" name="talla_zapato" class="sig-input" value="<?php echo $val('talla_zapato'); ?>"></div></div>
            </div></div>
        </div>
    </div>

    <!-- ───────── PASO 4: Carga familiar ───────── -->
    <div class="wz-step" data-step="3" style="display:none">
        <h5 class="mb-4"><i class="bi bi-people"></i> Carga familiar</h5>
        <?php if ($isEdit): ?>
            <div class="sig-table-wrap" style="margin-bottom:var(--sp-3)">
                <table class="sig-table">
                    <thead><tr><th>Nombre</th><th>Cédula</th><th>Parentesco</th></tr></thead>
                    <tbody>
                        <?php if (empty($data['familiares'])): ?>
                            <tr><td colspan="3" class="sig-table-empty">Sin familiares registrados.</td></tr>
                        <?php else: foreach ($data['familiares'] as $f): ?>
                            <tr><td><?php echo htmlspecialchars($f->nombre_apellido); ?></td><td><?php echo htmlspecialchars($f->cedula ?? '—'); ?></td><td><?php echo htmlspecialchars($f->parentesco); ?></td></tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <a href="<?php echo URL_ROOT; ?>/empleados/detalle/<?php echo (int)$e->id; ?>" class="btn-sig btn-sig--ghost"><i class="bi bi-folder2-open"></i> Gestionar en el expediente</a>
        <?php else: ?>
            <p class="u-c-text-secondary u-fs-13px">Agregue los familiares del empleado (opcional). Podrá añadir más en el expediente luego.</p>
            <div id="cfRows"></div>
            <button type="button" class="btn-sig btn-sig--ghost btn-sig--sm" onclick="cfAddRow()"><i class="bi bi-plus-lg"></i> Agregar familiar</button>
        <?php endif; ?>
    </div>

    <!-- ───────── PASO 5: Resumen ───────── -->
    <div class="wz-step" data-step="4" style="display:none">
        <h5 class="mb-4"><i class="bi bi-clipboard-check"></i> Resumen — verifique antes de guardar</h5>
        <div id="wzResumen" class="row g-3"></div>
    </div>

    <!-- Navegación -->
    <div class="u-jc-space-between u-pt-sp-4 u-bdt-1px-solid-border-subtle" style="display:flex; margin-top:var(--sp-5);">
        <button type="button" class="btn-sig btn-sig--ghost" id="wzPrev" onclick="wzGo(-1)" style="visibility:hidden"><i class="bi bi-chevron-left"></i> Anterior</button>
        <div class="u-gap-sp-2" style="display:flex;">
            <button type="button" class="btn-sig btn-sig--primary" id="wzNext" onclick="wzGo(1)">Siguiente <i class="bi bi-chevron-right"></i></button>
            <button type="submit" class="btn-sig btn-sig--primary" id="wzSubmit" style="display:none"><i class="bi bi-check-lg"></i> <?php echo $isEdit ? 'Guardar cambios' : 'Crear empleado'; ?></button>
        </div>
    </div>
  </div>
</form>

<script>
const wzForm = document.getElementById('wzForm');
const isEdit = wzForm.dataset.edit === '1';
// Borrador del asistente. La clave lleva el id del usuario: en una máquina
// compartida, el borrador a medias de un compañero no debe aparecerle a otro.
const LS_KEY = 'sigtur_emp_wizard_<?php echo (int)($_SESSION['user_id'] ?? 0); ?>';
const LS_KEY_LEGACY = 'sigtur_emp_wizard';   // clave anterior, sin usuario
// Un borrador viejo ya no sirve de nada y solo confunde.
const LS_VIGENCIA_DIAS = 7;
let wzCur = 0;
const wzSteps = Array.from(document.querySelectorAll('.wz-step'));
const totalSteps = wzSteps.length;

function wzShow(n) {
    wzSteps.forEach(s => s.style.display = (parseInt(s.dataset.step) === n ? '' : 'none'));
    document.querySelectorAll('.wz-pill').forEach(p => {
        const i = parseInt(p.dataset.pill);
        const num = p.querySelector('.wz-num');
        p.style.background = i === n ? 'var(--brand-50, #eff6ff)' : 'var(--bg-muted)';
        p.style.color = i === n ? 'var(--brand-600, #2563eb)' : 'var(--text-secondary)';
        p.style.borderColor = i === n ? 'var(--brand-600, #2563eb)' : 'var(--border-subtle)';
        num.style.background = i <= n ? 'var(--brand-600, #2563eb)' : 'var(--text-tertiary)';
    });
    document.getElementById('wzPrev').style.visibility = n === 0 ? 'hidden' : 'visible';
    document.getElementById('wzNext').style.display = n === totalSteps - 1 ? 'none' : '';
    document.getElementById('wzSubmit').style.display = n === totalSteps - 1 ? '' : 'none';
    if (n === totalSteps - 1) wzBuildResumen();
    wzCur = n;
    wzUpdateNav();
}

// "Siguiente" se deja siempre clickeable (no se deshabilita): así wzValidateStep()
// puede señalar con reportValidity() el campo exacto que falla al hacer clic.
// Deshabilitarlo bloqueaba el avance sin dar ninguna pista del error.
function wzUpdateNav() {
    if (typeof window.sigturRefreshButtons === 'function') window.sigturRefreshButtons();
}

function wzValidateStep(n) {
    const step = wzSteps[n];
    const fields = step.querySelectorAll('input, select, textarea');
    for (const f of fields) {
        if (f.offsetParent !== null && !f.checkValidity()) { f.reportValidity(); return false; }
    }
    return true;
}

function wzGo(dir) {
    if (dir === 1 && !wzValidateStep(wzCur)) return;
    const next = Math.min(Math.max(wzCur + dir, 0), totalSteps - 1);
    wzShow(next);
}

// Campos condicionales
function wzToggleDisc() {
    const on = document.getElementById('wz_disc').checked;
    document.getElementById('wz_disc_wrap').style.display = on ? '' : 'none';
}
// Comisión de servicio = el empleado viene de Alcaldía o Gobernación (IMATUR = no comisión).
// La edad máxima depende del origen: IMATUR 65, comisión (Alcaldía/Gobernación) 70.
function wzOrigenCambio() {
    const origen = document.getElementById('wz_origen').value;
    const esComision = origen && origen !== 'IMATUR';
    const info = document.getElementById('wz_comision_info');
    if (info) {
        info.textContent = origen ? (esComision ? 'Sí (comisión de servicio)' : 'No (personal IMATUR)') : '—';
        info.className = 'sig-badge ' + (esComision ? 'sig-badge--info' : 'sig-badge--neutral');
    }
    const f = document.getElementById('emp_fecha_nac');
    if (f) { f.dataset.edadMax = esComision ? '70' : '65'; f.dispatchEvent(new Event('edad:refresh')); }
}
// Mientras nadie la toque, el ingreso a la administración sigue al ingreso a IMATUR.
function wzSyncIngAdm() {
    const adm = document.getElementById('wz_fecha_ingadm');
    if (adm && adm.dataset.auto === '1') adm.value = document.getElementById('wz_fecha_ingreso').value;
}
function wzToggleUniforme() {
    const on = document.getElementById('wz_uniforme').checked;
    document.getElementById('wz_tallas_wrap').style.display = on ? '' : 'none';
}

// Verificación en vivo de cédula duplicada (empleado ya registrado).
let wzCedTimer = null;
function wzCheckCedula() {
    const inp = document.getElementById('emp_cedula');
    const msg = document.getElementById('emp_cedula_msg');
    if (!inp) return;
    const ced = (inp.value || '').replace(/\D/g, '');
    inp.setCustomValidity('');                 // se revalida tras la consulta
    if (msg) { msg.textContent = ''; msg.style.color = ''; }
    if (ced.length < 6) { if (typeof window.sigturRefreshButtons === 'function') window.sigturRefreshButtons(); return; }
    const idEmp = (wzForm.querySelector('[name="id"]') || {}).value || '';
    clearTimeout(wzCedTimer);
    wzCedTimer = setTimeout(() => {
        const url = '<?php echo URL_ROOT; ?>/empleados/verificarCedula?cedula=' + encodeURIComponent(ced) + (idEmp ? '&id=' + encodeURIComponent(idEmp) : '');
        fetch(url).then(r => r.json()).then(res => {
            if (res && res.existe) {
                inp.setCustomValidity('Cédula ya registrada');
                if (msg) { msg.style.color = 'var(--danger, #dc2626)'; msg.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Ya existe un empleado con esta cédula. Si egresó, use «Reingreso».'; }
            } else {
                inp.setCustomValidity('');
                if (msg) { msg.style.color = 'var(--success, #16a34a)'; msg.innerHTML = '<i class="bi bi-check-circle"></i> Cédula disponible.'; }
            }
            if (typeof window.sigturRefreshButtons === 'function') window.sigturRefreshButtons();
            wzUpdateNav();
        }).catch(() => {});
    }, 350);
}

// B4 — Vencimiento del contrato: oculto para Fijos (no expiran por tiempo);
// mínimo 3 meses desde el ingreso y muestra los días de vigencia en vivo.
function wzFmtISO(d) {
    const y = d.getFullYear(), m = String(d.getMonth() + 1).padStart(2, '0'), dd = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${dd}`;
}
function wzAddMonths(iso, n) {
    const d = new Date(iso + 'T00:00:00');
    if (isNaN(d)) return null;
    const day = d.getDate();
    d.setMonth(d.getMonth() + n);
    if (d.getDate() < day) d.setDate(0); // ajuste de meses con menos días
    return d;
}
// Libre nombramiento (mig. 100): lo impone un cargo de alto nivel. Con ese cargo el
// tipo de contrato queda fijo en «Libre nombramiento»; con cualquier otro, esa opción
// no se puede escoger.
function wzCargoCambio() {
    const cargo = document.getElementById('id_cargo');
    const tipo  = document.getElementById('wz_tipo_contrato');
    const info  = document.getElementById('wz_libre_info');
    if (!cargo || !tipo) return;
    const opt   = cargo.options[cargo.selectedIndex];
    const libre = !!(opt && opt.dataset.libre === '1');
    Array.from(tipo.options).forEach(o => {
        const esLibre = o.value === 'Libre Nombramiento';
        o.hidden = libre ? !esLibre : esLibre;
        o.disabled = o.hidden;
    });
    if (libre) {
        tipo.value = 'Libre Nombramiento';
    } else if (tipo.value === 'Libre Nombramiento' || !tipo.value) {
        tipo.value = 'Contratado';
    }
    tipo.style.pointerEvents = libre ? 'none' : '';
    tipo.style.background    = libre ? 'var(--bg-muted)' : '';
    tipo.tabIndex            = libre ? -1 : 0;
    if (info) info.style.display = libre ? 'block' : 'none';
    wzVencToggle();
}
const WZ_SIN_VENC = ['Fijo', 'Libre Nombramiento']; // no vencen por tiempo
function wzVencToggle() {
    const tipo = document.getElementById('wz_tipo_contrato');
    const wrap = document.getElementById('wz_venc_wrap');
    const venc = document.getElementById('wz_fecha_venc');
    if (!wrap || !venc) return;
    const esFijo = tipo && WZ_SIN_VENC.includes(tipo.value);
    const req = document.getElementById('wz_venc_req');
    wrap.style.display = esFijo ? 'none' : '';
    if (esFijo) {
        venc.value = ''; venc.removeAttribute('required'); venc.setCustomValidity('');
        if (req) req.style.display = 'none';
    } else {
        venc.setAttribute('required', '');   // obligatorio para Contratados
        if (req) req.style.display = '';
    }
    wzVencCalc();
}
function wzVencCalc() {
    const ing  = document.getElementById('wz_fecha_ingreso');
    const venc = document.getElementById('wz_fecha_venc');
    const info = document.getElementById('wz_venc_info');
    const tipo = document.getElementById('wz_tipo_contrato');
    if (!venc || !info) return;
    if (tipo && WZ_SIN_VENC.includes(tipo.value)) { venc.setCustomValidity(''); return; }

    let minDate = null;
    if (ing && ing.value) { minDate = wzAddMonths(ing.value, 3); if (minDate) venc.setAttribute('min', wzFmtISO(minDate)); }

    if (!venc.value) {
        info.style.color = 'var(--text-tertiary)';
        info.textContent = 'Mínimo 3 meses desde el ingreso (opcional).';
        venc.setCustomValidity('');
    } else if (!ing || !ing.value) {
        info.style.color = 'var(--danger, #dc2626)';
        info.textContent = 'Indique primero la fecha de ingreso.';
        venc.setCustomValidity('Indique la fecha de ingreso.');
    } else {
        const d1 = new Date(ing.value + 'T00:00:00'), d2 = new Date(venc.value + 'T00:00:00');
        const dias = Math.round((d2 - d1) / 86400000);
        if (d2 <= d1) {
            info.style.color = 'var(--danger, #dc2626)';
            info.textContent = 'El vencimiento debe ser posterior a la fecha de ingreso.';
            venc.setCustomValidity('Vencimiento posterior al ingreso.');
        } else if (minDate && d2 < minDate) {
            info.style.color = 'var(--danger, #dc2626)';
            info.textContent = `El contrato debe durar al menos 3 meses (vence desde el ${wzFmtISO(minDate)}).`;
            venc.setCustomValidity('Mínimo 3 meses de contrato.');
        } else {
            info.style.color = 'var(--success, #16a34a)';
            info.innerHTML = `<i class="bi bi-check-circle"></i> Contrato vigente por <strong>${dias} días</strong> (~${Math.floor(dias / 30)} meses).`;
            venc.setCustomValidity('');
        }
    }
    if (typeof window.sigturRefreshButtons === 'function') window.sigturRefreshButtons();
}

// Carga familiar dinámica (solo alta)
function cfAddRow(d) {
    d = d || {};
    const wrap = document.getElementById('cfRows');
    if (!wrap) return;
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-end';
    row.style.marginBottom = '8px';
    row.innerHTML = `
        <div class="col-md-3"><input type="text" name="cf_nombre[]" class="sig-input" placeholder="Nombre y apellido" aria-label="Nombre y apellido del familiar"></div>
        <div class="col-md-2"><input type="text" name="cf_cedula[]" class="sig-input" placeholder="Cédula" aria-label="Cédula del familiar"></div>
        <div class="col-md-2"><input type="date" name="cf_fnac[]" class="sig-input js-edad" aria-label="Fecha de nacimiento del familiar"></div>
        <div class="col-md-2"><select name="cf_genero[]" class="sig-select" aria-label="Género del familiar">
            <option value="">Género</option><option value="F">Femenino</option><option value="M">Masculino</option>
        </select></div>
        <div class="col-md-2"><select name="cf_parentesco[]" class="sig-select" aria-label="Parentesco">
            <option value="">Parentesco</option>
            <?php foreach (CargaFamiliar::PARENTESCOS as $p): ?><option value="<?php echo $p; ?>"><?php echo $p; ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-md-1"><button type="button" class="btn-sig btn-sig--ghost btn-sig--sm" onclick="this.closest('.row').remove()"><i class="bi bi-x"></i></button></div>`;
    wrap.appendChild(row);
    if (typeof initSigturValidations === 'function') initSigturValidations(); // conecta edad/cédula de la fila nueva
}

// Resumen
function wzBuildResumen() {
    const cont = document.getElementById('wzResumen');
    const get = n => { const el = wzForm.querySelector(`[name="${n}"]`); if (!el) return ''; if (el.type === 'checkbox') return el.checked ? 'Sí' : 'No'; if (el.tagName === 'SELECT') return el.options[el.selectedIndex] ? el.options[el.selectedIndex].text : ''; return el.value; };
    const items = [
        ['Nombre completo', get('nombre') + ' ' + get('apellido')],
        ['Cédula', get('cedula')], ['RIF', get('rif')],
        ['Cargo', get('id_cargo')], ['Departamento', get('id_departamento')],
        ['Tipo de contrato', get('tipo_contrato')], ['Clasificación', get('clasificacion')],
        ['Institución/Nómina', get('institucion_origen')], ['Comisión de servicio', (get('institucion_origen') && get('institucion_origen') !== 'IMATUR') ? 'Sí' : 'No'],
        ['Horario', get('id_horario')], ['Grupo', get('grupo_rotacion')],
        ['Expediente', get('nro_expediente')], ['Fecha de ingreso', get('fecha_ingreso')],
    ];
    cont.innerHTML = items.map(([k, v]) => `<div class="col-md-4"><div style="font-size:11px;color:var(--text-tertiary);text-transform:uppercase">${k}</div><div style="font-weight:600">${(v && v.trim()) ? v : '—'}</div></div>`).join('');
}

// ── Borrador en localStorage (solo alta) ─────────────────────────────────────
// Se guarda en cada tecla para que un cierre de navegador no cueste 5 pasos de
// tecleo. Ojo con DÓNDE se borra: NO al enviar el formulario, porque el servidor
// puede rechazarlo (cédula duplicada, correo repetido, contrato corto…) y
// devolver al formulario vacío — el usuario perdería todo lo escrito. Se borra
// cuando el alta quedó consumada, que es lo que marca ?registro_ok=empleado en
// la redirección de éxito (ver footer.php).
function wzBorrar() { try { localStorage.removeItem(LS_KEY); localStorage.removeItem(LS_KEY_LEGACY); } catch (e) {} }

function wzSave() {
    if (isEdit) return;
    const data = { _guardado: Date.now() };
    wzForm.querySelectorAll('input, select, textarea').forEach(el => {
        if (!el.name || el.name.endsWith('[]') || el.name === '_token') return;
        data[el.name] = el.type === 'checkbox' ? el.checked : el.value;
    });
    try { localStorage.setItem(LS_KEY, JSON.stringify(data)); } catch (e) {}
}

function wzRestore() {
    if (isEdit) return;
    // Arrastra un borrador guardado con la clave vieja (sin usuario), una sola vez.
    try {
        const viejo = localStorage.getItem(LS_KEY_LEGACY);
        if (viejo && !localStorage.getItem(LS_KEY)) localStorage.setItem(LS_KEY, viejo);
        localStorage.removeItem(LS_KEY_LEGACY);
    } catch (e) {}

    let data; try { data = JSON.parse(localStorage.getItem(LS_KEY) || '{}'); } catch (e) { return; }
    const claves = Object.keys(data).filter(k => k !== '_guardado');
    if (!claves.length) return;

    // Caducidad: pasado el plazo el borrador se descarta solo.
    const ts = Number(data._guardado) || 0;
    if (ts && (Date.now() - ts) > LS_VIGENCIA_DIAS * 24 * 60 * 60 * 1000) { wzBorrar(); return; }

    // ¿Tiene algo escrito de verdad, o son solo los valores por defecto de los selects?
    const conDatos = claves.some(n => {
        const el = wzForm.querySelector(`[name="${n}"]`);
        if (!el || el.type === 'checkbox') return false;
        return String(data[n] ?? '').trim() !== '' && String(data[n]) !== el.value;
    });

    claves.forEach(n => {
        const el = wzForm.querySelector(`[name="${n}"]`);
        if (!el) return;
        if (el.type === 'checkbox') el.checked = !!data[n]; else el.value = data[n];
    });

    if (conDatos) wzMostrarAvisoBorrador(ts);
}

/** Barra "recuperamos un registro sin terminar", con su fecha y el botón de descartar. */
function wzMostrarAvisoBorrador(ts) {
    const caja = document.getElementById('wzAvisoBorrador');
    if (!caja) return;
    const et = document.getElementById('wzBorradorFecha');
    if (et && ts) {
        const d = new Date(ts);
        const hoy = new Date().toDateString() === d.toDateString();
        et.textContent = hoy
            ? 'hoy a las ' + d.toLocaleTimeString('es-VE', { hour: '2-digit', minute: '2-digit' })
            : 'el ' + d.toLocaleDateString('es-VE') + ' a las ' +
              d.toLocaleTimeString('es-VE', { hour: '2-digit', minute: '2-digit' });
    }
    caja.style.display = '';
    const btn = document.getElementById('wzDescartarBorrador');
    if (btn) btn.addEventListener('click', () => { wzBorrar(); location.reload(); });
}

// Keep-alive de sesión: el wizard no toca el servidor entre pasos (todo vive en
// localStorage hasta el submit final), así que en un formulario largo la sesión
// puede expirar por inactividad (SESSION_TIMEOUT) aunque el usuario siga escribiendo.
// Cada interacción real dispara un ping (máx. 1 cada 4 min) que solo refresca
// last_activity en el Router, sin bajar el timeout global del sistema.
let wzLastPing = 0;
function wzKeepAlive() {
    const ahora = Date.now();
    if (ahora - wzLastPing < 4 * 60 * 1000) return;
    wzLastPing = ahora;
    fetch('<?php echo URL_ROOT; ?>/perfil/ping', { credentials: 'same-origin' }).catch(() => {});
}

document.addEventListener('DOMContentLoaded', () => {
    wzRestore();
    wzToggleDisc(); wzOrigenCambio(); wzToggleUniforme(); wzCargoCambio();
    const cedInp = document.getElementById('emp_cedula');
    if (cedInp) { cedInp.addEventListener('input', wzCheckCedula); cedInp.addEventListener('blur', wzCheckCedula); }
    wzShow(0);
    wzForm.addEventListener('input', wzSave);
    wzForm.addEventListener('input', wzUpdateNav);
    wzForm.addEventListener('change', wzUpdateNav);
    wzForm.addEventListener('input', wzKeepAlive);
    wzForm.addEventListener('change', wzKeepAlive);
    // NO se borra el borrador aquí: ver el comentario de wzBorrar().
});
</script>

<?php require_once '../app/views/inc/footer.php'; ?>
