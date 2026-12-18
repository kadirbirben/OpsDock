<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->string('module', 30);
            $table->string('ticket_type', 30);
            $table->string('name', 200);
            $table->boolean('requires_approval')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('display_order')->default(0);
            $table->timestamps();
            $table->index(['module', 'ticket_type', 'is_active'], 'idx_ticket_categories_lookup');
        });

        $now = now();
        $categories = [
            ['module' => 'it', 'ticket_type' => 'incident', 'name' => 'Bilgisayar / Donanım Arızası', 'requires_approval' => false, 'display_order' => 1],
            ['module' => 'it', 'ticket_type' => 'incident', 'name' => 'Ağ & İnternet Bağlantı Sorunu', 'requires_approval' => false, 'display_order' => 2],
            ['module' => 'it', 'ticket_type' => 'incident', 'name' => 'E-Posta & Hesap Açılışı', 'requires_approval' => false, 'display_order' => 3],
            ['module' => 'it', 'ticket_type' => 'incident', 'name' => 'Yazıcı / Tarayıcı Arızası', 'requires_approval' => false, 'display_order' => 4],
            ['module' => 'it', 'ticket_type' => 'incident', 'name' => 'Sistem & Sunucu Erişimi', 'requires_approval' => false, 'display_order' => 5],
            ['module' => 'it', 'ticket_type' => 'incident', 'name' => 'Diğer Donanım / Yazılım Sorunları', 'requires_approval' => false, 'display_order' => 6],
            ['module' => 'it', 'ticket_type' => 'service_request', 'name' => 'Zimmet / Cihaz & Monitör Talebi', 'requires_approval' => true, 'display_order' => 1],
            ['module' => 'it', 'ticket_type' => 'service_request', 'name' => 'Yetki & Ortak Klasör İzni', 'requires_approval' => true, 'display_order' => 2],
            ['module' => 'it', 'ticket_type' => 'service_request', 'name' => 'Yeni Lisans / Program Kurulumu', 'requires_approval' => true, 'display_order' => 3],
            ['module' => 'it', 'ticket_type' => 'service_request', 'name' => 'Yeni Personel E-Posta / Hesap Açılışı', 'requires_approval' => true, 'display_order' => 4],
            ['module' => 'it', 'ticket_type' => 'service_request', 'name' => 'Donanım Yükseltme / Değişim Talebi', 'requires_approval' => true, 'display_order' => 5],
            ['module' => 'it', 'ticket_type' => 'service_request', 'name' => 'Diğer BT Hizmet Talepleri', 'requires_approval' => false, 'display_order' => 6],
            ['module' => 'erp', 'ticket_type' => 'incident', 'name' => 'ERP Modül & Ekran Hatası', 'requires_approval' => false, 'display_order' => 1],
            ['module' => 'erp', 'ticket_type' => 'incident', 'name' => 'E-Fatura & Entegrasyon Hatası', 'requires_approval' => false, 'display_order' => 2],
            ['module' => 'erp', 'ticket_type' => 'incident', 'name' => 'Hatalı Kayıt & Canlı Veri Düzeltme', 'requires_approval' => false, 'display_order' => 3],
            ['module' => 'erp', 'ticket_type' => 'incident', 'name' => 'ERP Rapor / Ekran Donması', 'requires_approval' => false, 'display_order' => 4],
            ['module' => 'erp', 'ticket_type' => 'incident', 'name' => 'Diğer ERP Hataları', 'requires_approval' => false, 'display_order' => 5],
            ['module' => 'erp', 'ticket_type' => 'service_request', 'name' => 'Yeni Rapor & Dashboard Talebi', 'requires_approval' => true, 'display_order' => 1],
            ['module' => 'erp', 'ticket_type' => 'service_request', 'name' => 'Yeni Form & Ekran Tasarımı', 'requires_approval' => true, 'display_order' => 2],
            ['module' => 'erp', 'ticket_type' => 'service_request', 'name' => 'ERP Kullanıcı Hesabı & Modül Yetkilendirme', 'requires_approval' => true, 'display_order' => 3],
            ['module' => 'erp', 'ticket_type' => 'service_request', 'name' => 'Satınalma / Stok / Muhasebe Süreç İyileştirme', 'requires_approval' => true, 'display_order' => 4],
            ['module' => 'erp', 'ticket_type' => 'service_request', 'name' => 'Diğer ERP Geliştirme Talepleri', 'requires_approval' => false, 'display_order' => 5],
            ['module' => 'administrative', 'ticket_type' => 'incident', 'name' => 'Ofis / Bina Bakım & Onarım (Klima, Aydınlatma, Su)', 'requires_approval' => false, 'display_order' => 1],
            ['module' => 'administrative', 'ticket_type' => 'incident', 'name' => 'Sıhhi Tesisat & Elektrik Arızası', 'requires_approval' => false, 'display_order' => 2],
            ['module' => 'administrative', 'ticket_type' => 'incident', 'name' => 'Mobilya & Marangozluk İşleri', 'requires_approval' => false, 'display_order' => 3],
            ['module' => 'administrative', 'ticket_type' => 'incident', 'name' => 'Diğer Tesis / Bina Arızaları', 'requires_approval' => false, 'display_order' => 4],
            ['module' => 'administrative', 'ticket_type' => 'service_request', 'name' => 'Şirket Aracı & Şoförlü Servis Talebi', 'requires_approval' => false, 'display_order' => 1],
            ['module' => 'administrative', 'ticket_type' => 'service_request', 'name' => 'Şehir İçi / Dışı Misafir Transferi', 'requires_approval' => false, 'display_order' => 2],
            ['module' => 'administrative', 'ticket_type' => 'service_request', 'name' => 'Kırtasiye & Ofis Sarf Malzeme Talebi', 'requires_approval' => false, 'display_order' => 3],
            ['module' => 'administrative', 'ticket_type' => 'service_request', 'name' => 'Kargo & Kurye İşlemleri', 'requires_approval' => false, 'display_order' => 4],
            ['module' => 'administrative', 'ticket_type' => 'service_request', 'name' => 'Temizlik & Ofis Düzenleme Talebi', 'requires_approval' => false, 'display_order' => 5],
            ['module' => 'administrative', 'ticket_type' => 'service_request', 'name' => 'Toplantı Salonu & İkram Hazırlığı', 'requires_approval' => false, 'display_order' => 6],
            ['module' => 'administrative', 'ticket_type' => 'service_request', 'name' => 'Diğer İdari Hizmet Talepleri', 'requires_approval' => false, 'display_order' => 7],
        ];

        foreach ($categories as $cat) {
            DB::table('ticket_categories')->insert(array_merge($cat, [
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_categories');
    }
};
