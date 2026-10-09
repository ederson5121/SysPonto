/**
 * ╔══════════════════════════════════════════════════════════════╗
 *  assets/js/admin.js — Motor JavaScript do Painel Admin
 *  SysPonto v3 — Complexo Escolar A Luz do Mundo
 *
 *  Arquitectura:
 *  - AdminApp    → núcleo: init, navegação, toast, modal, tema
 *  - FuncModule  → CRUD de funcionários
 *  - PresencaModule → gestão de presenças
 *  - DeptModule  → gestão de departamentos
 *  - FaltaModule → gestão de faltas
 *
 *  Todas as chamadas ao servidor usam fetch() com JSON.
 *  O token CSRF é enviado automaticamente em todos os pedidos.
 * ╚══════════════════════════════════════════════════════════════╝
 */

'use strict';

/* ── Utilitários globais ──────────────────────────────────────── */

/** Lê o token CSRF da meta tag ou do objecto SYS */
const csrf = () =>
  window.SYS?.csrf ||
  document.querySelector('meta[name="csrf-token"]')?.content || '';

/**
 * Wrapper fetch() com CSRF automático.
 * Devolve { ok, data } sempre — nunca lança excepção.
 */
async function api(url, options = {}) {
  try {
    const isForm = options.body instanceof FormData;
    const headers = { 'X-CSRF-Token': csrf(), ...(!isForm ? { 'Content-Type': 'application/json' } : {}) };
    const r = await fetch(url, { ...options, headers: { ...headers, ...(options.headers || {}) } });
    const data = await r.json().catch(() => ({ success: false, message: 'Resposta inválida do servidor.' }));
    return { ok: r.ok, status: r.status, data };
  } catch (e) {
    return { ok: false, status: 0, data: { success: false, message: 'Sem ligação ao servidor.' } };
  }
}

/** Constrói URL da API a partir de um caminho relativo */
const apiUrl = path => `${window.SYS?.apiUrl || '/api'}/${path}`;

/* ══════════════════════════════════════════════════════════════
   ADMINAPP — Núcleo
   ══════════════════════════════════════════════════════════════ */
const AdminApp = {

  currentPage: 'dashboard',

  init(page) {
    this.currentPage = page || 'dashboard';
    this._initSidebar();
    this._initTopbar();
    this._initTheme();
    this._initModal();
    this._initSearch();

    // Auto-refresh do dashboard a cada 60 segundos
    if (this.currentPage === 'dashboard') {
      setInterval(() => this._refreshDashboard(), 60_000);
    }
  },

  /* ── Sidebar ─────────────────────────────────────────────── */
  _initSidebar() {
    const btn      = document.getElementById('hamburgerBtn');
    const sidebar  = document.getElementById('sidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    if (!btn || !sidebar) return;

    btn.addEventListener('click',     () => this._toggleSidebar(true));
    if (overlay) {
      overlay.addEventListener('click', () => this._toggleSidebar(false));
    }

    // Fechar ao clicar num item de nav (mobile)
    sidebar.querySelectorAll('.nav-item').forEach(item => {
      item.addEventListener('click', () => {
        if (window.innerWidth <= 768) this._toggleSidebar(false);
      });
    });
  },

  _toggleSidebar(open) {
    document.getElementById('sidebar')?.classList.toggle('open', open);
    document.getElementById('sidebarOverlay')?.classList.toggle('open', open);
  },

  /* ── Topbar ──────────────────────────────────────────────── */
  _initTopbar() {
    // Botão de toggle de tema
    document.getElementById('themeToggle')?.addEventListener('click', () => this._toggleTheme());
  },

  /* ── Tema dark/light ─────────────────────────────────────── */
  _initTheme() {
    const saved = localStorage.getItem('sysponto_theme') || 'dark';
    this._applyTheme(saved);
  },

  _toggleTheme() {
    const current = document.documentElement.getAttribute('data-theme') || 'dark';
    const next    = current === 'dark' ? 'light' : 'dark';
    this._applyTheme(next);
    localStorage.setItem('sysponto_theme', next);
  },

  _applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    const icon = document.getElementById('themeIcon');
    if (icon) icon.className = theme === 'dark' ? 'fa-solid fa-moon' : 'fa-solid fa-sun';
  },

  /* ── Modal ───────────────────────────────────────────────── */
  _initModal() {
    const overlay = document.getElementById('modalOverlay');
    document.getElementById('modalClose')?.addEventListener('click',  () => this.closeModal());
    document.getElementById('modalCancelBtn')?.addEventListener('click', () => this.closeModal());
    overlay?.addEventListener('click', e => { if (e.target === overlay) this.closeModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') this.closeModal(); });
  },

  openModal({ title = '', body = '', confirmLabel = 'Confirmar', cancelLabel = 'Cancelar', onConfirm = null, danger = false } = {}) {
    document.getElementById('modalTitle').textContent   = title;
    document.getElementById('modalBody').innerHTML      = body;
    document.getElementById('modalCancelBtn').textContent  = cancelLabel;
    const confirmBtn = document.getElementById('modalConfirmBtn');
    confirmBtn.textContent = confirmLabel;
    confirmBtn.className   = danger ? 'btn-danger' : 'btn-primary';
    confirmBtn.onclick     = onConfirm || (() => this.closeModal());
    document.getElementById('modalOverlay')?.classList.add('open');
  },

  closeModal() {
    document.getElementById('modalOverlay')?.classList.remove('open');
    document.getElementById('modalBody').innerHTML = '';
    document.getElementById('modalConfirmBtn').onclick = null;
  },

  /* ── Toast ───────────────────────────────────────────────── */
  toast(message, type = 'ok', duration = 4000) {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const icons = { ok: 'fa-check-circle', error: 'fa-circle-exclamation', warn: 'fa-triangle-exclamation', info: 'fa-circle-info' };
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.innerHTML = `
      <i class="fa-solid ${icons[type] || icons.ok} toast-ico"></i>
      <div>
        <div class="toast-ttl">${this._esc(message)}</div>
      </div>`;

    container.appendChild(el);

    // Remover após duração
    const remove = () => {
      el.classList.add('toast-out');
      el.addEventListener('animationend', () => el.remove(), { once: true });
    };
    const timer = setTimeout(remove, duration);
    el.addEventListener('click', () => { clearTimeout(timer); remove(); });
  },

  _esc(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  },

  /* ── Pesquisa global ─────────────────────────────────────── */
  _searchTimer: null,

  _initSearch() {
    const input    = document.getElementById('globalSearch');
    const dropdown = document.getElementById('searchDropdown');
    if (!input || !dropdown) return;

    input.addEventListener('input', () => {
      clearTimeout(this._searchTimer);
      const q = input.value.trim();
      if (q.length < 2) { dropdown.classList.remove('open'); dropdown.innerHTML = ''; return; }
      this._searchTimer = setTimeout(() => this._doSearch(q), 300);
    });

    input.addEventListener('keydown', e => {
      if (e.key === 'Escape') { dropdown.classList.remove('open'); input.blur(); }
    });

    document.addEventListener('click', e => {
      if (!input.contains(e.target) && !dropdown.contains(e.target)) {
        dropdown.classList.remove('open');
      }
    });
  },

  async _doSearch(q) {
    const dropdown = document.getElementById('searchDropdown');
    dropdown.innerHTML = '<div style="padding:12px 16px;color:var(--text3);font-size:12px;"><i class="fa-solid fa-spinner fa-spin"></i> A pesquisar...</div>';
    dropdown.classList.add('open');

    const { ok, data } = await api(apiUrl(`funcionarios/index.php?search=${encodeURIComponent(q)}&limit=6`));
    if (!ok || !data.success) {
      dropdown.innerHTML = '<div style="padding:12px 16px;color:var(--text3);font-size:12px;">Erro na pesquisa.</div>';
      return;
    }

    if (!data.data.length) {
      dropdown.innerHTML = '<div style="padding:12px 16px;color:var(--text3);font-size:12px;">Sem resultados.</div>';
      return;
    }

    dropdown.innerHTML = data.data.map(f => `
      <div class="search-result-item" onclick="FuncModule.ver(${f.id})" style="
        display:flex;align-items:center;gap:10px;padding:10px 14px;cursor:pointer;
        transition:background var(--tr);font-size:13px;border-bottom:1px solid var(--border);">
        <div class="func-av sm" style="flex-shrink:0">${this._esc(f.nome.charAt(0).toUpperCase())}</div>
        <div>
          <div style="font-weight:600">${this._esc(f.nome)}</div>
          <div style="font-size:11px;color:var(--text3)">${this._esc(f.cargo || '—')} · ${this._esc(f.dept_nome || f.departamento || '—')}</div>
        </div>
      </div>`).join('');

    // Hover nos resultados
    dropdown.querySelectorAll('.search-result-item').forEach(r => {
      r.addEventListener('mouseover', () => r.style.background = 'var(--bg3)');
      r.addEventListener('mouseout',  () => r.style.background = '');
    });
  },

  /* ── Navegação entre páginas ─────────────────────────────── */
  nav(page) {
    window.location.href = `?page=${page}`;
  },

  /* ── Atalhos públicos ────────────────────────────────────── */
  abrirFormFunc()  { FuncModule?.abrirForm(); },
  marcarAusentes() { PresencaModule?.autoAusentes(); },

  /* ── Refresh do dashboard ────────────────────────────────── */
  async _refreshDashboard() {
    if (this.currentPage !== 'dashboard') return;
    const { ok, data } = await api(apiUrl('dashboard/kpis.php'));
    if (!ok || !data.success) return;
    const k = data.kpis;
    // Actualizar números nos KPI cards sem reload completo
    const setEl = (sel, val) => { const el = document.querySelector(sel); if (el) el.textContent = val; };
    setEl('.kpi-card:nth-child(1) .kpi-num', k.funcionarios);
    setEl('.kpi-card:nth-child(2) .kpi-num', k.presentes);
    setEl('.kpi-card:nth-child(3) .kpi-num', k.ausentes);
    setEl('.kpi-card:nth-child(4) .kpi-num', k.atrasados);
  },
};

/* ══════════════════════════════════════════════════════════════
   FUNCMODULE — CRUD de Funcionários
   ══════════════════════════════════════════════════════════════ */
const FuncModule = {

  editandoId: null,

  /* ── Abrir drawer de criação ─────────────────────────────── */
  abrirForm() {
    this.editandoId = null;
    document.getElementById('funcId').value    = '';
    document.getElementById('funcForm').reset();
    document.getElementById('fotoPreview').innerHTML = '<i class="fa-solid fa-camera"></i>';
    document.getElementById('fotoPreview').style.backgroundImage = '';
    document.getElementById('fFotoExistente').value = '';
    document.getElementById('funcDrawerTitle').innerHTML =
      '<i class="fa-solid fa-user-plus"></i> Novo Funcionário';
    document.getElementById('funcSubmitBtn').innerHTML =
      '<i class="fa-solid fa-floppy-disk"></i> <span>Cadastrar Funcionário</span>';
    document.getElementById('senhaReqLabel').style.display = '';
    document.getElementById('senhaHint').style.display = 'none';
    this._abrirDrawer('funcDrawer', 'funcDrawerOverlay');
  },

  fecharForm() {
    this._fecharDrawer('funcDrawer', 'funcDrawerOverlay');
  },

  /* ── Carregar dados e abrir drawer de edição ─────────────── */
  async editar(id) {
    this.editandoId = id;
    const { ok, data } = await api(apiUrl(`funcionarios/index.php?id=${id}`));
    if (!ok || !data.success) {
      AdminApp.toast('Erro ao carregar dados.', 'error');
      return;
    }

    const f = data.data;
    document.getElementById('funcId').value       = f.id;
    document.getElementById('fNome').value         = f.nome         || '';
    document.getElementById('fEmail').value        = f.email        || '';
    document.getElementById('fTelefone').value     = f.telefone     || '';
    document.getElementById('fBi').value           = f.bi           || '';
    document.getElementById('fDept').value         = f.departamento_id || '';
    document.getElementById('fCargo').value        = f.cargo        || '';
    document.getElementById('fTurno').value        = f.turno_id     || '';
    document.getElementById('fAdmissao').value     = f.data_admissao || '';
    document.getElementById('fEstado').value       = f.estado       || 'activo';
    document.getElementById('fTipo').value         = f.tipo_usuario || 'funcionario';
    document.getElementById('fFotoExistente').value = f.foto        || '';

    // Preview da foto existente
    if (f.foto_url) {
      const prev = document.getElementById('fotoPreview');
      prev.innerHTML = '';
      prev.style.backgroundImage  = `url(${f.foto_url})`;
      prev.style.backgroundSize   = 'cover';
      prev.style.backgroundPosition = 'center';
    }

    document.getElementById('funcDrawerTitle').innerHTML =
      '<i class="fa-solid fa-pen-to-square"></i> Editar Funcionário';
    document.getElementById('funcSubmitBtn').innerHTML =
      '<i class="fa-solid fa-floppy-disk"></i> <span>Guardar Alterações</span>';
    document.getElementById('senhaReqLabel').style.display = 'none';
    document.getElementById('senhaHint').style.display = '';

    this._abrirDrawer('funcDrawer', 'funcDrawerOverlay');
  },

  /* ── Ver detalhes ────────────────────────────────────────── */
  async ver(id) {
    const body = document.getElementById('funcViewBody');
    if (!body) return;
    body.innerHTML = '<div class="loading-spinner"><i class="fa-solid fa-spinner fa-spin"></i></div>';
    this._abrirDrawer('funcViewDrawer', null);

    const { ok, data } = await api(apiUrl(`funcionarios/index.php?id=${id}`));
    if (!ok || !data.success) {
      body.innerHTML = '<div class="empty-state"><i class="fa-solid fa-triangle-exclamation"></i><p>Erro ao carregar dados.</p></div>';
      return;
    }
    const f = data.data;
    const foto = f.foto_url ? `<img src="${f.foto_url}" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--border)">` :
      `<div class="func-av" style="width:80px;height:80px;font-size:28px">${AdminApp._esc(f.nome.charAt(0).toUpperCase())}</div>`;

    body.innerHTML = `
      <div style="text-align:center;padding:20px 0 24px;border-bottom:1px solid var(--border);margin-bottom:20px">
        ${foto}
        <div style="margin-top:12px;font-size:18px;font-weight:800">${AdminApp._esc(f.nome)}</div>
        <div style="font-size:13px;color:var(--text3);margin-top:4px">${AdminApp._esc(f.cargo || '—')} · ${AdminApp._esc(f.dept_nome || f.departamento || '—')}</div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:20px">
        ${[
          ['E-mail',    f.email        || '—'],
          ['Telefone',  f.telefone     || '—'],
          ['BI',        f.bi           || '—'],
          ['Turno',     f.turno_nome   || f.turno || '—'],
          ['Admissão',  f.data_admissao ? new Date(f.data_admissao).toLocaleDateString('pt-PT') : '—'],
          ['Estado',    f.estado],
        ].map(([l, v]) => `
          <div style="background:var(--bg3);border:1px solid var(--border);border-radius:var(--r-md);padding:12px">
            <div style="font-size:11px;color:var(--text3);margin-bottom:4px">${l}</div>
            <div style="font-size:13px;font-weight:600">${AdminApp._esc(String(v))}</div>
          </div>`).join('')}
      </div>
      <div style="display:flex;gap:8px">
        <button class="btn-primary" style="flex:1" onclick="FuncModule.fecharView();FuncModule.editar(${f.id})">
          <i class="fa-solid fa-pen-to-square"></i> Editar
        </button>
        <button class="btn-secondary" onclick="FuncModule.fecharView()">Fechar</button>
      </div>`;
  },

  fecharView() {
    document.getElementById('funcViewDrawer')?.classList.remove('open');
  },

  /* ── Desactivar ──────────────────────────────────────────── */
  desactivar(id, nome) {
    AdminApp.openModal({
      title:        'Desactivar Funcionário',
      body:         `<p>Tem a certeza que deseja desactivar <strong>${AdminApp._esc(nome)}</strong>?</p><p style="color:var(--text3);font-size:12px;margin-top:8px">O funcionário ficará inactivo mas os dados são preservados.</p>`,
      confirmLabel: 'Desactivar',
      danger:       true,
      onConfirm:    async () => {
        AdminApp.closeModal();
        const { ok, data } = await api(apiUrl(`funcionarios/index.php?id=${id}`), { method: 'DELETE' });
        if (ok && data.success) {
          AdminApp.toast(data.message, 'ok');
          setTimeout(() => location.reload(), 1000);
        } else {
          AdminApp.toast(data.message || 'Erro ao desactivar.', 'error');
        }
      },
    });
  },

  /* ── Submit do formulário ────────────────────────────────── */
  _initForm() {
    const form = document.getElementById('funcForm');
    if (!form) return;

    form.addEventListener('submit', async e => {
      e.preventDefault();
      const btn = document.getElementById('funcSubmitBtn');
      btn.disabled   = true;
      btn.innerHTML  = '<i class="fa-solid fa-spinner fa-spin"></i> A guardar...';

      const fd = new FormData(form);

      // Método e URL dependem de criação vs edição
      const isEdit = !!this.editandoId;
      const url    = isEdit
        ? apiUrl(`funcionarios/index.php?id=${this.editandoId}`)
        : apiUrl('funcionarios/index.php');

      // PUT para edição: enviar como FormData via POST com override
      // (PHP não lê FormData em PUT nativamente — usamos POST + _method)
      // Solução mais simples: usar POST com campo _method=PUT para edição
      if (isEdit) fd.append('_method', 'PUT');

      const { ok, data } = await api(url, {
        method: isEdit ? 'PUT' : 'POST',
        body:   fd,
        headers: { 'X-CSRF-Token': csrf() }, // Content-Type não definido: deixar o browser pôr boundary
      });

      btn.disabled  = false;
      btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> <span>' + (isEdit ? 'Guardar Alterações' : 'Cadastrar Funcionário') + '</span>';

      if (ok && data.success) {
        AdminApp.toast(data.message, 'ok');
        this.fecharForm();
        setTimeout(() => location.reload(), 900);
      } else {
        AdminApp.toast(data.message || 'Erro ao guardar.', 'error');
      }
    });
  },

  /* ── Drawers helpers ─────────────────────────────────────── */
  _abrirDrawer(drawerId, overlayId) {
    document.getElementById(drawerId)?.classList.add('open');
    if (overlayId) document.getElementById(overlayId)?.classList.add('open');
    document.addEventListener('keydown', this._escHandler);
  },

  _fecharDrawer(drawerId, overlayId) {
    document.getElementById(drawerId)?.classList.remove('open');
    if (overlayId) document.getElementById(overlayId)?.classList.remove('open');
  },

  _escHandler(e) {
    if (e.key === 'Escape') {
      FuncModule._fecharDrawer('funcDrawer', 'funcDrawerOverlay');
      FuncModule.fecharView();
    }
  },
};

/* ══════════════════════════════════════════════════════════════
   PRESENCAMODULE — Gestão de Presenças
   ══════════════════════════════════════════════════════════════ */
const PresencaModule = {

  abrirForm() {
    document.getElementById('presId').value        = '';
    document.getElementById('presForm')?.reset();
    document.getElementById('presHoraEnt').value   = new Date().toTimeString().slice(0,5);
    document.getElementById('presDrawerTitle').innerHTML =
      '<i class="fa-solid fa-fingerprint"></i> Registar Presença';
    document.getElementById('presDrawer')?.classList.add('open');
    document.getElementById('presDrawerOverlay')?.classList.add('open');
  },

  fecharForm() {
    document.getElementById('presDrawer')?.classList.remove('open');
    document.getElementById('presDrawerOverlay')?.classList.remove('open');
  },

  editar(id, dados) {
    document.getElementById('presId').value       = id;
    document.getElementById('presFuncId').value   = dados.funcionario_id;
    document.getElementById('presData').value     = dados.data;
    document.getElementById('presHoraEnt').value  = (dados.hora_entrada || '').slice(0,5);
    document.getElementById('presEstado').value   = dados.estado;
    document.getElementById('presObs').value      = dados.observacoes || '';
    document.getElementById('presDrawerTitle').innerHTML =
      '<i class="fa-solid fa-pen-to-square"></i> Editar Presença';
    document.getElementById('presDrawer')?.classList.add('open');
    document.getElementById('presDrawerOverlay')?.classList.add('open');
  },

  registarRapido(funcId, nome) {
    document.getElementById('presId').value       = '';
    document.getElementById('presForm')?.reset();
    document.getElementById('presFuncId').value   = funcId;
    document.getElementById('presHoraEnt').value  = new Date().toTimeString().slice(0,5);
    document.getElementById('presData').value     = new Date().toISOString().slice(0,10);
    document.getElementById('presDrawerTitle').innerHTML =
      `<i class="fa-solid fa-fingerprint"></i> Entrada: ${AdminApp._esc(nome)}`;
    document.getElementById('presDrawer')?.classList.add('open');
    document.getElementById('presDrawerOverlay')?.classList.add('open');
  },

  registarSaida(id, nome) {
    AdminApp.openModal({
      title:        `Registar Saída — ${nome}`,
      body:         `<div class="field"><label>Hora de Saída</label><input type="time" id="horaSaidaInput" value="${new Date().toTimeString().slice(0,5)}" style="padding:9px 12px;width:100%;margin-top:6px"></div>`,
      confirmLabel: 'Registar Saída',
      onConfirm:    async () => {
        const hora = document.getElementById('horaSaidaInput')?.value;
        AdminApp.closeModal();
        const { ok, data } = await api(apiUrl(`presencas/index.php?id=${id}`), {
          method: 'PUT',
          body:   JSON.stringify({ hora_saida: hora }),
        });
        if (ok && data.success) {
          AdminApp.toast(data.message, 'ok');
          setTimeout(() => location.reload(), 800);
        } else {
          AdminApp.toast(data.message || 'Erro.', 'error');
        }
      },
    });
  },

  async eliminar(id, nome) {
    AdminApp.openModal({
      title:        'Eliminar Registo',
      body:         `<p>Eliminar o registo de presença de <strong>${AdminApp._esc(nome)}</strong>?</p>`,
      confirmLabel: 'Eliminar',
      danger:       true,
      onConfirm:    async () => {
        AdminApp.closeModal();
        const { ok, data } = await api(apiUrl(`presencas/index.php?id=${id}`), { method: 'DELETE' });
        if (ok && data.success) {
          AdminApp.toast('Registo eliminado.', 'ok');
          setTimeout(() => location.reload(), 800);
        } else {
          AdminApp.toast(data.message || 'Erro.', 'error');
        }
      },
    });
  },

  async autoAusentes() {
    AdminApp.openModal({
      title:        'Marcar Ausentes Automaticamente',
      body:         '<p>Isto vai marcar como <strong>ausentes</strong> todos os funcionários activos sem registo de presença hoje.</p><p style="color:var(--text3);margin-top:8px;font-size:12px">Esta acção não pode ser desfeita facilmente.</p>',
      confirmLabel: 'Confirmar',
      onConfirm:    async () => {
        AdminApp.closeModal();
        const { ok, data } = await api(apiUrl('presencas/index.php?action=auto_ausentes'), { method: 'POST', body: '{}' });
        if (ok && data.success) {
          AdminApp.toast(data.message, 'ok');
          setTimeout(() => location.reload(), 800);
        } else {
          AdminApp.toast(data.message || 'Erro.', 'error');
        }
      },
    });
  },

  _initForm() {
    const form = document.getElementById('presForm');
    if (!form) return;
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const btn = document.getElementById('presSubmitBtn');
      btn.disabled  = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> A guardar...';

      const id   = document.getElementById('presId').value;
      const body = {
        funcionario_id: document.getElementById('presFuncId').value,
        data:           document.getElementById('presData').value,
        hora_entrada:   document.getElementById('presHoraEnt').value,
        estado:         document.getElementById('presEstado').value,
        observacoes:    document.getElementById('presObs').value,
      };

      const url    = id ? apiUrl(`presencas/index.php?id=${id}`) : apiUrl('presencas/index.php');
      const method = id ? 'PUT' : 'POST';

      const { ok, data } = await api(url, { method, body: JSON.stringify(body) });

      btn.disabled  = false;
      btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Guardar';

      if (ok && data.success) {
        AdminApp.toast(data.message, 'ok');
        PresencaModule.fecharForm();
        setTimeout(() => location.reload(), 800);
      } else {
        AdminApp.toast(data.message || 'Erro.', 'error');
      }
    });
  },
};

/* ══════════════════════════════════════════════════════════════
   DEPTMODULE — Gestão de Departamentos
   ══════════════════════════════════════════════════════════════ */
const DeptModule = {
  editandoId: null,

  abrirForm() {
    this.editandoId = null;
    document.getElementById('deptId').value    = '';
    document.getElementById('deptForm')?.reset();
    document.getElementById('deptDrawerTitle').innerHTML =
      '<i class="fa-solid fa-sitemap"></i> Novo Departamento';
    document.getElementById('deptDrawer')?.classList.add('open');
    document.getElementById('deptDrawerOverlay')?.classList.add('open');
  },

  fecharForm() {
    document.getElementById('deptDrawer')?.classList.remove('open');
    document.getElementById('deptDrawerOverlay')?.classList.remove('open');
  },

  editar(id, dados) {
    this.editandoId = id;
    document.getElementById('deptId').value    = id;
    document.getElementById('deptNome').value  = dados.nome      || '';
    document.getElementById('deptDesc').value  = dados.descricao || '';
    document.getElementById('deptEstado').value= dados.estado    || 'activo';
    document.getElementById('deptDrawerTitle').innerHTML =
      '<i class="fa-solid fa-pen-to-square"></i> Editar Departamento';
    document.getElementById('deptDrawer')?.classList.add('open');
    document.getElementById('deptDrawerOverlay')?.classList.add('open');
  },

  _initForm() {
    const form = document.getElementById('deptForm');
    if (!form) return;
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const id   = this.editandoId;
      const body = {
        nome:      document.getElementById('deptNome').value,
        descricao: document.getElementById('deptDesc').value,
        estado:    document.getElementById('deptEstado').value,
      };
      const url    = id ? apiUrl(`departamentos/index.php?id=${id}`) : apiUrl('departamentos/index.php');
      const method = id ? 'PUT' : 'POST';
      const { ok, data } = await api(url, { method, body: JSON.stringify(body) });
      if (ok && data.success) {
        AdminApp.toast(data.message, 'ok');
        this.fecharForm();
        setTimeout(() => location.reload(), 800);
      } else {
        AdminApp.toast(data.message || 'Erro.', 'error');
      }
    });
  },
};

/* ══════════════════════════════════════════════════════════════
   FALTAMODULE — Gestão de Faltas
   ══════════════════════════════════════════════════════════════ */
const FaltaModule = {
  editandoId: null,

  abrirForm() {
    this.editandoId = null;
    document.getElementById('faltaId').value = '';
    document.getElementById('faltaForm')?.reset();
    document.getElementById('faltaDrawer')?.classList.add('open');
    document.getElementById('faltaDrawerOverlay')?.classList.add('open');
  },

  fecharForm() {
    document.getElementById('faltaDrawer')?.classList.remove('open');
    document.getElementById('faltaDrawerOverlay')?.classList.remove('open');
  },

  editar(id, dados) {
    this.editandoId = id;
    document.getElementById('faltaId').value      = id;
    document.getElementById('faltaFuncId').value  = dados.funcionario_id;
    document.getElementById('faltaData').value    = dados.data_falta;
    document.getElementById('faltaTipo').value    = dados.tipo;
    document.getElementById('faltaEstado').value  = dados.estado;
    document.getElementById('faltaMotivo').value  = dados.motivo || '';
    document.getElementById('faltaDrawer')?.classList.add('open');
    document.getElementById('faltaDrawerOverlay')?.classList.add('open');
  },

  async aprovar(id) {
    const { ok, data } = await api(apiUrl(`faltas/index.php?id=${id}`), {
      method: 'PUT', body: JSON.stringify({ estado: 'aprovada' }),
    });
    if (ok && data.success) { AdminApp.toast('Falta aprovada.', 'ok'); setTimeout(() => location.reload(), 700); }
    else AdminApp.toast(data.message || 'Erro.', 'error');
  },

  async rejeitar(id) {
    const { ok, data } = await api(apiUrl(`faltas/index.php?id=${id}`), {
      method: 'PUT', body: JSON.stringify({ estado: 'rejeitada' }),
    });
    if (ok && data.success) { AdminApp.toast('Falta rejeitada.', 'ok'); setTimeout(() => location.reload(), 700); }
    else AdminApp.toast(data.message || 'Erro.', 'error');
  },

  _initForm() {
    const form = document.getElementById('faltaForm');
    if (!form) return;
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const id   = this.editandoId;
      const body = {
        funcionario_id: document.getElementById('faltaFuncId').value,
        data_falta:     document.getElementById('faltaData').value,
        tipo:           document.getElementById('faltaTipo').value,
        estado:         document.getElementById('faltaEstado').value,
        motivo:         document.getElementById('faltaMotivo').value,
      };
      const url    = id ? apiUrl(`faltas/index.php?id=${id}`) : apiUrl('faltas/index.php');
      const method = id ? 'PUT' : 'POST';
      const { ok, data } = await api(url, { method, body: JSON.stringify(body) });
      if (ok && data.success) {
        AdminApp.toast(data.message, 'ok');
        this.fecharForm();
        setTimeout(() => location.reload(), 800);
      } else {
        AdminApp.toast(data.message || 'Erro.', 'error');
      }
    });
  },
};

/* ── Inicialização após DOM pronto ─────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  const page = window.SYS?.page || 'dashboard';

  // Iniciar AdminApp com a página actual
  AdminApp.init(page);

  // Iniciar formulários dos módulos activos (se os elementos existirem)
  FuncModule._initForm();
  FuncModule._initForm && document.getElementById('funcDrawerOverlay')
    ?.addEventListener('click', () => FuncModule.fecharForm());

  PresencaModule._initForm();
  document.getElementById('presDrawerOverlay')
    ?.addEventListener('click', () => PresencaModule.fecharForm());

  DeptModule._initForm();
  document.getElementById('deptDrawerOverlay')
    ?.addEventListener('click', () => DeptModule.fecharForm());

  FaltaModule._initForm();
  document.getElementById('faltaDrawerOverlay')
    ?.addEventListener('click', () => FaltaModule.fecharForm());
});

/* ══════════════════════════════════════════════════════════════
   NOTIFMODULE — Sistema de Notificações Admin
   Ficheiro: assets/js/admin.js (bloco adicionado — não altera código acima)
   ══════════════════════════════════════════════════════════════ */
const NotifModule = {

  _intervalo: null,
  _ultimaContagem: 0,
  _aberto: false,

  /* ── Inicialização ────────────────────────────────────────── */
  init() {
    const btn     = document.getElementById('notifBtn');
    const dropdown= document.getElementById('notifDropdown');
    const marcarT = document.getElementById('notifMarcarTodas');
    if (!btn || !dropdown) return;

    // Abrir/fechar dropdown
    btn.addEventListener('click', e => {
      e.stopPropagation();
      this._aberto = !this._aberto;
      dropdown.classList.toggle('open', this._aberto);
      if (this._aberto) this._carregar();
    });

    // Fechar ao clicar fora
    document.addEventListener('click', e => {
      if (!dropdown.contains(e.target) && e.target !== btn) {
        this._aberto = false;
        dropdown.classList.remove('open');
      }
    });

    // Marcar todas como lidas
    marcarT?.addEventListener('click', async () => {
      await this._marcarTodas();
    });

    // Poll a cada 30 segundos
    this._pollContagem();
    this._intervalo = setInterval(() => this._pollContagem(), 30_000);
  },

  /* ── Poll de contagem (silencioso) ───────────────────────── */
  async _pollContagem() {
    const { ok, data } = await api(apiUrl('notificacoes/index.php?contagem=1'));
    if (!ok || !data.success) return;

    const count = data.nao_lidas || 0;
    const badge = document.getElementById('notifBadge');
    const btn   = document.getElementById('notifBtn');
    if (!badge) return;

    if (count > 0) {
      badge.textContent = count > 99 ? '99+' : count;
      badge.style.display = '';
      if (count > this._ultimaContagem) {
        // Nova notificação: agitar sino
        btn?.classList.add('has-new');
        setTimeout(() => btn?.classList.remove('has-new'), 600);
      }
    } else {
      badge.style.display = 'none';
    }
    this._ultimaContagem = count;
  },

  /* ── Carregar lista de notificações ──────────────────────── */
  async _carregar() {
    const list   = document.getElementById('notifList');
    const footer = document.getElementById('notifFooterTxt');
    if (!list) return;

    list.innerHTML = '<div class="notif-loading"><i class="fa-solid fa-spinner fa-spin"></i></div>';

    const { ok, data } = await api(apiUrl('notificacoes/index.php?limit=20'));
    if (!ok || !data.success) {
      list.innerHTML = '<div class="notif-empty"><i class="fa-solid fa-triangle-exclamation"></i>Erro ao carregar.</div>';
      return;
    }

    const notifs = data.data || [];
    const naoLidas = data.nao_lidas || 0;

    if (footer) {
      footer.textContent = naoLidas > 0
        ? `${naoLidas} notificação(ões) não lida(s)`
        : 'Todas lidas';
    }

    if (!notifs.length) {
      list.innerHTML = '<div class="notif-empty"><i class="fa-solid fa-bell-slash"></i>Sem notificações.</div>';
      return;
    }

    const iconMap = {
      login_func:       'fa-right-to-bracket',
      logout_func:      'fa-right-from-bracket',
      presenca_entrada: 'fa-fingerprint',
      presenca_saida:   'fa-sign-out-alt',
      atrasado:         'fa-clock',
      faltoso:          'fa-calendar-xmark',
      novo_funcionario: 'fa-user-plus',
      acao_relevante:   'fa-bolt',
    };

    list.innerHTML = notifs.map(n => `
      <div class="notif-item ${n.lida == 0 ? 'nao-lida' : ''}"
           data-id="${n.id}" onclick="NotifModule._marcarLida(this, ${n.id})">
        <div class="notif-ico tipo-${n.tipo}">
          <i class="fa-solid ${iconMap[n.tipo] || 'fa-bell'}"></i>
        </div>
        <div class="notif-content">
          <div class="notif-titulo">${AdminApp._esc(n.titulo)}</div>
          ${n.mensagem ? `<div class="notif-msg">${AdminApp._esc(n.mensagem)}</div>` : ''}
          <div class="notif-tempo"><i class="fa-regular fa-clock" style="font-size:9px;margin-right:3px;"></i>${AdminApp._esc(n.tempo)}</div>
        </div>
      </div>`).join('');
  },

  /* ── Marcar item como lido ───────────────────────────────── */
  async _marcarLida(el, id) {
    if (!el.classList.contains('nao-lida')) return;
    el.classList.remove('nao-lida');
    el.style.opacity = '.6';

    await api(apiUrl('notificacoes/index.php?action=marcar'), {
      method: 'POST',
      body: JSON.stringify({ id }),
    });

    this._pollContagem();
  },

  /* ── Marcar todas como lidas ─────────────────────────────── */
  async _marcarTodas() {
    const { ok, data } = await api(apiUrl('notificacoes/index.php?action=marcar_todas'), {
      method: 'POST',
      body: '{}',
    });
    if (ok && data.success) {
      AdminApp.toast('Notificações marcadas como lidas.', 'ok');
      this._carregar();
      this._pollContagem();
    }
  },
};

/* ── Iniciar NotifModule junto com o AdminApp ──────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  // NotifModule precisa de ser iniciado após o DOM estar pronto
  // O AdminApp.init() já foi chamado acima — apenas adicionar este bloco
  NotifModule.init();
});
