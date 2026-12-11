<?php
/**
 * Documento — piezas comunes de todo documento imprimible (2026-12-11).
 *
 * Al revisar los documentos uno junto al otro salían distintos en lo que debe
 * ser igual en todos: el firmante aparecía como «Maria», «Maria Maza» o «MARÍA
 * DE LOS ANGELES MAZA MÁRQUEZ» según el documento; la dirección del pie tenía
 * dos redacciones (una escrita a mano en 5 vistas); la cédula salía como
 * «7193356» y el trato era siempre «el/la ciudadano(a)». Aquí vive la única
 * versión de cada pieza. Las vistas incluyen `inc/doc_firma.php` y
 * `inc/doc_pie.php` en lugar de escribirlas.
 */
class Documento {

    /** Quien firma por la institución, según /config (Institución → Firmante). */
    public static function firmante(): array {
        $c = fn($k) => trim(ConfigSistema::get($k));
        $nombre = $c('director_nombre_completo')
            ?: trim($c('director_nombre') . ' ' . $c('director_apellido'));
        return [
            'nombre'     => $nombre !== '' ? $nombre : 'Presidencia de IMATUR',
            'cargo'      => $c('director_cargo') ?: 'Presidente(a)',
            'cedula'     => $c('director_cedula'),
            'resolucion' => self::resolucion(),
        ];
    }

    /** «Resolución N° 32 de fecha 05/09/2025, publicada en Gaceta Municipal Extraordinaria N° 87 de fecha 05/09/2025». */
    public static function resolucion(): string {
        $c = fn($k) => trim(ConfigSistema::get($k));
        if ($c('resolucion_numero') === '') return '';
        $t = 'Resolución N° ' . $c('resolucion_numero');
        if ($c('resolucion_fecha') !== '') $t .= ' de fecha ' . $c('resolucion_fecha');
        if ($c('gaceta_numero') !== '') {
            $t .= ', publicada en Gaceta Municipal Extraordinaria N° ' . $c('gaceta_numero');
            if ($c('gaceta_fecha') !== '') $t .= ' de fecha ' . $c('gaceta_fecha');
        }
        return $t;
    }

    /** Dirección, teléfono y correo del pie, según /config (Institución → Contacto). */
    public static function pie(): array {
        return [
            'direccion' => trim(ConfigSistema::get('direccion_institucion'))
                           ?: 'Calle Sucre N° 11, Parroquia Santa Inés, Municipio Sucre, Cumaná, estado Sucre',
            'telefono'  => trim(ConfigSistema::get('telf_institucion')),
            'correo'    => trim(ConfigSistema::get('correo_institucion')),
        ];
    }

    /** 7193356 → «V-7.193.356». Respeta la letra si ya la trae (E-, V-). */
    public static function cedula($cedula): string {
        $c = strtoupper(trim((string)$cedula));
        if ($c === '') return '';
        $letra = 'V';
        if (preg_match('/^([VEJGP])\s*-?\s*/', $c, $m)) { $letra = $m[1]; $c = substr($c, strlen($m[0])); }
        $dig = preg_replace('/\D/', '', $c);
        if ($dig === '') return trim((string)$cedula);
        return $letra . '-' . number_format((int)$dig, 0, ',', '.');
    }

    /** «el ciudadano» / «la ciudadana» según el género registrado. */
    public static function ciudadano(?string $genero): string {
        return match (strtoupper((string)$genero)) {
            'F' => 'la ciudadana',
            'M' => 'el ciudadano',
            default => 'el(la) ciudadano(a)',
        };
    }

    /** «titular» no cambia; «trabajador/trabajadora» sí. */
    public static function trabajador(?string $genero): string {
        return match (strtoupper((string)$genero)) {
            'F' => 'la trabajadora',
            'M' => 'el trabajador',
            default => 'el(la) trabajador(a)',
        };
    }

    /** 2026-12-11 → «11 de diciembre de 2026». */
    public static function fechaLarga($fecha = null): string {
        $ts = $fecha === null ? time() : (is_numeric($fecha) ? (int)$fecha : strtotime((string)$fecha));
        if (!$ts) return '';
        $m = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
        return (int)date('j', $ts) . ' de ' . $m[(int)date('n', $ts) - 1] . ' de ' . date('Y', $ts);
    }

    /**
     * Cierre con la fecha de expedición, como se redacta en la administración pública:
     * «a los once (11) días del mes de diciembre de dos mil veintiséis (2026)».
     */
    public static function fechaExpedicion($fecha = null): string {
        $ts = $fecha === null ? time() : (is_numeric($fecha) ? (int)$fecha : strtotime((string)$fecha));
        if (!$ts) return '';
        $m = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
        $dia = (int)date('j', $ts); $anio = (int)date('Y', $ts);
        $mes = $m[(int)date('n', $ts) - 1];
        // Ante «días» el «uno» se apocopa: «veintiún días», «treinta y un días».
        $letras = preg_replace(['/veintiuno$/', '/ uno$/'], ['veintiún', ' un'], Util::numeroALetras($dia));
        $diaTxt = $dia === 1 ? 'al primer (1er) día' : 'a los ' . $letras . ' (' . $dia . ') días';
        return $diaTxt . ' del mes de ' . $mes . ' de ' . Util::numeroALetras($anio) . ' (' . $anio . ')';
    }
}
