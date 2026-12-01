<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import UserIcon from '@lucide/svelte/icons/user';
    import type { Snippet } from 'svelte';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { toUrl } from '@/lib/utils';
    import { edit as editSecurity } from '@/routes/security';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const userRole = $derived((page.props as any)?.auth?.user?.role);
    const isAdmin = $derived(userRole === 'admin');
    const profileHref = $derived(
        userRole === 'admin'
            ? '/admin/profile'
            : userRole === 'staff'
              ? '/staff/profile'
              : '/user/profile'
    );
    const dashboardHref = $derived(
        userRole === 'admin'
            ? '/admin/dashboard'
            : userRole === 'staff'
              ? '/staff/dashboard'
              : '/user/dashboard'
    );

    const sidebarNavItems = $derived<(NavItem & { subtitle: string })[]>([
        {
            title: 'โปรไฟล์ของฉัน',
            subtitle: 'รูปภาพและข้อมูลส่วนตัว',
            href: profileHref,
            icon: UserIcon,
        },
        {
            title: 'ความปลอดภัย',
            subtitle: 'รหัสผ่านและยืนยันตัวตน',
            href: editSecurity(),
            icon: ShieldCheck,
        },
    ]);

    const url = currentUrlState();

    function isSettingsItemActive(itemHref: NonNullable<NavItem['href']>): boolean {
        const resolved = toUrl(itemHref);
        const currentPath = url.currentUrl.split('?')[0];
        if (resolved.endsWith('/profile')) {
            return currentPath.endsWith('/profile');
        }
        return url.isCurrentUrl(itemHref, url.currentUrl);
    }
</script>

<div class="min-h-screen {isAdmin ? 'bg-[#0F172A] text-[#F1F5F9]' : 'bg-[#EFF8F7] text-[#174F4C]'}">
    <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 pt-6 pb-20 sm:px-6">
        <!-- Top Settings Bar -->
        <div
            class="flex flex-col justify-between gap-4 px-5 py-4 sm:flex-row sm:items-center {isAdmin
                ? 'rounded-[16px] border border-[#334155] bg-[#1E293B]'
                : 'rounded-[24px] border-2 border-[#B7DAD7] bg-white shadow-[0_4px_20px_rgba(30,140,134,0.08)]'}"
        >
            <div class="flex items-center gap-3.5">
                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center text-xl {isAdmin
                        ? 'rounded-xl bg-[#38BDF8]/15 text-[#38BDF8] ring-1 ring-[#38BDF8]/35'
                        : 'rounded-2xl border-2 border-[#1E8C86] bg-[#FFF8E7] shadow-[0_2px_0_#1E8C86]'}"
                >
                    <ShieldCheck class="size-5" />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-lg font-semibold tracking-tight sm:text-xl {isAdmin ? 'text-[#F1F5F9]' : 'font-extrabold text-[#1E8C86]'}">
                            ตั้งค่าบัญชีและโปรไฟล์
                        </h1>
                        <span
                            class="hidden rounded-full border px-2.5 py-0.5 text-[10px] font-bold tracking-wider sm:inline-block {isAdmin
                                ? 'border-[#38BDF8]/35 bg-[#38BDF8]/12 text-[#38BDF8]'
                                : 'border-[#3CC4BD] bg-[#E8F6F5] text-[#1E8C86]'}"
                        >
                            {userRole === 'admin'
                                ? 'ผู้ดูแลระบบ'
                                : userRole === 'staff'
                                  ? 'ทีมจัดเก็บขยะ'
                                  : 'ผู้ขอรับบริการ'}
                        </span>
                    </div>
                    <p class="text-xs font-medium {isAdmin ? 'text-[#94A3B8]' : 'text-[#46716F]'}">
                        จัดการรูปโปรไฟล์ ข้อมูลติดต่อ และการตั้งค่าความปลอดภัยของบัญชี
                    </p>
                </div>
            </div>

            <Link
                href={dashboardHref}
                class="inline-flex items-center justify-center gap-1.5 self-start px-4 py-2 text-xs font-semibold transition sm:self-auto {isAdmin
                    ? 'rounded-xl bg-[#38BDF8] text-[#0F172A] hover:bg-[#7DD3FC]'
                    : 'rounded-full border-2 border-[#1E8C86] bg-[#FFF8E7] font-extrabold text-[#1E8C86] shadow-[0_2px_0_#1E8C86] hover:-translate-y-0.5 hover:bg-[#FFE47A]'}"
            >
                <ArrowLeft class="size-3.5" />
                <span>กลับแดชบอร์ด</span>
            </Link>
        </div>

        <!-- Settings Navigation Pills + Main Content -->
        <div class="flex flex-col gap-6 lg:flex-row lg:items-start">
            <aside class="w-full shrink-0 lg:w-60">
                <nav
                    class="grid grid-cols-1 gap-2 p-2.5 sm:grid-cols-2 lg:grid-cols-1 {isAdmin
                        ? 'rounded-[16px] border border-[#334155] bg-[#1E293B]'
                        : 'rounded-[24px] border-2 border-[#B7DAD7] bg-white shadow-[0_4px_20px_rgba(30,140,134,0.06)]'}"
                    aria-label="Settings"
                >
                    {#each sidebarNavItems as item (toUrl(item.href))}
                        {@const isActive = isSettingsItemActive(item.href)}
                        {@const IconComponent = item.icon}
                        <Link
                            href={toUrl(item.href)}
                            class="group flex items-center gap-3 px-3.5 py-3 text-left transition-all {isAdmin
                                ? isActive
                                    ? 'rounded-xl border border-[#38BDF8]/35 bg-[#38BDF8]/12 text-[#38BDF8]'
                                    : 'rounded-xl border border-transparent text-[#94A3B8] hover:bg-[#273549] hover:text-[#F1F5F9]'
                                : isActive
                                  ? 'rounded-2xl border-2 border-[#1E8C86] bg-gradient-to-r from-[#2BA8A2] to-[#1E8C86] text-white shadow-[0_4px_14px_rgba(30,140,134,0.28)]'
                                  : 'rounded-2xl border-2 border-transparent text-[#174F4C] hover:border-[#B7DAD7] hover:bg-[#EFF8F7]'}"
                        >
                            {#if IconComponent}
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl transition {isAdmin
                                        ? isActive
                                            ? 'bg-[#38BDF8]/20 text-[#38BDF8]'
                                            : 'bg-[#273549] text-[#94A3B8] group-hover:text-[#F1F5F9]'
                                        : isActive
                                          ? 'bg-white/20 text-[#FFD23F]'
                                          : 'bg-[#E8F6F5] text-[#1E8C86] group-hover:bg-white'}"
                                >
                                    <IconComponent class="size-4" />
                                </span>
                            {/if}
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">
                                    {item.title}
                                </p>
                                <p
                                    class="truncate text-[11px] {isAdmin
                                        ? isActive
                                            ? 'text-[#38BDF8]/80'
                                            : 'text-[#94A3B8]'
                                        : isActive
                                          ? 'text-white/80'
                                          : 'text-[#46716F]'}"
                                >
                                    {item.subtitle}
                                </p>
                            </div>
                        </Link>
                    {/each}
                </nav>
            </aside>

            <div class="min-w-0 flex-1">
                <section class="space-y-6">
                    {@render children?.()}
                </section>
            </div>
        </div>
    </div>
</div>
