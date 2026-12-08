-- Usuario del servidor MCP: SOLO lectura. Cambia la clave y ponla en .env (MCP_DB_PASS).
CREATE USER IF NOT EXISTS 'preverix_lectura'@'localhost' IDENTIFIED BY 'CAMBIAR_CLAVE';
GRANT SELECT ON preverix.* TO 'preverix_lectura'@'localhost';
FLUSH PRIVILEGES;
-- Verificacion (E5): con este usuario, un INSERT debe fallar con error 1142 (command denied).
