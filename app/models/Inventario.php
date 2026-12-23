<?php
/**
 * Clase Inventario: bienes institucionales.
 *
 * Fase 1 del replanteamiento (mig. 062) — ver docs/REGLAS_NEGOCIO_Inventario.md.
 * Dos conceptos que ANTES estaban mezclados y ahora son ejes separados:
 *
 *   · ESTATUS   → situación administrativa (en espera de codificación,
 *                 activo, en mantenimiento, dado de baja…). Decide si el
 *                 bien sigue formando parte del inventario activo.
 *   · CONDICION → estado físico (nuevo, bueno, regular, dañado).
 *
 * Y dos ejes de clasificación, también independientes:
 *
 *   · CÓDIGO OFICIAL (grupo-subgrupo-sección + N° de orden). Hasta ahora lo
 *     asignaba la Alcaldía y IMATUR lo transcribía del BM-1; con el
 *     procedimiento del 2026-09-02 lo asigna IMATUR (`CodificacionBienes`,
 *     mig. 087, apagado hasta B-73/B-75). No sirve para clasificar: sillas,
 *     mesas y aires comparten `2-01-108`.
 *   · CATEGORÍA interna, para los reportes de la Presidencia.
 */
class Inventario extends Model {

    // ── Estatus administrativo (mig. 062) ────────────────────────────────────
    const EST_SIN_CODIFICAR = 'En espera de codificación';
    const EST_ACTIVO        = 'Activo';
    const EST_MANTENIMIENTO = 'En mantenimiento';
    const EST_EXTRAVIADO    = 'Extraviado';
    const EST_ROBADO        = 'Robado';
    // Renombrado en la mig. 076 (C-6): el cliente exige que el acto y su
    // documento se llamen «desincorporación». Todo lo demás —el array ESTATUS,
    // los badges, las listas de disponibilidad y las consultas— deriva de esta
    // constante, así que este es el único sitio donde vive el texto.
    const EST_BAJA          = 'Desincorporado';

    const ESTATUS = [
        self::EST_SIN_CODIFICAR,
        self::EST_ACTIVO,
        self::EST_MANTENIMIENTO,
        self::EST_EXTRAVIADO,
        self::EST_ROBADO,
        self::EST_BAJA,
    ];
    const ESTATUS_DEFAULT = self::EST_SIN_CODIFICAR;

    const ESTATUS_BADGES = [
        self::EST_SIN_CODIFICAR => 'sig-badge--warning',
        self::EST_ACTIVO        => 'sig-badge--success',
        self::EST_MANTENIMIENTO => 'sig-badge--info',
        self::EST_EXTRAVIADO    => 'sig-badge--warning',
        self::EST_ROBADO        => 'sig-badge--danger',
        self::EST_BAJA          => 'sig-badge--neutral',
    ];

    /**
     * Estatus que SACAN al bien del inventario activo.
     * B-38: el bien dado de baja no debe salir en el inventario activo de
     * IMATUR, aunque su registro y el oficio se conservan como aval.
     * B-34: el bien en mantenimiento NO desaparece, solo deja de estar
     * disponible — por eso no está en esta lista.
     */
    const ESTATUS_FUERA_DE_INVENTARIO = [self::EST_BAJA];

    /** Estatus en los que el bien no puede usarse (pero sigue inventariado). */
    const ESTATUS_NO_DISPONIBLE = [
        self::EST_MANTENIMIENTO, self::EST_EXTRAVIADO, self::EST_ROBADO, self::EST_BAJA,
    ];

    // ── Condición física ─────────────────────────────────────────────────────
    const CONDICIONES       = ['Nuevo', 'Bueno', 'Regular', 'Dañado'];
    const CONDICION_DEFAULT = 'Bueno';
    const CONDICION_BADGES  = [
        'Nuevo'   => 'sig-badge--success',
        'Bueno'   => 'sig-badge--info',
        'Regular' => 'sig-badge--warning',
        'Dañado'  => 'sig-badge--danger',
    ];

    // ── Procedencia (B-18) ───────────────────────────────────────────────────
    const ORIGENES       = ['Compra', 'Donación'];
    const ORIGEN_DEFAULT = 'Compra';

    // `tipo_bien` (Durable/Fungible) y `cantidad` se ELIMINARON en la mig. 067
    // (B-66): IMATUR no lleva consumibles y cada bien se registra
    // individualmente aunque se compre en lote.

    private ?int $id;
    private ?int $id_categoria;
    private ?int $id_ubicacion;
    private string $nombre;
    private string $descripcion;
    private string $marca;
    private string $modelo;
    private ?string $serial;
    private string $condicion;
    private string $estatus;
    private string $observaciones;
    // Código oficial de la Alcaldía, por partes
    private ?string $codigo_grupo;
    private ?string $codigo_subgrupo;
    private ?string $codigo_seccion;
    private ?string $nro_orden;
    private bool $verificado_alcaldia;
    private ?string $fecha_verificacion;
    // Adquisición
    private ?string $origen;
    private ?string $donante;
    private ?string $costo_adquisicion;
    private ?string $fecha_adquisicion;
    private ?string $proveedor;
    private bool $tiene_garantia;
    private ?string $garantia_vence;

    public function __construct(array $data = []) {
        parent::__construct();
        if (!empty($data)) {
            $this->id            = $data['id'] ?? null;
            $this->id_categoria  = $data['id_categoria'] ?? null;
            $this->id_ubicacion  = $data['id_ubicacion'] ?? null;
            $this->nombre        = $data['nombre'] ?? '';
            $this->descripcion   = $data['descripcion'] ?? '';
            $this->marca         = $data['marca'] ?? '';
            $this->modelo        = $data['modelo'] ?? '';
            $this->serial        = $data['serial'] ?? null;
            $this->condicion     = in_array($data['condicion'] ?? '', self::CONDICIONES, true)
                                    ? $data['condicion'] : self::CONDICION_DEFAULT;
            $this->estatus       = in_array($data['estatus'] ?? '', self::ESTATUS, true)
                                    ? $data['estatus'] : self::ESTATUS_DEFAULT;
            $this->observaciones = $data['observaciones'] ?? '';

            $this->codigo_grupo        = self::limpiarParte($data['codigo_grupo']    ?? null);
            $this->codigo_subgrupo     = self::limpiarParte($data['codigo_subgrupo'] ?? null);
            $this->codigo_seccion      = self::limpiarParte($data['codigo_seccion']  ?? null);
            $this->nro_orden           = self::limpiarParte($data['nro_orden']       ?? null);
            $this->verificado_alcaldia = !empty($data['verificado_alcaldia']);
            $this->fecha_verificacion  = ($data['fecha_verificacion'] ?? '') ?: null;

            $this->origen            = in_array($data['origen'] ?? '', self::ORIGENES, true)
                                        ? $data['origen'] : self::ORIGEN_DEFAULT;
            $this->donante           = ($data['donante'] ?? '') ?: null;
            $this->costo_adquisicion = ($data['costo_adquisicion'] ?? '') !== '' ? $data['costo_adquisicion'] : null;
            $this->fecha_adquisicion = ($data['fecha_adquisicion'] ?? '') ?: null;
            $this->proveedor         = ($data['proveedor'] ?? '') ?: null;
            $this->tiene_garantia    = !empty($data['tiene_garantia']);
            $this->garantia_vence    = ($data['garantia_vence'] ?? '') ?: null;

        }
    }

    /** Normaliza una parte del código: sin espacios, vacío → NULL. */
    private static function limpiarParte($v): ?string {
        $v = trim((string)($v ?? ''));
        return $v !== '' ? $v : null;
    }

    /**
     * Arma el código oficial compuesto tal como lo emite la Alcaldía en el
     * Formulario BM-1: `grupo-subgrupo-sección-N° de orden` (ej. 2-01-108-084).
     * Devuelve NULL mientras falte alguna parte — un bien sin codificar no
     * tiene código, y así se distingue de uno ya verificado.
     */
    public static function componerCodigo(?string $g, ?string $sg, ?string $sec, ?string $orden): ?string {
        foreach ([$g, $sg, $sec, $orden] as $p) {
            if (trim((string)$p) === '') return null;
        }
        return trim($g) . '-' . trim($sg) . '-' . trim($sec) . '-' . trim($orden);
    }

    /**
     * Descripción del bien en una sola línea, como la escriben los documentos
     * oficiales: `NOMBRE, MARCA X, MODELO Y, SERIAL Z`.
     *
     * Ni el BM-1 ni el oficio de relación tienen columnas para marca, modelo o
     * serial: van dentro del texto de la descripción ("G/EPON ONU, MARCA V.SOL,
     * MODELO V2801S-V, COLOR BLANCO Y NARANJA, SERIAL LP20241017800"). El
     * sistema los sigue capturando por separado —para poder buscar y filtrar—
     * y los compone aquí al imprimir, que es lo que propuso el plan (§2-bis).
     */
    public static function descripcionOficial($bien): string {
        $partes = [trim((string)($bien->nombre ?? ''))];
        $extra  = trim((string)($bien->descripcion ?? ''));
        if ($extra !== '') $partes[] = $extra;
        if (!empty($bien->marca))  $partes[] = 'MARCA '  . trim($bien->marca);
        if (!empty($bien->modelo)) $partes[] = 'MODELO ' . trim($bien->modelo);
        if (!empty($bien->serial)) $partes[] = 'SERIAL ' . trim($bien->serial);
        return mb_strtoupper(implode(', ', array_filter($partes)), 'UTF-8');
    }

    /**
     * Datos del donante y de la donación (documento de donación, mig. 075).
     * Solo aplica a bienes con origen «Donación»: el documento es el título
     * que sustituye a la factura, así que en una compra no tiene sentido.
     */
    public static function guardarDonacion(int $id, array $d, $user_id = null): bool {
        $previos = self::find($id);
        if (!$previos) throw new Exception('El bien no existe.');
        if (($previos->origen ?? '') !== 'Donación') {
            throw new Exception('Solo los bienes con origen «Donación» llevan documento de donación.');
        }
        if (trim((string)($d['donante'] ?? '')) === '') {
            throw new Exception('El nombre del donante es obligatorio.');
        }

        $db = new Database();
        $db->query("UPDATE inventario
                       SET donante = :don, donante_cedula = :ced, donante_estado_civil = :ec,
                           donante_domicilio = :dom, donacion_procedencia = :proc,
                           costo_adquisicion = :bs, donacion_valor_usd = :usd,
                           donacion_fecha = :fecha,
                           updated_at = CURRENT_TIMESTAMP, updated_by = :u
                     WHERE id = :id AND is_active = TRUE");
        $db->bind(':don',   trim($d['donante']));
        $db->bind(':ced',   ($d['donante_cedula']       ?? '') !== '' ? trim($d['donante_cedula'])       : null);
        $db->bind(':ec',    ($d['donante_estado_civil'] ?? '') !== '' ? trim($d['donante_estado_civil']) : null);
        $db->bind(':dom',   ($d['donante_domicilio']    ?? '') !== '' ? trim($d['donante_domicilio'])    : null);
        $db->bind(':proc',  ($d['donacion_procedencia'] ?? '') !== '' ? trim($d['donacion_procedencia']) : null);
        $db->bind(':bs',    ($d['valor_bs']  ?? '') !== '' ? (float)$d['valor_bs']  : null);
        $db->bind(':usd',   ($d['valor_usd'] ?? '') !== '' ? (float)$d['valor_usd'] : null);
        $db->bind(':fecha', ($d['donacion_fecha'] ?? '') !== '' ? $d['donacion_fecha'] : null);
        $db->bind(':u',     $user_id);
        $db->bind(':id',    $id);
        $ok = $db->execute();

        self::auditStatic('inventario', 'UPDATE', $id, $previos,
            ['accion' => 'DATOS_DONACION', 'donante' => trim($d['donante'])], $user_id);
        return $ok;
    }

    /**
     * El estatus «Desincorporado» ya entrecomillado, para incrustarlo en SQL que
     * se arma como texto y no admite parámetros (las alertas, por ejemplo).
     *
     * Existe porque catorce consultas tenían el texto CABLEADO: al renombrar el
     * valor en la mig. 076 todas habrían dejado de filtrar **en silencio**, y los
     * bienes desincorporados volverían a contarse como inventario activo. Donde
     * la consulta admita parámetros, úsese `:baja` con `EST_BAJA`; este helper es
     * para el resto.
     */
    public static function sqlEstBaja(): string {
        return "'" . str_replace("'", "''", self::EST_BAJA) . "'";
    }

    /** ¿El bien está fuera del inventario activo? (desincorporado) */
    public static function fueraDeInventario(?string $estatus): bool {
        return in_array((string)$estatus, self::ESTATUS_FUERA_DE_INVENTARIO, true);
    }

    /** ¿El bien puede usarse hoy? */
    public static function disponible(?string $estatus): bool {
        return !in_array((string)$estatus, self::ESTATUS_NO_DISPONIBLE, true);
    }

    /**
     * Derivación del responsable (B-68, mig. 066).
     *
     * El responsable NO se almacena: se deduce de dónde está el bien.
     *   bien → ubicación → departamento → jefatura de ese departamento
     * Prioridad: Director y, en su defecto, Coordinador (B-26).
     *
     * Los bienes en **depósito** no pertenecen a ningún departamento
     * (B-25): su custodio es la jefatura de la Coordinación de Bienes,
     * la misma que autoriza los movimientos.
     *
     * Al derivarlo en la consulta, el dato no puede quedar desactualizado
     * cuando cambia el director, alguien egresa o el bien se traslada.
     */
    private const LATERAL_RESPONSABLE = "
        LEFT JOIN LATERAL (
            SELECT er.id AS id,
                   TRIM(COALESCE(pr.nombre,'') || ' ' || COALESCE(pr.apellido,'')) AS nombre,
                   cr.nombre AS cargo
              FROM empleados er
              INNER JOIN personas pr ON pr.id = er.id_persona
              LEFT  JOIN cargos   cr ON cr.id = er.id_cargo
             WHERE er.is_active = TRUE AND er.fecha_egreso IS NULL
               AND er.id_departamento = CASE
                     WHEN u.es_deposito THEN (SELECT NULLIF(valor,'')::int
                                                FROM configuracion_sistema
                                               WHERE clave = 'bienes_depto_autoriza')
                     ELSE u.\"departamento _d\"
                   END
               AND cr.nivel_jerarquico IN ('Dirección','Coordinación')
             ORDER BY CASE cr.nivel_jerarquico WHEN 'Dirección' THEN 1 ELSE 2 END, er.id
             LIMIT 1
        ) resp ON TRUE
    ";

    private const SELECT_BASE = "
        SELECT i.*,
               c.nombre  AS categoria,
               u.nombre  AS ubicacion,
               u.sede    AS sede,
               u.es_deposito,
               d.nombre  AS departamento,
               resp.id     AS id_responsable,
               resp.nombre AS responsable,
               resp.cargo  AS responsable_cargo
          FROM inventario i
          INNER JOIN categorias  c ON i.id_categoria = c.id
          INNER JOIN ubicaciones u ON i.id_ubicacion = u.id
          LEFT  JOIN departamentos d ON u.\"departamento _d\" = d.id
    " . self::LATERAL_RESPONSABLE;

    /**
     * Inventario ACTIVO: excluye los dados de baja (B-38).
     * Los que están en mantenimiento SÍ aparecen (B-34), marcados por su estatus.
     */
    public static function all() {
        $db = new Database();
        $db->query(self::SELECT_BASE . "
            WHERE i.is_active = TRUE AND i.estatus <> :baja
            ORDER BY i.nombre ASC");
        $db->bind(':baja', self::EST_BAJA);
        return $db->resultSet();
    }

    /** Bienes desincorporados — el histórico que queda tras la baja (B-38). */
    public static function desincorporados() {
        $db = new Database();
        $db->query(self::SELECT_BASE . "
            WHERE i.is_active = TRUE AND i.estatus = :baja
            ORDER BY i.nombre ASC");
        $db->bind(':baja', self::EST_BAJA);
        return $db->resultSet();
    }

    /** Bienes registrados que aún esperan el código de la Alcaldía (B-12). */
    public static function pendientesCodificacion() {
        $db = new Database();
        $db->query(self::SELECT_BASE . "
            WHERE i.is_active = TRUE AND i.estatus = :est
            ORDER BY i.created_at ASC");
        $db->bind(':est', self::EST_SIN_CODIFICAR);
        return $db->resultSet();
    }

    public static function find($id) {
        $db = new Database();
        $db->query(self::SELECT_BASE . " WHERE i.id = :id");
        $db->bind(':id', $id);
        return $db->single();
    }

    /**
     * ¿Ya existe otro bien con ese N° de orden de la Alcaldía?
     * Es el identificador real del bien; el código completo se deriva de él.
     */
    public static function findByNroOrden(string $orden, ?int $excludeId = null): ?int {
        if (trim($orden) === '') return null;
        $db = new Database();
        $db->query("SELECT id FROM inventario
                     WHERE nro_orden = :orden AND is_active = TRUE"
                   . ($excludeId ? " AND id <> :excl" : ""));
        $db->bind(':orden', trim($orden));
        if ($excludeId) $db->bind(':excl', $excludeId);
        $row = $db->single();
        return $row ? (int)$row->id : null;
    }

    public static function findByCodigoBn(string $codigo, ?int $excludeId = null): ?int {
        if ($codigo === '') return null;
        $db = new Database();
        $db->query("SELECT id FROM inventario WHERE codigo_bn = :codigo AND is_active = TRUE"
                   . ($excludeId ? " AND id <> :excl" : ""));
        $db->bind(':codigo', $codigo);
        if ($excludeId) $db->bind(':excl', $excludeId);
        $row = $db->single();
        return $row ? (int)$row->id : null;
    }

    public static function findBySerial(string $serial, ?int $excludeId = null): ?int {
        if ($serial === '') return null;
        $db = new Database();
        $db->query("SELECT id FROM inventario WHERE serial = :serial AND is_active = TRUE"
                   . ($excludeId ? " AND id <> :excl" : ""));
        $db->bind(':serial', $serial);
        if ($excludeId) $db->bind(':excl', $excludeId);
        $row = $db->single();
        return $row ? (int)$row->id : null;
    }

    public function save($user_id = null) {
        $previos = null;

        // El código compuesto se deriva SIEMPRE de sus partes: así no puede
        // quedar desincronizado con lo que la Alcaldía asignó.
        $codigoBn = self::componerCodigo(
            $this->codigo_grupo, $this->codigo_subgrupo, $this->codigo_seccion, $this->nro_orden
        );

        $campos = "id_categoria=:id_categoria, id_ubicacion=:id_ubicacion, nombre=:nombre,
                   descripcion=:descripcion, marca=:marca, modelo=:modelo, serial=:serial,
                   condicion=:condicion, estatus=:estatus, observaciones=:observaciones,
                   codigo_bn=:codigo_bn, codigo_grupo=:codigo_grupo, codigo_subgrupo=:codigo_subgrupo,
                   codigo_seccion=:codigo_seccion, nro_orden=:nro_orden,
                   verificado_alcaldia=:verificado_alcaldia, fecha_verificacion=:fecha_verificacion,
                   origen=:origen, donante=:donante, costo_adquisicion=:costo_adquisicion,
                   fecha_adquisicion=:fecha_adquisicion, proveedor=:proveedor,
                   tiene_garantia=:tiene_garantia, garantia_vence=:garantia_vence";

        if ($this->id) {
            $previos = self::find($this->id);
            $this->db->query("UPDATE inventario SET $campos,
                              updated_at=CURRENT_TIMESTAMP, updated_by=:user_id WHERE id=:id");
            $this->db->bind(':id', $this->id);
        } else {
            $this->db->query("INSERT INTO inventario
                (id_categoria, id_ubicacion, nombre, descripcion, marca, modelo, serial,
                 condicion, estatus, observaciones, codigo_bn, codigo_grupo, codigo_subgrupo,
                 codigo_seccion, nro_orden, verificado_alcaldia, fecha_verificacion,
                 origen, donante, costo_adquisicion, fecha_adquisicion, proveedor,
                 tiene_garantia, garantia_vence, created_by)
                VALUES
                (:id_categoria, :id_ubicacion, :nombre, :descripcion, :marca, :modelo, :serial,
                 :condicion, :estatus, :observaciones, :codigo_bn, :codigo_grupo, :codigo_subgrupo,
                 :codigo_seccion, :nro_orden, :verificado_alcaldia, :fecha_verificacion,
                 :origen, :donante, :costo_adquisicion, :fecha_adquisicion, :proveedor,
                 :tiene_garantia, :garantia_vence, :user_id)");
        }

        $this->db->bind(':id_categoria',        $this->id_categoria);
        $this->db->bind(':id_ubicacion',        $this->id_ubicacion);
        $this->db->bind(':nombre',              $this->nombre);
        $this->db->bind(':descripcion',         $this->descripcion);
        $this->db->bind(':marca',               $this->marca);
        $this->db->bind(':modelo',              $this->modelo);
        $this->db->bind(':serial',              $this->serial);
        $this->db->bind(':condicion',           $this->condicion);
        $this->db->bind(':estatus',             $this->estatus);
        $this->db->bind(':observaciones',       $this->observaciones);
        $this->db->bind(':codigo_bn',           $codigoBn);
        $this->db->bind(':codigo_grupo',        $this->codigo_grupo);
        $this->db->bind(':codigo_subgrupo',     $this->codigo_subgrupo);
        $this->db->bind(':codigo_seccion',      $this->codigo_seccion);
        $this->db->bind(':nro_orden',           $this->nro_orden);
        $this->db->bind(':verificado_alcaldia', $this->verificado_alcaldia ? 't' : 'f');
        $this->db->bind(':fecha_verificacion',  $this->fecha_verificacion);
        $this->db->bind(':origen',              $this->origen);
        $this->db->bind(':donante',             $this->donante);
        $this->db->bind(':costo_adquisicion',   $this->costo_adquisicion);
        $this->db->bind(':fecha_adquisicion',   $this->fecha_adquisicion);
        $this->db->bind(':proveedor',           $this->proveedor);
        $this->db->bind(':tiene_garantia',      $this->tiene_garantia ? 't' : 'f');
        $this->db->bind(':garantia_vence',      $this->garantia_vence);
        $this->db->bind(':user_id',             $user_id);

        $result = $this->db->execute();
        $this->audit('inventario', $this->id ? 'UPDATE' : 'INSERT', $this->id ?? 0, $previos, [
            'nombre'    => $this->nombre,
            'codigo_bn' => $codigoBn,
            'estatus'   => $this->estatus,
            'condicion' => $this->condicion,
        ], $user_id);
        return $result;
    }

    /**
     * Asigna el código del bien y lo pasa a Activo (§4.1 y §2-ter del plan).
     *
     * Dos procedencias (C-3, mig. 087), que dejan de ser lo mismo:
     *   · `Alcaldía` — se transcribe el código del BM-1 (conciliación). El bien
     *     queda además **reconocido por la Alcaldía** (`verificado_alcaldia`).
     *   · `IMATUR`  — codificación propia: el código lo pone IMATUR. Aún no está
     *     reconocido por la Alcaldía, así que `verificado_alcaldia` no se toca.
     *     Exige una clasificación del catálogo y normaliza el N° de orden a los
     *     dígitos configurados.
     * Quién decide la procedencia es el controlador (BM-1 → Alcaldía; si no,
     * según esté encendida la codificación propia).
     */
    public static function codificar(int $id, array $partes, ?string $fecha, $user_id = null,
                                     ?int $idConsolidado = null,
                                     string $codificadoPor = CodificacionBienes::QUIEN_ALCALDIA): bool {
        $esPropia = ($codificadoPor === CodificacionBienes::QUIEN_IMATUR);
        // CU-59 (3a): un código de la Alcaldía siempre viene de un BM-1 ya registrado.
        if (!$esPropia && (!$idConsolidado || !ConsolidadoBM1::find($idConsolidado))) {
            throw new Exception('Indique el BM-1 del que proviene el código. Si aún no está registrado, '
                . 'regístrelo primero en Bienes → BM-1 recibidos.');
        }
        // Solo se codifica un bien que espera su código: uno ya codificado no se recodifica
        // por aquí y uno desincorporado no vuelve a «Activo» (antes solo lo impedía la vista).
        $actual = self::find($id);
        if (!$actual || empty($actual->is_active)) {
            throw new Exception('El bien no existe o está en la papelera.');
        }
        if (($actual->estatus ?? '') !== self::EST_SIN_CODIFICAR || !empty($actual->codigo_bn)) {
            throw new Exception('Este bien no está en espera de codificación (estatus: ' . ($actual->estatus ?? '—') . ').');
        }
        $g   = trim((string)($partes['codigo_grupo'] ?? ''));
        $sg  = trim((string)($partes['codigo_subgrupo'] ?? ''));
        $sec = trim((string)($partes['codigo_seccion'] ?? ''));
        $ord = trim((string)($partes['nro_orden'] ?? ''));

        if ($esPropia) {
            if (!CodificacionBienes::existeClasificacion($g, $sg, $sec)) {
                throw new Exception("La clasificación $g-$sg-$sec no está en el catálogo vigente. Agréguela en Bienes → Codificación o elija otra.");
            }
            if (!ctype_digit($ord)) throw new Exception('El N° de orden debe ser numérico.');
            $ord = CodificacionBienes::formatear((int)$ord, CodificacionBienes::params()['digitos']);
        }

        $codigo = self::componerCodigo($g, $sg, $sec, $ord);
        if ($codigo === null) {
            throw new Exception('Faltan partes del código: se requieren grupo, sub-grupo, sección y N° de orden.');
        }
        $dup = CodificacionBienes::nroOrdenOcupado($ord, $id, $g, $sg, $sec);
        if ($dup) {
            throw new Exception('El N° de orden ' . htmlspecialchars($ord)
                . ' ya está asignado a otro bien (ID #' . $dup . '), aunque esté desincorporado o en la papelera. '
                . 'Los códigos no se reciclan.');
        }

        $previos = self::find($id);
        $db = new Database();
        $db->query("UPDATE inventario
                       SET codigo_grupo=:g, codigo_subgrupo=:sg, codigo_seccion=:sec,
                           nro_orden=:orden, codigo_bn=:codigo,
                           codificado_por=:por, fecha_codificacion=:fecha,
                           verificado_alcaldia = CASE WHEN :reconoce THEN TRUE ELSE verificado_alcaldia END,
                           fecha_verificacion  = CASE WHEN :reconoce2 THEN CAST(:fecha2 AS DATE) ELSE fecha_verificacion END,
                           id_consolidado_bm1=:bm1,
                           estatus=:activo, updated_at=CURRENT_TIMESTAMP, updated_by=:u
                     WHERE id=:id AND is_active = TRUE");
        $db->bind(':g',      $g);
        $db->bind(':sg',     $sg);
        $db->bind(':sec',    $sec);
        $db->bind(':orden',  $ord);
        $db->bind(':codigo', $codigo);
        $db->bind(':por',    $esPropia ? CodificacionBienes::QUIEN_IMATUR : CodificacionBienes::QUIEN_ALCALDIA);
        $db->bind(':fecha',  $fecha ?: date('Y-m-d'));
        $db->bind(':reconoce',  !$esPropia, PDO::PARAM_BOOL);
        $db->bind(':reconoce2', !$esPropia, PDO::PARAM_BOOL);
        $db->bind(':fecha2', $fecha ?: date('Y-m-d'));
        $db->bind(':bm1',    $idConsolidado ?: null);
        $db->bind(':activo', self::EST_ACTIVO);
        $db->bind(':u',      $user_id);
        $db->bind(':id',     $id);
        $ok = $db->execute();
        self::auditStatic('inventario', 'UPDATE', $id, $previos,
            ['codigo_bn' => $codigo, 'estatus' => self::EST_ACTIVO, 'codificado_por' => $codificadoPor,
             'verificado_alcaldia' => !$esPropia ?: ($previos->verificado_alcaldia ?? false),
             'id_consolidado_bm1' => $idConsolidado], $user_id);
        return $ok;
    }

    /** Conteo por estatus, para los tiles del listado y los reportes. */
    public static function resumenPorEstatus(): array {
        $db = new Database();
        $db->query("SELECT estatus, COUNT(*) AS n FROM inventario
                     WHERE is_active = TRUE GROUP BY estatus");
        $out = array_fill_keys(self::ESTATUS, 0);
        foreach ($db->resultSet() as $r) $out[$r->estatus] = (int)$r->n;
        return $out;
    }

    /**
     * Marca que la Alcaldía ya retiró físicamente un bien dado de baja (B-67).
     * Mientras no ocurra, el bien aparece como "Desincorporado · Por retirar":
     * ya salió del inventario activo (B-38) pero sigue ocupando espacio en
     * IMATUR, y eso hay que poder verlo.
     */
    public static function marcarRetirado(int $id, ?string $fecha, $user_id = null): bool {
        $bien = self::find($id);
        if (!$bien) {
            throw new Exception('El bien indicado no existe.');
        }
        if ($bien->estatus !== self::EST_BAJA) {
            throw new Exception('Solo se puede marcar como retirado un bien que esté dado de baja.');
        }
        if (!empty($bien->retirado_alcaldia)) {
            throw new Exception('Este bien ya figura como retirado por la Alcaldía.');
        }
        $db = new Database();
        $db->query("UPDATE inventario
                       SET retirado_alcaldia = TRUE, fecha_retiro = :f,
                           updated_at = CURRENT_TIMESTAMP, updated_by = :u
                     WHERE id = :id AND is_active = TRUE");
        $db->bind(':f',  $fecha ?: date('Y-m-d'));
        $db->bind(':u',  $user_id);
        $db->bind(':id', $id);
        $ok = $db->execute();
        self::auditStatic('inventario', 'UPDATE', $id, $bien,
            ['retirado_alcaldia' => true, 'fecha_retiro' => $fecha], $user_id);
        return $ok;
    }

    /** Bienes dados de baja que la Alcaldía todavía no ha venido a retirar (B-67). */
    public static function porRetirar() {
        $db = new Database();
        $db->query(self::SELECT_BASE . "
            WHERE i.is_active = TRUE AND i.estatus = :baja AND i.retirado_alcaldia = FALSE
            ORDER BY i.updated_at DESC NULLS LAST, i.id DESC");
        $db->bind(':baja', self::EST_BAJA);
        return $db->resultSet();
    }

    public static function delete($id, $user_id = null) {
        $previos = self::find($id);
        $db = new Database();
        $db->query("UPDATE inventario SET is_active=FALSE, deleted_at=CURRENT_TIMESTAMP, deleted_by=:user_id WHERE id=:id");
        $db->bind(':id', $id);
        $db->bind(':user_id', $user_id);
        $result = $db->execute();
        self::auditStatic('inventario', 'DELETE', $id, $previos, null, $user_id);
        return $result;
    }
}
