<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';
import { useScrollReveal } from '@/Composables/useScrollReveal';

const props = defineProps({
    about: { type: Object, required: true },
    meta: { type: Object, required: true },
});

useScrollReveal();

function safeHttpsUrl(raw) {
    if (typeof raw !== 'string') return '';
    const trimmed = raw.trim();
    if (!trimmed) return '';
    try {
        const parsed = new URL(trimmed);
        return parsed.protocol === 'https:' && parsed.hostname ? parsed.toString() : '';
    } catch {
        return '';
    }
}

function formatDisplayUrl(url) {
    if (!url) return '';
    return url.replace(/^https:\/\//i, '').replace(/\/$/, '');
}

const cleanVision = computed(() => String(props.about?.vision ?? '').trim());
const cleanMissions = computed(() =>
    Array.isArray(props.about?.missions)
        ? props.about.missions.map((item) => String(item ?? '').trim()).filter(Boolean)
        : []
);
const cleanDisclaimer = computed(() => String(props.about?.disclaimer_body ?? '').trim());
const cleanMaintainer = computed(() => String(props.about?.maintainer_name ?? '').trim());
const cleanEmail = computed(() => String(props.about?.contact_email ?? '').trim());

const hasProfileExtra = computed(() => Boolean(cleanVision.value || cleanMissions.value.length > 0));

const safeSources = computed(() => {
    const list = Array.isArray(props.about?.sources) ? props.about.sources : [];
    return list.map((item) => {
        const url = safeHttpsUrl(item?.url);
        return {
            category: String(item?.category ?? '').trim(),
            name: String(item?.name ?? '').trim(),
            url,
            displayUrl: formatDisplayUrl(url),
            note: String(item?.note ?? '').trim(),
        };
    });
});

const safeContactLinks = computed(() => {
    const list = Array.isArray(props.about?.contact_links) ? props.about.contact_links : [];
    return list
        .map((item) => ({
            label: String(item?.label ?? '').trim(),
            url: safeHttpsUrl(item?.url),
        }))
        .filter((item) => item.label && item.url);
});

const hasContact = computed(() =>
    Boolean(cleanMaintainer.value || cleanEmail.value || safeContactLinks.value.length > 0)
);

const quickLinks = [
    { label: "Al-Qur'an", href: ROUTES.quran, icon: 'book' },
    { label: 'Belajar', href: ROUTES.learning, icon: 'cap' },
    { label: 'Ibadah', href: ROUTES.worship, icon: 'clock' },
    { label: 'Kebaikan', href: ROUTES.kebaikan, icon: 'scroll' },
];
</script>

<template>
    <Head>
        <title>{{ meta.title }}</title>
        <meta v-if="meta.description" name="description" :content="meta.description" />
        <link v-if="meta.canonical" rel="canonical" :href="meta.canonical" />
    </Head>

    <PublicLayout>
        <section class="bg-gradient-to-br from-emerald-brand to-teal-brand text-warm-white pt-5 pb-12 px-4 lg:px-6">
            <div class="mx-auto max-w-[900px] space-y-4 min-w-0">
                <Link
                    :href="ROUTES.home"
                    class="inline-flex items-center gap-1.5 min-h-[36px] rounded-full bg-white/12 hover:bg-white/20 px-3.5 py-1.5 text-xs font-semibold text-warm-white transition-colors motion-reduce:transition-none w-fit"
                >
                    <AppIcon name="arrow-left" :size="15" />
                    <span>Kembali</span>
                </Link>

                <div class="flex items-start gap-3.5 min-w-0">
                    <span class="w-11 h-11 rounded-2xl bg-white/12 ring-1 ring-white/20 flex items-center justify-center shrink-0">
                        <AppIcon name="info" :size="22" class="text-gold-brand" />
                    </span>
                    <div class="min-w-0 space-y-1.5">
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold leading-tight break-words">
                            {{ about.page_title }}
                        </h1>
                        <p v-if="about.subtitle" class="text-sm text-warm-white/90 leading-relaxed max-w-2xl break-words">
                            {{ about.subtitle }}
                        </p>
                        <p v-if="about.updated_at_label" class="text-xs text-warm-white/85 pt-0.5 tabular-nums">
                            Diperbarui: {{ about.updated_at_label }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <div class="curved-sheet -mt-6 px-4 lg:px-6 pt-6 pb-10">
            <div class="mx-auto max-w-[900px] space-y-5 min-w-0">
                <!-- Profil Aplikasi -->
                <section
                    class="reveal-item nurtala-card rounded-[var(--radius-lg)] bg-white p-5 sm:p-6 border border-black/5 shadow-[var(--shadow-card)] space-y-4 min-w-0"
                    style="--reveal-delay: 0ms"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img src="/favicon.svg" alt="" class="w-8 h-8 rounded-lg ring-1 ring-black/5 shrink-0" />
                        <h2 class="text-base sm:text-lg font-bold text-ink-primary break-words min-w-0">
                            Profil {{ about.site_name }}
                        </h2>
                    </div>

                    <p class="text-sm text-ink-primary/90 leading-relaxed whitespace-pre-line break-words">
                        {{ about.description }}
                    </p>

                    <div
                        v-if="hasProfileExtra"
                        class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-black/5"
                    >
                        <div v-if="cleanVision" class="space-y-1.5 min-w-0">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-brand">Visi</h3>
                            <p class="text-sm text-ink-muted leading-relaxed whitespace-pre-line break-words">
                                {{ cleanVision }}
                            </p>
                        </div>

                        <div
                            v-if="cleanMissions.length"
                            class="space-y-2 min-w-0"
                            :class="!cleanVision ? 'md:col-span-2' : ''"
                        >
                            <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-brand">Misi</h3>
                            <ul class="space-y-2">
                                <li
                                    v-for="(mission, idx) in cleanMissions"
                                    :key="idx"
                                    class="flex items-start gap-2 text-sm text-ink-muted leading-relaxed"
                                >
                                    <AppIcon name="check" :size="16" class="text-emerald-brand mt-0.5 shrink-0" />
                                    <span class="min-w-0 break-words">{{ mission }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- Sumber Data & Atribusi (Terpusat) -->
                <section
                    class="reveal-item nurtala-card rounded-[var(--radius-lg)] bg-white p-5 sm:p-6 border border-black/5 shadow-[var(--shadow-card)] space-y-4 min-w-0"
                    style="--reveal-delay: 55ms"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2 min-w-0">
                        <div class="space-y-1 min-w-0">
                            <h2 class="text-base sm:text-lg font-bold text-ink-primary">
                                Sumber Data &amp; Atribusi
                            </h2>
                            <p class="text-xs sm:text-sm text-ink-muted leading-relaxed">
                                Seluruh informasi sumber layanan dan rujukan yang digunakan dalam aplikasi dipusatkan di halaman ini.
                            </p>
                        </div>
                        <span
                            v-if="safeSources.length"
                            class="inline-flex items-center rounded-full bg-sage-soft px-2.5 py-1 text-[11px] font-semibold text-emerald-brand tabular-nums shrink-0"
                        >
                            {{ safeSources.length }} sumber
                        </span>
                    </div>

                    <div v-if="safeSources.length" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <article
                            v-for="(item, idx) in safeSources"
                            :key="`${item.category}-${item.name}-${idx}`"
                            class="rounded-2xl border border-black/5 bg-warm-white/75 p-4 flex flex-col gap-2 min-w-0"
                        >
                            <span
                                v-if="item.category"
                                class="inline-flex w-fit max-w-full items-center rounded-full bg-[#E1F5EE] px-2.5 py-0.5 text-[11px] font-semibold text-[#075B48] break-words"
                            >
                                {{ item.category }}
                            </span>

                            <div class="flex items-start justify-between gap-2 min-w-0">
                                <h3 class="text-sm font-bold text-ink-primary break-words min-w-0">
                                    {{ item.name }}
                                </h3>
                                <a
                                    v-if="item.url"
                                    :href="item.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    :aria-label="`Kunjungi ${item.name} (membuka tab baru)`"
                                    class="inline-flex items-center gap-1 min-h-[30px] text-xs font-semibold text-emerald-brand hover:underline shrink-0"
                                >
                                    <span>Kunjungi</span>
                                    <AppIcon name="external-link" :size="13" />
                                </a>
                            </div>

                            <p v-if="item.note" class="text-xs text-ink-muted leading-relaxed break-words">
                                {{ item.note }}
                            </p>

                            <p
                                v-if="item.displayUrl"
                                :title="item.url"
                                class="text-[11px] text-ink-muted/85 break-all mt-auto pt-1"
                            >
                                {{ item.displayUrl }}
                            </p>
                        </article>
                    </div>

                    <p v-else class="rounded-xl bg-warm-white/75 border border-black/5 p-4 text-sm text-ink-muted">
                        Daftar sumber data belum ditambahkan oleh pengelola.
                    </p>
                </section>

                <!-- Privasi & Penafian -->
                <section
                    class="reveal-item grid grid-cols-1 md:grid-cols-2 gap-4 min-w-0"
                    style="--reveal-delay: 110ms"
                >
                    <article
                        class="nurtala-card rounded-[var(--radius-lg)] bg-white p-5 sm:p-6 border border-black/5 shadow-[var(--shadow-card)] space-y-2.5 min-w-0"
                        :class="!cleanDisclaimer ? 'md:col-span-2' : ''"
                    >
                        <div class="flex items-center gap-2.5 text-emerald-brand">
                            <span class="w-8 h-8 rounded-xl bg-[#E1F5EE] flex items-center justify-center shrink-0">
                                <AppIcon name="shield" :size="18" class="text-[#075B48]" />
                            </span>
                            <h2 class="text-base font-bold text-ink-primary break-words min-w-0">
                                {{ about.privacy_title }}
                            </h2>
                        </div>
                        <p class="text-sm text-ink-muted leading-relaxed whitespace-pre-line break-words">
                            {{ about.privacy_body }}
                        </p>
                    </article>

                    <article
                        v-if="cleanDisclaimer"
                        class="nurtala-card rounded-[var(--radius-lg)] bg-[#FDF3DC]/65 p-5 sm:p-6 border border-gold-brand/35 shadow-[var(--shadow-card)] space-y-2.5 min-w-0"
                    >
                        <div class="flex items-center gap-2.5 text-[#7A5812]">
                            <span class="w-8 h-8 rounded-xl bg-[#FDF3DC] ring-1 ring-gold-brand/35 flex items-center justify-center shrink-0">
                                <AppIcon name="alert" :size="18" />
                            </span>
                            <h2 class="text-base font-bold text-ink-primary">Catatan &amp; Penafian</h2>
                        </div>
                        <p class="text-sm text-ink-primary/85 leading-relaxed whitespace-pre-line break-words">
                            {{ cleanDisclaimer }}
                        </p>
                    </article>
                </section>

                <!-- Kontak & Pengelola -->
                <section
                    v-if="hasContact"
                    class="reveal-item nurtala-card rounded-[var(--radius-lg)] bg-dark-brand text-warm-white p-5 sm:p-6 shadow-[var(--shadow-card)] space-y-4 min-w-0"
                    style="--reveal-delay: 165ms"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-xl bg-white/10 flex items-center justify-center shrink-0">
                            <AppIcon name="user" :size="17" class="text-gold-brand" />
                        </span>
                        <h2 class="text-base sm:text-lg font-bold">Kontak &amp; Pengelola</h2>
                    </div>

                    <div class="space-y-2 text-sm min-w-0">
                        <p v-if="cleanMaintainer" class="text-warm-white/90 break-words">
                            Pengelola: <strong class="text-warm-white">{{ cleanMaintainer }}</strong>
                        </p>
                        <p v-if="cleanEmail" class="text-warm-white/90 break-all">
                            Email:
                            <a
                                :href="`mailto:${cleanEmail}`"
                                class="font-semibold text-warm-white underline decoration-gold-brand/80 underline-offset-4 hover:text-gold-brand transition-colors motion-reduce:transition-none"
                            >
                                {{ cleanEmail }}
                            </a>
                        </p>
                    </div>

                    <div v-if="safeContactLinks.length" class="flex flex-wrap gap-2 pt-1 min-w-0">
                        <a
                            v-for="(link, idx) in safeContactLinks"
                            :key="`${link.label}-${idx}`"
                            :href="link.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            :aria-label="`${link.label} (membuka tab baru)`"
                            class="inline-flex items-center gap-1.5 min-h-[40px] max-w-full rounded-full bg-white/10 hover:bg-white/20 px-3.5 py-2 text-xs font-semibold text-warm-white transition-colors motion-reduce:transition-none min-w-0"
                        >
                            <span class="break-words min-w-0">{{ link.label }}</span>
                            <AppIcon name="external-link" :size="13" class="shrink-0" />
                        </a>
                    </div>
                </section>

                <!-- Pintasan Jelajah -->
                <section class="reveal-item space-y-2.5" style="--reveal-delay: 220ms">
                    <h2 class="text-sm font-bold text-ink-muted">Jelajahi Fitur Utama</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <Link
                            v-for="item in quickLinks"
                            :key="item.href"
                            :href="item.href"
                            class="nurtala-card interactive-card flex items-center gap-2.5 min-h-[52px] rounded-2xl bg-white px-3.5 py-3 border border-black/5 shadow-[var(--shadow-card)] text-sm font-semibold text-ink-primary min-w-0"
                        >
                            <span class="w-8 h-8 rounded-xl bg-sage-soft flex items-center justify-center shrink-0">
                                <AppIcon :name="item.icon" :size="17" class="text-emerald-brand" />
                            </span>
                            <span class="truncate">{{ item.label }}</span>
                        </Link>
                    </div>
                </section>
            </div>
        </div>
    </PublicLayout>
</template>