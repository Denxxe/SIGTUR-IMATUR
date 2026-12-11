<?php
/**
 * Bloque de firma de la institución, igual en todo documento (Documento::firmante()).
 *
 * Opciones en $df antes del require:
 *   'sello'      => true   muestra el recuadro «Sello» a la derecha de la firma
 *   'resolucion' => true   imprime la resolución y la gaceta de designación (por defecto sí)
 *   'cedula'     => true   imprime la cédula del firmante si está configurada
 *   'atentamente'=> false  antepone «Atentamente,»
 * La vista es standalone: el estilo va en línea para no depender de su CSS.
 */
$__df = array_merge(['sello' => false, 'resolucion' => true, 'cedula' => false, 'atentamente' => false], $df ?? []);
$__f  = Documento::firmante();
$__e  = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<div class="doc-firma" style="margin-top:30px; text-align:center; page-break-inside:avoid; break-inside:avoid;">
    <?php if ($__df['atentamente']): ?>
        <div style="margin-bottom:40px;">Atentamente,</div>
    <?php endif; ?>
    <div style="display:inline-flex; align-items:flex-end; gap:28px;">
        <div>
            <div style="width:260px; border-top:1px solid #000; margin:0 auto 4px;"></div>
            <div style="font-weight:700; text-transform:uppercase; font-size:12.5px;"><?php echo $__e($__f['nombre']); ?></div>
            <?php if ($__df['cedula'] && $__f['cedula'] !== ''): ?>
                <div style="font-size:11.5px;">C.I. <?php echo $__e(Documento::cedula($__f['cedula'])); ?></div>
            <?php endif; ?>
            <div style="font-size:12px;"><?php echo $__e($__f['cargo']); ?> del Instituto Municipal Autónomo de Turismo</div>
            <?php if ($__df['resolucion'] && $__f['resolucion'] !== ''): ?>
                <div style="font-size:10px; color:#333; max-width:360px; margin:2px auto 0; line-height:1.35;"><?php echo $__e($__f['resolucion']); ?></div>
            <?php endif; ?>
        </div>
        <?php if ($__df['sello']): ?>
            <div style="width:92px; height:92px; border:1px dashed #999; border-radius:50%; display:flex; align-items:center;
                        justify-content:center; font-size:9.5px; color:#999;">Sello</div>
        <?php endif; ?>
    </div>
</div>
<?php unset($df, $__df, $__f, $__e); ?>
