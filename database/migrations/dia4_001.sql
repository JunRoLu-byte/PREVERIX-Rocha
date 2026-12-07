-- PREVERIX D4, migracion unica sobre el esquema D3.
-- Ejecute este mismo archivo una vez con preverix_demo seleccionada y una vez
-- con preverix_real seleccionada (mysql --database=... < dia4_001.sql).
-- Requiere ensayo y respaldo verificado antes de aplicarse a cualquier instalacion
-- de trabajo. El DDL de MySQL hace commits implicitos; no se ofrece rollback global.
-- Las clases de fuentes historicas permanecen NULL y sus evaluaciones no cambian.

SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
SET SESSION foreign_key_checks = 1;

ALTER TABLE fuente
    ADD COLUMN clase_evidencia ENUM(
        'oficial_cliente', 'declaracion_profesional', 'tercero', 'testimonio', 'insuficiente'
    ) NULL AFTER fecha_tipo;

ALTER TABLE cargo
    MODIFY familia ENUM('compras_bienes', 'materiales_almacenes', 'usuario_tecnico', 'contratos') NULL,
    MODIFY nivel ENUM('gerencia', 'jefatura', 'profesional') NULL;

CREATE TABLE unidad_organizativa (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    nombre VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_unidad_codigo_demo (codigo_demo),
    UNIQUE KEY uq_unidad_expediente_nombre (expediente_id, nombre),
    CONSTRAINT fk_unidad_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_unidad_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_unidad_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT ck_unidad_nombre CHECK (REGEXP_LIKE(nombre, '[^[:space:]]')),
    CONSTRAINT ck_unidad_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

ALTER TABLE vinculo
    ADD COLUMN unidad_organizativa_id BIGINT UNSIGNED NULL AFTER cargo_id,
    ADD CONSTRAINT fk_vinculo_unidad FOREIGN KEY (unidad_organizativa_id)
        REFERENCES unidad_organizativa (id);

ALTER TABLE afirmacion
    ADD COLUMN unidad_organizativa_id BIGINT UNSIGNED NULL AFTER organizacion_id,
    DROP CHECK ck_afirmacion_sujeto,
    ADD CONSTRAINT fk_afirmacion_unidad FOREIGN KEY (unidad_organizativa_id)
        REFERENCES unidad_organizativa (id),
    ADD CONSTRAINT ck_afirmacion_sujeto CHECK (
        (organizacion_id IS NOT NULL) + (unidad_organizativa_id IS NOT NULL)
        + (sede_id IS NOT NULL) + (canal_id IS NOT NULL) + (cargo_id IS NOT NULL)
        + (persona_id IS NOT NULL) + (vinculo_id IS NOT NULL) = 1
    );

ALTER TABLE afirmacion_version
    ADD COLUMN idioma VARCHAR(35) NULL AFTER valor,
    ADD COLUMN traduccion_es VARCHAR(255) NULL AFTER idioma,
    ADD CONSTRAINT ck_afirver_traduccion_idioma CHECK (
        traduccion_es IS NULL OR idioma IS NOT NULL
    );

CREATE TABLE presupuesto_ia (
    expediente_id BIGINT UNSIGNED NOT NULL,
    intentos_consumidos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    intentos_reservados SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (expediente_id),
    UNIQUE KEY uq_presupuesto_codigo_demo (codigo_demo),
    CONSTRAINT fk_presupuesto_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_presupuesto_cupos CHECK (
        intentos_consumidos <= 20 AND intentos_reservados <= 20
        AND intentos_consumidos + intentos_reservados <= 20
    ),
    CONSTRAINT ck_presupuesto_codigo_demo CHECK (
        codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-'
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE operacion_ia (
    id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    expediente_id BIGINT UNSIGNED NOT NULL,
    componente ENUM('C4', 'C5', 'C6') CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    clave_idempotencia CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    estado ENUM('iniciada', 'completada', 'fallada', 'descartada') NOT NULL,
    resultado_json JSON NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_operacion_idempotencia (expediente_id, clave_idempotencia),
    UNIQUE KEY uq_operacion_codigo_demo (codigo_demo),
    CONSTRAINT fk_operacion_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_operacion_resultado CHECK (
        resultado_json IS NULL OR (estado = 'completada' AND JSON_TYPE(resultado_json) = 'OBJECT')
    ),
    CONSTRAINT ck_operacion_codigo_demo CHECK (
        codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-'
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE intento_ia (
    id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    operacion_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    numero_intento SMALLINT UNSIGNED NOT NULL,
    proveedor ENUM('gemini', 'groq') NOT NULL,
    modelo VARCHAR(150) NOT NULL,
    estado ENUM(
        'reservado', 'autorizado', 'en_vuelo', 'enviado_confirmado', 'fallado',
        'sin_confirmacion', 'descartado', 'anulado'
    ) NOT NULL,
    autorizacion_envio CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    motivo VARCHAR(500) NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    consumo DECIMAL(12, 6) NULL,
    intento_groq TINYINT GENERATED ALWAYS AS (
        CASE WHEN proveedor = 'groq' THEN 1 ELSE NULL END
    ) STORED,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_intento_numero (operacion_id, numero_intento),
    UNIQUE KEY uq_intento_groq (operacion_id, intento_groq),
    UNIQUE KEY uq_intento_id_operacion (id, operacion_id),
    UNIQUE KEY uq_intento_codigo_demo (codigo_demo),
    CONSTRAINT fk_intento_operacion FOREIGN KEY (operacion_id) REFERENCES operacion_ia (id),
    CONSTRAINT ck_intento_numero CHECK (numero_intento > 0),
    CONSTRAINT ck_intento_codigo_demo CHECK (
        codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-'
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE ingesta (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    operacion_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    intento_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    texto_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    prompt_version VARCHAR(80) NOT NULL,
    prompt_sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    proveedor ENUM('gemini', 'groq') NOT NULL,
    modelo VARCHAR(150) NOT NULL,
    resultado ENUM('aceptada', 'rechazada', 'fallida') NOT NULL,
    cantidad_afirmaciones SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    cantidad_instrucciones SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    respuesta_json JSON NULL,
    fecha_ingesta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ingesta_operacion_fuente_hash (operacion_id, fuente_id, texto_sha256),
    UNIQUE KEY uq_ingesta_id_expediente (id, expediente_id),
    UNIQUE KEY uq_ingesta_id_fuente (id, fuente_id),
    UNIQUE KEY uq_ingesta_codigo_demo (codigo_demo),
    CONSTRAINT fk_ingesta_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_ingesta_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT fk_ingesta_operacion FOREIGN KEY (operacion_id) REFERENCES operacion_ia (id),
    CONSTRAINT fk_ingesta_intento_operacion FOREIGN KEY (intento_id, operacion_id)
        REFERENCES intento_ia (id, operacion_id),
    CONSTRAINT ck_ingesta_hashes CHECK (
        REGEXP_LIKE(texto_sha256, '^[0-9a-f]{64}$')
        AND REGEXP_LIKE(prompt_sha256, '^[0-9a-f]{64}$')
    ),
    CONSTRAINT ck_ingesta_respuesta CHECK (
        respuesta_json IS NULL OR (
            JSON_TYPE(respuesta_json) = 'OBJECT' AND JSON_LENGTH(respuesta_json) = 2
            AND JSON_CONTAINS_PATH(respuesta_json, 'all',
                '$.afirmaciones', '$.instrucciones_detectadas')
            AND JSON_TYPE(JSON_EXTRACT(respuesta_json, '$.afirmaciones')) = 'ARRAY'
            AND JSON_TYPE(JSON_EXTRACT(respuesta_json, '$.instrucciones_detectadas')) = 'ARRAY'
            AND cantidad_afirmaciones = JSON_LENGTH(JSON_EXTRACT(respuesta_json, '$.afirmaciones'))
            AND cantidad_instrucciones = JSON_LENGTH(JSON_EXTRACT(respuesta_json, '$.instrucciones_detectadas'))
        )
    ),
    CONSTRAINT ck_ingesta_aceptada CHECK (
        resultado <> 'aceptada' OR respuesta_json IS NOT NULL
    ),
    CONSTRAINT ck_ingesta_codigo_demo CHECK (
        codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-'
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE propuesta (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    ingesta_id BIGINT UNSIGNED NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    sujeto_tipo ENUM('organizacion', 'cargo', 'persona') NOT NULL,
    sujeto VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
    atributo ENUM('titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia') NOT NULL,
    valor TEXT NOT NULL,
    texto_literal TEXT NOT NULL,
    idioma ENUM('es', 'en') NOT NULL,
    traduccion_es TEXT NULL,
    es_inferencia BOOLEAN NOT NULL,
    es_vacante BOOLEAN NOT NULL,
    propuesta_json JSON NOT NULL,
    huella_identidad BINARY(32) NOT NULL,
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    fecha_llegada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_propuesta_codigo_demo (codigo_demo),
    UNIQUE KEY uq_propuesta_version (afirmacion_version_id),
    UNIQUE KEY uq_propuesta_id_expediente (id, expediente_id),
    UNIQUE KEY uq_propuesta_id_fuente (id, fuente_id),
    CONSTRAINT fk_propuesta_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_propuesta_ingesta_expediente FOREIGN KEY (ingesta_id, expediente_id)
        REFERENCES ingesta (id, expediente_id),
    CONSTRAINT fk_propuesta_ingesta_fuente FOREIGN KEY (ingesta_id, fuente_id)
        REFERENCES ingesta (id, fuente_id),
    CONSTRAINT ck_propuesta_textos CHECK (
        REGEXP_LIKE(sujeto, '[^[:space:]]') AND REGEXP_LIKE(valor, '[^[:space:]]')
        AND REGEXP_LIKE(texto_literal, '[^[:space:]]')
    ),
    CONSTRAINT ck_propuesta_json CHECK (
        JSON_TYPE(propuesta_json) = 'OBJECT' AND JSON_LENGTH(propuesta_json) = 9
        AND JSON_CONTAINS_PATH(propuesta_json, 'all',
            '$.sujeto_tipo', '$.sujeto', '$.atributo', '$.valor', '$.texto_literal',
            '$.idioma', '$.traduccion_es', '$.es_inferencia', '$.es_vacante')
        AND JSON_TYPE(JSON_EXTRACT(propuesta_json, '$.sujeto_tipo')) = 'STRING'
        AND JSON_TYPE(JSON_EXTRACT(propuesta_json, '$.sujeto')) = 'STRING'
        AND JSON_TYPE(JSON_EXTRACT(propuesta_json, '$.atributo')) = 'STRING'
        AND JSON_TYPE(JSON_EXTRACT(propuesta_json, '$.valor')) = 'STRING'
        AND JSON_TYPE(JSON_EXTRACT(propuesta_json, '$.texto_literal')) = 'STRING'
        AND JSON_TYPE(JSON_EXTRACT(propuesta_json, '$.idioma')) = 'STRING'
        AND JSON_TYPE(JSON_EXTRACT(propuesta_json, '$.traduccion_es')) IN ('STRING', 'NULL')
        AND JSON_TYPE(JSON_EXTRACT(propuesta_json, '$.es_inferencia')) = 'BOOLEAN'
        AND JSON_TYPE(JSON_EXTRACT(propuesta_json, '$.es_vacante')) = 'BOOLEAN'
    ),
    CONSTRAINT ck_propuesta_codigo_demo CHECK (
        codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-'
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE descarte (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    ingesta_id BIGINT UNSIGNED NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    regla VARCHAR(80) NOT NULL,
    motivo VARCHAR(500) NOT NULL,
    payload_enmascarado MEDIUMTEXT NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_descarte_codigo_demo (codigo_demo),
    CONSTRAINT fk_descarte_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_descarte_ingesta_expediente FOREIGN KEY (ingesta_id, expediente_id)
        REFERENCES ingesta (id, expediente_id),
    CONSTRAINT fk_descarte_ingesta_fuente FOREIGN KEY (ingesta_id, fuente_id)
        REFERENCES ingesta (id, fuente_id),
    CONSTRAINT ck_descarte_textos CHECK (
        REGEXP_LIKE(regla, '[^[:space:]]') AND REGEXP_LIKE(motivo, '[^[:space:]]')
    ),
    CONSTRAINT ck_descarte_codigo_demo CHECK (
        codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-'
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE extraccion_identidad (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    propuesta_id BIGINT UNSIGNED NOT NULL,
    huella_identidad BINARY(32) NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_extraccion_fuente_huella (fuente_id, huella_identidad),
    UNIQUE KEY uq_extraccion_propuesta (propuesta_id),
    UNIQUE KEY uq_extraccion_codigo_demo (codigo_demo),
    CONSTRAINT fk_extraccion_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_extraccion_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT fk_extraccion_propuesta_expediente FOREIGN KEY (propuesta_id, expediente_id)
        REFERENCES propuesta (id, expediente_id),
    CONSTRAINT ck_extraccion_codigo_demo CHECK (
        codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-'
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

ALTER TABLE afirmacion_version
    DROP CHECK ck_afirver_procedencia_d3,
    ADD CONSTRAINT fk_afirver_propuesta FOREIGN KEY (propuesta_origen_id) REFERENCES propuesta (id);

ALTER TABLE propuesta
    ADD CONSTRAINT fk_propuesta_version FOREIGN KEY (afirmacion_version_id)
        REFERENCES afirmacion_version (id);

ALTER TABLE revision
    DROP FOREIGN KEY fk_revision_version,
    DROP CHECK ck_revision_procedencia_d3,
    MODIFY afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD CONSTRAINT fk_revision_propuesta FOREIGN KEY (propuesta_id) REFERENCES propuesta (id),
    ADD CONSTRAINT fk_revision_version_d4 FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    ADD CONSTRAINT ck_revision_sujeto CHECK (
        (propuesta_id IS NOT NULL) + (afirmacion_version_id IS NOT NULL) = 1
    );

DELIMITER $$

CREATE TRIGGER bi_d4_unidad_integridad
BEFORE INSERT ON unidad_organizativa FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM organizacion o JOIN fuente f ON f.expediente_id = o.expediente_id
        WHERE o.id = NEW.organizacion_id AND o.expediente_id = NEW.expediente_id
          AND f.id = NEW.fuente_id
    ) OR NOT EXISTS (
        SELECT 1 FROM expediente e WHERE e.id = NEW.expediente_id
          AND ((e.codigo_demo IS NULL AND NEW.codigo_demo IS NULL)
            OR (e.codigo_demo IS NOT NULL AND NEW.codigo_demo IS NOT NULL
                AND LEFT(NEW.codigo_demo, 5) = 'DEMO-'))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unidad fuera del expediente o con naturaleza incompatible';
    END IF;
END$$

CREATE TRIGGER bi_d4_presupuesto_naturaleza
BEFORE INSERT ON presupuesto_ia FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM expediente e WHERE e.id = NEW.expediente_id
          AND ((e.codigo_demo IS NULL AND NEW.codigo_demo IS NULL)
            OR (e.codigo_demo IS NOT NULL AND NEW.codigo_demo IS NOT NULL
                AND LEFT(NEW.codigo_demo, 5) = 'DEMO-'))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Presupuesto incompatible con el entorno';
    END IF;
END$$

CREATE TRIGGER bi_d4_operacion_naturaleza
BEFORE INSERT ON operacion_ia FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM expediente e WHERE e.id = NEW.expediente_id
          AND ((e.codigo_demo IS NULL AND NEW.codigo_demo IS NULL)
            OR (e.codigo_demo IS NOT NULL AND NEW.codigo_demo IS NOT NULL
                AND LEFT(NEW.codigo_demo, 5) = 'DEMO-'))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Operacion incompatible con el entorno';
    END IF;
END$$

CREATE TRIGGER bi_d4_intento_naturaleza
BEFORE INSERT ON intento_ia FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM operacion_ia o JOIN expediente e ON e.id = o.expediente_id
        WHERE o.id = NEW.operacion_id
          AND ((e.codigo_demo IS NULL AND NEW.codigo_demo IS NULL)
            OR (e.codigo_demo IS NOT NULL AND NEW.codigo_demo IS NOT NULL
                AND LEFT(NEW.codigo_demo, 5) = 'DEMO-'))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Intento incompatible con el expediente de su operacion';
    END IF;
END$$

CREATE TRIGGER bi_d4_ingesta_integridad
BEFORE INSERT ON ingesta FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM fuente f JOIN expediente e ON e.id = f.expediente_id
        JOIN operacion_ia o ON o.expediente_id = f.expediente_id
        WHERE f.id = NEW.fuente_id AND f.expediente_id = NEW.expediente_id
          AND o.id = NEW.operacion_id
          AND ((e.codigo_demo IS NULL AND NEW.codigo_demo IS NULL)
            OR (e.codigo_demo IS NOT NULL AND NEW.codigo_demo IS NOT NULL
                AND LEFT(NEW.codigo_demo, 5) = 'DEMO-'))
    ) OR NOT EXISTS (
        SELECT 1 FROM intento_ia i WHERE i.id = NEW.intento_id
          AND i.operacion_id = NEW.operacion_id AND i.proveedor = NEW.proveedor
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ingesta incompatible con fuente, operacion, intento o entorno';
    END IF;
END$$

CREATE TRIGGER bi_d4_propuesta_integridad
BEFORE INSERT ON propuesta FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM ingesta i JOIN fuente f ON f.id = i.fuente_id
        JOIN expediente e ON e.id = i.expediente_id
        WHERE i.id = NEW.ingesta_id AND i.expediente_id = NEW.expediente_id
          AND i.fuente_id = NEW.fuente_id AND f.expediente_id = NEW.expediente_id
          AND i.resultado = 'aceptada' AND i.respuesta_json IS NOT NULL
          AND JSON_CONTAINS(JSON_EXTRACT(i.respuesta_json, '$.afirmaciones'), NEW.propuesta_json)
          AND ((e.codigo_demo IS NULL AND NEW.codigo_demo IS NULL)
            OR (e.codigo_demo IS NOT NULL AND NEW.codigo_demo IS NOT NULL
                AND LEFT(NEW.codigo_demo, 5) = 'DEMO-'))
    )     OR NOT (JSON_UNQUOTE(JSON_EXTRACT(NEW.propuesta_json, '$.sujeto_tipo')) <=> NEW.sujeto_tipo)
    OR NOT (JSON_UNQUOTE(JSON_EXTRACT(NEW.propuesta_json, '$.sujeto')) <=> NEW.sujeto)
    OR NOT (JSON_UNQUOTE(JSON_EXTRACT(NEW.propuesta_json, '$.atributo')) <=> NEW.atributo)
    OR NOT (JSON_UNQUOTE(JSON_EXTRACT(NEW.propuesta_json, '$.valor')) <=> NEW.valor)
    OR NOT (JSON_UNQUOTE(JSON_EXTRACT(NEW.propuesta_json, '$.texto_literal')) <=> NEW.texto_literal)
    OR NOT (JSON_UNQUOTE(JSON_EXTRACT(NEW.propuesta_json, '$.idioma')) <=> NEW.idioma)
      OR NOT (
          (NEW.traduccion_es IS NULL AND JSON_TYPE(JSON_EXTRACT(NEW.propuesta_json, '$.traduccion_es')) = 'NULL')
        OR (NEW.traduccion_es IS NOT NULL
            AND JSON_UNQUOTE(JSON_EXTRACT(NEW.propuesta_json, '$.traduccion_es')) = NEW.traduccion_es)
      )
    OR JSON_TYPE(JSON_EXTRACT(NEW.propuesta_json, '$.es_inferencia')) IS NULL
    OR JSON_TYPE(JSON_EXTRACT(NEW.propuesta_json, '$.es_vacante')) IS NULL
    OR JSON_TYPE(JSON_EXTRACT(NEW.propuesta_json, '$.es_inferencia')) <> 'BOOLEAN'
    OR JSON_TYPE(JSON_EXTRACT(NEW.propuesta_json, '$.es_vacante')) <> 'BOOLEAN'
      OR (JSON_UNQUOTE(JSON_EXTRACT(NEW.propuesta_json, '$.es_inferencia')) = 'true') <> NEW.es_inferencia
      OR (JSON_UNQUOTE(JSON_EXTRACT(NEW.propuesta_json, '$.es_vacante')) = 'true') <> NEW.es_vacante THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Propuesta JSON incoherente o de otro expediente';
    END IF;
END$$

CREATE TRIGGER bu_d4_propuesta_vinculo
BEFORE UPDATE ON propuesta FOR EACH ROW
BEGIN
    IF OLD.afirmacion_version_id IS NOT NULL OR NEW.afirmacion_version_id IS NULL
      OR NOT (NEW.id <=> OLD.id)
      OR NOT (NEW.expediente_id <=> OLD.expediente_id)
      OR NOT (NEW.ingesta_id <=> OLD.ingesta_id)
      OR NOT (NEW.fuente_id <=> OLD.fuente_id)
      OR NOT (NEW.sujeto_tipo <=> OLD.sujeto_tipo)
      OR NOT (NEW.sujeto <=> OLD.sujeto)
      OR NOT (NEW.atributo <=> OLD.atributo)
      OR NOT (NEW.valor <=> OLD.valor)
      OR NOT (NEW.texto_literal <=> OLD.texto_literal)
      OR NOT (NEW.idioma <=> OLD.idioma)
      OR NOT (NEW.traduccion_es <=> OLD.traduccion_es)
      OR NOT (NEW.es_inferencia <=> OLD.es_inferencia)
      OR NOT (NEW.es_vacante <=> OLD.es_vacante)
      OR NOT (NEW.propuesta_json <=> OLD.propuesta_json)
      OR NOT (NEW.huella_identidad <=> OLD.huella_identidad)
      OR NOT (NEW.codigo_demo <=> OLD.codigo_demo)
      OR NOT (NEW.fecha_llegada <=> OLD.fecha_llegada)
      OR NOT EXISTS (
          SELECT 1 FROM afirmacion_version v
          JOIN revision r ON r.propuesta_id = OLD.id
          WHERE v.id = NEW.afirmacion_version_id AND v.propuesta_origen_id = OLD.id
            AND v.fuente_principal_id = OLD.fuente_id
            AND r.decision = 'aprobado'
            AND r.id = (SELECT MAX(r2.id) FROM revision r2 WHERE r2.propuesta_id = OLD.id)
            AND (r.codigo_demo IS NULL) = (OLD.codigo_demo IS NULL)
      ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La propuesta es inmutable salvo el enlace unico de aprobacion';
    END IF;
END$$

CREATE TRIGGER bd_d4_propuesta_inmutable
BEFORE DELETE ON propuesta FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las propuestas forman parte del historial y no se eliminan';
END$$

CREATE TRIGGER bu_d4_ingesta_inmutable
BEFORE UPDATE ON ingesta FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La ingesta es inmutable';
END$$

CREATE TRIGGER bd_d4_ingesta_inmutable
BEFORE DELETE ON ingesta FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La ingesta es inmutable';
END$$

CREATE TRIGGER bu_d4_descarte_inmutable
BEFORE UPDATE ON descarte FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los descartes de auditoria son inmutables';
END$$

CREATE TRIGGER bd_d4_descarte_inmutable
BEFORE DELETE ON descarte FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los descartes de auditoria son inmutables';
END$$

CREATE TRIGGER bu_d4_identidad_inmutable
BEFORE UPDATE ON extraccion_identidad FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La identidad de extraccion es inmutable';
END$$

CREATE TRIGGER bd_d4_identidad_inmutable
BEFORE DELETE ON extraccion_identidad FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La identidad de extraccion es inmutable';
END$$

CREATE TRIGGER bu_d4_unidad_inmutable
BEFORE UPDATE ON unidad_organizativa FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La unidad organizativa es inmutable; registre una sucesora';
END$$

CREATE TRIGGER bd_d4_unidad_inmutable
BEFORE DELETE ON unidad_organizativa FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La unidad organizativa es inmutable';
END$$

CREATE TRIGGER bi_d4_descarte_integridad
BEFORE INSERT ON descarte FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM ingesta i JOIN expediente e ON e.id = i.expediente_id
        WHERE i.id = NEW.ingesta_id AND i.expediente_id = NEW.expediente_id
          AND i.fuente_id = NEW.fuente_id
          AND ((e.codigo_demo IS NULL AND NEW.codigo_demo IS NULL)
            OR (e.codigo_demo IS NOT NULL AND NEW.codigo_demo IS NOT NULL
                AND LEFT(NEW.codigo_demo, 5) = 'DEMO-'))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Descarte incompatible con ingesta o entorno';
    END IF;
END$$

CREATE TRIGGER bi_d4_identidad_integridad
BEFORE INSERT ON extraccion_identidad FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM propuesta p JOIN fuente f ON f.id = p.fuente_id
        JOIN expediente e ON e.id = p.expediente_id
        WHERE p.id = NEW.propuesta_id AND p.expediente_id = NEW.expediente_id
          AND p.fuente_id = NEW.fuente_id AND p.huella_identidad = NEW.huella_identidad
          AND ((e.codigo_demo IS NULL AND NEW.codigo_demo IS NULL)
            OR (e.codigo_demo IS NOT NULL AND NEW.codigo_demo IS NOT NULL
                AND LEFT(NEW.codigo_demo, 5) = 'DEMO-'))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Identidad de extraccion incoherente o de otro entorno';
    END IF;
END$$

CREATE TRIGGER bi_d4_vinculo_unidad
BEFORE INSERT ON vinculo FOR EACH ROW
BEGIN
    IF NEW.unidad_organizativa_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM persona p JOIN unidad_organizativa u
          ON u.expediente_id = p.expediente_id
        WHERE p.id = NEW.persona_id AND u.id = NEW.unidad_organizativa_id
          AND u.organizacion_id = NEW.organizacion_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El vinculo y su unidad deben pertenecer a la misma organizacion y expediente';
    END IF;
END$$

DROP TRIGGER bi_revision_version$$

CREATE TRIGGER bi_revision_version
BEFORE INSERT ON revision FOR EACH ROW
BEGIN
    DECLARE v_ultima_decision VARCHAR(20) DEFAULT NULL;
    IF NEW.propuesta_id IS NOT NULL THEN
        IF NOT EXISTS (
            SELECT 1 FROM propuesta p
            WHERE p.id = NEW.propuesta_id
              AND (p.codigo_demo IS NULL) = (NEW.codigo_demo IS NULL)
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La revision de propuesta debe conservar su entorno';
        END IF;
        SELECT decision INTO v_ultima_decision FROM revision
        WHERE propuesta_id = NEW.propuesta_id ORDER BY id DESC LIMIT 1;
        IF (NEW.decision = 'propuesto' AND v_ultima_decision IS NOT NULL)
          OR (NEW.decision <> 'propuesto'
              AND (v_ultima_decision IS NULL OR v_ultima_decision <> 'propuesto')) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transicion de propuesta no permitida';
        END IF;
    ELSEIF NOT EXISTS (
        SELECT 1 FROM afirmacion_version v
        WHERE v.id = NEW.afirmacion_version_id
          AND (v.codigo_demo IS NULL) = (NEW.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La revision debe conservar la naturaleza de la version';
    END IF;
END$$

CREATE TRIGGER bu_d4_revision_inmutable
BEFORE UPDATE ON revision FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las revisiones son append-only';
END$$

CREATE TRIGGER bd_d4_revision_inmutable
BEFORE DELETE ON revision FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las revisiones son append-only';
END$$

CREATE TRIGGER bi_d4_version_propuesta
BEFORE INSERT ON afirmacion_version FOR EACH ROW
BEGIN
    IF NEW.propuesta_origen_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM propuesta p JOIN afirmacion a ON a.id = NEW.afirmacion_id
        WHERE p.id = NEW.propuesta_origen_id AND p.fuente_id = NEW.fuente_principal_id
          AND p.expediente_id = a.expediente_id
          AND (p.codigo_demo IS NULL) = (NEW.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La version debe conservar fuente, expediente y entorno de su propuesta';
    END IF;
END$$

CREATE TRIGGER bu_d4_afirmacion_activar_propuesta
BEFORE UPDATE ON afirmacion FOR EACH ROW
BEGIN
    IF NOT (NEW.version_activa_id <=> OLD.version_activa_id) AND EXISTS (
        SELECT 1 FROM afirmacion_version v WHERE v.id = NEW.version_activa_id
          AND v.propuesta_origen_id IS NOT NULL
    ) AND NOT EXISTS (
        SELECT 1 FROM afirmacion_version v
        JOIN propuesta p ON p.id = v.propuesta_origen_id
            AND p.afirmacion_version_id = v.id
        JOIN revision r ON r.propuesta_id = p.id
            AND r.id = (SELECT MAX(r2.id) FROM revision r2 WHERE r2.propuesta_id = p.id)
            AND r.decision = 'aprobado'
        WHERE v.id = NEW.version_activa_id AND v.afirmacion_id = NEW.id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una version de propuesta requiere aprobacion humana antes de activarse';
    END IF;
END$$

CREATE TRIGGER bu_d4_fuente_inmutable
BEFORE UPDATE ON fuente FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La fuente es inmutable; registre una nueva fila y conserve la original';
END$$

CREATE TRIGGER bd_d4_fuente_inmutable
BEFORE DELETE ON fuente FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La fuente es inmutable';
END$$

CREATE VIEW v_preverix_mcp_cargos AS
SELECT id, expediente_id, titulo_original, idioma, traduccion, familia, nivel, codigo_demo
FROM cargo$$

CREATE VIEW v_preverix_mcp_unidades AS
SELECT id, expediente_id, organizacion_id, nombre, codigo_demo
FROM unidad_organizativa$$

CREATE VIEW v_preverix_mcp_afirmaciones AS
SELECT a.id AS afirmacion_id, a.expediente_id, a.organizacion_id, a.unidad_organizativa_id,
    a.sede_id, a.canal_id, a.cargo_id, a.persona_id, a.vinculo_id, a.atributo,
    av.id AS afirmacion_version_id, av.numero_version, av.valor, av.fragmento,
    av.idioma, av.traduccion_es, e.estado_e, e.vigencia_v, e.causa AS evaluacion_causa,
    f.id AS fuente_id, f.tipo AS fuente_tipo, f.clase_evidencia, f.url_o_documento,
    f.fecha_dato, f.fecha_consulta, a.codigo_demo
FROM afirmacion a
JOIN afirmacion_version av ON av.id = a.version_activa_id AND av.afirmacion_id = a.id
JOIN evaluacion e ON e.afirmacion_version_id = av.id
    AND e.id = (
        SELECT e2.id FROM evaluacion e2
        WHERE e2.afirmacion_version_id = av.id ORDER BY e2.fecha_evaluacion DESC, e2.id DESC LIMIT 1
    )
JOIN revision r ON r.afirmacion_version_id = av.id
    AND r.id = (SELECT r2.id FROM revision r2
        WHERE r2.afirmacion_version_id = av.id ORDER BY r2.id DESC LIMIT 1)
    AND r.decision = 'aprobado'
JOIN fuente f ON f.id = av.fuente_principal_id$$

DELIMITER ;
