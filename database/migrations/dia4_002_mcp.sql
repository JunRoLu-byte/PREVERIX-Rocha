-- Extiende únicamente vistas de lectura. No modifica tablas ni evidencias.
-- Aplicar en preverix_demo después de dia4_001.sql con la cuenta de migración.
SET NAMES utf8mb4;

CREATE OR REPLACE SQL SECURITY DEFINER VIEW v_preverix_mcp_afirmaciones AS
SELECT a.id AS afirmacion_id, a.expediente_id, a.organizacion_id, a.unidad_organizativa_id,
    a.sede_id, a.canal_id, a.cargo_id, a.persona_id, a.vinculo_id, a.atributo,
    av.id AS afirmacion_version_id, av.numero_version, av.valor, av.fragmento,
    av.idioma, av.traduccion_es, e.estado_e, e.vigencia_v, e.causa AS evaluacion_causa,
    f.id AS fuente_id, f.tipo AS fuente_tipo, f.clase_evidencia, f.url_o_documento,
    f.fecha_dato, f.fecha_consulta, a.codigo_demo,
    c.codigo_demo AS cargo_codigo, p.codigo_demo AS persona_codigo,
    f.codigo_demo AS fuente_codigo, av.fecha_creacion, e.fecha_evaluacion
FROM afirmacion a
JOIN afirmacion_version av ON av.id=a.version_activa_id AND av.afirmacion_id=a.id
JOIN evaluacion e ON e.afirmacion_version_id=av.id
    AND e.id=(SELECT e2.id FROM evaluacion e2 WHERE e2.afirmacion_version_id=av.id ORDER BY e2.fecha_evaluacion DESC,e2.id DESC LIMIT 1)
JOIN revision r ON r.afirmacion_version_id=av.id
    AND r.id=(SELECT r2.id FROM revision r2 WHERE r2.afirmacion_version_id=av.id ORDER BY r2.id DESC LIMIT 1)
    AND r.decision='aprobado'
JOIN fuente f ON f.id=av.fuente_principal_id
LEFT JOIN vinculo l ON l.id=a.vinculo_id
LEFT JOIN cargo c ON c.id=COALESCE(a.cargo_id,l.cargo_id) AND c.expediente_id=a.expediente_id
LEFT JOIN persona p ON p.id=COALESCE(a.persona_id,l.persona_id) AND p.expediente_id=a.expediente_id;

CREATE OR REPLACE SQL SECURITY DEFINER VIEW v_preverix_mcp_cargos AS
SELECT c.id,c.expediente_id,c.titulo_original,c.idioma,c.traduccion,c.familia,c.nivel,c.codigo_demo,
    (SELECT GROUP_CONCAT(DISTINCT p.nombre ORDER BY p.nombre SEPARATOR '; ')
       FROM vinculo l JOIN persona p ON p.id=l.persona_id AND p.expediente_id=c.expediente_id
       WHERE l.cargo_id=c.id AND l.fecha_fin IS NULL
         AND EXISTS (SELECT 1 FROM v_preverix_mcp_afirmaciones ev
           WHERE ev.vinculo_id=l.id AND ev.estado_e IN ('E1','E2','E3','E4') AND ev.vigencia_v<>'V3')) AS titular
FROM cargo c;
