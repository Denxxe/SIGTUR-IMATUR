<?php
/**
 * NominaController — los tres documentos de nómina (R-11):
 *   · Bono vacacional (mig. 059/073) · Nómina quincenal (mig. 072)
 *   · Liquidación de Prestaciones Sociales (mig. 086) — en el trait
 *     `nomina/NominaLiquidacionTrait.php`.
 * RBAC: módulo `NominaController` (rol 2 + admin '*').
 * Todos los montos, porcentajes y días se editan en /nomina/parametros.
 */
// El autocargador solo mira rutas planas: los traits se incluyen a mano (igual que reportes/).
require_once __DIR__ . '/nomina/NominaLiquidacionTrait.php';

class NominaController extends Controller {
    use NominaLiquidacionTrait;

    protected string $volverSinPermiso = '/nomina/index';

    /** Listado de períodos generados. */
    public function index() {
        $this->view('nomina/index', [
            'titulo'   => 'Nómina — Bono Vacacional',
            'periodos' => BonoVacacional::periodos(),
            // Generar un período exige el mes cargado: la cesta ticket entra en
            // el sueldo diario y en la alícuota (mig. 073).
            'meses'    => Nomina::parametrosMesTodos(),
        ]);
    }

    // =====================================================================
    // Parámetros del mes (cesta ticket y tasa del dólar)
    // =====================================================================

    /**
     * Cesta ticket y tasa del dólar cambian TODOS los meses (la primera la
     * publica la UNAPRE; la segunda es el tipo de cambio con el que se paga
     * el bono de responsabilidad, pactado en divisas). Se llevan con
     * histórico para que un período cerrado se pueda reconstruir.
     */
    public function parametros() {
        $this->requireModulo('NominaController');
        $this->view('nomina/parametros', [
            'titulo'    => 'Nómina — Parámetros del mes',
            'meses'     => Nomina::parametrosMesTodos(),
            'escalares' => Nomina::params(),
            // `gradosTodos()` (no `grados()`) porque la pantalla también edita:
            // hay que poder ver y reactivar un grado dado de baja.
            'grados'    => Nomina::gradosTodos(),
            'escala'    => Nomina::escalaAntiguedad(),
            'aguinaldo' => Nomina::escalaAguinaldo(),
            // Días base del bono vacacional por tipo de personal: estaban en
            // /config, separados del resto de los parámetros de nómina.
            'diasBono'  => array_map(
                fn($clave) => ConfigSistema::get($clave),
                BonoVacacional::CONFIG_DIAS
            ),
            // Liquidación (mig. 086): reglas de la LOTTT como parámetros y la
            // tasa de interés del BCV por mes.
            'liq'       => Liquidacion::params(),
            'vacRegla'  => Vacacion::regla(),
            'tasasBcv'  => Liquidacion::tasasBcv(),
        ]);
    }

    // =====================================================================
    // Edición de los porcentajes (contratación colectiva, no código)
    // =====================================================================
    //
    // Editar aquí NO altera nóminas ya calculadas: cada fila de
    // `nomina_detalle` guarda los porcentajes con los que se calculó. Un
    // período en Borrador sí los toma al recalcular, que es lo buscado.

    public function guardarGrado() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/parametros'); return; }
        $this->requireModulo('NominaController');
        $_POST = $this->sanitizePost();
        try {
            Nomina::guardarGrado($_POST, $this->getUserId());
            Nomina::invalidarCache();
            flash('global_msg', 'Grado de instrucción guardado. Las quincenas en borrador tomarán el nuevo porcentaje al recalcularlas; las cerradas no cambian.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/parametros');
    }

    public function desactivarGrado() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/parametros'); return; }
        $this->requireModulo('NominaController');
        $_POST = $this->sanitizePost();
        try {
            Nomina::desactivarGrado($_POST['codigo'] ?? '', $this->getUserId());
            Nomina::invalidarCache();
            flash('global_msg', 'Grado dado de baja. El personal que lo tenga registrado aparecerá con una advertencia en la próxima nómina.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/parametros');
    }

    /**
     * Montos, porcentajes y días base del cálculo (claves de
     * `configuracion_sistema`). Viven aquí, junto a lo demás que interviene
     * en la nómina, en vez de repartidos entre dos pantallas.
     *
     * Solo se aceptan las claves declaradas por el modelo — nunca lo que
     * venga en el POST —, para que este endpoint no se pueda usar para
     * escribir cualquier otra configuración del sistema.
     */
    public function guardarEscalares() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/parametros'); return; }
        $this->requireModulo('NominaController');
        $_POST = $this->sanitizePost();

        $permitidas = array_unique(array_merge(
            array_keys(Nomina::params()),               // nomina_*
            array_values(BonoVacacional::CONFIG_DIAS),  // bono_vac_dias_*
            array_keys(Liquidacion::PARAMS_DEFAULT),    // liq_* (mig. 086)
            ['vacaciones_dias_base', 'vacaciones_dias_tope']
        ));

        $guardados = 0;
        try {
            // Único parámetro de texto: cómo se cuentan los trimestres de la garantía.
            $modo = $_POST[Liquidacion::CLAVE_MODO_TRIMESTRE] ?? null;
            if ($modo !== null) {
                if (!in_array($modo, Liquidacion::MODOS_TRIMESTRE, true)) {
                    throw new Exception('Modo de trimestre inválido.');
                }
                ConfigSistema::set(Liquidacion::CLAVE_MODO_TRIMESTRE, $modo, $this->getUserId());
                $guardados++;
            }
            foreach ($permitidas as $clave) {
                if (!isset($_POST[$clave])) continue;
                $valor = str_replace(',', '.', trim($_POST[$clave]));
                if ($valor === '' || !is_numeric($valor)) {
                    throw new Exception('El valor de "' . $clave . '" debe ser un número.');
                }
                if ((float)$valor < 0) {
                    throw new Exception('El valor de "' . $clave . '" no puede ser negativo.');
                }
                ConfigSistema::set($clave, $valor, $this->getUserId());
                $guardados++;
            }
            // Los escalares se memoizan por petición: sin esto, la pantalla
            // que se dibuja después del redirect mostraría los valores viejos.
            Nomina::invalidarCache();
            Liquidacion::invalidarCache();
            flash('global_msg', $guardados . ' valor(es) guardado(s). Las quincenas, bonos y liquidaciones en borrador los tomarán al recalcularlos; los cerrados no cambian.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/parametros');
    }

    public function guardarAntiguedad() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/parametros'); return; }
        $this->requireModulo('NominaController');
        $_POST = $this->sanitizePost();
        try {
            Nomina::guardarTramoAntiguedad(
                (int)($_POST['anios'] ?? 0),
                $_POST['porcentaje'] ?? '0',
                $this->getUserId()
            );
            Nomina::invalidarCache();
            flash('global_msg', 'Tramo de antigüedad guardado.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/parametros');
    }

    /** Días del aguinaldo por año (mig. 092). */
    public function guardarAguinaldo() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/parametros'); return; }
        $this->requireModulo('NominaController');
        $_POST = $this->sanitizePost();
        try {
            Nomina::guardarAguinaldo((int)($_POST['desde_anio'] ?? 0), $_POST['dias'] ?? '0', $this->getUserId());
            flash('global_msg', 'Días del aguinaldo guardados. Las quincenas en borrador los toman al recalcularlas; '
                . 'en una liquidación en borrador use «Reconstruir desde la ficha» para que cada mes tome los de su año.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/parametros');
    }

    public function eliminarAguinaldo() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/parametros'); return; }
        $this->requireModulo('NominaController');
        $_POST = $this->sanitizePost();
        try {
            Nomina::eliminarAguinaldo((int)($_POST['desde_anio'] ?? 0), $this->getUserId());
            flash('global_msg', 'Tramo del aguinaldo eliminado.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/parametros');
    }

    public function eliminarAntiguedad() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/parametros'); return; }
        $this->requireModulo('NominaController');
        $_POST = $this->sanitizePost();
        try {
            Nomina::eliminarTramoAntiguedad((int)($_POST['anios'] ?? 0), $this->getUserId());
            Nomina::invalidarCache();
            flash('global_msg', 'Tramo eliminado. El tope pasó al año más alto que quedó en la escala.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/parametros');
    }

    /**
     * Consulta la tasa oficial del BCV y la devuelve como SUGERENCIA (mig. 074).
     * No guarda nada: quien decide es Talento Humano, que la confirma o la
     * corrige en el formulario. Un fallo aquí nunca bloquea la nómina — se
     * responde con el motivo y el usuario sigue cargando la tasa a mano.
     */
    public function consultarTasa() {
        $this->requireModulo('NominaController');
        header('Content-Type: application/json; charset=utf-8');
        try {
            echo json_encode(['ok' => true] + TasaBcv::consultar());
        } catch (Exception $e) {
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    public function guardarParametros() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/parametros'); return; }
        $this->requireModulo('NominaController');
        $_POST = $this->sanitizePost();
        try {
            $tasa = (float)str_replace(',', '.', $_POST['tasa_dolar'] ?? '0');

            // La tasa cuenta como "del BCV" solo si el usuario guardó EXACTAMENTE
            // lo que la consulta sugirió. Si la retocó, aunque sea un decimal, el
            // número ya es suyo y se registra como Manual: el respaldo documental
            // del BCV no ampara un valor que no es el que el BCV publicó.
            $txtSugerida = trim($_POST['tasa_sugerida'] ?? '');
            $sugerida = $txtSugerida !== '' ? (float)str_replace(',', '.', $txtSugerida) : null;
            $vieneDelBcv = $sugerida !== null && abs($sugerida - $tasa) < 0.00005;

            Nomina::guardarParametrosMes(
                trim($_POST['periodo'] ?? ''),
                (float)str_replace(',', '.', $_POST['monto_cesta_ticket'] ?? '0'),
                $tasa,
                $_POST['observaciones'] ?? null,
                $this->getUserId(),
                [
                    'fuente'        => $vieneDelBcv ? 'BCV' : 'Manual',
                    'fecha_valor'   => $_POST['tasa_fecha_valor'] ?? null,
                    'consultada_at' => $_POST['tasa_consultada_at'] ?? null,
                ]
            );
            flash('global_msg', 'Parámetros del mes guardados.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/parametros');
    }

    // =====================================================================
    // Nómina quincenal regular (fase N-C)
    // =====================================================================

    /** Listado de quincenas generadas. */
    public function quincenal() {
        $this->requireModulo('NominaController');
        $this->view('nomina/quincenal', [
            'titulo'   => 'Nómina quincenal',
            'periodos' => Nomina::periodos(),
            'meses'    => Nomina::parametrosMesTodos(),
            'semanas'  => (int)Nomina::params()['nomina_semanas_default'],
        ]);
    }

    /** Genera una quincena: calcula el snapshot de todo el personal activo. */
    public function nuevaQuincena() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/quincenal'); return; }
        $this->requireModulo('NominaController');
        $_POST = $this->sanitizePost();
        try {
            $id = Nomina::generarPeriodo(
                trim($_POST['periodo'] ?? ''),
                (int)($_POST['quincena'] ?? 0),
                (int)($_POST['semanas'] ?? 0) ?: null,
                $this->getUserId()
            );
            flash('global_msg', 'Quincena generada. Revise las advertencias antes de cerrarla.');
            header('Location: ' . URL_ROOT . '/nomina/verQuincena/' . $id);
            return;
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/quincenal');
    }

    /** Detalle de una quincena: 5 secciones por tipo de personal + resumen. */
    public function verQuincena($id) {
        $this->requireModulo('NominaController');
        $periodo = Nomina::find((int)$id);
        if (!$periodo) {
            flash('global_msg', 'Quincena no encontrada.', 'danger');
            header('Location: ' . URL_ROOT . '/nomina/quincenal');
            return;
        }
        $this->view('nomina/quincena', [
            'titulo'       => 'Quincena ' . $periodo->quincena . ' — ' . $periodo->periodo,
            'periodo'      => $periodo,
            'grupos'       => Nomina::detallePorPeriodo((int)$id),
            'resumen'      => Nomina::resumen((int)$id),
            'advertencias' => Nomina::advertencias((int)$id),
        ]);
    }

    /**
     * Recalcula una quincena en Borrador con los datos actuales de las fichas.
     * Es la vía para incorporar una corrección (un sueldo que faltaba, un
     * grado mal registrado) sin perder el número de período.
     */
    public function recalcularQuincena($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/quincenal'); return; }
        $this->requireModulo('NominaController');
        try {
            $n = Nomina::recalcular((int)$id, $this->getUserId());
            flash('global_msg', 'Quincena recalculada: ' . $n . ' empleado(s).');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/verQuincena/' . $id);
    }

    public function cerrarQuincena($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/quincenal'); return; }
        $this->requireModulo('NominaController');
        try {
            Nomina::cerrar((int)$id, $this->getUserId());
            flash('global_msg', 'Quincena cerrada. Ya no se puede recalcular ni editar.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/verQuincena/' . $id);
    }

    /**
     * Exporta la quincena en el formato del cliente: una hoja por tipo de
     * personal (5) + RESUMEN, con `XlsxMultiSheet`.
     */
    public function exportarQuincena($id) {
        $this->requireModulo('NominaController');
        $periodo = Nomina::find((int)$id);
        if (!$periodo) {
            flash('global_msg', 'Quincena no encontrada.', 'danger');
            header('Location: ' . URL_ROOT . '/nomina/quincenal');
            return;
        }
        $grupos  = Nomina::detallePorPeriodo((int)$id);
        $resumen = Nomina::resumen((int)$id);
        $fmt     = fn($v) => number_format((float)$v, 2, ',', '.');
        $num     = fn($v) => round((float)$v, 2);   // celda numérica en el Excel
        $etiqueta = 'QUINCENA ' . $periodo->quincena . ' — ' . $periodo->periodo;

        // Encabezados comunes. La hoja de Comisión de Servicio agrega dos
        // columnas al final (lo que paga la dependencia y la diferencia).
        $base = [
            'N°', 'Cédula', 'Apellidos y Nombres', 'Cargo', 'Departamento',
            'Fecha Ingreso Admón. Pública', 'Años', 'Grado', '% Prof.', '% Antig.',
            'Sueldo Base Mensual', 'Sueldo Base Quincenal',
            'Prima Profesionalización', 'Prima Antigüedad', 'Bono Transporte',
            'N° Hijos', 'Prima por Hijos', 'Total Asignaciones', 'Total Sueldo Normal',
            'SSO 2%', 'FAOV 1%', 'LRPPF 0,5%', 'Total Deducciones', 'Neto a Cobrar',
            'SSO Patronal 4%', 'FAOV Patronal 2%', 'RPE Patronal 1,7%', 'Total Aportes',
            'Sueldo Normal Diario', 'Alícuota Bono Vacacional', 'Alícuota Bono Fin de Año',
            'Sueldo Integral Diario', 'Días Hábiles', 'Becas', 'Bono 50%',
            'Bono Responsabilidad', 'Banco', 'Cuenta Nómina', 'Observaciones',
        ];

        $xlsx = new XlsxMultiSheet();
        foreach (Nomina::TIPOS as $tipo) {
            $filas = $grupos[$tipo] ?? [];
            $esComision = ($tipo === 'Comisión de Servicio');
            $encabezados = $esComision
                ? array_merge($base, ['Sueldo Dependencia Origen', 'Diferencia a Pagar'])
                : $base;
            $ncol = count($encabezados);

            // `nuevaHoja()` ya recorta a 31 caracteres y limpia los que Excel no admite.
            $xlsx->nuevaHoja($tipo);
            $xlsx->membrete('NÓMINA QUINCENAL — ' . mb_strtoupper($tipo, 'UTF-8') . ' — ' . $etiqueta, $ncol,
                'Cesta ticket: ' . $fmt($periodo->monto_cesta_ticket)
                . ' · Tasa del dólar: ' . number_format((float)$periodo->tasa_dolar, 4, ',', '.')
                . ' · Semanas: ' . (int)$periodo->semanas);
            $xlsx->filaCeldas($encabezados, XlsxMultiSheet::S_HEADER);

            foreach ($filas as $i => $f) {
                $fila = [
                    $i + 1,
                    $f->cedula,
                    trim($f->apellido . ' ' . $f->nombre),
                    $f->cargo,
                    $f->departamento ?: '—',
                    $f->fecha_ingreso_administracion ?: $f->fecha_ingreso,
                    (int)$f->anios_administracion,
                    $f->codigo_grado ?: '—',
                    round((float)$f->pct_profesionalizacion, 2),
                    round((float)$f->pct_antiguedad, 2),
                    $num($f->sueldo_base_mensual),
                    $num($f->sueldo_base_quincenal),
                    $num($f->prima_profesionalizacion),
                    $num($f->prima_antiguedad),
                    $num($f->bono_transporte),
                    (int)$f->n_hijos,
                    $num($f->prima_por_hijos),
                    $num($f->total_asignaciones),
                    $num($f->total_sueldo_normal),
                    $num($f->sso_trabajador),
                    $num($f->faov_trabajador),
                    $num($f->lrppf_trabajador),
                    $num($f->total_deducciones),
                    $num($f->neto_a_cobrar),
                    $num($f->sso_patronal),
                    $num($f->faov_patronal),
                    $num($f->rpe_patronal),
                    $num($f->total_aportes),
                    $num($f->sueldo_normal_diario),
                    $num($f->alicuota_bono_vac),
                    $num($f->alicuota_bono_fin_anio),
                    $num($f->sueldo_integral_diario),
                    (int)$f->dias_habiles_bono_vac,
                    $num($f->becas),
                    $num($f->bono_50),
                    $num($f->bono_responsabilidad),
                    $f->banco_nomina ?: '—',
                    $f->cuenta_nomina ?: '—',
                    $f->advertencias ?: '',
                ];
                if ($esComision) {
                    $fila[] = $num($f->sueldo_dependencia_origen);
                    $fila[] = $num($f->diferencia_comision);
                }
                $xlsx->filaCeldas($fila, ($i % 2 ? XlsxMultiSheet::S_ZEBRA : XlsxMultiSheet::S_DATA));
            }

            $r = $resumen[$tipo];
            $xlsx->filaFusionada(
                'TOTAL ' . mb_strtoupper($tipo, 'UTF-8') . ': ' . $r['cantidad'] . ' trabajador(es)'
                . ' · Sueldo normal ' . $fmt($r['total_sueldo'])
                . ' · Deducciones ' . $fmt($r['total_deducciones'])
                . ' · Neto ' . $fmt($r['total_neto'])
                . ' · Aportes patronales ' . $fmt($r['total_aportes']),
                $ncol, XlsxMultiSheet::S_TOTAL);
        }

        // ── Hoja RESUMEN (consolidado por tipo, igual que el formato) ──────
        $colsResumen = ['Tipo de Personal', 'Trabajadores', 'Total Sueldo Normal',
                        'SSO', 'FAOV', 'LRPPF', 'Total Deducciones', 'Neto a Cobrar', 'Aportes Patronales'];
        $xlsx->nuevaHoja('RESUMEN');
        $xlsx->membrete('RESUMEN CONSOLIDADO DE NÓMINA — ' . $etiqueta, count($colsResumen));
        $xlsx->filaCeldas($colsResumen, XlsxMultiSheet::S_HEADER);

        $tot = array_fill_keys(['cantidad','total_sueldo','sso','faov','lrppf','total_deducciones','total_neto','total_aportes'], 0);
        $i = 0;
        foreach ($resumen as $tipo => $r) {
            $xlsx->filaCeldas([
                $tipo, $r['cantidad'], $fmt($r['total_sueldo']), $fmt($r['sso']), $fmt($r['faov']),
                $fmt($r['lrppf']), $fmt($r['total_deducciones']), $fmt($r['total_neto']), $fmt($r['total_aportes']),
            ], ($i++ % 2 ? XlsxMultiSheet::S_ZEBRA : XlsxMultiSheet::S_DATA));
            foreach ($tot as $k => $v) $tot[$k] = $v + $r[$k];
        }
        $xlsx->filaCeldas([
            'TOTAL GENERAL', $tot['cantidad'], $fmt($tot['total_sueldo']), $fmt($tot['sso']), $fmt($tot['faov']),
            $fmt($tot['lrppf']), $fmt($tot['total_deducciones']), $fmt($tot['total_neto']), $fmt($tot['total_aportes']),
        ], XlsxMultiSheet::S_TOTAL);

        $xlsx->descargar('nomina_quincenal_' . $periodo->periodo . '_q' . $periodo->quincena);
    }

    /** Genera un período nuevo (snapshot de empleados activos). */
    public function nuevoPeriodo() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/index'); return; }
        $this->requireModulo('NominaController');
        $_POST = $this->sanitizePost();
        $periodo     = trim($_POST['periodo'] ?? '');
        $fechaCorte  = trim($_POST['fecha_corte'] ?? '') ?: date('Y-m-d');
        try {
            $id = BonoVacacional::generarPeriodo($periodo, $fechaCorte, $this->getUserId());
            flash('global_msg', 'Período ' . $periodo . ' generado.');
            header('Location: ' . URL_ROOT . '/nomina/verPeriodo/' . $id);
            return;
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/index');
    }

    /** Vista del período: las 5 secciones por tipo de personal + resumen. */
    public function verPeriodo($id) {
        $periodo = BonoVacacional::find((int)$id);
        if (!$periodo) {
            flash('global_msg', 'Período no encontrado.', 'danger');
            header('Location: ' . URL_ROOT . '/nomina/index');
            return;
        }
        $this->view('nomina/periodo', [
            'titulo'       => 'Bono Vacacional — ' . $periodo->periodo,
            'periodo'      => $periodo,
            'grupos'       => BonoVacacional::detallePorPeriodo((int)$id),
            'resumen'      => BonoVacacional::resumen((int)$id),
            'advertencias' => BonoVacacional::advertencias((int)$id),
        ]);
    }

    /**
     * Recalcula el período en Borrador con los datos actuales de las fichas,
     * **preservando los totales ya confirmados** por Talento Humano.
     */
    public function recalcularPeriodo($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/index'); return; }
        $this->requireModulo('NominaController');
        try {
            $n = BonoVacacional::recalcular((int)$id, $this->getUserId());
            flash('global_msg', 'Período recalculado: ' . $n . ' empleado(s). Los totales ya confirmados se conservaron.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/verPeriodo/' . $id);
    }

    /**
     * Da por confirmados los totales calculados que aún estaban vacíos. Atajo
     * para validar la estimación en bloque, auditado igual que la captura.
     */
    public function aceptarCalculados($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/index'); return; }
        $this->requireModulo('NominaController');
        try {
            $n = BonoVacacional::aceptarCalculados((int)$id, $this->getUserId());
            flash('global_msg', $n > 0
                ? 'Se tomaron como confirmados ' . $n . ' total(es) calculado(s).'
                : 'No había totales pendientes de confirmar.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/verPeriodo/' . $id);
    }

    /** Guarda/corrige celdas de captura manual de una fila de detalle. */
    public function guardarDetalle() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/index'); return; }
        $_POST = $this->sanitizePost();
        $idDetalle = (int)($_POST['id_detalle'] ?? 0);
        $detalle = BonoVacacional::findDetalle($idDetalle);
        $idPeriodo = (int)($detalle->id_periodo ?? 0);
        try {
            BonoVacacional::actualizarDetalle($idDetalle, $_POST, $this->getUserId());
            flash('global_msg', 'Fila actualizada.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/verPeriodo/' . $idPeriodo);
    }

    /** Cierra el período (bloquea edición futura del detalle). */
    public function cerrarPeriodo($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/nomina/index'); return; }
        $this->requireModulo('NominaController');
        try {
            BonoVacacional::cerrar((int)$id, $this->getUserId());
            flash('global_msg', 'Período cerrado.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/nomina/verPeriodo/' . $id);
    }

    /** Exporta el período completo en .xlsx (4 hojas por tipo + resumen). */
    public function exportarPeriodo($id) {
        $periodo = BonoVacacional::find((int)$id);
        if (!$periodo) {
            flash('global_msg', 'Período no encontrado.', 'danger');
            header('Location: ' . URL_ROOT . '/nomina/index');
            return;
        }
        $grupos  = BonoVacacional::detallePorPeriodo((int)$id);
        $resumen = BonoVacacional::resumen((int)$id);

        $encabezados = [
            'N°', 'Cédula', 'Apellidos y Nombres', 'Género', 'Cargo', 'Fecha Ingreso Admón. Pública',
            'Años Admón.', 'Días Vacaciones', 'Grado/Escala', 'Grado Instrucción', '% Prof.', '% Antig.',
            'Sueldo Básico Mensual', 'Sueldo Base Quincenal', 'Prima Profesionalización', 'Prima Antigüedad',
            'N° Hijos', 'Monto Hijo', 'Prima por Hijos', 'Bono Transporte', 'Prima Discapacidad',
            'Caja de Ahorro', 'Sueldo Integral Diario', 'Sueldo Normal Diario', 'Cuenta Bancaria',
            'Monto Cesta Ticket', 'Alícuota', 'Total Calculado', 'Total Confirmado', 'Diferencia',
            'Observaciones',
        ];
        $ncol = count($encabezados);

        $fmt = fn($v) => number_format((float)$v, 2, ',', '.');
        $num = fn($v) => round((float)$v, 2);   // celda numérica en el Excel

        $xlsx = new XlsxMultiSheet();
        foreach (BonoVacacional::TIPOS as $tipo) {
            $filas = $grupos[$tipo] ?? [];
            $xlsx->nuevaHoja($tipo);
            $xlsx->membrete('NÓMINA DE CÁLCULO BONO VACACIONAL — ' . mb_strtoupper($tipo, 'UTF-8') . ' — ' . $periodo->periodo, $ncol,
                'Corte: ' . date('d/m/Y', strtotime($periodo->fecha_corte))
                . ' · Cesta ticket: ' . $fmt($periodo->monto_cesta_ticket ?? 0)
                . ' · "Total calculado" es la estimación del sistema; "Total confirmado" es la cifra oficial de Talento Humano');
            $xlsx->filaFusionada(BonoVacacional::FUNDAMENTO, $ncol, XlsxMultiSheet::S_DATA);
            $xlsx->filaCeldas($encabezados, XlsxMultiSheet::S_HEADER);
            foreach ($filas as $i => $f) {
                $tConf = $f->total_bono_vacacional;
                $tCalc = $f->total_calculado;
                $dif   = ($tConf !== null && $tCalc !== null) ? ((float)$tConf - (float)$tCalc) : null;
                $xlsx->filaCeldas([
                    $i + 1,
                    $f->cedula,
                    trim($f->apellido . ' ' . $f->nombre),
                    $f->genero,
                    $f->cargo,
                    $f->fecha_ingreso_administracion ?: $f->fecha_ingreso,
                    (int)$f->anios_administracion,
                    (int)$f->dias_vacaciones,
                    $f->grado_escala ?: '—',
                    $f->codigo_grado ?: '—',
                    round((float)$f->pct_profesionalizacion, 2),
                    round((float)$f->pct_antiguedad, 2),
                    $num($f->sueldo_basico),
                    $num($f->sueldo_base_quincenal),
                    $num($f->prima_profesional),
                    $num($f->prima_antiguedad),
                    (int)$f->n_hijos,
                    $num($f->monto_hijo),
                    $num($f->prima_por_hijo),
                    $num($f->bono_transporte),
                    $num($f->prima_discapacidad),
                    $num($f->caja_ahorro),
                    $num($f->sueldo_integral),
                    $num($f->sueldo_normal_diario),
                    $f->cuenta_bancaria ?: '—',
                    $num($f->monto_cesta_ticket),
                    $num($f->alicuotas),
                    $tCalc !== null ? $num($tCalc) : '',
                    $tConf !== null ? $num($tConf) : '',
                    $dif !== null ? $num($dif) : '',
                    $f->advertencias ?: '',
                ], ($i % 2 ? XlsxMultiSheet::S_ZEBRA : XlsxMultiSheet::S_DATA));
            }
            $r = $resumen[$tipo];
            $xlsx->filaFusionada(
                'TOTAL ' . mb_strtoupper($tipo, 'UTF-8') . ': ' . $r['cantidad'] . ' empleado(s)'
                . ' · Calculado ' . $fmt($r['total_calculado'])
                . ' · Confirmado ' . $fmt($r['total'])
                . ($r['sin_confirmar'] > 0 ? ' · ' . $r['sin_confirmar'] . ' sin confirmar' : ''),
                $ncol, XlsxMultiSheet::S_TOTAL);
        }

        $colsResumen = ['Tipo de Personal', 'Cantidad de Trabajadores', 'Total Calculado', 'Total Confirmado', 'Diferencia', 'Sin Confirmar'];
        $xlsx->nuevaHoja('Cuadro Resumen');
        $xlsx->membrete('CUADRO RESUMEN — IMPACTO BONO VACACIONAL — ' . $periodo->periodo, count($colsResumen));
        $xlsx->filaCeldas($colsResumen, XlsxMultiSheet::S_HEADER);
        $tc = 0.0; $tf = 0.0; $cant = 0; $sc = 0;
        foreach ($resumen as $tipo => $r) {
            $xlsx->filaCeldas([
                $tipo, $r['cantidad'], $num($r['total_calculado']), $num($r['total']),
                $num($r['total'] - $r['total_calculado']), $r['sin_confirmar'],
            ], XlsxMultiSheet::S_DATA);
            $tc += $r['total_calculado']; $tf += $r['total'];
            $cant += $r['cantidad'];      $sc += $r['sin_confirmar'];
        }
        $xlsx->filaCeldas(['TOTAL', $cant, $num($tc), $num($tf), $num($tf - $tc), $sc], XlsxMultiSheet::S_TOTAL);

        $xlsx->descargar('bono_vacacional_' . $periodo->periodo);
    }
}
