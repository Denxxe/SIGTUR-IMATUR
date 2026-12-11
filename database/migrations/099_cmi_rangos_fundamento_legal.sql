-- ─────────────────────────────────────────────────────────────────────────────
-- Migración 099 — Correcciones de la pre-defensa (2026-12-09)
--
-- 1. CMI: los rangos de alerta de los ocho indicadores del Cuadro de Mando
--    Integral (Apéndice D del tomo, Tabla 133 «Mapa Estratégico») pasan a
--    /config. Antes la pantalla usaba umbrales propios que no coincidían con
--    los del tomo (Ocupación verde desde 90 %, Cancelación roja desde 10 %…).
--    Por cada indicador se guarda el límite DESEABLE y el de PELIGRO; entre los
--    dos queda la franja de PRECAUCIÓN. La dirección (más es mejor / menos es
--    mejor) la fija el modelo Cmi, no la configuración.
--
-- 2. Amonestaciones: cada una guarda su fundamento legal (literal del art. 79
--    de la LOTTT) y un número de acta propio (AMON-NNN/AAAA), para imprimir el
--    Acta de Amonestación. El texto del artículo se copia al registrarla: si
--    el catálogo cambia, el acta ya emitida no se altera.
--
-- 3. Constancias: fundamento legal configurable por tipo. Solo la de egreso
--    trae uno por defecto (art. 84 LOTTT: constancia a la terminación de la
--    relación de trabajo); el resto queda vacío hasta que Talento Humano lo
--    indique en /config.
--
-- Idempotente.
-- ─────────────────────────────────────────────────────────────────────────────

INSERT INTO configuracion_sistema (clave, valor, descripcion) VALUES
  ('cmi_finalizacion_deseable', '90', 'CMI · Impacto Social · Finalización de rutas y actividades: deseable desde (%)'),
  ('cmi_finalizacion_peligro',  '70', 'CMI · Impacto Social · Finalización de rutas y actividades: peligro por debajo de (%)'),
  ('cmi_instituciones_deseable','95', 'CMI · Impacto Social · Cobertura de instituciones atendidas: deseable desde (%)'),
  ('cmi_instituciones_peligro', '85', 'CMI · Impacto Social · Cobertura de instituciones atendidas: peligro por debajo de (%)'),
  ('cmi_inclusiva_deseable',    '80', 'CMI · Cliente · Atención inclusiva: deseable desde (%)'),
  ('cmi_inclusiva_peligro',     '70', 'CMI · Cliente · Atención inclusiva: peligro por debajo de (%)'),
  ('cmi_cancelacion_deseable',  '10', 'CMI · Procesos Internos · Cancelación de salidas: deseable por debajo de (%)'),
  ('cmi_cancelacion_peligro',   '25', 'CMI · Procesos Internos · Cancelación de salidas: peligro por encima de (%)'),
  ('cmi_deterioro_deseable',    '15', 'CMI · Procesos Internos · Deterioro de bienes: deseable por debajo de (%)'),
  ('cmi_deterioro_peligro',     '25', 'CMI · Procesos Internos · Deterioro de bienes: peligro por encima de (%)'),
  ('cmi_ocupacion_deseable',    '80', 'CMI · Aprendizaje · Ocupación de actividades formativas: deseable desde (%)'),
  ('cmi_ocupacion_peligro',     '65', 'CMI · Aprendizaje · Ocupación de actividades formativas: peligro por debajo de (%)'),
  ('cmi_adopcion_deseable',     '90', 'CMI · Aprendizaje · Adopción del sistema: deseable desde (%)'),
  ('cmi_adopcion_peligro',      '75', 'CMI · Aprendizaje · Adopción del sistema: peligro por debajo de (%)'),
  ('correlativo_oficio_amonestacion', '0',  'Último número de Acta de Amonestación emitido (AMON-NNN/AAAA).'),
  ('ano_correlativo_amonestacion', EXTRACT(YEAR FROM CURRENT_DATE)::TEXT, 'Año del correlativo de actas de amonestación.'),
  ('fundamento_constancia_trabajo',   '', 'Fundamento legal que se cita al pie de la Constancia de Trabajo (vacío = no se cita).'),
  ('fundamento_constancia_bancaria',  '', 'Fundamento legal de la Constancia para Trámite Bancario (vacío = no se cita).'),
  ('fundamento_constancia_horario',   '', 'Fundamento legal de la Constancia de Horario (vacío = no se cita).'),
  ('fundamento_constancia_funciones', '', 'Fundamento legal de la Constancia de Funciones (vacío = no se cita).'),
  ('fundamento_constancia_antiguedad','', 'Fundamento legal de la Constancia de Antigüedad (vacío = no se cita).'),
  ('fundamento_constancia_egreso',
   'el artículo 84 de la Ley Orgánica del Trabajo, los Trabajadores y las Trabajadoras (LOTTT), Gaceta Oficial N° 6.076 Extraordinario del 7 de mayo de 2012',
   'Fundamento legal de la Constancia de Egreso (art. 84 LOTTT: constancia a la terminación de la relación de trabajo).')
ON CONFLICT (clave) DO NOTHING;

ALTER TABLE amonestaciones ADD COLUMN IF NOT EXISTS numero VARCHAR(30);
ALTER TABLE amonestaciones ADD COLUMN IF NOT EXISTS articulo VARCHAR(20);
ALTER TABLE amonestaciones ADD COLUMN IF NOT EXISTS fundamento_legal TEXT;
COMMENT ON COLUMN amonestaciones.numero IS 'N° del Acta de Amonestación (AMON-NNN/AAAA). Se asigna al emitir el acta por primera vez; no se recicla (mig. 099).';
COMMENT ON COLUMN amonestaciones.articulo IS 'Código del literal de la LOTTT en Amonestacion::FUNDAMENTOS (p. ej. 79-f). NULL = sin fundamento elegido (mig. 099).';
COMMENT ON COLUMN amonestaciones.fundamento_legal IS 'Texto del artículo copiado al registrar: el acta emitida no cambia si el catálogo se corrige después (mig. 099).';
CREATE UNIQUE INDEX IF NOT EXISTS ux_amonestaciones_numero ON amonestaciones (numero) WHERE numero IS NOT NULL;
