<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Envanter Kategorileri Tablosu
        if (!Schema::hasTable('asset_categories')) {
            Schema::create('asset_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('slug', 120)->unique();
                $table->string('code_prefix', 15)->default('IT');
                $table->string('icon', 60)->default('bi-laptop');
                $table->string('color', 30)->default('#0284c7');
                $table->json('spec_fields')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('display_order')->default(0);
                $table->timestamps();
            });
        }

        // 2. BT Envanter Havuzu Ana Tablosu (assets)
        if (!Schema::hasTable('assets')) {
            Schema::create('assets', function (Blueprint $table) {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->string('asset_tag', 60)->unique();
                $table->string('serial_number', 120)->nullable()->index();
                $table->foreignId('category_id')->nullable()->constrained('asset_categories')->nullOnDelete();
                $table->string('name', 200);
                $table->string('brand', 100)->nullable()->index();
                $table->string('model', 150)->nullable();
                $table->string('status', 30)->default('in_stock')->index(); // in_stock, assigned, in_repair, retired, lost
                $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('assigned_email', 190)->nullable()->index();
                $table->string('assigned_person_name', 190)->nullable();
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->string('location', 190)->nullable();
                $table->date('purchase_date')->nullable();
                $table->date('warranty_expires_at')->nullable();
                $table->timestamp('assigned_at')->nullable();
                $table->string('ifs_item_code', 100)->nullable()->index();
                $table->json('specs')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['status', 'category_id'], 'idx_assets_status_category');
                $table->index(['assigned_user_id', 'status'], 'idx_assets_user_status');
            });
        }

        // 3. Zimmet Hareket ve Tarihçe Tablosu (asset_assignments)
        if (!Schema::hasTable('asset_assignments')) {
            Schema::create('asset_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('person_email', 190)->nullable()->index();
                $table->string('person_name_snapshot', 190)->nullable();
                $table->string('department_name_snapshot', 190)->nullable();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('assigned_at');
                $table->timestamp('returned_at')->nullable();
                $table->foreignId('returned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->string('return_reason', 60)->nullable(); // normal_return, transfer, faulty, resignation, retired
                $table->string('accessories', 500)->nullable(); // Çanta, Şarj Aleti, Mouse vb.
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['asset_id', 'returned_at'], 'idx_assignments_asset_active');
                $table->index(['user_id', 'returned_at'], 'idx_assignments_user_active');
            });
        }

        // 4. IFS ERP Zimmet Kayıtları Tablosu (E-Posta Bazlı Eşleşmeli)
        if (!Schema::hasTable('ifs_custody_items')) {
            Schema::create('ifs_custody_items', function (Blueprint $table) {
                $table->id();
                $table->string('ifs_external_id', 120)->unique();
                $table->string('ifs_person_id', 80)->nullable()->index();
                $table->string('email', 190)->nullable()->index(); // Ana eşleştirme anahtarı (AD E-Posta)
                $table->string('employee_name', 190)->nullable();
                $table->foreignId('matched_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('department_name', 190)->nullable();
                $table->string('item_code', 120)->nullable()->index();
                $table->string('item_name', 250);
                $table->string('category_name', 120)->nullable();
                $table->string('serial_no', 120)->nullable()->index();
                $table->decimal('quantity', 10, 2)->default(1);
                $table->string('unit', 30)->default('ADET');
                $table->date('assigned_date')->nullable();
                $table->date('return_date')->nullable();
                $table->string('status', 30)->default('active')->index(); // active, returned
                $table->text('notes')->nullable();
                $table->json('raw_payload')->nullable();
                $table->timestamp('last_synced_at')->nullable();
                $table->timestamps();

                $table->index(['matched_user_id', 'status'], 'idx_ifs_custody_user_status');
                $table->index(['email', 'status'], 'idx_ifs_custody_email_status');
            });
        }

        // 5. Excel İçe Aktarma Geçmişi Tablosu (asset_import_batches)
        if (!Schema::hasTable('asset_import_batches')) {
            Schema::create('asset_import_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('file_name', 255);
                $table->string('import_target', 40)->default('inventory'); // inventory, ifs_custody
                $table->integer('total_rows')->default(0);
                $table->integer('created_count')->default(0);
                $table->integer('updated_count')->default(0);
                $table->integer('matched_user_count')->default(0);
                $table->integer('unmatched_count')->default(0);
                $table->json('summary')->nullable();
                $table->timestamps();
            });
        }

        // 6. Users Tablosuna Ek Referans Alanları
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'ifs_person_id')) {
                $table->string('ifs_person_id', 80)->nullable()->index()->after('username');
            }
            if (!Schema::hasColumn('users', 'employee_no')) {
                $table->string('employee_no', 80)->nullable()->index()->after('ifs_person_id');
            }
        });

        // 7. Tickets Tablosuna Cihaz Bağlantısı (asset_id)
        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'asset_id')) {
                $table->foreignId('asset_id')->nullable()->after('target_department_id')->constrained('assets')->nullOnDelete();
            }
        });

        // 8. Varsayılan BT Envanter Kategorilerini Yükle
        $now = now();
        $defaultCategories = [
            [
                'name' => 'Dizüstü Bilgisayar (Laptop)',
                'slug' => 'laptop',
                'code_prefix' => 'NB',
                'icon' => 'bi-laptop',
                'color' => '#0284c7',
                'spec_fields' => json_encode(['Hostname', 'İşlemci (CPU)', 'RAM', 'Disk (SSD)', 'İşletim Sistemi', 'MAC Adresi', 'IP Adresi']),
                'display_order' => 1,
            ],
            [
                'name' => 'Masaüstü Bilgisayar (PC / İş İstasyonu)',
                'slug' => 'desktop',
                'code_prefix' => 'PC',
                'icon' => 'bi-pc-display',
                'color' => '#2563eb',
                'spec_fields' => json_encode(['Hostname', 'İşlemci (CPU)', 'RAM', 'Disk (SSD)', 'Ekran Kartı (GPU)', 'İşletim Sistemi', 'IP Adresi']),
                'display_order' => 2,
            ],
            [
                'name' => 'Monitör / Ekran',
                'slug' => 'monitor',
                'code_prefix' => 'MON',
                'icon' => 'bi-display',
                'color' => '#4f46e5',
                'spec_fields' => json_encode(['Ekran Boyutu (İnç)', 'Çözünürlük', 'Bağlantı Tipi (HDMI/DP)']),
                'display_order' => 3,
            ],
            [
                'name' => 'Cep Telefonu / Akıllı Telefon',
                'slug' => 'phone',
                'code_prefix' => 'TEL',
                'icon' => 'bi-phone',
                'color' => '#0d9488',
                'spec_fields' => json_encode(['IMEI 1', 'IMEI 2', 'Hafıza', 'Renk', 'Kılıf / Ekran Koruyucu']),
                'display_order' => 4,
            ],
            [
                'name' => 'GSM Hat / SIM Kart & Data Hattı',
                'slug' => 'sim-line',
                'code_prefix' => 'SIM',
                'icon' => 'bi-sim',
                'color' => '#059669',
                'spec_fields' => json_encode(['GSM Numarası', 'Operatör', 'SIM Seri No (ICCID)', 'PIN / PUK', 'Tarife / Paket', 'Kota (GB)']),
                'display_order' => 5,
            ],
            [
                'name' => 'Tablet / Endüstriyel Tablet',
                'slug' => 'tablet',
                'code_prefix' => 'TAB',
                'icon' => 'bi-tablet-landscape',
                'color' => '#7c3aed',
                'spec_fields' => json_encode(['IMEI', 'Ekran Boyutu', 'Hafıza', 'Wi-Fi / LTE']),
                'display_order' => 6,
            ],
            [
                'name' => 'El Terminali & Barkod Okuyucu',
                'slug' => 'handheld',
                'code_prefix' => 'TRM',
                'icon' => 'bi-upc-scan',
                'color' => '#d97706',
                'spec_fields' => json_encode(['Cihaz Tipi', 'MAC Adresi', 'IP Adresi', 'Depo / Saha Bölgesi']),
                'display_order' => 7,
            ],
            [
                'name' => 'Yazıcı / Çok Fonksiyonlu MFP / Barkod Yazıcı',
                'slug' => 'printer',
                'code_prefix' => 'PRN',
                'icon' => 'bi-printer',
                'color' => '#ea580c',
                'spec_fields' => json_encode(['IP Adresi', 'Toner / Ribon Kodu', 'Bağlantı Tipi (Ağ/USB)', 'Renkli / Siyah-Beyaz']),
                'display_order' => 8,
            ],
            [
                'name' => 'Ağ ve Sistem Cihazı (Switch, AP, Firewall, UPS)',
                'slug' => 'network',
                'code_prefix' => 'NET',
                'icon' => 'bi-hdd-network',
                'color' => '#dc2626',
                'spec_fields' => json_encode(['IP Adresi', 'MAC Adresi', 'Kabin / Rack Konumu', 'Port Sayısı']),
                'display_order' => 9,
            ],
            [
                'name' => 'Telsiz & Saha İletişim Ekipmanı',
                'slug' => 'radio',
                'code_prefix' => 'TLS',
                'icon' => 'bi-broadcast-pin',
                'color' => '#475569',
                'spec_fields' => json_encode(['Kanal / Frekans', 'Batarya Durumu', 'Kulaklık / Mandal']),
                'display_order' => 10,
            ],
            [
                'name' => 'Çevre Birimi, Док İstasyonu & Aksesuar',
                'slug' => 'accessory',
                'code_prefix' => 'ACC',
                'icon' => 'bi-usb-symbol',
                'color' => '#64748b',
                'spec_fields' => json_encode(['Tür (Dock/Klavye/Mouse/Kulaklık)', 'Bağlantı Tipi']),
                'display_order' => 11,
            ],
        ];

        foreach ($defaultCategories as $cat) {
            $exists = DB::table('asset_categories')->where('slug', $cat['slug'])->exists();
            if (!$exists) {
                DB::table('asset_categories')->insert(array_merge($cat, [
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // 9. Varsayılan IFS API Anahtarı Oluştur (Yoksa)
        $hasToken = DB::table('system_settings')->where('key', 'ifs_api_token')->exists();
        if (!$hasToken) {
            DB::table('system_settings')->insert([
                'key'        => 'ifs_api_token',
                'value'      => 'opsdock_ifs_' . Str::random(36),
                'group'      => 'ifs',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('system_settings')->insert([
                'key'        => 'ifs_api_enabled',
                'value'      => 'true',
                'group'      => 'ifs',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tickets', 'asset_id')) {
            Schema::table('tickets', function (Blueprint $table) {
                $table->dropConstrainedForeignId('asset_id');
            });
        }
        Schema::dropIfExists('asset_import_batches');
        Schema::dropIfExists('ifs_custody_items');
        Schema::dropIfExists('asset_assignments');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('asset_categories');
    }
};
