-- ENMIENDA AL DISENO (design.md) - Dia 4. Ejecutar en la base 'preverix'. Sintaxis MariaDB (XAMPP).

-- E-1: tipo de fuente (lo necesita VR-4 para asignar el estado)
ALTER TABLE fuente ADD COLUMN IF NOT EXISTS tipo_fuente
  ENUM('oficial_cliente','declaracion_profesional','tercero') NOT NULL DEFAULT 'tercero';

-- E-2: dos estados nuevos que el Reto 4 exige y el ENUM original de 7 valores no tenia
ALTER TABLE afirmacion MODIFY estado_evidencia ENUM(
  'confirmado_cliente','publicado_oficial','corroborado','fuente_unica','sugerido',
  'sin_hallazgos','en_conflicto','declarado_profesional','reportado_tercero') NOT NULL;

-- E-3: idioma y traduccion de la afirmacion (INV-2) y huella para idempotencia (VR-7)
ALTER TABLE afirmacion ADD COLUMN IF NOT EXISTS idioma VARCHAR(5) NULL;
ALTER TABLE afirmacion ADD COLUMN IF NOT EXISTS traduccion_es TEXT NULL;
ALTER TABLE afirmacion ADD COLUMN IF NOT EXISTS huella CHAR(40) NULL;
ALTER TABLE afirmacion ADD UNIQUE INDEX IF NOT EXISTS uq_afirmacion_huella (huella);

-- E-4: marca de vacante en el cargo (cargo sin titular que nace de una oferta de empleo)
ALTER TABLE cargo ADD COLUMN IF NOT EXISTS es_vacante TINYINT(1) NOT NULL DEFAULT 0;

-- E-5: registro de descartes (VR-8)
CREATE TABLE IF NOT EXISTS descarte (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fuente_id INT NOT NULL,
  regla VARCHAR(10) NOT NULL,
  motivo VARCHAR(300) NOT NULL,
  afirmacion_json TEXT NOT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (fuente_id) REFERENCES fuente(id)
);
