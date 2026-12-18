<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            if (!Schema::hasColumn('departments', 'ldap_ou')) {
                $table->string('ldap_ou')->nullable()->unique()->after('public_id');
            }
            if (!Schema::hasColumn('departments', 'manager_id')) {
                $table->foreignId('manager_id')->nullable()->after('description')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('departments', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('manager_id');
            }
        });

        // Mevcut manager_user_id ve status verilerini aktar
        if (Schema::hasColumn('departments', 'manager_user_id')) {
            DB::statement('UPDATE departments SET manager_id = manager_user_id WHERE manager_id IS NULL AND manager_user_id IS NOT NULL');
        }
        if (Schema::hasColumn('departments', 'status')) {
            DB::statement('UPDATE departments SET is_active = status WHERE status IS NOT NULL');
        }

        // Haritalama sözlüğü: Görünen İsim / Kod -> AD ldap_ou ham değeri
        $ouMap = [
            'Bilgi Teknolojileri' => 'IT',
            'Satın Alma Direktörlüğü' => 'Dept_Satin_Alma',
            'Finans & Mali İşler' => 'Dept_Finans',
            'İnsan Kaynakları' => 'Dept_IK',
            'Muhasebe' => 'Dept_Muhasebe',
            'Kalite Kontrol' => 'Dept_KaliteKontrol',
            'Gemi Üretim Direktörlüğü' => 'Dept_Uretim',
            'Depo & Lojistik' => 'Dept_Depo',
            'Dizayn & Mühendislik' => 'Dept_Dizayn',
            'Teknik Hizmetler' => 'Dept_Teknik',
            'Planlama & Proje' => 'Dept_Planlama',
            'İnşaat & Yapı' => 'Dept_Insaat',
            'Güvenlik & Saha Emniyeti' => 'Dept_Guvenlik',
            'İş Sağlığı ve Güvenliği (İSG)' => 'Dept_ISG',
            'ERP & Sistem Yönetimi' => 'erp',
            'Sağlık & Revir' => 'Dept_Revir',
            'Plan & Keşif' => 'Dept_Plan_Kesif',
            'Üst Yönetim' => 'Yonetim_Izinli',
            'Danışman & Dış Hizmetler' => 'Danisman_Firmalar',
            'IFS Danışmanlık' => 'Dept_Asyst_IFS',
            'Bakım & Onarım' => 'Bakim_Onarim',
            'Altyapı & İnşaat' => 'Altyapi_Insaat',
            'Genel' => 'Users',
        ];

        foreach ($ouMap as $name => $ou) {
            DB::table('departments')->where('name', $name)->whereNull('ldap_ou')->update(['ldap_ou' => $ou]);
        }

        // Kalan ve eşleşmeyen kayıtlar için code veya varsayılan OU ataması yap
        $remaining = DB::table('departments')->whereNull('ldap_ou')->get();
        foreach ($remaining as $dept) {
            $fallbackOu = !empty($dept->code) ? $dept->code : 'OU_' . $dept->id;
            DB::table('departments')->where('id', $dept->id)->update(['ldap_ou' => $fallbackOu]);
        }
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            if (Schema::hasColumn('departments', 'ldap_ou')) {
                $table->dropColumn('ldap_ou');
            }
            if (Schema::hasColumn('departments', 'manager_id')) {
                $table->dropForeign(['manager_id']);
                $table->dropColumn('manager_id');
            }
            if (Schema::hasColumn('departments', 'is_active')) {
                $table->dropColumn('is_active');
            }
        });
    }
};
