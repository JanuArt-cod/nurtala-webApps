function notifyUpdateAvailable(registration) {
    window.dispatchEvent(
        new CustomEvent('nurtala:sw-update-available', {
            detail: { registration },
        })
    );
}

export function registerServiceWorker() {
    if (typeof window === 'undefined' || !('serviceWorker' in navigator)) return;

    const isLocalhost = ['localhost', '127.0.0.1'].includes(window.location.hostname);
    if (window.location.protocol !== 'https:' && !isLocalhost) return;

    const runRegister = () => {
        navigator.serviceWorker
            .register('/sw.js')
            .then((registration) => {
                if (registration.waiting && navigator.serviceWorker.controller) {
                    notifyUpdateAvailable(registration);
                }

                registration.addEventListener('updatefound', () => {
                    const installing = registration.installing;
                    if (!installing) return;

                    installing.addEventListener('statechange', () => {
                        if (
                            installing.state === 'installed' &&
                            navigator.serviceWorker.controller
                        ) {
                            notifyUpdateAvailable(registration);
                        }
                    });
                });
            })
            .catch(() => {
                // Jangan mengganggu render aplikasi bila registrasi SW ditolak browser
            });
    };

    if (document.readyState === 'complete') {
        runRegister();
    } else {
        window.addEventListener('load', runRegister, { once: true });
    }
}
