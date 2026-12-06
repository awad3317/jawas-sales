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
        Schema::create('customers', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->char('client_uuid', 36)->unique();
            $table->string('name', 150)->index();
            $table->string('phone', 25)->nullable()->index();
            $table->foreignId('region_id')->constrained('regions')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->decimal('credit_limit', 14, 2)->default(0.00);
            $table->decimal('current_balance', 14, 2)->default(0.00);
            $table->timestamp('last_transaction_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('device_created_at');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['region_id', 'current_balance']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
