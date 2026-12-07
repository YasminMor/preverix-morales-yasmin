# PREVERIX · Lista de tareas de implementación

Estado actualizado el Día 3 (detalle y razones en `docs/bitacora-dia3.md`). Cada tarea cita los requisitos que atiende.

## Base de datos (C2)
- [x] T-01 Crear `database/schema.sql` con las nueve entidades (R-01, R-06, R-11)
- [x] T-02 Valores de estado de evidencia (siete) y vigencia (tres) como `ENUM` en la tabla de afirmaciones, en lugar de catálogos aparte (R-15). *Enmienda: ver bitácora.*
- [x] T-03 Restricciones: `NOT NULL` de `fuente_id`, `CHECK` de `identificador_demo` y triggers de versionado (R-07, R-12, R-13)
- [ ] T-04 Crear usuario MySQL `preverix_lectura` con solo `SELECT` (R-20). *Pendiente: Día 6.*
- [x] T-05 Cargar `database/seed.sql` con personas, cargos y fuentes `DEMO-` y tres fuentes oficiales reales (R-07)

## Aplicación PHP (C1, C2, C3)
- [x] T-06 Conexión PDO con consultas preparadas en `app/inc.php` (R-12)
- [x] T-07 Pantalla P1 Ficha de expediente: formulario y vista (R-09, R-10)
- [ ] T-08 Formularios de alta de fuentes, cargos, personas y vínculos (R-01, R-06, R-07, R-11, R-23). *Descartada hoy: el Documento 3 exige solo cuatro pantallas; los datos entran por `seed.sql`.*
- [ ] T-09 Regla de corroboración con emisores distintos (R-05). *Pendiente: requiere la tabla de fuentes por afirmación; Día 4.*
- [x] T-10 Cálculo de vigencia a 12 meses al guardar (R-06), en P4
- [x] T-11 Corrección con nueva versión e histórico (R-13), en P4
- [x] T-12 Pantalla P2 Directorio con filtros y etiquetas de estado y vigencia (R-14, R-15) y P3 Detalle con evidencia (R-01, R-06, R-13)

## Extractor con IA (C4)
- [ ] T-13 Cliente Gemini con salida JSON y validación de esquema (R-03, R-04). *Pendiente: Día 4.*
- [ ] T-14 Prompt del extractor con el texto de la fuente delimitado como dato (R-03)
- [ ] T-15 Validación previa: enlace o título y fecha de consulta (R-16)
- [ ] T-16 Descartar afirmaciones cuyo texto literal no esté en la fuente (R-16)
- [ ] T-17 Contador de llamadas y tope de 20 configurable (R-17)
- [ ] T-18 Pantalla P5 Extractor (R-03, R-04, R-16, R-17)

## Auditor (C5)
- [ ] T-19 Lógica del Auditor sobre las nueve celdas (R-18, R-02)
- [ ] T-20 Resultado «PARCIAL: presupuesto agotado» (R-08)
- [ ] T-21 Pantalla P6 Auditor (R-02, R-08, R-18)

## Agente estratega (C6)
- [ ] T-22 Servidor MCP en Python, solo lectura, con herramientas `listar_cargos`, `listar_afirmaciones`, `obtener_expediente` (R-20)
- [ ] T-23 Agente con salida JSON del plan R01 (R-19, R-21)
- [ ] T-24 Flujo n8n: Auditor, agente y retorno a la aplicación (R-22)
- [ ] T-25 Exportación a PDF con anexo de fuentes (R-22)
- [ ] T-26 Pantalla P7 Plan R01 y reporte (R-19, R-21, R-22)

## Verificación
- [x] T-27 Pruebas en vivo V1 a V5 del Día 3 (invariantes INV-1 a INV-6 y INV-8). *Las pruebas de R-01 a R-08 de IA siguen pendientes.*
- [ ] T-28 Prueba de inyección de instrucciones en fuente y en afirmación (R-03, R-20). *Día 4.*
- [x] T-29 Revisar que el repositorio no contenga claves y que `app/config.php` esté ignorado
