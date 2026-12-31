<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{
    status?: string | null;
}>();

const form = useForm({
    email: '',
});

function submit() {
    form.post('/forgot-password');
}
</script>

<template>
    <Head title="Atur Ulang Kata Sandi" />

    <div class="min-h-screen bg-[#F8FAFC] flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8 shadow-sm">
            <h1 class="text-xl font-bold text-[#0F172A]">Atur Ulang Kata Sandi</h1>
            <p class="mt-2 text-sm text-[#475569]">
                Masukkan alamat email akun Anda. Tautan pengaturan ulang kata sandi akan dikirim ke email tersebut.
            </p>

            <p v-if="status" class="mt-4 rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-2.5 text-sm text-[#15803D]">
                {{ status }}
            </p>

            <form class="mt-5 space-y-4" @submit.prevent="submit">
                <div>
                    <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">
                        Alamat Email
                    </label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autocomplete="email"
                        placeholder="nama@desa.id"
                        class="w-full min-h-[44px] rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-[#0F172A]"
                    />
                    <p v-if="form.errors.email" class="mt-1.5 text-xs text-[#B91C1C]">
                        {{ form.errors.email }}
                    </p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full min-h-[44px] rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8] disabled:opacity-60"
                >
                    {{ form.processing ? 'Mengirim tautan...' : 'Kirim Tautan Reset' }}
                </button>
            </form>

            <div class="mt-6 text-center">
                <Link href="/login" class="text-sm font-medium text-[#1D4ED8] hover:underline">
                    Kembali ke halaman masuk
                </Link>
            </div>
        </div>
    </div>
</template>
