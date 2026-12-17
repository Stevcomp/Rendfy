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
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validarTokenCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Solicitação inválida. Atualize a página e tente novamente.');
}

// Importa as operações do banco de dados (que agora também trazem a conexão embutida)
require_once __DIR__ . '/database/crud.php';

// Captura e forma o ID do usuário conectado com segurança
$usuario_id = intval($_SESSION['usuario_id']);

// Bloco de controle para tratamento de exceções durante a remoção de dados
try {
    // Remove explicitamente os ativos vinculados à conta para evitar registros órfãos
    delete($pdo, 'ativos', "usuario_id = ?", [$usuario_id]);
    // Executa a exclusão definitiva do perfil do usuário na tabela principal
    delete($pdo, 'usuarios', "id = ?", [$usuario_id]);

    // Limpa todas as variáveis salvas e encerra a sessão atual do sistema
    session_destroy();

    // Redireciona o usuário para a página inicial com um gatilho de sucesso na URL
    header("Location: ../Index.php?conta_excluida=1");
    exit;

    // Captura falhas de comunicação ou restrições geradas pelo banco de dados
} catch (PDOException $e) {
    error_log('[Rendfy] Falha ao excluir conta: ' . $e->getMessage());
    // Redireciona de volta ao perfil exibindo uma sinalização de falha no banco
    header("Location: ../Perfil_cliente.php?erro=banco");
    exit;
}
