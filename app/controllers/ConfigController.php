<?php
class ConfigController extends Controller {


    public function index() {
        $this->requireModulo('ConfigController');
        try {
            $config = ConfigSistema::getAll();
        } catch (Exception $e) {
            $config = [];
            flash('global_msg', 'Error al cargar configuración: ' . $e->getMessage(), 'danger');
        }
        $data = [
            'titulo'        => 'Configuración Institucional',
            'config'        => $config,
            // Para elegir quién autoriza los movimientos de bienes (mig. 063).
            'departamentos' => Departamento::all(),
            'cargos'        => Cargo::all(),
        ];
        $this->view('config/index', $data);
    }

    public function store() {
        $this->requireModulo('ConfigController');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . URL_ROOT . '/config/index');
            exit;
        }

        $userId  = $this->getUserId();
        $updated = 0;

        try {
            // Parámetros numéricos con reglas (mig. 093): validar antes de guardar nada.
            $enteros = ['amonestaciones_limite_despido' => [1, 10],
                        'talleres_edad_libre_min' => [0, 17], 'talleres_edad_libre_max' => [1, 17]];
            foreach ($enteros as $clave => [$min, $max]) {
                if (!isset($_POST[$clave])) continue;
                $v = trim($_POST[$clave]);
                if (!ctype_digit($v) || (int)$v < $min || (int)$v > $max) {
                    throw new Exception("El valor de «{$clave}» debe ser un entero entre {$min} y {$max}.");
                }
            }
            // Correlativos de documentos: enteros >= 0 (el próximo documento usa valor + 1).
            foreach ($_POST as $clave => $v) {
                if (is_string($clave) && str_starts_with($clave, 'correlativo_oficio')
                    && !ctype_digit(trim((string)$v))) {
                    throw new Exception("El correlativo «{$clave}» debe ser un número entero (0 o más).");
                }
            }
            // Autorizador de movimientos de bienes: un departamento y un cargo que existan.
            if (isset($_POST['bienes_depto_autoriza']) && !Departamento::find((int)$_POST['bienes_depto_autoriza'])) {
                throw new Exception('Elija un departamento válido para autorizar los movimientos de bienes.');
            }
            if (isset($_POST['bienes_cargo_autoriza']) && !Cargo::find((int)$_POST['bienes_cargo_autoriza'])) {
                throw new Exception('Elija un cargo válido para autorizar los movimientos de bienes.');
            }
            // Rangos del CMI (mig. 099): porcentajes 0-100 y sin cruzarse según la dirección.
            foreach (Cmi::definiciones() as $cod => $def) {
                if ($def['dir'] === null) continue;
                $kd = "cmi_{$cod}_deseable"; $kp = "cmi_{$cod}_peligro";
                if (!isset($_POST[$kd], $_POST[$kp])) continue;
                foreach ([$kd, $kp] as $k) {
                    $v = str_replace(',', '.', trim($_POST[$k]));
                    if (!is_numeric($v) || (float)$v < 0 || (float)$v > 100) {
                        throw new Exception("«{$def['nombre']}»: los rangos deben ser porcentajes entre 0 y 100.");
                    }
                    $_POST[$k] = (string)(float)$v;
                }
                $d = (float)$_POST[$kd]; $p = (float)$_POST[$kp];
                if ($def['dir'] === Indicador::ALTO && $p > $d) {
                    throw new Exception("«{$def['nombre']}»: el límite de peligro ({$p} %) no puede ser mayor que el deseable ({$d} %).");
                }
                if ($def['dir'] === Indicador::BAJO && $p < $d) {
                    throw new Exception("«{$def['nombre']}»: el límite de peligro ({$p} %) no puede ser menor que el deseable ({$d} %).");
                }
            }
            if (isset($_POST['talleres_edad_libre_min'], $_POST['talleres_edad_libre_max'])
                && (int)$_POST['talleres_edad_libre_max'] < (int)$_POST['talleres_edad_libre_min']) {
                throw new Exception('La edad máxima sin cédula no puede ser menor que la mínima.');
            }

            $config = ConfigSistema::getAll();
            foreach ($config as $clave => $info) {
                if (isset($_POST[$clave])) {
                    $valor = trim($_POST[$clave]);
                    ConfigSistema::set($clave, $valor, $userId);
                    $updated++;
                }
            }
            flash('global_msg', "Configuración actualizada ({$updated} valores guardados).");
        } catch (Exception $e) {
            flash('global_msg', 'Error al guardar configuración: ' . $e->getMessage(), 'danger');
        }

        // Volver a la sección que se estaba editando (la vista la abre por el #).
        $seccion = preg_replace('/[^a-z]/', '', (string)($_POST['_seccion'] ?? ''));
        header('Location: ' . URL_ROOT . '/config/index' . ($seccion !== '' ? '#' . $seccion : ''));
        exit;
    }
}
