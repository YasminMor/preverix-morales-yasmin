# PREVERIX · Producto

## Qué es
PREVERIX es un producto mínimo viable (PMV) que ordena con evidencia la búsqueda de cargos y canales oficiales dentro de una organización cliente, para que un proveedor sepa a quién y por qué vía acercarse.

## Caso
- **Cliente objetivo:** Minera Las Bambas (Perú), corporativo y operaciones. Sector minería.
- **Oferta del proveedor:** productos de plástico reforzado con fibra de vidrio (FRP / PRFV): rejillas, plataformas y tuberías.
- **Relación actual:** nunca le ha vendido.
- **Área de interés:** logística, compras, abastecimiento, contratos, materiales y almacenes.
- **Ruta:** R00 «Conocer la organización» y luego R01 «Conseguir mi primera cotización».
- **Idiomas de búsqueda:** español e inglés.

## Usuario
Una sola persona: la del área comercial del proveedor que prepara el primer acercamiento. El PMV tiene un único usuario y un único expediente.

## Éxito
- R00: un cargo o canal pertinente identificado, con enlace y fecha de consulta.
- R01: una solicitud de cotización (RFQ) recibida por vía oficial.
- No cuenta: una lista de nombres sin fuente, ni una venta cerrada.

## Los seis componentes del PMV
1. **Ficha de expediente:** formulario PHP que guarda cliente, oferta, ruta, objetivo e idiomas de un único expediente y los muestra en una vista.
2. **Base de evidencias:** MySQL con tablas separadas; cada fuente guarda fecha del dato y fecha de consulta.
3. **Directorio y mapa:** lista filtrable por área y nivel; cada dato muestra su estado de evidencia y su vigencia.
4. **Extractor con IA:** pantalla donde se pega un texto con su enlace y fecha; Gemini devuelve afirmaciones en JSON con esquema fijo.
5. **Auditor:** reporte que compara las nueve celdas de la matriz con lo registrado y lista vacíos y vigencias pendientes.
6. **Agente estratega:** lee solo la base, propone el plan R01 citando evidencias y exporta el reporte.

## Fuera de alcance (sección C del D0)
- Varios clientes, cuentas y pagos.
- Carga masiva de datos y perfiles de redes sociales (regla de datos y Ley 29733).
- Organigrama gráfico interactivo.
- Lectura automática de páginas y rastreo masivo.
- Búsqueda automática para rellenar vacíos.
- Redactar o enviar correos y contactar a la empresa.
