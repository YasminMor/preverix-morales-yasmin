<?php
declare(strict_types=1);
require __DIR__ . '/inc.php';

// P1 · Ficha de expediente: crea y edita el expediente del caso.
$pdo = db();
$errores = [];

$orgs = $pdo->query('SELECT id, razon_social, nombre_comercial FROM organizacion ORDER BY razon_social')->fetchAll();
$idsOrg = array_map('intval', array_column($orgs, 'id'));

$id = (int)consulta('id');
$nuevo = isset($_GET['nuevo']);
$datos = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)post('id');
    $tope = (int)post('tope_llamadas_ia');
    if ($tope < 1) {
        $tope = 20;
    }
    $datos = [
        'organizacion_id'      => (int)post('organizacion_id'),
        'pais'                 => post('pais'),
        'oferta'               => post('oferta'),
        'objetivo'             => post('objetivo'),
        'ruta'                 => post('ruta') !== '' ? post('ruta') : 'R00 y R01',
        'idiomas'              => post('idiomas') !== '' ? post('idiomas') : 'Español e inglés',
        'decision_profundidad' => post('decision_profundidad') !== '' ? post('decision_profundidad') : 'Estándar',
        'decision_modo'        => post('decision_modo') !== '' ? post('decision_modo') : 'Desde cero',
        'decision_formato'     => post('decision_formato') !== '' ? post('decision_formato') : 'PDF con anexo de fuentes',
        'tope_llamadas_ia'     => $tope,
    ];

    // Validación de los campos obligatorios: cliente, país, oferta y objetivo.
    if (!in_array($datos['organizacion_id'], $idsOrg, true)) {
        $errores[] = 'El cliente es obligatorio: seleccione una organización.';
    }
    if ($datos['pais'] === '') {
        $errores[] = 'El país es obligatorio.';
    }
    if ($datos['oferta'] === '') {
        $errores[] = 'La oferta es obligatoria.';
    }
    if ($datos['objetivo'] === '') {
        $errores[] = 'El objetivo es obligatorio.';
    }

    if (!$errores) {
        if ($id > 0) {
            $datos['id'] = $id;
            $st = $pdo->prepare(
                'UPDATE expediente SET organizacion_id = :organizacion_id, pais = :pais, oferta = :oferta,
                 objetivo = :objetivo, ruta = :ruta, idiomas = :idiomas,
                 decision_profundidad = :decision_profundidad, decision_modo = :decision_modo,
                 decision_formato = :decision_formato, tope_llamadas_ia = :tope_llamadas_ia
                 WHERE id = :id'
            );
            $st->execute($datos);
        } else {
            $st = $pdo->prepare(
                'INSERT INTO expediente (organizacion_id, pais, oferta, objetivo, ruta, idiomas,
                 decision_profundidad, decision_modo, decision_formato, tope_llamadas_ia)
                 VALUES (:organizacion_id, :pais, :oferta, :objetivo, :ruta, :idiomas,
                 :decision_profundidad, :decision_modo, :decision_formato, :tope_llamadas_ia)'
            );
            $st->execute($datos);
            $id = (int)$pdo->lastInsertId();
        }
        redirigir('index.php?id=' . $id . '&ok=1');
    }
}

if ($datos === null) {
    if ($id > 0) {
        $st = $pdo->prepare('SELECT * FROM expediente WHERE id = :id');
        $st->execute([':id' => $id]);
        $datos = $st->fetch() ?: null;
    } elseif (!$nuevo) {
        $datos = $pdo->query('SELECT * FROM expediente ORDER BY id LIMIT 1')->fetch() ?: null;
        if ($datos) {
            $id = (int)$datos['id'];
        }
    }
}
if ($datos === null) {
    $id = 0;
    $datos = [
        'organizacion_id' => 0, 'pais' => '', 'oferta' => '', 'objetivo' => '',
        'ruta' => 'R00 «Conocer la organización» y, a continuación, R01 «Conseguir mi primera cotización»',
        'idiomas' => 'Español e inglés', 'decision_profundidad' => 'Estándar', 'decision_modo' => 'Desde cero',
        'decision_formato' => 'PDF con anexo de fuentes', 'tope_llamadas_ia' => 20,
    ];
}

$expedientes = $pdo->query(
    'SELECT e.id, o.nombre_comercial FROM expediente e JOIN organizacion o ON o.id = e.organizacion_id ORDER BY e.id'
)->fetchAll();

page_header('Ficha de expediente', 'p1');
echo '<h1>P1 · Ficha de expediente</h1>';

if (isset($_GET['ok'])) {
    echo '<div class="exito">Expediente guardado correctamente.</div>';
}
foreach ($errores as $e) {
    echo '<div class="error">' . h($e) . '</div>';
}

echo '<p>';
foreach ($expedientes as $e) {
    echo '<a class="boton sec" href="index.php?id=' . (int)$e['id'] . '">Expediente ' . (int)$e['id'] . ' · ' . h($e['nombre_comercial']) . '</a> ';
}
echo '<a class="boton" href="index.php?nuevo=1">+ Nuevo expediente</a></p>';
?>
<form method="post" action="index.php" class="tarjeta" novalidate>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <label for="organizacion_id">Cliente (organización) *</label>
    <select name="organizacion_id" id="organizacion_id">
        <option value="0">— Seleccione el cliente —</option>
        <?php foreach ($orgs as $o): ?>
            <option value="<?= (int)$o['id'] ?>" <?= (int)$datos['organizacion_id'] === (int)$o['id'] ? 'selected' : '' ?>>
                <?= h($o['razon_social']) ?> (<?= h($o['nombre_comercial']) ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <label for="pais">País *</label>
    <input type="text" name="pais" id="pais" value="<?= h($datos['pais']) ?>">

    <label for="oferta">Oferta del proveedor *</label>
    <textarea name="oferta" id="oferta"><?= h($datos['oferta']) ?></textarea>

    <label for="objetivo">Objetivo *</label>
    <textarea name="objetivo" id="objetivo"><?= h($datos['objetivo']) ?></textarea>

    <label for="ruta">Ruta</label>
    <input type="text" name="ruta" id="ruta" value="<?= h($datos['ruta']) ?>">

    <label for="idiomas">Idiomas de búsqueda</label>
    <input type="text" name="idiomas" id="idiomas" value="<?= h($datos['idiomas']) ?>">

    <label for="decision_profundidad">Decisión 1 · Profundidad</label>
    <input type="text" name="decision_profundidad" id="decision_profundidad" value="<?= h($datos['decision_profundidad']) ?>">

    <label for="decision_modo">Decisión 2 · Modo</label>
    <input type="text" name="decision_modo" id="decision_modo" value="<?= h($datos['decision_modo']) ?>">

    <label for="decision_formato">Decisión 3 · Formato del reporte</label>
    <input type="text" name="decision_formato" id="decision_formato" value="<?= h($datos['decision_formato']) ?>">

    <label for="tope_llamadas_ia">Tope de llamadas a IA por expediente</label>
    <input type="number" name="tope_llamadas_ia" id="tope_llamadas_ia" min="1" value="<?= (int)$datos['tope_llamadas_ia'] ?>">

    <button type="submit"><?= $id > 0 ? 'Guardar cambios' : 'Crear expediente' ?></button>
</form>
<p class="vacio">* Campos obligatorios: cliente, país, oferta y objetivo.</p>
<?php
page_footer();
