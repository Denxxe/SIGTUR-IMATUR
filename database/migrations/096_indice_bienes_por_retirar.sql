-- ── Migración 096 — Índice «por retirar» con el estatus vigente ──
-- La mig. 067 creó idx_inventario_por_retirar filtrando estatus = 'Dado de baja', pero la mig. 076
-- renombró ese estatus a 'Desincorporado': el índice quedó sin usarse. Se recrea. Idempotente.
DROP INDEX IF EXISTS idx_inventario_por_retirar;
CREATE INDEX IF NOT EXISTS idx_inventario_por_retirar
    ON inventario (retirado_alcaldia)
    WHERE estatus = 'Desincorporado' AND retirado_alcaldia = FALSE;
