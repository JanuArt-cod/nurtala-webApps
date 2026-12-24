<script setup>
import { useOnlineStatus } from '@/Composables/useOnlineStatus';

const { isOnline } = useOnlineStatus();
</script>

<template>
    <div
        v-if="!isOnline"
        role="status"
        aria-live="polite"
        class="w-full bg-[#FDF3DC] text-[#7A5812] text-xs font-medium px-4 py-2 text-center border-b border-gold-brand/40"
    >
        Anda sedang offline. Sebagian fitur yang memerlukan koneksi internet tidak tersedia sementara.
    </div>
</template>