<?php
/**
 * Clase Database: Conexión Base usando PDO para PostgreSQL
 * Se ha eliminado la persistencia para evitar fugas de estado en transacciones.
 */
class Database {
    private $dbh; // Database Handler
    private $stmt;
    private $error;

    public function __construct($pdoInstance = null) {
        if ($pdoInstance) {
            $this->dbh = $pdoInstance;
            return;
        }

        try {
            $this->dbh = self::abrir();
            // Misma zona que PHP (APP_TIMEZONE): NOW()/CURRENT_DATE en hora de Venezuela, no UTC.
            $this->dbh->exec('SET TIME ZONE ' . $this->dbh->quote(defined('APP_TIMEZONE') ? APP_TIMEZONE : 'America/Caracas'));
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            // Registrar el detalle en el log; NO exponerlo (puede filtrar host/credenciales/versión).
            error_log('[SIGTUR] Error de conexión a BD: ' . $this->error);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, 'Error de conexión con la base de datos.' . PHP_EOL);
            } else {
                if (!headers_sent()) http_response_code(500);
                echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
                   . '<meta name="viewport" content="width=device-width, initial-scale=1">'
                   . '<title>Sin conexión - SIGTUR-IMATUR</title></head><body>'
                   . '<div style="font-family:system-ui,Segoe UI,sans-serif;max-width:480px;margin:12vh auto;text-align:center;color:#334155;padding:0 1rem;">'
                   . '<h1 style="font-size:1.4rem;margin-bottom:.5rem;">Sin conexión con el sistema</h1>'
                   . '<p>Error de conexión con la base de datos. Intente más tarde; si el problema persiste, contacte al administrador.</p>'
                   . '</div></body></html>';
            }
            exit(1);
        }
    }

    /** Abre la conexión PDO. Lanza PDOException si el servidor no responde. */
    private static function abrir(): PDO {
        $dsn = 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME;
        return new PDO($dsn, DB_USER, DB_PASS, array(
            // PERSISTENCIA DESACTIVADA: Evita que múltiples objetos compartan estado transaccional inadvertidamente.
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ
        ));
    }

    /**
     * Comprueba que la base de datos responde; si no, lanza PDOException.
     * El constructor corta la petición cuando no hay conexión: quien quiera dar
     * su propio aviso (el acceso) llama a esto antes.
     */
    public static function probar(): void {
        self::abrir();
    }

    /**
     * Acceso al controlador PDO interno para compartirlo entre modelos.
     */
    public function getHandler() {
        return $this->dbh;
    }

    /**
     * Conexión compartida DENTRO del mismo request (se descarta al terminar;
     * no es una conexión persistente de PDO). Abrir una conexión cuesta ~45 ms,
     * la consulta menos de 1 ms: el middleware del Router hace dos lecturas
     * sueltas por request (estado de la cuenta y mapa RBAC) y no tiene sentido
     * pagar dos conexiones por ellas.
     *
     * Úsese SOLO para lecturas sueltas sin transacción. Todo lo que abra una
     * transacción debe seguir usando `new Database()`, para no compartir estado
     * transaccional entre partes del código que no se conocen entre sí.
     */
    private static ?Database $compartida = null;
    public static function compartida(): Database {
        if (self::$compartida === null) self::$compartida = new Database();
        return self::$compartida;
    }

    // Preparar la consulta
    public function query($sql) {
        $this->stmt = $this->dbh->prepare($sql);
    }

    // Vincular valores (bind)
    public function bind($param, $value, $type = null) {
        if (is_null($type)) {
            switch (true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }
        $this->stmt->bindValue($param, $value, $type);
    }

    // Ejecutar la consulta preparada
    public function execute() {
        return $this->stmt->execute();
    }

    // Obtener el conjunto de resultados como array de objetos
    public function resultSet() {
        $this->execute();
        return $this->stmt->fetchAll();
    }

    // Obtener un único registro
    public function single() {
        $this->execute();
        return $this->stmt->fetch();
    }

    // Obtener el número de filas afectadas
    public function rowCount() {
        return $this->stmt->rowCount();
    }

    // Transacciones
    public function beginTransaction() {
        return $this->dbh->beginTransaction();
    }

    /**
     * Finalizar transacción (Commit)
     * @return bool True si tuvo éxito, False de lo contrario.
     */
    public function endTransaction() {
        if ($this->dbh->inTransaction()) {
            return $this->dbh->commit();
        }
        return false;
    }

    public function cancelTransaction() {
        if ($this->dbh->inTransaction()) {
            return $this->dbh->rollBack();
        }
        return false;
    }

    public function inTransaction() {
        return $this->dbh->inTransaction();
    }
}
