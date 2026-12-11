<?php
/**
 * Acta de Amonestación Escrita — documento imprimible (PDF desde el navegador).
 * Corrección de la pre-defensa (2026-12-09): el acta cita el literal del
 * artículo 79 de la LOTTT en que se respalda la amonestación.
 * Datos: AmonestacionesController::acta().
 */
$a   = $data['amonestacion'];
$e   = $data['empleado'];
$cfg = $data['config'] ?? [];
$g   = fn($k) => $cfg[$k]['valor'] ?? '';
$v   = fn($x) => htmlspecialchars((string)($x ?? ''), ENT_QUOTES, 'UTF-8');
$meses = ['', 'enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
$fLarga = function ($f) use ($meses) {
    if (empty($f)) return '—';
    $t = strtotime($f);
    return (int)date('d', $t) . ' de ' . $meses[(int)date('n', $t)] . ' de ' . date('Y', $t);
};
$fir           = Documento::firmante();      // mismo firmante en todo documento
$firmante      = $fir['nombre'];
$cargoFirmante = $fir['cargo'];
$gen           = strtoupper((string)($e->genero ?? ''));
$ciudadano     = Documento::ciudadano($gen);
$trabajador    = Documento::trabajador($gen);
$adscrito      = $gen === 'F' ? 'adscrita' : ($gen === 'M' ? 'adscrito' : 'adscrito(a)');
$notificado    = $gen === 'F' ? 'notificada' : ($gen === 'M' ? 'notificado' : 'notificado(a)');
// «a» + «el» se contrae: «al ciudadano», «al trabajador».
$alCiudadano   = $gen === 'M' ? 'al ciudadano' : 'a ' . $ciudadano;
$alTrabajador  = $gen === 'M' ? 'al trabajador' : 'a ' . $trabajador;
$nombreEmp     = mb_strtoupper(trim($e->nombre . ' ' . $e->apellido), 'UTF-8');
$cedulaEmp     = Documento::cedula($e->cedula);
$falta   = $data['falta'] ?? null;
$orden   = (int)($data['orden'] ?? 0);
$limite  = (int)($data['limite'] ?? 3);
$anulada = empty($a->is_active);
// Amonestaciones anteriores a la mig. 099 no guardaron literal: si vienen de una
// falta, se usa el que corresponde a su tipo (inasistencia → f, incumplimiento → i).
if (empty($a->articulo) && $falta) $a->articulo = Amonestacion::FUNDAMENTO_POR_FALTA[$falta->tipo ?? ''] ?? null;
$articulo = Amonestacion::etiquetaArticulo($a->articulo ?? null);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Acta de Amonestación — <?php echo $v($a->numero ?: ('#' . $a->id)); ?></title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Times New Roman', serif; font-size:11.5pt; color:#000; background:#fff; }
  .page { width:21cm; min-height:29.7cm; margin:0 auto; padding:1.6cm 2.2cm; position:relative; }
  .doc-nro { display:flex; justify-content:space-between; font-size:11pt; margin:0.3cm 0 0.7cm; }
  .titulo { text-align:center; font-size:14pt; font-weight:bold; text-transform:uppercase; text-decoration:underline; margin-bottom:0.8cm; letter-spacing:1px; }
  .cuerpo p { line-height:1.65; text-align:justify; margin-bottom:0.38cm; }
  .hechos { border:1px solid #000; padding:8px 12px; margin:0 0 0.45cm; line-height:1.6; text-align:justify; }
  .ley { border-left:4px solid #000; background:#f3f3f3; padding:8px 12px; margin:0 0 0.45cm; font-size:11pt; line-height:1.55; text-align:justify; }
  .ley b { text-transform:uppercase; font-size:10pt; letter-spacing:.4px; display:block; margin-bottom:3px; }
  .nota { font-size:10pt; line-height:1.5; text-align:justify; margin-bottom:0.45cm; }
  .firmas { display:grid; grid-template-columns:1fr 1fr; gap:0.9cm 1.6cm; margin-top:1cm; page-break-inside:avoid; break-inside:avoid; }
  .firma { text-align:center; font-size:10pt; }
  .firma-linea { border-top:1px solid #000; margin:0 auto 4px; width:90%; }
  .firma-nombre { font-weight:bold; text-transform:uppercase; }
  .anulada { position:absolute; top:40%; left:0; right:0; text-align:center; font-size:72pt; font-weight:bold; color:rgba(220,38,38,.18);
             transform:rotate(-24deg); pointer-events:none; font-family:Arial, sans-serif; }
  .btn-print { position:fixed; top:12px; right:12px; padding:8px 18px; background:#2563EB; color:#fff; border:none; border-radius:6px; font-size:13px; cursor:pointer; font-family:sans-serif; }
  @media print {
    .btn-print { display:none; }
    /* Margen en el padding, no en @page: sin margen de página Chrome no imprime su encabezado (fecha · URL). */
    .page { min-height:auto; padding:1.1cm 2.4cm; }
    @page { size:A4; margin:0; }
  }
</style>
</head>
<body>
<button class="btn-print" onclick="window.print()">&#128438; Imprimir / PDF</button>
<div class="page">
  <?php if ($anulada): ?><div class="anulada">ANULADA</div><?php endif; ?>

  <?php $mb = ['margen_inf' => '14px']; require '../app/views/inc/membrete.php'; ?>

  <div class="doc-nro">
    <span>Talento Humano</span>
    <strong>N° <?php echo $v($a->numero ?: 'S/N'); ?></strong>
  </div>

  <div class="titulo">Acta de Amonestación Escrita</div>

  <div class="cuerpo">
    <p>
      En la ciudad de Cumaná, estado Sucre, <?php echo $v(Documento::fechaExpedicion($a->fecha)); ?>, quien suscribe,
      <strong><?php echo $v($firmante ?: '____________________'); ?></strong>, en su carácter de
      <strong><?php echo $v($cargoFirmante); ?></strong> del Instituto Municipal Autónomo de Turismo del Municipio Sucre (IMATUR),
      deja constancia por medio de la presente de la <strong>AMONESTACIÓN ESCRITA</strong> impuesta <?php echo $alCiudadano; ?>
      <strong><?php echo $v($nombreEmp); ?></strong>, titular de la cédula de identidad
      N° <strong><?php echo $v($cedulaEmp); ?></strong>, quien desempeña el cargo de
      <strong><?php echo $v($e->cargo ?? '—'); ?></strong>, <?php echo $adscrito; ?> a <strong><?php echo $v($e->departamento ?? '—'); ?></strong>,
      por los hechos que se describen a continuación:
    </p>
    <div class="hechos"><?php echo nl2br($v($a->motivo)); ?></div>
    <?php // Si el motivo ya cita la falta (lo escribe el escalado automático), no se repite.
          if ($falta && strpos((string)$a->motivo, date('d/m/Y', strtotime($falta->fecha))) === false): ?>
    <p>
      La presente amonestación se origina en la falta registrada el <?php echo $fLarga($falta->fecha); ?>,
      tipificada como <strong><?php echo $v($falta->tipo ?? 'falta'); ?></strong>.
    </p>
    <?php endif; ?>

    <div class="ley">
      <b>Fundamento legal</b>
      <?php if ($articulo): ?>
        La conducta descrita se encuadra en el supuesto del <strong><?php echo $v($articulo); ?></strong> de la
        <?php echo $v(Amonestacion::LEY); ?>, <?php echo $v(Amonestacion::LEY_GACETA); ?>, que establece como causa justificada
        de despido: «<?php echo $v(Amonestacion::FUNDAMENTOS[$a->articulo]); ?>»
      <?php else: ?>
        Artículo 79 de la <?php echo $v(Amonestacion::LEY); ?>, <?php echo $v(Amonestacion::LEY_GACETA); ?>,
        que enumera las causas justificadas de despido. Literal aplicable: ________.
      <?php endif; ?>
    </div>

    <p class="nota">
      <?php if ($orden > 0): ?>
        Esta es la amonestación N° <strong><?php echo $orden; ?></strong> registrada <?php echo $alTrabajador; ?> en su expediente
        (límite institucional: <?php echo $limite; ?>).
      <?php endif; ?>
      Se le advierte que la reiteración de esta conducta podrá constituir causa justificada de despido conforme al
      artículo 79 de la LOTTT. Si <?php echo $trabajador; ?> goza de inamovilidad laboral, el despido requerirá la autorización
      previa de la Inspectoría del Trabajo mediante el procedimiento de calificación de faltas del artículo 422 <i>ejusdem</i>.
    </p>
    <p class="nota">
      <?php echo ucfirst($trabajador); ?> firma en señal de haber sido <?php echo $notificado; ?>, lo cual no implica aceptación de los hechos.
      Si se negara a firmar, se dejará constancia de la notificación con la firma de dos (2) testigos.
    </p>
  </div>

  <div class="firmas">
    <div class="firma">
      <div class="firma-linea"></div>
      <div class="firma-nombre"><?php echo $v($firmante ?: '____________________'); ?></div>
      <div><?php echo $v($cargoFirmante); ?></div>
    </div>
    <div class="firma">
      <div class="firma-linea"></div>
      <div class="firma-nombre"><?php echo $v($nombreEmp); ?></div>
      <div>C.I. <?php echo $v($cedulaEmp); ?> · Recibí: ____/____/______</div>
    </div>
    <div class="firma">
      <div class="firma-linea"></div>
      <div>Testigo · C.I. ______________</div>
    </div>
    <div class="firma">
      <div class="firma-linea"></div>
      <div>Testigo · C.I. ______________</div>
    </div>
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
