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
        Schema::create('custodies', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->char('client_uuid', 36)->unique();
            $table->foreignId('distributor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('settlement_cycle_id')->constrained('settlement_cycles')->restrictOnDelete();
            $table->string('paper_invoice_number', 50)->index();
            $table->decimal('paper_invoice_total', 14, 2);
            $table->decimal('calculated_total', 14, 2);
            $table->boolean('is_matched')->default(false);
            $table->string('paper_photo_path', 255);
            $table->boolean('is_locked')->default(true);
            $table->timestamp('device_created_at');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['distributor_id', 'settlement_cycle_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custodies');
    }
};
