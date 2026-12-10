<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../inc.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido. Use POST.']);
    exit;
}

try {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $resumen = trim((string)($data['resumen'] ?? ''));
    $totalVacios = (int)($data['total_vacios'] ?? 0);

    if ($resumen === '') {
        http_response_code(400);
        echo json_encode(['error' => 'El campo resumen es obligatorio.']);
        exit;
    }
    if (mb_strlen($resumen) > 1000) {
        http_response_code(400);
        echo json_encode(['error' => 'El resumen excede el límite de 1000 caracteres.']);
        exit;
    }

    $pdo = db();
    $st = $pdo->prepare("INSERT INTO informe_auditoria (resumen, total_vacios) VALUES (?, ?)");
    $st->execute([$resumen, $totalVacios]);

    echo json_encode([
        'ok' => true,
        'id' => (int)$pdo->lastInsertId(),
        'mensaje' => 'Informe guardado correctamente como dato.',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}