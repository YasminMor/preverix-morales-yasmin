-- PREVERIX · Día 3 · seed.sql
-- Datos semilla. Importar DESPUÉS de schema.sql.
-- Regla de datos: lo REAL se limita a la organización y a sus 3 fuentes oficiales.
-- Todo lo demás (cargos, personas, fuentes y sus afirmaciones) es SIMULADO y lleva código DEMO-.
USE preverix;
SET NAMES utf8mb4;

-- 1. Organización (real, tomada de fuentes oficiales; ver docs/bitacora-dia3.md bloque E)
INSERT INTO organizacion (id, razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial) VALUES
(1, 'Minera Las Bambas S.A.', 'Las Bambas', 'Minera Las Bambas', 'Las Bambas', 'lasbambas.com');

-- 2. Fuentes: 3 oficiales reales (consultadas el 2026-12-06) y 3 simuladas (DEMO-)
INSERT INTO fuente (id, identificador_demo, enlace_o_documento, titulo, autor, seccion, emisor_original, fecha_dato, fecha_consulta) VALUES
(1, NULL, 'https://www.mmg.com/operations/las-bambas/', 'Las Bambas - MMG', 'MMG Limited', 'Overview', 'MMG Limited', NULL, '2026-12-06'),
(2, NULL, 'https://www.lasbambas.com/accesos-directos-suppliers', 'Suppliers - Las Bambas', 'Minera Las Bambas', 'Suppliers', 'Minera Las Bambas', NULL, '2026-12-06'),
(3, NULL, 'https://www.mmg.com/who-we-are/supply-chain/', 'Supply Chain - MMG', 'MMG Limited', 'Supply chain management', 'MMG Limited', NULL, '2026-12-06'),
(4, 'DEMO-F01', 'Documento simulado, sin enlace real', 'Organigrama ficticio de Compras', 'Simulado', 'Compras', 'Simulado (DEMO)', '2026-05-15', '2026-12-06'),
(5, 'DEMO-F02', 'Documento simulado, sin enlace real', 'Aviso ficticio de empleo de Mantenimiento', 'Simulado', 'Mantenimiento', 'Simulado (DEMO)', '2025-03-10', '2026-12-06'),
(6, 'DEMO-F03', 'Documento simulado, sin enlace real', 'Comunicado ficticio del cliente', 'Simulado', 'Abastecimiento', 'Simulado (DEMO)', NULL, '2026-12-06');

-- 3. Expediente (la ficha del caso)
INSERT INTO expediente (id, organizacion_id, pais, oferta, ruta, objetivo, idiomas, decision_profundidad, decision_modo, decision_formato, tope_llamadas_ia) VALUES
(1, 1, 'Perú',
 'Rejillas, plataformas y tuberías de plástico reforzado con fibra de vidrio (FRP / PRFV)',
 'R00 «Conocer la organización» y, a continuación, R01 «Conseguir mi primera cotización»',
 'R00: identificar un cargo o canal pertinente con enlace y fecha de consulta. R01: recibir una solicitud de cotización (RFQ) por vía oficial',
 'Español e inglés', 'Estándar', 'Desde cero', 'PDF con anexo de fuentes', 20);

-- 4. Celdas de la matriz (sección F del D0)
INSERT INTO celda_matriz (id, expediente_id, familia_funcional, nivel, aplicabilidad, prioridad, estado_investigacion, fecha_ultima_consulta) VALUES
(1, 1, 'Compras de bienes',       'Gerencia',                    'Aplica', 'Media',   'pendiente', NULL),
(2, 1, 'Compras de bienes',       'Jefatura / Superintendencia', 'Aplica', 'Crítica', 'pendiente', NULL),
(3, 1, 'Compras de bienes',       'Profesional',                 'Aplica', 'Alta',    'pendiente', NULL),
(4, 1, 'Materiales y almacenes',  'Gerencia',                    'Aplica', 'Baja',    'pendiente', NULL),
(5, 1, 'Materiales y almacenes',  'Jefatura / Superintendencia', 'Aplica', 'Media',   'pendiente', NULL),
(6, 1, 'Materiales y almacenes',  'Profesional',                 'Aplica', 'Crítica', 'pendiente', NULL),
(7, 1, 'Usuario técnico',         'Gerencia',                    'Aplica', 'Baja',    'pendiente', NULL),
(8, 1, 'Usuario técnico',         'Jefatura / Superintendencia', 'Aplica', 'Crítica', 'pendiente', NULL),
(9, 1, 'Usuario técnico',         'Profesional',                 'Aplica', 'Media',   'pendiente', NULL);

-- 5. Cargos (10, todos simulados). Dos con título original en inglés; cuatro sin titular (1, 4, 7 y 10).
INSERT INTO cargo (id, organizacion_id, celda_matriz_id, identificador_demo, titulo_original, idioma_titulo, traduccion_titulo, familia_funcional, nivel, pertinencia) VALUES
(1,  1, 1, 'DEMO-C01', 'Gerente de Abastecimiento',                'es', NULL, 'Compras de bienes',      'Gerencia',                    'media'),
(2,  1, 2, 'DEMO-C02', 'Superintendente de Compras',               'es', NULL, 'Compras de bienes',      'Jefatura / Superintendencia', 'alta'),
(3,  1, 3, 'DEMO-C03', 'Sourcing Specialist',                      'en', 'Especialista de Abastecimiento', 'Compras de bienes', 'Profesional', 'alta'),
(4,  1, 4, 'DEMO-C04', 'Gerente de Logística',                     'es', NULL, 'Materiales y almacenes', 'Gerencia',                    'baja'),
(5,  1, 5, 'DEMO-C05', 'Jefe de Almacenes',                        'es', NULL, 'Materiales y almacenes', 'Jefatura / Superintendencia', 'media'),
(6,  1, 6, 'DEMO-C06', 'Materials Cataloguing Specialist',         'en', 'Especialista de Codificación de Materiales', 'Materiales y almacenes', 'Profesional', 'alta'),
(7,  1, 7, 'DEMO-C07', 'Gerente de Mantenimiento',                 'es', NULL, 'Usuario técnico',        'Gerencia',                    'baja'),
(8,  1, 8, 'DEMO-C08', 'Superintendente de Mantenimiento Planta',  'es', NULL, 'Usuario técnico',        'Jefatura / Superintendencia', 'alta'),
(9,  1, 9, 'DEMO-C09', 'Planificador de Mantenimiento',            'es', NULL, 'Usuario técnico',        'Profesional',                 'media'),
(10, 1, 3, 'DEMO-C10', 'Analista de Contratos',                    'es', NULL, 'Compras de bienes',      'Profesional',                 'media');

-- 6. Personas (8, todas simuladas; ninguna columna de cargo)
INSERT INTO persona (id, identificador_demo, nombre, fuente_oficial_id) VALUES
(1, 'DEMO-P01', 'Persona Demo 01', NULL),
(2, 'DEMO-P02', 'Persona Demo 02', NULL),
(3, 'DEMO-P03', 'Persona Demo 03', NULL),
(4, 'DEMO-P04', 'Persona Demo 04', NULL),
(5, 'DEMO-P05', 'Persona Demo 05', NULL),
(6, 'DEMO-P06', 'Persona Demo 06', NULL),
(7, 'DEMO-P07', 'Persona Demo 07', NULL),
(8, 'DEMO-P08', 'Persona Demo 08', NULL);

-- 7. Vínculos (8): seis con cargo y dos con el cargo en NULL (personas 7 y 8)
INSERT INTO vinculo (id, persona_id, organizacion_id, cargo_id, sede, fecha_inicio, fecha_fin) VALUES
(1, 1, 1, 2,    'corporativa',     NULL, NULL),
(2, 2, 1, 3,    'corporativa',     NULL, NULL),
(3, 3, 1, 5,    'operativa',       NULL, NULL),
(4, 4, 1, 6,    'no_especificada', NULL, NULL),
(5, 5, 1, 8,    'operativa',       NULL, NULL),
(6, 6, 1, 9,    'operativa',       NULL, NULL),
(7, 7, 1, NULL, 'no_especificada', NULL, NULL),
(8, 8, 1, NULL, 'no_especificada', NULL, NULL);

-- 8. Afirmaciones (26 filas = 25 afirmaciones + 1 versión adicional de la afirmación 6)
-- Orden de columnas: id, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, fuente_id,
--                    estado_evidencia, vigencia, version, es_historico, reemplaza_afirmacion_id
INSERT INTO afirmacion (id, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, fuente_id, estado_evidencia, vigencia, version, es_historico, reemplaza_afirmacion_id) VALUES
-- Sobre la organización, con fuente oficial real
(1, 'organizacion', 1, 'propiedad_y_operador',
 'Consorcio liderado por MMG Limited (62,5 %), junto con Guoxin International Investment Co. Ltd. (22,5 %) y CITIC Metal Co. Ltd. (15 %); MMG es el operador',
 'Minera Las Bambas belongs to a consortium led by MMG Limited (MMG) (62.5%) together with Guoxin International Investment Co. Ltd (22.5%) and CITIC Metal Co. Ltd (15%), with MMG as the operator.',
 1, 'publicado_oficial', 'vigencia_pendiente', 1, 0, NULL),
(2, 'organizacion', 1, 'canal_proveedores',
 'El sitio oficial tiene una sección «Suppliers» con un acceso «Supplier registration» (registro de proveedores) y remite al representante de contratación',
 'Supplier registration. For more information, please contact your contracting representative.',
 2, 'publicado_oficial', 'vigencia_pendiente', 1, 0, NULL),
(3, 'organizacion', 1, 'criterios_evaluacion_proveedores',
 'Evalúa a los proveedores en seguridad, aspectos comerciales, calidad y capacidad técnica, gestión ambiental y contribución local',
 'In our supplier engagement and contract award process, we undertake a comprehensive assessment across a range of criteria including safety, commercial, quality and technical capabilities, environmental management, local/social contribution and commitment to local employment.',
 3, 'publicado_oficial', 'vigencia_pendiente', 1, 0, NULL),
-- Sobre cargos simulados, con fuentes simuladas
(4, 'cargo', 2, 'funcion', 'Conduce cotizaciones y órdenes de compra de materiales', 'Simulado: el superintendente conduce las cotizaciones y órdenes de compra', 4, 'fuente_unica', 'vigente_con_evidencia', 1, 0, NULL),
(5, 'cargo', 2, 'reporta_a', 'Gerencia de Logística', 'Simulado: reporta a la gerencia de logística', 4, 'sugerido', 'vigente_con_evidencia', 1, 1, NULL),
(6, 'cargo', 2, 'reporta_a', 'Gerencia de Abastecimiento', 'Simulado: reporta a la gerencia de abastecimiento', 4, 'fuente_unica', 'vigente_con_evidencia', 2, 0, 5),
(7, 'cargo', 2, 'sede_probable', 'Oficina corporativa de Lima', NULL, 6, 'sugerido', 'vigencia_pendiente', 1, 0, NULL),
(8, 'cargo', 3, 'funcion', 'Emite solicitudes de cotización (RFQ) y evalúa proveedores', 'Simulado: emite RFQ y evalúa proveedores', 4, 'corroborado', 'vigente_con_evidencia', 1, 0, NULL),
(9, 'cargo', 3, 'area', 'Abastecimiento', 'Simulado: área de abastecimiento', 4, 'confirmado_cliente', 'vigente_con_evidencia', 1, 0, NULL),
(10, 'cargo', 5, 'funcion', 'Administra el stock y el ingreso de materiales nuevos', 'Simulado: administra el stock', 5, 'fuente_unica', 'desactualizada', 1, 0, NULL),
(11, 'cargo', 6, 'funcion', 'Codifica y cataloga materiales nuevos, como el FRP', NULL, 4, 'sugerido', 'vigente_con_evidencia', 1, 0, NULL),
(12, 'cargo', 6, 'area', 'Almacenes', 'Simulado: área de almacenes', 6, 'confirmado_cliente', 'vigencia_pendiente', 1, 0, NULL),
(13, 'cargo', 8, 'funcion', 'Especifica los materiales que se usan en planta', 'Simulado: especifica materiales de planta', 5, 'corroborado', 'vigencia_pendiente', 1, 0, NULL),
(14, 'cargo', 8, 'canal', 'Consulta técnica a través del área usuaria', NULL, 6, 'sugerido', 'vigencia_pendiente', 1, 0, NULL),
(15, 'cargo', 9, 'funcion', 'Propone materiales alternativos desde la operación', 'Simulado: propone materiales alternativos', 5, 'fuente_unica', 'vigencia_pendiente', 1, 0, NULL),
(16, 'cargo', 1, 'funcion', 'Fija las políticas de compra de insumos industriales', 'Simulado: fija políticas de compra', 4, 'fuente_unica', 'vigente_con_evidencia', 1, 0, NULL),
(17, 'cargo', 4, 'funcion', 'Sin hallazgos al 2026-12-06', NULL, 6, 'sin_hallazgos', 'vigencia_pendiente', 1, 0, NULL),
(18, 'cargo', 7, 'funcion', 'Aprueba presupuestos de mantenimiento', 'Simulado: aprueba presupuestos', 5, 'en_conflicto', 'desactualizada', 1, 0, NULL),
(19, 'cargo', 10, 'funcion', 'Gestiona contratos y evalúa el desempeño de proveedores', 'Simulado: gestiona contratos', 4, 'confirmado_cliente', 'vigente_con_evidencia', 1, 0, NULL),
(20, 'cargo', 4, 'area', 'Logística', 'Simulado: área de logística', 4, 'fuente_unica', 'vigente_con_evidencia', 1, 0, NULL),
-- Sobre personas simuladas, con fuentes simuladas
(21, 'persona', 1, 'rol_en_proceso', 'Participa en la evaluación de cotizaciones', 'Simulado: participa en la evaluación', 4, 'fuente_unica', 'vigente_con_evidencia', 1, 0, NULL),
(22, 'persona', 2, 'rol_en_proceso', 'Posible interlocutor para el registro de proveedores', NULL, 6, 'sugerido', 'vigencia_pendiente', 1, 0, NULL),
(23, 'persona', 3, 'rol_en_proceso', 'Autoriza el ingreso de materiales nuevos', 'Simulado: autoriza ingresos', 5, 'en_conflicto', 'desactualizada', 1, 0, NULL),
(24, 'persona', 4, 'rol_en_proceso', 'Solicita la codificación de materiales FRP', 'Simulado: solicita codificación', 4, 'corroborado', 'vigente_con_evidencia', 1, 0, NULL),
(25, 'persona', 7, 'rol_en_proceso', 'Sin hallazgos de cargo al 2026-12-06', NULL, 6, 'sin_hallazgos', 'vigencia_pendiente', 1, 0, NULL),
(26, 'persona', 5, 'rol_en_proceso', 'Valida especificaciones técnicas', 'Simulado: valida especificaciones', 4, 'confirmado_cliente', 'vigente_con_evidencia', 1, 0, NULL);

-- 9. Acciones (6): hitos del plan R01, todos en «pendiente»
INSERT INTO accion (id, expediente_id, cargo_id, paso, responsable, fecha, canal, estado) VALUES
(1, 1, NULL, 'Registro como proveedor',                 'Persona del área comercial', NULL, 'Sección Suppliers del sitio oficial (Supplier registration)', 'pendiente'),
(2, 1, NULL, 'Categoría de la oferta (FRP / PRFV)',     'Persona del área comercial', NULL, 'Registro de proveedores', 'pendiente'),
(3, 1, 2,    'Interlocutor en Compras',                 'Persona del área comercial', NULL, 'Por confirmar con el representante de contratación', 'pendiente'),
(4, 1, 8,    'Presentación a usuario técnico',          'Persona del área comercial', NULL, 'Por confirmar', 'pendiente'),
(5, 1, 3,    'Evaluación del proveedor',                'Persona del área comercial', NULL, 'Proceso de evaluación de proveedores', 'pendiente'),
(6, 1, 3,    'Solicitud de cotización (RFQ)',           'Persona del área comercial', NULL, 'Vía oficial del cliente', 'pendiente');

-- COMPROBACIÓN DE MÍNIMOS (ejecutar en phpMyAdmin, pestaña SQL):
-- SELECT 'organizacion' t, COUNT(*) n FROM organizacion UNION ALL
-- SELECT 'fuente', COUNT(*) FROM fuente UNION ALL
-- SELECT 'cargo', COUNT(*) FROM cargo UNION ALL
-- SELECT 'persona', COUNT(*) FROM persona UNION ALL
-- SELECT 'vinculo', COUNT(*) FROM vinculo UNION ALL
-- SELECT 'afirmacion', COUNT(*) FROM afirmacion UNION ALL
-- SELECT 'celda_matriz', COUNT(*) FROM celda_matriz UNION ALL
-- SELECT 'expediente', COUNT(*) FROM expediente UNION ALL
-- SELECT 'accion', COUNT(*) FROM accion;
-- SELECT estado_evidencia, COUNT(*) FROM afirmacion GROUP BY estado_evidencia;   -- deben salir 7
-- SELECT vigencia, COUNT(*) FROM afirmacion GROUP BY vigencia;                   -- deben salir 3
