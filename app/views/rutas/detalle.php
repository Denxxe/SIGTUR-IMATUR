<?php require_once '../app/views/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo URL_ROOT; ?>/assets/css/leaflet.min.css">
<style>
/* ── Botón de asistencia táctil (escritorio + móvil) ── */
.btn-asistencia-ruta {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 20px; border: 1px solid transparent;
    font-size: 12px; font-weight: 700; cursor: pointer; white-space: nowrap;
    transition: background .15s, border-color .15s, transform .1s;
    min-height: 34px;
}
.btn-asistencia-ruta:active { transform: scale(.96); }
.btn-asistencia-ruta i { font-size: 14px; }
.btn-asistencia-ruta.is-asistio  { background: rgba(16,185,129,.12); color: #059669; border-color: rgba(16,185,129,.35); }
.btn-asistencia-ruta.is-pendiente{ background: var(--bg-muted-subtle); color: var(--text-secondary); border-color: var(--border-subtle); }
.btn-asistencia-ruta.is-asistio:hover  { background: rgba(16,185,129,.20); }
.btn-asistencia-ruta.is-pendiente:hover{ background: var(--bg-muted); }

/* Acciones de fila más táctiles */
.ruta-participantes .row-action { width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center; font-size: 15px; }

/* ── Responsividad de la tabla de participantes en móvil ── */
@media (max-width: 640px) {
    .ruta-participantes table, .ruta-participantes thead, .ruta-participantes tbody,
    .ruta-participantes th, .ruta-participantes td, .ruta-participantes tr { display: block; }
    .ruta-participantes thead { display: none; }
    .ruta-participantes tr {
        border: 1px solid var(--border-subtle); border-radius: 10px;
        margin-bottom: var(--sp-3); padding: var(--sp-3); background: var(--bg-surface);
    }
    .ruta-participantes td { border: none !important; padding: 4px 0 !important; display: flex; justify-content: space-between; align-items: center; gap: var(--sp-3); }
    .ruta-participantes td::before { content: attr(data-label); font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--text-tertiary); letter-spacing: .04em; }
    .ruta-participantes td.text-center, .ruta-participantes td.col-actions { justify-content: flex-start; }
}
</style>

<div class="page__head anim-slide-up">
    <div class="page__title-block">
        <div class="page__eyebrow">
            <a href="<?php echo URL_ROOT; ?>/rutas/index" style="color:inherit; text-decoration:none;">Turismo</a> · Detalle de Ruta
        </div>
        <h1 class="page__title"><?php echo htmlspecialchars($data['ruta']->nombre ?? ''); ?></h1>
        <div style="display:flex; gap:var(--sp-4); margin-top:var(--sp-2); font-size:13px; color:var(--text-secondary); flex-wrap:wrap;">
            <?php if ($data['ejecucion']->fecha): ?>
            <span><strong>Salida:</strong> <?php echo date('d/m/Y', strtotime($data['ejecucion']->fecha)); ?>
                <?php if ($data['ejecucion']->hora): ?> a las <?php echo substr($data['ejecucion']->hora, 0, 5); ?><?php endif; ?>
            </span>
            <?php endif; ?>
            <?php if ($data['ruta']->departamento_nombre): ?>
            <span><strong>Depto:</strong> <?php echo htmlspecialchars($data['ruta']->departamento_nombre); ?></span>
            <?php endif; ?>
            <?php $__enc = null; foreach (($data['empleadosSalida'] ?? []) as $__e) { if (!empty($__e->es_encargado)) { $__enc = $__e; break; } } ?>
            <?php if ($__enc): ?>
            <span><strong>Encargado:</strong> <?php echo htmlspecialchars($__enc->nombre); ?></span>
            <?php endif; ?>
            <?php if (!empty($data['ruta']->tipo_ruta) && $data['ruta']->tipo_ruta !== 'General'): ?>
            <span><strong>Tipo:</strong>
                <span class="sig-badge sig-badge--sm sig-badge--info"><?php echo htmlspecialchars($data['ruta']->tipo_ruta); ?></span>
            </span>
            <?php endif; ?>
            <span><strong>Estado:</strong>
                <?php $se = $data['ejecucion']->estado ?? ''; ?>
                <span class="sig-badge sig-badge--sm <?php echo RutaEjecucion::ESTADO_BADGES[$se] ?? 'sig-badge--neutral'; ?>">
                    <?php echo htmlspecialchars($se); ?>
                </span>
                <?php if ($se === RutaEjecucion::EST_NO_EJECUTADO && !empty($data['ejecucion']->motivo_no_ejecucion)): ?>
                    <span style="font-size:12px;color:var(--text-tertiary);">
                        — <?php echo htmlspecialchars($data['ejecucion']->motivo_no_ejecucion); ?>
                    </span>
                <?php endif; ?>
                <?php if (($data['ejecucion']->estado ?? '') === RutaEjecucion::EST_PROGRAMADO): ?>
                    <?php if (!empty($data['ejecucion']->fecha_aprobacion)): ?>
                    <form method="POST" action="<?php echo URL_ROOT; ?>/rutas/cambiarEstadoSalida"
                          style="display:inline;margin:0 0 0 6px;">
                        <input type="hidden" name="id" value="<?php echo (int)$data['ejecucion']->id; ?>">
                        <input type="hidden" name="estado" value="<?php echo RutaEjecucion::EST_EJECUTADO; ?>">
                        <button type="submit" class="btn-sig btn-sig--sm" style="background:var(--success-600);color:#fff;">
                            <i class="bi bi-check2-circle"></i> Marcar ejecutada
                        </button>
                    </form>
                    <?php else: ?>
                    <span class="sig-badge sig-badge--sm sig-badge--warning" style="margin-left:6px;"
                          title="El Administrador debe registrar la aprobación de la Presidencia">
                        <i class="bi bi-hourglass-split"></i> Esperando aprobación
                    </span>
                    <?php endif; ?>
                    <button type="button" class="btn-sig btn-sig--ghost btn-sig--sm"
                            data-bs-toggle="modal" data-bs-target="#modalNoEjecutada">
                        <i class="bi bi-x-circle"></i> No se ejecutó
                    </button>
                <?php endif; ?>
                <?php if (($data['ejecucion']->estado ?? '') === RutaEjecucion::EST_NO_EJECUTADO
                          && empty($data['reprogramada'])): ?>
                    <button type="button" class="btn-sig btn-sig--sm"
                            style="background:var(--brand-600);color:#fff;margin-left:6px;"
                            data-bs-toggle="modal" data-bs-target="#modalReprogramar">
                        <i class="bi bi-arrow-repeat"></i> Reprogramar
                    </button>
                <?php endif; ?>
            </span>
        </div>
    </div>
    <div class="page__actions">
        <a href="<?php echo URL_ROOT; ?>/rutas/index" class="btn-sig btn-sig--ghost">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
        <?php if (($data['ejecucion']->estado ?? '') !== RutaEjecucion::EST_NO_EJECUTADO): ?>
        <a href="<?php echo URL_ROOT; ?>/rutas/informe/<?php echo $data['ejecucion']->id; ?>" class="btn-sig btn-sig--ghost">
            <i class="bi bi-file-earmark-text"></i> Ficha Institucional
            <?php if (($data['ficha']->estado ?? '') === RutaFicha::EST_BORRADOR): ?>
                <span class="sig-badge sig-badge--sm sig-badge--warning" style="margin-left:4px;">Borrador</span>
            <?php elseif (!empty($data['ficha'])): ?>
                <span class="sig-badge sig-badge--sm sig-badge--success" style="margin-left:4px;">Cerrada</span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
        <a href="<?php echo URL_ROOT; ?>/rutas/oficio/<?php echo $data['ejecucion']->id; ?>" class="btn-sig btn-sig--ghost">
            <i class="bi bi-envelope-paper"></i> Generar Oficio
        </a>
        <button type="button" class="btn-sig btn-sig--primary" data-bs-toggle="modal" data-bs-target="#modalParticipante">
            <i class="bi bi-person-plus"></i> Añadir Participante
        </button>
        <button type="button" class="btn-sig btn-sig--primary" style="background:var(--teal-600);"
                data-bs-toggle="modal" data-bs-target="#modalPunto" onclick="nuevoPunto()">
            <i class="bi bi-pin-map"></i> Agregar Parada
        </button>
    </div>
</div>

<?php
// R-16: la salida original NO se toca — sigue siendo el registro de lo que no
// ocurrió. Aquí se ve el hilo en los dos sentidos: qué la reemplazó, o de cuál
// viene ésta.
$ejx  = $data['ejecucion'];
$nueva = $data['reprogramada'] ?? null;
$vieneDe = !empty($ejx->id_reprogramada_de);
?>
<?php if ($ejx->estado === RutaEjecucion::EST_NO_EJECUTADO || $nueva || $vieneDe): ?>
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-4);border-left:3px solid var(--warning);">
    <div class="sig-card__body" style="padding:var(--sp-4);display:flex;gap:var(--sp-4);align-items:center;flex-wrap:wrap;">
        <div style="flex:1;min-width:280px;font-size:13px;">
            <?php if ($ejx->estado === RutaEjecucion::EST_NO_EJECUTADO): ?>
                <strong><i class="bi bi-x-circle" style="color:var(--danger-600);"></i> Esta salida no se ejecutó.</strong>
                <?php if (!empty($ejx->motivo_no_ejecucion)): ?>
                    <?php echo htmlspecialchars($ejx->motivo_no_ejecucion); ?>
                <?php endif; ?>
                <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">
                    El registro se conserva tal cual: es la constancia de lo que no ocurrió.
                </div>
            <?php elseif ($vieneDe): ?>
                <strong><i class="bi bi-arrow-repeat" style="color:var(--brand-600);"></i> Salida reprogramada.</strong>
                Reemplaza a una anterior que no se pudo ejecutar
                <?php if (!empty($ejx->fecha_original)): ?>
                    (del <?php echo date('d/m/Y', strtotime($ejx->fecha_original)); ?>)
                <?php endif; ?>.
            <?php endif; ?>

            <?php if ($nueva): ?>
                <div style="margin-top:var(--sp-2);">
                    <i class="bi bi-arrow-right-short"></i>
                    Se reprogramó para el <strong><?php echo date('d/m/Y', strtotime($nueva->fecha)); ?></strong>.
                </div>
            <?php endif; ?>
        </div>
        <?php if ($nueva): ?>
            <a href="<?php echo URL_ROOT; ?>/rutas/detalle/<?php echo (int)$nueva->id; ?>"
               class="btn-sig btn-sig--ghost btn-sig--sm">
                <i class="bi bi-box-arrow-up-right"></i> Ver la salida nueva
            </a>
        <?php elseif ($vieneDe): ?>
            <a href="<?php echo URL_ROOT; ?>/rutas/detalle/<?php echo (int)$ejx->id_reprogramada_de; ?>"
               class="btn-sig btn-sig--ghost btn-sig--sm">
                <i class="bi bi-box-arrow-up-right"></i> Ver la salida original
            </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($data['ruta']->descripcion ?? ''): ?>
    <div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-4);">
        <div class="sig-card__body" style="padding:var(--sp-4) var(--sp-6);">
            <p style="margin:0; font-size:15px; color:var(--text-secondary); line-height:1.6;">
                <?php echo htmlspecialchars($data['ruta']->descripcion ?? ''); ?>
            </p>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($data['ruta']->requiere_formacion)): ?>
<div style="display:flex; align-items:flex-start; gap:var(--sp-3); background:rgba(245,158,11,.08); border-left:4px solid #D97706; border-radius:6px; padding:var(--sp-3) var(--sp-5); margin-bottom:var(--sp-6);" class="anim-slide-up">
    <i class="bi bi-mortarboard-fill" style="color:#D97706; font-size:1.2rem; flex-shrink:0; margin-top:2px;"></i>
    <div>
        <strong style="color:#92400E; font-size:13px;">Esta ruta requiere formación previa</strong>
        <p style="margin:4px 0 0; font-size:12px; color:#78350F; line-height:1.5;">
            Los participantes deben haber completado al menos una actividad formativa (taller, charla o inducción) para inscribirse.
            Si se trata de un caso excepcional, puede forzar la inscripción desde el formulario de inscripción.
        </p>
    </div>
</div>
<?php endif; ?>

<!-- ── Solicitud y aprobación (T-E) ──────────────────────────────────────── -->
<?php
// R-12: el oficio de solicitud lo redacta la INSTITUCIÓN; IMATUR lo recibe y lo
// archiva. Por eso aquí se sube un archivo, no se genera un correlativo.
// R-13: la salida la aprueba la Presidencia — el sistema registra ese visto bueno.
$ej        = $data['ejecucion'];
$esInst    = ($ej->origen ?? '') === 'Institucional';
$aprobada  = !empty($ej->fecha_aprobacion);
$conOficio = !empty($ej->oficio_archivo);
?>
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-6); border-top:4px solid #6366F1;">
    <div class="sig-card__head">
        <div class="sig-card__title">
            <i class="bi bi-clipboard-check" style="color:#6366F1;"></i> Solicitud y aprobación
        </div>
        <span style="font-size:11px;color:var(--text-tertiary);">
            El oficio lo redacta quien solicita; aquí se archiva
        </span>
    </div>
    <div class="sig-card__body" style="padding:var(--sp-4);">
        <div class="row g-4">

            <!-- Quién la pidió -->
            <div class="col-md-4">
                <div style="font-size:11px;font-weight:700;color:var(--text-tertiary);text-transform:uppercase;margin-bottom:4px;">
                    Origen
                </div>
                <div style="font-size:14px;font-weight:700;">
                    <?php echo htmlspecialchars($ej->origen ?? 'Particular'); ?>
                </div>
                <?php if ($esInst): ?>
                    <div style="font-size:13px;color:var(--text-secondary);margin-top:2px;">
                        <?php echo htmlspecialchars($ej->institucion_nombre ?: '—'); ?>
                    </div>
                <?php else: ?>
                    <div style="font-size:12px;color:var(--text-tertiary);margin-top:2px;">
                        Público general: no hay institución solicitante.
                    </div>
                <?php endif; ?>
            </div>

            <!-- El oficio recibido -->
            <div class="col-md-4" style="border-left:1px solid var(--border-subtle);padding-left:var(--sp-4);">
                <div style="font-size:11px;font-weight:700;color:var(--text-tertiary);text-transform:uppercase;margin-bottom:6px;">
                    Oficio de solicitud
                </div>
                <?php if ($conOficio): ?>
                    <div style="display:flex;align-items:center;gap:var(--sp-2);flex-wrap:wrap;">
                        <a href="<?php echo URL_ROOT; ?>/descarga/oficioRuta/<?php echo (int)$ej->id; ?>"
                           target="_blank" class="btn-sig btn-sig--ghost btn-sig--sm">
                            <i class="bi bi-file-earmark-text"></i> Ver el oficio
                        </a>
                        <form method="POST" action="<?php echo URL_ROOT; ?>/rutas/quitarOficioSolicitud"
                              style="display:inline;margin:0;">
                            <input type="hidden" name="id" value="<?php echo (int)$ej->id; ?>">
                            <button type="submit" class="row-action row-action--del" title="Quitar el oficio">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </form>
                    </div>
                    <div style="font-size:11px;color:var(--text-tertiary);margin-top:4px;word-break:break-all;">
                        <?php echo htmlspecialchars($ej->oficio_original ?: ''); ?>
                    </div>
                <?php else: ?>
                    <form method="POST" action="<?php echo URL_ROOT; ?>/rutas/subirOficioSolicitud"
                          enctype="multipart/form-data" style="margin:0;">
                        <input type="hidden" name="id" value="<?php echo (int)$ej->id; ?>">
                        <input type="file" name="oficio" class="sig-input" accept=".pdf,.jpg,.jpeg,.png" required
                               style="font-size:12px;padding:4px;">
                        <button type="submit" class="btn-sig btn-sig--ghost btn-sig--sm" style="margin-top:var(--sp-2);">
                            <i class="bi bi-upload"></i> Archivar oficio
                        </button>
                        <div style="font-size:11px;color:var(--text-tertiary);margin-top:4px;">
                            PDF, JPG o PNG · máx. 5 MB
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <!-- El visto bueno -->
            <div class="col-md-4" style="border-left:1px solid var(--border-subtle);padding-left:var(--sp-4);">
                <div style="font-size:11px;font-weight:700;color:var(--text-tertiary);text-transform:uppercase;margin-bottom:6px;">
                    Aprobación
                </div>
                <?php if ($aprobada): ?>
                    <div style="font-size:14px;font-weight:700;color:var(--success-600);">
                        <i class="bi bi-check2-circle"></i> Aprobada
                    </div>
                    <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">
                        <?php echo date('d/m/Y', strtotime($ej->fecha_aprobacion)); ?>
                        <?php if (!empty($data['aprobada_por'])): ?>
                            · <?php echo htmlspecialchars($data['aprobada_por']); ?>
                        <?php endif; ?>
                    </div>
                <?php elseif (!sigtur_es_admin()): ?>
                    <div style="font-size:14px;font-weight:700;color:var(--warning-600);">
                        <i class="bi bi-hourglass-split"></i> Pendiente de aprobación
                    </div>
                    <div style="font-size:11px;color:var(--text-tertiary);margin-top:4px;">
                        La aprueba la <strong>Presidencia</strong> (R-13) y la registra el <strong>Administrador</strong>.
                    </div>
                <?php else: ?>
                    <form method="POST" action="<?php echo URL_ROOT; ?>/rutas/aprobarSalida" style="margin:0;">
                        <input type="hidden" name="id" value="<?php echo (int)$ej->id; ?>">
                        <button type="submit" class="btn-sig btn-sig--ghost btn-sig--sm">
                            <i class="bi bi-patch-check"></i> Registrar aprobación
                        </button>
                    </form>
                    <div style="font-size:11px;color:var(--text-tertiary);margin-top:4px;">
                        La salida la aprueba la <strong>Presidencia</strong> (R-13). Queda con fecha
                        y con quién la registró.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ── Participantes ── -->
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-6); border-top:4px solid var(--teal-500);">
    <div class="sig-card__head" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:var(--sp-3);">
        <div style="display:flex; align-items:center; gap:var(--sp-3);">
            <div class="sig-card__title">
                <i class="bi bi-people" style="color:var(--teal-500);"></i> Participantes
            </div>
            <?php if (!empty($data['participantes'])): ?>
            <button type="button" id="btn_asistencia_masiva_ruta" class="btn-sig btn-sig--ghost btn-sig--sm"
                    data-ruta="<?php echo $data['ejecucion']->id; ?>">
                <i class="bi bi-check2-all"></i> Marcar todos asistieron
            </button>
            <?php endif; ?>
        </div>
        <?php
        $inscritos  = count($data['participantes'] ?? []);
        $cupo       = $data['ejecucion']->cupo_maximo ?? 0;
        $porcentaje = ($cupo > 0) ? round(($inscritos / $cupo) * 100) : 0;
        ?>
        <div class="text-end">
            <div style="font-size:12px; font-weight:700; color:var(--text-primary);">
                <?php echo $inscritos; ?> / <?php echo $cupo; ?>
                <span style="color:var(--text-tertiary); font-weight:500;">(<?php echo $porcentaje; ?>%)</span>
            </div>
            <div style="height:4px; width:100px; background:var(--bg-muted); border-radius:2px; margin-top:4px; overflow:hidden;">
                <div style="height:100%; width:<?php echo min($porcentaje,100); ?>%; background:var(--teal-500);"></div>
            </div>
            <?php
            // T-I (mig. 079): el cupo que el cliente maneja es por DÍA (R-28),
            // no por salida: pueden coincidir dos grupos en la misma fecha.
            $topeDia = RutaEjecucion::cupoDiario();
            if ($topeDia > 0):
                $delDia  = (int)($data['personas_del_dia'] ?? 0);
                $excedeD = $delDia > $topeDia;
            ?>
            <div style="font-size:11px;margin-top:4px;color:<?php echo $excedeD ? 'var(--danger)' : 'var(--text-tertiary)'; ?>;"
                 title="Cupo diario configurable en Configuración del sistema">
                <i class="bi bi-calendar-check"></i>
                <?php echo $delDia; ?> de <?php echo $topeDia; ?> personas ese día
                <?php if ($excedeD): ?>· <strong>por encima del cupo</strong><?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="sig-table-wrap ruta-participantes" data-tabla-buscable data-por-pagina="50" data-buscar-placeholder="Buscar participante ya inscrito por nombre o cédula…">
        <table class="sig-table">
            <thead>
                <tr>
                    <th>Cédula / ID</th>
                    <th>Nombre Completo</th>
                    <th>Teléfono</th>
                    <th class="text-center">Asistencia</th>
                    <th class="col-actions">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($data['participantes'])): ?>
                    <tr><td colspan="5" class="sig-table-empty">No hay participantes registrados aún.</td></tr>
                <?php else: ?>
                    <?php foreach ($data['participantes'] as $p): ?>
                        <?php $esLibre = empty($p->id_persona); ?>
                        <tr>
                            <td class="cell-id" data-label="Cédula / ID">
                                <?php if ($esLibre): ?>
                                    <?php echo $p->cedula_libre ? htmlspecialchars($p->cedula_libre) : '<em style="color:var(--text-tertiary);">Sin cédula</em>'; ?>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($p->cedula ?? '—'); ?>
                                <?php endif; ?>
                            </td>
                            <td class="cell-strong" data-label="Nombre">
                                <?php if ($esLibre): ?>
                                    <?php echo htmlspecialchars(trim(($p->nombre_libre ?? '') . ' ' . ($p->apellido_libre ?? ''))); ?>
                                    <span class="sig-badge sig-badge--neutral" style="font-size:10px; margin-left:4px;">Niño/a</span>
                                <?php else: ?>
                                    <?php echo htmlspecialchars(($p->nombre ?? '') . ' ' . ($p->apellido ?? '')); ?>
                                <?php endif; ?>
                            </td>
                            <td data-label="Teléfono"><?php echo $esLibre ? '—' : htmlspecialchars($p->telefono ?? '—'); ?></td>
                            <td class="text-center" data-label="Asistencia">
                                <button type="button"
                                    class="btn-asistencia-ruta <?php echo $p->asistio ? 'is-asistio' : 'is-pendiente'; ?>"
                                    data-id="<?php echo $p->id; ?>"
                                    data-asistio="<?php echo $p->asistio ? '1' : '0'; ?>"
                                    title="Clic para cambiar asistencia">
                                    <i class="bi <?php echo $p->asistio ? 'bi-check-circle-fill' : 'bi-circle'; ?>"></i>
                                    <span><?php echo $p->asistio ? 'Asistió' : 'Pendiente'; ?></span>
                                </button>
                            </td>
                            <td class="col-actions" data-label="Acciones">
                                <a href="<?php echo URL_ROOT; ?>/rutas/desinscribir/<?php echo $p->id; ?>"
                                   class="row-action row-action--del delete-btn" title="Quitar participante">
                                    <i class="bi bi-person-dash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── Oficios Emitidos ── -->
<?php if (!empty($data['oficiosEmitidos'])): ?>
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-6); border-top:3px solid #6366F1;">
    <div class="sig-card__head" style="background:rgba(99,102,241,.04); border-bottom:1px solid var(--border-subtle);">
        <div class="sig-card__title">
            <i class="bi bi-envelope-paper-fill" style="color:#6366F1;"></i> Oficios Emitidos
        </div>
        <a href="<?php echo URL_ROOT; ?>/rutas/oficio/<?php echo $data['ejecucion']->id; ?>" class="btn-sig btn-sig--ghost btn-sig--sm">
            <i class="bi bi-plus-lg"></i> Nuevo oficio
        </a>
    </div>
    <div class="sig-table-wrap">
        <table class="sig-table">
            <thead>
                <tr>
                    <th style="width:110px;">N° Oficio</th>
                    <th style="width:100px;">Fecha</th>
                    <th>Dirigido a</th>
                    <th>Cargo / Institución</th>
                    <th>Asunto</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data['oficiosEmitidos'] as $of): ?>
                <tr>
                    <td class="cell-id" style="font-family:var(--font-mono); font-weight:700; color:#6366F1;">
                        <?php echo htmlspecialchars($of->numero ?? '—'); ?>
                    </td>
                    <td style="font-size:12px; color:var(--text-secondary);">
                        <?php echo $of->fecha ? date('d/m/Y', strtotime($of->fecha)) : '—'; ?>
                    </td>
                    <td class="cell-strong"><?php echo htmlspecialchars($of->destinatario_nombre ?? '—'); ?></td>
                    <td style="font-size:12px; color:var(--text-secondary);"><?php echo htmlspecialchars($of->destinatario_cargo ?? '—'); ?></td>
                    <td style="font-size:12px; color:var(--text-secondary);"><?php echo htmlspecialchars($of->asunto ?? '—'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:var(--sp-4);" class="anim-slide-up">
    <div style="font-size:12px; color:var(--text-tertiary);">
        <i class="bi bi-envelope-paper" style="color:#6366F1;"></i>
        No se ha generado ningún oficio para esta ruta.
    </div>
    <a href="<?php echo URL_ROOT; ?>/rutas/oficio/<?php echo $data['ejecucion']->id; ?>" class="btn-sig btn-sig--ghost btn-sig--sm">
        <i class="bi bi-envelope-paper"></i> Generar oficio
    </a>
</div>
<?php endif; ?>

<!-- ── Cobro de la salida (T-C, R-36…R-42) ───────────────────────────────── -->
<?php
// R-40: «sí debe llevar el cobro y lo cancelado». La tarifa y la tasa están
// CONGELADAS en la salida (R-36): si mañana sube el dólar, lo de esta semana no
// se mueve. Lo de abajo solo lee ese estado de cuenta.
$ct   = $data['cuenta'];
$sug  = $data['sug_tarifa'] ?? ['tarifa' => null, 'motivo' => null];
$ejc  = $data['ejecucion'];
$abrt = ($ejc->estado ?? '') === RutaEjecucion::EST_PROGRAMADO;
$bs   = fn($n) => number_format((float)$n, 2, ',', '.');
?>
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-6); border-top:4px solid #16A34A;">
    <div class="sig-card__head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:var(--sp-3);">
        <div style="display:flex;align-items:center;gap:var(--sp-3);flex-wrap:wrap;">
            <div class="sig-card__title"><i class="bi bi-cash-coin" style="color:#16A34A;"></i> Cobro</div>
            <?php if ($ct['exonerada']): ?>
                <span class="sig-badge sig-badge--sm sig-badge--info"><i class="bi bi-patch-check"></i> Exonerada</span>
            <?php elseif ($ct['solvente']): ?>
                <span class="sig-badge sig-badge--sm sig-badge--success"><i class="bi bi-check2-circle"></i> Solvente</span>
            <?php elseif ($ct['vencido']): ?>
                <span class="sig-badge sig-badge--sm sig-badge--danger"><i class="bi bi-exclamation-triangle"></i> Pago vencido</span>
            <?php elseif (($ct['esperado_bs'] ?? 0) > 0): ?>
                <span class="sig-badge sig-badge--sm sig-badge--warning"><i class="bi bi-hourglass"></i> Por cobrar</span>
            <?php endif; ?>
        </div>
        <?php if ($abrt): ?>
        <div style="display:flex;gap:var(--sp-2);">
            <?php if (!$ct['exonerada']): ?>
                <button type="button" class="btn-sig btn-sig--ghost btn-sig--sm"
                        data-bs-toggle="modal" data-bs-target="#modalCondiciones">
                    <i class="bi bi-sliders"></i> Condiciones
                </button>
                <button type="button" class="btn-sig btn-sig--primary btn-sig--sm" style="background:#16A34A;"
                        data-bs-toggle="modal" data-bs-target="#modalPago">
                    <i class="bi bi-plus-lg"></i> Registrar pago
                </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="sig-card__body" style="padding:var(--sp-4);">
        <?php if ($ct['exonerada']): ?>
            <div style="font-size:13px;">
                <strong><i class="bi bi-patch-check" style="color:var(--brand-600);"></i> Esta salida no se cobra.</strong>
                <?php echo htmlspecialchars($ejc->motivo_exoneracion ?? ''); ?>
                <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">
                    Registrada el <?php echo $ejc->fecha_exoneracion ? date('d/m/Y', strtotime($ejc->fecha_exoneracion)) : '—'; ?>.
                    Quien autoriza es la <strong>Presidencia</strong> (R-42).
                </div>
                <?php if ($abrt && sigtur_es_admin()): ?>
                <form method="POST" action="<?php echo URL_ROOT; ?>/rutas/exonerarSalida" style="margin-top:var(--sp-3);">
                    <input type="hidden" name="id" value="<?php echo (int)$ejc->id; ?>">
                    <input type="hidden" name="accion" value="quitar">
                    <button type="submit" class="btn-sig btn-sig--ghost btn-sig--sm">
                        <i class="bi bi-x-lg"></i> Quitar la exoneración
                    </button>
                </form>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <div class="row g-4">
                <div class="col-md-8">
                    <div style="display:flex;gap:var(--sp-5);flex-wrap:wrap;">
                        <div>
                            <span style="font-size:11px;font-weight:700;color:var(--text-tertiary);text-transform:uppercase;">Tarifa</span>
                            <div style="font-size:18px;font-weight:800;">
                                <?php echo $ct['tarifa_usd'] !== null ? '$ ' . number_format($ct['tarifa_usd'], 2) : '—'; ?>
                                <span style="font-size:11px;font-weight:500;color:var(--text-tertiary);">/persona</span>
                            </div>
                        </div>
                        <div>
                            <span style="font-size:11px;font-weight:700;color:var(--text-tertiary);text-transform:uppercase;">Tasa congelada</span>
                            <div style="font-size:18px;font-weight:800;">
                                <?php echo $ct['tasa'] !== null ? $bs($ct['tasa']) : '—'; ?>
                                <span style="font-size:11px;font-weight:500;color:var(--text-tertiary);">Bs/$</span>
                            </div>
                        </div>
                        <div>
                            <span style="font-size:11px;font-weight:700;color:var(--text-tertiary);text-transform:uppercase;">Esperado</span>
                            <div style="font-size:18px;font-weight:800;">
                                <?php echo $ct['esperado_bs'] !== null ? 'Bs ' . $bs($ct['esperado_bs']) : '—'; ?>
                            </div>
                            <?php if ($ct['esperado_bs'] !== null): ?>
                            <span style="font-size:10.5px;color:var(--text-tertiary);">
                                <?php echo $ct['personas']; ?> participante(s)
                            </span>
                            <?php endif; ?>
                        </div>
                        <div style="border-left:2px solid var(--border-subtle);padding-left:var(--sp-5);">
                            <span style="font-size:11px;font-weight:700;color:var(--text-tertiary);text-transform:uppercase;">Cobrado</span>
                            <div style="font-size:20px;font-weight:800;color:var(--success-600);">Bs <?php echo $bs($ct['cobrado_bs']); ?></div>
                            <?php if ($ct['saldo_bs'] !== null && $ct['saldo_bs'] > 0.005): ?>
                            <span style="font-size:10.5px;color:var(--danger-600);font-weight:700;">
                                Falta Bs <?php echo $bs($ct['saldo_bs']); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-4" style="font-size:12px;color:var(--text-secondary);">
                    <?php if (!empty($ejc->fecha_tope_pago)): ?>
                        <div>
                            <i class="bi bi-calendar-x" style="color:<?php echo $ct['vencido'] ? 'var(--danger-600)' : 'var(--text-tertiary)'; ?>;"></i>
                            Fecha tope de pago: <strong><?php echo date('d/m/Y', strtotime($ejc->fecha_tope_pago)); ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($sug['motivo'])): ?>
                        <div style="margin-top:4px;color:var(--text-tertiary);font-size:11.5px;">
                            <i class="bi bi-info-circle"></i> <?php echo htmlspecialchars($sug['motivo']); ?>
                        </div>
                    <?php endif; ?>
                    <?php // Un recorrido gratuito (o exonerado por regla) no tiene tarifa que fijar:
                          // sin esta condición salían a la vez «es gratuito» y «falta fijar la tarifa».
                          $sinCobro = isset($sug['tarifa']) && (float)$sug['tarifa'] === 0.0; ?>
                    <?php if ($abrt && $ct['tarifa_usd'] === null && !$sinCobro): ?>
                        <div style="margin-top:6px;color:var(--warning-600);font-size:11.5px;">
                            <i class="bi bi-exclamation-triangle"></i>
                            Todavía no se fijó la tarifa de esta salida.
                        </div>
                    <?php endif; ?>
                    <?php if ($abrt && sigtur_es_admin()): ?>
                    <button type="button" class="btn-sig btn-sig--ghost btn-sig--sm" style="margin-top:var(--sp-2);"
                            data-bs-toggle="modal" data-bs-target="#modalExonerar">
                        <i class="bi bi-patch-check"></i> Exonerar
                    </button>
                    <?php elseif ($abrt): ?>
                    <div style="margin-top:var(--sp-2);font-size:11px;color:var(--text-tertiary);">
                        Para exonerarla, el <strong>Administrador</strong> registra la autorización de la Presidencia.
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Los pagos -->
            <?php if (!empty($data['pagos'])): ?>
            <div class="sig-table-wrap" data-no-export style="margin-top:var(--sp-4);">
                <table class="sig-table">
                    <thead>
                        <tr><th>Fecha</th><th>Forma</th><th class="text-end">Monto</th>
                            <th>Referencia / Acta</th><th>Pagador</th><th class="col-actions"></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['pagos'] as $pg): $anu = !empty($pg->anulado); ?>
                        <tr style="<?php echo $anu ? 'opacity:.5;' : ''; ?>">
                            <td style="font-size:12px;"><?php echo date('d/m/Y', strtotime($pg->fecha)); ?></td>
                            <td style="font-size:12px;"><?php echo htmlspecialchars($pg->forma); ?></td>
                            <td class="text-end" style="font-weight:700;<?php echo $anu ? 'text-decoration:line-through;' : ''; ?>">
                                Bs <?php echo $bs($pg->monto_bs); ?>
                                <?php if ($pg->monto_usd !== null): ?>
                                    <br><span style="font-size:10.5px;font-weight:500;color:var(--text-tertiary);">
                                        $ <?php echo number_format((float)$pg->monto_usd, 2); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:12px;">
                                <?php if (!empty($pg->acta_numero)): ?>
                                    <a href="<?php echo URL_ROOT; ?>/rutas/actaPago/<?php echo (int)$pg->id; ?>" target="_blank"
                                       style="font-family:var(--font-mono);font-weight:700;">
                                        <?php echo htmlspecialchars($pg->acta_numero); ?>
                                    </a>
                                <?php elseif (!empty($pg->referencia)): ?>
                                    <span style="font-family:var(--font-mono);"><?php echo htmlspecialchars($pg->referencia); ?></span>
                                <?php else: ?>—<?php endif; ?>
                                <?php if (!empty($pg->comprobante_archivo)): ?>
                                    <br><a href="<?php echo URL_ROOT; ?>/descarga/comprobantePago/<?php echo (int)$pg->id; ?>"
                                           target="_blank" style="font-size:11px;">
                                        <i class="bi bi-paperclip"></i> comprobante
                                    </a>
                                <?php elseif ($abrt && !$anu): ?>
                                    <form method="POST" action="<?php echo URL_ROOT; ?>/rutas/subirComprobante"
                                          enctype="multipart/form-data" style="margin:2px 0 0;display:flex;gap:4px;align-items:center;">
                                        <input type="hidden" name="id" value="<?php echo (int)$pg->id; ?>">
                                        <input type="hidden" name="id_ejecucion" value="<?php echo (int)$ejc->id; ?>">
                                        <input type="file" name="comprobante" accept=".pdf,.jpg,.jpeg,.png" required
                                               style="font-size:10px;max-width:140px;">
                                        <button type="submit" class="row-action" title="Adjuntar comprobante">
                                            <i class="bi bi-upload"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:12px;color:var(--text-secondary);">
                                <?php echo htmlspecialchars($pg->pagador_nombre ?: '—'); ?>
                                <?php if ($anu): ?>
                                    <br><span style="font-size:11px;color:var(--danger-600);">
                                        Anulado: <?php echo htmlspecialchars($pg->motivo_anulacion); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="col-actions">
                                <?php if (!$anu && $abrt): ?>
                                <button type="button" class="row-action row-action--del js-anular-pago"
                                        data-id="<?php echo (int)$pg->id; ?>" title="Anular el pago">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <p style="font-size:12.5px;color:var(--text-tertiary);margin:var(--sp-4) 0 0;">
                    Todavía no hay pagos registrados.
                    <?php if (($ct['esperado_bs'] ?? 0) > 0): ?>
                        El pago es <strong>anticipado</strong> (R-38).
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php if ($abrt): ?>
<!-- Modal: condiciones de cobro -->
<div class="modal fade" id="modalCondiciones" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/rutas/fijarCobro" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-sliders"></i> Condiciones de cobro</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" value="<?php echo (int)$ejc->id; ?>">
                <div style="padding:var(--sp-3);background:var(--bg-muted-subtle);border-radius:8px;font-size:12.5px;margin-bottom:var(--sp-4);">
                    La tarifa y la tasa quedan <strong>congeladas en esta salida</strong>: si después cambia
                    el precio del catálogo o sube el dólar, lo cobrado aquí no se mueve.
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="co_tarifa">Tarifa por persona (USD)</label>
                            <input type="number" name="tarifa_usd" id="co_tarifa" class="sig-input" min="0" step="0.01"
                                   value="<?php echo $ejc->tarifa_usd !== null ? (float)$ejc->tarifa_usd : ($sug['tarifa'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="co_tasa">Tasa (Bs por $)</label>
                            <div style="display:flex;gap:4px;">
                                <input type="number" name="tasa_cambio" id="co_tasa" class="sig-input" min="0" step="0.0001"
                                       value="<?php echo $ejc->tasa_cambio !== null ? (float)$ejc->tasa_cambio : ''; ?>">
                                <button type="button" class="btn-sig btn-sig--ghost btn-sig--sm" id="btnTasaBcv"
                                        title="Consultar la tasa del BCV">
                                    <i class="bi bi-cloud-download"></i>
                                </button>
                            </div>
                            <small id="co_tasa_msg" style="font-size:11px;color:var(--text-tertiary);"></small>
                        </div>
                    </div>
                    <input type="hidden" name="tasa_fecha" id="co_tasa_fecha"
                           value="<?php echo $ejc->tasa_fecha ?? ''; ?>">
                    <div class="col-12">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="co_tope">Fecha tope de pago</label>
                            <input type="date" name="fecha_tope_pago" id="co_tope" class="sig-input"
                                   max="<?php echo htmlspecialchars($ejc->fecha); ?>"
                                   value="<?php echo $ejc->fecha_tope_pago ?? ''; ?>">
                            <small style="color:var(--text-tertiary);font-size:11px;">
                                R-38: el pago es anticipado — «se les tiene una fecha para cancelar y poder
                                planificar la salida».
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: registrar pago -->
<div class="modal fade" id="modalPago" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="<?php echo URL_ROOT; ?>/rutas/registrarPago" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cash-coin"></i> Registrar pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_ejecucion" value="<?php echo (int)$ejc->id; ?>">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="pg_forma">Forma de pago <span class="req">*</span></label>
                            <select name="forma" id="pg_forma" class="sig-select" required>
                                <?php foreach (PagoRuta::FORMAS as $f): ?>
                                    <option value="<?php echo $f; ?>"><?php echo $f; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="pg_monto">Monto en bolívares <span class="req">*</span></label>
                            <input type="number" name="monto_bs" id="pg_monto" class="sig-input" min="0.01" step="0.01" required
                                   value="<?php echo $ct['saldo_bs'] !== null && $ct['saldo_bs'] > 0 ? $ct['saldo_bs'] : ''; ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="pg_fecha">Fecha</label>
                            <input type="date" name="fecha" id="pg_fecha" class="sig-input"
                                   value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="col-md-4" id="pg_box_ref">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="pg_ref">N° de referencia</label>
                            <input type="text" name="referencia" id="pg_ref" class="sig-input" placeholder="De la transferencia">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="pg_tasa">Tasa aplicada (Bs por $)</label>
                            <input type="number" name="tasa_aplicada" id="pg_tasa" class="sig-input" min="0" step="0.0001"
                                   value="<?php echo $ejc->tasa_cambio !== null ? (float)$ejc->tasa_cambio : ''; ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="pg_personas">Personas que cubre</label>
                            <input type="number" name="personas" id="pg_personas" class="sig-input" min="1">
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="pg_pagador">Quién paga</label>
                            <input type="text" name="pagador_nombre" id="pg_pagador" class="sig-input" data-nombre-libre
                                   placeholder="Nombre del representante o la institución">
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="pg_cedula">Cédula / RIF</label>
                            <input type="text" name="pagador_cedula" id="pg_cedula" class="sig-input">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="pg_obs">Observaciones</label>
                            <input type="text" name="observaciones" id="pg_obs" class="sig-input">
                        </div>
                    </div>
                </div>
                <div id="pg_aviso_acta" style="margin-top:var(--sp-3);padding:var(--sp-3);background:rgba(22,163,74,.08);border-radius:8px;font-size:12px;display:none;">
                    <i class="bi bi-file-earmark-text"></i>
                    Al ser en efectivo, el sistema numera un <strong>acta de pago</strong> que podrá
                    imprimir como respaldo (R-39).
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary" style="background:#16A34A;">Registrar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: exonerar -->
<div class="modal fade" id="modalExonerar" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/rutas/exonerarSalida" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-patch-check"></i> Exonerar del pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" value="<?php echo (int)$ejc->id; ?>">
                <div style="padding:var(--sp-3);background:var(--bg-muted-subtle);border-radius:8px;font-size:12.5px;margin-bottom:var(--sp-4);">
                    Quien autoriza una exoneración es la <strong>Presidencia</strong> (R-42). El sistema
                    no decide: deja constancia de <strong>por qué</strong> y de quién lo asentó.
                </div>
                <div class="sig-field" style="margin:0;">
                    <label class="sig-field__label" for="ex_motivo">Motivo y autorización <span class="req">*</span></label>
                    <textarea name="motivo" id="ex_motivo" class="sig-input" rows="3" required
                              placeholder="Ej: institución pública, autorizado por la Presidenta el 12/09"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary">Registrar exoneración</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: anular un pago -->
<div class="modal fade" id="modalAnularPago" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/rutas/anularPago" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-x-octagon"></i> Anular el pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="ap_id">
                <input type="hidden" name="id_ejecucion" value="<?php echo (int)$ejc->id; ?>">
                <div style="padding:var(--sp-3);background:var(--bg-muted-subtle);border-radius:8px;font-size:12.5px;margin-bottom:var(--sp-4);">
                    El pago <strong>no se borra</strong>: es dinero. Queda con su motivo y deja de sumar
                    al total cobrado.
                </div>
                <div class="sig-field" style="margin:0;">
                    <label class="sig-field__label" for="ap_motivo">¿Por qué se anula? <span class="req">*</span></label>
                    <textarea name="motivo" id="ap_motivo" class="sig-input" rows="3" required
                              placeholder="Ej: la transferencia fue rechazada; se registró dos veces"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary" style="background:var(--danger-600);">Anular</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    // La referencia solo aplica a transferencia; el acta, solo a efectivo (R-39).
    var forma = document.getElementById('pg_forma');
    function pintarForma() {
        var v = forma.value;
        document.getElementById('pg_box_ref').style.display = (v === 'Transferencia') ? 'block' : 'none';
        document.getElementById('pg_ref').required = (v === 'Transferencia');
        document.getElementById('pg_aviso_acta').style.display = (v === 'Efectivo') ? 'block' : 'none';
    }
    if (forma) { forma.addEventListener('change', pintarForma); pintarForma(); }

    document.addEventListener('click', function (e) {
        var b = e.target.closest('.js-anular-pago');
        if (!b) return;
        document.getElementById('ap_id').value = b.dataset.id;
        new bootstrap.Modal(document.getElementById('modalAnularPago')).show();
    });

    // La tasa del BCV es una SUGERENCIA: si falla, se carga a mano y no se
    // bloquea nada (mismo criterio que en la nómina, mig. 074).
    var btn = document.getElementById('btnTasaBcv');
    if (btn) btn.addEventListener('click', function () {
        var msg = document.getElementById('co_tasa_msg');
        btn.disabled = true; msg.textContent = 'Consultando al BCV…';
        fetch('<?php echo URL_ROOT; ?>/rutas/tasaBcv')
            .then(function (r) { return r.json(); })
            .then(function (res) {
                btn.disabled = false;
                if (res.ok) {
                    document.getElementById('co_tasa').value = res.tasa;
                    document.getElementById('co_tasa_fecha').value = res.fecha_valor || '';
                    msg.textContent = 'BCV: ' + res.tasa + (res.fecha_valor ? ' (valor ' + res.fecha_valor + ')' : '');
                } else {
                    msg.textContent = 'No se pudo consultar. Cárguela a mano.';
                }
            })
            .catch(function () {
                btn.disabled = false;
                msg.textContent = 'No se pudo consultar. Cárguela a mano.';
            });
    });
})();
</script>
<?php endif; ?>

<!-- ── Personal de IMATUR en la salida (R-31/R-33) ───────────────────────── -->
<?php
// R-31: «siempre encabeza un empleado de IMATUR» — por eso el encargado es uno
// solo. R-33: «7-8 niños por guía», y quieren que quede registrado quiénes
// fueron. El sistema sugiere cuántos hacen falta; no lo impone, porque el propio
// cliente dijo que «depende de la cantidad de guías disponibles».
$eqp      = $data['empleadosSalida'] ?? [];
$sugeridos = (int)($data['guias_sugeridos'] ?? 0);
$abierta  = ($data['ejecucion']->estado ?? '') === RutaEjecucion::EST_PROGRAMADO;
?>
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-6); border-top:4px solid #6366F1;">
    <div class="sig-card__head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:var(--sp-3);">
        <div class="sig-card__title">
            <i class="bi bi-person-badge" style="color:#6366F1;"></i>
            Personal de IMATUR (<?php echo count($eqp); ?>)
        </div>
        <div style="display:flex;align-items:center;gap:var(--sp-3);">
            <?php if ($sugeridos > 0): ?>
                <span style="font-size:11.5px;color:<?php echo count($eqp) < $sugeridos ? 'var(--warning-600)' : 'var(--text-tertiary)'; ?>;"
                      title="R-33: 7-8 participantes por guía. Es una sugerencia, no un límite.">
                    <i class="bi bi-people"></i>
                    Sugerido para este grupo: <strong><?php echo $sugeridos; ?></strong>
                </span>
            <?php endif; ?>
            <?php if ($abierta): ?>
            <button type="button" class="btn-sig btn-sig--ghost btn-sig--sm"
                    data-bs-toggle="modal" data-bs-target="#modalEquipo">
                <i class="bi bi-person-plus"></i> Asignar
            </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="sig-table-wrap" data-no-export>
        <table class="sig-table">
            <thead><tr><th>Trabajador</th><th>Cargo</th><th>Rol en la salida</th><th class="col-actions"></th></tr></thead>
            <tbody>
            <?php if (empty($eqp)): ?>
                <tr><td colspan="4" class="sig-table-empty">
                    Todavía no hay personal asignado. La salida siempre va encabezada por un
                    trabajador de IMATUR (R-31), y sin encargado la Ficha Institucional sale con esa
                    casilla en blanco.
                </td></tr>
            <?php else: foreach ($eqp as $em): ?>
                <tr>
                    <td class="cell-strong"><?php echo htmlspecialchars($em->nombre); ?></td>
                    <td style="font-size:12px;color:var(--text-secondary);"><?php echo htmlspecialchars($em->cargo ?: '—'); ?></td>
                    <td>
                        <?php if (!empty($em->es_encargado)): ?>
                            <span class="sig-badge sig-badge--sm sig-badge--brand"><i class="bi bi-star-fill"></i> Encargado</span>
                        <?php else: ?>
                            <span style="font-size:12px;color:var(--text-secondary);">Acompañante</span>
                        <?php endif; ?>
                    </td>
                    <td class="col-actions">
                        <?php if ($abierta): ?>
                        <form method="POST" action="<?php echo URL_ROOT; ?>/rutas/quitarEmpleadoSalida" style="display:inline;margin:0;">
                            <input type="hidden" name="id_ejecucion" value="<?php echo (int)$data['ejecucion']->id; ?>">
                            <input type="hidden" name="id" value="<?php echo (int)$em->id; ?>">
                            <button type="submit" class="row-action row-action--del" title="Quitar de la salida">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: asignar personal -->
<div class="modal fade" id="modalEquipo" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/rutas/agregarEmpleadoSalida" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Asignar personal a la salida</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_ejecucion" value="<?php echo (int)$data['ejecucion']->id; ?>">
                <div class="sig-field mb-4">
                    <label class="sig-field__label" for="eq_empleado">Trabajador <span class="req">*</span></label>
                    <select name="id_empleado" id="eq_empleado" class="sig-select js-search" required>
                        <option value="">— Seleccione —</option>
                        <?php foreach (($data['empleados'] ?? []) as $e): ?>
                            <option value="<?php echo (int)$e->id; ?>">
                                <?php echo htmlspecialchars(trim(($e->nombre ?? '') . ' ' . ($e->apellido ?? ''))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color:var(--text-tertiary);font-size:11px;">
                        R-34: normalmente son los de Promoción Turística, <strong>estén certificados o no</strong>.
                    </small>
                </div>
                <div style="padding:var(--sp-3);background:var(--bg-muted-subtle);border-radius:8px;">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="eq_encargado" name="es_encargado" value="1">
                        <label class="form-check-label" for="eq_encargado" style="font-size:13px;cursor:pointer;user-select:none;">
                            <i class="bi bi-star"></i> Es el <strong>encargado</strong> de la salida
                        </label>
                    </div>
                    <small style="color:var(--text-tertiary);font-size:11px;">
                        Hay uno solo (R-31). Si marca a otro, el anterior pasa a acompañante.
                        Es quien sale en la casilla «Encargado» de la Ficha Institucional.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary">Asignar</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Paradas ── -->
<?php
// T-F (R-10/R-18): el orden es el de ESTA salida. `RutaEjecucion::itinerario()`
// devuelve el del catálogo mientras nadie lo altere, y el propio en cuanto se
// reordena. Dos paradas no pueden compartir posición.
$ordenesPuntos = array_column((array)($data['puntos'] ?? []), 'orden');
$conteoOrden   = array_count_values(array_map('strval', $ordenesPuntos));
$duplicados    = array_keys(array_filter($conteoOrden, fn($c) => $c > 1));
sort($duplicados, SORT_NUMERIC);
$itinPropio = !empty($data['itin_propio']);
$salidaAbierta = ($data['ejecucion']->estado ?? '') === RutaEjecucion::EST_PROGRAMADO;
$idEjec = (int)$data['ejecucion']->id;
?>
<div class="sig-card anim-slide-up" style="margin-bottom:var(--sp-6);">
    <div class="sig-card__head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:var(--sp-3);">
        <div style="display:flex;align-items:center;gap:var(--sp-3);flex-wrap:wrap;">
            <div class="sig-card__title">
                <i class="bi bi-signpost-split" style="color:var(--teal-500);"></i>
                Itinerario de Paradas
            </div>
            <?php if ($itinPropio): ?>
                <span class="sig-badge sig-badge--sm sig-badge--info" title="Esta salida alteró el orden del catálogo">
                    <i class="bi bi-shuffle"></i> Orden propio de esta salida
                </span>
            <?php endif; ?>
        </div>
        <div style="display:flex;align-items:center;gap:var(--sp-3);">
            <span style="font-size:11px;color:var(--text-tertiary);">
                <?php echo count($data['puntos'] ?? []); ?> parada(s)
            </span>
            <?php if ($itinPropio && $salidaAbierta): ?>
            <form method="POST" action="<?php echo URL_ROOT; ?>/rutas/restablecerItinerario" style="margin:0;">
                <input type="hidden" name="id" value="<?php echo $idEjec; ?>">
                <button type="submit" class="btn-sig btn-sig--ghost btn-sig--sm" title="Volver al orden del catálogo">
                    <i class="bi bi-arrow-counterclockwise"></i> Restablecer
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($duplicados)): ?>
    <div style="padding:var(--sp-2) var(--sp-4); background:rgba(239,68,68,.07); border-bottom:1px solid rgba(239,68,68,.15); font-size:12px; color:var(--danger-700);">
        <i class="bi bi-exclamation-triangle-fill"></i>
        Existen paradas con órdenes duplicados (<?php echo implode(', ', $duplicados); ?>). Corríjalo antes de guardar.
    </div>
    <?php endif; ?>

    <?php if (empty($data['puntos'])): ?>
    <div style="padding:var(--sp-8); text-align:center; color:var(--text-tertiary);">
        <i class="bi bi-signpost" style="font-size:2rem; display:block; margin-bottom:var(--sp-3);"></i>
        <p style="font-size:13px; margin:0;">Esta ruta aún no tiene paradas definidas. Use "Agregar Parada" para crear el itinerario.</p>
    </div>
    <?php else: ?>

    <form method="POST" action="<?php echo URL_ROOT; ?>/rutas/guardarItinerario" id="formItinerario">
    <input type="hidden" name="id" value="<?php echo $idEjec; ?>">
    <div style="padding:var(--sp-4) var(--sp-5);" id="listaParadas">
        <?php foreach ($data['puntos'] as $i => $p):
            $esUltimo = ($i === count($data['puntos']) - 1);
            $tieneCoordenadas = $p->latitud && $p->longitud;
            $omitido = !empty($p->omitido);
        ?>
        <div class="parada-itin" data-punto="<?php echo (int)$p->id; ?>"
             style="display:flex; gap:var(--sp-4); <?php echo !$esUltimo ? 'padding-bottom:var(--sp-4);' : ''; ?> <?php echo $omitido ? 'opacity:.55;' : ''; ?>">
            <!-- Orden (timeline) -->
            <div style="display:flex; flex-direction:column; align-items:center; flex-shrink:0;">
                <div class="itin-bola" style="width:36px; height:36px; border-radius:50%; background:<?php echo $omitido ? 'var(--text-tertiary)' : 'var(--teal-500)'; ?>; color:white; display:grid; place-items:center; font-weight:800; font-size:14px; flex-shrink:0; box-shadow:0 2px 6px rgba(0,150,136,.25);">
                    <?php echo (int)($p->orden ?? $i + 1); ?>
                </div>
                <input type="hidden" name="it_orden[<?php echo (int)$p->id; ?>]" class="itin-orden" value="<?php echo (int)($p->orden ?? $i + 1); ?>">
                <?php if ($salidaAbierta): ?>
                <div style="display:flex;flex-direction:column;gap:2px;margin-top:6px;">
                    <button type="button" class="row-action itin-subir" title="Subir" style="width:26px;height:22px;">
                        <i class="bi bi-chevron-up"></i>
                    </button>
                    <button type="button" class="row-action itin-bajar" title="Bajar" style="width:26px;height:22px;">
                        <i class="bi bi-chevron-down"></i>
                    </button>
                </div>
                <?php endif; ?>
                <?php if (!$esUltimo): ?>
                <div style="width:2px; flex:1; background:linear-gradient(to bottom, var(--teal-300), var(--border-subtle)); margin:4px 0;"></div>
                <?php endif; ?>
            </div>

            <!-- Contenido -->
            <div style="flex:1; min-width:0; padding-bottom:<?php echo !$esUltimo?'var(--sp-2)':'0'; ?>;">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:var(--sp-3);">
                    <div style="min-width:0;">
                        <div style="font-weight:700; font-size:14px; color:var(--text-primary); margin-bottom:2px;">
                            <?php echo htmlspecialchars($p->nombre ?? ''); ?>
                            <?php if ($omitido): ?>
                                <span class="sig-badge sig-badge--sm sig-badge--neutral">No se hizo</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($p->descripcion)): ?>
                        <div style="font-size:13px; color:var(--text-secondary); margin-bottom:4px;">
                            <?php echo htmlspecialchars($p->descripcion); ?>
                        </div>
                        <?php endif; ?>

                        <!-- Quién custodia y quién guía (R-06/R-20/R-31) -->
                        <?php if (!empty($p->ente_custodio) || !empty($p->tiene_guia_externo)): ?>
                        <div style="display:flex;gap:var(--sp-2);flex-wrap:wrap;margin-bottom:4px;">
                            <?php if (!empty($p->ente_custodio)): ?>
                                <span class="act-chip" style="font-size:11px;" title="Hay que pedirle permiso de acceso (R-20)">
                                    <i class="bi bi-shield-lock"></i> <?php echo htmlspecialchars($p->ente_custodio); ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($p->tiene_guia_externo)): ?>
                                <span class="act-chip" style="font-size:11px;" title="El punto pone su propio guía (R-31)">
                                    <i class="bi bi-person-badge"></i> Guía del punto
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <?php if ($tieneCoordenadas): ?>
                        <div style="font-size:11px; color:var(--text-secondary); display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                            <span style="font-family:var(--font-mono);">
                                <i class="bi bi-geo-alt-fill" style="color:var(--teal-500);"></i>
                                <?php echo htmlspecialchars($p->latitud); ?>, <?php echo htmlspecialchars($p->longitud); ?>
                            </span>
                            <button type="button" class="btn-sig btn-sig--ghost btn-sig--sm" style="padding:1px 8px; font-size:10px; color:var(--teal-600);"
                                    onclick="verEnMapa(<?php echo (float)$p->latitud; ?>, <?php echo (float)$p->longitud; ?>, '<?php echo htmlspecialchars(addslashes($p->nombre ?? ''), ENT_QUOTES); ?>')">
                                <i class="bi bi-map"></i> Ver en mapa
                            </button>
                        </div>
                        <?php else: ?>
                        <div style="font-size:11px; color:var(--text-tertiary); font-style:italic;">
                            <i class="bi bi-geo"></i> Sin coordenadas registradas
                        </div>
                        <?php endif; ?>

                        <?php if ($salidaAbierta): ?>
                        <div style="display:flex;gap:var(--sp-3);align-items:center;flex-wrap:wrap;margin-top:6px;">
                            <label style="font-size:11.5px;color:var(--text-secondary);cursor:pointer;display:flex;align-items:center;gap:4px;">
                                <input type="checkbox" name="it_omitido[<?php echo (int)$p->id; ?>]" value="1" <?php echo $omitido ? 'checked' : ''; ?>>
                                No hacer esta parada
                            </label>
                            <input type="text" name="it_nota[<?php echo (int)$p->id; ?>]" class="sig-input"
                                   value="<?php echo htmlspecialchars($p->nota ?? ''); ?>"
                                   placeholder="Nota (ej: no dieron el permiso)"
                                   style="font-size:11.5px;padding:3px 8px;max-width:340px;">
                        </div>
                        <?php elseif (!empty($p->nota)): ?>
                        <div style="font-size:11.5px;color:var(--text-tertiary);margin-top:4px;">
                            <i class="bi bi-sticky"></i> <?php echo htmlspecialchars($p->nota); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div style="display:flex; gap:4px; flex-shrink:0;">
                        <button type="button" class="row-action row-action--edit" onclick='editarPunto(<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES); ?>)' title="Editar parada">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="<?php echo URL_ROOT; ?>/rutas/deletePunto/<?php echo (int)$p->id; ?>/<?php echo (int)$data['ruta']->id; ?>?volver=<?php echo $idEjec; ?>"
                           class="row-action row-action--del delete-btn" title="Eliminar parada">
                            <i class="bi bi-trash"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($salidaAbierta): ?>
    <div class="sig-card__body" style="padding:var(--sp-3) var(--sp-5);display:flex;justify-content:space-between;align-items:center;gap:var(--sp-3);flex-wrap:wrap;border-top:1px solid var(--border-subtle);">
        <span style="font-size:11.5px;color:var(--text-tertiary);">
            El orden del catálogo es el <strong>sugerido</strong> (R-18). Si dos grupos coinciden el
            mismo día, cámbielo aquí: solo afecta a <strong>esta salida</strong>.
        </span>
        <button type="submit" class="btn-sig btn-sig--primary btn-sig--sm" style="background:var(--teal-600);">
            <i class="bi bi-save"></i> Guardar itinerario
        </button>
    </div>
    <?php endif; ?>
    </form>

    <?php endif; ?>
</div>

<script>
// Reordenar sin librerías: los botones intercambian el número de orden con el
// vecino y mueven el nodo. El servidor vuelve a validar que no haya repetidos.
(function () {
    var lista = document.getElementById('listaParadas');
    if (!lista) return;

    function renumerar() {
        lista.querySelectorAll('.parada-itin').forEach(function (fila, i) {
            fila.querySelector('.itin-orden').value = i + 1;
            fila.querySelector('.itin-bola').textContent = i + 1;
        });
    }

    lista.addEventListener('click', function (e) {
        var sube = e.target.closest('.itin-subir');
        var baja = e.target.closest('.itin-bajar');
        if (!sube && !baja) return;
        var fila = (sube || baja).closest('.parada-itin');
        if (sube && fila.previousElementSibling) {
            lista.insertBefore(fila, fila.previousElementSibling);
        } else if (baja && fila.nextElementSibling) {
            lista.insertBefore(fila.nextElementSibling, fila);
        }
        renumerar();
    });
})();
</script>

<!-- ── Modal: reprogramar (R-16) ── -->
<div class="modal fade" id="modalReprogramar" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/rutas/reprogramar" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-repeat"></i> Reprogramar la salida</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" value="<?php echo (int)$data['ejecucion']->id; ?>">
                <div style="padding:var(--sp-3);background:var(--bg-muted-subtle);border-radius:8px;
                            font-size:12.5px;margin-bottom:var(--sp-4);">
                    Se crea una <strong>salida nueva</strong> con el mismo grupo, origen y cupo, enlazada a
                    ésta. La original <strong>no se modifica</strong>: queda en el histórico como no ejecutada.
                </div>
                <div class="row g-3">
                    <div class="col-7">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="repro_fecha">Fecha nueva <span class="req">*</span></label>
                            <input type="date" name="fecha" id="repro_fecha" class="sig-input" required
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="col-5">
                        <div class="sig-field" style="margin:0;">
                            <label class="sig-field__label" for="repro_hora">Hora</label>
                            <input type="time" name="hora" id="repro_hora" class="sig-input"
                                   value="<?php echo !empty($data['ejecucion']->hora) ? substr($data['ejecucion']->hora, 0, 5) : ''; ?>">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary">Reprogramar</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Modal: la salida no se ejecutó (R-14: el motivo es obligatorio) ── -->
<div class="modal fade" id="modalNoEjecutada" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/rutas/cambiarEstadoSalida" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-x-circle"></i> La salida no se ejecutó</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" value="<?php echo (int)$data['ejecucion']->id; ?>">
                <input type="hidden" name="estado" value="<?php echo RutaEjecucion::EST_NO_EJECUTADO; ?>">
                <div class="sig-field" style="margin:0;">
                    <label class="sig-field__label" for="motivo_no_ejec">
                        ¿Por qué no se ejecutó? <span class="req">*</span>
                    </label>
                    <textarea name="motivo" id="motivo_no_ejec" class="sig-input" rows="3" required
                              placeholder="Ej: lluvia, la institución canceló, no llegó el transporte…"></textarea>
                    <small style="color:var(--text-tertiary);font-size:11px;">
                        Queda en el histórico. Después puede reprogramarse: la salida nueva queda enlazada a esta.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn-sig btn-sig--primary" style="background:var(--danger-600);">
                    Registrar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ── Modal: Añadir Participante ── -->
<div class="modal fade" id="modalParticipante" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <form action="<?php echo URL_ROOT; ?>/rutas/inscribir" method="POST" class="modal-content" id="formInscribir">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Añadir Participante a la Ruta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="display:flex; flex-direction:column; gap:var(--sp-4);">
                <input type="hidden" name="id_ejecucion" value="<?php echo $data['ejecucion']->id; ?>">

                <?php
                // T-B (mig. 079): las condiciones son del RECORRIDO. Se muestran aquí
                // porque es el momento en que alguien decide si esta persona entra.
                $rt = $data['ruta'];
                $hayCond = ($rt->edad_min ?? null) !== null || ($rt->edad_max ?? null) !== null
                    || !empty($rt->restricciones);
                ?>
                <?php if ($hayCond): ?>
                <div style="padding:var(--sp-3);border-radius:8px;background:rgba(245,158,11,.10);border:1px solid rgba(245,158,11,.30);font-size:12.5px;">
                    <i class="bi bi-shield-exclamation" style="color:var(--warning);"></i>
                    <strong>Condiciones de «<?php echo htmlspecialchars($rt->nombre); ?>»:</strong>
                    <?php if (($rt->edad_min ?? null) !== null || ($rt->edad_max ?? null) !== null): ?>
                        <?php echo htmlspecialchars(Ruta::textoEdades($rt)); ?>.
                    <?php endif; ?>
                    <?php if (!empty($rt->restricciones)): ?>
                        <?php echo htmlspecialchars($rt->restricciones); ?>.
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Selector tipo de participante -->
                <div>
                    <label class="sig-field__label" id="seg_tipo_part_ruta_lbl" style="margin-bottom:6px;">Tipo de participante <span class="req">*</span></label>
                    <div id="seg_tipo_part_ruta" role="group" aria-labelledby="seg_tipo_part_ruta_lbl" style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="button" class="seg-tipo" data-libre="0" style="flex:1; min-width:170px; padding:12px; border-radius:8px; border:2px solid var(--border-subtle); background:var(--bg-muted); color:var(--text-secondary); font-weight:600; font-size:13px; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                            <i class="bi bi-person-vcard"></i> Adulto (con cédula)
                        </button>
                        <button type="button" class="seg-tipo" data-libre="1" style="flex:1; min-width:170px; padding:12px; border-radius:8px; border:2px solid var(--border-subtle); background:var(--bg-muted); color:var(--text-secondary); font-weight:600; font-size:13px; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                            <i class="bi bi-person-hearts"></i> Sin cédula (menor)
                        </button>
                    </div>
                    <input type="checkbox" id="part_es_libre" name="tipo_participante_libre" value="1" style="display:none;">
                </div>

                <!-- ═══ BLOQUE CON CÉDULA ═══════════════════════════════════ -->
                <div id="bloque_cedula_ruta">
                    <div class="sig-field" style="margin-bottom:var(--sp-2);">
                        <label class="sig-field__label" for="part_cedula">
                            Cédula del participante
                            <i class="bi bi-search" id="ico_buscar_part" style="margin-left:4px; color:var(--text-tertiary);" title="Búsqueda automática"></i>
                            <span style="font-size:11px; color:var(--text-tertiary); font-weight:400; margin-left:4px;">— si ya está registrado, sus datos se completan solos</span>
                        </label>
                        <input type="text" id="part_cedula" name="cedula_busqueda" class="sig-input"
                               placeholder="Ej: 12345678 (solo números)" autocomplete="off" inputmode="numeric">
                    </div>
                    <div id="part_cedula_feedback" style="display:none; margin-bottom:var(--sp-3);"></div>

                    <!-- Datos del participante (se autocompletan si la cédula ya existe) -->
                    <div id="bloque_datos_part">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="sig-field" style="margin:0;">
                                    <label class="sig-field__label" for="part_nombre">Nombre <span class="req">*</span></label>
                                    <input type="text" name="nombre" id="part_nombre" class="sig-input" placeholder="Ej: Carlos">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="sig-field" style="margin:0;">
                                    <label class="sig-field__label" for="part_apellido">Apellido <span class="req">*</span></label>
                                    <input type="text" name="apellido" id="part_apellido" class="sig-input" placeholder="Ej: González">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="sig-field" style="margin:0;">
                                    <label class="sig-field__label" for="part_telefono">Teléfono</label>
                                    <input type="text" name="telefono" id="part_telefono" class="sig-input" placeholder="0412-1234567">
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="sig-field" style="margin:0;">
                                    <label class="sig-field__label" for="part_correo">Correo electrónico</label>
                                    <input type="email" name="correo" id="part_correo" class="sig-input" placeholder="ejemplo@correo.com">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="sig-field" style="margin:0;">
                                    <label class="sig-field__label" for="part_genero">Género</label>
                                    <select name="genero" id="part_genero" class="sig-select">
                                        <option value="">—</option>
                                        <option value="M">Masculino</option>
                                        <option value="F">Femenino</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="sig-field" style="margin:0;">
                                    <label class="sig-field__label" for="part_fecha_nac">Fecha de nacimiento <span id="part_edad_label" style="color:var(--text-tertiary); font-weight:400;"></span></label>
                                    <input type="date" name="fecha_nacimiento" id="part_fecha_nac" class="sig-input js-edad" data-edad-target="part_edad_label">
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="sig-field" style="margin:0;">
                                    <label class="sig-field__label" for="part_parroquia">Parroquia</label>
                                    <select name="parroquia_id" id="part_parroquia" class="sig-select">
                                        <option value="">— Seleccione parroquia —</option>
                                        <?php foreach ($data['parroquias'] ?? [] as $par): ?>
                                            <option value="<?php echo $par->id; ?>">
                                                <?php echo htmlspecialchars($par->nombre); ?>
                                                <?php if (!empty($par->municipio)): ?> (<?php echo htmlspecialchars($par->municipio); ?>)<?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="sig-field" style="margin:0;">
                                    <label class="sig-field__label" for="part_direccion">Dirección</label>
                                    <input type="text" name="direccion" id="part_direccion" class="sig-input" placeholder="Urb. Las Palmas, Calle 5, Casa 12">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ═══ BLOQUE SIN CÉDULA (menor) ════════════════════════════ -->
                <div id="bloque_libre_ruta" style="display:none;">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="sig-field" style="margin:0;">
                                <label class="sig-field__label" for="part_nombre_libre">Nombre <span class="req">*</span></label>
                                <input type="text" name="nombre_libre" id="part_nombre_libre" class="sig-input" placeholder="Nombre(s)">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="sig-field" style="margin:0;">
                                <label class="sig-field__label" for="apellido_libre">Apellido</label>
                                <input id="apellido_libre" type="text" name="apellido_libre" class="sig-input" placeholder="Apellido(s)">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="sig-field" style="margin:0;">
                                <label class="sig-field__label" for="libre_fecha_nac">Fecha de nacimiento <span class="req">*</span> <span id="libre_edad_label" style="color:var(--text-tertiary); font-weight:400;"></span></label>
                                <input type="date" name="fecha_nac_libre" id="libre_fecha_nac" class="sig-input" required
                                       max="<?php echo date('Y-m-d', strtotime('-5 years')); ?>"
                                       min="<?php echo date('Y-m-d', strtotime('-12 years +1 day')); ?>">
                                <span id="libre_edad_error" style="display:none; font-size:11px; color:var(--danger-600); margin-top:2px;"></span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="sig-field" style="margin:0;">
                                <label class="sig-field__label" for="genero_libre">Género</label>
                                <select id="genero_libre" name="genero_libre" class="sig-select">
                                    <option value="">—</option>
                                    <option value="M">Masculino</option>
                                    <option value="F">Femenino</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="sig-field" style="margin:0;">
                                <label class="sig-field__label" for="cedula_libre">N° ID Escolar <small style="color:var(--text-tertiary);">(opcional)</small></label>
                                <input id="cedula_libre" type="text" name="cedula_libre" class="sig-input" placeholder="Si tiene ID escolar"
                                       pattern="^[A-Za-z0-9\-]{3,20}$" title="Letras, números y guiones (3 a 20 caracteres)">
                            </div>
                        </div>
                        <div class="col-12">
                            <hr style="margin:var(--sp-1) 0;">
                            <p style="font-size:12px; font-weight:600; color:var(--teal-600,#0d9488); margin:0 0 var(--sp-2);">
                                <i class="bi bi-person-badge"></i> Representante <span class="req">*</span>
                                <span style="font-weight:400; color:var(--text-tertiary);">— adulto responsable; ancla la identidad del menor</span>
                            </p>
                        </div>
                        <div class="col-md-7">
                            <div class="sig-field" style="margin:0;">
                                <label class="sig-field__label" for="nombre_representante">Nombre del representante <span class="req">*</span></label>
                                <input id="nombre_representante" type="text" name="nombre_representante" class="sig-input" placeholder="Ej: Ana Pérez" required>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="sig-field" style="margin:0;">
                                <label class="sig-field__label" for="cedula_representante">Cédula del representante <span class="req">*</span></label>
                                <input id="cedula_representante" type="text" name="cedula_representante" class="sig-input" placeholder="12345678 (solo números)" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RN-F12 override -->
                <?php if (!empty($data['ruta']->requiere_formacion)): ?>
                <div id="bloque_sin_formacion" style="display:none; background:rgba(239,68,68,.06); border:1px solid var(--danger-300); border-radius:8px; padding:var(--sp-3) var(--sp-4);">
                    <p style="font-size:13px; color:var(--danger-700); margin:0 0 var(--sp-2); font-weight:600;">
                        <i class="bi bi-exclamation-triangle-fill"></i> Este participante no tiene formación previa registrada.
                    </p>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="part_forzar" name="forzar_inscripcion" value="1">
                        <label class="form-check-label" for="part_forzar" style="font-size:12px; color:var(--danger-700);">
                            Inscribir de todas formas (caso excepcional — quedará registrado)
                        </label>
                    </div>
                </div>
                <?php endif; ?>

                <hr style="margin:0; border-color:var(--border-subtle);">

                <!-- Observaciones -->
                <div class="sig-field" style="margin:0;">
                    <label class="sig-field__label" for="observaciones">Observaciones <small style="color:var(--text-tertiary);">(opcional)</small></label>
                    <input id="observaciones" type="text" name="observaciones" class="sig-input" placeholder="Notas adicionales sobre este participante">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cerrar</button>
                <button type="submit" id="part_submit_btn" class="btn-sig btn-sig--primary" disabled>
                    <i class="bi bi-person-plus"></i> Agregar
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ── Modal: Punto ── -->
<div class="modal fade" id="modalPunto" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?php echo URL_ROOT; ?>/rutas/storePunto" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPuntoLabel">Agregar Parada</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="punto_id" id="pt_id">
                <input type="hidden" name="id_ejecucion" value="<?php echo $data['ejecucion']->id ?? ''; ?>">
                <div class="sig-field mb-4">
                    <label class="sig-field__label" for="pt_nombre">Nombre del Punto <span class="req">*</span></label>
                    <input type="text" name="punto_nombre" id="pt_nombre" class="sig-input" required placeholder="Ej: Mirador de la Cruz">
                </div>
                <div class="sig-field mb-4">
                    <label class="sig-field__label" for="pt_descripcion">Descripción</label>
                    <textarea name="punto_descripcion" id="pt_descripcion" class="sig-textarea" rows="2"></textarea>
                </div>
                <div class="sig-field mb-4">
                    <label class="sig-field__label" for="pt_custodio">
                        Institución custodia
                        <span style="font-size:10px;font-weight:400;color:var(--text-tertiary);">(a quién se le pide permiso)</span>
                    </label>
                    <input type="text" name="ente_custodio" id="pt_custodio" class="sig-input" data-nombre-libre
                           placeholder="Ej: Fundación Castillo San Antonio de la Eminencia">
                    <small style="color:var(--text-tertiary);font-size:11px;">
                        Déjalo vacío si es un espacio público sin custodio. De aquí sale a qué
                        instituciones hay que pedirles el <strong>oficio de permiso</strong> cada semana (R-20).
                    </small>
                </div>
                <div style="padding:var(--sp-3);background:var(--bg-muted-subtle);border-radius:8px;margin-bottom:var(--sp-4);">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="pt_guia_ext" name="tiene_guia_externo" value="1">
                        <label class="form-check-label" for="pt_guia_ext" style="font-size:13px;cursor:pointer;user-select:none;">
                            <i class="bi bi-person-badge"></i> El punto pone su propio guía
                        </label>
                    </div>
                    <small style="color:var(--text-tertiary);font-size:11px;">
                        Museos y casas natales suelen tener el suyo, que se suma al de IMATUR (R-31).
                        La salida <strong>siempre</strong> va encabezada por un trabajador del instituto.
                    </small>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="sig-field">
                            <label class="sig-field__label" for="pt_orden">Orden <span class="req">*</span></label>
                            <input type="number" name="orden" id="pt_orden" class="sig-input" value="1" min="1" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="sig-field">
                            <label class="sig-field__label" for="pt_lat">Latitud <span style="font-size:10px;font-weight:400;color:var(--text-tertiary);">(-90 a 90)</span></label>
                            <input type="text" name="latitud" id="pt_lat" class="sig-input" placeholder="Ej: 10.4594" autocomplete="off">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="sig-field">
                            <label class="sig-field__label" for="pt_lng">Longitud <span style="font-size:10px;font-weight:400;color:var(--text-tertiary);">(-180 a 180)</span></label>
                            <input type="text" name="longitud" id="pt_lng" class="sig-input" placeholder="Ej: -64.1741" autocomplete="off">
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="button" class="btn-sig btn-sig--ghost btn-sig--sm" onclick="abrirMapa()" style="color:var(--teal-600); border-color:var(--teal-200);">
                            <i class="bi bi-map"></i> Seleccionar en mapa
                        </button>
                        <span style="font-size:11px; color:var(--text-tertiary); margin-left:var(--sp-2);">
                            Tiles cacheados para uso offline.
                        </span>
                        <!-- Feedback de coordenadas seleccionadas -->
                        <div id="coord_feedback" style="display:none; margin-top:var(--sp-2); font-size:12px; font-weight:600; color:#0d9488; padding:var(--sp-2) var(--sp-3); background:rgba(13,148,136,.08); border:1px solid rgba(13,148,136,.2); border-radius:6px;">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cerrar</button>
                <button type="submit" id="btn_guardar_punto" class="btn-sig btn-sig--primary" style="background:var(--teal-600);" disabled>
                    <i class="bi bi-check-lg"></i> Guardar Punto
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ── Modal: Mapa de coordenadas ── -->
<div class="modal fade" id="modalMapa" tabindex="-1" data-bs-backdrop="static" style="z-index:1060;">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="border-bottom:1px solid var(--border-subtle);">
                <h5 class="modal-title">
                    <i class="bi bi-map" style="color:var(--teal-500);"></i>
                    Seleccionar coordenadas — haz clic en el mapa
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:0; position:relative;">
                <div id="mapa_leaflet" style="height:460px; width:100%; z-index:1;"></div>
                <div id="mapa_instruccion" style="position:absolute; top:12px; left:50%; transform:translateX(-50%); z-index:2; background:rgba(0,0,0,.68); color:white; padding:6px 18px; border-radius:20px; font-size:13px; font-weight:600; pointer-events:none; white-space:nowrap;">
                    <i class="bi bi-cursor-fill"></i> Haz clic para fijar la coordenada
                </div>
            </div>
            <div class="modal-footer" style="justify-content:space-between; align-items:center; border-top:1px solid var(--border-subtle); padding:var(--sp-3) var(--sp-5);">
                <div style="font-size:13px; color:var(--text-secondary); display:flex; align-items:center; gap:var(--sp-3);">
                    <i class="bi bi-geo-alt-fill" style="color:var(--teal-500);"></i>
                    Lat: <strong id="mapa_lat_preview" style="color:var(--teal-700); font-family:var(--font-mono);">—</strong>
                    &ensp; Lng: <strong id="mapa_lng_preview" style="color:var(--teal-700); font-family:var(--font-mono);">—</strong>
                    <input type="hidden" id="mapa_lat_val">
                    <input type="hidden" id="mapa_lng_val">
                </div>
                <div style="display:flex; gap:var(--sp-2);">
                    <button type="button" class="btn-sig btn-sig--ghost" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" id="btn_aplicar_coords" class="btn-sig btn-sig--primary"
                            style="background:var(--teal-600);" onclick="aplicarCoordenadas()" disabled
                            title="Selecciona un punto en el mapa primero">
                        <i class="bi bi-check-lg"></i> Aplicar coordenadas
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo URL_ROOT; ?>/assets/js/leaflet.min.js"></script>
<script>
(function () {
    const URL_ROOT  = '<?php echo URL_ROOT; ?>';
    const rutaRF    = <?php echo !empty($data['ruta']->requiere_formacion) ? 'true' : 'false'; ?>;
    const elModal   = document.getElementById('modalParticipante');
    const elToggle  = document.getElementById('part_es_libre');
    const elCedula  = document.getElementById('part_cedula');
    const elFeedback= document.getElementById('part_cedula_feedback');
    const elSubmit  = document.getElementById('part_submit_btn');
    const elBF      = document.getElementById('bloque_sin_formacion');

    // ── Helpers ───────────────────────────────────────────────────────────────
    function calcEdad(f) {
        if (!f) return null;
        var h=new Date(), n=new Date(f), a=h.getFullYear()-n.getFullYear();
        if (h.getMonth()<n.getMonth()||(h.getMonth()===n.getMonth()&&h.getDate()<n.getDate())) a--;
        return a>=0?a:null;
    }

    function feedback(tipo, html) {
        var c={'ok':'#d1fae5;color:#065f46;border-left:3px solid #10b981',
               'warn':'#fef3c7;color:#92400e;border-left:3px solid #d97706',
               'err':'#fee2e2;color:#991b1b;border-left:3px solid #ef4444',
               'info':'#dbeafe;color:#1e3a5f;border-left:3px solid #3b82f6'}[tipo]||'';
        elFeedback.style.cssText='padding:8px 12px;border-radius:6px;font-size:13px;margin-bottom:12px;background:'+c;
        elFeedback.innerHTML=html; elFeedback.style.display='block';
    }
    function clearFeedback(){elFeedback.style.display='none'; elCedula.style.borderColor='';}
    function hideFormOverride(){if(elBF)elBF.style.display='none'; var f=document.getElementById('part_forzar');if(f)f.checked=false;}

    function setPersona(p, ro) {
        var m={'part_nombre':p.nombre,'part_apellido':p.apellido,'part_telefono':p.telefono,
               'part_correo':p.correo,'part_fecha_nac':p.fecha_nacimiento,'part_direccion':p.direccion};
        Object.entries(m).forEach(function([id,v]){
            var el=document.getElementById(id); if(!el)return;
            el.value=v||''; el.readOnly=ro&&!!v;
        });
        var g=document.getElementById('part_genero'), pr=document.getElementById('part_parroquia');
        if(g){g.value=p.genero||''; g.disabled=ro&&!!p.genero;}
        if(pr){pr.value=p.parroquia_id||''; pr.disabled=ro&&!!p.parroquia_id;}
        var edad=calcEdad(p.fecha_nacimiento);
        var lbl=document.getElementById('part_edad_label');
        if(lbl&&edad!==null) lbl.textContent='· '+edad+' años';
    }
    function resetPersona(){
        ['part_nombre','part_apellido','part_telefono','part_correo','part_fecha_nac','part_direccion'].forEach(function(id){
            var el=document.getElementById(id); if(el){el.value=''; el.readOnly=false;}
        });
        var g=document.getElementById('part_genero'),pr=document.getElementById('part_parroquia');
        if(g){g.value='';g.disabled=false;} if(pr){pr.value='';pr.disabled=false;}
        var lbl=document.getElementById('part_edad_label'); if(lbl) lbl.textContent='';
        document.getElementById('bloque_datos_part').style.display='block';
    }

    // Rango de edad DEL RECORRIDO (mig. 079). null = sin tope. El servidor
    // vuelve a validarlo en RutasController con Ruta::motivoEdadNoValida().
    var RUTA_EDAD_MIN = <?php echo ($data['ruta']->edad_min ?? null) === null ? 'null' : (int)$data['ruta']->edad_min; ?>;
    var RUTA_EDAD_MAX = <?php echo ($data['ruta']->edad_max ?? null) === null ? 'null' : (int)$data['ruta']->edad_max; ?>;
    var RUTA_NOMBRE   = <?php echo json_encode($data['ruta']->nombre ?? '', JSON_UNESCAPED_UNICODE); ?>;

    /** Devuelve el motivo por el que esa edad no entra, o null si entra. */
    function motivoEdadNoValida(edad) {
        if (edad === null) return null;
        if (RUTA_EDAD_MIN !== null && edad < RUTA_EDAD_MIN)
            return '«' + RUTA_NOMBRE + '» admite desde ' + RUTA_EDAD_MIN + ' años.';
        if (RUTA_EDAD_MAX !== null && edad > RUTA_EDAD_MAX)
            return '«' + RUTA_NOMBRE + '» admite hasta ' + RUTA_EDAD_MAX + ' años.';
        return null;
    }

    // ── Validación submit ─────────────────────────────────────────────────────
    function checkValid() {
        if (elToggle.checked) {
            var nom  = (document.getElementById('part_nombre_libre').value||'').trim();
            var fnac = (document.getElementById('libre_fecha_nac').value||'').trim();
            var edad = fnac ? calcEdad(fnac) : null;
            elSubmit.disabled = !(nom && fnac && edad!==null && motivoEdadNoValida(edad)===null);
        } else {
            var nom  = (document.getElementById('part_nombre').value||'').trim();
            var ape  = (document.getElementById('part_apellido').value||'').trim();
            // Cédula obligatoria para participantes adultos (6 a 8 dígitos).
            var ced  = (elCedula.value||'').replace(/\D/g,'');
            var cedOk = ced.length>=6 && ced.length<=8;
            elSubmit.disabled = !(nom && ape && cedOk);
        }
    }

    // ── Toggle ────────────────────────────────────────────────────────────────
    elToggle.addEventListener('change', function() {
        var libre = this.checked;
        document.getElementById('bloque_cedula_ruta').style.display = libre?'none':'block';
        document.getElementById('bloque_libre_ruta').style.display  = libre?'block':'none';
        if (!libre){clearFeedback(); resetPersona();} hideFormOverride(); checkValid();
    });

    // Selector segmentado tipo de participante (Adulto / Niño-a) → maneja part_es_libre.
    var segWrapR = document.getElementById('seg_tipo_part_ruta');
    if (segWrapR) {
        var pintarSegR = function(libre) {
            segWrapR.querySelectorAll('.seg-tipo').forEach(function(b) {
                var on = (b.dataset.libre === '1') === !!libre;
                b.style.borderColor = on ? 'var(--brand-500)' : 'var(--border-subtle)';
                b.style.background  = on ? 'var(--brand-50,#eff6ff)' : 'var(--bg-muted)';
                b.style.color       = on ? 'var(--brand-600,#2563eb)' : 'var(--text-secondary)';
            });
        };
        segWrapR.querySelectorAll('.seg-tipo').forEach(function(b) {
            b.addEventListener('click', function() {
                var libre = b.dataset.libre === '1';
                if (elToggle.checked !== libre) { elToggle.checked = libre; elToggle.dispatchEvent(new Event('change')); }
                pintarSegR(libre);
            });
        });
        pintarSegR(elToggle.checked);
    }

    // Cédula obligatoria para adultos: refrescar el estado del botón al escribir.
    elCedula.addEventListener('input', checkValid);

    // ── Búsqueda AUTOMÁTICA ─────────────────────────────────────────────────────
    // El recuadro es para AGREGAR; el lookup es automático (sin botón). Corrige B12:
    // la búsqueda se reactiva cada vez que se reescribe la cédula en el recuadro.
    var partCedTimer = null;
    function ejecutarBusquedaPart() {
        var cedula=(elCedula.value||'').trim();
        var ico=document.getElementById('ico_buscar_part');
        clearFeedback(); resetPersona(); hideFormOverride();

        if (!cedula) {
            document.getElementById('bloque_datos_part').style.display='block';
            checkValid(); return;
        }
        var cn=cedula.toUpperCase().replace(/[\s.\-]/g,'');
        if (!/^[VEJGCP]?\d{6,9}$/.test(cn)) {
            document.getElementById('bloque_datos_part').style.display='block';
            feedback('info','<i class="bi bi-pencil"></i> Complete la cédula (6 a 8 dígitos) o llene los datos para registrar.');
            checkValid(); return;
        }
        if (ico) ico.className='bi bi-hourglass-split';

        fetch(URL_ROOT+'/rutas/buscarPersona?cedula='+encodeURIComponent(cedula))
            .then(function(r){return r.json();})
            .then(function(res){
                document.getElementById('bloque_datos_part').style.display='block';
                if (res.found) {
                    var p=res.persona;
                    setPersona(p,true);
                    var edaT=p.fecha_nacimiento?'· '+(calcEdad(p.fecha_nacimiento)||'')+' años':'';
                    if (rutaRF&&res.tiene_formacion===false) {
                        feedback('err','<i class="bi bi-person-x-fill"></i> <strong>'+(p.nombre+' '+p.apellido).trim()+'</strong> &mdash; <span style="color:#dc2626;font-weight:600;">Sin formación previa</span>');
                        if(elBF) elBF.style.display='block';
                    } else {
                        var mBadge=rutaRF?' <i class="bi bi-mortarboard-fill" style="color:#059669;"></i>':'';
                        var falt=!p.telefono||!p.correo||!p.genero||!p.fecha_nacimiento;
                        feedback('ok','<i class="bi bi-person-check-fill"></i> <strong>'+(p.nombre+' '+p.apellido).trim()+'</strong> '+edaT+mBadge+(falt?' &mdash; <em>complete los campos vacíos</em>':''));
                    }
                } else {
                    feedback('warn','<i class="bi bi-person-plus"></i> Cédula no registrada &mdash; complete los datos para crear el registro.');
                }
                checkValid();
            })
            .catch(function(){feedback('err','Error al consultar. Intente nuevamente.');})
            .finally(function(){if(ico) ico.className='bi bi-search';});
    }

    elCedula.addEventListener('input', function(){ clearTimeout(partCedTimer); partCedTimer=setTimeout(ejecutarBusquedaPart,450); });
    elCedula.addEventListener('keydown', function(e){if(e.key==='Enter'){e.preventDefault(); clearTimeout(partCedTimer); ejecutarBusquedaPart();}});

    // ── Listeners para validación en tiempo real ──────────────────────────────
    document.getElementById('part_nombre_libre').addEventListener('input', checkValid);
    document.getElementById('libre_fecha_nac').addEventListener('change', function() {
        var edad=calcEdad(this.value);
        var lbl=document.getElementById('libre_edad_label');
        var errEl=document.getElementById('libre_edad_error');
        errEl.style.display='none';
        if(edad===null){lbl.textContent='';}
        else {
            lbl.textContent='· '+edad+' años';
            var motivo = motivoEdadNoValida(edad);
            if (motivo) { errEl.textContent = motivo; errEl.style.display='block'; }
        }
        checkValid();
    });
    ['part_nombre','part_apellido'].forEach(function(id){document.getElementById(id).addEventListener('input',checkValid);});
    document.getElementById('part_fecha_nac').addEventListener('change',function(){
        var edad=calcEdad(this.value);
        var lbl=document.getElementById('part_edad_label');
        if(lbl&&edad!==null) lbl.textContent='· '+edad+' años';
    });

    // ── Reset al cerrar ───────────────────────────────────────────────────────
    elModal.addEventListener('hidden.bs.modal', function() {
        document.getElementById('formInscribir').reset();
        elToggle.checked=false;
        document.getElementById('bloque_cedula_ruta').style.display='block';
        document.getElementById('bloque_libre_ruta').style.display='none';
        clearFeedback(); resetPersona(); hideFormOverride();
        if (segWrapR) pintarSegR(false);
        elSubmit.disabled=true;
    });
}());

// ── Asistencia de participantes ───────────────────────────────────────────
function pintarAsistencia(btn, asistio) {
    btn.dataset.asistio = asistio ? '1' : '0';
    btn.className = 'btn-asistencia-ruta ' + (asistio ? 'is-asistio' : 'is-pendiente');
    btn.innerHTML = '<i class="bi ' + (asistio ? 'bi-check-circle-fill' : 'bi-circle') + '"></i><span>' +
                    (asistio ? 'Asistió' : 'Pendiente') + '</span>';
}

document.querySelectorAll('.btn-asistencia-ruta').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var id     = this.dataset.id;
        var nuevo  = this.dataset.asistio === '1' ? '0' : '1';
        var self   = this;
        var fd     = new FormData(); fd.append('id', id); fd.append('asistio', nuevo);
        fetch('<?php echo URL_ROOT; ?>/rutas/marcarAsistencia', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(res) { if (res.ok) pintarAsistencia(self, res.asistio); });
    });
});

var btnMasivaRuta = document.getElementById('btn_asistencia_masiva_ruta');
if (btnMasivaRuta) {
    btnMasivaRuta.addEventListener('click', function() {
        if (!confirm('¿Marcar como "Asistió" a todos los participantes pendientes?')) return;
        var self = this;
        var fd   = new FormData(); fd.append('id_ejecucion', this.dataset.ruta);
        self.disabled = true;
        fetch('<?php echo URL_ROOT; ?>/rutas/marcarAsistenciaMasiva', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.ok) {
                    document.querySelectorAll('.btn-asistencia-ruta[data-asistio="0"]').forEach(function(btn) {
                        pintarAsistencia(btn, true);
                    });
                    self.style.opacity = '0.4';
                }
                self.disabled = false;
            });
    });
}

// ── Validación del formulario de punto ─────────────────────────────────────

function _parseCoord(val) { return val.trim() === '' ? null : parseFloat(val); }

function checkPuntoValid() {
    var nombre  = (document.getElementById('pt_nombre').value || '').trim();
    var orden   = parseInt(document.getElementById('pt_orden').value || '0', 10);
    var latRaw  = document.getElementById('pt_lat').value;
    var lngRaw  = document.getElementById('pt_lng').value;
    var lat     = _parseCoord(latRaw);
    var lng     = _parseCoord(lngRaw);

    var nombreOk = nombre.length >= 1;
    var ordenOk  = orden >= 1;
    // Lat y Lng son opcionales, pero si se ingresan deben estar en rango
    var latOk    = lat === null || (lat >= -90  && lat <= 90);
    var lngOk    = lng === null || (lng >= -180 && lng <= 180);

    // Marcar is-invalid en coords si están fuera de rango
    document.getElementById('pt_lat').classList.toggle('is-invalid', lat !== null && !latOk);
    document.getElementById('pt_lng').classList.toggle('is-invalid', lng !== null && !lngOk);

    var todo = nombreOk && ordenOk && latOk && lngOk;
    var btn  = document.getElementById('btn_guardar_punto');
    if (btn) btn.disabled = !todo;

    // Actualizar feedback de coordenadas
    var fb = document.getElementById('coord_feedback');
    if (!fb) return;
    if (!latOk || !lngOk) {
        fb.innerHTML = '<i class="bi bi-exclamation-triangle-fill" style="color:#dc2626;"></i> '
            + (!latOk ? 'Latitud fuera de rango (-90 a 90). ' : '')
            + (!lngOk ? 'Longitud fuera de rango (-180 a 180).' : '');
        fb.style.cssText = 'display:block;color:#dc2626;background:rgba(220,38,38,.08);border-color:rgba(220,38,38,.25);';
    } else if (lat !== null && lng !== null) {
        fb.innerHTML = '<i class="bi bi-geo-alt-fill"></i> Coordenadas: <strong>' + lat.toFixed(6) + '</strong>, <strong>' + lng.toFixed(6) + '</strong>';
        fb.style.cssText = 'display:block;color:#0d9488;background:rgba(13,148,136,.08);border-color:rgba(13,148,136,.2);';
    } else {
        fb.style.display = 'none';
    }
}

function resetFeedbackCoord() {
    var fb = document.getElementById('coord_feedback');
    if (fb) fb.style.display = 'none';
    document.getElementById('pt_lat').classList.remove('is-invalid');
    document.getElementById('pt_lng').classList.remove('is-invalid');
}

['pt_nombre','pt_orden','pt_lat','pt_lng'].forEach(function(id) {
    document.getElementById(id).addEventListener('input', checkPuntoValid);
});

function nuevoPunto() {
    document.getElementById('modalPuntoLabel').innerText = 'Agregar Parada';
    document.getElementById('pt_id').value          = '';
    document.getElementById('pt_nombre').value      = '';
    document.getElementById('pt_descripcion').value = '';
    document.getElementById('pt_custodio').value    = '';
    document.getElementById('pt_guia_ext').checked  = false;
    document.getElementById('pt_orden').value       = <?php echo count($data['puntos'] ?? []) + 1; ?>;
    document.getElementById('pt_lat').value         = '';
    document.getElementById('pt_lng').value         = '';
    resetFeedbackCoord();
    checkPuntoValid();
}

function editarPunto(p) {
    document.getElementById('modalPuntoLabel').innerText    = 'Editar: ' + p.nombre;
    document.getElementById('pt_id').value                  = p.id;
    document.getElementById('pt_nombre').value              = p.nombre;
    document.getElementById('pt_descripcion').value         = p.descripcion;
    document.getElementById('pt_custodio').value            = p.ente_custodio || '';
    document.getElementById('pt_guia_ext').checked           = p.tiene_guia_externo == true || p.tiene_guia_externo === 't' || p.tiene_guia_externo === '1';
    document.getElementById('pt_orden').value               = p.orden;
    document.getElementById('pt_lat').value                 = p.latitud || '';
    document.getElementById('pt_lng').value                 = p.longitud || '';
    // Mostrar feedback de coords si el punto ya las tiene
    var fb = document.getElementById('coord_feedback');
    if (fb && p.latitud && p.longitud) {
        fb.innerHTML = '<i class="bi bi-geo-alt-fill"></i> Coordenadas actuales: ' + p.latitud + ', ' + p.longitud;
        fb.style.display = 'block';
    } else if (fb) {
        fb.style.display = 'none';
    }
    checkPuntoValid();
    new bootstrap.Modal(document.getElementById('modalPunto')).show();
}

// ── Leaflet — Selección de coordenadas ───────────────────────────────────────
var _mapaLeaflet = null;
var _mapaMarker  = null;

// Ícono SVG personalizado — pin teal con centro blanco, sin texto ni sombra
var _pinIcon = null;
if (typeof L !== 'undefined') {
    _pinIcon = L.divIcon({
        className : '',          // sin clase extra (evita estilos por defecto)
        html      : '<svg xmlns="http://www.w3.org/2000/svg" width="30" height="40" viewBox="0 0 30 40">' +
                        '<filter id="dropshadow" x="-30%" y="-10%" width="160%" height="160%">' +
                            '<feDropShadow dx="0" dy="2" stdDeviation="2.5" flood-color="rgba(0,0,0,.35)"/>' +
                        '</filter>' +
                        '<path d="M15 0C6.72 0 0 6.72 0 15c0 10.5 15 25 15 25s15-14.5 15-25C30 6.72 23.28 0 15 0z"' +
                              ' fill="#0d9488" filter="url(#dropshadow)"/>' +
                        '<path d="M15 2C7.82 2 2 7.82 2 15c0 9.5 13 22.5 13 22.5S28 24.5 28 15C28 7.82 22.18 2 15 2z"' +
                              ' fill="none" stroke="white" stroke-width="1.5"/>' +
                        '<circle cx="15" cy="14.5" r="5.5" fill="white"/>' +
                        '<circle cx="15" cy="14.5" r="3" fill="#0d9488"/>' +
                    '</svg>',
        iconSize    : [30, 40],
        iconAnchor  : [15, 40],   // punta del pin en el centro-inferior
        popupAnchor : [0, -40],
    });
}

function abrirMapa() {
    var latExist = parseFloat(document.getElementById('pt_lat').value) || null;
    var lngExist = parseFloat(document.getElementById('pt_lng').value) || null;
    var tieneCoords = latExist !== null && lngExist !== null;

    // Inicializar estado del modal
    document.getElementById('mapa_lat_preview').textContent = tieneCoords ? latExist.toFixed(6) : '—';
    document.getElementById('mapa_lng_preview').textContent = tieneCoords ? lngExist.toFixed(6) : '—';
    document.getElementById('mapa_lat_val').value           = tieneCoords ? latExist.toFixed(6) : '';
    document.getElementById('mapa_lng_val').value           = tieneCoords ? lngExist.toFixed(6) : '';
    document.getElementById('btn_aplicar_coords').disabled  = !tieneCoords;
    document.getElementById('mapa_instruccion').style.display = 'block';

    var modalMapaEl = document.getElementById('modalMapa');
    var modalMapa   = new bootstrap.Modal(modalMapaEl, { keyboard: false });
    modalMapa.show();

    modalMapaEl.addEventListener('shown.bs.modal', function _initMap() {
        modalMapaEl.removeEventListener('shown.bs.modal', _initMap);

        // Destruir instancia anterior si existe
        if (_mapaLeaflet) { _mapaLeaflet.remove(); _mapaLeaflet = null; _mapaMarker = null; }

        var cLat  = tieneCoords ? latExist  : 10.4594;   // Cumaná por defecto
        var cLng  = tieneCoords ? lngExist  : -64.1741;
        var zoom  = tieneCoords ? 16 : 13;

        _mapaLeaflet = L.map('mapa_leaflet').setView([cLat, cLng], zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution : '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            maxZoom     : 19
        }).addTo(_mapaLeaflet);

        if (tieneCoords) {
            _mapaMarker = L.marker([cLat, cLng], { icon: _pinIcon }).addTo(_mapaLeaflet);
        }

        _mapaLeaflet.on('click', function(e) {
            var lat = e.latlng.lat.toFixed(6);
            var lng = e.latlng.lng.toFixed(6);

            if (_mapaMarker) {
                _mapaMarker.setLatLng(e.latlng);
            } else {
                _mapaMarker = L.marker(e.latlng, { icon: _pinIcon }).addTo(_mapaLeaflet);
            }
            document.getElementById('mapa_lat_preview').textContent = lat;
            document.getElementById('mapa_lng_preview').textContent = lng;
            document.getElementById('mapa_lat_val').value           = lat;
            document.getElementById('mapa_lng_val').value           = lng;
            document.getElementById('btn_aplicar_coords').disabled  = false;
            document.getElementById('mapa_instruccion').style.display = 'none';
        });
    });
}

function aplicarCoordenadas() {
    var lat = document.getElementById('mapa_lat_val').value;
    var lng = document.getElementById('mapa_lng_val').value;

    // Cerrar el modal del mapa programáticamente (data-bs-dismiss no funciona
    // de forma fiable con backdrop=static en modales apilados)
    var mapaModal = bootstrap.Modal.getInstance(document.getElementById('modalMapa'));
    if (mapaModal) mapaModal.hide();

    if (lat && lng) {
        document.getElementById('pt_lat').value = lat;
        document.getElementById('pt_lng').value = lng;
        // Mostrar feedback de coordenadas aplicadas en el formulario del punto
        var fb = document.getElementById('coord_feedback');
        if (fb) {
            fb.innerHTML = '<i class="bi bi-geo-alt-fill"></i> Coordenadas seleccionadas: <strong>' + lat + '</strong>, <strong>' + lng + '</strong>';
            fb.style.display = 'block';
        }
        checkPuntoValid();
    }
}

// ── Ver una parada en el mapa (solo lectura) ──────────────────────────────
function verEnMapa(lat, lng, nombre) {
    document.getElementById('mapa_lat_preview').textContent = lat.toFixed(6);
    document.getElementById('mapa_lng_preview').textContent = lng.toFixed(6);
    document.getElementById('mapa_instruccion').style.display = 'none';
    document.getElementById('btn_aplicar_coords').style.display = 'none'; // modo solo lectura

    var modalMapaEl = document.getElementById('modalMapa');
    var modalMapa   = new bootstrap.Modal(modalMapaEl, { keyboard: true });
    modalMapa.show();

    modalMapaEl.addEventListener('shown.bs.modal', function _initView() {
        modalMapaEl.removeEventListener('shown.bs.modal', _initView);
        if (_mapaLeaflet) { _mapaLeaflet.remove(); _mapaLeaflet = null; _mapaMarker = null; }
        _mapaLeaflet = L.map('mapa_leaflet').setView([lat, lng], 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap', maxZoom: 19
        }).addTo(_mapaLeaflet);
        _mapaMarker = L.marker([lat, lng], { icon: _pinIcon }).addTo(_mapaLeaflet);
        if (nombre) _mapaMarker.bindPopup(nombre).openPopup();
    });
    // Restaurar el botón Aplicar al cerrar (para el modo edición posterior)
    modalMapaEl.addEventListener('hidden.bs.modal', function _restore() {
        modalMapaEl.removeEventListener('hidden.bs.modal', _restore);
        document.getElementById('btn_aplicar_coords').style.display = '';
    });
}
</script>

<?php require_once '../app/views/inc/footer.php'; ?>
