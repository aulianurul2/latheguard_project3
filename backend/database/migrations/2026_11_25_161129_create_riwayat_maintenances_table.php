<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('riwayat_maintenances')) {
            Schema::create('riwayat_maintenances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('komponen_id')->constrained('komponens')->cascadeOnDelete();
                $table->foreignId('mesin_id')->constrained('mesins')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('jenis', 30)->default('maintenance');
                $table->decimal('jam_saat_servis', 10, 2)->default(0);
                $table->text('catatan')->nullable();
                $table->timestamp('tanggal_maintenance')->useCurrent();
                $table->timestamps();
            });
            return;
        }

        Schema::table('riwayat_maintenances', function (Blueprint $table) {
            if (Schema::hasColumn('riwayat_maintenances', 'tanggal_servis') && !Schema::hasColumn('riwayat_maintenances', 'tanggal_maintenance')) {
                $table->renameColumn('tanggal_servis', 'tanggal_maintenance');
            }
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_maintenances', function (Blueprint $table) {
            if (Schema::hasColumn('riwayat_maintenances', 'tanggal_maintenance') && !Schema::hasColumn('riwayat_maintenances', 'tanggal_servis')) {
                $table->renameColumn('tanggal_maintenance', 'tanggal_servis');
            }
        });
    }
};