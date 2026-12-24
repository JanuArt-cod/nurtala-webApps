<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import OnlineStatusBanner from '@/Components/Common/OnlineStatusBanner.vue';
import SwUpdateBanner from '@/Components/Common/SwUpdateBanner.vue';
import DesktopNav from '@/Components/Common/DesktopNav.vue';
import BottomNav from '@/Components/Common/BottomNav.vue';
import NurtalaLoadingOverlay from '@/Components/Common/NurtalaLoadingOverlay.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

defineProps({
    transitionName: { type: String, default: 'nurtala-page' },
});

const page = usePage();
const currentPath = computed(() => (page.url || '/').split('?')[0].split('#')[0]);
const isAboutPage = computed(() => currentPath.value.startsWith(ROUTES.about));
</script>

<template>
    <div class="min-h-[100dvh] w-full max-w-full bg-warm-white text-ink-primary flex flex-col">
        <OnlineStatusBanner />
        <SwUpdateBanner />
        <DesktopNav />

        <Transition :name="transitionName" mode="out-in">
            <main :key="page.component" class="flex-1 w-full max-w-full min-w-0">
                <slot />
            </main>
        </Transition>

        <footer class="border-t border-black/5 bg-white/85 text-ink-muted pb-[calc(5.25rem+env(safe-area-inset-bottom))] lg:pb-6">
            <div class="mx-auto max-w-[1200px] px-4 lg:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 text-xs min-w-0">
                <p class="font-semibold text-ink-primary min-w-0 break-words">
                    NURTALA-APP
                    <span class="font-normal text-ink-muted"> · Platform Digital Islami</span>
                </p>

                <Link
                    :href="ROUTES.about"
                    :aria-current="isAboutPage ? 'page' : undefined"
                    class="inline-flex items-center gap-1.5 min-h-[40px] py-2 px-3 rounded-xl font-semibold text-emerald-brand transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-brand w-fit max-w-full"
                    :class="isAboutPage ? 'bg-sage-soft ring-1 ring-emerald-brand/25' : 'bg-sage-soft/60 hover:bg-sage-soft'"
                >
                    <AppIcon name="info" :size="15" class="shrink-0" />
                    <span class="truncate">About &amp; Data Sources</span>
                </Link>
            </div>
        </footer>

        <BottomNav />
        <NurtalaLoadingOverlay />
    </div>
</template>