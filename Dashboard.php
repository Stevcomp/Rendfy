<?php
// ── Inicia a sessão para acessar variáveis de sessão do usuário ──
require_once __DIR__ . '/backend/security/sessao.php';
iniciarSessao();
require_once __DIR__ . '/backend/security/csrf.php';

// ── Controle de acesso: redireciona para login se o usuário não estiver autenticado ──
if (!isset($_SESSION['logado']) || $_SESSION['logado'] !== true) {
    header("Location: Index.php");
    exit;
}

// ── Define o fuso horário e calcula a saudação com base na hora atual ──
date_default_timezone_set('America/Sao_Paulo');
$horaAtual = intval(date('H'));

if ($horaAtual >= 5 && $horaAtual < 12) {
    $saudacao = "Bom dia";
} elseif ($horaAtual >= 12 && $horaAtual < 18) {
    $saudacao = "Boa tarde";
} else {
    $saudacao = "Boa noite";
}

// ── Carrega o arquivo de funções CRUD (readAll, create, update, delete) ──
require_once __DIR__ . '/backend/database/crud.php';
require_once __DIR__ . '/backend/domain/calculos_financeiros.php';

// ── Recupera o ID do usuário logado e o filtro de categoria da URL ──
$usuario_id = intval($_SESSION['usuario_id']);
$filtro = $_GET['filtro'] ?? 'todos'; // Padrão: exibe todos os ativos
if (!in_array($filtro, ['todos', 'fiis', 'acao'], true)) {
    $filtro = 'todos';
}

// ── Busca os ativos do usuário conforme o filtro selecionado (FIIs, Ações ou Todos) ──
// Usa prepared statements para evitar SQL Injection
if ($filtro === 'fiis') {
    $estoque = readAll(
        $pdo,
        'ativos',
        "usuario_id = ? AND categoria = ? ORDER BY id DESC",
        [$usuario_id, 'fiis']
    );
} elseif ($filtro === 'acao') {
    $estoque = readAll(
        $pdo,
        'ativos',
        "usuario_id = ? AND categoria = ? ORDER BY id DESC",
        [$usuario_id, 'acao']
    );
} else {
    $estoque = readAll(
        $pdo,
        'ativos',
        "usuario_id = ? ORDER BY id DESC",
        [$usuario_id]
    );
}


// ── Otimização: evita query duplicada.
// Se o filtro for "todos", reutiliza $estoque. Caso contrário, busca todos os ativos
// separadamente para calcular os totais gerais do rodapé (independente do filtro ativo) ──
$todosAtivos = ($filtro === 'todos')
    ? $estoque
    : readAll($pdo, 'ativos', "usuario_id = ? ORDER BY id DESC", [$usuario_id]);

// Calcula os totais da carteira, independentemente do filtro selecionado.
$totalGeralInvestido = 0;
$totalProventosMensais = 0;
$totalFii = 0;
$totalAcoes = 0;
$ativosInadequados = 0;

foreach ($todosAtivos as $item) {
    $indicadores = calcularIndicadoresAtivo($item);
    $totalGeralInvestido += $indicadores['totalInvestido'];
    $totalProventosMensais += $indicadores['rendimentoTotal'];
    if ($item['categoria'] === 'fiis') {
        $totalFii += $indicadores['totalInvestido'];
    } elseif ($item['categoria'] === 'acao') {
        $totalAcoes += $indicadores['totalInvestido'];
    }
    
    if (retornoEhNegativo($indicadores['rendimentoPercentual'])) {
        $ativosInadequados++;
    }
}
$dyCarteira = $totalGeralInvestido > 0
    ? ($totalProventosMensais / $totalGeralInvestido) * 100
    : 0;

?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rendfy | Carteira de investimentos</title>
    <link rel="stylesheet" href="frontend/css/app.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="page-style3 privacy-loading" data-user-id="<?php echo $usuario_id; ?>">

    <header class="main-header">
        <div class="header-container">
            <div class="logo-area">
                <h1><span class="logo-mark" aria-hidden="true">R</span><span class="logo-name">Rendfy</span></h1>
                <h2><?php echo $saudacao . ", " . htmlspecialchars($_SESSION['nome'], ENT_QUOTES, 'UTF-8'); ?>.</h2>
            </div>
            <div class="dashboard-header-actions">
            <button type="button" class="btn-privacidade" id="alternarPrivacidade" aria-pressed="false" aria-label="Ocultar valores financeiros">
                <i class="fas fa-eye-slash" aria-hidden="true"></i><span>Ocultar valores</span>
            </button>
            <a href="Perfil_cliente.php" class="btn-perfil">
                <i class="fas fa-user-circle"></i> Meu Perfil
            </a>
            </div>
        </div>
    </header>

    <main class="content-wrapper">
        <section class="cadastro-container">
            <h2><i class="fas fa-plus-circle"></i> Cadastrar Novo Ativo</h2>
            <?php if (($_GET['erro'] ?? '') === 'ativo'): ?>
                <p class="feedback-erro" role="alert">Confira os campos: informe os valores válidos e um investimento maior que zero.</p>
            <?php endif; ?>
            <form action="backend/RecebeCadastro_ativo.php" method="POST" class="form-cadastro">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="input-grupo">
                    <input type="text" name="nome" placeholder="Nome do ativo" required>
                </div>
                <div class="input-grupo">
                    <select name="categoria" required>
                        <option value="" disabled selected>Categoria</option>
                        <option value="fiis">FIIs</option>
                        <option value="acao">Ações</option>
                    </select>
                </div>
                <div class="input-grupo">
                    <select name="tipo_fundo" required>
                        <option value="" disabled selected>Tipo do Fundo</option>
                        <option value="Papel">Papel</option>
                        <option value="Tijolo">Tijolo</option>
                        <option value="FOF">FOF</option>
                        <option value="Agro">Agro</option>
                        <option value="Híbrido">Híbrido</option>
                        <option value="Desenvolvimento">Desenvolvimento</option>
                        <option value="Ação">Ação</option>
                        <option value="BDR">BDR</option>
                        <option value="ETF">ETF</option>
                        <option value="Outro">Outro</option>
                    </select>
                </div>
                <div class="input-grupo">
                    <input type="number" name="quantidade" placeholder="Quantidade" min="1" required>
                </div>
                <div class="input-grupo">
                    <input type="number" min="0.0001" step="0.0001" name="vPago" placeholder="Total investido (R$)" aria-label="Total investido em reais" required>
                </div>
                <div class="input-grupo">
                    <input type="number" step="0.0001" name="vRecebido" placeholder="Dividendo por cota neste mês (R$)" aria-label="Dividendo por cota neste mês em reais" required>
                </div>
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Salvar</button>
            </form>
        </section>

        <section class="dashboard-resumo" aria-label="Resumo da carteira">
            <article class="dashboard-card">
                <i class="fas fa-wallet" aria-hidden="true"></i>
                <span>Total investido</span>
                <strong>R$ <?php echo number_format($totalGeralInvestido, 2, ',', '.'); ?></strong>
            </article>
            <article class="dashboard-card">
                <i class="fas fa-coins" aria-hidden="true"></i>
                <span>Proventos mensais</span>
                <strong>R$ <?php echo number_format($totalProventosMensais, 2, ',', '.'); ?></strong>
            </article>
            <article class="dashboard-card">
                <i class="fas fa-chart-line" aria-hidden="true"></i>
                <span>Dividend Yield mensal</span>
                <strong><?php echo number_format($dyCarteira, 2, ',', '.'); ?>%</strong>
            </article>
            <article class="dashboard-card">
                <i class="fas fa-layer-group" aria-hidden="true"></i>
                <span>Ativos distintos</span>
                <strong><?php echo count($todosAtivos); ?></strong>
            </article>
        </section>

        <section class="meta-renda" id="metaRenda" aria-labelledby="tituloMetaRenda">
            <div class="meta-renda-conteudo">
                <div class="meta-renda-cabecalho">
                    <div>
                        <p class="meta-sobretitulo"><i class="fas fa-bullseye" aria-hidden="true"></i> Planejamento</p>
                        <h2 id="tituloMetaRenda">Meta mensal de renda passiva</h2>
                    </div>
                    <div class="meta-acoes">
                        <button type="button" id="editarMeta" class="btn-meta">Definir meta</button>
                        <button type="button" id="removerMeta" class="btn-meta btn-meta-secundario" hidden>Remover</button>
                    </div>
                </div>
                <div id="metaSemValor" class="meta-sem-valor">
                    <p>Defina um objetivo mensal e acompanhe seu progresso com os proventos atuais.</p>
                </div>
                <div id="metaDetalhes" hidden>
                    <div class="meta-valores"><strong id="resumoMeta"></strong><span id="porcentagemMeta"></span></div>
                    <div class="meta-barra-fundo" role="progressbar" aria-label="Progresso da meta mensal de renda" aria-valuemin="0" aria-valuemax="100" id="barraMeta">
                        <span id="progressoMeta" class="meta-barra-progresso"></span>
                    </div>
                    <p id="mensagemMeta" class="meta-mensagem" aria-live="polite"></p>
                </div>
                <p class="meta-nota">A meta é salva somente neste dispositivo.</p>
                <p id="erroMeta" class="meta-erro" role="alert" hidden></p>
            </div>
        </section>

        <section class="dashboard-grafico" aria-labelledby="titulo-distribuicao">
            <h2 id="titulo-distribuicao"><i class="fas fa-chart-pie" aria-hidden="true"></i> Distribuição da carteira</h2>
            <?php if ($totalGeralInvestido > 0): ?>
                <div class="grafico-carteira"><canvas id="graficoCarteira" role="img" aria-label="Distribuição do valor investido entre FIIs e ações"></canvas></div>
                <p class="grafico-alternativa">FIIs: R$ <?php echo number_format($totalFii, 2, ',', '.'); ?> · Ações: R$ <?php echo number_format($totalAcoes, 2, ',', '.'); ?></p>
            <?php else: ?>
                <p class="grafico-vazio">Cadastre ativos para visualizar a distribuição da carteira.</p>
            <?php endif; ?>
        </section>

        <div class="nav-filtros-abaixo">
            <a href="Dashboard.php?filtro=todos"
                class="btn-filtro <?php echo $filtro === 'todos' ? 'ativo' : ''; ?>">Todos</a>
            <a href="Dashboard.php?filtro=fiis"
                class="btn-filtro <?php echo $filtro === 'fiis' ? 'ativo' : ''; ?>">FIIs</a>
            <a href="Dashboard.php?filtro=acao"
                class="btn-filtro <?php echo $filtro === 'acao' ? 'ativo' : ''; ?>">Ações</a>
        </div>

        <div class="busca-ativos">
            <label for="buscaAtivos"><i class="fas fa-search" aria-hidden="true"></i> Buscar ativo</label>
            <input type="search" id="buscaAtivos" placeholder="Digite o nome do ativo" autocomplete="off">
            <p id="buscaSemResultado" class="busca-vazia" role="status" hidden>Nenhum ativo encontrado.</p>
        </div>

        <div class="ordenacao-ativos">
            <label for="ordenarAtivos"><i class="fas fa-sort" aria-hidden="true"></i> Ordenar por</label>
            <select id="ordenarAtivos">
                <option value="original">Mais recentes</option>
                <option value="nome-asc">Nome: A a Z</option>
                <option value="nome-desc">Nome: Z a A</option>
                <option value="investido-desc">Maior valor investido</option>
                <option value="investido-asc">Menor valor investido</option>
                <option value="rendimento-desc">Maior rendimento mensal</option>
                <option value="rendimento-asc">Menor rendimento mensal</option>
                <option value="dy-desc">Maior Dividend Yield</option>
                <option value="dy-asc">Menor Dividend Yield</option>
            </select>
        </div>

        <section class="inventario-container" id="listaAtivos">
            <?php if (!empty($estoque)): ?>

                <?php foreach ($estoque as $indiceAtivo => $ativo):
                    // ── Sistema que calcula o DY para facilitar o mesmo calculo em outras páginas ──
                    $indicadores = calcularIndicadoresAtivo($ativo);
                    ?>

                    <div class="ativo-linha-container" data-ordem="<?php echo $indiceAtivo; ?>" data-nome-ativo="<?php echo htmlspecialchars($ativo['nome'], ENT_QUOTES, 'UTF-8'); ?>" data-investido="<?php echo htmlspecialchars((string) $indicadores['totalInvestido'], ENT_QUOTES, 'UTF-8'); ?>" data-rendimento="<?php echo htmlspecialchars((string) $indicadores['rendimentoTotal'], ENT_QUOTES, 'UTF-8'); ?>" data-dy="<?php echo htmlspecialchars((string) $indicadores['rendimentoPercentual'], ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="box-esquerdo-info">
                            <div class="card-acoes">
                                <a href="Editar_ativo.php?id=<?php echo $ativo['id']; ?>" class="btn-acao-edicao btn-editar"
                                    title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="backend/RecebeExclusao_ativo.php" method="POST" onsubmit="return confirm('Excluir este ativo da carteira?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="id" value="<?php echo (int) $ativo['id']; ?>">
                                    <button type="submit" class="btn-acao-edicao btn-excluir" title="Excluir" aria-label="Excluir ativo">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>

                            <div class="produto-info-area">
                                <span
                                    class="produto-categoria"><?php echo strtoupper(htmlspecialchars($ativo['categoria'])); ?></span>
                                <h4 class="produto-nome"><?php echo htmlspecialchars($ativo['nome']); ?></h4>

                                <div class="produto-status">
                                    <?php if (retornoEhNegativo($indicadores['rendimentoPercentual'])): ?>
                                        <span class="status-badge badge-critico">Inadequado</span>
                                    <?php else: ?>
                                        <span class="status-badge badge-adequado">Adequado</span>
                                    <?php endif; ?>
                                </div>

                                <div class="produto-dados">
                                    <div class="dado-item">
                                        <span
                                            class="valor-destaque"><?php echo $ativo['quantidade'] . ' ' . ($ativo['quantidade'] == 1 ? 'Cota' : 'Cotas'); ?></span>
                                    </div>
                                    <div class="dado-item">
                                        <span class="dado-tipo-fundo">
                                            <?php echo htmlspecialchars($ativo['tipo_fundo'] ?? '—'); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="box-direito-rendimentos">
                            <div class="rendimento-dados-grid">
                                <div class="rendimento-item-box">
                                    <span class="rendimento-label">Total Investido</span>
                                    <span class="valor-destaque valor-branco">R$
                                        <?php echo number_format($indicadores['totalInvestido'], 2, ',', '.'); ?></span>
                                </div>

                                <div class="rendimento-item-box">
                                    <span class="rendimento-label">Rendimento Recebido</span>
                                    <span class="valor-destaque <?php echo retornoEhNegativo($indicadores['rendimentoTotal']) ? 'valor-vermelho' : 'valor-verde'; ?>">R$
                                        <?php echo number_format($indicadores['rendimentoTotal'], 2, ',', '.'); ?></span>
                                    <small class="valor-sub">R$
                                        <?php echo number_format($indicadores['rendimentoPorCota'], 2, ',', '.'); ?>/cota</small>
                                </div>

                                <div class="rendimento-item-box">
                                    <span class="rendimento-label">Dividend Yield</span>
                                    <span
                                        class="valor-destaque <?php echo retornoEhNegativo($indicadores['rendimentoPercentual']) ? 'valor-vermelho' : 'valor-verde'; ?>">
                                        <?php echo number_format($indicadores['rendimentoPercentual'], 2, ',', '.') . '%'; ?>
                                    </span>
                                    <small class="valor-sub">Rendimento Mensal</small>
                                </div>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="sem-ativos">Nenhum investimento cadastrado para este filtro.</p>
            <?php endif; ?>
        </section>
    </main>

    <footer class="rodape-status">
        <div class="status-container">
            <span>
                <?php if (empty($estoque)): ?>
                    <i class="fas fa-info-circle icone-neutro"></i>
                    <span class="alerta-neutro">Nenhum ativo cadastrado ainda.</span>
                <?php elseif ($ativosInadequados == 0): ?>
                    <i class="fas fa-check-circle icone-verde"></i>
                    <span class="alerta-verde">Todos os ativos com rendimento adequado!</span>
                <?php else: ?>
                    <i class="fas fa-exclamation-triangle icone-vermelho"></i>
                    <span class="alerta-vermelho">Alerta: <?php echo $ativosInadequados; ?> ativo(s) com rendimento menor ou igual a zero.</span>
                <?php endif; ?>
            </span>
            <div class="status-financeiro">
                <span class="valor-total-label">Total Investido Acumulado</span>
                <span class="valor-total-destaque">R$
                    <?php echo number_format($totalGeralInvestido, 2, ',', '.'); ?></span>
                <a href="Detalhes_financeiros.php" class="btn-ver-detalhes">
                    <i class="fas fa-chart-bar"></i> Ver detalhes
                </a>
            </div>
        </div>
    </footer>

<?php if ($totalGeralInvestido > 0): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    const dadosCarteira = <?php echo json_encode([$totalFii, $totalAcoes], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const graficoCarteira = new Chart(document.getElementById('graficoCarteira'), {
        type: 'doughnut',
        data: { labels: ['FIIs', 'Ações'], datasets: [{ data: dadosCarteira, backgroundColor: ['#8ba8ff', '#43d9a3'], borderColor: '#121a2b', borderWidth: 3 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: {
            legend: { position: 'bottom', labels: { color: '#edf2fc', padding: 18 } },
            tooltip: { callbacks: { label: (context) => document.body.classList.contains('privacy-hidden') ? `${context.label}: R$ ••••••` : `${context.label}: R$ ${context.parsed.toLocaleString('pt-BR', { minimumFractionDigits: 2 })}` } }
        } }
    });
</script>
<?php endif; ?>
<script>
    const campoBusca = document.getElementById('buscaAtivos');
    const seletorOrdenacao = document.getElementById('ordenarAtivos');
    const listaAtivos = document.getElementById('listaAtivos');
    let linhasAtivos = [...document.querySelectorAll('.ativo-linha-container[data-nome-ativo]')];
    const avisoBusca = document.getElementById('buscaSemResultado');
    function aplicarBusca() {
        const termo = campoBusca.value.trim().toLocaleLowerCase('pt-BR');
        let encontrados = 0;
        linhasAtivos.forEach((linha) => {
            const corresponde = linha.dataset.nomeAtivo.toLocaleLowerCase('pt-BR').includes(termo);
            linha.hidden = !corresponde;
            encontrados += corresponde ? 1 : 0;
        });
        avisoBusca.hidden = termo === '' || encontrados > 0;
    }
    campoBusca.addEventListener('input', aplicarBusca);

    seletorOrdenacao.addEventListener('change', () => {
        const [campo, direcao] = seletorOrdenacao.value.split('-');
        const multiplicador = direcao === 'desc' ? -1 : 1;
        linhasAtivos.sort((a, b) => {
            if (campo === 'original') return Number(a.dataset.ordem) - Number(b.dataset.ordem);
            if (campo === 'nome') return a.dataset.nomeAtivo.localeCompare(b.dataset.nomeAtivo, 'pt-BR', { sensitivity: 'base' }) * multiplicador;
            const chave = campo === 'investido' ? 'investido' : campo === 'rendimento' ? 'rendimento' : 'dy';
            return (Number(a.dataset[chave]) - Number(b.dataset[chave])) * multiplicador;
        });
        linhasAtivos.forEach((linha) => listaAtivos.appendChild(linha));
        aplicarBusca();
    });

    const usuarioId = document.body.dataset.userId;
    const chavePrivacidade = `rendfy:privacidade:${usuarioId}`;
    const chaveMeta = `rendfy:meta-mensal:${usuarioId}`;
    const botaoPrivacidade = document.getElementById('alternarPrivacidade');
    const iconePrivacidade = botaoPrivacidade.querySelector('i');
    const textoPrivacidade = botaoPrivacidade.querySelector('span');
    const formatarReais = (valor) => Number(valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    function atualizarPrivacidade(ocultar) {
        document.body.classList.toggle('privacy-hidden', ocultar);
        document.body.classList.remove('privacy-loading');
        botaoPrivacidade.setAttribute('aria-pressed', String(ocultar));
        botaoPrivacidade.setAttribute('aria-label', ocultar ? 'Revelar valores financeiros' : 'Ocultar valores financeiros');
        iconePrivacidade.className = ocultar ? 'fas fa-eye' : 'fas fa-eye-slash';
        textoPrivacidade.textContent = ocultar ? 'Revelar valores' : 'Ocultar valores';
        try { localStorage.setItem(chavePrivacidade, ocultar ? '1' : '0'); } catch (erro) { /* Preferência indisponível neste navegador. */ }
        const valoresFinanceiros = document.querySelectorAll('.dashboard-card strong, .grafico-alternativa, .rendimento-dados-grid .valor-destaque, .rendimento-dados-grid .valor-sub, .valor-total-destaque, #resumoMeta, #porcentagemMeta, #mensagemMeta');
        valoresFinanceiros.forEach((elemento) => {
            if (!elemento.dataset.valorOriginal) elemento.dataset.valorOriginal = elemento.textContent;
            elemento.textContent = ocultar ? 'R$ ••••••' : elemento.dataset.valorOriginal;
        });
        const barraMeta = document.getElementById('barraMeta');
        const progressoMeta = document.getElementById('progressoMeta');
        barraMeta.setAttribute('aria-valuenow', ocultar ? '0' : (barraMeta.dataset.progressoReal || '0'));
        progressoMeta.style.width = ocultar ? '0%' : (barraMeta.dataset.progressoVisual || '0%');
        if (typeof graficoCarteira !== 'undefined') graficoCarteira.update();
    }
    let privacidadeInicial = true;
    try { privacidadeInicial = localStorage.getItem(chavePrivacidade) === '1'; } catch (erro) { /* Mantém os valores visíveis se o navegador bloquear armazenamento. */ }
    atualizarPrivacidade(privacidadeInicial);
    botaoPrivacidade.addEventListener('click', () => atualizarPrivacidade(!document.body.classList.contains('privacy-hidden')));

    const rendimentoMensalAtual = <?php echo json_encode($totalProventosMensais); ?>;
    const metaSemValor = document.getElementById('metaSemValor');
    const metaDetalhes = document.getElementById('metaDetalhes');
    const botaoEditarMeta = document.getElementById('editarMeta');
    const botaoRemoverMeta = document.getElementById('removerMeta');
    const erroMeta = document.getElementById('erroMeta');
    function mostrarMeta(meta) {
        const possuiMeta = Number.isFinite(meta) && meta > 0;
        metaSemValor.hidden = possuiMeta;
        metaDetalhes.hidden = !possuiMeta;
        botaoRemoverMeta.hidden = !possuiMeta;
        botaoEditarMeta.textContent = possuiMeta ? 'Editar meta' : 'Definir meta';
        if (!possuiMeta) {
            document.getElementById('metaRenda').classList.remove('meta-alcancada');
            document.getElementById('progressoMeta').style.width = '0%';
            document.getElementById('barraMeta').setAttribute('aria-valuenow', '0');
            return;
        }
        const progressoReal = Math.max(0, (rendimentoMensalAtual / meta) * 100);
        const progressoVisual = Math.min(100, progressoReal);
        document.getElementById('resumoMeta').textContent = `R$ ${formatarReais(rendimentoMensalAtual)} de R$ ${formatarReais(meta)}`;
        document.getElementById('porcentagemMeta').textContent = `${formatarReais(progressoReal)}% concluído`;
        document.getElementById('progressoMeta').style.width = `${progressoVisual}%`;
        document.getElementById('barraMeta').setAttribute('aria-valuenow', String(Math.round(progressoVisual)));
        document.getElementById('barraMeta').dataset.progressoReal = String(Math.round(progressoVisual));
        document.getElementById('barraMeta').dataset.progressoVisual = `${progressoVisual}%`;
        document.getElementById('mensagemMeta').textContent = progressoReal >= 100 ? 'Meta alcançada! Parabéns pelo resultado deste mês.' : `Faltam R$ ${formatarReais(meta - rendimentoMensalAtual)} para atingir sua meta.`;
        document.getElementById('metaRenda').classList.toggle('meta-alcancada', progressoReal >= 100);
        ['resumoMeta', 'porcentagemMeta', 'mensagemMeta'].forEach((id) => {
            const elemento = document.getElementById(id);
            elemento.dataset.valorOriginal = elemento.textContent;
            if (document.body.classList.contains('privacy-hidden')) elemento.textContent = 'R$ ••••••';
        });
    }
    let metaMensal = null;
    try {
        const metaSalva = localStorage.getItem(chaveMeta);
        if (metaSalva !== null) {
            const valor = Number(metaSalva);
            if (Number.isFinite(valor) && valor > 0) metaMensal = valor;
            else localStorage.removeItem(chaveMeta);
        }
    } catch (erro) { /* Meta permanece disponível durante esta sessão. */ }
    mostrarMeta(metaMensal);
    botaoEditarMeta.addEventListener('click', () => {
        const entrada = window.prompt('Qual é sua meta mensal de renda passiva (R$)?', metaMensal ?? '');
        if (entrada === null) return;
        const normalizada = entrada.trim().replace(/\s/g, '').replace(/\./g, '').replace(',', '.');
        const valor = Number(normalizada);
        if (normalizada === '' || !Number.isFinite(valor) || valor <= 0) {
            erroMeta.textContent = 'Informe um valor válido maior que zero.';
            erroMeta.hidden = false;
            return;
        }
        erroMeta.hidden = true;
        metaMensal = valor;
        try { localStorage.setItem(chaveMeta, String(valor)); } catch (erro) { /* A meta continua ativa nesta sessão. */ }
        mostrarMeta(metaMensal);
    });
    botaoRemoverMeta.addEventListener('click', () => {
        try { localStorage.removeItem(chaveMeta); } catch (erro) { /* Atualiza a tela mesmo sem armazenamento. */ }
        metaMensal = null;
        erroMeta.hidden = true;
        mostrarMeta(metaMensal);
    });
</script>
</body>

</html>
