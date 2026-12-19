<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every move a client makes between the four ranking levels, kept as history.
 * Without it a month's KPI cannot be reconstructed — customers.ranking only ever
 * holds the current level.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_ranking_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('salesperson_id')->nullable();
            $table->string('from_ranking', 10)->nullable();
            $table->string('to_ranking', 10);
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'salesperson_id', 'created_at'], 'crh_client_person_date');
            $table->index(['customer_id', 'created_at'], 'crh_customer_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_ranking_histories');
    }
};
