# PREVERIX · Estructura y convenciones

## Carpetas del proyecto
```
preverix-morales-yasmin/
├─ README.md
├─ .gitignore
├─ .kiro/steering/             # contexto permanente
├─ .kiro/specs/preverix-pmv/   # requirements, design, tasks
├─ docs/                       # D0, validacion, bitacora-dia3 y ADR
├─ database/                   # schema.sql y seed.sql
├─ app/                        # aplicación PHP sin frameworks
│  ├─ config.example.php       # plantilla sin credenciales (config.php real, ignorado)
│  ├─ inc.php                  # conexión PDO, constantes y ayudas de pantalla
│  ├─ index.php                # P1 · Ficha de expediente
│  ├─ directorio.php           # P2 · Directorio
│  ├─ detalle.php              # P3 · Detalle con evidencia
│  ├─ afirmacion.php           # P4 · Registrar o corregir afirmación
│  └─ assets/style.css
├─ mcp/                        # servidor MCP en Python, solo lectura (Día 6)
└─ n8n/                        # flujo exportado en JSON (Día 6)
```

## Convenciones de nombres
- Archivos PHP y carpetas: `minusculas_con_guion_bajo`.
- Tablas: singular, `snake_case`, en español, sin tildes: `organizacion`, `cargo`, `persona`, `vinculo`, `fuente`, `afirmacion`, `expediente`, `celda_matriz`, `accion`.
- Campos: `snake_case` en español; claves primarias `id`; claves foráneas `<tabla>_id`.
- Fechas: sufijo `fecha_` (`fecha_dato`, `fecha_consulta`); booleanos con prefijo `es_`.
- Catálogos: `estado_evidencia` y `vigencia`, con campo `codigo` estable.
- Requisitos: `R-01`, `R-02`…; invariantes: `INV-1` a `INV-8`; tareas: `T-01`…
- Textos de pantalla en español.
