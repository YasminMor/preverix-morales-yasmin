# ADR-001 · Dónde se hace cumplir INV-1 («sin fuente no se guarda»)

## Contexto
INV-1 es la regla central de PREVERIX: un dato sin fuente no puede parecer evidencia. Los datos entran por tres caminos: formulario manual (P2), extractor con IA (P3) y scripts de carga como `datos_demo.sql`. Si la regla vive solo en PHP, un script o un error de la aplicación podría saltársela; si vive solo en MySQL, el usuario recibiría errores técnicos poco claros.

## Decisión
Se hace cumplir en **ambas capas**:
- **Base de datos:** `afirmacion.fuente_id` es `NOT NULL` con clave foránea a `fuente`, y el trigger `trg_afirmacion_requiere_fuente` rechaza inserciones sin fuente válida o sin `fecha_consulta`.
- **Aplicación:** el formulario P4 valida antes de guardar y devuelve un mensaje claro; el extractor (Día 4) descartará afirmaciones cuyo texto literal no esté en la fuente (R-12, R-16).

## Alternativas descartadas
- **Solo en la aplicación:** cualquier carga directa a MySQL evitaría la regla.
- **Solo en la base de datos:** cumple el invariante, pero el usuario vería errores del motor y el extractor no podría explicar por qué descartó una afirmación.

## Consecuencias
- Hay dos lugares que mantener alineados; las pruebas T-27 comprueban ambos.
- El motor de XAMPP (MariaDB o MySQL 8) debe aplicar `CHECK` y triggers; se comprueba con la prueba V1 del Día 3 (INSERT directo sin fuente).
- Ninguna carga, ni siquiera de datos de prueba, puede crear afirmaciones huérfanas.
