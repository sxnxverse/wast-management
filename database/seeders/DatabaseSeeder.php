<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\WasteCondition;
use App\Models\Address;
use App\Models\CollectionTeam;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. สร้างประเภทขยะ 5 ประเภทตามเงื่อนไขของระบบ
        $categories = [
            [
                'name' => 'ขยะทั่วไป',
                'description' => 'ขยะในครัวเรือนทั่วไปที่ไม่ใช่ขยะรีไซเคิลหรือขยะอันตราย เช่น ถุงพลาสติกเปื้อนอาหาร เศษกระดาษทิชชู',
                'condition' => WasteCondition::Normal,
                'requires_special_handling' => false,
                'is_active' => true,
            ],
            [
                'name' => 'ขยะรีไซเคิล',
                'description' => 'ขวดพลาสติก ขวดแก้ว กระป๋องอะลูมิเนียม กระดาษลัง โลหะ ที่สามารถนำกลับมาใช้ใหม่ได้',
                'condition' => WasteCondition::Recyclable,
                'requires_special_handling' => false,
                'is_active' => true,
            ],
            [
                'name' => 'ขยะอินทรีย์',
                'description' => 'เศษอาหาร เศษผักผลไม้ ใบไม้ กิ่งไม้ขนาดเล็ก ที่ย่อยสลายได้ตามธรรมชาติ',
                'condition' => WasteCondition::Organic,
                'requires_special_handling' => false,
                'is_active' => true,
            ],
            [
                'name' => 'ขยะชิ้นใหญ่',
                'description' => 'เฟอร์นิเจอร์เก่า ที่นอน โซฟา ตู้เสื้อผ้า หรือเครื่องใช้ไฟฟ้าขนาดใหญ่ ต้องใช้รถบรรทุกเฉพาะ',
                'condition' => WasteCondition::LargeItem,
                'requires_special_handling' => true,
                'is_active' => true,
            ],
            [
                'name' => 'ขยะอันตราย',
                'description' => 'หลอดไฟ ถ่านไฟฉาย แบตเตอรี่ กระป๋องสเปรย์ สารเคมี ของมีคม หรือขยะอิเล็กทรอนิกส์ ต้องมีขั้นตอนและทีมจัดเก็บเฉพาะ',
                'condition' => WasteCondition::Hazardous,
                'requires_special_handling' => true,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $categoryData) {
            WasteCategory::query()->updateOrCreate(
                ['name' => $categoryData['name']],
                [...$categoryData, 'created_at' => now()]
            );
        }

        // 2. สร้างบัญชีผู้ใช้ตัวอย่าง (Admin, Staff, Resident)
        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'ผู้ดูแลระบบ (Admin)',
                'phone' => '0800000001',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $staff1 = User::query()->updateOrCreate(
            ['email' => 'staff1@example.com'],
            [
                'name' => 'สมชาย สายเก็บ (ทีม A)',
                'phone' => '0800000002',
                'password' => Hash::make('password'),
                'role' => UserRole::Staff,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $staff2 = User::query()->updateOrCreate(
            ['email' => 'staff2@example.com'],
            [
                'name' => 'วิชัย ใจดี (ทีม B เฉพาะกิจ)',
                'phone' => '0800000003',
                'password' => Hash::make('password'),
                'role' => UserRole::Staff,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $resident = User::query()->updateOrCreate(
            ['email' => 'resident@example.com'],
            [
                'name' => 'มานี มีสุข',
                'phone' => '0800000004',
                'password' => Hash::make('password'),
                'role' => UserRole::Resident,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 3. สร้างที่อยู่ตัวอย่างให้ Resident
        Address::query()->updateOrCreate(
            ['user_id' => $resident->id, 'label' => 'บ้านพักอาศัย'],
            [
                'address_line' => '123/45 หมู่บ้านสุขสันต์ ซอยลาดพร้าว 71',
                'subdistrict' => 'สะพานสอง',
                'district' => 'วังทองหลาง',
                'province' => 'กรุงเทพมหานคร',
                'postal_code' => '10310',
                'latitude' => 13.7945123,
                'longitude' => 100.6087456,
                'is_default' => true,
            ]
        );

        Address::query()->updateOrCreate(
            ['user_id' => $resident->id, 'label' => 'ร้านกาแฟ'],
            [
                'address_line' => '88 อาคารพาณิชย์ ถนนโชคชัย 4',
                'subdistrict' => 'ลาดพร้าว',
                'district' => 'ลาดพร้าว',
                'province' => 'กรุงเทพมหานคร',
                'postal_code' => '10230',
                'latitude' => 13.8123456,
                'longitude' => 100.5965432,
                'is_default' => false,
            ]
        );

        // 4. สร้างทีมเก็บขยะและผูกสมาชิกเข้าทีม
        $teamA = CollectionTeam::query()->updateOrCreate(
            ['team_name' => 'ทีมเก็บขยะทั่วไปและรีไซเคิล A'],
            [
                'phone' => '02-111-1111',
                'vehicle_plate' => '81-1234 กทม',
                'is_active' => true,
            ]
        );

        $teamB = CollectionTeam::query()->updateOrCreate(
            ['team_name' => 'ทีมเฉพาะกิจขยะชิ้นใหญ่และขยะอันตราย B'],
            [
                'phone' => '02-222-2222',
                'vehicle_plate' => '82-5678 กทม',
                'is_active' => true,
            ]
        );

        TeamMember::query()->updateOrCreate(
            ['team_id' => $teamA->id, 'user_id' => $staff1->id],
            ['joined_at' => now(), 'left_at' => null]
        );

        TeamMember::query()->updateOrCreate(
            ['team_id' => $teamB->id, 'user_id' => $staff2->id],
            ['joined_at' => now(), 'left_at' => null]
        );
    }
}
