# PREVERIX · Rocha Luna

**Estado del proyecto.** P1–P4 implementadas. V1–V5 pasaron en orden en una copia DEMO aislada, con comprobaciones separadas de interfaz y SQL. P4 conserva el historial y controla reenvíos y conflictos. La instalación existente requiere aplicar los permisos adicionales de P4 con una cuenta administradora. [Evidencia P4](docs/p4-validacion.md).

El plan contiene **57 tareas en 24 oleadas**, con implementación y verificación previstas para **107 criterios y 8 invariantes**. El progreso verificado y los casos que necesitan aclaración están en el [plan de tareas](.kiro/specs/preverix-pmv/tasks.md) y el [cierre de la revisión documental](.kiro/specs/preverix-pmv/tasks.md#cierre-de-la-revisión-documental).

| Integrante | Responsabilidad |
| --- | --- |
| Junior Rocha Luna | Autor del D0 y responsable de la organización y revisión documental del proyecto. |

## Descripción del PMV en cinco líneas

- PREVERIX organiza evidencia permitida de Las Bambas para un proveedor de rejillas, plataformas y tuberías FRP/PRFV.
- El responsable comercial registra fuentes y revisa propuestas antes de publicarlas.
- El modelo separa organización, sede, cargo, persona, vínculo y autoridad documentada, y conserva fechas e historial.
- El PMV contempla expediente, evidencias, directorio y mapa, extractor, auditor y estratega con reporte HTML imprimible.
- Identifica cargos o canales pertinentes para R00 y propone pasos hacia R01. El contacto comercial, la creación de RFQ y las promesas de ventas quedan fuera del alcance.

## Documentos del repositorio

| Documento | Enlace | Estado |
| --- | --- | --- |
| D0 académico compacto | [D0.pdf](docs/D0.pdf) | Requiere reexportarse para reflejar la decisión MySQL y el código obligatorio `DEMO-`; usar por ahora la versión Markdown actualizada. |
| D0 Markdown ampliado | [D0.md](docs/D0.md) | Actualizado con MySQL Server y `codigo_demo` obligatorio para todo registro simulado. |
| Producto y alcance | [product.md](.kiro/steering/product.md) | Preparado e incorporado como contexto de la especificación. |
| Stack y políticas técnicas | [tech.md](.kiro/steering/tech.md) | Registra PHP 8.2.12 y MySQL Community Server 8.4.13; quedan pendientes las verificaciones de otras integraciones. |
| Estructura y convenciones | [structure.md](.kiro/steering/structure.md) | Preparado e incorporado como contexto del diseño. |
| Reglas e invariantes | [reglas-preverix.md](.kiro/steering/reglas-preverix.md) | Preparado; INV-1 a INV-8 trazados en el plan de tareas. |
| Requisitos | [requirements.md](.kiro/specs/preverix-pmv/requirements.md) | Generado y revisado; correcciones documentadas. Cierre integral de trazabilidad y precisiones pendientes. |
| Diseño | [design.md](.kiro/specs/preverix-pmv/design.md) | Arquitectura, modelo y contratos. Define el rechazo íntegro de lotes C4 inválidos y la auditoría restringida de sus salidas. |
| Tareas | [tasks.md](.kiro/specs/preverix-pmv/tasks.md) | Orden de ejecución, bloqueos y matriz de verificación; T-005, T-010 y T-011 tienen evidencia parcial registrada. |
| Fuente obligatoria | [ADR-001](docs/adr/ADR-001-fuente-obligatoria.md) | Preparado e incorporado al diseño y al plan de tareas; cumplimiento en ejecución pendiente. |
| Historial inmutable | [ADR-002](docs/adr/ADR-002-historial-inmutable.md) | Preparado e incorporado al diseño y al plan de tareas; cumplimiento en ejecución pendiente. |
| Validación y registro IA | [validacion.md](docs/validacion.md) | Historial conservado; decisión de MySQL y regla general de `codigo_demo` documentadas en la actualización E. |
| Exclusiones de Git | [.gitignore](.gitignore) | Configuración con secretos, archivos locales de XAMPP, datos locales, estado de n8n y artefactos de Python. |

## Entorno previsto y pendientes

El núcleo manual requiere PHP y MySQL; MySQL es el motor definido para el proyecto. La conexión PDO se verificó con una instancia temporal de MySQL Community Server 8.4.13; configura y comprueba el `.env` de tu instalación antes de ejecutar el PMV. El XAMPP local detectado también incorpora MariaDB 10.4.32, que no es equivalente ni se acepta como sustituto de MySQL. Las credenciales de DEMO y real se configuran por separado en `.env`. Todo registro simulado debe tener `codigo_demo` con prefijo `DEMO-`; `es_demo` por sí solo no lo identifica. La configuración de MCP, n8n y los proveedores de IA solo se requiere en los recorridos que los usan. Gemini es el proveedor principal y Groq se reserva para el agotamiento confirmado de cuota o tokens. [Configuración y políticas técnicas](.kiro/steering/tech.md).

- Confirmar las versiones de MySQL, PHP, Python y SDK MCP, comprobar el transporte n8n–MCP y calificar los modelos por componente. [Bloqueos del plan](.kiro/specs/preverix-pmv/tasks.md#bloqueos-del-plan).
- Resolver las precisiones de diseño pendientes y actualizar las tablas A y B de validación con evidencia verificable. [Cierre de la revisión documental](.kiro/specs/preverix-pmv/tasks.md#cierre-de-la-revisión-documental) · [Registro de validación](docs/validacion.md).
- Ejecutar el plan según sus oleadas y registrar la evidencia de funcionamiento de cada criterio e invariante. [Matriz de verificación](.kiro/specs/preverix-pmv/tasks.md#cobertura-por-criterio-de-aceptación).

Mantén los respaldos de bases, exportaciones con datos reales y demás material local fuera de Git. Si se guardan dentro del proyecto, usa `.local/`. Guarda los secretos de n8n en su almacén local de credenciales.

## Conexión PDO del núcleo manual

Usa PHP con `pdo_mysql` y MySQL Server 8.0.16 o posterior. Instala `database/schema.sql` con una cuenta de migración separada y carga `database/seed.sql` solo en `preverix_demo`. Crea usuarios de aplicación diferentes, cada uno limitado a su propia base. El diagnóstico requiere lectura de sus tablas.

1. Define las credenciales locales con dos cuentas MySQL independientes, una para cada base.
2. Crea `.env` en la raíz del repositorio (ya está excluido de Git) con los valores siguientes; sustituye los usuarios y contraseñas por los que creó el administrador:

   ```dotenv
   PREVERIX_DB_DEMO_HOST=127.0.0.1
   PREVERIX_DB_DEMO_PORT=3306
   PREVERIX_DB_DEMO_USER=preverix_php_demo
   PREVERIX_DB_DEMO_PASSWORD=CAMBIAR_POR_SECRETO_LOCAL
   PREVERIX_DB_REAL_HOST=127.0.0.1
   PREVERIX_DB_REAL_PORT=3306
   PREVERIX_DB_REAL_USER=preverix_php_real
   PREVERIX_DB_REAL_PASSWORD=CAMBIAR_POR_OTRO_SECRETO_LOCAL
   ```

   Los nombres de las bases están fijados en [config.example.php](app/config.example.php): `demo` solo conecta a `preverix_demo` y `real` solo a `preverix_real`. La plantilla no contiene credenciales. Configura el `DocumentRoot` de Apache en `app/`, no en la raíz del repositorio, para mantener `.env` fuera del alcance HTTP; el `.htaccess` también deniega servir archivos `.env`.
3. Comprueba los requisitos de PHP y ejecuta cada entorno por separado:

   ```powershell
   php -m
   php app/check-db.php demo
   php app/check-db.php real
   ```

   `pdo_mysql` debe aparecer en los módulos. El diagnóstico no escribe datos: informa versión/distribución del servidor, base seleccionada, UTC y claves foráneas; prueba que cada usuario no acceda a la otra base; recupera con parámetros preparados el expediente DEMO activo y confirma que todas las tablas de `preverix_real` estén vacías. Usa `demo` y `real` como argumentos exactos. Un fallo detiene ese diagnóstico con un mensaje sin DSN, contraseña ni detalle del driver.

## P1 · Ficha del expediente

1. Habilita también `mbstring` en PHP. En cada cuenta de aplicación, concede `SELECT` en su propia base, `INSERT` en `expediente`, `expediente_version` y `celda_matriz`, y `UPDATE (version_activa_id)` en `expediente`.
2. Define `PREVERIX_OPERATOR_USER` y `PREVERIX_OPERATOR_PASSWORD_HASH` en el `.env`. Para generar el hash, ejecuta el comando y escribe la contraseña del operador al pulsar Enter. Pega únicamente el hash resultante en `.env`.

   ```powershell
   php -r 'echo password_hash(rtrim(fgets(STDIN), PHP_EOL), PASSWORD_DEFAULT), PHP_EOL;'
   ```

3. En Windows, abre [Iniciar.bat](Iniciar.bat). Busca PHP en XAMPP o en el PATH, sirve `app/` en el puerto 8000 y abre la ficha DEMO. Pulsa Ctrl+C en la consola para detener el servidor. Usa el MySQL Server configurado en `.env`. Para arrancar PHP manualmente, ejecuta:

   ```powershell
   php -S 127.0.0.1:8000 -t app
   ```

4. Abre [Ficha DEMO](http://127.0.0.1:8000/index.php?entorno=demo) o [Ficha real](http://127.0.0.1:8000/index.php?entorno=real) e inicia sesión. El acceso por HTTP se admite para pruebas en loopback. Usa HTTPS si accedes por otro host.

La reproducción de carga inicial, alta, validación, segundo cliente, corrección, conflicto y caída de MySQL está en la [bitácora del Día 3](docs/bitacora-dia3.md#c3-p1--ficha-del-expediente-t-020).

## P2 · Directorio

Con el mismo servidor y la sesión de operador de P1, abre «Directorio» en la navegación o [P2 DEMO](http://127.0.0.1:8000/directorio.php?entorno=demo). Conserva el entorno al navegar entre pantallas. Solo necesita lectura sobre las tablas del núcleo manual de su propia base.

Combina familia, nivel, situación, evidencia E y vigencia V. En «Situación» puedes filtrar cargos sin titular registrado o personas con vínculo pero sin cargo registrado; no se consideran vacantes los cargos sin vínculo ni personas sin ningún vínculo. Los filtros seleccionan registros; sus otras afirmaciones activas siguen visibles como contexto, con su propio E/V. E y V deben coincidir en la evaluación más reciente de una misma versión activa. Los estados de una persona no se heredan del cargo: se consultan sus afirmaciones y las de sus vínculos.

- Para V3, usa [vigencia V2](http://127.0.0.1:8000/directorio.php?entorno=demo&v=V2): aparecen DEMO-CAR-004 sin titular y DEMO-PER-007 sin cargo.
- Para V5, usa [compras / profesional / E1 / V1](http://127.0.0.1:8000/directorio.php?entorno=demo&familia=compras_bienes&nivel=profesional&e=E1&v=V1): DEMO-AFI-006 y DEMO-AFI-014 se ven juntas con etiquetas y estilos distintos.
- «Respaldos y fragmento» despliega fuentes y fechas. «Abrir ficha con evidencia» y «Ver afirmación en P3» abren el detalle y conservan entorno, expediente, sujeto, filtros y referencias exactas de versión/evaluación.
- Ejecuta `php tests/directorio.php` con la semilla DEMO y real vacío para repetir las comprobaciones de solo lectura. El detalle de las pruebas y sus controles está en la bitácora.

## P3 · Detalle con evidencia

Desde P2, abre DEMO-CAR-003 con [compras / profesional / E1 / V1](http://127.0.0.1:8000/directorio.php?entorno=demo&familia=compras_bienes&nivel=profesional&e=E1&v=V1) y pulsa «Ver afirmación en P3». También puedes abrir [el detalle del cargo](http://127.0.0.1:8000/detalle.php?entorno=demo&expediente=1&tipo=cargo&id=3). Requiere la misma sesión de operador y lectura de las tablas y de `v_afirmacion_version_historial` en la base del entorno seleccionado.

Para V2 se muestran «Procurement Buyer», idioma `en` y «Comprador de bienes» en campos distintos. En `titulo_original`, DEMO-AFI-006 conserva v2 activa con «Procurement Buyer», fuente DEMO-FUE-004 y E1/V1, y v1 histórica sustituida con «Buyer», fuente DEMO-FUE-005 y E4/V2. Las afirmaciones se agrupan por atributo e incluyen los vínculos del sujeto, con fuentes, fragmentos, fechas, evaluaciones y revisiones propios de cada versión. Las fechas opcionales nulas dicen «Desconocido»; las marcas de tiempo se muestran en Lima. Las referencias documentales se muestran como texto y solo las URL HTTP/HTTPS válidas generan enlaces.

«Volver al directorio con los filtros» y el enlace «Directorio» conservan el contexto recibido desde P2. El selector de otro entorno abre su directorio y resuelve su expediente de nuevo, sin trasladar IDs de sujeto. Una referencia inválida devuelve 400; una referencia inexistente o ajena al sujeto, 404; la falta de sesión, 403; la indisponibilidad de MySQL, 503 sin datos parciales.

Ejecuta `php tests/detalle.php` sobre la semilla DEMO y real vacío: 45 comprobaciones de solo lectura. Las rutas verificadas en Edge y las líneas de aislamiento e historial están en [la bitácora, §C.5](docs/bitacora-dia3.md#c5-p3--detalle-con-evidencia).

## P4 · Registrar o corregir afirmaciones

Desde P3, pulsa «Registrar afirmación en P4» o «Corregir afirmación en P4». P4 reutiliza sesión, CSRF, PDO y estilos de P1. Permite seleccionar un único sujeto entre organización, sede, canal, cargo, persona y vínculo; P3 también permite consultar estos seis tipos para comprobar el resultado.

El administrador debe ejecutar [database/p4-permisos.sql](database/p4-permisos.sql) una vez. El archivo usa las cuentas locales `preverix_php_demo` y `preverix_php_real` en `127.0.0.1`; adapta solo esos nombres si tu configuración difiere. Agrega INSERT en las seis tablas de afirmaciones y UPDATE únicamente sobre su puntero activo. Mantiene las restricciones y no concede UPDATE/DELETE del historial. No vuelvas a importar el esquema ni la semilla en una instalación con datos.

Completa sujeto, atributo, naturaleza, valor, fragmento, autor, motivo y fuente principal registrada. Marca solo las fuentes adicionales pertinentes, sin repetir la principal. Cada fuente tiene una clasificación de respaldo revisable; `prueba_demo` puede representar un supuesto oficial dentro de DEMO, siempre visible como simulado. Un dato simulado exige fuentes simuladas. E5 exige razonamiento y UUID de versiones de base del mismo expediente y naturaleza. E3 exige revisión documentada de independencia y dominios distintos. Las confirmaciones de actualidad y cese deben estar respaldadas por el fragmento; la consulta nunca determina V.

El alta manual queda aprobada. Una corrección conserva sujeto, atributo y naturaleza, exige versión esperada y crea una sucesora propuesta. Tras guardar, P3 muestra la versión activa, su estado de revisión y el historial íntegro. Ante un conflicto, conserva tus valores: consulta P3 y abre una nueva corrección. Ante un fallo de conexión o un reenvío, conserva el mismo identificador de operación para recuperar un guardado confirmado sin duplicarlo.

Verificación sin escrituras: `php tests/evaluacion.php`, `php tests/directorio.php` y `php tests/detalle.php`. Las pruebas transaccionales y HTTP requieren una instancia MySQL desechable distinta de ambas bases configuradas; [p4-validacion.md](docs/p4-validacion.md) contiene preparación, comandos, resultados e invariantes por archivo y línea. Los auxiliares abortan ante el puerto normal; la preparación también aborta si las bases ya existen.
