<?php
/**
 * Cuadro de Mando Integral (CMI) de IMATUR — los ocho indicadores del
 * Apéndice D del tomo (Tabla 132 «CMI» y Tabla 133 «Mapa Estratégico»),
 * dos por perspectiva, con sus rangos de alerta y su acción de mejora.
 *
 * Fuente única para la pestaña «Cuadro de Mando Integral» de
 * reportes/indicadores y para los umbrales que el panel principal comparte con
 * el CMI (ocupación y deterioro). Los límites de cada franja se leen de
 * configuracion_sistema (`cmi_<codigo>_deseable` / `_peligro`, mig. 099) y se
 * editan en /config; la dirección (más/menos es mejor) es parte de la
 * definición del indicador y no se configura.
 *
 * Cuando un indicador cae en precaución o peligro el sistema muestra las
 * recomendaciones de `definiciones()[...]['recomendaciones']`: la primera es
 * la acción de mejora del Mapa Estratégico; las siguientes, pasos concretos
 * dentro del sistema para subir el indicador.
 */
class Cmi
{
    /** Las cuatro perspectivas, en el orden del tomo, con su color. */
    public static function perspectivas(): array {
        return [
            'impacto'     => ['Impacto Social',            '#7C3AED', 'bi-globe-americas'],
            'cliente'     => ['Cliente',                   '#0891B2', 'bi-people-fill'],
            'procesos'    => ['Procesos Internos',         '#D97706', 'bi-gear-wide-connected'],
            'aprendizaje' => ['Aprendizaje y Crecimiento', '#059669', 'bi-mortarboard-fill'],
        ];
    }

    /**
     * Definición de los ocho indicadores. `dir` null = informativo (el tomo no
     * le fija rangos: «Cobertura de visitas atendidas», N/A en la Tabla 133).
     */
    public static function definiciones(): array {
        return [
            'finalizacion' => [
                'mide'        => '¿Se hicieron las salidas y los talleres que se planificaron para el año?',
                'perspectiva' => 'impacto',
                'nombre'      => 'Tasa de finalización de rutas y actividades formativas',
                'objetivo'    => 'Extender la cobertura de atención turística y formativa en el municipio Sucre',
                'formula'     => '(Salidas ejecutadas + actividades finalizadas) / (meta anual de rutas + meta anual de talleres) × 100',
                'meta'        => '≥ 90 % el primer año',
                'frecuencia'  => 'Anual',
                'dir' => Indicador::ALTO, 'deseable' => 90, 'peligro' => 70,
                'modulo' => ['RutasController', 'TalleresController'],
                'enlace' => '/talleres/index',
                'recomendaciones' => [
                    'Optimizar la planificación y la asignación de recursos (acción de mejora del Mapa Estratégico).',
                    'Revisar en Formación las actividades «Programadas» con fecha vencida: cerrarlas como Finalizadas o reprogramarlas.',
                    'Distribuir la meta anual por trimestre y comparar el avance en cada revisión de la Presidencia.',
                    'Confirmar en /config que las metas anuales de rutas y talleres son realistas para el personal disponible.',
                ],
            ],
            'instituciones' => [
                'mide'        => '¿A cuántas de las instituciones que pidieron una actividad o una salida se les cumplió?',
                'perspectiva' => 'impacto',
                'nombre'      => 'Cobertura de organizaciones e instituciones atendidas',
                'objetivo'    => 'Fortalecer alianzas con organizaciones e instituciones educativas',
                'formula'     => 'Instituciones atendidas (actividad realizada o salida ejecutada) / instituciones que solicitaron atención en el año × 100',
                'meta'        => '≥ 95 % semestral',
                'frecuencia'  => 'Trimestral',
                'dir' => Indicador::ALTO, 'deseable' => 95, 'peligro' => 85,
                'modulo' => ['RutasController', 'TalleresController'],
                'enlace' => '/rutas/index',
                'recomendaciones' => [
                    'Agilizar la emisión de oficios y el registro demográfico (acción de mejora del Mapa Estratégico).',
                    'Atender primero a las instituciones con solicitud pendiente: salidas «Programadas» y actividades sin ejecutar.',
                    'Reprogramar las salidas «No ejecutadas» con la misma institución antes de abrir cupos nuevos.',
                ],
            ],
            'visitas' => [
                'mide'        => '¿Cuántas visitas llegaron dirigidas a un funcionario identificado?',
                'perspectiva' => 'cliente',
                'nombre'      => 'Cobertura de visitas atendidas',
                'objetivo'    => 'Maximizar la satisfacción y eficiencia en la atención al ciudadano',
                'formula'     => 'Visitas dirigidas a un funcionario identificado / total de visitas registradas en el año × 100',
                'meta'        => 'Reducción de tiempos de espera (sin meta % fija)',
                'frecuencia'  => 'Trimestral',
                'dir' => null, 'deseable' => null, 'peligro' => null,
                'modulo' => ['VisitantesController'],
                'enlace' => '/visitantes/index',
                'recomendaciones' => [
                    'Registrar en cada visita a quién se dirige: así se mide cuántas recibieron atención de un funcionario.',
                ],
            ],
            'inclusiva' => [
                'mide'        => '¿Qué parte de los participantes tiene una discapacidad registrada?',
                'perspectiva' => 'cliente',
                'nombre'      => 'Tasa de atención inclusiva',
                'objetivo'    => 'Atender a usuarios con necesidades especiales y grupos vulnerables',
                'formula'     => 'Participantes con discapacidad registrada (talleres y rutas) / total de participantes con cédula en el año × 100',
                'meta'        => '≥ 80 % anual',
                'frecuencia'  => 'Mensual',
                'dir' => Indicador::ALTO, 'deseable' => 80, 'peligro' => 70,
                'modulo' => ['RutasController', 'TalleresController'],
                'enlace' => '/rutas/index',
                'recomendaciones' => [
                    'Diseñar rutas adaptadas y acondicionar los espacios (acción de mejora del Mapa Estratégico).',
                    'Marcar «Discapacidad» en la ficha de cada participante que la tenga: lo que no se registra no se cuenta.',
                    'Coordinar jornadas con escuelas de educación especial y asociaciones de personas con discapacidad.',
                ],
            ],
            'cancelacion' => [
                'mide'        => '¿Cuántas de las salidas programadas no se realizaron?',
                'perspectiva' => 'procesos',
                'nombre'      => 'Tasa de cancelación de salidas de ruta',
                'objetivo'    => 'Monitorear la calidad y seguridad de las rutas turísticas',
                'formula'     => 'Salidas «No ejecutadas» / salidas cerradas del año (ejecutadas + no ejecutadas) × 100',
                'meta'        => '< 10 % de cancelaciones',
                'frecuencia'  => 'Anual',
                'dir' => Indicador::BAJO, 'deseable' => 10, 'peligro' => 25,
                'modulo' => ['RutasController'],
                'enlace' => '/rutas/index',
                'recomendaciones' => [
                    'Control digital de permisos y auditorías previas a cada salida (acción de mejora del Mapa Estratégico).',
                    'Tramitar el oficio de permiso de acceso con antelación y confirmar el transporte 48 horas antes.',
                    'Revisar los motivos de las salidas no ejecutadas para atacar la causa más frecuente.',
                ],
            ],
            'deterioro' => [
                'mide'        => '¿Qué parte de los bienes está dañada o en mantenimiento?',
                'perspectiva' => 'procesos',
                'nombre'      => 'Tasa de deterioro de activos tangibles',
                'objetivo'    => 'Mejorar la gestión de insumos, bienes y mantenimiento de activos',
                'formula'     => 'Bienes en alerta (condición Dañado o estatus En mantenimiento) / total de bienes activos × 100',
                'meta'        => '< 15 % (salud del activo ≥ 85 %)',
                'frecuencia'  => 'Diaria / Mensual',
                'dir' => Indicador::BAJO, 'deseable' => 15, 'peligro' => 25,
                'modulo' => ['InventarioController'],
                'enlace' => '/inventario/index',
                'recomendaciones' => [
                    'Automatizar alertas y programar mantenimiento preventivo (acción de mejora del Mapa Estratégico).',
                    'Cargar un plan de mantenimiento a los bienes de mayor uso y atender primero los «En mantenimiento».',
                    'Iniciar la desincorporación de los bienes dañados que ya no tienen reparación.',
                ],
            ],
            'ocupacion' => [
                'mide'        => '¿Qué tanto se llenan los cupos de los talleres?',
                'perspectiva' => 'aprendizaje',
                'nombre'      => 'Tasa de ocupación de actividades formativas',
                'objetivo'    => 'Aumentar la participación en educación y sensibilización turística',
                'formula'     => 'SUM(inscritos) / SUM(cupo máximo) × 100 (talleres del año, no cancelados y con cupo > 0)',
                'meta'        => '≥ 80 % anual',
                'frecuencia'  => 'Trimestral',
                'dir' => Indicador::ALTO, 'deseable' => 80, 'peligro' => 65,
                'modulo' => ['TalleresController'],
                'enlace' => '/talleres/index',
                'recomendaciones' => [
                    'Promoción en medios y coordinación interinstitucional (acción de mejora del Mapa Estratégico).',
                    'Ajustar el cupo máximo de las actividades a la demanda real de la sede.',
                    'Difundir la convocatoria con al menos dos semanas de antelación por los canales de la Alcaldía.',
                ],
            ],
            'adopcion' => [
                'mide'        => '¿Cuántos usuarios entraron al sistema este año?',
                'perspectiva' => 'aprendizaje',
                'nombre'      => 'Adopción del sistema (usuarios activos)',
                'objetivo'    => 'Incorporar nuevas tecnologías e innovación administrativa (TIC)',
                'formula'     => 'Usuarios activos que iniciaron sesión en el año / total de usuarios activos registrados × 100',
                'meta'        => '≥ 90 %',
                'frecuencia'  => 'Anual',
                'dir' => Indicador::ALTO, 'deseable' => 90, 'peligro' => 75,
                'modulo' => ['UsuariosController'],
                'enlace' => '/usuarios/index',
                'recomendaciones' => [
                    'Capacitación continua en el uso de la plataforma (acción de mejora del Mapa Estratégico).',
                    'Contactar a los usuarios que no han entrado este año y repetirles la inducción con el manual de su rol.',
                    'Suspender las cuentas de quien ya no trabaja en el instituto para no inflar el total.',
                ],
            ],
        ];
    }

    /** Límites vigentes de un indicador: los de /config si son válidos, si no los del tomo. */
    public static function limites(string $codigo, ?array $config = null): array {
        $d = self::definiciones()[$codigo] ?? null;
        if (!$d || $d['dir'] === null) return [null, null, null];
        $leer = function (string $k, float $def) use ($config) {
            $v = $config !== null ? ($config[$k]['valor'] ?? null) : null;
            if ($v === null) { try { $v = ConfigSistema::get($k); } catch (Exception $e) { $v = ''; } }
            return is_numeric($v) && (float)$v >= 0 && (float)$v <= 100 ? (float)$v : $def;
        };
        $des = $leer("cmi_{$codigo}_deseable", (float)$d['deseable']);
        $pel = $leer("cmi_{$codigo}_peligro", (float)$d['peligro']);
        // Límites cruzados (p. ej. alguien puso peligro 90 y deseable 80): se usan los del tomo.
        $cruzados = $d['dir'] === Indicador::ALTO ? $pel > $des : $pel < $des;
        if ($cruzados) { $des = (float)$d['deseable']; $pel = (float)$d['peligro']; }
        return [$d['dir'], $des, $pel];
    }

    /** Estado + franjas de un valor ya calculado (lo usa también el panel principal). */
    public static function evaluar(string $codigo, ?float $valor, ?array $config = null): array {
        [$dir, $des, $pel] = self::limites($codigo, $config);
        if ($dir === null) {
            return ['estado' => $valor === null ? Indicador::SIN_DATOS : Indicador::INFORMATIVO,
                    'franjas' => null, 'deseable' => null, 'peligro' => null, 'dir' => null];
        }
        return ['estado'   => Indicador::estado($valor, $dir, $des, $pel),
                'franjas'  => Indicador::franjas($dir, $des, $pel),
                'deseable' => $des, 'peligro' => $pel, 'dir' => $dir];
    }

    /** Clave para contar una vez la misma institución escrita de distintas formas. */
    public static function claveInstitucion(string $nombre): string {
        $s = mb_strtolower(trim($nombre), 'UTF-8');
        $s = strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        return preg_replace('/[^a-z0-9]/', '', $s);
    }

    /**
     * Calcula los ocho indicadores del año. Devuelve, por código, la definición
     * más: num, den, valor (%), detalle (texto con las cifras), estado, franjas,
     * y `recomendar` = true si está en precaución o peligro.
     */
    public static function calcular(int $anio): array {
        $db  = new Database();
        $cfg = [];
        try { $cfg = ConfigSistema::getAll(); } catch (Exception $e) {}
        $out = [];
        $put = function (string $cod, float $num, float $den, string $detalle, array $extra = []) use (&$out, $cfg) {
            $valor = Indicador::pct($num, $den);
            $ev = self::evaluar($cod, $valor, $cfg);
            $out[$cod] = self::definiciones()[$cod] + $ev + [
                'codigo' => $cod, 'num' => $num, 'den' => $den, 'valor' => $valor, 'detalle' => $detalle,
                'recomendar' => in_array($ev['estado'], [Indicador::PRECAUCION, Indicador::PELIGRO], true),
            ] + $extra;
        };
        $uno = function (string $sql, array $p = []) use ($db) {
            $db->query($sql);
            foreach ($p as $k => $v) $db->bind($k, $v);
            return $db->single();
        };
        $a = [':anio' => $anio];

        // 1. Finalización: salidas ejecutadas y talleres finalizados contra la meta anual.
        $metaR = (int)($cfg['meta_rutas_anio']['valor'] ?? 0);
        $metaT = (int)($cfg['meta_talleres_anio']['valor'] ?? 0);
        $ejR = (int)($uno("SELECT COUNT(*) n FROM ruta_ejecuciones WHERE is_active = TRUE AND estado = 'Ejecutado'
                           AND EXTRACT(YEAR FROM fecha) = :anio", $a)->n ?? 0);
        $ejT = (int)($uno("SELECT COUNT(*) n FROM talleres WHERE is_active = TRUE AND estado = 'Finalizado'
                           AND EXTRACT(YEAR FROM fecha_inicio) = :anio", $a)->n ?? 0);
        $put('finalizacion', $ejR + $ejT, $metaR + $metaT,
             "Rutas: {$ejR} de {$metaR} (" . Indicador::num(Indicador::pct($ejR, $metaR) ?? 0) . " %) · Talleres: {$ejT} de {$metaT} ("
             . Indicador::num(Indicador::pct($ejT, $metaT) ?? 0) . ' %)',
             ['partes' => [['Salidas de ruta ejecutadas', $ejR, $metaR], ['Actividades formativas finalizadas', $ejT, $metaT]]]);

        // 2. Instituciones: atendidas / solicitantes, cada una contada una vez.
        $sol = []; $ate = [];
        $db->query("SELECT uf.nombre, t.estado FROM talleres t
                    JOIN ubicaciones_formacion uf ON uf.id = t.id_ubicacion_formacion
                    WHERE t.is_active = TRUE AND t.es_interna = FALSE
                      AND COALESCE(uf.tipo, '') <> 'Institucional'
                      AND EXTRACT(YEAR FROM t.fecha_inicio) = :anio");
        $db->bind(':anio', $anio);
        foreach ($db->resultSet() as $r) {
            $k = self::claveInstitucion((string)$r->nombre);
            if ($k === '') continue;
            $sol[$k] = true;
            if (in_array($r->estado, ['Finalizado', 'En Curso'], true)) $ate[$k] = true;
        }
        $db->query("SELECT institucion_nombre AS nombre, estado FROM ruta_ejecuciones
                    WHERE is_active = TRUE AND origen = 'Institucional'
                      AND TRIM(COALESCE(institucion_nombre, '')) <> ''
                      AND EXTRACT(YEAR FROM fecha) = :anio");
        $db->bind(':anio', $anio);
        foreach ($db->resultSet() as $r) {
            $k = self::claveInstitucion((string)$r->nombre);
            if ($k === '') continue;
            $sol[$k] = true;
            if ($r->estado === 'Ejecutado') $ate[$k] = true;
        }
        $put('instituciones', count($ate), count($sol),
             count($ate) . ' atendidas de ' . count($sol) . ' que solicitaron actividad o salida');

        // 3. Visitas atendidas (informativo).
        $v = $uno("SELECT COUNT(*) total, COUNT(id_empleado) atendidas FROM visitas
                   WHERE is_active = TRUE AND EXTRACT(YEAR FROM hora_entrada) = :anio", $a);
        $put('visitas', (int)($v->atendidas ?? 0), (int)($v->total ?? 0),
             (int)($v->atendidas ?? 0) . ' dirigidas a un funcionario de ' . (int)($v->total ?? 0) . ' visitas');

        // 4. Atención inclusiva: participantes con cédula (persona registrada) de talleres y rutas.
        $inc = $uno("SELECT COUNT(*) total, COUNT(*) FILTER (WHERE p.discapacidad) con_disc FROM (
                        SELECT pt.id_persona FROM participantes_taller pt
                        JOIN talleres t ON t.id = pt.id_taller
                        WHERE pt.is_active = TRUE AND t.is_active = TRUE AND pt.id_persona IS NOT NULL
                          AND EXTRACT(YEAR FROM t.fecha_inicio) = :anio
                        UNION ALL
                        SELECT pr.id_persona FROM participantes_ruta pr
                        JOIN ruta_ejecuciones ej ON ej.id = pr.id_ejecucion
                        WHERE pr.is_active = TRUE AND ej.is_active = TRUE AND pr.id_persona IS NOT NULL
                          AND EXTRACT(YEAR FROM ej.fecha) = :anio
                     ) x JOIN personas p ON p.id = x.id_persona", $a);
        $put('inclusiva', (int)($inc->con_disc ?? 0), (int)($inc->total ?? 0),
             (int)($inc->con_disc ?? 0) . ' con discapacidad de ' . (int)($inc->total ?? 0) . ' participantes');

        // 5. Cancelación de salidas: no ejecutadas / cerradas.
        $c = $uno("SELECT COUNT(*) FILTER (WHERE estado = 'No ejecutado') canc,
                          COUNT(*) FILTER (WHERE estado IN ('Ejecutado', 'No ejecutado')) cerradas
                   FROM ruta_ejecuciones WHERE is_active = TRUE AND EXTRACT(YEAR FROM fecha) = :anio", $a);
        $put('cancelacion', (int)($c->canc ?? 0), (int)($c->cerradas ?? 0),
             (int)($c->canc ?? 0) . ' no ejecutadas de ' . (int)($c->cerradas ?? 0) . ' salidas cerradas');

        // 6. Deterioro de bienes (misma regla que el panel).
        $estBaja = Inventario::sqlEstBaja();
        $d = $uno("SELECT COUNT(*) total,
                          COUNT(*) FILTER (WHERE condicion = 'Dañado' OR estatus = 'En mantenimiento') det
                   FROM inventario WHERE is_active = TRUE AND estatus <> {$estBaja}");
        $put('deterioro', (int)($d->det ?? 0), (int)($d->total ?? 0),
             (int)($d->det ?? 0) . ' en alerta de ' . (int)($d->total ?? 0) . ' bienes activos');

        // 7. Ocupación de actividades formativas.
        $o = $uno("SELECT COALESCE(SUM(sub.inscritos), 0) ins, COALESCE(SUM(t.cupo_maximo), 0) cupos
                   FROM talleres t
                   LEFT JOIN (SELECT id_taller, COUNT(*) inscritos FROM participantes_taller
                              WHERE is_active = TRUE GROUP BY id_taller) sub ON sub.id_taller = t.id
                   WHERE t.is_active = TRUE AND t.estado <> 'Cancelado' AND t.cupo_maximo > 0
                     AND EXTRACT(YEAR FROM t.fecha_inicio) = :anio", $a);
        $put('ocupacion', (int)($o->ins ?? 0), (int)($o->cupos ?? 0),
             (int)($o->ins ?? 0) . ' inscritos de ' . (int)($o->cupos ?? 0) . ' cupos');

        // 8. Adopción: usuarios activos con al menos un inicio de sesión en el año.
        $u = $uno("SELECT COUNT(*) total,
                          COUNT(*) FILTER (WHERE EXISTS (
                              SELECT 1 FROM audit_logs l
                              WHERE l.operacion = 'LOGIN' AND l.tabla_afectada = 'usuarios'
                                AND l.record_id = u.id AND EXTRACT(YEAR FROM l.fecha) = :anio)) activos
                   FROM usuarios u WHERE u.is_active = TRUE AND u.deleted_at IS NULL", $a);
        $put('adopcion', (int)($u->activos ?? 0), (int)($u->total ?? 0),
             (int)($u->activos ?? 0) . ' iniciaron sesión de ' . (int)($u->total ?? 0) . ' usuarios activos');

        return $out;
    }
}
