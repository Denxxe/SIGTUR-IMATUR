<?php
/**
 * Controlador InventarioController — Bienes institucionales.
 *
 * Fase 1 del replanteamiento (mig. 062), ver docs/REGLAS_NEGOCIO_Inventario.md.
 * El módulo dejó de ser un CRUD de bienes: ahora modela el ciclo de vida
 * administrativo que gobierna la Alcaldía.
 *
 * Flujo de codificación (§4.1 y §2-ter del plan):
 *   1. Alta interna     → estatus "En espera de codificación", sin código.
 *   2a. Codificación propia APAGADA (hasta B-73/B-75): informe a la Alcaldía,
 *       que devuelve el BM-1; `codificar()` transcribe el código → "Activo".
 *   2b. Codificación propia ENCENDIDA (mig. 087, `/inventario/codificacion`):
 *       `codificar()` asigna el código de IMATUR con el N° de orden que propone
 *       `CodificacionBienes::siguienteNroOrden()` → "Activo".
 */
class InventarioController extends Controller {

    /**
     * ¿El rol puede MODIFICAR bienes (B-58)? Tener el módulo Inventario da
     * acceso de **solo lectura**; escribir exige además la casilla
     * «Bienes: registrar y modificar» (`InventarioEscritura`) en Roles y
     * Permisos (mig. 084). La tienen el rol Inventario y el Administrador.
     *
     * El RBAC del sistema es por controlador, no por acción; esta capacidad
     * se modela como un token aparte, igual que `AuditoriaPapelera`.
     */
    public static function puedeEscribir(): bool {
        return RolesController::roleHasModulo('InventarioEscritura');
    }

    /** Corta la acción si el rol actual es de solo lectura. */
    private function requireEscritura(string $volverA = '/inventario/index'): bool {
        if (self::puedeEscribir()) return true;
        flash('global_msg', 'Tu rol tiene acceso de solo lectura al módulo de Bienes.', 'danger');
        header('Location: ' . URL_ROOT . $volverA);
        return false;
    }

    public function index() {
        // Vista: inventario activo (default), desincorporados o pendientes.
        $ver = $_GET['ver'] ?? '';
        if ($ver === 'baja') {
            $items = Inventario::desincorporados();
        } elseif ($ver === 'pendientes') {
            $items = Inventario::pendientesCodificacion();
        } else {
            $ver   = '';
            $items = Inventario::all();
        }

        $categorias  = Categoria::all();
        $ubicaciones = Ubicacion::all();

        // Filtros server-side
        $fCategoria = (int)($_GET['categoria'] ?? 0);
        $fUbicacion = (int)($_GET['ubicacion'] ?? 0);
        $fCondicion = in_array($_GET['condicion'] ?? '', Inventario::CONDICIONES, true) ? $_GET['condicion'] : '';
        $fEstatus   = in_array($_GET['estatus']   ?? '', Inventario::ESTATUS, true)     ? $_GET['estatus']   : '';
        $fOrigen    = in_array($_GET['origen']    ?? '', Inventario::ORIGENES, true)    ? $_GET['origen']    : '';

        if ($fCategoria > 0)    $items = array_values(array_filter($items, fn($i) => (int)($i->id_categoria ?? 0) === $fCategoria));
        if ($fUbicacion > 0)    $items = array_values(array_filter($items, fn($i) => (int)($i->id_ubicacion ?? 0) === $fUbicacion));
        if ($fCondicion !== '') $items = array_values(array_filter($items, fn($i) => ($i->condicion ?? '') === $fCondicion));
        if ($fEstatus   !== '') $items = array_values(array_filter($items, fn($i) => ($i->estatus   ?? '') === $fEstatus));
        if ($fOrigen    !== '') $items = array_values(array_filter($items, fn($i) => ($i->origen    ?? '') === $fOrigen));

        $data = [
            'titulo'      => 'Gestión de Bienes e Inventario',
            // Codificación propia (mig. 087): el modal de codificar cambia según esté encendida.
            'codif'       => CodificacionBienes::params(),
            'codifSiguiente'  => CodificacionBienes::activa() ? CodificacionBienes::siguienteNroOrden() : null,
            'clasificaciones' => CodificacionBienes::clasificaciones(true),
            'items'       => $items,
            'categorias'  => $categorias,
            'ubicaciones' => $ubicaciones,
            'empleados'   => Empleado::all(),
            'resumen'     => Inventario::resumenPorEstatus(),
            // Quién firma la desincorporación (modal «Desincorporar»).
            'autorizador' => ActividadInventario::autorizador(),
            'ver'         => $ver,
            'f_categoria' => $fCategoria,
            'f_ubicacion' => $fUbicacion,
            'f_condicion' => $fCondicion,
            'f_estatus'   => $fEstatus,
            'f_origen'    => $fOrigen,
        ];

        $this->view('inventario/index', $data);
    }

    public function store() {
        if (!$this->requireEscritura()) return;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . URL_ROOT . '/inventario/index');
            return;
        }
        $_POST = $this->sanitizePost();

        $esEdicion = !empty($_POST['id']);
        $id        = $esEdicion ? (int)$_POST['id'] : null;

        $nombre = trim($_POST['nombre'] ?? '');
        if ($nombre === '') {
            return $this->volverConError('El nombre del bien es obligatorio.');
        }
        if ((int)($_POST['id_categoria'] ?? 0) <= 0 || (int)($_POST['id_ubicacion'] ?? 0) <= 0) {
            return $this->volverConError('Debes indicar la categoría y la ubicación del bien.');
        }

        $origen  = in_array($_POST['origen'] ?? '', Inventario::ORIGENES, true)
                    ? $_POST['origen'] : Inventario::ORIGEN_DEFAULT;
        $donante = trim($_POST['donante'] ?? '');

        // B-18: la donación se acredita con el nombre de quien dona.
        if ($origen === 'Donación' && $donante === '') {
            return $this->volverConError('Para un bien donado debes indicar quién lo dona (B-18).');
        }
        if ($origen === 'Compra') {
            $donante = '';
        }

        // Garantía: la fecha solo tiene sentido si la garantía existe.
        $tieneGarantia = !empty($_POST['tiene_garantia']);
        $garantiaVence = $tieneGarantia ? trim($_POST['garantia_vence'] ?? '') : '';
        if ($tieneGarantia && $garantiaVence === '') {
            return $this->volverConError('Indica la fecha de vencimiento de la garantía o desmarca la casilla.');
        }

        $costo = trim((string)($_POST['costo_adquisicion'] ?? ''));
        if ($costo !== '' && (!is_numeric($costo) || (float)$costo < 0)) {
            return $this->volverConError('El costo de adquisición debe ser un número válido.');
        }

        $serial = trim($_POST['serial'] ?? '');

        // El código oficial NO se captura al dar de alta: lo asigna la Alcaldía
        // y entra por `codificar()` al recibir el BM-1. En edición se respeta
        // lo que ya tenga el bien.
        $actual = $esEdicion ? Inventario::find($id) : null;
        if ($esEdicion && !$actual) {
            return $this->volverConError('El bien que intentas editar no existe.');
        }

        $estatus = $actual->estatus ?? Inventario::ESTATUS_DEFAULT;
        // Solo se permite cambiar el estatus a mano entre los operativos; la
        // codificación y la baja tienen sus propios flujos.
        $estatusManual = $_POST['estatus'] ?? '';
        $permitidosManual = [Inventario::EST_ACTIVO, Inventario::EST_MANTENIMIENTO,
                             Inventario::EST_EXTRAVIADO, Inventario::EST_ROBADO];
        if ($esEdicion && in_array($estatusManual, $permitidosManual, true)
            && $estatus !== Inventario::EST_SIN_CODIFICAR && $estatus !== Inventario::EST_BAJA) {
            $estatus = $estatusManual;
        }

        $data = [
            'id'            => $id,
            'id_categoria'  => (int)$_POST['id_categoria'],
            'id_ubicacion'  => (int)$_POST['id_ubicacion'],
            'nombre'        => $nombre,
            'descripcion'   => trim($_POST['descripcion'] ?? ''),
            'marca'         => trim($_POST['marca'] ?? ''),
            'modelo'        => trim($_POST['modelo'] ?? ''),
            'serial'        => $serial !== '' ? $serial : null,
            'condicion'     => $_POST['condicion'] ?? Inventario::CONDICION_DEFAULT,
            'estatus'       => $estatus,
            'observaciones' => trim($_POST['observaciones'] ?? ''),
            // Código: se conserva el existente, nunca se teclea en el alta.
            'codigo_grupo'        => $actual->codigo_grupo ?? null,
            'codigo_subgrupo'     => $actual->codigo_subgrupo ?? null,
            'codigo_seccion'      => $actual->codigo_seccion ?? null,
            'nro_orden'           => $actual->nro_orden ?? null,
            'verificado_alcaldia' => !empty($actual->verificado_alcaldia),
            'fecha_verificacion'  => $actual->fecha_verificacion ?? null,
            'origen'            => $origen,
            'donante'           => $donante,
            'costo_adquisicion' => $costo !== '' ? $costo : null,
            'fecha_adquisicion' => trim($_POST['fecha_adquisicion'] ?? '') ?: null,
            'proveedor'         => trim($_POST['proveedor'] ?? '') ?: null,
            'tiene_garantia'    => $tieneGarantia,
            'garantia_vence'    => $garantiaVence ?: null,
        ];

        if (!empty($data['serial'])) {
            $dup = Inventario::findBySerial($data['serial'], $id);
            if ($dup) {
                return $this->volverConError('El serial "' . htmlspecialchars($data['serial'])
                    . '" ya está asignado a otro bien (ID #' . $dup . ').');
            }
        }

        try {
            $item = new Inventario($data);
            if (!$item->save($this->getUserId())) {
                throw new Exception('No es posible guardar el bien en este momento.');
            }
            flash('global_msg', $esEdicion
                ? 'Bien actualizado correctamente.'
                : (CodificacionBienes::activa()
                    ? 'Bien registrado. Asígnale su código con el botón «Codificar»: el sistema propone el siguiente N° de orden.'
                    : 'Bien registrado. Queda "En espera de codificación" hasta que la Alcaldía asigne su N° de orden.'));
        } catch (Exception $e) {
            flash('global_msg', 'Fallo en inventario: ' . $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/index');
    }

    /**
     * Conciliación del BM-1: transcribe el código que asignó la Alcaldía.
     * Pasa el bien de "En espera de codificación" a "Activo".
     */
    public function codificar() {
        if (!$this->requireEscritura()) return;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . URL_ROOT . '/inventario/index');
            return;
        }
        $_POST = $this->sanitizePost();
        $id = (int)($_POST['id'] ?? 0);

        try {
            if ($id <= 0 || !Inventario::find($id)) {
                throw new Exception('El bien indicado no existe.');
            }
            $partes = [
                'codigo_grupo'    => trim($_POST['codigo_grupo'] ?? ''),
                'codigo_subgrupo' => trim($_POST['codigo_subgrupo'] ?? ''),
                'codigo_seccion'  => trim($_POST['codigo_seccion'] ?? ''),
                'nro_orden'       => trim($_POST['nro_orden'] ?? ''),
            ];
            // Si la codificación se hace desde una recepción de BM-1, se deja
            // la trazabilidad de en qué formulario vino ese código.
            $idBM1 = (int)($_POST['id_consolidado_bm1'] ?? 0) ?: null;
            // Procedencia (C-3): lo que viene del BM-1 es siempre de la Alcaldía;
            // lo demás, de IMATUR si la codificación propia está encendida.
            $por = (!$idBM1 && CodificacionBienes::activa())
                ? CodificacionBienes::QUIEN_IMATUR : CodificacionBienes::QUIEN_ALCALDIA;
            Inventario::codificar($id, $partes, trim($_POST['fecha_verificacion'] ?? '') ?: null,
                                  $this->getUserId(), $idBM1, $por);
            $codigo = Inventario::find($id)->codigo_bn ?? '';
            flash('global_msg', 'Bien codificado como ' . htmlspecialchars($codigo)
                . ($por === CodificacionBienes::QUIEN_IMATUR ? ' por IMATUR' : '') . '. Pasa a estatus Activo.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        // Volver a donde se estaba trabajando: la pantalla de BM-1 si la
        // codificación salió de una recepción, o el listado si no.
        $volver = !empty($_POST['id_consolidado_bm1'])
            ? '/inventario/consolidados' : '/inventario/index';
        header('Location: ' . URL_ROOT . $volver);
    }

    // =====================================================================
    // Codificación propia (R-12 · C-1…C-4, mig. 087)
    // =====================================================================

    /** Parámetros de la secuencia + catálogo de grupo-subgrupo-sección. */
    public function codificacion() {
        $this->view('inventario/codificacion', [
            'titulo'          => 'Codificación de bienes',
            'params'          => CodificacionBienes::params(),
            'faltantes'       => CodificacionBienes::faltantes(),
            'siguiente'       => CodificacionBienes::siguienteNroOrden(),
            'clasificaciones' => CodificacionBienes::clasificaciones(),
            'puedeEscribir'   => self::puedeEscribir(),
        ]);
    }

    public function guardarCodificacion() {
        if (!$this->requireEscritura('/inventario/codificacion')) return;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/inventario/codificacion'); return; }
        $_POST = $this->sanitizePost();
        try {
            CodificacionBienes::guardarParams($_POST, $this->getUserId());
            flash('global_msg', CodificacionBienes::activa()
                ? 'Codificación propia ENCENDIDA: IMATUR asigna desde ahora el código de sus bienes.'
                : 'Parámetros guardados. La codificación propia sigue apagada: se transcribe el código del BM-1.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'warning');
        }
        header('Location: ' . URL_ROOT . '/inventario/codificacion');
    }

    public function guardarClasificacion() {
        if (!$this->requireEscritura('/inventario/codificacion')) return;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/inventario/codificacion'); return; }
        $_POST = $this->sanitizePost();
        try {
            CodificacionBienes::guardarClasificacion($_POST, $this->getUserId());
            flash('global_msg', 'Clasificación guardada.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/codificacion#catalogo');
    }

    public function vigenciaClasificacion() {
        if (!$this->requireEscritura('/inventario/codificacion')) return;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/inventario/codificacion'); return; }
        $_POST = $this->sanitizePost();
        try {
            $vigente = ($_POST['vigente'] ?? '') === '1';
            CodificacionBienes::cambiarVigencia((int)($_POST['id'] ?? 0), $vigente, $this->getUserId());
            flash('global_msg', $vigente ? 'Clasificación reactivada.'
                : 'Clasificación dada de baja: ya no se ofrece al codificar. Los bienes que la tienen la conservan.', $vigente ? 'success' : 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/codificacion#catalogo');
    }

    /** JSON: N° de orden propuesto (con secuencia por clasificación depende de la elegida). */
    public function siguienteNroOrden() {
        header('Content-Type: application/json; charset=utf-8');
        $g   = isset($_GET['g'])   ? trim((string)$_GET['g'])   : null;
        $sg  = isset($_GET['sg'])  ? trim((string)$_GET['sg'])  : null;
        $sec = isset($_GET['sec']) ? trim((string)$_GET['sec']) : null;
        try {
            echo json_encode(['ok' => true, 'siguiente' => CodificacionBienes::siguienteNroOrden($g, $sg, $sec)]);
        } catch (Exception $e) {
            echo json_encode(['ok' => false, 'error' => 'No se pudo calcular el siguiente número.']);
        }
        exit;
    }

    public function delete($id) {
        if (!$this->requireEscritura()) return;
        try {
            if (Inventario::delete($id, $this->getUserId())) {
                flash('global_msg', 'El bien ha sido movido a la papelera de reciclaje.', 'warning');
            } else {
                throw new Exception('Error al intentar eliminar el registro.');
            }
        } catch (Exception $e) {
            flash('global_msg', 'Error de BD: ' . $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/index');
    }

    // =====================================================================
    //  Hoja de vida del bien (B-36)
    // =====================================================================

    /**
     * Expediente completo de un bien: datos, código oficial, movimientos,
     * mantenimientos y documentos de respaldo.
     */
    public function detalle($id = 0) {
        $bien = Inventario::find((int)$id);
        if (!$bien) {
            flash('global_msg', 'El bien solicitado no existe.', 'danger');
            header('Location: ' . URL_ROOT . '/inventario/index');
            return;
        }
        $this->view('inventario/detalle', [
            'titulo'         => 'Bien — ' . $bien->nombre,
            'bien'           => $bien,
            'movimientos'    => ActividadInventario::byItem((int)$id),
            'mantenimientos' => Mantenimiento::porBien((int)$id),
            'documentos'     => InventarioDocumento::porBien((int)$id),
            'consolidado'    => !empty($bien->id_consolidado_bm1)
                                    ? ConsolidadoBM1::find((int)$bien->id_consolidado_bm1) : null,
        ]);
    }

    // =====================================================================
    //  Documentos de respaldo (B-16 a B-19)
    // =====================================================================

    public function subirDocumento() {
        if (!$this->requireEscritura()) return;
        $idBien = (int)($_POST['id_inventario'] ?? 0);
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Inventario::find($idBien)) {
                throw new Exception('Solicitud no válida.');
            }
            $tipo = $_POST['tipo_documento'] ?? '';
            if (!isset(InventarioDocumento::TIPOS[$tipo])) {
                throw new Exception('Selecciona un tipo de documento válido.');
            }
            $archivo = $this->guardarArchivoBien('documento', 'Doc_' . $tipo . '_' . $idBien);
            InventarioDocumento::save([
                'id_inventario'   => $idBien,
                'tipo_documento'  => $tipo,
                'archivo_url'     => $archivo['nombre'],
                'nombre_original' => $archivo['original'],
                'observaciones'   => trim($_POST['observaciones'] ?? ''),
            ], $this->getUserId());
            flash('global_msg', 'Documento adjuntado al bien.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/detalle/' . $idBien);
    }

    public function eliminarDocumento($idDoc = 0) {
        if (!$this->requireEscritura()) return;
        $doc = InventarioDocumento::find((int)$idDoc);
        if (!$doc) {
            flash('global_msg', 'El documento no existe.', 'danger');
            header('Location: ' . URL_ROOT . '/inventario/index');
            return;
        }
        try {
            InventarioDocumento::delete((int)$idDoc, $this->getUserId());
            flash('global_msg', 'Documento eliminado.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/detalle/' . (int)$doc->id_inventario);
    }

    /** Foto del bien (B-21). */
    public function subirFoto() {
        if (!$this->requireEscritura()) return;
        $idBien = (int)($_POST['id_inventario'] ?? 0);
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Inventario::find($idBien)) {
                throw new Exception('Solicitud no válida.');
            }
            $archivo = $this->guardarArchivoBien('foto', 'Foto_' . $idBien, ['jpg', 'jpeg', 'png']);
            $db = new Database();
            $db->query("UPDATE inventario SET foto_url=:f, updated_at=CURRENT_TIMESTAMP, updated_by=:u WHERE id=:id");
            $db->bind(':f',  $archivo['nombre']);
            $db->bind(':u',  $this->getUserId());
            $db->bind(':id', $idBien);
            $db->execute();
            flash('global_msg', 'Foto del bien actualizada.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/detalle/' . $idBien);
    }

    // =====================================================================
    //  Recepción del BM-1 consolidado (§2-bis del plan)
    // =====================================================================

    /** Listado de BM-1 recibidos + bienes pendientes de codificar. */
    public function consolidados() {
        $this->view('inventario/consolidados', [
            'titulo'      => 'Formularios BM-1 recibidos',
            'consolidados'=> ConsolidadoBM1::all(),
            'pendientes'  => Inventario::pendientesCodificacion(),
        ]);
    }

    /** Registra la recepción de un BM-1 (con su archivo escaneado). */
    public function registrarBM1() {
        if (!$this->requireEscritura('/inventario/consolidados')) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $_POST = $this->sanitizePost();

            $fechaRec = trim($_POST['fecha_recepcion'] ?? '') ?: date('Y-m-d');
            if ($fechaRec > date('Y-m-d')) {
                throw new Exception('La fecha de recepción no puede ser futura.');
            }

            // El archivo es opcional: a veces el BM-1 llega en papel y se
            // escanea después. Lo importante es dejar registrada la recepción.
            $archivo = ['nombre' => null, 'original' => null];
            if (!empty($_FILES['documento']['name'])) {
                $archivo = $this->guardarArchivoBien('documento', 'BM1_' . date('Ymd_His'));
            }

            ConsolidadoBM1::crear([
                'fecha_recepcion' => $fechaRec,
                'fecha_documento' => trim($_POST['fecha_documento'] ?? ''),
                'referencia'      => trim($_POST['referencia'] ?? ''),
                'archivo_url'     => $archivo['nombre'],
                'nombre_original' => $archivo['original'],
                'observaciones'   => trim($_POST['observaciones'] ?? ''),
            ], $this->getUserId());

            flash('global_msg', 'Recepción del BM-1 registrada. Ya puedes codificar los bienes que trae.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/consolidados');
    }

    public function eliminarBM1($id = 0) {
        if (!$this->requireEscritura('/inventario/consolidados')) return;
        try {
            ConsolidadoBM1::delete((int)$id, $this->getUserId());
            flash('global_msg', 'Recepción eliminada. Los bienes ya codificados conservan su código.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/consolidados');
    }

    // =====================================================================
    //  Oficio de relación de bienes nuevos a la Alcaldía (mig. 075)
    //  Formato: docs/formatos/oficio_relacion_bienes_nuevos_alcaldia_2026-06-10.jpg
    //  Es el dolor #1 declarado por el cliente (B-05).
    // =====================================================================

    /** Oficios emitidos + los bienes que todavía no se han reportado. */
    public function relaciones() {
        $cfg = ConfigSistema::getAll();
        $this->view('inventario/relaciones', [
            'titulo'     => 'Oficios de relación de bienes a la Alcaldía',
            'relaciones' => RelacionBienes::all(),
            'candidatos' => RelacionBienes::candidatos(),
            'config'     => $cfg,
        ]);
    }

    /** Emite el oficio con el lote seleccionado y abre el imprimible. */
    public function emitirRelacion() {
        if (!$this->requireEscritura('/inventario/relaciones')) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $ids  = (array)($_POST['bienes'] ?? []);
            $_POST = $this->sanitizePost();

            $fecha = trim($_POST['fecha'] ?? '') ?: date('Y-m-d');
            if ($fecha > date('Y-m-d')) throw new Exception('La fecha del oficio no puede ser futura.');

            $r = RelacionBienes::emitir($ids, [
                'fecha'               => $fecha,
                'destinatario_nombre' => trim($_POST['destinatario_nombre'] ?? ''),
                'destinatario_cargo'  => trim($_POST['destinatario_cargo'] ?? ''),
                'destinatario_ente'   => trim($_POST['destinatario_ente'] ?? ''),
                'observacion'         => trim($_POST['observacion'] ?? ''),
            ], $this->getUserId());

            flash('global_msg', 'Oficio N° ' . $r['numero'] . ' emitido con ' . count($ids) . ' bien(es).');
            header('Location: ' . URL_ROOT . '/inventario/relacion/' . $r['id']);
            return;
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/relaciones');
    }

    /** Vista imprimible del oficio, tal como se envió. */
    public function relacion($id = 0) {
        $rel = RelacionBienes::find((int)$id);
        if (!$rel) {
            flash('global_msg', 'El oficio solicitado no existe.', 'danger');
            header('Location: ' . URL_ROOT . '/inventario/relaciones');
            return;
        }
        $this->view('inventario/relacion_imprimible', [
            'relacion' => $rel,
            'items'    => RelacionBienes::items((int)$id),
            'config'   => ConfigSistema::getAll(),
        ]);
    }

    /** Anula un oficio emitido; sus bienes vuelven a quedar sin reportar. */
    public function anularRelacion() {
        if (!$this->requireEscritura('/inventario/relaciones')) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $_POST = $this->sanitizePost();
            RelacionBienes::anular((int)($_POST['id'] ?? 0), $_POST['motivo'] ?? '', $this->getUserId());
            flash('global_msg', 'Oficio anulado. Sus bienes quedaron disponibles para un oficio nuevo.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/relaciones');
    }

    // =====================================================================
    //  Documento de donación (mig. 075)
    //  Formato: docs/formatos/documento_donacion_bien_2026-02-18.jpg
    //  Es el título que sustituye a la factura cuando el bien fue donado.
    // =====================================================================

    /** Guarda los datos del donante desde la hoja de vida del bien. */
    public function guardarDonacion() {
        $idBien = (int)($_POST['id_inventario'] ?? 0);
        if (!$this->requireEscritura('/inventario/detalle/' . $idBien)) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $_POST = $this->sanitizePost();

            $fecha = trim($_POST['donacion_fecha'] ?? '');
            if ($fecha !== '' && $fecha > date('Y-m-d')) {
                throw new Exception('La fecha de la donación no puede ser futura.');
            }

            Inventario::guardarDonacion($idBien, [
                'donante'              => $_POST['donante'] ?? '',
                'donante_cedula'       => $_POST['donante_cedula'] ?? '',
                'donante_estado_civil' => $_POST['donante_estado_civil'] ?? '',
                'donante_domicilio'    => $_POST['donante_domicilio'] ?? '',
                'donacion_procedencia' => $_POST['donacion_procedencia'] ?? '',
                'valor_bs'             => $_POST['valor_bs'] ?? '',
                'valor_usd'            => $_POST['valor_usd'] ?? '',
                'donacion_fecha'       => $fecha,
            ], $this->getUserId());

            flash('global_msg', 'Datos de la donación guardados. Ya puedes generar el documento.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/detalle/' . $idBien);
    }

    /** Vista imprimible del documento de donación de un bien. */
    public function donacion($id = 0) {
        $bien = Inventario::find((int)$id);
        if (!$bien) {
            flash('global_msg', 'El bien solicitado no existe.', 'danger');
            header('Location: ' . URL_ROOT . '/inventario/index');
            return;
        }
        if (($bien->origen ?? '') !== 'Donación') {
            flash('global_msg', 'Solo los bienes con origen «Donación» llevan documento de donación.', 'danger');
            header('Location: ' . URL_ROOT . '/inventario/detalle/' . (int)$id);
            return;
        }
        if (empty($bien->donante) || empty($bien->donante_cedula)) {
            flash('global_msg', 'Faltan los datos del donante (al menos nombre y cédula) para redactar el documento.', 'warning');
            header('Location: ' . URL_ROOT . '/inventario/detalle/' . (int)$id);
            return;
        }
        $this->view('inventario/donacion_imprimible', [
            'bien'   => $bien,
            'config' => ConfigSistema::getAll(),
        ]);
    }

    // =====================================================================
    //  Acta de Desincorporación por lote (C-5, mig. 077)
    //
    //  El acta lista los bienes que la Alcaldía se va a llevar. Cuando vuelve
    //  firmada y sellada, ese sello ES el aval del retiro: se registra y TODOS
    //  sus bienes pasan a «Retirado» de una vez.
    // =====================================================================

    /** Actas emitidas + bienes desincorporados que todavía no están en ninguna. */
    public function actas() {
        $this->view('inventario/actas', [
            'titulo'     => 'Actas de Desincorporación',
            'actas'      => ActaDesincorporacion::all(),
            'candidatos' => ActaDesincorporacion::candidatos(),
        ]);
    }

    /** Arma el acta con el lote seleccionado y abre el imprimible. */
    public function emitirActa() {
        if (!$this->requireEscritura('/inventario/actas')) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $ids   = (array)($_POST['bienes'] ?? []);
            $_POST = $this->sanitizePost();

            $fecha = trim($_POST['fecha'] ?? '') ?: date('Y-m-d');
            if ($fecha > date('Y-m-d')) throw new Exception('La fecha del acta no puede ser futura.');

            $a = ActaDesincorporacion::emitir($ids, [
                'fecha'       => $fecha,
                'motivo'      => trim($_POST['motivo'] ?? ''),
                'observacion' => trim($_POST['observacion'] ?? ''),
            ], $this->getUserId());

            flash('global_msg', 'Acta N° ' . $a['numero'] . ' emitida con ' . count($ids) . ' bien(es). Imprímela y llévala a la Alcaldía para que la firmen.');
            header('Location: ' . URL_ROOT . '/inventario/acta/' . $a['id']);
            return;
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/actas');
    }

    /** Vista imprimible del acta. */
    public function acta($id = 0) {
        $acta = ActaDesincorporacion::find((int)$id);
        if (!$acta) {
            flash('global_msg', 'El acta solicitada no existe.', 'danger');
            header('Location: ' . URL_ROOT . '/inventario/actas');
            return;
        }
        $this->view('inventario/acta_imprimible', [
            'acta'   => $acta,
            'items'  => ActaDesincorporacion::items((int)$id),
            'config' => ConfigSistema::getAll(),
        ]);
    }

    /**
     * Registra el acta ya firmada y sellada: marca retirados TODOS sus bienes.
     * El escaneado es opcional — a veces vuelve en papel y se digitaliza después,
     * igual que con el BM-1.
     */
    public function registrarActaFirmada() {
        if (!$this->requireEscritura('/inventario/actas')) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $idActa = (int)($_POST['id'] ?? 0);

            $archivo = ['nombre' => null, 'original' => null];
            if (!empty($_FILES['documento']['name'])) {
                $archivo = $this->guardarArchivoBien('documento', 'Acta_Desinc_' . $idActa . '_' . date('Ymd_His'));
            }

            $_POST = $this->sanitizePost();
            $n = ActaDesincorporacion::registrarFirmada($idActa, [
                'fecha_firma'     => trim($_POST['fecha_firma'] ?? ''),
                'recibido_por'    => trim($_POST['recibido_por'] ?? ''),
                'archivo_url'     => $archivo['nombre'],
                'nombre_original' => $archivo['original'],
            ], $this->getUserId());

            flash('global_msg', "Acta registrada. {$n} bien(es) quedaron marcados como retirados por la Alcaldía.");
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/actas');
    }

    /** Anula un acta: sus bienes vuelven a quedar «Por retirar». */
    public function anularActa() {
        if (!$this->requireEscritura('/inventario/actas')) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $_POST = $this->sanitizePost();
            ActaDesincorporacion::anular((int)($_POST['id'] ?? 0), $_POST['motivo'] ?? '', $this->getUserId());
            flash('global_msg', 'Acta anulada. Sus bienes volvieron a quedar por retirar.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/actas');
    }

    // =====================================================================
    //  Retiro por la Alcaldía de un bien dado de baja (B-67)
    // =====================================================================

    /**
     * Marca que la Alcaldía ya vino a llevarse el bien. Hasta entonces
     * figura como "Desincorporado · Por retirar": fuera del inventario
     * activo, pero todavía ocupando espacio en IMATUR.
     */
    /**
     * Desincorpora un bien (B-38): lo saca del inventario activo y lo deja
     * «Por retirar», listo para entrar en un Acta de Desincorporación. Es un
     * movimiento de tipo Baja, así que pasa por la misma autorización de la
     * Coordinación de Bienes que cualquier otro movimiento (B-32/B-64).
     */
    public function desincorporar() {
        if (!$this->requireEscritura()) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $_POST = $this->sanitizePost();

            $autorizador = ActividadInventario::autorizador();
            if (!$autorizador) {
                throw new Exception('No hay un responsable de la Coordinación de Bienes registrado '
                    . '(cargo y departamento configurados en Sistema → Configuración). '
                    . 'Sin ese cargo asignado no se pueden autorizar desincorporaciones.');
            }
            $fecha = trim($_POST['fecha'] ?? '') ?: date('Y-m-d');
            if ($fecha > date('Y-m-d')) throw new Exception('La fecha de la desincorporación no puede ser futura.');

            ActividadInventario::registrarMovimiento([
                'id_inventario'   => (int)($_POST['id'] ?? 0),
                'tipo_movimiento' => ActividadInventario::MOV_BAJA,
                'fecha'           => $fecha,
                'descripcion'     => trim($_POST['motivo'] ?? ''),
                'autorizado_por'  => (int)$autorizador->id,
            ], $this->getUserId());
            flash('global_msg', 'Bien desincorporado. Queda «Por retirar» hasta que la Alcaldía se lo lleve, '
                . 'y ya puede incluirse en un Acta de Desincorporación.');
            header('Location: ' . URL_ROOT . '/inventario/index?ver=baja');
            return;
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/index');
    }

    public function marcarRetirado() {
        if (!$this->requireEscritura('/inventario/index?ver=baja')) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $_POST = $this->sanitizePost();
            $fecha = trim($_POST['fecha_retiro'] ?? '') ?: date('Y-m-d');
            if ($fecha > date('Y-m-d')) throw new Exception('La fecha de retiro no puede ser futura.');
            Inventario::marcarRetirado((int)($_POST['id'] ?? 0), $fecha, $this->getUserId());
            flash('global_msg', 'Registrado: la Alcaldía retiró el bien.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/index?ver=baja');
    }

    // =====================================================================
    //  Suficiencia de bienes por departamento (R-5b · B-63)
    // =====================================================================

    /** Compara los bienes de cada departamento contra la dotación que le corresponde. */
    public function suficiencia() {
        $this->view('inventario/suficiencia', [
            'titulo'        => 'Suficiencia de bienes por departamento',
            'analisis'      => DotacionInventario::analisis(),
            'dotaciones'    => DotacionInventario::all(),
            'departamentos' => Departamento::arbol(),
            'categorias'    => Categoria::all(),
        ]);
    }

    public function guardarDotacion() {
        if (!$this->requireEscritura('/inventario/suficiencia')) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $_POST = $this->sanitizePost();
            DotacionInventario::guardar(
                (int)($_POST['id_departamento'] ?? 0),
                (int)($_POST['id_categoria'] ?? 0),
                $_POST['unidades'] ?? 0,
                trim($_POST['observaciones'] ?? ''),
                $this->getUserId()
            );
            flash('global_msg', 'Dotación del departamento actualizada.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/suficiencia');
    }

    public function eliminarDotacion($id = 0) {
        if (!$this->requireEscritura('/inventario/suficiencia')) return;
        try {
            DotacionInventario::eliminar((int)$id, $this->getUserId());
            flash('global_msg', 'Dotación eliminada. Ese departamento deja de evaluarse en esa categoría.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/suficiencia');
    }

    // =====================================================================
    //  Etiquetas con QR (R-4 · B-14/B-15)
    // =====================================================================

    /**
     * Hoja de etiquetas imprimible. La Alcaldía pega la suya en la
     * inspección; ésta es la de control interno, con el código y un QR que
     * apunta a la hoja de vida del bien para inventariar escaneando.
     * Solo se etiquetan bienes ya codificados: sin N° de orden no hay qué imprimir.
     */
    public function etiquetas() {
        $ids = array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? ''))));
        $todos = Inventario::all();
        $items = array_values(array_filter($todos, function ($i) use ($ids) {
            if (empty($i->codigo_bn)) return false;              // sin código no hay etiqueta
            return empty($ids) || in_array((int)$i->id, $ids, true);
        }));
        $this->view('inventario/etiquetas', [
            'titulo' => 'Etiquetas de bienes',
            'items'  => $items,
        ]);
    }

    // =====================================================================
    //  Mantenimiento preventivo (R-7 · B-56)
    // =====================================================================

    public function planMantenimiento() {
        $this->view('inventario/plan_mantenimiento', [
            'titulo'      => 'Mantenimiento preventivo',
            'planes'      => PlanMantenimiento::all(),
            'inventario'  => Inventario::all(),
            'dias_aviso'  => (int)(ConfigSistema::get('dias_aviso_mantenimiento') ?: 15),
        ]);
    }

    public function guardarPlan() {
        if (!$this->requireEscritura('/inventario/planMantenimiento')) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $_POST = $this->sanitizePost();
            $idBien = (int)($_POST['id_inventario'] ?? 0);
            if (!Inventario::find($idBien)) throw new Exception('El bien indicado no existe.');
            PlanMantenimiento::guardar([
                'id_inventario'    => $idBien,
                'frecuencia_meses' => (int)($_POST['frecuencia_meses'] ?? 6),
                'proxima_fecha'    => trim($_POST['proxima_fecha'] ?? ''),
                'descripcion'      => trim($_POST['descripcion'] ?? ''),
            ], $this->getUserId());
            flash('global_msg', 'Plan de mantenimiento preventivo guardado.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/planMantenimiento');
    }

    public function eliminarPlan($id = 0) {
        if (!$this->requireEscritura('/inventario/planMantenimiento')) return;
        try {
            PlanMantenimiento::delete((int)$id, $this->getUserId());
            flash('global_msg', 'Plan de mantenimiento eliminado.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/planMantenimiento');
    }

    // =====================================================================
    //  Conteo por cambio de gestión (R-8 · B-05/B-48/B-50)
    // =====================================================================

    public function conteos() {
        $this->view('inventario/conteos', [
            'titulo'    => 'Conteos de inventario',
            'conteos'   => ConteoInventario::all(),
            'abierto'   => ConteoInventario::abierto(),
            'empleados' => Empleado::all(),
        ]);
    }

    public function abrirConteo() {
        if (!$this->requireEscritura('/inventario/conteos')) return;
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $_POST = $this->sanitizePost();
            $id = ConteoInventario::abrir([
                'motivo'         => $_POST['motivo'] ?? '',
                'fecha_inicio'   => trim($_POST['fecha_inicio'] ?? ''),
                'id_responsable' => (int)($_POST['id_responsable'] ?? 0),
                'observaciones'  => trim($_POST['observaciones'] ?? ''),
            ], $this->getUserId());
            flash('global_msg', 'Conteo iniciado. Se congeló el estado actual de todos los bienes activos.');
            header('Location: ' . URL_ROOT . '/inventario/verConteo/' . $id);
            return;
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/conteos');
    }

    public function verConteo($id = 0) {
        $conteo = ConteoInventario::find((int)$id);
        if (!$conteo) {
            flash('global_msg', 'El conteo solicitado no existe.', 'danger');
            header('Location: ' . URL_ROOT . '/inventario/conteos');
            return;
        }
        $filtro = in_array($_GET['f'] ?? '', ['pendientes', 'faltantes', 'diferencias'], true) ? $_GET['f'] : '';
        $this->view('inventario/conteo_detalle', [
            'titulo'      => 'Conteo #' . (int)$id,
            'conteo'      => $conteo,
            'detalle'     => ConteoInventario::detalle((int)$id, $filtro),
            'resumen'     => ConteoInventario::resumen((int)$id),
            'ubicaciones' => Ubicacion::all(),
            'filtro'      => $filtro,
        ]);
    }

    public function verificarConteo() {
        if (!$this->requireEscritura('/inventario/conteos')) return;
        $idConteo = (int)($_POST['id_conteo'] ?? 0);
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Solicitud no válida.');
            $_POST = $this->sanitizePost();
            ConteoInventario::verificar($idConteo, (int)($_POST['id_inventario'] ?? 0), [
                'hallado'           => !empty($_POST['hallado']),
                'hallado_ubicacion' => (int)($_POST['hallado_ubicacion'] ?? 0),
                'hallado_condicion' => $_POST['hallado_condicion'] ?? '',
                'observaciones'     => trim($_POST['observaciones'] ?? ''),
            ], $this->getUserId());
            flash('global_msg', 'Verificación registrada.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/verConteo/' . $idConteo);
    }

    public function cerrarConteo($id = 0) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/inventario/verConteo/' . (int)$id); return; }
        if (!$this->requireEscritura('/inventario/conteos')) return;
        try {
            ConteoInventario::cerrar((int)$id, $this->getUserId());
            flash('global_msg', 'Conteo cerrado. Las diferencias deben resolverse con movimientos normales, '
                . 'para que quede rastro de quién y cuándo las corrigió.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/inventario/verConteo/' . (int)$id);
    }

    /** Acta imprimible del conteo. */
    public function actaConteo($id = 0) {
        $conteo = ConteoInventario::find((int)$id);
        if (!$conteo) {
            flash('global_msg', 'El conteo solicitado no existe.', 'danger');
            header('Location: ' . URL_ROOT . '/inventario/conteos');
            return;
        }
        $this->view('inventario/conteo_acta', [
            'titulo'  => 'Acta de conteo #' . (int)$id,
            'conteo'  => $conteo,
            'resumen' => ConteoInventario::resumen((int)$id),
            'detalle' => ConteoInventario::detalle((int)$id, 'diferencias'),
        ]);
    }

    // =====================================================================
    //  Helpers
    // =====================================================================

    /**
     * Guarda un archivo del módulo en storage/uploads/bienes/ (fuera del web
     * root). Valida extensión Y MIME real, igual que en RRHH.
     * @return array{nombre:string, original:string}
     */
    private function guardarArchivoBien(string $campo, string $prefijo,
                                        array $permitidas = ['pdf','jpg','jpeg','png']): array {
        if (empty($_FILES[$campo]['name']) || ($_FILES[$campo]['error'] ?? 1) !== UPLOAD_ERR_OK) {
            throw new Exception('Debes seleccionar un archivo válido.');
        }
        if ($_FILES[$campo]['size'] > 5 * 1024 * 1024) {
            throw new Exception('El archivo no puede superar los 5 MB.');
        }
        $original = $_FILES[$campo]['name'];
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, $permitidas, true)) {
            throw new Exception('Formato no permitido. Se admite: ' . strtoupper(implode(', ', $permitidas)) . '.');
        }
        $mimesOk = [
            'pdf'  => ['application/pdf'],
            'jpg'  => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
            'png'  => ['image/png'],
        ];
        $mimeReal = function_exists('mime_content_type') ? @mime_content_type($_FILES[$campo]['tmp_name']) : null;
        if ($mimeReal && !in_array($mimeReal, $mimesOk[$ext] ?? [], true)) {
            throw new Exception('El contenido del archivo no coincide con su extensión.');
        }

        $dir = dirname(dirname(__DIR__)) . '/storage/uploads/bienes/';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new Exception('No se pudo preparar la carpeta de archivos.');
        }
        $nombre = preg_replace('/[^A-Za-z0-9_\-]/', '', $prefijo) . '_' . time() . '.' . $ext;
        if (!move_uploaded_file($_FILES[$campo]['tmp_name'], $dir . $nombre)) {
            throw new Exception('No se pudo guardar el archivo.');
        }
        return ['nombre' => $nombre, 'original' => $original];
    }

    /** Vuelve al listado con un mensaje de error de validación. */
    private function volverConError(string $msg): void {
        flash('global_msg', $msg, 'danger');
        header('Location: ' . URL_ROOT . '/inventario/index');
    }
}
