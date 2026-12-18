<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('printer_readings', 'read_date')) {
            Schema::table('printer_readings', function (Blueprint $table) {
                $table->date('read_date')->nullable()->after('period_month');
            });

            // Mevcut okumaların read_date değerini read_at alanından aktar
            $driver = DB::getDriverName();
            if ($driver === 'pgsql') {
                DB::statement('UPDATE printer_readings SET read_date = CAST(read_at AS DATE) WHERE read_date IS NULL');
            } else {
                DB::statement("UPDATE printer_readings SET read_date = DATE(read_at) WHERE read_date IS NULL");
            }
        }

        Schema::table('printer_readings', function (Blueprint $table) {
            // Eski aylık unique kısıtını kaldır
            // PostgreSQL ve SQLite uyumu için try-catch
            try {
                $table->dropUnique('uq_printer_readings_period');
            } catch (\Throwable $e) {
                // Kısıt zaten yoksa devam et
            }

            // Yeni günlük tekillik kısıtını ekle
            $table->unique(['printer_id', 'counter_type', 'read_date'], 'uq_printer_readings_daily');
            $table->index(['printer_id', 'read_date'], 'idx_printer_readings_daily_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('printer_readings', function (Blueprint $table) {
            try {
                $table->dropUnique('uq_printer_readings_daily');
                $table->dropIndex('idx_printer_readings_daily_date');
            } catch (\Throwable $e) {
            }

            try {
                $table->unique(['printer_id', 'counter_type', 'period_year', 'period_month'], 'uq_printer_readings_period');
            } catch (\Throwable $e) {
            }

            $table->dropColumn('read_date');
        });
    }
};
