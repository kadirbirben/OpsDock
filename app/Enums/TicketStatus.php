<?php

namespace App\Enums;

enum TicketStatus: string
{
    case NEW = "new";
    case ASSIGNED = "assigned";
    case IN_PROGRESS = "in_progress";
    case IN_REPAIR = "in_repair";
    case WAITING_USER = "waiting_user";
    case ON_HOLD = "on_hold";
    case SOLVED = "solved";
    case CLOSED = "closed";
    case CANCELLED = "cancelled";
    case WAITING_MANAGER = "waiting_manager";

    /**
     * Kurumsal Türkçe durum etiketi (Uzun ve Açıklayıcı)
     */
    public function label(): string
    {
        return match ($this) {
            self::NEW => "Yeni Talep (İşlem Bekliyor)",
            self::ASSIGNED => "Talep Ataması yapılmıştır.",
            self::IN_PROGRESS => "Talep İşlemde / İnceleniyor",
            self::IN_REPAIR => "Yapım ve Onarım Aşamasındadır",
            self::WAITING_USER => "Kullanıcıdan Yanıt Bekleniyor",
            self::ON_HOLD => "Talep Beklemeye Alınmıştır",
            self::SOLVED, self::CLOSED => "Talep Çözülmüştür",
            self::CANCELLED => "Talep İptal Edilmiştir",
            self::WAITING_MANAGER => "Yönetici Onayı Bekliyor",
        };
    }

    /**
     * E-Posta Başlıkları ve Kısa Rozetler için Kısa Türkçe Ad
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::NEW => "Yeni",
            self::ASSIGNED => "Atandı",
            self::IN_PROGRESS => "İşlemde",
            self::IN_REPAIR => "Yapım ve Onarımda",
            self::WAITING_USER => "Kullanıcı Yanıtı Bekleniyor",
            self::ON_HOLD => "Beklemeye Alındı",
            self::SOLVED => "Çözüldü",
            self::CLOSED => "Kapatıldı",
            self::CANCELLED => "İptal Edildi",
            self::WAITING_MANAGER => "Yönetici Onayı Bekliyor",
        };
    }

    /**
     * OpsDock Kurumsal Tema Uyumlu HEX Renk Kodu
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::NEW => "#0d5bd7",           // Kurumsal Mavi
            self::ASSIGNED => "#00b4d8",      // Cyan / Camgöbeği
            self::IN_PROGRESS => "#0284c7",   // Orta Mavi / Sky
            self::IN_REPAIR => "#d97706",     // Kehribar / Turuncu
            self::WAITING_USER => "#7c3aed",   // Mor
            self::ON_HOLD => "#475569",       // Koyu Gri / Slate
            self::SOLVED, self::CLOSED => "#16a34a", // Zümrüt Yeşili
            self::CANCELLED => "#dc2626",     // Kırmızı
            self::WAITING_MANAGER => "#eab308",// Sarı
        };
    }

    /**
     * Havuz Tablosu Nokta Göstergesi CSS Sınıfı
     */
    public function dotClass(): string
    {
        return match ($this) {
            self::NEW => "dot-new",
            self::ASSIGNED => "dot-assigned",
            self::IN_PROGRESS => "dot-progress",
            self::IN_REPAIR => "dot-repair",
            self::WAITING_USER => "dot-wait",
            self::ON_HOLD => "dot-hold",
            self::SOLVED, self::CLOSED => "dot-solved",
            self::CANCELLED => "dot-cancelled",
            self::WAITING_MANAGER => "dot-wait",
        };
    }

    /**
     * Bootstrap Badge CSS Sınıfı
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::NEW => "bg-primary",
            self::ASSIGNED => "bg-info text-dark",
            self::IN_PROGRESS => "bg-warning text-dark",
            self::IN_REPAIR => "bg-warning text-dark border border-warning",
            self::WAITING_USER => "bg-secondary",
            self::ON_HOLD => "bg-dark",
            self::SOLVED, self::CLOSED => "bg-success",
            self::CANCELLED => "bg-danger",
            self::WAITING_MANAGER => "bg-warning text-dark",
        };
    }

    /**
     * Bootstrap İkonu
     */
    public function icon(): string
    {
        return match ($this) {
            self::NEW => "bi-stars",
            self::ASSIGNED => "bi-person-check",
            self::IN_PROGRESS => "bi-gear-wide-connected",
            self::IN_REPAIR => "bi-tools",
            self::WAITING_USER => "bi-question-circle",
            self::ON_HOLD => "bi-pause-circle",
            self::SOLVED, self::CLOSED => "bi-check2-circle",
            self::CANCELLED => "bi-x-circle",
            self::WAITING_MANAGER => "bi-hourglass-split",
        };
    }

    /**
     * Talep Kapatılmış/Arşivlenmiş mi?
     */
    public function isClosed(): bool
    {
        return in_array($this, [self::SOLVED, self::CLOSED, self::CANCELLED]);
    }

    /**
     * Talep Açık/Aktif mi?
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::NEW, self::ASSIGNED, self::IN_PROGRESS, self::IN_REPAIR, self::WAITING_USER, self::ON_HOLD]);
    }

    /**
     * Statik Çevirici (Güvenli String -> Label)
     */
    public static function getLabel(?string $value): string
    {
        if (!$value) return "Belirtilmedi";
        return self::tryFrom($value)?->label() ?? $value;
    }

    /**
     * Statik Renk Çevirici (Güvenli String -> Color)
     */
    public static function getColor(?string $value): string
    {
        if (!$value) return "#64748b";
        return self::tryFrom($value)?->badgeColor() ?? "#0284c7";
    }
}
