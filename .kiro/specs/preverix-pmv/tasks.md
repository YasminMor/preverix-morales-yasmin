# PREVERIX · Lista de tareas de implementación

Insumo del Día 3. Hoy no se ejecuta ninguna tarea. Cada tarea cita los requisitos que atiende.

## Base de datos (C2)
- [ ] T-01 Crear `db/esquema.sql` con las nueve entidades, `afirmacion_fuente` y `registro_llamada_ia` (R-01, R-06, R-11)
- [ ] T-02 Crear catálogos `estado_evidencia` (siete) y `vigencia` (tres) en `db/catalogos.sql` (R-15)
- [ ] T-03 Añadir restricciones: `NOT NULL` de `fuente_id`, `CHECK` de `identificador_demo` y trigger de versionado (R-07, R-12, R-13)
- [ ] T-04 Crear usuario MySQL `preverix_lectura` con solo `SELECT` (R-20)
- [ ] T-05 Cargar `db/datos_demo.sql` con personas `DEMO-` y fuentes de prueba (R-07)

## Aplicación PHP (C1, C2, C3)
- [ ] T-06 Crear `Db.php` con PDO y consultas preparadas (R-12)
- [ ] T-07 Pantalla P1 Ficha de expediente: formulario y vista (R-09, R-10)
- [ ] T-08 Pantalla P2 Registro de evidencias: fuentes, cargos, personas y vínculos; no guardar ni mostrar nombres reales si la vigencia de su fuente no está confirmada; registrar afirmaciones para canales o RFQ recibida (R-01, R-06, R-07, R-11, R-21, R-23)
- [ ] T-09 Regla de corroboración con emisores distintos (R-05)
- [ ] T-10 Cálculo de vigencia a 12 meses (R-06)
- [ ] T-11 Corrección con nueva versión e histórico (R-13)
- [ ] T-12 Pantalla P4 Directorio y mapa de datos con filtros por área y nivel, enlace de fuente y etiquetas de estado y vigencia; sin organigrama interactivo (R-14, R-15, R-02)

## Extractor con IA (C4)
- [ ] T-13 Cliente Gemini con salida JSON y validación de esquema (R-03, R-04)
- [ ] T-14 Prompt del extractor con el texto de la fuente delimitado como dato (R-03)
- [ ] T-15 Validación previa: enlace o título y fecha de consulta (R-16)
- [ ] T-16 Descartar afirmaciones cuyo texto literal no esté en la fuente (R-16)
- [ ] T-17 Contador de llamadas y tope de 20 configurable (R-17)
- [ ] T-18 Pantalla P3 Extractor (R-03, R-04, R-16, R-17)

## Auditor (C5)
- [ ] T-19 Lógica del Auditor para comparar las nueve celdas predefinidas y procesarlas en orden con Gemini, una llamada por celda; listar vacíos y vigencias pendientes (R-18, R-02, R-17)
- [ ] T-20 Resultado «PARCIAL: presupuesto agotado» (R-08)
- [ ] T-21 Pantalla P5 Auditor (R-02, R-08, R-18)

## Agente estratega (C6)
- [ ] T-22 Servidor MCP en Python, solo lectura, con herramientas `listar_cargos`, `listar_afirmaciones`, `obtener_expediente` (R-20)
- [ ] T-23 Agente con salida JSON del plan R01, citas a evidencia existente y sin afirmar ni crear una RFQ (R-19, R-21)
- [ ] T-24 Flujo n8n: Auditor, agente y retorno a la aplicación (R-22)
- [ ] T-25 Exportación a PDF con anexo de fuentes (R-22)
- [ ] T-26 Pantalla P6 Plan R01 y reporte (R-19, R-21, R-22)

## Verificación
- [ ] T-27 Pruebas de aceptación de todos los requisitos y de cobertura explícita de INV-1 a INV-8, incluido R-07-CA5, R00 (enlace y fecha) y R01 (RFQ recibida por vía oficial)
- [ ] T-28 Prueba de inyección de instrucciones en fuente y en afirmación (R-03, R-20)
- [ ] T-29 Revisar que el repositorio no contenga claves y que `.env` esté ignorado
