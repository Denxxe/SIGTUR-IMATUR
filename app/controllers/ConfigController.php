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
            'titulo' => 'Configuración Institucional',
            'config' => $config,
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

        header('Location: ' . URL_ROOT . '/config/index');
        exit;
    }
}
