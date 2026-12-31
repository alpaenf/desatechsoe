<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { formatDate } from '@/utils/format';
import type { Paginated } from '@/types';

defineProps<{
    books: Array<{
        id: number;
        title: string;
        author: string | null;
        category: string;
        stock_total: number;
        stock_available: number;
        shelf_location: string | null;
    }>;
    loans: Paginated<{
        id: number;
        borrower_name: string;
        borrower_phone: string | null;
        borrowed_at: string;
        due_date: string | null;
        returned_at: string | null;
        status: string;
        book?: { id: number; title: string } | null;
    }>;
}>();

const tab = ref<'books' | 'loans'>('books');
const modalOpen = ref<'books' | 'loans' | null>(null);
const deleteBookTarget = ref<{ id: number; title: string } | null>(null);

const bookForm = useForm({
    title: '',
    author: '',
    category: 'Umum',
    publisher: '',
    published_year: '' as string | number,
    shelf_location: '',
    stock_total: 1,
    description: '',
    is_published: true,
    ebook: null as File | null,
});

const loanForm = useForm({
    library_book_id: '' as string | number,
    borrower_name: '',
    borrower_phone: '',
    borrowed_at: new Date().toISOString().slice(0, 10),
    due_date: '',
    notes: '',
});

function submitBook() {
    bookForm.post('/admin/library/books', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = null;
            bookForm.reset();
        },
    });
}

function submitLoan() {
    loanForm.post('/admin/library/loans', {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = null;
            loanForm.reset();
        },
    });
}

function markReturned(loanId: number) {
    router.patch(`/admin/library/loans/${loanId}/return`, {}, { preserveScroll: true });
}

function confirmDeleteBook() {
    if (!deleteBookTarget.value) return;
    router.delete(`/admin/library/books/${deleteBookTarget.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            deleteBookTarget.value = null;
        },
    });
}
</script>

<template>
    <AdminLayout title="Perpustakaan Digital Desa" subtitle="Kelola katalog buku, unggahan e-book legal, dan pencatatan peminjaman/pengembalian">
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="inline-flex rounded-lg border border-[#E2E8F0] bg-white p-1" role="tablist" aria-label="Tab perpustakaan">
                    <button type="button" role="tab" :aria-selected="tab === 'books'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'books' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'books'">
                        Katalog Buku ({{ books.length }})
                    </button>
                    <button type="button" role="tab" :aria-selected="tab === 'loans'" class="min-h-[38px] px-4 rounded-md text-sm font-medium" :class="tab === 'loans' ? 'bg-[#2563EB] text-white' : 'text-[#475569]'" @click="tab = 'loans'">
                        Peminjaman ({{ loans.total }})
                    </button>
                </div>

                <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-medium hover:bg-[#1D4ED8] inline-flex items-center gap-1.5" @click="modalOpen = tab">
                    <Plus class="w-4 h-4" aria-hidden="true" />
                    {{ tab === 'books' ? 'Tambah Buku' : 'Catat Peminjaman' }}
                </button>
            </div>

            <section v-if="tab === 'books'" class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                <div v-if="books.length > 0" class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Judul & Penulis</th>
                                <th class="py-3 px-4 font-semibold">Kategori</th>
                                <th class="py-3 px-4 font-semibold">Stok</th>
                                <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            <tr v-for="b in books" :key="b.id">
                                <td class="py-3 px-4">
                                    <p class="font-medium text-[#0F172A]">{{ b.title }}</p>
                                    <p class="text-xs text-[#64748B]">{{ b.author || '-' }}<span v-if="b.shelf_location"> · Rak {{ b.shelf_location }}</span></p>
                                </td>
                                <td class="py-3 px-4 text-[#475569]">{{ b.category }}</td>
                                <td class="py-3 px-4 whitespace-nowrap font-semibold text-[#173B70]">{{ b.stock_available }} / {{ b.stock_total }}</td>
                                <td class="py-3 px-4 text-right">
                                    <button type="button" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#B91C1C] hover:bg-[#FEF2F2]" :aria-label="`Hapus ${b.title}`" @click="deleteBookTarget = { id: b.id, title: b.title }">
                                        <Trash2 class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6"><EmptyState title="Belum ada koleksi buku" description="Tambahkan buku cetak atau e-book yang memiliki hak distribusi." /></div>
            </section>

            <section v-else class="space-y-4">
                <div class="bg-white border border-[#E2E8F0] rounded-xl overflow-hidden">
                    <div v-if="loans.data.length > 0" class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-[#F8FAFC] text-xs text-[#475569] border-b border-[#E2E8F0]">
                                <tr>
                                    <th class="py-3 px-4 font-semibold">Buku & Peminjam</th>
                                    <th class="py-3 px-4 font-semibold">Tanggal Pinjam</th>
                                    <th class="py-3 px-4 font-semibold">Status</th>
                                    <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2E8F0]">
                                <tr v-for="l in loans.data" :key="l.id">
                                    <td class="py-3 px-4">
                                        <p class="font-medium text-[#0F172A]">{{ l.book?.title || '-' }}</p>
                                        <p class="text-xs text-[#64748B]">{{ l.borrower_name }}<span v-if="l.borrower_phone"> · {{ l.borrower_phone }}</span></p>
                                    </td>
                                    <td class="py-3 px-4 text-xs text-[#475569] whitespace-nowrap">{{ formatDate(l.borrowed_at) }}</td>
                                    <td class="py-3 px-4"><StatusBadge :label="l.status === 'returned' ? 'Dikembalikan' : 'Dipinjam'" :tone="l.status === 'returned' ? 'success' : 'warning'" /></td>
                                    <td class="py-3 px-4 text-right">
                                        <button v-if="l.status === 'borrowed'" type="button" class="min-h-[34px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium hover:bg-[#F8FAFC]" @click="markReturned(l.id)">
                                            Tandai Kembali
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="p-6"><EmptyState title="Belum ada transaksi peminjaman" description="Catat peminjaman buku warga agar ketersediaan stok terpantau otomatis." /></div>
                </div>
                <Pagination :links="loans.links" :from="loans.from" :to="loans.to" :total="loans.total" />
            </section>
        </div>

        <ModalDialog :open="modalOpen === 'books'" title="Tambah Koleksi Buku" max-width="lg" @close="modalOpen = null">
            <form class="space-y-4" @submit.prevent="submitBook">
                <div>
                    <label for="lb-title" class="block text-sm font-medium mb-1">Judul Buku</label>
                    <input id="lb-title" v-model="bookForm.title" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="lb-author" class="block text-sm font-medium mb-1">Penulis</label>
                        <input id="lb-author" v-model="bookForm.author" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="lb-cat" class="block text-sm font-medium mb-1">Kategori</label>
                        <input id="lb-cat" v-model="bookForm.category" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="lb-stock" class="block text-sm font-medium mb-1">Jumlah Stok</label>
                        <input id="lb-stock" v-model.number="bookForm.stock_total" type="number" min="1" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="lb-year" class="block text-sm font-medium mb-1">Tahun Terbit</label>
                        <input id="lb-year" v-model="bookForm.published_year" type="number" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="lb-shelf" class="block text-sm font-medium mb-1">Lokasi Rak</label>
                        <input id="lb-shelf" v-model="bookForm.shelf_location" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="lb-ebook" class="block text-sm font-medium mb-1">E-book PDF Legal (opsional)</label>
                    <FilePicker id="lb-ebook" accept=".pdf,application/pdf" button-label="Pilih E-book PDF" @change="(files) => (bookForm.ebook = files[0] ?? null)" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = null">Batal</button>
                    <button type="submit" :disabled="bookForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Buku</button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="modalOpen === 'loans'" title="Catat Peminjaman Buku" @close="modalOpen = null">
            <form class="space-y-4" @submit.prevent="submitLoan">
                <div>
                    <label for="ll-book" class="block text-sm font-medium mb-1">Pilih Buku</label>
                    <select id="ll-book" v-model="loanForm.library_book_id" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3 text-sm">
                        <option value="">-- Pilih buku --</option>
                        <option v-for="b in books" :key="b.id" :value="b.id" :disabled="b.stock_available <= 0">
                            {{ b.title }} (sisa {{ b.stock_available }})
                        </option>
                    </select>
                    <p v-if="loanForm.errors.library_book_id" class="mt-1 text-xs text-[#B91C1C]">{{ loanForm.errors.library_book_id }}</p>
                </div>
                <div>
                    <label for="ll-name" class="block text-sm font-medium mb-1">Nama Peminjam</label>
                    <input id="ll-name" v-model="loanForm.borrower_name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="ll-date" class="block text-sm font-medium mb-1">Tanggal Pinjam</label>
                        <input id="ll-date" v-model="loanForm.borrowed_at" type="date" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="ll-due" class="block text-sm font-medium mb-1">Jatuh Tempo</label>
                        <input id="ll-due" v-model="loanForm.due_date" type="date" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="modalOpen = null">Batal</button>
                    <button type="submit" :disabled="loanForm.processing" class="min-h-[42px] px-5 rounded-lg bg-[#2563EB] text-white text-sm font-medium">Simpan Peminjaman</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteBookTarget)" title="Hapus buku?" :message="`Buku '${deleteBookTarget?.title ?? ''}' akan dihapus dari katalog.`" confirm-label="Hapus" danger @confirm="confirmDeleteBook" @cancel="deleteBookTarget = null" />
    </AdminLayout>
</template>
