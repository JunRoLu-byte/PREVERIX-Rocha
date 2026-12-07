# Prompt del extractor

La biblioteca conserva las versiones del prompt para revisión del equipo. `extractor_v2.md` es la redacción compacta vigente, preparada con asistencia de Codex; `extractor_v1.md` se conserva como antecedente. La aplicación no simula extracción IA cuando falta su configuración.

En «Extraer afirmaciones», seleccione `extractor_v2.md` en «Prompt del equipo». Una apertura nueva de la pantalla selecciona la versión más reciente; un formulario que conserva la selección anterior puede seguir mostrando v1.

Abra «Extraer afirmaciones» y despliegue «Biblioteca de prompts del equipo». Pegue el cuerpo de sus instrucciones y guarde una versión nueva. La aplicación crea `extractor_v1.md`, luego `extractor_v2.md`, etc., con encabezado; nunca sobrescribe una versión existente. Revise y complete en el archivo la descripción concreta de los cambios antes de entregar la bitácora.

Para redactarlo, consulte §3 del reto D4, el Paso 2 del plan y `app/extractor-schema.json`. Debe explicar qué extraer, cómo copiar el fragmento literal, separar título/traducción, marcar inferencias y vacantes, conservar experiencias de persona y reportar instrucciones incrustadas sin obedecerlas. Para unidades organizativas use el tipo externo `organizacion`; el operador revisa el mapeo antes de incorporar.

La respuesta debe contener solo el JSON obligatorio, sin estado de evidencia ni vigencia. El código calcula ambos. No escriba claves API, contraseñas, SQL ni IDs internos en el prompt. El tamaño conjunto del prompt y texto fuente está limitado a 8000 caracteres.

La v1 ocupa 12 290 caracteres y supera ese límite incluso sin fuente. La v2 ocupa 5490 caracteres y deja 2510 para el texto fuente, contando el archivo completo tal como lo carga PHP. Los textos A/B/C caben completos con v2. Para textos mayores, prepare otra versión más breve conservando las reglas y compruebe la suma; no recorte hechos automáticamente. El límite de 6000 caracteres del editor se aplica al cuerpo y su encabezado también cuenta al extraer.
