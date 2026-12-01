<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Waste Pickup.',
                href: dashboard(),
            },
        ],
    };
</script>

<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';

    let {
        activeTab = 'resident',
        demoUsers = [],
        categories = [],
        addresses = [],
        myRequests = [],
        notifications = [],
        unreadCount = 0,
        adminStats = { total_requests: 0, status_breakdown: {}, total_collected_weight_kg: 0 },
        allRequests = [],
        teams = [],
        staffAssignments = [],
    }: {
        activeTab?: string;
        demoUsers?: any[];
        categories?: any[];
        addresses?: any[];
        myRequests?: any[];
        notifications?: any[];
        unreadCount?: number;
        adminStats?: any;
        allRequests?: any[];
        teams?: any[];
        staffAssignments?: any[];
    } = $props();

    const currentUser = $derived(page.props.auth?.user as any);
    let currentTab = $state('resident');

    $effect(() => {
        if (activeTab) {
            currentTab = activeTab;
        }
    });

    let feedbackMessage = $state<{ type: 'success' | 'error'; text: string } | null>(null);
    let loading = $state(false);

    // ฟอร์มเพิ่มที่อยู่ใหม่ (Resident)
    let addressForm = $state({
        label: 'บ้านพัก',
        address_line: '',
        subdistrict: '',
        district: '',
        province: 'กรุงเทพมหานคร',
        postal_code: '',
        latitude: '13.7563309',
        longitude: '100.5017651',
        is_default: false,
    });

    // ฟอร์มสร้างคำขอรับขยะ (Resident)
    let requestForm = $state({
        address_id: '',
        category_id: '',
        description: '',
        estimated_quantity: '5',
        quantity_unit: 'กก.',
        preferred_pickup_date: new Date().toISOString().slice(0, 10),
        preferred_time_start: '09:00',
        preferred_time_end: '12:00',
        image_url: 'https://images.unsplash.com/photo-1532996122724-e3c354a0b15b?w=600',
    });

    $effect(() => {
        if (!requestForm.address_id && addresses.length > 0) {
            requestForm.address_id = String(addresses[0].id);
        }
        if (!requestForm.category_id && categories.length > 0) {
            requestForm.category_id = String(categories[0].id);
        }
    });

    // ข้อมูลฟอร์มฝั่ง Admin สำหรับแต่ละคำขอ
    let adminNoteByRequest = $state<Record<number, string>>({});
    let adminScheduleByRequest = $state<Record<number, string>>({});
    let adminTeamByRequest = $state<Record<number, string>>({});
    let adminFilterStatus = $state('');

    // ฟอร์มสร้างทีมเก็บขยะใหม่ (Admin)
    let newTeamForm = $state({
        team_name: '',
        phone: '',
        vehicle_plate: '',
    });

    // ฟอร์มบันทึกผลการเก็บขยะของ Staff
    let staffCompleteForm = $state<Record<number, {
        collected_weight_kg: string;
        collected_quantity: string;
        quantity_unit: string;
        collector_note: string;
        latitude: string;
        longitude: string;
        image_url: string;
    }>>({});

    // ฟอร์มแก้ไขเมื่อแอดมินขอข้อมูลเพิ่ม (Resident)
    let residentUpdateNote = $state<Record<number, string>>({});

    // Strict Monochrome Ladder + Single #0066ff Accent per DESIGN.md
    const statusLabels: Record<string, { label: string; style: 'ink' | 'soft' | 'outline' | 'popular' }> = {
        pending: { label: 'รอตรวจสอบ · Pending', style: 'soft' },
        needs_information: { label: 'ขอข้อมูลเพิ่ม · Needs info', style: 'outline' },
        approved: { label: 'อนุมัติแล้ว · Approved', style: 'soft' },
        scheduled: { label: 'นัดหมายแล้ว · Scheduled', style: 'soft' },
        assigned: { label: 'มอบหมายทีมแล้ว · Assigned', style: 'ink' },
        collecting: { label: 'กำลังเก็บขยะ · Collecting', style: 'popular' },
        completed: { label: 'เสร็จสิ้น · Completed', style: 'ink' },
        cancelled: { label: 'ยกเลิก · Cancelled', style: 'outline' },
    };

    const conditionLabels: Record<string, string> = {
        normal: 'ขยะทั่วไป',
        recyclable: 'ขยะรีไซเคิล',
        organic: 'ขยะอินทรีย์',
        large_item: 'ขยะชิ้นใหญ่',
        hazardous: 'ขยะอันตราย',
    };

    const filteredAdminRequests = $derived(
        adminFilterStatus === 'active_ops'
            ? allRequests.filter((r) => ['assigned', 'collecting'].includes(r.status))
            : adminFilterStatus
              ? allRequests.filter((r) => r.status === adminFilterStatus)
              : allRequests
    );

    function toggleAdminFilter(filterKey: string) {
        adminFilterStatus = adminFilterStatus === filterKey ? '' : filterKey;
    }

    function badgeClass(style?: string): string {
        if (style === 'popular') return 'mb-badge-popular';
        if (style === 'ink') return 'mb-badge-ink';
        if (style === 'outline') return 'mb-badge-outline';
        return 'mb-badge-soft';
    }

    async function callApi(url: string, method: string = 'POST', body?: Record<string, any>) {
        loading = true;
        feedbackMessage = null;
        try {
            const res = await fetch(url, {
                method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                credentials: 'same-origin',
                body: body ? JSON.stringify(body) : undefined,
            });
            const data = await res.json();
            if (!res.ok) {
                const firstError = data?.errors
                    ? (Object.values(data.errors)[0] as string[])?.[0]
                    : null;
                feedbackMessage = {
                    type: 'error',
                    text: firstError || data?.message || 'เกิดข้อผิดพลาดในการเรียก API.',
                };
                return null;
            }
            feedbackMessage = {
                type: 'success',
                text: data?.message || 'ดำเนินการสำเร็จ.',
            };
            router.reload();
            return data;
        } catch (err: any) {
            feedbackMessage = {
                type: 'error',
                text: err?.message || 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้.',
            };
            return null;
        } finally {
            loading = false;
        }
    }

    function switchDemoUser(userId: number) {
        router.post('/dev/switch-user', { user_id: userId });
    }

    async function handleCreateAddress(e: SubmitEvent) {
        e.preventDefault();
        const res = await callApi('/api/addresses', 'POST', {
            ...addressForm,
            latitude: addressForm.latitude ? Number(addressForm.latitude) : null,
            longitude: addressForm.longitude ? Number(addressForm.longitude) : null,
        });
        if (res) {
            addressForm.address_line = '';
            addressForm.subdistrict = '';
            addressForm.district = '';
            addressForm.postal_code = '';
        }
    }

    async function handleDeleteAddress(id: number) {
        await callApi(`/api/addresses/${id}`, 'DELETE');
    }

    async function handleCreateRequest(e: SubmitEvent) {
        e.preventDefault();
        const res = await callApi('/api/pickup-requests', 'POST', {
            address_id: Number(requestForm.address_id),
            category_id: Number(requestForm.category_id),
            description: requestForm.description,
            estimated_quantity: requestForm.estimated_quantity ? Number(requestForm.estimated_quantity) : null,
            quantity_unit: requestForm.quantity_unit,
            preferred_pickup_date: requestForm.preferred_pickup_date || null,
            preferred_time_start: requestForm.preferred_time_start || null,
            preferred_time_end: requestForm.preferred_time_end || null,
            image_urls: requestForm.image_url ? [requestForm.image_url] : [],
        });
        if (res) {
            requestForm.description = '';
        }
    }

    async function handleResidentSendMoreInfo(requestId: number, currentDescription: string) {
        const extra = residentUpdateNote[requestId] || 'ส่งรายละเอียดเพิ่มเติมเรียบร้อยแล้ว';
        await callApi(`/api/pickup-requests/${requestId}`, 'PUT', {
            description: `${currentDescription || ''}\n[ข้อมูลเพิ่มเติม]: ${extra}`.trim(),
            note: extra,
        });
    }

    async function handleResidentCancel(requestId: number) {
        const reason = prompt('กรุณาระบุเหตุผลในการยกเลิกคำขอ:', 'ไม่สะดวกในวันดังกล่าว');
        if (!reason) return;
        await callApi(`/api/pickup-requests/${requestId}/cancel`, 'POST', {
            cancellation_reason: reason,
        });
    }

    async function handleAdminApprove(requestId: number) {
        await callApi(`/api/admin/pickup-requests/${requestId}/approve`, 'POST', {
            note: adminNoteByRequest[requestId] || 'ตรวจสอบข้อมูลครบถ้วน อนุมัติคำขอรับขยะ',
            channels: ['app', 'email'],
        });
    }

    async function handleAdminRequestInfo(requestId: number) {
        const note = adminNoteByRequest[requestId] || prompt('ระบุข้อมูลที่ต้องการให้ผู้ขอรับบริการส่งเพิ่มเติม:', 'กรุณาระบุจุดวางขยะและถ่ายรูปขยะให้ชัดเจน');
        if (!note) return;
        await callApi(`/api/admin/pickup-requests/${requestId}/request-info`, 'POST', {
            information_request_note: note,
            channels: ['app', 'sms'],
        });
    }

    async function handleAdminSchedule(requestId: number) {
        const dt = adminScheduleByRequest[requestId] || new Date(Date.now() + 86400000).toISOString().slice(0, 16).replace('T', ' ');
        await callApi(`/api/admin/pickup-requests/${requestId}/schedule`, 'POST', {
            scheduled_pickup_at: dt,
            note: adminNoteByRequest[requestId] || `นัดหมายเข้ารับขยะวันที่ ${dt}`,
            channels: ['app', 'sms'],
        });
    }

    async function handleAdminAssign(requestId: number) {
        const teamId = adminTeamByRequest[requestId] || (teams[0]?.id ? String(teams[0].id) : '');
        if (!teamId) return;
        await callApi(`/api/admin/pickup-requests/${requestId}/assign`, 'POST', {
            team_id: Number(teamId),
            note: adminNoteByRequest[requestId] || 'มอบหมายให้ทีมเข้าดำเนินการตามตารางนัดหมาย',
            channels: ['app'],
        });
    }

    async function handleAdminCancel(requestId: number) {
        const reason = adminNoteByRequest[requestId] || prompt('ระบุเหตุผลที่แอดมินยกเลิกคำขอ:', 'อยู่นอกเขตพื้นที่ให้บริการ');
        if (!reason) return;
        await callApi(`/api/admin/pickup-requests/${requestId}/cancel`, 'POST', {
            cancellation_reason: reason,
            channels: ['app'],
        });
    }

    async function handleCreateTeam(e: SubmitEvent) {
        e.preventDefault();
        const res = await callApi('/api/admin/collection-teams', 'POST', newTeamForm);
        if (res) {
            newTeamForm.team_name = '';
            newTeamForm.phone = '';
            newTeamForm.vehicle_plate = '';
        }
    }

    function getStaffForm(assignment: any) {
        if (!staffCompleteForm[assignment.id]) {
            staffCompleteForm[assignment.id] = {
                collected_weight_kg: assignment.pickup_request?.estimated_quantity || '5.5',
                collected_quantity: assignment.pickup_request?.estimated_quantity || '5.5',
                quantity_unit: assignment.pickup_request?.quantity_unit || 'กก.',
                collector_note: 'จัดเก็บขยะเรียบร้อย พื้นที่สะอาด',
                latitude: assignment.pickup_request?.address?.latitude || '13.7945123',
                longitude: assignment.pickup_request?.address?.longitude || '100.6087456',
                image_url: 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?w=600',
            };
        }
        return staffCompleteForm[assignment.id];
    }

    async function handleStaffAccept(assignmentId: number) {
        await callApi(`/api/staff/assignments/${assignmentId}/accept`, 'POST', {
            note: 'ทีมรับทราบงานแล้ว เตรียมออกเดินทาง',
        });
    }

    async function handleStaffStart(assignmentId: number) {
        await callApi(`/api/staff/assignments/${assignmentId}/start`, 'POST', {
            note: 'ทีมกำลังเดินทางเข้าพื้นที่เพื่อเก็บขยะ',
        });
    }

    async function handleStaffComplete(assignment: any) {
        const f = getStaffForm(assignment);
        await callApi(`/api/staff/assignments/${assignment.id}/complete`, 'POST', {
            collected_weight_kg: Number(f.collected_weight_kg || 0),
            collected_quantity: Number(f.collected_quantity || 0),
            quantity_unit: f.quantity_unit,
            collector_note: f.collector_note,
            latitude: f.latitude ? Number(f.latitude) : null,
            longitude: f.longitude ? Number(f.longitude) : null,
            image_type: 'after',
            image_urls: f.image_url ? [f.image_url] : [],
        });
    }

    async function handleMarkRead(notificationId: number) {
        await callApi(`/api/notifications/${notificationId}/read`, 'PATCH');
    }

    async function handleMarkAllRead() {
        await callApi('/api/notifications/read-all', 'POST');
    }
</script>

<AppHead title="Workspace. Waste Pickup." />

<div class="min-h-screen bg-[#ffffff] text-[#141414]">
    <div class="mx-auto flex max-w-6xl flex-col gap-8 px-6 pt-8 pb-20">
        <!-- Floating Stadium Nav Pill / Role Switcher Bar (DESIGN.md nav-pill) -->
        <div class="mb-card-featured flex flex-wrap items-center justify-between gap-4 px-6 py-4">
            <div class="flex items-center gap-3">
                <div class="mb-squircle flex h-11 w-11 items-center justify-center bg-[#141414] text-sm font-semibold text-[#ffffff]">
                    {currentUser?.role?.slice(0, 1)?.toUpperCase() || 'U'}
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="mb-title">{currentUser?.name}.</span>
                        <span class="mb-badge-ink">{currentUser?.role}</span>
                    </div>
                    <p class="mb-caption mt-0.5 text-[#707070]">
                        {currentUser?.email} · สลับบัญชีด้านขวาเพื่อทดสอบบทบาทอื่นได้ทันทีในคลิกเดียว.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {#each demoUsers as u}
                    <button
                        type="button"
                        onclick={() => switchDemoUser(u.id)}
                        class={currentUser?.id === u.id ? 'mb-btn-primary' : 'mb-btn-outline'}
                    >
                        <span>{u.name}</span>
                        <span class="mb-caption opacity-70">({u.role})</span>
                    </button>
                {/each}
            </div>
        </div>

        <!-- Page Hero Lockup (Heading-1 652 + Body-lg 300 Light Counterpoint) -->
        <div class="flex flex-wrap items-end justify-between gap-6 pt-2">
            <div>
                <h1 class="mb-h1">Operations workspace.</h1>
                <p class="mb-body-lg mt-3 max-w-2xl text-[#707070]">
                    บริหารจัดการคำขอรับขยะ ตรวจสอบสถานะ นัดหมายทีมจัดเก็บ และบันทึกน้ำหนักขยะจริงในหน้าเดียว.
                </p>
            </div>

            <!-- Segmented Control (mb-segmented track in #f3f3f3 + active #ffffff pill) -->
            <div class="mb-segmented">
                <button
                    type="button"
                    onclick={() => (currentTab = 'resident')}
                    class="mb-segmented-item {currentTab === 'resident' ? 'mb-segmented-item-active' : ''}"
                >
                    <span>Resident</span>
                    <span class="mb-caption">({myRequests.length})</span>
                </button>

                <button
                    type="button"
                    onclick={() => (currentTab = 'notifications')}
                    class="mb-segmented-item {currentTab === 'notifications' ? 'mb-segmented-item-active' : ''}"
                >
                    <span>Notifications</span>
                    {#if unreadCount > 0}
                        <span class="mb-badge-popular">{unreadCount}</span>
                    {:else}
                        <span class="mb-caption">(0)</span>
                    {/if}
                </button>

                <button
                    type="button"
                    onclick={() => (currentTab = 'admin')}
                    class="mb-segmented-item {currentTab === 'admin' ? 'mb-segmented-item-active' : ''}"
                >
                    <span>Admin</span>
                    <span class="mb-caption">({allRequests.length})</span>
                </button>

                <button
                    type="button"
                    onclick={() => (currentTab = 'staff')}
                    class="mb-segmented-item {currentTab === 'staff' ? 'mb-segmented-item-active' : ''}"
                >
                    <span>Collection team</span>
                    <span class="mb-caption">({staffAssignments.length})</span>
                </button>
            </div>
        </div>

        <!-- Toast / Feedback Banner (ex-toast chrome) -->
        {#if feedbackMessage}
            <div class="mb-card-featured flex items-center justify-between px-6 py-4">
                <div class="flex items-center gap-3">
                    <span class={feedbackMessage.type === 'success' ? 'mb-badge-ink' : 'mb-badge-outline'}>
                        {feedbackMessage.type === 'success' ? 'Success' : 'Notice'}
                    </span>
                    <span class="mb-body-sm text-[#141414]">{feedbackMessage.text}</span>
                </div>
                <button type="button" onclick={() => (feedbackMessage = null)} class="mb-btn-pill-soft">
                    Dismiss
                </button>
            </div>
        {/if}

        <!-- ========================================== -->
        <!-- TAB 1: ผู้ขอรับบริการ (RESIDENT)           -->
        <!-- ========================================== -->
        {#if currentTab === 'resident'}
            <div class="grid gap-8 lg:grid-cols-12">
                <!-- คอลัมน์ซ้าย: ฟอร์มสร้างคำขอ + จัดการที่อยู่ -->
                <div class="space-y-8 lg:col-span-5">
                    <!-- Featured Card (#f3f3f3 fill, borderless, 24px corners) -->
                    <div class="mb-card-featured">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="mb-h4">Create pickup request.</h2>
                            <span class="mb-badge-popular">Step 01</span>
                        </div>
                        <p class="mb-body-sm mt-2 text-[#707070]">
                            เลือกประเภทขยะ ระบุรายละเอียด ปริมาณโดยประมาณ วันที่สะดวก และแนบรูปขยะก่อนเก็บ.
                        </p>

                        <form onsubmit={handleCreateRequest} class="mt-6 space-y-4">
                            <div>
                                <label for="req-address" class="mb-label mb-1.5 block text-[#141414]">
                                    สถานที่รับขยะ (Address)
                                </label>
                                <select
                                    id="req-address"
                                    bind:value={requestForm.address_id}
                                    required
                                    class="mb-input !bg-[#ffffff]"
                                >
                                    {#if addresses.length === 0}
                                        <option value="">-- กรุณาเพิ่มที่อยู่ด้านล่างก่อน --</option>
                                    {/if}
                                    {#each addresses as addr}
                                        <option value={String(addr.id)}>
                                            [{addr.label || 'ที่อยู่'}] {addr.address_line} {addr.district || ''} {addr.province || ''}
                                        </option>
                                    {/each}
                                </select>
                            </div>

                            <div>
                                <label for="req-category" class="mb-label mb-1.5 block text-[#141414]">
                                    ประเภทขยะ (Waste category)
                                </label>
                                <select
                                    id="req-category"
                                    bind:value={requestForm.category_id}
                                    required
                                    class="mb-input !bg-[#ffffff]"
                                >
                                    {#each categories as cat}
                                        <option value={String(cat.id)}>
                                            {cat.name} ({conditionLabels[cat.condition] || cat.condition}) {cat.requires_special_handling ? '· ต้องใช้ทีมเฉพาะ' : ''}
                                        </option>
                                    {/each}
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="req-qty" class="mb-label mb-1.5 block text-[#141414]">
                                        ปริมาณโดยประมาณ
                                    </label>
                                    <input
                                        id="req-qty"
                                        type="number"
                                        step="0.1"
                                        bind:value={requestForm.estimated_quantity}
                                        class="mb-input !bg-[#ffffff]"
                                    />
                                </div>
                                <div>
                                    <label for="req-unit" class="mb-label mb-1.5 block text-[#141414]">
                                        หน่วย (กก. / ถุง / ชิ้น)
                                    </label>
                                    <input
                                        id="req-unit"
                                        type="text"
                                        bind:value={requestForm.quantity_unit}
                                        class="mb-input !bg-[#ffffff]"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label for="req-date" class="mb-label mb-1.5 block text-[#141414]">
                                        วันที่สะดวก
                                    </label>
                                    <input
                                        id="req-date"
                                        type="date"
                                        bind:value={requestForm.preferred_pickup_date}
                                        class="mb-input !bg-[#ffffff] !px-3 !text-xs"
                                    />
                                </div>
                                <div>
                                    <label for="req-start" class="mb-label mb-1.5 block text-[#141414]">
                                        เวลาเริ่ม
                                    </label>
                                    <input
                                        id="req-start"
                                        type="time"
                                        bind:value={requestForm.preferred_time_start}
                                        class="mb-input !bg-[#ffffff] !px-3 !text-xs"
                                    />
                                </div>
                                <div>
                                    <label for="req-end" class="mb-label mb-1.5 block text-[#141414]">
                                        ถึงเวลา
                                    </label>
                                    <input
                                        id="req-end"
                                        type="time"
                                        bind:value={requestForm.preferred_time_end}
                                        class="mb-input !bg-[#ffffff] !px-3 !text-xs"
                                    />
                                </div>
                            </div>

                            <div>
                                <label for="req-desc" class="mb-label mb-1.5 block text-[#141414]">
                                    รายละเอียดขยะและจุดวาง
                                </label>
                                <textarea
                                    id="req-desc"
                                    rows="2"
                                    bind:value={requestForm.description}
                                    placeholder="เช่น ขวดพลาสติกและลังกระดาษวางไว้หน้าประตูรั้ว..."
                                    class="mb-input !bg-[#ffffff]"
                                ></textarea>
                            </div>

                            <div>
                                <label for="req-img" class="mb-label mb-1.5 block text-[#141414]">
                                    รูปถ่ายขยะก่อนเก็บ (Before image URL)
                                </label>
                                <input
                                    id="req-img"
                                    type="text"
                                    bind:value={requestForm.image_url}
                                    class="mb-input !bg-[#ffffff] !text-xs"
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={loading || addresses.length === 0}
                                class="mb-btn-primary w-full"
                            >
                                ส่งคำขอรับขยะ
                            </button>
                        </form>
                    </div>

                    <!-- การ์ดบันทึกที่อยู่รับขยะ (mb-card: #ffffff fill, 1px #f0f0f0 outline, 24px corners) -->
                    <div class="mb-card">
                        <div class="flex items-center justify-between">
                            <h2 class="mb-h4">Saved addresses.</h2>
                            <span class="mb-badge-soft">{addresses.length} locations</span>
                        </div>
                        <p class="mb-body-sm mt-1 text-[#707070]">
                            บันทึกที่อยู่รับขยะได้หลายแห่ง เช่น บ้าน คอนโด หรือร้านค้า.
                        </p>

                        <div class="mt-5 space-y-3">
                            {#each addresses as addr (addr.id)}
                                {@const isSelectedAddr = requestForm.address_id === String(addr.id)}
                                <div
                                    onclick={() => (requestForm.address_id = String(addr.id))}
                                    role="button"
                                    tabindex="0"
                                    onkeydown={(e) => e.key === 'Enter' && (requestForm.address_id = String(addr.id))}
                                    class="mb-faq-row flex cursor-pointer items-start justify-between gap-3 transition {isSelectedAddr
                                        ? 'ring-2 ring-[#0066ff] !bg-[#f8faff]'
                                        : ''}"
                                >
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="mb-body-sm font-semibold text-[#141414]">{addr.label || 'ที่อยู่'}</span>
                                            {#if addr.is_default}
                                                <span class="mb-badge-ink">Default</span>
                                            {/if}
                                            {#if isSelectedAddr}
                                                <span class="mb-badge-popular">Selected</span>
                                            {/if}
                                        </div>
                                        <p class="mb-caption mt-1 text-[#707070]">
                                            {addr.address_line} {addr.subdistrict || ''} {addr.district || ''} {addr.province || ''} {addr.postal_code || ''}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onclick={(e) => {
                                            e.stopPropagation();
                                            handleDeleteAddress(addr.id);
                                        }}
                                        class="mb-btn-outline !min-h-[32px] !px-3 !text-xs"
                                    >
                                        ลบ
                                    </button>
                                </div>
                            {/each}
                        </div>

                        <form onsubmit={handleCreateAddress} class="mt-6 space-y-3 border-t border-[#f0f0f0] pt-6">
                            <p class="mb-label text-[#141414]">เพิ่มที่อยู่รับขยะใหม่.</p>
                            <div class="grid grid-cols-3 gap-2">
                                <input
                                    type="text"
                                    bind:value={addressForm.label}
                                    placeholder="บ้าน / คอนโด / ร้านค้า"
                                    required
                                    class="mb-input !text-sm"
                                />
                                <input
                                    type="text"
                                    bind:value={addressForm.address_line}
                                    placeholder="บ้านเลขที่ / ซอย / ถนน *"
                                    required
                                    class="mb-input col-span-2 !text-sm"
                                />
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <input
                                    type="text"
                                    bind:value={addressForm.district}
                                    placeholder="เขต/อำเภอ"
                                    class="mb-input !text-sm"
                                />
                                <input
                                    type="text"
                                    bind:value={addressForm.province}
                                    placeholder="จังหวัด"
                                    class="mb-input !text-sm"
                                />
                                <input
                                    type="text"
                                    bind:value={addressForm.postal_code}
                                    placeholder="รหัสไปรษณีย์"
                                    class="mb-input !text-sm"
                                />
                            </div>
                            <button type="submit" disabled={loading} class="mb-btn-outline w-full">
                                + บันทึกที่อยู่ใหม่
                            </button>
                        </form>
                    </div>
                </div>

                <!-- คอลัมน์ขวา: รายการคำขอของฉันและประวัติสถานะ -->
                <div class="space-y-6 lg:col-span-7">
                    <div class="mb-card">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="mb-h3">My pickup requests.</h2>
                                <p class="mb-body-sm mt-1 text-[#707070]">
                                    ติดตามสถานะคำขอและตรวจสอบประวัติการเปลี่ยนสถานะย้อนหลัง.
                                </p>
                            </div>
                            <span class="mb-badge-soft">{myRequests.length} items</span>
                        </div>

                        {#if myRequests.length === 0}
                            <div class="mb-card-featured mt-6 py-12 text-center">
                                <p class="mb-body text-[#707070]">ยังไม่มีคำขอรับขยะ ลองสร้างคำขอใหม่จากฟอร์มด้านซ้าย.</p>
                            </div>
                        {:else}
                            <div class="mt-6 space-y-6">
                                {#each myRequests as req}
                                    <div class="mb-card-sm space-y-4 !rounded-[24px] !p-6">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <div class="flex items-center gap-3">
                                                <div class="mb-squircle flex h-10 w-10 items-center justify-center bg-[#f3f3f3] text-xs font-semibold text-[#141414]">
                                                    #
                                                </div>
                                                <div>
                                                    <div class="flex items-center gap-2">
                                                        <span class="mb-title">{req.request_no}.</span>
                                                        {#if req.category?.requires_special_handling}
                                                            <span class="mb-badge-ink">Special handling</span>
                                                        {/if}
                                                    </div>
                                                    <p class="mb-caption text-[#707070]">
                                                        ประเภท: {req.category?.name} · สร้างเมื่อ {new Date(req.created_at).toLocaleString('th-TH')}
                                                    </p>
                                                </div>
                                            </div>

                                            <span class={badgeClass(statusLabels[req.status]?.style)}>
                                                {statusLabels[req.status]?.label || req.status}
                                            </span>
                                        </div>

                                        <div class="grid gap-3 rounded-[16px] bg-[#f3f3f3] p-4 sm:grid-cols-2">
                                            <div>
                                                <p class="mb-caption text-[#707070]">สถานที่รับขยะ</p>
                                                <p class="mb-body-sm font-semibold text-[#141414]">
                                                    [{req.address?.label || 'ที่อยู่'}] {req.address?.address_line}
                                                </p>
                                            </div>
                                            <div>
                                                <p class="mb-caption text-[#707070]">ปริมาณโดยประมาณ</p>
                                                <p class="mb-body-sm font-semibold text-[#141414]">
                                                    {req.estimated_quantity || '-'} {req.quantity_unit || ''}
                                                </p>
                                            </div>
                                            <div>
                                                <p class="mb-caption text-[#707070]">ช่วงเวลาที่สะดวก</p>
                                                <p class="mb-body-sm text-[#141414]">
                                                    {req.preferred_pickup_date?.slice(0, 10) || '-'} ({req.preferred_time_start || '-'} – {req.preferred_time_end || '-'})
                                                </p>
                                            </div>
                                            <div>
                                                <p class="mb-caption text-[#707070]">เวลานัดรับขยะจริง</p>
                                                <p class="mb-body-sm font-semibold text-[#141414]">
                                                    {req.scheduled_pickup_at || 'รอจัดตารางนัดหมาย'}
                                                </p>
                                            </div>
                                        </div>

                                        {#if req.description}
                                            <p class="mb-body-sm whitespace-pre-line text-[#262626]">
                                                {req.description}
                                            </p>
                                        {/if}

                                        <!-- กรณีแอดมินขอข้อมูลเพิ่ม (needs_information) -->
                                        {#if req.status === 'needs_information'}
                                            <div class="mb-card-featured !p-4">
                                                <p class="mb-label text-[#141414]">
                                                    เจ้าหน้าที่ขอข้อมูลเพิ่มเติม: {req.information_request_note}
                                                </p>
                                                <div class="mt-3 flex flex-wrap gap-2">
                                                    <input
                                                        type="text"
                                                        bind:value={residentUpdateNote[req.id]}
                                                        placeholder="ระบุข้อมูลเพิ่มเติมเพื่อส่งกลับให้เจ้าหน้าที่..."
                                                        class="mb-input flex-1 !bg-[#ffffff] !py-2 !text-sm"
                                                    />
                                                    <button
                                                        type="button"
                                                        onclick={() => handleResidentSendMoreInfo(req.id, req.description)}
                                                        class="mb-btn-primary"
                                                    >
                                                        ส่งข้อมูลเพิ่ม
                                                    </button>
                                                </div>
                                            </div>
                                        {/if}

                                        <!-- ข้อมูลผลการเก็บขยะจริง (collection_records) -->
                                        {#if req.collection_record}
                                            <div class="mb-card-inverse !p-5">
                                                <div class="flex items-center justify-between">
                                                    <span class="mb-label text-[#ffffff]">Collection record completed.</span>
                                                    <span class="mb-caption text-[#adadad]">
                                                        ผู้บันทึก: {req.collection_record.recorded_by?.name || '-'}
                                                    </span>
                                                </div>
                                                <p class="mb-body-sm mt-2 text-[#ffffff]">
                                                    น้ำหนักขยะจริง: <strong>{req.collection_record.collected_weight_kg} กก.</strong> · จำนวน: <strong>{req.collection_record.collected_quantity} {req.collection_record.quantity_unit || ''}</strong>
                                                </p>
                                                {#if req.collection_record.collector_note}
                                                    <p class="mb-caption mt-1 text-[#adadad]">
                                                        หมายเหตุทีมเก็บขยะ: "{req.collection_record.collector_note}"
                                                    </p>
                                                {/if}
                                            </div>
                                        {/if}

                                        <!-- ไทม์ไลน์ประวัติการเปลี่ยนสถานะ (request_status_logs) -->
                                        {#if req.status_logs?.length > 0}
                                            <div class="border-t border-[#f0f0f0] pt-4">
                                                <p class="mb-label text-[#707070]">Status audit trail (request_status_logs).</p>
                                                <div class="mt-2.5 space-y-2">
                                                    {#each req.status_logs as log}
                                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-[16px] bg-[#f3f3f3] px-3.5 py-2 text-xs">
                                                            <div class="flex flex-wrap items-center gap-2">
                                                                <span class="font-semibold text-[#141414]">
                                                                    {log.old_status ? `${log.old_status} → ${log.new_status}` : log.new_status}
                                                                </span>
                                                                <span class="text-[#707070]">โดย {log.changed_by?.name || 'ระบบ'}</span>
                                                                {#if log.note}
                                                                    <span class="text-[#262626]">— "{log.note}"</span>
                                                                {/if}
                                                            </div>
                                                            <span class="text-[#adadad]">
                                                                {new Date(log.created_at).toLocaleString('th-TH')}
                                                            </span>
                                                        </div>
                                                    {/each}
                                                </div>
                                            </div>
                                        {/if}

                                        {#if !['collecting', 'completed', 'cancelled'].includes(req.status)}
                                            <div class="flex justify-end pt-1">
                                                <button
                                                    type="button"
                                                    onclick={() => handleResidentCancel(req.id)}
                                                    class="mb-btn-outline !min-h-[38px] !px-4 !text-sm"
                                                >
                                                    ยกเลิกคำขอนี้
                                                </button>
                                            </div>
                                        {/if}
                                    </div>
                                {/each}
                            </div>
                        {/if}
                    </div>
                </div>
            </div>
        {/if}

        <!-- ========================================== -->
        <!-- TAB 2: การแจ้งเตือน (NOTIFICATIONS)        -->
        <!-- ========================================== -->
        {#if currentTab === 'notifications'}
            <div class="mb-card">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="mb-h3">Notifications.</h2>
                        <p class="mb-body-sm mt-1 text-[#707070]">
                            แจ้งเตือนอัตโนมัติผ่าน App, Email และ SMS เมื่อสถานะคำขอเปลี่ยนแปลง.
                        </p>
                    </div>
                    {#if unreadCount > 0}
                        <button type="button" onclick={handleMarkAllRead} class="mb-btn-primary">
                            ทำเครื่องหมายว่าอ่านทั้งหมด ({unreadCount})
                        </button>
                    {/if}
                </div>

                {#if notifications.length === 0}
                    <div class="mb-card-featured mt-6 py-12 text-center">
                        <p class="mb-body text-[#707070]">ยังไม่มีรายการแจ้งเตือนสำหรับผู้ใช้นี้.</p>
                    </div>
                {:else}
                    <div class="mt-6 space-y-3">
                        {#each notifications as noti}
                            <div class="mb-faq-row flex flex-wrap items-center justify-between gap-4 {noti.is_read ? 'opacity-75' : ''}">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="mb-badge-ink">{noti.channel}</span>
                                        <span class="mb-body font-semibold text-[#141414]">{noti.title}</span>
                                        {#if !noti.is_read}
                                            <span class="mb-badge-popular">New</span>
                                        {/if}
                                    </div>
                                    <p class="mb-body-sm text-[#707070]">{noti.message}</p>
                                    <p class="mb-caption text-[#adadad]">
                                        ส่งเมื่อ {new Date(noti.sent_at).toLocaleString('th-TH')}
                                    </p>
                                </div>

                                {#if !noti.is_read}
                                    <button
                                        type="button"
                                        onclick={() => handleMarkRead(noti.id)}
                                        class="mb-btn-outline !min-h-[38px] !px-4 !text-sm"
                                    >
                                        อ่านแล้ว
                                    </button>
                                {/if}
                            </div>
                        {/each}
                    </div>
                {/if}
            </div>
        {/if}

        <!-- ========================================== -->
        <!-- TAB 3: เจ้าหน้าที่แอดมิน (ADMIN)           -->
        <!-- ========================================== -->
        {#if currentTab === 'admin'}
            {#if currentUser?.role !== 'admin'}
                <div class="mb-card-featured flex flex-wrap items-center justify-between gap-4">
                    <p class="mb-body-sm text-[#141414]">
                        คุณกำลังเข้าสู่ระบบในฐานะ <strong>{currentUser?.role}</strong> — คลิกปุ่มด้านขวาเพื่อสลับเป็นบัญชี Admin สำหรับกดอนุมัติและจ่ายงาน.
                    </p>
                    <button
                        type="button"
                        onclick={() => {
                            const adminUser = demoUsers.find((u) => u.role === 'admin');
                            if (adminUser) switchDemoUser(adminUser.id);
                        }}
                        class="mb-btn-primary"
                    >
                        สลับเป็น Admin ทันที
                    </button>
                </div>
            {/if}

            <!-- Metric Counter Cards (Display 652 figures on monochrome surfaces) -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <button
                    type="button"
                    onclick={() => toggleAdminFilter('')}
                    class="mb-card text-left transition {adminFilterStatus === '' ? 'ring-2 ring-[#0066ff]' : ''}"
                >
                    <p class="mb-caption text-[#707070]">คำขอทั้งหมด</p>
                    <p class="mb-h1 mt-2">{adminStats.total_requests}</p>
                </button>
                <button
                    type="button"
                    onclick={() => toggleAdminFilter('pending')}
                    class="mb-card text-left transition {adminFilterStatus === 'pending' ? 'ring-2 ring-[#0066ff]' : ''}"
                >
                    <p class="mb-caption text-[#707070]">รอตรวจสอบ (Pending)</p>
                    <p class="mb-h1 mt-2">{adminStats.status_breakdown?.pending || 0}</p>
                </button>
                <button
                    type="button"
                    onclick={() => toggleAdminFilter('active_ops')}
                    class="mb-card text-left transition {adminFilterStatus === 'active_ops' ? 'ring-2 ring-[#0066ff]' : ''}"
                >
                    <p class="mb-caption text-[#707070]">มอบหมาย/กำลังเก็บ</p>
                    <p class="mb-h1 mt-2">
                        {(adminStats.status_breakdown?.assigned || 0) + (adminStats.status_breakdown?.collecting || 0)}
                    </p>
                </button>
                <button
                    type="button"
                    onclick={() => toggleAdminFilter('completed')}
                    class="mb-card text-left transition {adminFilterStatus === 'completed' ? 'ring-2 ring-[#0066ff]' : ''}"
                >
                    <p class="mb-caption text-[#707070]">เก็บเสร็จสิ้น (Completed)</p>
                    <p class="mb-h1 mt-2">{adminStats.status_breakdown?.completed || 0}</p>
                </button>
                <div class="mb-card-featured">
                    <div class="flex items-center justify-between">
                        <p class="mb-caption text-[#707070]">น้ำหนักขยะรวม</p>
                        <span class="mb-badge-popular">Total kg</span>
                    </div>
                    <p class="mb-h1 mt-2">{adminStats.total_collected_weight_kg}</p>
                </div>
            </div>

            <!-- ตารางบริหารจัดการคำขอรับขยะทั้งหมด -->
            <div class="mb-card">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="mb-h3">Dispatch & approval queue.</h2>
                        <p class="mb-body-sm mt-1 text-[#707070]">
                            ตรวจสอบคำขอใหม่ อนุมัติ ขอข้อมูลเพิ่ม จัดตารางนัดหมาย และมอบหมายทีมเก็บขยะ.
                        </p>
                    </div>

                    <select bind:value={adminFilterStatus} class="mb-input !w-auto !py-2 !text-sm">
                        <option value="">แสดงทุกสถานะ ({allRequests.length})</option>
                        {#each Object.entries(statusLabels) as [key, info]}
                            <option value={key}>{info.label}</option>
                        {/each}
                    </select>
                </div>

                <div class="mt-6 space-y-6">
                    {#each filteredAdminRequests as req}
                        <div class="mb-card-sm space-y-4 !rounded-[24px] !p-6">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="mb-title">{req.request_no}.</span>
                                    <span class="mb-badge-soft">{req.category?.name}</span>
                                    {#if req.category?.requires_special_handling}
                                        <span class="mb-badge-ink">Special handling</span>
                                    {/if}
                                    <span class="mb-caption text-[#707070]">
                                        ผู้ขอ: {req.requester?.name} ({req.requester?.phone || req.requester?.email})
                                    </span>
                                </div>

                                <span class={badgeClass(statusLabels[req.status]?.style)}>
                                    {statusLabels[req.status]?.label || req.status}
                                </span>
                            </div>

                            <div class="grid gap-3 rounded-[16px] bg-[#f3f3f3] p-4 sm:grid-cols-3">
                                <div>
                                    <p class="mb-caption text-[#707070]">สถานที่รับขยะ</p>
                                    <p class="mb-body-sm font-semibold text-[#141414]">
                                        [{req.address?.label || 'ที่อยู่'}] {req.address?.address_line} {req.address?.district || ''}
                                    </p>
                                </div>
                                <div>
                                    <p class="mb-caption text-[#707070]">ปริมาณ / วันที่สะดวก</p>
                                    <p class="mb-body-sm text-[#141414]">
                                        {req.estimated_quantity || '-'} {req.quantity_unit || ''} · วันที่ {req.preferred_pickup_date?.slice(0, 10) || '-'}
                                    </p>
                                </div>
                                <div>
                                    <p class="mb-caption text-[#707070]">ทีมที่ได้รับมอบหมาย</p>
                                    <p class="mb-body-sm font-semibold text-[#141414]">
                                        {req.assignments?.length
                                            ? req.assignments.map((a: any) => a.team?.team_name).join(', ')
                                            : 'ยังไม่ได้มอบหมาย'}
                                    </p>
                                </div>
                            </div>

                            {#if req.description}
                                <p class="mb-body-sm text-[#262626]">{req.description}</p>
                            {/if}

                            <!-- แถบเครื่องมือของ Admin -->
                            <div class="grid gap-3 pt-2 sm:grid-cols-12">
                                <div class="sm:col-span-4">
                                    <input
                                        type="text"
                                        bind:value={adminNoteByRequest[req.id]}
                                        placeholder="หมายเหตุ / ข้อความแจ้งเตือน..."
                                        class="mb-input !py-2.5 !text-sm"
                                    />
                                </div>
                                <div class="sm:col-span-3">
                                    <input
                                        type="datetime-local"
                                        bind:value={adminScheduleByRequest[req.id]}
                                        class="mb-input !py-2.5 !text-sm"
                                    />
                                </div>
                                <div class="sm:col-span-5">
                                    <select
                                        bind:value={adminTeamByRequest[req.id]}
                                        class="mb-input !py-2.5 !text-sm"
                                    >
                                        {#each teams as t}
                                            <option value={String(t.id)}>
                                                {t.team_name} ({t.vehicle_plate || 'ไม่มีทะเบียน'})
                                            </option>
                                        {/each}
                                    </select>
                                </div>

                                <div class="flex flex-wrap gap-2 pt-1 sm:col-span-12">
                                    <button
                                        type="button"
                                        onclick={() => handleAdminApprove(req.id)}
                                        disabled={loading}
                                        class="mb-btn-primary !min-h-[40px] !px-4 !text-sm"
                                    >
                                        1. อนุมัติคำขอ
                                    </button>
                                    <button
                                        type="button"
                                        onclick={() => handleAdminSchedule(req.id)}
                                        disabled={loading}
                                        class="mb-btn-outline !min-h-[40px] !px-4 !text-sm"
                                    >
                                        2. นัดวันรับขยะ
                                    </button>
                                    <button
                                        type="button"
                                        onclick={() => handleAdminAssign(req.id)}
                                        disabled={loading}
                                        class="mb-btn-primary !min-h-[40px] !px-4 !text-sm"
                                    >
                                        3. มอบหมายทีมเก็บขยะ
                                    </button>
                                    <button
                                        type="button"
                                        onclick={() => handleAdminRequestInfo(req.id)}
                                        disabled={loading}
                                        class="mb-btn-pill-soft"
                                    >
                                        ขอข้อมูลเพิ่ม
                                    </button>
                                    <button
                                        type="button"
                                        onclick={() => handleAdminCancel(req.id)}
                                        disabled={loading}
                                        class="mb-btn-outline !min-h-[40px] !px-4 !text-sm"
                                    >
                                        ยกเลิกคำขอ
                                    </button>
                                </div>
                            </div>
                        </div>
                    {/each}
                </div>
            </div>

            <!-- ทีมเก็บขยะและฟอร์มสร้างทีมใหม่ -->
            <div class="grid gap-6 md:grid-cols-2">
                <div class="mb-card">
                    <h3 class="mb-h4">Collection teams ({teams.length}).</h3>
                    <div class="mt-5 space-y-3">
                        {#each teams as t}
                            <div class="mb-faq-row">
                                <div class="flex items-center justify-between">
                                    <span class="mb-body font-semibold text-[#141414]">{t.team_name}</span>
                                    <span class="mb-badge-ink">
                                        สำเร็จ {t.completed_assignments_count || 0}/{t.total_assigned || 0} งาน
                                    </span>
                                </div>
                                <p class="mb-caption mt-1 text-[#707070]">
                                    ทะเบียนรถ: {t.vehicle_plate || '-'} · โทร: {t.phone || '-'}
                                </p>
                                <p class="mb-caption mt-1 text-[#262626]">
                                    สมาชิก: {t.members?.map((m: any) => m.name).join(', ') || 'ยังไม่มีสมาชิก'}
                                </p>
                            </div>
                        {/each}
                    </div>
                </div>

                <div class="mb-card-featured">
                    <h3 class="mb-h4">Create new collection team.</h3>
                    <p class="mb-body-sm mt-1 text-[#707070]">
                        เพิ่มทีมจัดเก็บขยะและระบุหมายเลขทะเบียนรถสำหรับปฏิบัติงาน.
                    </p>
                    <form onsubmit={handleCreateTeam} class="mt-5 space-y-3">
                        <input
                            type="text"
                            bind:value={newTeamForm.team_name}
                            placeholder="ชื่อทีมเก็บขยะ *"
                            required
                            class="mb-input !bg-[#ffffff]"
                        />
                        <div class="grid grid-cols-2 gap-3">
                            <input
                                type="text"
                                bind:value={newTeamForm.vehicle_plate}
                                placeholder="ทะเบียนรถเก็บขยะ"
                                class="mb-input !bg-[#ffffff]"
                            />
                            <input
                                type="text"
                                bind:value={newTeamForm.phone}
                                placeholder="เบอร์โทรติดต่อทีม"
                                class="mb-input !bg-[#ffffff]"
                            />
                        </div>
                        <button type="submit" disabled={loading} class="mb-btn-primary">
                            สร้างทีมเก็บขยะ
                        </button>
                    </form>
                </div>
            </div>
        {/if}

        <!-- ========================================== -->
        <!-- TAB 4: ทีมเก็บขยะ (STAFF)                  -->
        <!-- ========================================== -->
        {#if currentTab === 'staff'}
            {#if !['staff', 'admin'].includes(currentUser?.role)}
                <div class="mb-card-featured flex flex-wrap items-center justify-between gap-4">
                    <p class="mb-body-sm text-[#141414]">
                        คุณกำลังเข้าสู่ระบบในฐานะ <strong>{currentUser?.role}</strong> — คลิกปุ่มด้านขวาเพื่อสลับเป็นเจ้าหน้าที่ทีมเก็บขยะ (Staff).
                    </p>
                    <button
                        type="button"
                        onclick={() => {
                            const staffUser = demoUsers.find((u) => u.role === 'staff');
                            if (staffUser) switchDemoUser(staffUser.id);
                        }}
                        class="mb-btn-primary"
                    >
                        สลับเป็น Staff ทีมเก็บขยะ
                    </button>
                </div>
            {/if}

            <div class="mb-card">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="mb-h3">Assigned collection tasks.</h2>
                        <p class="mb-body-sm mt-1 text-[#707070]">
                            รับงาน เริ่มปฏิบัติงาน และบันทึกน้ำหนักขยะจริง พิกัด GPS และรูปถ่ายหลังเก็บ.
                        </p>
                    </div>
                    <span class="mb-badge-soft">{staffAssignments.length} tasks</span>
                </div>

                {#if staffAssignments.length === 0}
                    <div class="mb-card-featured mt-6 py-12 text-center">
                        <p class="mb-body text-[#707070]">
                            ยังไม่มีงานที่ได้รับมอบหมายให้ทีมของคุณ (สามารถไปที่แท็บ Admin เพื่อกดมอบหมายงานให้ทีมได้เลย).
                        </p>
                    </div>
                {:else}
                    <div class="mt-6 space-y-6">
                        {#each staffAssignments as assign}
                            {@const req = assign.pickup_request}
                            {@const f = getStaffForm(assign)}
                            <div class="mb-card-sm space-y-5 !rounded-[24px] !p-6">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="mb-badge-ink">{assign.team?.team_name}</span>
                                        <span class="mb-title">{req?.request_no}.</span>
                                        <span class="mb-badge-soft">{req?.category?.name}</span>
                                        {#if req?.category?.requires_special_handling}
                                            <span class="mb-badge-popular">Special handling</span>
                                        {/if}
                                    </div>

                                    <span class={badgeClass(statusLabels[req?.status]?.style)}>
                                        {statusLabels[req?.status]?.label || req?.status}
                                    </span>
                                </div>

                                <div class="grid gap-3 rounded-[16px] bg-[#f3f3f3] p-4 sm:grid-cols-2">
                                    <div>
                                        <p class="mb-caption text-[#707070]">ผู้ขอรับบริการ</p>
                                        <p class="mb-body-sm font-semibold text-[#141414]">
                                            {req?.requester?.name} (โทร: {req?.requester?.phone || '-'})
                                        </p>
                                    </div>
                                    <div>
                                        <p class="mb-caption text-[#707070]">สถานที่รับขยะ</p>
                                        <p class="mb-body-sm font-semibold text-[#141414]">
                                            [{req?.address?.label || 'ที่อยู่'}] {req?.address?.address_line} {req?.address?.district || ''}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="mb-caption text-[#707070]">ปริมาณโดยประมาณ</p>
                                        <p class="mb-body-sm text-[#141414]">
                                            {req?.estimated_quantity || '-'} {req?.quantity_unit || ''}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="mb-caption text-[#707070]">สถานะการปฏิบัติงาน</p>
                                        <p class="mb-body-sm text-[#141414]">
                                            รับงาน: {assign.accepted_at ? new Date(assign.accepted_at).toLocaleTimeString('th-TH') : 'ยังไม่รับ'} ·
                                            เริ่มเก็บ: {assign.started_at ? new Date(assign.started_at).toLocaleTimeString('th-TH') : 'ยังไม่เริ่ม'}
                                        </p>
                                    </div>
                                </div>

                                {#if req?.status !== 'completed' && req?.status !== 'cancelled'}
                                    <div class="flex flex-wrap gap-3">
                                        <button
                                            type="button"
                                            onclick={() => handleStaffAccept(assign.id)}
                                            disabled={loading || !!assign.accepted_at}
                                            class="mb-btn-outline"
                                        >
                                            {assign.accepted_at ? '✓ รับทราบงานแล้ว' : '1. กดรับงาน (Accept)'}
                                        </button>

                                        <button
                                            type="button"
                                            onclick={() => handleStaffStart(assign.id)}
                                            disabled={loading || req?.status === 'collecting'}
                                            class="mb-btn-primary"
                                        >
                                            {req?.status === 'collecting' ? 'กำลังดำเนินการเก็บขยะ' : '2. เริ่มปฏิบัติงาน (Start collecting)'}
                                        </button>
                                    </div>

                                    <!-- ฟอร์มบันทึกผลการเก็บขยะเมื่อเสร็จสิ้น -->
                                    <div class="mb-card-featured space-y-4 !p-5">
                                        <p class="mb-title">3. บันทึกผลการเก็บขยะเมื่อเสร็จสิ้น.</p>
                                        <div class="grid gap-3 sm:grid-cols-4">
                                            <div>
                                                <label for="w-{assign.id}" class="mb-label mb-1 block text-[#141414]">น้ำหนักจริง (กก.)</label>
                                                <input
                                                    id="w-{assign.id}"
                                                    type="number"
                                                    step="0.1"
                                                    bind:value={f.collected_weight_kg}
                                                    class="mb-input !bg-[#ffffff] !py-2 !text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label for="q-{assign.id}" class="mb-label mb-1 block text-[#141414]">จำนวนจริง</label>
                                                <input
                                                    id="q-{assign.id}"
                                                    type="number"
                                                    step="0.1"
                                                    bind:value={f.collected_quantity}
                                                    class="mb-input !bg-[#ffffff] !py-2 !text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label for="lat-{assign.id}" class="mb-label mb-1 block text-[#141414]">Latitude</label>
                                                <input
                                                    id="lat-{assign.id}"
                                                    type="text"
                                                    bind:value={f.latitude}
                                                    class="mb-input !bg-[#ffffff] !py-2 !text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label for="lng-{assign.id}" class="mb-label mb-1 block text-[#141414]">Longitude</label>
                                                <input
                                                    id="lng-{assign.id}"
                                                    type="text"
                                                    bind:value={f.longitude}
                                                    class="mb-input !bg-[#ffffff] !py-2 !text-sm"
                                                />
                                            </div>
                                        </div>

                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <input
                                                type="text"
                                                bind:value={f.collector_note}
                                                placeholder="หมายเหตุผู้เก็บขยะ..."
                                                class="mb-input !bg-[#ffffff] !py-2 !text-sm"
                                            />
                                            <input
                                                type="text"
                                                bind:value={f.image_url}
                                                placeholder="URL รูปถ่ายหลังเก็บขยะ (After image)"
                                                class="mb-input !bg-[#ffffff] !py-2 !text-sm"
                                            />
                                        </div>

                                        <button
                                            type="button"
                                            onclick={() => handleStaffComplete(assign)}
                                            disabled={loading}
                                            class="mb-btn-primary"
                                        >
                                            บันทึกเก็บขยะเสร็จสิ้น (Complete pickup)
                                        </button>
                                    </div>
                                {:else if req?.collection_record}
                                    <div class="mb-card-inverse !p-5">
                                        <p class="mb-body-sm text-[#ffffff]">
                                            เก็บเสร็จสิ้นเมื่อ {new Date(req.collection_record.recorded_at).toLocaleString('th-TH')} · น้ำหนักจริง: <strong>{req.collection_record.collected_weight_kg} กก.</strong> · หมายเหตุ: {req.collection_record.collector_note || '-'}
                                        </p>
                                    </div>
                                {/if}
                            </div>
                        {/each}
                    </div>
                {/if}
            </div>
        {/if}
    </div>

    <!-- Full-Bleed Polarity-Inverted Footer (mb-footer: #141414 fill, 24px top corners) -->
    <footer class="mb-footer px-6 py-14 md:px-12">
        <div class="mx-auto flex max-w-6xl flex-wrap items-end justify-between gap-8">
            <div>
                <div class="mb-h1 text-[#ffffff]">Waste Pickup.</div>
                <p class="mb-body-sm mt-2 text-[#adadad]">
                    Gallery-white monochrome interface system · Resident, Admin & Collection Team Portal.
                </p>
            </div>
            <div class="flex flex-wrap gap-6 text-sm text-[#adadad]">
                <button type="button" onclick={() => (currentTab = 'resident')} class="hover:text-[#ffffff]">Resident</button>
                <button type="button" onclick={() => (currentTab = 'notifications')} class="hover:text-[#ffffff]">Notifications</button>
                <button type="button" onclick={() => (currentTab = 'admin')} class="hover:text-[#ffffff]">Admin</button>
                <button type="button" onclick={() => (currentTab = 'staff')} class="hover:text-[#ffffff]">Collection team</button>
            </div>
        </div>
    </footer>
</div>
