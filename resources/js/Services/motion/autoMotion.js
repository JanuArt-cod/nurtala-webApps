/**
 * Auto Motion Layer — NURTALA
 * Memberikan animasi masuk & scroll-reveal otomatis di semua halaman
 * tanpa mengubah struktur file .vue yang sudah berjalan.
 */

const EXISTING_MOTION_CLASSES = [
    'reveal-item',
    'nr-reveal',
    'nr-reveal-1',
    'nr-reveal-2',
    'nr-reveal-3',
    'worship-tile-pop',
    'worship-float',
    'worship-twinkle',
    'worship-beacon',
    'animate-spin',
    'animate-pulse',
    'animate-bounce',
];

const CANDIDATE_SELECTOR = [
    ':scope > section',
    ':scope > div > section',
    ':scope > div > div > section',
    ':scope > article',
    ':scope > div > article',
    ':scope > div > aside',
    ':scope > div > div > aside',
    '.nurtala-card',
    'section .grid > a',
    'section .grid > article',
].join(', ');

const INCLUDE_ADMIN = true;
const EASING = 'cubic-bezier(0.22, 1, 0.36, 1)';

const processed = new WeakSet();
let scrollObserver = null;
let bodyObserver = null;
let currentMain = null;
let rescanTimer = null;
let initialized = false;

function prefersReducedMotion() {
    if (typeof window === 'undefined' || !window.matchMedia) return false;
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function isQuranReaderPage() {
    const path = window.location.pathname || '';
    return /^\/(quran|belajar-al-quran)\/surah\//.test(path);
}

function isTasbihPage() {
    return (window.location.pathname || '').startsWith('/ibadah/tasbih');
}

function isAdminPage() {
    return (window.location.pathname || '').startsWith('/admin');
}

function hasExistingMotionClass(el) {
    return EXISTING_MOTION_CLASSES.some((cls) => el.classList.contains(cls));
}

function shouldSkip(el) {
    if (!el || el.nodeType !== 1) return true;
    if (processed.has(el)) return true;
    if (hasExistingMotionClass(el)) return true;

    // Hindari elemen overlay, dialog, navigasi, form, tabel, dan area yang ditandai manual
    if (
        el.closest(
            '[role="dialog"], [aria-busy="true"], [data-no-auto-motion], header, nav, footer, form, table',
        )
    ) {
        return true;
    }

    // Jaga integritas bacaan Al-Qur'an & teks Arab (tidak digerakkan saat scroll)
    if (el.classList.contains('arabic-text') || el.querySelector('.arabic-text')) {
        return true;
    }

    // Hindari mengubah containment elemen fixed/sticky
    const style = window.getComputedStyle(el);
    if (style.position === 'fixed' || style.display === 'none' || style.visibility === 'hidden') {
        return true;
    }

    const rect = el.getBoundingClientRect();
    if (rect.width === 0 || rect.height === 0) return true;

    return false;
}

function hasSelectedAncestor(el, selectedSet, boundary) {
    let parent = el.parentElement;
    while (parent && parent !== boundary) {
        if (selectedSet.has(parent)) return true;
        parent = parent.parentElement;
    }
    return false;
}

function playReveal(el, { delay = 0, duration = 420, distance = 14, opacityFrom = 0 } = {}) {
    if (processed.has(el)) return;
    processed.add(el);

    if (typeof el.animate !== 'function' || prefersReducedMotion()) return;

    const keyframes =
        distance > 0
            ? [
                  { opacity: opacityFrom, transform: `translate3d(0, ${distance}px, 0) scale(0.992)` },
                  { opacity: 1, transform: 'translate3d(0, 0, 0) scale(1)' },
              ]
            : [{ opacity: opacityFrom }, { opacity: 1 }];

    // fill: 'backwards' menjaga elemen kembali tanpa transform permanen setelah selesai
    el.animate(keyframes, {
        duration,
        delay,
        easing: EASING,
        fill: 'backwards',
    });
}

function scanMain(mainEl) {
    if (!mainEl || prefersReducedMotion()) return;
    if (isAdminPage() && !INCLUDE_ADMIN) return;

    // Halaman Pembaca Al-Qur'an: hanya fade sangat halus pada header, ayat tetap diam
    if (isQuranReaderPage()) {
        const topHeader = mainEl.querySelector(':scope > section:first-child');
        if (topHeader && !processed.has(topHeader) && !topHeader.querySelector('.arabic-text')) {
            playReveal(topHeader, { delay: 0, duration: 300, distance: 0, opacityFrom: 0.78 });
        }
        return;
    }

    // Halaman Tasbih: hanya fade ringan pada wrapper agar tombol tap tetap instan 0ms
    if (isTasbihPage()) {
        const firstBlock = mainEl.firstElementChild;
        if (firstBlock && !processed.has(firstBlock)) {
            playReveal(firstBlock, { delay: 0, duration: 280, distance: 6, opacityFrom: 0.75 });
        }
        return;
    }

    const rawNodes = Array.from(mainEl.querySelectorAll(CANDIDATE_SELECTOR));
    const filtered = rawNodes.filter((el) => !shouldSkip(el));
    const selectedSet = new Set(filtered);
    const targets = filtered.filter((el) => !hasSelectedAncestor(el, selectedSet, mainEl));

    if (!targets.length) return;

    const vh = window.innerHeight || 800;
    let aboveIdx = 0;

    if (!scrollObserver && 'IntersectionObserver' in window) {
        scrollObserver = new IntersectionObserver(
            (entries) => {
                let batchIdx = 0;
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    const el = entry.target;
                    scrollObserver?.unobserve(el);
                    playReveal(el, {
                        delay: Math.min(batchIdx, 5) * 50,
                        duration: 460,
                        distance: 16,
                        opacityFrom: 0,
                    });
                    batchIdx += 1;
                });
            },
            { rootMargin: '0px 0px -28px 0px', threshold: 0.04 },
        );
    }

    targets.forEach((el) => {
        const rect = el.getBoundingClientRect();
        const isInInitialView = rect.top < vh * 0.96 && rect.bottom > 0;

        if (isInInitialView || !scrollObserver) {
            playReveal(el, {
                delay: Math.min(aboveIdx, 6) * 55,
                duration: 420,
                distance: 12,
                opacityFrom: 0.15,
            });
            aboveIdx += 1;
        } else {
            scrollObserver.observe(el);
        }
    });
}

function attachToCurrentMain(forceRescan = false) {
    const mainEl = document.querySelector('main');
    if (!mainEl) return;

    if (mainEl === currentMain && !forceRescan) return;

    if (mainEl !== currentMain) {
        scrollObserver?.disconnect();
        scrollObserver = null;
        currentMain = mainEl;
    }

    scanMain(mainEl);

    // Satu pengecekan ulang singkat untuk kartu yang baru tampil setelah fetch API awal
    clearTimeout(rescanTimer);
    rescanTimer = setTimeout(() => {
        if (currentMain && document.body.contains(currentMain)) {
            scanMain(currentMain);
        }
    }, 550);
}

export function initAutoMotion() {
    if (initialized || typeof window === 'undefined' || typeof document === 'undefined') return;
    initialized = true;

    const boot = () => {
        attachToCurrentMain(true);

        let rafPending = false;
        bodyObserver = new MutationObserver(() => {
            if (rafPending) return;
            rafPending = true;
            window.requestAnimationFrame(() => {
                rafPending = false;
                attachToCurrentMain(false);
            });
        });

        bodyObserver.observe(document.body, { childList: true, subtree: true });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
}