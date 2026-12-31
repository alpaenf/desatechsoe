<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import type { SharedProps } from '@/types';

interface DemoAccount {
    role: string;
    scope: string;
    email: string;
    password: string;
}

const props = defineProps<{
    status?: string | null;
    canResetPassword?: boolean;
    demoAccounts?: DemoAccount[];
}>();

const page = usePage<SharedProps>();
const tenant = computed(() => page.props.tenant);
const hasDemoAccounts = computed(() => (props.demoAccounts?.length ?? 0) > 0);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function selectDemo(account: DemoAccount) {
    form.email = account.email;
    form.password = account.password;
    form.clearErrors();
}

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Masuk ke Dashboard" />

    <div class="min-h-screen bg-[#F8FAFC] flex items-center justify-center px-4 py-8 sm:py-10">
        <div
            class="w-full bg-white border border-[#E2E8F0] rounded-2xl shadow-sm overflow-hidden"
            :class="hasDemoAccounts ? 'max-w-5xl' : 'max-w-md'"
        >
            <div :class="hasDemoAccounts ? 'grid grid-cols-1 lg:grid-cols-12' : ''">
                <div :class="hasDemoAccounts ? 'lg:col-span-5 p-6 sm:p-8' : 'p-6 sm:p-8'">
                    <div class="mb-6">
                        <p class="text-xs font-semibold text-[#173B70]">DesaOne</p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#0F172A]">
                            Masuk Dashboard Petugas
                        </h1>
                        <p v-if="tenant" class="mt-1 text-sm text-[#475569]">
                            {{ tenant.name }}, Kec. {{ tenant.district }}
                        </p>
                    </div>

                    <p
                        v-if="status"
                        class="mb-4 rounded-lg border border-[#BBF7D0] bg-[#F0FDF4] px-3.5 py-2.5 text-sm text-[#15803D]"
                    >
                        {{ status }}
                    </p>

                    <p
                        v-if="page.props.flash.error"
                        class="mb-4 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3.5 py-2.5 text-sm text-[#B91C1C]"
                    >
                        {{ page.props.flash.error }}
                    </p>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">
                                Alamat Email
                            </label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                name="email"
                                autocomplete="email"
                                required
                                autofocus
                                placeholder="nama@desa.id"
                                class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-[#0F172A]"
                            />
                            <p v-if="form.errors.email" class="mt-1.5 text-xs text-[#B91C1C]">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="password" class="block text-sm font-medium text-[#0F172A]">
                                    Kata Sandi
                                </label>
                                <Link
                                    v-if="canResetPassword"
                                    href="/forgot-password"
                                    class="text-xs font-medium text-[#1D4ED8] hover:underline"
                                >
                                    Lupa kata sandi?
                                </Link>
                            </div>
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                name="password"
                                autocomplete="current-password"
                                required
                                class="w-full min-h-[42px] rounded-lg border border-[#CBD5E1] bg-white px-3.5 text-sm text-[#0F172A]"
                            />
                            <p v-if="form.errors.password" class="mt-1.5 text-xs text-[#B91C1C]">
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <label class="flex items-center gap-2.5 text-sm text-[#334155]">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="w-4 h-4 rounded border-[#CBD5E1] accent-[#173B70]"
                            />
                            <span>Ingat sesi saya</span>
                        </label>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full min-h-[44px] rounded-lg bg-[#173B70] text-white text-sm font-semibold hover:bg-[#0F2A52] disabled:opacity-60 transition-colors"
                        >
                            {{ form.processing ? 'Memeriksa akun...' : 'Masuk ke Dashboard' }}
                        </button>
                    </form>

                    <div class="mt-5 pt-4 border-t border-[#E2E8F0]">
                        <Link
                            href="/"
                            class="text-sm font-medium text-[#475569] hover:text-[#0F172A] hover:underline"
                        >
                            Kembali ke portal {{ tenant?.name ?? 'desa' }}
                        </Link>
                    </div>
                </div>

                <aside
                    v-if="hasDemoAccounts"
                    class="lg:col-span-7 bg-[#F8FAFC] border-t lg:border-t-0 lg:border-l border-[#E2E8F0] p-6 sm:p-8 flex flex-col justify-between"
                    aria-label="Pilihan akun demo berdasarkan role"
                >
                    <div>
                        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-4">
                            <div>
                                <h2 class="text-base font-bold text-[#0F172A]">Akun Demo Role</h2>
                                <p class="text-xs text-[#475569] mt-0.5">
                                    Klik salah satu role untuk mengisi email dan kata sandi secara otomatis.
                                </p>
                            </div>
                            <span class="text-xs text-[#475569]">
                                Sandi: <code class="font-semibold text-[#0F172A]">password</code>
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <button
                                v-for="acc in demoAccounts"
                                :key="acc.email"
                                type="button"
                                class="w-full text-left px-3.5 py-2.5 rounded-lg border transition-colors min-h-[54px]"
                                :class="
                                    form.email === acc.email
                                        ? 'bg-[#EFF6FF] border-[#2563EB] text-[#0F172A]'
                                        : 'bg-white border-[#E2E8F0] text-[#0F172A] hover:border-[#94A3B8] hover:bg-white'
                                "
                                @click="selectDemo(acc)"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-semibold truncate">{{ acc.role }}</span>
                                    <span class="text-xs text-[#475569] shrink-0">{{ acc.scope }}</span>
                                </div>
                                <p class="text-xs text-[#475569] truncate mt-0.5">{{ acc.email }}</p>
                            </button>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</template>
