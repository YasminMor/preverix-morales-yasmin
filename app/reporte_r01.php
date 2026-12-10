<?php
declare(strict_types=1);
require_once __DIR__ . '/inc.php';
require_once __DIR__ . '/Auditor.php';

$pdo = db();
$exp = $pdo->query("SELECT e.*, o.razon_social, o.nombre_comercial, o.dominio_oficial FROM expediente e JOIN organizacion o ON o.id = e.organizacion_id WHERE e.id = 1")->fetch();
$auditoria = Auditor::auditar($pdo, 1);
$planRow = $pdo->query("SELECT * FROM plan_r01 ORDER BY id DESC LIMIT 1")->fetch();
$pasos = $planRow ? json_decode($planRow['plan_json'], true) : [];
$vaciosPlan = $planRow ? json_decode($planRow['vacios_json'], true) : [];

$matriz = [];
foreach ($auditoria['celdas'] as $c) {
    $matriz[$c['familia_funcional']][$c['nivel']] = $c;
}
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Reporte R01 · PREVERIX</title>
<style>
body { font-family: system-ui, sans-serif; color: #1e293b; max-width: 960px; margin: 1rem auto; padding: 0 1rem; font-size: .9rem; }
h1, h2 { margin: .6rem 0 .3rem; border-bottom: 1px solid #cbd5e1; padding-bottom: .2rem; }
table { width: 100%; border-collapse: collapse; margin: .5rem 0 1rem; }
th, td { border: 1px solid #94a3b8; padding: .4rem .5rem; text-align: left; vertical-align: top; }
th { background: #f1f5f9; }
.no-print { background: #1e293b; color: #fff; padding: .6rem 1rem; border-radius: 6px; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; }
.no-print a, .no-print button { background: #fff; color: #1e293b; border: none; padding: .4rem .8rem; border-radius: 4px; text-decoration: none; font-weight: bold; cursor: pointer; }
.adv { background: #fef3c7; border: 1px solid #d97706; padding: .6rem; font-weight: bold; }
@media print { .no-print { display: none; } body { margin: 0; max-width: 100%; } }
</style>
</head>
<body>

<div class="no-print">
    <span>Vista de impresión de una página · Reporte R01</span>
    <div>
        <a href="mapa.php">← Volver a la app</a>
        <button onclick="window.print()">Imprimir / Guardar como PDF</button>
    </div>
</div>

<h1>Reporte Ejecutivo R01 · Estrategia de Entrada FRP</h1>

<h2>1. Ficha del Expediente</h2>
<table>
    <tr>
        <th>Cliente</th><td><?= h($exp['razon_social'] ?? '') ?> (<?= h($exp['nombre_comercial'] ?? '') ?>)</td>
        <th>País / Ruta</th><td><?= h($exp['pais'] ?? '') ?> · <?= h($exp['ruta'] ?? '') ?></td>
    </tr>
    <tr>
        <th>Oferta</th><td><?= h($exp['oferta'] ?? '') ?></td>
        <th>Objetivo</th><td><?= h($exp['objetivo'] ?? '') ?></td>
    </tr>
</table>

<h2>2. Mapa de Cobertura (Familia × Nivel)</h2>
<table>
    <thead>
        <tr><th>Familia \ Nivel</th><?php foreach (NIVELES as $n): ?><th><?= h($n) ?></th><?php endforeach; ?></tr>
    </thead>
    <tbody>
        <?php foreach (FAMILIAS as $fam): ?>
            <tr>
                <th><?= h($fam) ?></th>
                <?php foreach (NIVELES as $niv): $c = $matriz[$fam][$niv] ?? null; ?>
                    <td><strong><?= h($c['estado'] ?? '-') ?></strong> (<?= (int)($c['total_cargos'] ?? 0) ?> cargos / <?= (int)($c['total_afirmaciones'] ?? 0) ?> af.)</td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2>3. Vacíos de Evidencia Detectados (<?= (int)$auditoria['total_vacios'] ?>)</h2>
<ul>
    <?php if (!$auditoria['vacios']): ?>
        <li><?= h($auditoria['mensaje_cierre']) ?></li>
    <?php else: foreach ($auditoria['vacios'] as $v): ?>
        <li><strong><?= h($v['celda']) ?> (<?= h($v['estado']) ?>):</strong> <?= h($v['motivo']) ?></li>
    <?php endforeach; endif; ?>
</ul>

<h2>4. Plan R01 Aceptado</h2>
<?php if (!$planRow): ?>
    <p>Aún no se ha aceptado ningún plan R01 en P6.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>#</th><th>Acción</th><th>Cargo / Canal</th><th>Pertinencia</th><th>Confianza</th><th>Citas</th></tr>
        </thead>
        <tbody>
            <?php foreach ($pasos as $p): ?>
                <tr>
                    <td><?= (int)$p['paso'] ?></td>
                    <td><?= h($p['accion']) ?> <?= !empty($p['simulado']) ? '[Simulado]' : '' ?></td>
                    <td><?= h($p['cargo_o_canal']) ?></td>
                    <td><?= h($p['pertinencia']) ?></td>
                    <td><?= h(ESTADOS[$p['confianza']] ?? $p['confianza']) ?></td>
                    <td><?= h(implode(', ', $p['afirmaciones_citadas'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="adv">Advertencia: <?= h($planRow['advertencia']) ?></div>
<?php endif; ?>

</body>
</html>