<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../inc.php';
require_once __DIR__ . '/../Auditor.php';

try {
    $pdo = db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $rawBody = file_get_contents('php://input');
        $data = json_decode($rawBody, true);

        if (!is_array($data) || empty($data['resumen'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Payload JSON inválido o sin resumen'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $expedienteId = (int)($data['expediente_id'] ?? 1);
        $totalVacios = (int)($data['total_vacios'] ?? 0);
        $resumen = trim((string)$data['resumen']);

        // Guarda el resumen recibido en un archivo local o reemplaza esto por tu INSERT/UPDATE en $pdo
        $registro = [
            'fecha' => date('Y-m-d H:i:s'),
            'expediente_id' => $expedienteId,
            'total_vacios' => $totalVacios,
            'resumen' => $resumen,
        ];
        file_put_contents(__DIR__ . '/ultimo_resumen_n8n.json', json_encode($registro, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        echo json_encode([
            'ok' => true,
            'mensaje' => 'Resumen recibido y guardado correctamente',
            'expediente_id' => $expedienteId
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    // Petición GET: ejecuta la auditoría habitual para n8n
    $resultado = Auditor::auditar($pdo, 1);
    echo json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}