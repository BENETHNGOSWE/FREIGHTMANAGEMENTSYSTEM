<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sales department: every client belongs to one salesperson, and carries a stored
 * ranking level (high / medium / low / dormant).
 *
 * The ranking is a column rather than something calculated on the fly: the sales
 * manager sets it when assigning, and the salesperson can move a client between
 * levels. The monthly KPI is the difference between the level at the start of the
 * month and the level at the end.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedBigInteger('salesperson_id')->nullable()->after('user_id');
            $table->string('ranking', 10)->default('low')->after('salesperson_id');
            $table->timestamp('ranking_updated_at')->nullable()->after('ranking');

            $table->index(['client_id', 'salesperson_id']);
            $table->index(['client_id', 'ranking']);
        });

        // Clients that were created by a salesperson are already his portfolio.
        DB::statement("
            UPDATE customers c
               SET salesperson_id = c.user_id
             WHERE c.salesperson_id IS NULL
               AND EXISTS (
                    SELECT 1
                      FROM model_has_roles mr
                      JOIN roles r ON r.id = mr.role_id
                     WHERE mr.model_id = c.user_id
                       AND mr.model_type = 'App\\\\Models\\\\User'
                       AND r.name = 'salesperson'
               )
        ");

        // Anyone who has never been invoiced has effectively gone quiet.
        DB::statement("
            UPDATE customers c
               SET ranking = 'dormant', ranking_updated_at = NOW()
             WHERE NOT EXISTS (
                    SELECT 1 FROM invoices i WHERE i.customer_id = c.id
               )
        ");
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['client_id', 'salesperson_id']);
            $table->dropIndex(['client_id', 'ranking']);
            $table->dropColumn(['salesperson_id', 'ranking', 'ranking_updated_at']);
        });
    }
};
