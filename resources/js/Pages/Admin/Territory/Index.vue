<script setup lang="ts">
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ModalDialog from '@/Components/ModalDialog.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import type { DusunItem, RwItem } from '@/types';

defineProps<{
    dusuns: DusunItem[];
}>();

const dusunModal = ref(false);
const editingDusun = ref<DusunItem | null>(null);
const rwTargetDusun = ref<DusunItem | null>(null);
const rtTargetRw = ref<RwItem | null>(null);
const deleteDusunTarget = ref<DusunItem | null>(null);

const dusunForm = useForm({ name: '', code: '', head_name: '', description: '', sort_order: 0 });
const rwForm = useForm({ number: '', head_name: '' });
const rtForm = useForm({ number: '', head_name: '' });

function openCreateDusun() {
    editingDusun.value = null;
    dusunForm.reset();
    dusunModal.value = true;
}

function openEditDusun(dusun: DusunItem) {
    editingDusun.value = dusun;
    dusunForm.name = dusun.name;
    dusunForm.code = dusun.code ?? '';
    dusunForm.head_name = dusun.head_name ?? '';
    dusunForm.description = dusun.description ?? '';
    dusunForm.sort_order = dusun.sort_order;
    dusunModal.value = true;
}

function submitDusun() {
    if (editingDusun.value) {
        dusunForm.put(`/admin/wilayah/dusuns/${editingDusun.value.id}`, { onSuccess: () => { dusunModal.value = false; } });
    } else {
        dusunForm.post('/admin/wilayah/dusuns', { onSuccess: () => { dusunModal.value = false; dusunForm.reset(); } });
    }
}

function submitRw() {
    if (!rwTargetDusun.value) return;
    rwForm.post(`/admin/wilayah/dusuns/${rwTargetDusun.value.id}/rws`, {
        onSuccess: () => {
            rwForm.reset();
            rwTargetDusun.value = null;
        },
    });
}

function submitRt() {
    if (!rtTargetRw.value) return;
    rtForm.post(`/admin/wilayah/rws/${rtTargetRw.value.id}/rts`, {
        onSuccess: () => {
            rtForm.reset();
            rtTargetRw.value = null;
        },
    });
}

function confirmDeleteDusun() {
    if (!deleteDusunTarget.value) return;
    router.delete(`/admin/wilayah/dusuns/${deleteDusunTarget.value.id}`, { onFinish: () => { deleteDusunTarget.value = null; } });
}

function deleteRw(id: number) {
    router.delete(`/admin/wilayah/rws/${id}`);
}

function deleteRt(id: number) {
    router.delete(`/admin/wilayah/rts/${id}`);
}
</script>

<template>
    <AdminLayout title="Wilayah Administrasi" subtitle="Kelola pembagian Dusun, Rukun Warga (RW), dan Rukun Tetangga (RT).">
        <template #actions>
            <button type="button" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8]" @click="openCreateDusun">
                Tambah Dusun
            </button>
        </template>

        <div v-if="dusuns.length > 0" class="space-y-5">
            <section v-for="dusun in dusuns" :key="dusun.id" class="bg-white border border-[#E2E8F0] rounded-xl p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-[#E2E8F0]">
                    <div>
                        <h2 class="text-lg font-bold text-[#0F172A]">
                            {{ dusun.name }}
                            <span v-if="dusun.code" class="text-xs font-normal text-[#64748B] ml-1">({{ dusun.code }})</span>
                        </h2>
                        <p class="text-sm text-[#475569]">Kepala Dusun: {{ dusun.head_name || '-' }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="min-h-[38px] px-3 rounded-lg bg-[#EFF6FF] text-[#1D4ED8] text-xs font-semibold" @click="rwTargetDusun = dusun">+ Tambah RW</button>
                        <button type="button" class="min-h-[38px] px-3 rounded-lg border border-[#CBD5E1] text-xs font-medium" @click="openEditDusun(dusun)">Edit</button>
                        <button type="button" class="min-h-[38px] px-3 rounded-lg border border-[#FECACA] text-xs font-medium text-[#B91C1C]" @click="deleteDusunTarget = dusun">Hapus</button>
                    </div>
                </div>

                <div v-if="dusun.rws.length > 0" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div v-for="rw in dusun.rws" :key="rw.id" class="rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-4">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-[#0F172A]">RW {{ rw.number }}</p>
                                <p class="text-xs text-[#475569]">Ketua: {{ rw.head_name || '-' }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" class="text-xs font-semibold text-[#1D4ED8] hover:underline" @click="rtTargetRw = rw">+ RT</button>
                                <button type="button" class="text-xs font-medium text-[#B91C1C] hover:underline" @click="deleteRw(rw.id)">Hapus</button>
                            </div>
                        </div>
                        <div v-if="rw.rts.length > 0" class="mt-3 flex flex-wrap gap-2">
                            <span
                                v-for="rt in rw.rts"
                                :key="rt.id"
                                class="inline-flex items-center gap-1.5 rounded-md border border-[#CBD5E1] bg-white px-2.5 py-1 text-xs text-[#0F172A]"
                            >
                                <span>RT {{ rt.number }}</span>
                                <button type="button" class="text-[#B91C1C] font-semibold" :aria-label="`Hapus RT ${rt.number}`" @click="deleteRt(rt.id)">×</button>
                            </span>
                        </div>
                        <p v-else class="mt-2 text-xs text-[#64748B]">Belum ada RT.</p>
                    </div>
                </div>
                <p v-else class="mt-4 text-sm text-[#64748B]">Belum ada RW terdaftar di dusun ini.</p>
            </section>
        </div>

        <EmptyState v-else title="Belum ada wilayah dusun" description="Tambahkan dusun pertama untuk menyusun struktur RW dan RT desa." />

        <ModalDialog :open="dusunModal" :title="editingDusun ? 'Edit Dusun' : 'Tambah Dusun'" @close="dusunModal = false">
            <form class="space-y-4" @submit.prevent="submitDusun">
                <div>
                    <label for="ds-name" class="block text-sm font-medium mb-1">Nama Dusun</label>
                    <input id="ds-name" v-model="dusunForm.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="ds-code" class="block text-sm font-medium mb-1">Kode</label>
                        <input id="ds-code" v-model="dusunForm.code" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="ds-sort" class="block text-sm font-medium mb-1">Urutan</label>
                        <input id="ds-sort" v-model="dusunForm.sort_order" type="number" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="ds-head" class="block text-sm font-medium mb-1">Nama Kepala Dusun</label>
                    <input id="ds-head" v-model="dusunForm.head_name" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="dusunModal = false">Batal</button>
                    <button type="submit" :disabled="dusunForm.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan</button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="Boolean(rwTargetDusun)" :title="`Tambah RW di ${rwTargetDusun?.name ?? ''}`" @close="rwTargetDusun = null">
            <form class="space-y-4" @submit.prevent="submitRw">
                <div>
                    <label for="rw-num" class="block text-sm font-medium mb-1">Nomor RW</label>
                    <input id="rw-num" v-model="rwForm.number" type="text" required placeholder="01" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="rwForm.errors.number" class="text-xs text-[#B91C1C] mt-1">{{ rwForm.errors.number }}</p>
                </div>
                <div>
                    <label for="rw-head" class="block text-sm font-medium mb-1">Ketua RW</label>
                    <input id="rw-head" v-model="rwForm.head_name" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="rwTargetDusun = null">Batal</button>
                    <button type="submit" :disabled="rwForm.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan RW</button>
                </div>
            </form>
        </ModalDialog>

        <ModalDialog :open="Boolean(rtTargetRw)" :title="`Tambah RT di RW ${rtTargetRw?.number ?? ''}`" @close="rtTargetRw = null">
            <form class="space-y-4" @submit.prevent="submitRt">
                <div>
                    <label for="rt-num" class="block text-sm font-medium mb-1">Nomor RT</label>
                    <input id="rt-num" v-model="rtForm.number" type="text" required placeholder="01" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    <p v-if="rtForm.errors.number" class="text-xs text-[#B91C1C] mt-1">{{ rtForm.errors.number }}</p>
                </div>
                <div>
                    <label for="rt-head" class="block text-sm font-medium mb-1">Ketua RT</label>
                    <input id="rt-head" v-model="rtForm.head_name" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[42px] px-4 rounded-lg border border-[#CBD5E1] text-sm font-medium" @click="rtTargetRw = null">Batal</button>
                    <button type="submit" :disabled="rtForm.processing" class="min-h-[42px] px-4 rounded-lg bg-[#2563EB] text-white text-sm font-semibold">Simpan RT</button>
                </div>
            </form>
        </ModalDialog>

        <ConfirmDialog :open="Boolean(deleteDusunTarget)" title="Hapus Dusun" :message="`Hapus dusun '${deleteDusunTarget?.name ?? ''}' beserta RW dan RT di dalamnya?`" confirm-label="Ya, Hapus" danger @confirm="confirmDeleteDusun" @cancel="deleteDusunTarget = null" />
    </AdminLayout>
</template>
