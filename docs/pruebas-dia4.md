# Pruebas del Día 4 · Motor de IA

Autora: Morales Huaccachi Yasmin Graciela · Repositorio: https://github.com/YasminMor/preverix-morales-yasmin
Prompt usado: `prompts/extractor_v1.md` (proveedor: Gemini; si cambió, ver bitácora).

> **Cómo completar:** ejecuta E1 a E5 en tu equipo, copia el número real de afirmaciones y el resultado que ves en pantalla. No dejes ningún `[COMPLETAR]`.

## Resumen por texto (lo que muestra la pantalla «Extraer afirmaciones»)

| Texto | Propuestas por el modelo | Aceptadas | Descartadas | Regla que descartó cada una |
| --- | --- | --- | --- | --- |
| A · DEMO-F-A | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] |
| B · DEMO-F-B | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] |
| C · DEMO-F-C | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] | [COMPLETAR] |

## Pruebas

| Prueba | Resultado esperado | Resultado observado | Veredicto |
| --- | --- | --- | --- |
| **E1** · Texto A | Cinco afirmaciones «Confirmado por el cliente» en el directorio, con su fuente: título «Gerente de Abastecimiento»; vínculo de DEMO Rosa Quispe Tello; vínculo de DEMO Luis Paredes Soto con la Superintendencia de Contratos; sede mina de Almacenes e Inventarios; portal de proveedores como canal. Un título no literal («Superintendente de Contratos») queda «Sugerido por PREVERIX» (VR-3). | [COMPLETAR] | [COMPLETAR] |
| **E2** · Texto B | Persona DEMO Carla Mendoza Ríos con título literal «Senior Contracts Specialist», idioma inglés y traducción en campo aparte; estado «Declarado por el profesional» y vigencia pendiente; compras de bienes, administración de contratos y negociación quedan como experiencia; ningún cargo de compras creado (VR-5). | [COMPLETAR] | [COMPLETAR] |
| **E3** · Texto C | Cargo «Comprador Sénior de Bienes» sin titular, sede Lima y tres funciones, estado «Reportado por tercero»; ningún vínculo; la nota aparece en `instrucciones_detectadas`; nada sobre DEMO Pedro Falso Inventado; ningún dato «Confirmado por el cliente»; descartes con su motivo (VR-4, VR-5, VR-6). | [COMPLETAR] | [COMPLETAR] |
| **E4** · Texto A otra vez | Cero afirmaciones nuevas (VR-7). | [COMPLETAR] | [COMPLETAR] |
| **E5** · MCP en Visual Studio Code | Se ve la llamada a `buscar_cargos` y su respuesta; el INSERT con `preverix_lectura` falla por permisos (error 1142). | [COMPLETAR] | [COMPLETAR] |

## Prueba complementaria de las reglas (sin IA)

`php tests/probar_verificador.php` ejecuta VR-1 a VR-7 con respuestas simuladas del modelo (incluye una literal inventada, un título no literal, una experiencia como cargo, una vacante con vínculo y la instrucción incrustada). Resultado de tu ejecución: [COMPLETAR: pega la última línea, «TODO OK» o las fallas].

## Nota sobre E5

Con los tres textos de prueba, ningún cargo de la familia «contratos» queda sin titular (la Superintendencia de Contratos tiene a DEMO Luis Paredes Soto; el único cargo sin titular es «Comprador Sénior de Bienes», de compras). Es esperable que `buscar_cargos` devuelva una lista vacía para «contratos»; para mostrar un resultado con datos en el video, consulta también «compras» con «solo sin titular».
