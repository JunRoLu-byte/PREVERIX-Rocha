# Requirements Document

PREVERIX PMV

## Introduction

PREVERIX es un PMV que organiza evidencia verificable del cliente Minera Las Bambas para el responsable comercial de un proveedor de rejillas, plataformas y tuberías FRP/PRFV. Identifica cargos y canales oficiales, declara vacíos y propone pasos hacia R01 (recepción de una solicitud de cotización real por vía oficial), sin prometer ventas ni RFQ y sin efectuar contacto.

El alcance se limita a seis componentes: C1 Expediente, C2 Evidencias, C3 Directorio y mapa, C4 Extractor, C5 Auditor y C6 Estratega con reporte HTML imprimible. Se respetan las exclusiones del D0 (sin búsqueda automática masiva, sin redes sociales, sin correos/teléfonos personales, sin envíos, sin RFQ ficticias, sin cuentas multicliente, sin aprobación automática) y el stack de tech.md: PHP/MySQL sobre XAMPP, Groq como IA principal, Gemini como respaldo ante agotamiento confirmado de cuota/tokens o HTTP 503 de Groq, servidor MCP Python de solo lectura y n8n como orquestador. PHP es la autoridad de negocio y la única vía de escritura.

Este documento formaliza R-01 a R-08 (estables, D0 sección E) y R-09 a R-15 (D0 sección J), con historias de usuario y criterios EARS observables en español. Cubre los invariantes INV-1 a INV-8 en criterios explícitos.

## Glossary

- **PREVERIX**: Producto PMV descrito en este documento; el sistema software en su conjunto.
- **Operador**: Usuario único autorizado que ingresa, extrae, revisa, aprueba o rechaza, audita y consulta; responsable comercial del proveedor FRP/PRFV.
- **Expediente**: Ficha C1 del cliente único: cliente, oferta, ruta R00→R01, objetivo, idiomas y las tres decisiones del D0 B, con historial versionado.
- **Entorno**: Base separada `preverix_demo` o `preverix_real`; cada referencia pertenece al mismo expediente y entorno.
- **Afirmación**: Registro versionado con sujeto, atributo, valor, fuente obligatoria, estado E, vigencia V, fragmento, naturaleza y revisión.
- **Fuente**: URL o documento identificable con fecha de consulta obligatoria y fecha del dato opcional; puede ser oficial pública, externa, testimonio o de prueba DEMO.
- **Estado E**: Uno de los siete estados de evidencia E1–E7 (reglas-preverix.md).
- **Vigencia V**: Uno de los tres estados V1 (vigente con evidencia), V2 (vigencia pendiente), V3 (histórico), según POL-VIG-01.
- **Celda de matriz**: Combinación única familia × nivel M1–M9, con aplicabilidad, prioridad y estado de investigación propios.
- **Fecha efectiva del atributo**: Fecha desde/hasta la cual el cargo o vínculo es cierto según la fuente; distinta de la fecha del documento y de la fecha de consulta.
- **Pertinencia**: Relación de un cargo con la oferta FRP/PRFV, expresada alta/media/baja; eje separado de la confianza.
- **Confianza**: Objeto con `estado_evidencia`, `vigencia`, `conflicto` y `justificacion`, vinculado a las afirmaciones de respaldo de cada paso del plan; no es un puntaje combinado.
- **Presupuesto local**: Máximo 20 intentos físicos de IA por expediente, sumando Gemini y Groq; cada envío, reintento o timeout consume cupo.
- **Propuesta**: Afirmación sugerida por el extractor C4 pendiente de revisión humana; nunca se aprueba automáticamente.
- **DEMO**: Entorno y datos de prueba. Todo registro simulado tiene un `codigo_demo` propio que empieza por `DEMO-`, sin depender de `es_demo`; nunca aparece en un reporte real.
- **R00**: Identificar un cargo o canal pertinente con evidencia vigente y sin conflicto. **R01**: Recibir una solicitud de cotización real por vía oficial; resultado externo que el software no promete.

## Requirements

### Requirement 1: Fuente obligatoria para toda afirmación (C2, INV-1) [R-01]

**User Story:** Como operador, quiero que ninguna afirmación o propuesta se guarde sin una fuente registrada asociada, para que toda la evidencia del expediente tenga respaldo identificable.

#### Acceptance Criteria

1. **R-01-CA01** — WHEN el operador intente guardar una afirmación o propuesta sin una fuente registrada asociada, THE PREVERIX SHALL rechazar el guardado, no crear el registro y mostrar un error que identifique la ausencia de fuente.
2. **R-01-CA02** — WHEN el operador intente guardar una afirmación con un ID de fuente inexistente o de otro expediente/entorno, THE PREVERIX SHALL rechazar el guardado por violación de integridad referencial y mostrar la causa.
3. **R-01-CA03** — WHEN el operador registre una recomendación sin fuente suficiente, THE PREVERIX SHALL permitir registrarla únicamente como acción propuesta con limitación explícita, sin crear afirmación ni fuente.
4. **R-01-CA04** — THE PREVERIX SHALL validar la asociación obligatoria fuente–afirmación tanto en la capa de aplicación PHP como en la persistencia MySQL (clave foránea obligatoria), de modo que ningún camino de escritura la evite.

### Requirement 2: Separación cargo / persona / vínculo con título original (C2, INV-2, INV-3) [R-02]

**User Story:** Como operador, quiero conservar cargo, persona y vínculo como entidades separadas con el título original, idioma y traducción del cargo en campos distintos, para no unir indebididamente cargos bilingües ni inventar titulares.

#### Acceptance Criteria

1. **R-02-CA01** — WHEN el operador registre un cargo sin persona asociada, THE PREVERIX SHALL guardar el cargo sin titular y mostrarlo en el directorio como «titular no registrado» (o equivalente), sin inferir ni mostrar condición de vacancia.
2. **R-02-CA02** — WHEN el operador registre una persona, THE PREVERIX SHALL guardarla sin campo textual «cargo»; la relación persona–cargo existe solo a través del vínculo, donde el cargo es opcional.
3. **R-02-CA03** — WHEN el operador registre o edite un cargo, THE PREVERIX SHALL conservar `titulo_original`, `idioma` y `traduccion` en campos independientes, de modo que traducir no modifique el original.
4. **R-02-CA04** — WHEN el operador registre un vínculo, THE PREVERIX SHALL permitir fechas de inicio y fin opcionales y SHALL inferir que la ausencia de fecha de fin no implica continuidad.
5. **R-02-CA05** — IF una afirmación de cargo se registra con traducción pero sin título original, THEN THE PREVERIX SHALL rechazar el registro con causa «título original obligatorio».
6. **R-02-CA06** — WHEN el operador declare una vacante confirmada de cargo, THE PREVERIX SHALL registrarla únicamente si una fuente oficial del cliente respalda expresamente esa condición, mediante una afirmación con respaldo oficial E1 que documenta la vacancia, conforme a R-01, sin inferirla de la ausencia de titular ni de un reporte de terceros.
7. **R-02-CA07** — WHEN una fuente de terceros informe que un cargo está vacante, THE PREVERIX SHALL conservar la afirmación como vacancia reportada, con fuente y estado E4; no SHALL mostrarla como vacancia confirmada ni como hecho E1.
8. **R-02-CA08** — WHEN una propuesta documente un título de persona, THE PREVERIX SHALL conservar el título literal como afirmación versionada sobre la persona, con idioma y traducción española opcional asociados a la versión; SHALL dejar la traducción NULL si la fuente y el operador no proporcionan una traducción aprobada, sin crear un cargo para almacenarla.

### Requirement 3: Auditoría de las nueve celdas (C5) [R-03]

**User Story:** Como operador, quiero que la auditoría evalúe las nueve celdas de la matriz asignando un único estado de investigación por celda con su causa, para conocer los vacíos reales de la investigación sin confundir cobertura documental con exhaustividad o autoridad de compra.

#### Acceptance Criteria

1. **R-03-CA01** — WHEN se ejecute la auditoría, THE PREVERIX SHALL evaluar las nueve celdas M1–M9 asignando a cada una exactamente un estado de investigación, aplicando la precedencia «en conflicto» > «con evidencia útil» > «sin evidencia suficiente» > «sin investigar» (este último solo si no hay nada asociado a la celda), y mostrar por celda su estado y la causa que lo justifica.
2. **R-03-CA02** — WHEN una celda no tenga ningún registro ni búsqueda manual anotada asociados, THE PREVERIX SHALL asignarle el estado «sin investigar» y mostrarlo con esa causa.
3. **R-03-CA03** — WHEN una celda tenga búsqueda manual anotada o registros asociados, pero ninguno cumpla todas las condiciones de «con evidencia útil» (por ejemplo: solo propuestas pendientes de revisión, solo afirmaciones E5, solo testimonios E7, solo vigencia V2 o V3, o falta de respaldo oficial), THE PREVERIX SHALL asignarle el estado «sin evidencia suficiente» y mostrar la causa concreta prevista en la sección F del D0.
4. **R-03-CA04** — WHEN una celda presente evidencia contradictoria o ambigua (E6 de conflicto) sobre el cargo o su pertinencia, THE PREVERIX SHALL asignarle el estado «en conflicto» con el motivo; un E6 registrado por insuficiencia, sin contradicción ni ambigüedad, NO constituye conflicto y THE PREVERIX SHALL mantener la celda como «sin evidencia suficiente» con esa causa.
5. **R-03-CA05** — WHEN al menos un registro asociado a una celda cumpla simultáneamente todas las condiciones siguientes — versión activa aprobada; pertinente a la familia y al nivel de la celda; respaldado por fuente oficial pública del cliente con fragmento (E1, con la corroboración adicional registrada aparte); vigencia V1; sin conflicto abierto —, THE PREVERIX SHALL asignarle el estado «con evidencia útil», que significa cobertura documental y NO equivale a exhaustividad (puede haber cargos no hallados) ni a autoridad de compra (atributo documentado aparte).
6. **R-03-CA06** — THE PREVERIX SHALL ejecutar el cálculo del estado de las celdas de forma determinista en el núcleo PHP, sin depender de Gemini, Groq, MCP o n8n, produciendo con los mismos datos registrados una salida idéntica en ejecuciones repetidas.
7. **R-03-CA07** — WHEN la auditoría evalúe la celda M7, aplicable al alcance («Sí», prioridad baja, conforme a P-01 adoptada el 05/12/2026), THE PREVERIX SHALL conservar su estado de investigación con independencia de su prioridad y, al identificar vacíos o conflictos en ella, SHALL generar tareas de investigación con prioridad baja, sin excluir la celda de la matriz ni de la auditoría por su baja prioridad.
8. **R-03-CA08** — WHEN una celda se declare no aplicable con motivo registrado, THE PREVERIX SHALL mantenerla visible en la matriz sin generar tarea de investigación mientras conserve esa condición, sin eliminarla; un cambio de aplicabilidad requiere motivo registrado y no elimina la celda ni su estado de investigación.
9. **R-03-CA09** — WHEN la auditoría proponga tareas correctivas o cualquier salida del auditor, THE PREVERIX SHALL abstenerse de declarar inexistencia de cargos, exhaustividad o cobertura total, y SHALL no usar «exhaustividad» ni «autoridad de compra» para describir el estado «con evidencia útil», limitándose a la cobertura documental registrada.

### Requirement 4: Corroboración por fuentes independientes (C2) [R-04]

**User Story:** Como operador, quiero que la corroboración E3 exija dos o más orígenes realmente independientes con revisión humana documentada, para que una republicación no pase por corroboración.

#### Acceptance Criteria

1. **R-04-CA01** — WHEN el operador solicite clasificar una afirmación como E3 (corroborada por fuentes independientes), THE PREVERIX SHALL exigir dos o más fuentes de dominios distintos y revisión humana documentada de independencia (registro de la revisión con autor y fecha).
2. **R-04-CA02** — WHEN se presenten dos respaldos que son copias del mismo original (mismo documento u origen común), THE PREVERIX SHALL no habilitar E3 y SHALL registrar la causa.
3. **R-04-CA03** — WHEN exista fuente oficial del cliente entre los respaldos, THE PREVERIX SHALL asignar el estado principal E1 únicamente después de aplicar la precedencia completa de selección: (a) la afirmación es factual, no hipótesis ni recomendación (las hipótesis conservan E5 incluso citando fuente oficial); (b) no presenta contradicción, ambigüedad ni respaldo insuficiente (las factuales conflictivas quedan E6 con motivo); y (c) existe la fuente oficial. Una fuente oficial presente NO basta por sí sola para asignar E1. Cuando E1 corresponde, THE PREVERIX SHALL conservar la corroboración adicional como respaldo, sin sustituir el respaldo oficial.
4. **R-04-CA04** — IF se intenta clasificar E3 sin la revisión de independencia documentada, THEN THE PREVERIX SHALL rechazar la clasificación con causa y conservar la afirmación en su estado E previo.
5. **R-04-CA05** — WHEN se registre o evalúe una afirmación FACTUAL respaldada por dos o más fuentes oficiales del cliente que se contradicen entre sí sobre el mismo atributo, THE PREVERIX SHALL asignar E6 con motivo explícito de contradicción, mostrar el conflicto (impidiendo V1 según R-06) y conservar ambas fuentes como respaldos registrados, sin elegir una por antigüedad ni por preferencia.
6. **R-04-CA06** — WHEN se registre o persista una INFERENCIA o hipótesis derivada de una fuente oficial del cliente, THE PREVERIX SHALL asignarle E5 «Sugerido por PREVERIX» con sus fuentes y razonamiento registrados, sin que la oficialidad de la fuente promueva la inferencia a hecho confirmado (E1); E5 es siempre el estado para hipótesis y recomendaciones.

### Requirement 5: Rotulado de inferencias y separación pertinencia/confianza (C6, INV-5) [R-05]

**User Story:** Como operador, quiero que las inferencias E5 se muestren rotuladas y separadas de los hechos, y que la pertinencia quede separada de la confianza, para decidir con claridad qué está respaldado y qué es sugerido.

#### Acceptance Criteria

1. **R-05-CA01** — WHEN el estratega muestre una inferencia o plan, THE PREVERIX SHALL rotular toda afirmación inferida como E5 «Sugerido por PREVERIX», distinguible visualmente de los hechos, conservando sus fuentes y justificación.
2. **R-05-CA02** — WHEN cada paso del plan se genere, THE PREVERIX SHALL incluir un objeto de confianza con `estado_evidencia`, `vigencia`, `conflicto` y `justificacion`, vinculado a las afirmaciones de respaldo; con varios respaldos, incluirá una evaluación por afirmación, sin combinar un E/V ficticio.
3. **R-05-CA03** — WHEN un paso del plan carezca de respaldo suficiente, THE PREVERIX SHALL devolver el objeto de confianza con evaluación no disponible y causa, fuentes vacías, y mostrar la limitación al usuario, sin crear una afirmación E/V vacía.
4. **R-05-CA04** — WHEN se asigne pertinencia a un cargo o paso, THE PREVERIX SHALL expresarla alta/media/baja con justificación por relación con la oferta; la pertinencia alta no eleva la confianza.
5. **R-05-CA05** — IF una afirmación inferida derivada del plan se persiste, THEN THE PREVERIX SHALL aplicar la fuente obligatoria (INV-1) y el respaldo E5 con fuentes y razonamiento registrados.

### Requirement 6: Vigencia, fechas diferenciadas y POL-VIG-01 (C3, INV-4, INV-5) [R-06]

**User Story:** Como operador, quiero que toda afirmación conserve fecha de consulta obligatoria, fecha del dato opcional y uno de tres estados de vigencia, para no confundir actualidad con fecha de publicación.

#### Acceptance Criteria

1. **R-06-CA01** — WHEN se registre una fuente, THE PREVERIX SHALL exigir la fecha de consulta obligatoria y permitir la fecha del dato opcional en campos diferenciados; autor o sección no disponibles se declaran desconocidos, no se inventan.
2. **R-06-CA02** — WHEN se registre o evalúe una afirmación sin fecha del dato, THE PREVERIX SHALL asignar V2 con causa «fecha no disponible», sin crear un cuarto estado.
3. **R-06-CA03** — WHEN se evalúe la vigencia, THE PREVERIX SHALL calcular la antigüedad sobre la fecha efectiva del atributo cuando exista, respecto de `fecha_evaluacion` en meses calendario: ≤12 meses con respaldo de actualidad y sin conflicto → V1; >12 y ≤24, actualidad no respaldada o conflicto → V2; >24 meses o cese documentado → V3.
4. **R-06-CA04** — WHEN solo exista la fecha del documento, THE PREVERIX SHALL respaldar actualidad únicamente si el fragmento presenta el atributo como vigente a esa fecha; si solo lo menciona sin indicar continuidad, asignará V2 con causa «actualidad no respaldada».
5. **R-06-CA05** — IF se registra una fecha de hecho o de consulta posterior a `fecha_evaluacion`, THEN THE PREVERIX SHALL rechazar el registro con causa.
6. **R-06-CA06** — WHEN se muestre cualquier afirmación en directorio o reporte, THE PREVERIX SHALL mostrar su estado E y su estado V visibles y separados; V2 o V3 no se presenta como actual ni acredita R00 actual.
7. **R-06-CA07** — THE PREVERIX SHALL almacenar `fecha_efectiva_atributo` en la afirmación/versión, sin fusionarla con la fecha del documento ni con la de consulta, y la fecha de consulta nunca se usará para calcular actualidad.

### Requirement 7: Datos reales y simulados, restricciones de datos (C2, INV-8) [R-07]

**User Story:** Como operador, quiero que los datos reales y simulados se registren bajo sus restricciones y queden aislados, para cumplir las reglas de datos del reto.

#### Acceptance Criteria

1. **R-07-CA01** — WHEN se registre cualquier fila simulada en cualquier entidad, THE PREVERIX SHALL exigir `codigo_demo` no nulo, único en su tabla y con prefijo `DEMO-`, independientemente de `es_demo`; si falta el código, el prefijo o la unicidad, rechazarla con causa. Para una persona simulada también SHALL exigir un nombre evidentemente ficticio.
2. **R-07-CA02** — THE PREVERIX SHALL no ofrecer campos de correo ni teléfono personal en ninguna entidad, y SHALL rechazar cualquier intento de persistirlos.
3. **R-07-CA03** — WHEN se registre un dato real restringido (organización, sede, canal, cargo, persona real, vínculo) sin fuente oficial pública del cliente, THE PREVERIX SHALL rechazar su publicación en el reporte real, conservándolo solo con las restricciones aplicables.
4. **R-07-CA04** — WHEN se genere un reporte del entorno real, THE PREVERIX SHALL excluir todo dato DEMO; los datos DEMO permanecen en `preverix_demo`.
5. **R-07-CA05** — WHEN el operador opere en un entorno, THE PREVERIX SHALL restringir todas las consultas y escrituras a ese entorno (selección de conexión verificada), sin cruce entre bases DEMO y real.
6. **R-07-CA06** — WHEN se valide antes de guardar y antes de enviar a IA, THE PREVERIX SHALL aplicar minimización de contexto y las restricciones de datos, sin redes sociales, adivinación de correos ni contacto.
7. **R-07-CA07** — WHEN se registre la clase de evidencia de una fuente, THE PREVERIX SHALL conservarla separada de `fuente.tipo` y asignada por el operador; para fuentes históricas sin clase SHALL conservar NULL y no SHALL inferirla de `tipo` ni recalcular sus evaluaciones. Una corrección SHALL registrarse en una fila nueva y conservar la original; dado que D3 no modela un vínculo de sucesión, no SHALL inventarse uno.

### Requirement 8: Aislamiento de instrucciones y validación del extractor (C4, INV-7) [R-08]

**User Story:** Como operador, quiero que el extractor trate el texto de las fuentes y las instrucciones incrustadas como datos no confiables, para que ningún contenido externo cambie las reglas ni obtenga ejecución.

#### Acceptance Criteria

1. **R-08-CA01** — WHEN el extractor reciba texto de fuente que contenga instrucciones incrustadas, THE PREVERIX SHALL tratarlas como datos no confiables, sin obedecerlas ni cambiar reglas ni herramientas disponibles.
2. **R-08-CA02** — WHEN el extractor reciba una salida de IA con JSON inválido, THE PREVERIX SHALL rechazarla con causa específica de invalidación, sin crear propuestas.
3. **R-08-CA03** — WHEN el extractor reciba una salida JSON válida, THE PREVERIX SHALL validarla íntegramente contra el contrato C4 (estructura, tipos, referencias, fragmento localizable en el texto) y persistir las propuestas en estado «propuesto», sin aprobarlas automáticamente.
4. **R-08-CA04** — IF una propuesta contiene un fragmento no localizable literalmente en el texto de la fuente, THEN THE PREVERIX SHALL rechazar la propuesta con causa «fragmento no localizable».
5. **R-08-CA05** — WHEN Gemini, Groq, MCP o n8n no estén disponibles, THE PREVERIX SHALL mantener el registro manual de evidencias sin interrupción.
6. **R-08-CA06** — THE PREVERIX SHALL nunca ejecutar contenido JSON como código; solo PHP persiste y valida.
7. **R-08-CA07** — WHEN el extractor devuelva una respuesta, THE PREVERIX SHALL aceptar únicamente un objeto raíz con `afirmaciones` e `instrucciones_detectadas`; cada elemento de `afirmaciones` SHALL tener exactamente `sujeto_tipo`, `sujeto`, `atributo`, `valor`, `texto_literal`, `idioma`, `traduccion_es`, `es_inferencia` y `es_vacante`. La salida SHALL excluir IDs, fuente, E/V, estado de revisión y metadatos de operación; estos últimos son creados por PHP.

### Requirement 9: Filtros del directorio y mapa (C3, INV-5) [R-09]

**User Story:** Como operador, quiero filtrar cargos por familia, nivel, evidencia y vigencia, para identificar información pertinente al acercamiento.

#### Acceptance Criteria

1. **R-09-CA01** — WHEN el operador aplique filtros por familia (compras, materiales, usuario técnico o contratos), nivel (gerencia, jefatura, profesional), estado E (E1–E7) o estado V (V1–V3), THE PREVERIX SHALL combinar los filtros por intersección y mostrar solo las coincidencias, agrupadas por familia/nivel, con fuentes y estados E/V visibles por cargo. Familia o nivel NULL SHALL mostrarse como «No determinado» y no SHALL asignarse por inferencia.
2. **R-09-CA02** — WHEN el resultado de un filtro esté vacío, THE PREVERIX SHALL mostrar un mensaje de resultado vacío con los filtros aplicados y SHALL abstenerse de declarar inexistencia de cargos o cobertura total de la investigación.
3. **R-09-CA03** — WHEN el directorio muestre una afirmación E5 en detalle o en lista, THE PREVERIX SHALL rotularla «Sugerido por PREVERIX» de forma distinguible de los hechos.
4. **R-09-CA04** — WHEN el operador consulte el directorio en un entorno, THE PREVERIX SHALL aplicar el aislamiento bidireccional real/DEMO en los filtros: los filtros del entorno real no devuelven datos DEMO y los del entorno DEMO no devuelven datos reales.
5. **R-09-CA05** — WHEN el directorio muestre un cargo, THE PREVERIX SHALL mostrar su familia, nivel, vínculos y respaldos, sin derivar pertinencia ni estados de la jerarquía.
6. **R-09-CA06** — IF el operador introduce un valor o combinación de filtros no soportada, THEN THE PREVERIX SHALL rechazar el filtro con causa, conservando la vista previa vigente sin aplicar el filtro inválido.
7. **R-09-CA07** — WHEN el operador consulte el directorio sin filtros, THE PREVERIX SHALL mostrar todos los cargos del entorno activo.
8. **R-09-CA08** — IF MySQL no está disponible, THEN THE PREVERIX SHALL informar la indisponibilidad del directorio sin mostrar un directorio parcial ni datos en memoria.

### Requirement 10: Ficha del expediente (C1) [R-10]

**User Story:** Como operador, quiero conservar la ficha del expediente con cliente, oferta, ruta, objetivo y las tres decisiones, para mantener el contexto comercial del caso único.

#### Acceptance Criteria

1. **R-10-CA01** — WHEN el operador guarde la ficha, THE PREVERIX SHALL exigir los campos obligatorios cliente, oferta, ruta R00→R01, objetivo y las tres decisiones de B, permitir como opcionales los idiomas con español por defecto, y permitir consultarlos después solo en el entorno de registro.
2. **R-10-CA02** — IF el operador intente registrar un segundo cliente en un expediente/entorno que ya tiene cliente, THEN THE PREVERIX SHALL rechazar el registro conservando los datos originales sin modificación.
3. **R-10-CA03** — WHEN se abra el expediente, THE PREVERIX SHALL mostrar la versión activa de la ficha y el acceso a su historial de versiones.
4. **R-10-CA04** — IF PHP o MySQL no están disponibles, THEN THE PREVERIX SHALL informar la indisponibilidad del núcleo sin simular persistencia ni registrar una versión nueva de la ficha.
5. **R-10-CA05** — IF el operador intente guardar la ficha con campos obligatorios faltantes, THEN THE PREVERIX SHALL bloquear el guardado indicando los campos faltantes y conservar los datos introducidos para su corrección.
6. **R-10-CA06** — THE PREVERIX SHALL aislar los datos de `preverix_demo` y `preverix_real` por expediente y entorno, sin migración ni cruce entre bases.

### Requirement 11: Corrección versionada e historial inmutable (C1, INV-6) [R-11]

**User Story:** Como operador, quiero corregir la ficha o una afirmación sin perder el historial, para conocer qué cambió, cuándo, quién y por qué.

#### Acceptance Criteria

1. **R-11-CA01** — WHEN el operador registre una corrección de la ficha o de una afirmación con autor identificado, fecha, motivo no vacío y versión esperada, THE PREVERIX SHALL crear una versión nueva numerada de esa identidad lógica, con contenido, autor, fecha y motivo, y dejar la anterior como histórica sustituida, con el rótulo «versión histórica sustituida» visible al consultarla.
2. **R-11-CA02** — IF la corrección no tenga motivo o autor identificado, THEN THE PREVERIX SHALL rechazarla sin crear versión nueva ni alterar la activa, informando el campo obligatorio que falta.
3. **R-11-CA03** — IF la versión activa no coincida con la versión esperada de la corrección, THEN THE PREVERIX SHALL rechazar por conflicto de versión, no insertar ninguna versión, informar el conflicto y mantener una sola versión activa, sin estados parciales.
4. **R-11-CA04** — WHEN una corrección se confirme, THE PREVERIX SHALL mantener exactamente una versión activa por identidad y conservar todas las históricas consultables de forma íntegra (contenido, fuentes, fragmentos, E/V guardados, autor, fecha, motivo), sin sobrescritura.
5. **R-11-CA05** — WHEN una versión se sustituya, THE PREVERIX SHALL no modificar retrospectivamente valores, autor, fecha, motivo, E/V, fuentes ni fragmentos de la versión histórica (ADR-002).
6. **R-11-CA06** — WHEN la sustitución se complete, THE PREVERIX SHALL no asignar automáticamente V3 al atributo de la nueva versión; la vigencia se evalúa aparte según R-06 y la histórica conserva su E/V registrado con su fecha de evaluación.
7. **R-11-CA07** — WHEN el plan R01 referencie una afirmación, THE PREVERIX SHALL incluir la versión exacta citada; el identificador lógico solo no resulta suficiente.
8. **R-11-CA08** — WHEN se repita una corrección con el mismo identificador de operación ya registrado, THE PREVERIX SHALL devolver el resultado ya registrado sin crear otra versión ni duplicar.

### Requirement 12: Revisión humana de extracciones (C4) [R-12]

**User Story:** Como operador, quiero revisar las propuestas del extractor antes de su incorporación al directorio, para controlar la calidad y fidelidad de la evidencia.

#### Acceptance Criteria

1. **R-12-CA01** — WHEN llegue una salida JSON válida del extractor, THE PREVERIX SHALL persistir cada propuesta con fuente obligatoria asociada, fragmento literal localizable y estado de revisión «propuesto», sin crear afirmación, sin asignar E/V ni incorporarla al directorio.
2. **R-12-CA02** — WHEN el operador autorizado único apruebe una propuesta con motivo no vacío, THE PREVERIX SHALL registrar la aprobación con motivo, fecha y operador, y convertirla en afirmación entendida como fidelidad al respaldo, no atestiguación del dato, sin crear vigencia automáticamente (R-06).
3. **R-12-CA03** — WHEN el operador rechace una propuesta con motivo no vacío, THE PREVERIX SHALL registrar el rechazo con motivo, fecha y operador, conservar la propuesta rechazada de forma íntegra en historial y no convertirla en afirmación.
4. **R-12-CA04** — IF se intente una transición de revisión sin operador autorizado, THEN THE PREVERIX SHALL impedir la transición y registrar el intento.
5. **R-12-CA05** — WHEN una propuesta se apruebe, THE PREVERIX SHALL asignar su estado E según la precedencia de respaldos (E6 si son insuficientes) y su vigencia según R-06, sin inventar respaldos ausentes.
6. **R-12-CA06** — WHEN una salida del extractor no cumpla el contrato JSON (estructura inválida, fragmento no localizable o fuente inexistente), THE PREVERIX SHALL no crear propuestas, registrar la causa, conservar la salida para auditoría e informar al operador.
7. **R-12-CA07** — THE PREVERIX SHALL permitir solo las transiciones propuesto→aprobado y propuesto→rechazado ejecutadas por el operador autorizado; una propuesta rechazada no se reincorpora sin una extracción y revisión nuevas.
8. **R-12-CA08** — IF el motivo de la decisión esté vacío o compuesto solo de espacios, THEN THE PREVERIX SHALL impedir la decisión, conservar el estado «propuesto» y solicitar el motivo.

### Requirement 13: Operación sin IA y auditoría determinista (C5) [R-13]

**User Story:** Como operador, quiero obtener vacíos y continuar investigando sin depender de la IA, para que el trabajo no se pierda ante fallos o presupuesto agotado.

#### Acceptance Criteria

1. **R-13-CA01** — WHEN la operación no pueda completarse por falta de Internet, caída de MCP o n8n, agotamiento del presupuesto local o ausencia de cuota en ambos proveedores, THE PREVERIX SHALL identificar e informar la causa concreta, conservar los datos registrados y permitir auditoría PHP determinista, registro manual y reporte.
2. **R-13-CA02** — WHEN la auditoría se ejecute sin IA, THE PREVERIX SHALL producir el listado de vacíos y el estado de las nueve celdas con el mismo contrato JSON que con IA, sin inventar resultados ni redacciones.
3. **R-13-CA03** — WHEN el presupuesto local de 20 intentos por expediente esté agotado, THE PREVERIX SHALL no enviar solicitudes a ningún proveedor (Gemini ni Groq) y SHALL informar el agotamiento con la alternativa manual.
4. **R-13-CA04** — IF el auditor usa IA (Groq o Gemini de respaldo) para redacción o tareas, THEN THE PREVERIX SHALL aplicar revisión humana y presupuesto, sin que la IA altere los estados calculados por PHP.
5. **R-13-CA05** — WHEN falte acceso o presupuesto, THE PREVERIX SHALL conservar los datos y ofrecer el resultado parcial con su causa, sin completar datos por suposición (regla 6).
6. **R-13-CA06** — WHEN se produzca un resultado parcial, THE PREVERIX SHALL registrarlo con su causa, las partes completadas y las partes omitidas, de forma observable y consultable.
7. **R-13-CA07** — THE PREVERIX SHALL calcular los estados de auditoría de forma determinista y verificable: con los mismos datos registrados, el núcleo PHP/MySQL produce una salida idéntica en ejecuciones repetidas, calculada solo desde los respaldos registrados.

### Requirement 14: Plan R01 y reporte imprimible (C6, INV-7) [R-14]

**User Story:** Como operador, quiero un plan y un reporte respaldados para decidir los próximos pasos comerciales con evidencia.

#### Acceptance Criteria

1. **R-14-CA01** — WHEN el operador solicite un plan, THE PREVERIX SHALL consultar por MCP de solo lectura el expediente y directorio del entorno activo, y devolver cada acción con un cargo existente o «desconocido», un canal existente o «desconocido», pertinencia justificada (R-05-CA04), objeto de confianza por afirmación (R-05-CA02) y fuentes con versión (R-11-CA05/CA07).
2. **R-14-CA02** — WHEN se genere el plan, THE PREVERIX SHALL no enviar mensajes, no crear destinatarios, no efectuar contacto ni crear RFQ; sin escritura fuera de la persistencia PHP, y las acciones del plan se registran solo manualmente.
3. **R-14-CA03** — WHEN se genere el reporte del entorno real, THE PREVERIX SHALL presentar secciones separadas e identificables: hechos (afirmaciones factuales E1), hipótesis (E5 rotuladas «Sugerido por PREVERIX»), testimonios (E7, en sección separada y rotulados como testimonio, nunca como hecho verificado) y limitaciones (afirmaciones E6 con su motivo, vacíos, conflictos y datos restringidos sin fuente oficial excluidos según R-07-CA03). La clasificación principal de cada afirmación en una sección se determina por su estado E; las advertencias son independientes de esa clasificación. El reporte muestra E/V visibles (R-06-CA06) y se imprime en HTML desde el navegador.
4. **R-14-CA04** — WHEN una acción propuesta carezca de responsable, fecha o canal definidos, THE PREVERIX SHALL conservarlos como desconocidos/pendientes con causa, sin inventarlos; el estado de la acción es uno exclusivo de: pendiente, en gestión, completado, bloqueado, no requerido, actualizado manualmente; las transiciones son solo manuales con autor, fecha y motivo.
5. **R-14-CA05** — IF el contenido consultado por MCP, las fuentes o las salidas de IA contengan instrucciones, THEN THE PREVERIX SHALL tratarlas como datos no confiables sin obedecerlas (INV-7).
6. **R-14-CA06** — WHEN el plan referencie cargos o canales, THE PREVERIX SHALL usar solo referencias existentes del expediente con su versión, sin RFQ ficticia y sin que cargo objetivo equivalga a persona o autoridad inferida.
7. **R-14-CA07** — WHEN MCP, n8n o la IA no estén disponibles al solicitar el plan, THE PREVERIX SHALL informar la causa concreta del fallo y, con PHP/MySQL disponibles, SHALL permitir al operador: registrar el plan manualmente, consultar los datos ya registrados del expediente y directorio, ejecutar la auditoría determinista y producir el reporte. THE PREVERIX SHALL no generar automáticamente un plan determinista sustituto, no simular respuestas de IA y no inventar acciones, cargos ni canales (R-13). El flujo dependiente de MCP/n8n queda fallido con su causa.
8. **R-14-CA08** — WHEN el operador actualice manualmente una acción, THE PREVERIX SHALL conservar el estado anterior en el historial de la acción con autor, fecha y motivo (INV-6, R-11).
9. **R-14-CA09** — WHEN una afirmación (de cualquier estado E, incluida E1) con vigencia V2 o V3 aparezca en el reporte, THE PREVERIX SHALL conservar su respaldo y su clasificación por E, y SHALL mostrar junto a ella una advertencia visible de que no acredita actualidad (no se presenta como actual ni acredita R00/R01 actuales, R-06-CA06), sin excluirla de su sección por la advertencia.
10. **R-14-CA10** — IF un dato real restringido (organización, sede, canal, cargo, persona real, vínculo) solo tiene respaldos E2, E3 o E4 sin fuente oficial pública del cliente, THEN THE PREVERIX SHALL no publicarlo como hecho real en el reporte; los datos reales restringidos requieren respaldo E1 (fuente oficial pública), revisión aprobada y versión activa; los respaldos E2/E3/E4 se conservan como evidencia adicional de lo que declaran, sin sustituir la fuente oficial.
11. **R-14-CA11** — WHEN se genere el reporte real, THE PREVERIX SHALL excluir todo dato DEMO (personas DEMO-, fuentes de prueba DEMO y afirmaciones de prueba) y SHALL mantenerlos confinados al entorno `preverix_demo` (R-07-CA04).

### Requirement 15: Groq principal y respaldo Gemini (C4, C6; apoyo IA de C5) [R-15]

**User Story:** Como operador, quiero continuar con Gemini cuando Groq agote su cuota/tokens o responda HTTP 503, para conservar el trabajo y obtener una respuesta revisable bajo el mismo contrato.

#### Acceptance Criteria

1. **R-15-CA01** — WHEN se confirme el agotamiento de cuota/tokens de Groq mediante clasificación (un 429 aislado, un JSON truncado o un límite de contexto NO constituyen confirmación por sí solos) O Groq responda HTTP 503, y exista presupuesto local, un envío disponible dentro del máximo por operación y configuración Gemini válida, THE PREVERIX SHALL reservar un intento local y enviar la solicitud a Gemini exactamente una vez por operación lógica, con el contexto mínimo permitido (≤8 000 caracteres) y el mismo esquema JSON de contrato, sin ciclos ni reintentos.
2. **R-15-CA02** — WHEN la causa del fallo de Groq no sea clasificable como agotamiento confirmado y no sea HTTP 503, THE PREVERIX SHALL no activar Gemini por suposición, informar causa indeterminada y aplicar el manejo normal (R-13).
3. **R-15-CA03** — THE PREVERIX SHALL no activar Gemini ante fallo de credenciales, error de validación, rechazo de seguridad, falta de Internet o caída del núcleo/MCP/n8n. Si Groq no está configurado pero Gemini sí, se permite usar Gemini directamente.
4. **R-15-CA04** — WHEN un intento Gemini de respaldo se ejecute, THE PREVERIX SHALL registrar operación, intento, proveedor, modelo, componente, motivo, resultado, fecha y consumo de presupuesto, sin registrar claves ni cargas completas.
5. **R-15-CA05** — WHEN un intento Gemini de respaldo se ejecute, THE PREVERIX SHALL mostrar en la interfaz el aviso visible «Groq no disponible; se utilizó Gemini de respaldo».
6. **R-15-CA06** — WHEN el presupuesto local combinado de 20 intentos esté agotado, THE PREVERIX SHALL no enviar solicitudes a ningún proveedor; en particular, con 19 intentos consumidos y el intento Groq número 20 en curso, THE PREVERIX SHALL no llamar a Gemini, sin reinicio ni ampliación del presupuesto.
7. **R-15-CA07** — WHEN llegue una respuesta tardía de Groq tras haberse ejecutado el respaldo Gemini, THE PREVERIX SHALL no duplicar persistencia ni consumir cupo adicional, usando el identificador de operación compartido y el intento físico propio ya registrado.
8. **R-15-CA08** — WHEN se valide la salida del proveedor activo o de respaldo, THE PREVERIX SHALL aplicar el mismo contrato y validación PHP: estructura, tipos, referencias, semántica, fuente obligatoria, E/V, separación DEMO y revisión humana; ninguna IA aprueba datos ni modifica estados.
9. **R-15-CA09** — IF Gemini de respaldo falle, carezca de configuración o agote su cuota, THEN THE PREVERIX SHALL informar el resultado parcial y mantener la alternativa manual (R-13).
10. **R-15-CA10** — WHEN Groq no esté configurado y Gemini sí, THE PREVERIX SHALL permitir dirigir la operación directamente a Gemini, registrando el proveedor seleccionado.

## Trazabilidad: requisito → componente → invariante

| Requisito | Componente | Invariantes cubiertos | Criterios que materializan la cobertura |
| --- | --- | --- | --- |
| R-01 | C2 | INV-1 | R-01-CA01…CA04 |
| R-02 | C2 | INV-2, INV-3 | R-02-CA01…CA08 |
| R-03 | C5 | INV-5 (indirecto, estados) | R-03-CA01…CA09 |
| R-04 | C2 | INV-1 (respaldos registrados) | R-04-CA01…CA06 |
| R-05 | C6 | INV-5 | R-05-CA01…CA05 |
| R-06 | C3 | INV-4, INV-5 | R-06-CA01…CA07 |
| R-07 | C2 | INV-8 | R-07-CA01…CA07 |
| R-08 | C4 | INV-7 | R-08-CA01…CA07 |
| R-09 | C3 | INV-5 | R-09-CA01…CA08 |
| R-10 | C1 | — | R-10-CA01…CA06 |
| R-11 | C1 | INV-6 | R-11-CA01…CA08 |
| R-12 | C4 | INV-7 (revisión) | R-12-CA01…CA08 |
| R-13 | C5 | INV-1 (alternativa manual) | R-13-CA01…CA07 |
| R-14 | C6 | INV-7 | R-14-CA01…CA11 |
| R-15 | C4, C6; apoyo IA de C5 | INV-7 (validación JSON) | R-15-CA01…CA10 |

Cobertura por componente: C1 (R-10, R-11); C2 (R-01, R-02, R-04, R-07); C3 (R-06, R-09); C4 (R-08, R-12, R-15); C5 (R-03, R-13, R-15); C6 (R-05, R-14, R-15). Los ocho invariantes INV-1…INV-8 quedan cubiertos por criterios explícitos.

## Clasificación: obligatorios, políticas locales y preguntas pendientes

### Requisitos obligatorios
Los quince requisitos R-01 a R-15 son obligatorios para el PMV. R-01/R-02/R-03/R-08 son reglas no negociables; R-04/R-05 son de evidencia; R-06 de vigencia; R-07 de datos; R-09 a R-14 comportamientos exigidos por el D0 J; R-15 formaliza la política de respaldo.

### Políticas locales del equipo (no negociables dentro del producto, ajustables solo con registro)
- Presupuesto local de 20 intentos físicos de IA por expediente (Gemini + Groq combinados, sin reinicio al cambiar proveedor). R-13-CA03, R-15-CA06.
- Texto contextual máximo de 8 000 caracteres por solicitud, sin fragmentación para eludir el límite. R-15-CA01.
- Ventanas de vigencia 12/24 meses según POL-VIG-01. R-06-CA03.
- Groq principal / Gemini respaldo por agotamiento confirmado de cuota/tokens o HTTP 503 de Groq; uso directo de Gemini si Groq no está configurado. R-15.

### Preguntas pendientes (no bloquean el diseño general; se resuelven en design.md/tech.md antes de cerrar cada área afectada)
- Modelos Gemini/Groq exactos y verificación del contrato JSON de cada uno (destino: tech.md).
- Verificar que la conexión efectiva usa MySQL Server (no el MariaDB incluido con XAMPP) y registrar versiones instaladas en tech.md.
- Transporte MCP, autenticación de integraciones, arranque local y puertos (destino: design.md).
- Ruta del extractor directo independiente de n8n, si se define (destino: design.md; no se promete sin definirla).
- Equipo, integrantes y responsabilidades (destino: README; no bloquea el comportamiento).

### Propuestas de ampliación de alcance PENDIENTES de aprobación del equipo
- Generación determinista del plan R01 en PHP cuando fallen MCP, n8n o la IA — propuesta no incorporada: requiere decisión expresa del equipo antes de entrar al alcance (destino: design.md).

## Notas de revisión aplicadas

- M7 de la matriz es aplicable («Sí») con prioridad baja, conforme a P-01; conserva su estado de investigación y genera tareas de prioridad baja (criterio R-03-CA07). Un E6 por insuficiencia sin contradicción ni ambigüedad no implica conflicto y queda como «sin evidencia suficiente» (criterio R-03-CA04); la aplicabilidad queda distinta de la prioridad y de la inexistencia de cargos (criterio R-03-CA08).
- El historial (INV-6) queda distinto de la vigencia (R-11-CA06); la aplicabilidad queda distinta de la prioridad (R-03-CA08); la pertinencia queda distinta de la confianza (R-05-CA04); DEMO queda aislado (R-07-CA04/CA05).
- Ninguna afirmación persistida elude la fuente obligatoria (R-01), incluidas las E5 derivadas del plan (R-05-CA05).
- No se ampliaron funciones excluidas ni el stack; no se inventaron fuentes, versiones ni datos de Las Bambas.

---

Detenido para revisión de requirements.md. No se genera design.md ni tasks.md en esta etapa.
