-- PREVERIX · Día 3 · schema.sql
-- MySQL / MariaDB (XAMPP). Importar desde phpMyAdmin (pestaña Importar) o con: mysql -u root < schema.sql
-- Los invariantes se hacen cumplir EN LA BASE; la aplicación los valida además.

CREATE DATABASE IF NOT EXISTS preverix CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE preverix;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS accion;
DROP TABLE IF EXISTS afirmacion;
DROP TABLE IF EXISTS vinculo;
DROP TABLE IF EXISTS persona;
DROP TABLE IF EXISTS cargo;
DROP TABLE IF EXISTS fuente;
DROP TABLE IF EXISTS celda_matriz;
DROP TABLE IF EXISTS expediente;
DROP TABLE IF EXISTS organizacion;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. ORGANIZACION -----------------------------------------------------------
CREATE TABLE organizacion (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    razon_social     VARCHAR(200) NOT NULL,
    nombre_comercial VARCHAR(200) NOT NULL,
    alias_es         VARCHAR(200) NULL,
    alias_en         VARCHAR(200) NULL,
    dominio_oficial  VARCHAR(200) NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

-- 2. FUENTE -----------------------------------------------------------------
-- INV-4: fecha_consulta obligatoria (NOT NULL); fecha_dato admite nulo.
-- INV-8: toda fuente simulada lleva identificador que empieza por DEMO-.
CREATE TABLE fuente (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identificador_demo  VARCHAR(30)  NULL,
    enlace_o_documento  VARCHAR(500) NOT NULL,
    titulo              VARCHAR(300) NOT NULL,
    autor               VARCHAR(200) NULL,
    seccion             VARCHAR(200) NULL,
    emisor_original     VARCHAR(200) NOT NULL,
    fecha_dato          DATE NULL,
    fecha_consulta      DATE NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fuente_demo (identificador_demo),
    CONSTRAINT ck_fuente_demo CHECK (identificador_demo IS NULL OR identificador_demo LIKE 'DEMO-%')
) ENGINE=InnoDB;

-- 3. EXPEDIENTE -------------------------------------------------------------
CREATE TABLE expediente (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id       INT UNSIGNED NOT NULL,
    pais                  VARCHAR(80)  NOT NULL,
    oferta                VARCHAR(500) NOT NULL,
    ruta                  VARCHAR(200) NOT NULL,
    objetivo              VARCHAR(500) NOT NULL,
    idiomas               VARCHAR(100) NOT NULL,
    decision_profundidad  VARCHAR(100) NOT NULL DEFAULT 'Estándar',
    decision_modo         VARCHAR(100) NOT NULL DEFAULT 'Desde cero',
    decision_formato      VARCHAR(100) NOT NULL DEFAULT 'PDF con anexo de fuentes',
    tope_llamadas_ia      INT UNSIGNED NOT NULL DEFAULT 20,
    PRIMARY KEY (id),
    CONSTRAINT fk_expediente_org FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
) ENGINE=InnoDB;

-- 4. CELDA_MATRIZ -----------------------------------------------------------
CREATE TABLE celda_matriz (
    id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id          INT UNSIGNED NOT NULL,
    familia_funcional      ENUM('Compras de bienes','Materiales y almacenes','Usuario técnico') NOT NULL,
    nivel                  ENUM('Gerencia','Jefatura / Superintendencia','Profesional') NOT NULL,
    aplicabilidad          VARCHAR(40) NOT NULL DEFAULT 'Aplica',
    prioridad              ENUM('Crítica','Alta','Media','Baja') NOT NULL,
    estado_investigacion   ENUM('pendiente','sin_hallazgos_a_la_fecha','con_hallazgos') NOT NULL DEFAULT 'pendiente',
    fecha_ultima_consulta  DATE NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_celda (expediente_id, familia_funcional, nivel),
    CONSTRAINT fk_celda_exp FOREIGN KEY (expediente_id) REFERENCES expediente (id)
) ENGINE=InnoDB;

-- 5. CARGO ------------------------------------------------------------------
-- INV-2: título original, idioma del título y traducción (la traducción admite nulo).
-- INV-8: todo cargo simulado lleva identificador DEMO-.
CREATE TABLE cargo (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id     INT UNSIGNED NOT NULL,
    celda_matriz_id     INT UNSIGNED NULL,
    identificador_demo  VARCHAR(30)  NULL,
    titulo_original     VARCHAR(250) NOT NULL,
    idioma_titulo       ENUM('es','en') NOT NULL,
    traduccion_titulo   VARCHAR(250) NULL,
    familia_funcional   ENUM('Compras de bienes','Materiales y almacenes','Usuario técnico') NOT NULL,
    nivel               ENUM('Gerencia','Jefatura / Superintendencia','Profesional') NOT NULL,
    pertinencia         ENUM('alta','media','baja') NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cargo_demo (identificador_demo),
    CONSTRAINT fk_cargo_org   FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_cargo_celda FOREIGN KEY (celda_matriz_id) REFERENCES celda_matriz (id),
    CONSTRAINT ck_cargo_demo  CHECK (identificador_demo IS NULL OR identificador_demo LIKE 'DEMO-%')
) ENGINE=InnoDB;

-- 6. PERSONA ----------------------------------------------------------------
-- INV-3: la tabla no tiene ninguna columna de cargo.
-- INV-8: identificador DEMO- obligatorio si no hay fuente oficial; sin columnas de correo ni teléfono.
CREATE TABLE persona (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identificador_demo  VARCHAR(30)  NULL,
    nombre              VARCHAR(200) NOT NULL,
    fuente_oficial_id   INT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_persona_demo (identificador_demo),
    CONSTRAINT fk_persona_fuente FOREIGN KEY (fuente_oficial_id) REFERENCES fuente (id),
    CONSTRAINT ck_persona_demo_formato CHECK (identificador_demo IS NULL OR identificador_demo LIKE 'DEMO-%'),
    CONSTRAINT ck_persona_demo_o_fuente CHECK (identificador_demo IS NOT NULL OR fuente_oficial_id IS NOT NULL)
) ENGINE=InnoDB;

-- 7. VINCULO ----------------------------------------------------------------
-- INV-3: cargo_id admite nulo (persona sin cargo conocido). La sede nunca queda vacía.
CREATE TABLE vinculo (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    persona_id       INT UNSIGNED NOT NULL,
    organizacion_id  INT UNSIGNED NOT NULL,
    cargo_id         INT UNSIGNED NULL,
    sede             ENUM('corporativa','operativa','no_especificada') NOT NULL DEFAULT 'no_especificada',
    fecha_inicio     DATE NULL,
    fecha_fin        DATE NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_vinculo_persona FOREIGN KEY (persona_id)      REFERENCES persona (id),
    CONSTRAINT fk_vinculo_org     FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_vinculo_cargo   FOREIGN KEY (cargo_id)        REFERENCES cargo (id)
) ENGINE=InnoDB;

-- 8. AFIRMACION -------------------------------------------------------------
-- INV-1: fuente_id NOT NULL con clave foránea (más el trigger de abajo, con mensaje claro).
-- INV-5: estado_evidencia (7 valores) y vigencia (3 valores) como ENUM.
-- INV-6: version + es_historico; los triggers impiden editar valores o borrar.
CREATE TABLE afirmacion (
    id                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sujeto_tipo               ENUM('organizacion','cargo','persona','vinculo') NOT NULL,
    sujeto_id                 INT UNSIGNED NOT NULL,
    atributo                  VARCHAR(100) NOT NULL,
    valor                     VARCHAR(1000) NOT NULL,
    texto_literal             VARCHAR(1000) NULL,
    fuente_id                 INT UNSIGNED NOT NULL,
    estado_evidencia          ENUM('confirmado_cliente','publicado_oficial','corroborado','fuente_unica','sugerido','sin_hallazgos','en_conflicto') NOT NULL,
    vigencia                  ENUM('vigente_con_evidencia','vigencia_pendiente','desactualizada') NOT NULL,
    version                   INT UNSIGNED NOT NULL DEFAULT 1,
    es_historico              TINYINT(1) NOT NULL DEFAULT 0,
    reemplaza_afirmacion_id   INT UNSIGNED NULL,
    validado_usuario          TINYINT(1) NOT NULL DEFAULT 0,
    fecha_validacion_usuario  DATE NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_afirmacion_version (sujeto_tipo, sujeto_id, atributo, version),
    KEY ix_afirmacion_sujeto (sujeto_tipo, sujeto_id),
    CONSTRAINT fk_afirmacion_fuente    FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT fk_afirmacion_reemplaza FOREIGN KEY (reemplaza_afirmacion_id) REFERENCES afirmacion (id),
    CONSTRAINT ck_afirmacion_version CHECK (version >= 1)
) ENGINE=InnoDB;

-- 9. ACCION -----------------------------------------------------------------
CREATE TABLE accion (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id  INT UNSIGNED NOT NULL,
    cargo_id       INT UNSIGNED NULL,
    paso           VARCHAR(200) NOT NULL,
    responsable    VARCHAR(200) NULL,
    fecha          DATE NULL,
    canal          VARCHAR(200) NULL,
    estado         ENUM('pendiente','en_gestion','completado','bloqueado','no_requerido') NOT NULL DEFAULT 'pendiente',
    PRIMARY KEY (id),
    CONSTRAINT fk_accion_exp   FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_accion_cargo FOREIGN KEY (cargo_id)      REFERENCES cargo (id)
) ENGINE=InnoDB;

-- TRIGGERS ------------------------------------------------------------------
DELIMITER $$

-- INV-1: una afirmación sin fuente no se guarda.
CREATE TRIGGER trg_afirmacion_requiere_fuente
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
    IF NEW.fuente_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'INV-1: una afirmacion sin fuente no se guarda';
    END IF;
END$$

-- INV-6: una afirmación nunca se edita. Solo se permite marcarla como histórica
-- (es_historico 0 -> 1) o registrar la validación del usuario (campo aparte).
CREATE TRIGGER trg_afirmacion_no_editar
BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
    IF OLD.es_historico = 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'INV-6: una afirmacion historica no se modifica';
    END IF;
    IF NOT (NEW.sujeto_tipo = OLD.sujeto_tipo
        AND NEW.sujeto_id = OLD.sujeto_id
        AND NEW.atributo = OLD.atributo
        AND NEW.valor = OLD.valor
        AND NEW.texto_literal <=> OLD.texto_literal
        AND NEW.fuente_id = OLD.fuente_id
        AND NEW.estado_evidencia = OLD.estado_evidencia
        AND NEW.vigencia = OLD.vigencia
        AND NEW.version = OLD.version
        AND NEW.reemplaza_afirmacion_id <=> OLD.reemplaza_afirmacion_id) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'INV-6: no se actualiza una afirmacion; se inserta una version nueva';
    END IF;
END$$

-- INV-6: una afirmación no se borra.
CREATE TRIGGER trg_afirmacion_no_borrar
BEFORE DELETE ON afirmacion
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'INV-6: una afirmacion no se borra; queda como historica';
END$$

DELIMITER ;
