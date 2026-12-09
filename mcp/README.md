# MCP PREVERIX

Servidor Python `stdio` de solo lectura para el entorno DEMO. Expone cuatro herramientas sobre vistas de afirmaciones activas aprobadas, matriz `M1`–`M9` y expediente:

- `buscar_cargos(familia, nivel, solo_sin_titular)`
- `ver_afirmaciones(codigo)`
- `ver_vacios()`
- `ver_expediente()`

Una respuesta vacía es válida. Las etiquetas `DEMO-`, estados de evidencia (`E1`–`E7`) y vigencia (`V1`–`V3`) se conservan. Ninguna herramienta inserta, actualiza ni elimina datos.

Desde la raíz en Windows:

```powershell
python -m venv mcp/.venv
mcp/.venv/Scripts/python.exe -m pip install -r mcp/requirements.txt
```

La base requiere `dia4_001.sql`, `dia4_002_mcp.sql` y `dia5_001.sql`. La cuenta `preverix_mcp_demo` recibe `SELECT` únicamente sobre las cinco vistas de `database/dia4-permisos.sql` y `database/dia5-permisos.sql` (`v_preverix_mcp_cargos`, `v_preverix_mcp_unidades`, `v_preverix_mcp_afirmaciones`, `v_preverix_mcp_expediente`, `v_preverix_mcp_celdas`). No utilizar `root` ni la cuenta PHP. Completar en `.env` los cuatro valores `PREVERIX_MCP_DEMO_HOST`, `PREVERIX_MCP_DEMO_PORT`, `PREVERIX_MCP_DEMO_USER` y `PREVERIX_MCP_DEMO_PASSWORD`, según `.env.example`.

La conexión abre cada consulta bajo `SET SESSION TRANSACTION READ ONLY` y hace `rollback()` al cerrar, mientras que la cuenta MySQL bloquea cualquier escritura o acceso a tablas base y a `preverix_real`.
