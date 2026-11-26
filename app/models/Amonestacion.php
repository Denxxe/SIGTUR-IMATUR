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
        if ($id) {
            $previos = self::find($id);
            $db->query("UPDATE amonestaciones SET fecha=:fecha, motivo=:motivo, updated_at=CURRENT_TIMESTAMP, updated_by=:uid WHERE id=:id");
            $db->bind(':id', $id);
        } else {
            $previos = null;
            $db->query("INSERT INTO amonestaciones (id_empleado, fecha, motivo, id_falta_origen, created_by) VALUES (:emp, :fecha, :motivo, :fo, :uid) RETURNING id");
            $db->bind(':emp', (int)$data['id_empleado']);
            $db->bind(':fo', !empty($data['id_falta_origen']) ? (int)$data['id_falta_origen'] : null);
        }
        $db->bind(':fecha', !empty($data['fecha']) ? $data['fecha'] : date('Y-m-d'));
        $db->bind(':motivo', trim($data['motivo']));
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
