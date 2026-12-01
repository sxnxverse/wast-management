<script lang="ts">
    import { Link, page, useForm } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import Eye from '@lucide/svelte/icons/eye';
    import EyeOff from '@lucide/svelte/icons/eye-off';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { store } from '@/routes/password/confirm';
    /* @chisel-passkeys */
    import {
        index as confirmOptions,
        store as confirmStore,
    } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
    import PasskeyVerify from '@/components/PasskeyVerify.svelte';
    /* @end-chisel-passkeys */

    const DEFAULT_AVATAR = '/images/avatars/eco-avatar-1.jpg';

    let {
        hasPasskeys = false,
    }: {
        hasPasskeys?: boolean;
    } = $props();

    const user = $derived((page.props as any)?.auth?.user);
    const userRole = $derived(user?.role ?? 'resident');
    const isAdmin = $derived(userRole === 'admin');
    const isStaff = $derived(userRole === 'staff');

    const backHref = $derived(
        isAdmin
            ? '/admin/profile'
            : isStaff
              ? '/staff/profile'
              : '/user/profile'
    );

    const cleanName = $derived(
        (user?.name || '')
            .replace(/\s*\(ผู้ขอรับบริการ\)/g, '')
            .replace(/\s*\(ผู้รับบริการ\)/g, '')
            .replace(/\s*\((Admin|Staff|User|Resident)\)/gi, '')
            .trim()
    );

    const avatarSrc = $derived(
        user?.avatar && user.avatar !== '' ? user.avatar : DEFAULT_AVATAR
    );

    const form = useForm({
        password: '',
    });

    let showPassword = $state(false);

    const localizedPasswordError = $derived.by(() => {
        const raw = form.errors.password;
        if (!raw) {
            return '';
        }
        if (raw.toLowerCase().includes('incorrect') || raw.toLowerCase().includes('provided password')) {
            return 'รหัสผ่านไม่ถูกต้อง กรุณาตรวจสอบและลองใหม่อีกครั้ง';
        }
        return raw;
    });

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        form.post(store.url(), {
            preserveState: true,
            onSuccess: () => form.reset('password'),
            onError: () => form.reset('password'),
        });
    }
</script>

<AppHead title="ยืนยันรหัสผ่าน · ความปลอดภัยบัญชี" />

<div
    class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-sky-50 via-teal-50 to-cyan-100 px-4 py-10 text-slate-900"
>
    <!-- Decorative background matching User Portal -->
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
        <div class="mb-5 flex items-center justify-between rounded-2xl border border-white/80 bg-white/75 px-4 py-2.5 shadow-sm backdrop-blur-md">
            <Link
                href={backHref}
                class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1E8C86] transition hover:text-[#174F4C]"
            >
                <ArrowLeft class="size-3.5" />
                <span>กลับหน้าโปรไฟล์</span>
            </Link>
            <div class="inline-flex items-center gap-1 rounded-full border border-[#3CC4BD]/50 bg-[#E8F6F5] px-2.5 py-0.5 text-[11px] font-bold text-[#1E8C86]">
                <span>{isAdmin ? '♻' : isStaff ? '🚛' : '🏡'}</span>
                <span>{isAdmin ? 'ผู้ดูแลระบบ' : isStaff ? 'ทีมจัดเก็บขยะ' : 'ผู้ขอรับบริการ'}</span>
            </div>
        </div>

        <!-- Confirm Password Card -->
        <div class="overflow-hidden rounded-[28px] border-2 border-[#1E8C86]/30 bg-white shadow-2xl shadow-teal-900/10">
            <!-- Banner Header -->
            <div class="relative overflow-hidden bg-gradient-to-br from-[#2BA8A2] via-cyan-500 to-sky-500 px-8 pt-8 pb-7 text-center text-white">
                <div class="pointer-events-none absolute -top-10 -right-10 h-32 w-32 rounded-full bg-white/15"></div>
                <div class="pointer-events-none absolute -bottom-12 -left-8 h-28 w-28 rounded-full bg-[#FFD23F]/20"></div>

                <div class="relative mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border-2 border-white/40 bg-white/20 shadow-inner backdrop-blur-sm">
                    <ShieldCheck class="size-8 text-[#FFF8E7]" />
                </div>

                <span class="relative mt-3 inline-block rounded-full border border-white/30 bg-white/20 px-3 py-0.5 text-[11px] font-bold tracking-wide">
                    ยืนยันตัวตนเพื่อความปลอดภัย
                </span>
                <h1 class="relative mt-2 text-2xl font-extrabold tracking-tight">
                    ยืนยันรหัสผ่านของคุณ
                </h1>
                <p class="relative mt-1 text-xs leading-relaxed text-white/90">
                    พื้นที่นี้มีการป้องกันความปลอดภัย กรุณากรอกรหัสผ่านปัจจุบันเพื่อดำเนินการต่อ
                </p>
            </div>

            <!-- Body -->
            <div class="p-7 sm:p-8">
                <!-- Current Account Preview -->
                {#if user}
                    <div class="mb-6 flex items-center gap-3 rounded-2xl border-2 border-[#D6EEEC] bg-[#EFF8F7]/80 p-3">
                        <img
                            src={avatarSrc}
                            alt={cleanName}
                            class="h-11 w-11 shrink-0 rounded-full border-2 border-[#2BA8A2] bg-white object-cover shadow-xs"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-extrabold text-[#174F4C]">
                                {cleanName}
                            </p>
                            <p class="truncate text-xs text-[#46716F]">
                                {user.email}
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full bg-[#FFF8E7] px-2.5 py-1 text-[10px] font-extrabold text-[#1E8C86] ring-1 ring-[#FFD23F]">
                            บัญชีปัจจุบัน
                        </span>
                    </div>
                {/if}

                <!-- @chisel-passkeys -->
                {#if hasPasskeys}
                    <div class="mb-2">
                        <PasskeyVerify
                            routes={{
                                options: confirmOptions(),
                                submit: confirmStore(),
                            }}
                            label="ยืนยันตัวตนด้วยพาสคีย์"
                            loadingLabel="กำลังยืนยัน..."
                            separator="หรือยืนยันด้วยรหัสผ่าน"
                        />
                    </div>
                {/if}
                <!-- @end-chisel-passkeys -->

                <form onsubmit={handleSubmit} class="space-y-5">
                    <div>
                        <label
                            for="password"
                            class="mb-1.5 block text-xs font-bold text-[#174F4C]"
                        >
                            รหัสผ่านปัจจุบัน
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type={showPassword ? 'text' : 'password'}
                                bind:value={form.password}
                                required
                                autocomplete="current-password"
                                placeholder="กรอกรหัสผ่านของคุณ"
                                class="w-full rounded-xl border-2 border-[#B7DAD7] bg-[#EFF8F7]/50 py-2.5 pr-11 pl-4 text-sm text-[#174F4C] placeholder:text-slate-400 transition focus:border-[#1E8C86] focus:bg-white focus:ring-4 focus:ring-[#2BA8A2]/20 focus:outline-none"
                            />
                            <button
                                type="button"
                                onclick={() => (showPassword = !showPassword)}
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-[#1E8C86]"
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
                        <InputError message={localizedPasswordError} class="mt-1.5" />
                    </div>

                    <button
                        type="submit"
                        disabled={form.processing}
                        data-test="confirm-password-button"
                        class="w-full rounded-xl bg-gradient-to-r from-[#2BA8A2] to-[#1E8C86] px-5 py-3 text-sm font-extrabold text-white shadow-lg shadow-teal-600/25 transition-all hover:-translate-y-0.5 hover:from-[#23938D] hover:to-[#17726D] disabled:opacity-50"
                    >
                        {#if form.processing}
                            กำลังตรวจสอบรหัสผ่าน...
                        {:else}
                            ยืนยันรหัสผ่าน →
                        {/if}
                    </button>
                </form>

                <div class="mt-6 border-t border-[#E8F6F5] pt-4 text-center">
                    <Link
                        href={backHref}
                        class="text-xs font-bold text-[#46716F] transition hover:text-[#1E8C86] hover:underline"
                    >
                        ยกเลิกและกลับไปหน้าโปรไฟล์
                    </Link>
                </div>
            </div>
        </div>

        <p class="mt-6 text-center text-xs text-teal-800/70">
            ♻ EcoWaste · ระบบบริหารจัดการรับขยะเพื่อสิ่งแวดล้อม
        </p>
    </main>
</div>
