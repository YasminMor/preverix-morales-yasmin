<?php
declare(strict_types=1);

/** Lee .env (fuera del repositorio) y crea la conexion PDO. No hay claves en el codigo. */
function cargar_env(): array
{
    static $env = null;
    if ($env !== null) { return $env; }
    $env = [];
    $ruta = __DIR__ . '/../../.env';
    if (is_file($ruta)) {
        foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
            $l = trim($l);
            if ($l === '' || $l[0] === '#' || !str_contains($l, '=')) { continue; }
            [$k, $v] = explode('=', $l, 2);
            $env[trim($k)] = trim($v);
        }
    }
    return $env;
}

function env(string $k, string $def = ''): string
{
    return cargar_env()[$k] ?? $def;
}

function pdo(): PDO
{
    return new PDO(
        'mysql:host=' . env('DB_HOST', '127.0.0.1') . ';dbname=' . env('DB_NAME', 'preverix') . ';charset=utf8mb4',
        env('DB_USER', 'root'), env('DB_PASS', ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
}
