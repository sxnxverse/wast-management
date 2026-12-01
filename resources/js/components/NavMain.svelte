<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import {
        SidebarGroup,
        SidebarMenu,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { toUrl } from '@/lib/utils';
    import type { NavItem } from '@/types';

    let {
        items = [],
        darkMode = false,
        accent = 'cyan',
    }: {
        items: (NavItem & { badge?: string | number; badgeVariant?: 'default' | 'alert' })[];
        darkMode?: boolean;
        accent?: 'cyan' | 'green' | 'indigo';
    } = $props();

    const isGreenAccent = $derived(accent === 'green');
    const isIndigoAccent = $derived(accent === 'indigo');

    const url = currentUrlState();
</script>

<SidebarGroup class="px-3 py-2 group-data-[collapsible=icon]:px-2 group-data-[collapsible=icon]:py-3">
    <div
        class="px-3 pb-2 pt-1 text-[11px] font-semibold tracking-[0.08em] uppercase group-data-[collapsible=icon]:hidden {darkMode
            ? 'text-[#98989D]'
            : isGreenAccent
              ? 'text-[#8A9490]'
              : 'text-[#4A6491]'}"
    >
        เมนูหลัก
    </div>

    <SidebarMenu class="space-y-1 group-data-[collapsible=icon]:space-y-2">
        {#each items as item (toUrl(item.href))}
            {@const itemUrl = toUrl(item.href)}
            {@const currentPathOnly = url.currentUrl.split('?')[0]}
            {@const isSettingsPage = currentPathOnly.startsWith('/settings/') || currentPathOnly.endsWith('/profile')}
            {@const isActive = itemUrl.endsWith('/profile')
                ? isSettingsPage
                : url.isCurrentUrl(item.href, url.currentUrl)}
            <SidebarMenuItem>
                <Link
                    href={toUrl(item.href)}
                    aria-label={item.title}
                    title={item.title}
                    class="group flex w-full items-center justify-between gap-3 rounded-[8px] px-3.5 py-2.5 text-[14px] transition group-data-[collapsible=icon]:mx-auto group-data-[collapsible=icon]:size-10 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:gap-0 group-data-[collapsible=icon]:p-0 {isIndigoAccent
                        ? isActive
                            ? 'bg-[#3B5BDB] font-semibold text-white'
                            : 'font-medium text-[#35507A] hover:bg-[#DCE8FF] hover:text-[#172B4D]'
                        : darkMode
                          ? isActive
                              ? isGreenAccent
                                  ? 'bg-[#282828] font-bold text-white'
                                  : 'border border-[#38BDF8]/30 bg-[#38BDF8]/12 font-semibold text-[#38BDF8]'
                              : isGreenAccent
                                ? 'font-bold text-[#B3B3B3] hover:bg-[#181818] hover:text-white'
                                : 'font-medium text-[#94A3B8] hover:bg-[#273549] hover:text-[#F1F5F9]'
                          : isActive
                            ? isGreenAccent
                                ? 'rounded-[10px] bg-white font-semibold text-[#168A3E] shadow-[0_1px_4px_rgba(16,24,40,0.06)]'
                                : 'bg-[#3B5BDB] font-semibold text-white'
                            : isGreenAccent
                              ? 'rounded-[10px] font-medium text-[#525A56] hover:bg-white/60 hover:text-[#111827]'
                              : 'font-medium text-[#35507A] hover:bg-[#DCE8FF] hover:text-[#172B4D]'}"
                >
                    <div class="relative flex min-w-0 items-center gap-3 group-data-[collapsible=icon]:min-w-auto">
                        {#if item.icon}
                            <item.icon
                                class="size-4.5 shrink-0 transition-colors group-data-[collapsible=icon]:size-5 {isIndigoAccent
                                    ? isActive
                                        ? 'text-white'
                                        : 'text-[#4A6491] group-hover:text-[#172B4D]'
                                    : darkMode
                                      ? isActive
                                          ? isGreenAccent
                                              ? 'text-[#1DB954]'
                                              : 'text-[#38BDF8]'
                                          : isGreenAccent
                                            ? 'text-[#B3B3B3] group-hover:text-white'
                                            : 'text-[#94A3B8] group-hover:text-[#F1F5F9]'
                                      : isActive
                                        ? isGreenAccent
                                            ? 'text-[#168A3E]'
                                            : 'text-white'
                                        : isGreenAccent
                                          ? 'text-[#6B7280] group-hover:text-[#111827]'
                                          : 'text-[#4A6491] group-hover:text-[#172B4D]'}"
                            />
                        {/if}
                        {#if item.badge && item.badgeVariant === 'alert'}
                            <span class="hidden size-2 rounded-full bg-[#DC2626] group-data-[collapsible=icon]:absolute group-data-[collapsible=icon]:-right-0.5 group-data-[collapsible=icon]:-top-0.5 group-data-[collapsible=icon]:block"></span>
                        {/if}
                        <span class="truncate group-data-[collapsible=icon]:hidden">{item.title}</span>
                    </div>

                    {#if item.badge}
                        <span
                            class="rounded-full px-2 py-0.5 font-mono text-[11px] leading-none font-bold group-data-[collapsible=icon]:hidden {item.badgeVariant === 'alert'
                                ? 'bg-[#DC2626] text-white'
                                : darkMode
                                  ? isActive
                                      ? isGreenAccent
                                          ? 'bg-[#1DB954] text-white'
                                          : 'bg-[#00E5FF]/20 text-[#00E5FF]'
                                      : 'bg-[#282828] text-[#B3B3B3]'
                                  : isActive
                                    ? isGreenAccent
                                        ? 'bg-[#E6F4EA] text-[#168A3E]'
                                        : 'bg-emerald-100 text-emerald-800'
                                    : 'bg-[#E6F4EA] text-[#168A3E]'}"
                        >
                            {item.badge}
                        </span>
                    {/if}
                </Link>
            </SidebarMenuItem>
        {/each}
    </SidebarMenu>
</SidebarGroup>
