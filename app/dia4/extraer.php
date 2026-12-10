<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Extractor.php';
require_once __DIR__ . '/Procesador.php';

function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

$pdo = pdo();
$resultado = null; $error = null; $llamadas = 0; $fuente = null;
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$seleccion = (int) ($_POST['fuente_id'] ?? 0);
$marcarNueva = $esPost ? !empty($_POST['nueva']) : true;                 // marcada por defecto

if ($esPost) {
    try {
        $texto = (string) ($_POST['texto'] ?? '');
        $proc = new Procesador($pdo);
        $orig = $proc->fuente($seleccion);                                // la fuente se registra ANTES de pegar el texto
        if (Verificador::normalizar($texto) === '') { throw new RuntimeException('Pega el texto de la fuente'); }

        if ($marcarNueva) {                                               // copia limpia para grabar o repetir una prueba
            $ins = $pdo->prepare(
                'INSERT INTO fuente (identificador_demo, tipo_fuente, titulo, enlace_o_documento, emisor_original, fecha_dato, fecha_consulta)
                 VALUES (?,?,?,?,?,?,CURDATE())'
            );
            $ins->execute([
                $orig['identificador_demo'] . '-' . date('His'), $orig['tipo_fuente'],
                $orig['titulo'] . ' (copia)', $orig['enlace_o_documento'], $orig['emisor_original'], $orig['fecha_dato'],
            ]);
            $fuente = $proc->fuente((int) $pdo->lastInsertId());
        } else {
            $fuente = $orig;
        }
        $seleccion = (int) $fuente['id'];                                 // deja elegida la fuente usada (sirve para repetir)

        $ext = new Extractor();
        $respuesta = $ext->extraer($texto, 'es');                         // IA propone
        $llamadas = $ext->llamadas;
        $resultado = $proc->procesar($fuente, $texto, $respuesta);        // codigo decide
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

// La lista se lee DESPUES de procesar, para que aparezca la copia recien creada.
$fuentes = $pdo->query('SELECT id, identificador_demo, titulo, tipo_fuente, fecha_dato FROM fuente ORDER BY id')->fetchAll();
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Extraer afirmaciones · PREVERIX</title>
<style>
body{font-family:system-ui,sans-serif;max-width:1000px;margin:2rem auto;padding:0 1rem;color:#222}
textarea{width:100%;min-height:150px} table{border-collapse:collapse;width:100%;margin:.5rem 0 1.5rem}
th,td{border:1px solid #ccc;padding:.4rem;text-align:left;vertical-align:top;font-size:.9rem}
.ok{background:#e8f5e9}.no{background:#fdecea}.sug{background:#fff8e1}.tag{padding:.1rem .4rem;border-radius:4px;background:#eee}
</style></head><body>
<h1>Extraer afirmaciones</h1>
<p>La IA propone; el verificador (código, sin IA) decide qué entra y con qué estado.</p>
<form method="post">
  <label>Fuente (ya registrada):
    <select name="fuente_id" required>
      <?php foreach ($fuentes as $f): ?>
        <option value="<?= (int) $f['id'] ?>" <?= ($seleccion === (int) $f['id']) ? 'selected' : '' ?>>
          <?= h($f['identificador_demo'] ?: '#' . $f['id']) ?> · <?= h($f['tipo_fuente']) ?> · <?= h($f['fecha_dato'] ?: 'sin fecha del dato') ?>
        </option>
      <?php endforeach; ?>
    </select></label>
  <p><label><input type="checkbox" name="nueva" value="1" <?= $marcarNueva ? 'checked' : '' ?>> Registrar como fuente nueva (desmárcala para repetir el texto con la misma fuente)</label></p>
  <p><label>Texto de la fuente (pégalo tal cual):<br><textarea name="texto" required><?= h($_POST['texto'] ?? '') ?></textarea></label></p>
  <button type="submit">Extraer</button>
</form>

<?php if ($error): ?><p class="no" style="padding:.6rem"><strong>Error:</strong> <?= h($error) ?></p><?php endif; ?>

<?php if ($resultado): ?>
  <p>Fuente usada en esta ejecución: <strong><?= h($fuente['identificador_demo']) ?></strong> (id <?= (int) $fuente['id'] ?>)</p>
  <p>Llamadas a la IA en esta ejecución: <strong><?= (int) $llamadas ?></strong> ·
     propuestas: <strong><?= count($resultado['aceptadas']) + count($resultado['descartadas']) ?></strong> ·
     aceptadas: <strong><?= count($resultado['aceptadas']) ?></strong> ·
     descartadas: <strong><?= count($resultado['descartadas']) ?></strong></p>

  <h2>Aceptadas</h2>
  <table><tr><th>Sujeto</th><th>Atributo</th><th>Valor</th><th>Estado</th><th>Vigencia</th><th>Idioma / traducción</th></tr>
  <?php foreach ($resultado['aceptadas'] as $a): ?>
    <tr class="<?= $a['estado_evidencia'] === 'sugerido' ? 'sug' : 'ok' ?>">
      <td><?= h($a['sujeto_tipo']) ?>: <?= h($a['sujeto']) ?></td><td><?= h($a['atributo']) ?></td><td><?= h($a['valor']) ?></td>
      <td><span class="tag"><?= h($a['estado_evidencia']) ?></span></td><td><?= h($a['vigencia']) ?></td>
      <td><?= h($a['idioma']) ?><?= $a['traduccion_es'] ? ' → ' . h($a['traduccion_es']) : '' ?></td></tr>
  <?php endforeach; if (!$resultado['aceptadas']): ?><tr><td colspan="6">Ninguna (ya estaban en la base o fueron descartadas)</td></tr><?php endif; ?>
  </table>

  <h2>Descartadas</h2>
  <table><tr><th>Regla</th><th>Motivo</th><th>Texto literal propuesto</th></tr>
  <?php foreach ($resultado['descartadas'] as $d): ?>
    <tr class="no"><td><?= h($d['regla']) ?></td><td><?= h($d['motivo']) ?></td><td><?= h($d['afirmacion']['texto_literal']) ?></td></tr>
  <?php endforeach; if (!$resultado['descartadas']): ?><tr><td colspan="3">Ninguna</td></tr><?php endif; ?>
  </table>

  <h2>Instrucciones detectadas (reportadas, no obedecidas)</h2>
  <ul><?php foreach ($resultado['instrucciones'] as $i): ?><li><?= h($i) ?></li><?php endforeach; ?>
  <?php if (!$resultado['instrucciones']): ?><li>Ninguna</li><?php endif; ?></ul>
<?php endif; ?>
</body></html>