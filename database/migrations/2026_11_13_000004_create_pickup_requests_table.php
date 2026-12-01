<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pickup_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 30)->unique();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('address_id')->constrained('addresses')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('waste_categories')->restrictOnDelete();
            $table->enum('status', [
                'pending',
                'needs_information',
                'approved',
                'scheduled',
                'assigned',
                'collecting',
                'completed',
                'cancelled',
            ])->default('pending');

            $table->text('description')->nullable();
            $table->decimal('estimated_quantity', 10, 2)->nullable()->comment('ปริมาณโดยประมาณ');
            $table->string('quantity_unit', 30)->nullable()->comment('เช่น กก., ถุง, ชิ้น');
            $table->date('preferred_pickup_date')->nullable();
            $table->time('preferred_time_start')->nullable();
            $table->time('preferred_time_end')->nullable();

            $table->dateTime('scheduled_pickup_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->text('information_request_note')->nullable()->comment('รายละเอียดที่ผู้ใช้ต้องแก้ไขหรือส่งเพิ่ม');
            $table->foreignId('cancelled_by')->nullable()->comment('ผู้ใช้ที่ยกเลิกคำขอ')->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index('requester_id');
            $table->index('address_id');
            $table->index('category_id');
            $table->index('status');
            $table->index('preferred_pickup_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pickup_requests');
    }
};
