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

// Avalia se a requisição atual foi enviada utilizando o método seguro POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Solicitação inválida. Atualize a página e tente novamente.');
    }

    // Importa as operações do banco de dados (que agora também trazem a conexão embutida)
    require_once __DIR__ . '/database/crud.php';
    require_once __DIR__ . '/domain/validacoes.php';

    // Captura e forma o ID do usuário conectado com segurança
    $usuario_id = intval($_SESSION['usuario_id']);

    // Captura e limpa os espaços em branco das entradas textuais do formulário
    $dadosAtivo = validarDadosAtivo($_POST);

    // Valida se todos os parâmetros obrigatórios foram devidamente preenchidos pelo usuário
    if ($dadosAtivo !== null && $usuario_id > 0) {

        // Monta o mapa de dados com as informações do novo ativo financeiro
        $novoAtivo = [
            'usuario_id' => $usuario_id,
            'nome' => $dadosAtivo['nome'],
            'categoria' => $dadosAtivo['categoria'],
            'tipo_fundo' => $dadosAtivo['tipo_fundo'],
            'quantidade' => $dadosAtivo['quantidade'],
            'vPago' => $dadosAtivo['vPago'],
            'vRecebido' => $dadosAtivo['vRecebido'],
        ];

        // Executa a instrução de inserção do registro do ativo na tabela correspondente
        create($pdo, 'ativos', $novoAtivo);
    } else {
        header('Location: ../Dashboard.php?erro=ativo');
        exit;
    }
}

// Redireciona o usuário de volta para o painel principal de investimentos
header("Location: ../Dashboard.php");
exit;
