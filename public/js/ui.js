/**
 * UI Globale: Router SPA, Menu Laterale e Modali
 */

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

/**
 * Gestione Navigazione SPA
 * @param {string} viewName - 'game' | 'helper' | 'list' | 'ranking' | 'stats'
 */
const VIEW_MAP = {
    game: 'view-game',
    helper: 'view-helper',
    list: 'view-lists',
    ranking: 'view-ranking',
    stats: 'view-stats'
};

function router(viewName, updateUrl = true) {
    let resolvedView = Object.prototype.hasOwnProperty.call(VIEW_MAP, viewName)
        ? viewName
        : 'game';
    let targetEl = document.getElementById(VIEW_MAP[resolvedView]);

    // Se la sezione non è nel DOM (es. utente non loggato su #ranking), ripiega su game
    if (!targetEl) {
        resolvedView = 'game';
        targetEl = document.getElementById(VIEW_MAP.game);
    }

    document.querySelectorAll('main > section').forEach(el => {
        el.classList.remove('active-view');
        el.classList.add('hidden-view');
    });

    if (targetEl) {
        targetEl.classList.remove('hidden-view');
        targetEl.classList.add('active-view');
    }

    // Carica automaticamente i dati del campionato la prima volta che si apre la sezione Ranking
    if (viewName === 'ranking' && typeof initChampionshipView === 'function') {
        initChampionshipView();
    }

    // Carica automaticamente i dati delle statistiche la prima volta che si apre la sezione Stats
    if (viewName === 'stats' && typeof initStatsView === 'function') {
        initStatsView();
    }

    // replaceState aggiorna l'URL senza aggiungere ogni cambio scheda alla cronologia
    if (updateUrl) {
        const newHash = '#' + resolvedView;
        if (window.location.hash !== newHash) {
            history.replaceState(null, '', newHash);
        }
    }

    window.scrollTo(0, 0);
}

function toggleMenu() {
    const menu = document.getElementById('side-menu');
    if (menu) menu.classList.toggle('open');
}

/* --- Modale Avvisi / Errori --- */

function closeAppModal() {
    const overlay = document.getElementById('app-modal-overlay');
    if (overlay) overlay.classList.remove('active');
}

function closeModalOnBackdrop(event) {
    if (event.target.id === 'app-modal-overlay') {
        closeAppModal();
    }
}

function showAppModal(title, message, type = 'info') {
    let overlay = document.getElementById('app-modal-overlay');
    const icons = {
        error: 'fa-circle-xmark',
        warning: 'fa-triangle-exclamation',
        success: 'fa-circle-check',
        info: 'fa-circle-info'
    };

    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'app-modal-overlay';
        overlay.className = 'modal-overlay';
        overlay.onclick = closeModalOnBackdrop;
        document.body.appendChild(overlay);
    }

    overlay.innerHTML = `
        <div class="modal-card modal-${escapeHtml(type)}" role="alertdialog" aria-modal="true">
            <div class="modal-icon"><i class="fa-solid ${icons[type] || icons.info}"></i></div>
            <h3 class="modal-title">${escapeHtml(title)}</h3>
            <p class="modal-message">${escapeHtml(message)}</p>
            <button type="button" class="btn btn-primary modal-close-btn" onclick="closeAppModal()">OK, got it.</button>
        </div>
    `;
    overlay.classList.add('active');
}

/* --- Modale Legenda Punteggi --- */

function openLegendModal() {
    const modal = document.getElementById('legend-modal-overlay');
    if (modal) modal.classList.add('active');
}

function closeLegendModal() {
    const modal = document.getElementById('legend-modal-overlay');
    if (modal) modal.classList.remove('active');
}

/* --- Chiusura unificata con tasto ESC --- */

document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    closeAppModal();
    closeLegendModal();
    if (typeof closeMonthPicker === 'function') {
        closeMonthPicker();
    }
});