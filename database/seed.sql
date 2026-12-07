-- PREVERIX D3. Datos para una instalación limpia de preverix_demo.
-- La ficha, el directorio, la matriz y el plan son un ejercicio simulado.
-- La organización y las tres primeras fuentes conservan su naturaleza real.
-- Las referencias .example y el acta DEMO identifican documentos ficticios.

SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE preverix_demo;

SET @semilla_zona_anterior = @@SESSION.time_zone;
SET SESSION time_zone = '+00:00';
SET @semilla_fecha_corte = '2026-12-06';
SET @semilla_operador = 'Operador de demostración PREVERIX';
SET @semilla_ficha_id = '00000000-0000-4000-8000-000000001001';

START TRANSACTION;

-- Ficha del caso según D0, sección B.
INSERT INTO expediente (id, entorno, cliente, codigo_demo) VALUES
    (1, 'demo', 'Minera Las Bambas', 'DEMO-EXP-001');

INSERT INTO expediente_version
    (id, expediente_id, numero_version, cliente, pais, oferta, ruta, objetivo, idiomas,
     decision_1_profundidad, decision_2_desde_cero, decision_3_reporte_html, autor, motivo, codigo_demo)
VALUES
    (@semilla_ficha_id, 1, 1, 'Minera Las Bambas', 'Perú', 'Rejillas, plataformas y tuberías FRP/PRFV',
     'R00 → R01', 'Identificar cargos y canales pertinentes para R00 y preparar el avance hacia una solicitud de cotización por la vía oficial.',
     'Español e inglés', 'estándar', TRUE, TRUE, @semilla_operador, 'Ficha de demostración según el D0', 'DEMO-EXP-001-V1');

UPDATE expediente
SET version_activa_id = @semilla_ficha_id
WHERE id = 1 AND entorno = 'demo' AND codigo_demo = 'DEMO-EXP-001';

INSERT INTO organizacion
    (id, expediente_id, razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial, codigo_demo)
VALUES
    (1, 1, 'Minera Las Bambas S.A.', 'Las Bambas', 'Minera Las Bambas', 'Las Bambas', 'lasbambas.com', NULL);

-- Fuentes oficiales entregadas por el equipo. Se conserva la fecha que consta en el PDF.
INSERT INTO fuente
    (id, expediente_id, tipo, url_o_documento, autor, seccion, fecha_consulta, fecha_dato, fecha_tipo, es_demo, codigo_demo)
VALUES
    (1, 1, 'oficial_cliente', 'https://www.lasbambas.com/terminos-terminos-y-condiciones', NULL,
     'Política de Privacidad — Las Bambas · II. Otorgamiento del consentimiento',
     @semilla_fecha_corte, NULL, NULL, FALSE, NULL),
    (2, 1, 'oficial_cliente', 'https://www.lasbambas.com/userfiles/cms/pagina/documento/requerimientos-para-la-recepcion-de-facturas.pdf', NULL,
     'Actualización de Requerimientos para la Recepción de Facturas · p. 1 (fecha), p. 2 (numeral 5 y enlace final)',
     @semilla_fecha_corte, '2023-07-24', NULL, FALSE, NULL),
    (3, 1, 'oficial_cliente', 'https://www.mmg.com/operations/las-bambas/', NULL,
     'Las Bambas — MMG · título, Overview y enlace «Las Bambas website»',
     @semilla_fecha_corte, NULL, NULL, FALSE, NULL);

-- Dos orígenes documentales ficticios distintos y un acta testimonial ficticia.
INSERT INTO fuente
    (id, expediente_id, tipo, url_o_documento, autor, seccion, fecha_consulta, fecha_dato, fecha_tipo, es_demo, codigo_demo)
VALUES
    (4, 1, 'prueba_demo', 'https://catalogo-preverix.example/d3/catalogo-y-fichas',
     'Cliente ficticio del ejercicio PREVERIX', 'Catálogo DEMO de cargos y fichas de declaración propia',
     @semilla_fecha_corte, '2026-11-05', 'publicacion', TRUE, 'DEMO-FUE-004'),
    (5, 1, 'externa', 'https://observatorio-preverix.example/d3/informe',
     'Observatorio ficticio de compras y mantenimiento', 'Informe DEMO externo e independiente del catálogo de prueba',
     @semilla_fecha_corte, '2026-11-20', 'publicacion', TRUE, 'DEMO-FUE-005'),
    (6, 1, 'testimonio', 'DEMO · Acta de testimonios ficticios del directorio',
     @semilla_operador, 'Declaraciones para los casos E7', @semilla_fecha_corte, '2026-11-14', NULL, TRUE, 'DEMO-FUE-006');

-- Directorio ficticio. Cargos y personas se relacionan solamente en vinculo.
INSERT INTO cargo
    (id, expediente_id, titulo_original, idioma, traduccion, familia, nivel, es_demo, codigo_demo)
VALUES
    (1, 1, 'Gerente de compras de bienes', 'es', NULL, 'compras_bienes', 'gerencia', TRUE, 'DEMO-CAR-001'),
    (2, 1, 'Jefe de abastecimiento de bienes', 'es', NULL, 'compras_bienes', 'jefatura', TRUE, 'DEMO-CAR-002'),
    (3, 1, 'Procurement Buyer', 'en', 'Comprador de bienes', 'compras_bienes', 'profesional', TRUE, 'DEMO-CAR-003'),
    (4, 1, 'Gerente de materiales y almacenes', 'es', NULL, 'materiales_almacenes', 'gerencia', TRUE, 'DEMO-CAR-004'),
    (5, 1, 'Jefe de catalogación de materiales', 'es', NULL, 'materiales_almacenes', 'jefatura', TRUE, 'DEMO-CAR-005'),
    (6, 1, 'Analista de codificación de materiales', 'es', NULL, 'materiales_almacenes', 'profesional', TRUE, 'DEMO-CAR-006'),
    (7, 1, 'Gerente de mantenimiento', 'es', NULL, 'usuario_tecnico', 'gerencia', TRUE, 'DEMO-CAR-007'),
    (8, 1, 'Maintenance Supervisor', 'en', 'Supervisor de mantenimiento', 'usuario_tecnico', 'jefatura', TRUE, 'DEMO-CAR-008'),
    (9, 1, 'Ingeniero de confiabilidad', 'es', NULL, 'usuario_tecnico', 'profesional', TRUE, 'DEMO-CAR-009'),
    (10, 1, 'Analista de cotizaciones', 'es', NULL, 'compras_bienes', 'profesional', TRUE, 'DEMO-CAR-010');

INSERT INTO persona (id, expediente_id, identificador, nombre, es_demo, tipo_publicacion, codigo_demo) VALUES
    (1, 1, 'FICT-001', 'Persona ficticia Cobalto', TRUE, 'no_publicada_demo', 'DEMO-PER-001'),
    (2, 1, 'FICT-002', 'Persona ficticia Coral', TRUE, 'no_publicada_demo', 'DEMO-PER-002'),
    (3, 1, 'FICT-003', 'Persona ficticia Ámbar', TRUE, 'no_publicada_demo', 'DEMO-PER-003'),
    (4, 1, 'FICT-004', 'Persona ficticia Olivina', TRUE, 'no_publicada_demo', 'DEMO-PER-004'),
    (5, 1, 'FICT-005', 'Persona ficticia Nácar', TRUE, 'no_publicada_demo', 'DEMO-PER-005'),
    (6, 1, 'FICT-006', 'Persona ficticia Granate', TRUE, 'no_publicada_demo', 'DEMO-PER-006'),
    (7, 1, 'FICT-007', 'Persona ficticia Jade', TRUE, 'no_publicada_demo', 'DEMO-PER-007'),
    (8, 1, 'FICT-008', 'Persona ficticia Ópalo', TRUE, 'no_publicada_demo', 'DEMO-PER-008');

INSERT INTO vinculo (id, persona_id, organizacion_id, cargo_id, fecha_inicio, fecha_fin, es_demo, codigo_demo) VALUES
    (1, 1, 1, 1, NULL, NULL, TRUE, 'DEMO-VIN-001'),
    (2, 2, 1, 2, '2026-11-05', NULL, TRUE, 'DEMO-VIN-002'),
    (3, 3, 1, 3, NULL, NULL, TRUE, 'DEMO-VIN-003'),
    (4, 4, 1, 5, '2026-10-20', NULL, TRUE, 'DEMO-VIN-004'),
    (5, 5, 1, 6, NULL, NULL, TRUE, 'DEMO-VIN-005'),
    (6, 6, 1, 8, '2026-10-20', NULL, TRUE, 'DEMO-VIN-006'),
    (7, 7, 1, NULL, NULL, NULL, TRUE, 'DEMO-VIN-007'),
    (8, 8, 1, NULL, NULL, NULL, TRUE, 'DEMO-VIN-008');

-- D0, sección F. M7 aplica con prioridad baja según P-01.
INSERT INTO celda_matriz (id, expediente_id, familia, nivel, aplica, prioridad, codigo_demo) VALUES
    (1, 1, 'compras_bienes', 'gerencia', TRUE, 'media', 'DEMO-M1'),
    (2, 1, 'compras_bienes', 'jefatura', TRUE, 'alta_critica', 'DEMO-M2'),
    (3, 1, 'compras_bienes', 'profesional', TRUE, 'alta_critica', 'DEMO-M3'),
    (4, 1, 'materiales_almacenes', 'gerencia', TRUE, 'baja', 'DEMO-M4'),
    (5, 1, 'materiales_almacenes', 'jefatura', TRUE, 'media', 'DEMO-M5'),
    (6, 1, 'materiales_almacenes', 'profesional', TRUE, 'alta', 'DEMO-M6'),
    (7, 1, 'usuario_tecnico', 'gerencia', TRUE, 'baja', 'DEMO-M7'),
    (8, 1, 'usuario_tecnico', 'jefatura', TRUE, 'alta_critica', 'DEMO-M8'),
    (9, 1, 'usuario_tecnico', 'profesional', TRUE, 'media', 'DEMO-M9');

-- 25 identidades lógicas. 1–3 son hechos sobre la organización real.
INSERT INTO afirmacion
    (id, expediente_id, organizacion_id, cargo_id, persona_id, atributo, naturaleza, codigo_demo)
VALUES
    (1, 1, 1, NULL, NULL, 'razon_social', 'afirmacion', NULL),
    (2, 1, 1, NULL, NULL, 'denominacion_publica', 'afirmacion', NULL),
    (3, 1, 1, NULL, NULL, 'dominio_oficial', 'afirmacion', NULL),
    (4, 1, NULL, 1, NULL, 'titulo_original', 'afirmacion', 'DEMO-AFI-004'),
    (5, 1, NULL, 2, NULL, 'titulo_original', 'afirmacion', 'DEMO-AFI-005'),
    (6, 1, NULL, 3, NULL, 'titulo_original', 'afirmacion', 'DEMO-AFI-006'),
    (7, 1, NULL, 4, NULL, 'titulo_original', 'afirmacion', 'DEMO-AFI-007'),
    (8, 1, NULL, 5, NULL, 'titulo_original', 'afirmacion', 'DEMO-AFI-008'),
    (9, 1, NULL, 6, NULL, 'titulo_original', 'afirmacion', 'DEMO-AFI-009'),
    (10, 1, NULL, 7, NULL, 'titulo_original', 'afirmacion', 'DEMO-AFI-010'),
    (11, 1, NULL, 8, NULL, 'titulo_original', 'afirmacion', 'DEMO-AFI-011'),
    (12, 1, NULL, 9, NULL, 'titulo_original', 'afirmacion', 'DEMO-AFI-012'),
    (13, 1, NULL, 10, NULL, 'titulo_original', 'afirmacion', 'DEMO-AFI-013'),
    (14, 1, NULL, 3, NULL, 'paso_sugerido', 'recomendacion', 'DEMO-AFI-014'),
    (15, 1, NULL, 9, NULL, 'encargo_anterior', 'afirmacion', 'DEMO-AFI-015'),
    (16, 1, NULL, 8, NULL, 'funcion_observada', 'afirmacion', 'DEMO-AFI-016'),
    (17, 1, NULL, 10, NULL, 'interlocucion_propuesta', 'hipotesis', 'DEMO-AFI-017'),
    (18, 1, NULL, NULL, 1, 'cargo_declarado', 'afirmacion', 'DEMO-AFI-018'),
    (19, 1, NULL, NULL, 2, 'cargo_declarado', 'afirmacion', 'DEMO-AFI-019'),
    (20, 1, NULL, NULL, 3, 'cargo_reportado', 'afirmacion', 'DEMO-AFI-020'),
    (21, 1, NULL, NULL, 4, 'cargo_reportado', 'afirmacion', 'DEMO-AFI-021'),
    (22, 1, NULL, NULL, 5, 'cargo_testimoniado', 'afirmacion', 'DEMO-AFI-022'),
    (23, 1, NULL, NULL, 6, 'cargo_reportado', 'afirmacion', 'DEMO-AFI-023'),
    (24, 1, NULL, NULL, 7, 'cargo_desconocido', 'afirmacion', 'DEMO-AFI-024'),
    (25, 1, NULL, NULL, 8, 'cargo_desconocido', 'afirmacion', 'DEMO-AFI-025');

INSERT INTO afirmacion_version
    (id, afirmacion_id, numero_version, valor, fuente_principal_id, fragmento, fecha_efectiva_atributo,
     fecha_fin_atributo, autor, motivo, version_anterior_id, codigo_demo)
VALUES
    ('00000000-0000-4000-8000-000000000001', 1, 1, 'Minera Las Bambas S.A.', 1,
     'Minera Las Bambas S.A. (en adelante, Minera Las Bambas)', NULL, NULL, @semilla_operador, 'Afirmación inicial con fuente oficial proporcionada', NULL, NULL),
    ('00000000-0000-4000-8000-000000000002', 2, 1, 'Las Bambas', 3,
     'Las Bambas', NULL, NULL, @semilla_operador, 'Afirmación inicial con fuente oficial proporcionada', NULL, NULL),
    ('00000000-0000-4000-8000-000000000003', 3, 1, 'lasbambas.com', 2,
     'Visita: LasBambas.com', NULL, NULL, @semilla_operador, 'Afirmación inicial con fuente oficial proporcionada', NULL, NULL),
    ('00000000-0000-4000-8000-000000000004', 4, 1, 'Gerente de compras de bienes', 5,
     'El directorio de prueba menciona el cargo Gerente de compras de bienes.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-004-1'),
    ('00000000-0000-4000-8000-000000000005', 5, 1, 'Jefe de abastecimiento de bienes', 4,
     'Desde el 05/11/2026 está vigente en el ejercicio el título Jefe de abastecimiento de bienes.', '2026-11-05', NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-005-1'),
    ('00000000-0000-4000-8000-000000000006', 6, 1, 'Buyer', 5,
     'El listado preliminar del ejercicio menciona el título Buyer.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-006-1'),
    ('00000000-0000-4000-8000-000000000007', 7, 1, 'Gerente de materiales y almacenes', 5,
     'El directorio de prueba menciona el cargo Gerente de materiales y almacenes.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-007-1'),
    ('00000000-0000-4000-8000-000000000008', 8, 1, 'Jefe de catalogación de materiales', 5,
     'El cargo de prueba Jefe de catalogación de materiales está vigente desde el 20/10/2026.', '2026-10-20', NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-008-1'),
    ('00000000-0000-4000-8000-000000000009', 9, 1, 'Analista de codificación de materiales', 5,
     'El inventario de prueba menciona el cargo Analista de codificación de materiales.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-009-1'),
    ('00000000-0000-4000-8000-000000000010', 10, 1, 'Gerente de mantenimiento', 5,
     'Se menciona el cargo de prueba Gerente de mantenimiento.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-010-1'),
    ('00000000-0000-4000-8000-000000000011', 11, 1, 'Maintenance Supervisor', 5,
     'El título de prueba Maintenance Supervisor está vigente desde el 20/10/2026.', '2026-10-20', NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-011-1'),
    ('00000000-0000-4000-8000-000000000012', 12, 1, 'Ingeniero de confiabilidad', 4,
     'El catálogo de prueba indica Ingeniero de confiabilidad.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-012-1'),
    ('00000000-0000-4000-8000-000000000013', 13, 1, 'Analista de cotizaciones', 5,
     'El listado de prueba incluye Analista de cotizaciones.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-013-1'),
    ('00000000-0000-4000-8000-000000000014', 14, 1, 'Validar en el ejercicio si el cargo puede orientar la consulta de categoría FRP/PRFV.', 4,
     'En la operación ficticia de prueba está vigente desde el 05/11/2026 el título Procurement Buyer.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-014-1'),
    ('00000000-0000-4000-8000-000000000015', 15, 1, 'Encargo temporal simulado de revisión de confiabilidad.', 5,
     'El encargo de prueba de revisión de confiabilidad terminó el 30/06/2024.', NULL, '2024-06-30', @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-015-1'),
    ('00000000-0000-4000-8000-000000000016', 16, 1, 'Coordinar el mantenimiento simulado de planta.', 4,
     'Desde el 20/10/2026 está vigente en el ejercicio la función de coordinar el mantenimiento simulado de planta.', '2026-10-20', NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-016-1'),
    ('00000000-0000-4000-8000-000000000017', 17, 1, 'Investigar si el cargo de prueba puede orientar una consulta sobre cotizaciones.', 5,
     'El listado de prueba incluye Analista de cotizaciones.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-017-1'),
    ('00000000-0000-4000-8000-000000000018', 18, 1, 'Gerente de compras de bienes', 4,
     'Persona ficticia Cobalto anota en su ficha propia: mi cargo de prueba es Gerente de compras de bienes.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-018-1'),
    ('00000000-0000-4000-8000-000000000019', 19, 1, 'Jefe de abastecimiento de bienes', 4,
     'Persona ficticia Coral anota en su ficha propia: ejerzo actualmente el cargo de prueba Jefe de abastecimiento de bienes desde el 05/11/2026.', '2026-11-05', NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-019-1'),
    ('00000000-0000-4000-8000-000000000020', 20, 1, 'Procurement Buyer', 5,
     'El informe de prueba lista a Persona ficticia Ámbar con el título Procurement Buyer.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-020-1'),
    ('00000000-0000-4000-8000-000000000021', 21, 1, 'Jefe de catalogación de materiales', 5,
     'Persona ficticia Olivina ejerce en el ejercicio el cargo Jefe de catalogación de materiales desde el 20/10/2026 y sigue en ese cargo.', '2026-10-20', NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-021-1'),
    ('00000000-0000-4000-8000-000000000022', 22, 1, 'Analista de codificación de materiales', 6,
     'El operador de prueba testimonia el 14/11/2026 que Persona ficticia Nácar fue presentada como Analista de codificación de materiales.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-022-1'),
    ('00000000-0000-4000-8000-000000000023', 23, 1, 'Maintenance Supervisor', 5,
     'Persona ficticia Granate ejerce en el ejercicio el cargo Maintenance Supervisor desde el 20/10/2026 y sigue en ese cargo.', '2026-10-20', NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-023-1'),
    ('00000000-0000-4000-8000-000000000024', 24, 1, 'Cargo de prueba sin determinar.', 4,
     'La ficha de Persona ficticia Jade deja el cargo sin registrar.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-024-1'),
    ('00000000-0000-4000-8000-000000000025', 25, 1, 'Cargo de prueba desconocido según testimonio.', 6,
     'El operador de prueba declara el 14/11/2026 que desconoce el cargo de Persona ficticia Ópalo.', NULL, NULL, @semilla_operador, 'Afirmación inicial del ejercicio', NULL, 'DEMO-AFV-025-1');

-- El respaldo principal y el adicional de E3 conservan la revisión de independencia.
INSERT INTO afirmacion_fuente
    (afirmacion_version_id, fuente_id, rol, revisada_independencia, autor_revision, fecha_revision, codigo_demo)
SELECT v.id, v.fuente_principal_id, 'principal', a.id IN (5, 16),
       CASE WHEN a.id IN (5, 16) THEN @semilla_operador END,
       CASE WHEN a.id IN (5, 16) THEN @semilla_fecha_corte END,
       CONCAT(v.codigo_demo, '-P')
FROM afirmacion_version AS v
JOIN afirmacion AS a ON a.id = v.afirmacion_id
WHERE a.expediente_id = 1 AND v.numero_version = 1;

INSERT INTO afirmacion_fuente
    (afirmacion_version_id, fuente_id, rol, revisada_independencia, autor_revision, fecha_revision, codigo_demo)
VALUES
    ('00000000-0000-4000-8000-000000000001', 2, 'adicional', FALSE, NULL, NULL, NULL),
    ('00000000-0000-4000-8000-000000000003', 3, 'adicional', FALSE, NULL, NULL, NULL),
    ('00000000-0000-4000-8000-000000000005', 5, 'adicional', TRUE, @semilla_operador, @semilla_fecha_corte, 'DEMO-RES-005-1-A'),
    ('00000000-0000-4000-8000-000000000012', 5, 'adicional', FALSE, NULL, NULL, 'DEMO-RES-012-1-A'),
    ('00000000-0000-4000-8000-000000000016', 5, 'adicional', TRUE, @semilla_operador, @semilla_fecha_corte, 'DEMO-RES-016-1-A');

-- La vigencia se apoya en un hecho fechado o en el cese documentado del ejercicio.
INSERT INTO evaluacion
    (afirmacion_version_id, fecha_evaluacion, estado_e, vigencia_v, causa, conflictos, evaluacion_tipo, codigo_demo)
VALUES
    ('00000000-0000-4000-8000-000000000001', @semilla_fecha_corte, 'E1', 'V2', 'Fuente oficial. Fecha efectiva del dato no disponible.',
     NULL, 'inicial', NULL),
    ('00000000-0000-4000-8000-000000000002', @semilla_fecha_corte, 'E1', 'V2', 'Título de la página oficial de la operación en inglés. Fecha del dato no disponible.',
     NULL, 'inicial', NULL),
    ('00000000-0000-4000-8000-000000000003', @semilla_fecha_corte, 'E1', 'V2', 'Dominio documentado y corroborado por el enlace de MMG. Fecha efectiva del atributo no disponible.',
     NULL, 'inicial', NULL),
    ('00000000-0000-4000-8000-000000000004', @semilla_fecha_corte, 'E4', 'V2', 'Informe ficticio externo. Fecha efectiva y actualidad sin respaldo.',
     NULL, 'inicial', 'DEMO-EVA-004-1'),
    ('00000000-0000-4000-8000-000000000005', @semilla_fecha_corte, 'E3', 'V1', 'El catálogo y el informe DEMO corroboran el título vigente con fecha efectiva. Orígenes ficticios independientes.',
     NULL, 'inicial', 'DEMO-EVA-005-1'),
    ('00000000-0000-4000-8000-000000000006', @semilla_fecha_corte, 'E4', 'V2', 'Listar un título preliminar no aporta fecha efectiva ni respaldo de actualidad.',
     NULL, 'inicial', 'DEMO-EVA-006-1'),
    ('00000000-0000-4000-8000-000000000007', @semilla_fecha_corte, 'E4', 'V2', 'Informe ficticio. Actualidad no respaldada.',
     NULL, 'inicial', 'DEMO-EVA-007-1'),
    ('00000000-0000-4000-8000-000000000008', @semilla_fecha_corte, 'E4', 'V1', 'El informe ficticio externo documenta actualidad y fecha efectiva.',
     NULL, 'inicial', 'DEMO-EVA-008-1'),
    ('00000000-0000-4000-8000-000000000009', @semilla_fecha_corte, 'E4', 'V2', 'Informe ficticio externo. Actualidad no respaldada.',
     NULL, 'inicial', 'DEMO-EVA-009-1'),
    ('00000000-0000-4000-8000-000000000010', @semilla_fecha_corte, 'E4', 'V2', 'Mención externa ficticia sin respaldo temporal.',
     NULL, 'inicial', 'DEMO-EVA-010-1'),
    ('00000000-0000-4000-8000-000000000011', @semilla_fecha_corte, 'E4', 'V1', 'El informe ficticio documenta el título, su actualidad y la fecha efectiva.',
     NULL, 'inicial', 'DEMO-EVA-011-1'),
    ('00000000-0000-4000-8000-000000000012', @semilla_fecha_corte, 'E6', 'V2', 'Conflicto abierto sobre el título del cargo ficticio.',
     'El informe ficticio externo denomina al mismo cargo Inspector de confiabilidad.', 'inicial', 'DEMO-EVA-012-1'),
    ('00000000-0000-4000-8000-000000000013', @semilla_fecha_corte, 'E4', 'V2', 'Informe ficticio externo. Sin respaldo de actualidad.',
     NULL, 'inicial', 'DEMO-EVA-013-1'),
    ('00000000-0000-4000-8000-000000000014', @semilla_fecha_corte, 'E5', 'V2', 'Inferencia a partir del título DEMO-AFI-006. El título justifica investigar la pertinencia, con alcance y fecha efectiva sin confirmar.',
     NULL, 'inicial', 'DEMO-EVA-014-1'),
    ('00000000-0000-4000-8000-000000000015', @semilla_fecha_corte, 'E4', 'V3', 'Cese documentado en el informe ficticio. Se evalúa el encargo temporal.',
     NULL, 'inicial', 'DEMO-EVA-015-1'),
    ('00000000-0000-4000-8000-000000000016', @semilla_fecha_corte, 'E3', 'V1', 'Función vigente con fecha efectiva en dos orígenes de prueba independientes.',
     NULL, 'inicial', 'DEMO-EVA-016-1'),
    ('00000000-0000-4000-8000-000000000017', @semilla_fecha_corte, 'E5', 'V2', 'Inferencia de pertinencia a partir de DEMO-AFI-013. La fuente no documenta autoridad ni fecha efectiva.',
     NULL, 'inicial', 'DEMO-EVA-017-1'),
    ('00000000-0000-4000-8000-000000000018', @semilla_fecha_corte, 'E2', 'V2', 'Declaración propia identificada en el ejercicio. Fecha efectiva sin registrar.',
     NULL, 'inicial', 'DEMO-EVA-018-1'),
    ('00000000-0000-4000-8000-000000000019', @semilla_fecha_corte, 'E2', 'V1', 'Declaración propia ficticia con fecha efectiva y afirmación expresa de actualidad.',
     NULL, 'inicial', 'DEMO-EVA-019-1'),
    ('00000000-0000-4000-8000-000000000020', @semilla_fecha_corte, 'E4', 'V2', 'Reporte ficticio de un tercero. Actualidad no respaldada.',
     NULL, 'inicial', 'DEMO-EVA-020-1'),
    ('00000000-0000-4000-8000-000000000021', @semilla_fecha_corte, 'E4', 'V1', 'El informe ficticio de un tercero documenta la vigencia y la fecha de inicio.',
     NULL, 'inicial', 'DEMO-EVA-021-1'),
    ('00000000-0000-4000-8000-000000000022', @semilla_fecha_corte, 'E7', 'V2', 'Testimonio con autor y fecha en el acta ficticia. Fecha efectiva del cargo sin registrar.',
     NULL, 'inicial', 'DEMO-EVA-022-1'),
    ('00000000-0000-4000-8000-000000000023', @semilla_fecha_corte, 'E4', 'V1', 'Informe externo ficticio con fecha efectiva y respaldo de actualidad.',
     NULL, 'inicial', 'DEMO-EVA-023-1'),
    ('00000000-0000-4000-8000-000000000024', @semilla_fecha_corte, 'E6', 'V2', 'Evidencia insuficiente en el ejercicio. Cargo y fecha efectiva sin registrar.',
     NULL, 'inicial', 'DEMO-EVA-024-1'),
    ('00000000-0000-4000-8000-000000000025', @semilla_fecha_corte, 'E7', 'V2', 'Testimonio ficticio fechado sobre el conocimiento del operador. Fecha efectiva del cargo sin registrar.',
     NULL, 'inicial', 'DEMO-EVA-025-1');

INSERT INTO revision (afirmacion_version_id, decision, operador, motivo, codigo_demo)
SELECT v.id, 'aprobado', @semilla_operador,
       CASE WHEN a.codigo_demo IS NULL THEN 'Ingreso manual con fuente oficial entregada por el equipo'
            ELSE 'Ingreso manual del respaldo de prueba' END,
       CONCAT(v.codigo_demo, '-REV')
FROM afirmacion_version AS v
JOIN afirmacion AS a ON a.id = v.afirmacion_id
WHERE a.expediente_id = 1 AND v.numero_version = 1;

UPDATE afirmacion AS a
SET version_activa_id = (
    SELECT v.id FROM afirmacion_version AS v
    WHERE v.afirmacion_id = a.id AND v.numero_version = 1
)
WHERE a.expediente_id = 1 AND a.version_activa_id IS NULL;

-- V4: el listado externo decía Buyer. Se incorpora el título original completo.
-- Se conserva la evaluación E4/V2 de la v1 y se activa la v2 con E1/V1 de prueba.
SET @semilla_correccion_id = '00000000-0000-4000-8000-000000000026';

INSERT INTO afirmacion_version
    (id, afirmacion_id, numero_version, valor, fuente_principal_id, fragmento, fecha_efectiva_atributo,
     fecha_fin_atributo, autor, motivo, version_anterior_id, codigo_demo)
VALUES
    ('00000000-0000-4000-8000-000000000026', 6, 2, 'Procurement Buyer', 4,
     'En la operación ficticia de prueba está vigente desde el 05/11/2026 el título Procurement Buyer.', '2026-11-05', NULL, @semilla_operador, 'El catálogo de prueba documenta el título original completo', '00000000-0000-4000-8000-000000000006', 'DEMO-AFV-006-2');

INSERT INTO afirmacion_fuente (afirmacion_version_id, fuente_id, rol, codigo_demo) VALUES
    (@semilla_correccion_id, 4, 'principal', 'DEMO-AFV-006-2-P');

INSERT INTO evaluacion
    (afirmacion_version_id, fecha_evaluacion, estado_e, vigencia_v, causa, conflictos, evaluacion_tipo, codigo_demo)
VALUES
    ('00000000-0000-4000-8000-000000000026', @semilla_fecha_corte, 'E1', 'V1', 'E1 de demostración con catálogo del cliente ficticio. El fragmento documenta un título de prueba vigente con fecha efectiva.',
     NULL, 'inicial', 'DEMO-EVA-006-2');

SET @semilla_revision_correccion = CURRENT_TIMESTAMP;
INSERT INTO revision (afirmacion_version_id, decision, operador, fecha, motivo, codigo_demo) VALUES
    (@semilla_correccion_id, 'propuesto', @semilla_operador, @semilla_revision_correccion,
     'Corrección simulada del título a partir del catálogo de prueba', 'DEMO-AFV-006-2-REV-PROP'),
    (@semilla_correccion_id, 'aprobado', @semilla_operador, TIMESTAMPADD(SECOND, 1, @semilla_revision_correccion),
     'El título completo coincide con el fragmento del catálogo de prueba', 'DEMO-AFV-006-2-REV');

UPDATE afirmacion
SET version_activa_id = @semilla_correccion_id
WHERE expediente_id = 1 AND codigo_demo = 'DEMO-AFI-006';

INSERT INTO afirmacion_celda (celda_id, afirmacion_id, motivo, registrada_por, fecha, codigo_demo)
SELECT m.id, a.id, 'Familia y nivel del cargo de prueba', 'operador', @semilla_fecha_corte,
       CONCAT(a.codigo_demo, '-CELDA')
FROM afirmacion AS a
JOIN cargo AS c ON c.id = a.cargo_id AND c.expediente_id = a.expediente_id
JOIN celda_matriz AS m ON m.expediente_id = a.expediente_id AND m.familia = c.familia AND m.nivel = c.nivel
WHERE a.expediente_id = 1;

-- Seis hitos de trabajo manual simulados para R01. Los datos operativos sin acreditar quedan nulos.
INSERT INTO accion
    (id, expediente_id, origen, paso, responsable_causa, pertinencia_nivel, pertinencia_justificacion, estado, limitacion, codigo_demo)
VALUES
    (1, 1, 'manual', 'Registro · Verificar los requisitos de incorporación como proveedor.',
     'Responsable y fecha por definir en el ejercicio.', 'alta', 'El registro orienta la preparación del proveedor FRP/PRFV.',
     'pendiente', 'Canal y requisitos de registro pendientes de evidencia oficial.', 'DEMO-ACC-001'),
    (2, 1, 'manual', 'Categoría · Investigar en qué categoría encaja la oferta FRP/PRFV.',
     'Responsable y fecha por definir en el ejercicio.', 'alta', 'La categoría permite describir rejillas, plataformas y tuberías en términos pertinentes.',
     'pendiente', 'Categoría y canal sin respaldo suficiente.', 'DEMO-ACC-002'),
    (3, 1, 'manual', 'Interlocutor · Identificar un cargo pertinente por una vía oficial.',
     'Responsable y fecha por definir en el ejercicio.', 'alta', 'Un cargo pertinente permite plantear una consulta inicial sobre la oferta.',
     'pendiente', 'Cargo y canal oficiales pendientes de confirmar.', 'DEMO-ACC-003'),
    (4, 1, 'manual', 'Presentación · Preparar una ficha técnica de la oferta FRP/PRFV.',
     'Responsable y fecha por definir en el ejercicio.', 'alta', 'La ficha resume el alcance técnico de los productos ofrecidos.',
     'pendiente', 'Canal y condiciones de presentación pendientes de confirmar.', 'DEMO-ACC-004'),
    (5, 1, 'manual', 'Evaluación · Investigar criterios y condiciones de evaluación del proveedor.',
     'Responsable y fecha por definir en el ejercicio.', 'alta', 'Los criterios orientan la preparación de la evidencia técnica.',
     'pendiente', 'Criterios y canal de evaluación sin respaldo suficiente.', 'DEMO-ACC-005'),
    (6, 1, 'manual', 'Solicitud de cotización · Verificar si se recibe por una vía oficial.',
     'Responsable y fecha por definir en el ejercicio.', 'alta', 'La recepción oficial de una solicitud es el resultado externo R01.',
     'pendiente', 'Sin solicitud recibida ni canal de cotización confirmado en el ejercicio.', 'DEMO-ACC-006');

INSERT INTO accion_historial
    (accion_id, campo_modificado, valor_anterior, valor_nuevo, autor, motivo, codigo_demo)
SELECT id, 'estado', 'sin registro previo', 'pendiente', @semilla_operador,
       'Alta manual del hito de demostración', CONCAT(codigo_demo, '-ALTA')
FROM accion
WHERE expediente_id = 1 AND codigo_demo IN (
    'DEMO-ACC-001', 'DEMO-ACC-002', 'DEMO-ACC-003', 'DEMO-ACC-004', 'DEMO-ACC-005', 'DEMO-ACC-006'
);

COMMIT;

SET SESSION time_zone = @semilla_zona_anterior;
