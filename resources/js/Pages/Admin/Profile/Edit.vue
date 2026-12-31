<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatDate } from '@/utils/format';

const props = defineProps<{
    user: {
        id: number;
        name: string;
        email: string;
        phone: string | null;
        last_login_at: string | null;
    };
}>();

const profileForm = useForm({
    name: props.user.name,
    email: props.user.email,
    phone: props.user.phone ?? '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function saveProfile() {
    profileForm.put('/admin/profile', { preserveScroll: true });
}

function savePassword() {
    passwordForm.put('/admin/profile/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <AdminLayout title="Profil Akun" :subtitle="user.last_login_at ? `Login terakhir: ${formatDate(user.last_login_at, true)}` : undefined">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <form class="bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4" @submit.prevent="saveProfile">
                <h2 class="text-base font-bold text-[#0F172A]">Informasi Akun</h2>
                <div>
                    <label for="p-name" class="block text-sm font-medium mb-1">Nama Lengkap</label>
                    <input id="p-name" v-model="profileForm.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="profileForm.errors.name" class="text-xs text-[#B91C1C] mt-1">{{ profileForm.errors.name }}</p>
                </div>
                <div>
                    <label for="p-email" class="block text-sm font-medium mb-1">Email</label>
                    <input id="p-email" v-model="profileForm.email" type="email" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="profileForm.errors.email" class="text-xs text-[#B91C1C] mt-1">{{ profileForm.errors.email }}</p>
                </div>
                <div>
                    <label for="p-phone" class="block text-sm font-medium mb-1">Nomor Telepon</label>
                    <input id="p-phone" v-model="profileForm.phone" type="tel" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <button type="submit" :disabled="profileForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8] disabled:opacity-60">
                    Simpan Profil
                </button>
            </form>

            <form class="bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4" @submit.prevent="savePassword">
                <h2 class="text-base font-bold text-[#0F172A]">Ubah Kata Sandi</h2>
                <div>
                    <label for="pw-cur" class="block text-sm font-medium mb-1">Kata Sandi Saat Ini</label>
                    <input id="pw-cur" v-model="passwordForm.current_password" type="password" required autocomplete="current-password" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="passwordForm.errors.current_password" class="text-xs text-[#B91C1C] mt-1">{{ passwordForm.errors.current_password }}</p>
                </div>
                <div>
                    <label for="pw-new" class="block text-sm font-medium mb-1">Kata Sandi Baru</label>
                    <input id="pw-new" v-model="passwordForm.password" type="password" required autocomplete="new-password" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="passwordForm.errors.password" class="text-xs text-[#B91C1C] mt-1">{{ passwordForm.errors.password }}</p>
                </div>
                <div>
                    <label for="pw-conf" class="block text-sm font-medium mb-1">Konfirmasi Kata Sandi Baru</label>
                    <input id="pw-conf" v-model="passwordForm.password_confirmation" type="password" required autocomplete="new-password" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <button type="submit" :disabled="passwordForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52] disabled:opacity-60">
                    Perbarui Kata Sandi
                </button>
            </form>
        </div>
    </AdminLayout>
</template>
