# PREVERIX · Estructura y convenciones

## Carpetas del proyecto
```
preverix-morales-yasmin/
├─ README.md
├─ .gitignore
├─ .kiro/steering/        # contexto permanente para Kiro
├─ .kiro/specs/preverix-pmv/   # requirements, design, tasks
├─ docs/                  # D0, validación y ADR
├─ app/                   # aplicación PHP (se crea en el Día 3)
│  ├─ public/             # páginas accesibles: index.php, expediente.php, evidencias.php...
│  ├─ src/                # lógica: Db.php, Reglas.php, Extractor.php, Auditor.php
│  ├─ assets/             # css/ y js/ sin frameworks
│  └─ config/             # config.example.php (la real va en .env)
├─ db/                    # esquema.sql, catalogos.sql, datos_demo.sql
├─ mcp/                   # servidor MCP en Python, solo lectura
└─ n8n/                   # flujo exportado en JSON
```

## Convenciones de nombres
- Archivos PHP y carpetas: `minusculas_con_guion_bajo`.
- Tablas: singular, `snake_case`, en español, sin tildes: `organizacion`, `cargo`, `persona`, `vinculo`, `fuente`, `afirmacion`, `expediente`, `celda_matriz`, `accion`.
- Campos: `snake_case` en español; claves primarias `id`; claves foráneas `<tabla>_id`.
- Fechas: sufijo `fecha_` (`fecha_dato`, `fecha_consulta`); booleanos con prefijo `es_`.
- Catálogos: `estado_evidencia` y `vigencia`, con campo `codigo` estable.
- Requisitos: `R-01`, `R-02`…; invariantes: `INV-1` a `INV-8`; tareas: `T-01`…
- Textos de pantalla en español.
