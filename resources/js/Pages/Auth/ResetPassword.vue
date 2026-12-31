<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    email: string;
    token: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email ?? '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Buat Kata Sandi Baru" />

    <div class="min-h-screen bg-[#F8FAFC] flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8 shadow-sm">
            <h1 class="text-xl font-bold text-[#0F172A]">Buat Kata Sandi Baru</h1>

            <form class="mt-5 space-y-4" @submit.prevent="submit">
                <div>
                    <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kata Sandi Baru</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm"
                    />
                    <p v-if="form.errors.password" class="mt-1 text-xs text-[#B91C1C]">{{ form.errors.password }}</p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-[#0F172A] mb-1.5">Konfirmasi Kata Sandi</label>
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] px-3.5 text-sm"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full min-h-[44px] rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8] disabled:opacity-60"
                >
                    Simpan Kata Sandi Baru
                </button>
            </form>
        </div>
    </div>
</template>
