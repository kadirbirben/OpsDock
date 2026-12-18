@extends('layouts.app')

@section('title', 'Helpdesk Destek Talepleri | OpsDock')

@section('content')
@php
    $authUser = auth()->user();
@endphp

<style>
    /* ================= OpsDock KURUMSAL TEMA UYUMLU HAVUZ ================= */
    .page-header-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 24px;
    }
    .btn-ys-primary {
        background: linear-gradient(135deg, var(--ys-blue), var(--ys-cyan));
        color: #fff;
        border: none;
        border-radius: 12px;
        padding: 10px 18px;
        font-size: 13.5px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(13, 91, 215, 0.25);
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .btn-ys-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(13, 91, 215, 0.35);
        color: #fff;
    }

    /* 1. TEMA UYUMLU KPI SAYAÇLARI */
    .ys-kpi-card {
        background: var(--ys-card);
        border: 1px solid var(--ys-border);
        border-radius: var(--ys-radius);
        box-shadow: var(--ys-shadow);
        padding: 16px 20px;
        cursor: pointer;
        position: relative;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 100%;
    }
    .ys-kpi-card:hover {
        transform: translateY(-3px);
        border-color: #cbd5e1;
    }
    .ys-kpi-card.active {
        border-color: var(--ys-blue);
        box-shadow: 0 8px 24px rgba(13, 91, 215, 0.12);
    }
    .ys-kpi-card.active::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 3.5px;
        background: linear-gradient(90deg, var(--ys-blue), var(--ys-cyan));
        border-radius: 0 0 var(--ys-radius) var(--ys-radius);
    }
    .kpi-val {
        font-size: 28px;
        font-weight: 800;
        color: var(--ys-navy);
        line-height: 1;
        letter-spacing: -0.02em;
    }
    .kpi-lbl {
        font-size: 13px;
        font-weight: 700;
        color: var(--ys-text);
        margin-top: 6px;
    }
    .kpi-sub {
        font-size: 11.5px;
        color: var(--ys-muted);
        margin-top: 2px;
    }
    .kpi-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #f0f5ff;
        color: var(--ys-blue);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        border: 1px solid #e0ebff;
        flex-shrink: 0;
    }
    .ys-kpi-card.active .kpi-icon-box {
        background: linear-gradient(135deg, var(--ys-blue), var(--ys-cyan));
        color: #ffffff;
        border-color: transparent;
    }

    /* 2. TEMA UYUMLU ARAÇ ÇUBUĞU (SEKMELER & ARAMA) */
    .ys-toolbar {
        background: var(--ys-card);
        border: 1px solid var(--ys-border);
        border-radius: var(--ys-radius);
        box-shadow: 0 2px 10px rgba(7, 29, 56, 0.03);
        padding: 8px 12px;
        margin-bottom: 16px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
    }
    .ys-tabs-nav {
        display: inline-flex;
        gap: 4px;
        flex-wrap: wrap;
    }
    .ys-tab-link {
        border: none;
        background: transparent;
        color: var(--ys-muted);
        font-size: 13px;
        font-weight: 600;
        padding: 8px 14px;
        border-radius: 9px;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }
    .ys-tab-link:hover {
        color: var(--ys-navy);
        background: #f0f4fa;
    }
    .ys-tab-link.active {
        color: var(--ys-navy);
        background: #eaf1fb;
        font-weight: 700;
    }
    .ys-tab-badge {
        font-size: 11px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 6px;
        background: #dbe6f5;
        color: var(--ys-navy);
    }
    .ys-tab-link.active .ys-tab-badge {
        background: var(--ys-blue);
        color: #ffffff;
    }

    .ys-search-input {
        position: relative;
        min-width: 250px;
    }
    .ys-search-input i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--ys-muted);
        font-size: 13px;
    }
    .ys-search-input input {
        width: 100%;
        padding: 7px 10px 7px 34px;
        border: 1px solid var(--ys-border);
        background: #f8fafc;
        border-radius: 8px;
        font-size: 12.5px;
        color: var(--ys-text);
        outline: none;
    }
    .ys-search-input input:focus {
        background: #fff;
        border-color: var(--ys-blue);
    }

    /* 3. TEMA İLE BİREBİR UYUMLU TABLO */
    .ys-table-card {
        background: var(--ys-card);
        border: 1px solid var(--ys-border);
        border-radius: var(--ys-radius);
        box-shadow: var(--ys-shadow);
        overflow: hidden;
    }
    .ys-ticket-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
    }
    .ys-ticket-table thead th {
        background: #f8fafc;
        color: var(--ys-muted);
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 13px 18px;
        border-bottom: 1px solid var(--ys-border);
        white-space: nowrap;
    }
    .ys-ticket-table tbody tr {
        border-bottom: 1px solid var(--ys-border);
        transition: background 0.12s ease;
    }
    .ys-ticket-table tbody tr:last-child {
        border-bottom: none;
    }
    .ys-ticket-table tbody tr:hover {
        background: #f8faff;
    }
    .ys-ticket-table td {
        padding: 14px 18px;
        vertical-align: middle;
        font-size: 13px;
    }

    /* BİLET NUMARASI VE TÜRÜ */
    .ys-t-code {
        font-family: 'JetBrains Mono', monospace;
        font-weight: 700;
        font-size: 13px;
        color: var(--ys-blue);
        text-decoration: none;
    }
    .ys-t-code:hover {
        text-decoration: underline;
    }
    .ys-type-tag {
        font-size: 10px;
        font-weight: 700;
        color: var(--ys-muted);
        background: #f0f4fa;
        border: 1px solid #dfe7f2;
        padding: 2px 7px;
        border-radius: 5px;
        display: inline-block;
        margin-top: 3px;
    }

    /* KONU & KATEGORİ */
    .ys-subject {
        font-weight: 700;
        color: var(--ys-navy);
        text-decoration: none;
        display: block;
        margin-bottom: 3px;
        font-size: 13.5px;
    }
    .ys-subject:hover {
        color: var(--ys-blue);
    }
    .ys-meta-info {
        font-size: 11.5px;
        color: var(--ys-muted);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    /* KULLANICI / PERSONEL */
    .ys-person {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .ys-avatar-init {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: #eef4fc;
        color: var(--ys-navy);
        border: 1px solid #dbe6f5;
        font-weight: 800;
        font-size: 11.5px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .ys-person-name {
        font-weight: 700;
        color: var(--ys-navy);
        font-size: 13px;
        line-height: 1.2;
    }
    .ys-person-sub {
        font-size: 11px;
        color: var(--ys-muted);
    }

    /* TEMA İLE UYUMLU DURUM GÖSTERGELERİ */
    .ys-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 12px;
        font-weight: 600;
        color: var(--ys-navy);
    }
    .ys-status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .dot-new { background: var(--ys-blue); box-shadow: 0 0 0 3px rgba(13, 91, 215, 0.15); }
    .dot-assigned { background: var(--ys-cyan); }
    .dot-progress { background: #0284c7; }
    .dot-repair { background: #d97706; }
    .dot-wait { background: #7c3aed; }
    .dot-hold { background: #475569; }
    .dot-solved { background: #16a34a; }
    .dot-cancelled { background: #dc2626; }

    .ys-approval-note {
        font-size: 11px;
        color: #16a34a;
        display: flex;
        align-items: center;
        gap: 3px;
        margin-top: 3px;
        font-weight: 500;
    }
    .ys-approval-note-wait {
        font-size: 11px;
        color: #d97706;
        display: flex;
        align-items: center;
        gap: 3px;
        margin-top: 3px;
        font-weight: 500;
    }
    .ys-approval-note-reject {
        font-size: 11px;
        color: #dc2626;
        display: flex;
        align-items: center;
        gap: 3px;
        margin-top: 3px;
        font-weight: 500;
    }

    /* AKSİYON BUTONLARI */
    .btn-ys-action {
        background: #ffffff;
        border: 1px solid var(--ys-border);
        color: var(--ys-navy);
        font-size: 12px;
        font-weight: 700;
        padding: 6px 14px;
        border-radius: 8px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.15s ease;
    }
    .btn-ys-action:hover {
        background: var(--ys-navy);
        border-color: var(--ys-navy);
        color: #ffffff;
    }

    /* KAPATILAN / ÇÖZÜLEN TALEPLER SAKİN ARŞİV STİLİ */
    .tr-closed {
        opacity: 0.65;
        background: #fafbfc;
    }
    .tr-closed:hover {
        opacity: 1;
        background: #f4f6fa;
    }
    .tr-closed .ys-subject {
        color: var(--ys-muted);
        font-weight: 600;
    }

    /* GELİŞMİŞ FİLTRE PANELİ & TOPLU İŞLEM BARI */
    .ys-filter-panel {
        background: var(--ys-card);
        border: 1px solid var(--ys-border);
        border-radius: var(--ys-radius);
        box-shadow: 0 2px 8px rgba(7, 29, 56, 0.04);
        padding: 14px 18px;
        margin-bottom: 16px;
    }
    .ys-filter-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        color: var(--ys-muted);
        letter-spacing: 0.04em;
        margin-bottom: 4px;
        display: block;
    }
    .ys-bulk-bar {
        position: fixed;
        bottom: 24px;
        left: 50%;
        transform: translateX(-50%);
        background: #0f172a;
        color: #fff;
        border-radius: 14px;
        padding: 12px 24px;
        z-index: 1050;
        box-shadow: 0 12px 35px rgba(0, 0, 0, 0.4);
        border: 1px solid rgba(255, 255, 255, 0.15);
        min-width: 620px;
        max-width: 92vw;
        animation: slideUp 0.25s ease-out;
    }
    @keyframes slideUp {
        from { transform: translate(-50%, 80px); opacity: 0; }
        to { transform: translate(-50%, 0); opacity: 1; }
    }
</style>

<div class="page-header-row">
    <div>
        <span class="ys-eyebrow">{{ $moduleEnum->tag() }}</span>
        <h1 class="ys-page-title">{{ $authUser->canManageModule($activeModule) ? ($moduleEnum->shortLabel() . ' Destek Masası') : ($moduleEnum->shortLabel() . ' Destek Taleplerim') }}</h1>
        <p class="text-secondary mb-0">{{ $moduleEnum->headerDesc() }}</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('portal') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 shadow-sm fw-bold" style="font-size: 13px;" title="Farklı bir hizmet masasına geçmek için tıklayın">
            <i class="bi bi-grid-3x3-gap-fill text-primary"></i>
            <span>⊞ Hizmet Masasını Değiştir</span>
        </a>
        <a href="{{ route('tickets.create', ['module' => $activeModule]) }}" class="btn-ys-primary">
            <i class="bi bi-plus-lg"></i>{{ $moduleEnum->btnNewText() }}
        </a>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if(session('warning'))
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('warning') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<!-- 1. TIKLANABİLİR KURUMSAL KPI SAYAÇLARI -->
<div class="row g-3 mb-4">
    <!-- Toplam Talep -->
    <div class="col-6 col-md-3">
        <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'all']) }}" class="text-decoration-none">
            <div class="ys-kpi-card {{ $tab === 'all' ? 'active' : '' }}">
                <div>
                    <div class="kpi-val">{{ $stats['total'] }}</div>
                    <div class="kpi-lbl">{{ $authUser->isStandardUser() ? 'Benim Taleplerim' : 'Toplam Talep' }}</div>
                    <div class="kpi-sub">Kayıtlı tüm talepler</div>
                </div>
                <div class="kpi-icon-box"><i class="bi bi-inbox-fill"></i></div>
            </div>
        </a>
    </div>

    <!-- Çözüm Bekleyen Açık Talepler -->
    <div class="col-6 col-md-3">
        <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'open_active']) }}" class="text-decoration-none">
            <div class="ys-kpi-card {{ $tab === 'open_active' ? 'active' : '' }}">
                <div>
                    <div class="kpi-val">{{ $stats['open_active'] }}</div>
                    <div class="kpi-lbl">Çözüm Bekleyenler</div>
                    <div class="kpi-sub">Müdahale gereken açık işler</div>
                </div>
                <div class="kpi-icon-box"><i class="bi bi-lightning-charge-fill"></i></div>
            </div>
        </a>
    </div>

    <!-- İşlemde & Onarımda -->
    <div class="col-6 col-md-3">
        <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'in_repair']) }}" class="text-decoration-none">
            <div class="ys-kpi-card {{ $tab === 'in_repair' ? 'active' : '' }}">
                <div>
                    <div class="kpi-val">{{ $stats['in_repair'] }}</div>
                    <div class="kpi-lbl">İşlemde & Onarımda</div>
                    <div class="kpi-sub">Servis veya parça sürecinde</div>
                </div>
                <div class="kpi-icon-box"><i class="bi bi-tools"></i></div>
            </div>
        </a>
    </div>

    <!-- Çözülenler & Kapatılan -->
    <div class="col-6 col-md-3">
        <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'solved']) }}" class="text-decoration-none">
            <div class="ys-kpi-card {{ $tab === 'solved' ? 'active' : '' }}">
                <div>
                    <div class="kpi-val">{{ $stats['solved_closed'] }}</div>
                    <div class="kpi-lbl">Kapatılan & Arşiv</div>
                    <div class="kpi-sub">Sonuçlandırılmış kayıtlar</div>
                </div>
                <div class="kpi-icon-box"><i class="bi bi-check2-circle"></i></div>
            </div>
        </a>
    </div>
</div>

<!-- 2. KURUMSAL ARAÇ ÇUBUĞU (SEKMELER & ARAMA) -->
<div class="ys-toolbar">
    <div class="ys-tabs-nav">
        @if($authUser->canManageModule($activeModule))
        <a class="ys-tab-link {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'all']) }}">
            Tümü <span class="ys-tab-badge">{{ $stats['total'] }}</span>
        </a>
        <a class="ys-tab-link {{ $tab === 'open_active' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'open_active']) }}">
            Çözüm Bekleyenler <span class="ys-tab-badge">{{ $stats['open_active'] }}</span>
        </a>
        <a class="ys-tab-link {{ $tab === 'in_repair' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'in_repair']) }}">
            İşlemde / Onarımda <span class="ys-tab-badge">{{ $stats['in_repair'] }}</span>
        </a>
        <a class="ys-tab-link {{ $tab === 'my_assigned' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'my_assigned']) }}">
            <i class="bi bi-person-gear"></i>Bana Atananlar
        </a>
        <a class="ys-tab-link {{ $tab === 'waiting_manager' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'waiting_manager']) }}">
            <i class="bi bi-clock-history text-warning"></i>Yönetici Onayı Bekleyen <span class="ys-tab-badge">{{ $stats['waiting_manager'] }}</span>
        </a>
        <a class="ys-tab-link {{ $tab === 'solved' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'solved']) }}">
            Kapatılanlar <span class="ys-tab-badge">{{ $stats['solved_closed'] }}</span>
        </a>
        @elseif($authUser->isManager())
        <a class="ys-tab-link {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'all']) }}">
            Departman Talepleri <span class="ys-tab-badge">{{ $stats['total'] }}</span>
        </a>
        <a class="ys-tab-link {{ $tab === 'open_active' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'open_active']) }}">
            Çözüm Bekleyenler <span class="ys-tab-badge">{{ $stats['open_active'] }}</span>
        </a>
        <a class="ys-tab-link {{ $tab === 'waiting_manager' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'waiting_manager']) }}">
            <i class="bi bi-clock-history text-warning"></i>Onayımı Bekleyenler <span class="ys-tab-badge">{{ $stats['waiting_manager'] }}</span>
        </a>
        <a class="ys-tab-link {{ $tab === 'solved' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'solved']) }}">
            Kapatılanlar <span class="ys-tab-badge">{{ $stats['solved_closed'] }}</span>
        </a>
        @else
        <a class="ys-tab-link {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'all']) }}">
            Benim Taleplerim <span class="ys-tab-badge">{{ $stats['total'] }}</span>
        </a>
        <a class="ys-tab-link {{ $tab === 'open_active' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'open_active']) }}">
            Açık Taleplerim <span class="ys-tab-badge">{{ $stats['open_active'] }}</span>
        </a>
        <a class="ys-tab-link {{ $tab === 'solved' ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'solved']) }}">
            Kapatılanlar <span class="ys-tab-badge">{{ $stats['solved_closed'] }}</span>
        </a>
        @endif
    </div>
</div>

<!-- 2. GELİŞMİŞ FİLTRE PANELİ & ANLIK EXCEL AKTARIMI -->
<div class="ys-filter-panel">
    <form method="get" action="{{ route('tickets.index') }}" id="ticketFilterForm" class="row g-2 align-items-end">
        <input type="hidden" name="module" value="{{ $activeModule }}">
        <input type="hidden" name="tab" value="{{ $tab }}">

        <!-- Metin Arama -->
        <div class="col-12 col-md-3">
            <span class="ys-filter-label"><i class="bi bi-search me-1"></i> Arama</span>
            <div class="input-group input-group-sm">
                <input type="text" name="search" class="form-control" value="{{ $search }}" placeholder="No, konu, kişi veya departman...">
            </div>
        </div>

        <!-- Tarih Aralığı -->
        <div class="col-6 col-md-2">
            <span class="ys-filter-label"><i class="bi bi-calendar-event me-1"></i> Tarih Aralığı</span>
            <select name="date_range" id="filterDateRange" class="form-select form-select-sm" onchange="toggleCustomDates(this.value)">
                <option value="all" {{ ($dateRange ?? 'all') === 'all' ? 'selected' : '' }}>Tüm Zamanlar</option>
                <option value="today" {{ ($dateRange ?? '') === 'today' ? 'selected' : '' }}>Bugün</option>
                <option value="last_7_days" {{ ($dateRange ?? '') === 'last_7_days' ? 'selected' : '' }}>Son 7 Gün</option>
                <option value="this_month" {{ ($dateRange ?? '') === 'this_month' ? 'selected' : '' }}>Bu Ay</option>
                <option value="custom" {{ ($dateRange ?? '') === 'custom' ? 'selected' : '' }}>Özel Tarih Aralığı</option>
            </select>
        </div>

        <!-- Hizmet / Kategori -->
        <div class="col-6 col-md-2">
            <span class="ys-filter-label"><i class="bi bi-tags me-1"></i> Hizmet Kategorisi</span>
            <select name="category" class="form-select form-select-sm">
                <option value="all">Tüm Kategoriler</option>
                @foreach($availableCategories as $cat)
                    <option value="{{ $cat }}" {{ ($category ?? '') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                @endforeach
            </select>
        </div>

        <!-- Teknisyen / Atanan Personel -->
        @if($authUser->canManageModule($activeModule) || $authUser->isManager())
        <div class="col-6 col-md-2">
            <span class="ys-filter-label"><i class="bi bi-person-badge me-1"></i> Atanan Teknisyen</span>
            <select name="assignee" class="form-select form-select-sm">
                <option value="all" {{ ($assignee ?? 'all') === 'all' ? 'selected' : '' }}>Tüm Personel</option>
                <option value="unassigned" {{ ($assignee ?? '') === 'unassigned' ? 'selected' : '' }}>⚡ Atanmamışlar</option>
                <option value="my_assigned" {{ ($assignee ?? '') === 'my_assigned' ? 'selected' : '' }}>👤 Bana Atananlar</option>
                @foreach($specialists as $spec)
                    <option value="{{ $spec->id }}" {{ ($assignee ?? '') == $spec->id ? 'selected' : '' }}>{{ $spec->full_name }}</option>
                @endforeach
            </select>
        </div>
        @endif

        <!-- Filtre Butonları & Excel Butonu -->
        <div class="col-12 col-md-{{ ($authUser->canManageModule($activeModule) || $authUser->isManager()) ? '3' : '5' }} d-flex align-items-center justify-content-end gap-2">
            <button type="submit" class="btn btn-sm btn-primary px-3 fw-bold">
                <i class="bi bi-funnel-fill me-1"></i> Filtrele
            </button>
            @if($search || ($dateRange && $dateRange !== 'all') || ($category && $category !== 'all') || ($assignee && $assignee !== 'all'))
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => $tab]) }}" class="btn btn-sm btn-outline-secondary" title="Filtreleri Temizle">
                <i class="bi bi-x-circle"></i>
            </a>
            @endif
            <a href="{{ route('tickets.export-excel', request()->all()) }}" class="btn btn-sm btn-success fw-bold text-white d-inline-flex align-items-center gap-1 shadow-sm" title="Filtrelenen listeyi anlık Excel (.xls) olarak indir">
                <i class="bi bi-file-earmark-excel-fill"></i> Excel'e Aktar
            </a>
        </div>

        <!-- Özel Tarih Alanları (Gizli / Görünür) -->
        <div class="col-12 {{ ($dateRange ?? '') === 'custom' ? '' : 'd-none' }}" id="customDateRow">
            <div class="row g-2 align-items-center pt-2 border-top mt-1">
                <div class="col-auto text-muted small fw-bold">Başlangıç:</div>
                <div class="col-auto">
                    <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $startDate }}">
                </div>
                <div class="col-auto text-muted small fw-bold">Bitiş:</div>
                <div class="col-auto">
                    <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $endDate }}">
                </div>
            </div>
        </div>
    </form>
</div>

<!-- 3. TEMA İLE BİREBİR UYUMLU AKILLI TABLO -->
<div class="ys-table-card">
    <div class="table-responsive">
        <table class="ys-ticket-table">
            <thead>
                <tr>
                    @if($authUser->isSuperAdmin())
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" id="selectAllTickets" class="form-check-input" title="Sayfadaki Tümünü Seç">
                    </th>
                    @endif
                    <th style="width: 14%;">Talep No & Tür</th>
                    <th style="width: 30%;">Konu & Kategori</th>
                    <th style="width: 18%;">Talep Eden</th>
                    <th style="width: 18%;">Talep Durumu</th>
                    @if($authUser->canManageModule($activeModule) || $authUser->isManager())
                    <th style="width: 12%;">Atanan Uzman</th>
                    @endif
                    <th style="width: 6%; text-align: right;">Aksiyon</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $t)
                @php
                    $isClosed = in_array($t->status, ['solved', 'closed', 'cancelled']);
                    $initials = strtoupper(substr($t->requester->name ?? 'P', 0, 1)) . strtoupper(substr($t->requester->surname ?? '', 0, 1));
                @endphp
                <tr class="{{ $isClosed ? 'tr-closed' : '' }}">
                    @if($authUser->isSuperAdmin())
                    <td style="text-align: center;">
                        <input type="checkbox" value="{{ $t->id }}" class="form-check-input ticket-row-checkbox">
                    </td>
                    @endif
                    <td>
                        <a href="{{ route('tickets.show', $t) }}" class="ys-t-code">
                            {{ $t->ticket_no }}
                        </a>
                        <div>
                            @if($t->isServiceRequest())
                            <span class="ys-type-tag">Hizmet Talebi</span>
                            @else
                            <span class="ys-type-tag">Arıza Bildirimi</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <a href="{{ route('tickets.show', $t) }}" class="ys-subject">
                            {{ $t->subject }}
                        </a>
                        <div class="ys-meta-info">
                            <i class="bi bi-folder2-open"></i> {{ $t->category }} &bull; {{ $t->created_at->format('d.m.Y H:i') }}
                        </div>
                    </td>
                    <td>
                        <div class="ys-person">
                            <div class="ys-avatar-init">{{ $initials }}</div>
                            <div>
                                @if(auth()->user()->canManageInventory() || auth()->user()->canViewCustody())
                                    <a href="{{ route('custody.user', $t->requester) }}" class="ys-person-name text-decoration-none text-dark hover-primary fw-bold d-inline-flex align-items-center gap-1" title="Personelin Zimmet Dosyasını Aç">
                                        {{ $t->requester->full_name }}
                                        <i class="bi bi-box-arrow-up-right text-muted" style="font-size: 10px;"></i>
                                    </a>
                                @else
                                    <div class="ys-person-name">{{ $t->requester->full_name }}</div>
                                @endif
                                <div class="ys-person-sub">{{ $t->department->name ?? 'Departman Yok' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="ys-status-pill">
                            @if($t->status === 'new')
                                <span class="ys-status-dot dot-new"></span>
                                <span>Yeni Talep (İşlem Bekliyor)</span>
                            @elseif($t->status === 'assigned')
                                <span class="ys-status-dot dot-assigned"></span>
                                <span>Talep Ataması yapılmıştır.</span>
                            @elseif($t->status === 'in_progress')
                                <span class="ys-status-dot dot-progress"></span>
                                <span>Talep İşlemde / İnceleniyor</span>
                            @elseif($t->status === 'in_repair')
                                <span class="ys-status-dot dot-repair"></span>
                                <span>Yapım ve Onarım Aşamasındadır</span>
                            @elseif($t->status === 'waiting_user')
                                <span class="ys-status-dot dot-wait"></span>
                                <span>Kullanıcıdan Yanıt Bekleniyor</span>
                            @elseif($t->status === 'on_hold')
                                <span class="ys-status-dot dot-hold"></span>
                                <span>Talep Beklemeye Alınmıştır</span>
                            @elseif($t->status === 'solved' || $t->status === 'closed')
                                <span class="ys-status-dot dot-solved"></span>
                                <span>Talep Çözülmüştür</span>
                            @elseif($t->status === 'cancelled')
                                <span class="ys-status-dot dot-cancelled"></span>
                                <span>Talep İptal Edilmiştir</span>
                            @else
                                <span class="ys-status-dot"></span>
                                <span>{{ $t->status }}</span>
                            @endif
                        </div>

                        <!-- Onay Durumu Notu -->
                        @if($t->approval_status === 'approved')
                            <div class="ys-approval-note">
                                <i class="bi bi-check-circle-fill"></i> Yönetici Onayladı
                            </div>
                        @elseif($t->approval_status === 'pending')
                            <div class="ys-approval-note-wait">
                                <i class="bi bi-hourglass-split"></i> Onay Bekliyor
                            </div>
                        @elseif($t->approval_status === 'rejected')
                            <div class="ys-approval-note-reject">
                                <i class="bi bi-x-circle-fill"></i> Yönetici Reddetti
                            </div>
                        @endif
                    </td>
                    @if($authUser->canManageModule($activeModule) || $authUser->isManager())
                    <td>
                        @if($t->assignedTo)
                        <div class="ys-person">
                            <div class="ys-avatar-init" style="width: 26px; height: 26px; font-size: 10px;">
                                {{ strtoupper(substr($t->assignedTo->name ?? '', 0, 1)) }}{{ strtoupper(substr($t->assignedTo->surname ?? '', 0, 1)) }}
                            </div>
                            <span class="small fw-bold" style="color: var(--ys-navy);">{{ $t->assignedTo->full_name }}</span>
                        </div>
                        @else
                        <span class="text-muted small" style="font-style: italic;">Atanmadı</span>
                        @endif
                    </td>
                    @endif
                    <td class="text-end">
                        <a href="{{ route('tickets.show', $t) }}" class="btn-ys-action">
                            @if($isClosed)
                                İncele
                            @else
                                Yönet <i class="bi bi-arrow-right"></i>
                            @endif
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ ($authUser->canManageModule($activeModule) || $authUser->isManager() ? 6 : 5) + ($authUser->isSuperAdmin() ? 1 : 0) }}" class="text-center py-5 text-secondary">
                        <i class="bi bi-inbox fs-1 d-block mb-2 text-muted"></i>
                        Bu filtre ve kriterlere uygun destek talebi bulunmuyor.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $tickets->links('pagination::bootstrap-5') }}
</div>

<!-- 4. TOPLU BİLET İŞLEMLERİ PANELİ (SADECE SİSTEM YÖNETİCİSİ) -->
@if($authUser->isSuperAdmin())
<div id="bulkActionBar" class="ys-bulk-bar shadow-lg d-none">
    <form method="POST" action="{{ route('tickets.bulk-action') }}" id="bulkActionForm" class="d-flex align-items-center gap-3 flex-wrap m-0">
        @csrf
        <input type="hidden" name="module" value="{{ $activeModule }}">
        <div class="d-flex align-items-center gap-2 text-white">
            <i class="bi bi-check2-square fs-5 text-warning"></i>
            <span class="fw-bold"><span id="selectedCountBadge">0</span> Bilet Seçildi</span>
        </div>
        <div class="vr bg-secondary opacity-50" style="height: 24px;"></div>
        <div class="d-flex align-items-center gap-2 flex-grow-1">
            <select name="bulk_action" id="bulkActionSelect" class="form-select form-select-sm" style="width: 170px;" required>
                <option value="">İşlem Seçiniz...</option>
                <option value="assign">👨‍💻 Uzmana Ata</option>
                <option value="status">🔄 Durumu Güncelle</option>
                <option value="cancel">🚫 Talepleri İptal Et</option>
            </select>

            <select name="bulk_assignee_id" id="bulkAssigneeSelect" class="form-select form-select-sm d-none" style="width: 190px;">
                <option value="">Atanacak Uzmanı Seçin...</option>
                @foreach($specialists as $s)
                    <option value="{{ $s->id }}">{{ $s->full_name }}</option>
                @endforeach
            </select>

            <select name="bulk_status" id="bulkStatusSelect" class="form-select form-select-sm d-none" style="width: 210px;">
                <option value="">Yeni Durumu Seçin...</option>
                <option value="in_progress">Talep İşlemde / İnceleniyor</option>
                <option value="in_repair">Yapım ve Onarım Aşamasındadır</option>
                <option value="waiting_user">Kullanıcıdan Yanıt Bekleniyor</option>
                <option value="on_hold">Beklemeye Alındı</option>
                <option value="solved">Talep Çözüldü</option>
                <option value="closed">Talep Kapatıldı</option>
                <option value="cancelled">Talep İptal Edildi</option>
            </select>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-light" id="clearSelectionBtn">Seçimi Kaldır</button>
            <button type="submit" class="btn btn-sm btn-primary fw-bold px-3" onclick="return confirm('Seçilen biletler üzerinde toplu işlem uygulamak istediğinize emin misiniz?');">
                <i class="bi bi-play-fill"></i> Uygula
            </button>
        </div>
        <div id="bulkSelectedInputsContainer"></div>
    </form>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const customDateRow = document.getElementById('customDateRow');
    window.toggleCustomDates = function (val) {
        if (!customDateRow) return;
        if (val === 'custom') {
            customDateRow.classList.remove('d-none');
        } else {
            customDateRow.classList.add('d-none');
        }
    };

    // Toplu Bilet İşlemleri Mantığı (Sadece Super Admin için DOM'da mevcut olur)
    const selectAll = document.getElementById('selectAllTickets');
    const rowCheckboxes = document.querySelectorAll('.ticket-row-checkbox');
    const bulkBar = document.getElementById('bulkActionBar');
    const countBadge = document.getElementById('selectedCountBadge');
    const clearBtn = document.getElementById('clearSelectionBtn');
    const bulkActionSelect = document.getElementById('bulkActionSelect');
    const bulkAssigneeSelect = document.getElementById('bulkAssigneeSelect');
    const bulkStatusSelect = document.getElementById('bulkStatusSelect');
    const inputsContainer = document.getElementById('bulkSelectedInputsContainer');

    if (bulkActionSelect) {
        bulkActionSelect.addEventListener('change', function () {
            bulkAssigneeSelect.classList.add('d-none');
            bulkAssigneeSelect.removeAttribute('required');
            bulkStatusSelect.classList.add('d-none');
            bulkStatusSelect.removeAttribute('required');

            if (this.value === 'assign') {
                bulkAssigneeSelect.classList.remove('d-none');
                bulkAssigneeSelect.setAttribute('required', 'required');
            } else if (this.value === 'status') {
                bulkStatusSelect.classList.remove('d-none');
                bulkStatusSelect.setAttribute('required', 'required');
            }
        });
    }

    function updateBulkBar() {
        if (!bulkBar) return;
        const selected = Array.from(rowCheckboxes).filter(cb => cb.checked);
        if (selected.length > 0) {
            bulkBar.classList.remove('d-none');
            countBadge.textContent = selected.length;
            inputsContainer.innerHTML = '';
            selected.forEach(cb => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'ticket_ids[]';
                hidden.value = cb.value;
                inputsContainer.appendChild(hidden);
            });
        } else {
            bulkBar.classList.add('d-none');
            if (selectAll) selectAll.checked = false;
            inputsContainer.innerHTML = '';
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            rowCheckboxes.forEach(cb => {
                cb.checked = selectAll.checked;
            });
            updateBulkBar();
        });
    }

    rowCheckboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            if (selectAll && !this.checked) selectAll.checked = false;
            updateBulkBar();
        });
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            rowCheckboxes.forEach(cb => cb.checked = false);
            if (selectAll) selectAll.checked = false;
            updateBulkBar();
        });
    }
});
</script>
@endsection
