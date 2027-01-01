/**
 * PWA: Service Worker & Install Prompt
 */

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

function isMobile() {
    const userAgent = navigator.userAgent || navigator.vendor || window.opera;
    return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(userAgent);
}

let deferredPrompt = null;

document.addEventListener('DOMContentLoaded', () => {
    const installBtn = document.getElementById('btn-install');
    if (!installBtn) return;

    installBtn.style.display = 'none';

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;

        if (isMobile()) {
            installBtn.style.display = 'block';
        }
    });

    installBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        if (!deferredPrompt) return;

        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;
        console.log(`User has ${outcome} the install`);
        deferredPrompt = null;
        installBtn.style.display = 'none';
    });

    window.addEventListener('appinstalled', () => {
        console.log('PWA successfully installed');
        installBtn.style.display = 'none';
        deferredPrompt = null;
    });
});