<?php
declare(strict_types=1);

// Valores aceptados: coinciden con los ENUM de database/schema.sql (INV-5).
const ESTADOS = [
    'confirmado_cliente' => 'Confirmado por el cliente',
    'publicado_oficial'  => 'Publicado en fuente oficial',
    'corroborado'        => 'Corroborado por fuentes independientes',
    'fuente_unica'       => 'Fuente única',
    'sugerido'           => 'Sugerido por PREVERIX',
    'sin_hallazgos'      => 'Sin hallazgos a la fecha',
    'en_conflicto'       => 'En conflicto',
];
const VIGENCIAS = [
    'vigente_con_evidencia' => 'Vigente con evidencia',
    'vigencia_pendiente'    => 'Vigencia pendiente',
    'desactualizada'        => 'Desactualizada',
];
const FAMILIAS = ['Compras de bienes', 'Materiales y almacenes', 'Usuario técnico'];
const NIVELES  = ['Gerencia', 'Jefatura / Superintendencia', 'Profesional'];
const SEDES = [
    'corporativa'     => 'Corporativa',
    'operativa'       => 'Operativa',
    'no_especificada' => 'No especificada',
];

// Conexión PDO. Las credenciales viven en app/config.php (fuera del repositorio).
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $archivo = __DIR__ . '/config.php';
        if (!is_file($archivo)) {
            http_response_code(500);
            exit('Falta app/config.php. Copie app/config.example.php como app/config.php y ajuste las credenciales.');
        }
        $c = require $archivo;
        try {
            $pdo = new PDO(
                "mysql:host={$c['host']};dbname={$c['dbname']};charset={$c['charset']}",
                $c['user'],
                $c['pass'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            exit('No se pudo conectar a la base de datos. Revise XAMPP (MySQL encendido), que haya importado database/schema.sql y database/seed.sql, y las credenciales de app/config.php.');
        }
    }
    return $pdo;
}

function h($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post(string $clave): string
{
    $v = $_POST[$clave] ?? '';
    return is_string($v) ? trim($v) : '';
}

function consulta(string $clave): string
{
    $v = $_GET[$clave] ?? '';
    return is_string($v) ? trim($v) : '';
}

function etiqueta_atributo(string $a): string
{
    return str_replace('_', ' ', $a);
}

function badge_estado(string $codigo): string
{
    $texto = ESTADOS[$codigo] ?? $codigo;
    return '<span class="badge est-' . h($codigo) . '">' . h($texto) . '</span>';
}

function badge_vigencia(string $codigo): string
{
    $texto = VIGENCIAS[$codigo] ?? $codigo;
    return '<span class="badge vig-' . h($codigo) . '">' . h($texto) . '</span>';
}

// Los registros con código DEMO- se muestran siempre con la etiqueta «Simulado».
function badge_simulado(?string $demo): string
{
    if ($demo === null || $demo === '') {
        return '';
    }
    return '<span class="badge simulado">Simulado</span> <code class="demo">' . h($demo) . '</code>';
}

function enlace(string $destino): string
{
    if (preg_match('~^https?://~i', $destino)) {
        return '<a href="' . h($destino) . '" target="_blank" rel="noopener noreferrer">' . h($destino) . '</a>';
    }
    return h($destino);
}

function fecha_o_guion(?string $f): string
{
    return ($f === null || $f === '') ? '—' : h($f);
}

// Regla de vigencia (R-06): sin fecha del dato, o con más de 12 meses, queda «pendiente».
function vigencia_auto(?string $fechaDato): string
{
    if ($fechaDato === null || $fechaDato === '') {
        return 'vigencia_pendiente';
    }
    $limite = (new DateTime('today'))->modify('-12 months');
    return (new DateTime($fechaDato)) >= $limite ? 'vigente_con_evidencia' : 'vigencia_pendiente';
}

function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function page_header(string $titulo, string $activo = ''): void
{
    $menu = [
        'p1'     => ['index.php', 'P1 · Ficha'],
        'p2'     => ['directorio.php', 'P2 · Directorio'],
        'p3'     => ['detalle.php', 'P3 · Detalle'],
        'p4'     => ['afirmacion.php', 'P4 · Afirmación'],
        'mapa'   => ['mapa.php', 'P5 · Mapa y Auditoría'],
        'plan'   => ['plan_r01.php', 'P6 · Plan R01'],
        'report' => ['reporte_r01.php', 'P7 · Reporte PDF'],
    ];
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($titulo) . ' · PREVERIX</title>';
    echo '<link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<header class="barra"><strong>PREVERIX</strong><nav>';
    foreach ($menu as $clave => [$url, $texto]) {
        $cls = $clave === $activo ? ' class="activo"' : '';
        echo '<a href="' . h($url) . '"' . $cls . '>' . h($texto) . '</a>';
    }
    echo '</nav></header><main>';
}

function page_footer(): void
{
    echo '</main><footer class="pie">PREVERIX · Día 5 · Agentes y Orquestación · UNDC</footer></body></html>';
}

// Condición SQL para filtrar afirmaciones por estado y vigencia. Agrega parámetros con nombre.
function filtro_afirmaciones(array $f, array &$params, string $alias = 'a'): string
{
    $sql = '';
    if (($f['estado'] ?? '') !== '') {
        $sql .= " AND $alias.estado_evidencia = :estado";
        $params[':estado'] = $f['estado'];
    }
    if (($f['vigencia'] ?? '') !== '') {
        $sql .= " AND $alias.vigencia = :vigencia";
        $params[':vigencia'] = $f['vigencia'];
    }
    return $sql;
}

function afirmaciones_vigentes(PDO $pdo, string $tipo, int $id, array $f): array
{
    $params = [':tipo' => $tipo, ':sid' => $id];
    $extra = filtro_afirmaciones($f, $params, 'a');
    $st = $pdo->prepare(
        "SELECT a.* FROM afirmacion a
         WHERE a.sujeto_tipo = :tipo AND a.sujeto_id = :sid AND a.es_historico = 0$extra
         ORDER BY a.atributo"
    );
    $st->execute($params);
    return $st->fetchAll();
}

// Lista compacta de afirmaciones con su estado y vigencia (se usa en P2).
function render_afirmaciones_compactas(array $filas): void
{
    if (!$filas) {
        echo '<p class="vacio">Sin afirmaciones para este filtro.</p>';
        return;
    }
    echo '<ul class="afirmaciones">';
    foreach ($filas as $a) {
        $cls = $a['estado_evidencia'] === 'sugerido' ? ' class="sugerido"' : '';
        echo '<li' . $cls . '><span class="attr">' . h(etiqueta_atributo($a['atributo'])) . ':</span> ';
        echo h($a['valor']) . ' ' . badge_estado($a['estado_evidencia']) . ' ' . badge_vigencia($a['vigencia']);
        if ((int)$a['version'] > 1) {
            echo ' <span class="version">v' . (int)$a['version'] . '</span>';
        }
        echo '</li>';
    }
    echo '</ul>';
}