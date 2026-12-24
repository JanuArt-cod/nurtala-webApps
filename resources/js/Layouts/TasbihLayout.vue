<script setup>
import { useOnlineStatus } from '@/Composables/useOnlineStatus';

const { isOnline } = useOnlineStatus();
</script>

<template>
    <div class="tasbih-shell min-h-[100dvh] w-full max-w-full bg-[#102622] text-[#F8F8F3] flex flex-col">
        <div
            v-if="!isOnline"
            role="status"
            aria-live="polite"
            class="w-full px-4 py-2 text-center text-xs font-medium bg-[#1C3B34] text-[#F0D38E] border-b border-[#D6AD55]/25"
        >
            Mode offline aktif — Tasbih tetap dapat digunakan dan tersimpan di perangkat ini.
        </div>

        <main
            class="flex-1 w-full max-w-[480px] mx-auto px-4 sm:px-6 pt-[max(1rem,env(safe-area-inset-top))] pb-[max(1rem,env(safe-area-inset-bottom))] flex flex-col min-w-0"
        >
            <slot />
        </main>
    </div>
</template>

<style scoped>
.tasbih-shell {
    background-image: radial-gradient(
        circle at 50% 62%,
        rgba(8, 126, 120, 0.16) 0%,
        rgba(16, 38, 34, 0) 58%
    );
}
</style>
