(() => {
  'use strict';

  const STORAGE_KEY = 'rendfy-demo-v1';
  const INITIAL_GOAL = 250;
  const INITIAL_ASSETS = [
    { id: 'demo-1', name: 'HGLG11', category: 'fiis', type: 'Tijolo', quantity: 12, invested: 2100, dividend: 0.9 },
    { id: 'demo-2', name: 'MXRF11', category: 'fiis', type: 'Papel', quantity: 150, invested: 1500, dividend: 0.1 },
    { id: 'demo-3', name: 'KNRI11', category: 'fiis', type: 'Híbrido', quantity: 10, invested: 1500, dividend: 1 },
    { id: 'demo-4', name: 'VISC11', category: 'fiis', type: 'Tijolo', quantity: 8, invested: 900, dividend: 0.75 },
    { id: 'demo-5', name: 'ITUB4', category: 'acao', type: 'Ação', quantity: 40, invested: 1200, dividend: 0.25 },
    { id: 'demo-6', name: 'BBAS3', category: 'acao', type: 'Ação', quantity: 25, invested: 1100, dividend: 0.4 },
    { id: 'demo-7', name: 'PETR4', category: 'acao', type: 'Ação', quantity: 35, invested: 1400, dividend: 0.8 },
    { id: 'demo-8', name: 'B3SA3', category: 'acao', type: 'Ação', quantity: 60, invested: 800, dividend: 0.1 },
    { id: 'demo-9', name: 'TAEE11', category: 'acao', type: 'Ação', quantity: 20, invested: 700, dividend: 0.4 },
    { id: 'demo-10', name: 'EGIE3', category: 'acao', type: 'Ação', quantity: 15, invested: 900, dividend: 0.45 },
  ];

  const cloneInitial = () => JSON.parse(JSON.stringify(INITIAL_ASSETS));
  const state = loadState();
  let activeFilter = 'todos';
  let privateMode = state.privacy === true;
  let chart = null;
  let toastTimer;

  function loadState() {
    try {
      const saved = sessionStorage.getItem(STORAGE_KEY);
      if (!saved) return { assets: cloneInitial(), goal: INITIAL_GOAL };
      const parsed = JSON.parse(saved);
      if (!Array.isArray(parsed.assets) || !Number.isFinite(parsed.goal) || parsed.goal < 0) throw new Error('Estado inválido');
      return parsed;
    } catch (error) {
      return { assets: cloneInitial(), goal: INITIAL_GOAL };
    }
  }

  function saveState() {
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify({ assets: state.assets, goal: state.goal, privacy: privateMode }));
    } catch (error) {
      showToast('O navegador não permitiu salvar as alterações nesta sessão.');
    }
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]);
  }

  function money(value) {
    return Number(value).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  }

  function number(value) {
    return Number(value).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function metrics(asset) {
    const invested = Number(asset.invested) || 0;
    const income = (Number(asset.quantity) || 0) * (Number(asset.dividend) || 0);
    return { invested, income, yield: invested > 0 ? income / invested * 100 : 0 };
  }

  function totals() {
    return state.assets.reduce((sum, asset) => {
      const value = metrics(asset);
      sum.invested += value.invested;
      sum.income += value.income;
      return sum;
    }, { invested: 0, income: 0 });
  }

  function setPrivateText(element, value) {
    element.dataset.actual = value;
    element.textContent = privateMode ? 'R$ ••••••' : value;
    element.classList.toggle('privacy-sensitive', privateMode);
  }

  function render() {
    const sum = totals();
    const portfolioYield = sum.invested > 0 ? sum.income / sum.invested * 100 : 0;
    setPrivateText(document.getElementById('totalInvested'), money(sum.invested));
    setPrivateText(document.getElementById('monthlyIncome'), money(sum.income));
    document.getElementById('portfolioYield').textContent = privateMode ? '••••••' : `${number(portfolioYield)}%`;
    document.getElementById('portfolioYield').classList.toggle('privacy-sensitive', privateMode);
    document.getElementById('assetCount').textContent = String(state.assets.length);
    document.getElementById('portfolioStatus').innerHTML = state.assets.length === 0
      ? '<i class="fas fa-info-circle icone-neutro" aria-hidden="true"></i> <span class="alerta-neutro">Nenhum ativo na carteira demonstrativa.</span>'
      : state.assets.filter((asset) => metrics(asset).yield < 1).length === 0
        ? '<i class="fas fa-check-circle icone-verde" aria-hidden="true"></i> <span class="alerta-verde">Todos os ativos têm DY de 1% ou mais.</span>'
        : `<i class="fas fa-exclamation-triangle icone-vermelho" aria-hidden="true"></i> <span class="alerta-vermelho">${state.assets.filter((asset) => metrics(asset).yield < 1).length} ativo(s) com Dividend Yield abaixo de 1%.</span>`;
    renderGoal(sum.income);
    renderChart();
    renderAssets();
    renderDetails(sum, portfolioYield);
    applyPrivateMode();
  }

  function renderGoal(income) {
    const host = document.getElementById('goalContent');
    const goalCard = document.getElementById('goalCard');
    const removeButton = document.getElementById('removeGoalButton');
    if (!(state.goal > 0)) {
      goalCard.classList.remove('goal-reached');
      removeButton.hidden = true;
      host.innerHTML = '<p class="goal-message">Defina um objetivo mensal e acompanhe seu progresso com os proventos atuais.</p>';
      return;
    }
    removeButton.hidden = false;
    const exact = income / state.goal * 100;
    const visual = Math.min(100, Math.max(0, exact));
    const achieved = exact >= 100;
    goalCard.classList.toggle('goal-reached', achieved);
    host.innerHTML = `<div class="goal-values meta-private"><strong>${money(income)} de ${money(state.goal)}</strong><span>${number(exact)}% concluído</span></div><div class="goal-progress" role="progressbar" aria-label="Progresso da meta mensal" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${Math.round(visual)}"><span style="width:${visual}%"></span></div><p class="goal-message meta-private">${achieved ? 'Meta alcançada! Parabéns pelo resultado deste mês.' : `Faltam ${money(state.goal - income)} para atingir sua meta.`}</p>`;
  }

  function categoryTotals() {
    return state.assets.reduce((groups, asset) => {
      groups[asset.category] += metrics(asset).invested;
      return groups;
    }, { fiis: 0, acao: 0 });
  }

  function renderChart() {
    const groups = categoryTotals();
    const values = [groups.fiis, groups.acao];
    if (window.Chart) {
      const context = document.getElementById('portfolioChart').getContext('2d');
      if (!chart) {
        chart = new Chart(context, {
          type: 'doughnut',
          data: { labels: ['FIIs', 'Ações'], datasets: [{ data: values, backgroundColor: ['#8ba8ff', '#43d9a3'], borderColor: '#121a2b', borderWidth: 3 }] },
          options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: (item) => privateMode ? `${item.label}: R$ ••••••` : `${item.label}: ${money(item.parsed)}` } } } },
        });
      } else {
        chart.data.datasets[0].data = values;
        chart.update();
      }
    }
    const full = totals().invested;
    document.getElementById('chartLegend').innerHTML = ['FIIs', 'Ações'].map((label, index) => {
      const key = index === 0 ? 'fiis' : 'acao';
      const color = index === 0 ? '#8ba8ff' : '#43d9a3';
      const percentage = full > 0 ? values[index] / full * 100 : 0;
      const content = privateMode ? 'R$ ••••••' : `${money(values[index])} · ${number(percentage)}%`;
      return `<div class="chart-legend-item"><span class="legend-dot" style="background:${color}" aria-hidden="true"></span>${label}<strong>${content}</strong></div>`;
    }).join('');
  }

  function visibleAssets() {
    const term = document.getElementById('assetSearch').value.trim().toLocaleLowerCase('pt-BR');
    const sort = document.getElementById('assetSort').value;
    let assets = state.assets.filter((asset) => (activeFilter === 'todos' || asset.category === activeFilter) && asset.name.toLocaleLowerCase('pt-BR').includes(term));
    const direction = sort.endsWith('desc') ? -1 : 1;
    const field = sort.split('-')[0];
    if (sort !== 'original') {
      assets = assets.slice().sort((a, b) => {
        if (field === 'name') return a.name.localeCompare(b.name, 'pt-BR', { sensitivity: 'base' }) * direction;
        const key = field === 'invested' ? 'invested' : field === 'income' ? 'income' : 'yield';
        return (metrics(a)[key] - metrics(b)[key]) * direction;
      });
    }
    return assets;
  }

  function renderAssets() {
    const assets = visibleAssets();
    const host = document.getElementById('assetList');
    document.getElementById('visibleCount').textContent = `${assets.length} ${assets.length === 1 ? 'ativo' : 'ativos'}`;
    document.getElementById('emptySearch').hidden = assets.length !== 0 || state.assets.length === 0;
    if (assets.length === 0) {
      host.innerHTML = `<p class="sem-ativos">${state.assets.length ? 'Nenhum ativo encontrado para este filtro.' : 'Nenhum ativo na carteira. Adicione um ativo ou restaure os dados iniciais.'}</p>`;
      return;
    }
    const portfolio = totals().invested;
    host.innerHTML = assets.map((asset) => {
      const values = metrics(asset);
      const suitable = values.yield >= 1;
      const category = asset.category === 'fiis' ? 'FII' : 'AÇÃO';
      return `<article class="ativo-linha-container" data-asset-id="${escapeHtml(asset.id)}"><div class="box-esquerdo-info"><div class="card-acoes"><button class="btn-acao-edicao btn-editar" data-action="edit" type="button" aria-label="Editar ${escapeHtml(asset.name)}" title="Editar"><i class="fas fa-edit" aria-hidden="true"></i></button><button class="btn-acao-edicao btn-delete" data-action="delete" type="button" aria-label="Excluir ${escapeHtml(asset.name)}" title="Excluir"><i class="fas fa-trash-alt" aria-hidden="true"></i></button></div><div class="produto-info-area"><span class="produto-categoria">${category}</span><h3 class="produto-nome">${escapeHtml(asset.name)}</h3><div class="produto-status"><span class="status-badge ${suitable ? 'badge-adequado' : 'badge-critico'}">${suitable ? 'Adequado' : 'Inadequado'}</span></div><div class="produto-dados"><div class="dado-item"><span class="valor-destaque">${asset.quantity} ${asset.quantity === 1 ? 'cota' : 'cotas'}</span></div><div class="dado-item"><span class="dado-tipo-fundo">${escapeHtml(asset.type)}</span></div></div></div></div><div class="box-direito-rendimentos"><div class="rendimento-dados-grid"><div class="rendimento-item-box"><span class="rendimento-label">Total investido</span><span class="valor-destaque valor-branco privacy-sensitive">${money(values.invested)}</span></div><div class="rendimento-item-box"><span class="rendimento-label">Rendimento recebido</span><span class="valor-destaque valor-verde privacy-sensitive">${money(values.income)}</span><small class="valor-sub privacy-sensitive">${money(asset.dividend)}/cota</small></div><div class="rendimento-item-box"><span class="rendimento-label">Dividend Yield</span><span class="valor-destaque ${suitable ? 'valor-verde' : 'valor-vermelho'} privacy-sensitive">${number(values.yield)}%</span><small class="valor-sub">Rendimento mensal</small></div><div class="rendimento-item-box"><span class="rendimento-label">Participação</span><span class="valor-destaque valor-branco privacy-sensitive">${number(portfolio > 0 ? values.invested / portfolio * 100 : 0)}%</span></div></div></div></article>`;
    }).join('');
  }

  function renderDetails(sum, portfolioYield) {
    setPrivateText(document.getElementById('detailsYield'), `${number(portfolioYield)}%`);
    document.getElementById('detailsYield').className = `rentabilidade-valor ${portfolioYield < 1 ? 'negativo' : 'positivo'}${privateMode ? ' privacy-sensitive' : ''}`;
    const message = document.getElementById('detailsMessage');
    message.textContent = state.assets.length === 0 ? 'Nenhum ativo cadastrado ainda.' : portfolioYield < 1 ? `Rendimento da carteira: ${number(portfolioYield)}% neste mês.` : `Neste mês, seus ativos renderam ${number(portfolioYield)}%.`;
    message.classList.toggle('privacy-sensitive', privateMode && state.assets.length > 0);
    setPrivateText(document.getElementById('detailsInvested'), money(sum.invested));
    setPrivateText(document.getElementById('detailsIncome'), money(sum.income));
    document.getElementById('detailsCount').textContent = String(state.assets.length);
    const body = document.getElementById('detailsRows');
    body.innerHTML = state.assets.map((asset) => {
      const values = metrics(asset);
      const participation = sum.invested > 0 ? values.invested / sum.invested * 100 : 0;
      const suitable = values.yield >= 1;
      return `<tr><td class="td-nome">${escapeHtml(asset.name)}</td><td><span class="badge-categoria">${asset.category === 'fiis' ? 'FII' : 'AÇÃO'}</span></td><td><span class="badge-tipo">${escapeHtml(asset.type)}</span></td><td>${asset.quantity}</td><td class="privacy-sensitive">${money(values.invested)}</td><td class="participation-cell privacy-sensitive"><div class="participacao-ativo"><span>${number(participation)}%</span><span class="participacao-barra" aria-hidden="true"><span style="width:${Math.min(100, Math.max(0, participation))}%"></span></span></div></td><td class="value-income valor-verde privacy-sensitive">${money(values.income)}</td><td class="${suitable ? 'valor-verde' : 'valor-vermelho'} privacy-sensitive">${number(values.yield)}%</td></tr>`;
    }).join('');
    document.getElementById('detailsFoot').innerHTML = `<tr class="tr-total"><td colspan="4">TOTAL</td><td class="privacy-sensitive">${money(sum.invested)}</td><td class="privacy-sensitive">${sum.invested > 0 ? '100,00%' : '0,00%'}</td><td class="valor-verde privacy-sensitive">${money(sum.income)}</td><td class="${portfolioYield < 1 ? 'valor-vermelho' : 'valor-verde'} privacy-sensitive">${number(portfolioYield)}%</td></tr>`;
  }

  function applyPrivateMode() {
    document.body.classList.toggle('privacy-active', privateMode);
    document.querySelectorAll('.financial-value').forEach((element) => {
      element.classList.toggle('is-private', privateMode);
      if (element.dataset.actual) element.textContent = privateMode ? 'R$ ••••••' : element.dataset.actual;
    });
    document.querySelectorAll('.privacy-sensitive').forEach((element) => {
      if (element.classList.contains('financial-value')) return;
      element.classList.toggle('is-private', privateMode);
    });
    const progress = document.querySelector('.goal-progress > span');
    if (progress) progress.style.width = privateMode ? '0%' : `${Math.min(100, Math.max(0, totals().income / state.goal * 100))}%`;
    const progressBar = document.querySelector('.goal-progress');
    if (progressBar) progressBar.setAttribute('aria-valuenow', privateMode ? '0' : String(Math.round(Math.min(100, totals().income / state.goal * 100))));
    const button = document.getElementById('privacyButton');
    button.setAttribute('aria-pressed', String(privateMode));
    button.setAttribute('aria-label', privateMode ? 'Revelar valores financeiros' : 'Ocultar valores financeiros');
    button.innerHTML = `<i class="fas ${privateMode ? 'fa-eye' : 'fa-eye-slash'}" aria-hidden="true"></i><span>${privateMode ? 'Revelar valores' : 'Ocultar valores'}</span>`;
    if (chart) chart.update();
  }

  function showToast(message) {
    const toast = document.getElementById('toastMessage');
    toast.textContent = message;
    toast.classList.add('visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('visible'), 2800);
  }

  function openAssetDialog(asset = null) {
    const form = document.getElementById('assetForm');
    form.reset();
    document.getElementById('assetError').hidden = true;
    document.getElementById('assetDialogTitle').textContent = asset ? 'Editar ativo' : 'Novo ativo';
    document.getElementById('assetId').value = asset?.id || '';
    if (asset) {
      document.getElementById('assetName').value = asset.name;
      document.getElementById('assetCategory').value = asset.category;
      document.getElementById('assetType').value = asset.type;
      document.getElementById('assetQuantity').value = asset.quantity;
      document.getElementById('assetInvested').value = asset.invested;
      document.getElementById('assetDividend').value = asset.dividend;
    }
    document.getElementById('assetDialog').showModal();
    document.getElementById('assetName').focus();
  }

  document.getElementById('assetForm').addEventListener('submit', (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    if (!form.reportValidity()) return;
    const quantity = Number(document.getElementById('assetQuantity').value);
    const invested = Number(document.getElementById('assetInvested').value);
    const dividend = Number(document.getElementById('assetDividend').value);
    const name = document.getElementById('assetName').value.trim();
    const error = document.getElementById('assetError');
    if (!name || !Number.isFinite(quantity) || quantity < 1 || !Number.isInteger(quantity) || !Number.isFinite(invested) || invested <= 0 || !Number.isFinite(dividend) || dividend < 0) {
      error.textContent = 'Confira os campos e informe valores válidos.';
      error.hidden = false;
      return;
    }
    const id = document.getElementById('assetId').value;
    const asset = { id: id || `demo-${Date.now()}-${Math.random().toString(16).slice(2, 7)}`, name, category: document.getElementById('assetCategory').value, type: document.getElementById('assetType').value, quantity, invested, dividend };
    const existingIndex = state.assets.findIndex((item) => item.id === id);
    if (existingIndex >= 0) state.assets[existingIndex] = asset;
    else state.assets.unshift(asset);
    saveState();
    document.getElementById('assetDialog').close();
    render();
    showToast(existingIndex >= 0 ? 'Ativo atualizado.' : 'Ativo adicionado à carteira.');
  });

  document.getElementById('assetList').addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');
    if (!button) return;
    const row = button.closest('[data-asset-id]');
    const asset = state.assets.find((item) => item.id === row?.dataset.assetId);
    if (!asset) return;
    if (button.dataset.action === 'edit') openAssetDialog(asset);
    if (button.dataset.action === 'delete' && window.confirm(`Excluir ${asset.name} da carteira demonstrativa?`)) {
      state.assets = state.assets.filter((item) => item.id !== asset.id);
      saveState();
      render();
      showToast('Ativo removido.');
    }
  });

  document.getElementById('addAssetButton').addEventListener('click', () => openAssetDialog());
  document.getElementById('closeDialogButton').addEventListener('click', () => document.getElementById('assetDialog').close());
  document.getElementById('cancelDialogButton').addEventListener('click', () => document.getElementById('assetDialog').close());
  document.getElementById('privacyButton').addEventListener('click', () => { privateMode = !privateMode; saveState(); render(); });
  document.getElementById('resetButton').addEventListener('click', () => {
    if (!window.confirm('Restaurar os 10 ativos fictícios e a meta inicial?')) return;
    state.assets = cloneInitial();
    state.goal = INITIAL_GOAL;
    privateMode = false;
    activeFilter = 'todos';
    document.getElementById('assetSearch').value = '';
    document.getElementById('assetSort').value = 'original';
    document.querySelector('[data-filter="todos"]').click();
    saveState();
    render();
    showToast('Carteira demonstrativa restaurada.');
  });
  document.getElementById('editGoalButton').addEventListener('click', () => {
    const input = window.prompt('Defina sua meta mensal de renda passiva (R$):', state.goal || '');
    if (input === null) return;
    const normalized = input.trim().replace(/\s/g, '').replace(/\./g, '').replace(',', '.');
    const goal = Number(normalized);
    if (!normalized || !Number.isFinite(goal) || goal <= 0) { showToast('Informe uma meta válida maior que zero.'); return; }
    state.goal = goal;
    saveState();
    render();
    showToast('Meta mensal atualizada.');
  });
  document.getElementById('removeGoalButton').addEventListener('click', () => {
    state.goal = 0;
    saveState();
    render();
    showToast('Meta mensal removida.');
  });

  document.querySelectorAll('[data-filter]').forEach((button) => button.addEventListener('click', () => {
    activeFilter = button.dataset.filter;
    document.querySelectorAll('[data-filter]').forEach((item) => {
      const selected = item === button;
      item.classList.toggle('ativo', selected);
      item.setAttribute('aria-pressed', String(selected));
    });
    renderAssets();
  }));
  document.getElementById('assetSearch').addEventListener('input', renderAssets);
  document.getElementById('assetSort').addEventListener('change', renderAssets);

  function showView(view) {
    const dashboard = view === 'dashboard';
    document.getElementById('dashboardView').hidden = !dashboard;
    document.getElementById('detailsView').hidden = dashboard;
    document.getElementById('detailsButton').hidden = !dashboard;
    document.getElementById('portfolioStatus').hidden = !dashboard;
    document.querySelector('.demo-content').scrollIntoView({ behavior: 'smooth', block: 'start' });
    if (!dashboard && chart) setTimeout(() => chart.resize(), 50);
  }
  document.getElementById('detailsButton').addEventListener('click', () => showView('details'));
  document.getElementById('backButton').addEventListener('click', () => showView('dashboard'));

  function csvCell(value) {
    let text = String(value);
    if (/^[=+\-@]/.test(text)) text = `'${text}`;
    return `"${text.replace(/"/g, '""')}"`;
  }

  document.getElementById('exportCsvButton').addEventListener('click', () => {
    const rows = [['Ativo', 'Categoria', 'Tipo', 'Cotas', 'Total investido', 'Participação (%)', 'Rendimento mensal', 'DY mensal (%)']];
    const sum = totals();
    state.assets.forEach((asset) => {
      const value = metrics(asset);
      const share = sum.invested > 0 ? value.invested / sum.invested * 100 : 0;
      rows.push([asset.name, asset.category === 'fiis' ? 'FII' : 'Ação', asset.type, asset.quantity, value.invested.toFixed(2).replace('.', ','), share.toFixed(2).replace('.', ','), value.income.toFixed(2).replace('.', ','), value.yield.toFixed(2).replace('.', ',')]);
    });
    rows.push(['TOTAL', '', '', '', sum.invested.toFixed(2).replace('.', ','), sum.invested > 0 ? '100,00' : '0,00', sum.income.toFixed(2).replace('.', ','), (sum.invested > 0 ? sum.income / sum.invested * 100 : 0).toFixed(2).replace('.', ',')]);
    const csv = '\uFEFF' + rows.map((row) => row.map(csvCell).join(';')).join('\r\n');
    const url = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = 'rendfy-carteira-demo.csv';
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
    showToast('Arquivo CSV da carteira demonstrativa baixado.');
  });

  render();
})();
