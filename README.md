# PREVERIX · Rocha Luna

**Estado del proyecto.** Especificación documentada y revisada. La implementación del PMV y sus pruebas de ejecución siguen pendientes.

El plan contiene **57 tareas en 24 oleadas**, con implementación y verificación previstas para **107 criterios y 8 invariantes**. Las decisiones y los casos que necesitan aclaración están en el [cierre de la revisión documental](.kiro/specs/preverix-pmv/tasks.md#cierre-de-la-revisión-documental).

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
| D0 académico compacto | [D0.pdf](docs/D0.pdf) | Preparado; revisión P-01, A-G, cuatro páginas; M7 «Sí», prioridad baja. |
| D0 Markdown ampliado | [D0.md](docs/D0.md) | Preparado; base documental de requisitos, diseño y tareas. |
| Producto y alcance | [product.md](.kiro/steering/product.md) | Preparado e incorporado como contexto de la especificación. |
| Stack y políticas técnicas | [tech.md](.kiro/steering/tech.md) | Preparado; decisión de motor y verificación de versiones, modelos e integraciones pendientes. |
| Estructura y convenciones | [structure.md](.kiro/steering/structure.md) | Preparado e incorporado como contexto del diseño. |
| Reglas e invariantes | [reglas-preverix.md](.kiro/steering/reglas-preverix.md) | Preparado; INV-1 a INV-8 trazados en el plan de tareas. |
| Requisitos | [requirements.md](.kiro/specs/preverix-pmv/requirements.md) | Generado y revisado; correcciones documentadas. Cierre integral de trazabilidad y precisiones pendientes. |
| Diseño | [design.md](.kiro/specs/preverix-pmv/design.md) | Arquitectura, modelo y contratos. Define el rechazo íntegro de lotes C4 inválidos y la auditoría restringida de sus salidas. |
| Tareas | [tasks.md](.kiro/specs/preverix-pmv/tasks.md) | Orden de ejecución, bloqueos y matriz de verificación. Todas las tareas están pendientes de ejecución. |
| Fuente obligatoria | [ADR-001](docs/adr/ADR-001-fuente-obligatoria.md) | Preparado e incorporado al diseño y al plan de tareas; cumplimiento en ejecución pendiente. |
| Historial inmutable | [ADR-002](docs/adr/ADR-002-historial-inmutable.md) | Preparado e incorporado al diseño y al plan de tareas; cumplimiento en ejecución pendiente. |
| Validación y registro IA | [validacion.md](docs/validacion.md) | Revisiones y correcciones registradas; tablas A/B y referencias al estado anterior pendientes de actualización. |
| Exclusiones de Git | [.gitignore](.gitignore) | Configuración con secretos, archivos locales de XAMPP, datos locales, estado de n8n y artefactos de Python. |

## Entorno previsto y pendientes

El núcleo manual requiere PHP y MySQL. El diseño registra MariaDB 10.4.32 en el XAMPP local y mantiene pendiente la decisión de motor. Las credenciales de DEMO y real se configuran por separado en `.env`. La configuración de MCP, n8n y los proveedores de IA solo se requiere en los recorridos que los usan. Gemini es el proveedor principal y Groq se reserva para el agotamiento confirmado de cuota o tokens. [Configuración y políticas técnicas](.kiro/steering/tech.md).

- Confirmar las versiones de PHP, Python y SDK MCP, decidir y comprobar el transporte n8n–MCP y calificar los modelos por componente. [Bloqueos del plan](.kiro/specs/preverix-pmv/tasks.md#bloqueos-del-plan).
- Resolver las precisiones de diseño pendientes y actualizar las tablas A y B de validación con evidencia verificable. [Cierre de la revisión documental](.kiro/specs/preverix-pmv/tasks.md#cierre-de-la-revisión-documental) · [Registro de validación](docs/validacion.md).
- Ejecutar el plan según sus oleadas y registrar la evidencia de funcionamiento de cada criterio e invariante. [Matriz de verificación](.kiro/specs/preverix-pmv/tasks.md#cobertura-por-criterio-de-aceptación).

Mantén los respaldos de bases, exportaciones con datos reales y demás material local fuera de Git. Si se guardan dentro del proyecto, usa `.local/`. Guarda los secretos de n8n en su almacén local de credenciales.
