# Prompt del extractor

La biblioteca conserva las versiones del prompt para revisión del equipo. `extractor_v3.md` es la redacción compacta vigente; `extractor_v1.md` y `extractor_v2.md` se conservan intactas como antecedentes versionados. La aplicación no simula extracción IA cuando falta su configuración.

En «Extraer afirmaciones», seleccione `extractor_v3.md` en «Prompt del equipo». Una apertura nueva de la pantalla selecciona automáticamente la versión más reciente y muestra el tamaño exacto en caracteres y el margen disponible bajo el tope de 8 000 caracteres; un formulario que conserva una selección anterior (por ejemplo `extractor_v1.md`) disparará el aviso «El prompt y el texto juntos superan 8000 caracteres».

Abra «Extraer afirmaciones» y despliegue «Biblioteca de prompts del equipo». Pegue el cuerpo de sus instrucciones y guarde una versión nueva. La aplicación crea `extractor_v1.md`, luego `extractor_v2.md`, `extractor_v3.md`, etc., con encabezado; nunca sobrescribe una versión existente. Revise y complete en el archivo la descripción concreta de los cambios antes de entregar la bitácora.

Para redactarlo, consulte §3 del reto D4, el Paso 2 del plan y `app/extractor-schema.json`. Debe explicar qué extraer, cómo copiar el fragmento literal, separar título/traducción, dividir enumeraciones de funciones y experiencias en propuestas atómicas individuales, marcar inferencias y vacantes, conservar experiencias de persona y reportar instrucciones incrustadas sin obedecerlas. Para unidades organizativas use el tipo externo `organizacion`; el operador revisa el mapeo antes de incorporar.

La respuesta debe contener solo el JSON obligatorio, sin estado de evidencia ni vigencia. El código calcula ambos. No escriba claves API, contraseñas, SQL ni IDs internos en el prompt. El tamaño conjunto del prompt y texto fuente está limitado a 8000 caracteres.

- `extractor_v1.md`: ocupa 12 290 caracteres y supera ese límite incluso sin fuente.
- `extractor_v2.md`: ocupa 5 490 caracteres y deja 2 510 para el texto fuente.
- `extractor_v3.md`: ocupa 5 098 caracteres y deja **2 902 caracteres** para el texto fuente (contando el archivo completo con encabezado YAML tal como lo carga PHP), además de exigir explícitamente con regla y ejemplo la separación atómica de experiencias enumeradas. Los textos A (total 5 475), B (total 5 348) y C (total 5 414) caben con amplio margen. El límite de 6 000 caracteres del editor web se aplica al cuerpo y su encabezado también cuenta al extraer.

## Prompt del Agente Estratega R01 (Día 5)

- `estratega_v1.md`: versión inicial del equipo para el Agente Estratega R01 (Ruta A), con encabezado estándar (`proposito`, `version`, `herramientas`, `salida`, `reglas`, `cambios_respecto_de_la_version_anterior`), las 7 reglas obligatorias del Documento 5 (§4.3) y el esquema JSON cerrado de `plan_r01` (5 a 8 pasos cubriendo los 6 hitos R01), `vacios_que_limitan_el_plan` y `advertencia: "El plan no garantiza una solicitud de cotización."`.
