# Servidor MCP de solo lectura

1. `pip install "mcp[cli]" pymysql`
2. En phpMyAdmin ejecuta `database/dia4_02_usuario_mcp.sql` (cambia la clave) y copia usuario y clave a tu `.env` (`MCP_DB_USER`, `MCP_DB_PASS`).
3. En Visual Studio Code, el archivo `.vscode/mcp.json` ya apunta a `mcp/servidor.py`. Abre el chat en modo agente y activa la herramienta *preverix*.
4. Pregunta: «¿Qué cargos de la familia contratos no tienen titular?» y verifica que se ve la llamada a `buscar_cargos`.
5. `cd mcp && python probar_insert.py` debe imprimir `OK, INSERT rechazado` (error 1142).

Herramientas: `buscar_cargos(familia, nivel, solo_sin_titular)` y `ver_afirmaciones(codigo)`. No existe ninguna herramienta de escritura (ADR-002).
