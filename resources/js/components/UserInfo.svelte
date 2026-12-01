<script lang="ts">
    import {
        Avatar,
        AvatarFallback,
        AvatarImage,
    } from '@/components/ui/avatar';
    import { getInitials } from '@/lib/initials';
    import type { User } from '@/types';

    const DEFAULT_AVATAR = '/images/avatars/eco-avatar-1.jpg';

    let {
        user,
        showEmail = false,
    }: {
        user: User;
        showEmail?: boolean;
    } = $props();

    const isAdmin = $derived((user as any)?.role === 'admin');
    const isStaff = $derived((user as any)?.role === 'staff');
    const isResident = $derived(!isAdmin && !isStaff);
    const cleanName = $derived(
        (user.name || '')
            .replace(/\s*\(ผู้ขอรับบริการ\)/g, '')
            .replace(/\s*\(ผู้รับบริการ\)/g, '')
            .replace(/\s*\((Admin|Staff|User|Resident)\)/gi, '')
            .trim()
    );

    let imageFailed = $state(false);
    const avatarSrc = $derived(
        user.avatar && user.avatar !== '' ? user.avatar : DEFAULT_AVATAR
    );

    $effect(() => {
        void avatarSrc;
        imageFailed = false;
    });
</script>

<Avatar
    class="h-8 w-8 overflow-hidden rounded-full {isAdmin
        ? 'border border-[#38BDF8]/40 bg-[#273549]'
        : isResident
          ? 'border border-[#168A3E]/30 bg-[#E6F4EA]'
          : 'border border-[#B7DAD7] bg-[#E8F6F5]'}"
>
    {#if !imageFailed}
        <AvatarImage
            src={avatarSrc}
            alt={cleanName}
            class="h-full w-full object-cover"
            onerror={() => (imageFailed = true)}
        />
    {:else}
        <AvatarFallback
            class="rounded-full text-xs font-bold {isAdmin
                ? 'bg-[#38BDF8]/15 text-[#38BDF8]'
                : isResident
                  ? 'bg-[#168A3E] text-white'
                  : 'bg-[#2BA8A2]/15 text-[#1E8C86]'}"
        >
            {getInitials(cleanName)}
        </AvatarFallback>
    {/if}
</Avatar>

<div class="grid flex-1 text-left text-sm leading-tight min-w-0">
    <span
        class="truncate {isAdmin
            ? 'font-medium text-[#F1F5F9]'
            : isResident
              ? 'font-semibold text-[#111827]'
              : 'font-medium text-[#174F4C]'}">{cleanName}</span
    >
    {#if showEmail}
        <span
            class="truncate text-xs {isAdmin
                ? 'text-[#94A3B8]'
                : isResident
                  ? 'text-[#6B7280]'
                  : 'text-[#46716F]'}">{user.email}</span
        >
    {/if}
</div>
