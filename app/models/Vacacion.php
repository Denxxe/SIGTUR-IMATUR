<?php
/**
 * Vacacion — gestión de vacaciones (R-8 / 3A).
 *
 * Reglas (confirmadas 2026-06-21):
 *   · Derecho del año = 15 días HÁBILES + 1 por año de servicio, TOPE 30.
 *   · Antigüedad = total: usa empleados.fecha_ingreso_administracion (comisionados)
 *     y, si es NULL, empleados.fecha_ingreso (IMATUR).
 *   · Días contados = hábiles (sin fines de semana NI feriados, ver Feriado).
 *   · Derecho ACUMULADO = suma de los derechos de cada año de servicio cumplido;
 *     el saldo disponible = acumulado − días ya disfrutados/aprobados (no expira).
 *
 * Cada fila de `vacaciones` es un PERÍODO solicitado/disfrutado (varios por año).
 * El cobro/liquidación NO se calcula aquí (pendiente de formatos de nómina, 3B).
 */
class Vacacion extends Model {

    const ESTADOS         = ['Pendiente', 'Aprobado', 'En Curso', 'Completado', 'Rechazado'];
    const ESTADO_DEFAULT  = 'Pendiente';
    const DIAS_BASE       = 15;
    const TOPE_DIAS       = 30;
    /** Base legal del derecho a vacaciones (texto de ley, no parámetro). */
    const FUNDAMENTO      = 'Fundamento legal: artículo 190 de la LOTTT (15 días hábiles de vacaciones más 1 día '
        . 'por cada año de servicio, hasta 15 días adicionales). Los días excluyen fines de semana y feriados.';
    const ESTADO_BADGES   = [
        'Pendiente'  => 'sig-badge--warning',
        'Aprobado'   => 'sig-badge--info',
        'En Curso'   => 'sig-badge--success',
        'Completado' => 'sig-badge--neutral',
        'Rechazado'  => 'sig-badge--danger',
    ];
    // Estados que consumen saldo (cuentan como días disfrutados/comprometidos)
    const ESTADOS_CONSUMEN = ['Aprobado', 'En Curso', 'Completado'];

    // ── Antigüedad ───────────────────────────────────────────────────────────
    /** Fecha base de servicio: ingreso a la administración (comisionados) o a IMATUR. */
    public static function fechaBaseServicio($empleado): ?string {
        if (!empty($empleado->fecha_ingreso_administracion)) return $empleado->fecha_ingreso_administracion;
        return $empleado->fecha_ingreso ?? null;
    }

    /** Años de servicio cumplidos hasta hoy (o hasta $hasta). */
    public static function aniosServicio($empleado, ?string $hasta = null): int {
        $base = self::fechaBaseServicio($empleado);
        if (!$base) return 0;
        try {
            $ini = new \DateTime($base);
            $fin = $hasta ? new \DateTime($hasta) : new \DateTime('today');
        } catch (\Exception $e) { return 0; }
        if ($fin < $ini) return 0;
        return (int)$ini->diff($fin)->y;
    }

    /**
     * Días base y tope (art. 190 LOTTT: 15 + 1 por año, hasta 30). Son
     * parámetros (`vacaciones_dias_base`/`vacaciones_dias_tope`, mig. 086) que
     * se editan en Nómina → Parámetros; las constantes son solo el respaldo si
     * falta la clave o no hay configuración cargada (pruebas sin BD).
     */
    public static function regla(): array {
        static $cache = null;
        if ($cache !== null) return $cache;
        $base = self::DIAS_BASE; $tope = self::TOPE_DIAS;
        if (class_exists('ConfigSistema')) {
            try {
                $b = ConfigSistema::get('vacaciones_dias_base');
                $t = ConfigSistema::get('vacaciones_dias_tope');
                if ($b !== null && $b !== '') $base = (int)$b;
                if ($t !== null && $t !== '') $tope = (int)$t;
            } catch (\Throwable $e) { /* sin BD: se usan los valores de ley */ }
        }
        return $cache = ['base' => $base, 'tope' => $tope];
    }

    /** Derecho de UN año, dado los años de servicio cumplidos: base + años, con tope. */
    public static function diasPorAnios(int $anios): int {
        $r = self::regla();
        return min($r['base'] + max(0, $anios), $r['tope']);
    }

    /** Derecho del año en curso (lo que corresponde según la antigüedad actual). */
    public static function derechoAnioActual($empleado): int {
        return self::diasPorAnios(self::aniosServicio($empleado));
    }

    /**
     * Derecho ACUMULADO histórico: por cada año de servicio cumplido se gana el
     * derecho de ese año (año 1 → 15, año 2 → 16 … tope 30). Con 0 años → 0.
     */
    public static function derechoAcumulado($empleado, ?string $hasta = null): int {
        $anios = self::aniosServicio($empleado, $hasta);
        $total = 0;
        for ($k = 1; $k <= $anios; $k++) $total += self::diasPorAnios($k - 1);
        return $total;
    }

    /** Total de días disfrutados/comprometidos (estados que consumen saldo). */
    public static function totalDisfrutado(int $idEmpleado): int {
        $db = new Database();
        $in = "'" . implode("','", self::ESTADOS_CONSUMEN) . "'";
        $db->query("SELECT COALESCE(SUM(dias_tomados),0) AS t FROM vacaciones
                    WHERE id_empleado = :id AND is_active = TRUE AND estado IN ($in)");
        $db->bind(':id', $idEmpleado);
        return (int)($db->single()->t ?? 0);
    }

    /** Guarda los días disfrutados antes del sistema y marca el saldo como verificable (mig. 098). */
    public static function guardarAjusteInicial($empleado, int $dias, $userId = null): void {
        $db = new Database();
        $db->query("UPDATE empleados SET vacaciones_ajuste_dias = :d, vacaciones_ajuste_cargado = TRUE,
                           updated_at = CURRENT_TIMESTAMP, updated_by = :u WHERE id = :id");
        $db->bind(':d', $dias);
        $db->bind(':u', $userId);
        $db->bind(':id', (int)$empleado->id);
        $db->execute();
        self::auditStatic('empleados', 'UPDATE', (int)$empleado->id,
            ['vacaciones_ajuste_dias' => (int)($empleado->vacaciones_ajuste_dias ?? 0)],
            ['vacaciones_ajuste_dias' => $dias, 'vacaciones_ajuste_cargado' => true], $userId);
    }

    /** Días disfrutados/comprometidos de TODO el personal en una consulta: [id_empleado => días]. */
    public static function disfrutadoPorEmpleado(): array {
        $db = new Database();
        $in = "'" . implode("','", self::ESTADOS_CONSUMEN) . "'";
        $db->query("SELECT id_empleado, COALESCE(SUM(dias_tomados),0) AS t FROM vacaciones
                    WHERE is_active = TRUE AND estado IN ($in) GROUP BY id_empleado");
        $out = [];
        foreach ($db->resultSet() as $r) $out[(int)$r->id_empleado] = (int)$r->t;
        return $out;
    }

    /**
     * ¿El saldo es confiable? Solo si Talento Humano ya cargó los días disfrutados
     * antes del sistema (mig. 098), o si el trabajador no tiene ni un año de
     * servicio (no ha generado derecho que pudiera haber disfrutado).
     */
    public static function saldoVerificado($empleado): bool {
        if (!empty($empleado->vacaciones_ajuste_cargado) && $empleado->vacaciones_ajuste_cargado !== 'f') return true;
        return self::aniosServicio($empleado) < 1;
    }

    /**
     * Saldo disponible = derecho acumulado − ajuste inicial (días disfrutados antes
     * del sistema) − días ya disfrutados/comprometidos en períodos registrados.
     */
    public static function saldo($empleado, ?int $disfrutado = null): int {
        $ajuste = (int)($empleado->vacaciones_ajuste_dias ?? 0);
        $disfrutado = $disfrutado ?? self::totalDisfrutado((int)$empleado->id);
        return self::derechoAcumulado($empleado) - $ajuste - $disfrutado;
    }

    // ── Conteo de días hábiles (sin fines de semana ni feriados) ──────────────
    public static function diasHabiles(string $inicio, string $fin): int {
        try {
            $ini = new \DateTime($inicio);
            $f   = new \DateTime($fin);
        } catch (\Exception $e) { return 0; }
        if ($f < $ini) return 0;
        $fer = Feriado::lookup();
        $count = 0;
        $cur = clone $ini;
        while ($cur <= $f) {
            $dow = (int)$cur->format('N');            // 1=Lun … 7=Dom
            $esFinde   = ($dow >= 6);
            $esFeriado = isset($fer['md'][$cur->format('m-d')]) || isset($fer['ymd'][$cur->format('Y-m-d')]);
            if (!$esFinde && !$esFeriado) $count++;
            $cur->modify('+1 day');
        }
        return $count;
    }

    // ── Períodos ──────────────────────────────────────────────────────────────
    /**
     * ¿El rango choca con otro período de vacaciones (no rechazado) o con un permiso/reposo
     * pendiente o aprobado del mismo empleado? Devuelve la descripción del choque o null.
     * La usan Vacaciones y Permisos para no registrar dos ausencias encima.
     */
    public static function choqueAusencia(int $idEmpleado, string $inicio, string $fin,
                                          ?int $excluirVacacion = null, ?int $excluirPermiso = null): ?string {
        $db = new Database();
        $db->query("SELECT 'vacaciones (' || estado || ')' AS que, fecha_inicio, fecha_fin FROM vacaciones
                     WHERE id_empleado = :e1 AND is_active = TRUE AND estado <> 'Rechazado'
                       AND fecha_inicio <= :f1 AND fecha_fin >= :i1 AND id <> :xv
                    UNION ALL
                    SELECT tipo_permiso || ' (' || estado || ')', fecha_inicio, fecha_fin FROM permisos_laborales
                     WHERE id_empleado = :e2 AND is_active = TRUE AND estado IN ('Pendiente', 'Aprobado')
                       AND fecha_inicio <= :f2 AND fecha_fin >= :i2 AND id <> :xp
                    ORDER BY fecha_inicio LIMIT 1");
        $db->bind(':e1', $idEmpleado); $db->bind(':e2', $idEmpleado);
        $db->bind(':i1', $inicio);     $db->bind(':i2', $inicio);
        $db->bind(':f1', $fin);        $db->bind(':f2', $fin);
        $db->bind(':xv', $excluirVacacion ?? 0);
        $db->bind(':xp', $excluirPermiso ?? 0);
        $r = $db->single();
        if (!$r) return null;
        return $r->que . ' del ' . date('d/m/Y', strtotime($r->fecha_inicio)) . ' al ' . date('d/m/Y', strtotime($r->fecha_fin));
    }

    public static function porEmpleado(int $idEmpleado): array {
        $db = new Database();
        $db->query("SELECT * FROM vacaciones WHERE id_empleado = :id AND is_active = TRUE
                    ORDER BY fecha_inicio DESC NULLS LAST, id DESC");
        $db->bind(':id', $idEmpleado);
        return $db->resultSet();
    }

    public static function find(int $id) {
        $db = new Database();
        $db->query("SELECT * FROM vacaciones WHERE id = :id");
        $db->bind(':id', $id);
        return $db->single();
    }

    /** Crea un período (estado Pendiente). $dias = días hábiles calculados. */
    public static function crear(int $idEmpleado, int $anio, string $inicio, string $fin, int $dias, ?string $obs, $userId = null): bool {
        $db = new Database();
        $db->query("INSERT INTO vacaciones (id_empleado, anio, dias_correspondientes, dias_tomados, fecha_inicio, fecha_fin, estado, observaciones, created_by)
                    VALUES (:emp, :anio, :corr, :dias, :ini, :fin, :est, :obs, :uid)");
        $db->bind(':emp', $idEmpleado);
        $db->bind(':anio', $anio);
        $db->bind(':corr', $dias);   // referencia: días del período
        $db->bind(':dias', $dias);
        $db->bind(':ini', $inicio);
        $db->bind(':fin', $fin);
        $db->bind(':est', self::ESTADO_DEFAULT);
        $db->bind(':obs', $obs);
        $db->bind(':uid', $userId);
        $ok = $db->execute();
        self::auditStatic('vacaciones', 'INSERT', 0, null, ['id_empleado' => $idEmpleado, 'anio' => $anio, 'dias' => $dias], $userId);
        return $ok;
    }

    public static function cambiarEstado(int $id, string $estado, $userId = null): bool {
        if (!in_array($estado, self::ESTADOS, true)) return false;
        $previo = self::find($id);
        $db = new Database();
        $db->query("UPDATE vacaciones SET estado = :est, updated_at = CURRENT_TIMESTAMP, updated_by = :uid WHERE id = :id");
        $db->bind(':est', $estado);
        $db->bind(':uid', $userId);
        $db->bind(':id', $id);
        $ok = $db->execute();
        self::auditStatic('vacaciones', 'UPDATE', $id, $previo, ['estado' => $estado], $userId);
        return $ok;
    }

    public static function eliminar(int $id, $userId = null): bool {
        $previo = self::find($id);
        $db = new Database();
        $db->query("UPDATE vacaciones SET is_active = FALSE, deleted_at = CURRENT_TIMESTAMP, deleted_by = :uid WHERE id = :id");
        $db->bind(':id', $id);
        $db->bind(':uid', $userId);
        $ok = $db->execute();
        self::auditStatic('vacaciones', 'DELETE', $id, $previo, null, $userId);
        return $ok;
    }
}
