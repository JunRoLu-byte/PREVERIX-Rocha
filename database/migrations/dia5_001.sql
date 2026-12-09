-- PREVERIX D5 | Migración sobre el esquema D3 + D4 (MySQL Community Server 8.4+, InnoDB).
-- Ejecute este mismo archivo una vez con preverix_demo seleccionada y una vez con
-- preverix_real seleccionada (mysql --database=preverix_demo < database/migrations/dia5_001.sql).
-- Requiere respaldo previo verificado; el DDL de MySQL realiza commits implícitos.
-- Alcance D5:
--   1. Levanta ck_accion_procedencia_d3 en accion para admitir acciones aceptadas (origen = 'plan_c6').
--   2. Crea plan_sugerido para registrar la propuesta JSON validada antes de su aceptación humana.
--   3. Crea informe para almacenar los resúmenes de auditoría enviados por n8n (<= 1000 caracteres).
--   4. Crea o reemplaza las vistas MCP de solo lectura v_preverix_mcp_expediente y v_preverix_mcp_celdas.

SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
SET SESSION time_zone = '+00:00';
SET SESSION foreign_key_checks = 1;

ALTER TABLE accion
    DROP CHECK ck_accion_procedencia_d3;

CREATE TABLE plan_sugerido (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    operacion_ia_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ruta_agente ENUM('ruta_a', 'ruta_b') NOT NULL DEFAULT 'ruta_a',
    prompt_version VARCHAR(80) NULL,
    plan_json JSON NOT NULL,
    advertencia VARCHAR(500) NOT NULL DEFAULT 'El plan no garantiza una solicitud de cotización.',
    estado ENUM('guardado', 'aceptado', 'descartado') NOT NULL DEFAULT 'guardado',
    operador VARCHAR(150) NULL,
    motivo_descarte VARCHAR(500) NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_plan_sugerido_operacion (operacion_ia_id),
    UNIQUE KEY uq_plan_sugerido_codigo_demo (codigo_demo),
    KEY idx_plan_sugerido_expediente_fecha (expediente_id, fecha_creacion),
    CONSTRAINT fk_plan_sugerido_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_plan_sugerido_operacion FOREIGN KEY (operacion_ia_id) REFERENCES operacion_ia (id),
    CONSTRAINT ck_plan_sugerido_json CHECK (
        JSON_TYPE(plan_json) = 'OBJECT'
    ),
    CONSTRAINT ck_plan_sugerido_advertencia CHECK (
        REGEXP_LIKE(advertencia, '[^[:space:]]')
    ),
    CONSTRAINT ck_plan_sugerido_descarte CHECK (
        estado <> 'descartado'
        OR (motivo_descarte IS NOT NULL AND REGEXP_LIKE(motivo_descarte, '[^[:space:]]'))
    ),
    CONSTRAINT ck_plan_sugerido_codigo_demo CHECK (
        codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-'
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

ALTER TABLE accion
    ADD CONSTRAINT fk_accion_plan_sugerido FOREIGN KEY (plan_sugerido_id)
        REFERENCES plan_sugerido (id),
    ADD CONSTRAINT ck_accion_procedencia_d5 CHECK (
        origen = 'plan_c6' OR plan_sugerido_id IS NULL
    );

CREATE TABLE informe (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    resumen VARCHAR(1000) NOT NULL,
    origen VARCHAR(50) NOT NULL DEFAULT 'n8n',
    vacios_detectados SMALLINT UNSIGNED NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_informe_codigo_demo (codigo_demo),
    KEY idx_informe_expediente_fecha (expediente_id, fecha_creacion),
    CONSTRAINT fk_informe_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_informe_resumen CHECK (
        CHAR_LENGTH(resumen) <= 1000 AND REGEXP_LIKE(resumen, '[^[:space:]]')
    ),
    CONSTRAINT ck_informe_origen CHECK (
        REGEXP_LIKE(origen, '[^[:space:]]')
    ),
    CONSTRAINT ck_informe_codigo_demo CHECK (
        codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-'
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

DELIMITER $$

CREATE TRIGGER bi_d5_plan_sugerido_integridad
BEFORE INSERT ON plan_sugerido FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM expediente e
        WHERE e.id = NEW.expediente_id
          AND ((e.codigo_demo IS NULL AND NEW.codigo_demo IS NULL)
            OR (e.codigo_demo IS NOT NULL AND NEW.codigo_demo IS NOT NULL
                AND LEFT(NEW.codigo_demo, 5) = 'DEMO-'))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Propuesta de plan incompatible con el expediente o su entorno';
    END IF;

    IF NEW.operacion_ia_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM operacion_ia o
        WHERE o.id = NEW.operacion_ia_id
          AND o.expediente_id = NEW.expediente_id
          AND o.componente = 'C6'
          AND (o.codigo_demo IS NULL) = (NEW.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La operacion IA del plan sugerido debe pertenecer al mismo expediente y componente C6';
    END IF;
END$$

CREATE TRIGGER bu_d5_plan_sugerido_estado
BEFORE UPDATE ON plan_sugerido FOR EACH ROW
BEGIN
    IF OLD.estado <> 'guardado'
      OR NEW.estado NOT IN ('aceptado', 'descartado')
      OR NOT (NEW.id <=> OLD.id)
      OR NOT (NEW.expediente_id <=> OLD.expediente_id)
      OR NOT (NEW.operacion_ia_id <=> OLD.operacion_ia_id)
      OR NOT (NEW.ruta_agente <=> OLD.ruta_agente)
      OR NOT (NEW.prompt_version <=> OLD.prompt_version)
      OR NOT (NEW.plan_json <=> OLD.plan_json)
      OR NOT (NEW.advertencia <=> OLD.advertencia)
      OR NOT (NEW.fecha_creacion <=> OLD.fecha_creacion)
      OR NOT (NEW.codigo_demo <=> OLD.codigo_demo) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La propuesta de plan es inmutable salvo una unica resolucion de estado';
    END IF;
END$$

CREATE TRIGGER bd_d5_plan_sugerido_inmutable
BEFORE DELETE ON plan_sugerido FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las propuestas de plan forman parte del historial y no se eliminan';
END$$

CREATE TRIGGER bi_d5_accion_integridad
BEFORE INSERT ON accion FOR EACH ROW
BEGIN
    IF NEW.plan_sugerido_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM plan_sugerido ps
        WHERE ps.id = NEW.plan_sugerido_id
          AND ps.expediente_id = NEW.expediente_id
          AND (ps.codigo_demo IS NULL) = (NEW.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La accion de plan_c6 debe coincidir en expediente y naturaleza con su plan_sugerido';
    END IF;

    IF NEW.cargo_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM cargo c
        WHERE c.id = NEW.cargo_id AND c.expediente_id = NEW.expediente_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cargo citado en la accion debe pertenecer al mismo expediente';
    END IF;

    IF NEW.canal_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM canal cn
        JOIN organizacion o ON o.id = cn.organizacion_id
        WHERE cn.id = NEW.canal_id AND o.expediente_id = NEW.expediente_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El canal citado en la accion debe pertenecer al mismo expediente';
    END IF;
END$$

CREATE TRIGGER bi_d5_informe_naturaleza
BEFORE INSERT ON informe FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM expediente e
        WHERE e.id = NEW.expediente_id
          AND ((e.codigo_demo IS NULL AND NEW.codigo_demo IS NULL)
            OR (e.codigo_demo IS NOT NULL AND NEW.codigo_demo IS NOT NULL
                AND LEFT(NEW.codigo_demo, 5) = 'DEMO-'))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Informe incompatible con el expediente o su entorno';
    END IF;
END$$

CREATE TRIGGER bu_d5_informe_inmutable
BEFORE UPDATE ON informe FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los informes de auditoria son inmutables';
END$$

CREATE TRIGGER bd_d5_informe_inmutable
BEFORE DELETE ON informe FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los informes de auditoria son inmutables';
END$$

DELIMITER ;

CREATE OR REPLACE SQL SECURITY DEFINER VIEW v_preverix_mcp_expediente AS
SELECT
    e.id AS expediente_id,
    e.entorno,
    e.codigo_demo AS expediente_codigo_demo,
    ev.id AS expediente_version_id,
    ev.numero_version,
    ev.cliente,
    ev.pais,
    ev.oferta,
    ev.ruta,
    ev.objetivo,
    ev.idiomas,
    ev.decision_1_profundidad,
    ev.decision_2_desde_cero,
    ev.decision_3_reporte_html,
    (
        SELECT o.razon_social
        FROM organizacion o
        WHERE o.expediente_id = e.id
        ORDER BY o.es_matriz ASC, o.id ASC
        LIMIT 1
    ) AS organizacion_razon_social,
    (
        SELECT o.dominio_oficial
        FROM organizacion o
        WHERE o.expediente_id = e.id
        ORDER BY o.es_matriz ASC, o.id ASC
        LIMIT 1
    ) AS organizacion_dominio_oficial,
    (
        SELECT GROUP_CONCAT(
            CONCAT(
                COALESCE(cn.codigo_demo, CONCAT('CAN-', cn.id)),
                ' (',
                cn.tipo,
                '): ',
                cn.url
            )
            ORDER BY cn.id ASC
            SEPARATOR '; '
        )
        FROM canal cn
        JOIN organizacion o_cn ON o_cn.id = cn.organizacion_id
        WHERE o_cn.expediente_id = e.id
    ) AS canales_tabla,
    (
        SELECT GROUP_CONCAT(
            CONCAT(
                COALESCE(a_can.codigo_demo, CONCAT('AFI-', a_can.id)),
                ': ',
                av_can.valor,
                ' [',
                ev_can.estado_e,
                '/',
                ev_can.vigencia_v,
                ']'
            )
            ORDER BY a_can.id ASC
            SEPARATOR '; '
        )
        FROM afirmacion a_can
        JOIN afirmacion_version av_can
            ON av_can.id = a_can.version_activa_id AND av_can.afirmacion_id = a_can.id
        JOIN evaluacion ev_can
            ON ev_can.afirmacion_version_id = av_can.id
            AND ev_can.id = (
                SELECT e2.id FROM evaluacion e2
                WHERE e2.afirmacion_version_id = av_can.id
                ORDER BY e2.fecha_evaluacion DESC, e2.id DESC
                LIMIT 1
            )
        JOIN revision r_can
            ON r_can.afirmacion_version_id = av_can.id
            AND r_can.id = (
                SELECT r2.id FROM revision r2
                WHERE r2.afirmacion_version_id = av_can.id
                ORDER BY r2.id DESC
                LIMIT 1
            )
            AND r_can.decision = 'aprobado'
        WHERE a_can.expediente_id = e.id
          AND (a_can.canal_id IS NOT NULL OR a_can.atributo = 'canal')
    ) AS canales_registrados,
    ac.id AS accion_id,
    ac.codigo_demo AS accion_codigo_demo,
    ac.origen AS accion_origen,
    ac.plan_sugerido_id,
    ac.paso AS accion_paso,
    ac.estado AS accion_estado,
    ac.pertinencia_nivel AS accion_pertinencia_nivel,
    ac.pertinencia_justificacion AS accion_pertinencia_justificacion,
    ac.cargo_id AS accion_cargo_id,
    c_acc.codigo_demo AS accion_cargo_codigo,
    c_acc.titulo_original AS accion_cargo_titulo,
    ac.canal_id AS accion_canal_id,
    cn_acc.codigo_demo AS accion_canal_codigo,
    cn_acc.url AS accion_canal_url,
    ac.responsable AS accion_responsable,
    ac.fecha_prevista AS accion_fecha_prevista,
    ac.responsable_causa AS accion_responsable_causa,
    ac.limitacion AS accion_limitacion,
    (
        SELECT GROUP_CONCAT(
            COALESCE(a_res.codigo_demo, ar.afirmacion_version_id)
            ORDER BY ar.orden ASC, ar.id ASC
            SEPARATOR ', '
        )
        FROM accion_respaldo ar
        JOIN afirmacion_version av_res ON av_res.id = ar.afirmacion_version_id
        JOIN afirmacion a_res ON a_res.id = av_res.afirmacion_id
        WHERE ar.accion_id = ac.id
    ) AS accion_afirmaciones_citadas
FROM expediente e
JOIN expediente_version ev
    ON ev.id = e.version_activa_id AND ev.expediente_id = e.id
LEFT JOIN accion ac
    ON ac.expediente_id = e.id
LEFT JOIN cargo c_acc
    ON c_acc.id = ac.cargo_id AND c_acc.expediente_id = e.id
LEFT JOIN canal cn_acc
    ON cn_acc.id = ac.canal_id;

CREATE OR REPLACE SQL SECURITY DEFINER VIEW v_preverix_mcp_celdas AS
SELECT
    cm.id AS celda_id,
    cm.expediente_id,
    CASE
        WHEN cm.familia = 'compras_bienes' AND cm.nivel = 'gerencia' THEN 'M1'
        WHEN cm.familia = 'compras_bienes' AND cm.nivel = 'jefatura' THEN 'M2'
        WHEN cm.familia = 'compras_bienes' AND cm.nivel = 'profesional' THEN 'M3'
        WHEN cm.familia = 'materiales_almacenes' AND cm.nivel = 'gerencia' THEN 'M4'
        WHEN cm.familia = 'materiales_almacenes' AND cm.nivel = 'jefatura' THEN 'M5'
        WHEN cm.familia = 'materiales_almacenes' AND cm.nivel = 'profesional' THEN 'M6'
        WHEN cm.familia = 'usuario_tecnico' AND cm.nivel = 'gerencia' THEN 'M7'
        WHEN cm.familia = 'usuario_tecnico' AND cm.nivel = 'jefatura' THEN 'M8'
        WHEN cm.familia = 'usuario_tecnico' AND cm.nivel = 'profesional' THEN 'M9'
    END AS celda,
    CASE
        WHEN cm.familia = 'compras_bienes' AND cm.nivel = 'gerencia' THEN 1
        WHEN cm.familia = 'compras_bienes' AND cm.nivel = 'jefatura' THEN 2
        WHEN cm.familia = 'compras_bienes' AND cm.nivel = 'profesional' THEN 3
        WHEN cm.familia = 'materiales_almacenes' AND cm.nivel = 'gerencia' THEN 4
        WHEN cm.familia = 'materiales_almacenes' AND cm.nivel = 'jefatura' THEN 5
        WHEN cm.familia = 'materiales_almacenes' AND cm.nivel = 'profesional' THEN 6
        WHEN cm.familia = 'usuario_tecnico' AND cm.nivel = 'gerencia' THEN 7
        WHEN cm.familia = 'usuario_tecnico' AND cm.nivel = 'jefatura' THEN 8
        WHEN cm.familia = 'usuario_tecnico' AND cm.nivel = 'profesional' THEN 9
    END AS orden_celda,
    cm.familia,
    cm.nivel,
    cm.aplica,
    cm.motivo_no_aplica,
    cm.prioridad,
    cm.codigo_demo,
    (
        SELECT COUNT(*)
        FROM cargo cg
        WHERE cg.expediente_id = cm.expediente_id
          AND cg.familia = cm.familia
          AND cg.nivel = cm.nivel
    ) AS total_cargos,
    COUNT(DISTINCT af.afirmacion_id) AS total_afirmaciones_activas,
    COUNT(DISTINCT CASE WHEN af.vigencia_v <> 'V3' THEN af.afirmacion_id END) AS afirmaciones_vigentes,
    COUNT(DISTINCT CASE WHEN af.vigencia_v = 'V3' THEN af.afirmacion_id END) AS afirmaciones_historicas_v3,
    COUNT(DISTINCT CASE WHEN af.estado_e IN ('E1', 'E3') AND af.vigencia_v = 'V1' THEN af.afirmacion_id END) AS conteo_cliente_v1,
    COUNT(DISTINCT CASE WHEN af.estado_e IN ('E1', 'E3') AND af.vigencia_v = 'V2' THEN af.afirmacion_id END) AS conteo_cliente_v2,
    COUNT(DISTINCT CASE WHEN af.estado_e IN ('E2', 'E4', 'E7') AND af.vigencia_v <> 'V3' THEN af.afirmacion_id END) AS conteo_parcial,
    COUNT(DISTINCT CASE WHEN af.estado_e IN ('E5', 'E6') AND af.vigencia_v <> 'V3' THEN af.afirmacion_id END) AS conteo_sugerida,
    COUNT(DISTINCT CASE WHEN af.estado_e = 'E6' AND af.vigencia_v <> 'V3' THEN af.afirmacion_id END) AS conteo_conflicto_e6,
    GROUP_CONCAT(
        DISTINCT CONCAT(af.estado_e, '/', af.vigencia_v)
        ORDER BY CONCAT(af.estado_e, '/', af.vigencia_v) ASC
        SEPARATOR ', '
    ) AS estados_activos,
    GROUP_CONCAT(
        DISTINCT COALESCE(af.codigo_demo, CONCAT('AFI-', af.afirmacion_id))
        ORDER BY COALESCE(af.codigo_demo, CONCAT('AFI-', af.afirmacion_id)) ASC
        SEPARATOR ', '
    ) AS afirmaciones_codigos,
    GROUP_CONCAT(
        DISTINCT af.afirmacion_version_id
        ORDER BY af.afirmacion_version_id ASC
        SEPARATOR ', '
    ) AS versiones_activas_ids,
    CASE
        WHEN cm.aplica = 0 THEN 'no_aplica'
        WHEN COUNT(DISTINCT CASE WHEN af.vigencia_v <> 'V3' THEN af.afirmacion_id END) = 0 THEN 'sin_evidencia'
        WHEN COUNT(DISTINCT CASE WHEN af.estado_e IN ('E1', 'E3') AND af.vigencia_v = 'V1' THEN af.afirmacion_id END) > 0 THEN 'con_evidencia_cliente'
        WHEN COUNT(DISTINCT CASE WHEN af.estado_e IN ('E1', 'E2', 'E3', 'E4', 'E7') AND af.vigencia_v <> 'V3' THEN af.afirmacion_id END) > 0 THEN 'evidencia_parcial'
        ELSE 'solo_sugerida'
    END AS estado_auditor
FROM celda_matriz cm
JOIN expediente e
    ON e.id = cm.expediente_id AND e.version_activa_id IS NOT NULL
LEFT JOIN (
    SELECT
        a.id AS afirmacion_id,
        a.expediente_id,
        a.codigo_demo,
        av.id AS afirmacion_version_id,
        ev.estado_e,
        ev.vigencia_v,
        c.familia AS cargo_familia,
        c.nivel AS cargo_nivel
    FROM afirmacion a
    JOIN afirmacion_version av
        ON av.id = a.version_activa_id AND av.afirmacion_id = a.id
    JOIN evaluacion ev
        ON ev.afirmacion_version_id = av.id
        AND ev.id = (
            SELECT e2.id FROM evaluacion e2
            WHERE e2.afirmacion_version_id = av.id
            ORDER BY e2.fecha_evaluacion DESC, e2.id DESC
            LIMIT 1
        )
    JOIN revision r
        ON r.afirmacion_version_id = av.id
        AND r.id = (
            SELECT r2.id FROM revision r2
            WHERE r2.afirmacion_version_id = av.id
            ORDER BY r2.id DESC
            LIMIT 1
        )
        AND r.decision = 'aprobado'
    LEFT JOIN vinculo l
        ON l.id = a.vinculo_id
    LEFT JOIN cargo c
        ON c.id = COALESCE(a.cargo_id, l.cargo_id) AND c.expediente_id = a.expediente_id
) af
    ON af.expediente_id = cm.expediente_id
    AND (
        (af.cargo_familia = cm.familia AND af.cargo_nivel = cm.nivel)
        OR EXISTS (
            SELECT 1 FROM afirmacion_celda ac
            WHERE ac.celda_id = cm.id AND ac.afirmacion_id = af.afirmacion_id
        )
    )
GROUP BY
    cm.id,
    cm.expediente_id,
    cm.familia,
    cm.nivel,
    cm.aplica,
    cm.motivo_no_aplica,
    cm.prioridad,
    cm.codigo_demo;
