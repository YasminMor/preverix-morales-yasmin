# PREVERIX · Validación del Día 2

Autora: Morales Huaccachi Yasmin Graciela (trabajo individual).

## A. Del D0 a la especificación

| Requisito del D0 (sección E) | Identificador en requirements.md |
| --- | --- |
| 1 · Separar y conservar el título | R-01 |
| 2 · Vacío no es inexistencia | R-02 |
| 3 · Instrucciones en fuentes | R-03 |
| 4 · Estado «Sugerido por PREVERIX» | R-04 |
| 5 · Estado «Corroborado por fuentes independientes» | R-05 |
| 6 · Vigencia con dos fechas | R-06 |
| 7 · Regla de datos (2.8) | R-07 |
| 8 · Resultado parcial | R-08 |

## B. Trazabilidad de invariantes

| Invariante | Requisito que lo cubre | Elemento de design.md que lo hace cumplir |
| --- | --- | --- |
| INV-1 | R-12, R-16 | `afirmacion.fuente_id NOT NULL`, trigger `trg_afirmacion_requiere_fuente` y validación de P4 |
| INV-2 | R-01 | Campos `cargo.titulo_original`, `idioma_titulo`, `traduccion_titulo` |
| INV-3 | R-11 | Tablas `cargo`, `persona`, `vinculo`; `vinculo.cargo_id` opcional |
| INV-4 | R-06 | `fuente.fecha_consulta NOT NULL`, `fuente.fecha_dato NULL` |
| INV-5 | R-04, R-15 | `afirmacion.estado_evidencia` y `afirmacion.vigencia` como `ENUM`, y etiqueta de estado de la interfaz |
| INV-6 | R-13 | `afirmacion.version`, `es_historico`, `reemplaza_afirmacion_id`, triggers `trg_afirmacion_no_editar` y `trg_afirmacion_no_borrar` |
| INV-7 | R-03, R-20 | Contratos 5.3 (campo `datos` y validación de esquema) y MCP sin herramientas de escritura |
| INV-8 | R-07 | `CHECK` de `identificador_demo` en `persona`, `cargo` y `fuente`; sin columnas de correo ni teléfono |

## C. Cinco correcciones a Kiro

> **COMPLETAR antes de entregar.** Cada fila debe describir lo que Kiro generó en la ejecución real. La columna «Riesgo habitual» orienta qué revisar; reemplázala por lo observado.

| # | Qué generó la herramienta | Por qué era incorrecto o insuficiente | Cómo quedó |
| --- | --- | --- | --- |
| 1 | [Pegar lo que Kiro generó] · Riesgo habitual: propone otro stack (React, Node, PostgreSQL) | El stack obligatorio es PHP, MySQL, Gemini, MCP en Python y n8n | Se corrigió `design.md` según `tech.md` |
| 2 | [Pegar lo que Kiro generó] · Riesgo habitual: requisitos de envío de correos, redes sociales o varios clientes | Está fuera del alcance de la sección C del D0 | Se eliminaron esos requisitos |
| 3 | [Pegar lo que Kiro generó] · Riesgo habitual: tabla `persona` con campo de texto «cargo» | Rompe INV-3: cargo, persona y vínculo son entidades distintas | Se separaron en `cargo`, `persona` y `vinculo` |
| 4 | [Pegar lo que Kiro generó] · Riesgo habitual: criterios de aceptación no comprobables («el sistema es rápido») | La rúbrica exige criterios comprobables | Se reescribieron con datos de entrada y resultado esperado |
| 5 | [Pegar lo que Kiro generó] · Riesgo habitual: los diagramas salen como imagen o sin el contenedor n8n o MCP | Los diagramas deben estar en Mermaid y con los cinco contenedores | Se rehicieron en Mermaid dentro de `design.md` |

## D. Registro de uso de IA

| Herramienta | Prompt literal |
| --- | --- |
| Claude | «anannliza bien los 3 documentos, y ayudame a completar el reto 2, es individual no grupal como dice en el reto dos.» |
| Kiro | [Pegar el prompt base de la sección 8 del documento del reto, con los corchetes completados] |

Contingencia: si se usó el agente de Visual Studio Code o Antigravity por falta de créditos de Kiro, declararlo aquí.
