<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

const hasUpdate = ref(false);
const isUpdating = ref(false);

let activeRegistration = null;
let hasReloaded = false;
let isMounted = true;
let fallbackTimer = null;

function handleUpdateAvailable(event) {
    const registration = event?.detail?.registration || null;
    if (!registration?.waiting) return;
    activeRegistration = registration;
    hasUpdate.value = true;
}

function handleControllerChange() {
    if (hasReloaded) return;
    hasReloaded = true;
    if (fallbackTimer) {
        clearTimeout(fallbackTimer);
        fallbackTimer = null;
    }
    window.location.reload();
}

function applyUpdate() {
    const waiting = activeRegistration?.waiting;
    if (!waiting || isUpdating.value) {
        hasUpdate.value = false;
        return;
    }

    isUpdating.value = true;

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('controllerchange', handleControllerChange, {
            once: true,
        });
    }

    waiting.postMessage({ type: 'SKIP_WAITING' });

    fallbackTimer = window.setTimeout(() => {
        if (!hasReloaded && isMounted) {
            isUpdating.value = false;
        }
    }, 4000);
}

function dismissBanner() {
    hasUpdate.value = false;
}

onMounted(() => {
    window.addEventListener('nurtala:sw-update-available', handleUpdateAvailable);

    if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
        navigator.serviceWorker
            .getRegistration()
            .then((registration) => {
                if (isMounted && registration?.waiting) {
                    activeRegistration = registration;
                    hasUpdate.value = true;
                }
            })
            .catch(() => {
                // Abaikan bila browser membatasi akses service worker
            });
    }
});

onUnmounted(() => {
    isMounted = false;
    window.removeEventListener('nurtala:sw-update-available', handleUpdateAvailable);
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.removeEventListener('controllerchange', handleControllerChange);
    }
    if (fallbackTimer) {
        clearTimeout(fallbackTimer);
        fallbackTimer = null;
    }
});
</script>

<template>
    <div
        v-if="hasUpdate"
        role="status"
        aria-live="polite"
        class="w-full max-w-full bg-dark-brand text-warm-white border-b border-white/15"
    >
        <div class="mx-auto max-w-[1200px] px-4 lg:px-6 py-2.5 flex flex-wrap items-center justify-between gap-2.5">
            <p class="text-xs sm:text-sm leading-snug min-w-0">
                Versi terbaru NURTALA tersedia. Muat ulang saat Anda siap.
            </p>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    :disabled="isUpdating"
                    @click="applyUpdate"
                    class="px-3 py-1.5 rounded-full bg-gold-brand text-dark-brand text-xs font-semibold hover:opacity-90 transition-opacity disabled:opacity-60 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-brand focus-visible:ring-offset-2 focus-visible:ring-offset-dark-brand"
                >
                    {{ isUpdating ? 'Memperbarui...' : 'Perbarui Sekarang' }}
                </button>
                <button
                    type="button"
                    :disabled="isUpdating"
                    @click="dismissBanner"
                    class="px-2.5 py-1.5 rounded-full text-xs font-medium text-warm-white/80 hover:text-warm-white hover:bg-white/10 transition-colors disabled:opacity-60 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60"
                >
                    Nanti
                </button>
            </div>
        </div>
    </div>
</template>
