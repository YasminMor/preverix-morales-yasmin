# Bitácora del Día 3 · PREVERIX

Autora: Morales Huaccachi Yasmin Graciela (trabajo individual).

## A. Prompts

| Herramienta | Prompt principal (texto literal) | Para qué se usó |
| --- | --- | --- |
| Claude (claude.ai) | «Revisa bien el documento Y hagamos el Reto 3» (con el Documento 3 adjunto) | Generar `schema.sql`, `seed.sql`, las cuatro pantallas PHP, las enmiendas al diseño y el borrador de esta bitácora, a partir de `design.md` y las reglas del Día 3 |
| [COMPLETAR: Visual Studio Code, GitHub Copilot o Antigravity] | [COMPLETAR: pegar el prompt de revisión «intenta romper cada invariante e informa el resultado»] | Prompt 4 del régimen de IA: revisión de los invariantes |

> Declarar aquí con exactitud qué herramienta se usó para cada archivo. Si el prompt de revisión no se ejecutó, indicarlo.

## B. Tres explicaciones

### 1. INV-1 · una afirmación sin fuente no se guarda
```sql
fuente_id  INT UNSIGNED NOT NULL,
...
CONSTRAINT fk_afirmacion_fuente FOREIGN KEY (fuente_id) REFERENCES fuente (id)
...
CREATE TRIGGER trg_afirmacion_requiere_fuente BEFORE INSERT ON afirmacion ...
    IF NEW.fuente_id IS NULL THEN SIGNAL SQLSTATE '45000' ...
```
La columna `fuente_id` no acepta vacío (`NOT NULL`) y además debe apuntar a una fuente que exista (clave foránea). El trigger agrega un mensaje claro cuando alguien intenta insertar sin fuente. Así, aunque alguien salte el formulario y haga un INSERT directo en phpMyAdmin, la base lo rechaza. Es lo que se prueba en V1.

### 2. INV-8 y INV-3 · personas simuladas y sin columna de cargo
```sql
CREATE TABLE persona (
    identificador_demo VARCHAR(30) NULL,
    nombre VARCHAR(200) NOT NULL,
    fuente_oficial_id INT UNSIGNED NULL,
    CONSTRAINT ck_persona_demo_formato CHECK (identificador_demo IS NULL OR identificador_demo LIKE 'DEMO-%'),
    CONSTRAINT ck_persona_demo_o_fuente CHECK (identificador_demo IS NOT NULL OR fuente_oficial_id IS NOT NULL)
);
```
El primer `CHECK` obliga a que el código, si existe, empiece con `DEMO-`. El segundo exige que una persona tenga código `DEMO-` o una fuente oficial; sin ninguna de las dos no se guarda. La tabla no tiene columnas de correo ni de teléfono, y tampoco una columna «cargo»: la relación persona-cargo vive en la tabla `vinculo`, donde `cargo_id` admite nulo (INV-3).

### 3. INV-6 · corregir sin sobrescribir (`app/afirmacion.php`)
```php
$pdo->beginTransaction();
$marcar = $pdo->prepare('UPDATE afirmacion SET es_historico = 1 WHERE id = :id AND es_historico = 0');
...
$ins = $pdo->prepare('INSERT INTO afirmacion (..., version, es_historico, reemplaza_afirmacion_id) VALUES (..., :ver, 0, :r)');
... ':ver' => (int)$original['version'] + 1, ':r' => (int)$original['id'] ...
$pdo->commit();
```
Una corrección nunca cambia el valor de la afirmación anterior: solo la marca como histórica y agrega una fila nueva con la versión siguiente. Todo ocurre en una transacción, así que o se guardan las dos cosas o ninguna. En la base, el trigger `trg_afirmacion_no_editar` impide cambiar el valor de una afirmación y `trg_afirmacion_no_borrar` impide borrarla.

> Estas explicaciones son un borrador: reescribirlas con palabras propias y poder explicarlas en voz alta.

## C. Tareas (de `tasks.md`)

| Estado | Tareas |
| --- | --- |
| Hechas hoy | T-01, T-02, T-03, T-05, T-06, T-07, T-10, T-11, T-12, T-27, T-29 |
| Pendientes | T-04 (Día 6); T-09 (Día 4); T-13 a T-18 (Día 4); T-19 a T-21 (Auditor); T-22 a T-26 (agente, n8n y PDF); T-28 (Día 4) |
| Descartadas | T-08, formularios de alta de fuentes, cargos, personas y vínculos: el Documento 3 exige solo cuatro pantallas y los datos entran por `seed.sql` |

## D. Enmiendas al diseño

| # | Qué decía `design.md` | Qué dice ahora | Por qué |
| --- | --- | --- | --- |
| 1 | `estado_evidencia` y `vigencia` eran tablas de catálogo con clave foránea desde `afirmacion` | Son campos `ENUM` en `afirmacion`, de siete y tres valores | El Documento 3 exige ENUM o CHECK para INV-5 y pide solo las nueve entidades |
| 2 | Había 13 tablas: las nueve entidades más `afirmacion_fuente`, `registro_llamada_ia` y los dos catálogos | Nueve tablas | Instrucción de no agregar tablas fuera de las nueve. `afirmacion_fuente` (corroboración, R-05) y `registro_llamada_ia` (tope de IA, R-17) vuelven el Día 4 |
| 3 | `cargo` y `fuente` no tenían código de simulación | Ambas tienen `identificador_demo` con `CHECK` de formato `DEMO-` | La regla 3.3 exige que todo cargo y fuente simulados lleven código DEMO- |
| 4 | `expediente` no tenía país | `expediente.pais` obligatorio | P1 debe validar cliente, país, oferta y objetivo |
| 5 | Un trigger `trg_afirmacion_no_editar_historico` | Dos triggers: `trg_afirmacion_no_editar` y `trg_afirmacion_no_borrar` | Cubren que no se edite ningún valor y que nada se borre (R-13) |
| 6 | Pantallas P1 a P6 (ficha, registro de evidencias, extractor, directorio, auditor, plan) | P1 a P4 para el Día 3 (ficha, directorio, detalle, registrar o corregir); extractor, auditor y plan pasan a P5, P6 y P7 | El Documento 3 define cuatro pantallas para hoy |
| 7 | La validación de INV-1 usaba `Reglas::exigirFuente()` | La validación está en el formulario P4 | No se creó la clase `Reglas`; la lógica vive en cada pantalla |
| 8 | Estructura `db/` y `app/public/...` en `structure.md` | `database/` y archivos PHP directamente en `app/` | Estructura exigida por el Documento 3 |

Pendiente de verificar con el Documento 1: los siete estados de evidencia y los tres de vigencia son una propuesta de trabajo; si el caso define otros, se cambian en el `ENUM` de `schema.sql` y en `app/inc.php`.

## E. Fuentes oficiales

Consulta realizada el 2026-12-06.

| # | Enlace | Fecha de consulta | Dato tomado |
| --- | --- | --- | --- |
| 1 | https://www.mmg.com/operations/las-bambas/ | 2026-12-06 | Propiedad: consorcio liderado por MMG Limited (62,5 %) con Guoxin International Investment Co. Ltd. (22,5 %) y CITIC Metal Co. Ltd. (15 %); MMG es el operador. Nombre «Minera Las Bambas» |
| 2 | https://www.lasbambas.com/accesos-directos-suppliers | 2026-12-06 | Sección «Suppliers» del sitio oficial con acceso «Supplier registration»; remite al representante de contratación. Dominio oficial lasbambas.com y nombre «Las Bambas» |
| 3 | https://www.mmg.com/who-we-are/supply-chain/ | 2026-12-06 | Criterios con que MMG evalúa a sus proveedores: seguridad, aspectos comerciales, calidad y capacidad técnica, gestión ambiental y contribución local |

Notas de verificación:
- La forma societaria «S.A.» de la razón social no figura en estas tres páginas; se tomó del directorio de proveedores locales publicado en lasbambas.com. Confirmarla en una fuente registral (por ejemplo, SUNAT) antes de la entrega final.
- Ninguna de las tres páginas muestra fecha de publicación; por eso `fecha_dato` queda vacía y las afirmaciones quedan con «vigencia pendiente» (regla de 12 meses del D0).
