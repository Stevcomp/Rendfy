<?php
// Inicia ou retoma a sessão ativa do usuário no servidor
require_once __DIR__ . '/backend/security/sessao.php';
iniciarSessao();
require_once __DIR__ . '/backend/security/csrf.php';

// Bloqueia o acesso se o usuário não estiver autenticado e redireciona para o login
if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header("Location: Index.php");
    exit;
}

// Importa as operações do banco de dados (que agora também trazem a conexão embutida)
require_once __DIR__ . '/backend/database/crud.php';

// Captura e formata o ID do ativo enviado por parâmetro e o ID do usuário conectado
$id = intval($_GET['id'] ?? 0);
$usuario_id = intval($_SESSION['usuario_id']);

// Valida se o ID do ativo é válido, caso contrário retorna ao painel principal
if (!$id) {
    header("Location: Dashboard.php");
    exit;
}

// == Seguro: usa prepared statement para buscar se o ativo pertence ao usuário logado ==
$ativo = read($pdo, 'ativos', "id = ? AND usuario_id = ?", [$id, $usuario_id]);

// Redireciona o usuário ao painel se o ativo não for encontrado ou não pertencer a ele
if (!$ativo) {
    header("Location: Dashboard.php");
    exit;
}

// Lista estática contendo as segmentações e classificações válidas de fundos do sistema
$tipos_fundo = ['Papel', 'Tijolo', 'FOF', 'Agro', 'Híbrido', 'Desenvolvimento', 'Ação', 'BDR', 'ETF', 'Outro'];
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rendfy | Editar ativo</title>
    <link rel="stylesheet" href="frontend/css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="page-style6">
    <header class="main-header">
        <div class="header-container">
            <div class="logo-area">
                <h1><span class="logo-mark" aria-hidden="true">R</span><span class="logo-name">Rendfy</span></h1>
                <p>Bem-vindo, <strong><?php echo htmlspecialchars($_SESSION['nome']); ?></strong></p>
            </div>
            <form action="backend/Logout_cliente.php" method="POST" class="form-logout">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Sair</button>
            </form>
        </div>
    </header>

    <div class="editar-wrapper">
        <div class="editar-container">
            <h2><i class="fas fa-edit"></i> Editar Ativo</h2>
            <p class="subtitulo">Editando: <strong><?php echo strtoupper(htmlspecialchars($ativo['nome'])); ?></strong>
            </p>

            <form action="backend/RecebeEdicao_ativo.php" method="POST" class="form-editar">
                <input type="hidden" name="id" value="<?php echo $ativo['id']; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8'); ?>">

                <div>
                    <label>Nome do Ativo</label>
                    <input type="text" name="nome" value="<?php echo htmlspecialchars($ativo['nome']); ?>" required>
                </div>

                <div>
                    <label>Categoria</label>
                    <select name="categoria" required>
                        <option value="fiis" <?php echo $ativo['categoria'] === 'fiis' ? 'selected' : ''; ?>>FIIs</option>
                        <option value="acao" <?php echo $ativo['categoria'] === 'acao' ? 'selected' : ''; ?>>Ações
                        </option>
                    </select>
                </div>

                <div>
                    <label>Tipo do Fundo</label>
                    <select name="tipo_fundo" required>
                        <?php foreach ($tipos_fundo as $tipo): ?>
                            <option value="<?php echo $tipo; ?>" <?php echo ($ativo['tipo_fundo'] ?? '') === $tipo ? 'selected' : ''; ?>>
                                <?php echo $tipo; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Quantidade de Cotas</label>
                    <input type="number" name="quantidade" value="<?php echo $ativo['quantidade']; ?>" min="1" required>
                </div>

                <div>
                    <label>Valor Total Investido (R$)</label>
                    <input type="number" min="0.0001" step="0.0001" name="vPago" value="<?php echo $ativo['vPago']; ?>" required>
                </div>

                <div>
                    <label>Dividendo por cota ou ação neste mês (R$)</label>
                    <input type="number" step="0.0001" name="vRecebido" value="<?php echo $ativo['vRecebido']; ?>"
                        required>
                </div>

                <div class="botoes-acao">
                    <button type="submit" class="btn-salvar"><i class="fas fa-save"></i> Salvar Alterações</button>
                    <a href="dashboard.php" class="btn-cancelar"><i class="fas fa-times"></i> Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</body>

</html>
