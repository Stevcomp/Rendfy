<?php

$caminhoEnv = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
if (is_file($caminhoEnv) && is_readable($caminhoEnv)) {
    foreach (file($caminhoEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linha) {
        $linha = trim($linha);
        if ($linha === '' || $linha[0] === '#' || strpos($linha, '=') === false) {
            continue;
        }

        [$chave, $valor] = explode('=', $linha, 2);
        $chave = trim($chave);
        $valor = trim($valor);
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $chave) || getenv($chave) !== false) {
            continue;
        }

        if (strlen($valor) >= 2 && $valor[0] === $valor[strlen($valor) - 1] && in_array($valor[0], ['"', "'"], true)) {
            $valor = substr($valor, 1, -1);
        }

        putenv($chave . '=' . $valor);
        $_ENV[$chave] = $valor;
    }
}

$host = getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost';
$port = getenv('DB_PORT') !== false ? getenv('DB_PORT') : '3306';
$dbname = getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'Rendify_Calc_Invest';
$usuario = getenv('DB_USER') !== false ? getenv('DB_USER') : 'root';
$senha = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';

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

