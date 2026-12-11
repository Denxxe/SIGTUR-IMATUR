<?php
/**
 * Lógica común de los indicadores de gestión: estado del semáforo y texto de
 * los rangos que se muestran en cada tarjeta (corrección de la pre-defensa,
 * 2026-12-09: «que el usuario tenga visibles los parámetros»).
 *
 * Tres franjas, como el Mapa Estratégico del tomo:
 *   deseable (verde) · precaución (ámbar) · peligro (rojo).
 * Dos direcciones:
 *   ALTO  = más es mejor  → deseable si v >= $deseable, peligro si v < $peligro.
 *   BAJO  = menos es mejor → deseable si v <  $deseable, peligro si v > $peligro.
 * (En BAJO, «deseable < 10 %» y «peligro > 25 %» son los límites tal como los
 * escribe el tomo; 10–25 % es precaución.)
 *
 * Sin dependencias de BD: lo prueban las pruebas unitarias (tests/run.php).
 */
class Indicador
{
    const ALTO = 'alto';
    const BAJO = 'bajo';

    const DESEABLE   = 'deseable';
    const PRECAUCION = 'precaucion';
    const PELIGRO    = 'peligro';
    const SIN_DATOS  = 'sin_datos';
    const INFORMATIVO = 'informativo';

    /** Estado de un valor según su dirección y sus dos límites. null = sin datos. */
    public static function estado(?float $valor, string $dir, float $deseable, float $peligro): string {
        if ($valor === null) return self::SIN_DATOS;
        if ($dir === self::BAJO) {
            if ($valor < $deseable) return self::DESEABLE;
            if ($valor > $peligro)  return self::PELIGRO;
            return self::PRECAUCION;
        }
        if ($valor >= $deseable) return self::DESEABLE;
        if ($valor <  $peligro)  return self::PELIGRO;
        return self::PRECAUCION;
    }

    /** Porcentaje redondeado a 1 decimal; null si el denominador es 0. */
    public static function pct(float $num, float $den): ?float {
        return $den > 0 ? round($num * 100 / $den, 1) : null;
    }

    /** Número sin decimales sobrantes: 80 → «80», 72.5 → «72,5». */
    public static function num(float $v): string {
        return rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',');
    }

    /**
     * Las tres franjas como texto, en el orden peligro · precaución · deseable.
     * $u es la unidad («%», « días», '' para cantidades).
     *   ALTO 90/70 → ['< 70%', '70–89,9%', '≥ 90%']
     *   BAJO 10/25 → ['> 25%', '10–25%',   '< 10%']
     */
    public static function franjas(string $dir, float $deseable, float $peligro, string $u = '%', bool $enteros = false): array {
        $n = fn($v) => self::num($v) . $u;
        if ($dir === self::BAJO) {
            return [self::PELIGRO => '> ' . $n($peligro),
                    self::PRECAUCION => self::num($deseable) . '–' . $n($peligro),
                    self::DESEABLE => '< ' . $n($deseable)];
        }
        $paso = $enteros ? 1 : 0.1;
        return [self::PELIGRO => '< ' . $n($peligro),
                self::PRECAUCION => self::num($peligro) . '–' . $n($deseable - $paso),
                self::DESEABLE => '≥ ' . $n($deseable)];
    }

    /** Estado a partir del color del semáforo ya calculado en una vista (verde/ámbar/rojo). */
    public static function estadoDeColor(string $color): string {
        $c = strtoupper($color);
        if (in_array($c, ['#059669', '#0D9488'], true)) return self::DESEABLE;
        if ($c === '#D97706') return self::PRECAUCION;
        if ($c === '#DC2626' || $c === '#EF4444') return self::PELIGRO;
        return self::SIN_DATOS;
    }

    /**
     * Recomendaciones por indicador (panel principal y análisis detallado), para
     * cuando la tarjeta cae en atención o en rojo. Las del CMI viven en Cmi.
     */
    public static function recomendaciones(string $clave): array {
        $r = [
            'jornada' => [
                'Revisar en Asistencias los días con salida anticipada y pedir el motivo al trabajador.',
                'Confirmar que cada trabajador tenga asignado el horario que de verdad cumple (Horarios).',
            ],
            'precision_asistencia' => [
                'Recordar en recepción que cada trabajador marque también la salida.',
                'Completar en Asistencias los registros del mes que quedaron sin hora de salida.',
            ],
            'documentacion' => [
                'Abrir el reporte «Expedientes incompletos» y solicitar los recaudos que faltan.',
                'Fijar una fecha límite para la entrega de recaudos al ingresar un trabajador.',
            ],
            'impuntualidad' => [
                'Revisar el reporte de asistencia por trabajador e identificar a quienes llegan tarde con frecuencia.',
                'Conversar con los casos reiterados y, si persiste, registrar la falta correspondiente.',
                'Verificar que el horario asignado sea el correcto (los turnos OAC y de Servicios Generales son distintos).',
            ],
            'ausencias' => [
                'Revisar los días sin marcaje: registrar el permiso o reposo si existe, o la falta si no.',
                'Recordar al personal que toda inasistencia debe justificarse ante Talento Humano.',
            ],
            'amonestaciones' => [
                'Revisar el expediente disciplinario del trabajador antes de una nueva sanción.',
                'Si corresponde, iniciar el egreso de forma manual: el sistema solo alerta, no despide.',
            ],
            'contratos' => [
                'Renovar la fecha de vencimiento del contrato o procesar el egreso antes de que venza.',
            ],
            'permisos' => [
                'Aprobar o negar los permisos pendientes, empezando por los que ya llegaron a su fecha.',
            ],
            'asistencia' => [
                'Verificar que todo el personal activo esté marcando su entrada a diario.',
                'Registrar los permisos y reposos vigentes para que no cuenten como ausencias.',
            ],
            'ocupacion' => Cmi::definiciones()['ocupacion']['recomendaciones'],
            'deterioro' => Cmi::definiciones()['deterioro']['recomendaciones'],
            'finalizacion' => [
                'Cerrar como «Finalizadas» las actividades que ya se realizaron y siguen como Programadas o En Curso.',
                'Reprogramar o cancelar con motivo las que no se van a realizar.',
            ],
            'cancelacion_talleres' => [
                'Revisar los motivos de las actividades canceladas y confirmar sede y facilitador una semana antes.',
            ],
            'precision_inventario' => [
                'Completar el código de bien (BN) de los bienes activos que aún no lo tienen.',
                'Usar la codificación de bienes para asignar el número de orden correlativo.',
            ],
            'bienes_alerta' => Cmi::definiciones()['deterioro']['recomendaciones'],
            'bajas' => [
                'Revisar si las bajas del año responden a falta de mantenimiento preventivo.',
            ],
            'meta' => [
                'Distribuir lo que falta de la meta entre los meses restantes y revisarlo cada trimestre.',
            ],
        ];
        return $r[$clave] ?? [];
    }

    /** Color, ícono y rótulo de cada estado (los mismos del semáforo del panel). */
    public static function estilo(string $estado): array {
        $m = [
            self::DESEABLE    => ['#059669', 'bi-check-circle-fill',        'Deseable'],
            self::PRECAUCION  => ['#D97706', 'bi-exclamation-triangle-fill', 'Precaución'],
            self::PELIGRO     => ['#DC2626', 'bi-x-octagon-fill',            'Peligro'],
            self::INFORMATIVO => ['#0891B2', 'bi-info-circle-fill',          'Informativo'],
            self::SIN_DATOS   => ['#64748B', 'bi-dash-circle',               'Sin datos'],
        ];
        return $m[$estado] ?? $m[self::SIN_DATOS];
    }
}
