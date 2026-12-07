-- Ejecutar como administrador despues de migrar preverix_demo y preverix_real.
-- No concede DDL ni UPDATE/DELETE de evidencias, propuestas o revisiones.

GRANT INSERT ON preverix_demo.fuente TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.unidad_organizativa TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.cargo TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.persona TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.vinculo TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.afirmacion TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.afirmacion_version TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.afirmacion_fuente TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.evaluacion TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.revision TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.afirmacion_celda TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.presupuesto_ia TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.operacion_ia TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.intento_ia TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.ingesta TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.propuesta TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.descarte TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.extraccion_identidad TO 'preverix_php_demo'@'127.0.0.1';
GRANT UPDATE (version_activa_id) ON preverix_demo.afirmacion TO 'preverix_php_demo'@'127.0.0.1';
GRANT UPDATE (afirmacion_version_id) ON preverix_demo.propuesta TO 'preverix_php_demo'@'127.0.0.1';
GRANT UPDATE (intentos_consumidos, intentos_reservados) ON preverix_demo.presupuesto_ia TO 'preverix_php_demo'@'127.0.0.1';
GRANT UPDATE (estado, resultado_json) ON preverix_demo.operacion_ia TO 'preverix_php_demo'@'127.0.0.1';
GRANT UPDATE (estado, autorizacion_envio, motivo, consumo) ON preverix_demo.intento_ia TO 'preverix_php_demo'@'127.0.0.1';

GRANT INSERT ON preverix_real.fuente TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.unidad_organizativa TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.cargo TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.persona TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.vinculo TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.afirmacion TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.afirmacion_version TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.afirmacion_fuente TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.evaluacion TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.revision TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.afirmacion_celda TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.presupuesto_ia TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.operacion_ia TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.intento_ia TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.ingesta TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.propuesta TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.descarte TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.extraccion_identidad TO 'preverix_php_real'@'127.0.0.1';
GRANT UPDATE (version_activa_id) ON preverix_real.afirmacion TO 'preverix_php_real'@'127.0.0.1';
GRANT UPDATE (afirmacion_version_id) ON preverix_real.propuesta TO 'preverix_php_real'@'127.0.0.1';
GRANT UPDATE (intentos_consumidos, intentos_reservados) ON preverix_real.presupuesto_ia TO 'preverix_php_real'@'127.0.0.1';
GRANT UPDATE (estado, resultado_json) ON preverix_real.operacion_ia TO 'preverix_php_real'@'127.0.0.1';
GRANT UPDATE (estado, autorizacion_envio, motivo, consumo) ON preverix_real.intento_ia TO 'preverix_php_real'@'127.0.0.1';

-- La contraseña aleatoria se muestra una sola vez por MySQL al ejecutar CREATE USER.
-- Guárdela solo en el almacén local de secretos; el MCP no accede a preverix_real.
CREATE USER IF NOT EXISTS 'preverix_mcp_demo'@'127.0.0.1' IDENTIFIED BY RANDOM PASSWORD;
GRANT SELECT ON preverix_demo.v_preverix_mcp_cargos TO 'preverix_mcp_demo'@'127.0.0.1';
GRANT SELECT ON preverix_demo.v_preverix_mcp_unidades TO 'preverix_mcp_demo'@'127.0.0.1';
GRANT SELECT ON preverix_demo.v_preverix_mcp_afirmaciones TO 'preverix_mcp_demo'@'127.0.0.1';
