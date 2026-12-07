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
        Schema::table('custodies', function (Blueprint $table): void {
            $table->dropIndex('custodies_paper_invoice_number_index');
            $table->unique('paper_invoice_number', 'custodies_paper_invoice_number_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('custodies', function (Blueprint $table): void {
            $table->dropUnique('custodies_paper_invoice_number_unique');
            $table->index('paper_invoice_number');
        });
    }
};
