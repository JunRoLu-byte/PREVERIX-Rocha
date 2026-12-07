---
inclusion: always
---

# Producto: PREVERIX PMV

## Problema y resultados

El responsable comercial de un proveedor de rejillas, plataformas y tuberías FRP/PRFV necesita identificar funciones y vías oficiales para acercarse a Las Bambas. Las listas de nombres sin procedencia ni fecha no fundamentan ese acercamiento. PREVERIX organiza evidencia, declara vacíos y propone pasos. R00 significa identificar un cargo o canal pertinente; su actualidad exige evidencia vigente y ausencia de conflicto. R01 significa recibir una solicitud de cotización real por vía oficial: es un resultado externo que el software no promete. Ninguno equivale a una venta. La aceptación del software depende de sus criterios funcionales; una demostración no acredita R00 ni R01 reales.

## Usuario y ficha

| Campo | Definición |
| --- | --- |
| Sector | Minería. |
| Usuario | Responsable comercial del proveedor FRP/PRFV. |
| Cliente objetivo | Minera Las Bambas, Perú, corporativo y operaciones; relación inicial, nunca se le ha vendido. |
| Oferta y ruta | Rejillas, plataformas y tuberías FRP/PRFV; ruta R00 → R01. |
| Áreas e idiomas | Compras, logística, abastecimiento, contratos, materiales/almacenes y usuario técnico de mantenimiento/planta. Español e inglés. |
| Decisión 1: profundidad estándar | Un solo cliente y tiempo limitado; priorizar evidencia útil para R00. |
| Decisión 2: desde cero | No existe expediente previo ni historial comercial con el cliente. |
| Decisión 3: reporte HTML imprimible | PHP produce el reporte; el navegador permite imprimir a PDF sin agregar una biblioteca al producto. El D0 académico se exporta aparte como docs/D0.pdf. |

## Seis componentes y exclusiones

| Componente | Funcionalidad mínima del PMV | Exclusión justificada |
| --- | --- | --- |
| C1 Expediente | Ficha única del cliente, oferta, objetivo, ruta, idiomas y tres decisiones. | Cuentas multicliente y pagos: fuera del reto. |
| C2 Evidencias | Organización, sede, cargo, persona, vínculo, autoridad documentada, fuente, afirmación y versiones. Registro manual y revisión. | Carga masiva y adjuntos: se usa URL/documento identificado y texto pegado. |
| C3 Directorio y mapa | Filtros por familia, nivel y estados; agrupación por familia/nivel. | Organigrama interactivo y autoridad inferida por jerarquía: sin fundamento. |
| C4 Extractor | Texto permitido de fuente → JSON → propuestas → revisión humana. | Búsqueda automática masiva, redes sociales y aprobación automática. |
| C5 Auditor | Evalúa las nueve celdas y propone tareas para vacíos o conflictos. Contrato JSON; núcleo determinista en PHP. | Declaración de cobertura total y reinvestigación automática. |
| C6 Estratega | Consulta por MCP de solo lectura, propone plan R01 y reporte imprimible. | Contacto, correos, destinatarios, envíos, seguimiento comercial automático y RFQ ficticias. Las acciones del plan solo se registran manualmente. |

No agregar búsqueda masiva, redes sociales, mensajes/correos, contacto, cuentas multicliente, pagos ni seguimiento automático. La investigación es manual con fuentes permitidas; el producto recibe URL/documento identificado y texto pegado. La agrupación funcional no demuestra dependencia jerárquica ni autoridad de compra.

## Operación mínima

Un operador autorizado registra y revisa. El flujo es expediente y entorno → fuente → registro manual o extracción → revisión → directorio → auditoría → plan → revisión e impresión. Aprobación no equivale a verdad ni a vigencia. Datos incompletos válidos permanecen identificados como tales.

Con PHP/MySQL disponibles se mantienen registro manual, revisión, historial, directorio, auditoría determinista y reporte aunque falle IA, MCP o n8n. Si cae el núcleo, se comunica indisponibilidad y no se simula persistencia.

## Matriz y criterio de utilidad

Estas son hipótesis para investigar, no hechos sobre Las Bambas. Cada celda conserva ID, aplicabilidad al alcance, prioridad y estado de investigación. En la configuración inicial, las nueve combinaciones son aplicables como hipótesis de investigación; M4 y M7 tienen prioridad baja. Aplicabilidad no afirma existencia de cargos ni autoridad. Un cambio de aplicabilidad requiere motivo registrado y no elimina la celda.

Contrato vigente de M7: «Sí», prioridad baja, por la decisión P-01 adoptada el 05/12/2026 como interpretación del párrafo general de la sección F de docs/D0_PREVERIX.md. La revisión P-01 incorpora el cambio del «No» anterior a «Sí» tanto al D0 Markdown como a docs/D0.pdf, en concordancia con esta matriz. La distancia respecto de la especificación justifica la prioridad baja dentro del alcance de investigación. Véase [P-01](../../docs/validacion.md#p-01-aplicabilidad-vigente-de-m7).

| ID | Familia | Nivel | Aplica al alcance | Prioridad | Hipótesis |
| --- | --- | --- | --- | --- | --- |
| M1 | Compras de bienes | Gerencia | Sí | Media | Define políticas. |
| M2 | Compras de bienes | Jefatura | Sí | Alta, crítica | Coordina abastecimiento. |
| M3 | Compras de bienes | Profesional | Sí | Alta, crítica | Gestiona cotizaciones. |
| M4 | Materiales y almacenes | Gerencia | Sí | Baja | Sin función directa acreditada en catálogo. |
| M5 | Materiales y almacenes | Jefatura | Sí | Media | Supervisa catalogación. |
| M6 | Materiales y almacenes | Profesional | Sí | Alta | Codifica materiales. |
| M7 | Usuario técnico | Gerencia | Sí | Baja | Lejos de la especificación según hipótesis inicial. |
| M8 | Usuario técnico | Jefatura | Sí | Alta, crítica | Especifica material. |
| M9 | Usuario técnico | Profesional | Sí | Media | Ingeniería de confiabilidad. |

Consultas manuales iniciales: M3 «Las Bambas comprador abastecimiento registro proveedores» / «Las Bambas buyer procurement supplier registration»; M2 «Las Bambas abastecimiento proyectos jefe compras» / «Las Bambas projects sourcing head of procurement»; M8 «Las Bambas superintendente mantenimiento planta» / «Las Bambas maintenance superintendent plant». No constituyen búsqueda automática del producto.

### Estado de investigación de la celda

Tener un registro en una celda no basta para considerarla cubierta. Cada celda tiene un único estado de investigación, distinto de los estados E y V:

| Estado de investigación | Condición |
| --- | --- |
| Sin investigar | No hay ningún registro, ni búsqueda manual anotada, asociados a la celda. |
| Sin evidencia suficiente | Hay búsqueda manual anotada o registros, pero ninguno cumple todas las condiciones de «con evidencia útil» (por ejemplo: solo propuestas pendientes, solo E5, solo E7, solo vigencia V2 o V3, o falta de respaldo oficial). Se muestra la causa. |
| En conflicto | Hay contradicción o ambigüedad que impide resolver el atributo o su pertinencia (E6 con ese motivo). E6 solo por insuficiencia queda «Sin evidencia suficiente». |
| Con evidencia útil | Existe al menos un registro asociado a la celda que cumple todo lo siguiente: versión activa aprobada; pertinente a la familia y nivel de la celda; respaldado por fuente oficial pública del cliente con fragmento (E1; corroboración adicional registrada aparte); vigencia V1; sin conflicto abierto. |

Precedencia: «en conflicto» prevalece sobre los demás; luego «con evidencia útil»; luego «sin evidencia suficiente»; «sin investigar» solo si no hay nada. Una celda de prioridad baja (M4, M7) conserva su estado y puede generar una tarea de prioridad baja. Si una celda se declara no aplicable con motivo, sigue visible y no genera tarea de investigación mientras conserve esa condición.

«Con evidencia útil» significa cobertura documental. No equivale a exhaustividad (puede haber más cargos no hallados) ni a autoridad de compra (la autoridad es un atributo documentado aparte). El auditor y el reporte no deben usar esas expresiones para describirla.

## Cobertura que Kiro debe formalizar

Mínimo doce requisitos, al menos dos por componente, cada uno con historia de usuario y criterios EARS en español. Se propone un conjunto de quince. R-09 a R-15 son comportamientos adicionales que Kiro formalizará, no funciones opcionales.

| ID | Componente | Historia de usuario de partida | Comportamiento y comprobación exigidos |
| --- | --- | --- | --- |
| R-09 | C3 | Como operador, quiero filtrar cargos para identificar información pertinente. | Cuando aplique filtros por familia, nivel, evidencia y vigencia, el sistema debe mostrar solo coincidencias, con fuentes y E/V visibles, E5 rotulado y DEMO separado. Resultado vacío no implica inexistencia. |
| R-10 | C1 | Como operador, quiero conservar la ficha del expediente para mantener el contexto comercial. | Cuando guarde la ficha, el sistema debe conservar cliente, oferta, ruta, objetivo y tres decisiones, y permitir consultarlos después en el entorno elegido. Cada entorno contiene el único cliente del caso. |
| R-11 | C1 | Como operador, quiero corregir la ficha del expediente sin perder su historial para conocer cambios. | Cuando corrija la ficha o una afirmación del expediente, el sistema debe crear versión nueva y dejar la anterior histórica sustituida, con autor, fecha y motivo. Solo una queda activa; la anterior se consulta íntegra. |
| R-12 | C4 | Como operador, quiero revisar extracciones para controlar su incorporación al directorio. | Cuando llegue JSON válido, el sistema debe guardar propuestas con fuente, fragmento literal localizable y estado sugerido. Solo la revisión humana aprueba o rechaza con motivo, sin crear vigencia automáticamente. |
| R-13 | C5 | Como operador, quiero obtener vacíos sin IA para continuar investigando. | Cuando no pueda completarse la operación con Gemini ni con Groq según K.6, falle MCP o n8n, o se agote el presupuesto local, el sistema debe conservar datos y permitir auditoría PHP, registro manual y reporte, informando la causa y sin inventar resultados. |
| R-14 | C6 | Como operador, quiero plan y reporte respaldados para decidir los próximos pasos. | Cuando solicite un plan, el sistema debe consultar por MCP de lectura y devolver acciones, cargo o desconocido, canal o desconocido, pertinencia, confianza y fuentes. El reporte real separa hechos, hipótesis, testimonios y limitaciones, excluye DEMO y permite impresión HTML. No envía mensajes ni crea RFQ. |
| R-15 | C4 y C6; apoyo IA de C5 | Como operador, quiero continuar con Gemini cuando Groq agote cuota/tokens o no esté disponible para conservar el trabajo y obtener una respuesta revisable. | Cuando se confirme agotamiento de cuota/tokens o Groq responda HTTP 503, y exista presupuesto local y configuración Gemini válida, el sistema debe intentar Gemini una sola vez para esa operación, registrar motivo/proveedor/modelo y validar el mismo contrato JSON. Si Groq no está configurado, Gemini se usa directamente; si Gemini falla o el presupuesto está agotado, debe informar la causa y mantener la alternativa manual. |

Distribución: C1 R-10/R-11; C2 R-01/R-02/R-04/R-07; C3 R-06/R-09; C4 R-08/R-12; C5 R-03/R-13; C6 R-05/R-14. R-15 añade cobertura transversal a C4/C6 y al apoyo IA opcional de C5. Registrar cobertura transversal sin duplicar requisitos equivalentes.

Cada requisito generado tendrá ID estable, componente, historia «Como…, quiero…, para…», criterios identificables, condición y respuesta observables y origen/invariante cuando corresponda. No aceptar «rápido», «seguro» o «inteligente» como únicos criterios. Incluir entradas válidas, rechazos relevantes y fallos que afecten las reglas.

No confundir este steering con requirements.md. El resultado generado debe tener historias completas y criterios EARS identificables. Reglas y catálogos se rigen por reglas-preverix.md; tecnologías y fallos por tech.md; nombres y rutas por structure.md.
