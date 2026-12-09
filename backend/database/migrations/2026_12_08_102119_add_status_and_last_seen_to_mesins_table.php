<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mesins', function (Blueprint $table) {
            if (!Schema::hasColumn('mesins', 'status_operasional')) {
                $table->string('status_operasional')->default('aktif')->after('total_jam_berbobot');
            }
            if (!Schema::hasColumn('mesins', 'last_seen_at')) {
                $table->timestamp('last_seen_at')->nullable()->after('status_operasional');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mesins', function (Blueprint $table) {
            if (Schema::hasColumn('mesins', 'last_seen_at')) {
                $table->dropColumn('last_seen_at');
            }
            if (Schema::hasColumn('mesins', 'status_operasional')) {
                $table->dropColumn('status_operasional');
            }
        });
    }
};