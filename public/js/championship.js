/**
 * Gestione Campionato: Month Picker, AJAX, Podio e Tabellone
 */

const championshipState = {
    loadedYm: null
};

/**
 * Chiamata dal router quando si apre la vista 'ranking'
 */
function initChampionshipView() {
    const defaultYm = window.GWORDLE_CONFIG?.initialMonth;
    if (!championshipState.loadedYm && defaultYm) {
        loadChampionshipData(defaultYm);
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
}

/* --- Caricamento AJAX --- */

async function loadChampionshipData(ym) {
    const loader = document.getElementById('loadingIndicator');
    const noteEl = document.getElementById('championshipNote');
    const baseUrl = window.GWORDLE_CONFIG?.siteUrl || '';

    if (loader) loader.hidden = false;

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

        renderPodium(data.standings || []);
        renderScoreboard(data.players || [], data.rows || []);
    } catch (err) {
        console.error('Errore caricamento campionato:', err);
        showAppModal('Error', 'Unable to load championship data for the selected month.', 'error');
    } finally {
        if (loader) loader.hidden = true;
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

        const word = row.solution_word ? String(row.solution_word).trim().toUpperCase() : '';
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