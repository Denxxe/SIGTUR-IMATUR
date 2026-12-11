<?php
/**
 * Pie institucional (dirección · teléfono · correo), igual en todo documento.
 * Sale de /config (Documento::pie()); antes cinco vistas lo traían escrito a mano
 * con otra redacción. Queda al final del contenido, separado por una línea.
 */
$__p = Documento::pie();
$__e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$__extra = array_filter([$__p['telefono'] !== '' ? 'Telf.: ' . $__p['telefono'] : '',
                         $__p['correo'] !== '' ? 'Correo: ' . $__p['correo'] : '']);
?>
<div class="doc-pie" style="margin-top:28px; padding-top:7px; border-top:1px solid #999; text-align:center;
            font-family:Arial, Helvetica, sans-serif; font-size:9.5px; color:#555; line-height:1.5;
            page-break-inside:avoid; break-inside:avoid;">
    <?php echo $__e($__p['direccion']); ?>
    <?php if ($__extra): ?><br><?php echo $__e(implode('  ·  ', $__extra)); ?><?php endif; ?>
</div>
<?php unset($__p, $__e, $__extra); ?>
