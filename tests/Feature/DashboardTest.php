<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_unified_login_page_can_be_rendered_and_legacy_login_urls_redirect()
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get(route('user.login'))->assertRedirect('/login');
        $this->get(route('staff.login'))->assertRedirect('/login');
        $this->get(route('admin.login'))->assertRedirect('/login');
    }

    public function test_users_are_redirected_to_their_role_dashboard_after_unified_login()
    {
        $resident = User::factory()->create(['role' => UserRole::Resident]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->post(route('portal.login'), [
            'email' => $resident->email,
            'password' => 'password',
        ]);
        $this->assertAuthenticatedAs($resident);
        $response->assertRedirect(route('user.dashboard'));

        $this->post(route('user.logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $response = $this->post(route('portal.login'), [
            'email' => $staff->email,
            'password' => 'password',
        ]);
        $this->assertAuthenticatedAs($staff);
        $response->assertRedirect(route('staff.dashboard'));

        $this->post(route('staff.logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $response = $this->post(route('portal.login'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);
        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_separate_user_and_admin_dashboards_can_be_rendered()
    {
        $resident = User::factory()->create(['role' => UserRole::Resident]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($resident)->get(route('user.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_user_and_admin_can_perform_crud_operations()
    {
        $resident = User::factory()->create(['role' => UserRole::Resident]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        // 1. User CRUD Address
        $addrRes = $this->actingAs($resident)->postJson('/api/addresses', [
            'label' => 'คอนโดทดสอบ',
            'address_line' => '99/1 สุขุมวิท',
            'district' => 'วัฒนา',
            'province' => 'กรุงเทพมหานคร',
            'postal_code' => '10110',
        ])->assertCreated();

        $addrId = $addrRes->json('data.id');

        $this->actingAs($resident)->putJson("/api/addresses/{$addrId}", [
            'label' => 'คอนโดแก้ไขแล้ว',
            'address_line' => '99/2 สุขุมวิท',
        ])->assertOk();

        // 2. Admin CRUD Category
        $catRes = $this->actingAs($admin)->postJson('/api/admin/waste-categories', [
            'name' => 'ขยะทดสอบ CRUD',
            'condition' => 'recyclable',
            'description' => 'รายละเอียดทดสอบ',
        ])->assertCreated();

        $catId = $catRes->json('data.id');

        $this->actingAs($admin)->putJson("/api/admin/waste-categories/{$catId}", [
            'name' => 'ขยะทดสอบ CRUD แก้ไข',
        ])->assertOk();

        // 3. User CRUD Pickup Request (Create, Update, Delete)
        $reqRes = $this->actingAs($resident)->postJson('/api/pickup-requests', [
            'address_id' => $addrId,
            'category_id' => $catId,
            'description' => 'ขวดน้ำพลาสติก 10 ขวด',
            'estimated_quantity' => 3.5,
            'quantity_unit' => 'กก.',
        ])->assertCreated();

        $reqId = $reqRes->json('data.id');

        $this->actingAs($resident)->putJson("/api/pickup-requests/{$reqId}", [
            'description' => 'ขวดน้ำพลาสติก 20 ขวด (แก้ไข)',
            'estimated_quantity' => 5.0,
        ])->assertOk();

        $this->actingAs($resident)->deleteJson("/api/pickup-requests/{$reqId}")
            ->assertOk();

        // 4. Admin CRUD Pickup Request & Collection Team
        $adminReqRes = $this->actingAs($admin)->postJson('/api/admin/pickup-requests', [
            'requester_id' => $resident->id,
            'address_id' => $addrId,
            'category_id' => $catId,
            'description' => 'แอดมินสร้างคำขอให้',
            'estimated_quantity' => 10,
            'quantity_unit' => 'กก.',
        ])->assertCreated();

        $adminReqId = $adminReqRes->json('data.id');

        $this->actingAs($admin)->putJson("/api/admin/pickup-requests/{$adminReqId}", [
            'description' => 'แอดมินแก้ไขคำขอ',
            'estimated_quantity' => 12,
        ])->assertOk();

        $this->actingAs($admin)->deleteJson("/api/admin/pickup-requests/{$adminReqId}")
            ->assertOk();

        $teamRes = $this->actingAs($admin)->postJson('/api/admin/collection-teams', [
            'team_name' => 'ทีมเฉพาะกิจ CRUD',
            'vehicle_plate' => '99-9999 กทม',
            'phone' => '02-999-9999',
        ])->assertCreated();

        $teamId = $teamRes->json('data.id');

        $this->actingAs($admin)->putJson("/api/admin/collection-teams/{$teamId}", [
            'team_name' => 'ทีมเฉพาะกิจ CRUD แก้ไข',
        ])->assertOk();

        $this->actingAs($admin)->deleteJson("/api/admin/collection-teams/{$teamId}")
            ->assertOk();
    }
}
