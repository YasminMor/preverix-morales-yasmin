<?php
declare(strict_types=1);
require_once __DIR__ . '/inc.php';

$pdo = db();
$error = null;
$mensaje = null;
$planValidado = null;
$jsonCrudo = $_POST['json_plan'] ?? '';

function validar_plan_r01(string $raw): array
{
    $rawLimpio = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($raw));
    $data = json_decode($rawLimpio, true);

    if (!is_array($data)) {
        throw new RuntimeException('El texto ingresado no es un JSON válido.');
    }
    if (!isset($data['plan_r01']) || !is_array($data['plan_r01'])) {
        throw new RuntimeException('Falta el arreglo obligatorio "plan_r01".');
    }
    $total = count($data['plan_r01']);
    if ($total < 5 || $total > 8) {
        throw new RuntimeException("El plan debe tener entre 5 y 8 pasos (recibidos: {$total}).");
    }
    if (!isset($data['vacios_que_limitan_el_plan']) || !is_array($data['vacios_que_limitan_el_plan'])) {
        throw new RuntimeException('Falta el campo "vacios_que_limitan_el_plan".');
    }
    if (empty($data['advertencia'])) {
        throw new RuntimeException('Falta el campo obligatorio "advertencia".');
    }

    $pertinenciasValidas = ['alta', 'media', 'baja'];
    $confianzasValidas = array_keys(ESTADOS); // confirmado_cliente, publicado_oficial, etc.

    foreach ($data['plan_r01'] as $idx => $p) {
        $num = $idx + 1;
        if (empty($p['accion']) || empty($p['cargo_o_canal'])) {
            throw new RuntimeException("Paso {$num}: faltan 'accion' o 'cargo_o_canal'.");
        }
        // Regla: pertinencia y confianza separadas y con valores válidos
        $pert = mb_strtolower((string)($p['pertinencia'] ?? ''));
        if (!in_array($pert, $pertinenciasValidas, true)) {
            throw new RuntimeException("Paso {$num}: 'pertinencia' debe ser alta, media o baja.");
        }
        $conf = (string)($p['confianza'] ?? '');
        if (!in_array($conf, $confianzasValidas, true)) {
            throw new RuntimeException("Paso {$num}: 'confianza' ('{$conf}') debe corresponder a un estado_evidencia válido, separado de pertinencia.");
        }
        // Regla: citas obligatorias
        if (empty($p['afirmaciones_citadas']) || !is_array($p['afirmaciones_citadas'])) {
            throw new RuntimeException("Paso {$num}: propuesta rechazada porque no cita ninguna afirmación o cargo.");
        }
        if (!isset($p['es_verificacion']) || !is_bool($p['es_verificacion'])) {
            throw new RuntimeException("Paso {$num}: falta el booleano 'es_verificacion'.");
        }
        if (!isset($p['simulado']) || !is_bool($p['simulado'])) {
            throw new RuntimeException("Paso {$num}: falta el booleano 'simulado'.");
        }
    }

    return $data;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accionForm = $_POST['accion_form'] ?? 'validar';
    try {
        $planValidado = validar_plan_r01($jsonCrudo);

        if ($accionForm === 'aceptar') {
            $pdo->beginTransaction();

            // 1. Guardar plan en plan_r01
            $insPlan = $pdo->prepare(
                "INSERT INTO plan_r01 (expediente_id, plan_json, vacios_json, advertencia) VALUES (1, ?, ?, ?)"
            );
            $insPlan->execute([
                json_encode($planValidado['plan_r01'], JSON_UNESCAPED_UNICODE),
                json_encode($planValidado['vacios_que_limitan_el_plan'], JSON_UNESCAPED_UNICODE),
                $planValidado['advertencia'],
            ]);

            // 2. Guardar cada paso como acción pendiente en la tabla accion
            $insAccion = $pdo->prepare(
                "INSERT INTO accion (expediente_id, cargo_id, paso, responsable, canal, estado)
                 VALUES (1, ?, ?, 'Equipo Comercial', ?, 'pendiente')"
            );
            $stCargo = $pdo->prepare("SELECT id FROM cargo WHERE identificador_demo = ? LIMIT 1");

            foreach ($planValidado['plan_r01'] as $p) {
                $stCargo->execute([$p['cargo_o_canal']]);
                $cargoId = $stCargo->fetchColumn() ?: null;
                $prefijo = $p['es_verificacion'] ? '[VERIFICAR] ' : '';
                $textoPaso = mb_substr($prefijo . $p['accion'], 0, 200);
                $canal = mb_substr((string)$p['cargo_o_canal'], 0, 200);

                $insAccion->execute([$cargoId, $textoPaso, $canal]);
            }

            $pdo->commit();
            $mensaje = 'Plan R01 aceptado. Se guardaron ' . count($planValidado['plan_r01']) . ' acciones con estado pendiente. Ya puedes ver el Reporte PDF.';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

page_header('Importar y Validar Plan R01', 'plan');
?>
<h1>P6 · Importar y Validar Plan R01 (Ruta B)</h1>
<p>Pega el JSON generado por el Agente Estratega en Visual Studio Code. El código valida citas, separación de pertinencia/confianza y cantidad de pasos antes de permitir guardarlo.</p>

<?php if ($error): ?>
    <div class="tarjeta" style="background:#fee2e2;border-color:#dc2626;color:#991b1b">
        <strong>Plan rechazado por validación en código:</strong> <?= h($error) ?>
    </div>
<?php endif; ?>

<?php if ($mensaje): ?>
    <div class="tarjeta" style="background:#dcfce7;border-color:#16a34a;color:#166534">
        <strong>Éxito:</strong> <?= h($mensaje) ?> — <a href="reporte_r01.php"><strong>Ir al Reporte R01 exportable →</strong></a>
    </div>
<?php endif; ?>

<form method="post" class="tarjeta">
    <label for="json_plan"><strong>JSON del Plan R01 propuesto por el agente:</strong></label>
    <textarea id="json_plan" name="json_plan" rows="12" style="width:100%;font-family:monospace" required><?= h($jsonCrudo) ?></textarea>
    <div style="margin-top:.8rem">
        <button type="submit" name="accion_form" value="validar">1. Validar JSON</button>
        <?php if ($planValidado): ?>
            <button type="submit" name="accion_form" value="aceptar" style="background:#16a34a;color:#fff;margin-left:.5rem">2. Aceptar plan y guardar acciones</button>
        <?php endif; ?>
    </div>
</form>

<?php if ($planValidado): ?>
    <h2>Vista previa validada (<?= count($planValidado['plan_r01']) ?> pasos)</h2>
    <table>
        <thead>
            <tr>
                <th>Paso</th>
                <th>Acción</th>
                <th>Cargo / Canal</th>
                <th>Pertinencia</th>
                <th>Confianza (Evidencia)</th>
                <th>Citas</th>
                <th>Tipo</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($planValidado['plan_r01'] as $p): ?>
                <tr>
                    <td><?= (int)$p['paso'] ?></td>
                    <td><?= h($p['accion']) ?> <?= $p['simulado'] ? '<span class="badge simulado">Simulado</span>' : '' ?></td>
                    <td><code><?= h($p['cargo_o_canal']) ?></code></td>
                    <td><strong><?= h($p['pertinencia']) ?></strong></td>
                    <td><?= badge_estado($p['confianza']) ?></td>
                    <td><code><?= h(implode(', ', $p['afirmaciones_citadas'])) ?></code></td>
                    <td><?= $p['es_verificacion'] ? 'Verificación' : 'Contacto oficial' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p><strong>Advertencia:</strong> <?= h($planValidado['advertencia']) ?></p>
<?php endif; ?>

<?php page_footer(); ?>