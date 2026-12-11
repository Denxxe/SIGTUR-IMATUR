-- ── Migración 100 — Cargos de alto nivel: «Libre Nombramiento» ──
-- Pedido de IMATUR (2026-12-11): los cargos de ALTO NIVEL (Presidencia y Dirección,
-- `Nomina::NIVELES_ALTO_NIVEL`) no son ni Fijos ni Contratados: los nombra y remueve
-- libremente la Presidencia y no tienen un tiempo de contrato estipulado. Hasta ahora
-- se registraban como «Fijo». Se agrega el valor y se pasa a él a quien ya ocupa un
-- cargo de alto nivel. La nómina, el bono vacacional y la liquidación los siguen
-- tratando igual que antes (como no contratados). Idempotente.

ALTER TABLE empleados DROP CONSTRAINT IF EXISTS empleados_tipo_contrato_check;
ALTER TABLE empleados ADD CONSTRAINT empleados_tipo_contrato_check
    CHECK (tipo_contrato IN ('Fijo', 'Contratado', 'Libre Nombramiento'));

COMMENT ON COLUMN empleados.tipo_contrato IS
  'Fijo | Contratado | Libre Nombramiento (cargos de alto nivel: Presidencia y Dirección, sin vencimiento; mig. 100).';

UPDATE empleados e
   SET tipo_contrato = 'Libre Nombramiento',
       fecha_vencimiento_contrato = NULL
  FROM cargos c
 WHERE c.id = e.id_cargo
   AND c.nivel_jerarquico IN ('Presidencia', 'Dirección')
   AND e.tipo_contrato IS DISTINCT FROM 'Libre Nombramiento';
