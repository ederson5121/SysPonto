/**
 * ╔══════════════════════════════════════════════════════════════╗
 *  assets/js/funcionario.js — Motor JavaScript do Dashboard
 *  SysPonto v3 — Dashboard do Funcionário
 *
 *  Responsabilidades:
 *  - FuncApp → navegação entre secções, tema, mobile
 *  - Carregamento dinâmico de faltas
 *  - Toast de notificações
 *  - Sincronização de dados em background
 * ╚══════════════════════════════════════════════════════════════╝
 */

'use strict';

/* ── Utilitário fetch ─────────────────────────────────────────── */
async function fApi(url, opts = {}) {
  try {
    const csrf = window.FUNC_APP?.csrf || document.querySelector('meta[name="csrf-token"]')?.content || '';
    const isForm = opts.body instanceof FormData;
    const headers = {
      'X-CSRF-Token': csrf,
      ...(!isForm ? { 'Content-Type': 'application/json' } : {}),
      ...(opts.headers || {}),
    };
    const r    = await fetch(url, { ...opts, headers });
    const data = await r.json().catch(() => ({ success: false, message: 'Resposta inválida.' }));
    return { ok: r.ok, data };
  } catch {
    return { ok: false, data: { success: false, message: 'Sem ligação ao servidor.' } };
  }
}

const apiUrl = path => `${window.FUNC_APP?.apiUrl || '/api'}/${path}`;
const esc = s => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');

/* ══════════════════════════════════════════════════════════════
   FuncApp — Núcleo do Dashboard do Funcionário
   ══════════════════════════════════════════════════════════════ */
const FuncApp = {

  secçãoActual: 'dashboard',

  init() {
    this._initNav();
    this._initMobile();
    this._initTheme();
    this._initToast();

    // Ir para a secção indicada na URL (#presencas, #perfil, etc.)
    const hash = location.hash.replace('#', '');
    if (['dashboard','presencas','faltas','perfil','sobre'].includes(hash)) {
      this.irPara(hash, false);
    }
  },

  /* ── Navegação entre secções ──────────────────────────────── */
  _initNav() {
    document.querySelectorAll('.f-nav-item').forEach(item => {
      item.addEventListener('click', e => {
        e.preventDefault();
        const sec = item.dataset.section;
        if (sec) this.irPara(sec);
        // Fechar sidebar em mobile
        if (window.innerWidth <= 768) this._closeSidebar();
      });
    });
  },

    irPara(secção, updateHash = true) {
    // Esconder todas as secções
    document.querySelectorAll('.f-section').forEach(s => s.classList.remove('active'));

    // Mostrar a secção pedida
    const el = document.getElementById(`sec-${secção}`);
    if (el) el.classList.add('active');

    // Actualizar nav
    document.querySelectorAll('.f-nav-item').forEach(item => {
      item.classList.toggle('active', item.dataset.section === secção);
    });

    // Actualizar título da topbar
    const titulos = {
      dashboard: 'Dashboard',
      presencas: 'As Minhas Presenças',
      faltas:    'As Minhas Faltas',
      perfil:    'O Meu Perfil',
      sobre:     'Sobre o SysPonto',     // nova secção
    };
    const titleEl = document.getElementById('fPageTitle');
    if (titleEl) titleEl.textContent = titulos[secção] || 'Dashboard';

    this.secçãoActual = secção;

    // Actualizar URL sem reload
    if (updateHash) history.replaceState(null, '', `#${secção}`);

    // Carregar dados dinâmicos por secção
    if (secção === 'faltas')    this._carregarFaltas();
  },

  /* ── Mobile: sidebar hambúrguer ───────────────────────────── */
  _initMobile() {
    const hamburger = document.getElementById('fHamburger');
    const sidebar   = document.getElementById('fSidebar');
    const overlay   = document.getElementById('fOverlay');

    hamburger?.addEventListener('click', () => this._toggleSidebar());
    overlay?.addEventListener('click',   () => this._closeSidebar());
  },

  _toggleSidebar() {
    const sidebar = document.getElementById('fSidebar');
    const overlay = document.getElementById('fOverlay');
    const isOpen  = sidebar?.classList.contains('open');
    sidebar?.classList.toggle('open',  !isOpen);
    overlay?.classList.toggle('open',  !isOpen);
  },

  _closeSidebar() {
    document.getElementById('fSidebar')?.classList.remove('open');
    document.getElementById('fOverlay')?.classList.remove('open');
  },

  /* ── Tema dark/light ──────────────────────────────────────── */
  _initTheme() {
    const saved = localStorage.getItem('sysponto_func_theme') || 'dark';
    this._aplicarTema(saved);
    document.getElementById('fThemeToggle')?.addEventListener('click', () => {
      const actual = document.documentElement.getAttribute('data-theme') || 'dark';
      const novo   = actual === 'dark' ? 'light' : 'dark';
      this._aplicarTema(novo);
      localStorage.setItem('sysponto_func_theme', novo);
    });
  },

  _aplicarTema(tema) {
    document.documentElement.setAttribute('data-theme', tema);
    const icon = document.getElementById('fThemeIcon');
    if (icon) icon.className = tema === 'dark' ? 'fa-solid fa-moon' : 'fa-solid fa-sun';
    // Sincronizar ícone do botão na topbar
    const iconTop = document.getElementById('fThemeIconTop');
    if (iconTop) iconTop.className = tema === 'dark' ? 'fa-solid fa-moon' : 'fa-solid fa-sun';
    const btn  = document.getElementById('fThemeToggle');
    const span = btn?.querySelector('span');
    if (span) span.textContent = tema === 'dark' ? 'Tema Claro' : 'Tema Escuro';
  },

  /* ── Toast ────────────────────────────────────────────────── */
  _toastContainer: null,

  _initToast() {
    // Criar contentor se não existir
    let c = document.getElementById('fToastContainer');
    if (!c) {
      c = document.createElement('div');
      c.id = 'fToastContainer';
      c.className = 'f-toast-container';
      document.body.appendChild(c);
    }
    this._toastContainer = c;
  },

  toast(msg, type = 'ok', dur = 3500) {
    if (!this._toastContainer) this._initToast();
    const icons = { ok: 'fa-check-circle', error: 'fa-circle-exclamation', warn: 'fa-triangle-exclamation', info: 'fa-circle-info' };
    const colors = { ok: 'var(--green)', error: 'var(--red)', warn: 'var(--amber)', info: 'var(--blue)' };
    const el = document.createElement('div');
    el.className = 'f-toast';
    el.style.borderLeft = `3px solid ${colors[type] || colors.ok}`;
    el.innerHTML = `
      <i class="fa-solid ${icons[type] || icons.ok}" style="color:${colors[type]};font-size:16px;flex-shrink:0"></i>
      <span>${esc(msg)}</span>`;
    this._toastContainer.appendChild(el);
    const rm = () => {
      el.style.animation = 'f-slideIn .25s ease reverse';
      el.addEventListener('animationend', () => el.remove(), { once: true });
    };
    const t = setTimeout(rm, dur);
    el.addEventListener('click', () => { clearTimeout(t); rm(); });
  },

  /* ── Carregar faltas dinamicamente ────────────────────────── */
  async _carregarFaltas() {
    const container = document.getElementById('faltasContent');
    if (!container) return;

    if (container.dataset.loaded === '1') return;

    container.innerHTML = '<div class="f-loading"><i class="fa-solid fa-spinner fa-spin"></i></div>';

    // Usar endpoint seguro — só devolve as faltas do funcionário autenticado
    const { ok, data } = await fApi(apiUrl('func/faltas.php?limit=30'));

    if (!ok || !data.success) {
      container.innerHTML = `
        <div class="f-empty" style="padding:40px">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <p>Erro ao carregar faltas.</p>
        </div>`;
      return;
    }

    const faltas = data.data || [];

    if (!faltas.length) {
      container.innerHTML = `
        <div class="f-empty" style="padding:48px">
          <i class="fa-solid fa-calendar-check"></i>
          <p>Não tem faltas registadas.</p>
        </div>`;
      container.dataset.loaded = '1';
      return;
    }

    const badgeTipo  = t => ({ injustificada:'f-red', justificada:'f-blue', baixa_medica:'f-purple', ferias:'f-amber', licenca:'f-gray' }[t] || 'f-gray');
    const badgeEst   = e => ({ pendente:'f-amber', aprovada:'f-green', rejeitada:'f-red' }[e] || 'f-gray');
    const tipoLabel  = t => ({ injustificada:'Injustificada', justificada:'Justificada', baixa_medica:'Baixa Médica', ferias:'Férias', licenca:'Licença' }[t] || t);
    const estLabel   = e => ({ pendente:'Pendente', aprovada:'Aprovada', rejeitada:'Rejeitada' }[e] || e);

    container.innerHTML = `
      <div class="f-card-hd" style="padding:14px 18px;border-bottom:1px solid var(--border)">
        <div class="f-card-title">
          <i class="fa-solid fa-calendar-xmark"></i> Faltas Registadas
        </div>
        <span class="f-badge f-gray">${faltas.length}</span>
      </div>
      <div class="f-table-wrap">
        <table class="f-table">
          <thead>
            <tr>
              <th>Data</th>
              <th>Tipo</th>
              <th>Estado</th>
              <th>Motivo</th>
            </tr>
          </thead>
          <tbody>
            ${faltas.map(f => `
              <tr>
                <td class="mono">${new Date(f.data_falta + 'T12:00:00').toLocaleDateString('pt-PT')}</td>
                <td><span class="f-badge ${badgeTipo(f.tipo)}">${tipoLabel(f.tipo)}</span></td>
                <td><span class="f-badge ${badgeEst(f.estado)}">${estLabel(f.estado)}</span></td>
                <td style="color:var(--text3);font-size:12px">${esc(f.motivo ? f.motivo.substring(0, 50) + (f.motivo.length > 50 ? '…' : '') : '—')}</td>
              </tr>`).join('')}
          </tbody>
        </table>
      </div>`;

    container.dataset.loaded = '1';
  },

  /* ── Relógio em tempo real na topbar ─────────────────────── */
  _startClock() {
    const el = document.querySelector('.f-topbar-date');
    if (!el) return;
    setInterval(() => {
      const now = new Date();
      el.textContent = now.toLocaleDateString('pt-PT') + ' ' + now.toLocaleTimeString('pt-PT', { hour: '2-digit', minute: '2-digit' });
    }, 30_000);
  },
};

/* ══════════════════════════════════════════════════════════════
   PontoApp — Registo de Entrada/Saída pelo Funcionário
   ══════════════════════════════════════════════════════════════ */
const PontoApp = {

  _loading: false,

  init() {
    // Nada a inicializar por agora — tudo é event-driven
  },

  async registar(action) {
    if (this._loading) return;
    this._loading = true;

    const btnEntrada = document.getElementById('btnEntrada');
    const btnSaida   = document.getElementById('btnSaida');
    const btn        = action === 'entrada' ? btnEntrada : btnSaida;

    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> A registar...';
    }

    const { ok, data } = await fApi(apiUrl(`func/presenca.php?action=${action}`), {
      method: 'POST',
      body: '{}',
    });

    this._loading = false;

    if (!ok || !data.success) {
      FuncApp.toast(data.message || 'Erro ao registar. Tente novamente.', 'error');
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = action === 'entrada'
          ? '<i class="fa-solid fa-right-to-bracket"></i> Registar Entrada'
          : '<i class="fa-solid fa-right-from-bracket"></i> Registar Saída';
      }
      return;
    }

    FuncApp.toast(data.message, 'success');
    this._atualizarUI(action, data);
  },

  _atualizarUI(action, data) {
    const card       = document.getElementById('todayCard');
    const status     = document.getElementById('todayStatus');
    const times      = document.getElementById('todayTimes');
    const pontoBtns  = document.getElementById('pontoBtns');
    const ico        = document.getElementById('todayIco');

    if (action === 'entrada') {
      const estado = data.estado || 'presente';

      // Actualizar card color
      card?.classList.remove('today-none','today-absent');
      card?.classList.add(estado === 'atrasado' ? 'today-late' : 'today-present');

      // Actualizar badge
      const badgeMap = { presente:'f-green', atrasado:'f-amber' };
      const labelMap = { presente:'Presente', atrasado:'Atrasado' };
      if (status) status.innerHTML = `<span class="f-badge ${badgeMap[estado] || 'f-green'}">${labelMap[estado] || estado}</span>`;

      // Mostrar hora de entrada
      if (times) {
        times.style.display = '';
        times.innerHTML = `<span><i class="fa-solid fa-sign-in-alt"></i> <span id="spanEntrada">${data.hora_entrada}</span></span><span id="spanSaidaWrap" style="display:none"><i class="fa-solid fa-sign-out-alt"></i> <span id="spanSaida"></span></span>`;
      }

      // Ícone
      if (ico) ico.innerHTML = estado === 'atrasado'
        ? '<i class="fa-solid fa-clock"></i>'
        : '<i class="fa-solid fa-user-check"></i>';

      // Trocar botão para saída
      if (pontoBtns) {
        pontoBtns.innerHTML = `<button class="f-btn-ponto f-btn-saida" id="btnSaida" onclick="PontoApp.registar('saida')">
          <i class="fa-solid fa-right-from-bracket"></i> Registar Saída
        </button>`;
      }

    } else if (action === 'saida') {
      // Mostrar hora de saída
      const saidaWrap = document.getElementById('spanSaidaWrap');
      const saidaSpan = document.getElementById('spanSaida');
      if (saidaWrap) saidaWrap.style.display = '';
      if (saidaSpan) saidaSpan.textContent = data.hora_saida;

      // Mostrar mensagem de dia completo
      if (pontoBtns) {
        const hText = data.horas ? ` (${data.horas}h trabalhadas)` : '';
        pontoBtns.innerHTML = `<span class="f-ponto-done"><i class="fa-solid fa-circle-check"></i> Dia completo registado${hText}</span>`;
      }
    }
  },

  toggleFaltaForm(forceState) {
    const body = document.getElementById('faltaFormBody');
    const btn  = document.getElementById('btnToggleFaltaForm');
    if (!body) return;
    const abrir = forceState !== undefined ? forceState : body.style.display === 'none';
    body.style.display = abrir ? '' : 'none';
    if (btn) btn.innerHTML = abrir
      ? '<i class="fa-solid fa-xmark"></i> Fechar'
      : '<i class="fa-solid fa-plus"></i> Novo pedido';
    if (abrir) document.getElementById('faltaData')?.focus();
  },

  async submeterFalta() {
    const data   = document.getElementById('faltaData')?.value;
    const tipo   = document.getElementById('faltaTipo')?.value;
    const motivo = document.getElementById('faltaMotivo')?.value?.trim();

    if (!data)   { FuncApp.toast('Seleccione a data da falta.', 'error'); return; }
    if (!motivo || motivo.length < 5) { FuncApp.toast('Indique o motivo (mínimo 5 caracteres).', 'error'); return; }

    const { ok, data: respData } = await fApi(apiUrl('func/faltas.php'), {
      method: 'POST',
      body: JSON.stringify({ data_falta: data, tipo, motivo }),
    });

    const rdata = respData || {};
    if (!ok || !rdata.success) {
      FuncApp.toast(rdata.message || 'Erro ao submeter pedido.', 'error');
      return;
    }

    FuncApp.toast(rdata.message || 'Pedido submetido!', 'success');
    this.toggleFaltaForm(false);

    // Limpar formulário
    if (document.getElementById('faltaData'))   document.getElementById('faltaData').value   = '';
    if (document.getElementById('faltaMotivo')) document.getElementById('faltaMotivo').value = '';

    // Recarregar lista de faltas
    const container = document.getElementById('faltasContent');
    if (container) { container.dataset.loaded = '0'; FuncApp._carregarFaltas(); }
  },
};

/* ── Inicialização ────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  FuncApp.init();
  PontoApp.init();
});
