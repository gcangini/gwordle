/**
 * Bootstrap applicazione al caricamento del DOM
 */

document.addEventListener('DOMContentLoaded', () => {
    if (typeof printWords === 'function') {
        printWords();
    }

    const initialView = window.GWORDLE_CONFIG?.initialView || 'game';
    if (typeof router === 'function') {
        router(initialView);
    }
});