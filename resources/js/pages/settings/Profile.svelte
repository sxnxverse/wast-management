<script module lang="ts">
    import { edit } from '@/routes/profile';

    export const layout = {
        breadcrumbs: [
            {
                title: 'โปรไฟล์ของฉัน',
                href: edit(),
            },
        ],
    };
</script>

<script lang="ts">
    import { page, useForm } from '@inertiajs/svelte';
    import Camera from '@lucide/svelte/icons/camera';
    import Check from '@lucide/svelte/icons/check';
    import Save from '@lucide/svelte/icons/save';
    import Upload from '@lucide/svelte/icons/upload';
    import { untrack } from 'svelte';
    import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
    import AppHead from '@/components/AppHead.svelte';
    import DeleteUser from '@/components/DeleteUser.svelte';
    import InputError from '@/components/InputError.svelte';

    const DEFAULT_AVATAR = '/images/avatars/eco-avatar-1.jpg';

    const PRESET_AVATARS = [
        { src: '/images/avatars/eco-avatar-1.jpg', label: 'อาสารักษ์โลก' },
        { src: '/images/avatars/eco-avatar-2.jpg', label: 'ใบไม้รักษ์โลก' },
        { src: '/images/avatars/eco-avatar-3.jpg', label: 'แมวรักษ์โลก' },
    ];

    const user = $derived(page.props.auth.user);
    const userRole = $derived((user as any)?.role ?? 'resident');
    const roleLabel = $derived(
        userRole === 'admin' ? 'admin' : userRole === 'staff' ? 'ทีมจัดเก็บขยะ' : 'ผู้ขอรับบริการ'
    );

    const cleanName = $derived(
        (user.name || '')
            .replace(/\s*\(ผู้ขอรับบริการ\)/g, '')
            .replace(/\s*\(ผู้รับบริการ\)/g, '')
            .replace(/\s*\((Admin|Staff|User|Resident)\)/gi, '')
            .trim() || user.name
    );

    const form = useForm<{
        _method: 'patch';
        name: string;
        email: string;
        phone: string;
        avatar_file: File | null;
        avatar_preset: string;
        remove_avatar: boolean;
    }>(
        untrack(() => ({
            _method: 'patch',
            name: user.name ?? '',
            email: user.email ?? '',
            phone: ((user as any).phone as string) ?? '',
            avatar_file: null,
            avatar_preset: '',
            remove_avatar: false,
        }))
    );

    let fileInputEl = $state<HTMLInputElement | null>(null);
    let localPreviewUrl = $state<string | null>(null);

    const activeAvatarUrl = $derived.by(() => {
        if (localPreviewUrl) return localPreviewUrl;
        if (form.avatar_preset) return form.avatar_preset;
        if (form.remove_avatar) return DEFAULT_AVATAR;
        return user.avatar && user.avatar !== '' ? user.avatar : DEFAULT_AVATAR;
    });

    const hasPendingAvatarChange = $derived(
        Boolean(form.avatar_file || form.avatar_preset || form.remove_avatar)
    );

    function triggerFileUpload() {
        fileInputEl?.click();
    }

    function handleFileChange(event: Event) {
        const target = event.currentTarget as HTMLInputElement;
        const file = target.files?.[0];
        if (!file) return;

        if (localPreviewUrl) URL.revokeObjectURL(localPreviewUrl);
        localPreviewUrl = URL.createObjectURL(file);
        form.avatar_file = file;
        form.avatar_preset = '';
        form.remove_avatar = false;
    }

    function selectPresetAvatar(src: string) {
        if (localPreviewUrl) {
            URL.revokeObjectURL(localPreviewUrl);
            localPreviewUrl = null;
        }
        if (fileInputEl) fileInputEl.value = '';
        form.avatar_file = null;
        form.avatar_preset = src;
        form.remove_avatar = false;
    }

    function resetToDefaultAvatar() {
        if (localPreviewUrl) {
            URL.revokeObjectURL(localPreviewUrl);
            localPreviewUrl = null;
        }
        if (fileInputEl) fileInputEl.value = '';
        form.avatar_file = null;
        form.avatar_preset = '';
        form.remove_avatar = true;
    }

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        form.post(ProfileController.update.url(), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                if (localPreviewUrl) {
                    URL.revokeObjectURL(localPreviewUrl);
                    localPreviewUrl = null;
                }
                if (fileInputEl) fileInputEl.value = '';
                form.avatar_file = null;
                form.avatar_preset = '';
                form.remove_avatar = false;
            },
        });
    }
</script>

<AppHead title="โปรไฟล์ของฉัน · EcoWaste" />

<div class="space-y-6">
    <!-- Profile Form Card -->
    <form onsubmit={handleSubmit} class="rounded-2xl border border-slate-200 bg-white">
        <input
            bind:this={fileInputEl}
            type="file"
            accept="image/jpeg,image/png,image/webp,image/gif"
            onchange={handleFileChange}
            class="hidden"
        />

        <!-- Identity & Avatar Header -->
        <div class="border-b border-slate-100 p-6">
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                <div class="flex items-center gap-4">
                    <div class="relative shrink-0">
                        <div class="h-18 w-18 overflow-hidden rounded-full border border-slate-200 bg-slate-100">
                            <img src={activeAvatarUrl} alt={cleanName} class="h-full w-full object-cover" />
                        </div>
                        <button
                            type="button"
                            onclick={triggerFileUpload}
                            title="เปลี่ยนรูปโปรไฟล์"
                            class="absolute -right-1 -bottom-1 flex h-7 w-7 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-xs hover:bg-slate-50"
                        >
                            <Camera class="size-3.5" />
                        </button>
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-lg font-bold text-slate-900">{cleanName}</h1>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                {roleLabel}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {user.email}
                            {#if (user as any).phone}
                                <span class="mx-1">·</span>
                                <span>{(user as any).phone}</span>
                            {/if}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onclick={triggerFileUpload}
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    >
                        <Upload class="size-3.5" />
                        <span>อัปโหลดรูป</span>
                    </button>
                    {#if user.avatar || hasPendingAvatarChange}
                        <button
                            type="button"
                            onclick={resetToDefaultAvatar}
                            class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-500 hover:bg-slate-50"
                        >
                            ใช้รูปเริ่มต้น
                        </button>
                    {/if}
                </div>
            </div>

            <!-- Preset Avatars -->
            <div class="mt-5">
                <p class="mb-2 text-xs font-medium text-slate-500">หรือเลือกรูปสำเร็จรูป</p>
                <div class="flex flex-wrap gap-2.5">
                    {#each PRESET_AVATARS as preset (preset.src)}
                        {@const isSelected = activeAvatarUrl === preset.src}
                        <button
                            type="button"
                            onclick={() => selectPresetAvatar(preset.src)}
                            class="relative flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-medium transition {isSelected
                                ? 'border-emerald-600 bg-emerald-50 text-emerald-800'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'}"
                        >
                            <img src={preset.src} alt={preset.label} class="h-7 w-7 rounded-full object-cover" />
                            <span>{preset.label}</span>
                            {#if isSelected}
                                <Check class="size-3.5 text-emerald-600" />
                            {/if}
                        </button>
                    {/each}
                </div>
                <InputError class="mt-1.5" message={form.errors.avatar_file} />
            </div>
        </div>

        <!-- Personal Details -->
        <div class="space-y-4 p-6">
            <h2 class="text-sm font-bold text-slate-900">ข้อมูลส่วนตัว</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="mb-1.5 block text-xs font-semibold text-slate-700">ชื่อ-นามสกุล</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        bind:value={form.name}
                        required
                        autocomplete="name"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-emerald-500 focus:bg-white focus:outline-none"
                    />
                    <InputError class="mt-1" message={form.errors.name} />
                </div>

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold text-slate-700">อีเมล</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        bind:value={form.email}
                        required
                        autocomplete="username"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-emerald-500 focus:bg-white focus:outline-none"
                    />
                    <InputError class="mt-1" message={form.errors.email} />
                </div>

                <div>
                    <label for="phone" class="mb-1.5 block text-xs font-semibold text-slate-700">เบอร์โทรศัพท์</label>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        bind:value={form.phone}
                        autocomplete="tel"
                        placeholder="เช่น 081-234-5678"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 focus:border-emerald-500 focus:bg-white focus:outline-none"
                    />
                    <InputError class="mt-1" message={form.errors.phone} />
                </div>
            </div>

            <div class="flex justify-end border-t border-slate-100 pt-4">
                <button
                    type="submit"
                    disabled={form.processing}
                    data-test="update-profile-button"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-emerald-700 disabled:opacity-50"
                >
                    <Save class="size-4" />
                    <span>{form.processing ? 'กำลังบันทึก...' : 'บันทึกข้อมูล'}</span>
                </button>
            </div>
        </div>
    </form>

    <DeleteUser />
</div>
