# ADR-001 — Fuente obligatoria en PHP y MySQL

Fecha: 05/12/2026  
Estado: decisión de diseño propuesta para incorporar a la especificación.  
Proyecto: PREVERIX PMV, proveedor FRP/PRFV → Las Bambas.  
Ubicación: `docs/adr/ADR-001-fuente-obligatoria.md`.

## 1. Contexto

PREVERIX organiza evidencia para identificar cargos y canales pertinentes (R00) y proponer pasos hacia una RFQ externa (R01). No puede guardar hechos sin respaldo ni convertir inferencias en hechos. El Documento 2, secciones 3.2 y 6, exige INV-1 y permite decidir en qué capa se hace cumplir.

El D0_PREVERIX.md, secciones E y H, exige fuente desde que se guarda una afirmación, incluso si sigue propuesta. Admite respaldos múltiples, testimonios E7 separados y afirmaciones inferidas E5 con fuentes de base y justificación. Una acción genérica de investigar puede existir sin respaldo suficiente; no es una afirmación ni habilita inventar cargo, canal o fuente.

Una FK comprueba existencia, pero no demuestra que la fuente respalde el valor ni que sea oficial y permitida. Validar únicamente al imprimir un reporte dejaría afirmaciones huérfanas dentro del sistema. Extractor, ingreso manual y proveedores de IA deben cumplir la misma regla.

## 2. Decisión

### 2.1 Aplicar INV-1 en las dos capas

PHP será la única vía de escritura de negocio. Antes de persistir una afirmación validará:

- Fuente registrada existente, del mismo expediente y entorno; fragmento o respaldo identificable obligatorio.
- Para hechos reales sujetos a la regla de datos: fuente oficial pública del cliente, fragmento y fecha de consulta. Testimonio E7 no sustituye ese respaldo.
- Para propuestas del extractor: fragmento literal localizable en el texto permitido, sin atributos inventados; revisión inicial `propuesto`.
- Para inferencias E5: fuentes y afirmaciones de base existentes, con razonamiento explícito; la conclusión inferida no tiene que ser una cita literal, pero nunca se muestra como hecho.
- Para testimonio E7: fuente de tipo testimonio con autor y fecha; separado de evidencia pública. Aprobar una extracción no equivale a atestiguar su contenido.
- Ausencia de contactos prohibidos, redes sociales y cruces DEMO/real; catálogo E/V y fechas según el D0.

MySQL impedirá afirmaciones sin fuente mediante `fuente_principal_id NOT NULL`, una FK a Fuente y rechazo de un respaldo principal vacío. La relación AfirmacionFuente permitirá respaldos adicionales, con referencias íntegras. Su diseño físico final debe asegurar que la principal también pertenezca al expediente y tenga asociación consistente; no basta una tabla intermedia que permita cero filas.

La selección de una fuente principal no determina por sí sola E ni V. PHP evaluará todos los respaldos pertinentes con la precedencia de H: E5 por naturaleza; E6 ante conflicto/insuficiencia; E1 si existe respaldo oficial suficiente; y el resto según sus condiciones. La corroboración adicional no desplaza E1 cuando corresponde al caso.

### 2.2 Persistencia atómica y acceso restringido

La operación guardará versión, respaldo principal, asociaciones y revisión en una transacción. Si falla una condición, no quedará una afirmación parcial. Una fuente permitida guardada previamente puede permanecer aunque falle la extracción. Se bloqueará el borrado de fuentes referenciadas y se conservarán sus versiones o capturas permitidas para no alterar retrospectivamente el respaldo.

El rol MySQL de escritura se restringirá a operaciones controladas; MCP solo leerá a través de consultas delimitadas. n8n y los modelos no tendrán credenciales de escritura directa. Las comprobaciones entre tablas que no cubra una FK simple se incorporarán al mecanismo de escritura y se probarán; no se presume que un CHECK puede resolver todas las relaciones.

### 2.3 Acciones sin evidencia suficiente

Una acción como «investigar canal oficial» podrá guardarse con limitación explícita y cargo/canal desconocidos. No se creará una afirmación para esa acción ni se inventará una fuente. Si posteriormente contiene una afirmación factual o inferida persistida, esta deberá satisfacer INV-1 y enlazarse a evidencia.

### 2.4 Proveedores de IA y alcance de la decisión

Gemini permanece como proveedor obligatorio del Documento 2. El respaldo Groq definido por el equipo en K.6 del D0 no altera el control: cualquiera de sus salidas pasa por los mismos validadores PHP y la misma transacción, sin autoaprobación.

Groq es el proveedor principal y Gemini el respaldo ante agotamiento confirmado de cuota/tokens o una respuesta HTTP 503 de Groq. Se permite máximo un intento Gemini de respaldo por operación, bajo el presupuesto local combinado de 20 envíos físicos. Si Groq no está configurado, Gemini se usa directamente. Un 429 sin causa confirmada, JSON inválido, credenciales inválidas o una instrucción maliciosa no activan respaldo por sí solos. Repetir el mismo identificador de intento no produce otro envío ni otra reserva; un nuevo envío físico requiere nuevo intento y cupo. Sin cupo o si falla el respaldo, se informa parcialidad y continúa el trabajo manual. La conmutación tampoco puede producir persistencia duplicada por una respuesta tardía.

## 3. Alternativas descartadas

| Alternativa | Motivo de descarte en PREVERIX |
| --- | --- |
| Solo validación PHP | Una ruta defectuosa o futura importación podría dejar afirmaciones sin fuente en MySQL. |
| Solo FK y campos obligatorios | No detecta respaldo irrelevante, fuente prohibida, texto inventado, testimonio mal clasificado ni cruces de entorno. |
| Exigir fuente solo para reportes o aprobaciones | Incumple INV-1 desde el guardado de propuestas. |
| Solo relación N:M sin garantía de al menos una fuente | Una afirmación podría persistir con cero asociaciones después de un fallo. |
| Un mismo tratamiento para citas, inferencias y acciones | Rechazaría inferencias justificadas por no ser citas o permitiría convertir acciones sin respaldo en hechos. |
| Validar de forma diferente al cambiar a Groq | El proveedor no modifica las reglas de evidencia ni la aprobación humana. |

## 4. Consecuencias

Se previenen afirmaciones huérfanas y se unifica el control para ingreso manual, extractor y estratega. La base garantiza integridad mínima; la aplicación conserva las comprobaciones semánticas y la revisión humana. Esto no acredita la verdad del contenido, actualidad, autoridad de compra ni recepción de una RFQ.

El coste es mayor coordinación transaccional y mantenimiento de validadores. La redundancia controlada entre fuente principal y respaldos múltiples requiere pruebas de consistencia. Si PHP o MySQL caen, no se aparenta persistencia; si falla únicamente IA, MCP o n8n, se conservan registro manual, auditoría PHP y reporte con causa de parcialidad.

### Trazabilidad prevista

| Origen en D0 adjunto | Aplicación de esta decisión |
| --- | --- |
| R-01 / INV-1 | Fuente obligatoria para toda afirmación desde su registro. |
| R-04 | Independencia y respaldos múltiples; E1 puede conservar corroboración adicional. |
| R-05 / INV-5 | Inferencias E5 separadas; acción sin respaldo no es afirmación. |
| R-07 / INV-8 | Fuente oficial, minimización y aislamiento DEMO. |
| R-08 / INV-7 | Validación externa al modelo y revisión humana. |
| R-12 y R-15 | Propuestas revisables y contrato común Gemini/Groq. |

Elementos a materializar en design.md: Fuente, Afirmacion, AfirmacionFuente, servicio PHP de validación y transacción de guardado. Los nombres son propuestas de diseño; validacion.md deberá citar los nombres finales que efectivamente se incorporen al archivo.

Comprobaciones de implementación: sin fuente o con ID inexistente → cero inserciones; fuente ajena → rechazo; cita no localizable → lote rechazado; E5 sin bases → rechazo; acción genérica sin fuente → permitida solo como acción limitada; E7 sin autor/fecha → rechazo; salida de cualquier proveedor → mismos controles. No se presentan como pruebas ya ejecutadas.
