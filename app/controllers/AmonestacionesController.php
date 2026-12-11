<?php
/**
 * Controlador AmonestacionesController — faltas injustificadas y amonestaciones (R-9).
 */
class AmonestacionesController extends Controller {

    public function index() {
        $data = [
            'titulo'    => 'Faltas y Amonestaciones',
            'roster'    => Amonestacion::roster(),
            'empleados' => Empleado::all(),
            'limite'    => Amonestacion::limiteDespido(),
        ];
        $this->view('amonestaciones/index', $data);
    }

    /** Detalle por empleado: faltas y amonestaciones registradas. */
    public function empleado($id) {
        $empleado = Empleado::find($id);
        if (!$empleado) {
            flash('global_msg', 'El empleado solicitado no existe.', 'danger');
            header('Location: ' . URL_ROOT . '/amonestaciones/index');
            return;
        }
        $data = [
            'titulo'         => 'Faltas y Amonestaciones: ' . $empleado->nombre . ' ' . $empleado->apellido,
            'empleado'       => $empleado,
            'faltas'         => Falta::porEmpleado($id),
            'amonestaciones' => Amonestacion::porEmpleado($id),
            'limite'         => Amonestacion::limiteDespido(),
        ];
        $this->view('amonestaciones/detalle', $data);
    }

    public function registrarFalta() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        $_POST = $this->sanitizePost();
        $idEmpleado = (int)($_POST['id_empleado'] ?? 0);
        try {
            Falta::save($_POST, $this->getUserId());
            flash('global_msg', 'Falta registrada.');
        } catch (Exception $e) {
            flash('global_msg', 'No se pudo registrar la falta: ' . $e->getMessage(), 'danger');
        }
        $this->volver($idEmpleado);
    }

    public function registrarAmonestacion() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        $_POST = $this->sanitizePost();
        $idEmpleado = (int)($_POST['id_empleado'] ?? 0);
        try {
            Amonestacion::save($_POST, $this->getUserId());
            flash('global_msg', 'Amonestación registrada.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', 'No se pudo registrar la amonestación: ' . $e->getMessage(), 'danger');
        }
        $this->volver($idEmpleado);
    }

    /** Genera una amonestación a partir de una falta existente (escalado, 3E). */
    public function amonestarDesdeFalta() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        $_POST = $this->sanitizePost();
        $idEmpleado = (int)($_POST['id_empleado'] ?? 0);
        $idFalta    = (int)($_POST['id_falta'] ?? 0);
        try {
            $falta = Falta::find($idFalta);
            if (!$falta || !$falta->is_active) throw new Exception('La falta no existe o ya fue anulada.');
            // El empleado es el de la falta, no el que viaja en el formulario.
            $idEmpleado = (int)$falta->id_empleado;
            if ($previa = Amonestacion::activaDesdeFalta($idFalta)) {
                throw new Exception('esta falta ya generó la amonestación del '
                    . date('d/m/Y', strtotime($previa->fecha)) . '. Una falta se escala una sola vez.');
            }
            $motivo = 'Originada por falta del ' . date('d/m/Y', strtotime($falta->fecha))
                    . ' (' . ($falta->tipo ?? 'falta') . ')'
                    . (!empty($falta->motivo) ? ': ' . $falta->motivo : '');
            Amonestacion::save([
                'id_empleado'     => $idEmpleado,
                'fecha'           => date('Y-m-d'),
                'motivo'          => $motivo,
                'id_falta_origen' => $idFalta,
                // El literal del art. 79 LOTTT lo elige RRHH en el modal; si no, el sugerido por el tipo de falta.
                'articulo'        => $_POST['articulo'] ?? (Amonestacion::FUNDAMENTO_POR_FALTA[$falta->tipo ?? ''] ?? ''),
            ], $this->getUserId());
            flash('global_msg', 'Amonestación generada a partir de la falta.');
        } catch (Exception $e) {
            flash('global_msg', 'No se pudo generar la amonestación: ' . $e->getMessage(), 'danger');
        }
        $this->volver($idEmpleado);
    }

    public function eliminarFalta($id, $idEmpleado = 0) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->volver($idEmpleado); return; }
        $_POST = $this->sanitizePost();
        try {
            $motivo = trim($_POST['motivo_anulacion'] ?? '');
            if ($motivo === '') throw new Exception("Debe indicar el motivo de la anulación.");
            Falta::delete($id, $this->getUserId(), $motivo);
            flash('global_msg', 'Falta anulada.', 'warning');
        } catch (Exception $e) { flash('global_msg', 'No se pudo anular: ' . $e->getMessage(), 'danger'); }
        $this->volver($idEmpleado);
    }

    public function eliminarAmonestacion($id, $idEmpleado = 0) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->volver($idEmpleado); return; }
        $_POST = $this->sanitizePost();
        try {
            $motivo = trim($_POST['motivo_anulacion'] ?? '');
            if ($motivo === '') throw new Exception("Debe indicar el motivo de la anulación.");
            Amonestacion::delete($id, $this->getUserId(), $motivo);
            flash('global_msg', 'Amonestación anulada.', 'warning');
        } catch (Exception $e) { flash('global_msg', 'No se pudo anular: ' . $e->getMessage(), 'danger'); }
        $this->volver($idEmpleado);
    }

    /**
     * Acta de Amonestación imprimible (PDF desde el navegador), con el
     * fundamento legal de la LOTTT (pre-defensa 2026-12-09). La primera vez
     * le asigna su número AMON-NNN/AAAA.
     */
    public function acta($id) {
        try {
            $a = Amonestacion::find((int)$id);
            if (!$a) throw new Exception('La amonestación no existe.');
            $empleado = Empleado::find((int)$a->id_empleado);
            if (!$empleado) throw new Exception('El empleado de la amonestación no existe.');
            if ($a->is_active && empty($a->numero)) {
                Amonestacion::asegurarNumero((int)$a->id, $this->getUserId());
                $a = Amonestacion::find((int)$a->id);
            }
            $activas = Amonestacion::porEmpleado((int)$a->id_empleado);
            // Lugar de esta amonestación entre las activas del trabajador (la 1.ª es la más antigua).
            $orden = 0;
            foreach (array_reverse($activas) as $n => $x) if ((int)$x->id === (int)$a->id) $orden = $n + 1;
            $this->view('amonestaciones/acta', [
                'amonestacion' => $a,
                'empleado'     => $empleado,
                'falta'        => !empty($a->id_falta_origen) ? Falta::find((int)$a->id_falta_origen) : null,
                'activas'      => count($activas),
                'orden'        => $orden,
                'limite'       => Amonestacion::limiteDespido(),
                'config'       => ConfigSistema::getAll(),
            ]);
        } catch (Exception $e) {
            flash('global_msg', 'No se pudo generar el acta: ' . $e->getMessage(), 'danger');
            header('Location: ' . URL_ROOT . '/amonestaciones/index');
        }
    }

    /** Vuelve al detalle del empleado si se conoce, si no al roster. */
    private function volver($idEmpleado) {
        if ($idEmpleado > 0) {
            header('Location: ' . URL_ROOT . '/amonestaciones/empleado/' . $idEmpleado);
        } else {
            header('Location: ' . URL_ROOT . '/amonestaciones/index');
        }
    }
}
