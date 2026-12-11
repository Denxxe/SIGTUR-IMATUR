<?php
/**
 * GraficaDetalle — los registros que forman cada gráfica del Panel y de Indicadores.
 *
 * POR QUÉ EXISTE (2026-12-11)
 * La tabla «Datos» de cada gráfica repetía los mismos totales que ya se ven en
 * las barras. Lo que el usuario necesita es saber **de dónde sale cada número**:
 * qué personas hay en cada departamento, qué bienes están dañados, qué
 * actividades se dieron cada mes. Aquí vive, por gráfica:
 *   · el módulo que hay que tener para verla (mismo RBAC que el panel),
 *   · una frase que dice qué muestra y cómo se cuenta,
 *   · la consulta con el detalle, con el MISMO universo que la consulta de la
 *     gráfica: la primera columna es la barra o el sector a la que pertenece la
 *     fila, para que el listado y la gráfica cuadren.
 *
 * Si se cambia la consulta de una gráfica (DashboardController o
 * ReportesIndicadoresTrait), hay que cambiar también la de aquí.
 */
class GraficaDetalle {

    /** Tope de filas: el detalle es para consultar, no para volcar la BD. */
    const MAX_FILAS = 5000;

    private static function mes(string $ym): string {
        static $m = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        $p = explode('-', $ym);
        return count($p) >= 2 ? (($m[(int)$p[1]] ?? '?') . ' ' . substr($p[0], 2)) : $ym;
    }

    private static function fecha($f): string {
        return $f ? date('d/m/Y', strtotime((string)$f)) : '—';
    }

    private static function hora($f): string {
        return $f ? date('h:i a', strtotime((string)$f)) : '—';
    }

    private static function txt($v, string $vacio = '—'): string {
        $v = trim((string)($v ?? ''));
        return $v === '' ? $vacio : $v;
    }

    /**
     * Definición de cada gráfica. `sql` recibe el año del panel y el estatus de
     * baja ya listo para incrustar; `fila` convierte cada registro en celdas.
     */
    public static function definiciones(): array {
        $estBaja = Inventario::sqlEstBaja();
        $inscritos = "(SELECT COUNT(*) FROM participantes_taller pt WHERE pt.id_taller = t.id AND pt.is_active = TRUE)";
        $sede = "LEFT JOIN ubicaciones_formacion uf ON uf.id = t.id_ubicacion_formacion";
        $persona = "p.nombre || ' ' || p.apellido";

        return [
            // ───────────── Personal ─────────────
            'emp_depto' => [
                'modulo' => 'EmpleadosController',
                'titulo' => 'Personal activo por departamento',
                'explica' => 'Cada persona que trabaja hoy en IMATUR, en el departamento donde está asignada. '
                           . 'La barra de un departamento es la cantidad de personas que aparecen aquí con ese departamento.',
                'columnas' => ['Departamento', 'Cédula', 'Nombre y apellido', 'Cargo', 'Contrato', 'Ingreso'],
                'sql' => "SELECT d.nombre AS grupo, p.cedula, $persona AS nombre, c.nombre AS cargo,
                                 e.tipo_contrato, e.fecha_ingreso
                            FROM empleados e
                            JOIN personas p ON p.id = e.id_persona
                            JOIN departamentos d ON d.id = e.id_departamento AND d.is_active = TRUE
                            LEFT JOIN cargos c ON c.id = e.id_cargo
                           WHERE e.is_active = TRUE AND e.fecha_egreso IS NULL
                           ORDER BY d.nombre, p.apellido, p.nombre",
                'fila' => fn($r) => [$r->grupo, self::txt($r->cedula), $r->nombre, self::txt($r->cargo),
                                     self::txt($r->tipo_contrato), self::fecha($r->fecha_ingreso)],
            ],
            'asist_mes' => [
                'modulo' => 'EmpleadosController',
                'titulo' => 'Asistencia por empleado de los últimos 4 meses',
                'explica' => 'Cuántos días marcó asistencia cada empleado en cada mes. La barra de un mes es la suma '
                           . 'de los días marcados de todos. «Llegó tarde» cuenta las entradas después de la tolerancia '
                           . 'configurada; «Sin salida», los días en que no marcó al irse.',
                'columnas' => ['Mes', 'Cédula', 'Empleado', 'Departamento', 'Días marcados', 'Llegó tarde', 'Sin salida'],
                'sql' => "SELECT TO_CHAR(a.fecha, 'YYYY-MM') AS mes, p.cedula, $persona AS nombre, d.nombre AS depto,
                                 COUNT(*) AS dias,
                                 COUNT(CASE WHEN a.minutos_tarde > :tol THEN 1 END) AS tarde,
                                 COUNT(CASE WHEN a.hora_salida IS NULL THEN 1 END) AS sin_salida
                            FROM asistencias a
                            JOIN empleados e ON e.id = a.id_empleado
                            JOIN personas p ON p.id = e.id_persona
                            LEFT JOIN departamentos d ON d.id = e.id_departamento
                           WHERE a.is_active = TRUE AND a.fecha >= (CURRENT_DATE - INTERVAL '4 months')
                           GROUP BY 1, p.cedula, p.nombre, p.apellido, d.nombre
                           ORDER BY 1, p.apellido, p.nombre",
                'binds' => fn() => [':tol' => Asistencia::toleranciaPuntualidad()],
                'fila' => fn($r) => [self::mes($r->mes), self::txt($r->cedula), $r->nombre, self::txt($r->depto),
                                     (int)$r->dias, (int)$r->tarde, (int)$r->sin_salida],
            ],
            'contrato' => [
                'modulo' => 'EmpleadosController',
                'titulo' => 'Personal activo por tipo de contrato',
                'explica' => 'Cada persona activa con su tipo de contrato. En los contratados se indica cuándo vence el contrato.',
                'columnas' => ['Tipo de contrato', 'Cédula', 'Nombre y apellido', 'Cargo', 'Departamento', 'Ingreso', 'Vence el contrato'],
                'sql' => "SELECT COALESCE(NULLIF(TRIM(e.tipo_contrato), ''), 'Sin especificar') AS grupo, p.cedula,
                                 $persona AS nombre, c.nombre AS cargo, d.nombre AS depto, e.fecha_ingreso,
                                 e.fecha_vencimiento_contrato
                            FROM empleados e
                            JOIN personas p ON p.id = e.id_persona
                            LEFT JOIN cargos c ON c.id = e.id_cargo
                            LEFT JOIN departamentos d ON d.id = e.id_departamento
                           WHERE e.is_active = TRUE AND e.fecha_egreso IS NULL
                           ORDER BY 1, p.apellido, p.nombre",
                'fila' => fn($r) => [$r->grupo, self::txt($r->cedula), $r->nombre, self::txt($r->cargo), self::txt($r->depto),
                                     self::fecha($r->fecha_ingreso), self::fecha($r->fecha_vencimiento_contrato)],
            ],
            'nivel' => [
                'modulo' => 'EmpleadosController',
                'titulo' => 'Personal activo por nivel académico',
                'explica' => 'El nivel académico registrado en la ficha de cada persona. «Sin registrar» son las fichas '
                           . 'que aún no tienen ese dato: completarlas en el expediente del empleado.',
                'columnas' => ['Nivel académico', 'Cédula', 'Nombre y apellido', 'Profesión', 'Cargo', 'Departamento'],
                'sql' => "SELECT COALESCE(NULLIF(TRIM(p.nivel_academico), ''), 'Sin registrar') AS grupo, p.cedula,
                                 $persona AS nombre, p.profesion, c.nombre AS cargo, d.nombre AS depto
                            FROM empleados e
                            JOIN personas p ON p.id = e.id_persona AND p.is_active = TRUE
                            LEFT JOIN cargos c ON c.id = e.id_cargo
                            LEFT JOIN departamentos d ON d.id = e.id_departamento
                           WHERE e.is_active = TRUE AND e.fecha_egreso IS NULL
                           ORDER BY 1, p.apellido, p.nombre",
                'fila' => fn($r) => [$r->grupo, self::txt($r->cedula), $r->nombre, self::txt($r->profesion),
                                     self::txt($r->cargo), self::txt($r->depto)],
            ],

            // ───────────── Formación ─────────────
            'tall_mes' => [
                'modulo' => 'TalleresController',
                'titulo' => 'Actividades formativas de los últimos 6 meses',
                'explica' => 'Cada taller, charla o inducción, en el mes en que empieza. La barra de un mes es la '
                           . 'cantidad de actividades de ese mes, sin importar su estado.',
                'columnas' => ['Mes', 'Actividad', 'Tipo', 'Fecha', 'Estado', 'Sede', 'Inscritos'],
                'sql' => "SELECT TO_CHAR(t.fecha_inicio, 'YYYY-MM') AS mes, t.nombre, t.tipo_actividad, t.fecha_inicio,
                                 t.estado, uf.nombre AS sede, $inscritos AS inscritos
                            FROM talleres t $sede
                           WHERE t.is_active = TRUE AND t.fecha_inicio >= (CURRENT_DATE - INTERVAL '6 months')
                           ORDER BY t.fecha_inicio, t.nombre",
                'fila' => fn($r) => [self::mes($r->mes), $r->nombre, self::txt($r->tipo_actividad), self::fecha($r->fecha_inicio),
                                     self::txt($r->estado), self::txt($r->sede), (int)$r->inscritos],
            ],
            'tall_tipo' => [
                'modulo' => 'TalleresController',
                'titulo' => 'Actividades formativas del año por tipo',
                'explica' => 'Cada actividad que empieza en el año elegido, agrupada por tipo (taller, charla o inducción).',
                'columnas' => ['Tipo', 'Actividad', 'Fecha', 'Estado', 'Sede', 'Inscritos'],
                'sql' => "SELECT t.tipo_actividad AS grupo, t.nombre, t.fecha_inicio, t.estado, uf.nombre AS sede,
                                 $inscritos AS inscritos
                            FROM talleres t $sede
                           WHERE t.is_active = TRUE AND EXTRACT(YEAR FROM t.fecha_inicio) = :anio
                           ORDER BY 1, t.fecha_inicio",
                'anio' => true,
                'fila' => fn($r) => [self::txt($r->grupo, 'N/A'), $r->nombre, self::fecha($r->fecha_inicio),
                                     self::txt($r->estado), self::txt($r->sede), (int)$r->inscritos],
            ],
            'part_tipo' => [
                'modulo' => 'TalleresController',
                'titulo' => 'Participantes internos y externos del año',
                'explica' => '«Internos IMATUR» son los inscritos en actividades para el personal del instituto; '
                           . '«Externos», los de actividades para la comunidad o instituciones. Cada fila es una '
                           . 'actividad con la cantidad de personas inscritas.',
                'columnas' => ['Participante', 'Actividad', 'Tipo', 'Fecha', 'Ente atendido', 'Inscritos'],
                'sql' => "SELECT CASE WHEN t.es_interna THEN 'Internos IMATUR' ELSE 'Externos' END AS grupo,
                                 t.nombre, t.tipo_actividad, t.fecha_inicio,
                                 CASE WHEN t.es_interna THEN 'Personal IMATUR' ELSE t.tipo_ente END AS ente,
                                 $inscritos AS inscritos
                            FROM talleres t
                           WHERE t.is_active = TRUE AND EXTRACT(YEAR FROM t.fecha_inicio) = :anio
                             AND $inscritos > 0
                           ORDER BY 1 DESC, t.fecha_inicio",
                'anio' => true,
                'fila' => fn($r) => [$r->grupo, $r->nombre, self::txt($r->tipo_actividad), self::fecha($r->fecha_inicio),
                                     self::txt($r->ente, 'Sin especificar'), (int)$r->inscritos],
            ],
            'demografia' => [
                'modulo' => 'TalleresController',
                'titulo' => 'Personas formadas por género y edad, por actividad',
                'explica' => 'Lo que dice el informe de cada actividad del año: cuántas mujeres, hombres, niñas y niños '
                           . 'asistieron. Cada sector de la gráfica es la suma de su columna. Una actividad sin informe '
                           . 'cargado no suma aquí.',
                'columnas' => ['Actividad', 'Fecha', 'Lugar', 'Mujeres', 'Hombres', 'Niñas', 'Niños', 'Total'],
                'sql' => "SELECT t.nombre, t.fecha_inicio, COALESCE(NULLIF(TRIM(ti.lugar_exacto), ''), uf.nombre) AS lugar,
                                 ti.mujeres, ti.hombres, ti.ninas, ti.ninos, ti.total_atendidas
                            FROM taller_informes ti
                            JOIN talleres t ON t.id = ti.id_taller $sede
                           WHERE t.is_active = TRUE AND EXTRACT(YEAR FROM t.fecha_inicio) = :anio
                           ORDER BY t.fecha_inicio, t.nombre",
                'anio' => true,
                'fila' => fn($r) => [$r->nombre, self::fecha($r->fecha_inicio), self::txt($r->lugar), (int)$r->mujeres,
                                     (int)$r->hombres, (int)$r->ninas, (int)$r->ninos, (int)$r->total_atendidas],
            ],
            'tipo_ente' => [
                'modulo' => 'TalleresController',
                'titulo' => 'Participantes del año por tipo de entidad atendida',
                'explica' => 'A quién iba dirigida cada actividad del año (comunidad, escuela, empresa, personal de '
                           . 'IMATUR…) y cuántas personas se inscribieron. La barra de cada tipo suma sus inscritos.',
                'columnas' => ['Tipo de entidad', 'Actividad', 'Fecha', 'Sede', 'Inscritos'],
                'sql' => "SELECT CASE WHEN t.es_interna THEN 'Personal IMATUR'
                                      WHEN t.tipo_ente IS NOT NULL AND t.tipo_ente <> '' THEN t.tipo_ente
                                      ELSE 'Sin especificar' END AS grupo,
                                 t.nombre, t.fecha_inicio, uf.nombre AS sede, $inscritos AS inscritos
                            FROM talleres t $sede
                           WHERE t.is_active = TRUE AND EXTRACT(YEAR FROM t.fecha_inicio) = :anio
                           ORDER BY 1, t.fecha_inicio",
                'anio' => true,
                'fila' => fn($r) => [$r->grupo, $r->nombre, self::fecha($r->fecha_inicio), self::txt($r->sede), (int)$r->inscritos],
            ],

            // ───────────── Recepción ─────────────
            'vis_dia' => [
                'modulo' => 'VisitantesController',
                'titulo' => 'Visitas de los últimos 14 días',
                'explica' => 'Cada visita registrada en recepción, con la persona que vino, el motivo y a quién visitó. '
                           . 'La barra de un día es la cantidad de visitas de ese día.',
                'columnas' => ['Día', 'Hora', 'Cédula', 'Visitante', 'Procedencia', 'Motivo', 'Visitó a'],
                'sql' => "SELECT v.hora_entrada, COALESCE(pv.cedula, vt.cedula) AS cedula,
                                 COALESCE(pv.nombre, vt.nombre) || ' ' || COALESCE(pv.apellido, vt.apellido) AS visitante, vt.procedencia,
                                 v.motivo, pe.nombre || ' ' || pe.apellido AS visitado
                            FROM visitas v
                            JOIN visitantes vt ON vt.id = v.id_visitante
                            LEFT JOIN personas pv ON pv.id = vt.id_persona
                            LEFT JOIN empleados e ON e.id = v.id_empleado
                            LEFT JOIN personas pe ON pe.id = e.id_persona
                           WHERE v.is_active = TRUE AND v.hora_entrada >= (CURRENT_DATE - INTERVAL '14 days')
                           ORDER BY v.hora_entrada",
                'fila' => fn($r) => [self::fecha($r->hora_entrada), self::hora($r->hora_entrada), self::txt($r->cedula),
                                     $r->visitante, self::txt($r->procedencia), self::txt($r->motivo, 'Sin especificar'),
                                     self::txt($r->visitado)],
            ],
            'vis_motivo' => [
                'modulo' => 'VisitantesController',
                'titulo' => 'Visitantes por motivo de visita',
                'explica' => 'Los 6 motivos más frecuentes desde que se lleva el registro, con cada persona que vino por '
                           . 'ese motivo, cuántas veces lo hizo y cuándo fue la última.',
                'columnas' => ['Motivo', 'Cédula', 'Visitante', 'Procedencia', 'Visitas', 'Última visita'],
                'sql' => "WITH top AS (
                              SELECT COALESCE(NULLIF(TRIM(motivo), ''), 'Sin especificar') AS motivo
                                FROM visitas WHERE is_active = TRUE
                               GROUP BY 1 ORDER BY COUNT(*) DESC LIMIT 6)
                          SELECT COALESCE(NULLIF(TRIM(v.motivo), ''), 'Sin especificar') AS grupo, COALESCE(pv.cedula, vt.cedula) AS cedula,
                                 COALESCE(pv.nombre, vt.nombre) || ' ' || COALESCE(pv.apellido, vt.apellido) AS visitante, vt.procedencia,
                                 COUNT(*) AS visitas, MAX(v.hora_entrada) AS ultima
                            FROM visitas v
                            JOIN visitantes vt ON vt.id = v.id_visitante
                            LEFT JOIN personas pv ON pv.id = vt.id_persona
                           WHERE v.is_active = TRUE
                             AND COALESCE(NULLIF(TRIM(v.motivo), ''), 'Sin especificar') IN (SELECT motivo FROM top)
                           GROUP BY 1, vt.id, pv.cedula, pv.nombre, pv.apellido, vt.cedula, vt.nombre, vt.apellido, vt.procedencia
                           ORDER BY 1, visitas DESC, 3",
                'fila' => fn($r) => [$r->grupo, self::txt($r->cedula), $r->visitante, self::txt($r->procedencia),
                                     (int)$r->visitas, self::fecha($r->ultima)],
            ],

            // ───────────── Bienes ─────────────
            'inv_cond' => [
                'modulo' => 'InventarioController',
                'titulo' => 'Bienes por estado físico',
                'explica' => 'Cada bien del inventario (sin los desincorporados) con su condición física. '
                           . 'Los «Dañado» y los que están en mantenimiento son los que suben el deterioro.',
                'columnas' => ['Condición', 'Código', 'Bien', 'Categoría', 'Ubicación', 'Estatus'],
                'sql' => "SELECT i.condicion AS grupo, i.codigo_bn, i.nombre, c.nombre AS categoria, u.nombre AS ubicacion, i.estatus
                            FROM inventario i
                            LEFT JOIN categorias c ON c.id = i.id_categoria
                            LEFT JOIN ubicaciones u ON u.id = i.id_ubicacion
                           WHERE i.is_active = TRUE AND i.estatus <> $estBaja
                           ORDER BY 1, i.nombre",
                'fila' => fn($r) => [self::txt($r->grupo, 'N/A'), self::txt($r->codigo_bn, 'Sin código'), $r->nombre,
                                     self::txt($r->categoria), self::txt($r->ubicacion), self::txt($r->estatus)],
            ],
            'inv_cat' => [
                'modulo' => 'InventarioController',
                'titulo' => 'Bienes por categoría',
                'explica' => 'Cada bien del inventario (sin los desincorporados) dentro de su categoría, con su estado y dónde está.',
                'columnas' => ['Categoría', 'Código', 'Bien', 'Marca / modelo', 'Condición', 'Ubicación'],
                'sql' => "SELECT c.nombre AS grupo, i.codigo_bn, i.nombre, i.marca, i.modelo, i.condicion, u.nombre AS ubicacion
                            FROM inventario i
                            JOIN categorias c ON c.id = i.id_categoria AND c.is_active = TRUE
                            LEFT JOIN ubicaciones u ON u.id = i.id_ubicacion
                           WHERE i.is_active = TRUE AND i.estatus <> $estBaja
                           ORDER BY 1, i.nombre",
                'fila' => fn($r) => [$r->grupo, self::txt($r->codigo_bn, 'Sin código'), $r->nombre,
                                     self::txt(trim(($r->marca ?? '') . ' ' . ($r->modelo ?? ''))),
                                     self::txt($r->condicion), self::txt($r->ubicacion)],
            ],
            'mov_inv' => [
                'modulo' => 'InventarioController',
                'titulo' => 'Movimientos de bienes del año',
                'explica' => 'Cada traslado, asignación, salida o retorno de mantenimiento y baja registrado en el año, '
                           . 'con el bien, de dónde salió y a dónde fue.',
                'columnas' => ['Tipo de movimiento', 'Fecha', 'Código', 'Bien', 'Desde', 'Hacia', 'Detalle'],
                'sql' => "SELECT a.tipo_movimiento AS grupo, a.fecha, i.codigo_bn, i.nombre, uo.nombre AS origen,
                                 ud.nombre AS destino, a.descripcion
                            FROM actividad_inventario a
                            JOIN inventario i ON i.id = a.id_inventario
                            LEFT JOIN ubicaciones uo ON uo.id = a.id_ubicacion_origen
                            LEFT JOIN ubicaciones ud ON ud.id = a.id_ubicacion_destino
                           WHERE a.is_active = TRUE AND EXTRACT(YEAR FROM a.fecha) = :anio
                           ORDER BY 1, a.fecha",
                'anio' => true,
                'fila' => fn($r) => [$r->grupo, self::fecha($r->fecha), self::txt($r->codigo_bn, 'Sin código'), $r->nombre,
                                     self::txt($r->origen), self::txt($r->destino), self::txt($r->descripcion)],
            ],

            // ───────────── Rutas ─────────────
            'rutas_tipo' => [
                'modulo' => 'RutasController',
                'titulo' => 'Rutas por tipo, con sus salidas y participantes',
                'explica' => 'Cada recorrido del catálogo con cuántas salidas ha tenido y cuántas personas se inscribieron '
                           . 'en ellas. La barra de un tipo suma los participantes de sus rutas.',
                'columnas' => ['Tipo de ruta', 'Ruta', 'Estado', 'Salidas', 'Participantes'],
                'sql' => "SELECT COALESCE(r.tipo_ruta, 'General') AS grupo, r.nombre, r.estado,
                                 COUNT(DISTINCT ej.id) AS salidas, COUNT(pr.id) AS participantes
                            FROM rutas r
                            LEFT JOIN ruta_ejecuciones ej ON ej.id_ruta = r.id AND ej.is_active = TRUE
                            LEFT JOIN participantes_ruta pr ON pr.id_ejecucion = ej.id AND pr.is_active = TRUE
                           WHERE r.is_active = TRUE
                           GROUP BY 1, r.id, r.nombre, r.estado
                           ORDER BY 1, participantes DESC",
                'fila' => fn($r) => [$r->grupo, $r->nombre, self::txt($r->estado), (int)$r->salidas, (int)$r->participantes],
            ],
            'rutas_mes' => [
                'modulo' => 'RutasController',
                'titulo' => 'Salidas de ruta ejecutadas en los últimos 6 meses',
                'explica' => 'Cada salida que se hizo (estado «Ejecutado»), con quién la pidió y cuántas personas fueron. '
                           . 'La barra de un mes es la cantidad de salidas de ese mes.',
                'columnas' => ['Mes', 'Fecha', 'Ruta', 'Solicitada por', 'Inscritos', 'Asistieron'],
                'sql' => "SELECT TO_CHAR(ej.fecha, 'YYYY-MM') AS mes, ej.fecha, r.nombre,
                                 COALESCE(NULLIF(TRIM(ej.institucion_nombre), ''), ej.origen) AS solicita,
                                 COUNT(pr.id) AS inscritos, COUNT(CASE WHEN pr.asistio THEN 1 END) AS asistieron
                            FROM ruta_ejecuciones ej
                            JOIN rutas r ON r.id = ej.id_ruta
                            LEFT JOIN participantes_ruta pr ON pr.id_ejecucion = ej.id AND pr.is_active = TRUE
                           WHERE ej.is_active = TRUE AND ej.estado = 'Ejecutado'
                             AND ej.fecha >= (date_trunc('month', CURRENT_DATE) - INTERVAL '5 months')
                           GROUP BY ej.id, ej.fecha, r.nombre, ej.institucion_nombre, ej.origen
                           ORDER BY ej.fecha",
                'fila' => fn($r) => [self::mes($r->mes), self::fecha($r->fecha), $r->nombre, self::txt($r->solicita),
                                     (int)$r->inscritos, (int)$r->asistieron],
            ],
            'dem_rutas' => [
                'modulo' => 'RutasController',
                'titulo' => 'Participantes de rutas por género y grupo, por salida',
                'explica' => 'Cada salida del año con sus inscritos: mujeres y hombres son los inscritos con cédula; '
                           . 'niñas y niños, los menores inscritos sin cédula. Cada sector de la gráfica es la suma de su columna.',
                'columnas' => ['Fecha', 'Ruta', 'Mujeres', 'Hombres', 'Niñas', 'Niños', 'Total'],
                'sql' => "SELECT ej.fecha, r.nombre,
                                 COUNT(CASE WHEN pr.id_persona IS NOT NULL AND p.genero = 'F' THEN 1 END) AS mujeres,
                                 COUNT(CASE WHEN pr.id_persona IS NOT NULL AND p.genero = 'M' THEN 1 END) AS hombres,
                                 COUNT(CASE WHEN pr.id_persona IS NULL AND pr.genero_libre = 'F' THEN 1 END) AS ninas,
                                 COUNT(CASE WHEN pr.id_persona IS NULL AND pr.genero_libre = 'M' THEN 1 END) AS ninos,
                                 COUNT(*) AS total
                            FROM participantes_ruta pr
                            JOIN ruta_ejecuciones ej ON ej.id = pr.id_ejecucion AND ej.is_active = TRUE
                            JOIN rutas r ON r.id = ej.id_ruta
                            LEFT JOIN personas p ON p.id = pr.id_persona
                           WHERE pr.is_active = TRUE AND EXTRACT(YEAR FROM ej.fecha) = :anio
                           GROUP BY ej.id, ej.fecha, r.nombre
                           ORDER BY ej.fecha",
                'anio' => true,
                'fila' => fn($r) => [self::fecha($r->fecha), $r->nombre, (int)$r->mujeres, (int)$r->hombres,
                                     (int)$r->ninas, (int)$r->ninos, (int)$r->total],
            ],
        ];
    }

    /**
     * Detalle de una gráfica: ['titulo','explica','columnas','filas','recortado'].
     * Lanza Exception si la clave no existe; el permiso lo comprueba el controlador
     * con `modulo($clave)`.
     */
    public static function obtener(string $clave, int $anio): array {
        $def = self::definiciones()[$clave] ?? null;
        if (!$def) throw new Exception('Gráfica desconocida.');

        $db = new Database();
        $db->query($def['sql'] . ' LIMIT ' . (self::MAX_FILAS + 1));
        if (!empty($def['anio'])) $db->bind(':anio', $anio);
        foreach (isset($def['binds']) ? ($def['binds'])() : [] as $k => $v) $db->bind($k, $v);
        $rs = $db->resultSet();

        $recortado = count($rs) > self::MAX_FILAS;
        if ($recortado) array_pop($rs);

        return [
            'titulo'    => $def['titulo'],
            'explica'   => $def['explica'],
            'columnas'  => $def['columnas'],
            'filas'     => array_map($def['fila'], $rs),
            'recortado' => $recortado,
        ];
    }

    public static function modulo(string $clave): ?string {
        return self::definiciones()[$clave]['modulo'] ?? null;
    }
}
