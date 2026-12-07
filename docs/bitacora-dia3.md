# Bitácora Día 3 · PREVERIX

## C. Trabajo realizado

### C.1 Semilla y comprobación en MySQL

El 06/12/2026 se importaron directamente `database/schema.sql` y después `database/seed.sql` en una instancia temporal de MySQL Community Server 8.4.13 en `127.0.0.1:60267`. Ambas bases estaban ausentes antes de la carga. Las dos importaciones terminaron con código 0 y las claves foráneas, restricciones CHECK y disparadores siguieron activos. La semilla se grabó en `preverix_demo`. Las 20 tablas de `preverix_real` quedaron vacías. La comprobación registró el SHA-256 `6f15f8005d31b0cc3ce75db120661ca573de71cbc7928bd4ba9dd0b800c5ff78` para la semilla importada.

- **Conteos.** Una organización real, seis fuentes (tres oficiales y tres simuladas), diez cargos, ocho personas ficticias, ocho vínculos, 25 identidades de afirmación, 26 versiones, nueve celdas, un expediente con país Perú y seis hitos pendientes. Se contaron también 26 evaluaciones, 31 respaldos y 27 registros de revisión.
- **Naturaleza y cobertura.** Tres afirmaciones sobre la organización tienen fuente principal oficial y clasificación E1/V2. Los respaldos de las afirmaciones simuladas son simulados. En las 25 versiones activas se obtuvieron E1=4, E2=2, E3=2, E4=11, E5=2, E6=2 y E7=2. La vigencia fue V1=8, V2=16 y V3=1. Las ocho V1 tienen fecha efectiva documentada en el ejercicio y la V3 corresponde al cese de un encargo ficticio.
- **Directorio.** Se verificaron las tres familias y los tres niveles. `DEMO-CAR-003` conserva `Procurement Buyer` y su traducción «Comprador de bienes». `DEMO-CAR-008` conserva `Maintenance Supervisor` y su traducción «Supervisor de mantenimiento». Seis vínculos tienen cargo y otros dos tienen `cargo_id` nulo (`DEMO-PER-007` y `DEMO-PER-008`). Al asignar seis cargos distintos de los diez, quedan cuatro sin titular.
- **Historial y caso E1/E5.** La vista devolvió `DEMO-AFI-006` v1 con «Buyer», histórica sustituida y E4/V2, y v2 con «Procurement Buyer», activa y E1/V1 de demostración. El mismo cargo tiene una recomendación E5 (`DEMO-AFI-014`). Ambas afirmaciones usan el catálogo ficticio y mantienen su código de simulación.
- **Matriz y acciones.** Se verificaron M1–M9 aplicables con las prioridades del D0. M4 y M7 quedaron en baja y M6 en alta. Los hitos de registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización quedaron pendientes.
- **Pendiente.** Las consultas comprobaron los datos que requieren V2–V5. Las cuatro pantallas y las pruebas en vivo siguen pendientes.

### C.2 Conexión PDO y diagnóstico CLI

El 06/12/2026 se ejecutaron `php app/check-db.php demo` y `php app/check-db.php real` con PHP CLI 8.2.12 (`PDO` y `pdo_mysql`) contra una instancia temporal aislada de MySQL Community Server 8.4.13. El esquema y la semilla se instalaron con una cuenta de migración; se retiró la instancia y su configuración al terminar.

- **DEMO:** conexión correcta a `preverix_demo`, distribución MySQL, `foreign_key_checks=1`, sesión UTC `+00:00` y preparaciones nativas. La consulta preparada devolvió el expediente activo «Minera Las Bambas», Perú. El acceso a `preverix_real` fue denegado.
- **Real:** conexión correcta a `preverix_real` con los mismos controles; 20 tablas y cero filas. El acceso a `preverix_demo` fue denegado.
- **Privilegios:** las dos cuentas PHP eran distintas y tenían solo `SELECT` sobre su propia base. Se rechazó DDL con ambas; la cuenta de migración se usó únicamente para instalar esquema y semilla.
- **Errores y secretos:** entorno inválido, contraseña incorrecta y servidor inaccesible devolvieron error sin imprimir contraseña, DSN, host o detalle del driver, y sin intentar el otro entorno. La configuración temporal `.env` se retiró; `.gitignore` la excluye y no está en el índice.
- **Pendiente:** repetir el diagnóstico con el `.env` del entorno local persistente. Los permisos de escritura e invariantes de T-019, la selección por expediente y minimización completa de T-035, P1–P4 y V1–V5 no se dan por terminados.

### C.3 P1 · Ficha del expediente (T-020)

El 06/12/2026 se probó P1 con PHP 8.2.12, MySQL Community Server 8.4.13 y Chrome 158 en modo headless. Se importaron el esquema y la semilla del repositorio en una instancia temporal. Las cuentas PHP tenían lectura en su base, inserción en las tres tablas de P1 y actualización por columna del puntero activo. `php app/check-db.php demo` y `php app/check-db.php real` confirmaron el aislamiento antes de las escrituras.

**Ruta y preparación.** Arrancar `php -S 127.0.0.1:8000 -t app` y abrir [P1 DEMO](http://127.0.0.1:8000/index.php?entorno=demo) o [P1 real](http://127.0.0.1:8000/index.php?entorno=real). Para reproducir el alta y los cambios, usar la [configuración de arranque](../README.md#p1--ficha-del-expediente) sobre una instancia de prueba con semilla DEMO y base real vacía.

#### Pruebas en el navegador

- **Pasó · Carga inicial.** Iniciar sesión y abrir DEMO. Se vio «Minera Las Bambas», Perú, oferta, ruta R00 → R01, objetivo, idiomas, las tres decisiones, v1 activa, las etiquetas «Simulado» y el historial vacío. A 390 px se verificó que la página no necesita desplazamiento horizontal. `?entorno=otro` devolvió HTTP 400.
- **Pasó · Validación y conservación.** Abrir real y enviar el formulario con país en blanco. Para comprobar PHP, omitir la validación HTML en una pestaña de prueba y repetir con cliente, oferta u objetivo vacíos. Se obtuvo HTTP 422 con los nombres de los campos. Los demás valores permanecieron en el formulario.
- **Pasó · Alta y unicidad.** Abrir la ficha real vacía en dos pestañas. Completar la primera ficha y dejar idiomas vacío. Se creó la v1 activa, con «Español». Desde la segunda pestaña, enviar un cliente distinto. Se obtuvo HTTP 409 y se mantuvo el primer cliente.
- **Pasó · Corrección e historial.** Abrir la ficha DEMO v1 en dos pestañas. En la primera, escribir un motivo y cambiar el objetivo. Guardar y desplegar el histórico. La v2 quedó activa y la v1 siguió visible con sus datos, autor, fecha y motivo. El texto `<b>FRP</b>` escrito en el objetivo se mostró literalmente. Enviar desde la segunda pestaña el formulario de v1 con otro motivo. Se obtuvo HTTP 409, siguió activa la v2 y se conservó lo escrito. Se obtuvo el mismo rechazo al usar el UUID de una versión DEMO como versión esperada en real.
- **Pasó · Autor y motivo, CSRF y sesión.** En las herramientas del navegador, quitar temporalmente la validación HTML y enviar una corrección con autor y motivo vacíos. Se obtuvo HTTP 422. Enviar con un token alterado o después de cerrar sesión dio HTTP 403.
- **Pasó · Reintento.** Conservar los campos y valores del POST exitoso de v1 a v2, incluidos `operacion_id`, `version_esperada` y `csrf`. Reenviar el mismo formulario con la sesión abierta. La interfaz mostró «La versión 2 ya estaba registrada».
- **Pasó · Fallo transaccional y caída.** Inducir el fallo de activación descrito en las pruebas SQL y comprobar HTTP 503 con los campos conservados. Al final, detener el MySQL temporal y recargar P1. Se mostró el aviso de indisponibilidad con HTTP 503.

#### Comprobaciones PHP y SQL

- **Pasó · Sintaxis.** Ejecutar `php -l` sobre cada `.php` de `app/`. Los siete archivos del directorio superaron la comprobación.
- **Pasó · Alta atómica.** Consultar `expediente`, `expediente_version` y `celda_matriz` después del alta en real. Hubo una identidad y una versión, con el puntero en v1 y nueve celdas aplicables sin códigos DEMO. M6 quedó alta y M7 baja. Después del rechazo por validación en la base vacía, las tres tablas seguían vacías.
- **Pasó · Retroceso ante fallo.** En la instancia desechable vacía, usar la cuenta de migración para crear el disparador de prueba a continuación. Enviar un alta válida desde P1 y consultar el recuento de las tres tablas. Las tres devolvieron cero. Quitar el disparador y volver a guardar el mismo formulario. Se completó el alta.

  ```sql
  CREATE TRIGGER preverix_real.p1_prueba_fallo
  BEFORE UPDATE ON preverix_real.expediente FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Fallo de prueba al activar';

  -- Tras comprobar los recuentos:
  DROP TRIGGER preverix_real.p1_prueba_fallo;
  ```

- **Pasó · Inmutabilidad.** Tras corregir DEMO y repetir la solicitud, se contaron dos versiones. La v2 apuntaba a v1 como anterior y era la única activa. Ambas conservaron cliente y prefijo `DEMO-`. En la base desechable, los disparadores rechazaron `UPDATE` sobre el objetivo y `DELETE` de la v1 con SQLSTATE `45000`, incluso con la cuenta de migración.
- **Pasó · Detención de PHP en desarrollo.** Tras detener el servidor PHP temporal, la ruta rechazó la conexión. Queda pendiente comprobar una página de error servida por Apache cuando el proceso PHP esté caído.
- **Bloqueado · Instalación persistente.** El `.env` existente se pudo leer. La cuenta DEMO accedió a la otra base y real carecía de `PREVERIX_DB_REAL_USER`. P1 se probó con otro `.env` en una copia local y cuentas separadas. P2–P4, V1–V5 y el cierre integral de T-012, T-019, T-032 y T-035 quedan pendientes.
- **Incidencias resueltas.** La primera vuelta de navegador detectó que PHP truncaba el nombre del campo en el mensaje de validación. Se corrigió la interpolación y se repitió la suite con la base limpia.

#### Invariantes y controles de P1

- **Campos obligatorios y autoría.** Validación de contenido y referencias en [app/expediente.php:44](../app/expediente.php#L44). Preservación del formulario en [app/index.php:88](../app/index.php#L88) y [app/index.php:266](../app/index.php#L266). CHECK de datos y autoría en [schema.sql:59](../database/schema.sql#L59) y [schema.sql:749](../database/schema.sql#L749).
- **Aislamiento y un cliente por entorno.** Selector permitido en [app/web.php:12](../app/web.php#L12), conexión fija en [app/index.php:96](../app/index.php#L96), consultas acotadas en [app/expediente.php:25](../app/expediente.php#L25) y rechazo de segundo cliente y referencias ajenas en [app/expediente.php:141](../app/expediente.php#L141). Unicidad y CHECK por base en [schema.sql:28](../database/schema.sql#L28) y [schema.sql:718](../database/schema.sql#L718).
- **INV-6.** Bloqueo, reintento idempotente y control de versión en [app/expediente.php:119](../app/expediente.php#L119), e inserción, matriz inicial, activación y reversión en [app/expediente.php:176](../app/expediente.php#L176). FK compuesta del puntero en [schema.sql:453](../database/schema.sql#L453) y [schema.sql:1149](../database/schema.sql#L1149), secuencia e inmutabilidad en [schema.sql:613](../database/schema.sql#L613) y [schema.sql:1309](../database/schema.sql#L1309). Historial visible en [app/index.php:215](../app/index.php#L215).
- **INV-8.** Código de identidad y versión en [app/expediente.php:154](../app/expediente.php#L154) y [app/expediente.php:182](../app/expediente.php#L182). Etiqueta basada en prefijo en [app/web.php:127](../app/web.php#L127). Restricciones de naturaleza en [schema.sql:601](../database/schema.sql#L601) y [schema.sql:1297](../database/schema.sql#L1297).
- **Sesión, CSRF y HTML.** Cookie y token en [app/web.php:25](../app/web.php#L25). Control antes del guardado en [app/index.php:46](../app/index.php#L46). Escape en [app/web.php:7](../app/web.php#L7), [app/index.php:145](../app/index.php#L145) y [app/index.php:266](../app/index.php#L266).

### C.4 P2 · Directorio

Implementación y comprobación el 06/12/2026 con PHP 8.2.12, MySQL Community Server 8.4.13 persistente y Microsoft Edge. Se reutilizan `app/web.php`, `app/styles.css`, la sesión de operador de P1 y `preverix_db_connect()`. La ficha DEMO existente estaba en v2; no se alteraron sus datos, el esquema ni la semilla. Las consultas y las pruebas de integración fueron de solo lectura.

**Ruta.** Arrancar el servidor de P1 y abrir [P2 DEMO](http://127.0.0.1:8000/directorio.php?entorno=demo). P1 muestra «Directorio»; ambos enlaces conservan `entorno`. Los selectores DEMO/Real permanecen en P2, resolviendo de nuevo el expediente del entorno seleccionado.

#### Pruebas en Edge

- **Pasó · Sin filtros.** `/directorio.php?entorno=demo`: diez cargos y ocho personas; cargos agrupados por familia/nivel, título original, idioma y traducción separados, vínculos y códigos propios. Se comprobaron también el diseño en ventana estrecha y los estilos en ventana maximizada.
- **Pasó · V3.** `/directorio.php?entorno=demo&v=V2`: siete cargos y cinco personas. DEMO-CAR-004 muestra «Titular no registrado» y DEMO-PER-007 «Cargo no registrado». Ambos aparecen juntos. La pantalla indica que ausencia de vínculo no implica vacancia. La prueba en vivo llamada **V3** usa aquí el filtro de vigencia **V2**; son conceptos distintos.
- **Pasó · V5 y cuatro filtros.** `/directorio.php?entorno=demo&familia=compras_bienes&nivel=profesional&e=E1&v=V1`: un cargo y cero personas. DEMO-CAR-003 conserva DEMO-AFI-006 v2 activa, E1/V1 «Confirmado por el cliente», y DEMO-AFI-014 E5/V2 «Sugerido por PREVERIX», ambas simuladas. Inspección visual: E1 verde con borde continuo; E5 ámbar con borde discontinuo, además del texto. Los filtros seleccionan registros y conservan sus otras afirmaciones activas como contexto; no asignan una clasificación única a todo el cargo.
- **Pasó · Respaldo pertinente.** En la ruta anterior, desplegar «Respaldos y fragmento» de DEMO-AFI-006: fragmento sobre Procurement Buyer, enlace al catálogo ficticio, fecha del dato 2026-11-05, consulta 2026-12-06 y DEMO-FUE-004. Los respaldos adicionales se recuperan de la misma versión activa y expediente.
- **Pasó · Filtro inválido y vista previa.** Inmediatamente después de V5, `/directorio.php?entorno=demo&e=E9`: causa «Filtro e inválido», selectores anteriores conservados y el mismo cargo visible. No se aplica parcialmente la solicitud inválida ni se usa el estado del otro entorno.
- **Pasó · E/V de la misma evaluación.** `/directorio.php?entorno=demo&familia=compras_bienes&nivel=profesional&e=E1&v=V2`: cero cargos y personas. E1 de DEMO-AFI-006 no se combina con V2 de DEMO-AFI-014. `/directorio.php?entorno=demo&e=E6&v=V3`: también cero; no combina E6/V2 de DEMO-AFI-012 con E4/V3 de DEMO-AFI-015. Se muestran los filtros aplicados y «La ausencia de resultados no implica inexistencia».
- **Pasó · Real sin expediente.** `/directorio.php?entorno=real&familia=compras_bienes&e=E1&v=V1`: «No hay expediente activo en este entorno», sin cargos ni personas DEMO.
- **Pasó · Referencia de otro contexto.** `/directorio.php?entorno=real&expediente=1`: «El expediente solicitado no pertenece al contexto activo de este entorno», sin directorio. El ID válido en DEMO no habilita acceso desde real.
- **Pasó · Entorno inválido.** `/directorio.php?entorno=otro`: «Entorno inválido. Seleccione DEMO o Real», sin acceso al directorio.
- **Pasó · Sesión requerida.** Una solicitud HTTP nueva sin cookie a `/directorio.php?entorno=demo` recibió 403. La copia de prueba sin sesión también mostró en Edge «Inicie sesión como operador».
- **Pasó HTTP; revisión visual interrumpida · MySQL inaccesible.** Se preparó una copia ignorada en `.local/p2-unavailable`, servida en `http://127.0.0.1:8001`, con puerto MySQL DEMO 1. No se detuvo el servicio persistente ni se modificó `.env` de la raíz. El primer arranque usó una ruta de sesiones relativa incorrecta; se corrigió a absoluta. La revisión automática rechazó un auxiliar que creaba una sesión de prueba sin el ingreso normal; se retiró ese archivo y no se ejecutó. El usuario inició sesión normalmente en `/index.php?entorno=demo` de la copia: el servidor registró ingreso aceptado, POST 303 y, al abrir `/directorio.php?entorno=demo`, HTTP 503. Tras devolver el control, el intento de inspección visual fue detenido con la tecla Escape física. No se da por verificada visualmente la pantalla de indisponibilidad. Se detuvo únicamente el servidor PHP de prueba de 8001 y se retiró el `.env` de esa copia.

#### Comprobaciones PHP y MySQL

- **Pasó · Diagnóstico.** `php app/check-db.php demo` y `php app/check-db.php real`: MySQL 8.4.13, UTC, FKs activas, acceso a la otra base denegado. Real tiene veinte tablas vacías.
- **Pasó · Integración.** `php tests/directorio.php`: 23 comprobaciones correctas sin escrituras. Incluye conteos, V3/V5, título y traducción, cuatro filtros, rechazo de pares E/V que solo coinciden en afirmaciones distintas, exclusión de la versión histórica E4/V2 de DEMO-AFI-006, clasificación de persona por su mismo cargo vinculado, valores fuera del catálogo, filtro como array, texto de inyección SQL, referencia inexistente, expediente como array, entorno inválido, real vacío y privilegios bidireccionales.
- **Pasó · Sintaxis.** `php -l` sobre los nueve PHP de `app/` y `tests/directorio.php`: diez archivos sin errores de sintaxis.

#### Archivo y línea de los controles

- **Entorno, sesión y acceso.** [web.php:12](../app/web.php#L12) valida entorno; [web.php:25](../app/web.php#L25) inicia la sesión protegida compartida. [directorio.php:16](../app/directorio.php#L16) aplica ambos antes de conectar, y [directorio.php:22](../app/directorio.php#L22) coteja el operador con su configuración. [database.php:68](../app/database.php#L68) conecta exclusivamente a la base configurada para ese entorno.
- **Expediente antes del directorio.** [directorio-data.php:40](../app/directorio-data.php#L40) valida tipo/formato, selecciona ficha activa perteneciente a la identidad y al entorno y rechaza la referencia solicitada si no coincide. [directorio.php:39](../app/directorio.php#L39) resuelve ese contexto antes de cargar registros.
- **Consultas preparadas y minimización de lectura.** [directorio-data.php:60](../app/directorio-data.php#L60) usa listas explícitas de campos y consultas preparadas acotadas por expediente. Los vínculos comprueban también pertenencia de persona, organización y cargo. No se consultan contactos ni sujetos ajenos al directorio. La selección de fuentes exige el mismo expediente.
- **Filtros y última vista válida.** [directorio-data.php:25](../app/directorio-data.php#L25) admite solo escalares del catálogo. [directorio.php:29](../app/directorio.php#L29) rechaza la solicitud con 400 y [directorio.php:41](../app/directorio.php#L41) conserva filtros válidos en sesión bajo la clave entorno/expediente; vuelve a consultar los datos, sin almacenar un directorio en memoria.
- **Versión y evaluación aplicables, E/V separados.** [directorio-data.php:77](../app/directorio-data.php#L77) sigue el puntero activo y elige la evaluación de mayor fecha. [directorio-data.php:136](../app/directorio-data.php#L136) comprueba los cuatro filtros; E y V se comparan en una misma fila. [directorio.php:182](../app/directorio.php#L182) muestra cada par, fecha y causa, y advierte junto a V2/V3 que no acredita actualidad ni R00 actual.
- **Ausencias y naturaleza.** [directorio.php:143](../app/directorio.php#L143) muestra cargos/personas y sus relaciones opcionales sin inferir vacancia ni autoridad. [web.php:133](../app/web.php#L133) deriva «Simulado» del código propio de cada registro. [styles.css:82](../app/styles.css#L82) distingue E1/E5 además de sus textos.
- **Errores y escape.** [directorio.php:37](../app/directorio.php#L37) toma una lectura transaccional; solo publica el conjunto después de terminar todas las consultas. [directorio.php:63](../app/directorio.php#L63) devuelve 503, descarta cualquier conjunto parcial y no expone el error del driver. [directorio.php:82](../app/directorio.php#L82) distingue falta de expediente y [directorio.php:111](../app/directorio.php#L111) ausencia de coincidencias. [web.php:7](../app/web.php#L7) escapa los datos; [directorio.php:206](../app/directorio.php#L206) solo crea enlaces externos HTTP/HTTPS válidos.
- **Contexto P3.** [directorio-data.php:171](../app/directorio-data.php#L171) conserva entorno, expediente, tipo/ID, versión de ficha y filtros; cada afirmación añade identidad, versión y evaluación exactas. [directorio.php:134](../app/directorio.php#L134) muestra P3 pendiente con `data-p3-context` hasta que exista `detalle.php`, evitando enlaces que aún no tienen destino.

**Alcance.** T-033 queda implementada en lo pedido para P2. No se cierra la tarea integral ni T-035: siguen pendientes declaración de vacancia respaldada, autoridad/equivalencias, P3/P4 y los validadores de escritura/contexto IA. No fue necesario modificar el contrato de diseño ni el esquema.

### C.5 P3 · Detalle con evidencia

Implementación y comprobación el 06/12/2026 con PHP 8.2.12, MySQL Community Server 8.4.13 y Microsoft Edge. Se reutilizan la sesión de operador de P1, `app/web.php`, sus etiquetas y estilos, la selección de expediente de P2 y la conexión PDO por entorno. Se usó la sesión existente del navegador; no se crearon sesiones de prueba ni se cambiaron credenciales, esquema o semilla. P3 y las pruebas de integración solo leen la base.

**Solicitud recibida (ChatGPT/Codex).** Implementar P3 para un cargo o una persona tras leer Documento 3 §§4–5, design.md, ADR-001/002, schema.sql y seed.sql; validar referencias y pertenencia al expediente/entorno; separar título/idioma/traducción; agrupar afirmaciones por atributo y mostrar fuentes, respaldos, fragmentos y fechas; conservar historial por `v_afirmacion_version_historial`, evaluaciones E/V con causa y etiquetas. Verificar V2 con DEMO-CAR-003 y las dos versiones de DEMO-AFI-006; ejecutar `php -l`, probar en navegador y registrar rutas, resultados y líneas de control.

#### Rutas y resultados en Edge

- **Pasó · V2 desde P2.** Abrir `/directorio.php?entorno=demo&familia=compras_bienes&nivel=profesional&e=E1&v=V1`. Aparece DEMO-CAR-003. Pulsar «Ver afirmación en P3» de DEMO-AFI-006. La ruta generada fue `/detalle.php?entorno=demo&expediente=1&tipo=cargo&id=3&ficha_version=a7d6fc87-e234-4590-943e-1cc824874438&familia=compras_bienes&nivel=profesional&e=E1&v=V1&afirmacion=6&version=00000000-0000-4000-8000-000000000026&evaluacion=26`. El UUID de ficha corresponde a la versión local existente y se genera desde la base. Inspección visual y de accesibilidad: campos distintos «Título original: Procurement Buyer», «Idioma: en» y «Traducción: Comprador de bienes».
- **Pasó · Historial y evidencia propia.** En el mismo detalle, `titulo_original` muestra DEMO-AFI-006 v2 «Versión activa», valor Procurement Buyer, fragmento del catálogo DEMO, fuente principal DEMO-FUE-004, fecha del dato 2026-11-05 y consulta 2026-12-06. Evaluación #26: E1 y V1 en campos distintos, causa de demostración propia. v1 muestra «Versión histórica sustituida», valor Buyer, fragmento del listado preliminar, fuente DEMO-FUE-005, fecha del dato 2026-11-20 y consulta 2026-12-06; conserva evaluación #6 E4/V2 y su causa. Las fechas efectivas y de fin nulas muestran «Desconocido». Se comprobó visualmente Buyer bajo la etiqueta histórica y su fuente anterior. La sustitución no convirtió V2 en V3.
- **Pasó · Referencia exacta y revisión.** «Ir a la referencia solicitada desde P2» desplazó la vista a evaluación #26, resaltada. La v2 conserva tanto la revisión propuesta como la aprobación, ordenadas por fecha; la v1 conserva su propia aprobación. Las marcas de tiempo indican Lima. DEMO-AFI-014 permanece separada bajo `paso_sugerido`, con «Sugerido por PREVERIX», estilo ámbar discontinuo y E5/V2. Los códigos propios de afirmación, versión, fuente, respaldo, evaluación y revisión mantienen «Simulado».
- **Pasó · Regreso con filtros.** Pulsar «Volver al directorio con los filtros» devolvió `/directorio.php?entorno=demo&expediente=1&familia=compras_bienes&nivel=profesional&e=E1&v=V1`. Los cuatro selectores conservaron sus valores; un cargo y cero personas. El enlace «Directorio» de la navegación usa el mismo destino.
- **Pasó · Persona y documento.** `/detalle.php?entorno=demo&tipo=persona&id=5` muestra Persona ficticia Nácar, DEMO-PER-005, su afirmación DEMO-AFI-022 y E7/V2 con causa. «DEMO · Acta de testimonios ficticios del directorio» aparece como texto, sin hipervínculo en el árbol de accesibilidad; autor, sección, fecha del dato 2026-11-14 y consulta 2026-12-06 permanecen visibles. No hereda las afirmaciones del cargo.
- **Pasó · Respaldos adicionales.** `/detalle.php?entorno=demo&tipo=cargo&id=2` muestra DEMO-AFI-005 con principal DEMO-FUE-004 y adicional DEMO-FUE-005, sin duplicar la principal; ambas fuentes conservan fechas, códigos y revisión de independencia. E3/V1 y causa pertenecen a esa versión.
- **Pasó · Tipo inválido.** `/detalle.php?entorno=demo&tipo=organizacion&id=3` muestra «Tipo de sujeto inválido. Seleccione un cargo o una persona», sin evidencia.
- **Pasó · Sujeto inexistente.** `/detalle.php?entorno=demo&tipo=cargo&id=999999` muestra «El cargo o la persona no existe en el expediente activo de este entorno», sin evidencia.
- **Pasó · Aislamiento.** `/detalle.php?entorno=real&expediente=1&tipo=cargo&id=3` muestra la banda real y «El expediente solicitado no pertenece al contexto activo de este entorno», sin ningún registro DEMO. El retorno conserva el entorno real.

Al terminar quedó abierto `/detalle.php?entorno=demo&expediente=1&tipo=cargo&id=3&familia=compras_bienes&nivel=profesional&e=E1&v=V1` para repetir V2.

#### Comprobaciones PHP y base

- **Pasó · Integración P3.** `C:\xampp\php\php.exe tests/detalle.php`: 45 comprobaciones correctas, sin escrituras. Incluye título e idioma, estados activa/histórica desde la vista, fuentes/fragmentos/fechas/E/V/causas y revisiones por versión, enlace histórico exacto, rechazo de referencias ajenas (afirmación, versión, evaluación y ficha), sujetos inexistentes, persona E7 y sin cargo, cargo sin titular, fuentes adicionales, parámetros como arrays, inyección SQL, ID fuera del rango BIGINT, esquemas URL no permitidos, regreso con filtros y ausencia de fallback DEMO en real.
- **Pasó · Regresión P2.** `C:\xampp\php\php.exe tests/directorio.php`: 23 comprobaciones correctas, sin escrituras.
- **Pasó · Diagnóstico.** `php app/check-db.php demo` y `php app/check-db.php real`: MySQL 8.4.13, FKs activas, UTC y acceso cruzado denegado. Real conserva sus veinte tablas vacías.
- **Pasó · Sesión requerida por HTTP.** Solicitud nueva sin cookie a `/detalle.php?entorno=demo&tipo=cargo&id=3`: HTTP 403. Las comprobaciones de navegador usaron la sesión ya autenticada de P1.
- **Pasó · Sintaxis.** `php -l` sobre los trece PHP locales de `app/` y `tests/`; sin errores. Se documentan 400/404/503 por las ramas del controlador; no se afirma haber detenido MySQL ni repetido la caída en esta verificación de P3.

#### Líneas que protegen aislamiento e historial

- **Validación y sesión.** [detalle-data.php:7](../app/detalle-data.php#L7) valida identificadores escalares positivos dentro de BIGINT UNSIGNED; [detalle-data.php:16](../app/detalle-data.php#L16) valida UUID; [detalle-data.php:24](../app/detalle-data.php#L24) limita tipos a cargo/persona y exige la cadena de referencias. [detalle.php:15](../app/detalle.php#L15) valida entorno y sesión; [detalle.php:21](../app/detalle.php#L21) coteja el operador con la configuración de P1 antes de conectar.
- **Base y expediente activos.** [database.php:68](../app/database.php#L68) selecciona una sola base fija por entorno, con preparaciones nativas. [detalle.php:31](../app/detalle.php#L31) abre esa conexión y una lectura transaccional; [detalle.php:34](../app/detalle.php#L34) resuelve el expediente mediante [directorio-data.php:40](../app/directorio-data.php#L40), que limita el contexto al entorno y a la versión activa de su misma identidad. El detalle solo se publica después de terminar todas las consultas.
- **Sujeto y datos acotados.** [detalle-data.php:48](../app/detalle-data.php#L48) contiene consultas literales por tipo; [detalle-data.php:54](../app/detalle-data.php#L54) prepara y vincula expediente/ID y rechaza sujeto inexistente. [detalle-data.php:62](../app/detalle-data.php#L62) limita afirmaciones y vínculos al sujeto, expediente y extremos del vínculo; [detalle-data.php:72](../app/detalle-data.php#L72) prepara todos los valores. Solo se concatenan fragmentos SQL constantes elegidos de listas cerradas; ningún texto de la solicitud se concatena en SQL. [detalle-data.php:87](../app/detalle-data.php#L87) exige fuentes del mismo expediente.
- **Historial, respaldos y E/V propios.** [detalle-data.php:75](../app/detalle-data.php#L75) consulta `v_afirmacion_version_historial`, definida en [schema.sql:461](../database/schema.sql#L461), para obtener `es_activa` y `es_historica`. [detalle-data.php:82](../app/detalle-data.php#L82) asocia fuentes y respaldos por ID de versión, sin limitar a la activa; [detalle-data.php:91](../app/detalle-data.php#L91) hace lo mismo con todas las evaluaciones, ordenadas por fecha, y [detalle-data.php:96](../app/detalle-data.php#L96) conserva las revisiones. [detalle-data.php:102](../app/detalle-data.php#L102) agrupa cada conjunto por versión y luego atributo/afirmación. No hay UPDATE/INSERT/DELETE ni recálculo de E/V.
- **Referencias exactas.** [detalle-data.php:108](../app/detalle-data.php#L108) verifica afirmación→versión→evaluación dentro del conjunto autorizado; [detalle-data.php:131](../app/detalle-data.php#L131) verifica la versión de ficha en el mismo expediente. Un identificador válido de otro sujeto o una evaluación de otra versión se rechazan. Si la ficha válida de origen ya fue sustituida, [detalle.php:77](../app/detalle.php#L77) avisa y mantiene el expediente activo.
- **Presentación y enlaces.** [detalle.php:86](../app/detalle.php#L86) separa título original, idioma y traducción; [detalle.php:127](../app/detalle.php#L127) distingue activa, histórica sustituida y pendiente de activación usando los indicadores de la vista. [detalle.php:147](../app/detalle.php#L147) solo enlaza referencias aprobadas por [detalle-data.php:147](../app/detalle-data.php#L147), HTTP/HTTPS válidas; el resto se escapa como texto. [detalle.php:154](../app/detalle.php#L154) muestra fechas de fuente con nulos explícitos. [detalle.php:163](../app/detalle.php#L163) muestra E, V y causa por evaluación. Todos los valores se escapan con `preverix_html()` de P1; las etiquetas usan `preverix_demo_label()`.
- **Navegación y errores.** [detalle-data.php:141](../app/detalle-data.php#L141) compone el regreso con entorno, expediente y los cuatro filtros validados, usado en el enlace de regreso y la navegación común. P2 conserva las referencias mediante `preverix_directory_detail_context()` y sus enlaces de vínculos usan el cargo/persona contenedor. [detalle.php:49](../app/detalle.php#L49) distingue solicitudes inválidas (400), referencias inexistentes (404) y base indisponible (503), sin mostrar excepciones del driver ni evidencia parcial.

**Alcance de tareas y enmiendas.** Se completa la consulta P3 pedida y la lectura de historial relacionada con T-024/T-033/T-035. El registro y las correcciones de P4, el cálculo de nuevas evaluaciones y el cierre integral de esas tareas continúan pendientes. La evidencia histórica procede de la semilla; esta prueba no ejecuta V4 desde formulario. No se cambió el contrato de diseño ni el esquema, por lo que no se requiere una enmienda nueva.

## D. Enmiendas al diseño

### D.1 País de la ficha del expediente

- **Antes.** La ficha no contemplaba país. Solo existía `sede.pais`, opcional.
- **Ahora.** Cada versión de la ficha conserva un país obligatorio y no vacío en `expediente_version.pais`.
- **Motivo.** Cumplir la validación de P1 exigida por el Documento 3 y preservar el historial del expediente.

### D.2 Entorno, naturaleza y fuentes

- **Antes.** El diseño exigía `codigo_demo` a toda fila de la base DEMO y admitía personas reales bajo determinadas condiciones.
- **Ahora.** DEMO puede contener la organización, las fuentes oficiales y las afirmaciones reales respaldadas sobre la organización. Cada fila simulada lleva su propio código único por tabla con prefijo exacto `DEMO-`. Toda persona es ficticia. La fuente principal y los respaldos de toda afirmación simulada son simulados. El diseño detalla la regla por tabla en §3.4.
- **Motivo.** Cumplir los mínimos de §3.2 y la regla de datos de §3.3 del Documento 3 sin atribuir datos inventados a fuentes oficiales.

### D.3 Versiones e indicador histórico

- **Antes.** El diseño derivaba el historial del puntero activo y verificaba en PHP que cada puntero perteneciera a la identidad correcta.
- **Ahora.** Las FKs compuestas comprueban la pertenencia. La vista de historial expone si una versión es activa o histórica sustituida. La evaluación V3 conserva su significado de vigencia. La activación comprueba la secuencia, el respaldo principal, la evaluación inicial y la revisión. El UUID de la corrección usa el identificador de la nueva versión para reconocer reintentos.
- **Motivo.** Mostrar el indicador exigido por INV-6 y P3/P4, y conservar contenido, evidencia y decisiones de revisión de las versiones anteriores.

### D.4 Motor y corte manual

- **Antes.** El diseño describía MySQL Server como motor objetivo por verificar y el esquema integral incluía componentes de IA.
- **Ahora.** El motor del D3 es MySQL Community Server 8.4.13 con InnoDB. El esquema contiene las nueve entidades obligatorias y los apoyos manuales de §3.4. Las referencias de procedencia que dependen de tablas de IA quedan en NULL hasta esa etapa.
- **Motivo.** Ejecutar el alcance manual de C1–C3 sobre el motor aprobado y permitir los registros de matriz y acciones que el D3 pide para la semilla.

### D.5 Entorno del expediente y comprobación en MySQL

- **Antes.** El esquema original se importó en bases de comprobación, pero la primera inserción válida del expediente DEMO falló con el error 3819 de MySQL. `ck_expediente_entorno` comparaba el entorno con el marcador literal `@ENTORNO@` en ambas bases.
- **Ahora.** La restricción exige `'demo'` en `preverix_demo` y `'real'` en `preverix_real`. El diff del esquema contiene únicamente esas dos sustituciones. La búsqueda de marcadores pendientes no encontró coincidencias.
- **Motivo.** Permitir el expediente del entorno correcto y rechazar un entorno incompatible con la base.

**Prueba previa de la copia en memoria.** Se sustituyeron los marcadores y se usaron las bases aisladas `preverix_d3_chk_79bb672d_demo` y `preverix_d3_chk_79bb672d_real`. Los 43 casos obtuvieron el resultado esperado. Esa corrida comprobó la corrección propuesta antes de editar el archivo del repositorio.

**Prueba del archivo definitivo.** El 06/12/2026 se pasó `database/schema.sql` directamente a `mysql` como entrada estándar. Una instancia temporal de MySQL Community Server 8.4.13 en `127.0.0.1:52788`, con directorio de datos independiente, creó `preverix_demo` y `preverix_real` desde cero. La importación terminó con código 0 y mantuvo las comprobaciones de integridad activas. Por base se verificaron 20 tablas InnoDB, 43 claves foráneas, 17 disparadores y la vista de historial. MySQL mostró 53 restricciones CHECK activas en DEMO y 59 en real.

- **Resultado.** 43 de 43 casos obtuvieron el resultado esperado. Se ejecutaron 33 como `root@localhost`, 7 con la cuenta equivalente a PHP DEMO y 3 con la cuenta equivalente a PHP real. Todos los casos de la copia anterior se repitieron y obtuvieron el mismo resultado.
- **Permisos.** Cada cuenta equivalente tuvo lectura de su base, inserción en ocho tablas específicas y actualización por columna solo en ambos punteros de versión. Las pruebas confirmaron el bloqueo de acceso cruzado, cambios a versiones y escrituras fuera del permiso. Las cuentas temporales se retiraron y se verificaron las tablas vacías antes de apagar la instancia.
- **Incidencia de la comprobación.** En el primer intento directo, la importación terminó correctamente y el verificador auxiliar se detuvo al leer las comillas escapadas que devolvió MySQL en los metadatos de la restricción. Se corrigió la lectura del verificador y se repitió la importación en una instancia nueva. La corrida final no tuvo fallos ni casos omitidos.
- **Datos y pendientes de esa corrida.** Las URLs con dominio `.invalid` identificaban fixtures técnicos. Durante esa prueba `seed.sql` estaba vacío. La conexión PDO y las pruebas de interfaz quedaron pendientes.

### D.6 Acceso del operador en P1

- **Antes.** El diseño integral ubicaba las credenciales del operador en MySQL.
- **Ahora.** En el corte manual de D3, P1 lee usuario y hash en `.env`, autentica en PHP, limita reintentos por sesión y protege cada POST con CSRF. HTTPS usa cookie Secure. El arranque de prueba admite HTTP por loopback.
- **Motivo.** El esquema manual aprobado carece de una tabla de operador. El cambio habilita P1 con el esquema existente y queda registrado en [design.md §9.1](../.kiro/specs/preverix-pmv/design.md#91-acceso-del-operador).

## E. Fuentes oficiales

El equipo entregó los enlaces, fragmentos y datos de las tres fuentes, con fecha de consulta 06/12/2026.

- **Política de Privacidad de Las Bambas.** El apartado II respalda la razón social Minera Las Bambas S.A. y el alias en español Minera Las Bambas. Fecha del dato desconocida. [Política de Privacidad](https://www.lasbambas.com/terminos-terminos-y-condiciones)
- **Actualización de Requerimientos para la Recepción de Facturas.** El documento consigna 24/07/2023 en la página 1. El numeral 5 de la página 2 respalda la razón social y el enlace final identifica el dominio lasbambas.com. El tipo de fecha quedó sin registrar. [Documento de facturación](https://www.lasbambas.com/userfiles/cms/pagina/documento/requerimientos-para-la-recepcion-de-facturas.pdf)
- **Las Bambas en MMG.** El título respalda la denominación pública y el alias en inglés «Las Bambas». El enlace «Las Bambas website» corrobora el dominio de la operación. Fecha del dato desconocida. [Página oficial de la operación](https://www.mmg.com/operations/las-bambas/)
