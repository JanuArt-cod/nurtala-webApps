import { onMounted, onUnmounted } from 'vue';

export function useScrollReveal(selector = '.reveal-item') {
    let observer;

    onMounted(() => {
        if (typeof window === 'undefined' || !('IntersectionObserver' in window)) return;
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;

        const elements = document.querySelectorAll(selector);
        if (!elements.length) return;

        observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { rootMargin: '0px 0px -24px 0px', threshold: 0.08 }
        );

        document.documentElement.classList.add('js-reveal-ready');
        elements.forEach((el) => observer.observe(el));
    });

    onUnmounted(() => {
        observer?.disconnect();
        document.documentElement.classList.remove('js-reveal-ready');
    });
}