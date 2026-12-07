**UNIVERSIDAD NACIONAL DE CAÑETE**

Escuela Profesional de Ingeniería de Sistemas · Inteligencia Artificial · VI ciclo · 2026-II

**RETO PREVERIX**

Día 3 · Base de evidencias y aplicación núcleo

**Documento 3 de 6 · De la especificación al software que funciona**

Docente: Dra. Amanda Durán Carhuamaca

# **1\. Dónde estamos**

El Día 2 dejó la especificación en el repositorio. Hoy se construyen, **sin IA dentro del producto**, los tres primeros componentes del PMV: la ficha de expediente, la base de evidencias y el directorio. La IA entra al producto recién mañana; hoy solo ayuda a escribir el código.

| Insumo | design.md y tasks.md del Día 2, corregidos con las observaciones recibidas. |
| :---- | :---- |
| **Producto de hoy** | Base de datos con datos semilla y aplicación web de cuatro pantallas, en el mismo repositorio. |
| **Publicación en Padlet** | **Una sola:** un video de hasta 3 minutos con la aplicación funcionando. |
| **Hora límite** | **10:00 p. m.** Se califica el último commit anterior a esa hora. |
| **Herramientas** | XAMPP (PHP y MySQL), Visual Studio Code o Antigravity con agente de código, GitHub. |

# **2\. Qué se agrega al repositorio**

preverix-equipoN/  
├─ database/  
│  ├─ schema.sql  
│  └─ seed.sql  
├─ app/                      (aplicación PHP)  
│  └─ config.example.php     (sin credenciales reales)  
└─ docs/  
   └─ bitacora-dia3.md

El README.md se actualiza con los pasos de instalación: importar los dos archivos SQL, copiar la configuración y abrir la dirección local de la aplicación.

# **3\. La base de evidencias**

## **3.1 schema.sql: los invariantes se cumplen en la base**

Un invariante que solo se valida en el formulario se rompe con la primera inserción directa. Por eso hoy cada invariante se hace cumplir **en la base de datos**; el formulario lo valida además, no en su lugar.

| Código | Mecanismo exigido en la base |
| :---- | :---- |
| **INV-1** | En la tabla de afirmaciones, la referencia a la fuente es obligatoria (NOT NULL) y tiene clave foránea. |
| **INV-2** | En la tabla de cargos hay tres campos: título original, idioma del título y traducción. La traducción admite nulo. |
| **INV-3** | Cargo, persona y vínculo son tablas distintas. En vínculo, la referencia al cargo admite nulo. La tabla de personas no tiene ningún campo de cargo. |
| **INV-4** | En la tabla de fuentes, la fecha de consulta es obligatoria y la fecha del dato admite nulo. |
| **INV-5** | Estado de evidencia y vigencia son campos ENUM (o con CHECK) que aceptan exactamente los siete y los tres valores del caso. |
| **INV-6** | La tabla de afirmaciones tiene número de versión e indicador de histórico. La aplicación nunca actualiza el valor de una afirmación: inserta una versión nueva. |
| **INV-8** | Todo registro simulado lleva un código que empieza por DEMO-. No existen columnas de correo ni de teléfono. |

INV-7 (instrucciones dentro de una fuente) se prueba el Día 4\.

## **3.2 seed.sql: datos semilla mínimos**

| Entidad | Mínimo | Condiciones |
| :---- | ----- | :---- |
| **Organización** | 1 | Real. Razón social, nombre comercial, alias en español e inglés y dominio oficial, tomados de fuentes oficiales del cliente. |
| **Fuentes** | 6 | Tres oficiales reales, con enlace y fecha de consulta, y tres simuladas, con código DEMO-. |
| **Cargos** | 10 | Tres familias y tres niveles como mínimo; dos con título original en inglés y su traducción; dos sin titular. |
| **Personas** | 8 | Todas simuladas (DEMO-). Dos sin cargo conocido. |
| **Vínculos** | 8 | Seis con cargo y dos con el cargo en nulo. |
| **Afirmaciones** | 25 | Cubren los siete estados de evidencia y los tres de vigencia. Tres sobre la organización, con fuente oficial real. Una con dos versiones. |
| **Celdas de matriz** | 9 | Las de la sección F del D0. |
| **Expediente** | 1 | La ficha del caso. |
| **Acciones** | 6 | Los hitos del plan R01, todos en «pendiente»: registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización. |

## **3.3 Regla de datos simulados**

* Lo real se limita a la organización y a sus fuentes oficiales. **Ninguna persona real** entra a la base.

* Todo cargo, persona o fuente que no provenga de una fuente oficial real lleva código DEMO- y la aplicación lo muestra con la etiqueta **«Simulado»**.

* Las afirmaciones sobre personas simuladas apuntan a fuentes simuladas. Nunca se atribuye un dato inventado a una fuente real.

# **4\. La aplicación núcleo**

| Pantalla | Qué hace | Qué debe verse |
| :---- | :---- | :---- |
| **P1. Ficha de expediente** | Crea y edita el expediente del caso. | Validación de los campos obligatorios: cliente, país, oferta y objetivo. |
| **P2. Directorio** | Lista cargos y personas, con filtros por familia, nivel, estado de evidencia y vigencia. | Estado y vigencia de cada dato; etiqueta «Simulado»; lo «Sugerido por PREVERIX» con un estilo distinto al de un hecho; cargos sin titular y personas sin cargo. |
| **P3. Detalle con evidencia** | Muestra las afirmaciones de un cargo o de una persona, atributo por atributo. | Fuente con su enlace, fecha del dato y fecha de consulta; título original y traducción por separado; historial de versiones. |
| **P4. Registrar o corregir afirmación** | Registra una afirmación nueva o corrige una existente. | No permite guardar sin fuente. Una corrección crea una versión nueva y deja la anterior como histórica. |

**Reglas técnicas:** acceso a la base con PDO y sentencias preparadas, sin concatenar texto del usuario en las consultas; credenciales en un archivo de configuración que no se sube al repositorio; sin frameworks.

# **5\. Cinco pruebas en vivo**

Estas pruebas se ejecutan frente a la cámara. Son la evidencia de que los invariantes se cumplen.

| Prueba | Qué se hace | Resultado esperado |
| ----- | :---- | :---- |
| **V1** | Intentar guardar una afirmación sin fuente: primero desde P4 y luego con un INSERT directo en phpMyAdmin. | El formulario lo impide y la base devuelve error. El directorio no cambia. |
| **V2** | Abrir en P3 un cargo cuyo título original está en inglés. | Se ven el título original y la traducción en campos distintos. |
| **V3** | Filtrar en P2 hasta mostrar un cargo sin titular y una persona sin cargo. | Ambos registros existen y se muestran sin error. |
| **V4** | Corregir desde P4 el valor de una afirmación. | Aparece la versión 2 como vigente y la versión 1 como histórica. |
| **V5** | Mostrar en P2 una afirmación «Confirmado por el cliente» junto a otra «Sugerido por PREVERIX». | Se distinguen a simple vista; los registros simulados llevan su etiqueta. |

# **6\. Régimen de uso de IA para hoy**

El código lo genera el agente de Visual Studio Code o de Antigravity a partir de la especificación. El equipo dirige, revisa y **explica**: lo que el equipo no pueda explicar no está terminado.

| Prompt | Qué debe incluir |
| :---- | :---- |
| **1\. Esquema** | El prompt base que aparece a continuación. |
| **2\. Datos semilla** | Los mínimos de la sección 3.2 y la regla de la sección 3.3. Los datos reales de la organización los entrega el equipo, con su enlace; el agente no los inventa. |
| **3\. Aplicación** | Una pantalla por prompt, con las reglas técnicas de la sección 4\. Al terminar cada pantalla, el agente indica en qué líneas se hace cumplir cada invariante. |
| **4\. Revisión** | Se pide al agente que intente romper cada invariante y que informe el resultado. |

**Prompt base para el esquema** (completar el corchete):

| Lee .kiro/specs/preverix-pmv/design.md y .kiro/steering/reglas-preverix.md. Genera database/schema.sql para MySQL sobre XAMPP con las nueve entidades del diseño. Haz cumplir en la base, con restricciones, los invariantes INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8, con estos mecanismos: \[tabla de la sección 3.1\]. No agregues tablas ni campos que no estén en el diseño. Antes de escribir el archivo, lista cada invariante con la restricción que usarás y espera mi confirmación. |
| :---- |

Si al construir se descubre que el diseño estaba incompleto o equivocado, se corrige design.md y el cambio se declara como **enmienda** en la bitácora. No se cambia el diseño en silencio.

# **7\. Contenido exigido en bitacora-dia3.md**

| Bloque | Contenido |
| :---- | :---- |
| **A. Prompts** | Los prompts principales, en texto literal, con la herramienta usada. |
| **B. Tres explicaciones** | Tres fragmentos de código o de SQL elegidos por el equipo, cada uno explicado en palabras propias: qué hace y qué invariante hace cumplir. |
| **C. Tareas** | Estado de las tareas de tasks.md: hechas hoy, pendientes y descartadas con su razón. |
| **D. Enmiendas al diseño** | Cada cambio a design.md: qué decía, qué dice ahora y por qué. |
| **E. Fuentes oficiales** | Las tres fuentes reales de la organización: enlace, fecha de consulta y qué dato se tomó de cada una. |

# **8\. Secuencia sugerida (3 h 15 min)**

| Paso | Actividad | Tiempo |
| ----- | :---- | :---- |
| **1** | Consultar las fuentes oficiales de la organización y anotar enlace, fecha y dato. | 20 min |
| **2** | Generar y revisar schema.sql; importarlo en XAMPP. | 35 min |
| **3** | Generar y revisar seed.sql; comprobar los mínimos con consultas de conteo. | 30 min |
| **4** | Construir las cuatro pantallas, una por una. | 70 min |
| **5** | Ejecutar las cinco pruebas y corregir lo que falle. | 20 min |
| **6** | Completar la bitácora y el README; hacer commit y push. | 20 min |
| **7** | Grabar el video y publicarlo. | Antes de las 9:45 p. m. |

# **9\. El video y su publicación**

El video es una grabación de pantalla con la aplicación real ejecutándose y la voz de al menos un integrante. No lleva diapositivas. Dura como máximo 3 minutos; lo que ocurra después del minuto 3:00 no se califica.

| Tiempo | Qué se muestra |
| :---- | :---- |
| **0:00 – 0:15** | Equipo, repositorio y último commit en pantalla. |
| **0:15 – 0:45** | P1: creación del expediente del caso. |
| **0:45 – 1:20** | P2: filtros del directorio, con las pruebas V3 y V5. |
| **1:20 – 1:55** | P3: detalle con evidencia, con la prueba V2. |
| **1:55 – 2:30** | Prueba V1: rechazo en el formulario y en la base. |
| **2:30 – 3:00** | Prueba V4: corrección con versión nueva e histórico. |

* **Título de la publicación:** D3 · Equipo N · Base de evidencias PREVERIX

* **Adjunto:** un único video, como archivo o como enlace de YouTube (no listado) o de Drive con acceso para cualquier persona que tenga el enlace.

* **Descripción:** enlace al repositorio, integrantes y parte de la que cada uno fue responsable.

* **Hora límite:** 10:00 p. m.

# **10\. Rúbrica del Día 3 (escala vigesimal)**

| Criterio | Logrado | En proceso | No logrado | Pts. |
| :---- | :---- | :---- | :---- | ----- |
| **Esquema e invariantes** | Nueve entidades y los siete invariantes de la sección 3.1 se hacen cumplir en la base. **(6)** | Nueve entidades, pero hasta dos invariantes solo se validan en la aplicación o faltan. **(3)** | Faltan entidades, o más de dos invariantes sin cumplir. **(0)** | 6 |
| **Datos semilla** | Todos los mínimos de la sección 3.2; tres fuentes oficiales reales con enlace y fecha; todo lo simulado con DEMO-. **(4)** | Incumple hasta dos mínimos. **(2)** | Incumple más de dos, hay datos simulados sin identificar o hay personas reales. **(0)** | 4 |
| **Aplicación** | Las cuatro pantallas funcionan contra la base y muestran lo exigido. **(4)** | Funcionan tres, o falta un elemento visible exigido. **(2)** | Funcionan dos o menos, o los datos están fijos en el código. **(0)** | 4 |
| **Pruebas en vivo** | Las cinco pruebas se ven en el video con el resultado esperado. **(4)** | Se ven tres o cuatro. **(2)** | Se ven dos o menos, o el video no muestra la aplicación ejecutándose. **(0)** | 4 |
| **Repositorio y bitácora** | Instalación reproducible desde el README; bitácora con sus cinco bloques; sin credenciales. **(2)** | Falta un bloque de la bitácora o un paso de instalación. **(1)** | Sin bitácora, o con credenciales en el repositorio. **(0)** | 2 |

**Regla de agregación:** la nota del día es la suma de los puntos de los cinco criterios (de 0 a 20). No hay niveles intermedios entre los descritos. Un video publicado fuera de hora se registra como no entregado (00).

# **11\. Errores frecuentes y su corrección**

| Error frecuente | Corrección |
| :---- | :---- |
| Validar el invariante solo en el formulario. | Restricción en la base (NOT NULL, clave foránea, ENUM o CHECK) y, además, validación en el formulario. |
| Corregir una afirmación con UPDATE. | Insertar una versión nueva y marcar la anterior como histórica (INV-6). |
| Guardar el cargo como texto dentro de persona. | Tablas separadas y un vínculo que las relaciona (INV-3). |
| Subir la contraseña de la base al repositorio. | config.example.php en el repositorio; el archivo real, en .gitignore. |
| Datos simulados sin etiqueta. | Código DEMO- y etiqueta «Simulado» en pantalla. |
| Video con diapositivas o con capturas. | Grabación de la aplicación en ejecución, con las cinco pruebas. |

# **12\. Lo que viene**

El Día 4 conecta la IA al producto: un extractor que convierte un texto fuente en afirmaciones y un verificador que decide cuáles entran a la base que hoy se construye.