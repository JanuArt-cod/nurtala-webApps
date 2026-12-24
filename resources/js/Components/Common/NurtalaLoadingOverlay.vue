<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    delayMs: { type: Number, default: 60 },
    label: { type: String, default: 'Memuat halaman…' },
});

const visible = ref(false);
let timer = null;
let removeStart = null;
let removeFinish = null;

function showWithDelay() {
    clearTimeout(timer);
    if (props.delayMs <= 0) {
        visible.value = true;
        return;
    }
    timer = setTimeout(() => {
        visible.value = true;
    }, props.delayMs);
}

function hide() {
    clearTimeout(timer);
    timer = null;
    visible.value = false;
}

onMounted(() => {
    // Pastikan logo sudah ada di memori browser sebelum perpindahan halaman pertama
    const preloadImg = new Image();
    preloadImg.src = '/favicon.svg';

    removeStart = router.on('start', (event) => {
        const visitUrl = event?.detail?.visit?.url?.pathname || '';
        if (visitUrl.startsWith('/admin')) return;
        showWithDelay();
    });

    removeFinish = router.on('finish', hide);
});

onBeforeUnmount(() => {
    hide();
    if (typeof removeStart === 'function') removeStart();
    if (typeof removeFinish === 'function') removeFinish();
});
</script>

<template>
    <Transition
        enter-active-class="transition-opacity duration-150 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-show="visible"
            role="status"
            aria-live="polite"
            aria-busy="true"
            class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-[#075B48]/35 backdrop-blur-[2px]"
        >
            <div class="flex flex-col items-center gap-3 rounded-2xl bg-white/95 px-7 py-6 shadow-lg border border-black/5">
                <div class="relative flex h-[76px] w-[76px] items-center justify-center">
                    <!-- Cincin emas berputar -->
                    <span
                        aria-hidden="true"
                        class="absolute inset-0 rounded-full border-[3px] border-[#075B48]/15 border-t-[#D6AD55] border-r-[#D6AD55]/70 animate-[spin_1s_linear_infinite] motion-reduce:animate-none"
                    />
                    <!-- Logo diam di tengah -->
                    <img
                        src="/favicon.svg"
                        alt="NURTALA"
                        width="44"
                        height="44"
                        loading="eager"
                        decoding="sync"
                        class="relative h-[44px] w-[44px] rounded-xl select-none"
                    />
                </div>
                <span class="text-xs font-semibold tracking-wide text-[#075B48]">
                    {{ label }}
                </span>
            </div>
        </div>
    </Transition>
</template>