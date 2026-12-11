<?php require_once '../app/views/inc/header.php'; ?>

<?php $cfg = $data['config'] ?? []; ?>
<?php require_once '../app/views/inc/indicadores_helpers.php'; ?>

<div class="page__head anim-slide-up">
    <div class="page__title-block">
        <div class="page__eyebrow">Sistema · Configuración</div>
        <h1 class="page__title">Configuración Institucional</h1>
        <p class="page__subtitle">Elija una sección a la izquierda. Solo se muestra la sección que está editando.</p>
    </div>
</div>

<?php $hayBienes = isset($cfg['bienes_depto_autoriza'], $cfg['bienes_cargo_autoriza']); ?>

<style>
/* Configuración por secciones: menú a la izquierda, una sola sección visible. */
.cfg-layout { display:grid; grid-template-columns:260px minmax(0,1fr); gap:var(--sp-5); align-items:start; }
.cfg-nav { position:sticky; top:var(--sp-4); display:flex; flex-direction:column; gap:4px; padding:var(--sp-2);
           background:var(--bg-surface, #fff); border:1px solid var(--border-subtle); border-radius:12px; }
.cfg-nav__item { display:flex; align-items:center; gap:10px; width:100%; text-align:left; border:0; background:transparent;
                 padding:10px 12px; border-radius:8px; color:var(--text-secondary); cursor:pointer; position:relative; }
.cfg-nav__item > .bi { font-size:1.05rem; flex-shrink:0; }
.cfg-nav__item:hover { background:var(--bg-muted); color:var(--text-primary); }
.cfg-nav__item.active { background:var(--bg-muted); color:var(--text-primary); box-shadow:inset 3px 0 0 var(--brand-600); }
.cfg-nav__txt { display:flex; flex-direction:column; min-width:0; flex:1; }
.cfg-nav__name { font-size:13px; font-weight:700; line-height:1.25; }
.cfg-nav__sub { font-size:11px; color:var(--text-tertiary); line-height:1.3; }
.cfg-nav__dot { width:8px; height:8px; border-radius:50%; background:#D97706; flex-shrink:0; visibility:hidden; }
.cfg-nav__item.is-dirty .cfg-nav__dot { visibility:visible; }
.cfg-pane__head { display:flex; align-items:flex-start; gap:var(--sp-3); margin-bottom:var(--sp-4); }
.cfg-pane__icon { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.15rem; flex-shrink:0; }
.cfg-pane__title { font-size:1.05rem; font-weight:800; margin:0 0 2px; color:var(--text-primary); }
.cfg-pane__desc { font-size:12.5px; color:var(--text-secondary); margin:0; max-width:70ch; }
.cfg-save { position:sticky; bottom:0; z-index:5; display:flex; align-items:center; justify-content:flex-end; gap:var(--sp-3);
            margin-top:var(--sp-5); padding:var(--sp-3) 0; background:var(--bg-app, var(--bg-surface, #fff));
            border-top:1px solid var(--border-subtle); }
.cfg-save__estado { margin-right:auto; font-size:12px; color:var(--text-tertiary); }
.cfg-save__estado.is-dirty { color:#B45309; font-weight:600; }
@media (max-width: 991.98px) {
  .cfg-layout { grid-template-columns:1fr; }
  .cfg-nav { position:static; flex-direction:row; overflow-x:auto; }
  .cfg-nav__item { width:auto; flex-shrink:0; }
  .cfg-nav__sub { display:none; }
}
</style>

<form id="cfgForm" action="<?php echo URL_ROOT; ?>/config/store" method="POST">
<input type="hidden" name="_seccion" id="cfgSeccion" value="institucion">

<div class="cfg-layout anim-slide-up">

    <nav class="cfg-nav" role="tablist" aria-label="Secciones de configuración" aria-orientation="vertical">
        <button class="cfg-nav__item active" id="tab-institucion" data-bs-toggle="pill" data-bs-target="#institucion" type="button" role="tab" aria-controls="institucion" aria-selected="true">
            <i class="bi bi-bank2" style="color:#3B82F6;"></i>
            <span class="cfg-nav__txt"><span class="cfg-nav__name">Institución</span><span class="cfg-nav__sub">Firmante, base legal y contacto</span></span>
            <span class="cfg-nav__dot" title="Cambios sin guardar"></span>
        </button>
        <button class="cfg-nav__item" id="tab-metas" data-bs-toggle="pill" data-bs-target="#metas" type="button" role="tab" aria-controls="metas" aria-selected="false">
            <i class="bi bi-flag-fill" style="color:#7C3AED;"></i>
            <span class="cfg-nav__txt"><span class="cfg-nav__name">Metas del año</span><span class="cfg-nav__sub">Talleres y rutas planificados</span></span>
            <span class="cfg-nav__dot" title="Cambios sin guardar"></span>
        </button>
        <button class="cfg-nav__item" id="tab-alertas" data-bs-toggle="pill" data-bs-target="#alertas" type="button" role="tab" aria-controls="alertas" aria-selected="false">
            <i class="bi bi-bell-fill" style="color:#EF4444;"></i>
            <span class="cfg-nav__txt"><span class="cfg-nav__name">Alertas y asistencia</span><span class="cfg-nav__sub">Avisos, tolerancias y disciplina</span></span>
            <span class="cfg-nav__dot" title="Cambios sin guardar"></span>
        </button>
        <button class="cfg-nav__item" id="tab-correlativos" data-bs-toggle="pill" data-bs-target="#correlativos" type="button" role="tab" aria-controls="correlativos" aria-selected="false">
            <i class="bi bi-hash" style="color:#6366F1;"></i>
            <span class="cfg-nav__txt"><span class="cfg-nav__name">Numeración de documentos</span><span class="cfg-nav__sub">Correlativos de oficios</span></span>
            <span class="cfg-nav__dot" title="Cambios sin guardar"></span>
        </button>
<?php if ($hayBienes): ?>
        <button class="cfg-nav__item" id="tab-bienes" data-bs-toggle="pill" data-bs-target="#bienes" type="button" role="tab" aria-controls="bienes" aria-selected="false">
            <i class="bi bi-box-seam" style="color:#B45309;"></i>
            <span class="cfg-nav__txt"><span class="cfg-nav__name">Bienes</span><span class="cfg-nav__sub">Quién autoriza los movimientos</span></span>
            <span class="cfg-nav__dot" title="Cambios sin guardar"></span>
        </button>
<?php endif; ?>
        <button class="cfg-nav__item" id="tab-operacion" data-bs-toggle="pill" data-bs-target="#operacion" type="button" role="tab" aria-controls="operacion" aria-selected="false">
            <i class="bi bi-signpost-split-fill" style="color:#0D9488;"></i>
            <span class="cfg-nav__txt"><span class="cfg-nav__name">Rutas y formación</span><span class="cfg-nav__sub">Cupo diario y edades</span></span>
            <span class="cfg-nav__dot" title="Cambios sin guardar"></span>
        </button>
        <button class="cfg-nav__item" id="tab-cmi" data-bs-toggle="pill" data-bs-target="#cmi" type="button" role="tab" aria-controls="cmi" aria-selected="false">
            <i class="bi bi-bullseye" style="color:#0F172A;"></i>
            <span class="cfg-nav__txt"><span class="cfg-nav__name">Rangos del CMI</span><span class="cfg-nav__sub">Límites verde / amarillo / rojo</span></span>
            <span class="cfg-nav__dot" title="Cambios sin guardar"></span>
        </button>
        <button class="cfg-nav__item" id="tab-legal" data-bs-toggle="pill" data-bs-target="#legal" type="button" role="tab" aria-controls="legal" aria-selected="false">
            <i class="bi bi-journal-bookmark-fill" style="color:#7C3AED;"></i>
            <span class="cfg-nav__txt"><span class="cfg-nav__name">Fundamento legal</span><span class="cfg-nav__sub">Ley citada en las constancias</span></span>
            <span class="cfg-nav__dot" title="Cambios sin guardar"></span>
        </button>
    </nav>

    <div class="cfg-main">
        <div class="tab-content">
<div class="tab-pane fade show active" id="institucion" role="tabpanel" aria-labelledby="tab-institucion" tabindex="0">
    <div class="cfg-pane__head">
        <div class="cfg-pane__icon" style="background:#3B82F61a;color:#3B82F6;"><i class="bi bi-bank2"></i></div>
        <div>
            <h2 class="cfg-pane__title">Institución</h2>
            <p class="cfg-pane__desc">Datos de la institución que se imprimen en constancias, oficios, carnets, fichas y reportes.</p>
        </div>
    </div>
<div class="row g-4">
    <div class="col-lg-4 col-md-6">
        <div class="sig-card h-100" style="border-top:3px solid #3B82F6;">
            <div class="sig-card__head u-bdb-1px-solid-border-subtle" style="background:rgba(59,130,246,.04);">
                <div class="sig-card__title">
                    <i class="bi bi-person-badge-fill u-c-x3B82F6"></i> Firmante / Director
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="director_nombre">Nombre</label>
                            <input id="director_nombre" type="text" name="director_nombre" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['director_nombre']['valor'] ?? ''); ?>"
                                   placeholder="Ej: María">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="director_apellido">Apellido</label>
                            <input id="director_apellido" type="text" name="director_apellido" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['director_apellido']['valor'] ?? ''); ?>"
                                   placeholder="Ej: González">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="director_cargo">Cargo</label>
                            <input id="director_cargo" type="text" name="director_cargo" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['director_cargo']['valor'] ?? ''); ?>"
                                   placeholder="Ej: Director General">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="rif_institucional">RIF institucional</label>
                            <input id="rif_institucional" type="text" name="rif_institucional" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['rif_institucional']['valor'] ?? ConfigSistema::RIF_DEFAULT); ?>"
                                   placeholder="G-20008498-7">
                            <small class="u-c-text-tertiary">Aparece en constancias, oficios, fichas y reportes.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Resolución y Gaceta -->
    <div class="col-lg-4 col-md-6">
        <div class="sig-card h-100" style="border-top:3px solid #0891B2;">
            <div class="sig-card__head u-bdb-1px-solid-border-subtle" style="background:rgba(8,145,178,.04);">
                <div class="sig-card__title">
                    <i class="bi bi-file-text-fill u-c-x0891B2"></i> Resolución y Gaceta
                </div>
                <span class="u-fs-11px u-c-text-tertiary">Referencia legal en documentos</span>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="resolucion_numero">N° Resolución</label>
                            <input id="resolucion_numero" type="text" name="resolucion_numero" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['resolucion_numero']['valor'] ?? ''); ?>"
                                   placeholder="025">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="resolucion_fecha">Fecha</label>
                            <input id="resolucion_fecha" type="text" name="resolucion_fecha" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['resolucion_fecha']['valor'] ?? ''); ?>"
                                   placeholder="15 ene 2024">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="gaceta_numero">N° Gaceta</label>
                            <input id="gaceta_numero" type="text" name="gaceta_numero" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['gaceta_numero']['valor'] ?? ''); ?>"
                                   placeholder="042">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="gaceta_fecha">Fecha</label>
                            <input id="gaceta_fecha" type="text" name="gaceta_fecha" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['gaceta_fecha']['valor'] ?? ''); ?>"
                                   placeholder="20 ene 2024">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="u-br-6px u-fs-11px u-c-text-secondary u-lh-1_5" style="padding:var(--sp-2) var(--sp-3); background:rgba(8,145,178,.06);">
                            <i class="bi bi-info-circle u-c-x0891B2"></i>
                            Aparecen en el cuerpo de oficios emitidos para acreditar la base legal de IMATUR.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Contacto -->
    <div class="col-lg-4 col-md-12">
        <div class="sig-card h-100" style="border-top:3px solid #059669;">
            <div class="sig-card__head u-bdb-1px-solid-border-subtle" style="background:rgba(5,150,105,.04);">
                <div class="sig-card__title">
                    <i class="bi bi-telephone-fill u-c-x059669"></i> Contacto Institucional
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="telf_institucion">Teléfono</label>
                            <input id="telf_institucion" type="text" name="telf_institucion" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['telf_institucion']['valor'] ?? ''); ?>"
                                   placeholder="(0293) 431-4073">
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="correo_institucion">Correo electrónico</label>
                            <input id="correo_institucion" type="email" name="correo_institucion" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['correo_institucion']['valor'] ?? ''); ?>"
                                   placeholder="Sucreimatur@gmail.com">
                            <small class="u-c-text-tertiary">Aparece en el carnet, constancias y oficios. Es además el <strong>remitente</strong> de los correos de recuperación de contraseña.</small>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="direccion_institucion">Dirección</label>
                            <input id="direccion_institucion" type="text" name="direccion_institucion" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['direccion_institucion']['valor'] ?? ''); ?>"
                                   placeholder="Estado Sucre, municipio Sucre, Cumaná, Calle Sucre, Casa Nº11">
                            <small class="u-c-text-tertiary">Se imprime al pie del carnet institucional.</small>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="lema_institucion">Lema institucional</label>
                            <input id="lema_institucion" type="text" name="lema_institucion" class="sig-input"
                                   value="<?php echo htmlspecialchars($cfg['lema_institucion']['valor'] ?? ''); ?>"
                                   placeholder="Historia y Porvenir">
                            <small class="u-c-text-tertiary">Frase que cierra el carnet institucional.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<div class="tab-pane fade" id="metas" role="tabpanel" aria-labelledby="tab-metas" tabindex="0">
    <div class="cfg-pane__head">
        <div class="cfg-pane__icon" style="background:#7C3AED1a;color:#7C3AED;"><i class="bi bi-flag-fill"></i></div>
        <div>
            <h2 class="cfg-pane__title">Metas del año</h2>
            <p class="cfg-pane__desc">Cantidades planificadas para <?php echo date('Y'); ?>. Con ellas se calcula el cumplimiento en el Panel y en Indicadores.</p>
        </div>
    </div>
<div class="row g-4">
    <div class="col-md-6">
        <div class="sig-card" style="border-top:3px solid #7C3AED;">
            <div class="sig-card__body u-p-sp-5">
                <div class="u-ai-flex-start u-gap-sp-4" style="display:flex;">
                    <div class="u-ai-center u-jc-center u-fsh-0" style="width:44px; height:44px; border-radius:12px; background:rgba(124,58,237,.1); display:flex;">
                        <i class="bi bi-mortarboard-fill u-c-x7C3AED" style="font-size:1.2rem;"></i>
                    </div>
                    <div class="u-flex-1 u-minw-0">
                        <div class="u-fs-13px u-fw-700 u-c-text-primary u-mb-2px">Meta — Actividades Formativas</div>
                        <div class="u-fs-12px u-c-text-secondary u-mb-sp-4">Talleres, charlas e inducciones planificados para el año</div>
                        <div class="u-ai-center u-gap-sp-3" style="display:flex;">
                            <input type="number" name="meta_talleres_anio" class="sig-input"
                                   style="font-size:1.5rem;font-weight:800;text-align:center;color:#7C3AED;width:120px;padding:var(--sp-2) var(--sp-3);"
                                   min="0" value="<?php echo (int)($cfg['meta_talleres_anio']['valor'] ?? 0); ?>">
                            <span class="u-fs-13px u-c-text-tertiary">actividades para <?php echo date('Y'); ?></span>
                        </div>
                        <div class="u-mt-sp-2 u-fs-11px u-c-text-tertiary">0 = sin meta definida — el indicador se oculta</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="sig-card" style="border-top:3px solid #D97706;">
            <div class="sig-card__body u-p-sp-5">
                <div class="u-ai-flex-start u-gap-sp-4" style="display:flex;">
                    <div class="u-ai-center u-jc-center u-fsh-0" style="width:44px; height:44px; border-radius:12px; background:rgba(217,119,6,.1); display:flex;">
                        <i class="bi bi-geo-alt-fill u-c-xD97706" style="font-size:1.2rem;"></i>
                    </div>
                    <div class="u-flex-1 u-minw-0">
                        <div class="u-fs-13px u-fw-700 u-c-text-primary u-mb-2px">Meta — Rutas Turísticas</div>
                        <div class="u-fs-12px u-c-text-secondary u-mb-sp-4">Rutas planificadas para operar durante el año</div>
                        <div class="u-ai-center u-gap-sp-3" style="display:flex;">
                            <input type="number" name="meta_rutas_anio" class="sig-input"
                                   style="font-size:1.5rem;font-weight:800;text-align:center;color:#D97706;width:120px;padding:var(--sp-2) var(--sp-3);"
                                   min="0" value="<?php echo (int)($cfg['meta_rutas_anio']['valor'] ?? 0); ?>">
                            <span class="u-fs-13px u-c-text-tertiary">rutas para <?php echo date('Y'); ?></span>
                        </div>
                        <div class="u-mt-sp-2 u-fs-11px u-c-text-tertiary">0 = sin meta definida — el indicador se oculta</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<div class="tab-pane fade" id="alertas" role="tabpanel" aria-labelledby="tab-alertas" tabindex="0">
    <div class="cfg-pane__head">
        <div class="cfg-pane__icon" style="background:#EF44441a;color:#EF4444;"><i class="bi bi-bell-fill"></i></div>
        <div>
            <h2 class="cfg-pane__title">Alertas y asistencia</h2>
            <p class="cfg-pane__desc">Cuándo avisa el sistema (contratos y pasantías por vencer), cuánto margen hay al marcar asistencia y cuántas amonestaciones disparan la alerta de despido.</p>
        </div>
    </div>
<div class="row g-4">
    <!-- Umbrales de Alertas -->
    <div class="col-xl-9">
        <div class="sig-card h-100" style="border-top:3px solid #EF4444;">
            <div class="sig-card__head u-bdb-1px-solid-border-subtle" style="background:rgba(239,68,68,.04);">
                <div class="sig-card__title">
                    <i class="bi bi-bell-fill u-c-xEF4444"></i> Umbrales de Alertas
                </div>
                <span class="u-fs-11px u-c-text-tertiary">Días de anticipación · Panel Principal</span>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="u-ai-center u-jc-space-between u-gap-sp-4 u-p-sp-3-sp-4 u-bg-bg-muted-subtle u-br-8px u-bd-1px-solid-border-subtle" style="display:flex;">
                            <div>
                                <div class="u-fs-12px u-fw-600 u-c-text-primary u-mb-2px">
                                    <i class="bi bi-person-badge u-c-x3B82F6"></i> Contratos vencientes
                                </div>
                                <div class="u-fs-11px u-c-text-tertiary">Alertar con X días de anticipación</div>
                            </div>
                            <div class="u-ai-center u-gap-sp-2" style="display:flex;">
                                <input type="number" name="dias_preaviso_contrato" class="sig-input"
                                       style="width:72px;text-align:center;font-weight:700;font-size:15px;padding:var(--sp-1) var(--sp-2);"
                                       min="1" max="365"
                                       value="<?php echo (int)($cfg['dias_preaviso_contrato']['valor'] ?? 30); ?>">
                                <span class="u-fs-12px u-c-text-secondary">días</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="u-ai-center u-jc-space-between u-gap-sp-4 u-p-sp-3-sp-4 u-bg-bg-muted-subtle u-br-8px u-bd-1px-solid-border-subtle" style="display:flex;">
                            <div>
                                <div class="u-fs-12px u-fw-600 u-c-text-primary u-mb-2px">
                                    <i class="bi bi-journal-text" style="color:#0EA5E9;"></i> Pasantes culminando
                                </div>
                                <div class="u-fs-11px u-c-text-tertiary">Alertar con X días de anticipación</div>
                            </div>
                            <div class="u-ai-center u-gap-sp-2" style="display:flex;">
                                <input type="number" name="dias_preaviso_pasante" class="sig-input"
                                       style="width:72px;text-align:center;font-weight:700;font-size:15px;padding:var(--sp-1) var(--sp-2);"
                                       min="1" max="365"
                                       value="<?php echo (int)($cfg['dias_preaviso_pasante']['valor'] ?? 15); ?>">
                                <span class="u-fs-12px u-c-text-secondary">días</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="u-ai-center u-jc-space-between u-gap-sp-4 u-p-sp-3-sp-4 u-bg-bg-muted-subtle u-br-8px u-bd-1px-solid-border-subtle" style="display:flex;">
                            <div>
                                <div class="u-fs-12px u-fw-600 u-c-text-primary u-mb-2px">
                                    <i class="bi bi-alarm u-c-xEF4444"></i> Tolerancia de puntualidad
                                </div>
                                <div class="u-fs-11px u-c-text-tertiary">Minutos tras la hora de entrada antes de marcar impuntualidad</div>
                            </div>
                            <div class="u-ai-center u-gap-sp-2" style="display:flex;">
                                <input type="number" name="minutos_tolerancia_puntualidad" class="sig-input"
                                       style="width:72px;text-align:center;font-weight:700;font-size:15px;padding:var(--sp-1) var(--sp-2);"
                                       min="0" max="120"
                                       value="<?php echo (int)($cfg['minutos_tolerancia_puntualidad']['valor'] ?? 15); ?>">
                                <span class="u-fs-12px u-c-text-secondary">min</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="u-ai-center u-jc-space-between u-gap-sp-4 u-p-sp-3-sp-4 u-bg-bg-muted-subtle u-br-8px u-bd-1px-solid-border-subtle" style="display:flex;">
                            <div>
                                <div class="u-fs-12px u-fw-600 u-c-text-primary u-mb-2px">
                                    <i class="bi bi-box-arrow-right u-c-xD97706"></i> Tolerancia de salida anticipada
                                </div>
                                <div class="u-fs-11px u-c-text-tertiary">Minutos antes de la hora de salida del horario antes de exigir motivo</div>
                            </div>
                            <div class="u-ai-center u-gap-sp-2" style="display:flex;">
                                <input type="number" name="minutos_tolerancia_salida_temprana" class="sig-input"
                                       style="width:72px;text-align:center;font-weight:700;font-size:15px;padding:var(--sp-1) var(--sp-2);"
                                       min="0" max="120"
                                       value="<?php echo (int)($cfg['minutos_tolerancia_salida_temprana']['valor'] ?? 10); ?>">
                                <span class="u-fs-12px u-c-text-secondary">min</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="u-ai-center u-jc-space-between u-gap-sp-4 u-p-sp-3-sp-4 u-bg-bg-muted-subtle u-br-8px u-bd-1px-solid-border-subtle" style="display:flex;">
                            <div>
                                <div class="u-fs-12px u-fw-600 u-c-text-primary u-mb-2px">
                                    <i class="bi bi-exclamation-octagon" style="color:#DC2626;"></i> Causa de despido
                                </div>
                                <div class="u-fs-11px u-c-text-tertiary">Amonestaciones activas que disparan la alerta de causa de despido. Solo alerta: el egreso se procesa a mano.</div>
                            </div>
                            <div class="u-ai-center u-gap-sp-2" style="display:flex;">
                                <input type="number" name="amonestaciones_limite_despido" class="sig-input"
                                       style="width:72px;text-align:center;font-weight:700;font-size:15px;padding:var(--sp-1) var(--sp-2);"
                                       min="1" max="10"
                                       value="<?php echo (int)($cfg['amonestaciones_limite_despido']['valor'] ?? 3); ?>">
                                <span class="u-fs-12px u-c-text-secondary">amon.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<div class="tab-pane fade" id="correlativos" role="tabpanel" aria-labelledby="tab-correlativos" tabindex="0">
    <div class="cfg-pane__head">
        <div class="cfg-pane__icon" style="background:#6366F11a;color:#6366F1;"><i class="bi bi-hash"></i></div>
        <div>
            <h2 class="cfg-pane__title">Numeración de documentos</h2>
            <p class="cfg-pane__desc">Número desde el que continúa cada tipo de documento. Úselo solo si la institución ya venía numerando a mano.</p>
        </div>
    </div>
<div class="row g-4">
    <!-- Correlativo de Oficios -->
    <div class="col-md-6">
        <div class="sig-card h-100" style="border-top:3px solid #6366F1;">
            <div class="sig-card__head u-bdb-1px-solid-border-subtle" style="background:rgba(99,102,241,.04);">
                <div class="sig-card__title">
                    <i class="bi bi-hash u-c-x6366F1"></i> Correlativo de Oficios
                </div>
                <span class="u-fs-11px u-c-text-tertiary">Se reinicia automáticamente cada año</span>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="correlativo_oficio">Último N° emitido</label>
                            <input id="correlativo_oficio" type="number" name="correlativo_oficio" class="sig-input" min="0"
                                   style="text-align:center; font-size:1.1rem; font-weight:700;"
                                   value="<?php echo (int)($cfg['correlativo_oficio']['valor'] ?? 0); ?>">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="ano_correlativo">Año del correlativo</label>
                            <input id="ano_correlativo" type="number" name="ano_correlativo" class="sig-input" min="2020"
                                   style="text-align:center; font-size:1.1rem; font-weight:700;"
                                   value="<?php echo (int)($cfg['ano_correlativo']['valor'] ?? date('Y')); ?>">
                        </div>
                    </div>
                    <div class="col-12">
                        <?php
                        $corrSig = str_pad((int)($cfg['correlativo_oficio']['valor'] ?? 0) + 1, 3, '0', STR_PAD_LEFT);
                        $anioSig = (int)($cfg['ano_correlativo']['valor'] ?? date('Y'));
                        ?>
                        <div class="u-ai-center u-jc-space-between u-p-sp-3-sp-4 u-br-8px" style="display:flex; background:rgba(99,102,241,.06); border:1px solid rgba(99,102,241,.2);">
                            <span class="u-fs-12px u-c-text-secondary">Próximo oficio:</span>
                            <span class="u-fs-1rem u-fw-800 u-c-x6366F1 u-ff-font-mono">
                                <?php echo $corrSig . '/' . $anioSig; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Correlativos por tipo de documento: dónde continúa la numeración de cada uno -->
    <?php
    $correlativos = [];
    foreach ($cfg as $clave => $info) {
        if (str_starts_with($clave, 'correlativo_oficio_')) $correlativos[$clave] = $info;
    }
    ksort($correlativos);
    ?>
    <?php if ($correlativos): ?>
    <div class="col-md-6">
        <div class="sig-card h-100" style="border-top:3px solid #6366F1;">
            <div class="sig-card__head u-bdb-1px-solid-border-subtle" style="background:rgba(99,102,241,.04);">
                <div class="sig-card__title">
                    <i class="bi bi-123 u-c-x6366F1"></i> Correlativos por documento
                </div>
                <span class="u-fs-11px u-c-text-tertiary">Último N° emitido; el próximo es el siguiente</span>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <p class="u-fs-11px u-c-text-tertiary" style="margin:0 0 var(--sp-3);">
                    Si la institución ya venía numerando a mano, escriba aquí el último número usado este año para que el
                    sistema continúe desde ahí y no repita oficios.
                </p>
                <?php foreach ($correlativos as $clave => $info):
                    $mod  = substr($clave, strlen('correlativo_oficio_'));
                    $anio = (int)($cfg['ano_correlativo_' . $mod]['valor'] ?? 0) ?: (int)date('Y');
                    $desc = trim((string)($info['descripcion'] ?? '')) ?: ucfirst($mod);
                ?>
                <div class="u-ai-center u-jc-space-between u-gap-sp-3" style="display:flex;padding:6px 0;border-bottom:1px solid var(--border-subtle);">
                    <label class="u-fs-12px u-c-text-secondary" for="<?php echo $clave; ?>" style="flex:1;">
                        <?php echo htmlspecialchars($desc); ?>
                        <span class="u-c-text-tertiary">· año <?php echo $anio; ?></span>
                    </label>
                    <input id="<?php echo $clave; ?>" type="number" name="<?php echo $clave; ?>" class="sig-input" min="0"
                           style="width:84px;text-align:center;font-weight:700;"
                           value="<?php echo (int)($info['valor'] ?? 0); ?>">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
</div>

<?php if ($hayBienes): ?>
<div class="tab-pane fade" id="bienes" role="tabpanel" aria-labelledby="tab-bienes" tabindex="0">
    <div class="cfg-pane__head">
        <div class="cfg-pane__icon" style="background:#B453091a;color:#B45309;"><i class="bi bi-box-seam"></i></div>
        <div>
            <h2 class="cfg-pane__title">Bienes</h2>
            <p class="cfg-pane__desc">Cargo y departamento que firman traslados, mantenimientos y desincorporaciones de bienes.</p>
        </div>
    </div>
<div class="row g-4">
    <!-- Bienes: quién autoriza los movimientos (mig. 063) -->
    <?php
    $deptoAut = (int)($cfg['bienes_depto_autoriza']['valor'] ?? 0);
    $cargoAut = (int)($cfg['bienes_cargo_autoriza']['valor'] ?? 0);
    ?>
    <?php if (isset($cfg['bienes_depto_autoriza'], $cfg['bienes_cargo_autoriza'])): ?>
    <div class="col-xl-7">
        <div class="sig-card h-100" style="border-top:3px solid #B45309;">
            <div class="sig-card__head u-bdb-1px-solid-border-subtle" style="background:rgba(180,83,9,.04);">
                <div class="sig-card__title">
                    <i class="bi bi-box-seam" style="color:#B45309;"></i> Bienes: quién autoriza los movimientos
                </div>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <p class="u-fs-11px u-c-text-tertiary" style="margin:0 0 var(--sp-3);">
                    Los traslados, mantenimientos y desincorporaciones los autoriza quien ocupe este cargo en este
                    departamento. Si el cargo queda vacante, el sistema no deja registrar movimientos.
                </p>
                <div class="row g-3">
                    <div class="col-12">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="bienes_depto_autoriza">Departamento</label>
                            <select id="bienes_depto_autoriza" name="bienes_depto_autoriza" class="sig-select">
                                <?php foreach ($data['departamentos'] ?? [] as $d): ?>
                                    <option value="<?php echo (int)$d->id; ?>" <?php echo (int)$d->id === $deptoAut ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($d->nombre); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="sig-field u-m-0">
                            <label class="sig-field__label" for="bienes_cargo_autoriza">Cargo</label>
                            <select id="bienes_cargo_autoriza" name="bienes_cargo_autoriza" class="sig-select">
                                <?php foreach ($data['cargos'] ?? [] as $c): ?>
                                    <option value="<?php echo (int)$c->id; ?>" <?php echo (int)$c->id === $cargoAut ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c->nombre); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
</div>
<?php endif; ?>

<div class="tab-pane fade" id="operacion" role="tabpanel" aria-labelledby="tab-operacion" tabindex="0">
    <div class="cfg-pane__head">
        <div class="cfg-pane__icon" style="background:#0D94881a;color:#0D9488;"><i class="bi bi-signpost-split-fill"></i></div>
        <div>
            <h2 class="cfg-pane__title">Rutas y formación</h2>
            <p class="cfg-pane__desc">Tope de personas por día en las rutas turísticas y edades para inscribir niños sin cédula en talleres.</p>
        </div>
    </div>
<div class="row g-4">
    <!-- Rutas Turísticas (mig. 079 — T-I) -->
    <div class="col-md-6">
        <div class="sig-card h-100" style="border-top:3px solid #0D9488;">
            <div class="sig-card__head u-bdb-1px-solid-border-subtle" style="background:rgba(13,148,136,.04);">
                <div class="sig-card__title">
                    <i class="bi bi-signpost-split-fill" style="color:#0D9488;"></i> Rutas Turísticas
                </div>
                <span class="u-fs-11px u-c-text-tertiary">Cupo de atención</span>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div class="u-ai-center u-jc-space-between u-gap-sp-4 u-p-sp-3-sp-4 u-bg-bg-muted-subtle u-br-8px u-bd-1px-solid-border-subtle" style="display:flex;">
                    <div>
                        <div class="u-fs-12px u-fw-600 u-c-text-primary u-mb-2px">
                            <i class="bi bi-people-fill" style="color:#0D9488;"></i> Personas por día
                        </div>
                        <div class="u-fs-11px u-c-text-tertiary">
                            Máximo de participantes atendidos en una misma fecha, sumando todas las salidas.
                            Es una <strong>advertencia</strong>, no un bloqueo. 0 = sin tope.
                        </div>
                    </div>
                    <div class="u-ai-center u-gap-sp-2" style="display:flex;">
                        <input type="number" name="rutas_cupo_diario" class="sig-input"
                               style="width:72px;text-align:center;font-weight:700;font-size:15px;padding:var(--sp-1) var(--sp-2);"
                               min="0" max="1000"
                               value="<?php echo (int)($cfg['rutas_cupo_diario']['valor'] ?? 60); ?>">
                        <span class="u-fs-12px u-c-text-secondary">pers.</span>
                    </div>
                </div>
                <div class="u-fs-11px u-c-text-tertiary u-mt-sp-3">
                    Las restricciones de edad y las condiciones de cada recorrido
                    (Exploradores 4–16, Río Brito desde 12…) se configuran
                    <a href="<?php echo URL_ROOT; ?>/rutas/index">en cada ruta del catálogo</a>, no aquí.
                </div>
            </div>
        </div>
    </div>
    <!-- Formación (mig. 093) -->
    <div class="col-md-6">
        <div class="sig-card h-100" style="border-top:3px solid #DB2777;">
            <div class="sig-card__head u-bdb-1px-solid-border-subtle" style="background:rgba(219,39,119,.04);">
                <div class="sig-card__title">
                    <i class="bi bi-easel2-fill" style="color:#DB2777;"></i> Formación
                </div>
                <span class="u-fs-11px u-c-text-tertiary">Participantes sin cédula</span>
            </div>
            <div class="sig-card__body u-p-sp-4">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="u-ai-center u-jc-space-between u-gap-sp-4 u-p-sp-3-sp-4 u-bg-bg-muted-subtle u-br-8px u-bd-1px-solid-border-subtle" style="display:flex;">
                            <div>
                                <div class="u-fs-12px u-fw-600 u-c-text-primary u-mb-2px">
                                    <i class="bi bi-person-hearts" style="color:#DB2777;"></i> Edad mínima sin cédula
                                </div>
                                <div class="u-fs-11px u-c-text-tertiary">Menor edad para inscribir a un niño o niña sin cédula en un taller, charla o inducción.</div>
                            </div>
                            <div class="u-ai-center u-gap-sp-2" style="display:flex;">
                                <input type="number" name="talleres_edad_libre_min" class="sig-input"
                                       style="width:72px;text-align:center;font-weight:700;font-size:15px;padding:var(--sp-1) var(--sp-2);"
                                       min="0" max="17"
                                       value="<?php echo (int)($cfg['talleres_edad_libre_min']['valor'] ?? 5); ?>">
                                <span class="u-fs-12px u-c-text-secondary">años</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="u-ai-center u-jc-space-between u-gap-sp-4 u-p-sp-3-sp-4 u-bg-bg-muted-subtle u-br-8px u-bd-1px-solid-border-subtle" style="display:flex;">
                            <div>
                                <div class="u-fs-12px u-fw-600 u-c-text-primary u-mb-2px">
                                    <i class="bi bi-person-vcard" style="color:#DB2777;"></i> Edad máxima sin cédula
                                </div>
                                <div class="u-fs-11px u-c-text-tertiary">Desde el año siguiente el participante se inscribe con su cédula.</div>
                            </div>
                            <div class="u-ai-center u-gap-sp-2" style="display:flex;">
                                <input type="number" name="talleres_edad_libre_max" class="sig-input"
                                       style="width:72px;text-align:center;font-weight:700;font-size:15px;padding:var(--sp-1) var(--sp-2);"
                                       min="1" max="17"
                                       value="<?php echo (int)($cfg['talleres_edad_libre_max']['valor'] ?? 11); ?>">
                                <span class="u-fs-12px u-c-text-secondary">años</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<div class="tab-pane fade" id="cmi" role="tabpanel" aria-labelledby="tab-cmi" tabindex="0">
    <div class="cfg-pane__head">
        <div class="cfg-pane__icon" style="background:#0F172A1a;color:#0F172A;"><i class="bi bi-bullseye"></i></div>
        <div>
            <h2 class="cfg-pane__title">Rangos del CMI</h2>
            <p class="cfg-pane__desc">Límites del Cuadro de Mando Integral que deciden el color de cada indicador en Indicadores y en el Panel.</p>
        </div>
    </div>
<div class="sig-card u-m-0">
    <div class="sig-card__body u-p-sp-4">
        <p class="u-fs-12px u-c-text-tertiary u-mb-sp-3">
            Límites del Mapa Estratégico (Apéndice D del tomo). Entre el límite <strong>deseable</strong> y el de
            <strong>peligro</strong> queda la franja de <strong>precaución</strong>. Se aplican en la pestaña CMI de
            Indicadores y en las tarjetas del panel que miden lo mismo (ocupación y deterioro de bienes).
            La Presidencia los revisa cada trimestre.
        </p>
        <div class="sig-table-wrap" data-no-export>
            <table class="sig-table">
                <thead><tr><th>Perspectiva</th><th>Indicador</th><th class="text-center">Sentido</th>
                    <th class="text-center">Deseable</th><th class="text-center">Peligro</th><th>Franjas vigentes</th></tr></thead>
                <tbody>
                <?php $persp = Cmi::perspectivas();
                foreach (Cmi::definiciones() as $cod => $def):
                    if ($def['dir'] === null) continue;
                    [$dirL, $desL, $pelL] = Cmi::limites($cod, $cfg);
                    $alto = $def['dir'] === Indicador::ALTO; ?>
                    <tr>
                        <td class="u-fs-12px"><?php echo htmlspecialchars($persp[$def['perspectiva']][0]); ?></td>
                        <td class="cell-strong u-fs-12px"><?php echo htmlspecialchars($def['nombre']); ?></td>
                        <td class="u-ta-center u-fs-11px"><?php echo $alto ? '<i class="bi bi-arrow-up"></i> más es mejor' : '<i class="bi bi-arrow-down"></i> menos es mejor'; ?></td>
                        <td class="text-center">
                            <label class="visually-hidden" for="cmi_<?php echo $cod; ?>_deseable">Deseable <?php echo htmlspecialchars($def['nombre']); ?></label>
                            <div class="u-ai-center u-jc-center" style="display:flex;gap:4px;"><span class="u-fs-12px"><?php echo $alto ? '≥' : '<'; ?></span>
                            <input id="cmi_<?php echo $cod; ?>_deseable" type="number" step="0.1" min="0" max="100" class="sig-input" style="width:76px;text-align:center;font-weight:700;"
                                   name="cmi_<?php echo $cod; ?>_deseable" value="<?php echo Indicador::num($desL); ?>"><span class="u-fs-12px">%</span></div>
                        </td>
                        <td class="text-center">
                            <label class="visually-hidden" for="cmi_<?php echo $cod; ?>_peligro">Peligro <?php echo htmlspecialchars($def['nombre']); ?></label>
                            <div class="u-ai-center u-jc-center" style="display:flex;gap:4px;"><span class="u-fs-12px"><?php echo $alto ? '<' : '>'; ?></span>
                            <input id="cmi_<?php echo $cod; ?>_peligro" type="number" step="0.1" min="0" max="100" class="sig-input" style="width:76px;text-align:center;font-weight:700;"
                                   name="cmi_<?php echo $cod; ?>_peligro" value="<?php echo Indicador::num($pelL); ?>"><span class="u-fs-12px">%</span></div>
                        </td>
                        <td><?php echo sigtur_rangos_html(Indicador::franjas($dirL, $desL, $pelL)); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>

<div class="tab-pane fade" id="legal" role="tabpanel" aria-labelledby="tab-legal" tabindex="0">
    <div class="cfg-pane__head">
        <div class="cfg-pane__icon" style="background:#7C3AED1a;color:#7C3AED;"><i class="bi bi-journal-bookmark-fill"></i></div>
        <div>
            <h2 class="cfg-pane__title">Fundamento legal</h2>
            <p class="cfg-pane__desc">Texto legal que cierra cada tipo de constancia de trabajo.</p>
        </div>
    </div>
<div class="sig-card u-m-0">
    <div class="sig-card__body u-p-sp-4">
        <p class="u-fs-12px u-c-text-tertiary u-mb-sp-3">
            Texto que sigue a «Constancia que se expide a solicitud de la parte interesada, de conformidad con…».
            Vacío = la constancia no cita ley. El Acta de Amonestación cita siempre el literal del art. 79 de la LOTTT
            que se elige al registrarla.
        </p>
        <div class="row g-3">
        <?php foreach (Constancia::TIPOS as $tipoC => $labelC): $kc = 'fundamento_constancia_' . $tipoC; if (!isset($cfg[$kc])) continue; ?>
            <div class="col-md-6">
                <div class="sig-field u-m-0">
                    <label class="sig-field__label" for="<?php echo $kc; ?>"><?php echo htmlspecialchars($labelC); ?></label>
                    <textarea id="<?php echo $kc; ?>" name="<?php echo $kc; ?>" class="sig-textarea js-no-capitalize" rows="2"
                              placeholder="Ej.: el artículo … de la Ley …"><?php echo htmlspecialchars($cfg[$kc]['valor'] ?? ''); ?></textarea>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
</div>
</div>

        </div>

        <?php /* La sección NÓMINA vivía aquí; sus parámetros están en /nomina/parametros
                 (menú Nómina → Parámetros) desde el 2026-09-14. */ ?>

        <div class="cfg-save">
            <span class="cfg-save__estado" id="cfgEstado">Sin cambios.</span>
            <a href="<?php echo URL_ROOT; ?>/dashboard/index" class="btn-sig btn-sig--ghost">
                <i class="bi bi-x-lg"></i> Cancelar
            </a>
            <button type="submit" class="btn-sig btn-sig--primary" style="padding:0 var(--sp-8);">
                <i class="bi bi-check-lg"></i> Guardar Configuración
            </button>
        </div>
    </div>
</div>

</form>

<script>
(function () {
    var form = document.getElementById('cfgForm');
    var campoSeccion = document.getElementById('cfgSeccion');
    var estado = document.getElementById('cfgEstado');
    if (!form || typeof bootstrap === 'undefined') return;

    function mostrar(id) {
        var btn = document.getElementById('tab-' + id);
        if (btn) bootstrap.Tab.getOrCreateInstance(btn).show();
    }

    // Abrir la sección del enlace (#cmi desde Indicadores, o la que se estaba editando al guardar).
    var inicial = (location.hash || '').replace('#', '');
    if (inicial && document.getElementById('tab-' + inicial)) mostrar(inicial);
    campoSeccion.value = document.querySelector('.cfg-nav__item.active').id.replace('tab-', '');

    document.querySelectorAll('.cfg-nav__item').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            var id = btn.id.replace('tab-', '');
            campoSeccion.value = id;
            history.replaceState(null, '', '#' + id);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });

    // Marca qué secciones tienen cambios sin guardar.
    var iniciales = new Map();
    form.querySelectorAll('.tab-pane input, .tab-pane select, .tab-pane textarea').forEach(function (el) {
        iniciales.set(el, el.value);
    });
    function revisar() {
        var sucias = [];
        form.querySelectorAll('.tab-pane').forEach(function (pane) {
            var cambio = false;
            pane.querySelectorAll('input, select, textarea').forEach(function (el) {
                if (iniciales.has(el) && iniciales.get(el) !== el.value) cambio = true;
            });
            var btn = document.getElementById('tab-' + pane.id);
            if (btn) btn.classList.toggle('is-dirty', cambio);
            if (cambio && btn) sucias.push(btn.querySelector('.cfg-nav__name').textContent);
        });
        estado.classList.toggle('is-dirty', sucias.length > 0);
        estado.textContent = sucias.length
            ? 'Cambios sin guardar en: ' + sucias.join(', ') + '.'
            : 'Sin cambios.';
        return sucias.length;
    }
    form.addEventListener('input', revisar);
    form.addEventListener('change', revisar);

    // Un campo inválido en una sección oculta: abrir esa sección para que se vea el error.
    form.addEventListener('invalid', function (e) {
        var pane = e.target.closest('.tab-pane');
        if (pane && !pane.classList.contains('active')) mostrar(pane.id);
    }, true);

    var enviando = false;
    form.addEventListener('submit', function () { enviando = true; });
    window.addEventListener('beforeunload', function (e) {
        if (!enviando && revisar() > 0) { e.preventDefault(); e.returnValue = ''; }
    });
})();
</script>

<?php require_once '../app/views/inc/footer.php'; ?>
