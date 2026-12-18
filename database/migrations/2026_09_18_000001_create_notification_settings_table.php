<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->string('event_key')->unique();
            $table->string('label');
            $table->string('description')->nullable();
            $table->string('mail_class')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // 10 varsayılan bildirim olayını ekle
        $defaults = [
            [
                'event_key' => 'ticket_created',
                'label' => 'Yeni Talep Açıldı Bildirimi (Talep Sahibine)',
                'description' => 'Kullanıcı yeni bir destek talebi açtığında talep onay ve numara bilgisini talep sahibine iletir.',
                'mail_class' => 'TicketCreatedMail',
                'is_enabled' => true,
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_key' => 'it_team_notification',
                'label' => 'Ekip Havuzu Yeni Talep Bildirimi',
                'description' => 'Onay gerektirmeyen veya onaylanan yeni bir talep ilgili departman (BT, ERP, İdari İşler) havuzuna düştüğünde uzman ekibe bildirir.',
                'mail_class' => 'ItTeamNotificationMail',
                'is_enabled' => true,
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_key' => 'manager_approval',
                'label' => 'Yönetici Onay İstek Bildirimi',
                'description' => 'Onay gerektiren taleplerde 1. veya 2. aşama birim yöneticisine tek tıkla e-posta onay/ret bağlantısı gönderir.',
                'mail_class' => 'ManagerApprovalMail',
                'is_enabled' => true,
                'sort_order' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_key' => 'ticket_approval_result',
                'label' => 'Yönetici Onay / Ret Sonuç Bildirimi',
                'description' => 'Yönetici talebi onayladığında veya gerekçeyle reddettiğinde talep sahibine karar bilgisini iletir.',
                'mail_class' => 'TicketApprovalResultMail',
                'is_enabled' => true,
                'sort_order' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_key' => 'ticket_assigned',
                'label' => 'Talep Personele Atandı Bildirimi',
                'description' => 'Bir talep doğrudan bir uzmana atandığında veya uzman tarafından sahiplenildiğinde personele bildirir.',
                'mail_class' => 'TicketAssignedMail',
                'is_enabled' => true,
                'sort_order' => 5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_key' => 'ticket_comment',
                'label' => 'Talebe Yorum / Not Eklendi Bildirimi',
                'description' => 'Talebe yeni bir yanıt, mesaj veya not girildiğinde karşı tarafa (talep sahibi veya uzmana) bildirir.',
                'mail_class' => 'TicketCommentMail',
                'is_enabled' => true,
                'sort_order' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_key' => 'ticket_status_updated',
                'label' => 'Talep Durumu Güncellendi Bildirimi',
                'description' => 'Talep işleme alındığında, bekletildiğinde veya tedarikçi aşamasına geçtiğinde talep sahibine bildirir.',
                'mail_class' => 'TicketStatusUpdatedMail',
                'is_enabled' => true,
                'sort_order' => 7,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_key' => 'ticket_solved',
                'label' => 'Talep Çözüldü Bildirimi',
                'description' => 'Talep çözüldü statüsüne alındığında çözüm notu ile birlikte talep sahibine bilgilendirme yapar.',
                'mail_class' => 'TicketSolvedMail',
                'is_enabled' => true,
                'sort_order' => 8,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_key' => 'critical_alert',
                'label' => 'Kritik / Acil Talep Alarm Bildirimi',
                'description' => 'Önceliği Acil veya Yüksek olarak seçilen taleplerde uzman ekibe anlık kritik uyarı gönderir.',
                'mail_class' => 'CriticalTicketAlertMail',
                'is_enabled' => true,
                'sort_order' => 9,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_key' => 'security_alert',
                'label' => 'Sistem Güvenlik İhlali Alarmı',
                'description' => 'Brute-force şifre denemesi veya kritik güvenlik olayı tespit edildiğinde sistem yöneticilerine alarm iletir.',
                'mail_class' => 'SecurityAlertMail',
                'is_enabled' => true,
                'sort_order' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('notification_settings')->insert($defaults);
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
