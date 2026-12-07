"""Arranque MCP sin acceso a la base ni llamadas IA."""
import asyncio
import sys
from pathlib import Path
from mcp import ClientSession, StdioServerParameters
from mcp.client.stdio import stdio_client


async def main():
    server = Path(__file__).resolve().parents[1] / "mcp" / "servidor.py"
    async with stdio_client(StdioServerParameters(command=sys.executable, args=[str(server)])) as (read, write):
        async with ClientSession(read, write) as session:
            await session.initialize()
            tools = await session.list_tools()
            assert {t.name for t in tools.tools} == {"buscar_cargos", "ver_afirmaciones"}
            result = await session.call_tool("buscar_cargos", {"familia": "invalida"})
            assert result.isError
            print("PASS: handshake stdio, dos herramientas y validación de filtros sin consultar DB.")


if __name__ == "__main__":
    asyncio.run(main())
