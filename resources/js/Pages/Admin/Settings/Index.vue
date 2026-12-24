<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ROUTES } from '@/Config/routes';

const props = defineProps({
    settings: { type: Array, default: () => [] },
});

const page = usePage();
const permissions = computed(() => {
    const list = page.props.auth?.user?.permissions;
    return Array.isArray(list) ? list : [];
});
const hasPermission = (slug) => !slug || permissions.value.includes(slug);

const initialValues = Object.fromEntries(
    props.settings.map((item) => [item.key, item.value ?? ''])
);

const form = useForm({
    site_name: initialValues.site_name ?? 'NURTALA',
    site_tagline: initialValues.site_tagline ?? '',
    contact_email: initialValues.contact_email ?? '',
    footer_note: initialValues.footer_note ?? '',
});

function submit() {
    form.put(ROUTES.adminSettings, { preserveScroll: true });
}
</script>

<template>
    <Head title="Pengaturan Umum — Panel Admin NURTALA" />
    <AdminLayout>
        <div class="mx-auto max-w-2xl space-y-6">
            <div>
                <div class="mb-3 flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <span class="rounded-xl bg-emerald-brand px-3 py-1.5 text-warm-white">
                        Pengaturan Umum
                    </span>
                    <Link
                        v-if="hasPermission('home_banners.view')"
                        :href="ROUTES.adminHomeBanners"
                        class="rounded-xl border border-black/10 bg-white px-3 py-1.5 text-ink-muted hover:text-ink-primary"
                    >
                        Banner Beranda
                    </Link>
                    <Link
                        v-if="hasPermission('settings.manage')"
                        :href="ROUTES.adminHomeSections"
                        class="rounded-xl border border-black/10 bg-white px-3 py-1.5 text-ink-muted hover:text-ink-primary"
                    >
                        Bagian Beranda
                    </Link>

                    <Link
                        v-if="hasPermission('settings.manage')"
                        :href="ROUTES.adminAboutPage"
                        class="rounded-xl border border-black/10 bg-white px-3 py-1.5 text-ink-muted hover:text-ink-primary"
                    >
                        Halaman Tentang
                    </Link>
                    
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Pengaturan Umum</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Kelola identitas dasar dan catatan kontak aplikasi (disimpan ke tabel <code>app_settings</code>).
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div v-for="item in settings" :key="item.key">
                    <label :for="item.key" class="block text-sm font-medium text-slate-700">
                        {{ item.label }}
                    </label>
                    <textarea
                        v-if="item.type === 'text'"
                        :id="item.key"
                        v-model="form[item.key]"
                        rows="3"
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700/20"
                    />
                    <input
                        v-else
                        :id="item.key"
                        v-model="form[item.key]"
                        :type="item.type === 'email' ? 'email' : 'text'"
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-700/20"
                    />
                    <p v-if="item.description" class="mt-1 text-xs text-slate-500">{{ item.description }}</p>
                    <p v-if="form.errors[item.key]" class="mt-1 text-xs text-rose-600">{{ form.errors[item.key] }}</p>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-xl bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-900 disabled:opacity-60"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                    </button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
