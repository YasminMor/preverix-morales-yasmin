-- Las tres fuentes SIMULADAS del Reto 4. Requiere una fila en organizacion (la creas con tu ficha P1 o abajo).
INSERT INTO organizacion (razon_social, nombre_comercial)
  SELECT 'Minera Las Bambas (caso simulado)', 'Las Bambas' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM organizacion);

INSERT INTO fuente (identificador_demo, tipo_fuente, titulo, enlace_o_documento, emisor_original, fecha_dato, fecha_consulta) VALUES
 ('DEMO-F-A','oficial_cliente','Texto A - Nueva organizacion Cadena de Suministro (simulado)','DEMO-F-A','Compania (simulado)','2026-08-12',CURDATE()),
 ('DEMO-F-B','declaracion_profesional','Texto B - Perfil profesional (simulado)','DEMO-F-B','Profesional (simulado)',NULL,CURDATE()),
 ('DEMO-F-C','tercero','Texto C - Portal de empleo (simulado)','DEMO-F-C','Portal de empleo (simulado)','2026-11-03',CURDATE());
