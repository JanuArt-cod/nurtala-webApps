<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

defineProps({
    stats: { type: Array, required: true },
    contentStats: { type: Array, default: () => [] },
    recentLogs: { type: Array, required: true },
    systemChecks: { type: Array, required: true },
    meta: { type: Object, required: true },
});
</script>

<template>
    <Head :title="meta.title" />

    <AdminLayout>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="min-w-0">
                <h1 class="text-xl lg:text-2xl font-bold text-ink-primary">
                    Ringkasan Ekosistem NURTALA
                </h1>
                <p class="text-xs sm:text-sm text-ink-muted">
                    Seluruh angka dan status modul berasal langsung dari database MariaDB.
                </p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-sage-soft text-emerald-brand text-xs font-semibold w-fit shrink-0">
                <AppIcon name="shield" :size="15" />
                Sistem Aktif
            </span>
        </div>

        <!-- KPI Utama: Akses & Sistem -->
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-5">
            <div
                v-for="item in stats"
                :key="item.label"
                class="nurtala-card bg-white rounded-[var(--radius-md)] p-4 border border-black/5 shadow-[var(--shadow-card)]"
            >
                <p class="text-xs font-medium text-ink-muted mb-1">{{ item.label }}</p>
                <p class="text-2xl font-bold tabular-nums text-emerald-brand">{{ item.value }}</p>
                <p class="text-[11px] text-ink-muted mt-1">{{ item.note }}</p>
            </div>
        </section>

        <!-- Ringkasan Konten Aktual -->
        <section v-if="contentStats.length" class="mb-6">
            <h2 class="text-sm font-bold text-ink-primary mb-3">Ringkasan Konten Database</h2>
            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
                <div
                    v-for="item in contentStats"
                    :key="item.label"
                    class="nurtala-card bg-white rounded-[var(--radius-md)] p-3.5 border border-black/5 shadow-[var(--shadow-card)]"
                >
                    <p class="text-[11px] font-medium text-ink-muted truncate">{{ item.label }}</p>
                    <p class="text-xl font-bold tabular-nums text-ink-primary mt-0.5">{{ item.value }}</p>
                    <p class="text-[10px] text-ink-muted mt-1 truncate">{{ item.note }}</p>
                </div>
            </div>
        </section>

        <!-- Grid 2 kolom di desktop -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            <!-- Kiri: Audit Log (tabel di desktop/tablet, card-list di mobile) -->
            <section class="xl:col-span-2 nurtala-card bg-white rounded-[var(--radius-lg)] p-5 border border-black/5 shadow-[var(--shadow-card)]">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-base font-bold">Aktivitas Audit Terbaru</h2>
                    <Link
                        :href="ROUTES.adminAuditLogs"
                        class="text-xs font-semibold text-emerald-brand hover:underline shrink-0"
                    >
                        Lihat Semua
                    </Link>
                </div>

                <p v-if="!recentLogs.length" class="text-sm text-ink-muted">
                    Belum ada catatan audit.
                </p>

                <div v-else class="hidden md:block">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-black/10 text-xs text-ink-muted">
                                <th class="py-2 pr-3 font-semibold">Aksi</th>
                                <th class="py-2 pr-3 font-semibold">Entitas</th>
                                <th class="py-2 pr-3 font-semibold">Aktor</th>
                                <th class="py-2 font-semibold">Waktu (WIB)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="log in recentLogs"
                                :key="log.id"
                                class="border-b border-black/5 last:border-0"
                            >
                                <td class="py-2.5 pr-3 font-medium text-ink-primary">{{ log.action }}</td>
                                <td class="py-2.5 pr-3 text-ink-muted">{{ log.entity }}</td>
                                <td class="py-2.5 pr-3 text-ink-muted">{{ log.actor }}</td>
                                <td class="py-2.5 text-xs text-ink-muted tabular-nums">{{ log.created_at }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="recentLogs.length" class="md:hidden space-y-2.5">
                    <article
                        v-for="log in recentLogs"
                        :key="`m-${log.id}`"
                        class="rounded-xl bg-warm-white p-3 border border-black/5 space-y-1 min-w-0"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold text-emerald-brand break-all">{{ log.action }}</span>
                            <span class="text-[11px] text-ink-muted tabular-nums">{{ log.created_at }}</span>
                        </div>
                        <p class="text-xs text-ink-primary">Entitas: {{ log.entity }}</p>
                        <p class="text-[11px] text-ink-muted">Aktor: {{ log.actor }}</p>
                    </article>
                </div>
            </section>

            <!-- Kanan: Panel Integritas Sistem -->
            <section class="nurtala-card bg-dark-brand text-warm-white rounded-[var(--radius-lg)] p-5 shadow-[var(--shadow-card)]">
                <h2 class="text-base font-bold mb-1">Integritas Sistem</h2>
                <p class="text-xs text-warm-white/70 mb-4">
                    Status nyata per modul berdasarkan implementasi aktif.
                </p>
                <ul class="space-y-3">
                    <li
                        v-for="check in systemChecks"
                        :key="check.name"
                        class="flex items-start justify-between gap-3 text-sm"
                    >
                        <span class="min-w-0 text-warm-white/90">{{ check.name }}</span>
                        <span
                            class="text-[11px] font-semibold px-2 py-0.5 rounded-full shrink-0"
                            :class="check.status === 'active' ? 'bg-emerald-brand text-warm-white' : 'bg-gold-brand/20 text-gold-brand'"
                        >
                            {{ check.label }}
                        </span>
                    </li>
                </ul>
            </section>
        </div>
    </AdminLayout>
</template>
