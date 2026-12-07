# MCP PREVERIX

Servidor Python stdio de solo lectura para el entorno DEMO. Expone `buscar_cargos(familia, nivel, solo_sin_titular)` y `ver_afirmaciones(codigo)` sobre vistas de afirmaciones activas aprobadas. Una respuesta vacía es válida. Las etiquetas DEMO, estados de evidencia y vigencia se conservan.

Desde la raíz en Windows:

```powershell
python -m venv mcp/.venv
mcp/.venv/Scripts/python.exe -m pip install -r mcp/requirements.txt
```

La base requiere `dia4_001.sql` y `dia4_002_mcp.sql`. La cuenta `preverix_mcp_demo` recibe SELECT únicamente sobre las tres vistas de `database/dia4-permisos.sql`. No utilizar root ni la cuenta PHP. Completar en `.env` los cuatro valores `PREVERIX_MCP_DEMO_HOST`, `PREVERIX_MCP_DEMO_PORT`, `PREVERIX_MCP_DEMO_USER` y `PREVERIX_MCP_DEMO_PASSWORD`, según `.env.example`.

Abrir el repositorio en VS Code y arrancar el servidor `preverix` desde `.vscode/mcp.json`. En el chat, habilitar sus dos herramientas. Consultar cargos de familia `contratos` sin titular y después pedir afirmaciones de un código del directorio. La configuración no contiene secretos y no admite elegir otra base ni ejecutar SQL libre.

La conexión solicita transacciones de lectura y la cuenta MySQL debe impedir escritura. La prueba académica de INSERT se ejecuta aparte en una transacción reversible con esa misma cuenta; no es una herramienta MCP.
