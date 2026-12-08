<?php
class Taller extends Model {
    /**
     * Rango de edad del participante SIN cédula (niño/a, RN-F16). Configurable en /config
     * (`talleres_edad_libre_min`/`_max`, mig. 093; por defecto 5 y 11). Por encima del máximo
     * debe inscribirse con su cédula. No reintroducir el rango literal en el código ni en la
     * vista: fue el mismo error que el H-17 de Rutas.
     */
    const EDAD_LIBRE_DEFAULT = ['min' => 5, 'max' => 11];
    private static ?array $edadLibre = null;

    public static function edadLibre(): array {
        if (self::$edadLibre === null) {
            $min = $max = null;
            try {
                $a = ConfigSistema::get('talleres_edad_libre_min');
                $b = ConfigSistema::get('talleres_edad_libre_max');
                $min = ($a !== '' && ctype_digit($a)) ? (int)$a : null;
                $max = ($b !== '' && ctype_digit($b)) ? (int)$b : null;
            } catch (Exception $e) {}
            $min = $min ?? self::EDAD_LIBRE_DEFAULT['min'];
            $max = $max ?? self::EDAD_LIBRE_DEFAULT['max'];
            if ($max < $min) { $min = self::EDAD_LIBRE_DEFAULT['min']; $max = self::EDAD_LIBRE_DEFAULT['max']; }
            self::$edadLibre = ['min' => $min, 'max' => $max];
        }
        return self::$edadLibre;
    }

    /** null si la edad sirve para inscribir sin cédula; si no, el motivo. */
    public static function motivoEdadLibreNoValida(int $edad): ?string {
        ['min' => $min, 'max' => $max] = self::edadLibre();
        if ($edad < $min) return "El participante debe tener al menos {$min} años para inscribirse en una actividad formativa.";
        if ($edad > $max) return 'Los participantes de ' . ($max + 1) . ' años o más deben registrarse con su cédula de identidad.';
        return null;
    }


    // ── Fuente única de verdad para enums de este módulo ─────────────────────
    const ESTADOS           = ['Programado', 'En Curso', 'Finalizado', 'Cancelado'];
    const ESTADOS_TERMINALES= ['Finalizado', 'Cancelado'];
    const TIPOS_ACTIVIDAD   = ['Taller', 'Charla', 'Inducción'];
    /** CSS class por estado (para vistas) */
    const ESTADO_BADGES     = [
        'Programado' => 'sig-badge--warning',
        'En Curso'   => 'sig-badge--brand',
        'Finalizado' => 'sig-badge--success',
        'Cancelado'  => 'sig-badge--danger',
    ];
    /** Transiciones válidas de la máquina de estados */
    const TRANSICIONES      = [
        'Programado' => ['Programado', 'En Curso', 'Cancelado'],
        'En Curso'   => ['En Curso', 'Finalizado', 'Cancelado'],
        'Finalizado' => [],
        'Cancelado'  => [],
    ];

    private ?int    $id;
    private string  $nombre;
    private string  $descripcion;
    private ?string $fecha_inicio;
    private ?string $fecha_fin;
    private ?string $hora_inicio;
    private ?string $hora_fin;
    private ?int    $id_ubicacion_formacion;
    private ?int    $id_facilitador;
    private int     $cupo_maximo;
    private string  $estado;
    private string  $tipo_actividad;
    private bool    $es_interna;
    private ?string $tipo_ente;
    private ?string $motivo_cancelacion;

    public function __construct(array $data = []) {
        parent::__construct();
        if (!empty($data)) {
            $this->id                     = $data['id'] ?? null;
            $this->nombre                 = $data['nombre'] ?? '';
            $this->descripcion            = $data['descripcion'] ?? '';
            $this->fecha_inicio           = $data['fecha_inicio'] ?? date('Y-m-d');
            $this->fecha_fin              = $data['fecha_fin'] ?? null;
            $this->hora_inicio            = $data['hora_inicio'] ?? null;
            $this->hora_fin               = $data['hora_fin'] ?? null;
            $this->id_ubicacion_formacion = $data['id_ubicacion_formacion'] ?? null;
            $this->id_facilitador         = $data['id_facilitador'] ?? null;
            $this->cupo_maximo            = $data['cupo_maximo'] ?? 30;
            $this->estado                 = $data['estado'] ?? 'Programado';
            $this->tipo_actividad         = $data['tipo_actividad'] ?? 'Taller';
            $this->es_interna             = !empty($data['es_interna']);
            $this->tipo_ente              = $data['tipo_ente'] ?? null;
            $this->motivo_cancelacion     = $data['motivo_cancelacion'] ?? null;
        }
    }

    public static function all() {
        $db = new Database();
        $db->query("SELECT t.*, uf.nombre AS ubicacion, uf.es_sede_propia,
                           p.nombre AS facilitador_nombre, p.apellido AS facilitador_apellido,
                           (SELECT COUNT(*) FROM participantes_taller pt WHERE pt.id_taller = t.id AND pt.is_active = TRUE) AS total_inscritos,
                           (SELECT COUNT(*) FROM taller_evidencias   te WHERE te.id_taller = t.id AND te.is_active = TRUE) AS total_evidencias
                    FROM talleres t
                    LEFT JOIN ubicaciones_formacion uf ON t.id_ubicacion_formacion = uf.id
                    LEFT JOIN empleados e  ON t.id_facilitador = e.id
                    LEFT JOIN personas p   ON e.id_persona = p.id
                    WHERE t.is_active = TRUE
                    ORDER BY t.fecha_inicio DESC");
        return $db->resultSet();
    }

    /**
     * Busca un posible duplicado: mismo nombre (normalizado) + misma fecha_inicio + mismo facilitador.
     * En edición pasar $excludeId para excluir el propio registro.
     * Retorna el taller existente (con id y nombre) o null si no hay duplicado.
     */
    /**
     * Busca duplicados: mismo nombre (ILIKE, sin distinguir mayúsculas ni tildes en PHP),
     * misma fecha_inicio y mismo facilitador.
     * En edición pasar $excludeId para excluir el propio registro.
     */
    /**
     * Busca duplicados: mismo nombre (ILIKE) + misma fecha_inicio + mismo facilitador
     * + misma sede de formación.
     * Un mismo taller con distinta sede = evento diferente (permitido).
     * En edición pasar $excludeId para no bloquearse a sí mismo.
     */
    public static function findDuplicate(
        string $nombre,
        string $fechaInicio,
        int    $idFacilitador,
        ?int   $idUbicacion = null,
        ?int   $excludeId   = null
    ): ?object {
        $db  = new Database();
        $sql = "SELECT id, nombre, fecha_inicio, estado FROM talleres
                WHERE TRIM(nombre) ILIKE :nombre
                  AND fecha_inicio = :fi
                  AND id_facilitador = :fac
                  AND is_active = TRUE";
        // Si se indica sede, la añadimos al criterio (NULL == sin sede asignada)
        if ($idUbicacion !== null) {
            $sql .= " AND id_ubicacion_formacion = :ubi";
        }
        if ($excludeId) $sql .= " AND id <> :excl";
        $db->query($sql);
        $db->bind(':nombre', trim($nombre));
        $db->bind(':fi',     $fechaInicio);
        $db->bind(':fac',    $idFacilitador);
        if ($idUbicacion !== null) $db->bind(':ubi', $idUbicacion);
        if ($excludeId)            $db->bind(':excl', $excludeId);
        return $db->single() ?: null;
    }

    /**
     * Listado paginado con filtros para el index.
     */
    public static function paginate(int $pagina, int $porPagina, array $f = []): array {
        $db     = new Database();
        $binds  = [];
        $where  = "t.is_active = TRUE";

        if (!empty($f['estado']))      { $where .= " AND t.estado = :estado";            $binds[':estado'] = $f['estado']; }
        if (!empty($f['tipo']))        { $where .= " AND t.tipo_actividad = :tipo";       $binds[':tipo']   = $f['tipo']; }
        if (!empty($f['es_interna']) && $f['es_interna'] !== '') {
                                         $where .= " AND t.es_interna = :esi";
                                         $binds[':esi'] = ($f['es_interna'] === '1'); }
        if (!empty($f['fecha_inicio'])) { $where .= " AND t.fecha_inicio >= :fi";        $binds[':fi']     = $f['fecha_inicio']; }
        if (!empty($f['fecha_fin']))    { $where .= " AND t.fecha_inicio <= :ff";        $binds[':ff']     = $f['fecha_fin']; }
        // Filtro rápido por período relativo a hoy (U3)
        switch ($f['periodo'] ?? '') {
            case 'proximos': $where .= " AND t.fecha_inicio >= CURRENT_DATE"; break;
            case 'hoy':      $where .= " AND t.fecha_inicio = CURRENT_DATE"; break;
            case 'semana':   $where .= " AND t.fecha_inicio BETWEEN CURRENT_DATE AND (CURRENT_DATE + INTERVAL '7 days')"; break;
            case 'mes':      $where .= " AND date_trunc('month', t.fecha_inicio) = date_trunc('month', CURRENT_DATE)"; break;
            case 'pasados':  $where .= " AND t.fecha_inicio < CURRENT_DATE"; break;
        }
        if (!empty($f['buscar'])) {
            $where .= " AND (t.nombre ILIKE :q OR (p.nombre||' '||p.apellido) ILIKE :q)";
            $binds[':q'] = '%' . $f['buscar'] . '%';
        }

        $offset = ($pagina - 1) * $porPagina;
        $base   = "FROM talleres t
                   LEFT JOIN ubicaciones_formacion uf ON t.id_ubicacion_formacion = uf.id
                   LEFT JOIN empleados e  ON t.id_facilitador = e.id
                   LEFT JOIN personas p   ON e.id_persona = p.id
                   WHERE {$where}";

        $db->query("SELECT COUNT(*) AS total {$base}");
        foreach ($binds as $k => $v) $db->bind($k, $v);
        $total = (int)($db->single()->total ?? 0);

        $db->query("SELECT t.*, uf.nombre AS ubicacion, uf.es_sede_propia,
                           p.nombre AS facilitador_nombre, p.apellido AS facilitador_apellido,
                           (SELECT COUNT(*) FROM participantes_taller pt WHERE pt.id_taller = t.id AND pt.is_active=TRUE) AS total_inscritos,
                           (SELECT COUNT(*) FROM taller_evidencias   te WHERE te.id_taller = t.id AND te.is_active=TRUE) AS total_evidencias
                    {$base}
                    ORDER BY
                        CASE t.estado WHEN 'En Curso' THEN 0 WHEN 'Programado' THEN 1 ELSE 2 END,
                        t.fecha_inicio DESC
                    LIMIT :lim OFFSET :off");
        foreach ($binds as $k => $v) $db->bind($k, $v);
        $db->bind(':lim', $porPagina);
        $db->bind(':off', $offset);

        return ['items' => $db->resultSet(), 'total' => $total];
    }

    public static function find($id) {
        $db = new Database();
        $db->query("SELECT t.*, uf.nombre AS ubicacion, uf.es_sede_propia,
                           p.nombre AS facilitador_nombre, p.apellido AS facilitador_apellido
                    FROM talleres t
                    LEFT JOIN ubicaciones_formacion uf ON t.id_ubicacion_formacion = uf.id
                    LEFT JOIN empleados e  ON t.id_facilitador = e.id
                    LEFT JOIN personas p   ON e.id_persona = p.id
                    WHERE t.id = :id");
        $db->bind(':id', $id);
        return $db->single();
    }

    public function save($user_id = null) {
        $previos = null;
        if ($this->id) {
            $previos = self::find($this->id);
            $this->db->query("UPDATE talleres
                              SET nombre=:nombre, descripcion=:descripcion,
                                  fecha_inicio=:fecha_inicio, fecha_fin=:fecha_fin,
                                  hora_inicio=:hora_inicio, hora_fin=:hora_fin,
                                  id_ubicacion_formacion=:id_ubicacion_formacion,
                                  id_facilitador=:id_facilitador, cupo_maximo=:cupo_maximo,
                                  estado=:estado, tipo_actividad=:tipo_actividad,
                                  es_interna=:es_interna, tipo_ente=:tipo_ente,
                                  motivo_cancelacion=:motivo_cancelacion,
                                  updated_at=CURRENT_TIMESTAMP, updated_by=:user_id
                              WHERE id=:id");
            $this->db->bind(':id', $this->id);
        } else {
            $this->db->query("INSERT INTO talleres
                              (nombre, descripcion, fecha_inicio, fecha_fin,
                               hora_inicio, hora_fin, id_ubicacion_formacion,
                               id_facilitador, cupo_maximo, estado, tipo_actividad,
                               es_interna, tipo_ente, motivo_cancelacion, created_by)
                              VALUES
                              (:nombre, :descripcion, :fecha_inicio, :fecha_fin,
                               :hora_inicio, :hora_fin, :id_ubicacion_formacion,
                               :id_facilitador, :cupo_maximo, :estado, :tipo_actividad,
                               :es_interna, :tipo_ente, :motivo_cancelacion, :user_id)");
        }
        $this->db->bind(':nombre',                 $this->nombre);
        $this->db->bind(':descripcion',            $this->descripcion);
        $this->db->bind(':fecha_inicio',           $this->fecha_inicio);
        $this->db->bind(':fecha_fin',              $this->fecha_fin);
        $this->db->bind(':hora_inicio',            $this->hora_inicio);
        $this->db->bind(':hora_fin',               $this->hora_fin);
        $this->db->bind(':id_ubicacion_formacion', $this->id_ubicacion_formacion);
        $this->db->bind(':id_facilitador',         $this->id_facilitador);
        $this->db->bind(':cupo_maximo',            $this->cupo_maximo);
        $this->db->bind(':estado',                 $this->estado);
        $this->db->bind(':tipo_actividad',         $this->tipo_actividad);
        $this->db->bind(':es_interna',             $this->es_interna);
        $this->db->bind(':tipo_ente',              $this->tipo_ente);
        $this->db->bind(':motivo_cancelacion',     $this->motivo_cancelacion);
        $this->db->bind(':user_id',                $user_id);
        $result = $this->db->execute();
        $this->audit('talleres', $this->id ? 'UPDATE' : 'INSERT', $this->id ?? null, $previos, ['nombre' => $this->nombre, 'estado' => $this->estado, 'tipo_actividad' => $this->tipo_actividad, 'fecha_inicio' => $this->fecha_inicio, 'fecha_fin' => $this->fecha_fin, 'cupo_maximo' => $this->cupo_maximo], $user_id);
        return $result;
    }

    public static function delete($id, $user_id = null) {
        $previos = self::find($id);
        $db = new Database();
        $db->query("UPDATE talleres SET is_active=FALSE, deleted_at=CURRENT_TIMESTAMP, deleted_by=:user_id WHERE id=:id");
        $db->bind(':id', $id);
        $db->bind(':user_id', $user_id);
        $result = $db->execute();
        self::auditStatic('talleres', 'DELETE', $id, $previos, null, $user_id);
        return $result;
    }

    // ── Participantes ────────────────────────────────────────────────────────

    // LEFT JOIN para soportar participantes sin id_persona (niños/as — RN-F16)
    public static function getParticipantes($id_taller) {
        $db = new Database();
        $db->query("SELECT pt.*,
                           p.cedula, p.nombre, p.apellido, p.telefono,
                           p.correo, p.genero, p.fecha_nacimiento,
                           p.parroquia_id, p.direccion,
                           par.nombre  AS parroquia_nombre,
                           m.nombre    AS municipio_nombre,
                           par2.nombre AS parroquia_libre_nombre,
                           m2.nombre   AS municipio_libre_nombre
                    FROM participantes_taller pt
                    LEFT JOIN personas  p    ON pt.id_persona        = p.id
                    LEFT JOIN parroquia par  ON p.parroquia_id       = par.id
                    LEFT JOIN municipio m    ON par.id_municipio     = m.id
                    LEFT JOIN parroquia par2 ON pt.parroquia_id_libre = par2.id
                    LEFT JOIN municipio m2   ON par2.id_municipio    = m2.id
                    WHERE pt.id_taller = :id_taller AND pt.is_active = TRUE
                    ORDER BY COALESCE(p.apellido, pt.apellido_libre) ASC, pt.id ASC");
        $db->bind(':id_taller', $id_taller);
        return $db->resultSet();
    }

    public static function estaInscrito(int $idTaller, int $idPersona): bool {
        $db = new Database();
        $db->query("SELECT 1 FROM participantes_taller WHERE id_taller = :t AND id_persona = :p AND is_active = TRUE");
        $db->bind(':t', $idTaller);
        $db->bind(':p', $idPersona);
        return (bool)$db->single();
    }

    /**
     * ¿Ya hay un participante SIN cédula (libre) equivalente en esta actividad?
     * Criterio: mismo nombre + apellido + fecha de nacimiento (normalizados), o
     * misma cédula_libre (ID escolar) cuando se proporciona. Sirve para evitar
     * registrar dos veces al mismo niño/a en el mismo taller.
     */
    public static function estaInscritoLibre(int $idTaller, string $nombre, ?string $apellido, ?string $fnac, ?string $cedulaLibre = null): bool {
        $db = new Database();
        $tieneCed = $cedulaLibre !== null && trim($cedulaLibre) !== '';
        $sql = "SELECT 1 FROM participantes_taller
                WHERE id_taller = :t AND is_active = TRUE AND id_persona IS NULL
                  AND (
                        ( lower(trim(nombre_libre)) = lower(trim(:nom))
                          AND lower(trim(COALESCE(apellido_libre,''))) = lower(trim(:ape))
                          AND COALESCE(fecha_nac_libre::text,'') = COALESCE(:fnac,'') )";
        if ($tieneCed) {
            $sql .= " OR ( cedula_libre IS NOT NULL AND lower(trim(cedula_libre)) = lower(trim(:ced)) )";
        }
        $sql .= " ) LIMIT 1";
        $db->query($sql);
        $db->bind(':t', $idTaller);
        $db->bind(':nom', $nombre);
        $db->bind(':ape', $apellido ?? '');
        $db->bind(':fnac', $fnac ?: null);
        if ($tieneCed) $db->bind(':ced', $cedulaLibre);
        return (bool)$db->single();
    }

    public static function marcarAsistencia(int $id, bool $asistio, $userId): void {
        $db = new Database();
        $db->query("UPDATE participantes_taller SET asistio = :a, updated_at = NOW(), updated_by = :u WHERE id = :id AND is_active = TRUE");
        $db->bind(':a', $asistio);
        $db->bind(':u', $userId);
        $db->bind(':id', $id);
        $db->execute();
    }

    public static function marcarAsistenciaMasiva(int $idTaller, $userId): void {
        $db = new Database();
        $db->query("UPDATE participantes_taller SET asistio = TRUE, updated_at = NOW(), updated_by = :u WHERE id_taller = :t AND is_active = TRUE AND asistio = FALSE");
        $db->bind(':u', $userId);
        $db->bind(':t', $idTaller);
        $db->execute();
    }

    public static function getHistorialPersona(int $idPersona): array {
        $db = new Database();
        $db->query("SELECT t.nombre, t.tipo_actividad, t.fecha_inicio, t.estado, pt.asistio,
                           uf.nombre AS ubicacion
                    FROM participantes_taller pt
                    JOIN talleres t ON pt.id_taller = t.id
                    LEFT JOIN ubicaciones_formacion uf ON t.id_ubicacion_formacion = uf.id
                    WHERE pt.id_persona = :id AND pt.is_active = TRUE AND t.is_active = TRUE
                    ORDER BY t.fecha_inicio DESC
                    LIMIT 30");
        $db->bind(':id', $idPersona);
        return $db->resultSet() ?: [];
    }

    public static function desinscribir(int $id, $userId): bool {
        $db = new Database();
        $db->query("UPDATE participantes_taller SET is_active = FALSE, deleted_at = NOW(), deleted_by = :u WHERE id = :id");
        $db->bind(':u', $userId);
        $db->bind(':id', $id);
        return $db->execute();
    }

    public static function countParticipantes($id_taller): int {
        $db = new Database();
        $db->query("SELECT COUNT(*) AS total FROM participantes_taller WHERE id_taller = :id AND is_active = TRUE");
        $db->bind(':id', $id_taller);
        $row = $db->single();
        return (int)($row->total ?? 0);
    }

    // Inscribir persona con cédula registrada en el sistema
    public static function inscribir($id_taller, $id_persona, $user_id = null) {
        $db = new Database();
        $db->query("INSERT INTO participantes_taller (id_taller, id_persona, created_by)
                    VALUES (:id_taller, :id_persona, :user_id)");
        $db->bind(':id_taller',  $id_taller);
        $db->bind(':id_persona', $id_persona);
        $db->bind(':user_id',    $user_id);
        $result = $db->execute();
        self::auditStatic('participantes_taller', 'INSERT', null, null, ['id_taller' => $id_taller, 'id_persona' => $id_persona], $user_id);
        return $result;
    }

    // Inscribir participante sin cédula — niño/a (RN-F16)
    public static function inscribirLibre($id_taller, array $datos, $user_id = null) {
        $db = new Database();
        $db->query("INSERT INTO participantes_taller
                    (id_taller, nombre_libre, apellido_libre, cedula_libre,
                     nombre_docente, cedula_docente,
                     fecha_nac_libre, genero_libre, parroquia_id_libre, direccion_libre,
                     created_by)
                    VALUES (:id_taller, :nombre, :apellido, :cedula,
                            :nom_doc, :ced_doc,
                            :fecha_nac, :genero, :parroquia, :direccion,
                            :user_id)");
        $db->bind(':id_taller',  $id_taller);
        $db->bind(':nombre',     $datos['nombre_libre']);
        $db->bind(':apellido',   $datos['apellido_libre'] ?? null);
        $db->bind(':cedula',     $datos['cedula_libre'] ?? null);
        $db->bind(':nom_doc',    $datos['nombre_docente'] ?? null);
        $db->bind(':ced_doc',    $datos['cedula_docente'] ?? null);
        $db->bind(':fecha_nac',  $datos['fecha_nac_libre'] ?? null);
        $db->bind(':genero',     $datos['genero_libre'] ?? null);
        $db->bind(':parroquia',  $datos['parroquia_id_libre'] ?? null);
        $db->bind(':direccion',  $datos['direccion_libre'] ?? null);
        $db->bind(':user_id',    $user_id);
        $result = $db->execute();
        self::auditStatic('participantes_taller', 'INSERT', null, null, ['id_taller' => $id_taller, 'nombre_libre' => $datos['nombre_libre'], 'cedula_libre' => $datos['cedula_libre'] ?? null], $user_id);
        return $result;
    }

    // Verificar si una persona ha recibido formación previa (para prerequisito de rutas)
    public static function personaRecibioFormacion(int $id_persona): bool {
        $db = new Database();
        $db->query("SELECT 1 FROM participantes_taller pt
                    JOIN talleres t ON pt.id_taller = t.id
                    WHERE pt.id_persona = :id AND pt.asistio = TRUE AND t.is_active = TRUE
                    LIMIT 1");
        $db->bind(':id', $id_persona);
        return (bool)$db->single();
    }

    public static function buscarPersonaPorCedula(string $cedula) {
        // Las cédulas se almacenan solo con dígitos (migración 037): normalizar la
        // entrada (quita V-/E-/puntos/espacios) para que la búsqueda no falle por formato.
        $cedula = preg_replace('/\D/', '', $cedula);
        if ($cedula === '') return null;
        $db = new Database();
        $db->query("SELECT id, cedula, nombre, apellido, telefono, correo, genero, fecha_nacimiento,
                           parroquia_id, direccion
                    FROM personas WHERE cedula = :cedula AND is_active = TRUE");
        $db->bind(':cedula', $cedula);
        return $db->single();
    }

    public static function crearPersona(array $data, $userId): int {
        $db = new Database();
        $db->query("INSERT INTO personas (cedula, nombre, apellido, telefono, correo, genero, fecha_nacimiento, parroquia_id, direccion, created_by)
                    VALUES (:cedula, :nombre, :apellido, :telefono, :correo, :genero, :fecha_nacimiento, :parroquia_id, :direccion, :uid)
                    RETURNING id");
        $db->bind(':cedula',           $data['cedula']);
        $db->bind(':nombre',           $data['nombre']);
        $db->bind(':apellido',         $data['apellido']);
        $db->bind(':telefono',         $data['telefono'] ?? null);
        $db->bind(':correo',           $data['correo'] ?? null);
        $db->bind(':genero',           $data['genero'] ?? null);
        $db->bind(':fecha_nacimiento', $data['fecha_nacimiento'] ?? null);
        $db->bind(':parroquia_id',     $data['parroquia_id'] ?? null);
        $db->bind(':direccion',        $data['direccion'] ?? null);
        $db->bind(':uid',              $userId);
        $row = $db->single();
        if (!$row) throw new Exception('Error al registrar los datos de la persona.');
        self::auditStatic('personas', 'INSERT', (int)$row->id, null, [
            'cedula'   => $data['cedula'],
            'nombre'   => $data['nombre'],
            'apellido' => $data['apellido'],
        ], $userId);
        return (int)$row->id;
    }

    /**
     * Columnas de `personas` que los flujos de inscripción (talleres y rutas)
     * pueden completar o corregir. Los nombres de columna van interpolados en
     * el SQL, así que **solo** se aceptan estos: cualquier otra clave se
     * rechaza en vez de llegar a la consulta (defensa en profundidad — hoy los
     * llamadores pasan claves fijas, pero el método no debe depender de eso).
     * La cédula NO está: identifica a la persona y no se cambia por esta vía.
     */
    const COLUMNAS_PERSONA_EDITABLES = [
        'nombre', 'apellido', 'telefono', 'correo', 'genero',
        'fecha_nacimiento', 'parroquia_id', 'direccion',
    ];

    public static function actualizarPersona(int $id, array $campos, $userId): void {
        if (empty($campos)) return;
        $ajenas = array_diff(array_keys($campos), self::COLUMNAS_PERSONA_EDITABLES);
        if ($ajenas) {
            throw new InvalidArgumentException('Campos de persona no permitidos: ' . implode(', ', $ajenas));
        }
        $db = new Database();
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($campos)));
        $db->query("UPDATE personas SET $sets, updated_at = NOW(), updated_by = :uid WHERE id = :id");
        foreach ($campos as $k => $v) {
            $db->bind(":$k", $v);
        }
        $db->bind(':uid', $userId);
        $db->bind(':id',  $id);
        $db->execute();
    }

    // Devuelve un participante puntual (para edición)
    public static function getParticipante(int $id_pt) {
        $db = new Database();
        $db->query("SELECT pt.*, p.cedula, p.nombre, p.apellido, p.telefono, p.correo,
                           p.genero, p.fecha_nacimiento, p.parroquia_id, p.direccion
                    FROM participantes_taller pt
                    LEFT JOIN personas p ON pt.id_persona = p.id
                    WHERE pt.id = :id AND pt.is_active = TRUE");
        $db->bind(':id', $id_pt);
        return $db->single();
    }

    // Actualiza los campos libres de un participante sin cédula (RN-F16)
    public static function actualizarParticipanteLibre(int $id_pt, array $datos, $userId): void {
        $db = new Database();
        $db->query("UPDATE participantes_taller
                    SET nombre_libre=:nom, apellido_libre=:ape, cedula_libre=:ced,
                        nombre_docente=:ndoc, cedula_docente=:cdoc,
                        fecha_nac_libre=:fnac, genero_libre=:gen,
                        parroquia_id_libre=:parr, direccion_libre=:dir,
                        updated_at=NOW(), updated_by=:uid
                    WHERE id=:id AND id_persona IS NULL AND is_active=TRUE");
        $db->bind(':nom',  $datos['nombre_libre']);
        $db->bind(':ape',  $datos['apellido_libre'] ?? null);
        $db->bind(':ced',  $datos['cedula_libre']   ?? null);
        $db->bind(':ndoc', $datos['nombre_docente'] ?? null);
        $db->bind(':cdoc', $datos['cedula_docente'] ?? null);
        $db->bind(':fnac', $datos['fecha_nac_libre'] ?? null);
        $db->bind(':gen',  $datos['genero_libre']    ?? null);
        $db->bind(':parr', $datos['parroquia_id_libre'] ?? null);
        $db->bind(':dir',  $datos['direccion_libre'] ?? null);
        $db->bind(':uid',  $userId);
        $db->bind(':id',   $id_pt);
        $db->execute();
        self::auditStatic('participantes_taller', 'UPDATE', $id_pt, null, ['nombre_libre' => $datos['nombre_libre']], $userId);
    }

    // ── Informe demográfico ──────────────────────────────────────────────────

    // Genera o actualiza el informe demográfico automáticamente desde participantes activos.
    // Preserva lugar_exacto, instituciones_presentes y resumen si ya fueron editados manualmente.
    public static function autoGenerarInforme(int $id_taller): void {
        $db = new Database();

        // Calcular demografía real desde participantes activos
        $db->query("SELECT
                        COUNT(CASE WHEN pt.id_persona IS NOT NULL AND p.genero = 'F' THEN 1 END) AS mujeres,
                        COUNT(CASE WHEN pt.id_persona IS NOT NULL AND p.genero = 'M' THEN 1 END) AS hombres,
                        COUNT(CASE WHEN pt.id_persona IS NULL AND pt.genero_libre = 'F'  THEN 1 END) AS ninas,
                        COUNT(CASE WHEN pt.id_persona IS NULL AND pt.genero_libre = 'M'  THEN 1 END) AS ninos
                    FROM participantes_taller pt
                    LEFT JOIN personas p ON pt.id_persona = p.id
                    WHERE pt.id_taller = :id AND pt.is_active = TRUE");
        $db->bind(':id', $id_taller);
        $dem = $db->single();

        $mujeres = (int)($dem->mujeres ?? 0);
        $hombres = (int)($dem->hombres ?? 0);
        $ninas   = (int)($dem->ninas   ?? 0);
        $ninos   = (int)($dem->ninos   ?? 0);
        $total   = $mujeres + $hombres + $ninas + $ninos;

        // Obtener sede del taller para el campo lugar_exacto
        $db->query("SELECT uf.nombre AS sede FROM talleres t
                    LEFT JOIN ubicaciones_formacion uf ON t.id_ubicacion_formacion = uf.id
                    WHERE t.id = :id");
        $db->bind(':id', $id_taller);
        $tallerRow = $db->single();

        $existing = self::getInforme($id_taller);

        $dataInforme = [
            'id_taller'               => $id_taller,
            'unidad_estadal'          => $existing->unidad_estadal          ?? 'Sucre',
            'lugar_exacto'            => !empty($existing->lugar_exacto)          ? $existing->lugar_exacto          : ($tallerRow->sede ?? ''),
            'instituciones_presentes' => $existing->instituciones_presentes ?? '',
            'mujeres'                 => $mujeres,
            'hombres'                 => $hombres,
            'ninas'                   => $ninas,
            'ninos'                   => $ninos,
            'resumen_actividad'       => !empty($existing->resumen_actividad)
                ? $existing->resumen_actividad
                : 'Actividad finalizada con ' . $total . ' participante(s) registrado(s). Complete el resumen desde Informe Oficial si es necesario.',
        ];

        self::saveInforme($dataInforme);
    }

    public static function getInforme($id_taller) {
        $db = new Database();
        $db->query("SELECT * FROM taller_informes WHERE id_taller = :id_taller");
        $db->bind(':id_taller', $id_taller);
        return $db->single();
    }

    public static function saveInforme($data) {
        $db     = new Database();
        $inf    = self::getInforme($data['id_taller']);
        $userId = $_SESSION['user_id'] ?? null;
        $op     = $inf ? 'UPDATE' : 'INSERT';
        if ($inf) {
            $db->query("UPDATE taller_informes
                        SET unidad_estadal=:unidad, lugar_exacto=:lugar,
                            instituciones_presentes=:inst, mujeres=:m, hombres=:h,
                            ninas=:ni, ninos=:no, total_atendidas=:tot,
                            resumen_actividad=:res, updated_at=CURRENT_TIMESTAMP
                        WHERE id_taller = :id_taller");
        } else {
            $db->query("INSERT INTO taller_informes
                        (id_taller, unidad_estadal, lugar_exacto, instituciones_presentes,
                         mujeres, hombres, ninas, ninos, total_atendidas, resumen_actividad, created_by)
                        VALUES (:id_taller, :unidad, :lugar, :inst, :m, :h, :ni, :no, :tot, :res, :user_id)");
            $db->bind(':user_id', $userId);
        }
        $db->bind(':id_taller', $data['id_taller']);
        $db->bind(':unidad',    $data['unidad_estadal']);
        $db->bind(':lugar',     $data['lugar_exacto']);
        $db->bind(':inst',      $data['instituciones_presentes']);
        $db->bind(':m',         $data['mujeres']);
        $db->bind(':h',         $data['hombres']);
        $db->bind(':ni',        $data['ninas']);
        $db->bind(':no',        $data['ninos']);
        $db->bind(':tot',       (int)$data['mujeres'] + (int)$data['hombres'] + (int)$data['ninas'] + (int)$data['ninos']);
        $db->bind(':res',       $data['resumen_actividad']);
        $result = $db->execute();
        $total  = (int)$data['mujeres'] + (int)$data['hombres'] + (int)$data['ninas'] + (int)$data['ninos'];
        self::auditStatic('taller_informes', $op, (int)$data['id_taller'], $inf ?: null, ['id_taller' => $data['id_taller'], 'mujeres' => $data['mujeres'], 'hombres' => $data['hombres'], 'ninas' => $data['ninas'], 'ninos' => $data['ninos'], 'total_atendidas' => $total], $userId);
        return $result;
    }

    // ── Evidencias ───────────────────────────────────────────────────────────

    public static function countEvidencias(int $id_taller): int {
        $db = new Database();
        $db->query("SELECT COUNT(*) AS total FROM taller_evidencias WHERE id_taller = :id AND is_active = TRUE");
        $db->bind(':id', $id_taller);
        $row = $db->single();
        return (int)($row->total ?? 0);
    }

    public static function getEvidencias(int $id_taller): array {
        $db = new Database();
        $db->query("SELECT * FROM taller_evidencias WHERE id_taller = :id AND is_active = TRUE ORDER BY uploaded_at ASC");
        $db->bind(':id', $id_taller);
        return $db->resultSet() ?: [];
    }

    public static function saveEvidencias(int $id_taller, array $archivos, $userId): void {
        $db = new Database();
        foreach ($archivos as $arch) {
            $db->query("INSERT INTO taller_evidencias (id_taller, archivo, nombre_original, tipo_archivo, uploaded_by)
                        VALUES (:id_taller, :archivo, :nombre_original, :tipo_archivo, :uid)");
            $db->bind(':id_taller',       $id_taller);
            $db->bind(':archivo',         $arch['archivo']);
            $db->bind(':nombre_original', $arch['nombre_original']);
            $db->bind(':tipo_archivo',    $arch['tipo_archivo']);
            $db->bind(':uid',             $userId);
            $db->execute();
        }
        self::auditStatic('taller_evidencias', 'INSERT', $id_taller, null, ['id_taller' => $id_taller, 'total_subidas' => count($archivos)], $userId);
    }

    // Auto-transición Programado → En Curso cuando llega la fecha/hora de inicio
    // Se ejecuta al cargar el índice; solo afecta actividades con al menos 1 participante (RN-F12)
    public static function autoTransicionarProgramados(): void {
        $db = new Database();
        $db->query("UPDATE talleres
                    SET estado = 'En Curso', updated_at = CURRENT_TIMESTAMP
                    WHERE estado = 'Programado'
                      AND is_active = TRUE
                      AND (
                          fecha_inicio < CURRENT_DATE
                          OR (
                              fecha_inicio = CURRENT_DATE
                              AND (hora_inicio IS NULL OR hora_inicio::time <= CURRENT_TIME::time)
                          )
                      )
                      AND (SELECT COUNT(*) FROM participantes_taller pt
                           WHERE pt.id_taller = talleres.id AND pt.is_active = TRUE) > 0");
        $db->execute();
    }

    // Talleres "vencidos" para alertas (U4): Programado cuya fecha de inicio ya pasó
    // (no se ejecutó / sin participantes para auto-transicionar) o En Curso cuya
    // fecha de fin ya pasó sin finalizarse. Cancelado/Finalizado nunca cuentan.
    public static function contarVencidos(): int {
        $db = new Database();
        $db->query("SELECT COUNT(*) AS total FROM talleres
                    WHERE is_active = TRUE
                      AND (
                          (estado = 'Programado' AND fecha_inicio < CURRENT_DATE)
                          -- Sin fecha de fin = actividad de un solo día.
                          OR (estado = 'En Curso' AND COALESCE(fecha_fin, fecha_inicio) < CURRENT_DATE)
                      )");
        return (int)($db->single()->total ?? 0);
    }

    // Actualiza solo el estado y el motivo (para el cambio rápido de estado desde la tarjeta)
    public static function cambiarEstado(int $id, string $estado, ?string $motivoCancelacion, $userId): bool {
        $db = new Database();
        $db->query("UPDATE talleres
                    SET estado=:estado, motivo_cancelacion=:motivo,
                        updated_at=CURRENT_TIMESTAMP, updated_by=:uid
                    WHERE id=:id");
        $db->bind(':estado', $estado);
        $db->bind(':motivo', $motivoCancelacion);
        $db->bind(':uid',    $userId);
        $db->bind(':id',     $id);
        return $db->execute();
    }

    // ── Oficio de formación (D-NEW01, mig. 088) ─────────────────────────────
    // Numerado con su propio correlativo `FORM-NNN/AAAA`. No hay formato del
    // cliente: se usa el membrete, firma y pie del oficio de rutas, y el cuerpo
    // es editable antes de emitir. Se guarda el texto tal como salió.

    const PREFIJO_OFICIO = 'FORM-';

    /**
     * Texto propuesto del oficio, armado con los datos de la actividad. FUNCIÓN
     * PURA (recibe el taller ya cargado). Párrafos separados por línea en blanco.
     */
    public static function cuerpoOficioPropuesto($t): string {
        $meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto',
                  'septiembre','octubre','noviembre','diciembre'];
        $dias  = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
        $fecha = '';
        if (!empty($t->fecha_inicio) && ($ts = strtotime($t->fecha_inicio))) {
            $fecha = $dias[(int)date('w', $ts)] . ' ' . date('j', $ts) . ' de ' . $meses[(int)date('n', $ts) - 1]
                   . ' de ' . date('Y', $ts);
        }
        $hora  = !empty($t->hora_inicio) ? ' a las ' . substr($t->hora_inicio, 0, 5) : '';
        $tipo  = mb_strtolower($t->tipo_actividad ?? 'actividad', 'UTF-8');
        $art   = in_array($t->tipo_actividad ?? '', ['Charla', 'Inducción'], true) ? 'la' : 'el';
        $lugar = !empty($t->ubicacion) ? ', en ' . $t->ubicacion : '';
        $publicos = [
            'Escuela'              => 'estudiantes de educación primaria',
            'Liceo'                => 'estudiantes de educación media',
            'Comunidad'            => 'la comunidad',
            'Prestador de Servicio'=> 'prestadores de servicios turísticos',
        ];
        $publico = !empty($t->tipo_ente) && empty($t->es_interna) && isset($publicos[$t->tipo_ente])
            ? ', dirigida a ' . $publicos[$t->tipo_ente] : '';

        return "Reciba un cordial saludo de parte de quienes conformamos el equipo de Formación del "
             . "Instituto Municipal Autónomo de Turismo (IMATUR Sucre).\n\n"
             . "Por medio del presente, se le informa que en el marco del plan de formación turística "
             . "del municipio Sucre, se estará realizando {$art} {$tipo} «" . trim($t->nombre ?? '') . "»"
             . ($fecha !== '' ? " el día {$fecha}{$hora}" : '') . "{$lugar}{$publico}; en tal sentido, "
             . "solicitamos su valiosa colaboración para el buen desarrollo de la actividad.\n\n"
             . "Sin más que hacer referencia y agradeciendo de antemano la atención que sirva brindarle "
             . "a la presente, se despide.";
    }

    /** Emite el oficio: asigna el número FORM-NNN/AAAA y guarda el texto. Devuelve el id. */
    public static function emitirOficio(int $idTaller, array $d, $userId): int {
        $t = self::find($idTaller);
        if (!$t) throw new Exception('La actividad no existe.');
        $dest   = trim((string)($d['destinatario_nombre'] ?? ''));
        $cuerpo = trim(str_replace("\r\n", "\n", (string)($d['cuerpo'] ?? '')));
        if ($dest === '')   throw new Exception('El nombre del destinatario es obligatorio.');
        if ($cuerpo === '') throw new Exception('El texto del oficio no puede quedar vacío.');

        $numero = self::PREFIJO_OFICIO . ConfigSistema::generarNumeroOficio('formacion');
        $db = new Database();
        $db->query("INSERT INTO oficios_emitidos
                        (numero, fecha, destinatario_nombre, destinatario_cargo, asunto, id_taller, cuerpo, created_by)
                    VALUES (:n, CURRENT_DATE, :dn, :dc, :as, :t, :c, :u) RETURNING id");
        $db->bind(':n',  $numero);
        $db->bind(':dn', $dest);
        $db->bind(':dc', trim((string)($d['destinatario_cargo'] ?? '')) ?: null);
        $db->bind(':as', mb_substr(trim((string)($d['asunto'] ?? '')) ?: (($t->tipo_actividad ?? 'Actividad') . ': ' . $t->nombre), 0, 500));
        $db->bind(':t',  $idTaller);
        $db->bind(':c',  $cuerpo);
        $db->bind(':u',  $userId);
        $id = (int)$db->single()->id;
        self::auditStatic('oficios_emitidos', 'INSERT', $id, null,
            ['numero' => $numero, 'id_taller' => $idTaller, 'destinatario_nombre' => $dest], $userId);
        return $id;
    }

    /** Oficios emitidos de una actividad (más reciente primero). */
    public static function oficios(int $idTaller): array {
        $db = new Database();
        $db->query("SELECT * FROM oficios_emitidos WHERE id_taller = :t AND is_active = TRUE
                     ORDER BY created_at DESC, id DESC");
        $db->bind(':t', $idTaller);
        return $db->resultSet();
    }

    public static function findOficio(int $idOficio) {
        $db = new Database();
        $db->query("SELECT * FROM oficios_emitidos WHERE id = :id AND id_taller IS NOT NULL AND is_active = TRUE");
        $db->bind(':id', $idOficio);
        return $db->single();
    }
}
