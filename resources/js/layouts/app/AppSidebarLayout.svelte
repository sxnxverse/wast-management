<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import AppContent from '@/components/AppContent.svelte';
    import AppShell from '@/components/AppShell.svelte';
    import AppSidebar from '@/components/AppSidebar.svelte';
    import AppSidebarHeader from '@/components/AppSidebarHeader.svelte';
    import { Toaster } from '@/components/ui/sonner';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
        children,
    }: {
        breadcrumbs?: BreadcrumbItem[];
        children?: Snippet;
    } = $props();

    const userRole = $derived((page.props as any)?.auth?.user?.role);
    const isAdmin = $derived(userRole === 'admin');
    const isStaff = $derived(userRole === 'staff');
    const isResident = $derived(Boolean(userRole) && !isAdmin && !isStaff);

    $effect(() => {
        if (typeof document === 'undefined') return;
        document.documentElement.classList.toggle('admin-wattvision', isAdmin);
        return () => {
            document.documentElement.classList.remove('admin-wattvision');
        };
    });
</script>

<div
    class={isAdmin
        ? 'min-h-screen bg-[#0F172A] text-[#F1F5F9] [--background:#0F172A] [--foreground:#F1F5F9] [--card:#1E293B] [--card-foreground:#F1F5F9] [--popover:#1E293B] [--popover-foreground:#F1F5F9] [--border:#334155] [--muted:#273549] [--muted-foreground:#94A3B8] [--accent:#273549] [--accent-foreground:#F1F5F9] [--sidebar:#1E293B] [--sidebar-foreground:#F1F5F9] [--sidebar-border:#334155] [--sidebar-accent:#273549] [--sidebar-accent-foreground:#F1F5F9]'
        : isResident
          ? "min-h-screen bg-[#F8F9FA] font-['DM_Sans','Inter',sans-serif] text-[#111827] [--background:#F8F9FA] [--foreground:#111827] [--card:#FFFFFF] [--card-foreground:#111827] [--popover:#FFFFFF] [--popover-foreground:#111827] [--border:#ECEEEB] [--muted:#F2F4F2] [--muted-foreground:#6B7280] [--accent:#E6F4EA] [--accent-foreground:#168A3E] [--sidebar:#F4F5F3] [--sidebar-foreground:#525A56] [--sidebar-border:#ECEEEB] [--sidebar-accent:#FFFFFF] [--sidebar-accent-foreground:#168A3E]"
          : 'min-h-screen bg-white text-[#121212] [--sidebar:#EBF2FF] [--sidebar-foreground:#172B4D] [--sidebar-border:#C9DBFF] [--sidebar-accent:#DCE8FF] [--sidebar-accent-foreground:#172B4D]'}
>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent
            variant="sidebar"
            class="min-w-0 overflow-x-clip {isAdmin
                ? 'bg-[#0F172A] text-[#F1F5F9]'
                : isResident
                  ? 'bg-[#F8F9FA] text-[#111827]'
                  : 'bg-white text-[#121212]'}"
        >
            <AppSidebarHeader {breadcrumbs} />
            {@render children?.()}
        </AppContent>
        <Toaster />
    </AppShell>
</div>
