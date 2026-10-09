<?php /* admin/includes/modal.php — Modal + Toast universais */ ?>

<!-- ══ MODAL UNIVERSAL ══ -->
<div class="modal-overlay" id="modalOverlay" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal-box" id="modalBox">
        <div class="modal-header">
            <div class="modal-title" id="modalTitle">Acção</div>
            <button class="modal-close" id="modalClose" aria-label="Fechar modal">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="modal-body" id="modalBody">
            <!-- Conteúdo injectado via JavaScript -->
        </div>
        <div class="modal-footer" id="modalFooter">
            <button class="btn-secondary" id="modalCancelBtn">Cancelar</button>
            <button class="btn-primary"   id="modalConfirmBtn">Confirmar</button>
        </div>
    </div>
</div>

<!-- ══ TOAST NOTIFICATIONS ══ -->
<div class="toast-container" id="toastContainer" aria-live="polite" aria-atomic="true"></div>
