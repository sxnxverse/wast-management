<script lang="ts">
    import { Link, useForm } from '@inertiajs/svelte';
    import Eye from '@lucide/svelte/icons/eye';
    import EyeOff from '@lucide/svelte/icons/eye-off';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';

    let {
        status = '',
        canResetPassword = false,
    }: {
        status?: string;
        canResetPassword?: boolean;
    } = $props();

    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    let showPassword = $state(false);

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        form.post('/portal/login', {
            preserveState: false,
            onFinish: () => form.reset('password'),
        });
    }
</script>

<AppHead title="เข้าสู่ระบบ · EcoWaste" />

<div
    class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-emerald-100 via-teal-50 to-lime-50 px-4 py-10 text-slate-900"
>
    <!-- Decorative background -->
    <div class="pointer-events-none absolute -top-40 -left-40 h-[28rem] w-[28rem] rounded-full bg-emerald-400/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-40 -bottom-40 h-[28rem] w-[28rem] rounded-full bg-teal-300/25 blur-3xl"></div>
    <div class="pointer-events-none absolute top-[12%] right-[10%] hidden text-7xl opacity-10 select-none md:block">
        ♻
    </div>
    <div class="pointer-events-none absolute bottom-[12%] left-[8%] hidden text-7xl opacity-10 select-none md:block">
        🌿
    </div>

    <main class="relative z-10 w-full max-w-md">
        <!-- Unified Login Card -->
        <div class="overflow-hidden rounded-3xl border border-emerald-200 bg-white shadow-2xl shadow-emerald-900/10">
            <!-- Banner -->
            <div class="relative overflow-hidden bg-gradient-to-br from-emerald-800 via-emerald-700 to-teal-600 px-8 pt-8 pb-7 text-center text-white">
                <div class="pointer-events-none absolute -top-10 -right-10 h-32 w-32 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute -bottom-12 -left-8 h-28 w-28 rounded-full bg-white/10"></div>

                <div class="relative mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-white/20 text-3xl shadow-inner ring-1 ring-white/30 backdrop-blur-sm">
                    ♻
                </div>
                <span class="relative mt-3 inline-block rounded-full bg-white/20 px-3 py-0.5 text-[11px] font-semibold tracking-wider uppercase">
                    EcoWaste Portal
                </span>
                <h1 class="relative mt-2 text-2xl font-bold tracking-tight">
                    เข้าสู่ระบบ
                </h1>
                <p class="relative mt-1 text-xs text-white/85">
                    กรอกอีเมลหรือเบอร์โทรศัพท์และรหัสผ่าน ระบบจะพาไปยังหน้าของบัญชีคุณโดยอัตโนมัติ
                </p>
            </div>

            <!-- Body -->
            <div class="p-8">
                {#if status}
                    <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-3.5 text-center text-sm font-medium text-emerald-950">
                        {status}
                    </div>
                {/if}

                <form onsubmit={handleSubmit} class="space-y-5">
                    <div>
                        <label for="login-email" class="mb-1.5 block text-xs font-semibold text-emerald-950">
                            อีเมล หรือ เบอร์โทรศัพท์
                        </label>
                        <input
                            id="login-email"
                            type="text"
                            name="email"
                            bind:value={form.email}
                            required
                            autocomplete="username"
                            placeholder="email@example.com หรือ เบอร์โทรศัพท์"
                            class="w-full rounded-xl border border-emerald-200 bg-emerald-50/50 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-emerald-600 focus:bg-white focus:ring-4 focus:ring-emerald-500/20 focus:outline-none"
                        />
                        <InputError message={form.errors.email} class="mt-1.5" />
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="login-password" class="text-xs font-semibold text-emerald-950">รหัสผ่าน</label>
                            {#if canResetPassword}
                                <Link href="/forgot-password" class="text-xs font-medium text-emerald-700 underline hover:text-emerald-950">
                                    ลืมรหัสผ่าน?
                                </Link>
                            {/if}
                        </div>
                        <div class="relative">
                            <input
                                id="login-password"
                                type={showPassword ? 'text' : 'password'}
                                name="password"
                                bind:value={form.password}
                                required
                                autocomplete="current-password"
                                placeholder="••••••••"
                                class="w-full rounded-xl border border-emerald-200 bg-emerald-50/50 py-2.5 pr-11 pl-4 text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-emerald-600 focus:bg-white focus:ring-4 focus:ring-emerald-500/20 focus:outline-none"
                            />
                            <button
                                type="button"
                                onclick={() => (showPassword = !showPassword)}
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-emerald-700"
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

                    <div class="flex items-center justify-between">
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" bind:checked={form.remember} class="h-4 w-4 rounded accent-emerald-700" />
                            <span>จดจำการเข้าสู่ระบบ</span>
                        </label>
                        <Link href="/register" class="text-xs font-semibold text-emerald-700 underline hover:text-emerald-950">
                            สมัครสมาชิกใหม่
                        </Link>
                    </div>

                    <button
                        type="submit"
                        disabled={form.processing}
                        class="w-full rounded-xl bg-gradient-to-r from-emerald-700 to-teal-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-700/25 transition-all hover:-translate-y-0.5 hover:from-emerald-800 hover:to-teal-700 disabled:opacity-50"
                        data-test="login-button"
                    >
                        {#if form.processing}
                            กำลังเข้าสู่ระบบ...
                        {:else}
                            เข้าสู่ระบบ →
                        {/if}
                    </button>
                </form>
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-emerald-800/70">
            ♻ EcoWaste · ระบบบริหารจัดการรับขยะเพื่อสิ่งแวดล้อม
        </p>
    </main>
</div>
