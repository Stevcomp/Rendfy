<?php require_once __DIR__ . '/backend/security/csrf.php'; ?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rendify | Calculadora de Rendimento - Criar Login</title>
    <link rel="stylesheet" href="frontend/css/app.css">
    <link rel="icon" type="image/png" href="./Imagens/Icone.png">
</head>

<body class="page-style2">

    <?php include 'Header.php' ?>
    <!-- Inclui o cabeçalho reutilizável do sistema -->

    <?php
    // Verifica erro de cadastro duplicado via parâmetro da URL
    if (isset($_GET['erro']) && $_GET['erro'] === 'cpf_contato_existente') {
        echo "
        <script>
            // Exibe alerta e redireciona para a tela inicial
            alert('Esta conta já está cadastrada');
            window.location.href = 'Index.php';
        </script>
        ";
    }
    ?>

    <div class="container">

        <div class="box">
            <h1>Crie sua Conta Para Acessar Nosso Sistema</h1>

            <?php if (($_GET['erro'] ?? '') === 'dados_invalidos'): ?>
                <p class="feedback-erro" role="alert">Informe um nome, e-mail e CPF válidos e uma senha com pelo menos 8 caracteres.</p>
            <?php endif; ?>

            <form method="POST" action="backend/RecebeNovoCadastro_cliente.php" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8'); ?>">
                <!-- Envia os dados do cadastro para o backend -->

                <input type="text" placeholder="Nome Completo" name="nome_cliente" required>
                <input type="text" placeholder="E-mail" name="contato" required>

                <!-- Garante que o CPF aceite apenas números -->
                <input type="text" placeholder="CPF (apenas números)" name="cpf" maxlength="11"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '');" required>

                <input type="password" placeholder="Senha" name="senha" required>

                <button type="submit">Criar Conta</button>
            </form>

        </div>

    </div>

</body>

</html>
