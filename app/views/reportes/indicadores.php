<?php require_once '../app/views/inc/header.php'; ?>

<?php
function fmtMes(string $ym): string {
    static $m = ['','Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
    $p = explode('-', $ym);
    if (count($p) < 2) return $ym ?: 'N/A';
    return ($m[(int)$p[1]] ?? '?') . ' ' . substr($p[0], 2);
}
?>

<?php
// Áreas visibles según los módulos del rol (ReportesIndicadoresTrait::filtrarIndicadoresPorRol).
// Lo que no se ve, tampoco se envió: el controlador ya vació esos datos.
$pu = $data['puede'] ?? [];
$ve = fn(string $area): bool => !empty($pu[$area]);
?>
<div class="page__head anim-slide-up">
    <div class="page__title-block">
        <div class="page__eyebrow">
            <a href="<?php echo URL_ROOT; ?>/reportes/index" style="color:inherit;text-decoration:none;">Reportes</a> · Dashboard Global
        </div>
        <h1 class="page__title"><?php echo htmlspecialchars($data['titulo'] ?? ''); ?></h1>
        <p class="page__subtitle">Métricas operativas en tiempo real — <?php echo date('d/m/Y H:i'); ?></p>
    </div>
    <div class="page__actions">
        <form method="get" action="<?php echo URL_ROOT; ?>/reportes/indicadores" class="no-print" style="display:flex;align-items:center;gap:6px;">
            <label class="u-fs-12px u-fw-600 u-c-text-secondary" for="filtroAnio"><i class="bi bi-calendar3"></i> Año</label>
            <select id="filtroAnio" name="anio" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                <?php foreach (($data['aniosDisponibles'] ?? []) as $a): ?>
                    <option value="<?php echo $a; ?>" <?php echo ((int)$a === (int)$data['anioActual']) ? 'selected' : ''; ?>><?php echo $a; ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <button class="btn-sig btn-sig--danger btn-sig--sm no-print" onclick="window.print()">
            <i class="bi bi-file-earmark-pdf"></i> PDF
        </button>
        <a href="<?php echo URL_ROOT; ?>/reportes/index" class="btn-sig btn-sig--ghost btn-sig--sm no-print">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>
</div>

<?php require_once '../app/views/inc/indicadores_helpers.php'; ?>
<?php
// Corrección de la pre-defensa (2026-12-09): el Administrador ve el Cuadro de
// Mando Integral en una pestaña propia, separado del análisis detallado, para
// que los ocho indicadores del CMI no se pierdan entre las demás métricas.
$conCmi = !empty($data['cmi']);
?>
<?php if ($conCmi): ?>
<ul class="nav ind-tabs no-print anim-slide-up" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="ind-tab active" id="tab-cmi" data-bs-toggle="tab" data-bs-target="#pane-cmi" type="button" role="tab" aria-controls="pane-cmi" aria-selected="true">
            <i class="bi bi-bullseye"></i> Cuadro de Mando Integral <span class="ind-tab__n">8</span>
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="ind-tab" id="tab-detalle" data-bs-toggle="tab" data-bs-target="#pane-detalle" type="button" role="tab" aria-controls="pane-detalle" aria-selected="false">
            <i class="bi bi-grid-3x3-gap"></i> Análisis detallado por área
        </button>
    </li>
</ul>
<style>
.ind-tabs { gap:6px; border-bottom:1px solid var(--border-subtle); margin-bottom:var(--sp-5); }
.ind-tab { border:0; background:transparent; padding:10px 16px; font-size:13px; font-weight:700; color:var(--text-secondary);
           border-bottom:3px solid transparent; margin-bottom:-1px; display:inline-flex; align-items:center; gap:6px; }
.ind-tab:hover { color:var(--text-primary); }
.ind-tab.active { color:var(--brand-600); border-bottom-color:var(--brand-600); }
.ind-tab__n { font-size:10px; background:var(--brand-600); color:#fff; border-radius:10px; padding:1px 7px; }
@media print { .tab-content > .tab-pane { display:block !important; opacity:1 !important; } }
</style>
<div class="tab-content">
<div class="tab-pane fade show active" id="pane-cmi" role="tabpanel" aria-labelledby="tab-cmi" tabindex="0">
    <?php require '../app/views/reportes/_cmi.php'; ?>
</div>
<div class="tab-pane fade" id="pane-detalle" role="tabpanel" aria-labelledby="tab-detalle" tabindex="0">
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════════════════
     RESUMEN EJECUTIVO — KPI por Área
════════════════════════════════════════════════════════════════════════ -->
<?php
// Helper para renderizar una tarjeta KPI de resumen
function kpiCard(array $k): void {
    $isAlert  = !empty($k['alert']) && $k['value'] > 0;
    $valColor = $isAlert ? '#DC2626' : 'var(--text-primary)';
    $border   = $isAlert ? 'border-left:3px solid #DC2626;' : '';
    echo '<div class="sig-card" style="' . $border . '">';
    echo '<div class="sig-card__body u-p-sp-4">';
    echo '<div class="u-ai-flex-start u-jc-space-between u-gap-sp-3" style="display:flex;">';
    echo '<div class="u-minw-0 u-flex-1">';
    echo '<div class="u-fs-0_67rem u-fw-600 u-tt-uppercase u-ls-0_07em u-c-text-secondary u-ws-nowrap u-ov-hidden u-textov-ellipsis u-mb-4px">' . htmlspecialchars($k['label']) . '</div>';
    echo '<div style="font-size:1.875rem;font-weight:800;color:' . $valColor . ';line-height:1;margin-bottom:4px;">' . number_format($k['value']) . '</div>';
    echo '<div class="u-c-text-tertiary u-ws-nowrap u-ov-hidden u-textov-ellipsis" style="font-size:0.69rem;">' . htmlspecialchars($k['sub']) . '</div>';
    echo '</div>';
    echo '<div style="flex-shrink:0;width:42px;height:42px;border-radius:10px;background:' . $k['bg'] . ';display:flex;align-items:center;justify-content:center;">';
    echo '<i class="bi ' . $k['icon'] . '" style="font-size:1.15rem;color:white;"></i></div>';
    echo '</div></div></div>';
}

// Helper separador de área (mini-versión)
function areaSep(string $label, string $color, string $icon): void {
    echo '<div style="display:flex;" class="anim-slide-up u-ai-center u-gap-sp-3 u-mb-sp-3">';
    echo '<div style="width:3px;height:16px;border-radius:2px;background:' . $color . ';flex-shrink:0;"></div>';
    echo '<span class="u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary" style="font-size:0.68rem;">';
    echo '<i class="bi ' . $icon . '" style="color:' . $color . ';margin-right:3px;"></i>' . htmlspecialchars($label);
    echo '</span><div class="u-flex-1 u-h-1px u-bg-border-subtle"></div></div>';
}
?>

<!-- Fila 1: Recursos Humanos + Recepción ──────────────────────────────── -->
<?php if ($ve('personal') || $ve('visitas') || $ve('pasantes') || $ve('inventario')): ?>
<?php areaSep('Recursos Humanos y Recepción', '#3B82F6', 'bi-people'); ?>
<div class="row g-3 mb-5 anim-slide-up">
    <?php if ($ve('personal')): ?><div class="col-6 col-md-3"><?php kpiCard(['label'=>'Empleados Activos',  'value'=>$data['kpiEmpleados'],       'sub'=>'en nómina institucional',   'icon'=>'bi-people-fill',     'bg'=>'#3B82F6']); ?></div><?php endif; ?>
    <?php if ($ve('visitas')): ?><div class="col-6 col-md-3"><?php kpiCard(['label'=>'Visitas Hoy',         'value'=>$data['kpiVisitasHoy'],      'sub'=>'registradas esta jornada',  'icon'=>'bi-door-open-fill',  'bg'=>'#0891B2']); ?></div><?php endif; ?>
    <?php if ($ve('pasantes')): ?><div class="col-6 col-md-3"><?php kpiCard(['label'=>'Pasantes en Curso',   'value'=>$data['kpiPasantesEnCurso'], 'sub'=>'realizando pasantías',      'icon'=>'bi-journal-text',    'bg'=>'#0EA5E9']); ?></div><?php endif; ?>
    <?php if ($ve('inventario')): ?><div class="col-6 col-md-3"><?php kpiCard(['label'=>'Bienes Activos',      'value'=>$data['kpiBienesActivos'],   'sub'=>'activos registrados',       'icon'=>'bi-box-seam-fill',   'bg'=>'#64748B']); ?></div><?php endif; ?>
</div>
<?php endif; ?>

<!-- Fila 2: Formación y Turismo ───────────────────────────────────────── -->
<?php if ($ve('talleres') || $ve('rutas') || $ve('inventario')): ?>
<?php areaSep('Formación y Turismo', '#7C3AED', 'bi-mortarboard'); ?>
<div class="row g-3 mb-5 anim-slide-up">
    <?php if ($ve('talleres')): ?><div class="col-6 col-md-3"><?php kpiCard(['label'=>'Actividades Activas', 'value'=>$data['kpiActividadesActivas'], 'sub'=>'en curso o programadas',         'icon'=>'bi-mortarboard-fill',  'bg'=>'#7C3AED']); ?></div>
    <div class="col-6 col-md-3"><?php kpiCard(['label'=>'Formados '.$data['anioActual'], 'value'=>$data['kpiFormadosAnio'],       'sub'=>'inscripciones activas en el año','icon'=>'bi-person-check-fill', 'bg'=>'#059669']); ?></div>
    <?php endif; ?>
    <?php if ($ve('rutas')): ?><div class="col-6 col-md-3"><?php kpiCard(['label'=>'Rutas Operativas',    'value'=>$data['kpiRutasActivas'],       'sub'=>'en estado Activa',               'icon'=>'bi-geo-alt-fill',      'bg'=>'#D97706']); ?></div><?php endif; ?>
    <?php if ($ve('inventario')): ?><div class="col-6 col-md-3"><?php kpiCard(['label'=>'Bienes en Alerta',    'value'=>$data['kpiBienesAlerta'],       'sub'=>'dañados o en reparación' . (($pB = Indicador::pct((int)$data['kpiBienesAlerta'], (int)$data['kpiBienesActivos'])) !== null ? ' · ' . Indicador::num($pB) . '% de los activos' : ''),        'icon'=>'bi-exclamation-triangle-fill','bg'=>'#DC2626','alert'=>true]); ?></div><?php endif; ?>
</div>
<?php endif; ?>

<?php
// ── Cálculo de ratios — Eficiencia Operativa ──────────────────────────────
$totalInscritos = (int)($data['kpiOcupacion']->total_inscritos    ?? 0);
$totalCupos     = (int)($data['kpiOcupacion']->total_cupos        ?? 0);
$tasaOcupacion  = $totalCupos > 0 ? round(($totalInscritos / $totalCupos) * 100, 1) : 0;
// Mismos rangos que el CMI (Mapa Estratégico, editables en /config).
$evOcup         = Cmi::evaluar('ocupacion', $totalCupos > 0 ? (float)$tasaOcupacion : null);
$colOcup        = Indicador::estilo($evOcup['estado'] === Indicador::SIN_DATOS ? Indicador::PELIGRO : $evOcup['estado'])[0];

$totalActs   = (int)($data['kpiEficienciaActs']->total       ?? 0);
$finalizadas = (int)($data['kpiEficienciaActs']->finalizadas  ?? 0);
$canceladas  = (int)($data['kpiEficienciaActs']->canceladas   ?? 0);
// Eficacia: solo sobre las actividades que ya debían terminar (finalizadas, canceladas o con
// fecha de cierre pasada). Las programadas o en curso no cuentan todavía como incumplidas.
$actsVencidas = (int)($data['kpiEficienciaActs']->vencidas ?? 0);
$tasaFinaliz = $actsVencidas > 0 ? round(($finalizadas / $actsVencidas) * 100, 1) : 0;
$colFinaliz  = $tasaFinaliz >= 80 ? '#059669' : ($tasaFinaliz >= 45 ? '#D97706' : '#DC2626');
$tasaCancel  = $totalActs > 0 ? round(($canceladas  / $totalActs) * 100, 1) : 0;
$colCancel   = $tasaCancel <= 5  ? '#059669' : ($tasaCancel <= 10 ? '#D97706' : '#DC2626');

$totalBienes  = (int)($data['kpiDepreciacion']->total        ?? 0);
$deteriorados = (int)($data['kpiDepreciacion']->deteriorados  ?? 0);
$tasaDeprec   = $totalBienes > 0 ? round(($deteriorados / $totalBienes) * 100, 1) : 0;
// Mismos rangos que el CMI («Tasa de deterioro de activos tangibles»).
$evDeprec     = Cmi::evaluar('deterioro', $totalBienes > 0 ? (float)$tasaDeprec : null);
$colDeprec    = Indicador::estilo($evDeprec['estado'] === Indicador::SIN_DATOS ? Indicador::DESEABLE : $evDeprec['estado'])[0];

// ── Metas (para el semáforo institucional) ────────────────────────────────
$semMetaTall  = (int)($data['metaTalleres'] ?? 0);
$semTallAnio  = (int)($data['talleresAnio'] ?? 0);
// Sin tope: superar la meta se muestra tal cual (7 de 2 = 350%); solo la barra se limita a 100.
$semPctTall   = $semMetaTall > 0 ? (int)round(($semTallAnio / $semMetaTall) * 100) : null;
$semMetaRut   = (int)($data['metaRutas'] ?? 0);
$semRutAnio   = (int)($data['rutasAnio'] ?? 0);
$semPctRut    = $semMetaRut > 0 ? (int)round(($semRutAnio / $semMetaRut) * 100) : null;

// ── Helper de semáforo: traduce un estado a color, ícono y veredicto ──────
function semaforo(string $estado): array {
    $map = [
        'ok'      => ['#059669', 'bi-check-circle-fill',        'Óptimo',    '🟢'],   // sin fallos o meta superada
        'acept'   => ['#0D9488', 'bi-check-circle',             'Aceptable', '🟢'],   // dentro del margen
        'warn'    => ['#D97706', 'bi-exclamation-triangle-fill', 'Atención',  '🟡'],
        'crit'    => ['#DC2626', 'bi-x-octagon-fill',            'Crítico',   '🔴'],
        'nodata'  => ['#64748B', 'bi-dash-circle',               'Sin datos', '⚪'],
        'nometa'  => ['#64748B', 'bi-flag',                      'Sin meta',  '⚪'],
    ];
    return $map[$estado] ?? $map['nodata'];
}

// ── Helper: pill de veredicto según el color del umbral ya calculado ──────
function verdictPill(string $color): string {
    if ($color === '#059669') { $txt = 'Óptimo';   $ico = 'bi-check-circle-fill'; }
    elseif ($color === '#D97706') { $txt = 'Aceptable'; $ico = 'bi-exclamation-triangle-fill'; }
    else { $txt = 'Crítico'; $ico = 'bi-x-octagon-fill'; }
    return '<span style="display:inline-flex;align-items:center;gap:3px;font-size:9px;font-weight:800;'
         . 'text-transform:uppercase;letter-spacing:.03em;color:' . $color . ';background:' . $color . '18;'
         . 'padding:2px 7px;border-radius:20px;"><i class="bi ' . $ico . '"></i>' . $txt . '</span>';
}

// ── Helper: tarjeta de métrica con valor grande, sub, veredicto y barra ───
function metricCard(string $label, string $valueDisplay, string $color, string $sub, string $icon, string $meta = '', ?int $barPct = null, bool $verdict = true, ?array $franjas = null, string $recoClave = ''): void {
    echo '<div class="col-6 col-md-4">';
    echo '<div class="sig-card h-100" style="border-bottom:3px solid ' . $color . ';">';
    echo '<div class="sig-card__body u-p-sp-4">';
    echo '<div class="u-ai-flex-start u-jc-space-between u-gap-sp-2" style="display:flex;">';
    echo '<div class="u-minw-0 u-flex-1">';
    echo '<div class="u-fs-0_65rem u-fw-600 u-tt-uppercase u-ls-0_07em u-c-text-secondary u-mb-4px">' . htmlspecialchars($label) . '</div>';
    echo '<div style="font-size:1.875rem;font-weight:800;color:' . $color . ';line-height:1;margin-bottom:4px;">' . $valueDisplay . '</div>';
    echo '<div class="u-fs-0_65rem u-c-text-tertiary">' . htmlspecialchars($sub) . '</div>';
    if ($verdict) echo '<div class="u-mt-5px">' . verdictPill($color) . '</div>';
    echo '</div>';
    echo '<div style="flex-shrink:0;width:38px;height:38px;border-radius:8px;background:' . $color . '22;display:flex;align-items:center;justify-content:center;"><i class="bi ' . $icon . '" style="font-size:1rem;color:' . $color . ';"></i></div>';
    echo '</div>';
    if ($barPct !== null) {
        echo '<div class="u-mt-sp-3"><div class="u-h-4px u-bg-bg-muted u-br-2px u-ov-hidden"><div style="height:100%;width:' . min(100, max(0, $barPct)) . '%;background:' . $color . ';border-radius:2px;"></div></div>';
        if ($franjas) echo sigtur_rangos_html($franjas, Indicador::estadoDeColor($color));
        elseif ($meta !== '') echo '<div class="u-ta-right u-mt-2px"><span class="u-fs-9px u-c-text-tertiary">' . htmlspecialchars($meta) . '</span></div>';
        echo '</div>';
    }
    if ($recoClave !== '' && $verdict && in_array(Indicador::estadoDeColor($color), [Indicador::PRECAUCION, Indicador::PELIGRO], true)) {
        echo sigtur_recomendaciones_html(Indicador::recomendaciones($recoClave), $color);
    }
    echo '</div></div></div>';
}

// ── Bloque verde: ratios adicionales (cuadre con el documento CMI) ────────
$jm    = $data['jornadaMes'] ?? null;
$hReal = (float)($jm->horas_reales ?? 0);
$hProg = (float)($jm->horas_programadas ?? 0);
$tasaJornada = $hProg > 0 ? round(($hReal / $hProg) * 100, 1) : 0;
$colJornada  = $tasaJornada >= 90 ? '#059669' : ($tasaJornada >= 75 ? '#D97706' : '#DC2626');

$pa     = $data['precisionAsist'] ?? null;
$paTot  = (int)($pa->total ?? 0); $paOk = (int)($pa->completos ?? 0);
$tasaPrecAsist = $paTot > 0 ? round(($paOk / $paTot) * 100, 1) : 0;
$colPrecAsist  = $tasaPrecAsist >= 95 ? '#059669' : ($tasaPrecAsist >= 85 ? '#D97706' : '#DC2626');

$tDoc   = (int)($data['empDocTotal'] ?? 0); $okDoc = (int)($data['empDocCompletos'] ?? 0);
$tasaDoc = $tDoc > 0 ? round(($okDoc / $tDoc) * 100, 1) : 0;
$colDoc  = $tasaDoc >= 90 ? '#059669' : ($tasaDoc >= 70 ? '#D97706' : '#DC2626');

$pi     = $data['precisionInv'] ?? null;
$piTot  = (int)($pi->total ?? 0); $piOk = (int)($pi->completos ?? 0);
$tasaPrecInv = $piTot > 0 ? round(($piOk / $piTot) * 100, 1) : 0;
$colPrecInv  = $tasaPrecInv >= 95 ? '#059669' : ($tasaPrecInv >= 85 ? '#D97706' : '#DC2626');

$aiv    = $data['asignacionInv'] ?? null;
$aiTot  = (int)($aiv->total_durables ?? 0); $aiAsig = (int)($aiv->asignados ?? 0);
$tasaAsig = $aiTot > 0 ? round(($aiAsig / $aiTot) * 100, 1) : 0;

$cp     = $data['coberturaParroquia'] ?? null;
$parrCub = (int)($cp->parroquias_cubiertas ?? 0);
$parrTot = (int)($cp->total_parroquias ?? 0);
$pctParr = $parrTot > 0 ? round(($parrCub / $parrTot) * 100) : 0;

// ── Evaluación de cada área estratégica ───────────────────────────────────
$semTiles = [];

// 1. Eficacia formativa (tasa de finalización)
$semTiles[] = [
    'area'   => 'Eficacia Formativa',
    'ver'    => $ve('talleres'),
    'icon'   => 'bi-mortarboard-fill',
    'estado' => $actsVencidas === 0 ? 'nodata' : ($tasaFinaliz >= 100 ? 'ok' : ($tasaFinaliz >= 80 ? 'acept' : ($tasaFinaliz >= 45 ? 'warn' : 'crit'))),
    'metric' => $actsVencidas === 0 ? '— sin actividades vencidas' : $tasaFinaliz . '% finalizadas',
    'hint'   => '≥ 80% · 45–79,9% · < 45%',
];
// 2. Ocupación de cupos
$semTiles[] = [
    'area'   => 'Ocupación de Cupos',
    'ver'    => $ve('talleres'),
    'icon'   => 'bi-people-fill',
    'estado' => $totalCupos === 0 ? 'nodata' : ['deseable' => 'ok', 'precaucion' => 'warn', 'peligro' => 'crit'][$evOcup['estado']],
    'metric' => $totalCupos === 0 ? '— sin cupos definidos' : $tasaOcupacion . '% ocupación',
    'hint'   => implode(' · ', array_reverse($evOcup['franjas'])),
];
// 3. Control de cancelaciones
$semTiles[] = [
    'area'   => 'Control de Cancelaciones',
    'ver'    => $ve('talleres'),
    'icon'   => 'bi-x-circle-fill',
    'estado' => $totalActs === 0 ? 'nodata' : ($tasaCancel <= 0 ? 'ok' : ($tasaCancel <= 5 ? 'acept' : ($tasaCancel <= 10 ? 'warn' : 'crit'))),
    'metric' => $totalActs === 0 ? '— sin actividades' : $tasaCancel . '% canceladas',
    'hint'   => '≤ 5% · 5–10% · > 10%',
];
// 4. Meta anual de formación
$semTiles[] = [
    'area'   => 'Meta de Formación',
    'ver'    => $ve('talleres'),
    'icon'   => 'bi-flag-fill',
    'estado' => $semPctTall === null ? 'nometa' : ($semPctTall >= 100 ? 'ok' : ($semPctTall >= 90 ? 'acept' : ($semPctTall >= 45 ? 'warn' : 'crit'))),
    'metric' => $semPctTall === null ? '— meta no definida' : $semPctTall . '% (' . $semTallAnio . '/' . $semMetaTall . ')',
    'hint'   => '≥ 90% · 45–89% · < 45%',
];
// 5. Meta anual de rutas
$semTiles[] = [
    'area'   => 'Meta de Rutas',
    'ver'    => $ve('rutas'),
    'icon'   => 'bi-geo-alt-fill',
    'estado' => $semPctRut === null ? 'nometa' : ($semPctRut >= 100 ? 'ok' : ($semPctRut >= 90 ? 'acept' : ($semPctRut >= 45 ? 'warn' : 'crit'))),
    'metric' => $semPctRut === null ? '— meta no definida' : $semPctRut . '% (' . $semRutAnio . '/' . $semMetaRut . ')',
    'hint'   => '≥ 90% · 45–89% · < 45%',
];
// 6. Salud del patrimonio (inverso de la depreciación)
$semTiles[] = [
    'area'   => 'Salud del Patrimonio',
    'ver'    => $ve('inventario'),
    'icon'   => 'bi-box-seam-fill',
    'estado' => $totalBienes === 0 ? 'nodata' : ($tasaDeprec <= 0 ? 'ok' : ['deseable' => 'acept', 'precaucion' => 'warn', 'peligro' => 'crit'][$evDeprec['estado']]),
    'metric' => $totalBienes === 0 ? '— sin bienes' : $tasaDeprec . '% deteriorado',
    'hint'   => implode(' · ', array_reverse($evDeprec['franjas'])),
];

// Solo los mosaicos de las áreas que el rol tiene asignadas.
$semTiles = array_values(array_filter($semTiles, fn($t) => $t['ver']));

// Conteo global para el resumen del encabezado
$semOk = $semAcept = $semWarn = $semCrit = 0;
foreach ($semTiles as $st) {
    if ($st['estado'] === 'ok') $semOk++;
    elseif ($st['estado'] === 'acept') $semAcept++;
    elseif ($st['estado'] === 'warn') $semWarn++;
    elseif ($st['estado'] === 'crit') $semCrit++;
}
?>

<?php if (!empty($semTiles)): ?>
<!-- ══════════════════════════════════════════════════════════════════════
     SEMÁFORO DE GESTIÓN INSTITUCIONAL — lectura ejecutiva de un vistazo
════════════════════════════════════════════════════════════════════════ -->
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0 u-fwr-wrap" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#0F172A;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Semáforo de Gestión Institucional — <?php echo $data['anioActual']; ?></span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle" style="min-width:20px;"></div>
    <div class="u-gap-sp-2 u-fsh-0" style="display:flex;">
        <span class="sig-badge u-c-x059669 u-fw-700" style="background:#05966922;"><i class="bi bi-check-circle-fill"></i> <?php echo $semOk; ?> óptimo</span>
        <span class="sig-badge u-fw-700" style="background:#0D948822; color:#0D9488;"><i class="bi bi-check-circle"></i> <?php echo $semAcept; ?> aceptable</span>
        <span class="sig-badge u-c-xD97706 u-fw-700" style="background:#D9770622;"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo $semWarn; ?> atención</span>
        <span class="sig-badge u-fw-700" style="background:#DC262622; color:#DC2626;"><i class="bi bi-x-octagon-fill"></i> <?php echo $semCrit; ?> crítico</span>
    </div>
</div>

<div class="row g-3 mb-4 anim-slide-up">
    <?php foreach ($semTiles as $st):
        [$sColor, $sIcon, $sLabel, $sDot] = semaforo($st['estado']);
    ?>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="sig-card h-100" style="border-top:3px solid <?php echo $sColor; ?>;position:relative;overflow:hidden;">
            <div class="sig-card__body u-p-sp-4-sp-3">
                <div class="u-ai-center u-jc-space-between u-mb-sp-2" style="display:flex;">
                    <i class="bi <?php echo $st['icon']; ?>" style="font-size:1.05rem;color:<?php echo $sColor; ?>;"></i>
                    <span class="u-positi-relative u-ai-center u-jc-center" style="display:inline-flex; width:14px; height:14px;">
                        <span style="width:10px;height:10px;border-radius:50%;background:<?php echo $sColor; ?>;box-shadow:0 0 0 3px <?php echo $sColor; ?>33;"></span>
                    </span>
                </div>
                <div class="u-fw-700 u-tt-uppercase u-c-text-secondary" style="font-size:0.66rem; letter-spacing:0.04em; line-height:1.25; min-height:2.3em;">
                    <?php echo htmlspecialchars($st['area']); ?>
                </div>
                <div class="u-ai-center u-gap-5px" style="display:flex; margin:6px 0 2px 0;">
                    <i class="bi <?php echo $sIcon; ?>" style="color:<?php echo $sColor; ?>;font-size:0.9rem;"></i>
                    <span style="font-size:0.95rem;font-weight:800;color:<?php echo $sColor; ?>;"><?php echo $sLabel; ?></span>
                </div>
                <div class="u-fs-0_7rem u-c-text-primary u-fw-600"><?php echo htmlspecialchars($st['metric']); ?></div>
                <div class="u-c-text-tertiary u-mt-2px" style="font-size:0.62rem;" title="Óptimo · atención · crítico: <?php echo htmlspecialchars($st['hint']); ?>">Meta: <?php echo htmlspecialchars(explode(' · ', $st['hint'])[0]); ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN: EFICIENCIA OPERATIVA (por área)
════════════════════════════════════════════════════════════════════════ -->

<!-- Sub-área: Formación ─────────────────────────────────────────────── -->
<?php if ($ve('talleres')): ?>
<?php areaSep('Eficiencia · Formación — ' . $data['anioActual'], '#7C3AED', 'bi-mortarboard'); ?>
<div class="row g-3 mb-4 anim-slide-up">
    <div class="col-6 col-md-4">
        <div class="sig-card" style="border-bottom:3px solid <?php echo $colOcup; ?>;">
            <div class="sig-card__body u-p-sp-4">
                <div class="u-ai-flex-start u-jc-space-between u-gap-sp-2" style="display:flex;">
                    <div class="u-minw-0 u-flex-1">
                        <div class="u-fs-0_65rem u-fw-600 u-tt-uppercase u-ls-0_07em u-c-text-secondary u-mb-4px">Ocupación de Actividades</div>
                        <div style="font-size:1.875rem;font-weight:800;color:<?php echo $colOcup; ?>;line-height:1;margin-bottom:4px;"><?php echo $tasaOcupacion; ?>%</div>
                        <div class="u-fs-0_65rem u-c-text-tertiary"><?php echo $totalInscritos; ?> inscritos / <?php echo $totalCupos; ?> cupos</div>
                        <div class="u-mt-5px"><?php echo verdictPill($colOcup); ?></div>
                    </div>
                    <div style="flex-shrink:0;width:38px;height:38px;border-radius:8px;background:<?php echo $colOcup; ?>22;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-people-fill" style="font-size:1rem;color:<?php echo $colOcup; ?>;"></i>
                    </div>
                </div>
                <div class="u-mt-sp-3">
                    <div class="u-h-4px u-bg-bg-muted u-br-2px u-ov-hidden">
                        <div style="height:100%;width:<?php echo min(100,$tasaOcupacion); ?>%;background:<?php echo $colOcup; ?>;border-radius:2px;"></div>
                    </div>
                    <?php echo sigtur_rangos_html($evOcup['franjas'], $evOcup['estado']); ?>
                </div>
                <?php if (in_array($evOcup['estado'], [Indicador::PRECAUCION, Indicador::PELIGRO], true)) echo sigtur_recomendaciones_html(Indicador::recomendaciones('ocupacion'), $colOcup); ?>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="sig-card" style="border-bottom:3px solid <?php echo $colFinaliz; ?>;">
            <div class="sig-card__body u-p-sp-4">
                <div class="u-ai-flex-start u-jc-space-between u-gap-sp-2" style="display:flex;">
                    <div class="u-minw-0 u-flex-1">
                        <div class="u-fs-0_65rem u-fw-600 u-tt-uppercase u-ls-0_07em u-c-text-secondary u-mb-4px">Finalización de Actividades</div>
                        <div style="font-size:1.875rem;font-weight:800;color:<?php echo $colFinaliz; ?>;line-height:1;margin-bottom:4px;"><?php echo $tasaFinaliz; ?>%</div>
                        <div class="u-fs-0_65rem u-c-text-tertiary"><?php echo $finalizadas; ?> finalizadas de <?php echo $actsVencidas; ?> que ya debían terminar</div>
                        <div class="u-mt-5px"><?php echo verdictPill($colFinaliz); ?></div>
                    </div>
                    <div style="flex-shrink:0;width:38px;height:38px;border-radius:8px;background:<?php echo $colFinaliz; ?>22;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-check-circle-fill" style="font-size:1rem;color:<?php echo $colFinaliz; ?>;"></i>
                    </div>
                </div>
                <div class="u-mt-sp-3">
                    <div class="u-h-4px u-bg-bg-muted u-br-2px u-ov-hidden">
                        <div style="height:100%;width:<?php echo min(100,$tasaFinaliz); ?>%;background:<?php echo $colFinaliz; ?>;border-radius:2px;"></div>
                    </div>
                    <?php echo sigtur_rangos_html(['peligro' => '< 45%', 'precaucion' => '45–79,9%', 'deseable' => '≥ 80%'], Indicador::estadoDeColor($colFinaliz)); ?>
                </div>
                <?php if ($actsVencidas > 0 && $colFinaliz !== '#059669') echo sigtur_recomendaciones_html(Indicador::recomendaciones('finalizacion'), $colFinaliz); ?>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="sig-card" style="border-bottom:3px solid <?php echo $colCancel; ?>;">
            <div class="sig-card__body u-p-sp-4">
                <div class="u-ai-flex-start u-jc-space-between u-gap-sp-2" style="display:flex;">
                    <div class="u-minw-0 u-flex-1">
                        <div class="u-fs-0_65rem u-fw-600 u-tt-uppercase u-ls-0_07em u-c-text-secondary u-mb-4px">Tasa de Cancelación</div>
                        <div style="font-size:1.875rem;font-weight:800;color:<?php echo $colCancel; ?>;line-height:1;margin-bottom:4px;"><?php echo $tasaCancel; ?>%</div>
                        <div class="u-fs-0_65rem u-c-text-tertiary"><?php echo $canceladas; ?> canceladas de <?php echo $totalActs; ?></div>
                        <div class="u-mt-5px"><?php echo verdictPill($colCancel); ?></div>
                    </div>
                    <div style="flex-shrink:0;width:38px;height:38px;border-radius:8px;background:<?php echo $colCancel; ?>22;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-x-circle-fill" style="font-size:1rem;color:<?php echo $colCancel; ?>;"></i>
                    </div>
                </div>
                <div class="u-mt-sp-3">
                    <div class="u-h-4px u-bg-bg-muted u-br-2px u-ov-hidden">
                        <div style="height:100%;width:<?php echo min(100,$tasaCancel); ?>%;background:<?php echo $colCancel; ?>;border-radius:2px;"></div>
                    </div>
                    <?php echo sigtur_rangos_html(['peligro' => '> 10%', 'precaucion' => '5–10%', 'deseable' => '≤ 5%'], Indicador::estadoDeColor($colCancel)); ?>
                </div>
                <?php if ($totalActs > 0 && $colCancel !== '#059669') echo sigtur_recomendaciones_html(Indicador::recomendaciones('cancelacion_talleres'), $colCancel); ?>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>
<!-- Sub-área: Recursos Humanos ──────────────────────────────────────── -->
<?php if ($ve('personal')): ?>
<?php areaSep('Eficiencia · Recursos Humanos — ' . $data['anioActual'], '#3B82F6', 'bi-people'); ?>
<div class="row g-3 mb-4 anim-slide-up">
    <?php
    metricCard('Cumplimiento de Jornada', $tasaJornada . '%', $colJornada,
        round($hReal) . ' h reales / ' . round($hProg) . ' h programadas (mes)', 'bi-clock-history', 'Meta: ≥ 90%', (int)round($tasaJornada), true,
        Indicador::franjas(Indicador::ALTO, 90, 75), 'jornada');
    metricCard('Precisión de Asistencia', $tasaPrecAsist . '%', $colPrecAsist,
        $paOk . ' completos / ' . $paTot . ' registros (mes)', 'bi-check2-square', 'Meta: ≥ 95%', (int)round($tasaPrecAsist), true,
        Indicador::franjas(Indicador::ALTO, 95, 85), 'precision_asistencia');
    metricCard('Documentación del Personal', $tasaDoc . '%', $colDoc,
        $okDoc . ' completos / ' . $tDoc . ' empleados', 'bi-folder-check', 'Meta: ≥ 90%', (int)round($tasaDoc), true,
        Indicador::franjas(Indicador::ALTO, 90, 70), 'documentacion');
    ?>
</div>

<?php endif; ?>
<!-- Sub-área: Inventario y Patrimonio ───────────────────────────────── -->
<?php if ($ve('inventario')): ?>
<?php areaSep('Eficiencia · Inventario y Patrimonio', '#64748B', 'bi-box-seam'); ?>
<div class="row g-3 mb-4 anim-slide-up">
    <?php
    metricCard('Salud del Patrimonio', (100 - $tasaDeprec) . '%', $colDeprec,
        $deteriorados . ' deteriorados de ' . $totalBienes . ' bienes (deterioro ' . $tasaDeprec . '%)', 'bi-shield-check', 'Deterioro < 15%', (int)round(100 - $tasaDeprec), true,
        array_map(fn($t) => 'deterioro ' . $t, $evDeprec['franjas']), 'deterioro');
    metricCard('Precisión del Registro', $tasaPrecInv . '%', $colPrecInv,
        $piOk . ' completos / ' . $piTot . ' bienes', 'bi-upc-scan', 'Durables con código BN', (int)round($tasaPrecInv), true,
        Indicador::franjas(Indicador::ALTO, 95, 85), 'precision_inventario');
    metricCard('Asignación de Responsables', $tasaAsig . '%', '#0891B2',
        $aiAsig . ' asignados / ' . $aiTot . ' durables', 'bi-person-check', 'Bajo custodia actual', (int)round($tasaAsig), false);
    ?>
</div>

<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════════════════
     INDICADORES DERIVADOS DE PRODUCTIVIDAD
════════════════════════════════════════════════════════════════════════ -->
<?php
$totalActsYear = (int)($data['kpiEficienciaActs']->total ?? 0);
$avgPartAct    = $totalActsYear > 0 ? round((int)$data['kpiFormadosAnio'] / $totalActsYear, 1) : 0;
$numCap        = count($data['capacitadores'] ?? []);
$avgPorCap     = $numCap > 0 ? round((int)$data['kpiFormadosAnio'] / $numCap) : 0;
$sumVis = 0; foreach ($data['visitasPorDia'] ?? [] as $v) $sumVis += (int)($v->total ?? 0);
$avgVisDia = round($sumVis / 14, 1);
$ctD       = $data['coberturaTerrForma'] ?? null;
$cobPctD   = (int)($ctD->total_municipios ?? 0) > 0
           ? round(((int)($ctD->municipios_cubiertos ?? 0) / (int)$ctD->total_municipios) * 100) : 0;

$derivados = array_values(array_filter([
    $ve('talleres') ? ['Participantes / Actividad', $avgPartAct,         'promedio de inscritos por actividad', 'bi-people',          '#7C3AED'] : null,
    $ve('talleres') ? ['Formados / Capacitador',    number_format($avgPorCap), 'carga formativa por facilitador',     'bi-person-badge',    '#059669'] : null,
    $ve('visitas')  ? ['Visitas / Día',             $avgVisDia,          'promedio diario (últimos 14 días)',   'bi-door-open',       '#0891B2'] : null,
    $ve('talleres') ? ['Cobertura Territorial',     $cobPctD . '%',      'municipios del estado con actividad', 'bi-geo-alt',         '#D97706'] : null,
]));
?>
<?php if (!empty($derivados)): ?>
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#0F172A;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Indicadores Derivados de Productividad — <?php echo $data['anioActual']; ?></span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>
<div class="row g-3 mb-6 anim-slide-up">
    <?php foreach ($derivados as [$lbl, $val, $sub, $ico, $col]): ?>
    <div class="col-6 col-md-3">
        <div class="sig-card h-100">
            <div class="sig-card__body u-p-sp-4 u-ai-center u-gap-sp-3" style="display:flex;">
                <div style="flex-shrink:0;width:44px;height:44px;border-radius:10px;background:<?php echo $col; ?>18;display:flex;align-items:center;justify-content:center;">
                    <i class="bi <?php echo $ico; ?>" style="font-size:1.25rem;color:<?php echo $col; ?>;"></i>
                </div>
                <div class="u-minw-0">
                    <div style="font-size:1.5rem;font-weight:900;color:<?php echo $col; ?>;line-height:1;"><?php echo $val; ?></div>
                    <div class="u-fw-700 u-tt-uppercase u-ls-_04em u-c-text-secondary" style="font-size:0.66rem; margin:3px 0 1px;"><?php echo htmlspecialchars($lbl); ?></div>
                    <div class="u-c-text-tertiary u-ws-nowrap u-ov-hidden u-textov-ellipsis" style="font-size:0.62rem;"><?php echo htmlspecialchars($sub); ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>

<!-- PROP-P01: Tipo de Contrato — RRHH -->
<?php if ($ve('personal')): ?>
<?php areaSep('Recursos Humanos', '#3B82F6', 'bi-people'); ?>
<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-md-5">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-file-earmark-person-fill u-c-x3B82F6"></i> Distribución por Tipo de Contrato
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartContratoTipo"></div>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-table u-c-x3B82F6"></i> Composición Contractual del Personal
                </div>
            </div>
            <div class="sig-table-wrap">
                <table class="sig-table">
                    <thead>
                        <tr>
                            <th>Tipo de Contrato</th>
                            <th class="text-center">Empleados</th>
                            <th class="text-center">% del Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $totalEmpsContrato = 0;
                        foreach ($data['empPorContrato'] ?? [] as $ec) $totalEmpsContrato += (int)($ec->total ?? 0);
                        if (empty($data['empPorContrato'])): ?>
                            <tr><td class="u-ta-center u-c-text-tertiary u-p-sp-4" colspan="3">Sin datos registrados</td></tr>
                        <?php else:
                            foreach ($data['empPorContrato'] as $ec):
                                $pctEc = $totalEmpsContrato > 0 ? round(((int)($ec->total ?? 0) / $totalEmpsContrato) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td class="cell-strong"><?php echo htmlspecialchars($ec->tipo_contrato ?? '—'); ?></td>
                            <td class="u-ta-center u-fw-700 u-c-x3B82F6"><?php echo (int)($ec->total ?? 0); ?></td>
                            <td class="text-center">
                                <div class="u-ai-center u-gap-sp-2" style="display:flex;">
                                    <div class="u-flex-1 u-h-4px u-bg-bg-muted u-br-2px u-ov-hidden">
                                        <div style="height:100%;width:<?php echo $pctEc; ?>%;background:#3B82F6;"></div>
                                    </div>
                                    <span class="u-fs-11px u-fw-700 u-c-x3B82F6" style="min-width:36px;"><?php echo $pctEc; ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- RRHH: nivel académico de la plantilla activa -->
<?php
$tramos   = $data['empPorTramo'] ?? [];
$totNivel = array_sum($tramos);
$pctN     = fn($n) => $totNivel > 0 ? round($n * 100 / $totNivel) : 0;
$nUniv    = (int)($tramos['Universitaria'] ?? 0) + (int)($tramos['Posgrado'] ?? 0);
$nBasica  = (int)($tramos['Básica'] ?? 0);
$nSinReg  = (int)($tramos['Sin registrar'] ?? 0);
// "Otro" (valores libres fuera de la lista sugerida) solo aparece si hay alguno.
$colsTramo = array_keys(array_filter($tramos, fn($n, $t) => $t !== 'Otro' || $n > 0, ARRAY_FILTER_USE_BOTH));
$urlDir   = URL_ROOT . '/reportes/directorio?nivel_academico=';
$tarjetasNivel = [
    ['bi-mortarboard-fill', '#8B5CF6', 'Formación universitaria', $pctN($nUniv) . '%', $nUniv . ' de ' . $totNivel . ' (TSU en adelante)', null],
    ['bi-award-fill',       '#059669', 'Con posgrado', (int)($tramos['Posgrado'] ?? 0), 'Especialización, maestría o doctorado', null],
    ['bi-book-half',        '#D97706', 'Sin bachillerato', $nBasica, $pctN($nBasica) . '% del personal', null],
    ['bi-question-circle',  $nSinReg > 0 ? '#EF4444' : '#64748B', 'Nivel sin registrar', $nSinReg, 'Completar en el expediente', $urlDir . Empleado::NIVEL_SIN_REGISTRO],
];
?>
<div class="row g-3 mb-4 anim-slide-up">
    <?php foreach ($tarjetasNivel as [$ico, $col, $lbl, $val, $sub, $href]): ?>
    <div class="col-md-3 col-6">
        <div class="sig-card h-100" style="border-top:3px solid <?php echo $col; ?>;">
            <div class="sig-card__body u-p-sp-4 u-ta-center">
                <div class="u-fs-11px u-fw-700 u-tt-uppercase u-c-text-tertiary"><i class="bi <?php echo $ico; ?>" style="color:<?php echo $col; ?>;"></i> <?php echo $lbl; ?></div>
                <div class="u-fs-26px u-fw-900" style="color:<?php echo $col; ?>;"><?php echo $val; ?></div>
                <div class="u-fs-11px u-c-text-tertiary">
                    <?php if ($href && $val): ?><a href="<?php echo $href; ?>"><?php echo $sub; ?></a><?php else: echo $sub; endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-md-5">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-mortarboard u-c-x3B82F6"></i> Personal por Nivel Académico
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartNivelAcademico"></div>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-diagram-3 u-c-x3B82F6"></i> Formación por Departamento
                </div>
            </div>
            <div class="sig-table-wrap">
                <table class="sig-table">
                    <thead>
                        <tr>
                            <th>Departamento</th>
                            <th class="text-center">Personal</th>
                            <?php foreach ($colsTramo as $ct): ?><th class="text-center"><?php echo $ct; ?></th><?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data['nivelPorDepto'])): ?>
                            <tr><td class="u-ta-center u-c-text-tertiary u-p-sp-4" colspan="<?php echo count($colsTramo) + 2; ?>">Sin datos registrados</td></tr>
                        <?php else: foreach ($data['nivelPorDepto'] as $dep => $f): ?>
                        <tr>
                            <td class="cell-strong"><?php echo htmlspecialchars($dep); ?></td>
                            <td class="u-ta-center u-fw-700"><?php echo (int)$f['total']; ?></td>
                            <?php foreach ($colsTramo as $ct): ?><td class="text-center"><?php echo (int)$f[$ct]; ?></td><?php endforeach; ?>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN: PERSONAL Y ASISTENCIA
════════════════════════════════════════════════════════════════════════ -->
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#3B82F6;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Personal y Asistencia</span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>

<!-- RRHH: clasificación, permisos/reposos, amonestaciones, puntualidad (módulos 025-034) -->
<?php
$clasifTxt = [];
foreach ($data['empPorClasificacion'] ?? [] as $c) $clasifTxt[] = $c->clasificacion . ': ' . (int)$c->total;
$permVig = 0; foreach ($data['permisosVigentes'] ?? [] as $pv) $permVig += (int)$pv->total;
$pm = $data['puntualidadMes'] ?? null;
$pmCon = (int)($pm->con_horario ?? 0); $pmImp = (int)($pm->impuntuales ?? 0);
$pmPct = $pmCon > 0 ? round($pmImp * 100 / $pmCon) : 0;
$amDesp = (int)($data['amonDespido'] ?? 0);
?>
<div class="row g-3 mb-4 anim-slide-up">
    <div class="col-md-3 col-6">
        <div class="sig-card h-100" style="border-top:3px solid #3B82F6;">
            <div class="sig-card__body u-p-sp-4">
                <div class="u-fs-11px u-fw-700 u-tt-uppercase u-c-text-tertiary"><i class="bi bi-people-fill u-c-x3B82F6"></i> Clasificación</div>
                <div class="u-fs-13px u-fw-600 u-mt-6px" style="line-height:1.6;"><?php echo $clasifTxt ? htmlspecialchars(implode(' · ', $clasifTxt)) : '—'; ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="sig-card h-100" style="border-top:3px solid #059669;">
            <div class="sig-card__body u-p-sp-4 u-ta-center">
                <div class="u-fs-11px u-fw-700 u-tt-uppercase u-c-text-tertiary"><i class="bi bi-calendar2-week u-c-x059669"></i> Permisos/Reposos hoy</div>
                <div class="u-fs-26px u-fw-900 u-c-x059669"><?php echo $permVig; ?> <span class="u-fs-13px u-c-text-tertiary u-fw-600"><?php $pvPct = Indicador::pct($permVig, (int)$data['kpiEmpleados']); echo $pvPct === null ? '' : Indicador::num($pvPct) . '% del personal'; ?></span></div>
                <div class="u-fs-11px u-c-text-tertiary"><?php echo (int)($data['permisosPendientes'] ?? 0); ?> pendiente(s) de aprobar</div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="sig-card h-100" style="border-top:3px solid <?php echo $amDesp > 0 ? '#EF4444' : '#D97706'; ?>;">
            <div class="sig-card__body u-p-sp-4 u-ta-center">
                <div class="u-fs-11px u-fw-700 u-tt-uppercase u-c-text-tertiary"><i class="bi bi-flag-fill u-c-xD97706"></i> Amonestaciones</div>
                <?php $amEmp = (int)($data['amonResumen']->empleados ?? 0); $amPct = Indicador::pct($amEmp, (int)$data['kpiEmpleados']); ?>
                <div class="u-fs-26px u-fw-900 u-c-text-primary"><?php echo $amEmp; ?> <span class="u-fs-13px u-c-text-tertiary u-fw-600"><?php echo $amPct === null ? '' : Indicador::num($amPct) . '% del personal'; ?></span></div>
                <div style="font-size:11px;color:<?php echo $amDesp > 0 ? '#EF4444' : 'var(--text-tertiary)'; ?>;font-weight:<?php echo $amDesp > 0 ? '700' : '400'; ?>;"><?php echo $amDesp; ?> en causa de despido</div>
                <div class="u-jc-center" style="display:flex;"><?php echo sigtur_rangos_html(['peligro' => '2+ en despido', 'precaucion' => '1 en despido', 'deseable' => '0 en despido'], $amDesp >= 2 ? 'peligro' : ($amDesp === 1 ? 'precaucion' : 'deseable')); ?></div>
                <?php if ($amDesp > 0) echo sigtur_recomendaciones_html(Indicador::recomendaciones('amonestaciones'), '#DC2626'); ?>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="sig-card h-100" style="border-top:3px solid <?php echo $pmPct >= 25 ? '#EF4444' : ($pmPct >= 10 ? '#D97706' : '#059669'); ?>;">
            <div class="sig-card__body u-p-sp-4 u-ta-center">
                <div class="u-fs-11px u-fw-700 u-tt-uppercase u-c-text-tertiary"><i class="bi bi-alarm u-c-xEF4444"></i> Impuntualidad (mes)</div>
                <div class="u-fs-26px u-fw-900 u-c-text-primary"><?php echo $pmPct; ?>%</div>
                <div class="u-fs-11px u-c-text-tertiary"><?php echo $pmImp; ?> de <?php echo $pmCon; ?> marcajes</div>
                <?php $estImp = $pmPct >= 25 ? 'peligro' : ($pmPct >= 10 ? 'precaucion' : 'deseable'); ?>
                <div class="u-jc-center" style="display:flex;"><?php echo sigtur_rangos_html(['peligro' => '≥ 25%', 'precaucion' => '10–24%', 'deseable' => '< 10%'], $estImp); ?></div>
                <?php if ($estImp !== 'deseable') echo sigtur_recomendaciones_html(Indicador::recomendaciones('impuntualidad'), $estImp === 'peligro' ? '#DC2626' : '#D97706'); ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-12">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-bar-chart-horizontal-fill u-c-x3B82F6"></i> Empleados por Departamento
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartEmpDepto"></div>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-calendar-check-fill u-c-xF59E0B"></i> Asistencia — Últimos 4 meses
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartAsistMes"></div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if ($ve('talleres')): ?>
<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN: FORMACIÓN
════════════════════════════════════════════════════════════════════════ -->
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#7C3AED;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Formación</span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>

<?php
$metaTall  = (int)($data['metaTalleres'] ?? 0);
$tallAnio  = (int)($data['talleresAnio'] ?? 0);
$pctTall   = ($metaTall > 0) ? (int)round(($tallAnio / $metaTall) * 100) : null;   // puede pasar de 100
$colTall   = $pctTall === null ? '#7C3AED' : ($pctTall >= 90 ? '#059669' : ($pctTall >= 45 ? '#D97706' : '#7C3AED'));
?>
<?php if ($metaTall > 0): ?>
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-4); border-left:3px solid <?php echo $colTall; ?>;">
    <div class="sig-card__body u-p-sp-4-sp-5">
        <div class="u-ai-center u-jc-space-between u-gap-sp-4 u-fwr-wrap" style="display:flex;">
            <div>
                <div class="u-fs-0_7rem u-fw-700 u-tt-uppercase u-ls-_07em u-c-text-secondary u-mb-4px">
                    <i class="bi bi-flag-fill" style="color:<?php echo $colTall; ?>;"></i> Meta Anual de Actividades Formativas — <?php echo $data['anioActual']; ?>
                </div>
                <div style="font-size:1.5rem;font-weight:800;color:<?php echo $colTall; ?>;line-height:1;">
                    <?php echo $tallAnio; ?> <span class="u-fs-1rem u-c-text-tertiary u-fw-500">de <?php echo $metaTall; ?></span>
                </div>
                <div class="u-fs-12px u-c-text-tertiary u-mt-2px">actividades finalizadas en el año</div>
            </div>
            <div class="text-end">
                <div style="font-size:2.5rem;font-weight:900;color:<?php echo $colTall; ?>;line-height:1;"><?php echo $pctTall; ?>%</div>
                <div class="u-fs-11px u-c-text-tertiary">cumplimiento</div>
            </div>
        </div>
        <div class="u-mt-sp-3 u-h-8px u-bg-bg-muted u-br-4px u-ov-hidden">
            <div style="height:100%;width:<?php echo min(100, (int)$pctTall); ?>%;background:<?php echo $colTall; ?>;border-radius:4px;transition:width 1s;"></div>
        </div>
        <?php if ($pctTall >= 100): ?>
            <div class="u-mt-sp-2 u-fs-12px u-c-x059669 u-fw-600"><i class="bi bi-check-circle-fill"></i> ¡Meta alcanzada!<?php if ($tallAnio > $metaTall): ?> Se superó por <?php echo $tallAnio - $metaTall; ?> actividad(es).<?php endif; ?></div>
        <?php else: $faltan = $metaTall - $tallAnio; ?>
            <div class="u-mt-sp-2 u-fs-12px u-c-text-tertiary">Faltan <?php echo $faltan; ?> actividad(es) para cumplir la meta</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-12">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-graph-up-arrow u-c-x7C3AED"></i> Actividades — Tendencia 6 meses
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartTallMes"></div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-pie-chart-fill" style="color:#8B5CF6;"></i> Tipo de Actividad
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartTallTipo"></div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-people-fill u-c-x059669"></i> Participantes Internos y Externos
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartPartTipo"></div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if ($ve('visitas')): ?>
<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN: RECEPCIÓN DE VISITANTES
════════════════════════════════════════════════════════════════════════ -->
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#0891B2;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Recepción de Visitantes</span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>

<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-lg-7">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-door-open-fill u-c-x0891B2"></i> Visitas — Últimos 14 días
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartVisitasDia"></div>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-tags-fill u-c-x0891B2"></i> Visitas por Motivo
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartVisitasMotivo"></div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if ($ve('talleres')): ?>
<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN: FORMACIÓN — DEMOGRAFÍA Y GÉNERO (F-3)
════════════════════════════════════════════════════════════════════════ -->
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#7C3AED;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Formación — Demografía <?php echo $data['anioActual']; ?></span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>

<?php
$dem = $data['demografiaFormacion'] ?? null;
$demTotal = (int)($dem->total ?? 0);
$demMujeres = (int)($dem->mujeres ?? 0);
$demHombres = (int)($dem->hombres ?? 0);
$demNinas   = (int)($dem->ninas   ?? 0);
$demNinos   = (int)($dem->ninos   ?? 0);
function pctDem($v, $t) { return $t > 0 ? round(($v/$t)*100, 1) : 0; }
?>
<div class="row g-3 mb-4 anim-slide-up">
    <?php foreach ([
        ['Mujeres',   $demMujeres, '#EC4899', 'bi-gender-female'],
        ['Hombres',   $demHombres, '#3B82F6', 'bi-gender-male'],
        ['Niñas',     $demNinas,   '#F59E0B', 'bi-person-heart'],
        ['Niños',     $demNinos,   '#10B981', 'bi-person'],
        ['Total formados', $demTotal, '#7C3AED', 'bi-people-fill'],
    ] as [$lbl, $val, $color, $icon]): ?>
    <div class="col-md col-4">
        <div class="sig-card" style="border-bottom:3px solid <?php echo $color; ?>;">
            <div class="sig-card__body u-ta-center u-p-sp-4-sp-3">
                <i class="bi <?php echo $icon; ?>" style="color:<?php echo $color; ?>;font-size:1.2rem;"></i>
                <div class="u-fs-1_5rem u-fw-900 u-c-text-primary u-m-4px-0"><?php echo number_format($val); ?></div>
                <div class="u-fs-9px u-fw-700 u-c-text-tertiary u-tt-uppercase"><?php echo $lbl; ?></div>
                <?php if ($lbl !== 'Total formados' && $demTotal > 0): ?>
                    <div style="font-size:10px;color:<?php echo $color; ?>;font-weight:700;"><?php echo pctDem($val, $demTotal); ?>%</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-md-5">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-pie-chart-fill" style="color:#EC4899;"></i> Distribución por Género y Edad</div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartDemografia"></div>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-bar-chart-horizontal-fill u-c-x7C3AED"></i> Tipo de Entidad Atendida</div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartTipoEntidad"></div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if ($ve('talleres')): ?>
<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN: FORMACIÓN — COBERTURA TERRITORIAL Y CAPACITADORES (F-4, F-5)
════════════════════════════════════════════════════════════════════════ -->
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#0891B2;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Formación — Cobertura Territorial y Capacitadores</span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>

<?php
$ct = $data['coberturaTerrForma'] ?? null;
$mCubiertos = (int)($ct->municipios_cubiertos ?? 0);
$mTotal     = (int)($ct->total_municipios     ?? 0);
$pctCob     = $mTotal > 0 ? round(($mCubiertos / $mTotal) * 100) : 0;
?>
<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-md-4">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-geo-alt-fill u-c-x0891B2"></i> Cobertura Municipal</div>
            </div>
            <div class="sig-card__body u-p-sp-5 u-ta-center">
                <div class="u-fw-900 u-c-x0891B2 u-lh-1" style="font-size:3rem;"><?php echo $mCubiertos; ?></div>
                <div class="u-c-text-secondary u-m-4px-0" style="font-size:0.85rem;">de <?php echo $mTotal; ?> municipios del estado</div>
                <div class="u-h-8px u-bg-bg-muted u-br-4px u-m-sp-3-0 u-ov-hidden">
                    <div style="height:100%;width:<?php echo $pctCob; ?>%;background:#0891B2;border-radius:4px;transition:width 1s;"></div>
                </div>
                <div class="u-fw-800 u-c-x0891B2" style="font-size:1.25rem;"><?php echo $pctCob; ?>%</div>
                <div class="u-fs-10px u-c-text-tertiary u-mt-sp-2">Municipios cubiertos por sedes de actividades</div>
                <?php if (!empty($data['municipiosCubiertos'])): ?>
                <div class="u-mt-sp-3 u-fwr-wrap u-jc-center" style="display:flex; gap:var(--sp-1);">
                    <?php foreach ($data['municipiosCubiertos'] as $mc): ?>
                        <span class="sig-badge sig-badge--sm sig-badge--info"><?php echo htmlspecialchars($mc->municipio); ?></span>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="u-fs-11px u-c-text-tertiary u-mt-sp-2 u-fst-italic">Sin actividades con sede registrada este año</div>
                <?php endif; ?>
                <div class="u-mt-sp-4 u-pt-sp-3 u-bdt-1px-solid-border-subtle">
                    <div class="u-fs-10px u-fw-700 u-tt-uppercase u-ls-_05em u-c-text-tertiary u-mb-4px">Cobertura por parroquia</div>
                    <div class="u-fs-1_5rem u-fw-800 u-c-x7C3AED u-lh-1"><?php echo $parrCub; ?> <span class="u-c-text-tertiary u-fw-500" style="font-size:0.8rem;">de <?php echo $parrTot; ?> parroquias</span></div>
                    <div class="u-bg-bg-muted u-ov-hidden" style="height:6px; border-radius:3px; margin:var(--sp-2) 0;">
                        <div style="height:100%;width:<?php echo $pctParr; ?>%;background:#7C3AED;border-radius:3px;transition:width 1s;"></div>
                    </div>
                    <div class="u-fs-1rem u-fw-800 u-c-x7C3AED"><?php echo $pctParr; ?>%</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-person-badge-fill u-c-x059669"></i> Capacitadores — Actividades <?php echo $data['anioActual']; ?></div>
            </div>
            <div class="sig-table-wrap">
                <table class="sig-table">
                    <thead>
                        <tr>
                            <th>Facilitador</th>
                            <th class="text-center">Actividades</th>
                            <th class="text-center">Personas Formadas</th>
                            <th class="text-center">Promedio/Actividad</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data['capacitadores'])): ?>
                            <tr><td class="u-ta-center u-c-text-tertiary u-p-sp-4" colspan="4">Sin actividades este año</td></tr>
                        <?php else: ?>
                            <?php foreach ($data['capacitadores'] as $cap): ?>
                            <tr>
                                <td class="cell-strong"><?php echo htmlspecialchars($cap->facilitador ?? '—'); ?></td>
                                <td class="u-ta-center u-fw-700 u-c-x7C3AED"><?php echo (int)($cap->actividades ?? 0); ?></td>
                                <td class="u-ta-center u-fw-700 u-c-x059669"><?php echo number_format((int)($cap->formados ?? 0)); ?></td>
                                <td class="u-ta-center u-c-text-secondary">
                                    <?php echo (int)($cap->actividades ?? 0) > 0 ? round((int)($cap->formados ?? 0) / (int)$cap->actividades, 1) : '—'; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if ($ve('talleres') || $ve('rutas')): ?>
<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN: IMPACTO — INSTITUCIONES Y COMUNIDADES ATENDIDAS
     Une las sedes de formación y las instituciones de las salidas por su
     clave normalizada (la calcula el controlador): cada una cuenta una vez.
════════════════════════════════════════════════════════════════════════ -->
<?php
$instAtendidas = [];
foreach ([['instTalleres', 'act'], ['instRutas', 'sal']] as [$fuente, $campo]) {
    foreach ($data[$fuente] ?? [] as $f) {
        $k = $f['clave'];
        if (!isset($instAtendidas[$k])) {
            $instAtendidas[$k] = ['nombre' => $f['nombre'], 'tipo' => $f['tipo'], 'act' => 0, 'sal' => 0];
        } elseif ($fuente === 'instTalleres') {
            // El tipo de la sede (Escuela, Liceo…) es más preciso que «Salida institucional».
            $instAtendidas[$k]['tipo'] = $f['tipo'];
        }
        $instAtendidas[$k][$campo] += $f['veces'];
    }
}
uasort($instAtendidas, fn($a, $b) => ($b['act'] + $b['sal']) <=> ($a['act'] + $a['sal']) ?: strcmp($a['nombre'], $b['nombre']));
$instPorTipo = [];
foreach ($instAtendidas as $i) $instPorTipo[$i['tipo']] = ($instPorTipo[$i['tipo']] ?? 0) + 1;
arsort($instPorTipo);
$instEducativas = ($instPorTipo['Escuela'] ?? 0) + ($instPorTipo['Liceo'] ?? 0);
?>
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#059669;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Impacto Social — Instituciones y Comunidades Atendidas</span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>

<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-md-4">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-buildings-fill u-c-x059669"></i> Atendidas en <?php echo $data['anioActual']; ?></div>
            </div>
            <div class="sig-card__body u-p-sp-5 u-ta-center">
                <div class="u-fw-900 u-c-x059669 u-lh-1" style="font-size:3rem;"><?php echo count($instAtendidas); ?></div>
                <div class="u-c-text-secondary u-m-4px-0" style="font-size:0.85rem;">instituciones y comunidades distintas</div>
                <div class="u-mt-sp-3 u-pt-sp-3 u-bdt-1px-solid-border-subtle">
                    <div class="u-fs-10px u-fw-700 u-tt-uppercase u-ls-_05em u-c-text-tertiary u-mb-4px">Escuelas y liceos</div>
                    <div class="u-fs-1_5rem u-fw-800 u-c-x7C3AED u-lh-1"><?php echo $instEducativas; ?></div>
                </div>
                <?php if ($instPorTipo): ?>
                <div class="u-mt-sp-3 u-fwr-wrap u-jc-center" style="display:flex; gap:var(--sp-1);">
                    <?php foreach ($instPorTipo as $tipo => $n): ?>
                        <span class="sig-badge sig-badge--sm sig-badge--info"><?php echo htmlspecialchars($tipo); ?>: <?php echo (int)$n; ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="u-fs-10px u-c-text-tertiary u-mt-sp-3">
                    Sedes de talleres en curso o finalizados (sin los internos ni la sede de IMATUR) y salidas institucionales ejecutadas. Cada una cuenta una vez.
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-list-check u-c-x059669"></i> Detalle de instituciones atendidas</div>
            </div>
            <div class="sig-table-wrap">
                <table class="sig-table">
                    <thead>
                        <tr>
                            <th>Institución / comunidad</th>
                            <th>Tipo</th>
                            <?php if ($ve('talleres')): ?><th class="text-center">Actividades</th><?php endif; ?>
                            <?php if ($ve('rutas')): ?><th class="text-center">Salidas</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$instAtendidas): ?>
                            <tr><td class="u-ta-center u-c-text-tertiary u-p-sp-4" colspan="4">Sin instituciones atendidas este año</td></tr>
                        <?php else: ?>
                            <?php foreach ($instAtendidas as $i): ?>
                            <tr>
                                <td class="cell-strong"><?php echo htmlspecialchars($i['nombre']); ?></td>
                                <td class="u-c-text-secondary"><?php echo htmlspecialchars($i['tipo']); ?></td>
                                <?php if ($ve('talleres')): ?><td class="u-ta-center u-fw-700 u-c-x7C3AED"><?php echo $i['act'] ?: '—'; ?></td><?php endif; ?>
                                <?php if ($ve('rutas')): ?><td class="u-ta-center u-fw-700 u-c-x059669"><?php echo $i['sal'] ?: '—'; ?></td><?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($ve('rutas')): ?>
<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN: TURISMO — RUTAS POR TIPO Y META (T-1, T-2)
════════════════════════════════════════════════════════════════════════ -->
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#D97706;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Turismo — Tipo de Ruta y Cobertura</span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>

<?php
$metaR  = (int)($data['metaRutas']  ?? 0);
$rutasA = (int)($data['rutasAnio']  ?? 0);
$pctR   = ($metaR > 0) ? (int)round(($rutasA / $metaR) * 100) : null;   // puede pasar de 100
$colR   = $pctR === null ? '#D97706' : ($pctR >= 90 ? '#059669' : ($pctR >= 45 ? '#D97706' : '#DC2626'));
?>
<?php if ($metaR > 0): ?>
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-4); border-left:3px solid <?php echo $colR; ?>;">
    <div class="sig-card__body u-p-sp-4-sp-5">
        <div class="u-ai-center u-jc-space-between u-gap-sp-4 u-fwr-wrap" style="display:flex;">
            <div>
                <div class="u-fs-0_7rem u-fw-700 u-tt-uppercase u-ls-_07em u-c-text-secondary u-mb-4px">
                    <i class="bi bi-flag-fill" style="color:<?php echo $colR; ?>;"></i> Meta Anual de Rutas Turísticas — <?php echo $data['anioActual']; ?>
                </div>
                <div style="font-size:1.5rem;font-weight:800;color:<?php echo $colR; ?>;line-height:1;">
                    <?php echo $rutasA; ?> <span class="u-fs-1rem u-c-text-tertiary u-fw-500">de <?php echo $metaR; ?></span>
                </div>
                <div class="u-fs-12px u-c-text-tertiary u-mt-2px">rutas finalizadas (ejecutadas) este año</div>
            </div>
            <div class="text-end">
                <div style="font-size:2.5rem;font-weight:900;color:<?php echo $colR; ?>;line-height:1;"><?php echo $pctR; ?>%</div>
                <div class="u-fs-11px u-c-text-tertiary">cumplimiento</div>
            </div>
        </div>
        <div class="u-mt-sp-3 u-h-8px u-bg-bg-muted u-br-4px u-ov-hidden">
            <div style="height:100%;width:<?php echo min(100, (int)$pctR); ?>%;background:<?php echo $colR; ?>;border-radius:4px;transition:width 1s;"></div>
        </div>
        <?php if ($pctR >= 100): ?>
            <div class="u-mt-sp-2 u-fs-12px u-c-x059669 u-fw-600"><i class="bi bi-check-circle-fill"></i> ¡Meta alcanzada!<?php if ($rutasA > $metaR): ?> Se superó por <?php echo $rutasA - $metaR; ?> ruta(s).<?php endif; ?></div>
        <?php else: $faltanR = $metaR - $rutasA; ?>
            <div class="u-mt-sp-2 u-fs-12px u-c-text-tertiary">Faltan <?php echo $faltanR; ?> ruta(s) para cumplir la meta</div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-md-5">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-pie-chart-fill u-c-xD97706"></i> Participantes por Tipo de Ruta</div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <?php if (empty($data['rutasPorTipo'])): ?>
                    <div class="u-ta-center u-p-sp-6 u-c-text-tertiary u-fs-12px">
                        <i class="bi bi-info-circle u-fs-1_5rem u-mb-sp-2" style="display:block;"></i>
                        Aún no hay rutas con participantes registrados.
                    </div>
                <?php else: ?>
                    <div id="chartRutasTipo"></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-trophy-fill u-c-xD97706"></i> Resumen por Tipo de Ruta</div>
            </div>
            <div class="sig-table-wrap">
                <table class="sig-table">
                    <thead>
                        <tr>
                            <th>Tipo de Ruta</th>
                            <th class="text-center">Rutas</th>
                            <th class="text-center">Participantes</th>
                            <th class="text-center">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $totalPartRutas = array_sum(array_column((array)$data['rutasPorTipo'], 'participantes'));
                        if (empty($data['rutasPorTipo'])): ?>
                            <tr><td class="u-ta-center u-c-text-tertiary u-p-sp-4" colspan="4">Aún no hay rutas con participantes registrados</td></tr>
                        <?php else:
                            foreach ($data['rutasPorTipo'] as $rt):
                                $pctRt = $totalPartRutas > 0 ? round(($rt->participantes / $totalPartRutas) * 100) : 0;
                        ?>
                            <tr>
                                <td class="cell-strong"><?php echo htmlspecialchars($rt->tipo_ruta ?? '—'); ?></td>
                                <td class="u-ta-center u-fw-700 u-c-xD97706"><?php echo (int)($rt->rutas ?? 0); ?></td>
                                <td class="u-ta-center u-fw-700 u-c-text-primary"><?php echo number_format((int)($rt->participantes ?? 0)); ?></td>
                                <td class="text-center">
                                    <div class="u-ai-center u-gap-sp-2" style="display:flex;">
                                        <div class="u-flex-1 u-h-4px u-bg-bg-muted u-br-2px u-ov-hidden">
                                            <div style="height:100%;width:<?php echo $pctRt; ?>%;background:#D97706;"></div>
                                        </div>
                                        <span class="u-fs-11px u-fw-700 u-c-xD97706" style="min-width:28px;"><?php echo $pctRt; ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-12">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-calendar-range-fill u-c-xD97706"></i> Frecuencia de Rutas Ejecutadas — Últimos 6 meses</div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartRutasMes"></div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if ($ve('rutas')): ?>
<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN: TURISMO — DEMOGRAFÍA DE PARTICIPANTES (T-DEMO)
════════════════════════════════════════════════════════════════════════ -->
<?php
$dr     = $data['demografiaRutas'] ?? null;
$drTot  = (int)($dr->total ?? 0);
$drMuj  = (int)($dr->mujeres ?? 0);
$drHom  = (int)($dr->hombres ?? 0);
$drNia  = (int)($dr->ninas   ?? 0);
$drNio  = (int)($dr->ninos   ?? 0);
function pctDR($v,$t){return $t>0?round(($v/$t)*100,1):0;}
?>
<?php if ($drTot > 0): ?>
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#D97706;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Turismo — Demografía de Participantes <?php echo $data['anioActual']; ?></span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>
<div class="row g-3 mb-4 anim-slide-up">
    <?php foreach ([
        ['Mujeres', $drMuj, '#EC4899', 'bi-gender-female'],
        ['Hombres', $drHom, '#3B82F6', 'bi-gender-male'],
        ['Niñas', $drNia, '#F59E0B', 'bi-person-heart'],
        ['Niños', $drNio, '#10B981', 'bi-person'],
        ['Total', $drTot, '#D97706', 'bi-people-fill'],
    ] as [$lbl,$val,$color,$ico]): ?>
    <div class="col-md col-4">
        <div class="sig-card" style="border-bottom:3px solid <?php echo $color; ?>;">
            <div class="sig-card__body u-ta-center u-p-sp-4-sp-3">
                <i class="bi <?php echo $ico; ?>" style="color:<?php echo $color; ?>;font-size:1.2rem;"></i>
                <div class="u-fs-1_5rem u-fw-900 u-c-text-primary u-m-4px-0"><?php echo number_format($val); ?></div>
                <div class="u-fs-9px u-fw-700 u-c-text-tertiary u-tt-uppercase"><?php echo $lbl; ?></div>
                <?php if ($lbl !== 'Total' && $drTot > 0): ?>
                    <div style="font-size:10px;color:<?php echo $color; ?>;font-weight:700;"><?php echo pctDR($val,$drTot); ?>%</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-md-5">
        <div class="sig-card h-100">
            <div class="sig-card__head"><div class="sig-card__title"><i class="bi bi-pie-chart-fill u-c-xD97706"></i> Distribución por Género y Grupo</div></div>
            <div class="sig-card__body u-p-sp-4"><div id="chartDemografiaRutas"></div></div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="sig-card h-100">
            <div class="sig-card__head"><div class="sig-card__title"><i class="bi bi-info-circle u-c-xD97706"></i> Notas sobre los datos</div></div>
            <div class="sig-card__body u-p-sp-5 u-fs-13px u-c-text-secondary" style="line-height:1.8;">
                <p><i class="bi bi-check-circle u-c-x059669"></i> <strong>Mujeres y Hombres</strong>: adultos con cédula registrados en el sistema (género del perfil de personas).</p>
                <p><i class="bi bi-check-circle u-c-x059669"></i> <strong>Niñas y Niños</strong>: participantes libres (sin cédula, dentro del rango de edad de cada recorrido) con género y fecha de nacimiento capturados al inscribirse.</p>
                <p><i class="bi bi-exclamation-circle u-c-xD97706"></i> Participantes sin género registrado o sin fecha de nacimiento no se contabilizan en esta gráfica.</p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php endif; ?>

<?php if ($ve('inventario')): ?>
<!-- ══════════════════════════════════════════════════════════════════════
     SECCIÓN: INVENTARIO DE BIENES
════════════════════════════════════════════════════════════════════════ -->
<div class="u-ai-center u-gap-sp-3 u-m-sp-6-0-sp-4-0" style="display:flex;">
    <div class="u-w-4px u-h-20px u-br-2px u-fsh-0" style="background:#059669;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">Inventario de Bienes</span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>

<div class="row g-4 mb-8 anim-slide-up">
    <div class="col-lg-5">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-clipboard-check-fill u-c-xD97706"></i> Estado Físico
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartInvCond"></div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title">
                    <i class="bi bi-box-seam-fill u-c-x059669"></i> Distribución por Categoría
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div id="chartInvCat"></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-8 anim-slide-up">
    <div class="col-md-6">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-arrow-left-right u-c-x0891B2"></i> Movimientos de Bienes — <?php echo $data['anioActual']; ?></div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <?php if (empty($data['movInventario'])): ?>
                    <div class="u-ta-center u-p-sp-6 u-c-text-tertiary u-fs-12px">
                        <i class="bi bi-info-circle u-fs-1_5rem u-mb-sp-2" style="display:block;"></i>
                        Sin movimientos (asignaciones, traslados, bajas) registrados este año.
                    </div>
                <?php else: ?>
                    <div id="chartMovInv"></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-list-ol u-c-x0891B2"></i> Detalle de Movimientos</div>
            </div>
            <div class="sig-table-wrap">
                <table class="sig-table">
                    <thead>
                        <tr>
                            <th>Tipo de Movimiento</th>
                            <th class="text-center">Cantidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($data['movInventario'])): ?>
                            <tr><td class="u-ta-center u-c-text-tertiary u-p-sp-4" colspan="2">Sin movimientos este año</td></tr>
                        <?php else: foreach ($data['movInventario'] as $mv): ?>
                            <tr>
                                <td class="cell-strong"><?php echo htmlspecialchars($mv->tipo_movimiento ?? '—'); ?></td>
                                <td class="u-ta-center u-fw-700 u-c-x0891B2"><?php echo (int)($mv->total ?? 0); ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php /* «Tablas de respaldo» (personal por departamento, bienes por categoría):
         retiradas el 2026-12-09. Los mismos datos viajan ahora con cada gráfica
         (botón «Datos» y descarga en PDF/Excel), sin repetirlos al pie. */ ?>

<?php if ($conCmi): ?>
</div><!-- /#pane-detalle -->
</div><!-- /.tab-content -->
<?php endif; ?>

<!-- ══════════════════════════════════════════════════════════════════════
     APEXCHARTS — inicialización
════════════════════════════════════════════════════════════════════════ -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const tp = getComputedStyle(document.body).getPropertyValue('--text-primary').trim();
    const ts = getComputedStyle(document.body).getPropertyValue('--text-secondary').trim();
    const bs = getComputedStyle(document.body).getPropertyValue('--border-subtle').trim();
    const theme  = { mode: isDark ? 'dark' : 'light' };
    const grid   = { borderColor: bs, strokeDashArray: 4 };
    const noData = { text: 'Sin datos disponibles', style: { color: ts, fontSize: '12px', fontWeight: '400' } };
    const axLbl  = { style: { colors: tp, fontSize: '11px' } };
    const palette = ['#3B82F6','#10B981','#F59E0B','#8B5CF6','#EC4899','#06B6D4','#F97316','#64748B'];
    // Un gráfico solo se dibuja si su sección está en la página: las áreas que el
    // rol no tiene asignadas no se imprimen, y ApexCharts falla sin contenedor.
    // Cada gráfica lleva su tabla de datos y su botón de descarga (sigtur-graficas.js);
    // GRAF_META dice qué datos la alimentan.
    const GRAF_META = <?php
        $R = URL_ROOT . '/reportes/';
        $filas = fn($lista, $lbl, $val, $def = 'N/A') => array_map(
            fn($o) => [(string)($o->$lbl ?? $def), (int)($o->$val ?? 0)], (array)$lista);
        $meses = fn($lista) => array_map(fn($o) => [fmtMes($o->mes ?? ''), (int)($o->total ?? 0)], (array)$lista);
        $anioG = (int)$data['anioActual'];
        $grafMeta = [
            '#chartEmpDepto' => ['titulo' => 'Empleados activos por departamento', 'columnas' => ['Departamento', 'Empleados'],
                'filas' => $filas($data['empPorDepto'] ?? [], 'departamento', 'total', 'Sin departamento'), 'porcentaje' => true,
                'detalle' => ['url' => $R . 'directorio', 'texto' => 'Ver el directorio del personal']],
            '#chartAsistMes' => ['titulo' => 'Registros de asistencia de los últimos 4 meses', 'columnas' => ['Mes', 'Registros'],
                'filas' => $meses($data['asistenciaPorMes'] ?? []), 'detalle' => ['url' => $R . 'asistencia', 'texto' => 'Ver el reporte de asistencia']],
            '#chartContratoTipo' => ['titulo' => 'Personal por tipo de contrato', 'columnas' => ['Tipo de contrato', 'Empleados'],
                'filas' => $filas($data['empPorContrato'] ?? [], 'tipo_contrato', 'total', 'Sin especificar'), 'porcentaje' => true],
            '#chartNivelAcademico' => ['titulo' => 'Personal por nivel académico', 'columnas' => ['Nivel académico', 'Empleados'],
                'filas' => array_map(fn($k, $v) => [(string)$k, (int)$v], array_keys($data['empPorNivel'] ?? []), array_values($data['empPorNivel'] ?? [])),
                'porcentaje' => true, 'detalle' => ['url' => $R . 'directorio', 'texto' => 'Ver el directorio del personal']],
            '#chartTallMes' => ['titulo' => 'Actividades formativas de los últimos 6 meses', 'columnas' => ['Mes', 'Actividades'],
                'filas' => $meses($data['talleresPorMes'] ?? []), 'detalle' => ['url' => $R . 'talleres', 'texto' => 'Ver el reporte de actividades']],
            '#chartTallTipo' => ['titulo' => 'Actividades por tipo ' . $anioG, 'columnas' => ['Tipo de actividad', 'Actividades'],
                'filas' => $filas($data['talleresPorTipo'] ?? [], 'tipo_actividad', 'total'), 'porcentaje' => true],
            '#chartPartTipo' => ['titulo' => 'Participantes internos y externos ' . $anioG, 'columnas' => ['Participante', 'Personas'],
                'filas' => [['Internos IMATUR', (int)($data['participantesTipo']->internos ?? 0)], ['Externos', (int)($data['participantesTipo']->externos ?? 0)]],
                'porcentaje' => true],
            '#chartVisitasDia' => ['titulo' => 'Visitas de los últimos 14 días', 'columnas' => ['Día', 'Visitas'],
                'filas' => array_map(fn($o) => [date('d/m/Y', strtotime($o->dia ?? 'now')), (int)($o->total ?? 0)], (array)($data['visitasPorDia'] ?? [])),
                'detalle' => ['url' => $R . 'visitantes', 'texto' => 'Ver el reporte de visitantes']],
            '#chartVisitasMotivo' => ['titulo' => 'Visitas por motivo', 'columnas' => ['Motivo', 'Visitas'],
                'filas' => $filas($data['visitasPorMotivo'] ?? [], 'motivo', 'total'), 'porcentaje' => true],
            '#chartInvCond' => ['titulo' => 'Bienes por estado físico', 'columnas' => ['Condición', 'Bienes'],
                'filas' => $filas($data['invPorCondicion'] ?? [], 'condicion', 'total'), 'porcentaje' => true,
                'detalle' => ['url' => $R . 'inventario', 'texto' => 'Ver el inventario de bienes']],
            '#chartInvCat' => ['titulo' => 'Bienes por categoría', 'columnas' => ['Categoría', 'Bienes'],
                'filas' => $filas($data['invPorCat'] ?? [], 'categoria', 'total', 'Sin categoría'), 'porcentaje' => true,
                'detalle' => ['url' => $R . 'inventario', 'texto' => 'Ver el inventario de bienes']],
            '#chartMovInv' => ['titulo' => 'Movimientos de bienes ' . $anioG, 'columnas' => ['Tipo de movimiento', 'Movimientos'],
                'filas' => $filas($data['movInventario'] ?? [], 'tipo_movimiento', 'total'), 'porcentaje' => true,
                'detalle' => ['url' => $R . 'kardex', 'texto' => 'Ver el kardex de movimientos']],
            '#chartDemografia' => ['titulo' => 'Formados por género y edad ' . $anioG, 'columnas' => ['Grupo', 'Personas'],
                'filas' => [['Mujeres', $demMujeres ?? 0], ['Hombres', $demHombres ?? 0], ['Niñas', $demNinas ?? 0], ['Niños', $demNinos ?? 0]],
                'porcentaje' => true],
            '#chartTipoEntidad' => ['titulo' => 'Participantes por tipo de entidad atendida ' . $anioG, 'columnas' => ['Tipo de entidad', 'Participantes'],
                'filas' => $filas($data['tipoEntidad'] ?? [], 'tipo_ente', 'participantes'), 'porcentaje' => true],
            '#chartRutasTipo' => ['titulo' => 'Participantes por tipo de ruta', 'columnas' => ['Tipo de ruta', 'Rutas', 'Participantes'],
                'filas' => array_map(fn($o) => [(string)($o->tipo_ruta ?? 'General'), (int)($o->rutas ?? 0), (int)($o->participantes ?? 0)], (array)($data['rutasPorTipo'] ?? [])),
                'detalle' => ['url' => $R . 'rutas', 'texto' => 'Ver el reporte de rutas']],
            '#chartRutasMes' => ['titulo' => 'Salidas de ruta ejecutadas en los últimos 6 meses', 'columnas' => ['Mes', 'Salidas ejecutadas'],
                'filas' => $meses($data['rutasPorMes'] ?? []), 'detalle' => ['url' => $R . 'rutas', 'texto' => 'Ver el reporte de rutas']],
            '#chartDemografiaRutas' => ['titulo' => 'Participantes de rutas por género y grupo ' . $anioG, 'columnas' => ['Grupo', 'Personas'],
                'filas' => [['Mujeres', $drMuj ?? 0], ['Hombres', $drHom ?? 0], ['Niñas', $drNia ?? 0], ['Niños', $drNio ?? 0]],
                'porcentaje' => true],
        ];
        // Registros detrás de cada gráfica (GraficaDetalle): botón «Detalle».
        $grafClaves = ['#chartEmpDepto' => 'emp_depto', '#chartAsistMes' => 'asist_mes', '#chartContratoTipo' => 'contrato',
            '#chartNivelAcademico' => 'nivel', '#chartTallMes' => 'tall_mes', '#chartTallTipo' => 'tall_tipo',
            '#chartPartTipo' => 'part_tipo', '#chartVisitasDia' => 'vis_dia', '#chartVisitasMotivo' => 'vis_motivo',
            '#chartInvCond' => 'inv_cond', '#chartInvCat' => 'inv_cat', '#chartMovInv' => 'mov_inv',
            '#chartDemografia' => 'demografia', '#chartTipoEntidad' => 'tipo_ente', '#chartRutasTipo' => 'rutas_tipo',
            '#chartRutasMes' => 'rutas_mes', '#chartDemografiaRutas' => 'dem_rutas'];
        foreach ($grafClaves as $sel => $cl) {
            if (isset($grafMeta[$sel])) $grafMeta[$sel] += ['clave' => $cl, 'anio' => $anioG];
        }
        echo json_encode($grafMeta, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    ?>;
    function apex(sel, opts) {
        if (window.sigturGrafica) { sigturGrafica(sel, opts, GRAF_META[sel]); return; }
        const el = document.querySelector(sel);
        if (el) new ApexCharts(el, opts).render();
    }
    const donutLabelOpts = {
        show: true,
        total: { show: true, label: 'TOTAL', color: ts, fontSize: '10px', fontWeight: '700',
                 formatter: function(w) { return w.globals.seriesTotals.reduce(function(a,b){return a+b;},0); } }
    };

    // ── 1. Empleados por Departamento (barras horizontales) ────────────
    <?php
    $lblD = []; $valD = [];
    foreach ($data['empPorDepto'] ?? [] as $e) {
        $lblD[] = $e->departamento ?? 'N/A';
        $valD[] = (int)($e->total ?? 0);
    }
    ?>
    apex('#chartEmpDepto', {
        chart: { type: 'bar', height: 300, background: 'transparent', toolbar: { show: false } },
        series: [{ name: 'Empleados', data: <?php echo json_encode($valD); ?> }],
        xaxis: { categories: <?php echo json_encode($lblD); ?>, labels: axLbl },
        yaxis: { labels: { style: { colors: tp } } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '55%', distributed: true } },
        colors: palette,
        dataLabels: { enabled: true, style: { fontWeight: '700', fontSize: '11px' } },
        legend: { show: false },
        grid, theme, noData
    });

    // ── 2. Asistencia mensual (barras verticales) ─────────────────────
    <?php
    $lblA = []; $valA = [];
    foreach ($data['asistenciaPorMes'] ?? [] as $a) {
        $lblA[] = fmtMes($a->mes ?? '');
        $valA[] = (int)($a->total ?? 0);
    }
    ?>
    apex('#chartAsistMes', {
        chart: { type: 'bar', height: 280, background: 'transparent', toolbar: { show: false } },
        series: [{ name: 'Registros', data: <?php echo json_encode($valA); ?> }],
        xaxis: { categories: <?php echo json_encode($lblA); ?>, labels: axLbl },
        yaxis: { labels: { style: { colors: tp } } },
        plotOptions: { bar: { borderRadius: 5, columnWidth: '55%' } },
        colors: ['#F59E0B'],
        dataLabels: { enabled: true, style: { fontWeight: '700', fontSize: '11px' } },
        grid, theme, noData
    });

    // ── 3. Actividades por mes — tendencia (área) ─────────────────────
    <?php
    $lblM = []; $valM = [];
    foreach ($data['talleresPorMes'] ?? [] as $t) {
        $lblM[] = fmtMes($t->mes ?? '');
        $valM[] = (int)($t->total ?? 0);
    }
    ?>
    apex('#chartTallMes', {
        chart: { type: 'area', height: 280, background: 'transparent', toolbar: { show: false } },
        series: [{ name: 'Actividades', data: <?php echo json_encode($valM); ?> }],
        xaxis: { categories: <?php echo json_encode($lblM); ?>, labels: axLbl, axisBorder: { show: false } },
        yaxis: { labels: { style: { colors: tp } }, min: 0 },
        colors: ['#7C3AED'],
        stroke: { curve: 'smooth', width: 3 },
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.03, stops: [20, 100] } },
        markers: { size: 5, colors: ['#7C3AED'], strokeWidth: 2, strokeColors: isDark ? '#1e1e2d' : '#fff' },
        grid, theme, noData
    });

    // ── 4. Tipo de actividad (donut) ──────────────────────────────────
    <?php
    $lblTT = []; $valTT = [];
    foreach ($data['talleresPorTipo'] ?? [] as $t) {
        $lblTT[] = $t->tipo_actividad ?? 'N/A';
        $valTT[] = (int)($t->total ?? 0);
    }
    ?>
    apex('#chartTallTipo', {
        chart: { type: 'donut', height: 280, background: 'transparent' },
        series: <?php echo json_encode($valTT); ?>,
        labels: <?php echo json_encode($lblTT); ?>,
        colors: ['#7C3AED','#10B981','#F59E0B'],
        legend: { position: 'bottom', labels: { colors: tp }, fontSize: '11px' },
        stroke: { show: false },
        plotOptions: { pie: { donut: { size: '55%', labels: donutLabelOpts } } },
        dataLabels: { enabled: false },
        theme, noData
    });

    // ── 5. Participantes internos vs externos (donut) ─────────────────
    <?php
    $internos = (int)($data['participantesTipo']->internos ?? 0);
    $externos = (int)($data['participantesTipo']->externos ?? 0);
    ?>
    apex('#chartPartTipo', {
        chart: { type: 'donut', height: 280, background: 'transparent' },
        series: [<?php echo $internos; ?>, <?php echo $externos; ?>],
        labels: ['Internos IMATUR', 'Externos'],
        colors: ['#3B82F6','#10B981'],
        legend: { position: 'bottom', labels: { colors: tp }, fontSize: '11px' },
        stroke: { show: false },
        plotOptions: { pie: { donut: { size: '55%', labels: donutLabelOpts } } },
        dataLabels: { enabled: false },
        theme, noData
    });

    // ── 6. Visitas por día — últimos 14 días (barras) ─────────────────
    <?php
    $lblVD = []; $valVD = [];
    foreach ($data['visitasPorDia'] ?? [] as $v) {
        $partes = explode('-', $v->dia ?? '');
        $lblVD[] = isset($partes[2], $partes[1]) ? $partes[2] . '/' . $partes[1] : 'N/A';
        $valVD[] = (int)($v->total ?? 0);
    }
    ?>
    apex('#chartVisitasDia', {
        chart: { type: 'bar', height: 280, background: 'transparent', toolbar: { show: false } },
        series: [{ name: 'Visitas', data: <?php echo json_encode($valVD); ?> }],
        xaxis: { categories: <?php echo json_encode($lblVD); ?>, labels: axLbl, axisBorder: { show: false } },
        yaxis: { labels: { style: { colors: tp } }, min: 0 },
        plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
        colors: ['#0891B2'],
        dataLabels: { enabled: false },
        grid, theme, noData
    });

    // ── 7. Visitas por motivo (barras horizontales) ───────────────────
    <?php
    $lblVM = []; $valVM = [];
    foreach ($data['visitasPorMotivo'] ?? [] as $v) {
        $lblVM[] = $v->motivo ?? 'N/A';
        $valVM[] = (int)($v->total ?? 0);
    }
    ?>
    apex('#chartVisitasMotivo', {
        chart: { type: 'bar', height: 280, background: 'transparent', toolbar: { show: false } },
        series: [{ name: 'Visitas', data: <?php echo json_encode($valVM); ?> }],
        xaxis: { categories: <?php echo json_encode($lblVM); ?>, labels: { style: { colors: tp, fontSize: '10px' } } },
        yaxis: { labels: { style: { colors: tp } } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%', distributed: true } },
        colors: palette,
        dataLabels: { enabled: true, style: { fontWeight: '700', fontSize: '10px' } },
        legend: { show: false },
        grid, theme, noData
    });

    // ── 8. Estado físico del inventario (radialBar) ───────────────────
    <?php
    $lblIC = []; $valIC = [];
    $totalInv = 0;
    foreach ($data['invPorCondicion'] ?? [] as $c) $totalInv += (int)($c->total ?? 0);
    foreach ($data['invPorCondicion'] ?? [] as $c) {
        $lblIC[] = $c->condicion ?? 'N/A';
        $valIC[] = $totalInv > 0 ? round(((int)($c->total ?? 0) / $totalInv) * 100) : 0;
    }
    ?>
    apex('#chartInvCond', {
        chart: { type: 'radialBar', height: 320, background: 'transparent' },
        series: <?php echo json_encode($valIC); ?>,
        labels: <?php echo json_encode($lblIC); ?>,
        colors: ['#10B981','#3B82F6','#F59E0B','#EF4444','#64748B'],
        plotOptions: {
            radialBar: {
                dataLabels: {
                    name: { fontSize: '12px', color: tp },
                    value: { fontSize: '18px', fontWeight: '800', color: tp, formatter: function(v){ return v + '%'; } },
                    total: { show: true, label: 'BIENES', color: ts, fontSize: '10px', fontWeight: '700' }
                },
                hollow: { size: '35%' },
                track: { background: bs }
            }
        },
        legend: { show: true, position: 'bottom', labels: { colors: tp }, fontSize: '11px' },
        theme, noData
    });

    // ── NEW: Demografía formación (donut) ────────────────────────────
    // Solo si el rol ve la sección de Formación: sin ella las variables no existen
    // y la serie quedaba `[, , , ]`, un error de sintaxis que tumbaba el resto de gráficas.
    <?php if ($ve('talleres')): ?>
    apex('#chartDemografia', {
        chart: { type: 'donut', height: 280, background: 'transparent' },
        series: [<?php echo $demMujeres; ?>, <?php echo $demHombres; ?>, <?php echo $demNinas; ?>, <?php echo $demNinos; ?>],
        labels: ['Mujeres', 'Hombres', 'Niñas', 'Niños'],
        colors: ['#EC4899', '#3B82F6', '#F59E0B', '#10B981'],
        legend: { position: 'bottom', labels: { colors: tp }, fontSize: '11px' },
        stroke: { show: false },
        plotOptions: { pie: { donut: { size: '55%', labels: donutLabelOpts } } },
        dataLabels: { enabled: false },
        theme, noData
    });
    <?php endif; ?>

    // ── NEW: Tipo de entidad atendida (barras horizontales) ──────────
    <?php
    $lblTE = []; $valTE = [];
    foreach ($data['tipoEntidad'] ?? [] as $te) {
        $lblTE[] = $te->tipo_ente ?? 'N/A';
        $valTE[] = (int)($te->participantes ?? 0);
    }
    ?>
    apex('#chartTipoEntidad', {
        chart: { type: 'bar', height: 280, background: 'transparent', toolbar: { show: false } },
        series: [{ name: 'Participantes', data: <?php echo json_encode($valTE); ?> }],
        xaxis: { categories: <?php echo json_encode($lblTE); ?>, labels: { style: { colors: tp, fontSize: '11px' } } },
        yaxis: { labels: { style: { colors: tp } } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '55%', distributed: true } },
        colors: palette,
        dataLabels: { enabled: true, style: { fontWeight: '700', fontSize: '11px' } },
        legend: { show: false },
        grid, theme, noData
    });

    // ── NEW: Participantes por tipo de ruta (donut) ─────────────────
    <?php if (!empty($data['rutasPorTipo'])): ?>
    <?php
    $lblRT = []; $valRT = [];
    foreach ($data['rutasPorTipo'] as $rt) {
        $lblRT[] = $rt->tipo_ruta ?? 'General';
        $valRT[] = (int)($rt->participantes ?? 0);
    }
    ?>
    apex('#chartRutasTipo', {
        chart: { type: 'donut', height: 280, background: 'transparent' },
        series: <?php echo json_encode($valRT); ?>,
        labels: <?php echo json_encode($lblRT); ?>,
        colors: ['#D97706', '#0EA5E9', '#10B981', '#8B5CF6'],
        legend: { position: 'bottom', labels: { colors: tp }, fontSize: '11px' },
        stroke: { show: false },
        plotOptions: { pie: { donut: { size: '55%', labels: donutLabelOpts } } },
        dataLabels: { enabled: false },
        theme, noData
    });
    <?php endif; ?>

    // ── 9. Inventario por categoría (donut) ───────────────────────────
    <?php
    $lblCat = []; $valCat = [];
    foreach ($data['invPorCat'] ?? [] as $i) {
        $lblCat[] = $i->categoria ?? 'N/A';
        $valCat[] = (int)($i->total ?? 0);
    }
    ?>
    apex('#chartInvCat', {
        chart: { type: 'donut', height: 320, background: 'transparent' },
        series: <?php echo json_encode($valCat); ?>,
        labels: <?php echo json_encode($lblCat); ?>,
        colors: palette,
        legend: { position: 'bottom', labels: { colors: tp }, fontSize: '11px' },
        stroke: { show: false },
        plotOptions: { pie: { donut: { size: '55%', labels: donutLabelOpts } } },
        dataLabels: { enabled: false },
        theme, noData
    });

    // ── T-DEMO: Demografía de participantes en rutas (donut) ─────────────────
    <?php if (!empty($drTot)): ?>
    apex('#chartDemografiaRutas', {
        chart: { type: 'donut', height: 280, background: 'transparent' },
        series: [<?php echo $drMuj; ?>, <?php echo $drHom; ?>, <?php echo $drNia; ?>, <?php echo $drNio; ?>],
        labels: ['Mujeres', 'Hombres', 'Niñas', 'Niños'],
        colors: ['#EC4899', '#3B82F6', '#F59E0B', '#10B981'],
        legend: { position: 'bottom', labels: { colors: tp }, fontSize: '11px' },
        stroke: { show: false },
        plotOptions: { pie: { donut: { size: '55%', labels: donutLabelOpts } } },
        dataLabels: { enabled: false },
        theme, noData
    });
    <?php endif; ?>

    // ── PROP-P01: Tipo de contrato (donut) ────────────────────────────
    <?php
    $lblCT = []; $valCT = [];
    foreach ($data['empPorContrato'] ?? [] as $ec) {
        $lblCT[] = $ec->tipo_contrato ?? 'Sin especificar';
        $valCT[] = (int)($ec->total   ?? 0);
    }
    ?>
    apex('#chartContratoTipo', {
        chart: { type: 'donut', height: 280, background: 'transparent' },
        series: <?php echo json_encode($valCT); ?>,
        labels: <?php echo json_encode($lblCT); ?>,
        colors: ['#3B82F6','#10B981','#F59E0B','#8B5CF6','#EC4899','#64748B'],
        legend: { position: 'bottom', labels: { colors: tp }, fontSize: '11px' },
        stroke: { show: false },
        plotOptions: { pie: { donut: { size: '55%', labels: donutLabelOpts } } },
        dataLabels: { enabled: false },
        theme, noData
    });

    // ── RRHH: personal por nivel académico (barras horizontales, orden de la lista) ──
    apex('#chartNivelAcademico', {
        chart: { type: 'bar', height: 300, background: 'transparent', toolbar: { show: false } },
        series: [{ name: 'Empleados', data: <?php echo json_encode(array_values($data['empPorNivel'] ?? [])); ?> }],
        xaxis: { categories: <?php echo json_encode(array_map('strval', array_keys($data['empPorNivel'] ?? []))); ?>, labels: axLbl },
        yaxis: { labels: { style: { colors: tp, fontSize: '11px' } } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
        colors: ['#8B5CF6'],
        dataLabels: { enabled: true, style: { fontWeight: '700', fontSize: '11px' } },
        grid, theme, noData
    });

    // ── BLOQUE VERDE: Frecuencia de rutas ejecutadas por mes (barras) ─────────
    <?php
    $lblRM = []; $valRM = [];
    foreach ($data['rutasPorMes'] ?? [] as $rm) {
        $lblRM[] = fmtMes($rm->mes ?? '');
        $valRM[] = (int)($rm->total ?? 0);
    }
    ?>
    if (document.querySelector('#chartRutasMes')) {
        apex('#chartRutasMes', {
            chart: { type: 'bar', height: 260, background: 'transparent', toolbar: { show: false } },
            series: [{ name: 'Rutas ejecutadas', data: <?php echo json_encode($valRM); ?> }],
            xaxis: { categories: <?php echo json_encode($lblRM); ?>, labels: axLbl },
            yaxis: { labels: { style: { colors: tp } }, min: 0 },
            plotOptions: { bar: { borderRadius: 5, columnWidth: '50%' } },
            colors: ['#D97706'],
            dataLabels: { enabled: true, style: { fontWeight: '700', fontSize: '11px' } },
            grid, theme, noData
        });
    }

    // ── BLOQUE VERDE: Movimientos de inventario por tipo (donut) ──────────────
    <?php
    $lblMI = []; $valMI = [];
    foreach ($data['movInventario'] ?? [] as $mi) {
        $lblMI[] = $mi->tipo_movimiento ?? 'N/A';
        $valMI[] = (int)($mi->total ?? 0);
    }
    ?>
    if (document.querySelector('#chartMovInv')) {
        apex('#chartMovInv', {
            chart: { type: 'donut', height: 280, background: 'transparent' },
            series: <?php echo json_encode($valMI); ?>,
            labels: <?php echo json_encode($lblMI); ?>,
            colors: palette,
            legend: { position: 'bottom', labels: { colors: tp }, fontSize: '11px' },
            stroke: { show: false },
            plotOptions: { pie: { donut: { size: '55%', labels: donutLabelOpts } } },
            dataLabels: { enabled: false },
            theme, noData
        });
    }
});
</script>

<?php require_once '../app/views/inc/footer.php'; ?>
