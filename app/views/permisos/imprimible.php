<?php
/**
 * Permiso o reposo laboral — documento imprimible (2026-12-11).
 *   Pendiente           → «Solicitud de Permiso/Reposo» (para firmar y tramitar).
 *   Aprobado            → «Constancia de Permiso/Reposo».
 *   Rechazado / Anulado → el mismo documento con sello de agua del estado.
 * El número sale del id del registro (PL-0007/2026, año de inicio), igual que el
 * folio EXP- del expediente: no hay correlativo aparte ni se recicla.
 */
$pl  = $data['permiso'];
$e   = $data['empleado'];
$v   = fn($x) => htmlspecialchars((string)($x ?? ''), ENT_QUOTES, 'UTF-8');
$cat = $pl->categoria === 'Reposo' ? 'Reposo' : 'Permiso';
$esReposo = $cat === 'Reposo';
$estado   = (string)$pl->estado;
$titulo   = ($estado === 'Pendiente' ? 'Solicitud de ' : 'Constancia de ') . $cat;
$numero   = 'PL-' . str_pad((string)$pl->id, 4, '0', STR_PAD_LEFT) . '/' . date('Y', strtotime($pl->fecha_inicio));
$sello    = in_array($estado, ['Rechazado', 'Anulado'], true) ? mb_strtoupper($estado, 'UTF-8') : '';

$gen        = strtoupper((string)($e->genero ?? ''));
$ciudadano  = Documento::ciudadano($gen);
$adscrito   = $gen === 'F' ? 'adscrita' : ($gen === 'M' ? 'adscrito' : 'adscrito(a)');
$nombreEmp  = mb_strtoupper(trim(($e->nombre ?? '') . ' ' . ($e->apellido ?? '')), 'UTF-8');
$cedulaEmp  = Documento::cedula($e->cedula ?? '');
$desde      = Documento::fechaLarga($pl->fecha_inicio);
$hasta      = Documento::fechaLarga($pl->fecha_fin);
$mismoDia   = $pl->fecha_inicio === $pl->fecha_fin;
$dias       = (int)$pl->dias_solicitados;
$duracion   = trim((string)$pl->duracion) !== '' ? $pl->duracion : ($dias . ($dias === 1 ? ' día' : ' días'));
// Días de reincorporación: el siguiente día hábil (sin fines de semana) tras «hasta».
$reinc = strtotime($pl->fecha_fin . ' +1 day');
while ((int)date('N', $reinc) >= 6) $reinc = strtotime('+1 day', $reinc);
$tipoTxt = mb_strtolower($pl->tipo_permiso, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title><?php echo $v($titulo . ' — ' . $numero); ?></title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Times New Roman', serif; font-size:12pt; color:#000; background:#fff; }
  .page { width:21cm; min-height:29.7cm; margin:0 auto; padding:1.6cm 2.2cm; position:relative; }
  .doc-nro { display:flex; justify-content:space-between; font-size:11pt; margin:0.2cm 0 0.6cm; }
  .titulo { text-align:center; font-size:14pt; font-weight:bold; text-transform:uppercase; text-decoration:underline; letter-spacing:1px; margin-bottom:0.7cm; }
  .cuerpo { line-height:1.75; text-align:justify; margin-bottom:0.45cm; }
  table.datos { width:100%; border-collapse:collapse; font-size:11pt; margin:0.2cm 0 0.5cm; }
  table.datos th, table.datos td { border:1px solid #000; padding:5px 8px; text-align:left; vertical-align:top; }
  table.datos th { background:#eee; width:32%; font-weight:bold; font-size:10pt; text-transform:uppercase; letter-spacing:.3px; }
  table.datos .seccion { background:#d9d9d9; text-align:center; font-size:10pt; }
  .nota { font-size:10pt; line-height:1.5; text-align:justify; margin-bottom:0.4cm; }
  .firmas { display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.8cm; margin-top:1.4cm; font-size:10pt; text-align:center; page-break-inside:avoid; }
  .firmas .linea { border-top:1px solid #000; margin-bottom:4px; }
  .firmas b { display:block; text-transform:uppercase; font-size:9.5pt; }
  .sello-agua { position:absolute; top:42%; left:0; right:0; text-align:center; font-size:68pt; font-weight:bold;
                color:rgba(220,38,38,.17); transform:rotate(-24deg); pointer-events:none; font-family:Arial, sans-serif; }
  .btn-print { position:fixed; top:12px; right:12px; padding:8px 18px; background:#2563EB; color:#fff; border:none; border-radius:6px; font-size:13px; cursor:pointer; font-family:sans-serif; }
  @media print {
    .btn-print { display:none; }
    /* Margen en el padding, no en @page: sin franja, Chrome no imprime su encabezado (fecha · URL). */
    .page { min-height:auto; padding:1.2cm 2.4cm; }
    @page { size:A4; margin:0; }
  }
</style>
</head>
<body>
<button class="btn-print" onclick="window.print()">&#128438; Imprimir / PDF</button>
<div class="page">
  <?php if ($sello): ?><div class="sello-agua"><?php echo $v($sello); ?></div><?php endif; ?>

  <?php $mb = ['margen_inf' => '14px']; require '../app/views/inc/membrete.php'; ?>

  <div class="doc-nro">
    <span>Talento Humano</span>
    <strong>N° <?php echo $v($numero); ?></strong>
  </div>

  <div class="titulo"><?php echo $v($titulo); ?></div>

  <p class="cuerpo">
    <?php if ($estado === 'Pendiente'): ?>
      Quien suscribe, <?php echo $ciudadano; ?> <strong><?php echo $v($nombreEmp); ?></strong>, titular de la cédula de
      identidad N° <strong><?php echo $v($cedulaEmp); ?></strong>, <?php echo $adscrito; ?> a
      <strong><?php echo $v($e->departamento ?? '—'); ?></strong> con el cargo de <strong><?php echo $v($e->cargo ?? '—'); ?></strong>,
      solicita ante la Dirección de Talento Humano del Instituto Municipal Autónomo de Turismo (IMATUR) el
      <?php echo $esReposo ? 'registro del' : ''; ?> <strong><?php echo $v(mb_strtolower($cat, 'UTF-8')); ?></strong>
      que se detalla a continuación:
    <?php else: ?>
      La Dirección de Talento Humano del Instituto Municipal Autónomo de Turismo (IMATUR) hace constar que
      <?php echo $ciudadano; ?> <strong><?php echo $v($nombreEmp); ?></strong>, titular de la cédula de identidad
      N° <strong><?php echo $v($cedulaEmp); ?></strong>, <?php echo $adscrito; ?> a
      <strong><?php echo $v($e->departamento ?? '—'); ?></strong> con el cargo de <strong><?php echo $v($e->cargo ?? '—'); ?></strong>,
      <?php if ($estado === 'Aprobado'): ?>
        se encuentra <?php echo $gen === 'F' ? 'autorizada' : ($gen === 'M' ? 'autorizado' : 'autorizado(a)'); ?> para ausentarse de sus labores por <strong><?php echo $v($tipoTxt); ?></strong>
        <?php echo $mismoDia ? 'el día <strong>' . $v($desde) . '</strong>' : 'desde el <strong>' . $v($desde) . '</strong> hasta el <strong>' . $v($hasta) . '</strong>'; ?>,
        en los términos que se indican:
      <?php else: ?>
        solicitó el <?php echo $v(mb_strtolower($cat, 'UTF-8')); ?> que se detalla, el cual fue <strong><?php echo $v(mb_strtolower($estado, 'UTF-8')); ?></strong>:
      <?php endif; ?>
    <?php endif; ?>
  </p>

  <table class="datos">
    <tr><th colspan="2" class="seccion">Datos del <?php echo $v(mb_strtolower($cat, 'UTF-8')); ?></th></tr>
    <tr><th>Categoría</th><td><?php echo $v($cat); ?></td></tr>
    <tr><th>Tipo</th><td><?php echo $v($pl->tipo_permiso); ?></td></tr>
    <tr><th>Desde</th><td><?php echo $v($desde); ?></td></tr>
    <tr><th>Hasta</th><td><?php echo $v($hasta); ?></td></tr>
    <tr><th>Duración</th><td><?php echo $v($duracion); ?><?php echo $dias > 0 ? ' · ' . $dias . ($dias === 1 ? ' día calendario' : ' días calendario') : ''; ?></td></tr>
    <?php if ($estado === 'Aprobado'): ?>
    <tr><th>Reincorporación</th><td><?php echo $v(Documento::fechaLarga($reinc)); ?></td></tr>
    <?php endif; ?>
    <tr><th>Motivo</th><td><?php echo nl2br($v($pl->motivo ?: '—')); ?></td></tr>
    <?php if (trim((string)$pl->observaciones) !== ''): ?>
    <tr><th>Observaciones</th><td><?php echo nl2br($v($pl->observaciones)); ?></td></tr>
    <?php endif; ?>
    <tr><th>Estado</th><td><?php echo $v($estado); ?><?php echo ($estado !== 'Pendiente' && $pl->fecha_aprobacion) ? ' el ' . $v(Documento::fechaLarga($pl->fecha_aprobacion)) : ''; ?></td></tr>
  </table>

  <?php if ($esReposo): ?>
    <p class="nota">El reposo médico debe estar respaldado por el certificado de incapacidad emitido por el médico tratante
    (y, cuando corresponda, validado por el IVSS), el cual se consigna en el expediente del trabajador.</p>
  <?php endif; ?>
  <?php if ($estado === 'Pendiente'): ?>
    <p class="nota">La presente solicitud no autoriza la ausencia hasta tanto sea aprobada por Talento Humano.</p>
  <?php else: ?>
    <p class="nota">Documento que se expide en la ciudad de Cumaná, <?php echo $v(Documento::fechaExpedicion()); ?>.</p>
  <?php endif; ?>

  <div class="firmas">
    <div><div class="linea"></div><b><?php echo $v($nombreEmp); ?></b>C.I. <?php echo $v($cedulaEmp); ?><br><?php echo $gen === 'F' ? 'Trabajadora' : ($gen === 'M' ? 'Trabajador' : 'Trabajador(a)'); ?></div>
    <div><div class="linea"></div><b>Jefe(a) inmediato(a)</b><?php echo $v($e->departamento ?? ''); ?></div>
    <div><div class="linea"></div><b>Talento Humano</b>Firma y sello</div>
  </div>

  <?php require '../app/views/inc/doc_pie.php'; ?>
</div>
<script>
  var _t = document.title;
  window.addEventListener('beforeprint', function () { document.title = ' '; });
  window.addEventListener('afterprint', function () { document.title = _t; });
</script>
</body>
</html>
