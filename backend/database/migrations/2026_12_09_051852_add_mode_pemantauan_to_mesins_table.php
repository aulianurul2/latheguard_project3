<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mesins', function (Blueprint $table) {
            if (!Schema::hasColumn('mesins', 'mode_pemantauan')) {
                $table->string('mode_pemantauan', 20)->default('berkala')->after('tipe');
            }

            if (!Schema::hasColumn('mesins', 'interval_servis_hari')) {
                $table->unsignedInteger('interval_servis_hari')->nullable()->after('mode_pemantauan');
            }

            if (!Schema::hasColumn('mesins', 'terakhir_servis_at')) {
                $table->date('terakhir_servis_at')->nullable()->after('interval_servis_hari');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mesins', function (Blueprint $table) {
            if (Schema::hasColumn('mesins', 'terakhir_servis_at')) {
                $table->dropColumn('terakhir_servis_at');
            }

            if (Schema::hasColumn('mesins', 'interval_servis_hari')) {
                $table->dropColumn('interval_servis_hari');
            }

            if (Schema::hasColumn('mesins', 'mode_pemantauan')) {
                $table->dropColumn('mode_pemantauan');
            }
        });
    }
};