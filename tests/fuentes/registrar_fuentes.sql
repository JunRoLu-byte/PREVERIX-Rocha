-- Solo para una base DEMO aislada con la semilla D3 cargada.
-- No ejecutar sobre la instalacion de trabajo.
USE preverix_demo;

SET @expediente_demo = (
    SELECT id FROM expediente WHERE entorno = 'demo' ORDER BY id LIMIT 1
);

INSERT INTO fuente (
    expediente_id, tipo, url_o_documento, fecha_consulta, fecha_dato, fecha_tipo,
    clase_evidencia, es_demo, codigo_demo
) VALUES
    (@expediente_demo, 'prueba_demo', 'tests/fuentes/texto_A.txt', CURRENT_DATE(),
        '2026-08-12', NULL, 'oficial_cliente', 1, 'DEMO-F-A'),
    (@expediente_demo, 'prueba_demo', 'tests/fuentes/texto_B.txt', CURRENT_DATE(),
        NULL, NULL, 'declaracion_profesional', 1, 'DEMO-F-B'),
    (@expediente_demo, 'prueba_demo', 'tests/fuentes/texto_C.txt', CURRENT_DATE(),
        '2026-11-03', NULL, 'tercero', 1, 'DEMO-F-C');
