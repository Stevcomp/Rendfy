<?php
// Inicia ou retoma a sessão ativa do usuário no servidor
require_once __DIR__ . '/security/sessao.php';
iniciarSessaoSegura();
require_once __DIR__ . '/security/csrf.php';

// Bloqueia o acesso se o usuário não estiver autenticado e redireciona para o login
if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header("Location: ../Index.php");
    exit;
}

// Importa as operações do banco de dados (que agora também trazem a conexão embutida)
require_once __DIR__ . '/database/crud.php';
// Captura e forma o ID do usuário conectado com segurança
$usuario_id = intval($_SESSION['usuario_id']);

// Garante que o script só processe requisições via POST contendo arquivos anexados
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto'])) {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Solicitação inválida. Atualize a página e tente novamente.');
    }
    // Aloca os metadados do arquivo enviado em uma variável local de controle
    $arquivo = $_FILES['foto'];
    if (!is_array($arquivo)) {
        header('Location: ../Perfil_cliente.php?erro=foto');
        exit;
    }

    $tiposPermitidos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $caminhoTemporario = $arquivo['tmp_name'] ?? null;
    $mime = ($arquivo['error'] ?? null) === UPLOAD_ERR_OK
        && is_string($caminhoTemporario)
        && is_uploaded_file($caminhoTemporario)
        ? (new finfo(FILEINFO_MIME_TYPE))->file($caminhoTemporario)
        : '';

    if (
        isset($tiposPermitidos[$mime])
        && is_numeric($arquivo['size'] ?? null)
        && (int) $arquivo['size'] <= 3 * 1024 * 1024
        && getimagesize($caminhoTemporario) !== false
    ) {
        $extensao = $tiposPermitidos[$mime];

        // Verifica a existência do diretório de uploads e cria-o caso necessário
        $pastaUploads = __DIR__ . '/../uploads';
        if (!is_dir($pastaUploads)) {
            mkdir($pastaUploads, 0755, true);
        }

        // Gera uma nomenclatura única e segura combinando o ID do usuário e um hash temporal
        $novoNome = 'foto_usuario_' . $usuario_id . '_' . bin2hex(random_bytes(16)) . '.' . $extensao;
        // Estrutura o caminho físico final onde o arquivo de imagem será hospedado
        $destino = $pastaUploads . DIRECTORY_SEPARATOR . $novoNome;

        // Tenta transferir o arquivo temporário do servidor para a pasta definitiva de destino
        if (move_uploaded_file($arquivo['tmp_name'], $destino)) {

            // == Seguro: prepared statements para buscar os dados de perfil do usuário logado ==
            $antigo = read($pdo, 'usuarios', "id = ?", [$usuario_id]);
            // Remove fisicamente do disco a foto de perfil anterior para evitar acúmulo de arquivos obsoletos
            $fotoAnterior = $antigo ? basename((string) $antigo['foto_perfil']) : '';
            if ($fotoAnterior !== '' && file_exists($pastaUploads . DIRECTORY_SEPARATOR . $fotoAnterior)) {
                unlink($pastaUploads . DIRECTORY_SEPARATOR . $fotoAnterior);
            }

            // == Seguro: Atualiza o registro do usuário com a nova foto usando prepared statement ==
            update($pdo, 'usuarios', ['foto_perfil' => $novoNome], "id = ?", [$usuario_id]);
        }
    }
}

// Redireciona o fluxo de navegação do usuário de volta para a página de perfil atualizada
header("Location: ../Perfil_cliente.php");
exit;
