# Bitácora del Día 4 · Motor de IA

Autora: Morales Huaccachi Yasmin Graciela (trabajo individual).

## 1. Versiones del prompt del extractor

| Versión | Archivo | Qué cambió |
| --- | --- | --- |
| v1 | `prompts/extractor_v1.md` | Primera versión. Define el rol, trata la fuente como dato, fija los atributos permitidos, exige literalidad, separa título y traducción, trata vacantes y experiencia, y manda las órdenes a `instrucciones_detectadas`. |
| v2 | [COMPLETAR solo si corriges el prompt tras una prueba fallida: qué falló y qué cambiaste; no sobrescribas la v1] | |

## 2. Dónde está cada regla del verificador (sin llamadas a modelos)

| Regla | Archivo | Función |
| --- | --- | --- |
| VR-1 Esquema | `app/dia4/Verificador.php` (reintento en `app/dia4/Extractor.php`, `extraer()`) | `Verificador::validarEsquema()` |
| VR-2 Literalidad | `app/dia4/Verificador.php` | `Verificador::reglaLiteralidad()` |
| VR-3 Inferencia | `app/dia4/Verificador.php` | `Verificador::reglaInferencia()` |
| VR-4 Estado y vigencia | `app/dia4/Verificador.php` | `Verificador::estadoPorTipo()` y `Verificador::vigencia()` |
| VR-5 Experiencia y vacante | `app/dia4/Verificador.php` (efecto sobre cargos y vínculos en `app/dia4/Procesador.php`) | `Verificador::reglaExperienciaVacante()` |
| VR-6 Instrucción incrustada | `app/dia4/Verificador.php` | `Verificador::reglaInstruccionIncrustada()` |
| VR-7 Idempotencia | `app/dia4/Verificador.php` + índice único en la base | `Verificador::huella()` y el parámetro `$yaExiste` de `Verificador::evaluar()` |
| VR-8 Descartes | `app/dia4/Procesador.php` | `Procesador::procesar()` (inserta en la tabla `descarte` con la regla y el motivo) |

El modelo nunca asigna el estado: `evaluar()` lo calcula con `estadoPorTipo()` según `fuente.tipo_fuente`.

## 3. Enmiendas a design.md

| # | Enmienda | Motivo |
| --- | --- | --- |
| E-1 | Columna `fuente.tipo_fuente` (oficial_cliente, declaracion_profesional, tercero). | VR-4 asigna el estado según el tipo de fuente; el modelo de datos no lo tenía. |
| E-2 | `afirmacion.estado_evidencia` pasa de 7 a 9 valores: se agregan `declarado_profesional` y `reportado_tercero`. | El Documento 4 exige esos dos estados («Declarado por el profesional», «Reportado por tercero»). |
| E-3 | Columnas `afirmacion.idioma`, `afirmacion.traduccion_es` y `afirmacion.huella` (única). | Conservar título original y traducción separados (INV-2) también para personas, e idempotencia (VR-7). |
| E-4 | Columna `cargo.es_vacante`. | Distinguir un cargo sin titular que nace de una oferta de empleo (VR-5). |
| E-5 | Tabla `descarte` (fuente, regla, motivo, afirmación en JSON). | Registro de descartes (VR-8). |

Todas están en `database/dia4_01_enmienda.sql`. El contrato del extractor de la sección 5.3 (`estado_sugerido`, `llamadas_usadas`) se reemplaza por el esquema obligatorio del Documento 4: el modelo ya no propone estado.

## 4. Decisiones de interpretación

- Una declaración personal (Texto B) no crea cargos ni vínculos: toda afirmación con `sujeto_tipo = cargo` o `atributo = vinculo` en una fuente de tipo `declaracion_profesional` se descarta por VR-5.
- VR-6 descarta una afirmación si su literal está dentro de un fragmento reportado como instrucción, o lo contiene.
- Se agregó una verificación extra (INV-8) al guardar personas: sin código DEMO- ni fuente oficial del cliente, la persona no se registra y la afirmación va a descartes.
- Fecha del dato con más de 12 meses de antigüedad respecto de la fecha de consulta ⇒ «vigencia pendiente» (D0, decisión 1).

## 5. Prompts usados con el agente de código

[COMPLETAR con los prompts literales que tú escribiste a la IA, en orden. Declara aquí que el código de `Verificador.php`, `Extractor.php`, `Procesador.php`, `servidor.py` y el borrador de `extractor_v1.md` se generó con ayuda de Claude y que lo revisaste.]

## 6. Contingencias

- Proveedor de IA usado: [COMPLETAR: Gemini / Groq]. Si se agotó la cuota de Gemini y cambiaste a Groq (`PROVEEDOR_IA=groq` en `.env`), indícalo aquí con la fecha.
- Otras incidencias: [COMPLETAR o escribe «ninguna»].
