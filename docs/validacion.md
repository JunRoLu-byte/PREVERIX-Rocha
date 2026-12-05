# Validación de PREVERIX PMV

Fecha: 05/12/2026. Base: D0_PREVERIX.md aportado y Documento 2 adjunto. Herramienta de esta preparación: ChatGPT. Estado: documentos auxiliares preparados; generación y revisión de Specs en Kiro pendientes. No se adjuntaron requirements.md, design.md ni tasks.md generados por Kiro. No se afirma haberlos validado ni haber probado implementación.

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

Esta tabla indica el mapeo previsto. Después de generar requisitos, reemplazar el estado por los criterios reales. No renumerar por reutilizar el paquete de veinte requisitos de una revisión anterior: la base actual propone R-09–R-15 con significados propios.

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

No se han observado salidas de Kiro en esta preparación. Los siguientes registros están pendientes; no son cinco correcciones inventadas ni se computan como realizadas.

| Registro | Qué generó Kiro: cita y archivo/versión | Por qué era incorrecto o insuficiente para PREVERIX | Cómo quedó: cambio y referencia final |
| --- | --- | --- | --- |
| K-01 | Pendiente de observar | Pendiente | Pendiente |
| K-02 | Pendiente de observar | Pendiente | Pendiente |
| K-03 | Pendiente de observar | Pendiente | Pendiente |
| K-04 | Pendiente de observar | Pendiente | Pendiente |
| K-05 | Pendiente de observar | Pendiente | Pendiente |

Registrar la salida original antes de corregirla, su causa específica y el resultado. Si hay menos de cinco casos reales, declarar el número observado sin atribuir errores ficticios. Revisar alcance/stack, fuente obligatoria, separación de entidades, E/V/historial y confianza como focos de revisión; estos focos no son hallazgos de Kiro.

### Decisiones de esta preparación, separadas de Kiro

| ID | Hallazgo o condición | Decisión aplicada |
| --- | --- | --- |
| P-01 | D0 F declara las nueve celdas aplicables, pero M7 tiene «No». | En product.md y D0.pdf se usa M7 «Sí», prioridad baja, conforme al texto general. No afirma existencia real y no modifica el archivo D0 original. |
| P-02 | E6 también representa insuficiencia; no todo E6 es conflicto. | El estado de celda examina el motivo: insuficiencia sola → «Sin evidencia suficiente»; contradicción/ambigüedad → «En conflicto». |
| P-03 | Documento 2 exige Gemini; D0 agrega Groq. | Se conserva la extensión explícita del equipo, separada del stack exigido; mismo contrato, límites y revisión, sin afirmar que el curso la exige. |
| P-04 | D0 amplio A–N y exigencia propia de PDF compacto A–G. | El PDF resume el núcleo en cuatro páginas A4, cuerpo 11; las reglas ampliadas se distribuyen en steering. |
| P-05 | No se conocen equipo, integrantes completos, versiones/modelos ni Specs finales. | Valores pendientes explícitos; no inventar identidad, entorno instalado, referencias ni resultados. |

## D. Registro de uso de IA

| Herramienta | Uso real en esta preparación | Estado |
| --- | --- | --- |
| ChatGPT | Lectura de D0 y Documento 2; redacción de README, steering, ADR, validación, PDF y empaquetado. | Utilizado. |
| Kiro | Generación de requirements.md, design.md y tasks.md. | Pendiente en el proyecto del usuario. |
| Gemini / Groq | Proveedores del futuro producto, no herramientas usadas para simular hechos. | No ejecutados en esta preparación. |


### Prompt sugerido para usar después, todavía no ejecutado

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

README y steering preparados; dos ADR con sus cuatro partes y D0.pdf incluidos. Completar equipo y responsabilidades; verificar versiones/modelos y motor MySQL; generar y revisar los tres archivos Specs; cerrar A/B con referencias existentes y C con cinco correcciones observadas; registrar prompts reales; revisar enlaces/secretos y publicar el repositorio. La preparación documental no acredita una implementación ni la calificación final.
