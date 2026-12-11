<?php

/**
 * Nomina — motor de cálculo de la nómina quincenal (fase N-A del plan).
 *
 * Fuente de las fórmulas: `docs/REGLAS_NEGOCIO_Nomina.md`, extraído de las
 * FÓRMULAS de la plantilla real del cliente (`INSTITUTO IMATUR JULIO 2026.xlsx`,
 * datos de prueba pero fórmulas reales). **Leer ese documento antes de tocar
 * este archivo.** Ningún número de aquí salió de un audio.
 *
 * Diseño:
 *
 *  · `calcular()` es **pura**: recibe todas las entradas explícitas y devuelve
 *    los resultados, sin tocar la BD. Así se puede probar contra los valores
 *    ya calculados de la plantilla (ver tests/run.php).
 *  · `entradasEmpleado()` resuelve esas entradas desde la ficha del empleado y
 *    devuelve además las **advertencias** de lo que no pudo resolver.
 *  · `calcularQuincena()` une las dos.
 *
 * Los porcentajes NO son constantes PHP: viven en `nomina_grados` y
 * `nomina_antiguedad`, y los escalares en `configuracion_sistema`. Son
 * parámetros de contratación colectiva, no valores de dominio del software.
 *
 * Redondeo: los intermedios se calculan SIN redondear (como hace Excel) y
 * solo se redondea a 2 decimales cada valor de salida. Redondear en cascada
 * desviaría los totales respecto de la plantilla del cliente.
 */
class Nomina extends Model
{
    /** Los 5 tipos de personal = las 5 hojas del formato oficial. */
    const TIPOS = ['Alto Nivel', 'Empleados Fijos', 'Obreros Fijos', 'Contratados', 'Comisión de Servicio'];

    /**
     * Niveles de cargo de ALTO NIVEL. Definen la hoja «Alto Nivel» y, sobre
     * todo, quién cobra el bono de responsabilidad en divisas.
     */
    const NIVELES_ALTO_NIVEL = ['Presidencia', 'Dirección'];

    /** Factor semanal de la base de SSO/LRPPF y aportes: 12 meses / 52 semanas. */
    const FACTOR_SEMANAL = 12 / 52;

    /** Divisor del sueldo normal diario (convención venezolana: mes de 30 días). */
    const DIAS_MES = 30;

    /**
     * Mapeo `personas.nivel_academico` (varchar libre) → código de grado.
     *
     * Lo que NO está aquí devuelve null a propósito: el empleado se reporta
     * como pendiente en vez de cobrar 0 % en silencio. Ese silencio es el
     * defecto #7 de la plantilla del cliente (compara contra "BACH" pero
     * teclea "BCH", y cualquier variante mal escrita cae al else con 0 %).
     */
    const MAPEO_GRADO = [
        // Por debajo de bachiller y bachillerato: 0 %
        'primaria'      => 'BACH',
        '1er año'       => 'BACH',
        '2do año'       => 'BACH',
        '3er año'       => 'BACH',
        '4to año'       => 'BACH',
        'bachiller'     => 'BACH',
        'técnico medio' => 'BACH',
        'tecnico medio' => 'BACH',
        // Técnico superior
        'tsu'                             => 'TSU',
        'técnico superior universitario'  => 'TSU',
        'tecnico superior universitario'  => 'TSU',
        // Profesional
        'licenciado'   => 'PROF',
        'licenciada'   => 'PROF',
        'ingeniero'    => 'PROF',
        'ingeniera'    => 'PROF',
        'abogado'      => 'PROF',
        'abogada'      => 'PROF',
        'profesional'  => 'PROF',
        // Postgrado
        'especialización' => 'ESP',
        'especializacion' => 'ESP',
        'especialista'    => 'ESP',
        'magíster'        => 'MAEST',
        'magister'        => 'MAEST',
        'maestría'        => 'MAEST',
        'maestria'        => 'MAEST',
        'doctorado'       => 'DR',
        'doctor'          => 'DR',
        'doctora'         => 'DR',
    ];

    // =====================================================================
    // Parámetros
    // =====================================================================

    /** Caché por request de los escalares de configuración. */
    private static ?array $cacheParams = null;

    /**
     * Escalares del cálculo, leídos de `configuracion_sistema`. Los defaults
     * replican la plantilla y solo actúan si falta la clave.
     */
    public static function params(): array
    {
        if (self::$cacheParams !== null) return self::$cacheParams;

        $defaults = [
            'nomina_bono_transporte_mensual' => 12.50,
            'nomina_monto_por_hijo'          => 6.50,
            'nomina_becas_por_hijo'          => 12.50,
            'nomina_semanas_default'         => 4,
            'nomina_pct_sso_trabajador'      => 2,
            'nomina_pct_faov_trabajador'     => 1,
            'nomina_pct_lrppf_trabajador'    => 0.5,
            'nomina_pct_sso_patronal'        => 4,
            'nomina_pct_faov_patronal'       => 2,
            'nomina_pct_rpe_patronal'        => 1.7,
            // Los días del aguinaldo ya no son un escalar: dependen del año
            // (mig. 092, `diasAguinaldo()`).
            'nomina_dias_base_anio'          => 360,
            'nomina_dias_mes'                => 30,   // mig. 086: sueldo diario = mensual / 30
            'nomina_pct_bono_50'             => 50,   // mig. 086: el «Bono 50 %» de la plantilla
        ];

        $out = [];
        foreach ($defaults as $clave => $default) {
            $valor = ConfigSistema::get($clave);
            $out[$clave] = ($valor === '' || $valor === null) ? $default : (float)$valor;
        }
        self::$cacheParams = $out;
        return $out;
    }

    /** Invalida la caché de parámetros (usar tras editarlos en /config). */
    public static function invalidarCache(): void { self::$cacheParams = null; }

    /** Catálogo de grados: [codigo => ['nombre'=>…, 'porcentaje'=>float]]. */
    public static function grados(): array
    {
        $db = new Database();
        $db->query("SELECT codigo, nombre, porcentaje FROM nomina_grados
                     WHERE is_active = TRUE ORDER BY orden, codigo");
        $out = [];
        foreach ($db->resultSet() as $r) {
            $out[$r->codigo] = ['nombre' => $r->nombre, 'porcentaje' => (float)$r->porcentaje];
        }
        return $out;
    }

    /**
     * Catálogo completo de grados, **incluidos los desactivados**, para la
     * pantalla de edición. `grados()` solo trae los vigentes porque alimenta
     * el cálculo; aquí hace falta ver también lo que se dio de baja.
     */
    public static function gradosTodos(): array
    {
        $db = new Database();
        $db->query("SELECT id, codigo, nombre, porcentaje, orden, is_active
                      FROM nomina_grados ORDER BY orden, codigo");
        return $db->resultSet();
    }

    /**
     * ¿Ese código tiene una fila vigente en la tabla?
     * Se pregunta aparte de `pctGrado()` porque 0 % es un valor **legítimo**
     * (el Bachiller cobra 0 %): sin esta comprobación no se puede distinguir
     * "cobra 0 %" de "el grado ya no existe", y la segunda debe avisarse.
     */
    public static function gradoActivo(?string $codigo): bool
    {
        if (!$codigo) return false;
        $db = new Database();
        $db->query("SELECT 1 FROM nomina_grados WHERE codigo = :c AND is_active = TRUE");
        $db->bind(':c', $codigo);
        return (bool) $db->single();
    }

    /** % de prima de profesionalización de un código de grado (0 si no existe). */
    public static function pctGrado(?string $codigo): float
    {
        if (!$codigo) return 0.0;
        $db = new Database();
        $db->query("SELECT porcentaje FROM nomina_grados WHERE codigo = :c AND is_active = TRUE");
        $db->bind(':c', $codigo);
        $row = $db->single();
        return $row ? (float)$row->porcentaje : 0.0;
    }

    /**
     * % de prima de antigüedad por años en la administración pública.
     * A partir del año marcado como tope se congela (30 %).
     */
    public static function pctAntiguedad(int $anios): float
    {
        if ($anios < 1) return 0.0;
        $db = new Database();
        $db->query("SELECT porcentaje FROM nomina_antiguedad
                     WHERE anios <= :a ORDER BY anios DESC LIMIT 1");
        $db->bind(':a', $anios);
        $row = $db->single();
        return $row ? (float)$row->porcentaje : 0.0;
    }

    /** Escala de antigüedad completa (para mostrarla y editarla). */
    public static function escalaAntiguedad(): array
    {
        $db = new Database();
        $db->query("SELECT anios, porcentaje, es_tope FROM nomina_antiguedad ORDER BY anios");
        return $db->resultSet();
    }

    // =====================================================================
    // Edición de los porcentajes (son PARÁMETROS, no valores de dominio)
    // =====================================================================
    //
    // Los % de profesionalización y antigüedad salen de la contratación
    // colectiva y cambian cuando el contrato cambia, así que viven en tablas
    // y se editan desde /nomina/parametros — no se tocan en el código.
    //
    // ⚠️ EDITARLOS **NO** REESCRIBE NÓMINAS YA CALCULADAS. Cada fila de
    // `nomina_detalle` guarda el `pct_profesionalizacion` y el
    // `pct_antiguedad` con los que se calculó, así que un período cerrado
    // conserva sus números. Un período en **Borrador** sí toma los valores
    // nuevos al recalcular, que es justamente lo que se quiere.

    /**
     * Alta o edición de un grado de instrucción.
     * El `codigo` es la clave con la que lo referencian `MAPEO_GRADO` y
     * `personas.codigo_grado`: se fija al crear y **no se puede cambiar**
     * después, porque renombrarlo dejaría huérfanas las fichas que lo usan.
     */
    public static function guardarGrado(array $d, ?int $userId = null): void
    {
        $codigo = strtoupper(trim($d['codigo'] ?? ''));
        $nombre = trim($d['nombre'] ?? '');
        $pct    = (float) str_replace(',', '.', (string)($d['porcentaje'] ?? '0'));
        $orden  = (int)($d['orden'] ?? 0);
        $activo = !empty($d['is_active']);

        if (!preg_match('/^[A-Z0-9_]{2,10}$/', $codigo)) {
            throw new Exception('El código debe tener entre 2 y 10 caracteres (letras, números o guion bajo), sin espacios.');
        }
        if ($nombre === '') throw new Exception('Indique el nombre del grado de instrucción.');
        if ($pct < 0 || $pct > 100) throw new Exception('El porcentaje debe estar entre 0 y 100.');

        $db = new Database();
        $db->query("SELECT * FROM nomina_grados WHERE codigo = :c");
        $db->bind(':c', $codigo);
        $previo = $db->single();

        if ($previo) {
            $db->query("UPDATE nomina_grados
                           SET nombre = :n, porcentaje = :p, orden = :o, is_active = :a,
                               updated_at = CURRENT_TIMESTAMP, updated_by = :u
                         WHERE codigo = :c");
        } else {
            $db->query("INSERT INTO nomina_grados (codigo, nombre, porcentaje, orden, is_active)
                        VALUES (:c, :n, :p, :o, :a)");
        }
        $db->bind(':c', $codigo);
        $db->bind(':n', $nombre);
        $db->bind(':p', round($pct, 3));
        $db->bind(':o', $orden);
        $db->bind(':a', $activo, PDO::PARAM_BOOL);
        if ($previo) $db->bind(':u', $userId);
        $db->execute();

        self::auditStatic('nomina_grados', $previo ? 'UPDATE' : 'INSERT',
            (int)($previo->id ?? 0), $previo ? self::toArrayStatic($previo) : null,
            ['codigo' => $codigo, 'nombre' => $nombre, 'porcentaje' => $pct,
             'orden' => $orden, 'is_active' => $activo], $userId);
    }

    /**
     * Da de baja un grado (no lo borra: `is_active = FALSE`).
     * No se elimina de verdad porque `nomina_detalle` histórico lo referencia
     * por código y porque reactivarlo debe ser trivial.
     */
    public static function desactivarGrado(string $codigo, ?int $userId = null): void
    {
        $codigo = strtoupper(trim($codigo));
        $db = new Database();
        $db->query("SELECT * FROM nomina_grados WHERE codigo = :c");
        $db->bind(':c', $codigo);
        $previo = $db->single();
        if (!$previo) throw new Exception('El grado indicado no existe.');

        $db->query("UPDATE nomina_grados SET is_active = FALSE,
                           updated_at = CURRENT_TIMESTAMP, updated_by = :u WHERE codigo = :c");
        $db->bind(':c', $codigo);
        $db->bind(':u', $userId);
        $db->execute();

        self::auditStatic('nomina_grados', 'UPDATE', (int)$previo->id,
            self::toArrayStatic($previo), ['is_active' => false], $userId);
    }

    /**
     * Alta o edición de un tramo de la escala de antigüedad.
     *
     * El tope NO es una regla aparte: `pctAntiguedad()` toma el tramo más alto
     * que no supere los años del trabajador, así que **el último tramo rige
     * para todos los años siguientes**. Por eso `es_tope` se recalcula solo
     * (ver `sincronizarTope()`) en vez de dejar que alguien lo marque a mano y
     * quede contradiciendo a la tabla.
     */
    public static function guardarTramoAntiguedad(int $anios, $porcentaje, ?int $userId = null): void
    {
        $pct = (float) str_replace(',', '.', (string)$porcentaje);
        if ($anios < 1 || $anios > 60)  throw new Exception('Los años deben estar entre 1 y 60.');
        if ($pct < 0   || $pct > 100)   throw new Exception('El porcentaje debe estar entre 0 y 100.');

        $db = new Database();
        $db->query("SELECT * FROM nomina_antiguedad WHERE anios = :a");
        $db->bind(':a', $anios);
        $previo = $db->single();

        if ($previo) {
            $db->query("UPDATE nomina_antiguedad SET porcentaje = :p,
                               updated_at = CURRENT_TIMESTAMP, updated_by = :u WHERE anios = :a");
            $db->bind(':u', $userId);
        } else {
            $db->query("INSERT INTO nomina_antiguedad (anios, porcentaje) VALUES (:a, :p)");
        }
        $db->bind(':a', $anios);
        $db->bind(':p', round($pct, 3));
        $db->execute();

        self::sincronizarTope();
        self::auditStatic('nomina_antiguedad', $previo ? 'UPDATE' : 'INSERT', $anios,
            $previo ? self::toArrayStatic($previo) : null,
            ['anios' => $anios, 'porcentaje' => $pct], $userId);
    }

    /**
     * Elimina un tramo. Aquí sí se borra de verdad (la tabla es una escala,
     * no un histórico: lo que se pagó ya quedó guardado en `nomina_detalle`).
     * Se impide vaciarla por completo: sin tramos, toda prima de antigüedad
     * pasaría a 0 en silencio.
     */
    public static function eliminarTramoAntiguedad(int $anios, ?int $userId = null): void
    {
        $db = new Database();
        $db->query("SELECT * FROM nomina_antiguedad WHERE anios = :a");
        $db->bind(':a', $anios);
        $previo = $db->single();
        if (!$previo) throw new Exception('El tramo indicado no existe.');

        $db->query("SELECT COUNT(*) AS n FROM nomina_antiguedad");
        if ((int)$db->single()->n <= 1) {
            throw new Exception('No se puede eliminar el único tramo de la escala: la prima de antigüedad quedaría en 0 para todos.');
        }

        $db->query("DELETE FROM nomina_antiguedad WHERE anios = :a");
        $db->bind(':a', $anios);
        $db->execute();

        self::sincronizarTope();
        self::auditStatic('nomina_antiguedad', 'DELETE', $anios,
            self::toArrayStatic($previo), null, $userId);
    }

    // =====================================================================
    // Días del aguinaldo por año (mig. 092)
    // =====================================================================

    /** Caché por request de la escala del aguinaldo: [desde_anio => días]. */
    private static ?array $cacheAguinaldo = null;

    /** Escala completa, del año más antiguo al más reciente. */
    public static function escalaAguinaldo(): array
    {
        $db = new Database();
        $db->query("SELECT desde_anio, dias FROM nomina_dias_aguinaldo ORDER BY desde_anio");
        return $db->resultSet();
    }

    /**
     * Días del aguinaldo que rigen en un año: los de la fila con el
     * `desde_anio` más alto que no lo supere. El cliente pagó 120 hasta 2022
     * y 150 desde 2023; con un solo valor, una liquidación con meses de 2022
     * los habría sembrado con 150.
     */
    public static function diasAguinaldo(int $anio): float
    {
        if (self::$cacheAguinaldo === null) {
            self::$cacheAguinaldo = [];
            foreach (self::escalaAguinaldo() as $r) self::$cacheAguinaldo[(int)$r->desde_anio] = (float)$r->dias;
        }
        return self::diasAguinaldoEn(self::$cacheAguinaldo, $anio);
    }

    /**
     * Resolución pura (sin BD) sobre una escala [desde_anio => días]. Un año
     * anterior a la primera fila toma la primera; la escala nunca está vacía
     * (no se deja borrar la última fila), pero si lo estuviera se cae a 150.
     */
    public static function diasAguinaldoEn(array $escala, int $anio): float
    {
        if (!$escala) return 150.0;
        ksort($escala);
        $dias = reset($escala);
        foreach ($escala as $desde => $d) {
            if ($desde > $anio) break;
            $dias = $d;
        }
        return (float)$dias;
    }

    public static function guardarAguinaldo(int $desde, $dias, ?int $userId = null): void
    {
        $d = (float) str_replace(',', '.', (string)$dias);
        if ($desde < 1900 || $desde > 2100) throw new Exception('El año debe estar entre 1900 y 2100.');
        if ($d <= 0 || $d > 365)            throw new Exception('Los días deben estar entre 1 y 365.');

        $db = new Database();
        $db->query("SELECT * FROM nomina_dias_aguinaldo WHERE desde_anio = :a");
        $db->bind(':a', $desde);
        $previo = $db->single();

        if ($previo) {
            $db->query("UPDATE nomina_dias_aguinaldo SET dias = :d,
                               updated_at = CURRENT_TIMESTAMP, updated_by = :u WHERE desde_anio = :a");
            $db->bind(':u', $userId);
        } else {
            $db->query("INSERT INTO nomina_dias_aguinaldo (desde_anio, dias) VALUES (:a, :d)");
        }
        $db->bind(':a', $desde);
        $db->bind(':d', round($d, 2));
        $db->execute();
        self::$cacheAguinaldo = null;

        self::auditStatic('nomina_dias_aguinaldo', $previo ? 'UPDATE' : 'INSERT', $desde,
            $previo ? self::toArrayStatic($previo) : null,
            ['desde_anio' => $desde, 'dias' => $d], $userId);
    }

    /** Como la escala de antigüedad: no se deja vaciar, o no habría días que usar. */
    public static function eliminarAguinaldo(int $desde, ?int $userId = null): void
    {
        $db = new Database();
        $db->query("SELECT * FROM nomina_dias_aguinaldo WHERE desde_anio = :a");
        $db->bind(':a', $desde);
        $previo = $db->single();
        if (!$previo) throw new Exception('El tramo indicado no existe.');

        $db->query("SELECT COUNT(*) AS n FROM nomina_dias_aguinaldo");
        if ((int)$db->single()->n <= 1) {
            throw new Exception('No se puede eliminar el único tramo: el aguinaldo se quedaría sin días.');
        }

        $db->query("DELETE FROM nomina_dias_aguinaldo WHERE desde_anio = :a");
        $db->bind(':a', $desde);
        $db->execute();
        self::$cacheAguinaldo = null;

        self::auditStatic('nomina_dias_aguinaldo', 'DELETE', $desde,
            self::toArrayStatic($previo), null, $userId);
    }

    /** Marca como tope el tramo más alto y desmarca el resto. */
    private static function sincronizarTope(): void
    {
        $db = new Database();
        $db->query("UPDATE nomina_antiguedad
                       SET es_tope = (anios = (SELECT MAX(anios) FROM nomina_antiguedad))");
        $db->execute();
    }

    /**
     * Parámetros del mes (cesta ticket y tasa del dólar). Devuelve null si el
     * mes no está cargado — el generador lo trata como insumo faltante en vez
     * de asumir 0, que produciría alícuotas mal calculadas sin avisar.
     */
    public static function parametrosMes(string $periodo)
    {
        $db = new Database();
        $db->query("SELECT * FROM nomina_parametros_mes WHERE periodo = :p");
        $db->bind(':p', $periodo);
        return $db->single();
    }

    public static function parametrosMesTodos(): array
    {
        $db = new Database();
        $db->query("SELECT * FROM nomina_parametros_mes ORDER BY periodo DESC");
        return $db->resultSet();
    }

    /**
     * Alta/edición de los parámetros de un mes (upsert por período).
     *
     * `$origenTasa` deja constancia de de dónde salió la tasa (mig. 074): 'BCV'
     * si la sugirió la consulta a bcv.org.ve y el usuario la aceptó tal cual, o
     * 'Manual' si la tecleó o la corrigió. La decisión de cuál es no se toma
     * aquí: la toma el controlador comparando lo sugerido con lo enviado, que
     * es el único punto que conoce ambas cosas.
     *
     * @param array{fuente?:string, fecha_valor?:?string, consultada_at?:?string} $origenTasa
     */
    public static function guardarParametrosMes(string $periodo, float $cesta, float $tasa, ?string $obs, ?int $userId = null, array $origenTasa = []): bool
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)) {
            throw new Exception('Formato de período inválido (use AAAA-MM, ej. 2026-08).');
        }
        if ($cesta < 0 || $tasa < 0) throw new Exception('Los montos no pueden ser negativos.');

        $fuente = ($origenTasa['fuente'] ?? 'Manual') === 'BCV' ? 'BCV' : 'Manual';
        // La fecha valor y el momento de consulta solo tienen sentido si el
        // número vino del BCV; si se tecleó, se limpian para no dejar un dato
        // que sugiera un respaldo que no existe.
        $fechaValor = $fuente === 'BCV' ? ($origenTasa['fecha_valor'] ?? null) : null;
        $consultada = $fuente === 'BCV' ? ($origenTasa['consultada_at'] ?? null) : null;
        if ($fechaValor !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaValor)) {
            $fechaValor = null;
        }

        $previo = self::parametrosMes($periodo);
        $db = new Database();
        if ($previo) {
            $db->query("UPDATE nomina_parametros_mes
                           SET monto_cesta_ticket = :c, tasa_dolar = :t, observaciones = :o,
                               tasa_fuente = :tf, tasa_fecha_valor = :tfv, tasa_consultada_at = :tca,
                               updated_at = CURRENT_TIMESTAMP, updated_by = :u
                         WHERE periodo = :p");
        } else {
            $db->query("INSERT INTO nomina_parametros_mes
                            (periodo, monto_cesta_ticket, tasa_dolar, observaciones,
                             tasa_fuente, tasa_fecha_valor, tasa_consultada_at, created_by)
                        VALUES (:p, :c, :t, :o, :tf, :tfv, :tca, :u)");
        }
        $db->bind(':p', $periodo);
        $db->bind(':c', round($cesta, 2));
        $db->bind(':t', round($tasa, 4));
        $db->bind(':o', $obs !== null && trim($obs) !== '' ? trim($obs) : null);
        $db->bind(':tf',  $fuente);
        $db->bind(':tfv', $fechaValor);
        $db->bind(':tca', $consultada);
        $db->bind(':u', $userId);
        $result = $db->execute();

        self::auditStatic('nomina_parametros_mes', $previo ? 'UPDATE' : 'INSERT',
            (int)($previo->id ?? 0), $previo ? self::toArrayStatic($previo) : null,
            ['periodo' => $periodo, 'monto_cesta_ticket' => $cesta, 'tasa_dolar' => $tasa,
             'tasa_fuente' => $fuente, 'tasa_fecha_valor' => $fechaValor], $userId);
        return $result;
    }

    /** Helper: stdClass de PDO → array, para AuditLog (que exige ?array). */
    private static function toArrayStatic($obj): ?array
    {
        return $obj ? json_decode(json_encode($obj), true) : null;
    }

    // =====================================================================
    // Derivaciones desde la ficha
    // =====================================================================

    /**
     * Tipo de personal (= hoja del formato). Son 5, no 4: la mig. 072 sumó
     * Comisión de Servicio, que tiene hoja y cálculo propios.
     *
     * **Comisión de Servicio tiene prioridad** sobre el nivel jerárquico: su
     * hoja calcula la DIFERENCIA contra lo que paga la dependencia de origen,
     * así que un director en comisión va a esa hoja, no a Alto Nivel.
     *
     * Todo se deriva de datos que ya existen (mig. 025), sin captura nueva.
     */
    public static function tipoPersonal($empleado): string
    {
        if (($empleado->institucion_origen ?? 'IMATUR') !== 'IMATUR') return 'Comisión de Servicio';

        // `Empleado::find()` aliasa `cargos.nivel_jerarquico` como `nivel_cargo`,
        // mientras las consultas de nómina lo traen con su nombre. Se aceptan los
        // dos para que el tipo no salga mal según por dónde venga el empleado.
        if (self::esAltoNivel($empleado)) return 'Alto Nivel';
        if (($empleado->tipo_contrato ?? '') === 'Contratado')     return 'Contratados';
        if (($empleado->clasificacion ?? '') === 'Obrero')         return 'Obreros Fijos';
        return 'Empleados Fijos';
    }

    /**
     * ¿El cargo es de alto nivel? `Empleado::find()` aliasa
     * `cargos.nivel_jerarquico` como `nivel_cargo`, mientras las consultas de
     * nómina lo traen con su nombre: se aceptan los dos.
     */
    public static function esAltoNivel($empleado): bool
    {
        // Clasificación «Alto Nivel» (libre nombramiento, mig. 102) o cargo de alto nivel.
        if (($empleado->clasificacion ?? null) === 'Alto Nivel') return true;
        $nivel = $empleado->nivel_jerarquico ?? ($empleado->nivel_cargo ?? null);
        return in_array($nivel, self::NIVELES_ALTO_NIVEL, true);
    }

    /**
     * ¿Cobra bono de responsabilidad en divisas? **Solo el alto nivel**, fijo o
     * contratado, y también si está en comisión de servicio (va en la hoja de
     * Comisión, pero su cargo sigue siendo de alto nivel). Decidido 2026-10-11:
     * la plantilla del cliente lo pagaba a toda la hoja de Comisión, pero la
     * respuesta de Talento Humano fue «solo Alto Nivel»; manda la respuesta.
     * Antes se decidía por la hoja (Alto Nivel + Comisión de Servicio).
     */
    public static function cobraResponsabilidad($empleado): bool
    {
        return self::esAltoNivel($empleado);
    }

    /**
     * Código de grado de instrucción. Prioridad: la corrección manual
     * (`personas.codigo_grado`) y, si no hay, el mapeo de `nivel_academico`.
     * Devuelve null si no reconoce el valor — el llamador debe advertirlo,
     * NO asumir 0 %.
     */
    public static function codigoGrado(?string $nivelAcademico, ?string $override = null): ?string
    {
        if ($override !== null && trim($override) !== '') return strtoupper(trim($override));
        if ($nivelAcademico === null || trim($nivelAcademico) === '') return null;

        $clave = mb_strtolower(trim($nivelAcademico), 'UTF-8');
        return self::MAPEO_GRADO[$clave] ?? null;
    }

    /** Años cumplidos en la administración pública a una fecha de corte. */
    public static function aniosAdministracion($empleado, ?string $fechaCorte = null): int
    {
        $base = !empty($empleado->fecha_ingreso_administracion)
            ? $empleado->fecha_ingreso_administracion
            : ($empleado->fecha_ingreso ?? null);
        if (!$base) return 0;
        try {
            $ini   = new \DateTime($base);
            $corte = new \DateTime($fechaCorte ?: 'today');
        } catch (\Exception $e) { return 0; }
        if ($corte < $ini) return 0;
        return (int)$ini->diff($corte)->y;
    }

    /**
     * Reúne las entradas del cálculo para un empleado y lista lo que no pudo
     * resolver. Devuelve ['entradas' => [...], 'advertencias' => [...]].
     */
    public static function entradasEmpleado($empleado, string $fechaCorte, float $cesta, float $tasa, int $semanas): array
    {
        $adv    = [];
        $params = self::params();

        $sueldo = Sueldo::actual((int)$empleado->id, $fechaCorte);
        $base   = $sueldo ? (float)$sueldo->sueldo_basico : 0.0;
        if (!$sueldo)        $adv[] = 'Sin sueldo registrado en el historial salarial.';
        elseif ($base <= 0)  $adv[] = 'El sueldo básico registrado es 0.';

        $codigo = self::codigoGrado($empleado->nivel_academico ?? null, $empleado->codigo_grado ?? null);
        if ($codigo === null) {
            $adv[] = empty($empleado->nivel_academico)
                ? 'Sin grado de instrucción registrado: la prima de profesionalización queda en 0.'
                : 'Grado de instrucción no reconocido ("' . $empleado->nivel_academico . '"): corregirlo en la ficha para que la prima de profesionalización se calcule.';
        } elseif (!self::gradoActivo($codigo)) {
            // El grado se resuelve pero ya no tiene fila vigente en la tabla de
            // porcentajes (lo dieron de baja desde /nomina/parametros). Sin este
            // aviso cobraría 0 % sin que nadie se entere — el mismo silencio que
            // es el defecto #7 de la plantilla del cliente.
            $adv[] = 'El grado "' . $codigo . '" no está vigente en la tabla de prima de profesionalización: '
                   . 'la prima queda en 0. Reactívelo en Nómina → Parámetros o corrija la ficha.';
        }

        $anios = self::aniosAdministracion($empleado, $fechaCorte);
        if (empty($empleado->fecha_ingreso_administracion)) {
            $adv[] = 'Sin fecha de ingreso a la administración pública: la antigüedad se calcula con la fecha de ingreso a IMATUR.';
        }

        $tipo = self::tipoPersonal($empleado);
        if (empty($empleado->cuenta_nomina)) $adv[] = 'Sin cuenta bancaria de nómina.';

        $divisas = self::cobraResponsabilidad($empleado)
            ? (float)($empleado->divisas_bono_responsabilidad ?? 0) : 0.0;
        if (!self::cobraResponsabilidad($empleado) && (float)($empleado->divisas_bono_responsabilidad ?? 0) > 0) {
            $adv[] = 'Tiene divisas de bono de responsabilidad cargadas, pero su cargo no es de alto nivel: el bono no se paga.';
        }

        $sueldoOrigen = 0.0;
        if ($tipo === 'Comisión de Servicio') {
            $sueldoOrigen = (float)($empleado->sueldo_dependencia_origen ?? 0);
            if ($sueldoOrigen <= 0) {
                $adv[] = 'Personal en comisión sin el sueldo de su dependencia de origen: la diferencia no se puede calcular.';
            }
        }

        return [
            'entradas' => [
                'tipo_personal'          => $tipo,
                'sueldo_base_mensual'    => $base,
                'codigo_grado'           => $codigo,
                'pct_profesionalizacion' => self::pctGrado($codigo),
                'anios_administracion'   => $anios,
                'pct_antiguedad'         => self::pctAntiguedad($anios),
                'n_hijos'                => Sueldo::contarHijos((int)$empleado->id_persona),
                'semanas'                => $semanas,
                'monto_cesta_ticket'     => $cesta,
                'tasa_dolar'             => $tasa,
                'divisas'                => $divisas,
                'sueldo_dependencia_origen' => $sueldoOrigen,
                // Días base del bono vacacional según la condición (fijo 85 /
                // contratado 45, mig. 085): los mismos que paga el bono vacacional.
                'dias_bono_vac_base'     => (float)BonoVacacional::diasBase($empleado),
                // Días del aguinaldo del año de la quincena (mig. 092).
                'dias_bono_fin_anio'     => self::diasAguinaldo((int)substr($fechaCorte, 0, 4)),
            ],
            'advertencias' => $adv,
        ];
    }

    // =====================================================================
    // El cálculo (puro — sin BD)
    // =====================================================================

    /**
     * Calcula una quincena. FUNCIÓN PURA: todo lo que necesita entra por
     * $in, así que se puede probar contra los valores de la plantilla.
     *
     * $in acepta (todas opcionales salvo sueldo_base_mensual):
     *   sueldo_base_mensual · pct_profesionalizacion · pct_antiguedad ·
     *   n_hijos · semanas · monto_cesta_ticket · tasa_dolar · divisas ·
     *   sueldo_dependencia_origen · dias_bono_vac_base · anios_administracion ·
     *   dias_bono_fin_anio · tipo_personal
     *
     * $params permite inyectar los escalares en las pruebas; si se omite se
     * leen de configuración.
     */
    public static function calcular(array $in, ?array $params = null): array
    {
        $p = $params ?? self::params();
        $n = fn($k, $d = 0.0) => (float)($in[$k] ?? $d);

        // ── Base quincenal ────────────────────────────────────────────────
        $mensual = $n('sueldo_base_mensual');
        $base    = $mensual / 2;

        // ── Asignaciones ──────────────────────────────────────────────────
        $primaProf  = $base * ($n('pct_profesionalizacion') / 100);
        $primaAnt   = $base * ($n('pct_antiguedad') / 100);
        $transporte = (float)$p['nomina_bono_transporte_mensual'] / 2;   // el mensual, a la mitad
        $nHijos     = max(0, (int)($in['n_hijos'] ?? 0));
        $primaHijos = $nHijos * (float)$p['nomina_monto_por_hijo'];

        $totalAsig = $primaProf + $primaAnt + $transporte + $primaHijos;
        $total     = $base + $totalAsig;                                  // sueldo normal quincenal

        // ── Deducciones y aportes ─────────────────────────────────────────
        // SSO, LRPPF y los patronales se calculan sobre la base semanal
        // (total x 12/52 x semanas); FAOV va sobre el total quincenal.
        $semanas    = max(1, (int)($in['semanas'] ?? $p['nomina_semanas_default']));
        $baseSemanal = $total * self::FACTOR_SEMANAL * $semanas;

        $ssoTrab   = $baseSemanal * ((float)$p['nomina_pct_sso_trabajador']   / 100);
        $faovTrab  = $total       * ((float)$p['nomina_pct_faov_trabajador']  / 100);
        $lrppfTrab = $baseSemanal * ((float)$p['nomina_pct_lrppf_trabajador'] / 100);
        $totalDed  = $ssoTrab + $faovTrab + $lrppfTrab;
        $neto      = $total - $totalDed;

        $ssoPat  = $baseSemanal * ((float)$p['nomina_pct_sso_patronal']  / 100);
        $faovPat = $total       * ((float)$p['nomina_pct_faov_patronal'] / 100);
        $rpePat  = $baseSemanal * ((float)$p['nomina_pct_rpe_patronal']  / 100);
        $totalAportes = $ssoPat + $faovPat + $rpePat;

        // ── Alícuotas y conceptos derivados ───────────────────────────────
        $cesta   = $n('monto_cesta_ticket');
        $diario  = (($total * 2) + $cesta) / ((float)($p['nomina_dias_mes'] ?? self::DIAS_MES) ?: self::DIAS_MES);

        $diasAnio    = (float)$p['nomina_dias_base_anio'] ?: 360;
        $diasVacBase = (float)($in['dias_bono_vac_base'] ?? ($p['nomina_dias_bono_vac_base'] ?? 0));
        $aniosAdmin  = max(0, (int)($in['anios_administracion'] ?? 0));
        $diasHabiles = $diasVacBase + $aniosAdmin;

        $alicVac = $diario * ($diasHabiles / $diasAnio);
        // Días del aguinaldo: los del año de la quincena; las pruebas pueden
        // inyectarlos por $params.
        $diasFin = (float)($in['dias_bono_fin_anio'] ?? ($p['nomina_dias_bono_fin_anio'] ?? self::diasAguinaldo((int)date('Y'))));
        $alicFin = $diario * ($diasFin / $diasAnio);
        $integralDiario = $diario + $alicVac + $alicFin;

        $becas  = $nHijos * (float)$p['nomina_becas_por_hijo'];
        $bono50 = $base * ((float)($p['nomina_pct_bono_50'] ?? 50) / 100);

        // El bono de responsabilidad se pacta EN DIVISAS y se paga en
        // bolívares al cambio del mes; la quincena paga la mitad.
        $bonoResp = ($n('divisas') * $n('tasa_dolar')) / 2;

        // ── Comisión de servicio: se paga la diferencia ───────────────────
        $sueldoOrigen = $n('sueldo_dependencia_origen');
        $diferencia   = ($in['tipo_personal'] ?? '') === 'Comisión de Servicio'
            ? max(0, $total - $sueldoOrigen) : 0.0;

        $r = fn($v) => round((float)$v, 2);

        return [
            'sueldo_base_mensual'      => $r($mensual),
            'sueldo_base_quincenal'    => $r($base),
            'pct_profesionalizacion'   => round($n('pct_profesionalizacion'), 3),
            'pct_antiguedad'           => round($n('pct_antiguedad'), 3),
            'n_hijos'                  => $nHijos,
            'semanas'                  => $semanas,

            'prima_profesionalizacion' => $r($primaProf),
            'prima_antiguedad'         => $r($primaAnt),
            'bono_transporte'          => $r($transporte),
            'prima_por_hijos'          => $r($primaHijos),
            'total_asignaciones'       => $r($totalAsig),
            'total_sueldo_normal'      => $r($total),

            'sso_trabajador'           => $r($ssoTrab),
            'faov_trabajador'          => $r($faovTrab),
            'lrppf_trabajador'         => $r($lrppfTrab),
            'total_deducciones'        => $r($totalDed),
            'neto_a_cobrar'            => $r($neto),

            'sso_patronal'             => $r($ssoPat),
            'faov_patronal'            => $r($faovPat),
            'rpe_patronal'             => $r($rpePat),
            'total_aportes'            => $r($totalAportes),

            'sueldo_normal_diario'     => $r($diario),
            'alicuota_bono_vac'        => $r($alicVac),
            'alicuota_bono_fin_anio'   => $r($alicFin),
            'sueldo_integral_diario'   => $r($integralDiario),
            'dias_habiles_bono_vac'    => (int)$diasHabiles,
            'becas'                    => $r($becas),
            'bono_50'                  => $r($bono50),
            'bono_responsabilidad'     => $r($bonoResp),

            'sueldo_dependencia_origen' => $r($sueldoOrigen),
            'diferencia_comision'       => $r($diferencia),
        ];
    }

    /** Entradas + cálculo para un empleado concreto. */
    public static function calcularQuincena($empleado, string $fechaCorte, float $cesta, float $tasa, int $semanas): array
    {
        $e = self::entradasEmpleado($empleado, $fechaCorte, $cesta, $tasa, $semanas);
        return [
            'resultado'    => self::calcular($e['entradas']),
            'entradas'     => $e['entradas'],
            'advertencias' => $e['advertencias'],
        ];
    }

    // =====================================================================
    // Períodos
    // =====================================================================

    /** Empleados activos con todo lo que el cálculo necesita, en una consulta. */
    /**
     * Trabajadores que entran en un período. Con $desde (primer día del período) también
     * entran los que egresaron ese día o después: generar o recalcular un mes pasado no
     * debe sacar a quien sí trabajó en él.
     */
    public static function empleadosParaNomina(?string $desde = null): array
    {
        $db = new Database();
        $db->query("SELECT e.*, p.id AS id_persona, p.cedula, p.nombre, p.apellido, p.genero,
                           p.nivel_academico, p.codigo_grado,
                           c.nombre AS cargo, c.nivel_jerarquico,
                           d.nombre AS departamento
                      FROM empleados e
                      INNER JOIN personas p ON e.id_persona = p.id
                      INNER JOIN cargos c   ON e.id_cargo = c.id
                      LEFT  JOIN departamentos d ON e.id_departamento = d.id
                     WHERE e.is_active = TRUE AND p.is_active = TRUE
                       AND (e.fecha_egreso IS NULL OR (CAST(:desde AS DATE) IS NOT NULL AND e.fecha_egreso >= CAST(:desde2 AS DATE)))
                     ORDER BY p.apellido, p.nombre");
        $db->bind(':desde', $desde);
        $db->bind(':desde2', $desde);
        return $db->resultSet();
    }

    public static function periodos(): array
    {
        $db = new Database();
        $db->query("SELECT np.*, COUNT(nd.id) AS total_empleados,
                           COALESCE(SUM(nd.neto_a_cobrar), 0) AS total_neto,
                           COUNT(nd.id) FILTER (WHERE nd.advertencias IS NOT NULL) AS con_advertencias
                      FROM nomina_periodos np
                      LEFT JOIN nomina_detalle nd ON nd.id_periodo = np.id
                     GROUP BY np.id
                     ORDER BY np.periodo DESC, np.quincena DESC");
        return $db->resultSet();
    }

    public static function find(int $id)
    {
        $db = new Database();
        $db->query("SELECT * FROM nomina_periodos WHERE id = :id");
        $db->bind(':id', $id);
        return $db->single();
    }

    /**
     * Genera una quincena: congela los parámetros del mes y calcula el
     * snapshot de cada empleado activo. Transaccional.
     *
     * Exige que el mes esté cargado en `nomina_parametros_mes`: sin cesta
     * ticket ni tasa del dólar las alícuotas y el bono de responsabilidad
     * saldrían mal, y es mejor bloquear que producir un número plausible.
     */
    public static function generarPeriodo(string $periodo, int $quincena, ?int $semanas = null, ?int $userId = null): int
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)) {
            throw new Exception('Formato de período inválido (use AAAA-MM, ej. 2026-08).');
        }
        if (!in_array($quincena, [1, 2], true)) {
            throw new Exception('La quincena debe ser 1 (días 1-15) o 2 (día 16 al fin de mes).');
        }

        $pm = self::parametrosMes($periodo);
        if (!$pm) {
            throw new Exception('Faltan los parámetros de ' . $periodo . ': cargue el monto de cesta ticket y la tasa del dólar del mes antes de generar la nómina.');
        }

        $db = new Database();
        $db->query("SELECT id FROM nomina_periodos WHERE periodo = :p AND quincena = :q");
        $db->bind(':p', $periodo);
        $db->bind(':q', $quincena);
        if ($db->single()) {
            throw new Exception('Ya existe la quincena ' . $quincena . ' de ' . $periodo . '.');
        }

        // Fecha de corte = último día de la quincena (define sueldo vigente y antigüedad)
        [$anio, $mes] = array_map('intval', explode('-', $periodo));
        $fechaCorte = $quincena === 1
            ? sprintf('%04d-%02d-15', $anio, $mes)
            : date('Y-m-t', mktime(0, 0, 0, $mes, 1, $anio));

        $params  = self::params();
        $semanas = $semanas ?: (int)$params['nomina_semanas_default'];
        $cesta   = (float)$pm->monto_cesta_ticket;
        $tasa    = (float)$pm->tasa_dolar;

        $db->beginTransaction();
        $idPeriodo = null;
        $n = 0;
        try {
            $db->query("INSERT INTO nomina_periodos
                        (periodo, quincena, fecha_corte, monto_cesta_ticket, tasa_dolar, semanas, created_by)
                        VALUES (:p, :q, :f, :c, :t, :s, :u) RETURNING id");
            $db->bind(':p', $periodo);
            $db->bind(':q', $quincena);
            $db->bind(':f', $fechaCorte);
            $db->bind(':c', $cesta);
            $db->bind(':t', $tasa);
            $db->bind(':s', $semanas);
            $db->bind(':u', $userId);
            $idPeriodo = (int)$db->single()->id;

            foreach (self::empleadosParaNomina($periodo . ($quincena === 1 ? '-01' : '-16')) as $emp) {
                $c = self::calcularQuincena($emp, $fechaCorte, $cesta, $tasa, $semanas);
                self::insertarDetalle($db, $idPeriodo, (int)$emp->id, $emp, $c);
                $n++;
            }

            $db->endTransaction();
        } catch (Exception $e) {
            $db->cancelTransaction();
            throw $e;
        }

        self::auditStatic('nomina_periodos', 'INSERT', $idPeriodo, null,
            ['periodo' => $periodo, 'quincena' => $quincena, 'empleados' => $n, 'semanas' => $semanas], $userId);
        return $idPeriodo;
    }

    private static function insertarDetalle(Database $db, int $idPeriodo, int $idEmpleado, $emp, array $c): void
    {
        $r = $c['resultado'];
        $e = $c['entradas'];

        $db->query("INSERT INTO nomina_detalle
            (id_periodo, id_empleado, tipo_personal, sueldo_base_mensual, sueldo_base_quincenal,
             codigo_grado, pct_profesionalizacion, anios_administracion, pct_antiguedad, n_hijos,
             prima_profesionalizacion, prima_antiguedad, bono_transporte, prima_por_hijos,
             total_asignaciones, total_sueldo_normal,
             sso_trabajador, faov_trabajador, lrppf_trabajador, total_deducciones, neto_a_cobrar,
             sso_patronal, faov_patronal, rpe_patronal, total_aportes,
             sueldo_normal_diario, alicuota_bono_vac, alicuota_bono_fin_anio, sueldo_integral_diario,
             dias_habiles_bono_vac, becas, bono_50, bono_responsabilidad,
             sueldo_dependencia_origen, diferencia_comision, cuenta_nomina, banco_nomina, advertencias)
            VALUES
            (:idp, :ide, :tipo, :sbm, :sbq, :cg, :ppct, :aa, :apct, :nh,
             :pp, :pa, :bt, :ph, :ta, :tsn,
             :ssot, :faovt, :lrppft, :td, :neto,
             :ssop, :faovp, :rpep, :tap,
             :snd, :av, :af, :sid,
             :dh, :becas, :b50, :bresp,
             :sdo, :dif, :cta, :banco, :adv)");

        $db->bind(':idp', $idPeriodo);
        $db->bind(':ide', $idEmpleado);
        $db->bind(':tipo', $e['tipo_personal']);
        $db->bind(':sbm', $r['sueldo_base_mensual']);
        $db->bind(':sbq', $r['sueldo_base_quincenal']);
        $db->bind(':cg', $e['codigo_grado']);
        $db->bind(':ppct', $r['pct_profesionalizacion']);
        $db->bind(':aa', $e['anios_administracion']);
        $db->bind(':apct', $r['pct_antiguedad']);
        $db->bind(':nh', $r['n_hijos']);
        $db->bind(':pp', $r['prima_profesionalizacion']);
        $db->bind(':pa', $r['prima_antiguedad']);
        $db->bind(':bt', $r['bono_transporte']);
        $db->bind(':ph', $r['prima_por_hijos']);
        $db->bind(':ta', $r['total_asignaciones']);
        $db->bind(':tsn', $r['total_sueldo_normal']);
        $db->bind(':ssot', $r['sso_trabajador']);
        $db->bind(':faovt', $r['faov_trabajador']);
        $db->bind(':lrppft', $r['lrppf_trabajador']);
        $db->bind(':td', $r['total_deducciones']);
        $db->bind(':neto', $r['neto_a_cobrar']);
        $db->bind(':ssop', $r['sso_patronal']);
        $db->bind(':faovp', $r['faov_patronal']);
        $db->bind(':rpep', $r['rpe_patronal']);
        $db->bind(':tap', $r['total_aportes']);
        $db->bind(':snd', $r['sueldo_normal_diario']);
        $db->bind(':av', $r['alicuota_bono_vac']);
        $db->bind(':af', $r['alicuota_bono_fin_anio']);
        $db->bind(':sid', $r['sueldo_integral_diario']);
        $db->bind(':dh', $r['dias_habiles_bono_vac']);
        $db->bind(':becas', $r['becas']);
        $db->bind(':b50', $r['bono_50']);
        $db->bind(':bresp', $r['bono_responsabilidad']);
        $db->bind(':sdo', $r['sueldo_dependencia_origen']);
        $db->bind(':dif', $r['diferencia_comision']);
        $db->bind(':cta', $emp->cuenta_nomina ?? null);
        $db->bind(':banco', $emp->banco_nomina ?? null);
        $db->bind(':adv', $c['advertencias'] ? implode(' · ', $c['advertencias']) : null);
        $db->execute();
    }

    /** Detalle agrupado por tipo de personal, en el orden de las hojas del formato. */
    public static function detallePorPeriodo(int $idPeriodo): array
    {
        $db = new Database();
        $db->query("SELECT nd.*, p.cedula, p.nombre, p.apellido, p.genero,
                           c.nombre AS cargo, d.nombre AS departamento,
                           e.fecha_ingreso, e.fecha_ingreso_administracion
                      FROM nomina_detalle nd
                      INNER JOIN empleados e ON nd.id_empleado = e.id
                      INNER JOIN personas p  ON e.id_persona = p.id
                      INNER JOIN cargos c    ON e.id_cargo = c.id
                      LEFT  JOIN departamentos d ON e.id_departamento = d.id
                     WHERE nd.id_periodo = :id
                     ORDER BY nd.tipo_personal, p.apellido, p.nombre");
        $db->bind(':id', $idPeriodo);

        $grupos = array_fill_keys(self::TIPOS, []);
        foreach ($db->resultSet() as $r) $grupos[$r->tipo_personal][] = $r;
        return $grupos;
    }

    /** Consolidado por tipo de personal (hoja RESUMEN del formato). */
    public static function resumen(int $idPeriodo): array
    {
        $db = new Database();
        $db->query("SELECT tipo_personal,
                           COUNT(*) AS cantidad,
                           COALESCE(SUM(total_sueldo_normal), 0) AS total_sueldo,
                           COALESCE(SUM(total_deducciones),   0) AS total_deducciones,
                           COALESCE(SUM(sso_trabajador),      0) AS sso,
                           COALESCE(SUM(faov_trabajador),     0) AS faov,
                           COALESCE(SUM(lrppf_trabajador),    0) AS lrppf,
                           COALESCE(SUM(neto_a_cobrar),       0) AS total_neto,
                           COALESCE(SUM(total_aportes),       0) AS total_aportes
                      FROM nomina_detalle WHERE id_periodo = :id
                     GROUP BY tipo_personal");
        $db->bind(':id', $idPeriodo);

        $out = [];
        foreach (self::TIPOS as $t) {
            $out[$t] = ['cantidad' => 0, 'total_sueldo' => 0.0, 'total_deducciones' => 0.0,
                        'sso' => 0.0, 'faov' => 0.0, 'lrppf' => 0.0,
                        'total_neto' => 0.0, 'total_aportes' => 0.0];
        }
        foreach ($db->resultSet() as $r) {
            $out[$r->tipo_personal] = [
                'cantidad'          => (int)$r->cantidad,
                'total_sueldo'      => (float)$r->total_sueldo,
                'total_deducciones' => (float)$r->total_deducciones,
                'sso'               => (float)$r->sso,
                'faov'              => (float)$r->faov,
                'lrppf'             => (float)$r->lrppf,
                'total_neto'        => (float)$r->total_neto,
                'total_aportes'     => (float)$r->total_aportes,
            ];
        }
        return $out;
    }

    /** Empleados del período con algo sin resolver (para revisar antes de cerrar). */
    public static function advertencias(int $idPeriodo): array
    {
        $db = new Database();
        $db->query("SELECT nd.id, nd.advertencias, p.cedula, p.nombre, p.apellido
                      FROM nomina_detalle nd
                      INNER JOIN empleados e ON nd.id_empleado = e.id
                      INNER JOIN personas p  ON e.id_persona = p.id
                     WHERE nd.id_periodo = :id AND nd.advertencias IS NOT NULL
                     ORDER BY p.apellido, p.nombre");
        $db->bind(':id', $idPeriodo);
        return $db->resultSet();
    }

    /**
     * Recalcula un período en Borrador: borra el snapshot y lo vuelve a
     * generar con los datos actuales. Es la vía para incorporar una
     * corrección de ficha sin perder el número de período.
     */
    public static function recalcular(int $idPeriodo, ?int $userId = null): int
    {
        $per = self::find($idPeriodo);
        if (!$per) throw new Exception('Período no encontrado.');
        if ($per->estado !== 'Borrador') throw new Exception('El período está cerrado; no se puede recalcular.');

        $pm = self::parametrosMes($per->periodo);
        $cesta = $pm ? (float)$pm->monto_cesta_ticket : (float)$per->monto_cesta_ticket;
        $tasa  = $pm ? (float)$pm->tasa_dolar         : (float)$per->tasa_dolar;

        $db = new Database();
        $db->beginTransaction();
        $n = 0;
        try {
            $db->query("DELETE FROM nomina_detalle WHERE id_periodo = :id");
            $db->bind(':id', $idPeriodo);
            $db->execute();

            // Los parámetros del mes pueden haber cambiado: se re-congelan.
            $db->query("UPDATE nomina_periodos SET monto_cesta_ticket = :c, tasa_dolar = :t WHERE id = :id");
            $db->bind(':c', $cesta);
            $db->bind(':t', $tasa);
            $db->bind(':id', $idPeriodo);
            $db->execute();

            foreach (self::empleadosParaNomina($per->periodo . ((int)$per->quincena === 1 ? '-01' : '-16')) as $emp) {
                $c = self::calcularQuincena($emp, $per->fecha_corte, $cesta, $tasa, (int)$per->semanas);
                self::insertarDetalle($db, $idPeriodo, (int)$emp->id, $emp, $c);
                $n++;
            }
            $db->endTransaction();
        } catch (Exception $e) {
            $db->cancelTransaction();
            throw $e;
        }

        self::auditStatic('nomina_periodos', 'UPDATE', $idPeriodo, null,
            ['accion' => 'recalcular', 'empleados' => $n], $userId);
        return $n;
    }

    /** Cierra el período: queda inmutable. */
    public static function cerrar(int $idPeriodo, ?int $userId = null): bool
    {
        $db = new Database();
        $db->query("UPDATE nomina_periodos
                       SET estado = 'Cerrado', cerrado_at = CURRENT_TIMESTAMP, cerrado_by = :u
                     WHERE id = :id AND estado = 'Borrador'");
        $db->bind(':u', $userId);
        $db->bind(':id', $idPeriodo);
        $db->execute();
        if ($db->rowCount() < 1) throw new Exception('El período no existe o ya estaba cerrado.');

        self::auditStatic('nomina_periodos', 'UPDATE', $idPeriodo,
            ['estado' => 'Borrador'], ['estado' => 'Cerrado'], $userId);
        return true;
    }
}
