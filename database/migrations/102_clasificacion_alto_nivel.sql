-- ── Migración 102 — «Alto nivel (libre nombramiento)» es una CLASIFICACIÓN del empleado ──
-- Corrige el enfoque de la mig. 100 (2026-12-11): IMATUR aclaró que el libre nombramiento
-- no lo decide el cargo, sino la clasificación del empleado (junto a Empleado y Obrero).
-- Quien es «Alto Nivel» lo nombra la Presidencia y no tiene tipo de contrato Fijo/Contratado
-- ni vencimiento: su tipo_contrato es siempre 'Libre Nombramiento'.
--
-- Datos: la mig. 100 había pasado a libre nombramiento a quien ocupaba un cargo de
-- Presidencia o Dirección; esas personas quedan con clasificación «Alto Nivel» (se
-- pueden cambiar desde «Editar»). Idempotente.

ALTER TABLE empleados DROP CONSTRAINT IF EXISTS empleados_clasificacion_check;
ALTER TABLE empleados ADD CONSTRAINT empleados_clasificacion_check
    CHECK (clasificacion IS NULL OR clasificacion IN ('Empleado', 'Obrero', 'Alto Nivel'));

COMMENT ON COLUMN empleados.clasificacion IS
  'Empleado | Obrero | Alto Nivel (libre nombramiento por la Presidencia; implica tipo_contrato = Libre Nombramiento, mig. 102).';

-- Los de libre nombramiento de la mig. 100 → clasificación Alto Nivel.
UPDATE empleados SET clasificacion = 'Alto Nivel'
 WHERE tipo_contrato = 'Libre Nombramiento'
   AND clasificacion IS DISTINCT FROM 'Alto Nivel';

-- Y al revés: toda clasificación Alto Nivel es de libre nombramiento, sin vencimiento.
UPDATE empleados SET tipo_contrato = 'Libre Nombramiento', fecha_vencimiento_contrato = NULL
 WHERE clasificacion = 'Alto Nivel'
   AND (tipo_contrato IS DISTINCT FROM 'Libre Nombramiento' OR fecha_vencimiento_contrato IS NOT NULL);
