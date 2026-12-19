<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a load is a full container (FCL) or loose / shared cargo (LCL) is a fact
 * about the shipment, not something to guess from "does it have a container_id" — a
 * container usually carries several customers' cargo.
 *
 * It is chosen on the Add Load form, per load, so one customer can have both at once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loadpackages', function (Blueprint $table) {
            $table->string('cargo_mode', 10)->default('lcl')->after('container_id');
            $table->index(['client_id', 'cargo_mode'], 'loadpackages_client_cargo_mode_index');
        });

        // Existing loads keep behaving exactly as the profile shows them today: a load
        // sitting in a container was displayed under "Full cargo".
        DB::statement("
            UPDATE loadpackages
               SET cargo_mode = 'fcl'
             WHERE container_id IS NOT NULL
        ");
    }

    public function down(): void
    {
        Schema::table('loadpackages', function (Blueprint $table) {
            $table->dropIndex('loadpackages_client_cargo_mode_index');
            $table->dropColumn('cargo_mode');
        });
    }
};
