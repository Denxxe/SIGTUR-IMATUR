-- ── Migración 095 — Permiso «Recepción: registrar visitas» (VisitantesEscritura) ──
-- Tener Recepción (VisitantesController) daba también el registro de visitas, así que el rol
-- Solo Lectura (6) podía escribir en la bitácora de visitas. Pasa a ser una capacidad aparte,
-- igual que InventarioEscritura (mig. 084): se le da a todo rol que hoy tiene Recepción,
-- MENOS al de Solo Lectura. El Administrador la tiene por su comodín '*'. Idempotente.
INSERT INTO permisos_rol (id_rol, modulo)
SELECT p.id_rol, 'VisitantesEscritura'
  FROM permisos_rol p
 WHERE p.modulo = 'VisitantesController'
   AND p.id_rol <> 6
ON CONFLICT (id_rol, modulo) DO NOTHING;
