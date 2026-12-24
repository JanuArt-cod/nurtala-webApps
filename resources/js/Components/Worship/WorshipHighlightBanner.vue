<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

defineProps({
    imageSrc: {
        type: String,
        default: '/images/worship-dakwah-banner.jpg',
    },
    href: {
        type: String,
        default: ROUTES.kebaikan,
    },
});

const imageFailed = ref(false);
</script>

<template>
    <div class="reveal-item min-w-0" style="--reveal-delay: 40ms">
        <Link
            :href="href"
            aria-label="Buka halaman kajian dan inspirasi"
            class="group relative block w-full min-w-0 overflow-hidden rounded-[var(--radius-lg)] border border-[#D6AD55]/30 bg-gradient-to-br from-[#075B48] via-[#087E78] to-[#142E2A] shadow-[var(--shadow-card)] transition-all duration-300 ease-out hover:-translate-y-0.5 hover:border-[#D6AD55]/70 hover:shadow-[var(--shadow-card-hover)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D6AD55] focus-visible:ring-offset-2 active:scale-[0.99]"
        >
            <div class="relative aspect-[16/9] sm:aspect-[21/9] w-full overflow-hidden">
                <img
                    v-if="!imageFailed"
                    :src="imageSrc"
                    alt="Ilustrasi gerbang masjid bernuansa hijau zamrud, teal, dan lentera emas"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover object-center transition-transform duration-500 ease-out group-hover:scale-[1.035]"
                    @error="imageFailed = true"
                />

                <!-- Fallback visual aman bila aset gambar belum disalin -->
                <div
                    v-else
                    class="flex h-full w-full items-center justify-center bg-gradient-to-br from-[#075B48] via-[#087E78] to-[#142E2A]"
                    aria-hidden="true"
                >
                    <span class="worship-float flex h-14 w-14 items-center justify-center rounded-2xl bg-[#D6AD55]/20 text-[#D6AD55] ring-1 ring-[#D6AD55]/40">
                        <AppIcon name="moon-stars" :size="30" />
                    </span>
                </div>

                <!-- Lapisan kilau tipis saat hover (tanpa menutupi ilustrasi & tanpa teks) -->
                <div
                    class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#142E2A]/30 via-transparent to-transparent opacity-60 transition-opacity duration-300 group-hover:opacity-25"
                    aria-hidden="true"
                />

                <!-- Affordance ikon panah kecil saja (tanpa teks Dakwah Digital) -->
                <span
                    class="pointer-events-none absolute bottom-3 right-3 flex h-8 w-8 items-center justify-center rounded-full bg-[#142E2A]/60 text-[#D6AD55] backdrop-blur-sm ring-1 ring-[#D6AD55]/40 transition-transform duration-300 ease-out group-hover:translate-x-0.5 group-hover:bg-[#075B48]/90"
                    aria-hidden="true"
                >
                    <AppIcon name="chevron-right" :size="17" />
                </span>
            </div>
        </Link>
    </div>
</template>
