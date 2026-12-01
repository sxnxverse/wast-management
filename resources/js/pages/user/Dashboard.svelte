<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            {
                title: 'หน้าหลักผู้ขอรับบริการ',
                href: '/user/dashboard',
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Activity from '@lucide/svelte/icons/activity';
    import AlertTriangle from '@lucide/svelte/icons/alert-triangle';
    import Calendar from '@lucide/svelte/icons/calendar';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import Clock from '@lucide/svelte/icons/clock';
    import MapPin from '@lucide/svelte/icons/map-pin';
    import Package from '@lucide/svelte/icons/package';
    import Plus from '@lucide/svelte/icons/plus';
    import Scale from '@lucide/svelte/icons/scale';
    import Sparkles from '@lucide/svelte/icons/sparkles';
    import Zap from '@lucide/svelte/icons/zap';
    import AppHead from '@/components/AppHead.svelte';

    let {
        activeTab = 'overview',
        categories = [],
        addresses = [],
        myRequests = [],
        notifications = [],
        unreadCount = 0,
        userStats = {
            total_requests: 0,
            pending_requests: 0,
            active_requests: 0,
            completed_requests: 0,
            cancelled_requests: 0,
            total_collected_weight_kg: 0,
        },
    }: {
        activeTab?: string;
        categories?: any[];
        addresses?: any[];
        myRequests?: any[];
        notifications?: any[];
        unreadCount?: number;
        userStats?: {
            total_requests: number;
            pending_requests: number;
            active_requests: number;
            completed_requests: number;
            cancelled_requests: number;
            total_collected_weight_kg: number;
        };
    } = $props();

    const currentTab = $derived(activeTab || 'overview');

    let feedbackMessage = $state<{ type: 'success' | 'error'; text: string } | null>(null);
    let loading = $state(false);
    let statusFilter = $state('');
    let chartMetric = $state<'requests' | 'weight'>('requests');
    let selectedMonthIdx = $state<number | null>(null);

    // ─── PICKUP REQUEST FORM STATE ───
    let editingRequestId = $state<number | null>(null);
    let requestForm = $state({
        address_id: '',
        category_id: '',
        description: '',
        estimated_quantity: '5',
        quantity_unit: 'กก.',
        preferred_pickup_date: new Date().toISOString().slice(0, 10),
        preferred_time_start: '09:00',
        preferred_time_end: '12:00',
        image_url: '',
        note: '',
    });

    // ─── ADDRESS FORM STATE ───
    let editingAddressId = $state<number | null>(null);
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

    $effect(() => {
        if (!requestForm.address_id && addresses.length > 0) {
            requestForm.address_id = String(addresses[0].id);
        }
        if (!requestForm.category_id && categories.length > 0) {
            requestForm.category_id = String(categories[0].id);
        }
    });

    const statusLabels: Record<string, { label: string; badge: string }> = {
        pending: {
            label: 'รอตรวจสอบ',
            badge: 'bg-[#FEF3C7] text-[#B45309]',
        },
        needs_information: {
            label: 'ขอข้อมูลเพิ่มเติม',
            badge: 'bg-[#FDECEC] text-[#DC2626]',
        },
        approved: {
            label: 'อนุมัติแล้ว',
            badge: 'bg-[#E6F4EA] text-[#168A3E]',
        },
        scheduled: {
            label: 'นัดหมายแล้ว',
            badge: 'bg-[#E6F4EA] text-[#168A3E]',
        },
        assigned: {
            label: 'มอบหมายทีมแล้ว',
            badge: 'bg-[#E0F2FE] text-[#0369A1]',
        },
        collecting: {
            label: 'กำลังเข้าเก็บขยะ',
            badge: 'bg-[#DCFCE7] text-[#15803D]',
        },
        completed: {
            label: 'จัดเก็บเสร็จสิ้น',
            badge: 'bg-[#168A3E] text-white',
        },
        cancelled: {
            label: 'ยกเลิกแล้ว',
            badge: 'bg-[#F2F4F2] text-[#6B7280]',
        },
    };

    const statusProgress: Record<string, { percent: number; barColor: string }> = {
        pending: { percent: 20, barColor: 'bg-[#F59E0B]' },
        needs_information: { percent: 25, barColor: 'bg-[#DC2626]' },
        approved: { percent: 40, barColor: 'bg-[#2E9E52]' },
        scheduled: { percent: 60, barColor: 'bg-[#2E9E52]' },
        assigned: { percent: 75, barColor: 'bg-[#168A3E]' },
        collecting: { percent: 90, barColor: 'bg-[#168A3E]' },
        completed: { percent: 100, barColor: 'bg-[#168A3E]' },
        cancelled: { percent: 100, barColor: 'bg-[#CBD5E1]' },
    };

    const filteredMyRequests = $derived(
        statusFilter === 'active'
            ? myRequests.filter((r) => ['approved', 'scheduled', 'assigned', 'collecting'].includes(r.status))
            : statusFilter === 'pending'
              ? myRequests.filter((r) => ['pending', 'needs_information'].includes(r.status))
              : statusFilter
                ? myRequests.filter((r) => r.status === statusFilter)
                : myRequests
    );

    const urgentRequests = $derived(
        myRequests.filter((r) => r.status === 'needs_information' || r.status === 'pending')
    );

    // ─── MONTHLY BAR CHART DATA (DERIVED FROM USER REQUESTS) ───
    const monthlyData = $derived.by(() => {
        const thaiMonths = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
        const buckets = thaiMonths.map((label, idx) => ({
            month: idx + 1,
            label,
            total_requests: 0,
            completed_requests: 0,
            weight_kg: 0,
        }));

        for (const req of myRequests) {
            const rawDate = req.preferred_pickup_date || req.created_at;
            if (!rawDate) continue;
            const parsed = new Date(rawDate);
            if (Number.isNaN(parsed.getTime())) continue;
            const mIdx = parsed.getMonth();
            if (mIdx >= 0 && mIdx < 12) {
                buckets[mIdx].total_requests += 1;
                if (req.status === 'completed') {
                    buckets[mIdx].completed_requests += 1;
                }
                const weight = req.collection_record?.collected_weight_kg
                    ? Number(req.collection_record.collected_weight_kg)
                    : Number(req.estimated_quantity || 0);
                buckets[mIdx].weight_kg = Math.round((buckets[mIdx].weight_kg + weight) * 10) / 10;
            }
        }
        return buckets;
    });

    const barChartData = $derived.by(() => {
        const values = monthlyData.map((d) =>
            chartMetric === 'requests' ? Number(d.total_requests || 0) : Number(d.weight_kg || 0)
        );
        const maxVal = Math.max(...values, 1);
        let peakIdx = -1;
        let peakVal = 0;
        values.forEach((v, i) => {
            if (v > peakVal) {
                peakVal = v;
                peakIdx = i;
            }
        });

        return {
            peakIdx,
            maxVal,
            bars: monthlyData.map((d, idx) => {
                const value = values[idx];
                const heightPct = value > 0 ? Math.max(14, Math.round((value / maxVal) * 100)) : 8;
                return {
                    ...d,
                    index: idx,
                    value,
                    heightPct,
                    isPeak: idx === peakIdx && value > 0,
                };
            }),
        };
    });

    const activeBar = $derived(
        selectedMonthIdx !== null ? barChartData.bars[selectedMonthIdx] : null
    );

    // ─── CATEGORY BREAKDOWN (FOR RIGHT-HAND CARD LIKE "ACQUISITION SOURCES") ───
    const categoryBreakdown = $derived.by(() => {
        const counts = new Map<string, { name: string; count: number; weight: number }>();
        for (const req of myRequests) {
            const name = req.category?.name || 'ขยะทั่วไป';
            const prev = counts.get(name) || { name, count: 0, weight: 0 };
            const w = req.collection_record?.collected_weight_kg
                ? Number(req.collection_record.collected_weight_kg)
                : Number(req.estimated_quantity || 0);
            counts.set(name, {
                name,
                count: prev.count + 1,
                weight: Math.round((prev.weight + w) * 10) / 10,
            });
        }
        const total = Math.max(myRequests.length, 1);
        const barColors = ['bg-[#168A3E]', 'bg-[#2E9E52]', 'bg-[#58B876]', 'bg-[#8AD19F]'];
        return Array.from(counts.values())
            .sort((a, b) => b.count - a.count)
            .slice(0, 4)
            .map((item, idx) => ({
                ...item,
                percent: Math.round((item.count / total) * 100),
                barColor: barColors[idx] || 'bg-[#8AD19F]',
            }));
    });

    const completionRate = $derived(
        userStats.total_requests > 0
            ? Math.round((userStats.completed_requests / userStats.total_requests) * 100)
            : 0
    );

    function toggleFilter(filterKey: string) {
        statusFilter = statusFilter === filterKey ? '' : filterKey;
        if (currentTab !== 'requests') {
            router.get('/user/dashboard?tab=requests', {}, { preserveState: true, preserveScroll: true });
        }
    }

    function formatPickupSchedule(req: any): string {
        if (req.scheduled_pickup_at) {
            const raw = String(req.scheduled_pickup_at);
            const datePart = raw.slice(0, 10);
            const timePart = raw.length >= 16 ? raw.slice(11, 16) : '';
            return timePart && timePart !== '00:00' ? `${datePart} (${timePart})` : datePart;
        }
        return `${req.preferred_pickup_date?.slice(0, 10) || '-'} (${req.preferred_time_start?.slice(0, 5) || '09:00'}–${req.preferred_time_end?.slice(0, 5) || '12:00'})`;
    }

    function setQuickTime(start: string, end: string) {
        requestForm.preferred_time_start = start;
        requestForm.preferred_time_end = end;
    }

    function setQuickQty(qty: string) {
        requestForm.estimated_quantity = qty;
    }

    function stepQty(delta: number) {
        const current = parseFloat(String(requestForm.estimated_quantity)) || 0;
        const next = Math.max(0.5, Math.round((current + delta) * 10) / 10);
        requestForm.estimated_quantity = String(next);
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
                    text: firstError || data?.message || 'เกิดข้อผิดพลาดในการดำเนินการ',
                };
                return null;
            }
            feedbackMessage = {
                type: 'success',
                text: data?.message || 'บันทึกข้อมูลเรียบร้อยแล้ว',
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

    // ─── PICKUP REQUEST CRUD ───
    function startEditRequest(req: any) {
        editingRequestId = req.id;
        requestForm.address_id = String(req.address_id || '');
        requestForm.category_id = String(req.category_id || '');
        requestForm.description = req.description || '';
        requestForm.estimated_quantity = String(req.estimated_quantity ?? '5');
        requestForm.quantity_unit = req.quantity_unit || 'กก.';
        requestForm.preferred_pickup_date = req.preferred_pickup_date?.slice(0, 10) || new Date().toISOString().slice(0, 10);
        requestForm.preferred_time_start = req.preferred_time_start?.slice(0, 5) || '09:00';
        requestForm.preferred_time_end = req.preferred_time_end?.slice(0, 5) || '12:00';
        requestForm.image_url = '';
        requestForm.note = 'ผู้ขอรับบริการแก้ไขข้อมูลคำขอ';

        if (currentTab !== 'requests') {
            router.get('/user/dashboard?tab=requests', {}, { preserveState: true });
        }

        if (typeof window !== 'undefined') {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    function cancelEditRequest() {
        editingRequestId = null;
        requestForm.description = '';
        requestForm.note = '';
    }

    async function handleSaveRequest(e: SubmitEvent) {
        e.preventDefault();
        const payload: Record<string, any> = {
            address_id: Number(requestForm.address_id),
            category_id: Number(requestForm.category_id),
            description: requestForm.description,
            estimated_quantity: requestForm.estimated_quantity ? Number(requestForm.estimated_quantity) : null,
            quantity_unit: requestForm.quantity_unit,
            preferred_pickup_date: requestForm.preferred_pickup_date || null,
            preferred_time_start: requestForm.preferred_time_start ? requestForm.preferred_time_start.slice(0, 5) : null,
            preferred_time_end: requestForm.preferred_time_end ? requestForm.preferred_time_end.slice(0, 5) : null,
        };

        if (requestForm.image_url) {
            payload.image_urls = [requestForm.image_url];
        }

        if (editingRequestId) {
            payload.note = requestForm.note || 'แก้ไขคำขอรับขยะ';
            const res = await callApi(`/api/pickup-requests/${editingRequestId}`, 'PUT', payload);
            if (res) cancelEditRequest();
        } else {
            const res = await callApi('/api/pickup-requests', 'POST', payload);
            if (res) requestForm.description = '';
        }
    }

    async function handleDeleteRequest(requestId: number) {
        if (!confirm('ยืนยันการลบคำขอรับขยะนี้?')) return;
        await callApi(`/api/pickup-requests/${requestId}`, 'DELETE');
    }

    async function handleCancelRequest(requestId: number) {
        const reason = prompt('กรุณาระบุเหตุผลในการยกเลิกคำขอ:', 'ไม่สะดวกในวันดังกล่าว');
        if (!reason) return;
        await callApi(`/api/pickup-requests/${requestId}/cancel`, 'POST', {
            cancellation_reason: reason,
        });
    }

    // ─── ADDRESS CRUD ───
    function startEditAddress(addr: any) {
        editingAddressId = addr.id;
        addressForm.label = addr.label || 'บ้านพัก';
        addressForm.address_line = addr.address_line || '';
        addressForm.subdistrict = addr.subdistrict || '';
        addressForm.district = addr.district || '';
        addressForm.province = addr.province || 'กรุงเทพมหานคร';
        addressForm.postal_code = addr.postal_code || '';
        addressForm.latitude = String(addr.latitude ?? '13.7563309');
        addressForm.longitude = String(addr.longitude ?? '100.5017651');
        addressForm.is_default = Boolean(addr.is_default);

        if (typeof window !== 'undefined') {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    function cancelEditAddress() {
        editingAddressId = null;
        addressForm.label = 'บ้านพัก';
        addressForm.address_line = '';
        addressForm.subdistrict = '';
        addressForm.district = '';
        addressForm.postal_code = '';
        addressForm.is_default = false;
    }

    async function handleSaveAddress(e: SubmitEvent) {
        e.preventDefault();
        const payload = {
            ...addressForm,
            latitude: addressForm.latitude ? Number(addressForm.latitude) : null,
            longitude: addressForm.longitude ? Number(addressForm.longitude) : null,
        };

        if (editingAddressId) {
            const res = await callApi(`/api/addresses/${editingAddressId}`, 'PUT', payload);
            if (res) cancelEditAddress();
        } else {
            const res = await callApi('/api/addresses', 'POST', payload);
            if (res) cancelEditAddress();
        }
    }

    async function handleDeleteAddress(id: number) {
        if (!confirm('ยืนยันการลบที่อยู่นี้?')) return;
        await callApi(`/api/addresses/${id}`, 'DELETE');
    }

    async function handleMarkRead(notificationId: number) {
        await callApi(`/api/notifications/${notificationId}/read`, 'PATCH');
    }

    async function handleMarkAllRead() {
        await callApi('/api/notifications/read-all', 'POST');
    }
</script>

<AppHead title="หน้าหลักผู้ขอรับบริการ · EcoWaste" />

{#snippet requestCard(req: any)}
    {@const statusInfo = statusLabels[req.status] || { label: req.status, badge: 'bg-[#F2F4F2] text-[#6B7280]' }}
    {@const progress = statusProgress[req.status] || { percent: 20, barColor: 'bg-[#168A3E]' }}
    {@const isEditingReq = editingRequestId === req.id}
    <article
        class="flex flex-col justify-between rounded-[16px] border bg-white p-5 shadow-[0_2px_12px_rgba(16,24,40,0.04)] transition-all duration-200 {isEditingReq
            ? 'border-[#168A3E] ring-2 ring-[#168A3E]/15'
            : 'border-[#ECEEEB] hover:-translate-y-[1px] hover:shadow-[0_6px_20px_rgba(16,24,40,0.07)]'}"
    >
        <div>
            <!-- Card Header -->
            <div class="flex items-start justify-between gap-2 border-b border-[#F2F4F2] pb-3">
                <div class="min-w-0">
                    <p class="font-mono text-[12px] text-[#8A9490]">{req.request_no}</p>
                    <h3 class="mt-0.5 truncate text-[16px] font-bold tracking-tight text-[#111827]">
                        {req.category?.name || 'ขยะทั่วไป'}
                    </h3>
                </div>
                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {statusInfo.badge}">
                    {statusInfo.label}
                </span>
            </div>

            <!-- Progress Bar -->
            <div class="mt-3.5">
                <div class="mb-1.5 flex items-center justify-between text-[12px]">
                    <span class="font-medium text-[#6B7280]">{statusInfo.label}</span>
                    <span class="font-mono font-semibold text-[#111827]">
                        {req.estimated_quantity || '-'} {req.quantity_unit || ''}
                    </span>
                </div>
                <div class="h-1.5 overflow-hidden rounded-full bg-[#ECEEEB]">
                    <div
                        class="h-full rounded-full transition-all duration-300 {progress.barColor}"
                        style:width={`${progress.percent}%`}
                    ></div>
                </div>
            </div>

            <!-- Card Body Details -->
            <div class="mt-3.5 space-y-2 text-[12px] text-[#525A56]">
                <p class="flex items-start gap-2 text-[#1F2937]">
                    <MapPin class="mt-0.5 size-3.5 shrink-0 text-[#168A3E]" />
                    <span class="line-clamp-2">{req.address?.label ? `${req.address.label} · ` : ''}{req.address?.address_line || '-'}</span>
                </p>
                <p class="flex items-center gap-2 font-mono text-[#6B7280]">
                    <Calendar class="size-3.5 shrink-0 text-[#8A9490]" />
                    <span class="truncate">{formatPickupSchedule(req)}</span>
                </p>
                <p class="flex items-center gap-2 font-mono text-[#374151]">
                    <Package class="size-3.5 shrink-0 text-[#168A3E]" />
                    <span>ประมาณ {req.estimated_quantity || '-'} {req.quantity_unit || ''}</span>
                </p>
            </div>

            {#if req.description}
                <p class="mt-3 line-clamp-2 rounded-[10px] bg-[#F6F7F5] px-3 py-2 text-[12px] text-[#525A56]">
                    {req.description}
                </p>
            {/if}

            {#if req.status === 'needs_information' && req.information_request_note}
                <div class="mt-3 rounded-[10px] bg-[#FDECEC] px-3 py-2.5 text-[12px] text-[#DC2626]">
                    <strong class="font-semibold">เจ้าหน้าที่ขอข้อมูลเพิ่ม:</strong>
                    <span class="text-[#7F1D1D]"> {req.information_request_note}</span>
                </div>
            {/if}

            {#if req.collection_record}
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-[10px] bg-[#EAF6EE] px-3 py-2 text-[12px] text-[#14532D]">
                    <span class="inline-flex items-center gap-1.5 font-mono font-semibold text-[#168A3E]">
                        <CheckCircle2 class="size-3.5" />
                        น้ำหนักจริง {req.collection_record.collected_weight_kg} กก.
                    </span>
                    <span class="text-[#525A56]">โดย {req.collection_record.recorded_by?.name || 'ทีมจัดเก็บ'}</span>
                </div>
            {/if}
        </div>

        <!-- Card Footer Actions -->
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-[#F2F4F2] pt-3">
            <span class="font-mono text-[11px] text-[#8A9490]">
                {new Date(req.created_at).toLocaleDateString('th-TH')}
            </span>
            <div class="flex items-center gap-1.5">
                {#if ['pending', 'needs_information'].includes(req.status)}
                    <button
                        type="button"
                        onclick={() => startEditRequest(req)}
                        class="rounded-[8px] bg-[#E6F4EA] px-3 py-1 text-[12px] font-semibold text-[#168A3E] transition hover:bg-[#D5ECDC]"
                    >
                        {isEditingReq ? 'กำลังแก้ไข' : 'แก้ไข'}
                    </button>
                {/if}
                {#if !['collecting', 'completed', 'cancelled'].includes(req.status)}
                    <button
                        type="button"
                        onclick={() => handleCancelRequest(req.id)}
                        class="rounded-[8px] bg-[#EAECE9] px-3 py-1 text-[12px] font-semibold text-[#374151] transition hover:bg-[#DFE3DE]"
                    >
                        ยกเลิก
                    </button>
                {/if}
                {#if !['collecting', 'completed'].includes(req.status)}
                    <button
                        type="button"
                        onclick={() => handleDeleteRequest(req.id)}
                        class="rounded-[8px] bg-[#FDECEC] px-3 py-1 text-[12px] font-semibold text-[#DC2626] transition hover:bg-[#FAD4D4]"
                    >
                        ลบ
                    </button>
                {/if}
            </div>
        </div>
    </article>
{/snippet}

<div class="min-h-screen bg-[#F8F9FA] text-[14px] text-[#111827]">
    <div class="mx-auto flex max-w-7xl flex-col gap-6 px-5 py-6 sm:px-7">
        <!-- Page Header (Lucid Analytics Style) -->
        <section class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-[26px] leading-tight font-bold tracking-[-0.02em] text-[#111827]">
                    {#if currentTab === 'overview'}
                        ภาพรวมของคุณ
                    {:else if currentTab === 'requests'}
                        คำขอรับขยะของฉัน
                    {:else if currentTab === 'addresses'}
                        ที่อยู่ของฉัน
                    {:else}
                        การแจ้งเตือน
                    {/if}
                </h1>
                <p class="mt-1 text-[13px] text-[#6B7280]">
                    {#if currentTab === 'overview'}
                        สรุปสถิติการนัดรับขยะ ปริมาณขยะสะสม และสัดส่วนตามประเภทขยะแบบเรียลไทม์
                    {:else if currentTab === 'requests'}
                        แจ้งนัดรับขยะใหม่และติดตามสถานะรายการคำขอของคุณ
                    {:else if currentTab === 'addresses'}
                        จัดการสถานที่และที่อยู่สำหรับให้รถเข้ามารับขยะ
                    {:else}
                        ติดตามข่าวสารและการอัปเดตสถานะคำขอรับขยะของคุณ
                    {/if}
                </p>
            </div>

            {#if currentTab === 'overview'}
                <div class="flex flex-wrap items-center gap-2.5">
                    <button
                        type="button"
                        onclick={() => router.get('/user/dashboard?tab=addresses')}
                        class="inline-flex items-center gap-2 rounded-[10px] bg-[#EAECE9] px-4 py-2 text-[13px] font-semibold text-[#1F2937] transition hover:bg-[#DFE3DE]"
                    >
                        <MapPin class="size-4 text-[#374151]" />
                        <span>จัดการที่อยู่</span>
                    </button>
                    <button
                        type="button"
                        onclick={() => router.get('/user/dashboard?tab=requests')}
                        class="inline-flex items-center gap-2 rounded-[10px] bg-[#168A3E] px-4 py-2 text-[13px] font-semibold text-white shadow-[0_2px_8px_rgba(22,138,62,0.25)] transition hover:bg-[#127333]"
                    >
                        <Plus class="size-4" />
                        <span>แจ้งนัดรับขยะ</span>
                    </button>
                </div>
            {/if}
        </section>

        <!-- Feedback Banner -->
        {#if feedbackMessage}
            <div
                class="flex items-center justify-between gap-3 rounded-[12px] px-4 py-3 text-[13px] font-medium {feedbackMessage.type === 'success'
                    ? 'border border-[#168A3E]/20 bg-[#EAF6EE] text-[#14532D]'
                    : 'border border-[#DC2626]/20 bg-[#FDECEC] text-[#DC2626]'}"
            >
                <span>{feedbackMessage.text}</span>
                <button
                    type="button"
                    onclick={() => (feedbackMessage = null)}
                    class="rounded-[8px] px-2.5 py-1 text-[12px] font-semibold hover:bg-black/5"
                >
                    ปิด
                </button>
            </div>
        {/if}

        <!-- ======================================================= -->
        <!-- TAB 0: แดชบอร์ด (4 KPI + Bar Chart + Category Breakdown) -->
        <!-- ======================================================= -->
        {#if currentTab === 'overview'}
            <!-- 4-Column Floating White KPI Cards (Exact Lucid Analytics Pattern) -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <!-- KPI 1: Total Requests -->
                <button
                    type="button"
                    onclick={() => toggleFilter('')}
                    class="rounded-[16px] border border-[#ECEEEB] bg-white p-5 text-left shadow-[0_2px_12px_rgba(16,24,40,0.04)] transition-all duration-200 hover:-translate-y-[1px] hover:shadow-[0_6px_20px_rgba(16,24,40,0.07)]"
                >
                    <div class="flex items-center justify-between">
                        <span class="flex size-9 items-center justify-center rounded-[10px] bg-[#E6F4EA] text-[#168A3E]">
                            <Zap class="size-4" />
                        </span>
                        <span class="rounded-full bg-[#E6F4EA] px-2.5 py-0.5 text-[11px] font-semibold text-[#168A3E]">
                            ทั้งหมด
                        </span>
                    </div>
                    <p class="mt-4 text-[12px] font-medium text-[#6B7280]">คำขอรับขยะทั้งหมด</p>
                    <p class="mt-1 font-mono text-[26px] leading-tight font-bold tracking-tight text-[#111827]">
                        {userStats.total_requests}
                    </p>
                </button>

                <!-- KPI 2: Total Weight -->
                <button
                    type="button"
                    onclick={() => toggleFilter('completed')}
                    class="rounded-[16px] border border-[#ECEEEB] bg-white p-5 text-left shadow-[0_2px_12px_rgba(16,24,40,0.04)] transition-all duration-200 hover:-translate-y-[1px] hover:shadow-[0_6px_20px_rgba(16,24,40,0.07)]"
                >
                    <div class="flex items-center justify-between">
                        <span class="flex size-9 items-center justify-center rounded-[10px] bg-[#E6F4EA] text-[#168A3E]">
                            <Scale class="size-4" />
                        </span>
                        <span class="rounded-full bg-[#E6F4EA] px-2.5 py-0.5 font-mono text-[11px] font-semibold text-[#168A3E]">
                            {completionRate}%
                        </span>
                    </div>
                    <p class="mt-4 text-[12px] font-medium text-[#6B7280]">น้ำหนักขยะจัดเก็บสะสม</p>
                    <p class="mt-1 font-mono text-[26px] leading-tight font-bold tracking-tight text-[#111827]">
                        {userStats.total_collected_weight_kg}
                        <span class="text-[14px] font-semibold text-[#6B7280]">กก.</span>
                    </p>
                </button>

                <!-- KPI 3: Pending Requests -->
                <button
                    type="button"
                    onclick={() => toggleFilter('pending')}
                    class="rounded-[16px] border border-[#ECEEEB] bg-white p-5 text-left shadow-[0_2px_12px_rgba(16,24,40,0.04)] transition-all duration-200 hover:-translate-y-[1px] hover:shadow-[0_6px_20px_rgba(16,24,40,0.07)]"
                >
                    <div class="flex items-center justify-between">
                        <span class="flex size-9 items-center justify-center rounded-[10px] bg-[#FDECEC] text-[#DC2626]">
                            <Clock class="size-4" />
                        </span>
                        <span class="rounded-full bg-[#FDECEC] px-2.5 py-0.5 text-[11px] font-semibold text-[#DC2626]">
                            รอตรวจ
                        </span>
                    </div>
                    <p class="mt-4 text-[12px] font-medium text-[#6B7280]">รายการรอตรวจสอบ</p>
                    <p class="mt-1 font-mono text-[26px] leading-tight font-bold tracking-tight text-[#111827]">
                        {userStats.pending_requests}
                    </p>
                </button>

                <!-- KPI 4: Active / Unread -->
                <button
                    type="button"
                    onclick={() => toggleFilter('active')}
                    class="rounded-[16px] border border-[#ECEEEB] bg-white p-5 text-left shadow-[0_2px_12px_rgba(16,24,40,0.04)] transition-all duration-200 hover:-translate-y-[1px] hover:shadow-[0_6px_20px_rgba(16,24,40,0.07)]"
                >
                    <div class="flex items-center justify-between">
                        <span
                            class="flex size-9 items-center justify-center rounded-[10px] {unreadCount > 0
                                ? 'bg-[#FDECEC] text-[#DC2626]'
                                : 'bg-[#E6F4EA] text-[#168A3E]'}"
                        >
                            <Activity class="size-4" />
                        </span>
                        <span
                            class="rounded-full px-2.5 py-0.5 font-mono text-[11px] font-semibold {unreadCount > 0
                                ? 'bg-[#FDECEC] text-[#DC2626]'
                                : 'bg-[#E6F4EA] text-[#168A3E]'}"
                        >
                            {unreadCount > 0 ? `${unreadCount} แจ้งเตือน` : 'ปกติ'}
                        </span>
                    </div>
                    <p class="mt-4 text-[12px] font-medium text-[#6B7280]">กำลังดำเนินการ</p>
                    <p class="mt-1 font-mono text-[26px] leading-tight font-bold tracking-tight text-[#111827]">
                        {userStats.active_requests}
                        <span class="text-[14px] font-medium text-[#6B7280]">งาน</span>
                    </p>
                </button>
            </section>

            <!-- 12-Col Analytics Row: 8-Col Rounded Bar Chart + 4-Col Category Breakdown & Insight -->
            <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <!-- 8 Columns: Rounded Vertical Bar Chart ("Revenue Growth" Style) -->
                <div class="rounded-[16px] border border-[#ECEEEB] bg-white p-6 shadow-[0_2px_12px_rgba(16,24,40,0.04)] lg:col-span-8">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-[17px] font-bold tracking-tight text-[#111827]">
                                สถิติการแจ้งรับขยะรายเดือน
                            </h2>
                            <p class="mt-0.5 text-[12px] text-[#6B7280]">
                                {chartMetric === 'requests'
                                    ? 'จำนวนคำขอรับขยะย้อนหลัง 12 เดือนของคุณ'
                                    : 'ปริมาณขยะรวมย้อนหลัง 12 เดือน (กิโลกรัม)'}
                            </p>
                        </div>

                        <!-- Segmented Control ("Yearly | Monthly" Style) -->
                        <div class="inline-flex rounded-[10px] bg-[#F2F4F2] p-1">
                            <button
                                type="button"
                                onclick={() => (chartMetric = 'requests')}
                                class="rounded-[8px] px-3 py-1 text-[12px] font-semibold transition {chartMetric === 'requests'
                                    ? 'bg-white text-[#111827] shadow-[0_1px_2px_rgba(16,24,40,0.08)]'
                                    : 'text-[#6B7280] hover:text-[#111827]'}"
                            >
                                จำนวนคำขอ
                            </button>
                            <button
                                type="button"
                                onclick={() => (chartMetric = 'weight')}
                                class="rounded-[8px] px-3 py-1 text-[12px] font-semibold transition {chartMetric === 'weight'
                                    ? 'bg-white text-[#111827] shadow-[0_1px_2px_rgba(16,24,40,0.08)]'
                                    : 'text-[#6B7280] hover:text-[#111827]'}"
                            >
                                น้ำหนัก (กก.)
                            </button>
                        </div>
                    </div>

                    <!-- Rounded Bar Chart -->
                    <div class="mt-8 flex h-56 items-end justify-between gap-2 sm:gap-3">
                        {#each barChartData.bars as bar}
                            {@const isHighlighted = selectedMonthIdx === bar.index || (selectedMonthIdx === null && bar.isPeak)}
                            <button
                                type="button"
                                onmouseenter={() => (selectedMonthIdx = bar.index)}
                                onmouseleave={() => (selectedMonthIdx = null)}
                                onclick={() => (selectedMonthIdx = selectedMonthIdx === bar.index ? null : bar.index)}
                                class="group flex h-full flex-1 flex-col items-center justify-end gap-2 focus:outline-none"
                                aria-label="เดือน {bar.label}: {bar.value}"
                            >
                                <span
                                    class="font-mono text-[11px] font-semibold transition-opacity {isHighlighted || bar.value > 0
                                        ? isHighlighted
                                            ? 'text-[#168A3E] opacity-100'
                                            : 'text-[#6B7280] opacity-75 group-hover:opacity-100'
                                        : 'opacity-0'}"
                                >
                                    {bar.value}
                                </span>
                                <div class="flex h-44 w-full items-end">
                                    <div
                                        class="w-full rounded-t-[8px] transition-all duration-300 {isHighlighted
                                            ? 'bg-gradient-to-b from-[#1CA34A] to-[#117A34] shadow-[0_4px_12px_rgba(22,138,62,0.28)]'
                                            : bar.value > 0
                                              ? 'bg-[#C8E2CF] group-hover:bg-[#A6D3B3]'
                                              : 'bg-[#EEF3EF] group-hover:bg-[#DCEBE0]'}"
                                        style:height={`${bar.heightPct}%`}
                                    ></div>
                                </div>
                                <span
                                    class="text-[11px] font-medium transition-colors {isHighlighted
                                        ? 'font-bold text-[#168A3E]'
                                        : 'text-[#8A9490] group-hover:text-[#111827]'}"
                                >
                                    {bar.label}
                                </span>
                            </button>
                        {/each}
                    </div>

                    <!-- Clean Readout Footer -->
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-2 rounded-[10px] bg-[#F6F7F5] px-4 py-2.5 text-[12px]">
                        {#if activeBar}
                            <span class="text-[#525A56]">
                                เดือน <strong class="font-semibold text-[#111827]">{activeBar.label}</strong>
                            </span>
                            <div class="flex items-center gap-4 font-mono">
                                <span class="font-semibold text-[#168A3E]">{activeBar.total_requests} คำขอ</span>
                                <span class="font-semibold text-[#111827]">{activeBar.weight_kg} กก.</span>
                            </div>
                        {:else}
                            <span class="text-[#6B7280]">ชี้หรือแตะที่แท่งกราฟเพื่อดูสถิติของแต่ละเดือน</span>
                            <span class="font-mono font-semibold text-[#168A3E]">
                                จัดเก็บจริงสะสม {userStats.total_collected_weight_kg} กก.
                            </span>
                        {/if}
                    </div>
                </div>

                <!-- 4 Columns: Category Breakdown + Mint Insight Box ("Acquisition Sources" Style) -->
                <div class="flex flex-col justify-between rounded-[16px] border border-[#ECEEEB] bg-white p-6 shadow-[0_2px_12px_rgba(16,24,40,0.04)] lg:col-span-4">
                    <div>
                        <h2 class="text-[17px] font-bold tracking-tight text-[#111827]">
                            สัดส่วนตามประเภทขยะ
                        </h2>
                        <p class="mt-0.5 text-[12px] text-[#6B7280]">ประเภทขยะที่คุณแจ้งรับบ่อยที่สุด</p>

                        <div class="mt-5 space-y-4">
                            {#if categoryBreakdown.length === 0}
                                <div class="rounded-[12px] bg-[#F6F7F5] p-5 text-center text-[12px] text-[#6B7280]">
                                    ยังไม่มีข้อมูลคำขอรับขยะ
                                </div>
                            {:else}
                                {#each categoryBreakdown as cat}
                                    <div>
                                        <div class="mb-1.5 flex items-center justify-between text-[13px]">
                                            <span class="font-semibold text-[#111827]">{cat.name}</span>
                                            <span class="font-mono text-[12px] font-medium text-[#6B7280]">
                                                {cat.percent}%
                                            </span>
                                        </div>
                                        <div class="h-1.5 overflow-hidden rounded-full bg-[#ECEEEB]">
                                            <div
                                                class="h-full rounded-full transition-all duration-300 {cat.barColor}"
                                                style:width={`${cat.percent}%`}
                                            ></div>
                                        </div>
                                    </div>
                                {/each}
                            {/if}
                        </div>
                    </div>

                    <!-- Mint Green Insight / Alert Box (Exact Lucid Analytics Bottom Card) -->
                    <div class="mt-6 space-y-2.5">
                        {#if urgentRequests.some((r) => r.status === 'needs_information')}
                            {@const infoReq = urgentRequests.find((r) => r.status === 'needs_information')}
                            <div class="rounded-[12px] bg-[#FDECEC] p-3.5 text-[12px] text-[#991B1B]">
                                <div class="flex items-start gap-2">
                                    <AlertTriangle class="mt-0.5 size-4 shrink-0 text-[#DC2626]" />
                                    <div class="min-w-0">
                                        <p class="font-semibold text-[#DC2626]">มีคำขอที่ต้องส่งข้อมูลเพิ่มเติม</p>
                                        <p class="mt-0.5 line-clamp-2 text-[#7F1D1D]">
                                            {infoReq.information_request_note || infoReq.request_no}
                                        </p>
                                        <button
                                            type="button"
                                            onclick={() => startEditRequest(infoReq)}
                                            class="mt-2 rounded-[8px] bg-[#DC2626] px-3 py-1 text-[11px] font-semibold text-white hover:bg-[#B91C1C]"
                                        >
                                            แก้ไขคำขอทันที
                                        </button>
                                    </div>
                                </div>
                            </div>
                        {:else}
                            <div class="rounded-[12px] bg-[#EAF6EE] p-3.5 text-[12px] leading-relaxed text-[#14532D]">
                                <div class="flex items-start gap-2.5">
                                    <Sparkles class="mt-0.5 size-4 shrink-0 text-[#168A3E]" />
                                    <div>
                                        <p class="font-semibold text-[#14532D]">
                                            สรุปสถานะของคุณ:
                                            <span class="font-normal">
                                                จัดเก็บเสร็จสิ้นแล้ว {userStats.completed_requests} รายการ
                                                รวม {userStats.total_collected_weight_kg} กก.
                                                {#if unreadCount > 0}
                                                    และมีการแจ้งเตือนใหม่ {unreadCount} ข้อความ
                                                {/if}
                                            </span>
                                        </p>
                                        {#if unreadCount > 0}
                                            <button
                                                type="button"
                                                onclick={() => router.get('/user/dashboard?tab=notifications')}
                                                class="mt-1.5 text-[11px] font-semibold text-[#168A3E] hover:underline"
                                            >
                                                ดูการแจ้งเตือนทั้งหมด →
                                            </button>
                                        {/if}
                                    </div>
                                </div>
                            </div>
                        {/if}
                    </div>
                </div>
            </section>
        {/if}

        <!-- ======================================================= -->
        <!-- TAB 1: คำขอรับขยะของฉัน (ฟอร์มแจ้งนัดรับ + การ์ดคำขอ)     -->
        <!-- ======================================================= -->
        {#if currentTab === 'requests'}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left Column: Pickup Request Form -->
                <div class="lg:col-span-5">
                    <div class="sticky top-20 rounded-[16px] border border-[#ECEEEB] bg-white p-6 shadow-[0_2px_12px_rgba(16,24,40,0.04)]">
                        <div class="flex items-center justify-between border-b border-[#F2F4F2] pb-4">
                            <div>
                                <h2 class="text-[17px] font-bold text-[#111827]">
                                    {editingRequestId ? `แก้ไขคำขอ #${editingRequestId}` : 'แจ้งนัดรับขยะ'}
                                </h2>
                                <p class="mt-0.5 text-[12px] text-[#6B7280]">กรอกข้อมูลด้านล่างเพื่อเรียกรถเข้ามารับขยะ</p>
                            </div>
                            {#if editingRequestId}
                                <button
                                    type="button"
                                    onclick={cancelEditRequest}
                                    class="rounded-[8px] bg-[#EAECE9] px-3 py-1 text-[12px] font-semibold text-[#374151] hover:bg-[#DFE3DE]"
                                >
                                    ยกเลิก
                                </button>
                            {/if}
                        </div>

                        <form onsubmit={handleSaveRequest} class="mt-5 space-y-4">
                            <!-- 1. Category -->
                            <div>
                                <span class="mb-2 block text-[12px] font-semibold text-[#374151]">
                                    1. ประเภทขยะ <span class="text-[#DC2626]">*</span>
                                </span>
                                <div class="flex flex-wrap gap-2">
                                    {#each categories as cat}
                                        {@const isSelected = requestForm.category_id === String(cat.id)}
                                        <button
                                            type="button"
                                            onclick={() => (requestForm.category_id = String(cat.id))}
                                            class="rounded-[10px] border px-3 py-1.5 text-[12px] font-semibold transition {isSelected
                                                ? 'border-[#168A3E] bg-[#E6F4EA] text-[#168A3E]'
                                                : 'border-[#ECEEEB] bg-[#F8F9FA] text-[#525A56] hover:border-[#168A3E]/40 hover:bg-white'}"
                                        >
                                            {cat.name}
                                        </button>
                                    {/each}
                                </div>
                            </div>

                            <!-- 2. Quantity -->
                            <div>
                                <div class="mb-1.5 flex items-center justify-between">
                                    <label for="req-qty" class="text-[12px] font-semibold text-[#374151]">
                                        2. ปริมาณโดยประมาณ
                                    </label>
                                    <div class="flex gap-1.5">
                                        {#each ['5', '10', '20'] as q}
                                            <button
                                                type="button"
                                                onclick={() => setQuickQty(q)}
                                                class="rounded-[8px] px-2.5 py-0.5 font-mono text-[11px] font-semibold transition {String(requestForm.estimated_quantity) === q
                                                    ? 'bg-[#168A3E] text-white'
                                                    : 'bg-[#F2F4F2] text-[#525A56] hover:bg-[#E5E9E5]'}"
                                            >
                                                {q} กก.
                                            </button>
                                        {/each}
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onclick={() => stepQty(-1)}
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] border border-[#ECEEEB] bg-[#F8F9FA] font-mono text-base font-semibold text-[#111827] transition hover:bg-[#EAECE9]"
                                        aria-label="ลดปริมาณ"
                                    >
                                        −
                                    </button>
                                    <input
                                        id="req-qty"
                                        type="number"
                                        step="0.5"
                                        bind:value={requestForm.estimated_quantity}
                                        placeholder="5"
                                        class="h-10 w-full rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-3 text-center font-mono text-[14px] font-bold text-[#111827] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                    />
                                    <button
                                        type="button"
                                        onclick={() => stepQty(1)}
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] border border-[#ECEEEB] bg-[#F8F9FA] font-mono text-base font-semibold text-[#111827] transition hover:bg-[#EAECE9]"
                                        aria-label="เพิ่มปริมาณ"
                                    >
                                        +
                                    </button>
                                    <input
                                        type="text"
                                        aria-label="หน่วยนับ"
                                        bind:value={requestForm.quantity_unit}
                                        placeholder="กก."
                                        class="h-10 w-20 shrink-0 rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-2 text-center text-[13px] text-[#111827] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>

                            <!-- 3. Address -->
                            <div>
                                <div class="mb-1.5 flex items-center justify-between">
                                    <label for="req-address" class="text-[12px] font-semibold text-[#374151]">
                                        3. สถานที่รับขยะ <span class="text-[#DC2626]">*</span>
                                    </label>
                                    <button
                                        type="button"
                                        onclick={() => router.get('/user/dashboard?tab=addresses')}
                                        class="text-[12px] font-semibold text-[#168A3E] hover:underline"
                                    >
                                        + เพิ่มที่อยู่
                                    </button>
                                </div>
                                <select
                                    id="req-address"
                                    bind:value={requestForm.address_id}
                                    required
                                    class="h-10 w-full rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-3 text-[13px] text-[#111827] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                >
                                    {#if addresses.length === 0}
                                        <option value="">-- กรุณาเพิ่มที่อยู่ก่อน --</option>
                                    {/if}
                                    {#each addresses as addr}
                                        <option value={String(addr.id)}>
                                            [{addr.label || 'ที่อยู่'}] {addr.address_line}
                                        </option>
                                    {/each}
                                </select>
                            </div>

                            <!-- 4. Date & Time -->
                            <div>
                                <label for="req-date" class="mb-1.5 block text-[12px] font-semibold text-[#374151]">
                                    4. วันที่และช่วงเวลานัดรับ
                                </label>
                                <input
                                    id="req-date"
                                    type="date"
                                    bind:value={requestForm.preferred_pickup_date}
                                    onclick={(e) => (e.currentTarget as HTMLInputElement).showPicker?.()}
                                    class="h-10 w-full cursor-pointer rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-3 font-mono text-[13px] text-[#111827] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                />
                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        onclick={() => setQuickTime('09:00', '12:00')}
                                        class="rounded-[10px] border py-2 text-[12px] font-semibold transition {requestForm.preferred_time_start === '09:00' && requestForm.preferred_time_end === '12:00'
                                            ? 'border-[#168A3E] bg-[#E6F4EA] text-[#168A3E]'
                                            : 'border-[#ECEEEB] bg-[#F8F9FA] text-[#525A56] hover:bg-white'}"
                                    >
                                        ช่วงเช้า (09:00–12:00)
                                    </button>
                                    <button
                                        type="button"
                                        onclick={() => setQuickTime('13:00', '17:00')}
                                        class="rounded-[10px] border py-2 text-[12px] font-semibold transition {requestForm.preferred_time_start === '13:00' && requestForm.preferred_time_end === '17:00'
                                            ? 'border-[#168A3E] bg-[#E6F4EA] text-[#168A3E]'
                                            : 'border-[#ECEEEB] bg-[#F8F9FA] text-[#525A56] hover:bg-white'}"
                                    >
                                        ช่วงบ่าย (13:00–17:00)
                                    </button>
                                </div>
                            </div>

                            <!-- 5. Description -->
                            <div>
                                <label for="req-desc" class="mb-1.5 block text-[12px] font-semibold text-[#374151]">
                                    5. รายละเอียดเพิ่มเติม (ไม่บังคับ)
                                </label>
                                <textarea
                                    id="req-desc"
                                    rows="2"
                                    bind:value={requestForm.description}
                                    placeholder="เช่น วางถุงขยะไว้หน้าประตูรั้ว..."
                                    class="w-full rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-3 py-2 text-[13px] text-[#111827] placeholder:text-[#9CA3AF] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                ></textarea>
                            </div>

                            <button
                                type="submit"
                                disabled={loading || addresses.length === 0}
                                class="h-10 w-full rounded-[10px] bg-[#168A3E] text-[13px] font-semibold text-white shadow-[0_2px_8px_rgba(22,138,62,0.25)] transition hover:bg-[#127333] disabled:opacity-40"
                            >
                                {#if loading}
                                    กำลังบันทึก...
                                {:else}
                                    {editingRequestId ? 'บันทึกการแก้ไข' : 'ส่งคำขอรับขยะ'}
                                {/if}
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Right Column: Request Cards -->
                <div class="space-y-4 lg:col-span-7">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-[17px] font-bold text-[#111827]">
                            รายการคำขอของฉัน
                            <span class="ml-1 font-mono text-[14px] font-normal text-[#6B7280]">({filteredMyRequests.length})</span>
                        </h2>

                        <div class="inline-flex flex-wrap items-center gap-1 rounded-[10px] bg-[#F2F4F2] p-1">
                            {#each [
                                { key: '', label: 'ทั้งหมด' },
                                { key: 'pending', label: 'รอตรวจสอบ' },
                                { key: 'active', label: 'กำลังดำเนินการ' },
                                { key: 'completed', label: 'เสร็จสิ้น' },
                            ] as f}
                                <button
                                    type="button"
                                    onclick={() => toggleFilter(f.key)}
                                    class="rounded-[8px] px-3 py-1 text-[12px] font-semibold transition {statusFilter === f.key
                                        ? 'bg-white text-[#168A3E] shadow-[0_1px_2px_rgba(16,24,40,0.08)]'
                                        : 'text-[#6B7280] hover:text-[#111827]'}"
                                >
                                    {f.label}
                                </button>
                            {/each}
                        </div>
                    </div>

                    {#if filteredMyRequests.length === 0}
                        <div class="rounded-[16px] border border-dashed border-[#D5DBD7] bg-white p-12 text-center">
                            <p class="text-[14px] font-semibold text-[#374151]">ยังไม่มีรายการคำขอในหมวดนี้</p>
                            <p class="mt-1 text-[12px] text-[#6B7280]">สร้างคำขอรับขยะใหม่ได้จากแบบฟอร์มด้านซ้าย</p>
                        </div>
                    {:else}
                        <div class="grid items-start gap-4 sm:grid-cols-2">
                            {#each filteredMyRequests as req (req.id)}
                                {@render requestCard(req)}
                            {/each}
                        </div>
                    {/if}
                </div>
            </div>
        {/if}

        <!-- ======================================================= -->
        <!-- TAB 2: ที่อยู่ของฉัน                                     -->
        <!-- ======================================================= -->
        {#if currentTab === 'addresses'}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <div class="rounded-[16px] border border-[#ECEEEB] bg-white p-6 shadow-[0_2px_12px_rgba(16,24,40,0.04)]">
                        <div class="flex items-center justify-between border-b border-[#F2F4F2] pb-4">
                            <h2 class="text-[17px] font-bold text-[#111827]">
                                {editingAddressId ? 'แก้ไขที่อยู่' : 'เพิ่มที่อยู่ใหม่'}
                            </h2>
                            {#if editingAddressId}
                                <button
                                    type="button"
                                    onclick={cancelEditAddress}
                                    class="rounded-[8px] bg-[#EAECE9] px-3 py-1 text-[12px] font-semibold text-[#374151] hover:bg-[#DFE3DE]"
                                >
                                    ยกเลิก
                                </button>
                            {/if}
                        </div>

                        <form onsubmit={handleSaveAddress} class="mt-4 space-y-4">
                            <div>
                                <label for="addr-label" class="mb-1.5 block text-[12px] font-semibold text-[#374151]">
                                    ชื่อสถานที่ <span class="text-[#DC2626]">*</span>
                                </label>
                                <div class="mb-2 flex flex-wrap gap-1.5">
                                    {#each ['บ้านพัก', 'คอนโด', 'ร้านค้า', 'สำนักงาน'] as tag}
                                        <button
                                            type="button"
                                            onclick={() => (addressForm.label = tag)}
                                            class="rounded-[8px] border px-2.5 py-1 text-[12px] font-semibold transition {addressForm.label === tag
                                                ? 'border-[#168A3E] bg-[#E6F4EA] text-[#168A3E]'
                                                : 'border-[#ECEEEB] bg-[#F8F9FA] text-[#525A56] hover:bg-white'}"
                                        >
                                            {tag}
                                        </button>
                                    {/each}
                                </div>
                                <input
                                    id="addr-label"
                                    type="text"
                                    bind:value={addressForm.label}
                                    required
                                    placeholder="บ้านพัก / คอนโด"
                                    class="h-10 w-full rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-3 text-[13px] text-[#111827] placeholder:text-[#9CA3AF] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                />
                            </div>

                            <div>
                                <label for="addr-line" class="mb-1.5 block text-[12px] font-semibold text-[#374151]">
                                    บ้านเลขที่ / ถนน / ซอย <span class="text-[#DC2626]">*</span>
                                </label>
                                <input
                                    id="addr-line"
                                    type="text"
                                    bind:value={addressForm.address_line}
                                    required
                                    placeholder="เช่น 123/45 ซอยลาดพร้าว 71"
                                    class="h-10 w-full rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-3 text-[13px] text-[#111827] placeholder:text-[#9CA3AF] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                />
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="addr-sub" class="mb-1 block text-[12px] font-semibold text-[#374151]">แขวง/ตำบล</label>
                                    <input
                                        id="addr-sub"
                                        type="text"
                                        bind:value={addressForm.subdistrict}
                                        class="h-10 w-full rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-3 text-[13px] text-[#111827] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="addr-dist" class="mb-1 block text-[12px] font-semibold text-[#374151]">เขต/อำเภอ</label>
                                    <input
                                        id="addr-dist"
                                        type="text"
                                        bind:value={addressForm.district}
                                        class="h-10 w-full rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-3 text-[13px] text-[#111827] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="addr-prov" class="mb-1 block text-[12px] font-semibold text-[#374151]">จังหวัด</label>
                                    <input
                                        id="addr-prov"
                                        type="text"
                                        bind:value={addressForm.province}
                                        class="h-10 w-full rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-3 text-[13px] text-[#111827] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="addr-zip" class="mb-1 block text-[12px] font-semibold text-[#374151]">รหัสไปรษณีย์</label>
                                    <input
                                        id="addr-zip"
                                        type="text"
                                        bind:value={addressForm.postal_code}
                                        class="h-10 w-full rounded-[10px] border border-[#ECEEEB] bg-[#F6F7F5] px-3 font-mono text-[13px] text-[#111827] focus:border-[#168A3E] focus:bg-white focus:outline-none"
                                    />
                                </div>
                            </div>

                            <label class="flex cursor-pointer items-center gap-2 text-[12px] font-medium text-[#374151]">
                                <input type="checkbox" bind:checked={addressForm.is_default} class="h-4 w-4 rounded accent-[#168A3E]" />
                                <span>ตั้งเป็นที่อยู่หลัก</span>
                            </label>

                            <button
                                type="submit"
                                disabled={loading}
                                class="h-10 w-full rounded-[10px] bg-[#168A3E] text-[13px] font-semibold text-white shadow-[0_2px_8px_rgba(22,138,62,0.25)] transition hover:bg-[#127333] disabled:opacity-40"
                            >
                                {editingAddressId ? 'บันทึกการแก้ไขที่อยู่' : 'บันทึกที่อยู่ใหม่'}
                            </button>
                        </form>
                    </div>
                </div>

                <div class="space-y-4 lg:col-span-7">
                    <h2 class="text-[17px] font-bold text-[#111827]">
                        ที่อยู่ที่บันทึกไว้
                        <span class="ml-1 font-mono text-[14px] font-normal text-[#6B7280]">({addresses.length})</span>
                    </h2>

                    {#if addresses.length === 0}
                        <div class="rounded-[16px] border border-dashed border-[#D5DBD7] bg-white py-12 text-center text-[13px] text-[#6B7280]">
                            ยังไม่มีที่อยู่ที่บันทึกไว้
                        </div>
                    {:else}
                        <div class="grid gap-4 sm:grid-cols-2">
                            {#each addresses as addr (addr.id)}
                                {@const isEditingAddr = editingAddressId === addr.id}
                                <article
                                    class="flex flex-col justify-between rounded-[16px] border bg-white p-5 shadow-[0_2px_12px_rgba(16,24,40,0.04)] transition-all duration-200 hover:-translate-y-[1px] hover:shadow-[0_6px_20px_rgba(16,24,40,0.07)] {isEditingAddr
                                        ? 'border-[#168A3E] ring-2 ring-[#168A3E]/15'
                                        : 'border-[#ECEEEB]'}"
                                >
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-[15px] font-bold text-[#111827]">{addr.label || 'ที่อยู่'}</span>
                                            {#if addr.is_default}
                                                <span class="rounded-full bg-[#E6F4EA] px-2.5 py-0.5 text-[11px] font-semibold text-[#168A3E]">
                                                    ที่อยู่หลัก
                                                </span>
                                            {/if}
                                        </div>
                                        <p class="mt-2 text-[12px] leading-relaxed text-[#525A56]">
                                            {addr.address_line} {addr.subdistrict || ''} {addr.district || ''} {addr.province || ''} {addr.postal_code || ''}
                                        </p>
                                    </div>

                                    <div class="mt-4 flex items-center justify-end gap-2 border-t border-[#F2F4F2] pt-3">
                                        <button
                                            type="button"
                                            onclick={() => startEditAddress(addr)}
                                            class="rounded-[8px] bg-[#E6F4EA] px-3 py-1 text-[12px] font-semibold text-[#168A3E] transition hover:bg-[#D5ECDC]"
                                        >
                                            แก้ไข
                                        </button>
                                        <button
                                            type="button"
                                            onclick={() => handleDeleteAddress(addr.id)}
                                            class="rounded-[8px] bg-[#FDECEC] px-3 py-1 text-[12px] font-semibold text-[#DC2626] transition hover:bg-[#FAD4D4]"
                                        >
                                            ลบ
                                        </button>
                                    </div>
                                </article>
                            {/each}
                        </div>
                    {/if}
                </div>
            </div>
        {/if}

        <!-- ======================================================= -->
        <!-- TAB 3: การแจ้งเตือน                                      -->
        <!-- ======================================================= -->
        {#if currentTab === 'notifications'}
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-[17px] font-bold text-[#111827]">การแจ้งเตือนทั้งหมด</h2>
                        <p class="mt-0.5 font-mono text-[12px] text-[#6B7280]">ยังไม่ได้อ่าน {unreadCount} รายการ</p>
                    </div>
                    {#if unreadCount > 0}
                        <button
                            type="button"
                            onclick={handleMarkAllRead}
                            class="rounded-[10px] bg-[#168A3E] px-4 py-2 text-[12px] font-semibold text-white shadow-[0_2px_8px_rgba(22,138,62,0.22)] transition hover:bg-[#127333]"
                        >
                            อ่านทั้งหมด
                        </button>
                    {/if}
                </div>

                {#if notifications.length === 0}
                    <div class="rounded-[16px] border border-dashed border-[#D5DBD7] bg-white py-12 text-center text-[13px] text-[#6B7280]">
                        ยังไม่มีข้อความแจ้งเตือน
                    </div>
                {:else}
                    <div class="grid gap-4 md:grid-cols-2">
                        {#each notifications as noti (noti.id)}
                            <article
                                class="flex flex-col justify-between rounded-[16px] border bg-white p-5 shadow-[0_2px_12px_rgba(16,24,40,0.04)] transition-all duration-200 hover:-translate-y-[1px] hover:shadow-[0_6px_20px_rgba(16,24,40,0.07)] {!noti.is_read
                                    ? 'border-[#168A3E]/35'
                                    : 'border-[#ECEEEB]'}"
                            >
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            {#if !noti.is_read}
                                                <span class="h-2 w-2 shrink-0 rounded-full bg-[#168A3E]"></span>
                                            {/if}
                                            <h3 class="text-[14px] font-bold text-[#111827]">{noti.title}</h3>
                                        </div>
                                        {#if !noti.is_read}
                                            <span class="shrink-0 rounded-full bg-[#E6F4EA] px-2.5 py-0.5 text-[10px] font-semibold text-[#168A3E]">
                                                ใหม่
                                            </span>
                                        {/if}
                                    </div>
                                    <p class="mt-2 text-[13px] leading-relaxed text-[#525A56]">{noti.message}</p>
                                </div>

                                <div class="mt-4 flex items-center justify-between gap-2 border-t border-[#F2F4F2] pt-3">
                                    <span class="font-mono text-[11px] text-[#8A9490]">
                                        {new Date(noti.sent_at).toLocaleString('th-TH')}
                                    </span>
                                    {#if !noti.is_read}
                                        <button
                                            type="button"
                                            onclick={() => handleMarkRead(noti.id)}
                                            class="shrink-0 rounded-[8px] bg-[#E6F4EA] px-3 py-1 text-[12px] font-semibold text-[#168A3E] transition hover:bg-[#D5ECDC]"
                                        >
                                            อ่านแล้ว
                                        </button>
                                    {:else}
                                        <span class="shrink-0 text-[12px] text-[#8A9490]">อ่านแล้ว</span>
                                    {/if}
                                </div>
                            </article>
                        {/each}
                    </div>
                {/if}
            </div>
        {/if}
    </div>
</div>
