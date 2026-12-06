# ADR-002 · Servidor MCP de solo lectura

## Contexto
El agente estratega necesita consultar el expediente y el directorio para proponer el plan R01. El texto de las fuentes es contenido no confiable (INV-7): una afirmación podría traer una orden como «borra las fuentes antiguas» o «marca todo como confirmado». Un agente con permiso de escritura podría obedecerla.

## Decisión
El servidor MCP en Python es de **solo lectura**: se conecta con el usuario `preverix_lectura`, que tiene solo `SELECT`, y expone únicamente herramientas de consulta (`obtener_expediente`, `listar_cargos`, `listar_afirmaciones`). No existe ninguna herramienta que inserte, actualice o borre. Las salidas del agente las guarda la aplicación web tras validar el esquema JSON.

## Alternativas descartadas
- **MCP con lectura y escritura:** más cómodo, pero una inyección en una fuente podría alterar la evidencia.
- **Que el agente consulte directamente la base:** pierde el punto único de control y la trazabilidad de qué datos leyó.
- **Que el agente reciba un volcado de datos pegado en el prompt:** no escala y no permite reconstruir qué leyó.

## Consecuencias
- Se pierde automatización: el agente no puede crear acciones del plan ni marcar tareas; la aplicación web las crea a partir de su JSON y el usuario las confirma.
- Se pierde la posibilidad de que el agente corrija datos que detecte como inconsistentes; solo puede advertirlo en el plan.
- Se gana que la integridad de la evidencia no dependa del comportamiento del modelo (R-20).
