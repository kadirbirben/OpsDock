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
        // 1. Yazıcı Modelleri
        Schema::create('printer_models', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('manufacturer')->default('Kyocera');
            $table->string('oid_total_bw')->nullable();
            $table->string('oid_total_color')->nullable();
            $table->string('oid_serial')->nullable();
            $table->timestamps();
        });

        // 2. Yazıcılar (Envanterden tamamen bağımsız, inventory_no serbest metin)
        Schema::create('printers', function (Blueprint $table) {
            $table->id();
            $table->string('location');
            $table->foreignId('model_id')->constrained('printer_models')->restrictOnDelete();
            $table->string('serial_no')->unique();
            $table->string('ip_address')->nullable();
            $table->string('snmp_version')->default('v2c');
            $table->text('snmp_community')->nullable(); // Encrypted cast
            $table->boolean('has_color')->default(false);
            $table->string('status')->default('active'); // active, passive, retired
            $table->decimal('monthly_rent', 10, 2)->nullable();
            $table->string('rent_currency', 10)->default('EUR');
            $table->timestamp('installed_at')->nullable();
            $table->timestamp('retired_at')->nullable();
            $table->string('inventory_no')->nullable(); // Serbest metin, envantere FK yok
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Sayaç Okumaları
        Schema::create('printer_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('printer_id')->constrained('printers')->cascadeOnDelete();
            $table->string('counter_type', 20); // bw, color
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->timestamp('read_at');
            $table->unsignedBigInteger('value'); // Sayaçlar bigint
            $table->string('source', 20)->default('snmp'); // snmp, manual, import
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(
                ['printer_id', 'counter_type', 'period_year', 'period_month'],
                'uq_printer_readings_period'
            );
            $table->index(['printer_id', 'read_at'], 'idx_printer_readings_read_at');
        });

        // 4. SNMP Poll Logları
        Schema::create('printer_poll_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('printer_id')->constrained('printers')->cascadeOnDelete();
            $table->timestamp('polled_at');
            $table->boolean('success')->default(false);
            $table->text('error_message')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
        });

        // 5. Sayaç Ayarlamaları (Kart değişimi / sayaç sıfırlama)
        Schema::create('printer_counter_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('printer_id')->constrained('printers')->cascadeOnDelete();
            $table->string('counter_type', 20); // bw, color
            $table->timestamp('effective_from');
            $table->string('reason');
            $table->bigInteger('offset');
            $table->timestamps();
        });

        // 6. Sayaç Ayarları (Key-Value)
        Schema::create('printer_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('printer_settings');
        Schema::dropIfExists('printer_counter_adjustments');
        Schema::dropIfExists('printer_poll_logs');
        Schema::dropIfExists('printer_readings');
        Schema::dropIfExists('printers');
        Schema::dropIfExists('printer_models');
    }
};
