<?php require_once '../app/views/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo URL_ROOT; ?>/assets/css/leaflet.min.css">
<?php
/**
 * Ficha de un recorrido del CATÁLOGO (mig. 078): sus puntos y el histórico de
 * salidas. La gestión de participantes, asistencia e informe **no** está aquí:
 * es de cada salida, porque es gente distinta cada vez.
 */
$r      = $data['ruta'];
$puntos = $data['puntos'] ?? [];
$salidas = $data['salidas'] ?? [];
$fmt    = fn($d) => $d ? date('d/m/Y', strtotime($d)) : '—';
?>

<div class="page__head anim-slide-up">
    <div class="page__title-block">
        <div class="page__eyebrow">Turismo · Catálogo</div>
        <h1 class="page__title"><?php echo htmlspecialchars($r->nombre); ?></h1>
        <p class="page__subtitle">
            <span class="sig-badge <?php echo Ruta::ESTADO_BADGES[$r->estado] ?? 'sig-badge--neutral'; ?>">
                <?php echo htmlspecialchars($r->estado); ?>
            </span>
            · <?php echo htmlspecialchars($r->tipo_ruta ?: 'General'); ?>
            <?php if (!empty($r->duracion_estimada)): ?> · <?php echo htmlspecialchars($r->duracion_estimada); ?><?php endif; ?>
        </p>
    </div>
    <div class="page__actions">
        <a href="<?php echo URL_ROOT; ?>/rutas/salidas?ruta=<?php echo (int)$r->id; ?>" class="btn-sig btn-sig--primary">
            <i class="bi bi-calendar-event"></i> Ver sus salidas
        </a>
        <a href="<?php echo URL_ROOT; ?>/rutas/index" class="btn-sig btn-sig--ghost"><i class="bi bi-arrow-left"></i> Catálogo</a>
    </div>
</div>

<?php if (!empty($r->descripcion)): ?>
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-4);">
    <div class="sig-card__body u-p-sp-4">
        <?php echo nl2br(htmlspecialchars($r->descripcion)); ?>
    </div>
</div>
<?php endif; ?>

<?php
// T-B (mig. 079): las condiciones de acceso son del RECORRIDO, no del sistema.
$tieneRestr = $r->edad_min !== null || $r->edad_max !== null
    || !empty($r->restricciones) || !empty($r->requiere_formacion);
?>
<?php if ($tieneRestr): ?>
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-4);border-left:3px solid var(--warning);">
    <div class="sig-card__body u-p-sp-4">
        <div class="u-fs-12px u-fw-700 u-c-text-secondary u-mb-sp-2">
            <i class="bi bi-shield-exclamation"></i> Condiciones para participar
        </div>
        <ul class="u-m-0 u-pl-sp-5 u-fs-13px">
            <?php if ($r->edad_min !== null || $r->edad_max !== null): ?>
            <li><strong><?php echo htmlspecialchars(Ruta::textoEdades($r)); ?></strong></li>
            <?php endif; ?>
            <?php if (!empty($r->restricciones)): ?>
            <li><?php echo htmlspecialchars($r->restricciones); ?></li>
            <?php endif; ?>
            <?php if (!empty($r->requiere_formacion)): ?>
            <li>Requiere <strong>formación previa</strong> para inscribirse.</li>
            <?php endif; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<div class="row g-4 anim-slide-up">
    <!-- Puntos del recorrido -->
    <div class="col-lg-7">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-pin-map"></i> Paradas del recorrido (<?php echo count($puntos); ?>)</div>
                <button type="button" class="btn-sig btn-sig--primary btn-sig--sm" style="background:var(--teal-600);"
                        data-bs-toggle="modal" data-bs-target="#modalPunto" onclick="nuevoPunto()">
                    <i class="bi bi-plus-lg"></i> Agregar parada
                </button>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <?php if (empty($puntos)): ?>
                    <p class="u-c-text-tertiary u-m-0">
                        Este recorrido todavía no tiene paradas cargadas. Agréguelas aquí: las usarán
                        todas sus salidas.
                    </p>
                <?php else: ?>
                    <ol class="u-m-0 u-pl-sp-5">
                        <?php foreach ($puntos as $p): ?>
                        <li class="u-mb-sp-3">
                            <div style="display:flex;justify-content:space-between;gap:var(--sp-3);align-items:flex-start;">
                                <div>
                                    <strong><?php echo htmlspecialchars($p->nombre); ?></strong>
                                    <?php if (!empty($p->tiene_guia_externo) && $p->tiene_guia_externo !== 'f'): ?>
                                        <span class="sig-badge sig-badge--sm sig-badge--info" title="El punto pone su propio guía (R-31)"><i class="bi bi-person-badge"></i> Guía propio</span>
                                    <?php endif; ?>
                                    <?php if (!empty($p->descripcion)): ?>
                                        <div class="u-fs-12px u-c-text-secondary"><?php echo htmlspecialchars($p->descripcion); ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($p->ente_custodio)): ?>
                                        <div class="u-fs-11px u-c-text-tertiary"><i class="bi bi-building"></i> Permiso: <?php echo htmlspecialchars($p->ente_custodio); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div style="display:flex;gap:4px;flex-shrink:0;">
                                    <?php if ($p->latitud !== null && $p->longitud !== null): ?>
                                    <button type="button" class="row-action" title="Ver en el mapa"
                                            onclick="verEnMapa(<?php echo (float)$p->latitud; ?>, <?php echo (float)$p->longitud; ?>, '<?php echo htmlspecialchars(addslashes($p->nombre ?? ''), ENT_QUOTES); ?>')">
                                        <i class="bi bi-geo-alt"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button type="button" class="row-action row-action--edit" title="Editar parada"
                                            onclick='editarPunto(<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <a href="<?php echo URL_ROOT; ?>/rutas/deletePunto/<?php echo (int)$p->id; ?>/<?php echo (int)$r->id; ?>"
                                       class="row-action row-action--del delete-btn" title="Quitar parada">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                    <p class="u-fs-11px u-c-text-tertiary u-mt-sp-3" style="margin-bottom:0;">
                        El orden es el <strong>sugerido</strong>: el guía puede variarlo según convenga,
                        sobre todo si hay dos grupos a la vez en la misma ruta.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Histórico de salidas -->
    <div class="col-lg-5">
        <div class="sig-card h-100">
            <div class="sig-card__head">
                <div class="sig-card__title"><i class="bi bi-calendar-event"></i> Salidas (<?php echo count($salidas); ?>)</div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <?php if (empty($salidas)): ?>
                    <p class="u-c-text-tertiary u-m-0">Este recorrido no se ha ejecutado todavía.</p>
                <?php else: ?>
                    <div class="sig-table-wrap">
                        <table class="sig-table">
                            <thead><tr><th>Fecha</th><th>Estado</th><th class="text-center">Grupo</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($salidas as $s): ?>
                                <tr>
                                    <td class="u-ws-nowrap"><?php echo $fmt($s->fecha); ?></td>
                                    <td>
                                        <span class="sig-badge <?php echo RutaEjecucion::ESTADO_BADGES[$s->estado] ?? 'sig-badge--neutral'; ?>">
                                            <?php echo htmlspecialchars($s->estado); ?>
                                        </span>
                                    </td>
                                    <td class="text-center"><?php echo (int)$s->total_participantes; ?></td>
                                    <td class="col-actions">
                                        <a href="<?php echo URL_ROOT; ?>/rutas/detalle/<?php echo $s->id; ?>" class="row-action">
                                            <i class="bi bi-folder2-open"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php $puntoIdRuta = (int)$r->id; $puntoIdEjec = 0;
      require '../app/views/rutas/_punto_modales.php'; ?>

<?php require_once '../app/views/inc/footer.php'; ?>
