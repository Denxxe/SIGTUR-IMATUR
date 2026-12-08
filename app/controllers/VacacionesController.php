<?php
/**
 * VacacionesController — gestión de vacaciones (R-8 / 3A).
 * RBAC: rol 2 (RRHH) + admin '*' vía permisos_rol (mig.045).
 * El cálculo de días/saldo vive en el modelo Vacacion; el cobro/liquidación
 * NO entra aquí (pendiente de formatos de nómina, 3B).
 */
class VacacionesController extends Controller {

    /** Resumen de saldos de todo el personal activo. */
    public function index() {
        $filas = [];
        $sinVerificar = 0;
        // Una sola consulta para lo disfrutado de todos (antes era una por empleado).
        $disfrutados = Vacacion::disfrutadoPorEmpleado();
        foreach (Empleado::all() as $e) {
            $disf = $disfrutados[(int)$e->id] ?? 0;
            $ok   = Vacacion::saldoVerificado($e);
            if (!$ok) $sinVerificar++;
            $filas[] = [
                'emp'         => $e,
                'anios'       => Vacacion::aniosServicio($e),
                'derechoAnio' => Vacacion::derechoAnioActual($e),
                'acumulado'   => Vacacion::derechoAcumulado($e),
                'disfrutado'  => $disf,
                'saldo'       => Vacacion::saldo($e, $disf),
                'verificado'  => $ok,
            ];
        }
        $this->view('vacaciones/index', [
            'titulo'        => 'Vacaciones',
            'filas'         => $filas,
            'sinVerificar'  => $sinVerificar,
            'totalFeriados' => count(Feriado::all()),
        ]);
    }

    /** Detalle por empleado: saldo, ajuste inicial y períodos. */
    public function empleado($id) {
        $e = Empleado::find((int)$id);
        if (!$e) {
            flash('global_msg', 'Empleado no encontrado.', 'danger');
            header('Location: ' . URL_ROOT . '/vacaciones/index');
            return;
        }
        $this->view('vacaciones/empleado', [
            'titulo'      => 'Vacaciones — ' . trim(($e->nombre ?? '') . ' ' . ($e->apellido ?? '')),
            'emp'         => $e,
            'anios'       => Vacacion::aniosServicio($e),
            'derechoAnio' => Vacacion::derechoAnioActual($e),
            'acumulado'   => Vacacion::derechoAcumulado($e),
            'ajuste'      => (int)($e->vacaciones_ajuste_dias ?? 0),
            'disfrutado'  => Vacacion::totalDisfrutado((int)$e->id),
            'saldo'       => Vacacion::saldo($e),
            'verificado'  => Vacacion::saldoVerificado($e),
            'periodos'    => Vacacion::porEmpleado((int)$e->id),
        ]);
    }

    /** Registra un período (Pendiente). Calcula días hábiles del rango. */
    public function registrar() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/vacaciones/index'); return; }
        $_POST = $this->sanitizePost();
        $idEmp = (int)($_POST['id_empleado'] ?? 0);
        try {
            $emp = Empleado::find($idEmp);
            if (!$emp) throw new Exception('Empleado no válido.');
            if (!Vacacion::saldoVerificado($emp)) {
                throw new Exception('Antes de registrar vacaciones, cargue los días que este trabajador ya disfrutó antes del sistema (ajuste de saldo inicial; ponga 0 si no disfrutó ninguno). Sin eso su saldo no es real.');
            }
            $ini = trim($_POST['fecha_inicio'] ?? '');
            $fin = trim($_POST['fecha_fin'] ?? '');
            if ($ini === '' || $fin === '') throw new Exception('Indica las fechas de inicio y fin.');
            if ($fin < $ini) throw new Exception('La fecha de fin no puede ser anterior a la de inicio.');
            if ($choque = Vacacion::choqueAusencia($idEmp, $ini, $fin)) {
                throw new Exception('Ese período se cruza con ' . $choque . '.');
            }
            $dias = Vacacion::diasHabiles($ini, $fin);
            if ($dias < 1) throw new Exception('El período no contiene días hábiles (solo fines de semana o feriados).');
            $saldo = Vacacion::saldo($emp);
            $obs   = trim($_POST['observaciones'] ?? '') ?: null;
            $anio  = (int)date('Y', strtotime($ini));
            if (!Vacacion::crear($idEmp, $anio, $ini, $fin, $dias, $obs, $this->getUserId())) {
                throw new Exception('No se pudo registrar el período.');
            }
            $msg = "Período registrado: {$dias} día(s) hábil(es).";
            if ($dias > $saldo) {
                flash('global_msg', $msg . " Aviso: excede el saldo disponible ({$saldo} día(s)).", 'warning');
            } else {
                flash('global_msg', $msg);
            }
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/vacaciones/empleado/' . $idEmp);
    }

    /** Cambia el estado de un período (aprobar/rechazar/curso/completar). */
    public function cambiarEstado() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/vacaciones/index'); return; }
        $_POST = $this->sanitizePost();
        $id    = (int)($_POST['id'] ?? 0);
        $idEmp = (int)($_POST['id_empleado'] ?? 0);
        $estado = $_POST['estado'] ?? '';
        try {
            if (!Vacacion::cambiarEstado($id, $estado, $this->getUserId())) throw new Exception('Estado no válido.');
            flash('global_msg', 'Estado actualizado a ' . $estado . '.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/vacaciones/empleado/' . $idEmp);
    }

    /** Guarda el ajuste de saldo inicial (días disfrutados antes del sistema). */
    public function guardarAjuste() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/vacaciones/index'); return; }
        $_POST = $this->sanitizePost();
        $idEmp = (int)($_POST['id_empleado'] ?? 0);
        $crudo = trim((string)($_POST['ajuste'] ?? ''));
        try {
            $emp = Empleado::find($idEmp);
            if (!$emp) throw new Exception('Empleado no válido.');
            if (!ctype_digit($crudo)) {
                throw new Exception('Indique los días ya disfrutados como un número entero (0 si no disfrutó ninguno).');
            }
            $dias = (int)$crudo;
            $acum = Vacacion::derechoAcumulado($emp);
            if ($dias > $acum) {
                throw new Exception("No puede haber disfrutado {$dias} días: con su antigüedad solo ha generado {$acum}.");
            }
            Vacacion::guardarAjusteInicial($emp, $dias, $this->getUserId());
            flash('global_msg', 'Días disfrutados antes del sistema guardados: el saldo ya es verificable.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/vacaciones/empleado/' . $idEmp);
    }

    public function eliminar($id) {
        $periodo = Vacacion::find((int)$id);
        $idEmp = (int)($periodo->id_empleado ?? 0);
        try {
            if (!Vacacion::eliminar((int)$id, $this->getUserId())) throw new Exception('No se pudo eliminar.');
            flash('global_msg', 'Período eliminado.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/vacaciones/empleado/' . $idEmp);
    }

    // ── Calendario de feriados (afecta el conteo de días hábiles) ─────────────
    public function feriados() {
        $this->view('vacaciones/feriados', [
            'titulo'      => 'Feriados',
            'feriados'    => Feriado::all(),
            // Años próximos sin Carnaval/Semana Santa cargados: su ausencia no
            // produce ningún error, solo días de vacaciones mal descontados,
            // así que hay que avisarlo antes de que ocurra.
            'aniosFaltan' => Feriado::aniosSinMovibles(3),
        ]);
    }

    /** Calcula y carga Carnaval y Semana Santa de un año (idempotente). */
    public function generarFeriados() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/vacaciones/feriados'); return; }
        $_POST = $this->sanitizePost();
        try {
            $anio = (int)($_POST['anio'] ?? 0);
            if ($anio < 2000 || $anio > 2100) throw new Exception('Indica un año entre 2000 y 2100.');

            $r = Feriado::generarAnio($anio, $this->getUserId());

            if ($r['creados'] === 0) {
                flash('global_msg', "Los feriados movibles de $anio ya estaban cargados.", 'info');
            } else {
                flash('global_msg', "Se cargaron {$r['creados']} feriados movibles de $anio"
                    . ($r['existentes'] > 0 ? " ({$r['existentes']} ya existían)." : '.'));
            }
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/vacaciones/feriados');
    }

    public function agregarFeriado() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/vacaciones/feriados'); return; }
        $_POST = $this->sanitizePost();
        try {
            $fecha  = trim($_POST['fecha'] ?? '');
            $nombre = trim($_POST['nombre'] ?? '');
            $rec    = !empty($_POST['recurrente']);
            if ($fecha === '' || $nombre === '') throw new Exception('Indica la fecha y el nombre del feriado.');
            Feriado::crear($fecha, $nombre, $rec, $this->getUserId());
            flash('global_msg', 'Feriado agregado.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/vacaciones/feriados');
    }

    public function editarFeriado($id = null) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . URL_ROOT . '/vacaciones/feriados'); return; }
        $_POST = $this->sanitizePost();
        try {
            $fecha  = trim($_POST['fecha'] ?? '');
            $nombre = trim($_POST['nombre'] ?? '');
            $rec    = !empty($_POST['recurrente']);
            if ($fecha === '' || $nombre === '') throw new Exception('Indica la fecha y el nombre del feriado.');
            $d = \DateTime::createFromFormat('Y-m-d', $fecha);
            if (!$d || $d->format('Y-m-d') !== $fecha) throw new Exception('La fecha no es válida.');
            Feriado::actualizar((int)$id, $fecha, $nombre, $rec, $this->getUserId());
            flash('global_msg', 'Feriado actualizado.');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/vacaciones/feriados');
    }

    public function eliminarFeriado($id) {
        try {
            Feriado::eliminar((int)$id, $this->getUserId());
            flash('global_msg', 'Feriado eliminado.', 'warning');
        } catch (Exception $e) {
            flash('global_msg', $e->getMessage(), 'danger');
        }
        header('Location: ' . URL_ROOT . '/vacaciones/feriados');
    }
}
