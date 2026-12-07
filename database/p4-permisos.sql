-- Ejecutar con la cuenta de administración en la instalación existente.
-- Cambie únicamente usuario/host si su .env usa otros nombres.
-- P1 ya concede SELECT, INSERT de ficha/matriz y UPDATE de su puntero.
-- No se permite UPDATE/DELETE del contenido ni de sus respaldos históricos.
GRANT INSERT ON preverix_demo.afirmacion TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.afirmacion_version TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.afirmacion_fuente TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.evaluacion TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.revision TO 'preverix_php_demo'@'127.0.0.1';
GRANT INSERT ON preverix_demo.afirmacion_celda TO 'preverix_php_demo'@'127.0.0.1';
GRANT UPDATE (version_activa_id) ON preverix_demo.afirmacion TO 'preverix_php_demo'@'127.0.0.1';

GRANT INSERT ON preverix_real.afirmacion TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.afirmacion_version TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.afirmacion_fuente TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.evaluacion TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.revision TO 'preverix_php_real'@'127.0.0.1';
GRANT INSERT ON preverix_real.afirmacion_celda TO 'preverix_php_real'@'127.0.0.1';
GRANT UPDATE (version_activa_id) ON preverix_real.afirmacion TO 'preverix_php_real'@'127.0.0.1';
