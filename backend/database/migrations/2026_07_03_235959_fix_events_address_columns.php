<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('events')) {
            return;
        }

        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasColumn('events', 'street')) {
                $table->string('street')->nullable()->after('time');
            }
            if (!Schema::hasColumn('events', 'house_number')) {
                $table->string('house_number', 20)->nullable()->after('street');
            }
            if (!Schema::hasColumn('events', 'postal_code')) {
                $table->string('postal_code', 10)->nullable()->after('house_number');
            }
            if (!Schema::hasColumn('events', 'address_note')) {
                $table->string('address_note')->nullable()->after('city');
            }
        });

        if (Schema::hasColumn('events', 'address') && Schema::hasColumn('events', 'street')) {
            DB::table('events')
                ->whereNull('street')
                ->update(['street' => DB::raw('address')]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('events')) {
            return;
        }

        Schema::table('events', function (Blueprint $table) {
            foreach (['address_note', 'postal_code', 'house_number', 'street'] as $column) {
                if (Schema::hasColumn('events', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
