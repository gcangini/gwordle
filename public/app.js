/**
 * PRIVATE WORDLE PWA Logic
 */

// Configurazione Colori Helper (rispetta l'ordine originale: Gray -> Yellow -> Green)
const COLORS = ["gray", "yellow", "green"];
// Mappatura per il valore nascosto dell'input (0, 1, 2)
const COLOR_MAP = { "gray": 0, "yellow": 1, "green": 2 };

/**
 * Gestione Navigazione SPA (Single Page Application)
 * @param {string} viewName - Nome della vista da mostrare ('game', 'helper', 'list', etc.)
 */
function router(viewName) {
    // Nascondi tutte le sezioni
    document.querySelectorAll('main > section').forEach(el => {
        el.classList.remove('active-view');
        el.classList.add('hidden-view');
    });

    let targetId = 'view-game'; // Default

    // Mappa i nomi delle rotte agli ID delle sezioni
    if (viewName === 'helper') {
        targetId = 'view-helper';
    } else if (viewName === 'list') {
        targetId = 'view-lists';
    } else if (viewName === 'ranking') {
        targetId = 'view-ranking';
    } else if (viewName === 'history') {
        targetId = 'view-history';
    }

    // Mostra la sezione target
    const targetEl = document.getElementById(targetId);
    if (targetEl) {
        targetEl.classList.remove('hidden-view');
        targetEl.classList.add('active-view');
    }

    // Scrolla in cima
    window.scrollTo(0, 0);
}

/**
 * Toggle Menu Hamburger
 */
function toggleMenu() {
    const menu = document.getElementById('side-menu');
    menu.classList.toggle('open');
}

/**
 * Condivisione WhatsApp (Presa dal codice originale)
 */
function shareWhatsApp(text) {
    const url = "https://wa.me/?text=" + encodeURIComponent(text);
    window.open(url, "_blank");
}

/**
 * Logica Helper: Cambio Colore
 * @param {HTMLElement} element - Il div del tassello cliccato
 * @param {number} index - L'indice della lettera (0-4)
 * @param {string} inputId - L'ID dell'input hidden che contiene la stringa "01201"
 */
function cycleColor(element, index, inputId) {
    // Determina il colore attuale
    let currentColor = COLORS.find(c => element.classList.contains(c)) || "gray";
    let currentIndex = COLORS.indexOf(currentColor);

    // Calcola il prossimo colore
    let nextIndex = (currentIndex + 1) % COLORS.length;
    let nextColor = COLORS[nextIndex];

    // Aggiorna classi CSS
    element.classList.remove(currentColor);
    element.classList.add(nextColor);

    // Aggiorna il valore nell'input hidden
    const inputEl = document.getElementById(inputId);
    if (inputEl) {
        let currentVal = inputEl.value; // es. "01002"
        // Sostituisci il carattere all'indice specificato
        let chars = currentVal.split('');
        chars[index] = nextIndex;
        inputEl.value = chars.join('');
        // console.log(`Aggiornato ${inputId}: ${inputEl.value}`);
    }
}

function closeAppModal() {
    const overlay = document.getElementById('app-modal-overlay');
    if (overlay) {
        overlay.classList.remove('active');
    }
}

function closeModalOnBackdrop(event) {
    if (event.target.id === 'app-modal-overlay') {
        closeAppModal();
    }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeAppModal();
    }
});

// Helper opzionale per invocare lo stesso pop-up anche lato client (JS)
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
        <div class="modal-card modal-${type}" role="alertdialog" aria-modal="true">
            <div class="modal-icon"><i class="fa-solid ${icons[type] || icons.info}"></i></div>
            <h3 class="modal-title">${title}</h3>
            <p class="modal-message">${message}</p>
            <button type="button" class="btn btn-primary modal-close-btn" onclick="closeAppModal()">OK, ho capito</button>
        </div>
    `;
    overlay.classList.add('active');
}

/**
 * Apertura / Chiusura Pop-up Legenda
 */
function openLegendModal() {
    const modal = document.getElementById('legend-modal-overlay');
    if (modal) modal.classList.add('active');
}

function closeLegendModal() {
    const modal = document.getElementById('legend-modal-overlay');
    if (modal) modal.classList.remove('active');
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeLegendModal();
});

/**
 * Popola automaticamente la tabella (31 righe + AVG. TRIES + POINTS)
 * @param {Array<string>} players - es. ['Cangio', 'Cea', 'Fausto', 'Linda', 'pW01']
 * @param {Array<Object>} rows - es. [{ date: '2026-12-01', num: 1991, scores: [3, 2, 2, 2, 3] }, ...]
 */
function renderScoreboard(players, rows) {
    const tbody = document.getElementById('schema-tbody');
    const tfoot = document.getElementById('schema-tfoot');
    if (!tbody || !tfoot) return;

    const totalPoints = new Array(players.length).fill(0);
    const sumTries = new Array(players.length).fill(0);
    const countPlayed = new Array(players.length).fill(0);

    tbody.innerHTML = rows.map(row => {
        // Trova il punteggio minimo valido (1..6) del giorno per evidenziare i vincitori
        const validNums = row.scores.filter(s => typeof s === 'number' && s >= 1 && s <= 6);
        const minScore = validNums.length ? Math.min(...validNums) : null;
        const winnersCount = minScore !== null ? validNums.filter(s => s === minScore).length : 0;

        // Formatta data compatta "MM-DD" per mobile (es. "2026-12-01" -> "12-01")
        const shortDate = row.date.length >= 10 ? row.date.slice(5) : row.date;

        const cellsHtml = row.scores.map((val, idx) => {
            if (val === null || val === '' || val === undefined) {
                return `<td></td>`;
            }
            if (val === '-') {
                return `<td class="score-none">-</td>`;
            }
            if (String(val).toUpperCase() === 'X') {
                totalPoints[idx] -= 1;
                return `<td class="score-fail">X</td>`;
            }

            const numVal = Number(val);
            sumTries[idx] += numVal;
            countPlayed[idx] += 1;

            if (numVal === minScore) {
                if (winnersCount === 1) {
                    totalPoints[idx] += 3;
                    return `<td class="score-win">${numVal}</td>`;
                } else {
                    totalPoints[idx] += 2;
                    return `<td class="score-tied">${numVal}</td>`;
                }
            } else {
                totalPoints[idx] += 1;
                return `<td class="score-played">${numVal}</td>`;
            }
        }).join('');

        return `
            <tr>
                <td class="col-date">${shortDate}</td>
                <td class="col-num">${row.num}</td>
                ${cellsHtml}
            </tr>
        `;
    }).join('');

    // Calcola riga AVG. TRIES e riga POINTS
    const maxPts = Math.max(...totalPoints);

    const avgCells = players.map((_, idx) => {
        const avg = countPlayed[idx] > 0 ? (sumTries[idx] / countPlayed[idx]).toFixed(1) : '-';
        return `<td>${avg}</td>`;
    }).join('');

    const ptsCells = players.map((_, idx) => {
        const pts = totalPoints[idx];
        const cls = (pts === maxPts && pts > 0) ? ' class="top-points"' : '';
        return `<td${cls}>${pts}</td>`;
    }).join('');

    tfoot.innerHTML = `
        <tr class="row-avg">
            <td colspan="2" class="summary-label">AVG. TRIES</td>
            ${avgCells}
        </tr>
        <tr class="row-points">
            <td colspan="2" class="summary-label">POINTS</td>
            ${ptsCells}
        </tr>
    `;
}

/**
 * Service Worker
 */
// Check if servce worker is supported
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js')
            .then(registration => {
                console.log('ServiceWorker registered with scope:', registration.scope);
            })
            .catch(error => {
                console.log('ServiceWorker registration failed:', error);
            });
    });
}

// Utility function to check if it is on mobile
function isMobile() {
    const userAgent = navigator.userAgent || navigator.vendor || window.opera;
    return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(userAgent);
}
// bottone per l'installazione
let deferredPrompt;
const installBtn = document.getElementById('btn-install');

if (installBtn) {
    installBtn.style.display = 'none';

    window.addEventListener('beforeinstallprompt', (e) => {
        // Prevent default browser's mini-infobar
        e.preventDefault();
        // Save the event (used after)
        deferredPrompt = e;
        // Show the install button ON MOBILE only
        if (isMobile()) {
            console.log("Mobile device: display install button");
            installBtn.style.display = 'block';
        } else {
            console.log("Desktop device: hide install button");
        }
    });

    installBtn.addEventListener('click', async () => {
        if (deferredPrompt) {
            // Show native installation prompt
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            console.log(`User has ${outcome} the install`);
            deferredPrompt = null;
            installBtn.style.display = 'none';
        }
    });

    // after install
    window.addEventListener('appinstalled', (evt) => {
        console.log('PWA successfully installed');
        // Install button always hidden
        installBtn.style.display = 'none';
        deferredPrompt = null;
    });
}

/**
 * Genera dinamicamente il podio gestendo qualsiasi combinazione di pari merito
 * @param {Array<{name: string, points: number}>} standings
 * @param {string} containerId - Default 'podium-container'
 */
function renderPodium(standings, containerId = 'podium-container') {
    const container = document.getElementById(containerId);
    if (!container || !Array.isArray(standings) || standings.length === 0) return;

    // 1. Ordina i giocatori per punteggio decrescente
    const sorted = [...standings].sort((a, b) => b.points - a.points);

    // 2. Assegna il piazzamento (1, 1, 3 / 1, 2, 2 / 1, 2, 3, 3)
    const ranked = sorted.map((player, idx) => {
        const rank = (idx > 0 && player.points === sorted[idx - 1].points)
            ? null // verrà ereditato dal precedente
            : idx + 1;
        return { ...player, rank };
    });

    for (let i = 1; i < ranked.length; i++) {
        if (ranked[i].rank === null) {
            ranked[i].rank = ranked[i - 1].rank;
        }
    }

    // 3. Filtra solo chi sale sul podio (posizioni 1, 2, 3)
    const firsts  = ranked.filter(p => p.rank === 1);
    const seconds = ranked.filter(p => p.rank === 2);
    const thirds  = ranked.filter(p => p.rank === 3);

    // 4. Disposizione visiva delle colonne:
    // - Se c'è un solo 1° posto e almeno un 2°: [2° a sinistra, 1° al centro, eventuali altri 2° e 3° a destra]
    // - Se ci sono più 1° posti a pari merito: [tutti i 1° posti affiancati, poi eventuali 3° a destra]
    let orderedColumns = [];
    if (firsts.length === 1 && seconds.length >= 1) {
        orderedColumns = [
            seconds[0],
            firsts[0],
            ...seconds.slice(1),
            ...thirds
        ];
    } else {
        orderedColumns = [
            ...firsts,
            ...seconds,
            ...thirds
        ];
    }

    // 5. Render HTML
    container.innerHTML = orderedColumns.map(p => `
        <div class="podium-col rank-${p.rank}">
            <div class="podium-player" title="${p.name}">${p.name}</div>
            <div class="podium-step">
                <span class="podium-rank">${p.rank}°</span>
                <span class="podium-pts">${p.points} pt</span>
            </div>
        </div>
    `).join('');
}

/**
 * Inizializza i filtri per anno nella modale dei mesi
 */
function initYearFilters() {
    const filterBar = document.getElementById('year-filter-bar');
    const options = document.querySelectorAll('#month-scroll-list .month-option');
    if (!filterBar || options.length === 0) return;

    // Estrae gli anni unici presenti nell'elenco (es. ['2026', '2025', '2024', '2023'])
    const years = [...new Set(Array.from(options).map(opt => opt.dataset.year).filter(Boolean))];

    // Se c'è un solo anno disponibile, nasconde la barra filtri
    if (years.length <= 1) {
        filterBar.style.display = 'none';
        return;
    }

    const pillsHtml = [
        `<button type="button" class="year-pill active" data-filter-year="all" onclick="filterMonthsByYear('all', this)">Tutti (${options.length})</button>`,
        ...years.map(y => `<button type="button" class="year-pill" data-filter-year="${y}" onclick="filterMonthsByYear('${y}', this)">${y}</button>`)
    ];

    filterBar.innerHTML = pillsHtml.join('');
}

function filterMonthsByYear(year, pillBtn) {
    document.querySelectorAll('#year-filter-bar .year-pill').forEach(p => p.classList.remove('active'));
    if (pillBtn) pillBtn.classList.add('active');

    document.querySelectorAll('#month-scroll-list .month-option').forEach(opt => {
        opt.style.display = (year === 'all' || opt.dataset.year === year) ? 'flex' : 'none';
    });
}

function openMonthPicker() {
    const overlay = document.getElementById('month-picker-overlay');
    const trigger = document.getElementById('btn-select-month');
    if (!overlay) return;

    // Genera i filtri anno la prima volta
    const filterBar = document.getElementById('year-filter-bar');
    if (filterBar && filterBar.children.length === 0) {
        initYearFilters();
    }

    overlay.classList.add('active');
    if (trigger) trigger.setAttribute('aria-expanded', 'true');

    // Porta automaticamente il mese attivo al centro della lista visibile
    const activeOpt = overlay.querySelector('.month-option.active');
    if (activeOpt) {
        setTimeout(() => {
            activeOpt.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }, 50);
    }
}

function closeMonthPicker() {
    const overlay = document.getElementById('month-picker-overlay');
    const trigger = document.getElementById('btn-select-month');
    if (overlay) overlay.classList.remove('active');
    if (trigger) trigger.setAttribute('aria-expanded', 'false');
}

/**
 * Gestisce il click su un mese dell'elenco
 */
function selectMonth(optionBtn) {
    const ym = optionBtn.dataset.ym; // es. "2026-10"
    const label = optionBtn.querySelector('.month-name').textContent.trim();

    // 1. Aggiorna stato visivo nella lista e sul bottone header
    document.querySelectorAll('#month-scroll-list .month-option').forEach(opt => opt.classList.remove('active'));
    optionBtn.classList.add('active');

    const labelEl = document.getElementById('current-month-label');
    if (labelEl) labelEl.textContent = label;

    closeMonthPicker();

    // 2. Aggiornamento dati lato PHP:
    // OPZIONE A (Reload classico con parametro GET in CodeIgniter):
    // window.location.href = `${ciSiteURL}/history?month=${encodeURIComponent(ym)}`;

    // OPZIONE B (Aggiornamento dinamico SPA via fetch JSON senza ricaricare la pagina):
    loadChampionshipData(ym);
}

/**
 * Esempio di caricamento asincrono dal controller PHP (Opzione B)
 */
async function loadChampionshipData(ym) {
    try {
        const res = await fetch(`${ciSiteURL}/championship/data/${encodeURIComponent(ym)}`);
        if (!res.ok) throw new Error('Errore caricamento mese');
        const data = await res.json();
        // Atteso: { players: [...], rows: [...], standings: [...] }
        renderPodium(data.standings);
        renderScoreboard(data.players, data.rows);
    } catch (err) {
        console.error(err);
    }
}
