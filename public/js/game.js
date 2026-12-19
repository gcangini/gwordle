/**
 * Funzionalità Wordle: BOT Share, Helper e Words List
 */

const COLORS = ['gray', 'yellow', 'green'];

function shareWhatsApp(text) {
    const url = 'https://wa.me/?text=' + encodeURIComponent(text);
    window.open(url, '_blank');
}

/**
 * Cambio colore tassello nell'Helper
 */
function cycleColor(element, index, inputId) {
    const currentColor = COLORS.find(c => element.classList.contains(c)) || 'gray';
    const currentIndex = COLORS.indexOf(currentColor);
    const nextIndex = (currentIndex + 1) % COLORS.length;
    const nextColor = COLORS[nextIndex];

    element.classList.remove(currentColor);
    element.classList.add(nextColor);

    const inputEl = document.getElementById(inputId);
    if (inputEl) {
        const chars = inputEl.value.split('');
        chars[index] = String(nextIndex);
        inputEl.value = chars.join('');
    }
}

/**
 * Inserisce una parola cliccata dai risultati dell'Helper nel campo input
 */
function addWord(word) {
    const input = document.getElementById('add-word');
    const button = document.getElementById('add-btn');
    if (!input || !button) return;
    input.value = word;
    button.click();
}

/**
 * Ricerca RegExp sulla lista parole in cache
 */
function searchWords() {
    const words = (window.GWORDLE_CONFIG && Array.isArray(window.GWORDLE_CONFIG.words))
        ? window.GWORDLE_CONFIG.words
        : [];

    const patternEl = document.getElementById('pattern');
    const pattern = patternEl ? patternEl.value.trim() : '';
    if (!pattern) return words;

    try {
        const regex = new RegExp(pattern.toUpperCase());
        return words.filter(item => regex.test(item.word));
    } catch (e) {
        showAppModal('Invalid RegExp', 'The search pattern is not a valid regular expression.', 'warning');
        return [];
    }
}

/**
 * Rendering della Words List
 */
function printWords() {
    const wl = document.getElementById('word-list');
    const template = document.getElementById('word-template');
    const num = document.getElementById('word-num');
    const cOfficialEl = document.getElementById('check-official');
    const cExtEl = document.getElementById('check-ext');
    const cWordleEl = document.getElementById('check-wordle');

    if (!wl || !template || !num) return;

    const cOfficial = cOfficialEl ? cOfficialEl.checked : true;
    const cExt = cExtEl ? cExtEl.checked : false;
    const cWordle = cWordleEl ? cWordleEl.checked : false;

    wl.innerHTML = '';
    const fragment = document.createDocumentFragment();

    let count = 0;
    const filtered = searchWords();

    filtered.forEach(item => {
        const clone = template.content.cloneNode(true);
        const wordEl = clone.querySelector('.word');
        const metaEl = clone.querySelector('.meta');
        wordEl.textContent = item.word;

        let shouldAdd = false;
        if (item.wordle) {
            if (cWordle) {
                wordEl.classList.add('wordle');
                metaEl.textContent = `#${item.wordle} • ${item.day}`;
                shouldAdd = true;
            }
        } else if (item.ext == 1) {
            if (cExt) {
                wordEl.classList.add('ext');
                metaEl.textContent = 'ext';
                shouldAdd = true;
            }
        } else {
            if (cOfficial) {
                wordEl.classList.add('official');
                metaEl.textContent = '';
                shouldAdd = true;
            }
        }

        if (shouldAdd) {
            fragment.appendChild(clone);
            count++;
        }
    });

    wl.appendChild(fragment);
    num.textContent = String(count);
}