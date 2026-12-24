<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import AppIcon from '@/Components/Common/AppIcon.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    users: { type: Object, required: true },
    current_user_id: { type: Number, default: null },
});

function toggleActive(user) {
    const actionLabel = user.is_active ? 'menonaktifkan' : 'mengaktifkan';
    if (!window.confirm(`Yakin ingin ${actionLabel} akun ${user.name}?`)) return;
    router.patch(`${ROUTES.adminUsers}/${user.id}/toggle-active`, {}, { preserveScroll: true });
}

function formatDate(iso) {
    if (!iso) return 'Belum pernah';
    try {
        return new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
    } catch {
        return iso;
    }
}
</script>

<template>
    <Head title="Pengguna & RBAC — Panel Admin NURTALA" />
    <AdminLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pengguna & RBAC</h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Kelola akun admin, status aktif, dan penetapan peran berbasis izin.
                    </p>
                </div>
                <Link
                    :href="ROUTES.adminUsersCreate"
                    class="inline-flex w-fit items-center gap-1.5 rounded-xl bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-900"
                >
                    <AppIcon name="plus" class="h-4 w-4" />
                    Tambah Pengguna
                </Link>
            </div>

            <!-- Desktop Table -->
            <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:block">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Pengguna</th>
                                <th class="px-4 py-3">Peran</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Login Terakhir</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="user in users.data" :key="user.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">
                                        {{ user.name }}
                                        <span v-if="user.id === current_user_id" class="ml-1.5 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Anda</span>
                                    </div>
                                    <div class="text-xs text-slate-500">{{ user.email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="role in user.roles"
                                            :key="role.id"
                                            class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800"
                                        >
                                            {{ role.name }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                                        :class="user.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                    >
                                        {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                    {{ formatDate(user.last_login_at) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <Link
                                            :href="`${ROUTES.adminUsers}/${user.id}/edit`"
                                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                        >
                                            Edit
                                        </Link>
                                        <button
                                            v-if="user.id !== current_user_id"
                                            type="button"
                                            @click="toggleActive(user)"
                                            class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                                            :class="user.is_active ? 'border-rose-200 text-rose-700 hover:bg-rose-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50'"
                                        >
                                            {{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Mobile Card List -->
            <div class="space-y-3 md:hidden">
                <div
                    v-for="user in users.data"
                    :key="user.id"
                    class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="truncate font-semibold text-slate-900">
                                {{ user.name }}
                                <span v-if="user.id === current_user_id" class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Anda</span>
                            </div>
                            <div class="truncate text-xs text-slate-500">{{ user.email }}</div>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="user.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                        >
                            {{ user.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <span
                            v-for="role in user.roles"
                            :key="role.id"
                            class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800"
                        >
                            {{ role.name }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500">Login terakhir: {{ formatDate(user.last_login_at) }}</div>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <Link
                            :href="`${ROUTES.adminUsers}/${user.id}/edit`"
                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700"
                        >
                            Edit
                        </Link>
                        <button
                            v-if="user.id !== current_user_id"
                            type="button"
                            @click="toggleActive(user)"
                            class="rounded-lg border px-3 py-1.5 text-xs font-medium"
                            :class="user.is_active ? 'border-rose-200 text-rose-700' : 'border-emerald-200 text-emerald-700'"
                        >
                            {{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
