<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            {
                title: 'ระบบบริหารจัดการรับขยะ',
                href: '/admin/dashboard',
            },
        ],
    };
</script>

<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';

    const currentUser = $derived((page.props as any)?.auth?.user);
    const isStaffUser = $derived(currentUser?.role === 'staff');

    let {
        activeTab = 'overview',
        demoUsers = [],
        categories = [],
        allAddresses = [],
        adminStats = {
            total_requests: 0,
            status_breakdown: {},
            total_collected_weight_kg: 0,
            by_category: [],
            monthly_stats: [],
            year: 2569,
        },
        allRequests = [],
        teams = [],
        staffAssignments = [],
    }: {
        activeTab?: string;
        demoUsers?: any[];
        categories?: any[];
        allAddresses?: any[];
        adminStats?: any;
        allRequests?: any[];
        teams?: any[];
        staffAssignments?: any[];
    } = $props();

    let chartMetric = $state<'requests' | 'weight'>('requests');
    let selectedMonthIdx = $state<number | null>(null);

    const monthlyData = $derived.by(() => {
        const raw = adminStats?.monthly_stats;
        if (Array.isArray(raw) && raw.length === 12) {
            return raw;
        }
        const thaiMonths = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        return thaiMonths.map((label, idx) => ({
            month: idx + 1,
            label,
            total_requests: 0,
            completed_requests: 0,
            pending_requests: 0,
            weight_kg: 0,
        }));
    });

    const chartGeometry = $derived.by(() => {
        const values = monthlyData.map((d: any) =>
            chartMetric === 'requests' ? Number(d.total_requests || 0) : Number(d.weight_kg || 0)
        );
        const maxVal = Math.max(...values, chartMetric === 'requests' ? 5 : 20);
        const width = 720;
        const height = 228;
        const padLeft = 36;
        const padRight = 16;
        const padTop = 24;
        const padBottom = 34;
        const plotW = width - padLeft - padRight;
        const plotH = height - padTop - padBottom;
        const baseLineY = padTop + plotH;
        const slotW = plotW / 12;
        const barW = Math.min(28, slotW * 0.54);

        const bars = values.map((v, i) => {
            const centerX = padLeft + i * slotW + slotW / 2;
            const barX = centerX - barW / 2;
            const barH = v > 0 ? Math.max(6, (v / maxVal) * plotH) : 0;
            const barY = baseLineY - barH;
            return { centerX, barX, barY, barW, barH, value: v, data: monthlyData[i], index: i };
        });

        const gridLines = [0, 0.25, 0.5, 0.75, 1].map((ratio) => ({
            y: padTop + plotH * (1 - ratio),
            label: Math.round(maxVal * ratio * 10) / 10,
        }));

        return { width, height, padLeft, padRight, padTop, padBottom, plotW, plotH, baseLineY, bars, gridLines, maxVal };
    });

    const criticalAlerts = $derived.by(() => {
        return allRequests.filter(
            (r) =>
                r.status === 'pending' ||
                r.status === 'needs_information' ||
                (r.category?.requires_special_handling && r.status !== 'completed' && r.status !== 'cancelled')
        );
    });

    const recentRequests = $derived(allRequests.slice(0, 5));
    const currentTab = $derived(activeTab || 'overview');

    let feedbackMessage = $state<{ type: 'success' | 'error'; text: string } | null>(null);
    let loading = $state(false);

    // ─── ADMIN CRUD: PICKUP REQUESTS ───
    let showCreateRequestCard = $state(false);
    let editingAdminRequestId = $state<number | null>(null);
    let managingRequestId = $state<number | null>(null);
    let adminRequestForm = $state({
        requester_id: '',
        address_id: '',
        category_id: '',
        description: '',
        estimated_quantity: '5',
        quantity_unit: 'กก.',
        preferred_pickup_date: new Date().toISOString().slice(0, 10),
        preferred_time_start: '09:00',
        preferred_time_end: '12:00',
    });

    let adminNoteByRequest = $state<Record<number, string>>({});
    let adminScheduleByRequest = $state<Record<number, string>>({});
    let adminTeamByRequest = $state<Record<number, string>>({});
    let adminFilterStatus = $state('');

    // ─── ADMIN CRUD: WASTE CATEGORIES ───
    let showCreateCategoryCard = $state(false);
    let editingCategoryId = $state<number | null>(null);
    let categoryForm = $state({
        name: '',
        description: '',
        condition: 'normal',
        requires_special_handling: false,
        is_active: true,
    });

    // ─── ADMIN CRUD: COLLECTION TEAMS ───
    let showCreateTeamCard = $state(false);
    let editingTeamId = $state<number | null>(null);
    let teamForm = $state({
        team_name: '',
        phone: '',
        vehicle_plate: '',
        is_active: true,
    });

    // ─── STAFF COMPLETE FORM ───
    let activeStaffAssignId = $state<number | null>(null);
    let staffCompleteForm = $state<Record<number, {
        collected_weight_kg: string;
        collected_quantity: string;
        quantity_unit: string;
        collector_note: string;
        latitude: string;
        longitude: string;
        image_url: string;
    }>>(
        untrack(() => {
            const initial: Record<number, any> = {};
            for (const assign of staffAssignments) {
                initial[assign.id] = {
                    collected_weight_kg: String(assign.pickup_request?.estimated_quantity || '5.5'),
                    collected_quantity: String(assign.pickup_request?.estimated_quantity || '5.5'),
                    quantity_unit: assign.pickup_request?.quantity_unit || 'กก.',
                    collector_note: 'จัดเก็บขยะเรียบร้อย พื้นที่สะอาด',
                    latitude: String(assign.pickup_request?.address?.latitude || '13.7945123'),
                    longitude: String(assign.pickup_request?.address?.longitude || '100.6087456'),
                    image_url: 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?w=600',
                };
            }
            return initial;
        })
    );

    $effect(() => {
        const residents = demoUsers.filter((u) => u.role === 'resident');
        if (!adminRequestForm.requester_id && (residents[0] || demoUsers[0])) {
            adminRequestForm.requester_id = String((residents[0] || demoUsers[0]).id);
        }
        if (!adminRequestForm.address_id && allAddresses.length > 0) {
            adminRequestForm.address_id = String(allAddresses[0].id);
        }
        if (!adminRequestForm.category_id && categories.length > 0) {
            adminRequestForm.category_id = String(categories[0].id);
        }

        const defaultDate = new Date().toISOString().slice(0, 10);
        for (const req of allRequests) {
            if (!adminScheduleByRequest[req.id]) {
                adminScheduleByRequest[req.id] =
                    req.scheduled_pickup_at?.slice(0, 10) ||
                    req.preferred_pickup_date?.slice(0, 10) ||
                    defaultDate;
            }
            if (!adminTeamByRequest[req.id] && teams.length > 0) {
                adminTeamByRequest[req.id] = String(
                    req.assignments?.[0]?.team_id || teams[0].id
                );
            }
        }

        for (const assign of staffAssignments) {
            if (!staffCompleteForm[assign.id]) {
                staffCompleteForm[assign.id] = {
                    collected_weight_kg: String(assign.pickup_request?.estimated_quantity || '5.5'),
                    collected_quantity: String(assign.pickup_request?.estimated_quantity || '5.5'),
                    quantity_unit: assign.pickup_request?.quantity_unit || 'กก.',
                    collector_note: 'จัดเก็บขยะเรียบร้อย พื้นที่สะอาด',
                    latitude: String(assign.pickup_request?.address?.latitude || '13.7945123'),
                    longitude: String(assign.pickup_request?.address?.longitude || '100.6087456'),
                    image_url: 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?w=600',
                };
            }
        }
    });

    const statusLabels: Record<string, { label: string; badge: string }> = {
        pending: { label: 'รอตรวจสอบ', badge: 'bg-[#FBBF24]/15 text-[#FBBF24] border-[#FBBF24]/35' },
        needs_information: { label: 'ขอข้อมูลเพิ่ม', badge: 'bg-[#3B1D2A] text-[#FB7185] border-[#FB7185]/40' },
        approved: { label: 'อนุมัติแล้ว', badge: 'bg-[#38BDF8]/15 text-[#38BDF8] border-[#38BDF8]/35' },
        scheduled: { label: 'นัดหมายแล้ว', badge: 'bg-[#38BDF8]/15 text-[#38BDF8] border-[#38BDF8]/35' },
        assigned: { label: 'มอบหมายทีมแล้ว', badge: 'bg-[#38BDF8]/20 text-[#7DD3FC] border-[#38BDF8]/40' },
        collecting: { label: 'กำลังเก็บขยะ', badge: 'bg-[#34D399]/15 text-[#34D399] border-[#34D399]/35' },
        completed: { label: 'เสร็จสิ้น', badge: 'bg-[#34D399]/15 text-[#34D399] border-[#34D399]/35' },
        cancelled: { label: 'ยกเลิกแล้ว', badge: 'bg-[#273549] text-[#94A3B8] border-[#334155]' },
    };

    const statusProgress: Record<string, { percent: number; barColor: string }> = {
        pending: { percent: 20, barColor: 'bg-[#FBBF24]' },
        needs_information: { percent: 25, barColor: 'bg-[#FB7185]' },
        approved: { percent: 40, barColor: 'bg-[#38BDF8]' },
        scheduled: { percent: 60, barColor: 'bg-[#38BDF8]' },
        assigned: { percent: 75, barColor: 'bg-[#38BDF8]' },
        collecting: { percent: 90, barColor: 'bg-[#34D399]' },
        completed: { percent: 100, barColor: 'bg-[#34D399]' },
        cancelled: { percent: 100, barColor: 'bg-[#94A3B8]' },
    };

    const conditionLabels: Record<string, string> = {
        normal: 'ขยะทั่วไป',
        recyclable: 'ขยะรีไซเคิล',
        organic: 'ขยะอินทรีย์',
        large_item: 'ขยะชิ้นใหญ่',
        hazardous: 'ขยะอันตราย',
    };

    function toggleMonthFilter(monthIdx: number) {
        selectedMonthIdx = selectedMonthIdx === monthIdx ? null : monthIdx;
        if (currentTab !== 'requests') {
            router.get('/admin/requests', {}, { preserveState: true, preserveScroll: true });
        }
    }

    const filteredAdminRequests = $derived.by(() => {
        let list = allRequests;
        if (selectedMonthIdx !== null) {
            const targetMonth = selectedMonthIdx + 1;
            list = list.filter((r) => {
                const d = r.preferred_pickup_date || r.created_at;
                if (!d) return false;
                return new Date(d).getMonth() + 1 === targetMonth;
            });
        }
        if (adminFilterStatus === 'active_ops') {
            return list.filter((r) => ['assigned', 'collecting'].includes(r.status));
        }
        if (adminFilterStatus) {
            return list.filter((r) => r.status === adminFilterStatus);
        }
        return list;
    });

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
                    text: firstError || data?.message || 'เกิดข้อผิดพลาดในการดำเนินการ',
                };
                return null;
            }
            feedbackMessage = {
                type: 'success',
                text: data?.message || 'ดำเนินการเรียบร้อยแล้ว',
            };
            router.reload();
            return data;
        } catch (err: any) {
            feedbackMessage = {
                type: 'error',
                text: err?.message || 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้',
            };
            return null;
        } finally {
            loading = false;
        }
    }

    // ─── ADMIN CRUD 1: PICKUP REQUESTS ───
    function startCreateAdminRequest() {
        if (showCreateRequestCard) {
            showCreateRequestCard = false;
            return;
        }
        editingAdminRequestId = null;
        managingRequestId = null;
        adminRequestForm.description = '';
        adminRequestForm.estimated_quantity = '5';
        showCreateRequestCard = true;
    }

    function startEditAdminRequest(req: any) {
        if (editingAdminRequestId === req.id) {
            editingAdminRequestId = null;
            return;
        }
        showCreateRequestCard = false;
        managingRequestId = null;
        editingAdminRequestId = req.id;
        adminRequestForm.requester_id = String(req.requester_id || '');
        adminRequestForm.address_id = String(req.address_id || '');
        adminRequestForm.category_id = String(req.category_id || '');
        adminRequestForm.description = req.description || '';
        adminRequestForm.estimated_quantity = String(req.estimated_quantity ?? '5');
        adminRequestForm.quantity_unit = req.quantity_unit || 'กก.';
        adminRequestForm.preferred_pickup_date = req.preferred_pickup_date?.slice(0, 10) || new Date().toISOString().slice(0, 10);
        adminRequestForm.preferred_time_start = req.preferred_time_start?.slice(0, 5) || '09:00';
        adminRequestForm.preferred_time_end = req.preferred_time_end?.slice(0, 5) || '12:00';
    }

    function toggleManageRequest(requestId: number) {
        if (managingRequestId === requestId) {
            managingRequestId = null;
            return;
        }
        showCreateRequestCard = false;
        editingAdminRequestId = null;
        managingRequestId = requestId;
    }

    async function handleSaveAdminRequest(e: SubmitEvent) {
        e.preventDefault();
        const payload = {
            requester_id: Number(adminRequestForm.requester_id),
            address_id: Number(adminRequestForm.address_id),
            category_id: Number(adminRequestForm.category_id),
            description: adminRequestForm.description,
            estimated_quantity: adminRequestForm.estimated_quantity ? Number(adminRequestForm.estimated_quantity) : null,
            quantity_unit: adminRequestForm.quantity_unit,
            preferred_pickup_date: adminRequestForm.preferred_pickup_date || null,
            preferred_time_start: adminRequestForm.preferred_time_start ? adminRequestForm.preferred_time_start.slice(0, 5) : null,
            preferred_time_end: adminRequestForm.preferred_time_end ? adminRequestForm.preferred_time_end.slice(0, 5) : null,
        };

        if (editingAdminRequestId) {
            const res = await callApi(`/api/admin/pickup-requests/${editingAdminRequestId}`, 'PUT', payload);
            if (res) {
                editingAdminRequestId = null;
            }
        } else {
            const res = await callApi('/api/admin/pickup-requests', 'POST', payload);
            if (res) showCreateRequestCard = false;
        }
    }

    async function handleDeleteAdminRequest(requestId: number) {
        if (!confirm('ยืนยันการลบคำขอรับขยะนี้?')) return;
        await callApi(`/api/admin/pickup-requests/${requestId}`, 'DELETE');
    }

    async function handleAdminApprove(requestId: number) {
        await callApi(`/api/admin/pickup-requests/${requestId}/approve`, 'POST', {
            note: adminNoteByRequest[requestId] || 'ตรวจสอบข้อมูลครบถ้วน อนุมัติคำขอรับขยะ',
            channels: ['app', 'email'],
        });
    }

    async function handleAdminRequestInfo(requestId: number) {
        const note = adminNoteByRequest[requestId] || prompt('ระบุข้อมูลที่ต้องการให้ผู้ขอรับบริการส่งเพิ่มเติม:', 'กรุณาระบุจุดวางขยะให้ชัดเจน');
        if (!note) return;
        await callApi(`/api/admin/pickup-requests/${requestId}/request-info`, 'POST', {
            information_request_note: note,
            channels: ['app', 'sms'],
        });
    }

    async function handleAdminSchedule(requestId: number) {
        const dt = adminScheduleByRequest[requestId] || new Date().toISOString().slice(0, 10);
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
        const reason = adminNoteByRequest[requestId] || prompt('ระบุเหตุผลที่ยกเลิกคำขอ:', 'อยู่นอกเขตพื้นที่ให้บริการ');
        if (!reason) return;
        await callApi(`/api/admin/pickup-requests/${requestId}/cancel`, 'POST', {
            cancellation_reason: reason,
            channels: ['app'],
        });
    }

    // ─── ADMIN CRUD 2: WASTE CATEGORIES ───
    function startCreateCategory() {
        if (showCreateCategoryCard) {
            showCreateCategoryCard = false;
            return;
        }
        cancelEditCategory();
        showCreateCategoryCard = true;
    }

    function startEditCategory(cat: any) {
        if (editingCategoryId === cat.id) {
            cancelEditCategory();
            return;
        }
        showCreateCategoryCard = false;
        editingCategoryId = cat.id;
        categoryForm.name = cat.name || '';
        categoryForm.description = cat.description || '';
        categoryForm.condition = cat.condition || 'normal';
        categoryForm.requires_special_handling = Boolean(cat.requires_special_handling);
        categoryForm.is_active = Boolean(cat.is_active);
    }

    function cancelEditCategory() {
        editingCategoryId = null;
        showCreateCategoryCard = false;
        categoryForm.name = '';
        categoryForm.description = '';
        categoryForm.condition = 'normal';
        categoryForm.requires_special_handling = false;
        categoryForm.is_active = true;
    }

    async function handleSaveCategory(e: SubmitEvent) {
        e.preventDefault();
        if (editingCategoryId) {
            const res = await callApi(`/api/admin/waste-categories/${editingCategoryId}`, 'PUT', categoryForm);
            if (res) cancelEditCategory();
        } else {
            const res = await callApi('/api/admin/waste-categories', 'POST', categoryForm);
            if (res) cancelEditCategory();
        }
    }

    async function handleDeleteCategory(id: number) {
        if (!confirm('ยืนยันการลบหรือปิดใช้งานประเภทขยะนี้?')) return;
        await callApi(`/api/admin/waste-categories/${id}`, 'DELETE');
    }

    // ─── ADMIN CRUD 3: COLLECTION TEAMS ───
    function startCreateTeam() {
        if (showCreateTeamCard) {
            showCreateTeamCard = false;
            return;
        }
        cancelEditTeam();
        showCreateTeamCard = true;
    }

    function startEditTeam(t: any) {
        if (editingTeamId === t.id) {
            cancelEditTeam();
            return;
        }
        showCreateTeamCard = false;
        editingTeamId = t.id;
        teamForm.team_name = t.team_name || '';
        teamForm.phone = t.phone || '';
        teamForm.vehicle_plate = t.vehicle_plate || '';
        teamForm.is_active = Boolean(t.is_active ?? true);
    }

    function cancelEditTeam() {
        editingTeamId = null;
        showCreateTeamCard = false;
        teamForm.team_name = '';
        teamForm.phone = '';
        teamForm.vehicle_plate = '';
        teamForm.is_active = true;
    }

    async function handleSaveTeam(e: SubmitEvent) {
        e.preventDefault();
        if (editingTeamId) {
            const res = await callApi(`/api/admin/collection-teams/${editingTeamId}`, 'PUT', teamForm);
            if (res) cancelEditTeam();
        } else {
            const res = await callApi('/api/admin/collection-teams', 'POST', teamForm);
            if (res) cancelEditTeam();
        }
    }

    async function handleDeleteTeam(id: number) {
        if (!confirm('ยืนยันการลบหรือปิดใช้งานทีมเก็บขยะนี้?')) return;
        await callApi(`/api/admin/collection-teams/${id}`, 'DELETE');
    }

    // ─── STAFF OPERATIONS ───
    function getStaffForm(assignment: any) {
        return (
            staffCompleteForm[assignment.id] || {
                collected_weight_kg: String(assignment.pickup_request?.estimated_quantity || '5.5'),
                collected_quantity: String(assignment.pickup_request?.estimated_quantity || '5.5'),
                quantity_unit: assignment.pickup_request?.quantity_unit || 'กก.',
                collector_note: 'จัดเก็บขยะเรียบร้อย พื้นที่สะอาด',
                latitude: String(assignment.pickup_request?.address?.latitude || '13.7945123'),
                longitude: String(assignment.pickup_request?.address?.longitude || '100.6087456'),
                image_url: 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?w=600',
            }
        );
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
            collected_quantity: Number(f.collected_quantity || f.collected_weight_kg || 0),
            quantity_unit: f.quantity_unit,
            collector_note: f.collector_note,
            latitude: f.latitude ? Number(f.latitude) : null,
            longitude: f.longitude ? Number(f.longitude) : null,
            image_type: 'after',
            image_urls: f.image_url ? [f.image_url] : [],
        });
    }
</script>

<AppHead title={isStaffUser ? 'งานทีมเก็บขยะ · EcoWaste' : 'ระบบจัดการรับขยะ · EcoWaste'} />

<div class="min-h-screen bg-[#0F172A] text-[14px] text-[#F1F5F9]">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-5 sm:px-6 sm:py-6">
        <!-- Feedback Banner -->
        {#if feedbackMessage}
            <div
                class="flex items-center justify-between gap-3 rounded-[16px] border-y border-r border-l-4 px-5 py-4 text-[14px] font-medium {feedbackMessage.type === 'success'
                    ? 'border-y-[#34D399]/30 border-r-[#34D399]/30 border-l-[#34D399] bg-[#1E293B] text-[#34D399]'
                    : 'border-y-[#FB7185]/30 border-r-[#FB7185]/30 border-l-[#FB7185] bg-[#3B1D2A] text-[#FB7185]'}"
            >
                <span class="min-w-0 flex-1">{feedbackMessage.text}</span>
                <button
                    type="button"
                    onclick={() => (feedbackMessage = null)}
                    class="shrink-0 rounded-lg border border-current/25 px-3 py-1 text-xs font-semibold transition hover:bg-white/10"
                >
                    ปิด
                </button>
            </div>
        {/if}

        <!-- ======================================================= -->
        <!-- SECTION 0: ภาพรวมระบบ (OVERVIEW)                         -->
        <!-- ======================================================= -->
        {#if currentTab === 'overview'}
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-[22px] font-semibold tracking-tight text-[#F1F5F9] sm:text-[24px]">ภาพรวมระบบ</h1>
                    <p class="mt-1 text-[14px] text-[#94A3B8]">สรุปคำขอรับขยะ สถานะการดำเนินงาน และปริมาณขยะสะสมแบบเรียลไทม์</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-full border border-[#334155] bg-[#1E293B] px-3.5 py-1.5 text-xs font-medium text-[#34D399]">
                    <span class="size-2 animate-pulse rounded-full bg-[#34D399]"></span>
                    <span>ออนไลน์ · ปี {adminStats.year || 2569}</span>
                </span>
            </div>

            <!-- 3-Column KPI Cards (WattVision: KPI, KPI, KPI) -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-[16px] border border-[#334155] bg-[#1E293B] p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-[#94A3B8]">คำขอรับขยะทั้งหมด</p>
                        <span class="rounded-md bg-[#38BDF8]/10 px-2 py-0.5 font-mono text-[11px] font-semibold text-[#38BDF8]">TOTAL</span>
                    </div>
                    <p class="mt-3 font-mono text-[32px] leading-none font-bold text-[#38BDF8]">
                        {adminStats.total_requests}
                    </p>
                    <p class="mt-2.5 text-xs text-[#94A3B8]">
                        รอตรวจสอบ:
                        <span class="font-mono font-semibold {(adminStats.status_breakdown?.pending || 0) > 0 ? 'text-[#FB7185]' : 'text-[#34D399]'}">
                            {adminStats.status_breakdown?.pending || 0}
                        </span>
                        รายการ
                    </p>
                </div>

                <div class="rounded-[16px] border border-[#334155] bg-[#1E293B] p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-[#94A3B8]">กำลังดำเนินการ / เสร็จสิ้น</p>
                        <span class="inline-flex items-center gap-1.5 rounded-md bg-[#34D399]/10 px-2 py-0.5 font-mono text-[11px] font-semibold text-[#34D399]">
                            <span class="size-1.5 rounded-full bg-[#34D399]"></span>
                            ACTIVE
                        </span>
                    </div>
                    <p class="mt-3 font-mono text-[32px] leading-none font-bold text-[#34D399]">
                        {(adminStats.status_breakdown?.assigned || 0) + (adminStats.status_breakdown?.collecting || 0)}
                        <span class="text-lg font-medium text-[#94A3B8]">/ {adminStats.status_breakdown?.completed || 0}</span>
                    </p>
                    <p class="mt-2.5 text-xs text-[#94A3B8]">ทีมเก็บขยะกำลังดูแลและปิดงานแล้ว</p>
                </div>

                <div class="rounded-[16px] border border-[#334155] bg-[#1E293B] p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-[#94A3B8]">น้ำหนักขยะสะสม</p>
                        <span class="rounded-md bg-[#38BDF8]/10 px-2 py-0.5 font-mono text-[11px] font-semibold text-[#38BDF8]">KG</span>
                    </div>
                    <p class="mt-3 font-mono text-[32px] leading-none font-bold text-[#F1F5F9]">
                        {adminStats.total_collected_weight_kg}
                        <span class="text-base font-medium text-[#38BDF8]">กก.</span>
                    </p>
                    <p class="mt-2.5 text-xs text-[#94A3B8]">น้ำหนักที่จัดเก็บจริงสะสมทั้งหมด</p>
                </div>
            </div>

            <!-- Main Row (12 cols): Chart (8 cols) + Alerts Panel (4 cols) -->
            <div class="grid gap-6 lg:grid-cols-12">
                <div class="min-w-0 rounded-[16px] border border-[#334155] bg-[#1E293B] p-5 lg:col-span-8">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-[#F1F5F9]">
                                สถิติรายเดือน (ปี {adminStats.year || 2569})
                            </h2>
                            <p class="mt-0.5 text-xs text-[#94A3B8]">คลิกที่แท่งกราฟเพื่อกรองดูคำขอของเดือนนั้น</p>
                        </div>

                        <div class="inline-flex w-full rounded-xl border border-[#334155] bg-[#0F172A] p-1 sm:w-auto">
                            <button
                                type="button"
                                onclick={() => (chartMetric = 'requests')}
                                class="flex-1 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:flex-none sm:py-1 {chartMetric === 'requests'
                                    ? 'bg-[#38BDF8] text-[#0F172A]'
                                    : 'text-[#94A3B8] hover:text-[#F1F5F9]'}"
                            >
                                จำนวนคำขอ
                            </button>
                            <button
                                type="button"
                                onclick={() => (chartMetric = 'weight')}
                                class="flex-1 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:flex-none sm:py-1 {chartMetric === 'weight'
                                    ? 'bg-[#38BDF8] text-[#0F172A]'
                                    : 'text-[#94A3B8] hover:text-[#F1F5F9]'}"
                            >
                                ปริมาณขยะ (กก.)
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 -mx-2 overflow-x-auto px-2">
                        <svg viewBox="0 0 {chartGeometry.width} {chartGeometry.height}" class="h-56 w-full min-w-[480px] select-none sm:h-60">
                            <defs>
                                <linearGradient id="adminBarGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#38BDF8" />
                                    <stop offset="100%" stop-color="#34D399" />
                                </linearGradient>
                                <linearGradient id="adminBarActiveGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#7DD3FC" />
                                    <stop offset="100%" stop-color="#38BDF8" />
                                </linearGradient>
                            </defs>

                            {#each chartGeometry.gridLines as g}
                                <line
                                    x1={chartGeometry.padLeft}
                                    y1={g.y}
                                    x2={chartGeometry.width - chartGeometry.padRight}
                                    y2={g.y}
                                    stroke="#334155"
                                    stroke-width="1"
                                    stroke-dasharray={g.y === chartGeometry.baseLineY ? undefined : '4 4'}
                                />
                                <text x={chartGeometry.padLeft - 8} y={g.y + 4} text-anchor="end" class="fill-[#94A3B8] font-mono text-[10px]">
                                    {g.label}
                                </text>
                            {/each}

                            {#each chartGeometry.bars as bar}
                                {@const isMonthActive = selectedMonthIdx === bar.index}
                                <g
                                    class="group cursor-pointer"
                                    onclick={() => toggleMonthFilter(bar.index)}
                                    role="button"
                                    tabindex="0"
                                    onkeydown={(e) => e.key === 'Enter' && toggleMonthFilter(bar.index)}
                                >
                                    <!-- Subtle background bar track -->
                                    <rect
                                        x={bar.barX}
                                        y={chartGeometry.padTop}
                                        width={bar.barW}
                                        height={chartGeometry.plotH}
                                        rx="6"
                                        fill="#0F172A"
                                        fill-opacity={isMonthActive ? '0.9' : '0.45'}
                                    />

                                    <!-- Value Bar -->
                                    {#if bar.barH > 0}
                                        <rect
                                            x={bar.barX}
                                            y={bar.barY}
                                            width={bar.barW}
                                            height={bar.barH}
                                            rx="6"
                                            fill={isMonthActive ? 'url(#adminBarActiveGrad)' : 'url(#adminBarGrad)'}
                                            class="transition-opacity group-hover:opacity-90"
                                        />
                                    {/if}

                                    {#if bar.value > 0 || isMonthActive}
                                        <text
                                            x={bar.centerX}
                                            y={bar.barH > 0 ? bar.barY - 8 : chartGeometry.baseLineY - 8}
                                            text-anchor="middle"
                                            class="fill-[#F1F5F9] font-mono text-[10px] font-semibold"
                                        >
                                            {bar.value}
                                        </text>
                                    {/if}

                                    <text
                                        x={bar.centerX}
                                        y={chartGeometry.height - 8}
                                        text-anchor="middle"
                                        class="text-[11px] {isMonthActive ? 'fill-[#38BDF8] font-semibold' : 'fill-[#94A3B8] group-hover:fill-[#F1F5F9]'}"
                                    >
                                        {bar.data.label}
                                    </text>
                                </g>
                            {/each}
                        </svg>
                    </div>
                </div>

                <!-- Alerts Panel (4 cols, WattVision Alert Boxes) -->
                <div class="min-w-0 rounded-[16px] border border-[#334155] bg-[#1E293B] p-5 lg:col-span-4">
                    <div class="flex items-center justify-between border-b border-[#334155] pb-3">
                        <h2 class="text-base font-semibold text-[#F1F5F9]">งานรอตรวจสอบ / แจ้งเตือน</h2>
                        <span class="rounded-full bg-[#3B1D2A] px-2.5 py-0.5 font-mono text-xs font-semibold text-[#FB7185]">
                            {criticalAlerts.length}
                        </span>
                    </div>

                    <div class="mt-4 space-y-3">
                        {#if criticalAlerts.length === 0}
                            <div class="rounded-xl border border-[#334155] bg-[#0F172A] p-6 text-center text-xs text-[#34D399]">
                                ไม่มีงานค้างรอตรวจสอบ · ระบบปกติ
                            </div>
                        {:else}
                            {#each criticalAlerts.slice(0, 4) as alertReq (alertReq.id)}
                                <button
                                    type="button"
                                    onclick={() => {
                                        adminFilterStatus = alertReq.status;
                                        router.get('/admin/requests');
                                    }}
                                    class="w-full rounded-xl border-l-4 border-l-[#FB7185] bg-[#3B1D2A] p-3.5 text-left transition hover:bg-[#4C2334]"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-xs font-bold text-[#FB7185]">{alertReq.request_no}</span>
                                        <span class="shrink-0 text-xs font-medium text-[#F1F5F9]">{alertReq.category?.name}</span>
                                    </div>
                                    <p class="mt-1 truncate text-xs text-[#94A3B8]">
                                        {alertReq.requester?.name} · {alertReq.address?.label || 'ไม่ระบุสถานที่'}
                                    </p>
                                </button>
                            {/each}
                        {/if}
                    </div>
                </div>
            </div>

            <!-- Second Row: Recent Requests Table + Category Breakdown -->
            <div class="grid gap-6 lg:grid-cols-12">
                <section class="min-w-0 rounded-[16px] border border-[#334155] bg-[#1E293B] p-5 lg:col-span-7">
                    <div class="flex items-center justify-between border-b border-[#334155] pb-3">
                        <h2 class="text-base font-semibold text-[#F1F5F9]">คำขอรับขยะล่าสุด</h2>
                        <button
                            type="button"
                            onclick={() => router.get('/admin/requests')}
                            class="text-xs font-semibold text-[#38BDF8] transition hover:underline"
                        >
                            ดูทั้งหมด →
                        </button>
                    </div>

                    {#if recentRequests.length === 0}
                        <p class="py-10 text-center text-sm text-[#94A3B8]">ยังไม่มีคำขอรับขยะในระบบ</p>
                    {:else}
                        <div class="mt-2">
                            {#each recentRequests as req (req.id)}
                                <button
                                    type="button"
                                    onclick={() => router.get('/admin/requests')}
                                    class="flex w-full flex-wrap items-center justify-between gap-2 border-b border-[#334155] px-2 py-3 text-left transition last:border-b-0 hover:bg-[#273549] sm:flex-nowrap sm:gap-3"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-[#F1F5F9]">
                                            {req.category?.name || 'คำขอรับขยะ'} · {req.requester?.name || '-'}
                                        </p>
                                        <p class="mt-0.5 truncate font-mono text-xs text-[#94A3B8]">
                                            {req.request_no} · {req.address?.label || 'ไม่ระบุสถานที่'}
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-medium {statusLabels[req.status]?.badge || 'border-[#334155] bg-[#273549] text-[#94A3B8]'}">
                                        {statusLabels[req.status]?.label || req.status}
                                    </span>
                                </button>
                            {/each}
                        </div>
                    {/if}
                </section>

                <section class="min-w-0 rounded-[16px] border border-[#334155] bg-[#1E293B] p-5 lg:col-span-5">
                    <div class="border-b border-[#334155] pb-3">
                        <h2 class="text-base font-semibold text-[#F1F5F9]">ปริมาณงานตามประเภทขยะ</h2>
                    </div>

                    {#if (adminStats.by_category || []).length === 0}
                        <p class="py-10 text-center text-sm text-[#94A3B8]">ยังไม่มีข้อมูล</p>
                    {:else}
                        <div class="mt-4 space-y-4">
                            {#each (adminStats.by_category || []).slice(0, 5) as catStat}
                                {@const percentage = adminStats.total_requests
                                    ? Math.max(6, Math.round((Number(catStat.total_requests || 0) / adminStats.total_requests) * 100))
                                    : 0}
                                <div>
                                    <div class="mb-1.5 flex items-center justify-between gap-2 text-xs">
                                        <span class="truncate font-medium text-[#F1F5F9]">{catStat.name}</span>
                                        <span class="shrink-0 font-mono text-[#94A3B8]">{catStat.total_requests || 0} งาน ({catStat.total_weight_kg || 0} กก.)</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-[#334155]">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-[#38BDF8] to-[#34D399]"
                                            style:width={`${percentage}%`}
                                        ></div>
                                    </div>
                                </div>
                            {/each}
                        </div>
                    {/if}
                </section>
            </div>
        {/if}

        <!-- ======================================================= -->
        <!-- SECTION 1: จัดการคำขอรับขยะ (REQUESTS)                   -->
        <!-- ======================================================= -->
        {#if currentTab === 'requests'}
            {#snippet adminRequestFormContent(idPrefix: string, submitLabel: string, onCancel: () => void)}
                <form onsubmit={handleSaveAdminRequest} class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="{idPrefix}-user" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">ผู้ขอรับบริการ</label>
                        <select
                            id="{idPrefix}-user"
                            bind:value={adminRequestForm.requester_id}
                            required
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 text-sm text-[#F1F5F9] scheme-dark focus:border-[#38BDF8] focus:outline-none"
                        >
                            {#each demoUsers as u}
                                <option value={String(u.id)}>{u.name} ({u.email})</option>
                            {/each}
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="{idPrefix}-addr" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">สถานที่รับขยะ</label>
                        <select
                            id="{idPrefix}-addr"
                            bind:value={adminRequestForm.address_id}
                            required
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 text-sm text-[#F1F5F9] scheme-dark focus:border-[#38BDF8] focus:outline-none"
                        >
                            {#each allAddresses as addr}
                                <option value={String(addr.id)}>
                                    [{addr.label}] {addr.address_line} ({addr.user?.name || ''})
                                </option>
                            {/each}
                        </select>
                    </div>

                    <div>
                        <label for="{idPrefix}-cat" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">ประเภทขยะ</label>
                        <select
                            id="{idPrefix}-cat"
                            bind:value={adminRequestForm.category_id}
                            required
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 text-sm text-[#F1F5F9] scheme-dark focus:border-[#38BDF8] focus:outline-none"
                        >
                            {#each categories as cat}
                                <option value={String(cat.id)}>{cat.name}</option>
                            {/each}
                        </select>
                    </div>

                    <div>
                        <label for="{idPrefix}-date" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">วันที่สะดวก</label>
                        <input
                            id="{idPrefix}-date"
                            type="date"
                            bind:value={adminRequestForm.preferred_pickup_date}
                            onclick={(e) => (e.currentTarget as HTMLInputElement).showPicker?.()}
                            class="h-10 w-full cursor-pointer rounded-xl border border-[#334155] bg-[#0F172A] px-3 font-mono text-sm text-[#F1F5F9] scheme-dark focus:border-[#38BDF8] focus:outline-none"
                        />
                    </div>

                    <div>
                        <label for="{idPrefix}-qty" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">ปริมาณโดยประมาณ</label>
                        <input
                            id="{idPrefix}-qty"
                            type="number"
                            step="0.1"
                            bind:value={adminRequestForm.estimated_quantity}
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 font-mono text-sm text-[#F1F5F9] focus:border-[#38BDF8] focus:outline-none"
                        />
                    </div>

                    <div>
                        <label for="{idPrefix}-unit" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">หน่วย</label>
                        <input
                            id="{idPrefix}-unit"
                            type="text"
                            bind:value={adminRequestForm.quantity_unit}
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 text-sm text-[#F1F5F9] focus:border-[#38BDF8] focus:outline-none"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <label for="{idPrefix}-desc" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">รายละเอียดเพิ่มเติม</label>
                        <input
                            id="{idPrefix}-desc"
                            type="text"
                            bind:value={adminRequestForm.description}
                            placeholder="ระบุรายละเอียดขยะหรือจุดวาง..."
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 text-sm text-[#F1F5F9] placeholder-[#94A3B8] focus:border-[#38BDF8] focus:outline-none"
                        />
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-[#334155] pt-4 sm:col-span-2 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onclick={onCancel}
                            class="w-full rounded-xl border border-[#334155] bg-[#273549] px-4 py-2 text-sm font-medium text-[#94A3B8] transition hover:text-[#F1F5F9] sm:w-auto"
                        >
                            ยกเลิก
                        </button>
                        <button
                            type="submit"
                            disabled={loading}
                            class="w-full rounded-xl bg-[#38BDF8] px-5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-[#38BDF8]/90 disabled:opacity-50 sm:w-auto"
                        >
                            {submitLabel}
                        </button>
                    </div>
                </form>
            {/snippet}

            <div class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-[22px] font-semibold tracking-tight text-[#F1F5F9] sm:text-[24px]">
                        จัดการคำขอรับขยะ
                        <span class="ml-1.5 font-mono text-lg font-medium text-[#38BDF8]">({filteredAdminRequests.length})</span>
                    </h1>
                    <p class="mt-1 text-[14px] text-[#94A3B8]">กดปุ่ม "จัดการ" หรือ "แก้ไข" ในแต่ละการ์ดเพื่ออนุมัติ นัดวัน มอบหมายทีม หรือแก้ไขข้อมูล</p>
                </div>

                <div class="flex w-full flex-wrap items-center gap-2.5 sm:w-auto">
                    {#if selectedMonthIdx !== null}
                        <button
                            type="button"
                            onclick={() => (selectedMonthIdx = null)}
                            class="rounded-xl border border-[#38BDF8]/40 bg-[#38BDF8]/15 px-3 py-2 text-xs font-semibold text-[#38BDF8]"
                        >
                            เดือน {monthlyData[selectedMonthIdx]?.label} ✕
                        </button>
                    {/if}

                    <select
                        bind:value={adminFilterStatus}
                        class="h-10 flex-1 rounded-xl border border-[#334155] bg-[#1E293B] px-3 text-sm text-[#F1F5F9] scheme-dark focus:border-[#38BDF8] focus:outline-none sm:flex-none"
                    >
                        <option value="">ทุกสถานะ ({allRequests.length})</option>
                        {#each Object.entries(statusLabels) as [key, info]}
                            <option value={key}>{info.label}</option>
                        {/each}
                    </select>

                    <button
                        type="button"
                        onclick={startCreateAdminRequest}
                        class="h-10 flex-1 rounded-xl px-4 text-sm font-semibold transition sm:flex-none {showCreateRequestCard
                            ? 'border border-[#334155] bg-[#273549] text-[#F1F5F9] hover:bg-[#334155]'
                            : 'bg-[#38BDF8] text-[#0F172A] hover:bg-[#38BDF8]/90'}"
                    >
                        {showCreateRequestCard ? 'ปิดฟอร์ม' : '+ สร้างคำขอใหม่'}
                    </button>
                </div>
            </div>

            <!-- Create Request Card -->
            {#if showCreateRequestCard}
                <section class="rounded-[16px] border border-[#38BDF8]/40 bg-[#1E293B] p-5">
                    <div class="flex items-center justify-between gap-2 border-b border-[#334155] pb-3">
                        <div>
                            <h2 class="text-base font-semibold text-[#F1F5F9]">สร้างคำขอรับขยะใหม่</h2>
                            <p class="mt-0.5 text-xs text-[#94A3B8]">กรอกข้อมูลผู้ขอรับบริการ สถานที่ และประเภทขยะเพื่อสร้างรายการใหม่</p>
                        </div>
                        <button
                            type="button"
                            onclick={() => (showCreateRequestCard = false)}
                            class="shrink-0 rounded-lg border border-[#334155] bg-[#273549] px-3 py-1 text-xs font-medium text-[#94A3B8] transition hover:text-[#F1F5F9]"
                        >
                            ปิด
                        </button>
                    </div>

                    {@render adminRequestFormContent('adm-create-req', 'บันทึกคำขอใหม่', () => (showCreateRequestCard = false))}
                </section>
            {/if}

            <!-- Separate Request Cards -->
            {#if filteredAdminRequests.length === 0}
                <div class="rounded-[16px] border border-dashed border-[#334155] bg-[#1E293B] py-12 text-center text-sm text-[#94A3B8]">
                    ไม่มีรายการคำขอรับขยะในเงื่อนไขที่เลือก
                </div>
            {:else}
                <div class="grid grid-cols-1 items-start gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {#each filteredAdminRequests as req (req.id)}
                        {@const isManaging = managingRequestId === req.id}
                        {@const isEditing = editingAdminRequestId === req.id}
                        {@const isExpanded = isManaging || isEditing}
                        {@const progress = statusProgress[req.status] || { percent: 20, barColor: 'bg-[#38BDF8]' }}
                        <article
                            class="flex flex-col justify-between rounded-[16px] border bg-[#1E293B] p-5 transition {isExpanded
                                ? 'border-[#38BDF8]/60 ring-1 ring-[#38BDF8]/20 md:col-span-2 xl:col-span-3'
                                : 'border-[#334155] hover:border-[#38BDF8]/40 hover:bg-[#273549]'}"
                        >
                            <div>
                                <!-- Card Header -->
                                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[#334155] pb-3">
                                    <div class="min-w-0">
                                        <p class="font-mono text-sm font-bold text-[#38BDF8]">{req.request_no}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <span class="text-sm font-semibold text-[#F1F5F9]">{req.category?.name}</span>
                                            {#if req.category?.requires_special_handling}
                                                <span class="rounded-full bg-[#3B1D2A] px-2 py-0.5 text-[11px] font-medium text-[#FB7185]">
                                                    ทีมเฉพาะกิจ
                                                </span>
                                            {/if}
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-medium {statusLabels[req.status]?.badge || 'border-[#334155] bg-[#273549] text-[#94A3B8]'}">
                                        {statusLabels[req.status]?.label || req.status}
                                    </span>
                                </div>

                                <!-- Progress Bar -->
                                <div class="mt-4">
                                    <div class="mb-1.5 flex items-center justify-between text-xs">
                                        <span class="font-medium text-[#94A3B8]">{statusLabels[req.status]?.label || req.status}</span>
                                        <span class="font-mono font-semibold text-[#F1F5F9]">{req.estimated_quantity || '-'} {req.quantity_unit || ''}</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-[#334155]">
                                        <div
                                            class="h-full rounded-full transition-all {progress.barColor}"
                                            style:width={`${progress.percent}%`}
                                        ></div>
                                    </div>
                                </div>

                                <!-- Request Info -->
                                <div class="mt-4 space-y-1.5 text-xs text-[#94A3B8]">
                                    <p class="truncate">
                                        <span>ผู้ขอ:</span>
                                        <span class="font-medium text-[#F1F5F9]">{req.requester?.name || '-'}</span>
                                    </p>
                                    <p class="line-clamp-2">
                                        <span>สถานที่:</span>
                                        <span class="text-[#F1F5F9]/90">{req.address?.label ? `${req.address.label} ` : ''}{req.address?.address_line || '-'}</span>
                                    </p>
                                    <p>
                                        <span>วันที่สะดวก:</span>
                                        <span class="font-mono text-[#F1F5F9]/90">{req.preferred_pickup_date?.slice(0, 10) || '-'}</span>
                                    </p>
                                    <p class="truncate">
                                        <span>ทีม:</span>
                                        <span class="font-medium {req.assignments?.length ? 'text-[#34D399]' : 'text-[#FB7185]'}">
                                            {req.assignments?.length
                                                ? req.assignments.map((a: any) => a.team?.team_name).join(', ')
                                                : 'ยังไม่ได้มอบหมาย'}
                                        </span>
                                    </p>
                                </div>
                            </div>

                            <!-- Card Actions -->
                            <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-[#334155] pt-4">
                                <button
                                    type="button"
                                    onclick={() => toggleManageRequest(req.id)}
                                    class="h-9 flex-1 rounded-xl px-3.5 text-xs font-semibold transition {isManaging
                                        ? 'border border-[#38BDF8]/40 bg-[#38BDF8]/15 text-[#38BDF8]'
                                        : 'bg-[#38BDF8] text-[#0F172A] hover:bg-[#38BDF8]/90'}"
                                >
                                    {isManaging ? 'ซ่อนการจัดการ' : 'จัดการ'}
                                </button>
                                <button
                                    type="button"
                                    onclick={() => startEditAdminRequest(req)}
                                    class="h-9 rounded-xl border px-3 text-xs font-medium transition {isEditing
                                        ? 'border-[#38BDF8]/40 bg-[#38BDF8]/15 text-[#38BDF8]'
                                        : 'border-[#334155] bg-[#273549] text-[#F1F5F9] hover:border-[#38BDF8]/40'}"
                                >
                                    {isEditing ? 'กำลังแก้ไข' : 'แก้ไข'}
                                </button>
                                <button
                                    type="button"
                                    onclick={() => handleDeleteAdminRequest(req.id)}
                                    class="h-9 rounded-xl border border-[#FB7185]/40 bg-[#3B1D2A] px-3 text-xs font-medium text-[#FB7185] transition hover:bg-[#4C2334]"
                                >
                                    ลบ
                                </button>
                            </div>

                            <!-- Inline Manage / Dispatch Panel -->
                            {#if isManaging}
                                <div class="mt-4 rounded-xl border border-[#334155] bg-[#0F172A] p-4">
                                    <div class="flex items-center justify-between gap-2 border-b border-[#334155] pb-3">
                                        <h3 class="text-sm font-semibold text-[#F1F5F9]">ดำเนินการคำขอ <span class="font-mono text-[#38BDF8]">{req.request_no}</span></h3>
                                        <button
                                            type="button"
                                            onclick={() => (managingRequestId = null)}
                                            class="rounded-lg border border-[#334155] bg-[#1E293B] px-3 py-1 text-xs font-medium text-[#94A3B8] transition hover:text-[#F1F5F9]"
                                        >
                                            ปิด
                                        </button>
                                    </div>

                                    <!-- Request Details -->
                                    <div class="mt-3 grid grid-cols-1 gap-2 rounded-xl border border-[#334155] bg-[#1E293B] p-4 text-xs sm:grid-cols-2">
                                        <p class="text-[#F1F5F9]/90">
                                            <span class="font-medium text-[#94A3B8]">ผู้ขอรับบริการ:</span>
                                            {req.requester?.name} ({req.requester?.phone || req.requester?.email})
                                        </p>
                                        <p class="text-[#F1F5F9]/90">
                                            <span class="font-medium text-[#94A3B8]">สถานที่:</span>
                                            {req.address?.label ? `${req.address.label} · ` : ''}{req.address?.address_line} {req.address?.district || ''}
                                        </p>
                                        <p class="text-[#F1F5F9]/90">
                                            <span class="font-medium text-[#94A3B8]">ปริมาณ / วันที่สะดวก:</span>
                                            <span class="font-mono">{req.estimated_quantity || '-'} {req.quantity_unit || ''} · {req.preferred_pickup_date?.slice(0, 10) || '-'}</span>
                                        </p>
                                        <p class="text-[#F1F5F9]/90">
                                            <span class="font-medium text-[#94A3B8]">ทีมที่รับผิดชอบ:</span>
                                            <span class="font-medium text-[#34D399]">
                                                {req.assignments?.length
                                                    ? req.assignments.map((a: any) => a.team?.team_name).join(', ')
                                                    : 'ยังไม่ได้มอบหมาย'}
                                            </span>
                                        </p>
                                        {#if req.description}
                                            <p class="text-[#F1F5F9]/90 sm:col-span-2">
                                                <span class="font-medium text-[#94A3B8]">หมายเหตุผู้ขอ:</span>
                                                {req.description}
                                            </p>
                                        {/if}
                                    </div>

                                    <!-- Action Inputs -->
                                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <div class="sm:col-span-3">
                                            <label for="manage-note-{req.id}" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">หมายเหตุถึงผู้ขอรับบริการ (ถ้ามี)</label>
                                            <input
                                                id="manage-note-{req.id}"
                                                type="text"
                                                bind:value={adminNoteByRequest[req.id]}
                                                placeholder="ระบุข้อความแจ้งเตือนหรือเหตุผล..."
                                                class="h-10 w-full rounded-xl border border-[#334155] bg-[#1E293B] px-3 text-sm text-[#F1F5F9] placeholder-[#94A3B8] focus:border-[#38BDF8] focus:outline-none"
                                            />
                                        </div>

                                        <div>
                                            <label for="manage-date-{req.id}" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">วันนัดรับขยะ</label>
                                            <input
                                                id="manage-date-{req.id}"
                                                type="date"
                                                bind:value={adminScheduleByRequest[req.id]}
                                                onclick={(e) => (e.currentTarget as HTMLInputElement).showPicker?.()}
                                                class="h-10 w-full cursor-pointer rounded-xl border border-[#334155] bg-[#1E293B] px-3 font-mono text-sm text-[#F1F5F9] scheme-dark focus:border-[#38BDF8] focus:outline-none"
                                            />
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label for="manage-team-{req.id}" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">ทีมจัดเก็บขยะ</label>
                                            <select
                                                id="manage-team-{req.id}"
                                                bind:value={adminTeamByRequest[req.id]}
                                                class="h-10 w-full rounded-xl border border-[#334155] bg-[#1E293B] px-3 text-sm text-[#F1F5F9] scheme-dark focus:border-[#38BDF8] focus:outline-none"
                                            >
                                                {#each teams as t}
                                                    <option value={String(t.id)}>
                                                        {t.team_name} ({t.vehicle_plate || 'ไม่มีทะเบียน'})
                                                    </option>
                                                {/each}
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div class="mt-4 grid grid-cols-2 gap-2 border-t border-[#334155] pt-3 sm:flex sm:flex-wrap">
                                        <button
                                            type="button"
                                            onclick={() => handleAdminApprove(req.id)}
                                            disabled={loading}
                                            class="rounded-xl px-3 py-2 text-xs font-semibold transition disabled:opacity-50 sm:px-4 {['approved', 'scheduled', 'assigned', 'collecting', 'completed'].includes(req.status)
                                                ? 'border border-[#34D399]/40 bg-[#34D399]/15 text-[#34D399]'
                                                : 'bg-[#38BDF8] text-[#0F172A] hover:bg-[#38BDF8]/90'}"
                                        >
                                            {['approved', 'scheduled', 'assigned', 'collecting', 'completed'].includes(req.status) ? '✓ อนุมัติแล้ว' : '1. อนุมัติ'}
                                        </button>
                                        <button
                                            type="button"
                                            onclick={() => handleAdminSchedule(req.id)}
                                            disabled={loading}
                                            class="rounded-xl px-3 py-2 text-xs font-semibold transition disabled:opacity-50 sm:px-4 {['scheduled', 'assigned', 'collecting', 'completed'].includes(req.status)
                                                ? 'border border-[#34D399]/40 bg-[#34D399]/15 text-[#34D399]'
                                                : 'bg-[#38BDF8] text-[#0F172A] hover:bg-[#38BDF8]/90'}"
                                        >
                                            {['scheduled', 'assigned', 'collecting', 'completed'].includes(req.status) ? '✓ นัดวันแล้ว' : '2. นัดวันรับขยะ'}
                                        </button>
                                        <button
                                            type="button"
                                            onclick={() => handleAdminAssign(req.id)}
                                            disabled={loading}
                                            class="rounded-xl px-3 py-2 text-xs font-semibold transition disabled:opacity-50 sm:px-4 {['assigned', 'collecting', 'completed'].includes(req.status)
                                                ? 'border border-[#34D399]/40 bg-[#34D399]/15 text-[#34D399]'
                                                : 'bg-[#38BDF8] text-[#0F172A] hover:bg-[#38BDF8]/90'}"
                                        >
                                            {['assigned', 'collecting', 'completed'].includes(req.status) ? '✓ มอบหมายทีมแล้ว' : '3. มอบหมายทีม'}
                                        </button>
                                        <button
                                            type="button"
                                            onclick={() => handleAdminRequestInfo(req.id)}
                                            disabled={loading}
                                            class="rounded-xl border border-[#334155] bg-[#1E293B] px-3 py-2 text-xs font-medium text-[#F1F5F9] transition hover:bg-[#273549] disabled:opacity-50 sm:px-4"
                                        >
                                            ขอข้อมูลเพิ่ม
                                        </button>
                                        <button
                                            type="button"
                                            onclick={() => handleAdminCancel(req.id)}
                                            disabled={loading}
                                            class="col-span-2 rounded-xl border border-[#FB7185]/40 bg-[#3B1D2A] px-3 py-2 text-xs font-medium text-[#FB7185] transition hover:bg-[#4C2334] disabled:opacity-50 sm:col-span-1 sm:px-4"
                                        >
                                            ยกเลิกคำขอ
                                        </button>
                                    </div>
                                </div>
                            {/if}

                            <!-- Inline Edit Request Panel -->
                            {#if isEditing}
                                <div class="mt-4 rounded-xl border border-[#334155] bg-[#0F172A] p-4">
                                    <div class="flex items-center justify-between gap-2 border-b border-[#334155] pb-3">
                                        <h3 class="text-sm font-semibold text-[#F1F5F9]">แก้ไขคำขอ <span class="font-mono text-[#38BDF8]">#{req.id} ({req.request_no})</span></h3>
                                        <button
                                            type="button"
                                            onclick={() => (editingAdminRequestId = null)}
                                            class="rounded-lg border border-[#334155] bg-[#1E293B] px-3 py-1 text-xs font-medium text-[#94A3B8] transition hover:text-[#F1F5F9]"
                                        >
                                            ปิด
                                        </button>
                                    </div>

                                    {@render adminRequestFormContent(`adm-edit-req-${req.id}`, 'บันทึกการแก้ไข', () => (editingAdminRequestId = null))}
                                </div>
                            {/if}
                        </article>
                    {/each}
                </div>
            {/if}
        {/if}

        <!-- ======================================================= -->
        <!-- SECTION 2: ประเภทขยะ (WASTE CATEGORIES)                  -->
        <!-- ======================================================= -->
        {#if currentTab === 'categories'}
            {#snippet categoryFormContent(idPrefix: string, submitLabel: string, onCancel: () => void)}
                <form onsubmit={handleSaveCategory} class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="{idPrefix}-name" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">ชื่อประเภทขยะ *</label>
                        <input
                            id="{idPrefix}-name"
                            type="text"
                            bind:value={categoryForm.name}
                            placeholder="เช่น ขยะอิเล็กทรอนิกส์"
                            required
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 text-sm text-[#F1F5F9] placeholder-[#94A3B8] focus:border-[#38BDF8] focus:outline-none"
                        />
                    </div>

                    <div>
                        <label for="{idPrefix}-cond" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">กลุ่มขยะ *</label>
                        <select
                            id="{idPrefix}-cond"
                            bind:value={categoryForm.condition}
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 text-sm text-[#F1F5F9] scheme-dark focus:border-[#38BDF8] focus:outline-none"
                        >
                            {#each Object.entries(conditionLabels) as [val, label]}
                                <option value={val}>{label}</option>
                            {/each}
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="{idPrefix}-desc" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">คำอธิบาย</label>
                        <textarea
                            id="{idPrefix}-desc"
                            rows="2"
                            bind:value={categoryForm.description}
                            placeholder="ตัวอย่างขยะหรือข้อควรระวัง..."
                            class="w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 py-2 text-sm text-[#F1F5F9] placeholder-[#94A3B8] focus:border-[#38BDF8] focus:outline-none"
                        ></textarea>
                    </div>

                    <div class="flex flex-wrap gap-5 text-xs font-medium text-[#94A3B8] sm:col-span-2">
                        <label class="flex cursor-pointer items-center gap-2 hover:text-[#F1F5F9]">
                            <input type="checkbox" bind:checked={categoryForm.requires_special_handling} class="h-4 w-4 rounded accent-[#38BDF8]" />
                            <span>ต้องใช้ทีมและรถจัดเก็บเฉพาะกิจ</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 hover:text-[#F1F5F9]">
                            <input type="checkbox" bind:checked={categoryForm.is_active} class="h-4 w-4 rounded accent-[#34D399]" />
                            <span>เปิดใช้งาน</span>
                        </label>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-[#334155] pt-4 sm:col-span-2 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onclick={onCancel}
                            class="w-full rounded-xl border border-[#334155] bg-[#273549] px-4 py-2 text-sm font-medium text-[#94A3B8] transition hover:text-[#F1F5F9] sm:w-auto"
                        >
                            ยกเลิก
                        </button>
                        <button
                            type="submit"
                            disabled={loading}
                            class="w-full rounded-xl bg-[#38BDF8] px-5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-[#38BDF8]/90 disabled:opacity-50 sm:w-auto"
                        >
                            {submitLabel}
                        </button>
                    </div>
                </form>
            {/snippet}

            <div class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-[22px] font-semibold tracking-tight text-[#F1F5F9] sm:text-[24px]">
                        ประเภทขยะ
                        <span class="ml-1.5 font-mono text-lg font-medium text-[#38BDF8]">({categories.length})</span>
                    </h1>
                    <p class="mt-1 text-[14px] text-[#94A3B8]">จัดการหมวดหมู่ขยะและเงื่อนไขการจัดเก็บ</p>
                </div>

                <button
                    type="button"
                    onclick={startCreateCategory}
                    class="h-10 w-full rounded-xl px-4 text-sm font-semibold transition sm:w-auto {showCreateCategoryCard
                        ? 'border border-[#334155] bg-[#273549] text-[#F1F5F9] hover:bg-[#334155]'
                        : 'bg-[#38BDF8] text-[#0F172A] hover:bg-[#38BDF8]/90'}"
                >
                    {showCreateCategoryCard ? 'ปิดฟอร์มเพิ่มประเภทขยะ' : '+ เพิ่มประเภทขยะใหม่'}
                </button>
            </div>

            {#if showCreateCategoryCard}
                <section class="rounded-[16px] border border-[#38BDF8]/40 bg-[#1E293B] p-5">
                    <div class="flex items-center justify-between border-b border-[#334155] pb-3">
                        <h2 class="text-base font-semibold text-[#F1F5F9]">เพิ่มประเภทขยะใหม่</h2>
                        <button
                            type="button"
                            onclick={cancelEditCategory}
                            class="rounded-lg border border-[#334155] bg-[#273549] px-3 py-1 text-xs font-medium text-[#94A3B8] transition hover:text-[#F1F5F9]"
                        >
                            ปิด
                        </button>
                    </div>
                    {@render categoryFormContent('cat-create', 'เพิ่มประเภทขยะ', cancelEditCategory)}
                </section>
            {/if}

            {#if categories.length === 0}
                <div class="rounded-[16px] border border-dashed border-[#334155] bg-[#1E293B] py-12 text-center text-sm text-[#94A3B8]">
                    ยังไม่มีข้อมูลประเภทขยะ
                </div>
            {:else}
                <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {#each categories as cat (cat.id)}
                        {@const isEditing = editingCategoryId === cat.id}
                        <article
                            class="rounded-[16px] border bg-[#1E293B] p-5 transition {isEditing
                                ? 'border-[#38BDF8]/60 ring-1 ring-[#38BDF8]/20 sm:col-span-2 lg:col-span-3'
                                : 'border-[#334155] hover:border-[#38BDF8]/40 hover:bg-[#273549]'}"
                        >
                            <div class="flex items-start justify-between gap-2 border-b border-[#334155] pb-3">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-[#F1F5F9]">{cat.name}</h3>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-full border border-[#334155] bg-[#0F172A] px-2.5 py-0.5 text-[11px] font-medium text-[#38BDF8]">
                                            {conditionLabels[cat.condition] || cat.condition}
                                        </span>
                                        {#if cat.requires_special_handling}
                                            <span class="rounded-full bg-[#3B1D2A] px-2 py-0.5 text-[11px] font-medium text-[#FB7185]">
                                                ทีมเฉพาะกิจ
                                            </span>
                                        {/if}
                                    </div>
                                </div>
                                <span
                                    class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-medium {cat.is_active
                                        ? 'border-[#34D399]/40 bg-[#34D399]/15 text-[#34D399]'
                                        : 'border-[#334155] bg-[#273549] text-[#94A3B8]'}"
                                >
                                    {cat.is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน'}
                                </span>
                            </div>

                            <p class="mt-3 text-xs leading-relaxed text-[#94A3B8]">
                                {cat.description || 'ไม่มีคำอธิบายเพิ่มเติม'}
                            </p>

                            <div class="mt-4 flex items-center gap-2 border-t border-[#334155] pt-3">
                                <button
                                    type="button"
                                    onclick={() => startEditCategory(cat)}
                                    class="h-9 flex-1 rounded-xl border px-3 text-xs font-semibold transition {isEditing
                                        ? 'border-[#38BDF8]/40 bg-[#38BDF8]/15 text-[#38BDF8]'
                                        : 'border-[#334155] bg-[#273549] text-[#F1F5F9] hover:border-[#38BDF8]/40'}"
                                >
                                    {isEditing ? 'กำลังแก้ไข' : 'แก้ไข'}
                                </button>
                                <button
                                    type="button"
                                    onclick={() => handleDeleteCategory(cat.id)}
                                    class="h-9 rounded-xl border border-[#FB7185]/40 bg-[#3B1D2A] px-3 text-xs font-medium text-[#FB7185] transition hover:bg-[#4C2334]"
                                >
                                    ลบ
                                </button>
                            </div>

                            {#if isEditing}
                                <div class="mt-4 rounded-xl border border-[#334155] bg-[#0F172A] p-4">
                                    <div class="flex items-center justify-between border-b border-[#334155] pb-3">
                                        <h4 class="text-sm font-semibold text-[#F1F5F9]">แก้ไขประเภทขยะ <span class="font-mono text-[#38BDF8]">#{cat.id}</span></h4>
                                        <button
                                            type="button"
                                            onclick={cancelEditCategory}
                                            class="rounded-lg border border-[#334155] bg-[#1E293B] px-3 py-1 text-xs font-medium text-[#94A3B8] transition hover:text-[#F1F5F9]"
                                        >
                                            ปิด
                                        </button>
                                    </div>
                                    {@render categoryFormContent(`cat-edit-${cat.id}`, 'บันทึกการแก้ไข', cancelEditCategory)}
                                </div>
                            {/if}
                        </article>
                    {/each}
                </div>
            {/if}
        {/if}

        <!-- ======================================================= -->
        <!-- SECTION 3: ทีมเก็บขยะ (COLLECTION TEAMS)                 -->
        <!-- ======================================================= -->
        {#if currentTab === 'teams'}
            {#snippet teamFormContent(idPrefix: string, submitLabel: string, onCancel: () => void)}
                <form onsubmit={handleSaveTeam} class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="{idPrefix}-name" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">ชื่อทีม *</label>
                        <input
                            id="{idPrefix}-name"
                            type="text"
                            bind:value={teamForm.team_name}
                            placeholder="เช่น ทีมเก็บขยะทั่วไป A"
                            required
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 text-sm text-[#F1F5F9] placeholder-[#94A3B8] focus:border-[#38BDF8] focus:outline-none"
                        />
                    </div>
                    <div>
                        <label for="{idPrefix}-plate" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">ทะเบียนรถ</label>
                        <input
                            id="{idPrefix}-plate"
                            type="text"
                            bind:value={teamForm.vehicle_plate}
                            placeholder="83-9999 กทม"
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 font-mono text-sm text-[#F1F5F9] placeholder-[#94A3B8] focus:border-[#38BDF8] focus:outline-none"
                        />
                    </div>
                    <div>
                        <label for="{idPrefix}-phone" class="mb-1.5 block text-xs font-medium text-[#94A3B8]">เบอร์โทรติดต่อ</label>
                        <input
                            id="{idPrefix}-phone"
                            type="text"
                            bind:value={teamForm.phone}
                            placeholder="02-333-3333"
                            class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 font-mono text-sm text-[#F1F5F9] placeholder-[#94A3B8] focus:border-[#38BDF8] focus:outline-none"
                        />
                    </div>

                    <div class="sm:col-span-3">
                        <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-[#94A3B8] hover:text-[#F1F5F9]">
                            <input type="checkbox" bind:checked={teamForm.is_active} class="h-4 w-4 rounded accent-[#34D399]" />
                            <span>เปิดใช้งานทีมนี้</span>
                        </label>
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-[#334155] pt-4 sm:col-span-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onclick={onCancel}
                            class="w-full rounded-xl border border-[#334155] bg-[#273549] px-4 py-2 text-sm font-medium text-[#94A3B8] transition hover:text-[#F1F5F9] sm:w-auto"
                        >
                            ยกเลิก
                        </button>
                        <button
                            type="submit"
                            disabled={loading}
                            class="w-full rounded-xl bg-[#38BDF8] px-5 py-2 text-sm font-semibold text-[#0F172A] transition hover:bg-[#38BDF8]/90 disabled:opacity-50 sm:w-auto"
                        >
                            {submitLabel}
                        </button>
                    </div>
                </form>
            {/snippet}

            <div class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-[22px] font-semibold tracking-tight text-[#F1F5F9] sm:text-[24px]">
                        ทีมเก็บขยะ
                        <span class="ml-1.5 font-mono text-lg font-medium text-[#38BDF8]">({teams.length})</span>
                    </h1>
                    <p class="mt-1 text-[14px] text-[#94A3B8]">จัดการรายชื่อทีม ทะเบียนรถ และเบอร์ติดต่อ</p>
                </div>

                <button
                    type="button"
                    onclick={startCreateTeam}
                    class="h-10 w-full rounded-xl px-4 text-sm font-semibold transition sm:w-auto {showCreateTeamCard
                        ? 'border border-[#334155] bg-[#273549] text-[#F1F5F9] hover:bg-[#334155]'
                        : 'bg-[#38BDF8] text-[#0F172A] hover:bg-[#38BDF8]/90'}"
                >
                    {showCreateTeamCard ? 'ปิดฟอร์มเพิ่มทีม' : '+ เพิ่มทีมเก็บขยะใหม่'}
                </button>
            </div>

            {#if showCreateTeamCard}
                <section class="rounded-[16px] border border-[#38BDF8]/40 bg-[#1E293B] p-5">
                    <div class="flex items-center justify-between border-b border-[#334155] pb-3">
                        <h2 class="text-base font-semibold text-[#F1F5F9]">เพิ่มทีมเก็บขยะใหม่</h2>
                        <button
                            type="button"
                            onclick={cancelEditTeam}
                            class="rounded-lg border border-[#334155] bg-[#273549] px-3 py-1 text-xs font-medium text-[#94A3B8] transition hover:text-[#F1F5F9]"
                        >
                            ปิด
                        </button>
                    </div>
                    {@render teamFormContent('team-create', 'เพิ่มทีมเก็บขยะ', cancelEditTeam)}
                </section>
            {/if}

            {#if teams.length === 0}
                <div class="rounded-[16px] border border-dashed border-[#334155] bg-[#1E293B] py-12 text-center text-sm text-[#94A3B8]">
                    ยังไม่มีข้อมูลทีมเก็บขยะ
                </div>
            {:else}
                <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {#each teams as t (t.id)}
                        {@const isEditing = editingTeamId === t.id}
                        {@const totalAssigned = Number(t.total_assigned || 0)}
                        {@const completedCount = Number(t.completed_assignments_count || 0)}
                        {@const completionPct = totalAssigned > 0 ? Math.round((completedCount / totalAssigned) * 100) : 0}
                        <article
                            class="rounded-[16px] border bg-[#1E293B] p-5 transition {isEditing
                                ? 'border-[#38BDF8]/60 ring-1 ring-[#38BDF8]/20 sm:col-span-2 lg:col-span-3'
                                : 'border-[#334155] hover:border-[#38BDF8]/40 hover:bg-[#273549]'}"
                        >
                            <div class="flex items-start justify-between gap-2 border-b border-[#334155] pb-3">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-[#F1F5F9]">{t.team_name}</h3>
                                    <p class="mt-0.5 font-mono text-xs text-[#38BDF8]">
                                        {t.vehicle_plate || 'ยังไม่ระบุทะเบียน'}
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-medium {t.is_active
                                        ? 'border-[#34D399]/40 bg-[#34D399]/15 text-[#34D399]'
                                        : 'border-[#334155] bg-[#273549] text-[#94A3B8]'}"
                                >
                                    {t.is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน'}
                                </span>
                            </div>

                            <!-- Completion Progress -->
                            <div class="mt-3.5">
                                <div class="mb-1.5 flex items-center justify-between text-xs">
                                    <span class="text-[#94A3B8]">งานที่ดำเนินการสำเร็จ</span>
                                    <span class="font-mono font-semibold text-[#34D399]">{completedCount}/{totalAssigned} งาน</span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-[#334155]">
                                    <div
                                        class="h-full rounded-full bg-[#34D399] transition-all"
                                        style:width={`${completionPct}%`}
                                    ></div>
                                </div>
                            </div>

                            <!-- Team Details -->
                            <div class="mt-3.5 space-y-1.5 text-xs text-[#94A3B8]">
                                <p>
                                    <span>โทร:</span>
                                    <span class="ml-1 font-mono text-[#F1F5F9]/90">{t.phone || '-'}</span>
                                </p>
                                <p class="truncate">
                                    <span>สมาชิก:</span>
                                    <span class="ml-1 text-[#F1F5F9]/90">
                                        {t.members?.map((m: any) => m.name).join(', ') || 'ยังไม่มีสมาชิก'}
                                    </span>
                                </p>
                            </div>

                            <div class="mt-4 flex items-center gap-2 border-t border-[#334155] pt-3">
                                <button
                                    type="button"
                                    onclick={() => startEditTeam(t)}
                                    class="h-9 flex-1 rounded-xl border px-3 text-xs font-semibold transition {isEditing
                                        ? 'border-[#38BDF8]/40 bg-[#38BDF8]/15 text-[#38BDF8]'
                                        : 'border-[#334155] bg-[#273549] text-[#F1F5F9] hover:border-[#38BDF8]/40'}"
                                >
                                    {isEditing ? 'กำลังแก้ไข' : 'แก้ไข'}
                                </button>
                                <button
                                    type="button"
                                    onclick={() => handleDeleteTeam(t.id)}
                                    class="h-9 rounded-xl border border-[#FB7185]/40 bg-[#3B1D2A] px-3 text-xs font-medium text-[#FB7185] transition hover:bg-[#4C2334]"
                                >
                                    ลบ
                                </button>
                            </div>

                            {#if isEditing}
                                <div class="mt-4 rounded-xl border border-[#334155] bg-[#0F172A] p-4">
                                    <div class="flex items-center justify-between border-b border-[#334155] pb-3">
                                        <h4 class="text-sm font-semibold text-[#F1F5F9]">แก้ไขทีม <span class="font-mono text-[#38BDF8]">#{t.id}</span></h4>
                                        <button
                                            type="button"
                                            onclick={cancelEditTeam}
                                            class="rounded-lg border border-[#334155] bg-[#1E293B] px-3 py-1 text-xs font-medium text-[#94A3B8] transition hover:text-[#F1F5F9]"
                                        >
                                            ปิด
                                        </button>
                                    </div>
                                    {@render teamFormContent(`team-edit-${t.id}`, 'บันทึกการแก้ไข', cancelEditTeam)}
                                </div>
                            {/if}
                        </article>
                    {/each}
                </div>
            {/if}
        {/if}

        <!-- ======================================================= -->
        <!-- SECTION 4: งานภาคสนามทีมเก็บขยะ (STAFF ASSIGNMENTS)      -->
        <!-- ======================================================= -->
        {#if currentTab === 'staff'}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-[22px] font-semibold tracking-tight text-[#F1F5F9] sm:text-[24px]">
                        งานที่ได้รับมอบหมาย
                        <span class="ml-1.5 font-mono text-lg font-medium text-[#38BDF8]">({staffAssignments.length})</span>
                    </h1>
                    <p class="mt-1 text-[14px] text-[#94A3B8]">กดปุ่ม "ดำเนินการ / ปิดงาน" ในแต่ละการ์ดเพื่อรับงาน เริ่มเก็บขยะ และบันทึกน้ำหนักจริง</p>
                </div>
            </div>

            {#if staffAssignments.length === 0}
                <div class="rounded-[16px] border border-dashed border-[#334155] bg-[#1E293B] py-12 text-center text-sm text-[#94A3B8]">
                    ยังไม่มีงานที่ได้รับมอบหมายในขณะนี้
                </div>
            {:else}
                <div class="grid grid-cols-1 items-start gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {#each staffAssignments as assign (assign.id)}
                        {@const req = assign.pickup_request}
                        {@const f = getStaffForm(assign)}
                        {@const isCollecting = req?.status === 'collecting'}
                        {@const isExpanded = activeStaffAssignId === assign.id}
                        {@const progress = statusProgress[req?.status] || { percent: 20, barColor: 'bg-[#38BDF8]' }}
                        {@const displayWeight = req?.collection_record?.collected_weight_kg ?? req?.estimated_quantity ?? '-'}
                        <article
                            class="flex flex-col justify-between rounded-[16px] border bg-[#1E293B] p-5 transition {isExpanded
                                ? 'border-[#38BDF8]/60 ring-1 ring-[#38BDF8]/20 md:col-span-2 xl:col-span-3'
                                : 'border-[#334155] hover:border-[#38BDF8]/40 hover:bg-[#273549]'}"
                        >
                            <div>
                                <!-- Card Header -->
                                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[#334155] pb-3">
                                    <div class="min-w-0">
                                        <p class="font-mono text-sm font-bold text-[#38BDF8]">{req?.request_no || `#${assign.id}`}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <span class="text-sm font-semibold text-[#F1F5F9]">{req?.category?.name || '-'}</span>
                                            {#if req?.category?.requires_special_handling}
                                                <span class="rounded-full bg-[#3B1D2A] px-2 py-0.5 text-[11px] font-medium text-[#FB7185]">
                                                    ทีมเฉพาะกิจ
                                                </span>
                                            {/if}
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-medium {statusLabels[req?.status]?.badge || 'border-[#334155] bg-[#273549] text-[#94A3B8]'}">
                                        {statusLabels[req?.status]?.label || req?.status}
                                    </span>
                                </div>

                                <!-- Progress Bar -->
                                <div class="mt-4">
                                    <div class="mb-1.5 flex items-center justify-between text-xs">
                                        <span class="font-medium text-[#94A3B8]">{statusLabels[req?.status]?.label || req?.status}</span>
                                        <span class="font-mono font-semibold text-[#F1F5F9]">{displayWeight} {req?.quantity_unit || 'กก.'}</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-[#334155]">
                                        <div
                                            class="h-full rounded-full transition-all {progress.barColor}"
                                            style:width={`${progress.percent}%`}
                                        ></div>
                                    </div>
                                </div>

                                <!-- Assignment Info -->
                                <div class="mt-4 space-y-1.5 text-xs text-[#94A3B8]">
                                    <p class="truncate">
                                        <span>ผู้ขอ:</span>
                                        <span class="font-medium text-[#F1F5F9]">{req?.requester?.name || '-'}</span>
                                        {#if req?.requester?.phone}
                                            <span class="font-mono text-[#94A3B8]"> ({req.requester.phone})</span>
                                        {/if}
                                    </p>
                                    <p class="line-clamp-2">
                                        <span>สถานที่:</span>
                                        <span class="text-[#F1F5F9]/90">{req?.address?.label ? `${req.address.label} ` : ''}{req?.address?.address_line || '-'}</span>
                                    </p>
                                    <p>
                                        <span>วันที่สะดวก:</span>
                                        <span class="font-mono text-[#F1F5F9]/90">{req?.preferred_pickup_date?.slice(0, 10) || '-'}</span>
                                    </p>
                                    <p class="truncate">
                                        <span>ทีม:</span>
                                        <span class="font-medium text-[#34D399]">{assign.team?.team_name || '-'}</span>
                                    </p>
                                </div>
                            </div>

                            <!-- Card Footer -->
                            {#if req?.status !== 'completed' && req?.status !== 'cancelled'}
                                <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-[#334155] pt-4">
                                    <button
                                        type="button"
                                        onclick={() => (activeStaffAssignId = isExpanded ? null : assign.id)}
                                        class="h-9 flex-1 rounded-xl px-3.5 text-xs font-semibold transition {isExpanded
                                            ? 'border border-[#38BDF8]/40 bg-[#38BDF8]/15 text-[#38BDF8]'
                                            : 'bg-[#38BDF8] text-[#0F172A] hover:bg-[#38BDF8]/90'}"
                                    >
                                        {isExpanded ? 'ซ่อนการดำเนินการ' : 'ดำเนินการ / ปิดงาน'}
                                    </button>
                                </div>
                            {:else if req?.collection_record}
                                <div class="mt-5 rounded-xl border-l-4 border-l-[#34D399] bg-[#34D399]/10 px-3.5 py-2.5 text-xs text-[#34D399]">
                                    ✓ เก็บเสร็จสิ้น · <strong class="font-mono">{req.collection_record.collected_weight_kg} กก.</strong>
                                    <p class="mt-0.5 font-mono text-[11px] text-[#94A3B8]">
                                        {new Date(req.collection_record.recorded_at).toLocaleString('th-TH')}
                                    </p>
                                </div>
                            {:else}
                                <div class="mt-5 border-t border-[#334155] pt-3 text-center text-xs text-[#94A3B8]">
                                    งานนี้ถูกยกเลิกแล้ว
                                </div>
                            {/if}

                            <!-- Expanded Field Operation Panel -->
                            {#if isExpanded && req?.status !== 'completed' && req?.status !== 'cancelled'}
                                <div class="mt-4 rounded-xl border border-[#334155] bg-[#0F172A] p-4">
                                    <div class="flex items-center justify-between gap-2 border-b border-[#334155] pb-3">
                                        <h3 class="text-sm font-semibold text-[#F1F5F9]">
                                            ดำเนินการภาคสนาม <span class="font-mono text-[#38BDF8]">{req?.request_no}</span>
                                        </h3>
                                        <button
                                            type="button"
                                            onclick={() => (activeStaffAssignId = null)}
                                            class="rounded-lg border border-[#334155] bg-[#1E293B] px-3 py-1 text-xs font-medium text-[#94A3B8] transition hover:text-[#F1F5F9]"
                                        >
                                            ปิด
                                        </button>
                                    </div>

                                    <div class="mt-4 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                                        <button
                                            type="button"
                                            onclick={() => handleStaffAccept(assign.id)}
                                            disabled={loading || !!assign.accepted_at}
                                            class="rounded-xl px-3 py-2 text-xs font-semibold transition disabled:opacity-50 sm:px-4 {assign.accepted_at
                                                ? 'border border-[#34D399]/40 bg-[#34D399]/15 text-[#34D399]'
                                                : 'bg-[#38BDF8] text-[#0F172A] hover:bg-[#38BDF8]/90'}"
                                        >
                                            {assign.accepted_at ? '✓ 1. รับงานแล้ว' : '1. กดรับงาน'}
                                        </button>
                                        <button
                                            type="button"
                                            onclick={() => handleStaffStart(assign.id)}
                                            disabled={loading || isCollecting}
                                            class="rounded-xl px-3 py-2 text-xs font-semibold transition disabled:opacity-50 sm:px-4 {isCollecting
                                                ? 'border border-[#34D399]/40 bg-[#34D399]/15 text-[#34D399]'
                                                : 'bg-[#38BDF8] text-[#0F172A] hover:bg-[#38BDF8]/90'}"
                                        >
                                            {isCollecting ? '✓ 2. กำลังเก็บขยะ' : '2. เริ่มเก็บขยะ'}
                                        </button>
                                    </div>

                                    <div class="mt-4 rounded-xl border border-[#334155] bg-[#1E293B] p-4">
                                        <p class="text-xs font-semibold text-[#F1F5F9]">3. บันทึกน้ำหนักและปิดงาน</p>
                                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                            <div>
                                                <label for="w-{assign.id}" class="mb-1 block text-xs text-[#94A3B8]">น้ำหนักจริง (กก.)</label>
                                                <input
                                                    id="w-{assign.id}"
                                                    type="number"
                                                    step="0.1"
                                                    bind:value={f.collected_weight_kg}
                                                    class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 font-mono text-sm text-[#F1F5F9] focus:border-[#38BDF8] focus:outline-none"
                                                />
                                            </div>
                                            <div class="sm:col-span-2">
                                                <label for="note-{assign.id}" class="mb-1 block text-xs text-[#94A3B8]">หมายเหตุ</label>
                                                <input
                                                    id="note-{assign.id}"
                                                    type="text"
                                                    bind:value={f.collector_note}
                                                    class="h-10 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 text-sm text-[#F1F5F9] focus:border-[#38BDF8] focus:outline-none"
                                                />
                                            </div>
                                        </div>

                                        <details class="mt-3 text-xs text-[#94A3B8]">
                                            <summary class="cursor-pointer select-none hover:text-[#F1F5F9]">ข้อมูลเพิ่มเติม (จำนวน / พิกัด GPS)</summary>
                                            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                                <div>
                                                    <label for="q-{assign.id}" class="mb-1 block text-xs text-[#94A3B8]">จำนวนจริง</label>
                                                    <input
                                                        id="q-{assign.id}"
                                                        type="number"
                                                        step="0.1"
                                                        bind:value={f.collected_quantity}
                                                        class="h-9 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 font-mono text-xs text-[#F1F5F9]"
                                                    />
                                                </div>
                                                <div>
                                                    <label for="lat-{assign.id}" class="mb-1 block text-xs text-[#94A3B8]">Latitude</label>
                                                    <input
                                                        id="lat-{assign.id}"
                                                        type="text"
                                                        bind:value={f.latitude}
                                                        class="h-9 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 font-mono text-xs text-[#F1F5F9]"
                                                    />
                                                </div>
                                                <div>
                                                    <label for="lng-{assign.id}" class="mb-1 block text-xs text-[#94A3B8]">Longitude</label>
                                                    <input
                                                        id="lng-{assign.id}"
                                                        type="text"
                                                        bind:value={f.longitude}
                                                        class="h-9 w-full rounded-xl border border-[#334155] bg-[#0F172A] px-3 font-mono text-xs text-[#F1F5F9]"
                                                    />
                                                </div>
                                            </div>
                                        </details>

                                        <button
                                            type="button"
                                            onclick={() => handleStaffComplete(assign)}
                                            disabled={loading}
                                            class="mt-4 w-full rounded-xl bg-[#38BDF8] px-5 py-2 text-xs font-semibold text-[#0F172A] transition hover:bg-[#38BDF8]/90 disabled:opacity-50 sm:w-auto"
                                        >
                                            บันทึกเสร็จสิ้น
                                        </button>
                                    </div>
                                </div>
                            {/if}
                        </article>
                    {/each}
                </div>
            {/if}
        {/if}
    </div>
</div>
