<?php
declare(strict_types=1);
require_once __DIR__ . '/inc.php';
require_once __DIR__ . '/Auditor.php';

$pdo = db();
$auditoria = Auditor::auditar($pdo, 1);

// Indexar celdas por [familia][nivel]
$matriz = [];
foreach ($auditoria['celdas'] as $c) {
    $matriz[$c['familia_funcional']][$c['nivel']] = $c;
}

// Obtener los últimos informes guardados por n8n
$informes = $pdo->query("SELECT * FROM informe_auditoria ORDER BY id DESC LIMIT 5")->fetchAll();

page_header('Mapa Familia × Nivel y Auditoría', 'mapa');
?>
<style>
.matriz-grid { width: 100%; border-collapse: collapse; margin: 1rem 0; }
.matriz-grid th, .matriz-grid td { border: 1px solid #cbd5e1; padding: .8rem; vertical-align: top; width: 25%; }
.matriz-grid th { background: #1e293b; color: #fff; text-align: left; }
.celda-no-aplica { background: #f1f5f9; color: #64748b; }
.celda-sin-evidencia { background: #fee2e2; border-left: 5px solid #dc2626 !important; }
.celda-solo-sugerida { background: #fef3c7; border-left: 5px solid #d97706 !important; }
.celda-evidencia-parcial { background: #e0f2fe; border-left: 5px solid #0284c7 !important; }
.celda-con-evidencia { background: #dcfce7; border-left: 5px solid #16a34a !important; }
.badge-aud { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: .8rem; font-weight: bold; background: rgba(0,0,0,.08); margin-bottom: .4rem; }
.cierre-box { padding: 1rem; border-radius: 6px; margin: 1rem 0; font-weight: bold; background: <?= $auditoria['total_vacios'] === 0 ? '#dcfce7; color:#166534; border:1px solid #16a34a' : '#fef3c7; color:#92400e; border:1px solid #d97706' ?>; }
.cargos-mini { margin: .5rem 0 0; padding-left: 1.1rem; font-size: .85rem; }
</style>

<h1>Auditoría de Vacíos y Mapa Familia × Nivel</h1>
<p>Evaluación determinista (sin IA) sobre las 9 celdas de la matriz de investigación.</p>

<div class="cierre-box">
    <?= h($auditoria['mensaje_cierre']) ?>
</div>

<table class="matriz-grid">
    <thead>
        <tr>
            <th>Familia Funcional \ Nivel</th>
            <?php foreach (NIVELES as $niv): ?>
                <th><?= h($niv) ?></th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach (FAMILIAS as $fam): ?>
            <tr>
                <th><?= h($fam) ?></th>
                <?php foreach (NIVELES as $niv):
                    $c = $matriz[$fam][$niv] ?? null;
                    if (!$c) { echo '<td>Sin celda</td>'; continue; }
                    $clase = match ($c['estado']) {
                        'No aplica'                 => 'celda-no-aplica',
                        'Sin evidencia'             => 'celda-sin-evidencia',
                        'Solo sugerida'             => 'celda-solo-sugerida',
                        'Evidencia parcial'         => 'celda-evidencia-parcial',
                        'Con evidencia del cliente' => 'celda-con-evidencia',
                        default                     => '',
                    };
                    // Listar cargos de esta celda para enlazar a P3 (detalle.php)
                    $stCargos = $pdo->prepare("SELECT id, identificador_demo, titulo_original FROM cargo WHERE celda_matriz_id = ?");
                    $stCargos->execute([$c['celda_id']]);
                    $cargosCelda = $stCargos->fetchAll();
                ?>
                    <td class="<?= $clase ?>">
                        <span class="badge-aud"><?= h($c['estado']) ?></span><br>
                        <strong>Cargos:</strong> <?= (int)$c['total_cargos'] ?> · 
                        <strong>Afirmaciones:</strong> <?= (int)$c['total_afirmaciones'] ?>
                        <?php if ($cargosCelda): ?>
                            <ul class="cargos-mini">
                                <?php foreach ($cargosCelda as $cg): ?>
                                    <li>
                                        <a href="detalle.php?tipo=cargo&id=<?= (int)$cg['id'] ?>">
                                            <?= h($cg['titulo_original']) ?>
                                        </a>
                                        <?= badge_simulado($cg['identificador_demo']) ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2>Vacíos detectados y tareas correctivas (<?= (int)$auditoria['total_vacios'] ?>)</h2>
<?php if (!$auditoria['vacios']): ?>
    <p>No hay tareas correctivas pendientes.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Celda</th><th>Estado</th><th>Motivo</th><th>Tarea correctiva</th></tr>
        </thead>
        <tbody>
            <?php foreach ($auditoria['vacios'] as $v): ?>
                <tr>
                    <td><strong><?= h($v['celda']) ?></strong></td>
                    <td><?= h($v['estado']) ?></td>
                    <td><?= h($v['motivo']) ?></td>
                    <td><?= h($v['tarea_correctiva']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2>Informes automáticos de auditoría (Flujo n8n)</h2>
<?php if (!$informes): ?>
    <p class="vacio">Aún no se ha ejecutado el flujo de n8n.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Fecha</th><th>Vacíos detectados</th><th>Resumen ejecutivo (IA)</th></tr>
        </thead>
        <tbody>
            <?php foreach ($informes as $inf): ?>
                <tr>
                    <td><?= h($inf['fecha_generacion']) ?></td>
                    <td><?= (int)$inf['total_vacios'] ?></td>
                    <td style="white-space:pre-line"><?= h($inf['resumen']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php page_footer(); ?>