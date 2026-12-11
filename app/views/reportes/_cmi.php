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
                Los ocho indicadores del CMI, dos por perspectiva, con los rangos de alerta del Mapa Estratégico
                (peligro · precaución · deseable). Los rangos se ajustan en
                <a href="<?php echo URL_ROOT; ?>/config/index#cmi">Configuración</a>; la Presidencia los revisa cada trimestre.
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
                        <div class="u-fs-11px u-c-text-tertiary u-mt-2px" title="Objetivo estratégico"><i class="bi bi-flag"></i> <?php echo htmlspecialchars($i['objetivo']); ?></div>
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
                    <?php echo sigtur_rangos_html($i['franjas'], $i['estado']); ?>
                <?php endif; ?>

                <div class="u-fs-12px u-c-text-secondary u-mt-sp-3"><i class="bi bi-calculator"></i> <?php echo htmlspecialchars($i['detalle']); ?></div>
                <?php foreach ($i['partes'] ?? [] as [$pl, $pn, $pd]): $pp = Indicador::pct($pn, $pd); ?>
                    <div class="u-ai-center u-gap-sp-2 u-mt-4px" style="display:flex;">
                        <span class="u-fs-11px u-c-text-tertiary" style="width:210px;"><?php echo htmlspecialchars($pl); ?></span>
                        <div class="u-flex-1 u-h-4px u-bg-bg-muted u-br-2px u-ov-hidden">
                            <div style="height:100%;width:<?php echo min(100, (float)$pp); ?>%;background:<?php echo $eCol; ?>;"></div>
                        </div>
                        <span class="u-fs-11px u-fw-700" style="min-width:58px;text-align:right;"><?php echo $pn; ?>/<?php echo $pd; ?></span>
                    </div>
                <?php endforeach; ?>

                <div class="cmi-meta u-mt-sp-3">
                    <span><b>Fórmula:</b> <?php echo htmlspecialchars($i['formula']); ?></span>
                    <span><b>Meta:</b> <?php echo htmlspecialchars($i['meta']); ?> · <b>Frecuencia:</b> <?php echo htmlspecialchars($i['frecuencia']); ?></span>
                </div>

                <?php if ($i['recomendar']): ?>
                    <?php echo sigtur_recomendaciones_html($i['recomendaciones'], $eCol, $i['estado'] === Indicador::PELIGRO); ?>
                <?php elseif ($i['estado'] === Indicador::SIN_DATOS): ?>
                    <div class="u-fs-11px u-c-text-tertiary u-mt-sp-2 u-fst-italic">Sin registros en <?php echo (int)$data['anioActual']; ?> para calcularlo.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>

<?php if ($plan): ?>
<div class="sig-card anim-slide-up u-mt-sp-4 u-mb-sp-6" style="border-left:3px solid #DC2626;">
    <div class="sig-card__head">
        <div class="sig-card__title"><i class="bi bi-clipboard2-check-fill" style="color:#DC2626;"></i> Plan de acción sugerido</div>
        <span class="u-fs-11px u-c-text-tertiary">Indicadores fuera de la franja deseable, primero los que están en peligro</span>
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
                    <td class="u-fs-12px"><?php echo htmlspecialchars($i['recomendaciones'][0]); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<style>
.cmi-meta { display:flex; flex-direction:column; gap:2px; font-size:10.5px; color:var(--text-tertiary); line-height:1.45;
            padding-top:8px; border-top:1px dashed var(--border-subtle); }
.cmi-meta b { color:var(--text-secondary); font-weight:600; }
</style>
