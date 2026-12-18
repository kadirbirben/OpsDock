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
        // 1. asset_categories tablosuna ifs_object_no ekle
        if (Schema::hasTable('asset_categories')) {
            Schema::table('asset_categories', function (Blueprint $table) {
                if (!Schema::hasColumn('asset_categories', 'ifs_object_no')) {
                    $table->string('ifs_object_no', 20)->nullable()->unique()->after('slug');
                }
            });
        }

        // 2. assets tablosuna IFS alanlarını ekle
        if (Schema::hasTable('assets')) {
            Schema::table('assets', function (Blueprint $table) {
                if (!Schema::hasColumn('assets', 'ifs_mch_code')) {
                    $table->string('ifs_mch_code', 120)->nullable()->index()->after('asset_tag');
                }
                if (!Schema::hasColumn('assets', 'ifs_sup_mch_code')) {
                    $table->string('ifs_sup_mch_code', 60)->nullable()->index()->after('ifs_mch_code');
                }
                if (!Schema::hasColumn('assets', 'group_id')) {
                    $table->string('group_id', 60)->nullable()->index()->after('ifs_sup_mch_code');
                }
                if (!Schema::hasColumn('assets', 'part_no')) {
                    $table->string('part_no', 120)->nullable()->after('model');
                }
                if (!Schema::hasColumn('assets', 'cost_center')) {
                    $table->string('cost_center', 100)->nullable()->index()->after('location');
                }
                if (!Schema::hasColumn('assets', 'purchase_price')) {
                    $table->decimal('purchase_price', 15, 2)->nullable()->after('purchase_date');
                }
                if (!Schema::hasColumn('assets', 'currency')) {
                    $table->string('currency', 10)->default('TRY')->after('purchase_price');
                }
                if (!Schema::hasColumn('assets', 'is_fixed_asset')) {
                    $table->boolean('is_fixed_asset')->default(true)->after('currency');
                }
                if (!Schema::hasColumn('assets', 'is_rented')) {
                    $table->boolean('is_rented')->default(false)->after('is_fixed_asset');
                }
                if (!Schema::hasColumn('assets', 'operational_status')) {
                    $table->string('operational_status', 60)->nullable()->after('status');
                }
                if (!Schema::hasColumn('assets', 'raw_payload')) {
                    $table->json('raw_payload')->nullable()->after('notes');
                }
                if (!Schema::hasColumn('assets', 'last_synced_at')) {
                    $table->timestamp('last_synced_at')->nullable()->after('raw_payload');
                }
            });
        }

        // 3. IT Lisans ve Sözleşmeler Tablosu (it_contracts)
        if (!Schema::hasTable('it_contracts')) {
            Schema::create('it_contracts', function (Blueprint $table) {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->string('document_no', 120)->unique(); // Belge No / Sözleşme No
                $table->string('document_description', 255); // Belge Tanımı
                $table->string('vendor_name', 255); // Cari Adı
                $table->string('vendor_no', 100)->nullable()->index(); // Cari No
                $table->string('company_code', 50)->nullable()->default('1'); // Şirket
                $table->date('valid_from')->nullable(); // Geçerlilik Başlangıç Tarihi
                $table->date('valid_to')->nullable()->index(); // Geçerlilik Bitiş Tarihi (Kritik!)
                $table->decimal('amount', 15, 2)->nullable(); // Tutar
                $table->string('currency', 10)->default('TRY'); // Döviz Kodu (TRY, USD, EUR)
                $table->string('document_type', 80)->nullable(); // Belge Türü (Sözleşme, Lisans, Bakım vb.)
                $table->string('license_type', 80)->nullable(); // Lisans Türü (Abonelik, Süresiz, Yıllık vb.)
                $table->string('license_source', 120)->nullable(); // Lisans Kaynağı
                $table->integer('quantity')->default(1); // Adet / Kullanıcı Sayısı
                $table->string('status', 30)->default('active')->index(); // active, expiring_soon, expired, cancelled
                $table->text('notes')->nullable();
                $table->json('raw_payload')->nullable();
                $table->timestamp('last_synced_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['status', 'valid_to'], 'idx_contracts_status_valid_to');
                $table->index(['vendor_name'], 'idx_contracts_vendor');
            });
        }

        // 4. IFS 17 Resmi Kategori (900-916) Seed / Eşleme
        $categories = [
            ['ifs_object_no' => '900', 'name' => 'Bilgisayar (PC & Laptop)', 'slug' => 'bilgisayar-900', 'code_prefix' => 'PC', 'icon' => 'bi-laptop', 'color' => '#0284c7', 'display_order' => 1],
            ['ifs_object_no' => '901', 'name' => 'Cep Telefonu', 'slug' => 'cep-telefonu-901', 'code_prefix' => 'TEL', 'icon' => 'bi-phone', 'color' => '#0d9488', 'display_order' => 2],
            ['ifs_object_no' => '902', 'name' => 'Sim Hattı & Data', 'slug' => 'sim-hatti-902', 'code_prefix' => 'SIM', 'icon' => 'bi-sim', 'color' => '#059669', 'display_order' => 3],
            ['ifs_object_no' => '903', 'name' => 'Monitör / Ekran', 'slug' => 'monitor-903', 'code_prefix' => 'MON', 'icon' => 'bi-display', 'color' => '#4f46e5', 'display_order' => 4],
            ['ifs_object_no' => '904', 'name' => 'Donanımlar & Çevre Birimleri', 'slug' => 'donanimlar-904', 'code_prefix' => 'DON', 'icon' => 'bi-cpu', 'color' => '#64748b', 'display_order' => 5],
            ['ifs_object_no' => '905', 'name' => 'Tablet', 'slug' => 'tablet-905', 'code_prefix' => 'TAB', 'icon' => 'bi-tablet-landscape', 'color' => '#7c3aed', 'display_order' => 6],
            ['ifs_object_no' => '906', 'name' => 'Dahili Telefonlar (IP / Sabit)', 'slug' => 'dahili-telefonlar-906', 'code_prefix' => 'IPF', 'icon' => 'bi-telephone', 'color' => '#0891b2', 'display_order' => 7],
            ['ifs_object_no' => '907', 'name' => 'Harddisk & Depolama', 'slug' => 'harddisk-907', 'code_prefix' => 'HDD', 'icon' => 'bi-hdd', 'color' => '#b45309', 'display_order' => 8],
            ['ifs_object_no' => '908', 'name' => 'Klavye', 'slug' => 'klavye-908', 'code_prefix' => 'KEY', 'icon' => 'bi-keyboard', 'color' => '#475569', 'display_order' => 9],
            ['ifs_object_no' => '909', 'name' => 'Mouse / Fare', 'slug' => 'mouse-909', 'code_prefix' => 'MOU', 'icon' => 'bi-mouse', 'color' => '#64748b', 'display_order' => 10],
            ['ifs_object_no' => '910', 'name' => 'Dönüştürücüler & Adaptörler', 'slug' => 'donusturuculer-910', 'code_prefix' => 'ADP', 'icon' => 'bi-plugin', 'color' => '#9333ea', 'display_order' => 11],
            ['ifs_object_no' => '911', 'name' => 'Televizyon / Sunum Ekranı', 'slug' => 'televizyon-911', 'code_prefix' => 'TV', 'icon' => 'bi-tv', 'color' => '#2563eb', 'display_order' => 12],
            ['ifs_object_no' => '912', 'name' => 'Yazıcılar & Plotter', 'slug' => 'yazicilar-912', 'code_prefix' => 'PRN', 'icon' => 'bi-printer', 'color' => '#ea580c', 'display_order' => 13],
            ['ifs_object_no' => '913', 'name' => 'Access Point (Wi-Fi)', 'slug' => 'access-point-913', 'code_prefix' => 'WIFI', 'icon' => 'bi-wifi', 'color' => '#16a34a', 'display_order' => 14],
            ['ifs_object_no' => '914', 'name' => 'Ağ Anahtarı (Switch)', 'slug' => 'switch-914', 'code_prefix' => 'SWT', 'icon' => 'bi-ethernet', 'color' => '#dc2626', 'display_order' => 15],
            ['ifs_object_no' => '915', 'name' => 'Server / Fiziksel Sunucu', 'slug' => 'server-915', 'code_prefix' => 'SRV', 'icon' => 'bi-hdd-rack', 'color' => '#1e293b', 'display_order' => 16],
            ['ifs_object_no' => '916', 'name' => 'Projeksiyon & Kamera', 'slug' => 'projeksiyon-kamera-916', 'code_prefix' => 'CAM', 'icon' => 'bi-camera-video', 'color' => '#c026d3', 'display_order' => 17],
        ];

        foreach ($categories as $cat) {
            DB::table('asset_categories')->updateOrInsert(
                ['ifs_object_no' => $cat['ifs_object_no']],
                [
                    'name' => $cat['name'],
                    'slug' => $cat['slug'],
                    'code_prefix' => $cat['code_prefix'],
                    'icon' => $cat['icon'],
                    'color' => $cat['color'],
                    'display_order' => $cat['display_order'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('it_contracts');
    }
};
