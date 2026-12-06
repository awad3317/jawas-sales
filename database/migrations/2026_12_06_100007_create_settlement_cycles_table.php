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
        Schema::create('settlement_cycles', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('distributor_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->decimal('expected_cash', 14, 2)->default(0.00);
            $table->decimal('received_cash', 14, 2)->default(0.00);
            $table->decimal('cash_variance', 14, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['distributor_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settlement_cycles');
    }
};
