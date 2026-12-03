<?php require_once '../app/views/inc/header.php'; ?>

<?php
$rol  = (int)($data['rol']  ?? 0);
$pu   = $data['puede'] ?? [];   // áreas visibles según los módulos del rol
$ve   = fn(string $area): bool => !empty($pu[$area]);
$anio = (int)($data['anio'] ?? date('Y'));

$rolLabel = ($_SESSION['user_rol_name'] ?? '') !== '' ? $_SESSION['user_rol_name'] : 'Usuario';

// date('M')/date('F') salen en inglés («OCTOBER», «Aug»): los meses van en español.
$mesesEs   = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$mesCorto  = ucfirst(mb_substr($mesesEs[(int)date('n')], 0, 3, 'UTF-8'));
$fechaHoy  = date('j') . ' de ' . $mesesEs[(int)date('n')] . ' de ' . date('Y');

if (!function_exists('fmtMesDash')) {
    function fmtMesDash(string $ym): string {
        static $m = ['','Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
        $p = explode('-', $ym);
        return count($p) === 2 ? (($m[(int)$p[1]] ?? '?') . ' ' . substr($p[0], 2)) : $ym;
    }
}

// Helper semáforo (compatible PHP 7.4+)
if (!function_exists('kpiSt')) {
    function kpiSt($v, float $tGood, float $tWarn, bool $inv = false): string {
        if (!$inv) return $v >= $tGood ? 'good' : ($v >= $tWarn ? 'warning' : 'bad');
        return $v <= $tGood ? 'good' : ($v <= $tWarn ? 'warning' : 'bad');
    }
}

// Indicadores de volumen (visitas, formados…): con movimiento = Óptimo, en cero = Regular.
$stVol = fn($v): string => ((int)$v) > 0 ? 'good' : 'warning';

// ── KPI cards agrupadas por área/módulo ──────────────────────────────────
$kpiSections = [];

// ── ÁREA: Recursos Humanos ───────────────────────────────────────────────
if ($ve('personal')) {
    $alContr = ($data['kpiContratosVencen'] ?? 0) > 0;
    $alDesp  = ($data['kpiAmonDespido'] ?? 0) > 0;
    $alPend  = ($data['kpiPermisosPendientes'] ?? 0) > 0;
    $pctImp  = (int)($data['kpiImpuntualPct'] ?? 0);
    $colImp  = $pctImp >= 25 ? '#DC2626' : ($pctImp >= 10 ? '#D97706' : '#059669');
    $stImp   = $pctImp >= 25 ? 'bad' : ($pctImp >= 10 ? 'warning' : 'good');
    $cobAs   = $data['kpiCoberturaAsist'] ?? null;
    $stAsist = $cobAs === null ? 'neutral' : kpiSt($cobAs, 90, 75);
    $subAsist = $cobAs === null ? 'registros este mes'
              : $cobAs . '% de lo esperado (' . (int)($data['kpiDiasHabilesMes'] ?? 0) . ' día(s) cerrado(s))';
    $pendP   = (int)($data['kpiPermisosPendientes'] ?? 0);
    $kpiSections[] = ['label'=>'Recursos Humanos','color'=>'#3B82F6','icon'=>'bi-people','cards'=>[
        ['label'=>'Empleados Activos',    'value'=>number_format($data['kpiEmpleados']??0),        'sub'=>'en nómina institucional',            'icon'=>'bi-people-fill',               'bg'=>'#3B82F6','href'=>URL_ROOT.'/empleados/index',
            'status'=>($data['kpiEmpleados']??0)>0?'good':'bad'],
        ['label'=>'Asistencias '.$mesCorto,'value'=>number_format($data['kpiAsistenciaMes']??0),   'sub'=>$subAsist,                            'icon'=>'bi-calendar-check-fill',       'bg'=>'#059669','href'=>URL_ROOT.'/asistencias/index',
            'status'=>$stAsist, 'delta'=>$data['deltaAsistenciaMes']??null],
        ['label'=>'Contratos por Vencer', 'value'=>number_format($data['kpiContratosVencen']??0),  'sub'=>'en los próximos '.(int)($data['diasPreavisoContrato']??30).' días',                  'icon'=>'bi-person-badge-fill',         'bg'=>$alContr?'#DC2626':'#64748B','alert'=>$alContr,
            'status'=>kpiSt($data['kpiContratosVencen']??0,0,2,true)],
        ['label'=>'Permisos/Reposos Hoy', 'value'=>number_format($data['kpiPermisosVigentes']??0), 'sub'=>($data['kpiPermisosPendientes']??0).' pendiente(s) de aprobar','icon'=>'bi-calendar2-week-fill','bg'=>$alPend?'#0EA5E9':'#0891B2','href'=>URL_ROOT.'/permisos/index',
            'status'=>$pendP === 0 ? 'good' : ($pendP <= 2 ? 'warning' : 'bad')],
        ['label'=>'Amonestaciones',       'value'=>number_format($data['kpiAmonDespido']??0),      'sub'=>'en causa de despido ('.Amonestacion::limiteDespido().'+)',           'icon'=>'bi-flag-fill',                 'bg'=>$alDesp?'#DC2626':'#64748B','href'=>URL_ROOT.'/amonestaciones/index','alert'=>$alDesp,
            'status'=>kpiSt($data['kpiAmonDespido']??0,0,1,true)],
        ['label'=>'Impuntualidad '.$mesCorto,'value'=>$pctImp.'%',                                 'sub'=>($data['kpiImpuntualMes']??0).' marcaje(s) tarde','icon'=>'bi-alarm-fill',       'bg'=>$colImp,'href'=>URL_ROOT.'/reportes/asistencia',
            'status'=>$stImp],
        ['label'=>'Ausencias '.$mesCorto,    'value'=>number_format($data['kpiAusenciasMes']??0),    'sub'=>'inasistencias registradas','icon'=>'bi-person-x-fill', 'bg'=>($data['kpiAusenciasMes']??0)>0?'#DC2626':'#64748B','href'=>URL_ROOT.'/amonestaciones/index',
            'status'=>kpiSt($data['kpiAusenciasMes']??0,0,1,true)],
    ]];
}

// ── ÁREA: Recepción ──────────────────────────────────────────────────────
if ($ve('visitas')) {
    $recCards = [
        ['label'=>'Visitas Hoy',       'value'=>number_format($data['kpiVisitasHoy']??0),       'sub'=>'registradas en la jornada',     'icon'=>'bi-door-open-fill', 'bg'=>'#0891B2','href'=>URL_ROOT.'/visitantes/index',
            'status'=>$stVol($data['kpiVisitasHoy']??0), 'delta'=>$data['deltaVisitasHoy']??null],
        ['label'=>'Visitantes Semana','value'=>number_format($data['kpiVisitasSemana']??0),'sub'=>'únicos en la semana actual','icon'=>'bi-people-fill',     'bg'=>'#7C3AED',
            'status'=>$stVol($data['kpiVisitasSemana']??0), 'delta'=>$data['deltaVisitasSemana']??null],
        ['label'=>'Visitantes Mes',   'value'=>number_format($data['kpiVisitantesMes']??0), 'sub'=>'únicos en el mes actual',   'icon'=>'bi-calendar-month', 'bg'=>'#059669',
            'status'=>$stVol($data['kpiVisitantesMes']??0)],
        ['label'=>'Pasantes (Visitas)','value'=>number_format($data['kpiVisitantesPasantes']??0),'sub'=>'motivo «Pasantías» — mes actual','icon'=>'bi-person-video3','bg'=>'#DB2777','href'=>URL_ROOT.'/visitantes/index',
            'status'=>$stVol($data['kpiVisitantesPasantes']??0)],
    ];
    $kpiSections[] = ['label'=>'Recepción','color'=>'#0891B2','icon'=>'bi-door-open','cards'=>$recCards];
}

// ── ÁREA: Formación y Turismo ────────────────────────────────────────────
if ($ve('talleres') || $ve('rutas') || $ve('pasantes')) {
    $colOcup = ($data['tasaOcupacion']??0)>=75?'#059669':(($data['tasaOcupacion']??0)>=50?'#D97706':'#DC2626');
    $tFin    = $data['tasaFinaliz'] ?? null;
    $colFin  = $tFin === null ? '#64748B' : ($tFin >= 85 ? '#059669' : ($tFin >= 70 ? '#D97706' : '#DC2626'));
    // Cada tarjeta aparece solo si el rol tiene el módulo que la alimenta.
    $ftCards = array_values(array_filter([
        $ve('talleres') ? ['label'=>'Actividades Activas',   'value'=>number_format($data['kpiActividadesActivas']??0),'sub'=>'en curso o programadas',         'icon'=>'bi-mortarboard-fill',    'bg'=>'#7C3AED','href'=>URL_ROOT.'/talleres/index',
            'status'=>($data['kpiActividadesActivas']??0)>0?'good':'warning'] : null,
        $ve('talleres') ? ['label'=>'Formados '.$anio,       'value'=>number_format($data['kpiFormadosAnio']??0),      'sub'=>'participantes inscritos en el año','icon'=>'bi-person-check-fill',  'bg'=>'#059669',
            'status'=>$stVol($data['kpiFormadosAnio']??0), 'delta'=>$data['deltaFormados']??null] : null,
        $ve('rutas') ? ['label'=>'Rutas Operativas',      'value'=>number_format($data['kpiRutas']??0),             'sub'=>'en estado Activa',               'icon'=>'bi-geo-alt-fill',        'bg'=>'#D97706','href'=>URL_ROOT.'/rutas/index',
            'status'=>($data['kpiRutas']??0)>0?'good':'warning'] : null,
        $ve('pasantes') ? ['label'=>'Pasantes en Curso',     'value'=>number_format($data['kpiPasantes']??0),          'sub'=>'realizando pasantías',           'icon'=>'bi-journal-text',        'bg'=>'#0EA5E9','href'=>URL_ROOT.'/pasantes/index',
            'status'=>$stVol($data['kpiPasantes']??0)] : null,
        $ve('talleres') ? ['label'=>'Ocupación Actividades', 'value'=>($data['tasaOcupacion']??0).'%',                 'sub'=>($data['ocupInscritos']??0).' ins / '.($data['ocupCupos']??0).' cupos','icon'=>'bi-bar-chart-fill','bg'=>$colOcup,
            'status'=>kpiSt($data['tasaOcupacion']??0,75,50)] : null,
        $ve('talleres') ? ['label'=>'Tasa Finalización',     'value'=>$tFin === null ? '—' : $tFin.'%',
            'sub'=>(int)($data['finalizadasAnio']??0).' de '.(int)($data['debianAnio']??0).' que ya debían concluir', 'icon'=>'bi-check-circle-fill',   'bg'=>$colFin,
            'status'=>$tFin === null ? 'neutral' : kpiSt($tFin,85,70)] : null,
    ]));
    $kpiSections[] = ['label'=>'Formación y Turismo','color'=>'#7C3AED','icon'=>'bi-mortarboard','cards'=>$ftCards];
}

// ── ÁREA: Inventario y Patrimonio ────────────────────────────────────────
if ($ve('inventario')) {
    $colDep = ($data['tasaDeprec']??0)<=10?'#059669':(($data['tasaDeprec']??0)<=15?'#D97706':'#DC2626');
    $alInv  = ($data['kpiBienesAlerta']??0) > 0;
    $kpiSections[] = ['label'=>'Inventario y Patrimonio','color'=>'#64748B','icon'=>'bi-box-seam','cards'=>[
        ['label'=>'Bienes Activos',    'value'=>number_format($data['kpiBienes']??0),          'sub'=>'activos registrados',             'icon'=>'bi-box-seam-fill',             'bg'=>'#64748B','href'=>URL_ROOT.'/inventario/index',
            'status'=>($data['kpiBienes']??0)>0?'good':'warning'],
        ['label'=>'Bienes en Alerta',  'value'=>number_format($data['kpiBienesAlerta']??0),    'sub'=>'dañados o en reparación',         'icon'=>'bi-exclamation-triangle-fill', 'bg'=>'#DC2626','alert'=>$alInv,
            'status'=>kpiSt($data['kpiBienesAlerta']??0,0,3,true)],
        ['label'=>'Bajas '.$anio,      'value'=>number_format($data['kpiBajasAnio']??0),       'sub'=>'bienes dados de baja este año',   'icon'=>'bi-trash3-fill',               'bg'=>'#94A3B8',
            'status'=>kpiSt($data['kpiBajasAnio']??0,0,5,true)],
        ['label'=>'Depreciación',      'value'=>($data['tasaDeprec']??0).'%',                  'sub'=>'del patrimonio deteriorado',      'icon'=>'bi-graph-down',                'bg'=>$colDep,
            'status'=>kpiSt($data['tasaDeprec']??0,10,15,true)],
    ]];
}
?>

<div class="page__head anim-slide-up">
    <div class="page__title-block">
        <div class="page__eyebrow"><?php echo htmlspecialchars($rolLabel); ?> · <?php echo $fechaHoy; ?></div>
        <h1 class="page__title">Panel Principal</h1>
        <p class="page__subtitle">Métricas operativas en tiempo real — <?php echo date('H:i'); ?></p>
    </div>
    <div class="page__actions">
        <a href="<?php echo URL_ROOT; ?>/reportes/indicadores" class="btn-sig btn-sig--ghost">
            <i class="bi bi-graph-up-arrow"></i> Indicadores completos
        </a>
    </div>
</div>

<?php if (!empty($data['dash_error'])): ?>
<div class="u-br-8px u-p-sp-4 u-mb-sp-4 u-fs-13px" style="background:rgba(239,68,68,.08); border:1px solid var(--danger-300); color:var(--danger-700);">
    <i class="bi bi-exclamation-circle"></i> Algunos datos no pudieron cargarse: <?php echo htmlspecialchars($data['dash_error']); ?>
</div>
<?php endif; ?>

<?php if (!empty($data['alertas'])): ?>
<!-- Alertas ─────────────────────────────────────────────────────────────── -->
<div style="display:flex;" class="anim-slide-up u-fwr-wrap u-gap-sp-2 u-mb-sp-5">
    <?php
    $aC = ['warning'=>['rgba(245,158,11,.1)','#D97706','#92400E'],'danger'=>['rgba(239,68,68,.1)','#DC2626','#7F1D1D'],'brand'=>['rgba(124,58,237,.08)','#7C3AED','#4C1D95'],'info'=>['rgba(8,145,178,.08)','#0891B2','#164E63']];
    foreach ($data['alertas'] as $a):
        [$bg,$bc,$tc] = $aC[$a['tipo']] ?? $aC['info'];
    ?>
    <div style="display:flex;align-items:center;gap:var(--sp-2);padding:var(--sp-2) var(--sp-4);background:<?php echo $bg;?>;border:1px solid <?php echo $bc;?>;border-radius:20px;font-size:12px;font-weight:600;color:<?php echo $tc;?>;">
        <i class="bi <?php echo $a['ico']; ?>"></i> <?php echo htmlspecialchars($a['msg']); ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- KPI Cards agrupadas por área ────────────────────────────────────────── -->
<style>
/* Todas las tarjetas del panel miden lo mismo: misma altura y mismas filas
   (título + ícono · valor · subtítulo · semáforo). El semáforo va siempre abajo. */
.kpi-uni { flex:1; display:flex; flex-direction:column; height:150px; padding:var(--sp-4);
           text-decoration:none; color:inherit; overflow:hidden; }
.kpi-uni:hover { color:inherit; }
.kpi-uni__top { display:flex; justify-content:space-between; align-items:flex-start; gap:var(--sp-3); }
.kpi-uni__label { font-size:.67rem; font-weight:600; text-transform:uppercase; letter-spacing:.07em;
                  color:var(--text-secondary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
                  min-width:0; padding-top:4px; }
.kpi-uni__icon { flex-shrink:0; width:38px; height:38px; border-radius:10px; display:flex;
                 align-items:center; justify-content:center; }
.kpi-uni__icon i { font-size:1.05rem; color:#fff; }
.kpi-uni__value { font-size:1.75rem; font-weight:800; line-height:1; margin-top:2px; }
.kpi-uni__sub { font-size:.69rem; color:var(--text-tertiary); margin-top:6px;
                white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.kpi-uni__foot { margin-top:auto; display:flex; align-items:center; justify-content:space-between; gap:var(--sp-2); }
.kpi-uni__st { display:inline-flex; align-items:center; gap:4px; font-size:10.5px; font-weight:700;
               padding:2px 9px; border-radius:20px; white-space:nowrap; }
.kpi-uni__st i { font-size:9px; }
.kpi-uni__delta { font-size:10.5px; font-weight:700; white-space:nowrap; }
</style>
<?php
// Semáforo: verde = óptimo, ámbar = regular (dentro del margen), rojo = crítico.
$sMap = ['good'    => ['#059669','bi-check-circle-fill','Óptimo',   'rgba(5,150,105,.10)'],
         'warning' => ['#D97706','bi-dash-circle-fill', 'Regular',  'rgba(217,119,6,.12)'],
         'bad'     => ['#DC2626','bi-x-circle-fill',    'Crítico',  'rgba(220,38,38,.10)'],
         'neutral' => ['#64748B','bi-circle',           'Sin datos','rgba(100,116,139,.10)']];
foreach ($kpiSections as $sec):
    if (empty($sec['cards'])) continue;
?>
<!-- Separador de área -->
<div style="display:flex;" class="anim-slide-up u-ai-center u-gap-sp-3 u-mb-sp-3">
    <div style="width:3px;height:16px;border-radius:2px;background:<?php echo $sec['color']; ?>;flex-shrink:0;"></div>
    <span class="u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary" style="font-size:0.68rem;">
        <i class="bi <?php echo $sec['icon']; ?>" style="color:<?php echo $sec['color']; ?>;margin-right:3px;"></i><?php echo htmlspecialchars($sec['label']); ?>
    </span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>
<div class="row g-3 mb-5 anim-slide-up">
    <?php foreach ($sec['cards'] as $k):
        $st      = $k['status'] ?? 'neutral';
        [$sCol, $sIco, $sTxt, $sBg] = $sMap[$st] ?? $sMap['neutral'];
        $vColor  = $st === 'bad' ? '#DC2626' : 'var(--text-primary)';
        $hasHref = !empty($k['href']);
        $tag     = $hasHref ? 'a' : 'div';
    ?>
    <div class="col-6 col-md-3 d-flex">
        <<?php echo $tag; ?> <?php echo $hasHref ? 'href="' . $k['href'] . '"' : ''; ?>
             class="sig-card kpi-uni<?php echo $hasHref ? ' sig-card--hover' : ''; ?>"
             style="border-left:3px solid <?php echo $sCol; ?>;"
             title="<?php echo htmlspecialchars($k['label'] . ': ' . $sTxt); ?>">
            <div class="kpi-uni__top">
                <div class="kpi-uni__label"><?php echo htmlspecialchars($k['label']); ?></div>
                <div class="kpi-uni__icon" style="background:<?php echo $k['bg']; ?>;">
                    <i class="bi <?php echo $k['icon']; ?>"></i>
                </div>
            </div>
            <div class="kpi-uni__value" style="color:<?php echo $vColor; ?>;"><?php echo $k['value']; ?></div>
            <div class="kpi-uni__sub" title="<?php echo htmlspecialchars($k['sub']); ?>"><?php echo htmlspecialchars($k['sub']); ?></div>
            <div class="kpi-uni__foot">
                <span class="kpi-uni__st" style="color:<?php echo $sCol; ?>;background:<?php echo $sBg; ?>;">
                    <i class="bi <?php echo $sIco; ?>"></i> <?php echo $sTxt; ?>
                </span>
                <?php if (!empty($k['delta'])): $d = $k['delta']; ?>
                <span class="kpi-uni__delta" style="color:<?php echo $d['color']; ?>;" title="<?php echo htmlspecialchars($d['label']); ?>">
                    <?php echo $d['arrow']; ?> <?php echo $d['pct']; ?>%
                </span>
                <?php endif; ?>
            </div>
        </<?php echo $tag; ?>>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>

<?php
// Flags de disponibilidad por rol
$hasActividades = $ve('talleres') && !empty($data['talleresPorMes']);
$hasInv         = $ve('inventario') && !empty($data['invPorCondicion']);
$hasAsist       = $ve('personal') && !empty($data['asistenciaPorMes']);
$hasEmp         = $ve('personal') && !empty($data['empPorDepto']);
$hasVisitas     = $ve('visitas') && !empty($data['visitasPorDia']);
?>

<!-- Gráficas Fila 1: métricas de actividad principal ──────────────────────── -->
<?php if ($hasActividades || $hasInv): ?>
<div class="row g-4 mb-4 anim-slide-up">
    <?php if ($hasActividades): ?>
    <div class="<?php echo $hasInv ? 'col-md-8' : 'col-12'; ?>">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-graph-up-arrow u-c-x7C3AED"></i> Actividades de Formación — últimos 6 meses</div>
                <span class="u-fs-11px u-c-text-tertiary"><?php echo ($data['kpiActividadesActivas']??0); ?> activas ahora</span>
            </div>
            <div class="sig-card__body u-p-sp-4"><div id="chartTalleresMes"></div></div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($hasInv): ?>
    <div class="<?php echo $hasActividades ? 'col-md-4' : 'col-md-6 offset-md-3'; ?>">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-clipboard-check-fill u-c-xD97706"></i> Estado Físico del Patrimonio</div>
                <span class="u-fs-11px u-c-text-tertiary"><?php echo ($data['kpiBienes']??0); ?> bienes</span>
            </div>
            <div class="sig-card__body u-p-sp-4"><div id="chartInvCondicion"></div></div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Gráficas Fila 2: personal ─────────────────────────────────────────────── -->
<?php if ($hasAsist || $hasEmp): ?>
<div class="row g-4 mb-4 anim-slide-up">
    <?php if ($hasAsist): ?>
    <div class="col-md-6">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-calendar-check-fill u-c-xF59E0B"></i> Asistencia del Personal — últimos 4 meses</div>
                <span class="u-fs-11px u-c-text-tertiary"><?php echo ($data['kpiAsistenciaMes']??0); ?> registros este mes</span>
            </div>
            <div class="sig-card__body u-p-sp-4"><div id="chartAsistencia"></div></div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($hasEmp): ?>
    <div class="col-md-6">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-bar-chart-horizontal-fill u-c-x3B82F6"></i> Empleados por Departamento</div>
                <span class="u-fs-11px u-c-text-tertiary"><?php echo ($data['kpiEmpleados']??0); ?> empleados activos</span>
            </div>
            <div class="sig-card__body u-p-sp-4"><div id="chartEmpDepto"></div></div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Gráficas Fila 3: flujo de visitas ─────────────────────────────────────── -->
<?php if ($hasVisitas): ?>
<div class="row g-4 mb-4 anim-slide-up">
    <div class="col-12">
        <div class="sig-card">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-door-open-fill u-c-x0891B2"></i> Flujo de Visitas — últimos 14 días</div>
                <span class="u-fs-11px u-c-text-tertiary"><?php echo ($data['kpiVisitasSemana']??0); ?> únicos esta semana</span>
            </div>
            <div class="sig-card__body u-p-sp-4"><div id="chartVisitas"></div></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Acciones rápidas + CTA ──────────────────────────────────────────────── -->
<div class="row g-4 mb-6 anim-slide-up">
    <div class="col-md-8">
        <div class="sig-card h-100">
            <div class="sig-card__head"><div class="sig-card__title"><i class="bi bi-lightning-charge-fill u-c-brand-500"></i> Acciones Rápidas</div></div>
            <div class="sig-card__body u-p-sp-5">
                <div class="u-gap-sp-3" style="display:grid; grid-template-columns:repeat(auto-fill,minmax(148px,1fr));">
                    <?php
                    $acciones = [];
                    if ($ve('asistencias'))      $acciones[] = ['Registrar Asistencia','bi-calendar-plus',          URL_ROOT.'/asistencias/index'];
                    if ($ve('visitas'))          $acciones[] = ['Registrar Visitante', 'bi-person-plus-fill',       URL_ROOT.'/visitantes/index'];
                    if ($ve('talleres'))         $acciones[] = ['Nueva Actividad',     'bi-calendar-event',         URL_ROOT.'/talleres/index'];
                    if ($ve('rutas'))            $acciones[] = ['Rutas Turísticas',    'bi-geo-alt-fill',           URL_ROOT.'/rutas/index'];
                    if ($ve('pasantes'))         $acciones[] = ['Pasantes',            'bi-journal-text',           URL_ROOT.'/pasantes/index'];
                    if ($ve('inventario'))       $acciones[] = ['Inventario',          'bi-box-seam-fill',          URL_ROOT.'/inventario/index'];
                    if ($ve('personal'))         $acciones[] = ['Personal',            'bi-people-fill',            URL_ROOT.'/empleados/index'];
                    if ($ve('reportes'))         $acciones[] = ['Reportes',            'bi-file-earmark-bar-graph', URL_ROOT.'/reportes/index'];
                    if ($ve('config'))           $acciones[] = ['Configuración',       'bi-gear-fill',              URL_ROOT.'/config/index'];
                    foreach ($acciones as [$lbl,$ico,$href]):
                    ?>
                    <a href="<?php echo $href; ?>" style="display:flex;flex-direction:column;align-items:center;gap:var(--sp-2);padding:var(--sp-4);background:var(--bg-muted-subtle);border-radius:10px;border:1px solid var(--border-subtle);text-decoration:none;color:var(--text-primary);font-size:12px;font-weight:600;text-align:center;transition:box-shadow .15s,border-color .15s;"
                       onmouseover="this.style.boxShadow='0 2px 8px rgba(0,0,0,.08)';this.style.borderColor='var(--brand-300)';"
                       onmouseout="this.style.boxShadow='';this.style.borderColor='var(--border-subtle)';">
                        <i class="bi <?php echo $ico; ?>" style="font-size:1.5rem;color:var(--brand-500);"></i>
                        <?php echo htmlspecialchars($lbl); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="sig-card h-100" style="background:linear-gradient(135deg,var(--brand-600) 0%,var(--brand-800) 100%);border:none;">
            <div class="sig-card__body u-p-sp-8 u-fd-column u-jc-space-between u-h-100pct" style="display:flex;">
                <div>
                    <i class="bi bi-graph-up-arrow u-mb-sp-4" style="font-size:2.5rem; color:rgba(255,255,255,.7); display:block;"></i>
                    <h3 class="u-fw-700" style="font-size:1.1rem; color:white; margin:0 0 var(--sp-2);">Indicadores Completos</h3>
                    <p class="u-fs-13px" style="color:rgba(255,255,255,.75); margin:0 0 var(--sp-6); line-height:1.6;">
                        Análisis profundo con demografía, cobertura territorial, tendencias históricas y KPIs de eficiencia operativa.
                    </p>
                </div>
                <a href="<?php echo URL_ROOT; ?>/reportes/indicadores" class="btn-sig"
                   style="background:rgba(255,255,255,.15);color:white;border:1px solid rgba(255,255,255,.3);backdrop-filter:blur(4px);justify-content:center;">
                    <i class="bi bi-arrow-right-circle"></i> Ver análisis completo
                </a>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($data['feedActividad'])): ?>
<!-- Feed de actividad reciente — solo Admin ─────────────────────────────── -->
<?php
$tablaNames = [
    'talleres'             => 'actividad formativa',
    'participantes_taller' => 'inscripción en actividad',
    'rutas'                => 'ruta turística',
    'participantes_ruta'   => 'participante en ruta',
    'empleados'            => 'empleado',
    'personas'             => 'persona registrada',
    'inventario'           => 'bien de inventario',
    'pasantes'             => 'pasante',
    'visitas'              => 'visita institucional',
    'visitantes'           => 'visitante',
    'asistencias'          => 'registro de asistencia',
    'taller_evidencias'    => 'evidencia de actividad',
    'taller_informes'      => 'informe de actividad',
    'rutas'                => 'ruta turística',
    // Tabla eliminada en la migración 060; la etiqueta se conserva para que
    // cualquier registro histórico de bitácora siga leyéndose en lenguaje natural.
    'instituciones_externas'=> 'institución externa',
    'usuarios'             => 'usuario del sistema',
    'departamentos'        => 'departamento',
    'ubicaciones_formacion'=> 'sede de formación',
];
$opConfig = [
    'INSERT' => ['ico'=>'bi-plus-circle-fill',  'color'=>'#059669', 'verb'=>'registró'],
    'UPDATE' => ['ico'=>'bi-pencil-fill',        'color'=>'#D97706', 'verb'=>'actualizó'],
    'DELETE' => ['ico'=>'bi-trash3-fill',        'color'=>'#DC2626', 'verb'=>'eliminó'],
];
?>
<div class="sig-card mb-6 anim-slide-up">
    <div class="sig-card__head">
        <div class="sig-card__title">
            <i class="bi bi-activity u-c-brand-500"></i> Actividad Reciente del Sistema
        </div>
        <span class="u-fs-12px u-c-text-tertiary">Últimos <?php echo count($data['feedActividad']); ?> registros</span>
    </div>
    <div class="sig-card__body u-p-0">
        <?php foreach ($data['feedActividad'] as $i => $f):
            $tablaNombre = $tablaNames[$f->tabla_afectada] ?? str_replace('_', ' ', $f->tabla_afectada);
            $op = $opConfig[$f->operacion] ?? ['ico'=>'bi-dot','color'=>'var(--text-tertiary)','verb'=>'modificó'];
            $diff = time() - strtotime($f->fecha ?? 'now');
            if      ($diff < 60)    $timeAgo = 'hace ' . $diff . 's';
            elseif  ($diff < 3600)  $timeAgo = 'hace ' . floor($diff/60) . ' min';
            elseif  ($diff < 86400) $timeAgo = 'hace ' . floor($diff/3600) . ' h';
            else                    $timeAgo = 'hace ' . floor($diff/86400) . ' d';
        ?>
        <div style="display:flex;align-items:center;gap:var(--sp-3);padding:var(--sp-3) var(--sp-5);<?php echo $i>0?'border-top:1px solid var(--border-subtle);':''; ?>">
            <div style="width:30px;height:30px;border-radius:50%;background:<?php echo $op['color'];?>1a;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="bi <?php echo $op['ico']; ?>" style="font-size:0.75rem;color:<?php echo $op['color']; ?>;"></i>
            </div>
            <div class="u-flex-1 u-minw-0 u-fs-13px u-c-text-primary">
                <strong><?php echo htmlspecialchars($f->username ?? 'Sistema'); ?></strong>
                <span class="u-c-text-secondary"> <?php echo $op['verb']; ?> </span>
                <em class="u-c-text-secondary" style="font-style:normal;"><?php echo htmlspecialchars($tablaNombre); ?></em>
                <?php if ($f->record_id): ?>
                    <span class="u-c-text-tertiary u-fs-11px"> #<?php echo $f->record_id; ?></span>
                <?php endif; ?>
            </div>
            <span class="u-fs-11px u-c-text-tertiary u-ws-nowrap u-fsh-0"><?php echo $timeAgo; ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php
// ── Preparar datos para JS ────────────────────────────────────────────────
$lblTall=[]; $valTall=[];
foreach ($data['talleresPorMes']??[] as $t){ $lblTall[]=fmtMesDash($t->mes??''); $valTall[]=(int)($t->total??0); }

$lblAsist=[]; $valAsist=[];
foreach ($data['asistenciaPorMes']??[] as $a){ $lblAsist[]=fmtMesDash($a->mes??''); $valAsist[]=(int)($a->total??0); }

$lblEmp=[]; $valEmp=[];
foreach ($data['empPorDepto']??[] as $e){ $lblEmp[]=$e->departamento??'N/A'; $valEmp[]=(int)($e->total??0); }

$lblVis=[]; $valVis=[];
foreach ($data['visitasPorDia']??[] as $v){
    $p=explode('-',$v->dia??''); $lblVis[]=isset($p[2],$p[1])?$p[2].'/'.$p[1]:'N/A'; $valVis[]=(int)($v->total??0);
}

$lblInv=[]; $valInvPct=[]; $totInv=0;
foreach ($data['invPorCondicion']??[] as $c) $totInv+=(int)($c->total??0);
foreach ($data['invPorCondicion']??[] as $c){
    $lblInv[]=$c->condicion??'N/A';
    $valInvPct[]=$totInv>0?round(((int)($c->total??0)/$totInv)*100):0;
}
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    var tp  = getComputedStyle(document.body).getPropertyValue('--text-primary').trim();
    var ts  = getComputedStyle(document.body).getPropertyValue('--text-secondary').trim();
    var bs  = getComputedStyle(document.body).getPropertyValue('--border-subtle').trim();
    var theme  = { mode: isDark ? 'dark' : 'light' };
    var grid   = { borderColor: bs, strokeDashArray: 4 };
    var noData = { text: 'Sin datos', style: { color: ts, fontSize: '12px' } };
    var axLbl  = { style: { colors: tp, fontSize: '11px' } };
    var palette= ['#3B82F6','#10B981','#F59E0B','#8B5CF6','#EC4899','#06B6D4','#F97316','#64748B'];

<?php if ($ve('talleres') && !empty($lblTall)): ?>
    // Área — tipo 'monotoneCubic' cuando hay pocos puntos para evitar spikes
    new ApexCharts(document.querySelector('#chartTalleresMes'), {
        chart: { type:'area', height:240, background:'transparent', toolbar:{show:false} },
        series:[{ name:'Actividades', data:<?php echo json_encode($valTall); ?> }],
        xaxis:{ categories:<?php echo json_encode($lblTall); ?>, labels:axLbl, axisBorder:{show:false}, tickPlacement:'on' },
        yaxis:{ labels:{style:{colors:tp}, formatter:function(v){return Math.round(v);}}, min:0, forceNiceScale:true },
        colors:['#7C3AED'],
        stroke:{ curve:<?php echo count($valTall) <= 2 ? "'straight'" : "'smooth'"; ?>, width:3 },
        fill:{type:'gradient',gradient:{shadeIntensity:1,opacityFrom:.30,opacityTo:.02,stops:[0,100]}},
        markers:{size:<?php echo count($valTall) <= 3 ? 6 : 4; ?>,colors:['#7C3AED'],strokeWidth:2,strokeColors:isDark?'#1e1e2d':'#fff'},
        grid, theme, noData
    }).render();
<?php endif; ?>

<?php if ($ve('inventario') && !empty($lblInv)): ?>
    new ApexCharts(document.querySelector('#chartInvCondicion'), {
        chart:{ type:'radialBar', height:240, background:'transparent' },
        series:<?php echo json_encode($valInvPct); ?>,
        labels:<?php echo json_encode($lblInv); ?>,
        colors:['#10B981','#3B82F6','#F59E0B','#EF4444','#64748B'],
        plotOptions:{ radialBar:{
            offsetY: -10,
            dataLabels:{
                name:{fontSize:'10px',color:tp},
                value:{fontSize:'15px',fontWeight:'800',color:tp,formatter:function(v){return v+'%';}},
                total:{show:true,label:'BIENES',color:ts,fontSize:'10px',fontWeight:'700'}
            },
            hollow:{size:'30%'}, track:{background:bs}
        }},
        legend:{show:true,position:'bottom',labels:{colors:tp},fontSize:'11px',itemMargin:{horizontal:6}},
        theme, noData
    }).render();
<?php endif; ?>

<?php if ($ve('personal') && !empty($lblAsist)): ?>
    new ApexCharts(document.querySelector('#chartAsistencia'), {
        chart:{ type:'bar', height:220, background:'transparent', toolbar:{show:false} },
        series:[{ name:'Registros', data:<?php echo json_encode($valAsist); ?> }],
        xaxis:{ categories:<?php echo json_encode($lblAsist); ?>, labels:axLbl, axisBorder:{show:false} },
        yaxis:{ labels:{style:{colors:tp}, formatter:function(v){return Math.round(v);}}, min:0, forceNiceScale:true },
        plotOptions:{ bar:{borderRadius:6, columnWidth:<?php echo count($valAsist) <= 2 ? "'35%'" : "'50%'"; ?>} },
        colors:['#F59E0B'],
        dataLabels:{enabled:true,style:{fontWeight:'700',fontSize:'11px'}},
        grid, theme, noData
    }).render();
<?php endif; ?>

<?php if ($ve('personal') && !empty($lblEmp)): ?>
    <?php $maxEmp = max(array_merge($valEmp,[1])); ?>
    new ApexCharts(document.querySelector('#chartEmpDepto'), {
        chart:{ type:'bar', height:220, background:'transparent', toolbar:{show:false} },
        series:[{ name:'Empleados', data:<?php echo json_encode($valEmp); ?> }],
        xaxis:{
            categories:<?php echo json_encode($lblEmp); ?>,
            labels:{style:{colors:tp,fontSize:'11px'}},
            min: 0,
            tickAmount: <?php echo $maxEmp; ?>,
            labels:{ style:{colors:tp,fontSize:'11px'}, formatter:function(v){return Number.isInteger(+v)?+v:'';} }
        },
        yaxis:{ labels:{style:{colors:tp}} },
        plotOptions:{ bar:{horizontal:true,borderRadius:5,barHeight:'50%',distributed:true} },
        colors:palette,
        dataLabels:{enabled:true,style:{fontWeight:'700',fontSize:'11px'}},
        legend:{show:false},
        grid, theme, noData
    }).render();
<?php endif; ?>

<?php if ($ve('visitas') && !empty($lblVis)): ?>
    new ApexCharts(document.querySelector('#chartVisitas'), {
        chart:{ type:'bar', height:160, background:'transparent', toolbar:{show:false} },
        series:[{ name:'Visitas', data:<?php echo json_encode($valVis); ?> }],
        xaxis:{ categories:<?php echo json_encode($lblVis); ?>, labels:{style:{colors:tp,fontSize:'10px'}}, axisBorder:{show:false} },
        yaxis:{ labels:{style:{colors:tp}, formatter:function(v){return Math.round(v);}}, min:0, forceNiceScale:true },
        plotOptions:{ bar:{borderRadius:4,columnWidth:'55%'} },
        colors:['#0891B2'],
        dataLabels:{enabled:false},
        grid, theme, noData
    }).render();
<?php endif; ?>

});
</script>

<style>
.sig-card--hover { transition: box-shadow .15s; }
.sig-card--hover:hover { box-shadow: 0 4px 16px rgba(0,0,0,.08); }
</style>

<?php require_once '../app/views/inc/footer.php'; ?>
