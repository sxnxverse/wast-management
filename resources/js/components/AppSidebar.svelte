<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Bell from '@lucide/svelte/icons/bell';
    import ClipboardList from '@lucide/svelte/icons/clipboard-list';
    import FolderKanban from '@lucide/svelte/icons/folder-kanban';
    import LayoutDashboard from '@lucide/svelte/icons/layout-dashboard';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import Recycle from '@lucide/svelte/icons/recycle';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import Truck from '@lucide/svelte/icons/truck';
    import Users from '@lucide/svelte/icons/users';
    import type { Snippet } from 'svelte';
    import NavMain from '@/components/NavMain.svelte';
    import {
        Sidebar,
        SidebarContent,
        SidebarHeader,
    } from '@/components/ui/sidebar';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const user = $derived(page.props.auth?.user as any);
    const isAdmin = $derived(user?.role === 'admin');
    const isStaff = $derived(user?.role === 'staff');
    const isResident = $derived(Boolean(user) && !isAdmin && !isStaff);
    const unreadCount = $derived(
        Number((page.props as any)?.unreadCount ?? (page.props as any)?.unreadNotificationCount ?? 0)
    );

    const roleLabel = $derived(
        isAdmin ? 'ผู้ดูแลระบบ' : isStaff ? 'ทีมจัดเก็บขยะ' : 'ผู้ขอรับบริการ'
    );

    const homeHref = $derived(
        isAdmin ? '/admin/dashboard' : isStaff ? '/staff/dashboard' : '/user/dashboard'
    );

    const mainNavItems = $derived<(NavItem & { badge?: string | number; badgeVariant?: 'default' | 'alert' })[]>(
        isAdmin
            ? [
                  {
                      title: 'ภาพรวมระบบ',
                      href: '/admin/dashboard',
                      icon: LayoutDashboard,
                  },
                  {
                      title: 'จัดการคำขอรับขยะ',
                      href: '/admin/requests',
                      icon: ShieldCheck,
                  },
                  {
                      title: 'ประเภทขยะ',
                      href: '/admin/categories',
                      icon: FolderKanban,
                  },
                  {
                      title: 'ทีมเก็บขยะ',
                      href: '/admin/teams',
                      icon: Users,
                  },
                  {
                      title: 'งานภาคสนาม',
                      href: '/admin/staff',
                      icon: Truck,
                  },
              ]
            : isStaff
              ? [
                    {
                        title: 'งานที่ได้รับมอบหมาย',
                        href: '/staff/dashboard',
                        icon: Truck,
                    },
                ]
              : [
                    {
                        title: 'แดชบอร์ด',
                        href: '/user/dashboard',
                        icon: LayoutDashboard,
                    },
                    {
                        title: 'คำขอรับขยะของฉัน',
                        href: '/user/dashboard?tab=requests',
                        icon: ClipboardList,
                    },
                    {
                        title: 'ที่อยู่ของฉัน',
                        href: '/user/dashboard?tab=addresses',
                        icon: MapPin,
                    },
                    {
                        title: 'การแจ้งเตือน',
                        href: '/user/dashboard?tab=notifications',
                        icon: Bell,
                        badge: unreadCount > 0 ? unreadCount : undefined,
                        badgeVariant: 'alert',
                    },
                ]
    );
</script>

<Sidebar
    collapsible="icon"
    variant="inset"
    class={isAdmin
        ? 'border-r border-[#334155] bg-[#1E293B] text-[#F1F5F9]'
        : isResident
          ? 'border-r border-[#ECEEEB] bg-[#F4F5F3] text-[#525A56]'
          : 'border-r border-[#C9DBFF] bg-[#EBF2FF] text-[#172B4D]'}
>
    <SidebarHeader
        class="p-3 group-data-[collapsible=icon]:p-2 {isAdmin
            ? 'border-b border-[#334155] bg-[#1E293B]'
            : isResident
              ? 'bg-[#F4F5F3]'
              : 'border-b border-[#C9DBFF] bg-[#EBF2FF]'}"
    >
        <Link
            href={homeHref}
            class="flex items-center gap-3 rounded-[10px] px-2 py-1.5 transition group-data-[collapsible=icon]:mx-auto group-data-[collapsible=icon]:size-9 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0 {isAdmin
                ? 'hover:bg-[#273549]'
                : isResident
                  ? 'hover:bg-white/70'
                  : 'hover:bg-[#DCE8FF]'}"
        >
            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center group-data-[collapsible=icon]:h-8 group-data-[collapsible=icon]:w-8 {isAdmin
                    ? 'rounded-[8px] bg-[#38BDF8]/15 text-[#38BDF8] ring-1 ring-[#38BDF8]/35'
                    : isResident
                      ? 'rounded-[10px] bg-gradient-to-br from-[#1CA34A] to-[#117A34] text-white shadow-[0_2px_8px_rgba(22,138,62,0.28)]'
                      : 'rounded-[8px] bg-[#3B5BDB] text-white'}"
            >
                <Recycle class="size-5 group-data-[collapsible=icon]:size-4" />
            </div>
            <div class="grid flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden">
                <span
                    class="truncate text-sm {isAdmin
                        ? 'font-semibold text-[#F1F5F9]'
                        : isResident
                          ? 'font-bold tracking-[-0.02em] text-[#111827]'
                          : 'font-display font-bold tracking-[-0.02em] text-[#172B4D]'}"
                >
                    EcoWaste
                </span>
                <span
                    class="flex items-center gap-1.5 truncate {isAdmin
                        ? 'text-xs text-[#94A3B8]'
                        : isResident
                          ? 'text-[10px] font-semibold tracking-[0.06em] text-[#7D8783] uppercase'
                          : 'text-xs text-[#4A6491]'}"
                >
                    {#if isAdmin}
                        <span class="inline-block size-1.5 rounded-full bg-[#34D399]"></span>
                        {roleLabel}
                    {:else if isResident}
                        USER WORKSPACE
                    {:else}
                        {roleLabel}
                    {/if}
                </span>
            </div>
        </Link>
    </SidebarHeader>

    <SidebarContent class="pt-2 {isAdmin ? 'bg-[#1E293B]' : isResident ? 'bg-[#F4F5F3]' : 'bg-[#EBF2FF]'}">
        <NavMain items={mainNavItems} darkMode={isAdmin} accent={isAdmin ? 'cyan' : isResident ? 'green' : 'indigo'} />
    </SidebarContent>
</Sidebar>

{@render children?.()}
