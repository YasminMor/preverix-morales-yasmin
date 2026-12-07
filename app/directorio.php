<?php
declare(strict_types=1);
require __DIR__ . '/inc.php';

// P2 · Directorio: cargos y personas, con filtros por familia, nivel, estado de evidencia y vigencia.
$pdo = db();

$f = [
    'familia'   => consulta('familia'),
    'nivel'     => consulta('nivel'),
    'estado'    => consulta('estado'),
    'vigencia'  => consulta('vigencia'),
    'ocupacion' => consulta('ocupacion'),
];
if (!in_array($f['familia'], FAMILIAS, true)) {
    $f['familia'] = '';
}
if (!in_array($f['nivel'], NIVELES, true)) {
    $f['nivel'] = '';
}
if (!array_key_exists($f['estado'], ESTADOS)) {
    $f['estado'] = '';
}
if (!array_key_exists($f['vigencia'], VIGENCIAS)) {
    $f['vigencia'] = '';
}
if ($f['ocupacion'] !== 'sin') {
    $f['ocupacion'] = '';
}
$hayFiltroAfirmacion = ($f['estado'] !== '' || $f['vigencia'] !== '');

// --- Cargos ---
$p = [];
$w = '';
if ($f['familia'] !== '') {
    $w .= ' AND c.familia_funcional = :familia';
    $p[':familia'] = $f['familia'];
}
if ($f['nivel'] !== '') {
    $w .= ' AND c.nivel = :nivel';
    $p[':nivel'] = $f['nivel'];
}
if ($f['ocupacion'] === 'sin') {
    $w .= ' AND NOT EXISTS (SELECT 1 FROM vinculo v WHERE v.cargo_id = c.id)';
}
if ($hayFiltroAfirmacion) {
    $pa = [];
    $sub = filtro_afirmaciones($f, $pa, 'a');
    $w .= " AND EXISTS (SELECT 1 FROM afirmacion a WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id AND a.es_historico = 0$sub)";
    $p += $pa;
}
$st = $pdo->prepare("SELECT c.* FROM cargo c WHERE 1 = 1$w ORDER BY c.familia_funcional, c.nivel, c.titulo_original");
$st->execute($p);
$cargos = $st->fetchAll();

// --- Personas ---
$p = [];
$w = '';
if ($f['familia'] !== '' || $f['nivel'] !== '') {
    $cw = '';
    if ($f['familia'] !== '') {
        $cw .= ' AND c.familia_funcional = :familia';
        $p[':familia'] = $f['familia'];
    }
    if ($f['nivel'] !== '') {
        $cw .= ' AND c.nivel = :nivel';
        $p[':nivel'] = $f['nivel'];
    }
    $w .= " AND EXISTS (SELECT 1 FROM vinculo v JOIN cargo c ON c.id = v.cargo_id WHERE v.persona_id = pe.id$cw)";
}
if ($f['ocupacion'] === 'sin') {
    $w .= ' AND NOT EXISTS (SELECT 1 FROM vinculo v2 WHERE v2.persona_id = pe.id AND v2.cargo_id IS NOT NULL)';
}
if ($hayFiltroAfirmacion) {
    $pa = [];
    $sub = filtro_afirmaciones($f, $pa, 'a');
    $w .= " AND EXISTS (SELECT 1 FROM afirmacion a WHERE a.sujeto_tipo = 'persona' AND a.sujeto_id = pe.id AND a.es_historico = 0$sub)";
    $p += $pa;
}
$st = $pdo->prepare("SELECT pe.* FROM persona pe WHERE 1 = 1$w ORDER BY pe.identificador_demo, pe.nombre");
$st->execute($p);
$personas = $st->fetchAll();

$stTitulares = $pdo->prepare(
    'SELECT pe.id, pe.nombre, pe.identificador_demo, v.sede
     FROM vinculo v JOIN persona pe ON pe.id = v.persona_id WHERE v.cargo_id = :cargo ORDER BY pe.nombre'
);
$stVinculos = $pdo->prepare(
    'SELECT v.sede, c.id AS cargo_id, c.titulo_original
     FROM vinculo v LEFT JOIN cargo c ON c.id = v.cargo_id WHERE v.persona_id = :persona'
);

page_header('Directorio', 'p2');
echo '<h1>P2 · Directorio de cargos y personas</h1>';
?>
<form method="get" action="directorio.php" class="tarjeta">
    <div class="filtros">
        <div>
            <label for="familia">Familia funcional</label>
            <select name="familia" id="familia">
                <option value="">Todas</option>
                <?php foreach (FAMILIAS as $x): ?>
                    <option value="<?= h($x) ?>" <?= $f['familia'] === $x ? 'selected' : '' ?>><?= h($x) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="nivel">Nivel</label>
            <select name="nivel" id="nivel">
                <option value="">Todos</option>
                <?php foreach (NIVELES as $x): ?>
                    <option value="<?= h($x) ?>" <?= $f['nivel'] === $x ? 'selected' : '' ?>><?= h($x) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="estado">Estado de evidencia</label>
            <select name="estado" id="estado">
                <option value="">Todos</option>
                <?php foreach (ESTADOS as $k => $x): ?>
                    <option value="<?= h($k) ?>" <?= $f['estado'] === $k ? 'selected' : '' ?>><?= h($x) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="vigencia">Vigencia</label>
            <select name="vigencia" id="vigencia">
                <option value="">Todas</option>
                <?php foreach (VIGENCIAS as $k => $x): ?>
                    <option value="<?= h($k) ?>" <?= $f['vigencia'] === $k ? 'selected' : '' ?>><?= h($x) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="ocupacion">Ocupación</label>
            <select name="ocupacion" id="ocupacion">
                <option value="">Todos</option>
                <option value="sin" <?= $f['ocupacion'] === 'sin' ? 'selected' : '' ?>>Solo cargos sin titular y personas sin cargo</option>
            </select>
        </div>
    </div>
    <button type="submit">Filtrar</button>
    <a class="boton sec" href="directorio.php">Limpiar filtros</a>
</form>

<h2>Cargos (<?= count($cargos) ?>)</h2>
<?php if (!$cargos): ?>
    <p class="vacio">Sin hallazgos para estos filtros.</p>
<?php endif; ?>
<?php foreach ($cargos as $c): ?>
    <?php
    $stTitulares->execute([':cargo' => (int)$c['id']]);
    $titulares = $stTitulares->fetchAll();
    $afirm = afirmaciones_vigentes($pdo, 'cargo', (int)$c['id'], $f);
    ?>
    <div class="tarjeta">
        <h3>
            <a href="detalle.php?tipo=cargo&amp;id=<?= (int)$c['id'] ?>"><?= h($c['titulo_original']) ?></a>
            <?= badge_simulado($c['identificador_demo']) ?>
        </h3>
        <div>
            <?= h($c['familia_funcional']) ?> · <?= h($c['nivel']) ?> · pertinencia <?= h($c['pertinencia']) ?>
            <?php if ($c['idioma_titulo'] === 'en'): ?>
                · título original en inglés
            <?php endif; ?>
        </div>
        <div>
            <?php if (!$titulares): ?>
                <span class="sin-titular">Cargo sin titular conocido</span>
            <?php else: ?>
                Titular:
                <?php foreach ($titulares as $t): ?>
                    <a href="detalle.php?tipo=persona&amp;id=<?= (int)$t['id'] ?>"><?= h($t['nombre']) ?></a>
                    <?= badge_simulado($t['identificador_demo']) ?>
                    (sede <?= h(SEDES[$t['sede']] ?? $t['sede']) ?>)
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php render_afirmaciones_compactas($afirm); ?>
    </div>
<?php endforeach; ?>

<h2>Personas (<?= count($personas) ?>)</h2>
<?php if (!$personas): ?>
    <p class="vacio">Sin hallazgos para estos filtros.</p>
<?php endif; ?>
<?php foreach ($personas as $pe): ?>
    <?php
    $stVinculos->execute([':persona' => (int)$pe['id']]);
    $vinculos = $stVinculos->fetchAll();
    $afirm = afirmaciones_vigentes($pdo, 'persona', (int)$pe['id'], $f);
    $conCargo = array_filter($vinculos, fn($v) => $v['cargo_id'] !== null);
    ?>
    <div class="tarjeta">
        <h3>
            <a href="detalle.php?tipo=persona&amp;id=<?= (int)$pe['id'] ?>"><?= h($pe['nombre']) ?></a>
            <?= badge_simulado($pe['identificador_demo']) ?>
        </h3>
        <div>
            <?php if (!$conCargo): ?>
                <span class="sin-titular">Persona sin cargo conocido</span>
            <?php else: ?>
                <?php foreach ($conCargo as $v): ?>
                    Cargo: <a href="detalle.php?tipo=cargo&amp;id=<?= (int)$v['cargo_id'] ?>"><?= h($v['titulo_original']) ?></a>
                    (sede <?= h(SEDES[$v['sede']] ?? $v['sede']) ?>)
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php render_afirmaciones_compactas($afirm); ?>
    </div>
<?php endforeach; ?>
<?php
page_footer();
