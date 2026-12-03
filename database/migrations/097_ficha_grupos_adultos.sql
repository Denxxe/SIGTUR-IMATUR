-- ── Migración 097 — Ficha Institucional: grupos de ADULTOS contados aparte ──
-- Hasta ahora todo renglón de institución de la ficha sumaba a niñas/niños, así que
-- un grupo de adultos (club de abuelos, universidad, comunidad) salía en los reportes
-- como menores. IMATUR decidió (2026-12-03) que los adultos se cuentan por separado:
-- cada renglón dice si el grupo es de niños o de adultos, y los adultos suman a
-- mujeres/hombres en vez de niñas/niños. Idempotente.
ALTER TABLE ruta_ficha_grupos ADD COLUMN IF NOT EXISTS es_adulto BOOLEAN NOT NULL DEFAULT FALSE;
COMMENT ON COLUMN ruta_ficha_grupos.es_adulto IS
  'TRUE = el renglón es un grupo de ADULTOS: suma a ruta_informes.mujeres/hombres, no a ninas/ninos (mig. 097). Solo aplica a tipo Institucion.';

-- Renglones ya cargados cuya edad mínima es de mayor de edad: eran adultos mal contados.
UPDATE ruta_ficha_grupos SET es_adulto = TRUE
 WHERE tipo = 'Institucion' AND es_adulto = FALSE AND edad_min >= 18;

-- Recalcula los derivados de las fichas afectadas (mismo cálculo que RutaFicha::totales()).
UPDATE ruta_informes ri SET
    ninas   = s.ninas,
    ninos   = s.ninos,
    mujeres = COALESCE(ri.docentes_f, 0) + COALESCE(ri.representantes_f, 0) + s.adult_f,
    hombres = COALESCE(ri.docentes_m, 0) + COALESCE(ri.representantes_m, 0) + s.adult_m,
    total_atendidos = s.ninas + s.ninos
                    + COALESCE(ri.docentes_f, 0) + COALESCE(ri.representantes_f, 0) + s.adult_f
                    + COALESCE(ri.docentes_m, 0) + COALESCE(ri.representantes_m, 0) + s.adult_m
  FROM (SELECT id_informe,
               SUM(CASE WHEN tipo = 'Institucion' AND NOT es_adulto THEN femenino  ELSE 0 END) AS ninas,
               SUM(CASE WHEN tipo = 'Institucion' AND NOT es_adulto THEN masculino ELSE 0 END) AS ninos,
               SUM(CASE WHEN tipo = 'Apoyo' OR es_adulto THEN femenino  ELSE 0 END) AS adult_f,
               SUM(CASE WHEN tipo = 'Apoyo' OR es_adulto THEN masculino ELSE 0 END) AS adult_m
          FROM ruta_ficha_grupos WHERE is_active = TRUE GROUP BY id_informe) s
 WHERE s.id_informe = ri.id
   AND ri.id IN (SELECT id_informe FROM ruta_ficha_grupos WHERE es_adulto);
