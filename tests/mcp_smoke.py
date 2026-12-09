"""Arranque MCP stdio y verificación de las cuatro herramientas de lectura D4/D5."""
import asyncio
import json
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
            expected = {"buscar_cargos", "ver_afirmaciones", "ver_vacios", "ver_expediente"}
            assert {t.name for t in tools.tools} == expected, f"Herramientas inesperadas: {[t.name for t in tools.tools]}"

            # Validación de filtro inválido sin tocar la base
            invalid = await session.call_tool("buscar_cargos", {"familia": "invalida"})
            assert invalid.isError

            # Consultas de solo lectura reales sobre preverix_demo si .env está disponible
            env_path = Path(__file__).resolve().parents[1] / ".env"
            if env_path.is_file():
                vacios_res = await session.call_tool("ver_vacios", {})
                assert not vacios_res.isError, f"ver_vacios falló: {vacios_res}"
                vacios_data = json.loads(vacios_res.content[0].text)
                assert len(vacios_data["celdas"]) == 9
                assert "cobertura total" not in json.dumps(vacios_data, ensure_ascii=False).lower()

                exp_res = await session.call_tool("ver_expediente", {})
                assert not exp_res.isError, f"ver_expediente falló: {exp_res}"
                exp_data = json.loads(exp_res.content[0].text)
                assert exp_data["ficha"]["cliente"] == "Minera Las Bambas"
                assert exp_data["cantidad_acciones"] >= 6

            print("PASS: handshake stdio, cuatro herramientas (buscar_cargos, ver_afirmaciones, ver_vacios, ver_expediente) y validaciones OK.")


if __name__ == "__main__":
    asyncio.run(main())
