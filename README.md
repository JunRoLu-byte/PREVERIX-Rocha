# PREVERIX · Equipo N

Número y nombre definitivo del equipo: **por completar**.

| Integrante | Responsabilidad |
| --- | --- |
| Junior Rocha Luna | Autor del D0; distribución final de archivos por completar. |
| Otros integrantes | Por completar por el equipo. |

## Descripción del PMV en cinco líneas

PREVERIX organiza evidencia permitida de Las Bambas para un proveedor de rejillas, plataformas y tuberías FRP/PRFV.  
Su usuario es el responsable comercial, que registra fuentes y revisa propuestas antes de publicarlas.  
Separa organización, sede, cargo, persona, vínculo y autoridad documentada, conservando fechas e historial.  
Ofrece expediente, evidencias, directorio/mapa, extractor, auditor y estratega con reporte HTML imprimible.  
Identifica cargos o canales pertinentes para R00 y propone pasos hacia R01, sin prometer ventas, inventar RFQ ni efectuar contacto.

## Documentos del repositorio

| Documento | Enlace | Estado |
| --- | --- | --- |
| D0 académico compacto | [D0.pdf](docs/D0.pdf) | Revisión P-01, A–G, cuatro páginas; M7 «Sí», prioridad baja. |
| D0 Markdown ampliado | [D0_PREVERIX.md](docs/D0_PREVERIX.md) | Revisión P-01; M7 «Sí», prioridad baja, coherente con el steering y el PDF. |
| Producto y alcance | [product.md](.kiro/steering/product.md) | Preparado. |
| Stack y políticas técnicas | [tech.md](.kiro/steering/tech.md) | Preparado; versiones/modelos por verificar. |
| Estructura y convenciones | [structure.md](.kiro/steering/structure.md) | Preparado. |
| Reglas e invariantes | [reglas-preverix.md](.kiro/steering/reglas-preverix.md) | Preparado. |
| Requisitos | [requirements.md](.kiro/specs/preverix-pmv/requirements.md) | Pendiente de generación y revisión en Kiro. |
| Diseño | [design.md](.kiro/specs/preverix-pmv/design.md) | Pendiente de generación y revisión en Kiro. |
| Tareas | [tasks.md](.kiro/specs/preverix-pmv/tasks.md) | Pendiente de generación en Kiro; no ejecutar en Día 2. |
| Fuente obligatoria | [ADR-001](docs/adr/ADR-001-fuente-obligatoria.md) | Decisión propuesta para integrar al diseño. |
| Historial inmutable | [ADR-002](docs/adr/ADR-002-historial-inmutable.md) | Decisión propuesta para integrar al diseño. |
| Validación y registro IA | [validacion.md](docs/validacion.md) | Base preparada; completar evidencia real de Kiro. |
| Exclusiones de Git | [.gitignore](.gitignore) | Preparado. |

Los enlaces a los tres archivos de spec son destinos previstos: los archivos no se han creado en este paquete. El repositorio queda completo cuando Kiro los genere, el equipo los revise y complete validacion.md. No se han incorporado marcadores vacíos que aparenten especificaciones terminadas.

## Uso en Kiro

1. Abrir esta carpeta como proyecto; completar número de equipo e integrantes.
2. Adjuntar o referenciar el D0_PREVERIX.md revisado como contexto de trabajo y leer los cuatro archivos de steering. Su contenido ampliado se distribuye en estos archivos; el PDF contiene el núcleo A–G. Ambos D0 y el steering incorporan M7 «Sí», prioridad baja, conforme a [P-01](docs/validacion.md#p-01-aplicabilidad-vigente-de-m7).
3. Solicitar una especificación `preverix-pmv` en flujo Requirements-First. Generar primero requirements.md, conservar R-01–R-08 y formalizar R-09–R-15 con al menos dos requisitos por componente.
4. Revisar requisitos antes de generar design.md. El diseño debe incluir C4 contexto/contenedores, modelo de nueve entidades con restricciones, tres pares JSON y al menos cinco pantallas. Incorporar decisiones ADR y comprobar su consistencia.
5. Generar y revisar tasks.md sin implementar ni ejecutar tareas durante el Día 2.
6. Completar validacion.md con criterios y elementos realmente existentes, cinco correcciones observadas y prompts literales. No confundir comprobación documental con pruebas de software.

## Decisiones de preparación

El 05/12/2026 se adopta la opción A: M7 «Sí», prioridad baja, como interpretación del párrafo general de la sección F del D0 Markdown. La revisión P-01 incorpora esta decisión a docs/D0_PREVERIX.md y docs/D0.pdf, en concordancia con product.md y reglas-preverix.md. El cambio del «No» anterior queda documentado en el historial de P-01. La aplicabilidad no afirma existencia de un cargo ni autoridad. Alcance, motivo y comprobaciones en [P-01](docs/validacion.md#p-01-aplicabilidad-vigente-de-m7).

E6 por insuficiencia no se trata automáticamente como conflicto. Groq se conserva como extensión definida por el equipo, mientras Gemini sigue siendo el proveedor exigido por el Documento 2. Detalles en validacion.md y tech.md.

## Entrega académica

Publicar un repositorio público con la estructura de structure.md. En Padlet: título `D2 · Equipo N · Especificación PREVERIX`, un único enlace al repositorio y descripción de integrantes/responsabilidades. El Documento 2 fija 10:00 p. m.; confirmar la fecha de sesión con el curso. Verificar acceso sin sesión y ausencia de secretos antes de publicar. Este paquete no acredita commit, push ni publicación.
