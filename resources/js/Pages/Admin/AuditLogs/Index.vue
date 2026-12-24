<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    logs: { type: Object, required: true },
    filters: { type: Object, default: () => ({ q: '', action: '', entity_type: '' }) },
    options: { type: Object, default: () => ({ actions: [], entity_types: [] }) },
});

const q = ref(props.filters.q || '');
const action = ref(props.filters.action || '');
const entityType = ref(props.filters.entity_type || '');

function applyFilters() {
    router.get(
        ROUTES.adminAuditLogs,
        {
            q: q.value || undefined,
            action: action.value || undefined,
            entity_type: entityType.value || undefined,
        },
        { preserveState: true, replace: true }
    );
}

function resetFilters() {
    q.value = '';
    action.value = '';
    entityType.value = '';
    applyFilters();
}

function formatDate(iso) {
    if (!iso) return '—';
    try {
        return new Date(iso).toLocaleString('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
        });
    } catch {
        return iso;
    }
}

function hasSnapshot(snapshot) {
    return snapshot && typeof snapshot === 'object' && Object.keys(snapshot).length > 0;
}

function formatSnapshot(snapshot) {
    if (!hasSnapshot(snapshot)) return '—';
    try {
        return JSON.stringify(snapshot);
    } catch {
        return '—';
    }
}
</script>

<template>
    <Head title="Audit Log — Panel Admin NURTALA" />
    <AdminLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Audit Log</h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Catatan append-only seluruh aktivitas penting di panel admin (read-only).
                    </p>
                </div>
                <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800">
                    <AppIcon name="shield" class="h-3.5 w-3.5" />
                    {{ logs.total }} entri
                </span>
            </div>

            <!-- Filter Bar -->
            <form
                @submit.prevent="applyFilters"
                class="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-4"
            >
                <input
                    v-model="q"
                    type="search"
                    placeholder="Cari aksi, entitas, ID, request ID, atau aktor..."
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700/20"
                />
                <select
                    v-model="action"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700/20"
                >
                    <option value="">Semua Aksi</option>
                    <option v-for="item in options.actions" :key="item" :value="item">{{ item }}</option>
                </select>
                <select
                    v-model="entityType"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700/20"
                >
                    <option value="">Semua Entitas</option>
                    <option v-for="item in options.entity_types" :key="item" :value="item">{{ item }}</option>
                </select>
                <div class="flex gap-2">
                    <button
                        type="submit"
                        class="flex-1 rounded-xl bg-emerald-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-900"
                    >
                        Filter
                    </button>
                    <button
                        type="button"
                        @click="resetFilters"
                        class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Reset
                    </button>
                </div>
            </form>

            <!-- Desktop Table -->
            <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:block">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Waktu</th>
                                <th class="px-4 py-3">Aktor</th>
                                <th class="px-4 py-3">Aksi</th>
                                <th class="px-4 py-3">Entitas</th>
                                <th class="px-4 py-3">Request ID</th>
                                <th class="px-4 py-3">Perubahan (Sebelum / Sesudah)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="logs.data.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                    Tidak ada catatan audit yang cocok.
                                </td>
                            </tr>
                            <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                    {{ formatDate(log.created_at) }}
                                </td>
                                <td class="px-4 py-3">
                                    <div v-if="log.actor" class="leading-tight">
                                        <div class="font-medium text-slate-900">{{ log.actor.name }}</div>
                                        <div class="text-xs text-slate-500">{{ log.actor.email }}</div>
                                    </div>
                                    <span v-else class="text-xs text-slate-400">Sistem / Guest</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-xs text-slate-800">
                                        {{ log.action }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-700">
                                    {{ log.entity_type || '—' }}
                                    <span v-if="log.entity_id" class="text-slate-400">#{{ log.entity_id }}</span>
                                </td>
                                <td class="max-w-[140px] truncate px-4 py-3 font-mono text-xs text-slate-600" :title="log.request_id || ''">
                                    {{ log.request_id || '—' }}
                                </td>
                                <td class="max-w-xs px-4 py-3 font-mono text-xs text-slate-500">
                                    <div v-if="hasSnapshot(log.before_snapshot)" class="truncate" :title="formatSnapshot(log.before_snapshot)">
                                        <span class="font-sans font-medium text-slate-600">Sblm:</span> {{ formatSnapshot(log.before_snapshot) }}
                                    </div>
                                    <div v-if="hasSnapshot(log.after_snapshot)" class="truncate" :title="formatSnapshot(log.after_snapshot)">
                                        <span class="font-sans font-medium text-emerald-700">Ssdh:</span> {{ formatSnapshot(log.after_snapshot) }}
                                    </div>
                                    <span v-if="!hasSnapshot(log.before_snapshot) && !hasSnapshot(log.after_snapshot)">—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Mobile Card List (320px safe) -->
            <div class="space-y-3 md:hidden">
                <div
                    v-if="logs.data.length === 0"
                    class="rounded-2xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500"
                >
                    Tidak ada catatan audit yang cocok.
                </div>
                <div
                    v-for="log in logs.data"
                    :key="log.id"
                    class="space-y-2 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-xs text-slate-800">
                            {{ log.action }}
                        </span>
                        <span class="text-xs text-slate-500">{{ formatDate(log.created_at) }}</span>
                    </div>
                    <div class="text-sm font-medium text-slate-900">
                        {{ log.actor ? log.actor.name : 'Sistem / Guest' }}
                    </div>
                    <div class="flex flex-col gap-1 text-xs text-slate-600">
                        <span>Entitas: {{ log.entity_type || '—' }}{{ log.entity_id ? ` #${log.entity_id}` : '' }}</span>
                        <span class="break-all font-mono">Req ID: {{ log.request_id || '—' }}</span>
                    </div>
                    <div v-if="hasSnapshot(log.before_snapshot)" class="break-all rounded-lg bg-slate-50 p-2 font-mono text-[11px] text-slate-600">
                        <span class="font-sans font-semibold">Sebelum:</span> {{ formatSnapshot(log.before_snapshot) }}
                    </div>
                    <div v-if="hasSnapshot(log.after_snapshot)" class="break-all rounded-lg bg-emerald-50/70 p-2 font-mono text-[11px] text-emerald-900">
                        <span class="font-sans font-semibold">Sesudah:</span> {{ formatSnapshot(log.after_snapshot) }}
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <nav v-if="logs.links && logs.links.length > 3" class="flex flex-wrap items-center justify-center gap-1.5" aria-label="Navigasi halaman">
                <template v-for="(link, idx) in logs.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                        :class="link.active ? 'bg-emerald-800 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="rounded-lg border border-slate-100 px-3 py-1.5 text-xs text-slate-400"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </div>
    </AdminLayout>
</template>
