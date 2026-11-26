<?php
class ConfigSistema extends Model {

    /** RIF oficial por defecto (fallback si la clave no está en BD). */
    const RIF_DEFAULT = 'G-20008498-7';

    /**
     * Logos del membrete institucional — FUENTE ÚNICA.
     *
     * ⚠️ Ojo con los nombres de archivo: `Logo.png` **es el logo de IMATUR**,
     * pese a que todo el sistema lo venía usando como si fuera el de la
     * Alcaldía. El de la Alcaldía es `NR2.png` («ALCALDÍA DE CUMANÁ»), que
     * hasta 2026-09-14 no se usaba en ningún membrete: por eso los documentos
     * salían con el mismo logo repetido a izquierda y derecha.
     *
     * No volver a escribir estas rutas a mano en vistas ni exportadores.
     *
     * `membrete_*.png` son copias de esos dos **recortadas al contenido**
     * (2026-10-13): `NR2.png` traía ~30% de margen blanco y el de IMATUR un
     * margen transparente distinto, así que a igual alto el de la Alcaldía
     * salía visiblemente más chico. Si cambia un logo, recortarlo igual.
     */
    const LOGO_ALCALDIA = 'membrete_alcaldia.png';
    const LOGO_IMATUR   = 'membrete_imatur.png';

    /** Alto único (px) de los logos en todo membrete impreso — PHP y JS. */
    const ALTO_LOGO_MEMBRETE = 84;

    /** URL pública del logo de la Alcaldía (para <img> y para el JS). */
    public static function urlLogoAlcaldia(): string {
        return URL_ROOT . '/public/assets/images/' . self::LOGO_ALCALDIA;
    }

    /** URL pública del logo de IMATUR. */
    public static function urlLogoImatur(): string {
        return URL_ROOT . '/public/assets/images/' . self::LOGO_IMATUR;
    }

    /** Ruta en disco del logo de la Alcaldía (para los exportadores XLSX/PDF). */
    public static function rutaLogoAlcaldia(): string {
        return APP_ROOT . '/public/assets/images/' . self::LOGO_ALCALDIA;
    }

    /** Ruta en disco del logo de IMATUR. */
    public static function rutaLogoImatur(): string {
        return APP_ROOT . '/public/assets/images/' . self::LOGO_IMATUR;
    }

    /**
     * RIF institucional (fuente única). Lee la clave `rif_institucional` de
     * configuracion_sistema; si está vacía o no existe, usa RIF_DEFAULT.
     */
    public static function rif(): string {
        $v = trim(self::get('rif_institucional'));
        return $v !== '' ? $v : self::RIF_DEFAULT;
    }

    public static function getAll(): array {
        $db = new Database();
        $db->query("SELECT clave, valor, descripcion FROM configuracion_sistema ORDER BY id ASC");
        $rows = $db->resultSet();
        $result = [];
        foreach ($rows as $row) {
            $result[$row->clave] = ['valor' => $row->valor ?? '', 'descripcion' => $row->descripcion ?? ''];
        }
        return $result;
    }

    public static function get(string $clave): string {
        $db = new Database();
        $db->query("SELECT valor FROM configuracion_sistema WHERE clave = :clave");
        $db->bind(':clave', $clave);
        $row = $db->single();
        return $row ? ($row->valor ?? '') : '';
    }

    /**
     * Cambia un valor y lo deja en la bitácora (RN-G02). Por aquí pasan los datos que salen en
     * documentos oficiales (firmante, RIF, resolución), los parámetros de nómina y la
     * codificación de bienes: un cambio sin rastro no se podría explicar después. Si el valor
     * no cambió no se escribe nada, para que guardar un formulario entero no llene la bitácora.
     */
    public static function set(string $clave, string $valor, int $userId): bool {
        $db = new Database();
        $db->query("SELECT id, valor FROM configuracion_sistema WHERE clave = :clave");
        $db->bind(':clave', $clave);
        $previo = $db->single();
        if (!$previo) return false;
        if ((string)($previo->valor ?? '') === $valor) return true;

        $db->query("UPDATE configuracion_sistema
                    SET valor = :valor, updated_at = NOW(), updated_by = :uid
                    WHERE clave = :clave");
        $db->bind(':clave', $clave);
        $db->bind(':valor', $valor);
        $db->bind(':uid', $userId);
        $ok = $db->execute();

        try {
            AuditLog::log('configuracion_sistema', 'UPDATE', (int)$previo->id,
                [$clave => $previo->valor], [$clave => $valor], $userId);
        } catch (Exception $e) {
            error_log('[SIGTUR] Auditoría de configuración (' . $clave . '): ' . $e->getMessage());
        }
        return $ok;
    }

    /**
     * Genera el siguiente número de oficio (ej: "007/2026").
     * Acepta un parámetro $modulo para usar correlativas independientes por módulo.
     * Reinicia automáticamente el correlativo si cambia el año.
     */
    public static function generarNumeroOficio(string $modulo = 'ruta'): string {
        $claveCorr = 'correlativo_oficio_' . $modulo;
        $claveAnio = 'ano_correlativo_'    . $modulo;
        $anioActual = (int)date('Y');

        $db = new Database();
        $db->beginTransaction();
        try {
            // Leer año guardado con bloqueo para evitar race condition
            $db->query("SELECT valor FROM configuracion_sistema WHERE clave = :clave FOR UPDATE");
            $db->bind(':clave', $claveAnio);
            $rowAnio      = $db->single();
            $anioGuardado = (int)(($rowAnio->valor ?? '') ?: $anioActual);

            if ($anioActual !== $anioGuardado) {
                // Año nuevo: reiniciar correlativo a 0 y actualizar año
                $db->query("UPDATE configuracion_sistema SET valor = '0' WHERE clave = :clave");
                $db->bind(':clave', $claveCorr);
                $db->execute();

                $db->query("UPDATE configuracion_sistema SET valor = :ano WHERE clave = :clave");
                $db->bind(':ano', (string)$anioActual);
                $db->bind(':clave', $claveAnio);
                $db->execute();
            }

            // Incremento atómico: UPDATE + RETURNING en una sola operación
            $db->query("UPDATE configuracion_sistema
                        SET valor = (CAST(valor AS INTEGER) + 1)::TEXT
                        WHERE clave = :clave
                        RETURNING CAST(valor AS INTEGER) AS nuevo");
            $db->bind(':clave', $claveCorr);
            $row = $db->single();
            $correlativo = (int)($row->nuevo ?? 1);

            $db->endTransaction();
        } catch (\Exception $e) {
            $db->cancelTransaction();
            throw $e;
        }

        return str_pad($correlativo, 3, '0', STR_PAD_LEFT) . '/' . $anioActual;
    }
}
