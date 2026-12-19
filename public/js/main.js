/**
 * Bootstrap applicazione al caricamento del DOM
 */

document.addEventListener('DOMContentLoaded', () => {
    if (typeof printWords === 'function') printWords();

    const hashView = window.location.hash.slice(1).trim();
    const isKnownHash = Object.prototype.hasOwnProperty.call(VIEW_MAP, hashView);
    const initialView = isKnownHash
        ? hashView
        : (window.GWORDLE_CONFIG?.initialView || 'game');

    if (typeof router === 'function') router(initialView, isKnownHash);

    if (typeof updateCurrentMonthButton === 'function') updateCurrentMonthButton(window.GWORDLE_CONFIG?.initialMonth || '');

    if (typeof initChampionshipSwipe === 'function') initChampionshipSwipe();
});

