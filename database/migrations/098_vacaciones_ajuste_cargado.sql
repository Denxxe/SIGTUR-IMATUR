-- ── Migración 098 — Vacaciones: saber si ya se cargaron los días disfrutados antes del sistema ──
-- El saldo = derecho acumulado − días disfrutados antes del sistema (ajuste inicial) − días en el sistema.
-- Con el ajuste en 0 por defecto no se distinguía «disfrutó 0 días» de «nadie lo ha cargado», y un
-- trabajador con 30 años de servicio salía con cientos de días pendientes (p. ej. 794). Decisión del
-- cliente 2026-12-03: los días disfrutados se deben cargar y el contador no puede dar un saldo falso.
-- Desde ahora el saldo de quien tiene al menos un año de servicio queda «sin verificar» hasta que
-- Talento Humano cargue el ajuste (aunque sea 0), y no se le registran vacaciones hasta entonces.
-- Idempotente.
ALTER TABLE empleados ADD COLUMN IF NOT EXISTS vacaciones_ajuste_cargado BOOLEAN NOT NULL DEFAULT FALSE;
COMMENT ON COLUMN empleados.vacaciones_ajuste_cargado IS
  'TRUE = Talento Humano ya cargó los días de vacaciones disfrutados antes del sistema (vacaciones_ajuste_dias, aunque sea 0). Mientras sea FALSE el saldo se muestra «sin verificar» (mig. 098).';

-- Quien ya tenía un ajuste distinto de 0 lo cargó alguien a propósito.
UPDATE empleados SET vacaciones_ajuste_cargado = TRUE
 WHERE vacaciones_ajuste_cargado = FALSE AND vacaciones_ajuste_dias > 0;
