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
        Schema::create('admin_sync_logs', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->uuid('client_uuid')->unique();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->string('action_type', 60)->index();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('result_payload')->nullable();
            $table->timestamp('device_created_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_sync_logs');
    }
};
