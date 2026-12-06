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
        Schema::create('customer_ledger_entries', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('distributor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('settlement_cycle_id')->constrained('settlement_cycles')->restrictOnDelete();
            $table->enum('entry_type', ['invoice', 'payment', 'adjustment']);
            $table->unsignedBigInteger('reference_id');
            $table->char('currency_code', 3);
            $table->decimal('exchange_rate', 12, 4);
            $table->decimal('amount_original', 14, 2);
            $table->decimal('debit', 14, 2)->default(0.00);
            $table->decimal('credit', 14, 2)->default(0.00);
            $table->decimal('balance_after', 14, 2);
            $table->string('note', 255)->nullable();
            $table->timestamp('device_created_at');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('currency_code')
                ->references('code')
                ->on('currencies')
                ->restrictOnDelete();

            $table->index(['customer_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_ledger_entries');
    }
};
