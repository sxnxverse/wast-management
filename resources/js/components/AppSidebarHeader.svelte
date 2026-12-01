<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
    import UserInfo from '@/components/UserInfo.svelte';
    import UserMenuContent from '@/components/UserMenuContent.svelte';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import { SidebarTrigger } from '@/components/ui/sidebar';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    const user = $derived((page.props as any)?.auth?.user);
    const isAdmin = $derived(user?.role === 'admin');
    const isStaff = $derived(user?.role === 'staff');
    const isResident = $derived(Boolean(user) && !isAdmin && !isStaff);
</script>

<header
    class="sticky top-0 z-20 flex h-[60px] shrink-0 items-center justify-between border-b px-4 backdrop-blur-md md:px-6 {isAdmin
        ? 'border-[#334155] bg-[#1E293B]/95 text-[#F1F5F9]'
        : isResident
          ? 'border-[#ECEEEB] bg-[#F8F9FA]/95 text-[#111827]'
          : 'border-[#C9DBFF] bg-[#EBF2FF]/90 text-[#172B4D]'}"
>
    <!-- Left: Sidebar toggle & breadcrumbs -->
    <div class="flex min-w-0 items-center gap-2">
        <SidebarTrigger
            class="-ml-1 {isAdmin
                ? 'text-[#94A3B8] hover:bg-[#273549] hover:text-[#F1F5F9]'
                : isResident
                  ? 'text-[#6B7280] hover:bg-[#EAECE9] hover:text-[#111827]'
                  : 'text-[#35507A] hover:bg-[#DCE8FF] hover:text-[#172B4D]'}"
        />
        {#if breadcrumbs && breadcrumbs.length > 0}
            <div
                class="hidden min-w-0 sm:block {isAdmin
                    ? '[&_a]:text-[#94A3B8] [&_span]:font-medium [&_span]:text-[#F1F5F9]'
                    : isResident
                      ? '[&_a]:text-[#6B7280] [&_span]:font-semibold [&_span]:text-[#111827]'
                      : '[&_a]:text-[#4A6491] [&_span]:font-medium [&_span]:text-[#172B4D]'}"
            >
                <Breadcrumbs {breadcrumbs} />
            </div>
        {/if}
    </div>

    <!-- Right: account menu -->
    <div class="flex items-center gap-2.5 sm:gap-3">
        {#if user}
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    {#snippet children(props)}
                        <button
                            type="button"
                            onclick={props.onclick}
                            aria-expanded={props['aria-expanded']}
                            class="flex max-w-[180px] min-w-0 items-center gap-2 px-2 py-1.5 text-left transition sm:max-w-none sm:px-2.5 {isAdmin
                                ? 'rounded-[8px] border border-[#334155] bg-[#0F172A] text-[#F1F5F9] hover:border-[#38BDF8]/50 hover:bg-[#273549]'
                                : isResident
                                  ? 'rounded-[12px] border border-[#ECEEEB] bg-white text-[#111827] shadow-[0_1px_3px_rgba(16,24,40,0.04)] hover:border-[#168A3E]/30 hover:bg-white'
                                  : 'rounded-[8px] border border-[#C9DBFF] bg-white/85 text-[#172B4D] hover:border-[#3B5BDB]/50 hover:bg-white'}"
                        >
                            <UserInfo {user} />
                        </button>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="w-60 rounded-[12px] shadow-[0_8px_24px_rgba(16,24,40,0.08)] {isAdmin
                        ? 'border-[#334155] bg-[#1E293B] text-[#F1F5F9]'
                        : isResident
                          ? 'border-[#ECEEEB] bg-white text-[#111827]'
                          : 'border-[#C9DBFF] bg-[#FFFFFF] text-[#172B4D]'}"
                    align="end"
                    sideOffset={8}
                >
                    <UserMenuContent {user} />
                </DropdownMenuContent>
            </DropdownMenu>
        {/if}
    </div>
</header>
