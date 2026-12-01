<script lang="ts">
    import { Link, useForm } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import Eye from '@lucide/svelte/icons/eye';
    import EyeOff from '@lucide/svelte/icons/eye-off';

    let { passwordRules = '' }: { passwordRules?: string } = $props();

    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    let showPassword = $state(false);
    let showConfirmPassword = $state(false);

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        form.post('/register', {
            preserveState: false,
            onFinish: () => form.reset('password', 'password_confirmation'),
        });
    }
</script>

<AppHead title="สมัครสมาชิกผู้ขอรับบริการ · Citizen Register" />

<div
    class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-sky-50 via-teal-50 to-cyan-100 px-4 py-10 text-slate-900 transition-colors duration-500"
>
    <!-- Decorative background elements matching User Portal -->
    <div class="pointer-events-none absolute -top-40 -left-40 h-[28rem] w-[28rem] rounded-full bg-teal-300/35 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-40 -bottom-40 h-[28rem] w-[28rem] rounded-full bg-sky-300/30 blur-3xl"></div>
    <div class="pointer-events-none absolute top-[12%] right-[10%] hidden text-7xl opacity-10 select-none md:block">
        🌿
    </div>
    <div class="pointer-events-none absolute bottom-[12%] left-[8%] hidden text-7xl opacity-10 select-none md:block">
        🍃
    </div>

    <main class="relative z-10 w-full max-w-md">
        <!-- Top Navigation Bar -->
        <div class="mb-5 flex items-center justify-between rounded-2xl border border-white/80 bg-white/70 px-4 py-2.5 shadow-sm backdrop-blur-md">
            <Link
                href="/login"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-teal-800 transition hover:text-teal-950"
            >
                <span>←</span>
                <span>กลับหน้าเข้าสู่ระบบ</span>
            </Link>
            <div class="inline-flex items-center gap-1 rounded-full bg-teal-100/80 px-2.5 py-0.5 text-[11px] font-semibold text-teal-800">
                <span>🏡</span>
                <span>ผู้ขอรับบริการ</span>
            </div>
        </div>

        <!-- Register Card -->
        <div class="overflow-hidden rounded-3xl border border-teal-200 bg-white shadow-2xl shadow-teal-900/10">
            <!-- Banner Header -->
            <div class="relative overflow-hidden bg-gradient-to-br from-teal-500 via-cyan-500 to-sky-500 px-8 pt-8 pb-7 text-center text-white">
                <div class="pointer-events-none absolute -top-10 -right-10 h-32 w-32 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute -bottom-12 -left-8 h-28 w-28 rounded-full bg-white/10"></div>

                <div class="relative mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white/20 text-3xl shadow-inner ring-1 ring-white/30 backdrop-blur-sm">
                    🏡
                </div>
                <span class="relative mt-3 inline-block rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-semibold tracking-wider uppercase">
                    Citizen Portal · ฝั่งผู้ขอรับบริการ
                </span>
                <h1 class="relative mt-2 text-2xl font-bold tracking-tight">
                    สมัครสมาชิกผู้ขอรับบริการ
                </h1>
                <p class="relative mt-1 text-xs text-white/85">
                    ลงทะเบียนเพื่อแจ้งนัดรับขยะและติดตามสถานะได้สะดวกรวดเร็ว
                </p>
            </div>

            <!-- Form Body -->
            <div class="p-8">
                <form onsubmit={handleSubmit} class="space-y-4">
                    <!-- Name -->
                    <div>
                        <label for="name" class="mb-1.5 block text-xs font-semibold text-teal-950">
                            ชื่อ-นามสกุล / ชื่อผู้ใช้งาน
                        </label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            bind:value={form.name}
                            required
                            autocomplete="name"
                            placeholder="เช่น สมชาย ใจดี"
                            class="w-full rounded-xl border border-teal-200 bg-teal-50/50 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-teal-600 focus:bg-white focus:ring-4 focus:ring-teal-500/20 focus:outline-none"
                        />
                        <InputError message={form.errors.name} class="mt-1.5" />
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="mb-1.5 block text-xs font-semibold text-teal-950">
                            อีเมล
                        </label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            bind:value={form.email}
                            required
                            autocomplete="email"
                            placeholder="email@example.com"
                            class="w-full rounded-xl border border-teal-200 bg-teal-50/50 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-teal-600 focus:bg-white focus:ring-4 focus:ring-teal-500/20 focus:outline-none"
                        />
                        <InputError message={form.errors.email} class="mt-1.5" />
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-semibold text-teal-950">
                            รหัสผ่าน
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                type={showPassword ? 'text' : 'password'}
                                name="password"
                                bind:value={form.password}
                                required
                                autocomplete="new-password"
                                placeholder="กำหนดรหัสผ่านอย่างน้อย 8 ตัวอักษร"
                                class="w-full rounded-xl border border-teal-200 bg-teal-50/50 py-2.5 pr-11 pl-4 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-teal-600 focus:bg-white focus:ring-4 focus:ring-teal-500/20 focus:outline-none"
                            />
                            <button
                                type="button"
                                onclick={() => (showPassword = !showPassword)}
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-teal-700"
                                aria-label={showPassword ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน'}
                                tabindex={-1}
                            >
                                {#if showPassword}
                                    <EyeOff class="size-4" />
                                {:else}
                                    <Eye class="size-4" />
                                {/if}
                            </button>
                        </div>
                        <InputError message={form.errors.password} class="mt-1.5" />
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-teal-950">
                            ยืนยันรหัสผ่าน
                        </label>
                        <div class="relative">
                            <input
                                id="password_confirmation"
                                type={showConfirmPassword ? 'text' : 'password'}
                                name="password_confirmation"
                                bind:value={form.password_confirmation}
                                required
                                autocomplete="new-password"
                                placeholder="กรอกรหัสผ่านอีกครั้งให้ตรงกัน"
                                class="w-full rounded-xl border border-teal-200 bg-teal-50/50 py-2.5 pr-11 pl-4 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-teal-600 focus:bg-white focus:ring-4 focus:ring-teal-500/20 focus:outline-none"
                            />
                            <button
                                type="button"
                                onclick={() => (showConfirmPassword = !showConfirmPassword)}
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-teal-700"
                                aria-label={showConfirmPassword ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน'}
                                tabindex={-1}
                            >
                                {#if showConfirmPassword}
                                    <EyeOff class="size-4" />
                                {:else}
                                    <Eye class="size-4" />
                                {/if}
                            </button>
                        </div>
                        <InputError message={form.errors.password_confirmation} class="mt-1.5" />
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        disabled={form.processing}
                        class="mt-2 w-full rounded-xl bg-gradient-to-r from-teal-500 to-cyan-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-teal-600/25 transition-all hover:-translate-y-0.5 hover:from-teal-600 hover:to-cyan-700 disabled:opacity-50"
                        data-test="register-user-button"
                    >
                        {#if form.processing}
                            กำลังลงทะเบียน...
                        {:else}
                            สมัครสมาชิกผู้ขอรับบริการ →
                        {/if}
                    </button>
                </form>

                <!-- Login link -->
                <div class="mt-6 border-t border-teal-100 pt-5 text-center text-xs text-slate-600">
                    มีบัญชีผู้ใช้งานอยู่แล้ว?
                    <Link
                        href="/login"
                        class="ml-1 font-semibold text-teal-700 underline underline-offset-4 hover:text-teal-950"
                    >
                        เข้าสู่ระบบ
                    </Link>
                </div>
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-teal-800/70">
            ♻ EcoWaste · ระบบบริหารจัดการรับขยะเพื่อสิ่งแวดล้อม
        </p>
    </main>
</div>
