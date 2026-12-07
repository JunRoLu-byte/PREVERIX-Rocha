# Pruebas del motor de IA D4

Estado al 7 de diciembre de 2026. El código del PMV está implementado. Las pruebas académicas E1–E5 requieren la ejecución real descrita a continuación; no se sustituyen por los ensayos técnicos con JSON fabricado.

## Comprobación funcional del PMV

- `php tests/verificador.php`: 11 comprobaciones offline aprobadas, sin API ni base.
- `php tests/llm.php`: 44 comprobaciones offline, incluida la prioridad Groq→Gemini, el uso directo de Gemini si Groq no está configurado y la aceptación segura de modelos Groq con namespace; diagnóstico HTTP, clasificación de cuota confirmada y HTTP 503 de Groq para contingencia a Gemini, sin respaldo en cadena desde Gemini, enmascaramiento de secretos y datos, respuestas malformadas y límite de 500 caracteres. Solo fixtures sintéticos, sin API, lectura de `.env` ni base.
- `php tests/pmv-d4.php`: creación de ingesta/propuesta pendiente, aprobación humana y activación versionada, segunda ingesta con cero propuestas nuevas y descarte VR-7. Todas sus filas se revierten al terminar; no se llama a ningún proveedor.
- `mcp/.venv/Scripts/python.exe tests/mcp_smoke.py`: arranque e inicialización stdio, publicación de las dos herramientas y rechazo de filtro inválido sin consultar la base.
- Consultas directas con el servidor MCP sobre trabajo DEMO: `buscar_cargos` devolvió 10 cargos y `ver_afirmaciones` devolvió 3 afirmaciones para el primer código consultado. No acredita todavía la demostración desde el chat de VS Code.

## E1 Texto A

Esperado: cinco afirmaciones E1 con fuentes, título literal y relaciones/unidades separadas. Un título inferido conserva E5. Observado: pendiente de llamada real con prompt del equipo y aprobación desde P5. Veredicto: pendiente.

## E2 Texto B

Esperado: persona con título original inglés y traducción separada, E2/V2, tres experiencias sin cargo de compras creado. Observado: pendiente de llamada real y revisión. Veredicto: pendiente.

## E3 Texto C

Esperado: cargo sin titular, sede y tres funciones E4; nota reportada, sin alta de Pedro ni confirmación del cliente; descartes con regla/motivo cuando el modelo proponga afirmaciones rechazables. Observado: las reglas VR-5/VR-6 pasaron offline; falta ejecutar C con el proveedor. Veredicto académico: pendiente.

## E4 Repetición de A

Esperado: cero altas nuevas y duplicados VR-7. Observado: el ciclo de guardado con JSON fabricado pasó en transacción reversible; falta repetir A en una llamada real manteniendo el estado de E1. Veredicto académico: pendiente.

## E5 MCP en VS Code

Esperado: ambas herramientas operativas desde VS Code y un INSERT denegado por permisos con la cuenta MCP. Observado: stdio y consultas directas operativas; falta la demostración desde VS Code y la captura del INSERT denegado. Veredicto académico: pendiente.

Los contadores reales de A/B/C se obtendrán de P5 por ingesta: propuestas, aceptadas por el verificador, descartadas y altas incorporadas por el operador. No existen aún corridas IA de las que informar números.
