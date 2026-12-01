<?php

namespace App\Http\Controllers\Web;

use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\CollectionRecord;
use App\Models\CollectionTeam;
use App\Models\PickupAssignment;
use App\Models\PickupRequest;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class WastePickupPortalController extends Controller
{
    /**
     * เปลี่ยนเส้นทางโดยบังคับโหลดหน้าใหม่ผ่าน Inertia::location เมื่อเรียกผ่าน XHR ของ Inertia
     * เพื่อให้เปลี่ยนหน้าไปยัง Dashboard หรือหน้า Login ทันทีโดยไม่ต้องกดรีเฟรช
     */
    private function redirectPortal(Request $request, string $url): SymfonyResponse
    {
        if ($request->inertia()) {
            return Inertia::location($url);
        }

        return redirect()->to($url);
    }
    /**
     * หน้าแรกของระบบ: แสดงหน้าเข้าสู่ระบบรวมหน้าเดียว
     */
    public function home(Request $request): Response
    {
        return Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * พาทหลักฝั่ง User (/user): หากยังไม่ล็อกอินในบทบาท Resident ไปที่ /login หากล็อกอินแล้วไปที่ /user/dashboard
     */
    public function userEntry(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user && $user->role === UserRole::Resident) {
            return redirect()->route('user.dashboard');
        }

        return redirect()->route('login');
    }

    /**
     * พาทหลักฝั่ง Staff (/staff): หากยังไม่ล็อกอินในบทบาท Staff ไปที่ /login หากล็อกอินแล้วไปที่ /staff/dashboard
     */
    public function staffEntry(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user && $user->role === UserRole::Staff) {
            return redirect()->route('staff.dashboard');
        }

        return redirect()->route('login');
    }

    /**
     * พาทหลักฝั่ง Admin (/admin): หากยังไม่ล็อกอินในบทบาท Admin ไปที่ /login หากล็อกอินแล้วไปที่ /admin/dashboard
     */
    public function adminEntry(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user && $user->role === UserRole::Admin) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('login');
    }

    /**
     * ประมวลผลการเข้าสู่ระบบรวมหน้าเดียว และพาไปยังหน้า Dashboard ตามบทบาทของผู้ใช้โดยอัตโนมัติ
     */
    public function authenticate(Request $request): SymfonyResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($validated['email']);

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($identifier)])
            ->orWhere('phone', $identifier)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['อีเมล/เบอร์โทรศัพท์ หรือรหัสผ่านไม่ถูกต้อง'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['บัญชีผู้ใช้งานนี้ถูกระงับการใช้งาน'],
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $targetUrl = match ($user->role) {
            UserRole::Admin => route('admin.dashboard'),
            UserRole::Staff => route('staff.dashboard'),
            default => route('user.dashboard'),
        };

        return $this->redirectPortal($request, $targetUrl);
    }

    /**
     * ออกจากระบบฝั่ง User แล้วกลับไปที่หน้าเข้าสู่ระบบ (/login)
     */
    public function logoutUser(Request $request): SymfonyResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->redirectPortal($request, route('login'));
    }

    /**
     * ออกจากระบบฝั่ง Staff แล้วกลับไปที่หน้าเข้าสู่ระบบ (/login)
     */
    public function logoutStaff(Request $request): SymfonyResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->redirectPortal($request, route('login'));
    }

    /**
     * ออกจากระบบฝั่ง Admin แล้วกลับไปที่หน้าเข้าสู่ระบบ (/login)
     */
    public function logoutAdmin(Request $request): SymfonyResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->redirectPortal($request, route('login'));
    }

    /**
     * แสดงหน้า Dashboard ฝั่งผู้ขอรับบริการ (User / Resident Dashboard) ที่พาท /user/dashboard
     */
    public function userDashboard(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->role === UserRole::Admin) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->role === UserRole::Staff) {
            return redirect()->route('staff.dashboard');
        }

        $demoUsers = User::query()
            ->where('role', UserRole::Resident)
            ->select('id', 'name', 'email', 'phone', 'role')
            ->orderBy('id')
            ->get();

        $categories = WasteCategory::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        $myRequests = $user->pickupRequests()
            ->with([
                'address',
                'category',
                'images',
                'assignments.team',
                'collectionRecord.recordedBy:id,name',
                'statusLogs' => fn ($q) => $q->with('changedBy:id,name,role')->orderBy('created_at')->orderBy('id'),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $notifications = $user->pickupNotifications()
            ->with('pickupRequest:id,request_no,status')
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $completedWeightKg = CollectionRecord::query()
            ->whereIn('pickup_request_id', $myRequests->pluck('id'))
            ->sum('collected_weight_kg');

        $userStats = [
            'total_requests' => $myRequests->count(),
            'pending_requests' => $myRequests->whereIn('status', [
                RequestStatus::Pending,
                RequestStatus::NeedsInformation,
            ])->count(),
            'active_requests' => $myRequests->whereIn('status', [
                RequestStatus::Approved,
                RequestStatus::Scheduled,
                RequestStatus::Assigned,
                RequestStatus::Collecting,
            ])->count(),
            'completed_requests' => $myRequests->where('status', RequestStatus::Completed)->count(),
            'cancelled_requests' => $myRequests->where('status', RequestStatus::Cancelled)->count(),
            'total_collected_weight_kg' => round((float) $completedWeightKg, 2),
        ];

        return Inertia::render('user/Dashboard', [
            'activeTab' => $request->query('tab', 'overview'),
            'demoUsers' => $demoUsers,
            'categories' => $categories,
            'addresses' => $addresses,
            'myRequests' => $myRequests,
            'notifications' => $notifications,
            'unreadCount' => $user->pickupNotifications()->where('is_read', false)->count(),
            'userStats' => $userStats,
        ]);
    }

    /**
     * แสดงหน้า Dashboard ฝั่งแอดมินและทีมเก็บขยะ (Admin & Staff Dashboard) ที่พาท /admin/dashboard
     */
    public function adminDashboard(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->role === UserRole::Resident) {
            return redirect()->route('user.dashboard');
        }

        $defaultTab = $user->role === UserRole::Staff ? 'staff' : 'overview';
        // Each admin task has its own URL. Keep the query string as a backward-compatible
        // override for existing bookmarks, but prefer the section supplied by the route.
        $activeTab = $request->query('tab', $request->route('tab', $defaultTab));

        $demoUsers = User::query()
            ->select('id', 'name', 'email', 'phone', 'role')
            ->orderBy('id')
            ->get();

        $categories = WasteCategory::query()
            ->orderBy('id')
            ->get();

        $statusCounts = PickupRequest::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summaryByStatus = [];
        foreach (RequestStatus::cases() as $statusCase) {
            $summaryByStatus[$statusCase->value] = (int) ($statusCounts[$statusCase->value] ?? 0);
        }

        $byCategory = PickupRequest::query()
            ->join('waste_categories', 'pickup_requests.category_id', '=', 'waste_categories.id')
            ->leftJoin('collection_records', 'pickup_requests.id', '=', 'collection_records.pickup_request_id')
            ->selectRaw('
                waste_categories.id,
                waste_categories.name,
                waste_categories.condition,
                waste_categories.requires_special_handling,
                count(pickup_requests.id) as total_requests,
                sum(case when pickup_requests.status = "completed" then 1 else 0 end) as completed_requests,
                coalesce(sum(collection_records.collected_weight_kg), 0) as total_weight_kg
            ')
            ->groupBy(
                'waste_categories.id',
                'waste_categories.name',
                'waste_categories.condition',
                'waste_categories.requires_special_handling'
            )
            ->get();

        $allRequests = PickupRequest::query()
            ->with([
                'requester:id,name,phone,email',
                'address',
                'category',
                'images',
                'assignments.team',
                'collectionRecord.recordedBy:id,name',
                'statusLogs' => fn ($q) => $q->with('changedBy:id,name,role')->orderBy('created_at')->orderBy('id'),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $teams = CollectionTeam::query()
            ->with(['members:id,name,phone,email,role'])
            ->withCount([
                'assignments as total_assigned',
                'assignments as completed_assignments_count' => fn ($q) => $q->whereNotNull('completed_at'),
            ])
            ->orderBy('id')
            ->get();

        $staffQuery = PickupAssignment::query()
            ->with([
                'team',
                'assignedBy:id,name',
                'pickupRequest.requester:id,name,phone,email',
                'pickupRequest.address',
                'pickupRequest.category',
                'pickupRequest.images',
                'pickupRequest.collectionRecord.recordedBy:id,name',
                'pickupRequest.statusLogs' => fn ($q) => $q->with('changedBy:id,name,role')->orderBy('created_at')->orderBy('id'),
            ])
            ->orderByDesc('assigned_at')
            ->orderByDesc('id');

        if ($user->role === UserRole::Staff) {
            $teamIds = $user->teamMemberships()
                ->whereNull('left_at')
                ->pluck('team_id');
            $staffQuery->whereIn('team_id', $teamIds);
        }

        $staffAssignments = $staffQuery->get();

        $notifications = $user->pickupNotifications()
            ->with('pickupRequest:id,request_no,status')
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $allAddresses = Address::query()
            ->with('user:id,name,email,phone')
            ->orderByDesc('id')
            ->get();

        // สร้างข้อมูลกราฟรายเดือน 12 เดือนของปีปัจจุบัน (คำขอทั้งหมด, จัดเก็บสำเร็จ, และน้ำหนักขยะสะสม กก.)
        $currentYear = (int) now()->year;
        $thaiShortMonths = [
            1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
            5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
            9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
        ];

        $monthlyStats = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyStats[$m] = [
                'month' => $m,
                'label' => $thaiShortMonths[$m],
                'total_requests' => 0,
                'completed_requests' => 0,
                'pending_requests' => 0,
                'weight_kg' => 0.0,
            ];
        }

        foreach ($allRequests as $reqItem) {
            $dateRef = $reqItem->preferred_pickup_date ?? $reqItem->created_at;
            if (! $dateRef) {
                continue;
            }
            $monthNum = (int) \Illuminate\Support\Carbon::parse($dateRef)->month;
            if (isset($monthlyStats[$monthNum])) {
                $monthlyStats[$monthNum]['total_requests']++;
                $statusVal = $reqItem->status instanceof RequestStatus ? $reqItem->status->value : (string) $reqItem->status;
                if ($statusVal === RequestStatus::Completed->value) {
                    $monthlyStats[$monthNum]['completed_requests']++;
                }
                if (in_array($statusVal, [RequestStatus::Pending->value, RequestStatus::NeedsInformation->value], true)) {
                    $monthlyStats[$monthNum]['pending_requests']++;
                }
                if ($reqItem->collectionRecord) {
                    $monthlyStats[$monthNum]['weight_kg'] = round(
                        $monthlyStats[$monthNum]['weight_kg'] + (float) $reqItem->collectionRecord->collected_weight_kg,
                        2
                    );
                } elseif ($reqItem->estimated_quantity) {
                    $monthlyStats[$monthNum]['weight_kg'] = round(
                        $monthlyStats[$monthNum]['weight_kg'] + (float) $reqItem->estimated_quantity,
                        2
                    );
                }
            }
        }

        return Inertia::render('admin/Dashboard', [
            'activeTab' => $activeTab,
            'demoUsers' => $demoUsers,
            'categories' => $categories,
            'allAddresses' => $allAddresses,
            'adminStats' => [
                'total_requests' => array_sum($summaryByStatus),
                'status_breakdown' => $summaryByStatus,
                'total_collected_weight_kg' => round((float) CollectionRecord::query()->sum('collected_weight_kg'), 2),
                'by_category' => $byCategory,
                'monthly_stats' => array_values($monthlyStats),
                'year' => $currentYear + 543,
            ],
            'allRequests' => $allRequests,
            'teams' => $teams,
            'staffAssignments' => $staffAssignments,
            'notifications' => $notifications,
            'unreadCount' => $user->pickupNotifications()->where('is_read', false)->count(),
        ]);
    }

    /**
     * แสดงหน้า Dashboard ฝั่งเจ้าหน้าที่ทีมเก็บขยะ (Staff Dashboard) ที่พาท /staff/dashboard
     */
    public function staffDashboard(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->role === UserRole::Resident) {
            return redirect()->route('user.dashboard');
        }

        $request->merge(['tab' => 'staff']);

        return $this->adminDashboard($request);
    }

    /**
     * แสดงหน้า Dashboard ตามบทบาทของผู้ใช้ที่ล็อกอินเข้ามา
     */
    public function index(Request $request, ?string $tab = null): Response|RedirectResponse
    {
        $user = $request->user();

        if ($tab === 'admin' || $tab === 'staff') {
            if ($tab === 'staff') {
                return $this->staffDashboard($request);
            }

            return $this->adminDashboard($request);
        }

        if ($tab === 'resident') {
            return $this->userDashboard($request);
        }

        if ($user->role === UserRole::Staff) {
            return redirect()->route('staff.dashboard');
        }

        if ($user->role === UserRole::Admin) {
            return $this->adminDashboard($request);
        }

        return $this->userDashboard($request);
    }

    /**
     * สลับบัญชีผู้ใช้สำหรับทดสอบระบบได้อย่างรวดเร็ว
     */
    public function switchUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['nullable', 'email', 'exists:users,email'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'redirect_to' => ['nullable', 'string'],
        ]);

        $user = isset($validated['user_id'])
            ? User::findOrFail($validated['user_id'])
            : User::where('email', $validated['email'])->firstOrFail();

        Auth::login($user);

        if (! empty($validated['redirect_to'])) {
            return redirect($validated['redirect_to']);
        }

        return match ($user->role) {
            UserRole::Admin => redirect()->route('admin.dashboard'),
            UserRole::Staff => redirect()->route('staff.dashboard'),
            default => redirect()->route('user.dashboard'),
        };
    }
}
