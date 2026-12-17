<?php

$caminhoEnv = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
$config = is_file($caminhoEnv) ? parse_ini_file($caminhoEnv, false, INI_SCANNER_RAW) : [];
$config = $config ?: [];

$host = $config['DB_HOST'] ?? 'localhost';
$port = $config['DB_PORT'] ?? '3306';
$dbname = $config['DB_NAME'] ?? 'Rendify_Calc_Invest';
$usuario = $config['DB_USER'] ?? 'root';
$senha = $config['DB_PASSWORD'] ?? '';

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $usuario,
        $senha,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $erro) {
    error_log('[Rendfy] Falha ao conectar ao banco de dados: ' . $erro->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados. Confira as variáveis locais de configuração.');
}

