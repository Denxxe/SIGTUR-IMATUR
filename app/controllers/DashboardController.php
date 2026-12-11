<?php
/**
 * DashboardController — Panel principal role-aware
 * Carga únicamente los datos relevantes para el rol del usuario autenticado.
 */
class DashboardController extends Controller {

    public function index() {
        // Respaldo de transiciones automáticas (Programado→En Curso) al abrir el
        // sistema, por si la tarea programada no está activa. Idempotente.
        try { Taller::autoTransicionarProgramados(); } catch (\Throwable $ignored) {}

        $db   = new Database();
        $rol  = (int)($_SESSION['user_rol'] ?? 0);
        $anio = (int)date('Y');

        $data = [
            'titulo' => 'Panel Principal',
            'rol'    => $rol,
            // Qué áreas ve este rol: se decide por los módulos que tiene
            // asignados en Roles y Permisos, no por su número.
            'puede'  => [
                'personal'    => sigtur_puede('EmpleadosController'),
                'asistencias' => sigtur_puede('AsistenciasController'),
                'visitas'     => sigtur_puede('VisitantesController'),
                'talleres'    => sigtur_puede('TalleresController'),
                'rutas'       => sigtur_puede('RutasController'),
                'pasantes'    => sigtur_puede('PasantesController'),
                'inventario'  => sigtur_puede('InventarioController'),
                'reportes'    => sigtur_puede('ReportesController'),
                'config'      => sigtur_puede('ConfigController'),
            ],
            'anio'   => $anio,
        ];

        try {
            // Helper: rellena períodos mensuales faltantes con cero (ventana completa)
            $padMonths = function(array $rows, int $n): array {
                $map = [];
                foreach ($rows as $r) $map[$r->mes ?? ''] = (int)($r->total ?? 0);
                $result = [];
                for ($i = $n - 1; $i >= 0; $i--) {
                    $key      = date('Y-m', strtotime("-$i months"));
                    $result[] = (object)['mes' => $key, 'total' => $map[$key] ?? 0];
                }
                return $result;
            };

            // Helper: rellena días faltantes con cero (ventana completa)
            $padDays = function(array $rows, int $n): array {
                $map = [];
                foreach ($rows as $r) $map[$r->dia ?? ''] = (int)($r->total ?? 0);
                $result = [];
                for ($i = $n - 1; $i >= 0; $i--) {
                    $key      = date('Y-m-d', strtotime("-$i days"));
                    $result[] = (object)['dia' => $key, 'total' => $map[$key] ?? 0];
                }
                return $result;
            };

            // Leer umbrales de alerta desde configuracion_sistema
            $diasContrato = 30;
            $diasPasante  = 15;
            try {
                $db->query("SELECT clave, valor FROM configuracion_sistema WHERE clave IN ('dias_preaviso_contrato','dias_preaviso_pasante')");
                foreach ($db->resultSet() as $row) {
                    if ($row->clave === 'dias_preaviso_contrato' && (int)$row->valor > 0) $diasContrato = (int)$row->valor;
                    if ($row->clave === 'dias_preaviso_pasante'  && (int)$row->valor > 0) $diasPasante  = (int)$row->valor;
                }
            } catch (\Exception $ignored) {}
            $data['diasPreavisoContrato'] = $diasContrato;

            // Helper: calcula delta % entre período actual y anterior
            $mkDelta = function(int $curr, int $prev, string $label): ?array {
                if ($prev === 0) return null;
                $pct = round((($curr - $prev) / $prev) * 100, 1);
                if (abs($pct) < 0.5) return null;
                return [
                    'pct'   => abs($pct),
                    'arrow' => $pct > 0 ? '↑' : '↓',
                    'color' => $pct > 0 ? '#059669' : '#DC2626',
                    'label' => $label,
                ];
            };

            // ══════════════════════════════════════════════════════════════
            // PERSONAL — módulo Empleados
            // ══════════════════════════════════════════════════════════════
            $pu = $data['puede'];
            if ($pu['personal']) {
                // Activos = sin egreso: el egresado sigue con is_active = TRUE como histórico (RN-RH20).
                $db->query("SELECT COUNT(*) AS total FROM empleados WHERE is_active = TRUE AND fecha_egreso IS NULL");
                $data['kpiEmpleados'] = (int)($db->single()->total ?? 0);

                $db->query("SELECT COUNT(*) AS total FROM asistencias
                            WHERE is_active = TRUE
                              AND date_trunc('month', fecha) = date_trunc('month', CURRENT_DATE)");
                $data['kpiAsistenciaMes'] = (int)($db->single()->total ?? 0);

                // Delta asistencias: contra el MISMO tramo del mes anterior (del 1 al día de hoy).
                // Comparar el mes en curso con el mes anterior completo daba siempre una caída
                // falsa a principio de mes (p. ej. −89 % el día 3).
                $db->query("SELECT COUNT(*) AS total FROM asistencias
                            WHERE is_active = TRUE
                              AND fecha >= date_trunc('month', CURRENT_DATE - INTERVAL '1 month')
                              AND fecha <= (CURRENT_DATE - INTERVAL '1 month')");
                $prevAsist = (int)($db->single()->total ?? 0);
                $data['deltaAsistenciaMes'] = $mkDelta($data['kpiAsistenciaMes'], $prevAsist, 'vs mismo tramo del mes anterior');

                // Cobertura: asistencias registradas / asistencias esperadas en los días hábiles
                // YA CERRADOS del mes (hoy sigue en curso: contarlo daba una caída falsa por la
                // mañana). Solo es hoy si es el primer día hábil del mes.
                // Esperadas por día = personal que ya había ingresado y no ha egresado, menos quien
                // está de permiso/reposo aprobado o de vacaciones; la rotación A/B (días alternos)
                // cuenta medio día porque el sistema no guarda qué días le tocan a cada grupo.
                $diasCob = [];
                try {
                    for ($d = strtotime(date('Y-m-01')); $d < strtotime(date('Y-m-d')); $d += 86400) {
                        if (Vacacion::diasHabiles(date('Y-m-d', $d), date('Y-m-d', $d)) > 0) $diasCob[] = date('Y-m-d', $d);
                    }
                    if (!$diasCob && Vacacion::diasHabiles(date('Y-m-d'), date('Y-m-d')) > 0) $diasCob[] = date('Y-m-d');
                } catch (\Throwable $e) { $diasCob = []; }
                $data['kpiCoberturaAsist'] = null;
                $data['kpiDiasHabilesMes'] = count($diasCob);
                $data['kpiAsistEsperadas'] = 0;
                $data['kpiAsistRegistradas'] = 0;
                $data['kpiSinMarcaje'] = null;
                if ($diasCob) {
                    $arr = '{' . implode(',', $diasCob) . '}';
                    $db->query("SELECT COALESCE(SUM(CASE WHEN h.dias_laborales ILIKE '%rotaci%' THEN 0.5 ELSE 1 END), 0) AS esperadas
                                  FROM unnest(CAST(:dias AS date[])) AS d(dia)
                                  JOIN empleados e ON e.is_active = TRUE
                                       AND (e.fecha_ingreso IS NULL OR e.fecha_ingreso <= d.dia)
                                       AND (e.fecha_egreso  IS NULL OR e.fecha_egreso  >  d.dia)
                                  -- Sin horario asignado (p. ej. la cuenta Super Admin) no hay
                                  -- jornada contra la cual esperar un marcaje.
                                  JOIN horarios h ON h.id = e.id_horario
                                 WHERE NOT EXISTS (SELECT 1 FROM permisos_laborales p
                                                    WHERE p.id_empleado = e.id AND p.is_active = TRUE AND p.estado = 'Aprobado'
                                                      AND d.dia BETWEEN p.fecha_inicio AND p.fecha_fin)
                                   AND NOT EXISTS (SELECT 1 FROM vacaciones v
                                                    WHERE v.id_empleado = e.id AND v.is_active = TRUE
                                                      AND v.estado IN ('Aprobado','En Curso','Completado')
                                                      AND d.dia BETWEEN v.fecha_inicio AND v.fecha_fin)");
                    $db->bind(':dias', $arr);
                    $esperadas = (float)($db->single()->esperadas ?? 0);
                    $db->query("SELECT COUNT(*) AS total FROM asistencias
                                 WHERE is_active = TRUE AND fecha = ANY(CAST(:dias AS date[]))");
                    $db->bind(':dias', $arr);
                    $registradas = (int)($db->single()->total ?? 0);
                    $data['kpiAsistEsperadas']   = (int)round($esperadas);
                    $data['kpiAsistRegistradas'] = $registradas;
                    if ($esperadas > 0) {
                        $data['kpiCoberturaAsist'] = (int)round(min(100, $registradas * 100 / $esperadas));
                    }

                    // Ausencias reales: día-persona de los días hábiles cerrados en que el
                    // empleado debía venir y no marcó, sin permiso/reposo ni vacaciones.
                    // Las faltas solo se registran a mano, así que contarlas a ellas daba
                    // «0 ausencias» aunque nadie hubiera marcado. Se excluye la rotación
                    // A/B: el sistema no sabe qué días le tocan a cada grupo.
                    $db->query("SELECT COUNT(*) AS total
                                  FROM unnest(CAST(:dias AS date[])) AS d(dia)
                                  JOIN empleados e ON e.is_active = TRUE
                                       AND (e.fecha_ingreso IS NULL OR e.fecha_ingreso <= d.dia)
                                       AND (e.fecha_egreso  IS NULL OR e.fecha_egreso  >  d.dia)
                                  JOIN horarios h ON h.id = e.id_horario
                                 WHERE COALESCE(h.dias_laborales, '') NOT ILIKE '%rotaci%'
                                   AND NOT EXISTS (SELECT 1 FROM asistencias a
                                                    WHERE a.id_empleado = e.id AND a.is_active = TRUE AND a.fecha = d.dia)
                                   AND NOT EXISTS (SELECT 1 FROM permisos_laborales p
                                                    WHERE p.id_empleado = e.id AND p.is_active = TRUE AND p.estado = 'Aprobado'
                                                      AND d.dia BETWEEN p.fecha_inicio AND p.fecha_fin)
                                   AND NOT EXISTS (SELECT 1 FROM vacaciones v
                                                    WHERE v.id_empleado = e.id AND v.is_active = TRUE
                                                      AND v.estado IN ('Aprobado','En Curso','Completado')
                                                      AND d.dia BETWEEN v.fecha_inicio AND v.fecha_fin)");
                    $db->bind(':dias', $arr);
                    $data['kpiSinMarcaje'] = (int)($db->single()->total ?? 0);
                }

                // Contratos por vencer: usa el vencimiento del contrato (no la fecha de egreso real, que es R-12).
                $db->query("SELECT COUNT(*) AS total FROM empleados
                            WHERE is_active = TRUE AND tipo_contrato = 'Contratado'
                              AND fecha_egreso IS NULL
                              AND fecha_vencimiento_contrato IS NOT NULL
                              AND fecha_vencimiento_contrato BETWEEN CURRENT_DATE AND (CURRENT_DATE + ($diasContrato || ' days')::INTERVAL)");
                $data['kpiContratosVencen'] = (int)($db->single()->total ?? 0);

                // Contratos que YA vencieron y el empleado sigue activo: o se renovó sin
                // actualizar la fecha o falta procesar el egreso. Es lo urgente.
                $db->query("SELECT COUNT(*) AS total FROM empleados
                            WHERE is_active = TRUE AND tipo_contrato = 'Contratado'
                              AND fecha_egreso IS NULL
                              AND fecha_vencimiento_contrato < CURRENT_DATE");
                $data['kpiContratosVencidos'] = (int)($db->single()->total ?? 0);

                $db->query("SELECT TO_CHAR(a.fecha, 'YYYY-MM') AS mes, COUNT(*) AS total
                            FROM asistencias a
                            WHERE a.is_active = TRUE AND a.fecha >= (CURRENT_DATE - INTERVAL '4 months')
                            GROUP BY mes ORDER BY mes ASC");
                $data['asistenciaPorMes'] = $padMonths($db->resultSet(), 4);

                $db->query("SELECT d.nombre AS departamento, COUNT(e.id) AS total
                            FROM departamentos d
                            LEFT JOIN empleados e ON d.id = e.id_departamento AND e.is_active = TRUE AND e.fecha_egreso IS NULL
                            WHERE d.is_active = TRUE GROUP BY d.nombre ORDER BY total DESC LIMIT 8");
                $data['empPorDepto'] = $db->resultSet();

                // Permisos/reposos vigentes hoy (aprobados, en curso) + pendientes de aprobar
                $db->query("SELECT COUNT(*) AS total FROM permisos_laborales
                            WHERE is_active = TRUE AND estado = 'Aprobado'
                              AND CURRENT_DATE BETWEEN fecha_inicio AND fecha_fin");
                $data['kpiPermisosVigentes'] = (int)($db->single()->total ?? 0);
                $db->query("SELECT COUNT(*) AS total,
                                   COUNT(CASE WHEN fecha_inicio <= CURRENT_DATE THEN 1 END) AS atrasados
                              FROM permisos_laborales WHERE is_active = TRUE AND estado = 'Pendiente'");
                $pp = $db->single();
                $data['kpiPermisosPendientes'] = (int)($pp->total ?? 0);
                // Pendientes cuya fecha ya llegó: se pidieron y nadie respondió a tiempo.
                $data['kpiPermisosAtrasados']  = (int)($pp->atrasados ?? 0);

                // Amonestaciones: empleados en causa de despido (>= límite)
                $db->query("SELECT COUNT(*) AS total FROM (
                                SELECT a.id_empleado FROM amonestaciones a
                                JOIN empleados e ON e.id = a.id_empleado AND e.is_active = TRUE AND e.fecha_egreso IS NULL
                                WHERE a.is_active = TRUE   -- un egresado ya no está «en causa de despido»
                                GROUP BY a.id_empleado HAVING COUNT(*) >= :lim) q");
                $db->bind(':lim', Amonestacion::limiteDespido());
                $data['kpiAmonDespido'] = (int)($db->single()->total ?? 0);

                // Impuntualidad del mes actual
                $db->query("SELECT COUNT(CASE WHEN minutos_tarde IS NOT NULL THEN 1 END) AS con,
                                   COUNT(CASE WHEN minutos_tarde > :tol THEN 1 END) AS imp
                            FROM asistencias
                            WHERE is_active = TRUE AND date_trunc('month', fecha) = date_trunc('month', CURRENT_DATE)");
                $db->bind(':tol', Asistencia::toleranciaPuntualidad());
                $pm = $db->single();
                $data['kpiImpuntualMes'] = (int)($pm->imp ?? 0);
                $data['kpiImpuntualPct'] = ((int)($pm->con ?? 0) > 0) ? (int)round((int)$pm->imp * 100 / (int)$pm->con) : 0;

                // Ausencias (faltas) registradas y vigentes en el mes actual
                $db->query("SELECT COUNT(*) AS total FROM faltas
                            WHERE is_active = TRUE AND date_trunc('month', fecha) = date_trunc('month', CURRENT_DATE)");
                $data['kpiAusenciasMes'] = (int)($db->single()->total ?? 0);
            }

            // ══════════════════════════════════════════════════════════════
            // VISITAS — módulo Recepción (Visitantes)
            // ══════════════════════════════════════════════════════════════
            if ($pu['visitas']) {
                $db->query("SELECT COUNT(*) AS total FROM visitas
                            WHERE is_active = TRUE AND DATE(hora_entrada) = CURRENT_DATE");
                $data['kpiVisitasHoy'] = (int)($db->single()->total ?? 0);

                // Delta visitas hoy: vs ayer
                $db->query("SELECT COUNT(*) AS total FROM visitas
                            WHERE is_active = TRUE AND DATE(hora_entrada) = CURRENT_DATE - 1");
                $prevVisHoy = (int)($db->single()->total ?? 0);
                $data['deltaVisitasHoy'] = $mkDelta($data['kpiVisitasHoy'], $prevVisHoy, 'vs ayer');

                $db->query("SELECT COUNT(DISTINCT id_visitante) AS total FROM visitas
                            WHERE is_active = TRUE
                              AND DATE(hora_entrada) >= date_trunc('week', CURRENT_DATE)::date");
                $data['kpiVisitasSemana'] = (int)($db->single()->total ?? 0);

                // Delta visitantes semana: vs semana anterior
                $db->query("SELECT COUNT(DISTINCT id_visitante) AS total FROM visitas
                            WHERE is_active = TRUE
                              AND DATE(hora_entrada) >= (date_trunc('week', CURRENT_DATE) - INTERVAL '7 days')::date
                              AND DATE(hora_entrada) <  date_trunc('week', CURRENT_DATE)::date");
                $prevVisSem = (int)($db->single()->total ?? 0);
                $data['deltaVisitasSemana'] = $mkDelta($data['kpiVisitasSemana'], $prevVisSem, 'vs semana anterior');

                $db->query("SELECT COUNT(DISTINCT id_visitante) AS total FROM visitas
                            WHERE is_active = TRUE
                              AND date_trunc('month', hora_entrada) = date_trunc('month', NOW())");
                $data['kpiVisitantesMes'] = (int)($db->single()->total ?? 0);

                $db->query("SELECT DATE(hora_entrada) AS dia, COUNT(*) AS total
                            FROM visitas
                            WHERE is_active = TRUE AND hora_entrada >= (CURRENT_DATE - INTERVAL '14 days')
                            GROUP BY dia ORDER BY dia ASC");
                $data['visitasPorDia'] = $padDays($db->resultSet(), 14);

                // Visitantes tipo pasante: visitas cuyo motivo es "Pasantías" (mes actual)
                $db->query("SELECT COUNT(DISTINCT id_visitante) AS total FROM visitas
                            WHERE is_active = TRUE AND motivo = 'Pasantías'
                              AND date_trunc('month', hora_entrada) = date_trunc('month', NOW())");
                $data['kpiVisitantesPasantes'] = (int)($db->single()->total ?? 0);
            }

            // ══════════════════════════════════════════════════════════════
            // FORMACIÓN Y TURISMO — Talleres, Rutas o Pasantes
            // ══════════════════════════════════════════════════════════════
            if ($pu['talleres'] || $pu['rutas'] || $pu['pasantes']) {
                $db->query("SELECT COUNT(*) AS total FROM talleres
                            WHERE estado IN ('En Curso','Programado') AND is_active = TRUE");
                $data['kpiActividadesActivas'] = (int)($db->single()->total ?? 0);

                // Talleres/actividades vencidas: Programado con fecha pasada (sin ejecutarse)
                // o En Curso con fecha de fin pasada sin finalizar (U4).
                $data['kpiTalleresVencidos'] = Taller::contarVencidos();

                // Salidas de rutas con fecha pasada que siguen «Programado»: nadie marcó
                // si se ejecutaron o no. No se cierran solas (la Presidencia aprueba y
                // al ejecutarse nace la ficha), así que se avisan.
                $data['kpiSalidasSinCerrar'] = 0;
                if ($pu['rutas']) {
                    $db->query("SELECT COUNT(*) AS total FROM ruta_ejecuciones
                                WHERE is_active = TRUE AND estado = 'Programado' AND fecha < CURRENT_DATE");
                    $data['kpiSalidasSinCerrar'] = (int)($db->single()->total ?? 0);
                }

                // Una actividad cancelada no formó a nadie: no cuenta.
                $db->query("SELECT COUNT(*) AS total
                            FROM participantes_taller pt
                            JOIN talleres t ON pt.id_taller = t.id
                            WHERE EXTRACT(YEAR FROM t.fecha_inicio) = :anio
                              AND t.estado <> 'Cancelado'
                              AND pt.is_active = TRUE AND t.is_active = TRUE");
                $db->bind(':anio', $anio);
                $data['kpiFormadosAnio'] = (int)($db->single()->total ?? 0);

                // Delta formados: vs año anterior
                $db->query("SELECT COUNT(*) AS total
                            FROM participantes_taller pt
                            JOIN talleres t ON pt.id_taller = t.id
                            WHERE EXTRACT(YEAR FROM t.fecha_inicio) = :anio_prev
                              AND t.estado <> 'Cancelado'
                              AND pt.is_active = TRUE AND t.is_active = TRUE");
                $db->bind(':anio_prev', $anio - 1);
                $prevFormados = (int)($db->single()->total ?? 0);
                $data['deltaFormados'] = $mkDelta($data['kpiFormadosAnio'], $prevFormados, 'vs ' . ($anio - 1));

                $db->query("SELECT COUNT(*) AS total FROM rutas WHERE estado = 'Activa' AND is_active = TRUE");
                $data['kpiRutas'] = (int)($db->single()->total ?? 0);

                $db->query("SELECT COUNT(*) AS total FROM pasantes WHERE estado = 'En Curso' AND is_active = TRUE");
                $data['kpiPasantes'] = (int)($db->single()->total ?? 0);

                // Tasa de ocupación de actividades
                $db->query("SELECT
                                COALESCE(SUM(sub.inscritos), 0)           AS total_inscritos,
                                COALESCE(SUM(COALESCE(t.cupo_maximo,0)),0) AS total_cupos
                            FROM talleres t
                            LEFT JOIN (
                                SELECT id_taller, COUNT(*) AS inscritos
                                FROM participantes_taller WHERE is_active = TRUE GROUP BY id_taller
                            ) sub ON sub.id_taller = t.id
                            WHERE t.is_active = TRUE AND t.estado <> 'Cancelado'
                              AND t.cupo_maximo > 0
                              AND EXTRACT(YEAR FROM t.fecha_inicio) = :anio");
                $db->bind(':anio', $anio);
                $oR = $db->single();
                $tc = (int)($oR->total_cupos ?? 0);
                $ti = (int)($oR->total_inscritos ?? 0);
                $data['tasaOcupacion'] = $tc > 0 ? round(($ti / $tc) * 100, 1) : 0;
                $data['ocupInscritos'] = $ti;
                $data['ocupCupos']     = $tc;

                // Tasa de finalización: de las actividades que YA debían haber concluido
                // (finalizadas, canceladas, o programadas/en curso con la fecha pasada), cuántas
                // se finalizaron. Antes el denominador incluía las que siguen en curso o aún
                // no empiezan, y la tasa salía «Crítica» sin que nada hubiera fallado.
                $db->query("SELECT COUNT(*) AS total,
                                   COUNT(CASE WHEN estado='Finalizado' THEN 1 END) AS finalizadas,
                                   COUNT(CASE WHEN estado='Cancelado'  THEN 1 END) AS canceladas,
                                   COUNT(CASE WHEN estado='Finalizado' OR estado='Cancelado'
                                                OR (estado='Programado' AND fecha_inicio < CURRENT_DATE)
                                                OR (estado='En Curso' AND COALESCE(fecha_fin, fecha_inicio) < CURRENT_DATE)
                                              THEN 1 END) AS debian
                            FROM talleres WHERE is_active = TRUE AND EXTRACT(YEAR FROM fecha_inicio) = :anio");
                $db->bind(':anio', $anio);
                $eR = $db->single();
                $totalActs = (int)($eR->total ?? 0);
                $debian    = (int)($eR->debian ?? 0);
                $data['tasaFinaliz']  = $debian > 0 ? round(((int)$eR->finalizadas / $debian) * 100, 1) : null;
                $data['tasaCancel']   = $totalActs > 0 ? round(((int)$eR->canceladas  / $totalActs) * 100, 1) : 0;
                $data['totalActsAnio'] = $totalActs;
                $data['finalizadasAnio'] = (int)($eR->finalizadas ?? 0);
                $data['debianAnio']      = $debian;

                // Tendencia actividades 6 meses
                $db->query("SELECT TO_CHAR(fecha_inicio, 'YYYY-MM') AS mes, COUNT(*) AS total
                            FROM talleres WHERE is_active = TRUE
                              AND fecha_inicio >= (CURRENT_DATE - INTERVAL '6 months')
                            GROUP BY mes ORDER BY mes ASC");
                $data['talleresPorMes'] = $padMonths($db->resultSet(), 6);
            }

            // ══════════════════════════════════════════════════════════════
            // INVENTARIO — módulo Bienes
            // ══════════════════════════════════════════════════════════════
            if ($pu['inventario']) {
                // Inventario ACTIVO: excluye los desincorporados (B-38, mig. 062).
                $db->query("SELECT COUNT(*) AS total FROM inventario
                            WHERE is_active = TRUE AND estatus <> :baja");
                $db->bind(':baja', Inventario::EST_BAJA);
                $data['kpiBienes'] = (int)($db->single()->total ?? 0);

                // Alerta = dañado (condición física) o fuera de servicio (estatus).
                $db->query("SELECT COUNT(*) AS total FROM inventario
                            WHERE is_active = TRUE AND estatus <> :baja
                              AND (condicion = 'Dañado' OR estatus = 'En mantenimiento')");
                $db->bind(':baja', Inventario::EST_BAJA);
                $data['kpiBienesAlerta'] = (int)($db->single()->total ?? 0);

                // Desincorporaciones del año. Mismo error que H-16: esto contaba la
                // PAPELERA (registros borrados por equivocación) en vez de las bajas
                // reales, que conservan is_active = TRUE. La fecha sale del
                // movimiento de Baja, no de cuándo se borró el registro.
                $db->query("SELECT COUNT(*) AS total
                              FROM inventario i
                              LEFT JOIN LATERAL (
                                  SELECT fecha FROM actividad_inventario
                                   WHERE id_inventario = i.id AND tipo_movimiento = 'Baja' AND is_active = TRUE
                                   ORDER BY fecha DESC, id DESC LIMIT 1
                              ) ai ON TRUE
                             WHERE i.is_active = TRUE AND i.estatus = :baja
                               AND EXTRACT(YEAR FROM COALESCE(ai.fecha, i.updated_at::date)) = :anio");
                $db->bind(':baja', Inventario::EST_BAJA);
                $db->bind(':anio', $anio);
                $data['kpiBajasAnio'] = (int)($db->single()->total ?? 0);

                $totalBienes     = $data['kpiBienes'];
                $bienesAlerta    = $data['kpiBienesAlerta'];
                $data['tasaDeprec'] = $totalBienes > 0 ? round(($bienesAlerta / $totalBienes) * 100, 1) : 0;

                $db->query("SELECT condicion, COUNT(*) AS total
                            FROM inventario WHERE is_active = TRUE AND estatus <> " . Inventario::sqlEstBaja() . "
                            GROUP BY condicion ORDER BY total DESC");
                $data['invPorCondicion'] = $db->resultSet();
            }

            // ══════════════════════════════════════════════════════════════
            // FEED DE ACTIVIDAD RECIENTE — solo Admin (rol 1)
            // ══════════════════════════════════════════════════════════════
            if ($rol === 1) {
                try {
                    $db->query("SELECT al.tabla_afectada, al.operacion, al.record_id,
                                       al.fecha, al.datos_nuevos,
                                       COALESCE(u.username, 'Sistema') AS username
                                FROM audit_logs al
                                LEFT JOIN usuarios u ON al.id_usuario = u.id
                                ORDER BY al.fecha DESC
                                LIMIT 15");
                    $data['feedActividad'] = $db->resultSet();
                } catch (\Exception $ignored) {
                    $data['feedActividad'] = [];
                }
            }

            // ══════════════════════════════════════════════════════════════
            // ALERTAS — según los módulos del rol
            // ══════════════════════════════════════════════════════════════
            $alertas = [];

            if ($pu['personal']) {
                if (($data['kpiContratosVencidos'] ?? 0) > 0) {
                    $n = $data['kpiContratosVencidos'];
                    $alertas[] = ['tipo' => 'danger', 'ico' => 'bi-person-badge',
                        'msg' => "$n contrato(s) ya vencido(s) con el empleado activo: renovar la fecha o procesar el egreso"];
                }
                if (($data['kpiContratosVencen'] ?? 0) > 0) {
                    $n = $data['kpiContratosVencen'];
                    $alertas[] = ['tipo' => 'warning', 'ico' => 'bi-person-badge',
                        'msg' => "$n contrato(s) contratado(s) vencen en los próximos {$diasContrato} días"];
                }
                if (($data['kpiAmonDespido'] ?? 0) > 0) {
                    $n = $data['kpiAmonDespido'];
                    $alertas[] = ['tipo' => 'danger', 'ico' => 'bi-flag-fill',
                        'msg' => "$n empleado(s) con " . Amonestacion::limiteDespido() . "+ amonestaciones (causa de despido)"];
                }
                if (($data['kpiPermisosPendientes'] ?? 0) > 0) {
                    $n = $data['kpiPermisosPendientes'];
                    $alertas[] = ['tipo' => 'info', 'ico' => 'bi-calendar2-week',
                        'msg' => "$n permiso(s)/reposo(s) pendiente(s) de aprobar"
                               . (($data['kpiPermisosAtrasados'] ?? 0) > 0 ? " ({$data['kpiPermisosAtrasados']} con la fecha ya cumplida)" : '')];
                }
            }
            if ($pu['pasantes']) {
                $db->query("SELECT COUNT(*) AS total FROM pasantes WHERE is_active = TRUE
                            AND estado = 'En Curso' AND fecha_fin IS NOT NULL
                            AND fecha_fin BETWEEN CURRENT_DATE AND (CURRENT_DATE + ($diasPasante || ' days')::INTERVAL)");
                $pasantesCulm = (int)($db->single()->total ?? 0);
                if ($pasantesCulm > 0) {
                    $alertas[] = ['tipo' => 'info', 'ico' => 'bi-journal-text',
                        'msg' => "$pasantesCulm pasante(s) culminan en los próximos {$diasPasante} días"];
                }
            }
            if ($pu['talleres']) {
                if (($data['kpiTalleresVencidos'] ?? 0) > 0) {
                    $n = $data['kpiTalleresVencidos'];
                    $alertas[] = ['tipo' => 'danger', 'ico' => 'bi-calendar-x',
                        'msg' => "$n actividad(es) de formación vencida(s): fecha cumplida sin ejecutarse o sin finalizar"];
                }
                if (($data['kpiActividadesActivas'] ?? 0) > 0) {
                    $n = $data['kpiActividadesActivas'];
                    $alertas[] = ['tipo' => 'brand', 'ico' => 'bi-mortarboard',
                        'msg' => "$n actividad(es) de formación actualmente en curso o programadas"];
                }
            }
            if ($pu['rutas'] && ($data['kpiSalidasSinCerrar'] ?? 0) > 0) {
                $n = $data['kpiSalidasSinCerrar'];
                $alertas[] = ['tipo' => 'danger', 'ico' => 'bi-geo-alt',
                    'msg' => "$n salida(s) de ruta con fecha pasada sin cerrar: marcar Ejecutado o No ejecutado"];
            }
            if ($pu['inventario'] && ($data['kpiBienesAlerta'] ?? 0) > 0) {
                $n = $data['kpiBienesAlerta'];
                $alertas[] = ['tipo' => 'danger', 'ico' => 'bi-exclamation-triangle',
                    'msg' => "$n bien(es) en estado de alerta (dañado o en reparación)"];
            }
            $data['alertas'] = $alertas;

        } catch (Exception $e) {
            $data['dash_error'] = $e->getMessage();
        }

        $this->view('dashboard/index', $data);
    }

    public function accesoDenegado() {
        $data = [
            'titulo'  => 'Acceso Denegado',
            'mensaje' => 'No tienes permisos suficientes para acceder a este módulo. Contacta al administrador del sistema.'
        ];
        $this->view('dashboard/acceso_denegado', $data);
    }

    /**
     * Marca como vistas, para el usuario en sesión, las alertas actualmente
     * visibles en la campana (AJAX, invocado al abrir el dropdown).
     */
    public function marcarAlertasVistas() {
        header('Content-Type: application/json');
        $rol = (int)($_SESSION['user_rol'] ?? 0);
        $uid = (int)($this->getUserId() ?? 0);
        if ($rol && $uid) {
            try {
                CentroAlertas::marcarVisiblesVistas($rol, $uid);
            } catch (Exception $ignored) {}
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    /**
     * Registros que forman una gráfica del Panel o de Indicadores (JSON).
     * Vive aquí y no en Reportes porque el Panel lo ven todos los roles; el
     * permiso real es el del módulo de la gráfica (`GraficaDetalle::modulo`).
     */
    public function graficaDetalle($clave = '') {
        header('Content-Type: application/json; charset=utf-8');
        $clave  = preg_replace('/[^a-z_]/', '', (string)$clave);
        $modulo = GraficaDetalle::modulo($clave);
        if (!$modulo || !sigtur_puede($modulo)) {
            http_response_code($modulo ? 403 : 404);
            echo json_encode(['error' => $modulo ? 'No tiene acceso a estos datos.' : 'Gráfica desconocida.']);
            exit;
        }
        $anio = (int)($_GET['anio'] ?? date('Y'));
        if ($anio < 2000 || $anio > (int)date('Y') + 1) $anio = (int)date('Y');
        try {
            echo json_encode(GraficaDetalle::obtener($clave, $anio), JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            error_log('graficaDetalle ' . $clave . ': ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'No se pudo cargar el detalle.']);
        }
        exit;
    }
}
