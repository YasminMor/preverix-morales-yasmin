<?php
declare(strict_types=1);
require __DIR__ . '/inc.php';

// P4 · Registrar o corregir una afirmación.
//  - Sin fuente no se guarda (INV-1): se valida aquí y además lo exige la base (NOT NULL + clave foránea + trigger).
//  - Una corrección NUNCA hace UPDATE del valor: inserta una versión nueva y deja la anterior como histórica (INV-6).
$pdo = db();
$errores = [];

// Opciones de sujeto y de fuente
$sujetos = [];
foreach ($pdo->query('SELECT id, razon_social FROM organizacion ORDER BY id')->fetchAll() as $r) {
    $sujetos['organizacion:' . $r['id']] = 'Organización · ' . $r['razon_social'];
}
foreach ($pdo->query('SELECT id, identificador_demo, titulo_original FROM cargo ORDER BY id')->fetchAll() as $r) {
    $sujetos['cargo:' . $r['id']] = 'Cargo · ' . ($r['identificador_demo'] ? '[' . $r['identificador_demo'] . '] ' : '') . $r['titulo_original'];
}
foreach ($pdo->query('SELECT id, identificador_demo, nombre FROM persona ORDER BY id')->fetchAll() as $r) {
    $sujetos['persona:' . $r['id']] = 'Persona · ' . ($r['identificador_demo'] ? '[' . $r['identificador_demo'] . '] ' : '') . $r['nombre'];
}
$fuentes = $pdo->query('SELECT id, identificador_demo, titulo, fecha_dato FROM fuente ORDER BY id')->fetchAll();
$mapaFuentes = [];
foreach ($fuentes as $fu) {
    $mapaFuentes[(int)$fu['id']] = $fu;
}

// Modo corrección: se parte de una afirmación vigente existente.
$corregirId = (int)($_POST['corregir_id'] ?? $_GET['corregir'] ?? 0);
$original = null;
if ($corregirId > 0) {
    $st = $pdo->prepare('SELECT * FROM afirmacion WHERE id = :id');
    $st->execute([':id' => $corregirId]);
    $original = $st->fetch() ?: null;
    if ($original === null || (int)$original['es_historico'] === 1) {
        http_response_code(400);
        page_header('Registrar o corregir afirmación', 'p4');
        echo '<div class="error">Solo se puede corregir una afirmación vigente que exista.</div>';
        page_footer();
        exit;
    }
}

// Valores del formulario
if ($original !== null) {
    $form = [
        'sujeto' => $original['sujeto_tipo'] . ':' . $original['sujeto_id'],
        'atributo' => $original['atributo'],
        'valor' => $original['valor'],
        'texto_literal' => (string)$original['texto_literal'],
        'fuente_id' => (string)$original['fuente_id'],
        'estado_evidencia' => $original['estado_evidencia'],
        'vigencia' => 'auto',
    ];
} else {
    $tipoGet = consulta('tipo');
    $idGet = consulta('id');
    $form = [
        'sujeto' => ($tipoGet !== '' && $idGet !== '') ? $tipoGet . ':' . $idGet : '',
        'atributo' => '',
        'valor' => '',
        'texto_literal' => '',
        'fuente_id' => '',
        'estado_evidencia' => 'fuente_unica',
        'vigencia' => 'auto',
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'sujeto' => $original !== null ? $original['sujeto_tipo'] . ':' . $original['sujeto_id'] : post('sujeto'),
        'atributo' => $original !== null ? $original['atributo'] : post('atributo'),
        'valor' => post('valor'),
        'texto_literal' => post('texto_literal'),
        'fuente_id' => post('fuente_id'),
        'estado_evidencia' => post('estado_evidencia'),
        'vigencia' => post('vigencia'),
    ];

    if (!isset($sujetos[$form['sujeto']])) {
        $errores[] = 'Seleccione a quién corresponde la afirmación (organización, cargo o persona).';
    }
    if ($form['atributo'] === '') {
        $errores[] = 'El atributo es obligatorio (por ejemplo: funcion, area, reporta_a).';
    }
    if ($form['valor'] === '') {
        $errores[] = 'El valor es obligatorio.';
    }
    // INV-1 en el formulario: sin fuente no se guarda.
    $fuenteId = ctype_digit($form['fuente_id']) ? (int)$form['fuente_id'] : 0;
    if ($fuenteId === 0 || !isset($mapaFuentes[$fuenteId])) {
        $errores[] = 'No se puede guardar sin fuente: seleccione una fuente registrada (INV-1).';
    }
    if (!array_key_exists($form['estado_evidencia'], ESTADOS)) {
        $errores[] = 'Seleccione un estado de evidencia válido.';
    }
    if ($form['vigencia'] !== 'auto' && !array_key_exists($form['vigencia'], VIGENCIAS)) {
        $errores[] = 'Seleccione una vigencia válida.';
    }

    if (!$errores) {
        [$sujetoTipo, $sujetoIdTxt] = explode(':', $form['sujeto']);
        $sujetoId = (int)$sujetoIdTxt;
        $vigencia = $form['vigencia'] === 'auto'
            ? vigencia_auto($mapaFuentes[$fuenteId]['fecha_dato'])
            : $form['vigencia'];
        $literal = $form['texto_literal'] !== '' ? $form['texto_literal'] : null;

        try {
            if ($original === null) {
                // Registro nuevo: si ya existe una afirmación para ese atributo, se debe corregir (no duplicar).
                $st = $pdo->prepare(
                    'SELECT COUNT(*) FROM afirmacion WHERE sujeto_tipo = :t AND sujeto_id = :i AND atributo = :a'
                );
                $st->execute([':t' => $sujetoTipo, ':i' => $sujetoId, ':a' => $form['atributo']]);
                if ((int)$st->fetchColumn() > 0) {
                    $errores[] = 'Ya existe una afirmación con ese atributo para ese registro. Use «Corregir» en el detalle para crear una versión nueva.';
                } else {
                    $ins = $pdo->prepare(
                        'INSERT INTO afirmacion (sujeto_tipo, sujeto_id, atributo, valor, texto_literal, fuente_id,
                                                 estado_evidencia, vigencia, version, es_historico, reemplaza_afirmacion_id)
                         VALUES (:t, :i, :a, :v, :l, :f, :e, :g, 1, 0, NULL)'
                    );
                    $ins->execute([
                        ':t' => $sujetoTipo, ':i' => $sujetoId, ':a' => $form['atributo'], ':v' => $form['valor'],
                        ':l' => $literal, ':f' => $fuenteId, ':e' => $form['estado_evidencia'], ':g' => $vigencia,
                    ]);
                    redirigir('detalle.php?tipo=' . urlencode($sujetoTipo) . '&id=' . $sujetoId . '&ok=1');
                }
            } else {
                // Corrección (INV-6): versión nueva + la anterior pasa a histórica. Sin UPDATE de valores.
                $pdo->beginTransaction();
                $marcar = $pdo->prepare('UPDATE afirmacion SET es_historico = 1 WHERE id = :id AND es_historico = 0');
                $marcar->execute([':id' => (int)$original['id']]);
                $ins = $pdo->prepare(
                    'INSERT INTO afirmacion (sujeto_tipo, sujeto_id, atributo, valor, texto_literal, fuente_id,
                                             estado_evidencia, vigencia, version, es_historico, reemplaza_afirmacion_id)
                     VALUES (:t, :i, :a, :v, :l, :f, :e, :g, :ver, 0, :r)'
                );
                $ins->execute([
                    ':t' => $original['sujeto_tipo'], ':i' => (int)$original['sujeto_id'], ':a' => $original['atributo'],
                    ':v' => $form['valor'], ':l' => $literal, ':f' => $fuenteId, ':e' => $form['estado_evidencia'],
                    ':g' => $vigencia, ':ver' => (int)$original['version'] + 1, ':r' => (int)$original['id'],
                ]);
                $pdo->commit();
                redirigir('detalle.php?tipo=' . urlencode($original['sujeto_tipo']) . '&id=' . (int)$original['sujeto_id'] . '&ok=1');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // La base rechazó el guardado: se muestra su mensaje y no cambia nada.
            $errores[] = 'La base de datos rechazó el guardado: ' . $e->getMessage();
        }
    }
}

page_header('Registrar o corregir afirmación', 'p4');
echo '<h1>' . ($original !== null ? 'P4 · Corregir afirmación (crea la versión ' . ((int)$original['version'] + 1) . ')' : 'P4 · Registrar afirmación') . '</h1>';
foreach ($errores as $e) {
    echo '<div class="error">' . h($e) . '</div>';
}
if ($original !== null) {
    echo '<div class="tarjeta">Se conservará la versión ' . (int)$original['version'] . ' como <strong>histórica</strong> y la nueva quedará como <strong>vigente</strong>. El valor anterior no se sobrescribe: <em>' . h($original['valor']) . '</em></div>';
}
?>
<form method="post" action="afirmacion.php" class="tarjeta" novalidate>
    <?php if ($original !== null): ?>
        <input type="hidden" name="corregir_id" value="<?= (int)$original['id'] ?>">
        <label>Registro y atributo</label>
        <div><?= h($sujetos[$form['sujeto']] ?? $form['sujeto']) ?> · <strong><?= h(etiqueta_atributo($form['atributo'])) ?></strong></div>
    <?php else: ?>
        <label for="sujeto">Registro al que corresponde *</label>
        <select name="sujeto" id="sujeto">
            <option value="">— Seleccione —</option>
            <?php foreach ($sujetos as $clave => $texto): ?>
                <option value="<?= h($clave) ?>" <?= $form['sujeto'] === $clave ? 'selected' : '' ?>><?= h($texto) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="atributo">Atributo * (por ejemplo: funcion, area, reporta_a)</label>
        <input type="text" name="atributo" id="atributo" value="<?= h($form['atributo']) ?>">
    <?php endif; ?>

    <label for="valor">Valor *</label>
    <textarea name="valor" id="valor"><?= h($form['valor']) ?></textarea>

    <label for="texto_literal">Texto literal de la fuente (opcional)</label>
    <textarea name="texto_literal" id="texto_literal"><?= h($form['texto_literal']) ?></textarea>

    <label for="fuente_id">Fuente *</label>
    <select name="fuente_id" id="fuente_id">
        <option value="">— Seleccione una fuente —</option>
        <?php foreach ($fuentes as $fu): ?>
            <option value="<?= (int)$fu['id'] ?>" <?= $form['fuente_id'] === (string)$fu['id'] ? 'selected' : '' ?>>
                <?= $fu['identificador_demo'] ? '[' . h($fu['identificador_demo']) . '] ' : '' ?><?= h($fu['titulo']) ?>
                (fecha del dato: <?= $fu['fecha_dato'] ? h($fu['fecha_dato']) : 'sin fecha' ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <label for="estado_evidencia">Estado de evidencia *</label>
    <select name="estado_evidencia" id="estado_evidencia">
        <?php foreach (ESTADOS as $k => $texto): ?>
            <option value="<?= h($k) ?>" <?= $form['estado_evidencia'] === $k ? 'selected' : '' ?>><?= h($texto) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="vigencia">Vigencia</label>
    <select name="vigencia" id="vigencia">
        <option value="auto" <?= $form['vigencia'] === 'auto' ? 'selected' : '' ?>>Automática (según la fecha del dato de la fuente)</option>
        <?php foreach (VIGENCIAS as $k => $texto): ?>
            <option value="<?= h($k) ?>" <?= $form['vigencia'] === $k ? 'selected' : '' ?>><?= h($texto) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit"><?= $original !== null ? 'Guardar como versión nueva' : 'Guardar afirmación' ?></button>
</form>
<p class="vacio">* Obligatorio. Sin fuente la afirmación no se guarda.</p>
<?php
page_footer();
