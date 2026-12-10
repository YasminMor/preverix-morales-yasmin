USE preverix;

-- Tabla para los informes automáticos de n8n (Sección 5)
CREATE TABLE IF NOT EXISTS informe_auditoria (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fecha_generacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resumen          VARCHAR(1000) NOT NULL,
    total_vacios     INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

-- Tabla para guardar los planes R01 aceptados (Sección 4.4 y 4.5)
CREATE TABLE IF NOT EXISTS plan_r01 (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id    INT UNSIGNED NOT NULL DEFAULT 1,
    fecha_aceptacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    plan_json        LONGTEXT NOT NULL,
    vacios_json      TEXT NOT NULL,
    advertencia      VARCHAR(255) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB;