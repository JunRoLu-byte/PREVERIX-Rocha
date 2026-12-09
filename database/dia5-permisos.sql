-- PREVERIX D5 | Permisos mínimos para cuentas PHP (DEMO / REAL) y cuenta MCP de solo lectura.
-- Ejecutar como administrador después de aplicar database/migrations/dia5_001.sql
-- en preverix_demo y preverix_real.
-- No concede DDL, DELETE ni escrituras desde el servidor MCP; preverix_mcp_demo
-- mantiene acceso SELECT exclusivo sobre vistas de preverix_demo y sin acceso a preverix_real.

-- Cuenta PHP de entorno DEMO: SELECT e INSERT sobre tablas operativas D5 y lectura de vistas.
GRANT SELECT, INSERT ON preverix_demo.plan_sugerido TO 'preverix_php_demo'@'127.0.0.1';
GRANT SELECT, INSERT ON preverix_demo.informe TO 'preverix_php_demo'@'127.0.0.1';
GRANT SELECT, INSERT ON preverix_demo.accion TO 'preverix_php_demo'@'127.0.0.1';
GRANT SELECT, INSERT ON preverix_demo.accion_respaldo TO 'preverix_php_demo'@'127.0.0.1';
GRANT SELECT, INSERT ON preverix_demo.accion_historial TO 'preverix_php_demo'@'127.0.0.1';
GRANT SELECT ON preverix_demo.v_preverix_mcp_expediente TO 'preverix_php_demo'@'127.0.0.1';
GRANT SELECT ON preverix_demo.v_preverix_mcp_celdas TO 'preverix_php_demo'@'127.0.0.1';

-- Cuenta PHP de entorno REAL: SELECT e INSERT equivalentes aislados en preverix_real.
GRANT SELECT, INSERT ON preverix_real.plan_sugerido TO 'preverix_php_real'@'127.0.0.1';
GRANT SELECT, INSERT ON preverix_real.informe TO 'preverix_php_real'@'127.0.0.1';
GRANT SELECT, INSERT ON preverix_real.accion TO 'preverix_php_real'@'127.0.0.1';
GRANT SELECT, INSERT ON preverix_real.accion_respaldo TO 'preverix_php_real'@'127.0.0.1';
GRANT SELECT, INSERT ON preverix_real.accion_historial TO 'preverix_php_real'@'127.0.0.1';
GRANT SELECT ON preverix_real.v_preverix_mcp_expediente TO 'preverix_php_real'@'127.0.0.1';
GRANT SELECT ON preverix_real.v_preverix_mcp_celdas TO 'preverix_php_real'@'127.0.0.1';

-- Cuenta MCP de solo lectura (solo preverix_demo, nunca INSERT/UPDATE/DELETE ni tablas base).
-- Si el usuario ya existe desde D4, CREATE USER IF NOT EXISTS conserva su contraseña actual.
CREATE USER IF NOT EXISTS 'preverix_mcp_demo'@'127.0.0.1' IDENTIFIED BY RANDOM PASSWORD;
GRANT SELECT ON preverix_demo.v_preverix_mcp_cargos TO 'preverix_mcp_demo'@'127.0.0.1';
GRANT SELECT ON preverix_demo.v_preverix_mcp_unidades TO 'preverix_mcp_demo'@'127.0.0.1';
GRANT SELECT ON preverix_demo.v_preverix_mcp_afirmaciones TO 'preverix_mcp_demo'@'127.0.0.1';
GRANT SELECT ON preverix_demo.v_preverix_mcp_expediente TO 'preverix_mcp_demo'@'127.0.0.1';
GRANT SELECT ON preverix_demo.v_preverix_mcp_celdas TO 'preverix_mcp_demo'@'127.0.0.1';
