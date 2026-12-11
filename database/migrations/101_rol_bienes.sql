-- ── Migración 101 — El rol «Inventario» pasa a llamarse «Bienes» ──
-- Pedido de IMATUR (2026-12-11): que la palabra «Inventario» no aparezca en el sistema;
-- el módulo se llama Bienes. El código no depende del nombre del rol (se identifica por
-- id y permisos), así que solo cambia lo que se ve. Solo toca el rol si conserva el
-- nombre original (si ya lo renombraron a mano, se respeta). Idempotente.
UPDATE roles
   SET nombre = 'Bienes',
       descripcion = CASE WHEN descripcion = 'Gestión de bienes institucionales'
                          THEN 'Gestión de los bienes de la institución' ELSE descripcion END
 WHERE nombre = 'Inventario'
   AND NOT EXISTS (SELECT 1 FROM roles r2 WHERE r2.nombre = 'Bienes');
