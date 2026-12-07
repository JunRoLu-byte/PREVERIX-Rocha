-- PREVERIX D3 | Esquema del núcleo manual | MySQL Community Server 8.4.13, InnoDB.
-- Instalación sobre bases limpias con una cuenta de migración y un cliente que
-- interprete DELIMITER. Cada sección mantiene el mismo catálogo de tablas.
-- La cuenta PHP usa su propia base y privilegios específicos por tabla/columna.
-- Los punteros se activan al final de la misma transacción que guarda la versión.

SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
SET @preverix_d3_sql_mode = @@SESSION.sql_mode;
SET @preverix_d3_time_zone = @@SESSION.time_zone;
SET @preverix_d3_fk_checks = @@SESSION.foreign_key_checks;
SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
SET SESSION time_zone = '+00:00';
SET SESSION foreign_key_checks = 1;

-- DEMO admite filas reales y simuladas.
CREATE DATABASE IF NOT EXISTS preverix_demo
    CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE preverix_demo;

CREATE TABLE expediente (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    entorno ENUM('demo', 'real') NOT NULL,
    cliente VARCHAR(255) NOT NULL,
    version_activa_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_expediente_codigo_demo (codigo_demo),
    UNIQUE KEY uq_expediente_entorno (entorno),
    CONSTRAINT ck_expediente_entorno CHECK (entorno = 'demo'),
    CONSTRAINT ck_expediente_cliente CHECK (REGEXP_LIKE(cliente, '[^[:space:]]')),
    CONSTRAINT ck_expediente_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE expediente_version (
    id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    expediente_id BIGINT UNSIGNED NOT NULL,
    numero_version INT UNSIGNED NOT NULL,
    cliente VARCHAR(255) NOT NULL,
    pais VARCHAR(100) NOT NULL,
    oferta TEXT NOT NULL,
    ruta VARCHAR(40) NOT NULL DEFAULT 'R00 -> R01',
    objetivo TEXT NOT NULL,
    idiomas VARCHAR(255) NOT NULL DEFAULT 'español',
    decision_1_profundidad VARCHAR(255) NOT NULL,
    decision_2_desde_cero BOOLEAN NOT NULL,
    decision_3_reporte_html BOOLEAN NOT NULL,
    autor VARCHAR(150) NOT NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motivo VARCHAR(500) NOT NULL,
    version_anterior_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_expediente_version_codigo_demo (codigo_demo),
    UNIQUE KEY uq_expver_numero (expediente_id, numero_version),
    UNIQUE KEY uq_expver_identidad_id (expediente_id, id),
    CONSTRAINT fk_expver_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_expver_anterior FOREIGN KEY (expediente_id, version_anterior_id)
        REFERENCES expediente_version (expediente_id, id),
    CONSTRAINT ck_expver_p1 CHECK (
        REGEXP_LIKE(cliente, '[^[:space:]]') AND REGEXP_LIKE(pais, '[^[:space:]]')
        AND REGEXP_LIKE(oferta, '[^[:space:]]') AND REGEXP_LIKE(objetivo, '[^[:space:]]')
    ),
    CONSTRAINT ck_expver_decisiones CHECK (
        REGEXP_LIKE(decision_1_profundidad, '[^[:space:]]')
        AND decision_2_desde_cero IN (0, 1) AND decision_3_reporte_html IN (0, 1)
    ),
    CONSTRAINT ck_expver_autoria CHECK (
        REGEXP_LIKE(autor, '[^[:space:]]') AND REGEXP_LIKE(motivo, '[^[:space:]]')
    ),
    CONSTRAINT ck_expver_anterior CHECK (
        (numero_version = 1 AND version_anterior_id IS NULL)
        OR (numero_version > 1 AND version_anterior_id IS NOT NULL)
    ),
    CONSTRAINT ck_expediente_version_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE organizacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    razon_social VARCHAR(255) NOT NULL,
    nombre_comercial VARCHAR(255) NOT NULL,
    alias_es VARCHAR(255) NULL,
    alias_en VARCHAR(255) NULL,
    dominio_oficial VARCHAR(255) NOT NULL,
    es_matriz BOOLEAN NOT NULL DEFAULT FALSE,
    organizacion_matriz_id BIGINT UNSIGNED NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_organizacion_codigo_demo (codigo_demo),
    CONSTRAINT fk_organizacion_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_organizacion_matriz FOREIGN KEY (organizacion_matriz_id) REFERENCES organizacion (id),
    CONSTRAINT ck_organizacion_es_matriz CHECK (es_matriz IN (0, 1)),
    CONSTRAINT ck_organizacion_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE fuente (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    tipo ENUM('oficial_cliente', 'externa', 'testimonio', 'prueba_demo') NOT NULL,
    url_o_documento VARCHAR(2048) NOT NULL,
    autor VARCHAR(255) NULL,
    seccion VARCHAR(255) NULL,
    fecha_consulta DATE NOT NULL,
    fecha_dato DATE NULL,
    fecha_tipo ENUM('publicacion', 'actualizacion') NULL,
    es_demo BOOLEAN NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fuente_codigo_demo (codigo_demo),
    CONSTRAINT fk_fuente_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_fuente_documento CHECK (REGEXP_LIKE(url_o_documento, '[^[:space:]]')),
    CONSTRAINT ck_fuente_naturaleza CHECK (
        (codigo_demo IS NULL AND es_demo = 0 AND tipo = 'oficial_cliente')
        OR (codigo_demo IS NOT NULL AND es_demo = 1
            AND tipo IN ('externa', 'testimonio', 'prueba_demo'))
    ),
    CONSTRAINT ck_fuente_fecha CHECK (
        fecha_consulta >= '1000-01-01' AND (fecha_dato IS NULL OR fecha_dato >= '1000-01-01')
    ),
    CONSTRAINT ck_fuente_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE sede (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    tipo ENUM('operativa', 'corporativa', 'otro') NOT NULL,
    pais VARCHAR(100) NULL,
    region VARCHAR(100) NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sede_codigo_demo (codigo_demo),
    CONSTRAINT fk_sede_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_sede_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT ck_sede_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE canal (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    tipo ENUM('portal', 'formulario', 'url_canal_generico') NOT NULL,
    url VARCHAR(2048) NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_canal_codigo_demo (codigo_demo),
    CONSTRAINT fk_canal_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_canal_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT ck_canal_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE cargo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    titulo_original VARCHAR(255) NOT NULL,
    idioma VARCHAR(35) NOT NULL,
    traduccion VARCHAR(255) NULL,
    familia ENUM('compras_bienes', 'materiales_almacenes', 'usuario_tecnico') NOT NULL,
    nivel ENUM('gerencia', 'jefatura', 'profesional') NOT NULL,
    es_demo BOOLEAN NOT NULL DEFAULT TRUE,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cargo_codigo_demo (codigo_demo),
    CONSTRAINT fk_cargo_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_cargo_titulo_idioma CHECK (
        REGEXP_LIKE(titulo_original, '[^[:space:]]') AND REGEXP_LIKE(idioma, '[^[:space:]]')
    ),
    CONSTRAINT ck_cargo_es_demo CHECK (es_demo = 1),
    CONSTRAINT ck_cargo_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE persona (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    identificador VARCHAR(100) NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    es_demo BOOLEAN NOT NULL DEFAULT TRUE,
    tipo_publicacion ENUM('publicada_por_organizacion', 'no_publicada_demo')
        NOT NULL DEFAULT 'no_publicada_demo',
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_persona_codigo_demo (codigo_demo),
    CONSTRAINT fk_persona_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_persona_publicacion CHECK (es_demo = 1 AND tipo_publicacion = 'no_publicada_demo'),
    CONSTRAINT ck_persona_nombre CHECK (REGEXP_LIKE(nombre, '[^[:space:]]')),
    CONSTRAINT ck_persona_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE vinculo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    persona_id BIGINT UNSIGNED NOT NULL,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    cargo_id BIGINT UNSIGNED NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    es_demo BOOLEAN NOT NULL DEFAULT TRUE,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vinculo_codigo_demo (codigo_demo),
    CONSTRAINT fk_vinculo_persona FOREIGN KEY (persona_id) REFERENCES persona (id),
    CONSTRAINT fk_vinculo_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_vinculo_cargo FOREIGN KEY (cargo_id) REFERENCES cargo (id),
    CONSTRAINT ck_vinculo_es_demo CHECK (es_demo = 1),
    CONSTRAINT ck_vinculo_fechas CHECK (
        fecha_inicio IS NULL OR fecha_fin IS NULL OR fecha_inicio <= fecha_fin
    ),
    CONSTRAINT ck_vinculo_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE afirmacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    organizacion_id BIGINT UNSIGNED NULL,
    sede_id BIGINT UNSIGNED NULL,
    canal_id BIGINT UNSIGNED NULL,
    cargo_id BIGINT UNSIGNED NULL,
    persona_id BIGINT UNSIGNED NULL,
    vinculo_id BIGINT UNSIGNED NULL,
    atributo VARCHAR(150) NOT NULL,
    naturaleza ENUM('afirmacion', 'hipotesis', 'recomendacion') NOT NULL,
    version_activa_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_afirmacion_codigo_demo (codigo_demo),
    CONSTRAINT fk_afirmacion_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_afirmacion_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_afirmacion_sede FOREIGN KEY (sede_id) REFERENCES sede (id),
    CONSTRAINT fk_afirmacion_canal FOREIGN KEY (canal_id) REFERENCES canal (id),
    CONSTRAINT fk_afirmacion_cargo FOREIGN KEY (cargo_id) REFERENCES cargo (id),
    CONSTRAINT fk_afirmacion_persona FOREIGN KEY (persona_id) REFERENCES persona (id),
    CONSTRAINT fk_afirmacion_vinculo FOREIGN KEY (vinculo_id) REFERENCES vinculo (id),
    CONSTRAINT ck_afirmacion_sujeto CHECK (
        (organizacion_id IS NOT NULL) + (sede_id IS NOT NULL) + (canal_id IS NOT NULL)
        + (cargo_id IS NOT NULL) + (persona_id IS NOT NULL) + (vinculo_id IS NOT NULL) = 1
    ),
    CONSTRAINT ck_afirmacion_real CHECK (
        codigo_demo IS NOT NULL OR (organizacion_id IS NOT NULL AND naturaleza = 'afirmacion')
    ),
    CONSTRAINT ck_afirmacion_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE afirmacion_version (
    id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    afirmacion_id BIGINT UNSIGNED NOT NULL,
    numero_version INT UNSIGNED NOT NULL,
    valor TEXT NOT NULL,
    fuente_principal_id BIGINT UNSIGNED NOT NULL,
    fragmento TEXT NOT NULL,
    fecha_efectiva_atributo DATE NULL,
    fecha_fin_atributo DATE NULL,
    autor VARCHAR(150) NOT NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motivo VARCHAR(500) NOT NULL,
    version_anterior_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    propuesta_origen_id BIGINT UNSIGNED NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_afirmacion_version_codigo_demo (codigo_demo),
    UNIQUE KEY uq_afirver_numero (afirmacion_id, numero_version),
    UNIQUE KEY uq_afirver_identidad_id (afirmacion_id, id),
    CONSTRAINT fk_afirver_afirmacion FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id),
    CONSTRAINT fk_afirver_fuente FOREIGN KEY (fuente_principal_id) REFERENCES fuente (id),
    CONSTRAINT fk_afirver_anterior FOREIGN KEY (afirmacion_id, version_anterior_id)
        REFERENCES afirmacion_version (afirmacion_id, id),
    CONSTRAINT ck_afirver_fragmento CHECK (REGEXP_LIKE(fragmento, '[^[:space:]]')),
    CONSTRAINT ck_afirver_autoria CHECK (
        REGEXP_LIKE(autor, '[^[:space:]]') AND REGEXP_LIKE(motivo, '[^[:space:]]')
    ),
    CONSTRAINT ck_afirver_anterior CHECK (
        (numero_version = 1 AND version_anterior_id IS NULL)
        OR (numero_version > 1 AND version_anterior_id IS NOT NULL)
    ),
    CONSTRAINT ck_afirver_procedencia_d3 CHECK (propuesta_origen_id IS NULL),
    CONSTRAINT ck_afirmacion_version_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE afirmacion_fuente (
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    rol ENUM('principal', 'adicional', 'testimonio') NOT NULL,
    revisada_independencia BOOLEAN NOT NULL DEFAULT FALSE,
    autor_revision VARCHAR(150) NULL,
    fecha_revision DATE NULL,
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (afirmacion_version_id, fuente_id),
    UNIQUE KEY uq_afirmacion_fuente_codigo_demo (codigo_demo),
    CONSTRAINT fk_afifuente_version FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    CONSTRAINT fk_afifuente_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT ck_afifuente_independencia CHECK (
        revisada_independencia = 0 OR (revisada_independencia = 1
            AND autor_revision IS NOT NULL AND fecha_revision IS NOT NULL)
    ),
    CONSTRAINT ck_afirmacion_fuente_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE evaluacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    fecha_evaluacion DATE NOT NULL,
    estado_e ENUM('E1', 'E2', 'E3', 'E4', 'E5', 'E6', 'E7') CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    vigencia_v ENUM('V1', 'V2', 'V3') CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    causa VARCHAR(500) NOT NULL,
    conflictos TEXT NULL,
    evaluacion_tipo ENUM('inicial', 'reevaluacion_temporal') NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_evaluacion_codigo_demo (codigo_demo),
    UNIQUE KEY uq_evaluacion_version_fecha (afirmacion_version_id, fecha_evaluacion),
    UNIQUE KEY uq_evaluacion_version_id (afirmacion_version_id, id),
    CONSTRAINT fk_evaluacion_version FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    CONSTRAINT ck_evaluacion_estado_e CHECK (estado_e IN ('E1', 'E2', 'E3', 'E4', 'E5', 'E6', 'E7')),
    CONSTRAINT ck_evaluacion_vigencia_v CHECK (vigencia_v IN ('V1', 'V2', 'V3')),
    CONSTRAINT ck_evaluacion_tipo CHECK (evaluacion_tipo IN ('inicial', 'reevaluacion_temporal')),
    CONSTRAINT ck_evaluacion_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE revision (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    propuesta_id BIGINT UNSIGNED NULL,
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    decision ENUM('propuesto', 'aprobado', 'rechazado') NOT NULL,
    operador VARCHAR(150) NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motivo VARCHAR(500) NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_revision_codigo_demo (codigo_demo),
    CONSTRAINT fk_revision_version FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    CONSTRAINT ck_revision_procedencia_d3 CHECK (propuesta_id IS NULL),
    CONSTRAINT ck_revision_motivo CHECK (REGEXP_LIKE(motivo, '[^[:space:]]')),
    CONSTRAINT ck_revision_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE celda_matriz (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    familia ENUM('compras_bienes', 'materiales_almacenes', 'usuario_tecnico') NOT NULL,
    nivel ENUM('gerencia', 'jefatura', 'profesional') NOT NULL,
    aplica BOOLEAN NOT NULL DEFAULT TRUE,
    motivo_no_aplica VARCHAR(500) NULL,
    prioridad ENUM('alta_critica', 'alta', 'media', 'baja') NOT NULL,
    estado_investigacion ENUM('sin_investigar', 'sin_evidencia_suficiente',
        'en_conflicto', 'con_evidencia_util') NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_celda_matriz_codigo_demo (codigo_demo),
    UNIQUE KEY uq_celda_expediente_familia_nivel (expediente_id, familia, nivel),
    CONSTRAINT fk_celda_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_celda_aplicabilidad CHECK (
        aplica = 1 OR (aplica = 0 AND motivo_no_aplica IS NOT NULL
            AND REGEXP_LIKE(motivo_no_aplica, '[^[:space:]]'))
    ),
    CONSTRAINT ck_celda_matriz_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE afirmacion_celda (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    celda_id BIGINT UNSIGNED NOT NULL,
    afirmacion_id BIGINT UNSIGNED NOT NULL,
    motivo VARCHAR(500) NOT NULL,
    registrada_por ENUM('operador', 'php_automatica') NOT NULL,
    fecha DATE NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_afirmacion_celda_codigo_demo (codigo_demo),
    UNIQUE KEY uq_aficelda_celda_afirmacion (celda_id, afirmacion_id),
    CONSTRAINT fk_aficelda_celda FOREIGN KEY (celda_id) REFERENCES celda_matriz (id),
    CONSTRAINT fk_aficelda_afirmacion FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id),
    CONSTRAINT ck_afirmacion_celda_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE autoridad_compra (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cargo_id BIGINT UNSIGNED NULL,
    vinculo_id BIGINT UNSIGNED NULL,
    alcance VARCHAR(500) NOT NULL,
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_autoridad_compra_codigo_demo (codigo_demo),
    CONSTRAINT fk_autoridad_cargo FOREIGN KEY (cargo_id) REFERENCES cargo (id),
    CONSTRAINT fk_autoridad_vinculo FOREIGN KEY (vinculo_id) REFERENCES vinculo (id),
    CONSTRAINT fk_autoridad_version FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    CONSTRAINT ck_autoridad_sujeto CHECK ((cargo_id IS NOT NULL) + (vinculo_id IS NOT NULL) = 1),
    CONSTRAINT ck_autoridad_compra_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE accion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    origen ENUM('manual', 'plan_c6') NOT NULL DEFAULT 'manual',
    plan_sugerido_id BIGINT UNSIGNED NULL,
    paso VARCHAR(500) NOT NULL,
    cargo_id BIGINT UNSIGNED NULL,
    canal_id BIGINT UNSIGNED NULL,
    responsable VARCHAR(255) NULL,
    fecha_prevista DATE NULL,
    responsable_causa VARCHAR(500) NULL,
    pertinencia_nivel ENUM('alta', 'media', 'baja') NOT NULL,
    pertinencia_justificacion VARCHAR(500) NOT NULL,
    estado ENUM('pendiente', 'en_gestion', 'completado', 'bloqueado', 'no_requerido') NOT NULL DEFAULT 'pendiente',
    limitacion VARCHAR(500) NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accion_codigo_demo (codigo_demo),
    CONSTRAINT fk_accion_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_accion_cargo FOREIGN KEY (cargo_id) REFERENCES cargo (id),
    CONSTRAINT fk_accion_canal FOREIGN KEY (canal_id) REFERENCES canal (id),
    CONSTRAINT ck_accion_procedencia_d3 CHECK (origen = 'manual' AND plan_sugerido_id IS NULL),
    CONSTRAINT ck_accion_naturaleza CHECK (codigo_demo IS NOT NULL OR (cargo_id IS NULL AND canal_id IS NULL)),
    CONSTRAINT ck_accion_estado CHECK (estado IN ('pendiente', 'en_gestion', 'completado', 'bloqueado', 'no_requerido')),
    CONSTRAINT ck_accion_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE accion_respaldo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    accion_id BIGINT UNSIGNED NOT NULL,
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    evaluacion_id BIGINT UNSIGNED NULL,
    justificacion VARCHAR(500) NOT NULL,
    orden INT UNSIGNED NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accion_respaldo_codigo_demo (codigo_demo),
    UNIQUE KEY uq_accres_accion_version (accion_id, afirmacion_version_id),
    CONSTRAINT fk_accres_accion FOREIGN KEY (accion_id) REFERENCES accion (id),
    CONSTRAINT fk_accres_version FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    CONSTRAINT fk_accres_evaluacion FOREIGN KEY (afirmacion_version_id, evaluacion_id)
        REFERENCES evaluacion (afirmacion_version_id, id),
    CONSTRAINT ck_accion_respaldo_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE accion_historial (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    accion_id BIGINT UNSIGNED NOT NULL,
    campo_modificado ENUM('estado', 'responsable', 'fecha_prevista', 'canal_id', 'cargo_id', 'respaldos') NOT NULL,
    valor_anterior TEXT NOT NULL,
    valor_nuevo TEXT NOT NULL,
    autor VARCHAR(150) NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motivo VARCHAR(500) NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accion_historial_codigo_demo (codigo_demo),
    CONSTRAINT fk_acchis_accion FOREIGN KEY (accion_id) REFERENCES accion (id),
    CONSTRAINT ck_accion_historial_codigo_demo CHECK (codigo_demo IS NULL OR LEFT(codigo_demo, 5) = 'DEMO-')
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

-- INV-6. Cierre de los ciclos identidad/versión y pertenencia del puntero.
ALTER TABLE expediente
    ADD CONSTRAINT fk_expediente_version_activa FOREIGN KEY (id, version_activa_id)
        REFERENCES expediente_version (expediente_id, id);

ALTER TABLE afirmacion
    ADD CONSTRAINT fk_afirmacion_version_activa FOREIGN KEY (id, version_activa_id)
        REFERENCES afirmacion_version (afirmacion_id, id);

-- INV-6. Histórico de edición. La vigencia V se conserva en evaluacion.
CREATE SQL SECURITY INVOKER VIEW v_afirmacion_version_historial AS
SELECT v.*,
    (v.id <=> a.version_activa_id) AS es_activa,
    COALESCE(v.numero_version < activa.numero_version, FALSE) AS es_historica
FROM afirmacion_version AS v
JOIN afirmacion AS a ON a.id = v.afirmacion_id
LEFT JOIN afirmacion_version AS activa ON activa.id = a.version_activa_id;

DELIMITER $$


-- INV-1 e INV-8. El tipo de fuente y el expediente se validan al citarla.
CREATE TRIGGER bi_sede_fuente
BEFORE INSERT ON sede FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM organizacion AS o
        JOIN fuente AS f ON f.expediente_id = o.expediente_id
        WHERE o.id = NEW.organizacion_id AND f.id = NEW.fuente_id AND f.es_demo = 1
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La sede simulada requiere una fuente simulada de su expediente';
    END IF;
END$$

CREATE TRIGGER bi_canal_fuente
BEFORE INSERT ON canal FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM organizacion AS o
        JOIN fuente AS f ON f.expediente_id = o.expediente_id
        WHERE o.id = NEW.organizacion_id AND f.id = NEW.fuente_id AND f.es_demo = 1
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El canal simulado requiere una fuente simulada de su expediente';
    END IF;
END$$

CREATE TRIGGER bi_afirver_fuente
BEFORE INSERT ON afirmacion_version FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion AS a
        JOIN fuente AS f ON f.expediente_id = a.expediente_id
        WHERE a.id = NEW.afirmacion_id AND f.id = NEW.fuente_principal_id
          AND (NEW.codigo_demo IS NULL) = (a.codigo_demo IS NULL)
          AND (NEW.codigo_demo IS NOT NULL) = f.es_demo
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La fuente principal debe existir y coincidir en expediente y naturaleza';
    END IF;
END$$

CREATE TRIGGER bi_afifuente_version
BEFORE INSERT ON afirmacion_fuente FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion_version AS v
        JOIN afirmacion AS a ON a.id = v.afirmacion_id
        JOIN fuente AS f ON f.expediente_id = a.expediente_id
        LEFT JOIN afirmacion_version AS activa ON activa.id = a.version_activa_id
        WHERE v.id = NEW.afirmacion_version_id AND f.id = NEW.fuente_id
          AND (NEW.codigo_demo IS NULL) = (v.codigo_demo IS NULL)
          AND (v.codigo_demo IS NOT NULL) = f.es_demo
          AND (NEW.rol = 'principal') = (v.fuente_principal_id = NEW.fuente_id)
          AND (NEW.rol <> 'testimonio' OR f.tipo = 'testimonio')
          AND (activa.id IS NULL OR v.numero_version > activa.numero_version)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Respaldo incompatible o version con respaldos ya cerrados';
    END IF;
END$$

-- INV-5 e INV-8. Las evaluaciones iniciales y reevaluaciones tienen su propia fila.
CREATE TRIGGER bi_evaluacion_version
BEFORE INSERT ON evaluacion FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion_version AS v
        JOIN afirmacion AS a ON a.id = v.afirmacion_id
        LEFT JOIN afirmacion_version AS activa ON activa.id = a.version_activa_id
        WHERE v.id = NEW.afirmacion_version_id
          AND (NEW.codigo_demo IS NULL) = (v.codigo_demo IS NULL)
          AND (
              (NEW.evaluacion_tipo = 'inicial'
                  AND (activa.id IS NULL OR v.numero_version > activa.numero_version))
              OR (NEW.evaluacion_tipo = 'reevaluacion_temporal' AND v.numero_version <= activa.numero_version)
          )
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Evaluacion incompatible con la naturaleza o fase de la version';
    END IF;
END$$

CREATE TRIGGER bi_revision_version
BEFORE INSERT ON revision FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion_version AS v
        WHERE v.id = NEW.afirmacion_version_id
          AND (NEW.codigo_demo IS NULL) = (v.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La revision debe conservar la naturaleza de la version';
    END IF;
END$$

-- INV-6. La activacion completa la transaccion de alta o de correccion.
CREATE TRIGGER bu_afirmacion_activar
BEFORE UPDATE ON afirmacion FOR EACH ROW
BEGIN
    IF NOT (NEW.version_activa_id <=> OLD.version_activa_id) THEN
        IF NOT EXISTS (
            SELECT 1
            FROM afirmacion_version AS candidata
            LEFT JOIN afirmacion_version AS anterior ON anterior.id = OLD.version_activa_id
            WHERE candidata.id = NEW.version_activa_id
              AND candidata.afirmacion_id = NEW.id
              AND candidata.version_anterior_id <=> OLD.version_activa_id
              AND candidata.numero_version = COALESCE(anterior.numero_version, 0) + 1
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La version activa debe avanzar a la sucesora de la misma afirmacion';
        END IF;

        IF NOT EXISTS (
            SELECT 1
            FROM afirmacion_fuente AS r
            JOIN afirmacion_version AS v ON v.id = r.afirmacion_version_id
            WHERE v.id = NEW.version_activa_id AND r.rol = 'principal' AND r.fuente_id = v.fuente_principal_id
        ) OR (
            SELECT COUNT(*) FROM evaluacion
            WHERE afirmacion_version_id = NEW.version_activa_id AND evaluacion_tipo = 'inicial'
        ) <> 1 OR NOT EXISTS (
            SELECT 1 FROM revision WHERE afirmacion_version_id = NEW.version_activa_id
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La activacion requiere respaldo principal, evaluacion inicial unica y revision';
        END IF;
    END IF;
END$$

CREATE TRIGGER bi_expver_naturaleza
BEFORE INSERT ON expediente_version FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM expediente AS e
        WHERE e.id = NEW.expediente_id AND e.cliente = NEW.cliente
          AND (NEW.codigo_demo IS NULL) = (e.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La ficha debe conservar el cliente y la naturaleza del expediente';
    END IF;
END$$

CREATE TRIGGER bu_expediente_activar
BEFORE UPDATE ON expediente FOR EACH ROW
BEGIN
    IF NOT (NEW.version_activa_id <=> OLD.version_activa_id) AND NOT EXISTS (
        SELECT 1
        FROM expediente_version AS candidata
        LEFT JOIN expediente_version AS anterior ON anterior.id = OLD.version_activa_id
        WHERE candidata.id = NEW.version_activa_id
          AND candidata.expediente_id = NEW.id
          AND candidata.version_anterior_id <=> OLD.version_activa_id
          AND candidata.numero_version = COALESCE(anterior.numero_version, 0) + 1
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La version activa debe avanzar a la sucesora del mismo expediente';
    END IF;
END$$

CREATE TRIGGER bu_afirver_inmutable
BEFORE UPDATE ON afirmacion_version FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Corrija insertando una nueva version de afirmacion'$$

CREATE TRIGGER bd_afirver_inmutable
BEFORE DELETE ON afirmacion_version FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El historial de afirmaciones se conserva'$$

CREATE TRIGGER bu_expver_inmutable
BEFORE UPDATE ON expediente_version FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Corrija insertando una nueva version de expediente'$$

CREATE TRIGGER bd_expver_inmutable
BEFORE DELETE ON expediente_version FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El historial de expedientes se conserva'$$

-- INV-8. Las filas de apoyo mantienen la clasificacion de su registro principal.
CREATE TRIGGER bi_aficelda_naturaleza
BEFORE INSERT ON afirmacion_celda FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion AS a
        JOIN celda_matriz AS c ON c.expediente_id = a.expediente_id
        WHERE a.id = NEW.afirmacion_id AND c.id = NEW.celda_id
          AND (NEW.codigo_demo IS NULL) = (a.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La asociacion debe conservar expediente y naturaleza de la afirmacion';
    END IF;
END$$

CREATE TRIGGER bi_autoridad_version
BEFORE INSERT ON autoridad_compra FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion_version AS v
        JOIN afirmacion AS a ON a.id = v.afirmacion_id
        WHERE v.id = NEW.afirmacion_version_id AND v.codigo_demo IS NOT NULL
          AND ((NEW.cargo_id IS NOT NULL AND a.cargo_id = NEW.cargo_id)
            OR (NEW.vinculo_id IS NOT NULL AND a.vinculo_id = NEW.vinculo_id))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La autoridad requiere evidencia simulada sobre su cargo o vinculo';
    END IF;
END$$

CREATE TRIGGER bi_accres_naturaleza
BEFORE INSERT ON accion_respaldo FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM accion AS ac
        JOIN afirmacion AS a ON a.expediente_id = ac.expediente_id
        JOIN afirmacion_version AS v ON v.afirmacion_id = a.id
        WHERE ac.id = NEW.accion_id AND v.id = NEW.afirmacion_version_id
          AND (NEW.codigo_demo IS NULL) = (ac.codigo_demo IS NULL)
          AND (ac.codigo_demo IS NOT NULL OR v.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El respaldo debe coincidir con la accion y su expediente';
    END IF;
END$$

CREATE TRIGGER bi_acchis_naturaleza
BEFORE INSERT ON accion_historial FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM accion AS ac
        WHERE ac.id = NEW.accion_id AND (NEW.codigo_demo IS NULL) = (ac.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El historial debe conservar la naturaleza de la accion';
    END IF;
END$$


DELIMITER ;

-- REAL admite únicamente actividades operativas y evidencia real del D3.
CREATE DATABASE IF NOT EXISTS preverix_real
    CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE preverix_real;

CREATE TABLE expediente (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    entorno ENUM('demo', 'real') NOT NULL,
    cliente VARCHAR(255) NOT NULL,
    version_activa_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_expediente_codigo_demo (codigo_demo),
    UNIQUE KEY uq_expediente_entorno (entorno),
    CONSTRAINT ck_expediente_entorno CHECK (entorno = 'real'),
    CONSTRAINT ck_expediente_cliente CHECK (REGEXP_LIKE(cliente, '[^[:space:]]')),
    CONSTRAINT ck_expediente_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE expediente_version (
    id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    expediente_id BIGINT UNSIGNED NOT NULL,
    numero_version INT UNSIGNED NOT NULL,
    cliente VARCHAR(255) NOT NULL,
    pais VARCHAR(100) NOT NULL,
    oferta TEXT NOT NULL,
    ruta VARCHAR(40) NOT NULL DEFAULT 'R00 -> R01',
    objetivo TEXT NOT NULL,
    idiomas VARCHAR(255) NOT NULL DEFAULT 'español',
    decision_1_profundidad VARCHAR(255) NOT NULL,
    decision_2_desde_cero BOOLEAN NOT NULL,
    decision_3_reporte_html BOOLEAN NOT NULL,
    autor VARCHAR(150) NOT NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motivo VARCHAR(500) NOT NULL,
    version_anterior_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_expediente_version_codigo_demo (codigo_demo),
    UNIQUE KEY uq_expver_numero (expediente_id, numero_version),
    UNIQUE KEY uq_expver_identidad_id (expediente_id, id),
    CONSTRAINT fk_expver_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_expver_anterior FOREIGN KEY (expediente_id, version_anterior_id)
        REFERENCES expediente_version (expediente_id, id),
    CONSTRAINT ck_expver_p1 CHECK (
        REGEXP_LIKE(cliente, '[^[:space:]]') AND REGEXP_LIKE(pais, '[^[:space:]]')
        AND REGEXP_LIKE(oferta, '[^[:space:]]') AND REGEXP_LIKE(objetivo, '[^[:space:]]')
    ),
    CONSTRAINT ck_expver_decisiones CHECK (
        REGEXP_LIKE(decision_1_profundidad, '[^[:space:]]')
        AND decision_2_desde_cero IN (0, 1) AND decision_3_reporte_html IN (0, 1)
    ),
    CONSTRAINT ck_expver_autoria CHECK (
        REGEXP_LIKE(autor, '[^[:space:]]') AND REGEXP_LIKE(motivo, '[^[:space:]]')
    ),
    CONSTRAINT ck_expver_anterior CHECK (
        (numero_version = 1 AND version_anterior_id IS NULL)
        OR (numero_version > 1 AND version_anterior_id IS NOT NULL)
    ),
    CONSTRAINT ck_expediente_version_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE organizacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    razon_social VARCHAR(255) NOT NULL,
    nombre_comercial VARCHAR(255) NOT NULL,
    alias_es VARCHAR(255) NULL,
    alias_en VARCHAR(255) NULL,
    dominio_oficial VARCHAR(255) NOT NULL,
    es_matriz BOOLEAN NOT NULL DEFAULT FALSE,
    organizacion_matriz_id BIGINT UNSIGNED NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_organizacion_codigo_demo (codigo_demo),
    CONSTRAINT fk_organizacion_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_organizacion_matriz FOREIGN KEY (organizacion_matriz_id) REFERENCES organizacion (id),
    CONSTRAINT ck_organizacion_es_matriz CHECK (es_matriz IN (0, 1)),
    CONSTRAINT ck_organizacion_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE fuente (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    tipo ENUM('oficial_cliente', 'externa', 'testimonio', 'prueba_demo') NOT NULL,
    url_o_documento VARCHAR(2048) NOT NULL,
    autor VARCHAR(255) NULL,
    seccion VARCHAR(255) NULL,
    fecha_consulta DATE NOT NULL,
    fecha_dato DATE NULL,
    fecha_tipo ENUM('publicacion', 'actualizacion') NULL,
    es_demo BOOLEAN NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fuente_codigo_demo (codigo_demo),
    CONSTRAINT fk_fuente_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_fuente_documento CHECK (REGEXP_LIKE(url_o_documento, '[^[:space:]]')),
    CONSTRAINT ck_fuente_naturaleza CHECK (
        (codigo_demo IS NULL AND es_demo = 0 AND tipo = 'oficial_cliente')
        OR (codigo_demo IS NOT NULL AND es_demo = 1
            AND tipo IN ('externa', 'testimonio', 'prueba_demo'))
    ),
    CONSTRAINT ck_fuente_fecha CHECK (
        fecha_consulta >= '1000-01-01' AND (fecha_dato IS NULL OR fecha_dato >= '1000-01-01')
    ),
    CONSTRAINT ck_fuente_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE sede (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    tipo ENUM('operativa', 'corporativa', 'otro') NOT NULL,
    pais VARCHAR(100) NULL,
    region VARCHAR(100) NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sede_codigo_demo (codigo_demo),
    CONSTRAINT fk_sede_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_sede_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT ck_sede_codigo_demo CHECK (codigo_demo IS NULL),
    CONSTRAINT ck_sede_solo_demo CHECK (codigo_demo IS NOT NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE canal (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    tipo ENUM('portal', 'formulario', 'url_canal_generico') NOT NULL,
    url VARCHAR(2048) NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_canal_codigo_demo (codigo_demo),
    CONSTRAINT fk_canal_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_canal_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT ck_canal_codigo_demo CHECK (codigo_demo IS NULL),
    CONSTRAINT ck_canal_solo_demo CHECK (codigo_demo IS NOT NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE cargo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    titulo_original VARCHAR(255) NOT NULL,
    idioma VARCHAR(35) NOT NULL,
    traduccion VARCHAR(255) NULL,
    familia ENUM('compras_bienes', 'materiales_almacenes', 'usuario_tecnico') NOT NULL,
    nivel ENUM('gerencia', 'jefatura', 'profesional') NOT NULL,
    es_demo BOOLEAN NOT NULL DEFAULT TRUE,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cargo_codigo_demo (codigo_demo),
    CONSTRAINT fk_cargo_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_cargo_titulo_idioma CHECK (
        REGEXP_LIKE(titulo_original, '[^[:space:]]') AND REGEXP_LIKE(idioma, '[^[:space:]]')
    ),
    CONSTRAINT ck_cargo_es_demo CHECK (es_demo = 1),
    CONSTRAINT ck_cargo_codigo_demo CHECK (codigo_demo IS NULL),
    CONSTRAINT ck_cargo_solo_demo CHECK (codigo_demo IS NOT NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE persona (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    identificador VARCHAR(100) NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    es_demo BOOLEAN NOT NULL DEFAULT TRUE,
    tipo_publicacion ENUM('publicada_por_organizacion', 'no_publicada_demo')
        NOT NULL DEFAULT 'no_publicada_demo',
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_persona_codigo_demo (codigo_demo),
    CONSTRAINT fk_persona_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_persona_publicacion CHECK (es_demo = 1 AND tipo_publicacion = 'no_publicada_demo'),
    CONSTRAINT ck_persona_nombre CHECK (REGEXP_LIKE(nombre, '[^[:space:]]')),
    CONSTRAINT ck_persona_codigo_demo CHECK (codigo_demo IS NULL),
    CONSTRAINT ck_persona_solo_demo CHECK (codigo_demo IS NOT NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE vinculo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    persona_id BIGINT UNSIGNED NOT NULL,
    organizacion_id BIGINT UNSIGNED NOT NULL,
    cargo_id BIGINT UNSIGNED NULL,
    fecha_inicio DATE NULL,
    fecha_fin DATE NULL,
    es_demo BOOLEAN NOT NULL DEFAULT TRUE,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vinculo_codigo_demo (codigo_demo),
    CONSTRAINT fk_vinculo_persona FOREIGN KEY (persona_id) REFERENCES persona (id),
    CONSTRAINT fk_vinculo_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_vinculo_cargo FOREIGN KEY (cargo_id) REFERENCES cargo (id),
    CONSTRAINT ck_vinculo_es_demo CHECK (es_demo = 1),
    CONSTRAINT ck_vinculo_fechas CHECK (
        fecha_inicio IS NULL OR fecha_fin IS NULL OR fecha_inicio <= fecha_fin
    ),
    CONSTRAINT ck_vinculo_codigo_demo CHECK (codigo_demo IS NULL),
    CONSTRAINT ck_vinculo_solo_demo CHECK (codigo_demo IS NOT NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE afirmacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    organizacion_id BIGINT UNSIGNED NULL,
    sede_id BIGINT UNSIGNED NULL,
    canal_id BIGINT UNSIGNED NULL,
    cargo_id BIGINT UNSIGNED NULL,
    persona_id BIGINT UNSIGNED NULL,
    vinculo_id BIGINT UNSIGNED NULL,
    atributo VARCHAR(150) NOT NULL,
    naturaleza ENUM('afirmacion', 'hipotesis', 'recomendacion') NOT NULL,
    version_activa_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_afirmacion_codigo_demo (codigo_demo),
    CONSTRAINT fk_afirmacion_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_afirmacion_organizacion FOREIGN KEY (organizacion_id) REFERENCES organizacion (id),
    CONSTRAINT fk_afirmacion_sede FOREIGN KEY (sede_id) REFERENCES sede (id),
    CONSTRAINT fk_afirmacion_canal FOREIGN KEY (canal_id) REFERENCES canal (id),
    CONSTRAINT fk_afirmacion_cargo FOREIGN KEY (cargo_id) REFERENCES cargo (id),
    CONSTRAINT fk_afirmacion_persona FOREIGN KEY (persona_id) REFERENCES persona (id),
    CONSTRAINT fk_afirmacion_vinculo FOREIGN KEY (vinculo_id) REFERENCES vinculo (id),
    CONSTRAINT ck_afirmacion_sujeto CHECK (
        (organizacion_id IS NOT NULL) + (sede_id IS NOT NULL) + (canal_id IS NOT NULL)
        + (cargo_id IS NOT NULL) + (persona_id IS NOT NULL) + (vinculo_id IS NOT NULL) = 1
    ),
    CONSTRAINT ck_afirmacion_real CHECK (
        codigo_demo IS NOT NULL OR (organizacion_id IS NOT NULL AND naturaleza = 'afirmacion')
    ),
    CONSTRAINT ck_afirmacion_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE afirmacion_version (
    id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    afirmacion_id BIGINT UNSIGNED NOT NULL,
    numero_version INT UNSIGNED NOT NULL,
    valor TEXT NOT NULL,
    fuente_principal_id BIGINT UNSIGNED NOT NULL,
    fragmento TEXT NOT NULL,
    fecha_efectiva_atributo DATE NULL,
    fecha_fin_atributo DATE NULL,
    autor VARCHAR(150) NOT NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motivo VARCHAR(500) NOT NULL,
    version_anterior_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
    propuesta_origen_id BIGINT UNSIGNED NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_afirmacion_version_codigo_demo (codigo_demo),
    UNIQUE KEY uq_afirver_numero (afirmacion_id, numero_version),
    UNIQUE KEY uq_afirver_identidad_id (afirmacion_id, id),
    CONSTRAINT fk_afirver_afirmacion FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id),
    CONSTRAINT fk_afirver_fuente FOREIGN KEY (fuente_principal_id) REFERENCES fuente (id),
    CONSTRAINT fk_afirver_anterior FOREIGN KEY (afirmacion_id, version_anterior_id)
        REFERENCES afirmacion_version (afirmacion_id, id),
    CONSTRAINT ck_afirver_fragmento CHECK (REGEXP_LIKE(fragmento, '[^[:space:]]')),
    CONSTRAINT ck_afirver_autoria CHECK (
        REGEXP_LIKE(autor, '[^[:space:]]') AND REGEXP_LIKE(motivo, '[^[:space:]]')
    ),
    CONSTRAINT ck_afirver_anterior CHECK (
        (numero_version = 1 AND version_anterior_id IS NULL)
        OR (numero_version > 1 AND version_anterior_id IS NOT NULL)
    ),
    CONSTRAINT ck_afirver_procedencia_d3 CHECK (propuesta_origen_id IS NULL),
    CONSTRAINT ck_afirmacion_version_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE afirmacion_fuente (
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    fuente_id BIGINT UNSIGNED NOT NULL,
    rol ENUM('principal', 'adicional', 'testimonio') NOT NULL,
    revisada_independencia BOOLEAN NOT NULL DEFAULT FALSE,
    autor_revision VARCHAR(150) NULL,
    fecha_revision DATE NULL,
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (afirmacion_version_id, fuente_id),
    UNIQUE KEY uq_afirmacion_fuente_codigo_demo (codigo_demo),
    CONSTRAINT fk_afifuente_version FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    CONSTRAINT fk_afifuente_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id),
    CONSTRAINT ck_afifuente_independencia CHECK (
        revisada_independencia = 0 OR (revisada_independencia = 1
            AND autor_revision IS NOT NULL AND fecha_revision IS NOT NULL)
    ),
    CONSTRAINT ck_afirmacion_fuente_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE evaluacion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    fecha_evaluacion DATE NOT NULL,
    estado_e ENUM('E1', 'E2', 'E3', 'E4', 'E5', 'E6', 'E7') CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    vigencia_v ENUM('V1', 'V2', 'V3') CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    causa VARCHAR(500) NOT NULL,
    conflictos TEXT NULL,
    evaluacion_tipo ENUM('inicial', 'reevaluacion_temporal') NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_evaluacion_codigo_demo (codigo_demo),
    UNIQUE KEY uq_evaluacion_version_fecha (afirmacion_version_id, fecha_evaluacion),
    UNIQUE KEY uq_evaluacion_version_id (afirmacion_version_id, id),
    CONSTRAINT fk_evaluacion_version FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    CONSTRAINT ck_evaluacion_estado_e CHECK (estado_e IN ('E1', 'E2', 'E3', 'E4', 'E5', 'E6', 'E7')),
    CONSTRAINT ck_evaluacion_vigencia_v CHECK (vigencia_v IN ('V1', 'V2', 'V3')),
    CONSTRAINT ck_evaluacion_tipo CHECK (evaluacion_tipo IN ('inicial', 'reevaluacion_temporal')),
    CONSTRAINT ck_evaluacion_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE revision (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    propuesta_id BIGINT UNSIGNED NULL,
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    decision ENUM('propuesto', 'aprobado', 'rechazado') NOT NULL,
    operador VARCHAR(150) NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motivo VARCHAR(500) NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_revision_codigo_demo (codigo_demo),
    CONSTRAINT fk_revision_version FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    CONSTRAINT ck_revision_procedencia_d3 CHECK (propuesta_id IS NULL),
    CONSTRAINT ck_revision_motivo CHECK (REGEXP_LIKE(motivo, '[^[:space:]]')),
    CONSTRAINT ck_revision_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE celda_matriz (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    familia ENUM('compras_bienes', 'materiales_almacenes', 'usuario_tecnico') NOT NULL,
    nivel ENUM('gerencia', 'jefatura', 'profesional') NOT NULL,
    aplica BOOLEAN NOT NULL DEFAULT TRUE,
    motivo_no_aplica VARCHAR(500) NULL,
    prioridad ENUM('alta_critica', 'alta', 'media', 'baja') NOT NULL,
    estado_investigacion ENUM('sin_investigar', 'sin_evidencia_suficiente',
        'en_conflicto', 'con_evidencia_util') NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_celda_matriz_codigo_demo (codigo_demo),
    UNIQUE KEY uq_celda_expediente_familia_nivel (expediente_id, familia, nivel),
    CONSTRAINT fk_celda_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT ck_celda_aplicabilidad CHECK (
        aplica = 1 OR (aplica = 0 AND motivo_no_aplica IS NOT NULL
            AND REGEXP_LIKE(motivo_no_aplica, '[^[:space:]]'))
    ),
    CONSTRAINT ck_celda_matriz_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE afirmacion_celda (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    celda_id BIGINT UNSIGNED NOT NULL,
    afirmacion_id BIGINT UNSIGNED NOT NULL,
    motivo VARCHAR(500) NOT NULL,
    registrada_por ENUM('operador', 'php_automatica') NOT NULL,
    fecha DATE NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_afirmacion_celda_codigo_demo (codigo_demo),
    UNIQUE KEY uq_aficelda_celda_afirmacion (celda_id, afirmacion_id),
    CONSTRAINT fk_aficelda_celda FOREIGN KEY (celda_id) REFERENCES celda_matriz (id),
    CONSTRAINT fk_aficelda_afirmacion FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id),
    CONSTRAINT ck_afirmacion_celda_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE autoridad_compra (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cargo_id BIGINT UNSIGNED NULL,
    vinculo_id BIGINT UNSIGNED NULL,
    alcance VARCHAR(500) NOT NULL,
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_autoridad_compra_codigo_demo (codigo_demo),
    CONSTRAINT fk_autoridad_cargo FOREIGN KEY (cargo_id) REFERENCES cargo (id),
    CONSTRAINT fk_autoridad_vinculo FOREIGN KEY (vinculo_id) REFERENCES vinculo (id),
    CONSTRAINT fk_autoridad_version FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    CONSTRAINT ck_autoridad_sujeto CHECK ((cargo_id IS NOT NULL) + (vinculo_id IS NOT NULL) = 1),
    CONSTRAINT ck_autoridad_compra_codigo_demo CHECK (codigo_demo IS NULL),
    CONSTRAINT ck_autoridad_compra_solo_demo CHECK (codigo_demo IS NOT NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE accion (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    expediente_id BIGINT UNSIGNED NOT NULL,
    origen ENUM('manual', 'plan_c6') NOT NULL DEFAULT 'manual',
    plan_sugerido_id BIGINT UNSIGNED NULL,
    paso VARCHAR(500) NOT NULL,
    cargo_id BIGINT UNSIGNED NULL,
    canal_id BIGINT UNSIGNED NULL,
    responsable VARCHAR(255) NULL,
    fecha_prevista DATE NULL,
    responsable_causa VARCHAR(500) NULL,
    pertinencia_nivel ENUM('alta', 'media', 'baja') NOT NULL,
    pertinencia_justificacion VARCHAR(500) NOT NULL,
    estado ENUM('pendiente', 'en_gestion', 'completado', 'bloqueado', 'no_requerido') NOT NULL DEFAULT 'pendiente',
    limitacion VARCHAR(500) NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accion_codigo_demo (codigo_demo),
    CONSTRAINT fk_accion_expediente FOREIGN KEY (expediente_id) REFERENCES expediente (id),
    CONSTRAINT fk_accion_cargo FOREIGN KEY (cargo_id) REFERENCES cargo (id),
    CONSTRAINT fk_accion_canal FOREIGN KEY (canal_id) REFERENCES canal (id),
    CONSTRAINT ck_accion_procedencia_d3 CHECK (origen = 'manual' AND plan_sugerido_id IS NULL),
    CONSTRAINT ck_accion_naturaleza CHECK (codigo_demo IS NOT NULL OR (cargo_id IS NULL AND canal_id IS NULL)),
    CONSTRAINT ck_accion_estado CHECK (estado IN ('pendiente', 'en_gestion', 'completado', 'bloqueado', 'no_requerido')),
    CONSTRAINT ck_accion_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE accion_respaldo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    accion_id BIGINT UNSIGNED NOT NULL,
    afirmacion_version_id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    evaluacion_id BIGINT UNSIGNED NULL,
    justificacion VARCHAR(500) NOT NULL,
    orden INT UNSIGNED NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accion_respaldo_codigo_demo (codigo_demo),
    UNIQUE KEY uq_accres_accion_version (accion_id, afirmacion_version_id),
    CONSTRAINT fk_accres_accion FOREIGN KEY (accion_id) REFERENCES accion (id),
    CONSTRAINT fk_accres_version FOREIGN KEY (afirmacion_version_id) REFERENCES afirmacion_version (id),
    CONSTRAINT fk_accres_evaluacion FOREIGN KEY (afirmacion_version_id, evaluacion_id)
        REFERENCES evaluacion (afirmacion_version_id, id),
    CONSTRAINT ck_accion_respaldo_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

CREATE TABLE accion_historial (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    accion_id BIGINT UNSIGNED NOT NULL,
    campo_modificado ENUM('estado', 'responsable', 'fecha_prevista', 'canal_id', 'cargo_id', 'respaldos') NOT NULL,
    valor_anterior TEXT NOT NULL,
    valor_nuevo TEXT NOT NULL,
    autor VARCHAR(150) NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motivo VARCHAR(500) NOT NULL,
    codigo_demo VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accion_historial_codigo_demo (codigo_demo),
    CONSTRAINT fk_acchis_accion FOREIGN KEY (accion_id) REFERENCES accion (id),
    CONSTRAINT ck_accion_historial_codigo_demo CHECK (codigo_demo IS NULL)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

-- INV-6. Cierre de los ciclos identidad/versión y pertenencia del puntero.
ALTER TABLE expediente
    ADD CONSTRAINT fk_expediente_version_activa FOREIGN KEY (id, version_activa_id)
        REFERENCES expediente_version (expediente_id, id);

ALTER TABLE afirmacion
    ADD CONSTRAINT fk_afirmacion_version_activa FOREIGN KEY (id, version_activa_id)
        REFERENCES afirmacion_version (afirmacion_id, id);

-- INV-6. Histórico de edición. La vigencia V se conserva en evaluacion.
CREATE SQL SECURITY INVOKER VIEW v_afirmacion_version_historial AS
SELECT v.*,
    (v.id <=> a.version_activa_id) AS es_activa,
    COALESCE(v.numero_version < activa.numero_version, FALSE) AS es_historica
FROM afirmacion_version AS v
JOIN afirmacion AS a ON a.id = v.afirmacion_id
LEFT JOIN afirmacion_version AS activa ON activa.id = a.version_activa_id;

DELIMITER $$


-- INV-1 e INV-8. El tipo de fuente y el expediente se validan al citarla.
CREATE TRIGGER bi_sede_fuente
BEFORE INSERT ON sede FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM organizacion AS o
        JOIN fuente AS f ON f.expediente_id = o.expediente_id
        WHERE o.id = NEW.organizacion_id AND f.id = NEW.fuente_id AND f.es_demo = 1
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La sede simulada requiere una fuente simulada de su expediente';
    END IF;
END$$

CREATE TRIGGER bi_canal_fuente
BEFORE INSERT ON canal FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM organizacion AS o
        JOIN fuente AS f ON f.expediente_id = o.expediente_id
        WHERE o.id = NEW.organizacion_id AND f.id = NEW.fuente_id AND f.es_demo = 1
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El canal simulado requiere una fuente simulada de su expediente';
    END IF;
END$$

CREATE TRIGGER bi_afirver_fuente
BEFORE INSERT ON afirmacion_version FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion AS a
        JOIN fuente AS f ON f.expediente_id = a.expediente_id
        WHERE a.id = NEW.afirmacion_id AND f.id = NEW.fuente_principal_id
          AND (NEW.codigo_demo IS NULL) = (a.codigo_demo IS NULL)
          AND (NEW.codigo_demo IS NOT NULL) = f.es_demo
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La fuente principal debe existir y coincidir en expediente y naturaleza';
    END IF;
END$$

CREATE TRIGGER bi_afifuente_version
BEFORE INSERT ON afirmacion_fuente FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion_version AS v
        JOIN afirmacion AS a ON a.id = v.afirmacion_id
        JOIN fuente AS f ON f.expediente_id = a.expediente_id
        LEFT JOIN afirmacion_version AS activa ON activa.id = a.version_activa_id
        WHERE v.id = NEW.afirmacion_version_id AND f.id = NEW.fuente_id
          AND (NEW.codigo_demo IS NULL) = (v.codigo_demo IS NULL)
          AND (v.codigo_demo IS NOT NULL) = f.es_demo
          AND (NEW.rol = 'principal') = (v.fuente_principal_id = NEW.fuente_id)
          AND (NEW.rol <> 'testimonio' OR f.tipo = 'testimonio')
          AND (activa.id IS NULL OR v.numero_version > activa.numero_version)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Respaldo incompatible o version con respaldos ya cerrados';
    END IF;
END$$

-- INV-5 e INV-8. Las evaluaciones iniciales y reevaluaciones tienen su propia fila.
CREATE TRIGGER bi_evaluacion_version
BEFORE INSERT ON evaluacion FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion_version AS v
        JOIN afirmacion AS a ON a.id = v.afirmacion_id
        LEFT JOIN afirmacion_version AS activa ON activa.id = a.version_activa_id
        WHERE v.id = NEW.afirmacion_version_id
          AND (NEW.codigo_demo IS NULL) = (v.codigo_demo IS NULL)
          AND (
              (NEW.evaluacion_tipo = 'inicial'
                  AND (activa.id IS NULL OR v.numero_version > activa.numero_version))
              OR (NEW.evaluacion_tipo = 'reevaluacion_temporal' AND v.numero_version <= activa.numero_version)
          )
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Evaluacion incompatible con la naturaleza o fase de la version';
    END IF;
END$$

CREATE TRIGGER bi_revision_version
BEFORE INSERT ON revision FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion_version AS v
        WHERE v.id = NEW.afirmacion_version_id
          AND (NEW.codigo_demo IS NULL) = (v.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La revision debe conservar la naturaleza de la version';
    END IF;
END$$

-- INV-6. La activacion completa la transaccion de alta o de correccion.
CREATE TRIGGER bu_afirmacion_activar
BEFORE UPDATE ON afirmacion FOR EACH ROW
BEGIN
    IF NOT (NEW.version_activa_id <=> OLD.version_activa_id) THEN
        IF NOT EXISTS (
            SELECT 1
            FROM afirmacion_version AS candidata
            LEFT JOIN afirmacion_version AS anterior ON anterior.id = OLD.version_activa_id
            WHERE candidata.id = NEW.version_activa_id
              AND candidata.afirmacion_id = NEW.id
              AND candidata.version_anterior_id <=> OLD.version_activa_id
              AND candidata.numero_version = COALESCE(anterior.numero_version, 0) + 1
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La version activa debe avanzar a la sucesora de la misma afirmacion';
        END IF;

        IF NOT EXISTS (
            SELECT 1
            FROM afirmacion_fuente AS r
            JOIN afirmacion_version AS v ON v.id = r.afirmacion_version_id
            WHERE v.id = NEW.version_activa_id AND r.rol = 'principal' AND r.fuente_id = v.fuente_principal_id
        ) OR (
            SELECT COUNT(*) FROM evaluacion
            WHERE afirmacion_version_id = NEW.version_activa_id AND evaluacion_tipo = 'inicial'
        ) <> 1 OR NOT EXISTS (
            SELECT 1 FROM revision WHERE afirmacion_version_id = NEW.version_activa_id
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La activacion requiere respaldo principal, evaluacion inicial unica y revision';
        END IF;
    END IF;
END$$

CREATE TRIGGER bi_expver_naturaleza
BEFORE INSERT ON expediente_version FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM expediente AS e
        WHERE e.id = NEW.expediente_id AND e.cliente = NEW.cliente
          AND (NEW.codigo_demo IS NULL) = (e.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La ficha debe conservar el cliente y la naturaleza del expediente';
    END IF;
END$$

CREATE TRIGGER bu_expediente_activar
BEFORE UPDATE ON expediente FOR EACH ROW
BEGIN
    IF NOT (NEW.version_activa_id <=> OLD.version_activa_id) AND NOT EXISTS (
        SELECT 1
        FROM expediente_version AS candidata
        LEFT JOIN expediente_version AS anterior ON anterior.id = OLD.version_activa_id
        WHERE candidata.id = NEW.version_activa_id
          AND candidata.expediente_id = NEW.id
          AND candidata.version_anterior_id <=> OLD.version_activa_id
          AND candidata.numero_version = COALESCE(anterior.numero_version, 0) + 1
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La version activa debe avanzar a la sucesora del mismo expediente';
    END IF;
END$$

CREATE TRIGGER bu_afirver_inmutable
BEFORE UPDATE ON afirmacion_version FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Corrija insertando una nueva version de afirmacion'$$

CREATE TRIGGER bd_afirver_inmutable
BEFORE DELETE ON afirmacion_version FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El historial de afirmaciones se conserva'$$

CREATE TRIGGER bu_expver_inmutable
BEFORE UPDATE ON expediente_version FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Corrija insertando una nueva version de expediente'$$

CREATE TRIGGER bd_expver_inmutable
BEFORE DELETE ON expediente_version FOR EACH ROW
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El historial de expedientes se conserva'$$

-- INV-8. Las filas de apoyo mantienen la clasificacion de su registro principal.
CREATE TRIGGER bi_aficelda_naturaleza
BEFORE INSERT ON afirmacion_celda FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion AS a
        JOIN celda_matriz AS c ON c.expediente_id = a.expediente_id
        WHERE a.id = NEW.afirmacion_id AND c.id = NEW.celda_id
          AND (NEW.codigo_demo IS NULL) = (a.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La asociacion debe conservar expediente y naturaleza de la afirmacion';
    END IF;
END$$

CREATE TRIGGER bi_autoridad_version
BEFORE INSERT ON autoridad_compra FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM afirmacion_version AS v
        JOIN afirmacion AS a ON a.id = v.afirmacion_id
        WHERE v.id = NEW.afirmacion_version_id AND v.codigo_demo IS NOT NULL
          AND ((NEW.cargo_id IS NOT NULL AND a.cargo_id = NEW.cargo_id)
            OR (NEW.vinculo_id IS NOT NULL AND a.vinculo_id = NEW.vinculo_id))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La autoridad requiere evidencia simulada sobre su cargo o vinculo';
    END IF;
END$$

CREATE TRIGGER bi_accres_naturaleza
BEFORE INSERT ON accion_respaldo FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM accion AS ac
        JOIN afirmacion AS a ON a.expediente_id = ac.expediente_id
        JOIN afirmacion_version AS v ON v.afirmacion_id = a.id
        WHERE ac.id = NEW.accion_id AND v.id = NEW.afirmacion_version_id
          AND (NEW.codigo_demo IS NULL) = (ac.codigo_demo IS NULL)
          AND (ac.codigo_demo IS NOT NULL OR v.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El respaldo debe coincidir con la accion y su expediente';
    END IF;
END$$

CREATE TRIGGER bi_acchis_naturaleza
BEFORE INSERT ON accion_historial FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM accion AS ac
        WHERE ac.id = NEW.accion_id AND (NEW.codigo_demo IS NULL) = (ac.codigo_demo IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El historial debe conservar la naturaleza de la accion';
    END IF;
END$$


DELIMITER ;

SET SESSION foreign_key_checks = @preverix_d3_fk_checks;
SET SESSION time_zone = @preverix_d3_time_zone;
SET SESSION sql_mode = @preverix_d3_sql_mode;
