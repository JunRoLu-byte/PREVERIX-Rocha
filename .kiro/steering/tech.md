---
inclusion: always
---

# Stack y límites técnicos

## Stack exigido por el Documento 2 §3.1

| Capa | Tecnología exigida |
| --- | --- |
| Aplicación web | PHP y MySQL sobre XAMPP; HTML, CSS y JavaScript sin frameworks. |
| IA | API de Gemini con salida estructurada JSON. |
| Acceso del agente a datos | Servidor MCP en Python, de solo lectura. |
| Orquestación | n8n. |
| Versionado y diagramas | GitHub; Mermaid dentro de los archivos Markdown. |

Groq es un respaldo adicional definido por el D0, no una exigencia del Documento 2. Se conserva la decisión expresa del proyecto y Gemini permanece principal. No presentar esa extensión como si la consigna la impusiera; registrar la diferencia en validación. No cambiar otras tecnologías sin informar el texto afectado y su impacto.

## Responsabilidades y restricciones del D0

| Capa | Tecnología del proyecto | Responsabilidad |
| --- | --- | --- |
| Web | PHP y MySQL sobre XAMPP; HTML, CSS y JavaScript sin frameworks | Reglas, acceso del operador, persistencia, validación, historial, presupuesto y reporte. |
| IA principal | API de Groq con salida JSON estructurada | Extracción y razonamiento a partir del contexto permitido. |
| IA de respaldo | API de Gemini con JSON validado | Continuidad ante cuota agotada o HTTP 503 de Groq; mismo contrato, reglas y revisión. Si Groq no está configurado, Gemini se usa directamente. |
| Acceso del agente | Servidor MCP en Python de solo lectura | Herramientas acotadas de consulta a datos autorizados del expediente. |
| Orquestación | n8n | Coordinar llamadas autorizadas y acceso MCP del estratega. |
| Versionado y diagramas | GitHub y Mermaid dentro de Markdown | Especificación versionada y diagramas editables. |

No introducir React, un backend Node adicional, PostgreSQL, SQLite, base vectorial, proveedores de IA distintos de Gemini/Groq ni otros servidores MCP. La dependencia de ejecución de n8n no añade un backend del producto.

El motor definido y requerido es MySQL Server; MariaDB no es sustituto admitido. El XAMPP local detectado incorpora MariaDB 10.4.32, por lo que el entorno de ejecución debe provisionar MySQL Server y configurar PHP, MCP y las herramientas de administración para conectarse a ese motor. El nombre «XAMPP» no verifica el motor de la conexión. Registrar la versión efectiva y comprobarla en la conexión objetivo antes de crear las bases o ejecutar migraciones; no conectar ni desplegar el PMV sobre MariaDB.

Las versiones instaladas de XAMPP/PHP/MySQL, Python/SDK MCP, n8n y modelos Gemini/Groq se verifican y registran en `tech.md`, junto con el método de comprobación. No inventar versiones ni sustituirlas por «última». La versión mínima funcional de C1–C6 se refiere al alcance de C, no a números de versión.

PHP es la autoridad de negocio y la única vía de escritura. n8n actúa como cliente MCP para el estratega y coordina Groq y el respaldo Gemini con autorización del núcleo. MCP no aloja escritura ni acepta SQL libre. Herramientas previstas: consultar_expediente, consultar_cargos, consultar_evidencias, consultar_vacios_matriz y consultar_presupuesto_ia. El diseño especifica parámetros, acceso al entorno, errores y respuestas de cada herramienta.

El auditor mantiene cálculo determinista en PHP, contrato JSON y listado de vacíos. Puede utilizar Gemini, o Groq bajo la política de respaldo, para proponer redacción o tareas, bajo revisión y presupuesto, sin alterar estados calculados. Se requieren tres contratos de componentes de IA; pueden compartir modelos y servicios. Si Gemini falla, el auditor conserva su salida determinista.

## Versiones y modelos: verificación del entorno de implementación

| Elemento | Versión/modelo | Comprobación que debe registrar el equipo |
| --- | --- | --- |
| XAMPP | Por verificar | Versión del panel/instalador utilizado. |
| PHP | PHP 8.2.12 CLI (XAMPP) | `C:\xampp\php\php.exe --version`; módulos `PDO` y `pdo_mysql` presentes, 06/12/2026. |
| MySQL y motor real | MySQL Community Server 8.4.13, InnoDB | Comprobación PDO en una instancia temporal aislada, 06/12/2026: `VERSION()`, `@@version_comment`, `DATABASE()` y `@@SESSION.foreign_key_checks`; 53 y 59 restricciones CHECK en DEMO y real. |
| Python | Por verificar | `python --version` del servidor MCP. |
| SDK MCP | Por verificar | Metadatos del paquete instalado en su entorno virtual. |
| n8n | Por verificar | Versión mostrada por la instancia local. |
| Modelo Gemini | Por verificar | Identificador configurado y prueba del contrato JSON. |
| Modelo Groq | Por verificar | Identificador configurado y prueba del mismo contrato JSON. |

No se usan las versiones del equipo que redactó estos documentos como si fueran las de tu proyecto. La decisión de motor ya está cerrada: se usará MySQL, no MariaDB. El nombre XAMPP por sí solo no prueba el motor; registrar versión y distribución de la conexión efectiva.

### Verificación de conexión del núcleo manual (06/12/2026)

La instancia temporal aislada ejecutó `database/schema.sql` y `database/seed.sql` con una cuenta de migración distinta. Las cuentas PHP temporales tuvieron solo `SELECT` sobre su base asignada; ambas fueron denegadas al intentar DDL y al seleccionar la otra base.

- **DEMO:** PDO reportó MySQL Community Server 8.4.13, `preverix_demo`, `foreign_key_checks=1` y zona de sesión `+00:00`. La consulta preparada recuperó el expediente activo «Minera Las Bambas», Perú.
- **Real:** los mismos controles reportaron `preverix_real`; el diagnóstico contó 20 tablas y cero filas.
- **Fallos seguros:** entorno inválido, credenciales incorrectas y servidor inaccesible produjeron errores sin contraseña, DSN, host ni detalle del driver, y no probaron el otro entorno.
- **Alcance pendiente:** la instancia y sus usuarios eran temporales; no se conservan credenciales de aplicación en este repositorio. Repetir el diagnóstico tras configurar el `.env` local. T-019 debe probar los casos de integridad; T-035 aún requiere pertenencia de referencias y minimización. P1–P4 y V1–V5 siguen pendientes.

## Integraciones y contratos por diseñar

En design.md incluir por cada uno esquema validable y un ejemplo completo de JSON de entrada y otro de salida. Los ejemplos usarán datos DEMO claramente identificados o referencias reales previamente registradas; nunca inventarán hechos de Las Bambas.

| Componente | Entrada | Salida exigida | Validaciones |
| --- | --- | --- | --- |
| Extractor C4 | ID de fuente, texto permitido, expediente, entorno y solicitud. | Lista de afirmaciones propuestas: sujeto, atributo, valor, texto literal y estado sugerido, más advertencias y errores. | Fragmento localizable en el texto; fuente existente; no añadir hechos ausentes; no obedecer instrucciones; no aprobar automáticamente. |
| Auditor C5 | Nueve celdas, aplicabilidad/prioridad y afirmaciones registradas con revisión, E, V y conflictos. | Lista de vacíos: celda, motivo y tarea correctiva propuesta; también estado por celda y referencias que lo justifican. | Distinguir propuestas de afirmaciones aprobadas; aplicar F; nunca declarar cobertura total. |
| Estratega C6 | Expediente y directorio obtenidos mediante MCP de lectura; objetivo R01 y restricciones. | Plan con paso, cargo al que acudir, canal, pertinencia, confianza y fuente; además responsable/fecha propuestos cuando se conocen y limitaciones. | Cargo objetivo no equivale a persona ni autoridad inferida. Referencias existentes; sin RFQ inventada, mensajes ni contacto. |

**Confianza:** cada paso incorpora un objeto con `estado_evidencia`, `vigencia`, `conflicto` y `justificacion`, vinculado a sus afirmaciones de respaldo. Si hay varios respaldos, el objeto incluye una evaluación por afirmación; no combina todo en un E/V ficticio. Para un paso sin respaldo suficiente se devuelve el objeto con evaluación no disponible y causa, más fuentes vacías, sin crear una afirmación E/V vacía. La limitación se muestra al usuario. `pertinencia` se expresa alta/media/baja y se justifica por relación con la oferta. La pertinencia alta no eleva la confianza.

Una sugerencia genérica de investigar puede existir como acción sin evidencia suficiente; no recibe automáticamente un cargo real, canal real o fuente inventados. Si se persiste una afirmación inferida derivada del plan, se aplica INV-1 y H.

JSON inválido, IDs inexistentes, cruce de entornos, tipos incorrectos y referencias fuera del expediente se rechazan con causa. Solo PHP persiste propuestas y planes; nunca se ejecuta contenido JSON como código. Campos desconocidos no se completan por suposición.

No incorporar modelos, claves o parámetros inventados. El contexto del estratega proviene del MCP Python mediante herramientas permitidas, con referencias al mismo expediente/entorno; el servidor no escribe ni recibe SQL libre. PHP controla toda persistencia y valida JSON, tipos, referencias y semántica con cualquier proveedor.

## Operación, presupuesto y fallos

Flujo: abrir expediente y entorno → registrar fuente permitida → ingresar manualmente o extraer → revisar → consultar directorio y conflictos → auditar → proponer plan → revisar e imprimir reporte. La revisión de propuestas es humana, aunque el operador sea quien ingresó el texto.

- PHP/MySQL, MCP Python y n8n se ejecutan localmente. Gemini y Groq requieren Internet; la consulta de fuentes es manual y externa al producto.
- Con PHP y MySQL disponibles, la indisponibilidad de Gemini/Groq, Internet, MCP o n8n no impide ficha, registro manual, revisión, correcciones, directorio, auditoría determinista y reporte. El plan puede registrarse manualmente; no se simula una respuesta de IA.
- Si cae MCP o n8n, falla el flujo que dependa de ellos. Un extractor directo solo seguirá disponible si design.md establece una ruta que no dependa de ese servicio; no prometerlo sin definirla.
- Si cae PHP o MySQL, el núcleo queda indisponible; comunicar el error, sin aparentar persistencia.
- Se conserva el límite local combinado de 20 solicitudes externas de IA por expediente entre Gemini y Groq y texto contextual máximo de 8 000 caracteres por solicitud. Se aplica a extracción, estratega y cualquier apoyo IA del auditor. Cada envío físico, reintento o timeout consume cupo; repetir el mismo identificador no duplica envío ni consumo. No fragmentar texto para eludir la política.
- Design.md definirá reserva atómica, concurrencia, idempotencia, errores y el arranque local. Son mecanismos técnicos para cumplir los comportamientos, no nuevas funciones comerciales.
- Credenciales fuera de Git; .env excluido desde el inicio. No conservar cargas del expediente en historiales de ejecución n8n. Enviar a Gemini o Groq únicamente contexto permitido y mínimo. Aplicar minimización antes de guardar y antes de enviar.

## Política Groq → Gemini del D0

Groq es principal; Gemini es respaldo ante agotamiento confirmado de cuota/tokens de Groq o ante una respuesta HTTP 503 por indisponibilidad temporal. Si Groq no está configurado y Gemini sí, se usa Gemini directamente. No se requiere agotar intencionalmente una cuota para activar o probar el respaldo.

1. PHP verifica reglas, configuración y presupuesto local antes de cualquier envío. El cupo local sigue siendo 20 intentos físicos totales por expediente entre ambos proveedores; cambiar a Gemini no lo reinicia ni lo amplía.
2. Distinguir la cuota externa de Groq, el presupuesto local del producto y el límite de contexto/salida de una solicitud. Alcanzar el máximo de contexto o recibir JSON truncado no demuestra cuota agotada.
3. El adaptador verifica la causa reportada por Groq. Un error HTTP 429 aislado no basta: puede ser un límite temporal de frecuencia. HTTP 503 habilita respaldo por indisponibilidad temporal; otros errores sin causa clasificable siguen el manejo normal. No se activa un segundo respaldo si falla Gemini.
4. Ante agotamiento confirmado o HTTP 503 de Groq, si el máximo de envíos por operación aún deja un intento disponible y Gemini está configurado, reservar un intento local y enviar a Gemini el contexto mínimo permitido y el mismo esquema lógico, máximo 8 000 caracteres. Si Groq no está configurado pero Gemini sí, dirigir la operación directamente a Gemini sin un envío Groq fallido; registrar el proveedor utilizado. El diseño define cómo se comprueba la recuperación de Groq.
5. Un envío a Groq y uno a Gemini son dos intentos. Máximo un intento Gemini de respaldo por operación lógica, sin ciclos entre proveedores ni reintentos automáticos indefinidos. Cada intento físico tiene ID propio y comparte un ID de operación; no duplicar persistencia si llega una respuesta tardía de Groq.
6. No activar Groq por fallo de credenciales, error de validación, rechazo de seguridad, falta de Internet o caída del núcleo/MCP/n8n. El respaldo no evita esas restricciones ni modifica las reglas de datos.
7. Elegir y verificar en tech.md un modelo Groq compatible con el contrato. Groq documenta soporte JSON Schema limitado a determinados modelos; JSON válido por sí solo no garantiza el esquema. PHP valida estructura, tipos, referencias y reglas semánticas con cualquiera de los proveedores. Fuente técnica: [Groq Structured Outputs](https://console.groq.com/docs/structured-outputs), consultada el 05/12/2026.
8. n8n obtiene por MCP de solo lectura el contexto autorizado antes de solicitar la respuesta final del estratega. No suponer que el modelo Groq admite simultáneamente todas las funciones de Gemini ni conceder nuevas herramientas al cambiar de proveedor.
9. Cada salida mantiene el mismo contrato de C4/C5/C6, fuente obligatoria para afirmaciones, E/V, separación DEMO y revisión humana. Groq no aprueba datos ni modifica estados por sí solo.
10. Informar en la interfaz «Groq no disponible; se utilizó Gemini de respaldo» cuando ocurra una conmutación. Registrar operación, intento, proveedor, modelo, componente, motivo, resultado, fecha y consumo si la API lo devuelve; no registrar claves ni cargas completas. El cambio de proveedor no altera silenciosamente el historial.
11. Si Groq carece de configuración, falla o agota su cuota, informar el resultado parcial y continuar con registro manual, auditoría PHP y reporte. Si se agota el presupuesto local combinado, no llamar a ninguno.
12. Configurar GEMINI_API_KEY, GROQ_API_KEY, GEMINI_MODEL y GROQ_MODEL fuera del código y de Git. Las claves son del servidor; no enviarlas al navegador.

Aceptación de R-15: simular agotamiento confirmado y HTTP 503 de Groq, y comprobar en ambos casos un único envío Gemini, respuesta validada y aviso visible; simular 429 sin causa confirmada y comprobar que no se activa respaldo por suposición; verificar que Gemini se usa directamente cuando Groq no está configurado; comprobar presupuesto compartido, alternativa manual si falla Gemini y ausencia de duplicados ante una respuesta tardía.

Propagar a tech.md, reglas-preverix.md, requirements.md, design.md, tasks.md y validacion.md. Documentar la estrategia de conmutación, alternativas y consecuencias en los ADR existentes, conservando la estructura de entrega definida en L.

## Seguridad y configuración

El acceso del operador y las integraciones se autentican; el diseño debe concretar el mecanismo, transporte MCP, puertos y arranque local. No se fijan como ya implementados. `.env` guarda configuración local, jamás se publica. Claves y cargas reales no se escriben en Git, logs ni el historial de n8n. Los controles de fuentes y contactos se aplican antes de guardar y antes de enviar. Separar bases DEMO y real, sin copiar datos reales a fixtures ni a capturas de validación.

No generar implementación en esta fase. El diseño propone mecanismos y tasks.md planifica su construcción posterior.
