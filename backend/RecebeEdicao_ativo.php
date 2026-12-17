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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarTokenCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Solicitação inválida. Atualize a página e tente novamente.');
    }

    // Importa as operações do banco de dados (que agora também trazem a conexão embutida)
    require_once __DIR__ . '/database/crud.php';
    require_once __DIR__ . '/domain/validacoes.php';

    // Captura e forma o ID do usuário conectado com segurança
    $usuario_id = intval($_SESSION['usuario_id']);
    // Captura e força a conversão do ID do ativo que está sendo modificado
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;

    // Captura e limpa os espaços em branco das entradas textuais do formulário
    $dadosAtivo = validarDadosAtivo($_POST);

    // Valida se os identificadores numéricos e as strings obrigatórias não estão vazios
    if ($id && $dadosAtivo !== null) {

        // Monta o mapa estruturado com os dados atualizados do papel financeiro
        $dadosAtualizados = [
            'nome' => $dadosAtivo['nome'],
            'categoria' => $dadosAtivo['categoria'],
            'tipo_fundo' => $dadosAtivo['tipo_fundo'],
            'quantidade' => $dadosAtivo['quantidade'],
            'vPago' => $dadosAtivo['vPago'],
            'vRecebido' => $dadosAtivo['vRecebido'],
        ];

        // == Seguro: Executa a atualização usando prepared statement validando o ID do ativo e o ID do dono ==
        update($pdo, 'ativos', $dadosAtualizados, "id = ? AND usuario_id = ?", [$id, $usuario_id]);
    } else {
        header('Location: ../Dashboard.php?erro=ativo');
        exit;
    }
}

// Redireciona o fluxo do navegador de volta para o painel principal de investimentos
header("Location: ../Dashboard.php");
exit;
