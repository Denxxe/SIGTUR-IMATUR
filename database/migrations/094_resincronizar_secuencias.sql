-- ── Migración 094 — Resincronizar todas las secuencias de id ──
-- Si se insertaron filas con id explícito (cargas, restauraciones), la secuencia queda atrás
-- y el siguiente INSERT choca con un id existente ("llave duplicada"). Se encontró en talleres
-- (talleres_id_seq detrás del taller #22). Esto recorre TODAS las columnas con secuencia propia
-- y la lleva al máximo id de su tabla, sin bajarla nunca. Idempotente: se puede correr siempre.
DO $$
DECLARE r record; v_max bigint;
BEGIN
  FOR r IN
    SELECT s.relname AS seq, t.relname AS tabla, a.attname AS col
      FROM pg_class s
      JOIN pg_depend d    ON d.objid = s.oid AND d.deptype IN ('a', 'i')
      JOIN pg_class t     ON t.oid = d.refobjid
      JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = d.refobjsubid
      JOIN pg_namespace n ON n.oid = s.relnamespace
     WHERE s.relkind = 'S' AND n.nspname = 'public'
  LOOP
    EXECUTE format('SELECT COALESCE(MAX(%I), 0) FROM public.%I', r.col, r.tabla) INTO v_max;
    IF v_max > 0 THEN
      EXECUTE format('SELECT setval(%L, GREATEST(%s, (SELECT last_value FROM public.%I)))',
                     'public.' || r.seq, v_max, r.seq);
    END IF;
  END LOOP;
END $$;
