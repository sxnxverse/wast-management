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
        Schema::create('request_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pickup_request_id')->constrained('pickup_requests')->cascadeOnDelete();
            $table->enum('old_status', [
                'pending',
                'needs_information',
                'approved',
                'scheduled',
                'assigned',
                'collecting',
                'completed',
                'cancelled',
            ])->nullable();
            $table->enum('new_status', [
                'pending',
                'needs_information',
                'approved',
                'scheduled',
                'assigned',
                'collecting',
                'completed',
                'cancelled',
            ]);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->index('pickup_request_id');
            $table->index('new_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_status_logs');
    }
};
