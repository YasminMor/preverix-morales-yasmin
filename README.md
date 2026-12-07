# PREVERIX · Base de evidencias y aplicación núcleo (Día 3)

**Universidad Nacional de Cañete · Ingeniería de Sistemas · Inteligencia Artificial · VI ciclo · 2026-II**
**Docente:** Dra. Amanda Durán Carhuamaca

## Autoría

Trabajo **individual** de **Morales Huaccachi Yasmin Graciela** (VI ciclo, turno mañana, sección A1). Es la responsable de todos los archivos del repositorio.

## Descripción del PMV

1. PREVERIX ordena la búsqueda de un proveedor de rejillas, plataformas y tuberías de PRFV (FRP) que quiere venderle a Minera Las Bambas y no sabe a quién acudir ni por qué canal oficial.
2. Guarda cada dato como una afirmación con fuente, fecha del dato y fecha de consulta, de modo que todo hallazgo sea auditable.
3. Seis componentes: ficha de expediente, base de evidencias, directorio y mapa, extractor con IA, auditor y agente estratega.
4. Éxito en R00: un cargo o canal pertinente con enlace y fecha de consulta. Éxito en R01: una RFQ recibida por vía oficial.
5. Stack: PHP y MySQL sobre XAMPP, Gemini con salida JSON, servidor MCP en Python de solo lectura, n8n y GitHub con diagramas en Mermaid.

**Estado:** el Día 3 construye, sin IA dentro del producto, la base de evidencias (`database/`) y cuatro pantallas PHP (`app/`): P1 ficha de expediente, P2 directorio, P3 detalle con evidencia y P4 registrar o corregir afirmación.

## Instalación (XAMPP)

1. Instale XAMPP y encienda **Apache** y **MySQL** desde el panel de control.
2. Copie la carpeta del repositorio dentro de `C:\xampp\htdocs\` (por ejemplo `C:\xampp\htdocs\preverix`).
3. Abra phpMyAdmin (`http://localhost/phpmyadmin`) y, en la pestaña **Importar**, importe **primero** `database/schema.sql` y **después** `database/seed.sql` (codificación utf-8). `schema.sql` crea la base `preverix`.
4. Copie `app/config.example.php` como `app/config.php` y ajuste usuario y contraseña si no son los de XAMPP por defecto (`root` sin contraseña). `app/config.php` está en `.gitignore` y no se sube.
5. Abra la aplicación en `http://localhost/preverix/app/` (ajuste el nombre de la carpeta si usó otro).
6. Compruebe los datos semilla con las consultas de conteo que están al final de `database/seed.sql`.

## Qué se ve en la aplicación

| Pantalla | Archivo | Qué hace |
| --- | --- | --- |
| P1 · Ficha de expediente | `app/index.php` | Crea y edita el expediente; valida cliente, país, oferta y objetivo |
| P2 · Directorio | `app/directorio.php` | Cargos y personas con filtros por familia, nivel, estado y vigencia; etiqueta «Simulado» |
| P3 · Detalle con evidencia | `app/detalle.php` | Afirmaciones con fuente, fechas, título original y traducción, e historial de versiones |
| P4 · Registrar o corregir afirmación | `app/afirmacion.php` | No guarda sin fuente; una corrección crea una versión nueva |

## Regla de datos simulados

Lo real se limita a la organización y a sus tres fuentes oficiales. Todo cargo, persona o fuente simulado lleva un código `DEMO-` y la aplicación lo muestra con la etiqueta «Simulado». Ninguna persona real está en la base.

## Documentos del repositorio

| Documento | Ruta |
| --- | --- |
| D0 (PDF) | [docs/D0.pdf](docs/D0.pdf) |
| Steering | [.kiro/steering/](.kiro/steering/) |
| Requisitos | [.kiro/specs/preverix-pmv/requirements.md](.kiro/specs/preverix-pmv/requirements.md) |
| Diseño | [.kiro/specs/preverix-pmv/design.md](.kiro/specs/preverix-pmv/design.md) |
| Tareas | [.kiro/specs/preverix-pmv/tasks.md](.kiro/specs/preverix-pmv/tasks.md) |
| Esquema SQL | [database/schema.sql](database/schema.sql) |
| Datos semilla | [database/seed.sql](database/seed.sql) |
| ADR-001 | [docs/adr/ADR-001-invariante-sin-fuente.md](docs/adr/ADR-001-invariante-sin-fuente.md) |
| ADR-002 | [docs/adr/ADR-002-mcp-solo-lectura.md](docs/adr/ADR-002-mcp-solo-lectura.md) |
| Validación del Día 2 | [docs/validacion.md](docs/validacion.md) |
| Bitácora del Día 3 | [docs/bitacora-dia3.md](docs/bitacora-dia3.md) |
