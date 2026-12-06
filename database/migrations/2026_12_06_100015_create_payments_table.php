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
        Schema::create('payments', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->char('client_uuid', 36)->unique();
            $table->string('receipt_number', 30)->unique();
            $table->foreignId('distributor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('settlement_cycle_id')->constrained('settlement_cycles')->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->restrictOnDelete();
            $table->char('currency_code', 3);
            $table->decimal('exchange_rate', 12, 4);
            $table->decimal('amount_original', 14, 2);
            $table->decimal('amount_base', 14, 2);
            $table->string('note', 255)->nullable();
            $table->timestamp('device_created_at');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->foreign('currency_code')
                ->references('code')
                ->on('currencies')
                ->restrictOnDelete();

            $table->index(
                ['distributor_id', 'settlement_cycle_id', 'device_created_at'],
                'payments_dist_cycle_device_created_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
