<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Home, Search } from 'lucide-vue-next';

const props = defineProps<{
    status: number;
}>();

const copy = computed(() => {
    switch (props.status) {
        case 403:
            return {
                title: 'Akses Ditolak',
                heading: 'Anda tidak memiliki izin membuka halaman ini',
                message: 'Halaman atau berkas ini hanya dapat diakses oleh petugas yang berwenang. Silakan masuk dengan akun yang sesuai atau kembali ke beranda.',
            };
        case 404:
            return {
                title: 'Halaman Tidak Ditemukan',
                heading: 'Halaman yang Anda cari tidak tersedia',
                message: 'Alamat mungkin sudah berubah, dihapus, atau ada salah ketik. Silakan kembali ke beranda portal desa atau cek status layanan melalui nomor tiket.',
            };
        case 419:
            return {
                title: 'Sesi Formulir Kedaluwarsa',
                heading: 'Halaman terlalu lama tidak digunakan',
                message: 'Demi keamanan, silakan muat ulang halaman sebelumnya lalu kirim kembali formulir Anda.',
            };
        case 503:
            return {
                title: 'Sedang Dalam Pemeliharaan',
                heading: 'Portal desa sedang diperbarui sementara',
                message: 'Mohon tunggu beberapa saat lalu coba akses kembali. Terima kasih atas pengertian Anda.',
            };
        default:
            return {
                title: 'Terjadi Gangguan Sistem',
                heading: 'Maaf, halaman belum dapat dimuat',
                message: 'Terjadi kendala sementara di server kami. Silakan coba beberapa saat lagi atau kembali ke beranda.',
            };
    }
});

function goBack() {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
    }
}
</script>

<template>
    <Head :title="`${status} - ${copy.title}`" />

    <div class="relative min-h-screen bg-[#F8FAFC] flex items-center justify-center px-4 py-12 overflow-hidden">
        <div class="desa-batik-edges" aria-hidden="true" />

        <main class="relative z-10 w-full max-w-xl rounded-2xl border border-[#E2E8F0] bg-white/95 p-7 sm:p-10 text-center space-y-5 shadow-sm">
            <p class="inline-flex items-center justify-center px-3.5 py-1 rounded-full bg-[#EFF6FF] border border-[#BFDBFE] text-xs font-bold text-[#173B70]">
                Kode {{ status }}
            </p>

            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#0F172A]">
                {{ copy.heading }}
            </h1>

            <p class="text-sm sm:text-base text-[#475569] leading-relaxed">
                {{ copy.message }}
            </p>

            <div class="pt-3 flex flex-col sm:flex-row items-center justify-center gap-3">
                <Link
                    href="/"
                    class="min-h-[44px] w-full sm:w-auto px-5 inline-flex items-center justify-center gap-2 rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52] transition-colors"
                >
                    <Home class="w-4 h-4 shrink-0" aria-hidden="true" />
                    <span>Kembali ke Beranda</span>
                </Link>
                <Link
                    href="/lacak"
                    class="min-h-[44px] w-full sm:w-auto px-5 inline-flex items-center justify-center gap-2 rounded-lg border border-[#CBD5E1] bg-white text-[#0F172A] text-sm font-semibold hover:bg-[#F8FAFC] transition-colors"
                >
                    <Search class="w-4 h-4 shrink-0" aria-hidden="true" />
                    <span>Lacak Tiket</span>
                </Link>
                <button
                    type="button"
                    class="min-h-[44px] w-full sm:w-auto px-4 inline-flex items-center justify-center gap-1.5 rounded-lg text-sm font-medium text-[#475569] hover:text-[#0F172A] hover:bg-[#F1F5F9] transition-colors"
                    @click="goBack"
                >
                    <ArrowLeft class="w-4 h-4 shrink-0" aria-hidden="true" />
                    <span>Kembali</span>
                </button>
            </div>
        </main>
    </div>
</template>
