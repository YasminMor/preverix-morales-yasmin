# PREVERIX · Stack obligatorio

No se proponen tecnologías distintas de las de esta tabla (sin React, Node, PostgreSQL, Laravel ni otros frameworks).

| Capa | Tecnología |
| --- | --- |
| Aplicación web | PHP y MySQL sobre XAMPP; HTML, CSS y JavaScript sin frameworks |
| Inteligencia artificial | API de Gemini con salida estructurada en JSON |
| Acceso del agente a los datos | Servidor MCP en Python, de solo lectura |
| Orquestación | n8n |
| Versiones y diagramas | GitHub; diagramas en Mermaid dentro de los archivos .md |

## Convenciones técnicas
- Acceso a MySQL con PDO y consultas preparadas.
- La clave de Gemini y las credenciales viven en `.env` (excluido por `.gitignore`); nunca en el repositorio.
- El servidor MCP usa un usuario de MySQL con permiso `SELECT` únicamente.
- Gemini siempre responde con JSON de esquema fijo; la aplicación valida el esquema antes de guardar.
- Tope de llamadas a Gemini por expediente: 20, configurable.
- Los diagramas se escriben en Mermaid dentro de `.md`, nunca como imagen.
