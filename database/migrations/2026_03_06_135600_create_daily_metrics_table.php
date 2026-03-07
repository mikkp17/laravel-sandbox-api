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
        Schema::create('daily_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('footfall');
            $table->unsignedInteger('transactions');
            $table->unsignedBigInteger('revenue_cents');
            $table->decimal('conversion_rate', 6, 4);
            $table->unsignedInteger('avg_basket_value_cents');
            $table->enum('data_status', ['complete', 'partial']);
            $table->timestamps();

            $table->unique(['store_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_metrics');
    }
};
