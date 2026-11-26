-- ─────────────────────────────────────────────────────────────────────────────
-- Migración 093 — Dos reglas que estaban fijas en el código pasan a /config
--
-- Hallado 2026-11-25 al especificar los casos de uso de la tesis (CU-27, CU-36):
--
-- 1. amonestaciones_limite_despido — amonestaciones activas que constituyen
--    causa de despido. Era la constante Amonestacion::LIMITE_DESPIDO = 3.
--    Ahora se lee con Amonestacion::limiteDespido().
--
-- 2. talleres_edad_libre_min / _max — edad del participante SIN cédula en
--    talleres (RN-F16). Era 5-11 escrito a mano en el controlador y en la
--    vista; REGLAS_NEGOCIO_Formacion decía 9 como mínimo. Se deja 5-11 (lo que
--    hacía el sistema) hasta que IMATUR confirme. Se lee con Taller::edadLibre().
--
-- Los valores sembrados son los que ya regían: no cambia ningún comportamiento.
-- Idempotente.
-- ─────────────────────────────────────────────────────────────────────────────

INSERT INTO configuracion_sistema (clave, valor, descripcion) VALUES
  ('amonestaciones_limite_despido', '3',
   'Amonestaciones activas que constituyen causa de despido (RN-RH06). Solo alerta; el egreso es manual.'),
  ('talleres_edad_libre_min', '5',
   'Edad mínima para inscribir en un taller a un participante SIN cédula (RN-F16).'),
  ('talleres_edad_libre_max', '11',
   'Edad máxima para inscribir SIN cédula; de ahí en adelante se exige la cédula (RN-F16).')
ON CONFLICT (clave) DO NOTHING;
