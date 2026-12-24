<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    mode: { type: String, required: true },
    user_record: { type: Object, default: null },
    roles: { type: Array, default: () => [] },
});

const isEdit = props.mode === 'edit';

const form = useForm({
    name: props.user_record?.name ?? '',
    email: props.user_record?.email ?? '',
    password: '',
    password_confirmation: '',
    is_active: props.user_record ? Boolean(props.user_record.is_active) : true,
    role_ids: props.user_record?.role_ids ? [...props.user_record.role_ids] : [],
});

function submit() {
    if (isEdit && props.user_record) {
        form.put(`${ROUTES.adminUsers}/${props.user_record.id}`);
    } else {
        form.post(ROUTES.adminUsers);
    }
}
</script>

<template>
    <Head :title="isEdit ? 'Edit Pengguna — Panel Admin NURTALA' : 'Tambah Pengguna — Panel Admin NURTALA'" />
    <AdminLayout>
        <div class="mx-auto max-w-2xl space-y-6">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        {{ isEdit ? 'Edit Pengguna Admin' : 'Tambah Pengguna Admin' }}
                    </h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Tetapkan data akun, status aktif, dan peran RBAC.
                    </p>
                </div>
                <Link :href="ROUTES.adminUsers" class="text-sm font-medium text-emerald-800 hover:underline">
                    Kembali
                </Link>
            </div>

            <form @submit.prevent="submit" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Nama Lengkap</label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700/20"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700/20"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700">
                            Password {{ isEdit ? '(kosongkan jika tetap)' : '' }}
                        </label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            :required="!isEdit"
                            autocomplete="new-password"
                            class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700/20"
                        />
                        <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700">
                            Konfirmasi Password
                        </label>
                        <input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            :required="!isEdit"
                            autocomplete="new-password"
                            class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700/20"
                        />
                    </div>
                </div>

                <div>
                    <span class="block text-sm font-medium text-slate-700">Peran (RBAC)</span>
                    <div class="mt-2 space-y-2">
                        <label
                            v-for="role in roles"
                            :key="role.id"
                            class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50"
                        >
                            <input
                                type="checkbox"
                                :value="role.id"
                                v-model="form.role_ids"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-800 focus:ring-emerald-700"
                            />
                            <div class="text-sm">
                                <div class="font-medium text-slate-900">{{ role.name }}</div>
                                <div v-if="role.description" class="text-xs text-slate-500">{{ role.description }}</div>
                            </div>
                        </label>
                    </div>
                    <p v-if="form.errors.role_ids" class="mt-1 text-xs text-rose-600">{{ form.errors.role_ids }}</p>
                </div>

                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-800">
                    <input
                        type="checkbox"
                        v-model="form.is_active"
                        class="h-4 w-4 rounded border-slate-300 text-emerald-800 focus:ring-emerald-700"
                    />
                    Akun aktif dan diizinkan masuk panel admin
                </label>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <Link
                        :href="ROUTES.adminUsers"
                        class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-emerald-800 px-5 py-2 text-sm font-semibold text-white transition hover:bg-emerald-900 disabled:opacity-60"
                    >
                        {{ form.processing ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Buat Pengguna') }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
