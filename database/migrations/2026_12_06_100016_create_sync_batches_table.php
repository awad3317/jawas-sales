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
        Schema::create('sync_batches', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->char('batch_uuid', 36)->unique();
            $table->foreignId('distributor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('items_count')->default(0);
            $table->enum('status', ['processing', 'completed', 'partial_failed'])->default('processing');
            $table->json('payload_summary')->nullable();
            $table->json('error_log')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sync_batches');
    }
};
