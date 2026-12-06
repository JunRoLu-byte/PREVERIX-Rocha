# Validación de PREVERIX PMV

Fecha de preparación inicial: 05/12/2026. Base actual: docs/D0.md, los cuatro archivos de steering y los tres archivos de la spec generados con Kiro (requirements.md, design.md y tasks.md), más las respuestas documentadas de las revisiones anteriores. Herramienta de esta revisión: ChatGPT. Estado: cinco correcciones de requisitos en C, tres de diseño en C.2 y tres del plan de tareas en C.3. Los tres archivos de la spec están presentes. La revisión del plan encuentra 57 tareas sin marcar y 107 criterios con cobertura asignada; persisten las precisiones externas enumeradas en C.3. Cierre de trazabilidad A/B y aceptación integral pendientes. No se acredita implementación ni pruebas de ejecución del producto.

## A. Del D0 a la especificación

| Requisito del D0 | Obligación | ID que se debe conservar en requirements.md | Estado de verificación |
| --- | --- | --- | --- |
| R-01 | Fuente obligatoria desde guardar la afirmación/propuesta. | R-01 | Pendiente de generar y verificar criterios. |
| R-02 | Cargo/persona/vínculo separados y título/idioma/traducción distintos. | R-02 | Pendiente de generar y verificar criterios. |
| R-03 | Nueve celdas, causas y tareas sin exhaustividad ni inexistencia. | R-03 | Pendiente de generar y verificar criterios. |
| R-04 | Corroboración con independencia revisada, sin copias. | R-04 | Pendiente de generar y verificar criterios. |
| R-05 | E5 y pertinencia separada de confianza. | R-05 | Pendiente de generar y verificar criterios. |
| R-06 | Fechas y tres vigencias conforme a la actualidad del atributo. | R-06 | Pendiente de generar y verificar criterios. |
| R-07 | Fuentes oficiales, DEMO- y minimización. | R-07 | Pendiente de generar y verificar criterios. |
| R-08 | Datos no confiables, validación JSON y revisión humana. | R-08 | Pendiente de generar y verificar criterios. |

Esta tabla conserva el mapeo inicial; sus estados pendientes corresponden a la preparación anterior y aún deben actualizarse mediante la revisión integral de los criterios reales. requirements.md ya existe y la sección C documenta la revisión específica de cinco correcciones. No renumerar por reutilizar el paquete de veinte requisitos de una revisión anterior: la base actual propone R-09-R-15 con significados propios.

## B. Trazabilidad de invariantes

Los ocho invariantes existen en reglas-preverix.md. El requisito y elemento de diseño siguientes son destinos exigidos, todavía no comprobados en archivos Specs. Completar las dos columnas de evidencia antes de declarar trazabilidad cerrada.

| Invariante | Requisito previsto del D0 | Criterio real de requirements.md | Elemento que debe existir en design.md | Verificación real |
| --- | --- | --- | --- | --- |
| INV-1 | R-01 | Pendiente | Fuente obligatoria, FK, fragmento y guardado PHP; ADR-001. | Pendiente |
| INV-2 | R-02 | Pendiente | Cargo: titulo_original, idioma y traduccion separados. | Pendiente |
| INV-3 | R-02 | Pendiente | Cargo, Persona y Vinculo distintos; cargo opcional. | Pendiente |
| INV-4 | R-06 | Pendiente | Fuente: fecha_consulta obligatoria y fecha_dato opcional. | Pendiente |
| INV-5 | R-05, R-06, R-09 | Pendiente | E1–E7, V1–V3 y salida E5 diferenciada. | Pendiente |
| INV-6 | R-11 | Pendiente | Versiones de ficha/afirmación, puntero único e historial; ADR-002. | Pendiente |
| INV-7 | R-08, R-14 | Pendiente | Validador y separación instrucciones/datos en extractor y agente. | Pendiente |
| INV-8 | R-07 | Pendiente | Persona con DEMO- y sin campos de contacto personal. | Pendiente |

Al cerrar esta tabla, cada celda citará ID de criterio y encabezado, entidad/campo o componente que efectivamente aparezca en design.md. Un nombre propuesto en ADR o steering no demuestra existencia en ese archivo. Exigir coincidencia de expediente y entorno en las referencias.

## C. Cinco correcciones a Kiro

Fecha de revisión documental: 05/12/2026. Se registran los cinco prompts facilitados en esta conversación y los resultados comprobados en [.kiro/specs/preverix-pmv/requirements.md](../.kiro/specs/preverix-pmv/requirements.md). El estado anterior corresponde al archivo leído durante la revisión previa de esta conversación. Los resultados siguientes resumen los criterios actuales; no son una transcripción de la respuesta de Kiro, cuyo texto pegado no figura en el mensaje recibido. La verificación acredita cambios documentales, no implementación ni pruebas de ejecución.

| Registro | Corrección | Evidencia actual en requirements.md | Resultado de la revisión |
| --- | --- | --- | --- |
| K-01 | No inferir vacancia por ausencia de titular. | R-02-CA01 y R-02-CA06. | Cambio solicitado observado. |
| K-02 | Diferenciar los estados de investigación y comprobar M7. | R-03-CA01 a R-03-CA09. | Estados y M7 explicitados; queda una precisión de precedencia señalada abajo. |
| K-03 | Aplicar precedencia antes de asignar E1. | R-04-CA03, R-04-CA05 y R-04-CA06. | Cambio solicitado observado. |
| K-04 | Mantener el plan manual ante fallos, sin añadir un estratega determinista. | R-14-CA07 y apartado de propuestas de ampliación pendientes. | Cambio solicitado observado; ampliación fuera del alcance aprobado. |
| K-05 | Separar clasificación, advertencias y autorización de publicación. | R-14-CA03 y R-14-CA09 a R-14-CA11. | Cambio solicitado observado. |

### K-01. Cargo sin titular no equivale a vacante

**Prompt enviado:**

> Revisa R-02-CA01 en .kiro/specs/preverix-pmv/requirements.md. Registrar un cargo sin persona asociada no demuestra que esté vacante. Sustituye “cargo vacante” por “titular no registrado”. Solo permite declarar una vacante cuando una fuente oficial respalde expresamente esa condición. Conserva INV-2 e INV-3 y los identificadores existentes. Modifica únicamente requirements.md y detente para revisión, sin generar diseño, tareas ni código.

**Motivo:** El criterio anterior exigía mostrar como “cargo vacante” cualquier cargo sin persona asociada. La ausencia de un titular registrado es un vacío de información y no prueba una vacante; se estaba introduciendo una afirmación sin respaldo.

**Lo generado y comprobado:** R-02-CA01 utiliza “titular no registrado” y prohíbe inferir vacancia. R-02-CA06 exige una fuente oficial del cliente que respalde expresamente una vacante y una afirmación documentada conforme a R-01. La trazabilidad de R-02 se amplió hasta CA06.

### K-02. Estados de investigación y aplicabilidad de M7

**Prompt enviado:**

> Corrige R-03 conforme a la sección F de docs/D0.md y a product.md. Establece criterios EARS diferenciados para “sin investigar”, “sin evidencia suficiente”, “en conflicto” y “con evidencia útil”. Una celda sin registros ni búsquedas anotadas debe quedar “sin investigar”. Para “con evidencia útil”, exige versión activa aprobada, pertinencia a familia/nivel, fuente oficial pública del cliente con fragmento, E1, V1 y ausencia de conflicto abierto. Conserva la precedencia establecida y aclara que E6 por insuficiencia no implica conflicto. Añade un criterio que compruebe M7 inicialmente aplicable, con prioridad baja y tareas de esa prioridad cuando correspondan. Conserva los identificadores existentes y actualiza la trazabilidad. Modifica únicamente requirements.md y detente para revisión.

**Motivo:** El anterior R-03-CA02 podía clasificar como “sin evidencia suficiente” una celda totalmente vacía. Tampoco se habían convertido todas las condiciones de evidencia útil ni la decisión M7 en criterios explícitos comprobables.

**Lo generado y comprobado:** R-03-CA01 establece un único estado y su precedencia; CA02 define “sin investigar”; CA03 define insuficiencia; CA04 distingue contradicción/ambigüedad de mera insuficiencia; CA05 enumera las condiciones conjuntas de evidencia útil; CA06 conserva el cálculo determinista PHP; CA07 mantiene M7 aplicable y de prioridad baja; CA08 conserva las celdas no aplicables con motivo; CA09 prohíbe conclusiones de inexistencia o exhaustividad. La trazabilidad de R-03 se amplió hasta CA09.

**Precisión pendiente de revisión:** CA03 y CA05 deben interpretarse bajo la precedencia de CA01. Conviene explicitar en sus condiciones que no haya conflicto abierto en la celda, para impedir que un registro útil o insuficiente desplace una contradicción presente en otro registro de esa misma celda. El cambio documental observado no equivale a una aprobación definitiva de toda la lógica del auditor.

**Seguimiento en diseño:** design.md §§1.1 y 4.4 desarrolla la precedencia a nivel de celda, comprobando conflictos antes de la utilidad. La observación anterior se conserva como antecedente; su tratamiento documental está presente en diseño, sin acreditar pruebas ejecutadas ni cierre integral de requisitos.

### K-03. Precedencia de evidencia antes de E1

**Prompt enviado:**

> Corrige R-04-CA03 para respetar la precedencia de evidencia definida en reglas-preverix.md. La existencia de una fuente oficial no debe asignar E1 automáticamente: las hipótesis o inferencias conservan E5; las afirmaciones factuales con contradicción, ambigüedad o respaldo insuficiente deben quedar E6 con motivo explícito. Asigna E1 solo cuando corresponda después de aplicar esa precedencia. Añade criterios comprobables para una afirmación factual con fuentes oficiales contradictorias y una inferencia basada en fuente oficial. Conserva los identificadores existentes. Modifica únicamente requirements.md y detente para revisión, sin generar diseño, tareas ni código.

**Motivo:** El anterior R-04-CA03 asignaba E1 por la sola presencia de una fuente oficial. Eso podía ocultar conflictos o convertir una inferencia en hecho confirmado, contradiciendo la selección de estados de reglas-preverix.md.

**Lo generado y comprobado:** R-04-CA03 condiciona E1 a que la afirmación sea factual, no tenga contradicción, ambigüedad ni respaldo insuficiente y cuente con fuente oficial. R-04-CA05 comprueba el caso de una afirmación factual contradictoria, que queda E6; R-04-CA06 conserva E5 para hipótesis o recomendaciones aun cuando citen fuentes oficiales. Se mantiene la corroboración adicional sin sustituir el respaldo oficial. La trazabilidad de R-04 se amplió hasta CA06.

### K-04. Continuidad manual del plan sin ampliar el alcance

**Prompt enviado:**

> Corrige R-14-CA07 conforme a tech.md y al D0. Elimina la obligación añadida de generar automáticamente un plan determinista en PHP cuando fallen MCP, n8n o la IA. Exige informar la causa y, con PHP/MySQL disponibles, permitir el registro manual del plan, la consulta de datos registrados, la auditoría determinista y el reporte. No simules respuestas de IA. Si consideras necesaria la generación determinista del plan, preséntala como propuesta de ampliación de alcance antes de incorporarla. Modifica únicamente requirements.md, conserva los identificadores y detente para revisión.

**Motivo:** El criterio anterior añadía un mecanismo automático de generación del plan en PHP. El D0 y tech.md garantizan auditoría determinista y registro manual del plan, pero no un estratega determinista alternativo.

**Lo generado y comprobado:** R-14-CA07 informa la causa del fallo y, con el núcleo disponible, permite registrar manualmente el plan, consultar expediente/directorio, ejecutar auditoría determinista y producir el reporte. Prohíbe generar un plan determinista sustituto o simular una respuesta de IA. La generación determinista del plan se registra aparte como propuesta de ampliación no incorporada, pendiente de decisión expresa del equipo.

### K-05. Clasificación y advertencias del reporte real

**Prompt enviado:**

> Corrige R-14-CA03 para separar la clasificación principal de las afirmaciones de sus advertencias de vigencia y limitaciones. Una afirmación E1 con V2 o V3 debe conservar su respaldo y mostrar claramente que no acredita actualidad. Evita que la regla de “exactamente una sección según E” impida mostrar advertencias asociadas. Aclara que E2, E3 o E4 no autorizan por sí solos publicar datos reales restringidos: estos requieren fuente oficial pública del cliente, revisión aprobada y versión activa. Mantén separados hechos, hipótesis E5, testimonios E7 y limitaciones E6, excluyendo DEMO del reporte real. Añade criterios EARS comprobables, conserva los identificadores y actualiza la trazabilidad. Modifica únicamente requirements.md y detente para revisión, sin generar diseño, tareas ni código.

**Motivo:** El criterio anterior agrupaba E1-E4 como hechos y exigía una única sección según E, mezclando clasificación de evidencia con advertencias de vigencia. Esto podía ocultar limitaciones de un E1 con V2/V3 o permitir interpretar E2-E4 como autorización suficiente para publicar datos reales restringidos.

**Lo generado y comprobado:** R-14-CA03 separa hechos factuales E1, hipótesis E5, testimonios E7 y limitaciones E6, manteniendo advertencias independientes. CA09 conserva respaldo y clasificación de afirmaciones V2/V3 con advertencia de que no acreditan actualidad. CA10 impide publicar como hechos reales los datos restringidos sustentados solo en E2/E3/E4 sin fuente oficial y exige revisión aprobada y versión activa. CA11 excluye datos DEMO del reporte real. La trazabilidad de R-14 se amplió hasta CA11.

### Decisiones de esta preparación, separadas de Kiro

| ID | Hallazgo o condición | Decisión aplicada |
| --- | --- | --- |
| P-01 | D0 F declara las nueve celdas aplicables, pero M7 tiene «No». | En product.md y D0.pdf se usa M7 «Sí», prioridad baja, conforme al texto general. No afirma existencia real y no modifica el archivo D0 original. |
| P-02 | E6 también representa insuficiencia; no todo E6 es conflicto. | El estado de celda examina el motivo: insuficiencia sola → «Sin evidencia suficiente»; contradicción/ambigüedad → «En conflicto». |
| P-03 | Documento 2 exige Gemini; D0 agrega Groq. | Se conserva la extensión explícita del equipo, separada del stack exigido; mismo contrato, límites y revisión, sin afirmar que el curso la exige. |
| P-04 | D0 amplio A–N y exigencia propia de PDF compacto A–G. | El PDF resume el núcleo en cuatro páginas A4, cuerpo 11; las reglas ampliadas se distribuyen en steering. |
| P-05 | No se conocen equipo, integrantes completos, versiones/modelos ni Specs finales. | Valores pendientes explícitos; no inventar identidad, entorno instalado, referencias ni resultados. |

## C.2. Tres correcciones al diseño generado por Kiro

Esta actualización conserva K-01 a K-05, correspondientes a requisitos, y agrega KD-01 a KD-03 para diseño, en orden de prioridad. Fuentes: los tres prompts de esta conversación, el archivo «Texto pegado(1).txt» aportado por el usuario (library_file_id: libfile_7a8b61063f848191b70a3d58c73bdcbf) y el [design.md actual](../.kiro/specs/preverix-pmv/design.md). El texto pegado contiene las intervenciones de Kiro correspondientes a las dos primeras correcciones; la tercera se contrasta con el diseño actual y su registro §13.3, sin atribuir al texto pegado una respuesta que no contiene. Se resumen cambios documentales observados: no se acredita implementación, ejecución de pruebas ni aprobación integral del diseño.

| Registro | Prioridad | Motivo principal | Evidencia del resultado |
| --- | --- | --- | --- |
| KD-01 | Crítica | Faltaban persistencia pre-aprobación, relaciones de integridad e historial reconstruible. | design.md §§3.1–3.3, 10 y 13.1. |
| KD-02 | Alta | Contratos incompletos y autorización/presupuesto de envíos sin cerrar. | design.md §§5–7 y 13.2; respuesta de Kiro en el texto pegado. |
| KD-03 | Alta y media | Vigencia con condiciones superpuestas, registro automático de acciones y referencias incompletas. | design.md §§4.2–4.3, 8.6 y 13.3. |

### KD-01. Propuestas, integridad e historial

**Prompt enviado:**

> Revisa y corrige únicamente `.kiro/specs/preverix-pmv/design.md`, tomando como base requirements.md, docs/D0.md, los cuatro archivos de steering y los dos ADR.
>
> Resuelve estos vacíos del modelo:
>
> - Define cómo se persisten las propuestas del extractor antes de aprobarlas, sin crear una afirmación, conforme a R-12-CA01. Incluye fuente obligatoria, fragmento, estado sugerido, procedencia, revisión e historial. La aprobación debe crear la afirmación de forma atómica y conservar su vínculo con la propuesta.
> - Resuelve la referencia polimórfica sujeto_tipo/sujeto_id mediante un mecanismo explícito de integridad. Completa la asociación celda–afirmación, los múltiples respaldos de acciones y el historial de acciones.
> - Garantiza que cada puntero de versión activa y cada referencia pertenezcan a la identidad, expediente y entorno correctos.
> - Define cómo conservar fuentes y respaldos históricos sin cambios retrospectivos. Identifica inequívocamente las evaluaciones E/V y la evaluación concreta citada por un plan o reporte. Distingue reevaluación temporal de corrección de contenido o clasificación.
>
> Actualiza el diagrama ER, las entidades, restricciones y trazabilidad. Indica qué garantiza la base de datos y qué valida PHP. No amplíes el alcance ni agregues complejidad innecesaria. Si detectas una contradicción que requiera cambiar requisitos o ADR, infórmala antes de modificarlos.
>
> No generes implementación, SQL ejecutable ni tasks.md. Resume los cambios y detente para revisión.

**Motivo:** El diseño inicial vinculaba las revisiones a una afirmación ya creada, aunque R-12-CA01 exige persistir propuestas sin crear afirmaciones. La FK del sujeto polimórfico no tenía un mecanismo concreto; faltaban estructuras para asociar celdas, respaldos múltiples e historial de acciones. Tampoco quedaba garantizada la reconstrucción de la evidencia cuando cambiasen las fuentes o hubiese varias evaluaciones E/V.

**Lo generado y comprobado:**

- §3.2 incorpora `propuesta` con fuente obligatoria, fragmento, estado sugerido, procedencia y vínculo con la versión creada al aprobar. Define una transacción de aprobación que conserva la propuesta y recalcula E/V en PHP.
- §§3.1–3.2 sustituyen la referencia de sujeto por FKs explícitas y regla de un único sujeto. Añaden `afirmacion_celda`, `accion_respaldo`, `accion_historial` y `reporte` con evaluaciones citadas.
- §3.3.2 describe la pertenencia del puntero activo a su identidad y la coincidencia de expediente/entorno en referencias. §3.3.6 separa garantías de persistencia de validaciones PHP.
- §§3.3.3–3.3.5 identifican las evaluaciones citadas, distinguen reevaluación temporal de corrección y establecen conservación de fuentes y respaldos históricos.
- §§10 y 13.1 recogen trazabilidad y registro de cambios del modelo.

**Estado:** Cambios documentales presentes. Su cumplimiento efectivo depende de la futura implementación y comprobación de las restricciones y transacciones; no se presenta como integridad ya probada.

### KD-02. Contratos, integraciones y presupuesto

**Prompt enviado:**

> Sobre el design.md actualizado, corrige los contratos C4/C5/C6 y el flujo de autorización PHP–n8n, respetando requirements.md y tech.md.
>
> - Incluye esquemas JSON validables de entrada y salida: campos obligatorios, tipos, enumeraciones, nulabilidad, límites y política de campos adicionales. Distingue validaciones estructurales de las comprobaciones semánticas realizadas por PHP.
> - Añade ejemplos completos y coherentes de entrada, salida y error. C5 debe incluir las nueve celdas M1–M9. En C6, toda referencia devuelta debe existir en el contexto autorizado de entrada. Unifica los identificadores de operación, expediente y entorno.
> - Define cómo n8n obtiene autorización de PHP para cada envío físico, incluido Groq, y cómo comunica agotamiento confirmado, resultados y fallos. Especifica autenticación, mensajes y estados del intercambio.
> - Separa reserva y consumo del presupuesto. Define qué sucede si falla MCP antes del envío, si una reserva queda abandonada o si no puede confirmarse si el proveedor recibió la solicitud. Evita liberar cupos o reenviar de manera que se supere el límite de 20 intentos.
> - Completa idempotencia, concurrencia, respuestas tardías y persistencia única. Mantén Gemini principal y máximo un intento Groq por operación lógica, exclusivamente según tech.md.
> - Concreta cómo n8n se conecta al transporte MCP elegido. Si su compatibilidad no está verificada, declárala pendiente sin afirmar que funciona.
>
> Conserva el límite de 8 000 caracteres y la validación y escritura exclusivas de PHP. Modifica solo design.md; no generes código de implementación, workflows importables ni tasks.md. Resume los cambios y detente para revisión.

**Motivo:** Los ejemplos iniciales no definían completamente los contratos; C5 ilustraba solo tres celdas y C6 citaba referencias ausentes de su entrada. La coordinación no cerraba la autorización de cada envío ni del respaldo Groq, y podía consumir presupuesto antes de conocer si MCP había fallado. Faltaba distinguir reserva, envío incierto y consumo irreversible, además de verificar la compatibilidad n8n–MCP.

**Lo generado y comprobado:**

- §5.0 unifica identificadores y envolvente, cierra la política de campos adicionales y separa validación estructural de comprobaciones semánticas PHP.
- §§5.1–5.3 amplían las especificaciones de campos y ejemplos DEMO de C4/C5/C6. C5 muestra M1–M9 y un subcontrato de apoyo IA; C6 define `REFERENCIA_FUERA_CONTEXTO` para respaldos no presentes en la entrada autorizada.
- §6.2 define `autorizacion_envio` de un solo uso, TTL de 120 segundos, autenticación de webhook/callback, `prompt_hash` y secuencia de autorización por intento. El orden coloca la consulta MCP antes de reservar presupuesto. PHP decide el respaldo y conserva validación y escritura exclusivas.
- §7.2 separa `intentos_reservados` e `intentos_consumidos` con tope conjunto de 20. Describe anulación segura pre-envío, consumo al iniciarlo, recepción incierta sin reenvío del mismo intento, concurrencia, respuesta tardía y caso 19+1 sin cupo para Groq.
- §6.2.5 y §12 dejan pendiente la compatibilidad del cliente MCP de n8n con stdio. La alternativa de transporte se plantea sujeta a decisión, sin presentarla como verificada.
- §13.2 registra la revisión. El resumen de Kiro en el texto pegado coincide con estos cambios generales; declara ausencia de implementación, workflows importables y tasks.md.

**Estado:** Cambios documentales presentes. La descripción tabular de campos no acredita por sí sola que exista un JSON Schema ejecutable ni que ejemplos y contratos hayan pasado un validador. Autenticación, TTL, límite combinado, idempotencia y compatibilidad MCP requieren comprobación posterior.

### KD-03. Vigencia, revisión humana y coherencia final

**Prompt facilitado en esta conversación:**

> Revisa el design.md resultante y corrige las reglas de vigencia, el registro de acciones y la coherencia documental.
>
> - Reescribe POL-VIG-01 como una decisión ordenada, sin condiciones superpuestas, conforme al D0 y reglas-preverix.md. Explicita la precedencia de cese documentado, antigüedad, conflicto y ausencia de respaldo temporal. Distingue fecha efectiva, fecha del documento y fecha de consulta.
> - Incluye casos verificables para exactamente 12 y 24 meses, más de 24 meses, conflicto, cese documentado y fecha del documento que sí o no respalda actualidad. Corrige el ejemplo de publicación en 2026 sobre vínculo de 2023: si la fecha efectiva documentada supera 24 meses corresponde V3; no asignes V2 automáticamente.
> - Separa la respuesta sugerida del estratega de las acciones registradas en el expediente. Define la intervención expresa del operador para incorporar acciones y actualizar sus estados. Guardar una respuesta sugerida no debe registrar automáticamente acciones, conforme a R-14-CA02.
> - Incluye la configuración completa M1–M9, restaurando M6 con prioridad alta y manteniendo M7 aplicable con prioridad baja.
> - Revisa numeración, referencias internas, diagramas, contratos y trazabilidad. Cada referencia debe apuntar a un elemento realmente definido. Mantén MariaDB/MySQL como decisión pendiente sin asumir equivalencia ni cambiar el stack.
>
> Modifica únicamente design.md. No alteres requisitos, steering o ADR sin informar previamente una contradicción. No generes tareas ni implementación. Finaliza con una tabla de correcciones realizadas, evidencia dentro del diseño y pendientes reales; detente para revisión.

**Motivo:** El cálculo inicial de V tenía condiciones solapadas y el ejemplo de vínculo documentado en 2023 podía terminar en V2 pese a superar 24 meses. El flujo del estratega incorporaba acciones automáticamente, contradiciendo su registro manual. La matriz omitía M6 en el resumen de prioridades y varias referencias apuntaban a secciones equivocadas.

**Lo generado y comprobado en el archivo actual:**

- §4.2 diferencia los roles de consulta, documento y fecha efectiva. §4.2.1 establece una decisión ordenada de cinco reglas; §4.2.2 presenta nueve casos C1–C9; §4.2.3 distingue el vínculo con fecha efectiva documentada en 2023 del caso sin fecha efectiva o sin respaldo de actualidad.
- §3.2 define `plan_sugerido` separado de `accion`. §8.6 distingue Panel A (respuesta sugerida) de Panel B (acciones del expediente); guardar o visualizar el plan no crea acciones. La incorporación exige el gesto expreso del operador.
- §4.3 contiene M1–M9: M6 conserva prioridad alta; M7 es aplicable y de prioridad baja. El registro §13.3 indica que estos valores ya estaban presentes al iniciar esa iteración; no se atribuye su incorporación específicamente al tercer prompt.
- §13.3 registra ajustes de referencias, reglas, ejemplos y paneles, junto con pendientes reales. La sección §12 conserva sin resolver la diferencia MariaDB/MySQL y la verificación de versiones, modelos y transporte MCP.

**Estado:** Resultado contrastado con design.md y su registro §13.3; no se dispone de una respuesta conversacional del tercer prompt en el texto pegado leído. Los casos son escenarios previstos, no pruebas ejecutadas. Queda pendiente la revisión integral de consistencia de las nuevas reglas y contratos antes de aprobar diseño.

### Alcance de esta actualización de validación

Solo se modifica este documento. Se conservan los cinco registros de requisitos y se agregan los tres de diseño. Los registros §§13.1–13.3 de design.md se usan como evidencia documental y se contrastan con sus secciones correspondientes, no como certificación de funcionamiento. Las tablas A/B continúan pendientes de cierre integral; documentar estas correcciones no completa por sí solo toda la trazabilidad.

## C.3. Tres correcciones al plan de tareas generado por Kiro

Se agregan KT-01 a KT-03, conservando K-01 a K-05 y KD-01 a KD-03. Fuente de los prompts: esta conversación. Evidencia del resultado: [tasks.md actual](../.kiro/specs/preverix-pmv/tasks.md), contrastado con los criterios de requirements.md y las referencias del diseño. Los resultados son resúmenes documentales del archivo disponible, no citas de una respuesta conversacional adicional de Kiro. No se ejecutó ninguna tarea del plan ni se comprobó el producto.

| Registro | Prioridad | Motivo | Resultado observado |
| --- | --- | --- | --- |
| KT-01 | Crítica | Ciclo funcional E/V, FKs a tablas futuras, campo omitido y comprobaciones programadas antes de sus prerrequisitos. | Evaluador previo, cierre de FKs en T-019, campo `valor` incluido y dependencias reorganizadas. |
| KT-02 | Alta | Rechazo parcial incompatible, bloqueos excesivos y liberación de reservas sin suficiente precisión. | Rechazo íntegro, configuración separada, cierre verificable del transporte y transición atómica de reservas. |
| KT-03 | Media | Desconocidos almacenados como texto, error sobre CHECK y cobertura solo por requisito. | NULL conservado, soporte CHECK corregido con fuentes oficiales y matriz de 107 criterios más ocho invariantes. Persisten precisiones externas explícitas. |

### KT-01. Dependencias y creación del esquema

**Prompt enviado:**

> Corrige únicamente `.kiro/specs/preverix-pmv/tasks.md`, tomando como base requirements.md y design.md actualizados.
>
> - Elimina la dependencia circular funcional: T-023 utiliza el evaluador E/V de T-030, pero T-030 depende de T-023 y T-024. Planifica primero el evaluador y sus comprobaciones con datos DEMO; después intégralo al registro y las correcciones.
> - Resuelve las referencias circulares del esquema: T-015 referencia `propuesta`, creada en T-017, que depende de T-015. Planifica primero tablas y después las restricciones necesarias para cerrar esas relaciones, conservando la integridad.
> - Añade `afirmacion_version.valor`, omitido en T-015, y verifica que las tareas contemplen todos los campos y restricciones del diseño.
> - Corrige las dependencias de T-070 y T-072 para que sus comprobaciones comiencen después de completar las funciones que evalúan, incluidas T-047 y T-052.
> - Coloca T-060 antes de T-052; actualmente están en la misma oleada pese a existir dependencia.
>
> Revisa dependencias explícitas e implícitas. Actualiza conjuntamente las tareas, el grafo Mermaid y las oleadas. Verifica documentalmente que no existan ciclos y que ninguna tarea esté programada antes que sus dependencias.
>
> Conserva los identificadores existentes cuando sea posible; cualquier tarea nueva tendrá un identificador nuevo. Modifica solo tasks.md, mantén todas las casillas sin marcar y no ejecutes tareas ni generes implementación. Resume los cambios y detente para revisión.

**Motivo:** El plan inicial exigía usar E/V antes de construir el evaluador y cerrar FKs antes de que existieran las tablas referenciadas. Omitía el valor de la afirmación versionada. La verificación integrada dependía solo del reporte, y T-052 compartía oleada con su prerrequisito T-060.

**Lo generado y comprobado:**

- T-030 depende únicamente del inventario PHP T-001 y define comprobaciones DEMO del evaluador sin registro, correcciones ni integraciones. T-023 y T-024 lo consumen después.
- T-015 incluye `valor` obligatorio; T-019 concentra el cierre de FKs diferidas, integridad y permisos una vez creadas las tablas necesarias. Las funciones consumidoras dependen de ese cierre.
- T-052 depende de T-060, además de calificación C6, respaldo, coordinación, presupuesto, continuidad y persistencia del plan sugerido.
- T-072 depende de los recorridos e integraciones que verifica, incluidos T-047, T-048 y T-052. T-070 depende de la integración C6, incorporación de acciones y verificación de continuidad.
- El archivo contiene un grafo y oleadas actualizados. Una comprobación documental de las listas de dependencias de las 57 tareas permitió ordenarlas sin ciclos ni referencias que impidieran completar el orden. Esto comprueba las dependencias declaradas, no la ejecución ni la suficiencia de todas las dependencias implícitas.

**Estado:** Cambios solicitados presentes documentalmente. La aceptación del esquema y sus restricciones sigue condicionada al motor autorizado y a futuras comprobaciones.

### KT-02. Rechazo del extractor, bloqueos y presupuesto

**Prompt enviado:**

> Sobre el tasks.md actualizado, corrige las políticas operativas y los bloqueos, contrastando requirements.md, design.md y tech.md.
>
> - Corrige T-041: elimina la aceptación parcial de propuestas cuando una salida incumple el contrato. Conforme a R-12-CA06, planifica el rechazo íntegro de la salida, sin crear propuestas. Sincroniza comprobaciones y criterios de cierre. Si design.md mantiene una política incompatible, identifícala sin modificarlo ni cambiar requisitos silenciosamente.
> - Separa configuración básica de PHP/base de datos de credenciales y modelos IA. T-011 no debe exigir T-004 para construir autenticación y registro manual.
> - Limita los bloqueos de Python, SDK MCP, n8n y modelos a las tareas que realmente dependen de ellos. Separa validación local de contratos de pruebas reales con proveedores.
> - Completa el cierre de BLQ-03: registrar una alternativa de transporte pendiente no desbloquea la integración. Incluye decisión y comprobación verificable del transporte antes de declarar resuelto el bloqueo.
> - Precisa T-053: una reserva solo puede liberarse si se confirma que no comenzó ningún envío. Define una transición atómica que evite carreras entre expiración y autorización. Los intentos en vuelo o con recepción incierta conservan su consumo y no se reenvían con el mismo identificador.
>
> Mantén Gemini principal, Groq únicamente según tech.md, máximo 20 intentos físicos combinados y contexto máximo de 8 000 caracteres. Actualiza las dependencias, bloqueos, grafo y oleadas afectados.
>
> Modifica únicamente tasks.md. Conserva todas las casillas sin marcar; no instales, pruebes el producto, llames proveedores ni generes implementación. Resume los cambios y contradicciones pendientes y detente para revisión.

**Motivo:** T-041 mezclaba rechazo parcial y cero propuestas ante salida inválida. T-011 y BLQ-02 hacían depender el núcleo manual de servicios externos. T-003 podía terminar sin resolver el transporte y T-053 no explicitaba suficientemente la condición de no envío para liberar cupo.

**Lo generado y comprobado:**

- T-041 y T-042 exigen cero propuestas nuevas ante salida inválida, incluido lote mixto; un guardado fallido revierte todo el lote. La evidencia de rechazo se mantiene restringida y separada de registros operativos.
- T-011 es configuración básica independiente de modelos y claves externas; T-006 separa MCP/n8n y T-007 separa credenciales y modelos candidatos IA. T-004, T-008 y T-009 califican proveedores por componente sin bloquear la construcción del núcleo manual.
- T-041 y T-060 son validaciones locales; T-048 y T-052 cubren recorridos reales separados. T-046 prevé apoyo C5 con respuestas DEMO y T-009 su habilitación real cuando corresponda.
- T-003 requiere decisión y evidencia de arranque, autenticación, lectura DEMO y denegación sin token sobre el transporte objetivo. Una alternativa pendiente o una prueba fallida mantienen BLQ-03 abierto.
- T-053 especifica la competencia atómica entre inicio y anulación: si gana la anulación, libera solo reserva sin consumo; si gana el inicio, consume una vez y bloquea la anulación. En vuelo o recepción incierta mantienen consumo y no reenvían el mismo ID. Incluye 19+1, concurrencia y respuestas tardías.

**Estado:** Resultados observados en tareas y condiciones de cierre. El apartado final de tasks.md registra que el diseño ya contempla rechazo íntegro; esto describe su estado actual, sin atribuir aquí modificaciones a otros archivos. La compatibilidad efectiva de integraciones y los escenarios de presupuesto no están probados por esta revisión.

### KT-03. Precisión técnica, trazabilidad y cierre documental

**Prompt enviado:**

> Revisa el tasks.md resultante y completa estas correcciones:
>
> - Corrige T-021: conserva NULL para los datos desconocidos cuando así lo establece design.md y muestra “desconocido” en la interfaz, sin imponer esa cadena como dato almacenado.
> - Revisa T-005 y BLQ-01: elimina la afirmación general de que MariaDB 10.4 carece de CHECK. Verifica el soporte y sus condiciones mediante documentación oficial y cita la fuente. Mantén pendiente la decisión MySQL/MariaDB; esta corrección no autoriza sustituir el motor exigido. Identifica las secciones incorrectas de design.md sin modificarlas.
> - Completa una matriz por cada criterio de aceptación existente: criterio → tarea de implementación → tarea o comprobación de verificación. Incluye también INV-1 a INV-8. No presentes los doce escenarios de T-070 como cobertura completa de todos los criterios.
> - Reutiliza comprobaciones existentes cuando cubran varios criterios y señala cualquier criterio sin cobertura. No marques como opcionales las comprobaciones necesarias para aceptar requisitos o invariantes.
> - Comprueba que cada tarea tenga entregable, dependencias, bloqueos, referencias exactas al diseño y condición observable de cierre. Revisa nuevamente la consistencia entre tareas, grafo y oleadas.
>
> Finaliza con una tabla de correcciones realizadas, criterios pendientes de cobertura y contradicciones que permanezcan en otros documentos. No declares resuelto lo que siga pendiente fuera de tasks.md.
>
> Modifica solo tasks.md, conserva todas las casillas sin marcar y no ejecutes tareas, pruebas del producto, instalaciones ni llamadas a proveedores. No generes código, SQL ejecutable ni workflows. Detente para revisión.

**Motivo:** T-021 cambiaba la convención de almacenamiento de desconocidos. T-005 y BLQ-01 propagaban una afirmación técnica incorrecta sobre CHECK. La matriz anterior asignaba tareas a requisitos generales, sin demostrar cobertura individual de sus criterios, y doce escenarios no justificaban por sí solos toda la aceptación.

**Lo generado y comprobado:**

- T-021 conserva `NULL` para autor, sección y fechas/tipo desconocidos y muestra la etiqueta en interfaz; las filas R-06-CA01 e INV-4 contemplan comprobar persistencia y presentación.
- T-005, T-019 y el cierre documental reconocen soporte CHECK de MariaDB bajo su configuración efectiva y mantienen pendiente el motor exigido. El plan cita [notas oficiales de MariaDB 10.2](https://mariadb.com/docs/release-notes/community-server/old-releases/10.2/what-is-mariadb-102) y [configuración check_constraint_checks](https://mariadb.com/docs/server/server-management/variables-and-modes/server-system-variables#check_constraint_checks). Estas referencias no equivalen a una comprobación del motor instalado.
- «Cobertura por criterio de aceptación» contiene 107 identificadores únicos con implementación, verificación y resultado observable previsto. Se contrastaron con los 107 criterios identificados en requirements.md, sin criterios ausentes en la matriz. Incluye además ocho filas de invariantes.
- T-070 exige evidencia para todos los casos de cada criterio; las doce comprobaciones generales solo se reutilizan cuando corresponden. T-071 cubre invariantes locales y añade evidencia integrada de INV-7 mediante T-070, cotejada al cerrar T-073.
- «Cierre de la revisión documental» identifica contradicciones externas y casos cuyo cierre depende de precisiones; no afirma aceptación completa por el mero hecho de asignar tareas.

**Pendientes preservados por el plan:** advertencias incorrectas sobre MariaDB en design.md; asociación de propuesta pendiente con celda para R-03-CA03; nomenclatura de confianza, fuentes y referencias versionadas en C6; coherencia de UUID frente a ejemplos OP-; ausencia de fecha del dato frente a fecha efectiva o cese en R-06; redacción de estados de acción en R-14-CA04; decisión de motor y evidencia de transporte/modelos. Su enumeración documenta las brechas, no las resuelve.

**Estado:** Cobertura documental asignada y correcciones observadas, con 57 tareas y ninguna casilla marcada. La asignación de los 107 criterios no acredita que sean conformes: los casos con contradicciones o sin evidencia continúan pendientes.

### Alcance de esta actualización del registro de tareas

Solo se modifica validacion.md. Se conservan los registros anteriores y se agregan los prompts completos, motivos y resultados KT-01 a KT-03. La inspección y comprobación de estructura/dependencias son documentales; no ejecutan instalaciones, integraciones, proveedores ni pruebas del PMV. Las tablas A/B y el cierre integral continúan sujetos a revisión y evidencia.

## D. Registro de uso de IA

| Herramienta | Uso real en esta preparación | Estado |
| --- | --- | --- |
| ChatGPT | Lectura de D0 y Documento 2; redacción de README, steering, ADR, validación, PDF y empaquetado. | Utilizado. |
| Kiro | Generación y corrección de requirements.md, design.md y tasks.md mediante los prompts registrados en C, C.2 y C.3. | Cinco correcciones de requisitos, tres de diseño y tres del plan documentadas. tasks.md contiene 57 tareas sin casillas marcadas; ejecución y aceptación del producto pendientes. |
| Gemini / Groq | Proveedores del futuro producto, no herramientas usadas para simular hechos. | No ejecutados en esta preparación. |


### Prompt inicial comunicado por el usuario para generar requirements.md

```text
Crea la Feature Spec «preverix-pmv» en flujo Requirements-First.
Lee el D0 y los cuatro archivos .kiro/steering. En esta etapa genera solo
.kiro/specs/preverix-pmv/requirements.md. Conserva R-01 a R-08;
formaliza R-09 a R-15 con historias y criterios EARS comprobables.
Incluye al menos dos requisitos por cada C1–C6 y criterios explícitos
para INV-1 a INV-8. Mantén alcance, datos permitidos y políticas locales.
M7 es aplicable de prioridad baja; E6 por insuficiencia no implica
conflicto por sí solo. Gemini es principal y Groq respaldo solo según
tech.md. No inventes versiones ni fuentes. Informa contradicciones
antes de cambiar decisiones. Detente para revisión, sin generar diseño,
tareas ni código todavía.
```

## Comprobación de cierre del Día 2

Los tres archivos de la spec están generados. Este registro conserva cinco correcciones de requisitos, tres de diseño y tres del plan, con prompts, motivos y resultados documentales. La precedencia de K-02 tiene tratamiento en design.md §§1.1 y 4.4. tasks.md asigna implementación y verificación a 107 criterios y ocho invariantes, mantiene 57 tareas sin marcar y explicita contradicciones externas. Queda resolver esas precisiones, la decisión del motor y la evidencia de versiones/modelos y transporte; cerrar A/B con referencias verificadas y la revisión integral de la spec. El cierre de documentación del Día 2 no exige ejecutar este plan: las tareas de implementación y pruebas pertenecen a una etapa posterior autorizada. Esta revisión no acredita funcionamiento del producto ni calificación final.
