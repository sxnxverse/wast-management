<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import LogOut from '@lucide/svelte/icons/log-out';
    import Settings from '@lucide/svelte/icons/settings';
    import {
        DropdownMenuGroup,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuSeparator,
    } from '@/components/ui/dropdown-menu';
    import UserInfo from '@/components/UserInfo.svelte';
    import type { User } from '@/types';

    let {
        user,
    }: {
        user: User;
    } = $props();

    const role = $derived((user as any)?.role);
    const isAdmin = $derived(role === 'admin');
    const isStaff = $derived(role === 'staff');
    const isResident = $derived(!isAdmin && !isStaff);
    const profileHref = $derived(
        role === 'admin'
            ? '/admin/profile'
            : role === 'staff'
              ? '/staff/profile'
              : '/user/profile'
    );
    const logoutHref = $derived(
        role === 'admin'
            ? '/admin/logout'
            : role === 'staff'
              ? '/staff/logout'
              : '/user/logout'
    );

    function handleLogout(propsOnClick?: () => void) {
        return () => {
            propsOnClick?.();
            router.flushAll();
        };
    }
</script>

<DropdownMenuLabel class="p-0 font-normal">
    <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
        <UserInfo {user} showEmail={true} />
    </div>
</DropdownMenuLabel>
<DropdownMenuSeparator />
<DropdownMenuGroup>
    <DropdownMenuItem asChild>
        {#snippet children(props)}
            <Link
                class="{props.class} {isAdmin
                    ? 'text-[#F1F5F9] hover:bg-[#273549] focus:bg-[#273549]'
                    : isResident
                      ? 'text-[#111827] hover:bg-[#F4F5F3] focus:bg-[#F4F5F3]'
                      : ''}"
                href={profileHref}
                prefetch
                onclick={props.onClick}
            >
                <Settings class="mr-2 h-4 w-4 {isAdmin ? 'text-[#38BDF8]' : isResident ? 'text-[#168A3E]' : 'text-[#1E8C86]'}" />
                โปรไฟล์และการตั้งค่า
            </Link>
        {/snippet}
    </DropdownMenuItem>
</DropdownMenuGroup>
<DropdownMenuSeparator />
<DropdownMenuItem asChild>
    {#snippet children(props)}
        <Link
            class="{props.class} {isAdmin
                ? 'text-[#FB7185] hover:bg-[#3B1D2A] focus:bg-[#3B1D2A]'
                : isResident
                  ? 'text-[#DC2626] hover:bg-[#FDECEC] focus:bg-[#FDECEC]'
                  : 'text-[#FF453A] hover:bg-rose-50 focus:bg-rose-50'}"
            href={logoutHref}
            method="post"
            as="button"
            onclick={handleLogout(props.onClick)}
            data-test="logout-button"
        >
            <LogOut class="mr-2 h-4 w-4 {isAdmin ? 'text-[#FB7185]' : isResident ? 'text-[#DC2626]' : 'text-[#FF453A]'}" />
            ออกจากระบบ
        </Link>
    {/snippet}
</DropdownMenuItem>
