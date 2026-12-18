<?php

namespace App\Enums;

enum ServiceModule: string
{
    case IT = 'it';
    case ERP = 'erp';
    case ADMINISTRATIVE = 'administrative';

    public function label(): string
    {
        return match ($this) {
            self::IT => 'BT Talep Portalı',
            self::ERP => 'ERP Talep Portalı',
            self::ADMINISTRATIVE => 'İdari İşler Portalı',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::IT => 'BT',
            self::ERP => 'ERP',
            self::ADMINISTRATIVE => 'İdari İşler',
        };
    }

    public function tag(): string
    {
        return match ($this) {
            self::IT => 'BT DESTEK MASASI',
            self::ERP => 'ERP DESTEK MASASI',
            self::ADMINISTRATIVE => 'İDARİ İŞLER MASASI',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::IT => 'bi-laptop',
            self::ERP => 'bi-database-fill-gear',
            self::ADMINISTRATIVE => 'bi-building-gear',
        };
    }

    public function iconClass(): string
    {
        return match ($this) {
            self::IT => 'icon-it',
            self::ERP => 'icon-erp',
            self::ADMINISTRATIVE => 'icon-admin',
        };
    }

    public function iconColor(): string
    {
        return match ($this) {
            self::IT => '#0284c7',
            self::ERP => '#7c3aed',
            self::ADMINISTRATIVE => '#0d9488',
        };
    }

    public function ticketPrefix(): string
    {
        return match ($this) {
            self::IT => 'TK-',
            self::ERP => 'ERP-',
            self::ADMINISTRATIVE => 'ID-',
        };
    }

    public function btnNewText(): string
    {
        return match ($this) {
            self::IT => 'Yeni BT Talebi Aç',
            self::ERP => 'Yeni ERP Talebi Aç',
            self::ADMINISTRATIVE => 'Yeni İdari Talep Aç',
        };
    }

    public function btnSubmitText(): string
    {
        return match ($this) {
            self::IT => 'BT Talebini Gönder',
            self::ERP => 'ERP Talebini Gönder',
            self::ADMINISTRATIVE => 'İdari Talebi Gönder',
        };
    }

    public function titleNewText(): string
    {
        return match ($this) {
            self::IT => 'Yeni BT Talebi Oluştur',
            self::ERP => 'Yeni ERP Talebi Oluştur',
            self::ADMINISTRATIVE => 'Yeni İdari Talep Oluştur',
        };
    }

    public function headerDesc(): string
    {
        return match ($this) {
            self::IT => 'Bu form doğrudan BT uzman ekibinin çalışma havuzuna iletilecektir.',
            self::ERP => 'Bu form doğrudan ERP uzman ekibinin çalışma havuzuna iletilecektir.',
            self::ADMINISTRATIVE => 'Bu form herhangi bir onaya girmeden doğrudan İdari İşler uzman ekibinin çalışma havuzuna iletilecektir.',
        };
    }

    /**
     * Modüle özel arıza kategorileri — DB'den dinamik olarak okunur
     */
    public function incidentCategories(): array
    {
        return \App\Models\TicketCategory::active()
            ->forModule($this->value)
            ->forType('incident')
            ->orderBy('display_order')
            ->pluck('name')
            ->toArray();
    }

    /**
     * Modüle özel hizmet talebi kategorileri — DB'den dinamik olarak okunur
     */
    public function serviceRequestCategories(): array
    {
        return \App\Models\TicketCategory::active()
            ->forModule($this->value)
            ->forType('service_request')
            ->orderBy('display_order')
            ->pluck('name')
            ->toArray();
    }

    public function categories(): array
    {
        return array_merge($this->incidentCategories(), $this->serviceRequestCategories());
    }

    /**
     * Güvenli fallback ile string'den enum çözümleme
     */
    public static function fromSafe(?string $value): self
    {
        return self::tryFrom($value ?? 'it') ?? self::IT;
    }
}
