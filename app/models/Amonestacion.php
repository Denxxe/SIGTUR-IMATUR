<?php
/**
 * Amonestación de un empleado, registrada manualmente por RRHH (D-RH28).
 * N amonestaciones activas = causa de despido (empleado Contratado). N es configurable
 * (`amonestaciones_limite_despido`, mig. 093; por defecto 3): no se fija en el código.
 */
class Amonestacion extends Model
{
    /** Valor por defecto si la clave no existe o es inválida. Leer siempre limiteDespido(). */
    const LIMITE_DESPIDO_DEFAULT = 3;
    const CLAVE_LIMITE = 'amonestaciones_limite_despido';

    private static ?int $limite = null;

    /** Ley que respalda las actas de amonestación (pre-defensa 2026-12-09). */
    const LEY = 'Ley Orgánica del Trabajo, los Trabajadores y las Trabajadoras (LOTTT)';
    const LEY_GACETA = 'Gaceta Oficial N° 6.076 Extraordinario del 7 de mayo de 2012';

    /**
     * Literales del artículo 79 de la LOTTT («Serán causas justificadas de
     * despido, los siguientes hechos del trabajador o trabajadora:»), copiados
     * del texto publicado en la Gaceta Oficial N° 6.076 Extraordinario. El
     * acta de amonestación cita el literal en que encuadra la conducta. No es
     * configurable porque es texto de la ley; si la ley cambia, se cambia aquí.
     */
    const FUNDAMENTOS = [
        '79-a' => 'Falta de probidad o conducta inmoral en el trabajo.',
        '79-b' => 'Vías de hecho, salvo en legítima defensa.',
        '79-c' => 'Injuria o falta grave al respeto y consideración debidos al patrono o a la patrona, a sus representantes o a los miembros de su familia que vivan con él o ella.',
        '79-d' => 'Hecho intencional o negligencia grave que afecte a la salud y la seguridad laboral.',
        '79-e' => 'Omisiones o imprudencias que afecten gravemente a la seguridad o higiene del trabajo.',
        '79-f' => 'Inasistencia injustificada al trabajo durante tres días hábiles en el período de un mes, el cual se computará a partir de la primera inasistencia.',
        '79-g' => 'Perjuicio material causado intencionalmente o con negligencia grave en las máquinas, herramientas y útiles de trabajo, mobiliario de la entidad de trabajo, materias primas o productos elaborados o en elaboración, plantaciones y otras pertenencias.',
        '79-h' => 'Revelación de secretos de manufactura, fabricación o procedimiento.',
        '79-i' => 'Falta grave a las obligaciones que impone la relación de trabajo.',
        '79-j' => 'Abandono del trabajo.',
        '79-k' => 'Acoso laboral o acoso sexual.',
    ];

    /** Literal sugerido según el tipo de la falta que origina la amonestación. */
    const FUNDAMENTO_POR_FALTA = [
        'Inasistencia injustificada' => '79-f',
        'Incumplimiento de reglas'   => '79-i',
    ];

    /** «Artículo 79, literal f» para un código del catálogo. */
    public static function etiquetaArticulo(?string $codigo): string {
        if (!$codigo || !isset(self::FUNDAMENTOS[$codigo])) return '';
        [$art, $lit] = explode('-', $codigo);
        return "Artículo {$art}, literal {$lit}";
    }

    /** Texto completo que se guarda con la amonestación (y sale en el acta). */
    public static function textoFundamento(?string $codigo): ?string {
        if (!$codigo || !isset(self::FUNDAMENTOS[$codigo])) return null;
        return self::etiquetaArticulo($codigo) . ' de la ' . self::LEY . ': «' . self::FUNDAMENTOS[$codigo] . '»';
    }

    /**
     * N° de acta de la amonestación. Se asigna la primera vez que se emite el
     * acta y queda fijo (el correlativo no se recicla, como los demás oficios).
     */
    public static function asegurarNumero(int $id, $user_id = null): string {
        $a = self::find($id);
        if (!$a) throw new Exception('La amonestación no existe.');
        if (!empty($a->numero)) return $a->numero;
        $numero = 'AMON-' . ConfigSistema::generarNumeroOficio('amonestacion');
        $db = new Database();
        $db->query("UPDATE amonestaciones SET numero = :n WHERE id = :id AND numero IS NULL");
        $db->bind(':n', $numero);
        $db->bind(':id', $id);
        $db->execute();
        self::auditStatic('amonestaciones', 'UPDATE', $id, $a, ['numero' => $numero], $user_id);
        return $numero;
    }

    /** Amonestaciones activas que constituyen causa de despido (≥ 1). */
    public static function limiteDespido(): int {
        if (self::$limite === null) {
            $v = 0;
            try { $v = (int)ConfigSistema::get(self::CLAVE_LIMITE); } catch (Exception $e) {}
            self::$limite = $v >= 1 ? $v : self::LIMITE_DESPIDO_DEFAULT;
        }
        return self::$limite;
    }

    public static function porEmpleado($idEmpleado) {
        $db = new Database();
        $db->query("SELECT * FROM amonestaciones WHERE id_empleado = :id AND is_active = TRUE ORDER BY fecha DESC");
        $db->bind(':id', $idEmpleado);
        return $db->resultSet();
    }

    /**
     * Amonestación ACTIVA ya generada a partir de esta falta (null si no hay).
     * Una falta se escala una sola vez: sin este control, tres clics sobre la
     * misma inasistencia dejaban al empleado en causa de despido. Si esa
     * amonestación se anula, la falta vuelve a poder escalarse.
     */
    public static function activaDesdeFalta(int $idFalta) {
        $db = new Database();
        $db->query("SELECT * FROM amonestaciones WHERE id_falta_origen = :f AND is_active = TRUE LIMIT 1");
        $db->bind(':f', $idFalta);
        return $db->single() ?: null;
    }

    public static function find($id) {
        $db = new Database();
        $db->query("SELECT * FROM amonestaciones WHERE id = :id");
        $db->bind(':id', $id);
        return $db->single();
    }

    public static function save(array $data, $user_id = null) {
        $db = new Database();
        $id = !empty($data['id']) ? (int)$data['id'] : null;
        if (empty($data['id_empleado'])) throw new Exception("Empleado obligatorio.");
        if (empty($data['motivo'])) throw new Exception("El motivo de la amonestación es obligatorio.");
        // Fundamento legal (mig. 099): un literal del art. 79 LOTTT o ninguno.
        $art = trim((string)($data['articulo'] ?? ''));
        if ($art !== '' && !isset(self::FUNDAMENTOS[$art])) throw new Exception("El fundamento legal elegido no es válido.");
        if ($id) {
            $previos = self::find($id);
            $db->query("UPDATE amonestaciones SET fecha=:fecha, motivo=:motivo, articulo=:art, fundamento_legal=:fl,
                            updated_at=CURRENT_TIMESTAMP, updated_by=:uid WHERE id=:id");
            $db->bind(':id', $id);
        } else {
            $previos = null;
            $db->query("INSERT INTO amonestaciones (id_empleado, fecha, motivo, id_falta_origen, articulo, fundamento_legal, created_by)
                        VALUES (:emp, :fecha, :motivo, :fo, :art, :fl, :uid) RETURNING id");
            $db->bind(':emp', (int)$data['id_empleado']);
            $db->bind(':fo', !empty($data['id_falta_origen']) ? (int)$data['id_falta_origen'] : null);
        }
        $db->bind(':fecha', !empty($data['fecha']) ? $data['fecha'] : date('Y-m-d'));
        $db->bind(':motivo', trim($data['motivo']));
        $db->bind(':art', $art !== '' ? $art : null);
        $db->bind(':fl', self::textoFundamento($art !== '' ? $art : null));
        $db->bind(':uid', $user_id);
        if ($id) { $ok = $db->execute(); $newId = $id; }
        else { $res = $db->single(); $ok = (bool)$res; $newId = $res->id ?? null; }
        self::auditStatic('amonestaciones', $id ? 'UPDATE' : 'INSERT', $newId, $previos, $data, $user_id);
        return $ok;
    }

    public static function delete($id, $user_id = null, $motivoAnulacion = null) {
        $previos = self::find($id);
        $db = new Database();
        $db->query("UPDATE amonestaciones SET is_active=FALSE, motivo_anulacion=:ma,
                        deleted_at=CURRENT_TIMESTAMP, deleted_by=:uid WHERE id=:id");
        $db->bind(':id', $id);
        $db->bind(':ma', !empty($motivoAnulacion) ? trim($motivoAnulacion) : null);
        $db->bind(':uid', $user_id);
        $ok = $db->execute();
        self::auditStatic('amonestaciones', 'DELETE', $id, $previos, ['motivo_anulacion' => $motivoAnulacion], $user_id);
        return $ok;
    }

    /**
     * Roster: por cada empleado activo, conteo de faltas y amonestaciones activas,
     * tipo de contrato y estado (OK / En riesgo / Causa de despido).
     */
    public static function roster() {
        $db = new Database();
        $db->query("SELECT e.id, p.nombre, p.apellido, p.cedula, e.tipo_contrato,
                           d.nombre AS departamento, c.nombre AS cargo,
                           COALESCE(f.total, 0) AS faltas,
                           COALESCE(a.total, 0) AS amonestaciones,
                           GREATEST(f.ultima, a.ultima) AS ultima_fecha
                    FROM empleados e
                    INNER JOIN personas p ON e.id_persona = p.id
                    LEFT JOIN departamentos d ON e.id_departamento = d.id
                    LEFT JOIN cargos c ON e.id_cargo = c.id
                    LEFT JOIN (SELECT id_empleado, COUNT(*) total, MAX(fecha) ultima FROM faltas WHERE is_active = TRUE GROUP BY id_empleado) f
                           ON f.id_empleado = e.id
                    LEFT JOIN (SELECT id_empleado, COUNT(*) total, MAX(fecha) ultima FROM amonestaciones WHERE is_active = TRUE GROUP BY id_empleado) a
                           ON a.id_empleado = e.id
                    WHERE e.is_active = TRUE AND p.is_active = TRUE
                    ORDER BY amonestaciones DESC, faltas DESC, p.nombre ASC");
        return $db->resultSet();
    }
}
