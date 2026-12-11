<?php
$e   = $data['empleado'];
$co  = $data['constancia'];
$cfg = $data['config'] ?? [];
$g = fn($k) => $cfg[$k]['valor'] ?? '';
$fechaIngreso = !empty($e->fecha_ingreso) ? (function ($f) {
    $m = ['', 'enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    $t = strtotime($f); return (int)date('d',$t) . ' de ' . $m[(int)date('n',$t)] . ' de ' . date('Y',$t);
})($e->fecha_ingreso) : '—';
$fmtFecha = function ($f) {
    if (empty($f)) return '—';
    $m = ['', 'enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    $t = strtotime($f); return (int)date('d',$t) . ' de ' . $m[(int)date('n',$t)] . ' de ' . date('Y',$t);
};
// Firmante, cédula y trato: piezas comunes de todo documento (Documento, 2026-12-11).
$fir = Documento::firmante();
$firmante = $fir['nombre'];
$cargoFirmante = $fir['cargo'];
$v = fn($x) => htmlspecialchars($x ?? '');
$egresado       = !empty($data['egresado']);
$tiempoServicio = $data['tiempo_servicio'] ?? '';
$fechaEgreso    = $egresado ? $fmtFecha($e->fecha_egreso) : '';

// Tipo de constancia + datos derivados
$tipo = array_key_exists($co->tipo ?? '', Constancia::TIPOS) ? $co->tipo : 'trabajo';
$tituloConst = Constancia::labelTipo($tipo);
$cargo   = $v($e->cargo ?? '—');
$depto   = $v($e->departamento ?? '—');
$contrato= $v($e->tipo_contrato ?? '—');
$nivel   = $v($e->nivel_cargo ?? '');
$tsTxt   = $tiempoServicio ? (', con un tiempo de servicio de <strong>' . $v($tiempoServicio) . '</strong>') : '';
$horaEnt = !empty($e->hora_entrada) ? substr($e->hora_entrada, 0, 5) : '';
$horaSal = !empty($e->hora_salida) ? substr($e->hora_salida, 0, 5) : '';
$horarioNom = $v($e->horario ?? '');
$grupo   = $v($e->grupo_rotacion ?? '');
$motivoEg= $v($e->motivo_egreso ?? '—');
$ciudadano = Documento::ciudadano($e->genero ?? null);
$adscrito  = strtoupper((string)($e->genero ?? '')) === 'F' ? 'adscrita' : (strtoupper((string)($e->genero ?? '')) === 'M' ? 'adscrito' : 'adscrito(a)');
$presta  = $egresado ? 'prestó sus servicios' : 'presta sus servicios';
$desemp  = $egresado ? 'desempeñó el cargo' : 'desempeña el cargo';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title><?php echo $v($tituloConst); ?> — <?php echo $v($co->numero); ?></title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Times New Roman', serif; font-size:12pt; color:#000; background:#fff; }
  .page { width:21cm; min-height:29.7cm; margin:0 auto; padding:2cm 2.2cm; }
  .header { display:flex; align-items:center; justify-content:space-between; gap:14px; margin-bottom:1cm; }
  .logo-box { width:80px; height:80px; flex-shrink:0; display:flex; align-items:center; justify-content:center; }
  .header-text { flex:1; text-align:center; font-family:Arial, Helvetica, sans-serif; text-transform:uppercase; }
  .header-text .linea1 { font-size:11pt; font-weight:bold; letter-spacing:.4px; line-height:1.6; }
  .header-text .linea2 { font-size:9.5pt; font-weight:600; line-height:1.6; color:#222; }
  .doc-nro { text-align:right; font-size:11pt; margin:0.4cm 0 1cm; }
  .titulo { text-align:center; font-size:14pt; font-weight:bold; text-transform:uppercase; text-decoration:underline; margin-bottom:1.2cm; letter-spacing:1px; }
  .cuerpo { font-size:12pt; line-height:2; text-align:justify; margin-bottom:1.5cm; }
  .cuerpo strong { font-weight:bold; }
  .cierre { font-size:12pt; line-height:2; text-align:justify; margin-bottom:1.2cm; }
  .firma { text-align:center; margin-top:2cm; }
  .firma-linea { border-top:1px solid #000; width:60%; margin:0 auto 4px; }
  .firma-nombre { font-weight:bold; font-size:12pt; text-transform:uppercase; }
  .firma-cargo { font-size:10pt; text-transform:uppercase; }
  .btn-print { position:fixed; top:12px; right:12px; padding:8px 18px; background:#2563EB; color:#fff; border:none; border-radius:6px; font-size:13px; cursor:pointer; font-family:sans-serif; }
  @media print {
    .btn-print { display:none; }
    /* El margen de la hoja lo da este padding y NO @page: con margen de página,
       Chrome usa esa franja para imprimir su encabezado (fecha · título · URL).
       En un documento oficial eso no puede salir. */
    .page { min-height:auto; padding:1.6cm 3cm; }
    @page { size:A4; margin:0; }
  }
</style>
</head>
<body>
<button class="btn-print" onclick="window.print()">&#128438; Imprimir / PDF</button>
<div class="page">

  <?php $mb = ['margen_inf' => '18px']; require '../app/views/inc/membrete.php'; ?>

  <div class="doc-nro"><strong>N° <?php echo $v($co->numero); ?></strong></div>

  <div class="titulo"><?php echo $v($tituloConst); ?></div>

  <div class="cuerpo">
    Quien suscribe, <strong><?php echo $v($firmante ?: '____________________'); ?></strong>, en su carácter de
    <strong><?php echo $v($cargoFirmante); ?></strong> del Instituto Municipal Autónomo de Turismo del Municipio Sucre
    (IMATUR), por medio de la presente hace constar que <?php echo $ciudadano; ?>
    <strong><?php echo $v(mb_strtoupper($e->nombre . ' ' . $e->apellido, 'UTF-8')); ?></strong>, titular de la cédula de identidad
    N° <strong><?php echo $v(Documento::cedula($e->cedula)); ?></strong>,
    <?php
    switch ($tipo):
        case 'horario': ?>
            <?php echo $presta; ?> en esta institución desempeñando el cargo de <strong><?php echo $cargo; ?></strong>,
            <?php echo $adscrito; ?> a <strong><?php echo $depto; ?></strong>,
            <?php if ($horaEnt && $horaSal): ?>
                cumpliendo un horario de trabajo<?php echo $horarioNom ? ' (<strong>' . $horarioNom . '</strong>)' : ''; ?>
                desde las <strong><?php echo $horaEnt; ?></strong> hasta las <strong><?php echo $horaSal; ?></strong><?php echo $grupo ? ', en el <strong>Grupo ' . $grupo . '</strong>' : ''; ?>.
            <?php else: ?>
                sin un horario formal registrado en el sistema a la fecha de emisión.
            <?php endif; ?>
            <?php break; ?>

        <?php case 'funciones': ?>
            <?php echo $desemp; ?> de <strong><?php echo $cargo; ?></strong><?php echo $nivel ? ' (nivel <strong>' . $nivel . '</strong>)' : ''; ?>,
            <?php echo $adscrito; ?> a <strong><?php echo $depto; ?></strong>, cumpliendo las funciones y responsabilidades inherentes a dicho cargo<?php echo $tsTxt; ?>.
            <?php break; ?>

        <?php case 'antiguedad': ?>
            ha prestado sus servicios en esta institución desde el <strong><?php echo $fechaIngreso; ?></strong><?php echo $egresado ? ' hasta el <strong>' . $fechaEgreso . '</strong>' : ''; ?>,
            acumulando un tiempo de servicio de <strong><?php echo $v($tiempoServicio ?: '—'); ?></strong>, desempeñando el cargo de <strong><?php echo $cargo; ?></strong>.
            <?php break; ?>

        <?php case 'egreso': ?>
            prestó sus servicios en esta institución desempeñando el cargo de <strong><?php echo $cargo; ?></strong>,
            <?php echo $adscrito; ?> a <strong><?php echo $depto; ?></strong>, desde el <strong><?php echo $fechaIngreso; ?></strong>
            hasta el <strong><?php echo $fechaEgreso; ?></strong>, fecha en la cual cesó en sus funciones<?php echo $tsTxt; ?>,
            siendo su último salario devengado: <strong>_______________________________</strong>.
            <?php /* El art. 84 LOTTT fija el contenido de esta constancia (duración, último
                     salario y oficio) y prohíbe «ninguna otra mención»: el motivo del egreso
                     ya no se imprime (2026-12-09). */ ?>
            <?php break; ?>

        <?php case 'bancaria': ?>
            <?php echo $presta; ?> en esta institución desempeñando el cargo de <strong><?php echo $cargo; ?></strong>,
            <?php echo $adscrito; ?> a <strong><?php echo $depto; ?></strong>, bajo la modalidad de <strong><?php echo $contrato; ?></strong>,
            desde el <strong><?php echo $fechaIngreso; ?></strong><?php echo $egresado ? ' hasta el <strong>' . $fechaEgreso . '</strong>' : ''; ?><?php echo $tsTxt; ?>.
            Devenga una remuneración mensual de: <strong>_______________________________</strong>.
            <?php break; ?>

        <?php default: // trabajo ?>
            <?php echo $presta; ?> en esta institución desempeñando el cargo de <strong><?php echo $cargo; ?></strong>,
            <?php echo $adscrito; ?> a <strong><?php echo $depto; ?></strong>, bajo la modalidad de <strong><?php echo $contrato; ?></strong>,
            desde el <strong><?php echo $fechaIngreso; ?></strong><?php echo $egresado ? ' hasta el <strong>' . $fechaEgreso . '</strong>' : ''; ?><?php echo $tsTxt; ?>.
    <?php endswitch; ?>
  </div>

  <?php
  // Fundamento legal por tipo de constancia (mig. 099, editable en /config). La de
  // egreso trae por defecto el art. 84 LOTTT; las demás no citan ley salvo que
  // Talento Humano lo indique.
  $fundamento = trim($g('fundamento_constancia_' . $tipo));
  ?>
  <div class="cierre">
    Constancia que se expide a solicitud de la parte interesada<?php echo $fundamento !== '' ? ', de conformidad con ' . $v($fundamento) : ''; ?>,
    en la ciudad de Cumaná, <?php echo $v(Documento::fechaExpedicion($co->fecha_emision ?? $co->created_at ?? null)); ?>.
  </div>

  <?php $df = ['sello' => true]; require '../app/views/inc/doc_firma.php'; ?>
  <?php require '../app/views/inc/doc_pie.php'; ?>

</div>
<script>
  // El navegador imprime su propio encabezado/pie (fecha + título de la pestaña
  // arriba, URL + página abajo) — no es parte del documento y no se puede
  // suprimir por completo desde la página. Vaciar el título justo antes de
  // imprimir sí quita esa mitad del texto (el navegador lo usa arriba).
  var _tituloOriginal = document.title;
  window.addEventListener('beforeprint', function () { document.title = ' '; });
  window.addEventListener('afterprint', function () { document.title = _tituloOriginal; });
</script>
</body>
</html>
