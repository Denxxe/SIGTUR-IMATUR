<?php require_once '../app/views/inc/header.php'; ?>
<?php require_once '../app/views/inc/indicadores_helpers.php'; ?>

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

// Escala de estados (de mejor a peor). Verde: «optimo» = sin ningún fallo o meta
// superada; «aceptable» = dentro del margen. Ámbar: «atencion» / «regular». Rojo:
// «critico» / «urgente» / «bajo». Varias palabras por color para que cada
// indicador diga lo que de verdad pasa (un contrato vencido es urgente; una
// ocupación pobre es baja). Ver $sMap más abajo.
//
// Escala por porcentaje alto-es-mejor: >= $opt Óptimo, >= $ok Aceptable,
// >= $warn ámbar ($wTxt), si no rojo ($bTxt).
$stPct = function ($v, float $opt, float $ok, float $warn, string $wTxt = 'atencion', string $bTxt = 'critico'): string {
    return $v >= $opt ? 'optimo' : ($v >= $ok ? 'aceptable' : ($v >= $warn ? $wTxt : $bTxt));
};
// Escala por cantidad bajo-es-mejor: 0 Óptimo, <= $ok Aceptable, <= $warn ámbar, si no rojo.
$stCnt = function ($v, int $ok, int $warn, string $wTxt = 'atencion', string $bTxt = 'critico'): string {
    $v = (float)$v;
    return $v <= 0 ? 'optimo' : ($v <= $ok ? 'aceptable' : ($v <= $warn ? $wTxt : $bTxt));
};

// Indicadores de volumen (visitas, formados…): con movimiento = Óptimo, en cero = Atención.
$stVol = fn($v): string => ((int)$v) > 0 ? 'optimo' : 'atencion';

// Rangos visibles en cada tarjeta (pre-defensa 2026-12-09): [crítico, atención, óptimo].
// null en una posición = esa franja no existe para el indicador.
$rg = fn(?string $crit, ?string $aten, ?string $opt): array => array_filter(
    ['peligro' => $crit, 'precaucion' => $aten, 'deseable' => $opt], fn($x) => $x !== null);
$rgVol = $rg(null, '0', '1 o más');
// «12,5% del personal» — el porcentaje que acompaña a una cifra suelta.
$pctDe = function ($v, $tot, string $de): ?string {
    $p = Indicador::pct((float)$v, (float)$tot);
    return $p === null ? null : Indicador::num($p) . '% ' . $de;
};
$nEmp = (int)($data['kpiEmpleados'] ?? 0);
$nBien = (int)($data['kpiBienes'] ?? 0);

// ── KPI cards agrupadas por área/módulo ──────────────────────────────────
$kpiSections = [];

// ── ÁREA: Recursos Humanos ───────────────────────────────────────────────
if ($ve('personal')) {
    $alContr = ($data['kpiContratosVencen'] ?? 0) > 0;
    $alDesp  = ($data['kpiAmonDespido'] ?? 0) > 0;
    $alPend  = ($data['kpiPermisosPendientes'] ?? 0) > 0;
    $pctImp  = (int)($data['kpiImpuntualPct'] ?? 0);
    $colImp  = $pctImp >= 25 ? '#DC2626' : ($pctImp >= 10 ? '#D97706' : '#059669');
    // Impuntualidad: 0% Óptimo, < 10% Aceptable, < 25% Regular, si no Crítico.
    $stImp   = $pctImp <= 0 ? 'optimo' : ($pctImp < 10 ? 'aceptable' : ($pctImp < 25 ? 'regular' : 'critico'));
    $cobAs   = $data['kpiCoberturaAsist'] ?? null;
    $diasCer = (int)($data['kpiDiasHabilesMes'] ?? 0);
    // Cobertura de asistencia: >= 95% Óptimo, >= 85% Aceptable, >= 70% Atención, si no Baja.
    $stAsist = $cobAs === null ? 'neutral' : $stPct($cobAs, 95, 85, 70, 'atencion', 'bajo');
    $subAsist = $cobAs === null ? 'registros este mes'
              : $cobAs . '% de lo esperado: ' . (int)($data['kpiAsistRegistradas'] ?? 0) . ' de '
                . (int)($data['kpiAsistEsperadas'] ?? 0) . ' en ' . $diasCer . ' día(s) hábil(es) cerrado(s)';
    $pendP   = (int)($data['kpiPermisosPendientes'] ?? 0);
    $atrP    = (int)($data['kpiPermisosAtrasados'] ?? 0);
    // Permisos: lo que se evalúa es lo pendiente de aprobar. 0 Óptimo, 1-2 Aceptable,
    // 3+ Atención; si alguno ya llegó a su fecha sin respuesta, Atención aunque sea uno.
    $stPerm  = $atrP > 0 ? 'atencion' : $stCnt($pendP, 2, PHP_INT_MAX);
    $subPerm = $pendP . ' pendiente(s) de aprobar' . ($atrP > 0 ? ' · ' . $atrP . ' con fecha cumplida' : '');
    // Contratos: 0 Óptimo, 1-3 Aceptable, 4+ Regular. Uno ya vencido con el
    // empleado activo es Urgente (falta renovar la fecha o procesar el egreso).
    $cVen    = (int)($data['kpiContratosVencidos'] ?? 0);
    $stContr = $cVen > 0 ? 'urgente' : $stCnt($data['kpiContratosVencen'] ?? 0, 3, PHP_INT_MAX, 'regular');
    $subContr = 'en los próximos ' . (int)($data['diasPreavisoContrato'] ?? 30) . ' días'
              . ($cVen > 0 ? ' · ' . $cVen . ' ya vencido(s)' : '');
    // Ausencias: día-persona sin marcaje ni justificación en los días hábiles cerrados.
    $sinMarc = $data['kpiSinMarcaje'] ?? null;
    $espAs   = (int)($data['kpiAsistEsperadas'] ?? 0);
    $pctAus  = ($sinMarc !== null && $espAs > 0) ? $sinMarc * 100 / $espAs : 0;
    // 0 Óptimo, <= 3% de lo esperado Aceptable, <= 10% Atención, si no Crítico.
    $stAus   = $sinMarc === null ? 'neutral'
             : ($sinMarc === 0 ? 'optimo' : ($pctAus <= 3 ? 'aceptable' : ($pctAus <= 10 ? 'atencion' : 'critico')));
    $subAus  = 'sin marcar ni justificar · ' . (int)($data['kpiAusenciasMes'] ?? 0) . ' falta(s) registrada(s)';
    $kpiSections[] = ['label'=>'Recursos Humanos','color'=>'#3B82F6','icon'=>'bi-people','cards'=>[
        ['label'=>'Empleados Activos',    'value'=>number_format($data['kpiEmpleados']??0),        'sub'=>'en nómina institucional',            'icon'=>'bi-people-fill',               'bg'=>'#3B82F6','href'=>URL_ROOT.'/empleados/index',
            'status'=>($data['kpiEmpleados']??0)>0?'optimo':'critico', 'rangos'=>$rg('0', null, '1 o más')],
        ['label'=>'Asistencias '.$mesCorto,'value'=>number_format($data['kpiAsistenciaMes']??0),   'sub'=>$subAsist,                            'icon'=>'bi-calendar-check-fill',       'bg'=>'#059669','href'=>URL_ROOT.'/asistencias/index',
            'status'=>$stAsist, 'delta'=>$data['deltaAsistenciaMes']??null,
            'pct'=>$cobAs === null ? null : Indicador::num((float)$cobAs) . '% de lo esperado',
            'rangos'=>$rg('< 70%', '70–84%', '≥ 85%'), 'reco'=>'asistencia'],
        ['label'=>'Contratos por Vencer', 'value'=>number_format($data['kpiContratosVencen']??0),  'sub'=>$subContr,                  'icon'=>'bi-person-badge-fill',         'bg'=>$alContr?'#DC2626':'#64748B','alert'=>$alContr,
            'status'=>$stContr, 'pct'=>$pctDe($data['kpiContratosVencen'] ?? 0, $nEmp, 'del personal'),
            'rangos'=>$rg('1+ vencido', '4 o más', '0–3'), 'reco'=>'contratos'],
        ['label'=>'Permisos/Reposos Hoy', 'value'=>number_format($data['kpiPermisosVigentes']??0), 'sub'=>$subPerm,'icon'=>'bi-calendar2-week-fill','bg'=>$alPend?'#0EA5E9':'#0891B2','href'=>URL_ROOT.'/permisos/index',
            'status'=>$stPerm, 'pct'=>$pctDe($data['kpiPermisosVigentes'] ?? 0, $nEmp, 'del personal'),
            'rangos'=>$rg(null, '3+ pendientes o con fecha cumplida', '0–2 pendientes'), 'reco'=>'permisos'],
        // Causa de despido: 0 Óptimo, 1 Atención, 2+ Urgente.
        ['label'=>'Amonestaciones',       'value'=>number_format($data['kpiAmonDespido']??0),      'sub'=>'en causa de despido ('.Amonestacion::limiteDespido().'+)',           'icon'=>'bi-flag-fill',                 'bg'=>$alDesp?'#DC2626':'#64748B','href'=>URL_ROOT.'/amonestaciones/index','alert'=>$alDesp,
            'status'=>$stCnt($data['kpiAmonDespido']??0, 0, 1, 'atencion', 'urgente'),
            'pct'=>$pctDe($data['kpiAmonDespido'] ?? 0, $nEmp, 'del personal'),
            'rangos'=>$rg('2 o más', '1', '0'), 'reco'=>'amonestaciones'],
        ['label'=>'Impuntualidad '.$mesCorto,'value'=>$pctImp.'%',                                 'sub'=>($data['kpiImpuntualMes']??0).' marcaje(s) tarde','icon'=>'bi-alarm-fill',       'bg'=>$colImp,'href'=>URL_ROOT.'/reportes/asistencia',
            'status'=>$stImp, 'rangos'=>$rg('≥ 25%', '10–24%', '< 10%'), 'reco'=>'impuntualidad'],
        ['label'=>'Ausencias '.$mesCorto,    'value'=>$sinMarc === null ? '—' : number_format($sinMarc), 'sub'=>$subAus,'icon'=>'bi-person-x-fill', 'bg'=>($sinMarc ?? 0)>0?'#DC2626':'#64748B','href'=>URL_ROOT.'/asistencias/index',
            'status'=>$stAus, 'pct'=>$sinMarc === null || $espAs <= 0 ? null : Indicador::num(round($pctAus, 1)) . '% de lo esperado',
            'rangos'=>$rg('> 10%', '3–10%', '≤ 3%'), 'reco'=>'ausencias'],
    ]];
}

// ── ÁREA: Recepción ──────────────────────────────────────────────────────
if ($ve('visitas')) {
    $recCards = [
        ['label'=>'Visitas Hoy',       'value'=>number_format($data['kpiVisitasHoy']??0),       'sub'=>'registradas en la jornada',     'icon'=>'bi-door-open-fill', 'bg'=>'#0891B2','href'=>URL_ROOT.'/visitantes/index',
            'status'=>$stVol($data['kpiVisitasHoy']??0), 'delta'=>$data['deltaVisitasHoy']??null, 'rangos'=>$rgVol],
        ['label'=>'Visitantes Semana','value'=>number_format($data['kpiVisitasSemana']??0),'sub'=>'únicos en la semana actual','icon'=>'bi-people-fill',     'bg'=>'#7C3AED',
            'status'=>$stVol($data['kpiVisitasSemana']??0), 'delta'=>$data['deltaVisitasSemana']??null, 'rangos'=>$rgVol],
        ['label'=>'Visitantes Mes',   'value'=>number_format($data['kpiVisitantesMes']??0), 'sub'=>'únicos en el mes actual',   'icon'=>'bi-calendar-month', 'bg'=>'#059669',
            'status'=>$stVol($data['kpiVisitantesMes']??0), 'rangos'=>$rgVol],
        ['label'=>'Pasantes (Visitas)','value'=>number_format($data['kpiVisitantesPasantes']??0),'sub'=>'motivo «Pasantías» — mes actual','icon'=>'bi-person-video3','bg'=>'#DB2777','href'=>URL_ROOT.'/visitantes/index',
            'status'=>$stVol($data['kpiVisitantesPasantes']??0), 'rangos'=>$rgVol,
            'pct'=>$pctDe($data['kpiVisitantesPasantes'] ?? 0, $data['kpiVisitantesMes'] ?? 0, 'de los visitantes del mes')],
    ];
    $kpiSections[] = ['label'=>'Recepción','color'=>'#0891B2','icon'=>'bi-door-open','cards'=>$recCards];
}

// ── ÁREA: Formación y Turismo ────────────────────────────────────────────
if ($ve('talleres') || $ve('rutas') || $ve('pasantes')) {
    // Ocupación con los rangos del CMI (Mapa Estratégico, editables en /config).
    $evOcupD = Cmi::evaluar('ocupacion', ($data['ocupCupos'] ?? 0) > 0 ? (float)($data['tasaOcupacion'] ?? 0) : null);
    $stOcup  = ['deseable' => 'optimo', 'precaucion' => 'regular', 'peligro' => 'bajo', 'sin_datos' => 'neutral'][$evOcupD['estado']];
    $colOcup = Indicador::estilo($evOcupD['estado'])[0];
    $tFin    = $data['tasaFinaliz'] ?? null;
    $colFin  = $tFin === null ? '#64748B' : ($tFin >= 80 ? '#059669' : ($tFin >= 45 ? '#D97706' : '#DC2626'));
    // Cada tarjeta aparece solo si el rol tiene el módulo que la alimenta.
    $ftCards = array_values(array_filter([
        $ve('talleres') ? ['label'=>'Actividades Activas',   'value'=>number_format($data['kpiActividadesActivas']??0),'sub'=>'en curso o programadas',         'icon'=>'bi-mortarboard-fill',    'bg'=>'#7C3AED','href'=>URL_ROOT.'/talleres/index',
            'status'=>($data['kpiActividadesActivas']??0)>0?'optimo':'atencion', 'rangos'=>$rgVol] : null,
        $ve('talleres') ? ['label'=>'Formados '.$anio,       'value'=>number_format($data['kpiFormadosAnio']??0),      'sub'=>'participantes inscritos en el año','icon'=>'bi-person-check-fill',  'bg'=>'#059669',
            'status'=>$stVol($data['kpiFormadosAnio']??0), 'delta'=>$data['deltaFormados']??null, 'rangos'=>$rgVol] : null,
        $ve('rutas') ? ['label'=>'Rutas Operativas',      'value'=>number_format($data['kpiRutas']??0),             'sub'=>'en estado Activa',               'icon'=>'bi-geo-alt-fill',        'bg'=>'#D97706','href'=>URL_ROOT.'/rutas/index',
            'status'=>($data['kpiRutas']??0)>0?'optimo':'atencion', 'rangos'=>$rgVol] : null,
        $ve('pasantes') ? ['label'=>'Pasantes en Curso',     'value'=>number_format($data['kpiPasantes']??0),          'sub'=>'realizando pasantías',           'icon'=>'bi-journal-text',        'bg'=>'#0EA5E9','href'=>URL_ROOT.'/pasantes/index',
            'status'=>$stVol($data['kpiPasantes']??0), 'rangos'=>$rgVol] : null,
        $ve('talleres') ? ['label'=>'Ocupación Actividades', 'value'=>($data['tasaOcupacion']??0).'%',                 'sub'=>($data['ocupInscritos']??0).' ins / '.($data['ocupCupos']??0).' cupos','icon'=>'bi-bar-chart-fill','bg'=>$colOcup,
            'status'=>$stOcup, 'rangos'=>$evOcupD['franjas'], 'reco'=>'ocupacion'] : null,
        $ve('talleres') ? ['label'=>'Tasa Finalización',     'value'=>$tFin === null ? '—' : $tFin.'%',
            'sub'=>(int)($data['finalizadasAnio']??0).' de '.(int)($data['debianAnio']??0).' que ya debían concluir', 'icon'=>'bi-check-circle-fill',   'bg'=>$colFin,
            'status'=>$tFin === null ? 'neutral' : $stPct($tFin, 100, 80, 45),
            'rangos'=>$rg('< 45%', '45–79%', '≥ 80%'), 'reco'=>'finalizacion'] : null,
    ]));
    $kpiSections[] = ['label'=>'Formación y Turismo','color'=>'#7C3AED','icon'=>'bi-mortarboard','cards'=>$ftCards];
}

// ── ÁREA: Inventario y Patrimonio ────────────────────────────────────────
if ($ve('inventario')) {
    // «Tasa de deterioro de activos tangibles» del CMI: mismos rangos (editables en /config).
    $evDet  = Cmi::evaluar('deterioro', $nBien > 0 ? (float)($data['tasaDeprec'] ?? 0) : null);
    $stDet  = ($data['tasaDeprec'] ?? 0) <= 0 ? 'optimo'
            : ['deseable' => 'aceptable', 'precaucion' => 'atencion', 'peligro' => 'critico', 'sin_datos' => 'neutral'][$evDet['estado']];
    $colDep = Indicador::estilo($evDet['estado'])[0];
    $alInv  = ($data['kpiBienesAlerta']??0) > 0;
    $kpiSections[] = ['label'=>'Bienes y Patrimonio','color'=>'#64748B','icon'=>'bi-box-seam','cards'=>[
        ['label'=>'Bienes Activos',    'value'=>number_format($data['kpiBienes']??0),          'sub'=>'activos registrados',             'icon'=>'bi-box-seam-fill',             'bg'=>'#64748B','href'=>URL_ROOT.'/inventario/index',
            'status'=>($data['kpiBienes']??0)>0?'optimo':'atencion', 'rangos'=>$rgVol],
        ['label'=>'Bienes en Alerta',  'value'=>number_format($data['kpiBienesAlerta']??0),    'sub'=>'dañados o en reparación',         'icon'=>'bi-exclamation-triangle-fill', 'bg'=>'#DC2626','alert'=>$alInv,
            'status'=>$stDet, 'pct'=>$pctDe($data['kpiBienesAlerta'] ?? 0, $nBien, 'de los bienes'),
            'rangos'=>$evDet['franjas'], 'reco'=>'bienes_alerta'],
        ['label'=>'Bajas '.$anio,      'value'=>number_format($data['kpiBajasAnio']??0),       'sub'=>'bienes dados de baja este año',   'icon'=>'bi-trash3-fill',               'bg'=>'#94A3B8',
            'status'=>$stCnt($data['kpiBajasAnio']??0, 5, 10, 'regular'),
            'pct'=>$pctDe($data['kpiBajasAnio'] ?? 0, $nBien + (int)($data['kpiBajasAnio'] ?? 0), 'del patrimonio'),
            'rangos'=>$rg('> 10', '6–10', '0–5'), 'reco'=>'bajas'],
        ['label'=>'Depreciación',      'value'=>($data['tasaDeprec']??0).'%',                  'sub'=>'del patrimonio deteriorado',      'icon'=>'bi-graph-down',                'bg'=>$colDep,
            'status'=>$stDet, 'rangos'=>$evDet['franjas'], 'reco'=>'deterioro'],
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
.kpi-uni { flex:1; display:flex; flex-direction:column; min-height:168px; padding:var(--sp-4);
           text-decoration:none; color:inherit; }
.kpi-uni__link { color:inherit; text-decoration:none; }
.kpi-uni__link:hover { color:var(--brand-600); }
.kpi-uni__link i { font-size:.6rem; opacity:.6; }
.kpi-uni__pct { font-size:.78rem; font-weight:700; color:var(--text-secondary); margin-left:4px; }
.kpi-uni .ind-rangos { margin-top:6px; }
.kpi-uni__reco { border:0; background:transparent; padding:0; font-size:10.5px; font-weight:700; cursor:pointer; white-space:nowrap; }
.kpi-uni__reco:hover { text-decoration:underline; }
.kpi-uni__recos { margin:8px 0 0; padding:7px 9px 7px 22px; font-size:11px; line-height:1.45; color:var(--text-secondary);
                  border-left:3px solid currentColor; border-radius:0 6px 6px 0; background:var(--bg-muted); }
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
// Semáforo: verde = Óptimo (sin fallos o meta superada) / Aceptable (dentro del
// margen); ámbar = Atención / Regular; rojo = Crítico / Urgente / Bajo.
$sMap = ['optimo'    => ['#059669','bi-check-circle-fill',        'Óptimo',   'rgba(5,150,105,.10)'],
         'aceptable' => ['#0D9488','bi-check-circle',             'Aceptable','rgba(13,148,136,.10)'],
         'atencion'  => ['#D97706','bi-exclamation-circle-fill',  'Atención', 'rgba(217,119,6,.12)'],
         'regular'   => ['#D97706','bi-dash-circle-fill',         'Regular',  'rgba(217,119,6,.12)'],
         'critico'   => ['#DC2626','bi-x-circle-fill',            'Crítico',  'rgba(220,38,38,.10)'],
         'urgente'   => ['#DC2626','bi-exclamation-octagon-fill', 'Urgente',  'rgba(220,38,38,.10)'],
         'bajo'      => ['#DC2626','bi-arrow-down-circle-fill',   'Bajo',     'rgba(220,38,38,.10)'],
         'neutral'   => ['#64748B','bi-circle',                   'Sin datos','rgba(100,116,139,.10)']];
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
        $vColor  = in_array($st, ['critico', 'urgente', 'bajo'], true) ? '#DC2626' : 'var(--text-primary)';
        $hasHref = !empty($k['href']);
        // Franja vigente para resaltar en los rangos.
        $fr = in_array($st, ['critico', 'urgente', 'bajo'], true) ? 'peligro'
            : (in_array($st, ['atencion', 'regular'], true) ? 'precaucion' : (in_array($st, ['optimo', 'aceptable'], true) ? 'deseable' : null));
        $recos = ($fr === 'peligro' || $fr === 'precaucion') && !empty($k['reco']) ? Indicador::recomendaciones($k['reco']) : [];
        $idReco = $recos ? sigtur_uid('kreco') : '';
    ?>
    <div class="col-6 col-md-3 d-flex">
        <div class="sig-card kpi-uni<?php echo $hasHref ? ' sig-card--hover' : ''; ?>"
             style="border-left:3px solid <?php echo $sCol; ?>;"
             title="<?php echo htmlspecialchars($k['label'] . ': ' . $sTxt); ?>">
            <div class="kpi-uni__top">
                <div class="kpi-uni__label"><?php if ($hasHref): ?><a class="kpi-uni__link" href="<?php echo $k['href']; ?>"><?php echo htmlspecialchars($k['label']); ?> <i class="bi bi-box-arrow-up-right"></i></a><?php else: echo htmlspecialchars($k['label']); endif; ?></div>
                <div class="kpi-uni__icon" style="background:<?php echo $k['bg']; ?>;">
                    <i class="bi <?php echo $k['icon']; ?>"></i>
                </div>
            </div>
            <div class="kpi-uni__value" style="color:<?php echo $vColor; ?>;"><?php echo $k['value']; ?><?php if (!empty($k['pct'])): ?><span class="kpi-uni__pct"><?php echo htmlspecialchars($k['pct']); ?></span><?php endif; ?></div>
            <div class="kpi-uni__sub" title="<?php echo htmlspecialchars($k['sub']); ?>"><?php echo htmlspecialchars($k['sub']); ?></div>
            <?php echo sigtur_rangos_html($k['rangos'] ?? null, $fr, ['peligro' => 'Crítico', 'precaucion' => 'Atención', 'deseable' => 'Óptimo']); ?>
            <div class="kpi-uni__foot">
                <span class="kpi-uni__st" style="color:<?php echo $sCol; ?>;background:<?php echo $sBg; ?>;">
                    <i class="bi <?php echo $sIco; ?>"></i> <?php echo $sTxt; ?>
                </span>
                <?php if (!empty($k['delta'])): $d = $k['delta']; ?>
                <span class="kpi-uni__delta" style="color:<?php echo $d['color']; ?>;" title="<?php echo htmlspecialchars($d['label']); ?>">
                    <?php echo $d['arrow']; ?> <?php echo $d['pct']; ?>%
                </span>
                <?php endif; ?>
                <?php if ($recos): ?>
                <button type="button" class="kpi-uni__reco" style="color:<?php echo $sCol; ?>;" data-bs-toggle="collapse"
                        data-bs-target="#<?php echo $idReco; ?>" aria-expanded="false" aria-controls="<?php echo $idReco; ?>">
                    <i class="bi bi-lightbulb-fill"></i> Qué hacer
                </button>
                <?php endif; ?>
            </div>
            <?php if ($recos): ?>
            <div class="collapse" id="<?php echo $idReco; ?>">
                <ul class="kpi-uni__recos" style="color:<?php echo $sCol; ?>;"><?php foreach ($recos as $r): ?><li><span style="color:var(--text-secondary);"><?php echo htmlspecialchars($r); ?></span></li><?php endforeach; ?></ul>
            </div>
            <?php endif; ?>
        </div>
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
    <div class="col-12">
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
    <div class="col-12">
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
                    if ($ve('inventario'))       $acciones[] = ['Bienes',              'bi-box-seam-fill',          URL_ROOT.'/inventario/index'];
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
    'inventario'           => 'bien',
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
    // Datos que alimentan cada gráfica: tabla acoplada y descarga (sigtur-graficas.js).
    var GRAF_META = <?php
        $R = URL_ROOT . '/reportes/';
        $par = fn($l, $v) => array_map(null, $l, $v);
        $invAbs = array_map(fn($c) => [(string)($c->condicion ?? 'N/A'), (int)($c->total ?? 0)], (array)($data['invPorCondicion'] ?? []));
        echo json_encode([
            '#chartTalleresMes'  => ['titulo' => 'Actividades de formación de los últimos 6 meses', 'columnas' => ['Mes', 'Actividades'],
                                     'filas' => $par($lblTall, $valTall), 'detalle' => ['url' => $R . 'talleres', 'texto' => 'Ver el reporte de actividades'], 'clave' => 'tall_mes'],
            '#chartInvCondicion' => ['titulo' => 'Estado físico del patrimonio', 'columnas' => ['Condición', 'Bienes'],
                                     'filas' => $invAbs, 'porcentaje' => true, 'detalle' => ['url' => $R . 'inventario', 'texto' => 'Ver los bienes'], 'clave' => 'inv_cond'],
            '#chartAsistencia'   => ['titulo' => 'Asistencia del personal de los últimos 4 meses', 'columnas' => ['Mes', 'Registros'],
                                     'filas' => $par($lblAsist, $valAsist), 'detalle' => ['url' => $R . 'asistencia', 'texto' => 'Ver el reporte de asistencia'], 'clave' => 'asist_mes'],
            '#chartEmpDepto'     => ['titulo' => 'Empleados activos por departamento', 'columnas' => ['Departamento', 'Empleados'],
                                     'filas' => $par($lblEmp, $valEmp), 'porcentaje' => true, 'detalle' => ['url' => $R . 'directorio', 'texto' => 'Ver el directorio del personal'], 'clave' => 'emp_depto',
                                     'nota' => 'La gráfica muestra los 8 departamentos con más personal; la lista incluye todos.'],
            '#chartVisitas'      => ['titulo' => 'Flujo de visitas de los últimos 14 días', 'columnas' => ['Día', 'Visitas'],
                                     'filas' => $par($lblVis, $valVis), 'detalle' => ['url' => $R . 'visitantes', 'texto' => 'Ver el reporte de visitantes'], 'clave' => 'vis_dia'],
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    ?>;

<?php if ($ve('talleres') && !empty($lblTall)): ?>
    // Área — tipo 'monotoneCubic' cuando hay pocos puntos para evitar spikes
    sigturGrafica('#chartTalleresMes', {
        chart: { type:'area', height:240, background:'transparent', toolbar:{show:false} },
        series:[{ name:'Actividades', data:<?php echo json_encode($valTall); ?> }],
        xaxis:{ categories:<?php echo json_encode($lblTall); ?>, labels:axLbl, axisBorder:{show:false}, tickPlacement:'on' },
        yaxis:{ labels:{style:{colors:tp}, formatter:function(v){return Math.round(v);}}, min:0, forceNiceScale:true },
        colors:['#7C3AED'],
        stroke:{ curve:<?php echo count($valTall) <= 2 ? "'straight'" : "'smooth'"; ?>, width:3 },
        fill:{type:'gradient',gradient:{shadeIntensity:1,opacityFrom:.30,opacityTo:.02,stops:[0,100]}},
        markers:{size:<?php echo count($valTall) <= 3 ? 6 : 4; ?>,colors:['#7C3AED'],strokeWidth:2,strokeColors:isDark?'#1e1e2d':'#fff'},
        grid, theme, noData
    }, GRAF_META['#chartTalleresMes']);
<?php endif; ?>

<?php if ($ve('inventario') && !empty($lblInv)): ?>
    sigturGrafica('#chartInvCondicion', {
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
    }, GRAF_META['#chartInvCondicion']);
<?php endif; ?>

<?php if ($ve('personal') && !empty($lblAsist)): ?>
    sigturGrafica('#chartAsistencia', {
        chart:{ type:'bar', height:220, background:'transparent', toolbar:{show:false} },
        series:[{ name:'Registros', data:<?php echo json_encode($valAsist); ?> }],
        xaxis:{ categories:<?php echo json_encode($lblAsist); ?>, labels:axLbl, axisBorder:{show:false} },
        yaxis:{ labels:{style:{colors:tp}, formatter:function(v){return Math.round(v);}}, min:0, forceNiceScale:true },
        plotOptions:{ bar:{borderRadius:6, columnWidth:<?php echo count($valAsist) <= 2 ? "'35%'" : "'50%'"; ?>} },
        colors:['#F59E0B'],
        dataLabels:{enabled:true,style:{fontWeight:'700',fontSize:'11px'}},
        grid, theme, noData
    }, GRAF_META['#chartAsistencia']);
<?php endif; ?>

<?php if ($ve('personal') && !empty($lblEmp)): ?>
    <?php $maxEmp = max(array_merge($valEmp,[1])); ?>
    sigturGrafica('#chartEmpDepto', {
        chart:{ type:'bar', height:Math.max(220, <?php echo count($lblEmp); ?> * 28), background:'transparent', toolbar:{show:false} },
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
    }, GRAF_META['#chartEmpDepto']);
<?php endif; ?>

<?php if ($ve('visitas') && !empty($lblVis)): ?>
    sigturGrafica('#chartVisitas', {
        chart:{ type:'bar', height:160, background:'transparent', toolbar:{show:false} },
        series:[{ name:'Visitas', data:<?php echo json_encode($valVis); ?> }],
        xaxis:{ categories:<?php echo json_encode($lblVis); ?>, labels:{style:{colors:tp,fontSize:'10px'}}, axisBorder:{show:false} },
        yaxis:{ labels:{style:{colors:tp}, formatter:function(v){return Math.round(v);}}, min:0, forceNiceScale:true },
        plotOptions:{ bar:{borderRadius:4,columnWidth:'55%'} },
        colors:['#0891B2'],
        dataLabels:{enabled:false},
        grid, theme, noData
    }, GRAF_META['#chartVisitas']);
<?php endif; ?>

});
</script>

<style>
.sig-card--hover { transition: box-shadow .15s; }
.sig-card--hover:hover { box-shadow: 0 4px 16px rgba(0,0,0,.08); }
</style>

<?php require_once '../app/views/inc/footer.php'; ?>
