<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();

const form = useForm({
    name: '',
    institution: '',
    phone: '',
    purpose: '',
    visit_target: '',
    visit_date: new Date().toISOString().slice(0, 10),
    notes: '',
});

function submit() {
    form.post('/buku-tamu', {
        onSuccess: () => form.reset('name', 'institution', 'phone', 'purpose', 'visit_target', 'notes'),
    });
}
</script>

<template>
    <PublicLayout title="Buku Tamu Digital">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
            <header class="pb-6 border-b-2 border-[#0F172A]">
                <h1 class="text-3xl font-bold text-[#0F172A]">Buku Tamu Digital</h1>
                <p class="mt-2 text-base text-[#475569]">Catat kunjungan Anda ke kantor desa secara cepat dan tertib.</p>
            </header>

            <p v-if="page.props.flash.success" class="mt-6 rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-sm font-medium text-[#15803D]">
                {{ page.props.flash.success }}
            </p>

            <form class="mt-8 bg-white border border-[#E2E8F0] rounded-xl p-6 sm:p-8 space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="gb-name" class="block text-sm font-medium mb-1">Nama Pengunjung</label>
                        <input id="gb-name" v-model="form.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="gb-inst" class="block text-sm font-medium mb-1">Instansi / Alamat Asal</label>
                        <input id="gb-inst" v-model="form.institution" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="gb-phone" class="block text-sm font-medium mb-1">No. Telepon (opsional)</label>
                        <input id="gb-phone" v-model="form.phone" type="tel" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="gb-date" class="block text-sm font-medium mb-1">Tanggal Kunjungan</label>
                        <input id="gb-date" v-model="form.visit_date" type="date" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="gb-target" class="block text-sm font-medium mb-1">Tujuan Bertemu (opsional)</label>
                    <input id="gb-target" v-model="form.visit_target" type="text" placeholder="Kepala Desa / Sekretaris / Kasi Pelayanan" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="gb-purp" class="block text-sm font-medium mb-1">Keperluan Kunjungan</label>
                    <input id="gb-purp" v-model="form.purpose" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div>
                    <label for="gb-notes" class="block text-sm font-medium mb-1">Catatan (opsional)</label>
                    <textarea id="gb-notes" v-model="form.notes" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                </div>
                <button type="submit" :disabled="form.processing" class="min-h-[44px] px-6 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52]">
                    Simpan Kunjungan
                </button>
            </form>
        </div>
    </PublicLayout>
</template>
