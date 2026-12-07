<?php
declare(strict_types=1);
require __DIR__ . '/inc.php';

// P3 · Detalle con evidencia: afirmaciones de un cargo, una persona o la organización, atributo por atributo.
$pdo = db();

$tipo = consulta('tipo');
$id = (int)consulta('id');
if (!in_array($tipo, ['cargo', 'persona', 'organizacion'], true) || $id < 1) {
    // Sin registro elegido: se muestra una lista para entrar al detalle.
    page_header('Detalle con evidencia', 'p3');
    echo '<h1>P3 · Detalle con evidencia</h1>';
    echo '<p>Elija un cargo o una persona para ver sus afirmaciones con fuente, fechas e historial de versiones.</p>';
    echo '<h2>Organización</h2><ul>';
    foreach ($pdo->query('SELECT id, razon_social FROM organizacion ORDER BY id')->fetchAll() as $r) {
        echo '<li><a href="detalle.php?tipo=organizacion&amp;id=' . (int)$r['id'] . '">' . h($r['razon_social']) . '</a></li>';
    }
    echo '</ul><h2>Cargos</h2><ul>';
    foreach ($pdo->query('SELECT id, identificador_demo, titulo_original FROM cargo ORDER BY id')->fetchAll() as $r) {
        echo '<li><a href="detalle.php?tipo=cargo&amp;id=' . (int)$r['id'] . '">' . h($r['titulo_original']) . '</a> ' . badge_simulado($r['identificador_demo']) . '</li>';
    }
    echo '</ul><h2>Personas</h2><ul>';
    foreach ($pdo->query('SELECT id, identificador_demo, nombre FROM persona ORDER BY id')->fetchAll() as $r) {
        echo '<li><a href="detalle.php?tipo=persona&amp;id=' . (int)$r['id'] . '">' . h($r['nombre']) . '</a> ' . badge_simulado($r['identificador_demo']) . '</li>';
    }
    echo '</ul>';
    page_footer();
    exit;
}

$tablas = ['cargo' => 'cargo', 'persona' => 'persona', 'organizacion' => 'organizacion'];
$st = $pdo->prepare('SELECT * FROM ' . $tablas[$tipo] . ' WHERE id = :id');
$st->execute([':id' => $id]);
$sujeto = $st->fetch();
if (!$sujeto) {
    http_response_code(404);
    page_header('Detalle', '');
    echo '<div class="error">No existe ese registro.</div>';
    page_footer();
    exit;
}

// Todas las versiones (vigentes e históricas) con su fuente.
$st = $pdo->prepare(
    'SELECT a.*, f.titulo AS f_titulo, f.enlace_o_documento AS f_enlace, f.fecha_dato AS f_fecha_dato,
            f.fecha_consulta AS f_fecha_consulta, f.identificador_demo AS f_demo, f.emisor_original AS f_emisor
     FROM afirmacion a JOIN fuente f ON f.id = a.fuente_id
     WHERE a.sujeto_tipo = :tipo AND a.sujeto_id = :sid
     ORDER BY a.atributo, a.version DESC'
);
$st->execute([':tipo' => $tipo, ':sid' => $id]);
$porAtributo = [];
foreach ($st->fetchAll() as $a) {
    $porAtributo[$a['atributo']][] = $a;
}

page_header('Detalle con evidencia', 'p3');
echo '<p><a href="directorio.php">&larr; Volver al directorio</a></p>';
if (isset($_GET['ok'])) {
    echo '<div class="exito">Afirmación guardada correctamente.</div>';
}

if ($tipo === 'cargo') {
    echo '<h1>P3 · ' . h($sujeto['titulo_original']) . ' ' . badge_simulado($sujeto['identificador_demo']) . '</h1>';
    echo '<div class="tarjeta"><dl class="par">';
    echo '<dt>Título original</dt><dd>' . h($sujeto['titulo_original']) . '</dd>';
    echo '<dt>Idioma del título</dt><dd>' . ($sujeto['idioma_titulo'] === 'en' ? 'Inglés (en)' : 'Español (es)') . '</dd>';
    echo '<dt>Traducción</dt><dd>' . ($sujeto['traduccion_titulo'] !== null && $sujeto['traduccion_titulo'] !== '' ? h($sujeto['traduccion_titulo']) : '—') . '</dd>';
    echo '<dt>Familia funcional</dt><dd>' . h($sujeto['familia_funcional']) . '</dd>';
    echo '<dt>Nivel</dt><dd>' . h($sujeto['nivel']) . '</dd>';
    echo '<dt>Pertinencia</dt><dd>' . h($sujeto['pertinencia']) . '</dd>';
    $t = $pdo->prepare('SELECT pe.id, pe.nombre, pe.identificador_demo, v.sede FROM vinculo v JOIN persona pe ON pe.id = v.persona_id WHERE v.cargo_id = :c');
    $t->execute([':c' => $id]);
    $titulares = $t->fetchAll();
    echo '<dt>Titular</dt><dd>';
    if (!$titulares) {
        echo '<span class="sin-titular">Cargo sin titular conocido</span>';
    }
    foreach ($titulares as $x) {
        echo '<a href="detalle.php?tipo=persona&amp;id=' . (int)$x['id'] . '">' . h($x['nombre']) . '</a> ' . badge_simulado($x['identificador_demo']) . ' (sede ' . h(SEDES[$x['sede']] ?? $x['sede']) . ') ';
    }
    echo '</dd></dl></div>';
} elseif ($tipo === 'persona') {
    echo '<h1>P3 · ' . h($sujeto['nombre']) . ' ' . badge_simulado($sujeto['identificador_demo']) . '</h1>';
    echo '<div class="tarjeta"><dl class="par">';
    $v = $pdo->prepare('SELECT v.sede, c.id AS cargo_id, c.titulo_original FROM vinculo v LEFT JOIN cargo c ON c.id = v.cargo_id WHERE v.persona_id = :p');
    $v->execute([':p' => $id]);
    $vinculos = $v->fetchAll();
    echo '<dt>Cargo</dt><dd>';
    $hay = false;
    foreach ($vinculos as $x) {
        if ($x['cargo_id'] !== null) {
            $hay = true;
            echo '<a href="detalle.php?tipo=cargo&amp;id=' . (int)$x['cargo_id'] . '">' . h($x['titulo_original']) . '</a> (sede ' . h(SEDES[$x['sede']] ?? $x['sede']) . ') ';
        }
    }
    if (!$hay) {
        echo '<span class="sin-titular">Persona sin cargo conocido</span>';
    }
    echo '</dd></dl></div>';
} else {
    echo '<h1>P3 · ' . h($sujeto['razon_social']) . '</h1>';
    echo '<div class="tarjeta"><dl class="par">';
    echo '<dt>Nombre comercial</dt><dd>' . h($sujeto['nombre_comercial']) . '</dd>';
    echo '<dt>Alias (es / en)</dt><dd>' . h($sujeto['alias_es']) . ' / ' . h($sujeto['alias_en']) . '</dd>';
    echo '<dt>Dominio oficial</dt><dd>' . h($sujeto['dominio_oficial']) . '</dd>';
    echo '</dl></div>';
}

echo '<p><a class="boton" href="afirmacion.php?tipo=' . h($tipo) . '&amp;id=' . $id . '">+ Registrar afirmación</a></p>';
echo '<h2>Afirmaciones con evidencia</h2>';

if (!$porAtributo) {
    echo '<p class="vacio">Sin afirmaciones registradas.</p>';
}
foreach ($porAtributo as $atributo => $versiones) {
    echo '<div class="tarjeta"><h3>' . h(etiqueta_atributo($atributo)) . '</h3>';
    echo '<table><thead><tr><th>Versión</th><th>Valor</th><th>Estado y vigencia</th><th>Fuente</th><th>Fecha del dato</th><th>Fecha de consulta</th><th></th></tr></thead><tbody>';
    foreach ($versiones as $a) {
        $clases = [];
        if ((int)$a['es_historico'] === 1) {
            $clases[] = 'historico';
        }
        if ($a['estado_evidencia'] === 'sugerido') {
            $clases[] = 'sugerido';
        }
        echo '<tr class="' . h(implode(' ', $clases)) . '">';
        echo '<td>v' . (int)$a['version'] . '<br>' . ((int)$a['es_historico'] === 1 ? '<em>Histórica</em>' : '<strong>Vigente</strong>') . '</td>';
        echo '<td>' . h($a['valor']);
        if ($a['texto_literal'] !== null && $a['texto_literal'] !== '') {
            echo '<br><small>Texto literal: «' . h($a['texto_literal']) . '»</small>';
        }
        echo '</td>';
        echo '<td>' . badge_estado($a['estado_evidencia']) . '<br>' . badge_vigencia($a['vigencia']) . '</td>';
        echo '<td>' . h($a['f_titulo']) . ' ' . badge_simulado($a['f_demo']) . '<br><small>Emisor: ' . h($a['f_emisor']) . '</small><br>' . enlace($a['f_enlace']) . '</td>';
        echo '<td>' . fecha_o_guion($a['f_fecha_dato']) . '</td>';
        echo '<td>' . fecha_o_guion($a['f_fecha_consulta']) . '</td>';
        echo '<td>';
        if ((int)$a['es_historico'] === 0) {
            echo '<a href="afirmacion.php?corregir=' . (int)$a['id'] . '">Corregir</a>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
}
page_footer();
