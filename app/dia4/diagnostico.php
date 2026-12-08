<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
/** Compara TU base del Dia 3 con lo que necesita el Dia 4. Abrir en el navegador antes de ejecutar nada mas. */
$necesita = [
  'organizacion' => ['id', 'razon_social'],
  'fuente'       => ['id', 'identificador_demo', 'enlace_o_documento', 'titulo', 'emisor_original', 'fecha_dato', 'fecha_consulta'],
  'persona'      => ['id', 'identificador_demo', 'nombre', 'fuente_oficial_id'],
  'cargo'        => ['id', 'organizacion_id', 'identificador_demo', 'titulo_original', 'idioma_titulo', 'traduccion_titulo', 'familia_funcional', 'nivel'],
  'vinculo'      => ['id', 'persona_id', 'organizacion_id', 'cargo_id', 'sede'],
  'afirmacion'   => ['id', 'sujeto_tipo', 'sujeto_id', 'atributo', 'valor', 'texto_literal', 'fuente_id', 'estado_evidencia', 'vigencia', 'version', 'es_historico'],
];
$agregara = [   // lo crea database/dia4_01_enmienda.sql
  'fuente' => ['tipo_fuente'], 'afirmacion' => ['idioma', 'traduccion_es', 'huella'], 'cargo' => ['es_vacante'], 'descarte' => ['id', 'regla', 'motivo'],
];
$pdo = pdo();
$cols = [];
foreach ($pdo->query("SELECT TABLE_NAME t, COLUMN_NAME c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()") as $r) { $cols[$r['t']][] = $r['c']; }
echo '<meta charset="utf-8"><pre>Base: ' . htmlspecialchars((string) $pdo->query('SELECT DATABASE()')->fetchColumn()) . "\n\n";
$falta = false;
foreach ($necesita as $t => $cs) {
    if (!isset($cols[$t])) { echo "FALTA la tabla $t\n"; $falta = true; continue; }
    $m = array_diff($cs, $cols[$t]);
    echo $m ? "TABLA $t: faltan columnas -> " . implode(', ', $m) . "\n" : "tabla $t: OK\n";
    $falta = $falta || $m;
}
echo "\nColumnas que agrega la enmienda (si ya existen, bien):\n";
foreach ($agregara as $t => $cs) { foreach ($cs as $c) { echo "  $t.$c: " . (in_array($c, $cols[$t] ?? [], true) ? 'ya existe' : 'se creara') . "\n"; } }
echo $falta ? "\nHAY DIFERENCIAS: dime cuales y adapto el codigo.\n" : "\nTu base es compatible con el Dia 4.\n";
