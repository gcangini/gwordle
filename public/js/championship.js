/**
 * Gestione Campionato: Month Picker, AJAX, Podio e Tabellone
 */

const championshipState = {
    loadedYm: null,
    skipAutoInit: false
};

/**
 * Chiamata dal router quando si apre la vista 'ranking'
 */
function initChampionshipView() {
    if (championshipState.skipAutoInit) return;
    const defaultYm = window.GWORDLE_CONFIG?.initialMonth;
    if (!championshipState.loadedYm && defaultYm) {
        loadChampionshipData(defaultYm);
    }
}

/**
 * Apre la vista Ranking direttamente su un mese specifico (es. click da Hall of Champions)
 * evitando la doppia fetch sul mese di default.
 * @param {string} ym - formato 'YYYY-MM'
 */
function openChampionshipMonth(ym) {
    if (!ym) return;

    // Se quel mese è già caricato a schermo, basta passare alla vista ranking
    if (championshipState.loadedYm === ym) {
        if (typeof router === 'function') router('ranking');
        return;
    }

    // Disattiva temporaneamente l'auto-caricamento del mese di default durante il cambio vista
    championshipState.skipAutoInit = true;
    try {
        if (typeof router === 'function') router('ranking');
    } finally {
        championshipState.skipAutoInit = false;
    }

    if (typeof hideSolutionTooltip === 'function') hideSolutionTooltip();

    // Cerca il mese nel picker per aggiornare etichetta, stato attivo e lanciare la fetch
    const targetBtn = Array.from(document.querySelectorAll('#month-scroll-list .month-option'))
        .find(el => el.dataset.ym === ym);

    if (targetBtn) {
        selectMonth(targetBtn);
    } else {
        // Fallback se il mese non fosse presente nella lista del picker
        const labelEl = document.getElementById('current-month-label');
        if (labelEl) labelEl.textContent = ym;
        loadChampionshipData(ym);
    }
}

/* --- Month Picker & Filtro Anni --- */

function initYearFilters() {
    const filterBar = document.getElementById('year-filter-bar');
    const options = document.querySelectorAll('#month-scroll-list .month-option');
    if (!filterBar || options.length === 0) return;

    const years = [...new Set(Array.from(options).map(opt => opt.dataset.year).filter(Boolean))];

    if (years.length <= 1) {
        filterBar.style.display = 'none';
        return;
    }

    const pillsHtml = [
        `<button type="button" class="year-pill active" data-filter-year="all" onclick="filterMonthsByYear('all', this)">All (${options.length})</button>`,
        ...years.map(y => `<button type="button" class="year-pill" data-filter-year="${escapeHtml(y)}" onclick="filterMonthsByYear('${escapeHtml(y)}', this)">${escapeHtml(y)}</button>`)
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

    const filterBar = document.getElementById('year-filter-bar');
    if (filterBar && filterBar.children.length === 0) {
        initYearFilters();
    }

    overlay.classList.add('active');
    if (trigger) trigger.setAttribute('aria-expanded', 'true');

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

function selectMonth(optionBtn) {
    const ym = optionBtn.dataset.ym;
    const label = optionBtn.querySelector('.month-name').textContent.trim();

    document.querySelectorAll('#month-scroll-list .month-option').forEach(opt => opt.classList.remove('active'));
    optionBtn.classList.add('active');

    const labelEl = document.getElementById('current-month-label');
    if (labelEl) labelEl.textContent = label;

    closeMonthPicker();
    loadChampionshipData(ym);
    //updateCurrentMonthButton(ym);
}

/* --- Caricamento AJAX --- */

async function loadChampionshipData(ym) {
    const noteEl = document.getElementById('championshipNote');
    const baseUrl = window.GWORDLE_CONFIG?.siteUrl || '';

    try {
        const res = await fetch(`${baseUrl}/championship/data/${encodeURIComponent(ym)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }

        const data = await res.json();
        championshipState.loadedYm = ym;

        if (noteEl) {
            if (data.note) {
                noteEl.textContent = data.note;
                noteEl.hidden = false;
            } else {
                noteEl.textContent = '';
                noteEl.hidden = true;
            }
        }

        updateCurrentMonthButton(ym, data.players || [], data.rows || []);
        renderPodium(data.standings || []);
        renderScoreboard(data.players || [], data.rows || []);
    } catch (err) {
        console.error('Errore caricamento campionato:', err);
        showAppModal('Error', 'Unable to load championship data for the selected month.', 'error');
    }
}

/* --- Rendering Podio --- */

/**
 * @param {Array<{name: string, points: number}>} standings
 * @param {string} containerId
 */
function renderPodium(standings, containerId = 'podium-container') {
    const container = document.getElementById(containerId);
    if (!container) return;

    if (!Array.isArray(standings) || standings.length === 0) {
        container.innerHTML = '';
        return;
    }

    const sorted = [...standings].sort((a, b) => b.points - a.points);

    const ranked = sorted.map((player, idx) => ({
        ...player,
        rank: (idx > 0 && player.points === sorted[idx - 1].points) ? null : idx + 1
    }));

    for (let i = 1; i < ranked.length; i++) {
        if (ranked[i].rank === null) {
            ranked[i].rank = ranked[i - 1].rank;
        }
    }

    const firsts = ranked.filter(p => p.rank === 1);
    const seconds = ranked.filter(p => p.rank === 2);
    const thirds = ranked.filter(p => p.rank === 3);

    let orderedColumns = [];
    if (firsts.length === 1 && seconds.length >= 1) {
        orderedColumns = [seconds[0], firsts[0], ...seconds.slice(1), ...thirds];
    } else {
        orderedColumns = [...firsts, ...seconds, ...thirds];
    }

    container.innerHTML = orderedColumns.map(p => `
        <div class="podium-col rank-${p.rank}">
            <div class="podium-player" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</div>
            <div class="podium-step">
                <span class="podium-rank">${p.rank}°</span>
                <span class="podium-pts">${p.points} pt</span>
            </div>
        </div>
    `).join('');
}

/* --- Rendering Tabellone Giornaliero --- */

/**
 * Rendering tabellone giornaliero leggendo direttamente i dati pre-calcolati da Championship::getData()
 * @param {Array<Object>} players - es. [{ id, name, points, avg_tries, ... }]
 * @param {Array<Object>} rows - es. [{ date, wordle_num, scores: { [userId]: { display, status, ... } } }]
 */
function renderScoreboard(players, rows) {
    const thead = document.getElementById('schema-thead');
    const tbody = document.getElementById('schema-tbody');
    const tfoot = document.getElementById('schema-tfoot');
    if (!thead || !tbody || !tfoot) return;

    if (!Array.isArray(players) || players.length === 0) {
        thead.innerHTML = '';
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:1rem;">No data available for this month.</td></tr>';
        tfoot.innerHTML = '';
        return;
    }

    const statusClassMap = {
        single_winner: 'score-win',
        tied_winner: 'score-tied',
        played: 'score-played',
        not_solved: 'score-fail',
        not_played: 'score-none'
    };

    // 1. Intestazione dinamica
    thead.innerHTML = `
        <tr>
            <th class="col-date">date</th>
            <th class="col-num">#</th>
            ${players.map(p => `<th>${escapeHtml(p.name)}</th>`).join('')}
        </tr>
    `;

    // 2. Righe giornaliere (senza ricalcolare punti o vincitori in JS)
    tbody.innerHTML = rows.map(row => {
        const scoresObj = row.scores || {};
        // Se nessuno ha giocato quella giornata -> celle vuote; altrimenti assenza singola -> '-'
        const anyPlayed = Object.values(scoresObj).some(c => c && c.status !== 'not_played');
        const shortDate = row.date && row.date.length >= 10 ? row.date.slice(5) : (row.date || '');
        const gameNum = row.wordle_num ?? row.num ?? '';

        const cellsHtml = players.map(p => {
            const cell = scoresObj[p.id];
            if (!anyPlayed || !cell) {
                return '<td></td>';
            }

            const status = cell.status || 'not_played';
            const cls = statusClassMap[status] || '';
            const label = status === 'not_played' ? '-' : (cell.display ?? '');

            return `<td${cls ? ` class="${cls}"` : ''}>${escapeHtml(label)}</td>`;
        }).join('');

        const word = row.word ? String(row.word).trim().toUpperCase() : '';
        const dataAttrs = word
            ? `data-solution="${escapeHtml(word)}" data-wordle-num="${escapeHtml(gameNum)}" role="button" tabindex="0"`
            : '';
        const solClass = word ? ' has-solution' : '';

        return `
    <tr>
        <td class="col-date">${escapeHtml(shortDate)}</td>
        <td class="col-num${solClass}" ${dataAttrs}>${escapeHtml(gameNum)}</td>
        ${cellsHtml}
    </tr>
`;
    }).join('');

    // 3. Footer con AVG. TRIES e POINTS calcolati dal server
    const maxPts = Math.max(...players.map(p => Number(p.points) || 0));

    const avgCells = players.map(p => {
        const avg = (p.avg_tries !== null && p.avg_tries !== undefined)
            ? Number(p.avg_tries).toFixed(1)
            : '-';
        return `<td>${avg}</td>`;
    }).join('');

    const ptsCells = players.map(p => {
        const pts = Number(p.points) || 0;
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

    initSolutionTooltipEvents();
}

/* --- Tooltip Soluzione (hover su desktop, tap su mobile) --- */

let solutionTooltipInitialized = false;
let activeSolutionCell = null;
let isSolutionTooltipPinned = false;

function getSolutionTooltipEl() {
    let tip = document.getElementById('solution-tooltip');
    if (!tip) {
        tip = document.createElement('div');
        tip.id = 'solution-tooltip';
        tip.className = 'solution-tooltip';
        tip.setAttribute('role', 'tooltip');
        document.body.appendChild(tip);
    }
    return tip;
}

function positionSolutionTooltip(cell) {
    const tip = getSolutionTooltipEl();
    const rect = cell.getBoundingClientRect();
    const tipRect = tip.getBoundingClientRect();
    const margin = 8;
    const gap = 8;

    // Di default sopra la cella; se manca spazio vicino al bordo superiore, sotto
    let top = rect.top - tipRect.height - gap;
    if (top < margin) {
        top = rect.bottom + gap;
    }

    // Centra sulla cella restando dentro i bordi dello schermo
    let left = rect.left + (rect.width / 2) - (tipRect.width / 2);
    const maxLeft = window.innerWidth - tipRect.width - margin;
    left = Math.max(margin, Math.min(left, maxLeft));

    tip.style.top = `${top}px`;
    tip.style.left = `${left}px`;
}

function showSolutionTooltip(cell, pinned = false) {
    const word = cell.dataset.solution;
    if (!word) return;

    const num = cell.dataset.wordleNum;
    const tip = getSolutionTooltipEl();

    if (activeSolutionCell && activeSolutionCell !== cell) {
        activeSolutionCell.classList.remove('tooltip-active');
    }

    activeSolutionCell = cell;
    isSolutionTooltipPinned = pinned;
    cell.classList.add('tooltip-active');

    tip.innerHTML = num
        ? `<span class="solution-num">#${escapeHtml(num)}</span> <span class="solution-word">${escapeHtml(word)}</span>`
        : `<span class="solution-word">${escapeHtml(word)}</span>`;

    // Prima posiziona, poi rende visibile (le dimensioni reali servono al calcolo)
    tip.classList.remove('visible');
    positionSolutionTooltip(cell);
    tip.classList.add('visible');
}

function hideSolutionTooltip() {
    const tip = document.getElementById('solution-tooltip');
    if (tip) tip.classList.remove('visible');
    if (activeSolutionCell) {
        activeSolutionCell.classList.remove('tooltip-active');
        activeSolutionCell = null;
    }
    isSolutionTooltipPinned = false;
}

function initSolutionTooltipEvents() {
    if (solutionTooltipInitialized) return;
    const tbody = document.getElementById('schema-tbody');
    if (!tbody) return;
    solutionTooltipInitialized = true;

    // Hover solo con mouse reale (ignorato su touch)
    tbody.addEventListener('pointerover', (e) => {
        if (e.pointerType !== 'mouse') return;
        const cell = e.target.closest('td.has-solution');
        if (!cell) return;
        if (isSolutionTooltipPinned && activeSolutionCell !== cell) return;
        showSolutionTooltip(cell, isSolutionTooltipPinned && activeSolutionCell === cell);
    });

    tbody.addEventListener('pointerout', (e) => {
        if (e.pointerType !== 'mouse') return;
        const cell = e.target.closest('td.has-solution');
        if (!cell || (e.relatedTarget && cell.contains(e.relatedTarget))) return;
        if (!isSolutionTooltipPinned) hideSolutionTooltip();
    });

    // Click / Tap: toggle (apre, sposta o richiude se si ritocca la stessa cella)
    tbody.addEventListener('click', (e) => {
        const cell = e.target.closest('td.has-solution');
        if (!cell) return;

        if (activeSolutionCell === cell && isSolutionTooltipPinned) {
            hideSolutionTooltip();
        } else {
            showSolutionTooltip(cell, true);
        }
    });

    // Accessibilità da tastiera (Invio / Spazio)
    tbody.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        const cell = e.target.closest('td.has-solution');
        if (!cell) return;
        e.preventDefault();
        if (activeSolutionCell === cell && isSolutionTooltipPinned) {
            hideSolutionTooltip();
        } else {
            showSolutionTooltip(cell, true);
        }
    });

    // Chiudi toccando fuori dalle celle data/#
    document.addEventListener('click', (e) => {
        if (!e.target.closest('#schema-tbody td.has-solution')) {
            hideSolutionTooltip();
        }
    });

    // Chiudi durante lo scroll (sia della pagina che orizzontale della tabella)
    document.addEventListener('scroll', hideSolutionTooltip, { passive: true, capture: true });

    // Chiudi con ESC
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') hideSolutionTooltip();
    });
}

/* --- Navigazione mesi tramite swipe orizzontale (mobile) --- */

let championshipSwipeInitialized = false;

function getSortedMonthOptions() {
    return Array.from(document.querySelectorAll('#month-scroll-list .month-option'))
        .filter(btn => btn.dataset.ym)
        .sort((a, b) => a.dataset.ym.localeCompare(b.dataset.ym));
}

function triggerChampionshipSwipeAnim(className) {
    const targets = [
        document.getElementById('podium-container'),
        document.querySelector('#view-ranking .schema-card')
    ].filter(Boolean);

    targets.forEach(el => {
        el.classList.remove('swipe-next', 'swipe-prev', 'swipe-edge-next', 'swipe-edge-prev');
        void el.offsetWidth; // riavvia l'animazione
        el.classList.add(className);
        el.addEventListener('animationend', () => el.classList.remove(className), { once: true });
    });
}

function navigateChampionshipMonth(direction) {
    const options = getSortedMonthOptions();
    if (options.length < 2) return false;

    const currentIndex = options.findIndex(btn => btn.classList.contains('active'));
    if (currentIndex === -1) return false;

    const targetIndex = currentIndex + direction;
    if (targetIndex < 0 || targetIndex >= options.length) {
        // Piccola risposta visiva se sei già al primo o all'ultimo mese disponibile
        triggerChampionshipSwipeAnim(direction > 0 ? 'swipe-edge-next' : 'swipe-edge-prev');
        return false;
    }

    const targetBtn = options[targetIndex];
    if (typeof hideSolutionTooltip === 'function') hideSolutionTooltip();

    triggerChampionshipSwipeAnim(direction > 0 ? 'swipe-next' : 'swipe-prev');

    if (typeof selectMonth === 'function') {
        selectMonth(targetBtn);
    } else {
        targetBtn.click();
    }
    return true;
}

function initChampionshipSwipe() {
    if (championshipSwipeInitialized) return;
    const view = document.getElementById('view-ranking');
    if (!view) return;
    championshipSwipeInitialized = true;

    let startX = null;
    let startY = null;
    let startTime = 0;
    let lastSwipeAt = 0;

    const MIN_DISTANCE = 60;   // px minimi di spostamento orizzontale
    const MAX_DURATION = 600;  // ms massimi per considerarlo uno swipe
    const AXIS_RATIO = 1.5;    // lo spostamento X deve battere Y di almeno 1.5x
    const EDGE_GUARD = 25;     // ignora i bordi per non rubare il gesto "Indietro" di sistema

    view.addEventListener('touchstart', (e) => {
        startX = null;

        if (e.touches.length !== 1) return;
        if (!view.classList.contains('active-view')) return;
        if (document.querySelector('.modal-overlay.active')) return;
        if (document.getElementById('side-menu')?.classList.contains('open')) return;

        const touch = e.touches[0];
        if (touch.clientX < EDGE_GUARD || touch.clientX > window.innerWidth - EDGE_GUARD) {
            return;
        }

        // Se la tabella ha scroll orizzontale attivo, lascia la priorità allo scroll delle colonne
        const scrollable = e.target.closest('.schema-wrapper');
        if (scrollable && scrollable.scrollWidth > scrollable.clientWidth + 1) {
            return;
        }

        startX = touch.clientX;
        startY = touch.clientY;
        startTime = Date.now();
    }, { passive: true });

    view.addEventListener('touchcancel', () => {
        startX = null;
    }, { passive: true });

    view.addEventListener('touchend', (e) => {
        if (startX === null || e.changedTouches.length !== 1) return;

        const touch = e.changedTouches[0];
        const dx = touch.clientX - startX;
        const dy = touch.clientY - startY;
        const elapsed = Date.now() - startTime;
        startX = null;

        if (elapsed > MAX_DURATION) return;
        if (Math.abs(dx) < MIN_DISTANCE) return;
        if (Math.abs(dx) <= Math.abs(dy) * AXIS_RATIO) return;

        const now = Date.now();
        if (now - lastSwipeAt < 300) return;
        lastSwipeAt = now;

        // Swipe verso sinistra (dx < 0) = mese successivo (+1)
        // Swipe verso destra  (dx > 0) = mese precedente (-1)
        // (Se preferisci la direzione opposta, inverti 1 e -1)
        navigateChampionshipMonth(dx < 0 ? 1 : -1);
    }, { passive: true });
}

/* --- Pulsante ritorno al mese corrente --- */

function getCurrentYm() {
    if (window.GWORDLE_CONFIG?.currentMonth) {
        return window.GWORDLE_CONFIG.currentMonth;
    }
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
}

function isMonthCompleted(ym, players = [], rows = []) {
    if (!ym || !Array.isArray(players) || players.length === 0 || !Array.isArray(rows) || rows.length === 0) {
        return false;
    }

    const [yearStr, monthStr] = ym.split('-');
    const year = Number(yearStr);
    const month = Number(monthStr);
    if (!year || !month) return false;

    // Ultimo giorno di calendario del mese (gestisce 28/29/30/31 e bisestili)
    const lastDayNum = new Date(year, month, 0).getDate();
    const lastDateStr = `${yearStr}-${monthStr.padStart(2, '0')}-${String(lastDayNum).padStart(2, '0')}`;

    const lastDayRow = rows.find(r => (r.date || '').slice(0, 10) === lastDateStr);
    if (!lastDayRow || !lastDayRow.scores) {
        return false;
    }

    // Mese consolidato quando tutti i giocatori del campionato hanno uno score nell'ultimo giorno
    return players.every(p => {
        const cell = lastDayRow.scores[p.id];
        return Boolean(cell && cell.status && cell.status !== 'not_played');
    });
}

function updateCurrentMonthButton(activeYm, players = [], rows = []) {
    const isCurrent = Boolean(activeYm && activeYm === getCurrentYm());
    const isProvisional = isCurrent && !isMonthCompleted(activeYm, players, rows);

    const btn = document.getElementById('btn-current-month');
    if (btn) {
        btn.hidden = (!activeYm || isCurrent);
    }

    const podium = document.getElementById('podium-container');
    if (podium) {
        podium.classList.toggle('is-provisional', isProvisional);
        podium.setAttribute(
            'aria-label',
            isProvisional ? 'Provisional podium (month in progress)' : 'Podium'
        );
    }
}

function goToCurrentMonth() {
    const currentYm = getCurrentYm();
    if (typeof hideSolutionTooltip === 'function') hideSolutionTooltip();

    const targetBtn = Array.from(document.querySelectorAll('#month-scroll-list .month-option'))
        .find(el => el.dataset.ym === currentYm);

    if (targetBtn && typeof selectMonth === 'function') {
        selectMonth(targetBtn);
        return;
    }

    // Fallback se il mese corrente non fosse ancora in monthsList
    if (typeof loadChampionshipData === 'function') {
        loadChampionshipData(currentYm);
    } else {
        window.location.reload();
    }
}