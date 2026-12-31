<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import FilePicker from '@/Components/FilePicker.vue';

const props = defineProps<{
    village: Record<string, string | number | null>;
}>();

const form = useForm({
    name: String(props.village.name ?? ''),
    code: String(props.village.code ?? ''),
    district: String(props.village.district ?? ''),
    regency: String(props.village.regency ?? ''),
    province: String(props.village.province ?? 'Jawa Tengah'),
    address: String(props.village.address ?? ''),
    postal_code: String(props.village.postal_code ?? ''),
    phone: String(props.village.phone ?? ''),
    whatsapp_number: String(props.village.whatsapp_number ?? ''),
    email: String(props.village.email ?? ''),
    tagline: String(props.village.tagline ?? ''),
    service_hours: String(props.village.service_hours ?? ''),
    website_title: String(props.village.website_title ?? ''),
    meta_description: String(props.village.meta_description ?? ''),
    instagram_url: String(props.village.instagram_url ?? ''),
    facebook_url: String(props.village.facebook_url ?? ''),
    youtube_url: String(props.village.youtube_url ?? ''),
    welcome_title: String(props.village.welcome_title ?? ''),
    welcome_message: String(props.village.welcome_message ?? ''),
    village_head_name: String(props.village.village_head_name ?? ''),
    history: String(props.village.history ?? ''),
    origin_story: String(props.village.origin_story ?? ''),
    vision: String(props.village.vision ?? ''),
    mission: String(props.village.mission ?? ''),
    geographic_info: String(props.village.geographic_info ?? ''),
    demographic_summary: String(props.village.demographic_summary ?? ''),
    area_size_ha: props.village.area_size_ha ?? '',
    north_boundary: String(props.village.north_boundary ?? ''),
    south_boundary: String(props.village.south_boundary ?? ''),
    east_boundary: String(props.village.east_boundary ?? ''),
    west_boundary: String(props.village.west_boundary ?? ''),
    social_condition: String(props.village.social_condition ?? ''),
    economic_condition: String(props.village.economic_condition ?? ''),
    education_condition: String(props.village.education_condition ?? ''),
    natural_resources: String(props.village.natural_resources ?? ''),
    human_resources: String(props.village.human_resources ?? ''),
    logo: null as File | null,
    banner: null as File | null,
    village_head_photo: null as File | null,
});

function setFile(field: 'logo' | 'banner' | 'village_head_photo', files: File[]) {
    form[field] = files[0] ?? null;
}

function submit() {
    form.post('/admin/settings', {
        forceFormData: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <AdminLayout title="Pengaturan & Profil Desa" subtitle="Perbarui identitas, kontak, sambutan kepala desa, sejarah, visi misi, dan metadata SEO.">
        <form class="space-y-6" @submit.prevent="submit">
            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4">
                <h2 class="text-base font-bold text-[#0F172A]">Identitas & Kontak Desa</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="s-name" class="block text-sm font-medium mb-1">Nama Desa</label>
                        <input id="s-name" v-model="form.name" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                        <p v-if="form.errors.name" class="text-xs text-[#B91C1C] mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label for="s-code" class="block text-sm font-medium mb-1">Kode Desa</label>
                        <input id="s-code" v-model="form.code" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-district" class="block text-sm font-medium mb-1">Kecamatan</label>
                        <input id="s-district" v-model="form.district" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-regency" class="block text-sm font-medium mb-1">Kabupaten</label>
                        <input id="s-regency" v-model="form.regency" type="text" required class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-phone" class="block text-sm font-medium mb-1">Telepon Kantor</label>
                        <input id="s-phone" v-model="form.phone" type="tel" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-email" class="block text-sm font-medium mb-1">Email Resmi</label>
                        <input id="s-email" v-model="form.email" type="email" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="s-address" class="block text-sm font-medium mb-1">Alamat Kantor Desa</label>
                        <input id="s-address" v-model="form.address" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-hours" class="block text-sm font-medium mb-1">Jam Pelayanan</label>
                        <input id="s-hours" v-model="form.service_hours" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-tagline" class="block text-sm font-medium mb-1">Tagline Portal</label>
                        <input id="s-tagline" v-model="form.tagline" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-3 border-t border-[#E2E8F0]">
                    <div>
                        <label for="s-logo" class="block text-sm font-medium mb-1">Logo Desa (PNG/JPG/WebP, maks 2MB)</label>
                        <FilePicker id="s-logo" accept="image/png,image/jpeg,image/webp" button-label="Pilih Logo Desa" @change="setFile('logo', $event)" />
                    </div>
                    <div>
                        <label for="s-banner" class="block text-sm font-medium mb-1">Banner Beranda (maks 4MB)</label>
                        <FilePicker id="s-banner" accept="image/png,image/jpeg,image/webp" button-label="Pilih Banner Beranda" @change="setFile('banner', $event)" />
                    </div>
                    <div>
                        <label for="s-headphoto" class="block text-sm font-medium mb-1">Foto Kepala Desa (maks 2MB)</label>
                        <FilePicker id="s-headphoto" accept="image/png,image/jpeg,image/webp" button-label="Pilih Foto Kepala Desa" @change="setFile('village_head_photo', $event)" />
                    </div>
                </div>
            </section>

            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4">
                <h2 class="text-base font-bold text-[#0F172A]">Sambutan Kepala Desa & Visi Misi</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="s-headname" class="block text-sm font-medium mb-1">Nama Kepala Desa</label>
                        <input id="s-headname" v-model="form.village_head_name" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-wtitle" class="block text-sm font-medium mb-1">Judul Sambutan</label>
                        <input id="s-wtitle" v-model="form.welcome_title" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="s-wmsg" class="block text-sm font-medium mb-1">Isi Sambutan</label>
                        <textarea id="s-wmsg" v-model="form.welcome_message" rows="4" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="s-vision" class="block text-sm font-medium mb-1">Visi Desa</label>
                        <textarea id="s-vision" v-model="form.vision" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="s-mission" class="block text-sm font-medium mb-1">Misi Desa</label>
                        <textarea id="s-mission" v-model="form.mission" rows="4" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    </div>
                </div>
            </section>

            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4">
                <h2 class="text-base font-bold text-[#0F172A]">Sejarah, Geografis & Batas Wilayah</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label for="s-history" class="block text-sm font-medium mb-1">Sejarah Desa</label>
                        <textarea id="s-history" v-model="form.history" rows="3" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="s-geo" class="block text-sm font-medium mb-1">Kondisi Geografis</label>
                        <textarea id="s-geo" v-model="form.geographic_info" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-north" class="block text-sm font-medium mb-1">Batas Utara</label>
                        <input id="s-north" v-model="form.north_boundary" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-south" class="block text-sm font-medium mb-1">Batas Selatan</label>
                        <input id="s-south" v-model="form.south_boundary" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-east" class="block text-sm font-medium mb-1">Batas Timur</label>
                        <input id="s-east" v-model="form.east_boundary" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-west" class="block text-sm font-medium mb-1">Batas Barat</label>
                        <input id="s-west" v-model="form.west_boundary" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-area" class="block text-sm font-medium mb-1">Luas Wilayah (ha)</label>
                        <input id="s-area" v-model="form.area_size_ha" type="number" step="0.01" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                </div>
            </section>

            <section class="bg-white border border-[#E2E8F0] rounded-xl p-6 space-y-4">
                <h2 class="text-base font-bold text-[#0F172A]">SEO & Media Sosial</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="s-wtitle2" class="block text-sm font-medium mb-1">Judul Website (SEO)</label>
                        <input id="s-wtitle2" v-model="form.website_title" type="text" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div>
                        <label for="s-ig" class="block text-sm font-medium mb-1">URL Instagram</label>
                        <input id="s-ig" v-model="form.instagram_url" type="url" class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] px-3 text-sm" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="s-meta" class="block text-sm font-medium mb-1">Meta Description</label>
                        <textarea id="s-meta" v-model="form.meta_description" rows="2" class="w-full rounded-lg border border-[#CBD5E1] p-3 text-sm" />
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="min-h-[44px] px-6 rounded-lg bg-[#2563EB] text-white text-sm font-semibold hover:bg-[#1D4ED8] disabled:opacity-60"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan Desa' }}
                </button>
            </div>
        </form>
    </AdminLayout>
</template>
