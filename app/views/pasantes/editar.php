<?php require_once '../app/views/inc/header.php'; ?>

<div class="page__head anim-slide-up">
    <div class="page__title-block">
        <div class="page__eyebrow">
            <a href="<?php echo URL_ROOT; ?>/pasantes/index" style="color:inherit; text-decoration:none;">Pasantes</a> · Editar Expediente
        </div>
        <h1 class="page__title"><?php echo $data['pasante']->nombre . ' ' . $data['pasante']->apellido; ?></h1>
        <p class="page__subtitle">Modificar datos académicos, estado institucional y evaluación final.</p>
    </div>
    <div class="page__actions">
        <a href="<?php echo URL_ROOT; ?>/pasantes/detalle/<?php echo $data['pasante']->id; ?>" class="btn-sig btn-sig--ghost">
            <i class="bi bi-arrow-left"></i> Cancelar
        </a>
    </div>
</div>

<div class="sig-card anim-slide-up" style="max-width:900px; margin:0 auto var(--sp-8);">
    <div class="sig-card__body u-p-sp-8">
        <form action="<?php echo URL_ROOT; ?>/pasantes/editar/<?php echo $data['pasante']->id; ?>" method="POST">
            <input type="hidden" name="id_persona" value="<?php echo $data['pasante']->id_persona; ?>">

            <!-- Datos Personales -->
            <div class="u-ai-center u-gap-sp-3 u-mb-sp-6 u-bdb-1px-solid-border-subtle u-pb-sp-3" style="display:flex;">
                <i class="bi bi-person-bounding-box u-fs-20px u-c-brand-500"></i>
                <h3 class="u-fs-18px u-fw-700 u-c-text-primary u-m-0">Datos Personales</h3>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="sig-field">
                        <label class="sig-field__label" for="cedula">Cédula de Identidad <span class="req">*</span></label>
                        <input id="cedula" type="text" name="cedula" class="sig-input" required
                               value="<?php echo htmlspecialchars($data['pasante']->cedula ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="sig-field">
                        <label class="sig-field__label" for="nombre">Nombres <span class="req">*</span></label>
                        <input id="nombre" type="text" name="nombre" class="sig-input" required
                               value="<?php echo htmlspecialchars($data['pasante']->nombre ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="sig-field">
                        <label class="sig-field__label" for="apellido">Apellidos <span class="req">*</span></label>
                        <input id="apellido" type="text" name="apellido" class="sig-input" required
                               value="<?php echo htmlspecialchars($data['pasante']->apellido ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- Datos Académicos -->
            <div class="u-ai-center u-gap-sp-3 u-mb-sp-6 u-bdb-1px-solid-border-subtle u-pb-sp-3" style="display:flex; margin-top:var(--sp-6);">
                <i class="bi bi-building u-fs-20px u-c-brand-500"></i>
                <h3 class="u-fs-18px u-fw-700 u-c-text-primary u-m-0">Datos Académicos e Institucionales</h3>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="sig-field">
                        <label class="sig-field__label" for="institucion">Institución de Origen <span class="req">*</span></label>
                        <input id="institucion" type="text" name="institucion" class="sig-input" required
                               value="<?php echo htmlspecialchars($data['pasante']->institucion ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="sig-field">
                        <label class="sig-field__label" for="carrera">Carrera / Especialidad <span class="req">*</span></label>
                        <input id="carrera" type="text" name="carrera" class="sig-input" required
                               value="<?php echo htmlspecialchars($data['pasante']->carrera ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="sig-field">
                        <label class="sig-field__label" for="id_tutor_institucional">Tutor Institucional (IMATUR)</label>
                        <select id="id_tutor_institucional" name="id_tutor_institucional" class="sig-select">
                            <option value="">-- Sin asignar --</option>
                            <?php foreach ($data['empleados'] ?? [] as $e): ?>
                                <option value="<?php echo $e->id; ?>"
                                    <?php echo ($data['pasante']->id_tutor_institucional == $e->id) ? 'selected' : ''; ?>>
                                    <?php echo $e->nombre . ' ' . $e->apellido; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-12">
                    <div class="sig-field">
                        <label class="sig-field__label" for="tutor_externo">
                            Responsable externo
                            <span class="u-fw-400 u-c-text-tertiary u-fs-11px"> — Persona en la institución a quien se dirige la carta de aceptación</span>
                        </label>
                        <input id="tutor_externo" type="text" name="tutor_externo" class="sig-input"
                               value="<?php echo htmlspecialchars($data['pasante']->tutor_externo ?? ''); ?>"
                               placeholder="Ej: Prof. Rosa Rincón, Responsable de Gestión de Proyecto">
                    </div>
                </div>
                <?php if (!empty($data['pasante']->oficio_aceptacion)): ?>
                <div class="col-md-6">
                    <div class="sig-field">
                        <label for="pasaedit_nro_carta" class="sig-field__label">N° Carta de aceptación</label>
                        <input id="pasaedit_nro_carta" type="text" class="sig-input" readonly
                               value="<?php echo htmlspecialchars($data['pasante']->oficio_aceptacion ?? ''); ?>"
                               style="font-family:var(--font-mono);background:var(--bg-muted);cursor:default;">
                        <small class="u-c-text-tertiary u-fs-11px">
                            <i class="bi bi-lock"></i> El agrupamiento se gestiona desde el botón "Aprobar" en el detalle.
                        </small>
                    </div>
                </div>
                <?php endif; ?>
                <div class="col-md-3">
                    <div class="sig-field">
                        <label class="sig-field__label" for="fecha_inicio">Fecha Inicio</label>
                        <input id="fecha_inicio" type="date" name="fecha_inicio" class="sig-input"
                               value="<?php echo htmlspecialchars($data['pasante']->fecha_inicio ?? ''); ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="sig-field">
                        <label class="sig-field__label" for="fecha_fin">Fecha Culminación</label>
                        <input id="fecha_fin" type="date" name="fecha_fin" class="sig-input"
                               value="<?php echo htmlspecialchars($data['pasante']->fecha_fin ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- Estado y Evaluación -->
            <div class="u-ai-center u-gap-sp-3 u-mb-sp-6 u-bdb-1px-solid-border-subtle u-pb-sp-3" style="display:flex; margin-top:var(--sp-6);">
                <i class="bi bi-clipboard2-check u-fs-20px u-c-brand-500"></i>
                <h3 class="u-fs-18px u-fw-700 u-c-text-primary u-m-0">Estado y Evaluación</h3>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="sig-field">
                        <label class="sig-field__label" for="selectEstado">Estado Institucional <span class="req">*</span></label>
                        <select name="estado" id="selectEstado" class="sig-select" required onchange="toggleEvaluacion()">
                            <?php
                            $estados = ['Postulado', 'Aceptado', 'En Curso', 'Culminado', 'Rechazado'];
                            foreach ($estados as $est):
                            ?>
                                <option value="<?php echo $est; ?>"
                                    <?php echo ($data['pasante']->estado == $est) ? 'selected' : ''; ?>>
                                    <?php echo $est; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="col-md-6 seccion-evaluacion" id="campoEvaluacion"
                     style="<?php echo ($data['pasante']->estado == 'Culminado') ? '' : 'display:none;'; ?>">
                    <div class="sig-field">
                        <label class="sig-field__label" for="evaluacion">Evaluación / Comentario Final</label>
                        <textarea id="evaluacion" name="evaluacion" class="sig-textarea" rows="2"
                                  placeholder="Observaciones del tutor sobre el desempeño..."><?php echo $data['pasante']->evaluacion ?? ''; ?></textarea>
                    </div>
                </div>

                <div class="col-md-2 seccion-evaluacion" id="campoNota"
                     style="<?php echo ($data['pasante']->estado == 'Culminado') ? '' : 'display:none;'; ?>">
                    <div class="sig-field">
                        <label class="sig-field__label" for="nota">Nota (0–20)</label>
                        <input id="nota" type="number" name="nota" class="sig-input" min="0" max="20" step="0.01"
                               placeholder="Ej: 18.5"
                               value="<?php echo $data['pasante']->nota ?? ''; ?>">
                    </div>
                </div>
            </div>

            <div class="u-jc-flex-end u-gap-sp-3 u-bdt-1px-solid-border-subtle" style="display:flex; padding-top:var(--sp-6);">
                <a href="<?php echo URL_ROOT; ?>/pasantes/eliminar/<?php echo $data['pasante']->id; ?>"
                   class="btn-sig btn-sig--danger"
                   data-confirmar="¿Desactivar este pasante?" data-confirmar-tipo="peligro" data-confirmar-aceptar="Desactivar"
                   data-confirmar-detalle="Podrá recuperarlo desde la Papelera.">
                    <i class="bi bi-trash"></i> Desactivar
                </a>
                <button type="submit" class="btn-sig btn-sig--primary" style="padding:0 var(--sp-10); height:48px; font-size:16px;">
                    <i class="bi bi-check-lg"></i> Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleEvaluacion() {
    const estado = document.getElementById('selectEstado').value;
    const mostrar = estado === 'Culminado';
    document.getElementById('campoEvaluacion').style.display = mostrar ? '' : 'none';
    document.getElementById('campoNota').style.display = mostrar ? '' : 'none';
}
</script>

<?php require_once '../app/views/inc/footer.php'; ?>
