<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    meta: { type: Object, required: true },
});

const page = usePage();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/admin/login', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head :title="meta.title" />

    <div class="min-h-[100dvh] w-full max-w-full bg-emerald-brand flex items-center justify-center p-4">
        <main class="w-full max-w-md min-w-0 bg-warm-white rounded-[var(--radius-xl)] p-5 sm:p-8 shadow-2xl space-y-5">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 shrink-0 rounded-xl bg-emerald-brand text-gold-brand font-bold flex items-center justify-center text-lg">
                    N
                </span>
                <div class="min-w-0">
                    <h1 class="text-lg font-bold text-emerald-brand tracking-wide leading-tight">
                        NURTALA Admin
                    </h1>
                    <p class="text-xs text-ink-muted">
                        Khusus pengelola terotorisasi
                    </p>
                </div>
            </div>

            <div
                v-if="page.props.flash?.success"
                role="status"
                class="rounded-xl bg-[#E1F5EE] text-emerald-brand px-3.5 py-2.5 text-xs font-medium"
            >
                {{ page.props.flash.success }}
            </div>

            <div
                v-if="page.props.flash?.error"
                role="alert"
                class="rounded-xl bg-[#FDECEC] text-[#9B1C1C] px-3.5 py-2.5 text-xs font-medium"
            >
                {{ page.props.flash.error }}
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label for="email" class="block text-xs font-semibold text-ink-primary mb-1.5">
                        Email
                    </label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        autocomplete="email"
                        required
                        class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.email" class="text-xs text-[#9B1C1C] mt-1">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-ink-primary mb-1.5">
                        Kata Sandi
                    </label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="w-full min-w-0 rounded-xl border border-black/15 bg-white px-3.5 py-2.5 text-sm text-ink-primary focus:border-emerald-brand focus:outline-none"
                    />
                    <p v-if="form.errors.password" class="text-xs text-[#9B1C1C] mt-1">
                        {{ form.errors.password }}
                    </p>
                </div>

                <label class="flex items-center gap-2 text-xs text-ink-muted cursor-pointer">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="rounded border-black/20"
                    />
                    <span>Ingat sesi pada perangkat ini</span>
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="interactive-card w-full rounded-full bg-emerald-brand text-warm-white py-2.5 px-4 text-sm font-semibold disabled:opacity-60 cursor-pointer"
                >
                    {{ form.processing ? 'Memproses...' : 'Masuk ke Panel Admin' }}
                </button>
            </form>
        </main>
    </div>
</template>