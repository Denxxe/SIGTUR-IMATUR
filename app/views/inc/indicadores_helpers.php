<?php
/**
 * Piezas comunes de las tarjetas de indicadores (panel principal, Indicadores
 * de Gestión y pestaña CMI). Corrección de la pre-defensa, 2026-12-09:
 *   · los rangos (peligro · precaución · deseable) se ven en la tarjeta, de
 *     forma discreta, para que el usuario sepa por qué cambia de color;
 *   · al caer en precaución o peligro la tarjeta ofrece recomendaciones.
 */
if (!function_exists('sigtur_rangos_html')) {

    /**
     * Línea discreta con las tres franjas; la vigente va resaltada.
     * $franjas = Indicador::franjas(...) o un arreglo propio con las mismas claves
     * (peligro, precaucion, deseable). $etiquetas permite cambiar los rótulos
     * (el panel usa Crítico · Atención · Óptimo).
     */
    function sigtur_rangos_html(?array $franjas, ?string $estado = null, ?array $etiquetas = null): string {
        if (!$franjas) return '';
        $etq = $etiquetas ?? [Indicador::PELIGRO => 'Peligro', Indicador::PRECAUCION => 'Precaución', Indicador::DESEABLE => 'Deseable'];
        $col = [Indicador::PELIGRO => '#DC2626', Indicador::PRECAUCION => '#D97706', Indicador::DESEABLE => '#059669'];
        $partes = [];
        foreach ([Indicador::PELIGRO, Indicador::PRECAUCION, Indicador::DESEABLE] as $k) {
            if (!isset($franjas[$k])) continue;
            $act = $estado === $k;
            $partes[] = '<span class="ind-rango' . ($act ? ' ind-rango--act' : '') . '" title="' . htmlspecialchars($etq[$k]) . '">'
                      . '<i style="background:' . $col[$k] . '"></i>' . htmlspecialchars($franjas[$k]) . '</span>';
        }
        return '<div class="ind-rangos" aria-label="Rangos del indicador">' . implode('', $partes) . '</div>';
    }

    /**
     * Barra de tres franjas sobre una escala de 0 a 100 con un marcador en el valor.
     * Solo para indicadores en porcentaje con dirección.
     */
    function sigtur_barra_rangos(?float $valor, string $dir, float $deseable, float $peligro): string {
        $seg = $dir === Indicador::BAJO
            ? [['#059669', $deseable], ['#D97706', $peligro - $deseable], ['#DC2626', 100 - $peligro]]
            : [['#DC2626', $peligro], ['#D97706', $deseable - $peligro], ['#059669', 100 - $deseable]];
        $h = '<div class="ind-barra">';
        foreach ($seg as [$c, $w]) {
            if ($w <= 0) continue;
            $h .= '<span style="width:' . round($w, 2) . '%;background:' . $c . '"></span>';
        }
        if ($valor !== null) {
            $h .= '<b class="ind-barra__marca" style="left:' . min(100, max(0, $valor)) . '%" title="' . Indicador::num($valor) . ' %"></b>';
        }
        return $h . '</div>';
    }

    /** Botón + panel plegable con recomendaciones (vacío si no hay nada que recomendar). */
    function sigtur_recomendaciones_html(array $recs, string $color = '#D97706', bool $abierto = false): string {
        if (!$recs) return '';
        $id = sigtur_uid('reco');
        $h  = '<div class="ind-reco" style="--reco:' . $color . '">'
            . '<button type="button" class="ind-reco__btn" data-bs-toggle="collapse" data-bs-target="#' . $id . '"'
            . ' aria-expanded="' . ($abierto ? 'true' : 'false') . '" aria-controls="' . $id . '">'
            . '<i class="bi bi-lightbulb-fill"></i> Recomendaciones para mejorar</button>'
            . '<div class="collapse' . ($abierto ? ' show' : '') . '" id="' . $id . '"><ul>';
        foreach ($recs as $r) $h .= '<li>' . htmlspecialchars($r) . '</li>';
        return $h . '</ul></div></div>';
    }
}
?>
<style>
/* Rangos discretos de los indicadores (sigtur_rangos_html) */
.ind-rangos { display:flex; flex-wrap:wrap; gap:4px 9px; margin-top:6px; font-size:9.5px; color:var(--text-tertiary); line-height:1.3; }
.ind-rango { display:inline-flex; align-items:center; gap:3px; white-space:nowrap; opacity:.75; }
.ind-rango i { width:6px; height:6px; border-radius:50%; display:inline-block; }
.ind-rango--act { opacity:1; font-weight:700; color:var(--text-secondary); }
.ind-barra { position:relative; display:flex; height:6px; border-radius:3px; overflow:visible; margin:10px 0 4px; background:var(--bg-muted); }
.ind-barra span { height:100%; opacity:.8; }
.ind-barra span:first-child { border-radius:3px 0 0 3px; }
.ind-barra span:last-of-type { border-radius:0 3px 3px 0; }
.ind-barra__marca { position:absolute; top:-4px; width:3px; height:14px; margin-left:-1.5px; border-radius:2px;
                    background:var(--text-primary); box-shadow:0 0 0 2px var(--bg-surface, #fff); }
.ind-reco { margin-top:8px; }
.ind-reco__btn { border:0; background:transparent; padding:0; font-size:11px; font-weight:700; color:var(--reco); cursor:pointer; }
.ind-reco__btn:hover { text-decoration:underline; }
.ind-reco ul { margin:6px 0 0; padding:8px 10px 8px 24px; font-size:11.5px; line-height:1.5; color:var(--text-secondary);
               background:color-mix(in srgb, var(--reco) 7%, transparent); border-left:3px solid var(--reco); border-radius:0 6px 6px 0; }
.ind-reco li + li { margin-top:3px; }
@media print { .ind-reco__btn { display:none; } .ind-reco .collapse { display:block !important; } }
</style>
