<?php
/**
 * Pestaña «Cuadro de Mando Integral» de reportes/indicadores (solo Administrador).
 * Los ocho indicadores del Apéndice D del tomo, agrupados por perspectiva, con
 * sus rangos de alerta visibles y las recomendaciones cuando no están en la
 * franja deseable. Datos: Cmi::calcular() (ReportesIndicadoresTrait::indicadores).
 */
$cmi   = $data['cmi'] ?? [];
$persp = Cmi::perspectivas();
$cont  = [Indicador::DESEABLE => 0, Indicador::PRECAUCION => 0, Indicador::PELIGRO => 0];
foreach ($cmi as $i) if (isset($cont[$i['estado']])) $cont[$i['estado']]++;
$plan = array_filter($cmi, fn($i) => $i['recomendar']);
uasort($plan, fn($a, $b) => ($a['estado'] === Indicador::PELIGRO ? 0 : 1) <=> ($b['estado'] === Indicador::PELIGRO ? 0 : 1));
?>
<div class="sig-card anim-slide-up u-mb-sp-4" style="border-left:3px solid #0F172A;">
    <div class="sig-card__body u-p-sp-4 u-ai-center u-jc-space-between u-gap-sp-4 u-fwr-wrap" style="display:flex;">
        <div style="max-width:720px;">
            <div class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary u-mb-4px">
                <i class="bi bi-bullseye"></i> Cuadro de Mando Integral — <?php echo (int)$data['anioActual']; ?>
            </div>
            <div class="u-fs-12px u-c-text-tertiary" style="line-height:1.55;">
                <b style="color:#059669;">Verde</b>: va bien · <b style="color:#D97706;">Ámbar</b>: vigilar · <b style="color:#DC2626;">Rojo</b>: hay que actuar.
                Los límites se cambian en <a href="<?php echo URL_ROOT; ?>/config/index#cmi">Configuración</a>.
            </div>
        </div>
        <div class="u-gap-sp-2 u-fsh-0 u-fwr-wrap" style="display:flex;">
            <?php foreach ([Indicador::DESEABLE, Indicador::PRECAUCION, Indicador::PELIGRO] as $e):
                [$c, $ic, $lb] = Indicador::estilo($e); ?>
                <span class="sig-badge u-fw-700" style="background:<?php echo $c; ?>1f;color:<?php echo $c; ?>;">
                    <i class="bi <?php echo $ic; ?>"></i> <?php echo $cont[$e]; ?> <?php echo mb_strtolower($lb); ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php foreach ($persp as $pk => [$pNombre, $pColor, $pIcon]):
    $inds = array_filter($cmi, fn($i) => $i['perspectiva'] === $pk);
    if (!$inds) continue;
?>
<div style="display:flex;" class="anim-slide-up u-ai-center u-gap-sp-3 u-mb-sp-3 u-mt-sp-4">
    <div style="width:4px;height:20px;border-radius:2px;background:<?php echo $pColor; ?>;flex-shrink:0;"></div>
    <span class="u-fs-0_72rem u-fw-700 u-tt-uppercase u-ls-0_08em u-c-text-secondary">
        <i class="bi <?php echo $pIcon; ?>" style="color:<?php echo $pColor; ?>;"></i> Perspectiva de <?php echo htmlspecialchars($pNombre); ?>
    </span>
    <div class="u-flex-1 u-h-1px u-bg-border-subtle"></div>
</div>
<div class="row g-3 mb-3 anim-slide-up">
    <?php foreach ($inds as $i):
        [$eCol, $eIco, $eLbl] = Indicador::estilo($i['estado']);
        $valTxt = $i['valor'] === null ? '—' : Indicador::num($i['valor']) . '%';
    ?>
    <div class="col-lg-6">
        <div class="sig-card h-100 cmi-card" style="border-top:3px solid <?php echo $eCol; ?>;">
            <div class="sig-card__body u-p-sp-4">
                <div class="u-jc-space-between u-ai-flex-start u-gap-sp-3" style="display:flex;">
                    <div class="u-minw-0">
                        <div class="u-fs-13px u-fw-700 u-c-text-primary" style="line-height:1.3;"><?php echo htmlspecialchars($i['nombre']); ?></div>
                        <div class="cmi-mide"><?php echo htmlspecialchars($i['mide'] ?? $i['objetivo']); ?></div>
                    </div>
                    <div class="u-ta-right u-fsh-0">
                        <div style="font-size:1.9rem;font-weight:900;line-height:1;color:<?php echo $eCol; ?>;"><?php echo $valTxt; ?></div>
                        <span class="sig-badge u-fw-700 u-mt-4px" style="background:<?php echo $eCol; ?>1f;color:<?php echo $eCol; ?>;font-size:10px;">
                            <i class="bi <?php echo $eIco; ?>"></i> <?php echo $eLbl; ?>
                        </span>
                    </div>
                </div>

                <?php if ($i['dir'] !== null): ?>
                    <?php echo sigtur_barra_rangos($i['valor'], $i['dir'], $i['deseable'], $i['peligro']); ?>
                    <div class="cmi-meta-linea">
                        <span><i style="background:#059669"></i>Meta: <?php echo htmlspecialchars($i['franjas'][Indicador::DESEABLE] ?? ''); ?></span>
                        <span><i style="background:#DC2626"></i>Rojo: <?php echo htmlspecialchars($i['franjas'][Indicador::PELIGRO] ?? ''); ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($i['partes'])): ?>
                    <?php foreach ($i['partes'] as [$pl, $pn, $pd]): $pp = Indicador::pct($pn, $pd); ?>
                        <div class="u-ai-center u-gap-sp-2 u-mt-4px" style="display:flex;">
                            <span class="u-fs-11px u-c-text-tertiary" style="width:190px;"><?php echo htmlspecialchars($pl); ?></span>
                            <div class="u-flex-1 u-h-4px u-bg-bg-muted u-br-2px u-ov-hidden">
                                <div style="height:100%;width:<?php echo min(100, (float)$pp); ?>%;background:<?php echo $eCol; ?>;"></div>
                            </div>
                            <span class="u-fs-11px u-fw-700" style="min-width:58px;text-align:right;"><?php echo $pn; ?> de <?php echo $pd; ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="u-fs-12px u-c-text-secondary u-mt-sp-2"><?php echo htmlspecialchars($i['detalle']); ?></div>
                <?php endif; ?>

                <?php
                // Una sola acción a la vista; el resto queda en «¿Cómo se calcula?».
                // La cita «(acción de mejora del Mapa Estratégico)» es del tomo: aquí sobra.
                $limpiar = fn($r) => trim(preg_replace('/\s*\(acci[oó]n de mejora[^)]*\)/iu', '', $r));
                $recs = array_map($limpiar, $i['recomendaciones'] ?? []);
                ?>
                <?php if ($i['recomendar'] && $recs): ?>
                    <div class="cmi-accion" style="--c:<?php echo $eCol; ?>;"><b>Qué hacer:</b> <?php echo htmlspecialchars($recs[0]); ?></div>
                <?php elseif ($i['estado'] === Indicador::SIN_DATOS): ?>
                    <div class="u-fs-11px u-c-text-tertiary u-mt-sp-2 u-fst-italic">Sin registros en <?php echo (int)$data['anioActual']; ?> para calcularlo.</div>
                <?php endif; ?>

                <details class="cmi-mas">
                    <summary>¿Cómo se calcula?</summary>
                    <div><b>Fórmula:</b> <?php echo htmlspecialchars($i['formula']); ?></div>
                    <div><b>Meta del plan:</b> <?php echo htmlspecialchars($i['meta']); ?> · <b>Se revisa:</b> <?php echo htmlspecialchars(mb_strtolower($i['frecuencia'], 'UTF-8')); ?></div>
                    <div><b>Objetivo:</b> <?php echo htmlspecialchars($i['objetivo']); ?></div>
                    <?php if (count($recs) > 1 && $i['recomendar']): ?>
                        <div><b>Otras acciones:</b></div>
                        <ul><?php foreach (array_slice($recs, 1) as $r): ?><li><?php echo htmlspecialchars($r); ?></li><?php endforeach; ?></ul>
                    <?php endif; ?>
                </details>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>

<?php if ($plan): ?>
<div class="sig-card anim-slide-up u-mt-sp-4 u-mb-sp-6" style="border-left:3px solid #DC2626;">
    <div class="sig-card__head">
        <div class="sig-card__title"><i class="bi bi-clipboard2-check-fill" style="color:#DC2626;"></i> Qué hacer primero</div>
        <span class="u-fs-11px u-c-text-tertiary">Los indicadores en rojo y en ámbar, primero los rojos</span>
    </div>
    <div class="sig-table-wrap" data-titulo-export="Plan de acción del Cuadro de Mando Integral <?php echo (int)$data['anioActual']; ?>">
        <table class="sig-table">
            <thead><tr><th>Indicador</th><th class="text-center">Valor</th><th class="text-center">Estado</th><th>Acción de mejora</th></tr></thead>
            <tbody>
            <?php foreach ($plan as $i): [$eCol, $eIco, $eLbl] = Indicador::estilo($i['estado']); ?>
                <tr>
                    <td class="cell-strong"><?php echo htmlspecialchars($i['nombre']); ?></td>
                    <td class="u-ta-center u-fw-700" style="color:<?php echo $eCol; ?>;"><?php echo $i['valor'] === null ? '—' : Indicador::num($i['valor']) . '%'; ?></td>
                    <td class="text-center"><span class="sig-badge" style="background:<?php echo $eCol; ?>1f;color:<?php echo $eCol; ?>;"><i class="bi <?php echo $eIco; ?>"></i> <?php echo $eLbl; ?></span></td>
                    <td class="u-fs-12px"><?php echo htmlspecialchars(trim(preg_replace('/\s*\(acci[oó]n de mejora[^)]*\)/iu', '', $i['recomendaciones'][0]))); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<style>
.cmi-mide { font-size:12px; color:var(--text-secondary); margin-top:3px; line-height:1.4; }
.cmi-meta-linea { display:flex; gap:14px; font-size:10.5px; color:var(--text-tertiary); margin-bottom:6px; }
.cmi-meta-linea span { display:inline-flex; align-items:center; gap:4px; }
.cmi-meta-linea i { width:7px; height:7px; border-radius:50%; display:inline-block; }
.cmi-accion { margin-top:10px; padding:7px 10px; font-size:12px; line-height:1.45; color:var(--text-secondary);
              background:color-mix(in srgb, var(--c) 8%, transparent); border-left:3px solid var(--c); border-radius:0 6px 6px 0; }
.cmi-accion b { color:var(--c); }
.cmi-mas { margin-top:10px; font-size:11px; color:var(--text-tertiary); line-height:1.5; }
.cmi-mas summary { cursor:pointer; font-weight:600; color:var(--text-secondary); list-style:none; }
.cmi-mas summary::before { content:'\F285'; font-family:'bootstrap-icons'; font-size:9px; margin-right:5px; display:inline-block; transition:transform .15s; }
.cmi-mas[open] summary::before { transform:rotate(90deg); }
.cmi-mas > div, .cmi-mas ul { margin-top:4px; }
.cmi-mas ul { padding-left:18px; }
.cmi-mas b { color:var(--text-secondary); font-weight:600; }
@media print { .cmi-mas:not([open]) { display:none; } }
</style>
