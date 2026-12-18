@extends('layouts.app')

@section('title', $moduleEnum->titleNewText() . ' | OpsDock Service Desk')

@section('content')
<style>
    /* 1366x768 ve Dizüstü Ekranlar İçin Dengeli ve Ferah Düzen */
    @media (min-width: 992px) {
        .ys-topbar {
            margin-bottom: 6px !important;
            padding: 5px 18px !important;
        }
    }
    .catalog-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        margin-bottom: 8px;
    }
    @media (max-width: 991px) {
        .catalog-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .catalog-grid {
            grid-template-columns: 1fr;
        }
    }
    .catalog-item {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 9px 12px;
        cursor: pointer;
        transition: all 0.15s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        min-height: 54px;
    }
    .catalog-item:hover {
        border-color: #94a3b8;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.04);
    }
    .catalog-item.active-incident {
        border-color: #dc2626 !important;
        background-color: #fff5f5 !important;
        box-shadow: 0 2px 8px rgba(220, 38, 38, 0.12) !important;
    }
    .catalog-item.active-incident .tile-icon-box {
        background-color: #dc2626 !important;
        color: #ffffff !important;
    }
    .catalog-item.active-service {
        border-color: #2563eb !important;
        background-color: #f0f7ff !important;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.12) !important;
    }
    .catalog-item.active-service .tile-icon-box {
        background-color: #2563eb !important;
        color: #ffffff !important;
    }
    .catalog-item.active-admin {
        border-color: #0d9488 !important;
        background-color: #f0fdfa !important;
        box-shadow: 0 2px 8px rgba(13, 148, 136, 0.12) !important;
    }
    .catalog-item.active-admin .tile-icon-box {
        background-color: #0d9488 !important;
        color: #ffffff !important;
    }
    .tile-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }

    /* Canlı Yönlendirme Şeridi (Pulsing Guide Banner) */
    .pulsing-guide-banner {
        background: #fffbeb;
        border: 1.5px dashed #f59e0b;
        border-radius: 9px;
        padding: 7px 12px;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: pulseGlow 2.2s infinite ease-in-out;
        transition: all 0.25s ease;
    }
    @keyframes pulseGlow {
        0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.35); }
        70% { box-shadow: 0 0 0 6px rgba(245, 158, 11, 0); }
        100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
    }
    .selected-guide-banner {
        background: #f0fdf4;
        border: 1.5px solid #22c55e;
        border-radius: 9px;
        padding: 7px 12px;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: none;
        box-shadow: 0 2px 6px rgba(34, 197, 94, 0.1);
        transition: all 0.25s ease;
    }

    .form-panel {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 13px 18px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
        transition: all 0.25s ease;
    }
    .form-panel.is-locked {
        opacity: 0.6;
    }
    .form-panel.is-unlocked {
        opacity: 1;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
    }
    .form-control, .form-select {
        padding: 7px 12px;
        font-size: 13.5px;
        border-radius: 7px;
        border-color: #cbd5e1;
    }
    .form-label {
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
        margin-bottom: 3px;
    }
</style>

<div class="row justify-content-center">
    <div class="col-12 col-xl-11 col-xxl-10">
        
        <!-- Header: Geri Dönüş + Başlık + DİKKAT ÇEKİCİ MODÜL DEĞİŞTİR BUTONU -->
        <div class="d-flex align-items-center justify-content-between mb-2">
            <div>
                <a href="{{ route('tickets.index', ['module' => $activeModule]) }}" class="text-decoration-none text-secondary small fw-bold" style="font-size: 11.5px;">
                    <i class="bi bi-arrow-left me-1"></i>{{ $moduleEnum->shortLabel() }} Destek Taleplerine Dön
                </a>
                <h1 class="h5 fw-bold text-dark mt-0.5 mb-0" style="font-size: 17px;">
                    <i class="bi {{ $moduleEnum->icon() }} me-1" style="color: {{ $moduleEnum->iconColor() }};"></i>
                    {{ $moduleEnum->titleNewText() }}
                </h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-dark border px-2.5 py-1.5 fw-bold d-none d-sm-inline-flex align-items-center gap-1.5" style="font-size: 12px;">
                    <i class="bi {{ $moduleEnum->icon() }}" style="color: {{ $moduleEnum->iconColor() }};"></i>
                    <span>{{ $moduleEnum->label() }}</span>
                </span>
                
                <!-- DİKKAT ÇEKİCİ MODÜL DEĞİŞTİR BUTONU (ANA PORTALA DÖNDÜRÜR) -->
                <a href="{{ route('portal') }}" class="btn btn-sm btn-outline-primary fw-bold d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-3 shadow-sm" style="font-size: 12px;" title="Başka bir hizmet masasına talep açmak için tıklayınız">
                    <i class="bi bi-grid-3x3-gap-fill text-primary"></i>
                    <span>⊞ Modül Değiştir (Ana Menü)</span>
                </a>
            </div>
        </div>

        <form method="post" action="{{ route('tickets.store') }}" enctype="multipart/form-data" id="ticketCreateForm">
            @csrf
            
            <!-- Aktif Modül Parametresi -->
            <input type="hidden" name="module" id="module" value="{{ $activeModule }}">

            <!-- Hidden Inputs (Başlangıçta Boş - Zorunlu Seçim) -->
            <input type="hidden" name="ticket_type" id="ticket_type" value="{{ old('ticket_type', '') }}" required>
            <input type="hidden" name="category" id="category" value="{{ old('category', '') }}" required>

            <!-- 1. ADIM: DİKKAT ÇEKİCİ CANLI YÖNLENDİRME ŞERİDİ -->
            <div class="pulsing-guide-banner" id="guide_banner">
                <span class="fs-5 text-warning" id="guide_icon"><i class="bi bi-hand-index-thumb-fill"></i></span>
                <div class="flex-grow-1">
                    <strong class="text-dark" id="guide_title" style="font-size: 12px;">1. ADIM: LÜTFEN ÖNCE TALEBİNİZİN TÜRÜNÜ SEÇİNİZ</strong>
                    <div class="text-secondary" id="guide_desc" style="font-size: 11px;">
                        {{ $moduleEnum->headerDesc() }}
                    </div>
                </div>
                <span class="badge bg-warning text-dark fw-bold px-2.5 py-1" id="guide_tag" style="font-size: 10px;">ZORUNLU SEÇİM</span>
            </div>

            <!-- MODÜLE ÖZEL 6 KATEGORİ KAROSU -->
            <div class="catalog-grid">
                
                @if($activeModule === 'it')
                    <!-- 1. Donanım Arızası (Incident) -->
                    <div class="catalog-item" id="tile_it_1" onclick="selectTile(this, 'incident', 'Donanım & Bilgisayar Arızası')">
                        <div class="tile-icon-box bg-danger-subtle text-danger">
                            <i class="bi bi-pc-display"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Donanım & Bilgisayar Arızası</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Mavi ekran, PC açılmıyor</div>
                        </div>
                    </div>

                    <!-- 2. Ağ & İnternet (Incident) -->
                    <div class="catalog-item" id="tile_it_2" onclick="selectTile(this, 'incident', 'Ağ & İnternet Kesintisi')">
                        <div class="tile-icon-box bg-danger-subtle text-danger">
                            <i class="bi bi-wifi"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Ağ & İnternet Kesintisi</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">İnternet yok, kablo arızası</div>
                        </div>
                    </div>

                    <!-- 3. Yazıcı & Çevre (Incident) -->
                    <div class="catalog-item" id="tile_it_3" onclick="selectTile(this, 'incident', 'Yazıcı / Çevre Birimleri Arızası')">
                        <div class="tile-icon-box bg-danger-subtle text-danger">
                            <i class="bi bi-printer"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Yazıcı & Çevre Birimleri</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Yazdırmıyor, toner bitti</div>
                        </div>
                    </div>

                    <!-- 4. Ekipman / Zimmet (Service Request) -->
                    <div class="catalog-item" id="tile_it_4" onclick="selectTile(this, 'service_request', 'Zimmet / Cihaz & Monitör Talebi')">
                        <div class="tile-icon-box bg-primary-subtle text-primary">
                            <i class="bi bi-laptop"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Ekipman & Cihaz Talebi</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Yeni monitör, PC talebi</div>
                        </div>
                    </div>

                    <!-- 5. Yetki & Klasör İzni (Service Request) -->
                    <div class="catalog-item" id="tile_it_5" onclick="selectTile(this, 'service_request', 'Yetki & Ortak Klasör İzni')">
                        <div class="tile-icon-box bg-primary-subtle text-primary">
                            <i class="bi bi-folder-check"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Yetki & Klasör İzni</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Ortak klasör, dosya erişimi</div>
                        </div>
                    </div>

                    <!-- 6. Yazılım / Lisans (Service Request) -->
                    <div class="catalog-item" id="tile_it_6" onclick="selectTile(this, 'service_request', 'Yeni Yazılım / Lisans Kurulum Talebi')">
                        <div class="tile-icon-box bg-primary-subtle text-primary">
                            <i class="bi bi-disc"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Yeni Yazılım / Lisans</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Program kurulumu, lisans</div>
                        </div>
                    </div>

                @elseif($activeModule === 'erp')
                    <!-- 1. ERP Modül & Ekran Hatası (Incident - 0 Aşama Onaysız) -->
                    <div class="catalog-item" id="tile_erp_1" onclick="selectTile(this, 'incident', 'ERP Modül & Ekran Hatası')">
                        <div class="tile-icon-box bg-danger-subtle text-danger">
                            <i class="bi bi-database-exclamation"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">ERP Modül & Ekran Hatası</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Yazılım hatası, hata kodu (0 Onay)</div>
                        </div>
                    </div>

                    <!-- 2. E-Fatura & Entegrasyon Hatası (Incident - 0 Aşama Onaysız) -->
                    <div class="catalog-item" id="tile_erp_2" onclick="selectTile(this, 'incident', 'E-Fatura & Entegrasyon Hatası')">
                        <div class="tile-icon-box bg-danger-subtle text-danger">
                            <i class="bi bi-receipt-cutoff"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">E-Fatura & Entegrasyon Hatası</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">GİB / E-Fatura gönderim sorunu</div>
                        </div>
                    </div>

                    <!-- 3. ERP Rapor / Ekran Donması (Incident - 0 Aşama Onaysız) -->
                    <div class="catalog-item" id="tile_erp_3" onclick="selectTile(this, 'incident', 'ERP Rapor / Ekran Donması')">
                        <div class="tile-icon-box bg-danger-subtle text-danger">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">ERP Rapor / Ekran Donması</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Sistem kilitlenmesi, yanıt vermeme</div>
                        </div>
                    </div>

                    <!-- 4. Yeni Rapor & Dashboard (Service Request - Yönetici Onaylı) -->
                    <div class="catalog-item" id="tile_erp_4" onclick="selectTile(this, 'service_request', 'Yeni Rapor & Dashboard Talebi')">
                        <div class="tile-icon-box" style="background: #f3e8ff; color: #7c3aed;">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Yeni Rapor & Dashboard</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Özel rapor & analiz (Yönetici Onaylı)</div>
                        </div>
                    </div>

                    <!-- 5. Yeni Form & Ekran Geliştirme (Service Request - Yönetici Onaylı) -->
                    <div class="catalog-item" id="tile_erp_5" onclick="selectTile(this, 'service_request', 'Yeni Form & Ekran Tasarımı')">
                        <div class="tile-icon-box" style="background: #f3e8ff; color: #7c3aed;">
                            <i class="bi bi-window-plus"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Yeni Form & Ekran Geliştirme</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Yazılım geliştirme (Yönetici Onaylı)</div>
                        </div>
                    </div>

                    <!-- 6. Yetki & Veri Düzeltme (Service Request - Yönetici Onaylı) -->
                    <div class="catalog-item" id="tile_erp_6" onclick="selectTile(this, 'service_request', 'ERP Kullanıcı Yetkilendirme & Veri Düzeltme')">
                        <div class="tile-icon-box" style="background: #f3e8ff; color: #7c3aed;">
                            <i class="bi bi-database-fill-gear"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Yetki & Veri Düzeltme</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Modül izni, hatalı kayıt (Yönetici Onaylı)</div>
                        </div>
                    </div>

                @else
                    <!-- İDARİ İŞLER (TÜM KATEGORİLER 0-AŞAMA ONAYSIZ DOĞRUDAN HAVUZA DÜŞER) -->
                    <!-- 1. Klima & Tesisat -->
                    <div class="catalog-item" id="tile_adm_1" onclick="selectTile(this, 'incident', 'Ofis / Bina Bakım & Onarım (Klima, Aydınlatma, Su)')">
                        <div class="tile-icon-box" style="background: #ccfbf1; color: #0d9488;">
                            <i class="bi bi-tools"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Klima & Tesisat Arızası</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Klima, aydınlatma, su (Onaysız)</div>
                        </div>
                    </div>

                    <!-- 2. Mobilya & Marangozluk -->
                    <div class="catalog-item" id="tile_adm_2" onclick="selectTile(this, 'incident', 'Mobilya & Marangozluk İşleri')">
                        <div class="tile-icon-box" style="background: #ccfbf1; color: #0d9488;">
                            <i class="bi bi-hammer"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Mobilya & Marangozluk</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Masa, sandalye, dolap onarımı</div>
                        </div>
                    </div>

                    <!-- 3. Araç & Şoför / Servis Talebi -->
                    <div class="catalog-item" id="tile_adm_3" onclick="selectTile(this, 'service_request', 'Şirket Aracı & Şoförlü Servis Talebi')">
                        <div class="tile-icon-box" style="background: #ccfbf1; color: #0d9488;">
                            <i class="bi bi-car-front"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Araç & Şoför Talebi</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Görev aracı, servis talebi</div>
                        </div>
                    </div>

                    <!-- 4. Kırtasiye & Sarf Malzeme -->
                    <div class="catalog-item" id="tile_adm_4" onclick="selectTile(this, 'service_request', 'Kırtasiye & Ofis Sarf Malzeme Talebi')">
                        <div class="tile-icon-box" style="background: #ccfbf1; color: #0d9488;">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Kırtasiye & Sarf Malzeme</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Dosya, kağıt, ofis malzemesi</div>
                        </div>
                    </div>

                    <!-- 5. Kargo & Kurye İşlemleri -->
                    <div class="catalog-item" id="tile_adm_5" onclick="selectTile(this, 'service_request', 'Kargo & Kurye İşlemleri')">
                        <div class="tile-icon-box" style="background: #ccfbf1; color: #0d9488;">
                            <i class="bi bi-truck"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Kargo & Kurye İşlemleri</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Evrak ve paket gönderimleri</div>
                        </div>
                    </div>

                    <!-- 6. Temizlik & İkram Hazırlığı -->
                    <div class="catalog-item" id="tile_adm_6" onclick="selectTile(this, 'service_request', 'Temizlik & Ofis Düzenleme Talebi')">
                        <div class="tile-icon-box" style="background: #ccfbf1; color: #0d9488;">
                            <i class="bi bi-stars"></i>
                        </div>
                        <div class="text-truncate">
                            <div class="fw-bold text-dark text-truncate" style="font-size: 13.5px;">Temizlik & İkram / Salon</div>
                            <div class="text-secondary text-truncate" style="font-size: 11.5px;">Toplantı salonu, ofis temizliği</div>
                        </div>
                    </div>
                @endif

            </div>

            <!-- 2. FORM PANELİ (BAŞLANGIÇTA KİLİTLİ / PASİF) -->
            <div class="form-panel is-locked" id="form_panel">
                
                <!-- Panel Başlığı & Rozet -->
                <div class="d-flex align-items-center justify-content-between mb-2 pb-1.5 border-bottom">
                    <span class="text-uppercase text-danger fw-bold" id="selected_cat_label" style="font-size: 11.5px; letter-spacing: 0.5px;">
                        <i class="bi bi-exclamation-circle-fill me-1"></i>2. ADIM: LÜTFEN YUKARIDAKİ KUTULARDAN BİR TALEP TÜRÜ SEÇİNİZ
                    </span>
                    <span class="badge bg-secondary px-2.5 py-1 fw-bold" id="badge_status" style="font-size: 10.5px;">
                        <i class="bi bi-hourglass me-1"></i>SEÇİM BEKLENİYOR
                    </span>
                </div>

                <div class="row g-2">
                    
                    <!-- Konu / Kısa Özet -->
                    <div class="col-12">
                        <label class="form-label" id="subject_label">Konu / Kısa Özet <span class="text-danger">*</span></label>
                        <input type="text" name="subject" id="subject" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject') }}" placeholder="Talebinizi veya yaşadığınız durumu kısaca özetleyin..." required>
                        @error('subject')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Hedef Departman (Çapraz Onaylı veya Yetki & Erişim seçilirse otomatik açılır) -->
                    <div class="col-12 d-none" id="target_department_group">
                        <div class="p-3 bg-light rounded border border-primary-subtle shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-bold text-primary mb-0" style="font-size: 12.5px;">
                                    <i class="bi bi-diagram-3 me-1"></i>Erişilecek / Yetki İstenecek Hedef Departman <span class="text-danger">*</span>
                                </label>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 10.5px;">
                                    <i class="bi bi-shield-check me-1"></i>Çift Aşamalı Çapraz Onay Zorunlu
                                </span>
                            </div>
                            <select name="target_department_id" id="target_department_id" class="form-select form-select-sm @error('target_department_id') is-invalid @enderror">
                                <option value="">-- Lütfen Yetki / Erişim İstenecek Hedef Departmanı Seçiniz (Zorunlu) * --</option>
                                @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" 
                                    {{ old('target_department_id') == $dept->id ? 'selected' : '' }}
                                    {{ $dept->id == auth()->user()->department_id ? 'disabled' : '' }}>
                                    {{ $dept->name }} 
                                    {{ $dept->id == auth()->user()->department_id ? '(Kendi Departmanınız - Seçilemez)' : ($dept->manager ? ' (Yönetici: '.$dept->manager->full_name.')' : '') }}
                                </option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mt-1" style="font-size: 11.5px;">
                                <i class="bi bi-info-circle me-1"></i>Bu talep öncelikle kendi birim yöneticinize, ardından seçtiğiniz hedef birimin yöneticisine onay için gönderilecektir.
                            </small>
                            @error('target_department_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    @if($activeModule === 'it' && isset($myAssets) && $myAssets->isNotEmpty())
                    <!-- İlgili Zimmetli Cihaz Seçimi (BT Modülü) -->
                    <div class="col-12">
                        <label class="form-label"><i class="bi bi-laptop text-primary me-1"></i>İlgili Zimmetli Cihazım (Opsiyonel)</label>
                        <select name="asset_id" class="form-select form-select-sm">
                            <option value="">— Bu talep belirli bir zimmetli cihazımla ilgili değil / Genel —</option>
                            @foreach($myAssets as $assetItem)
                                <option value="{{ $assetItem->id }}" @selected(old('asset_id', $selectedAssetId ?? null) == $assetItem->id)>
                                    [{{ $assetItem->asset_tag }}] {{ $assetItem->name }} {{ $assetItem->serial_number ? '(S/N: ' . $assetItem->serial_number . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <!-- Açıklama / Detay -->
                    <div class="col-12">
                        <label class="form-label" id="desc_label">Açıklama & Talebin Detayları <span class="text-danger">*</span></label>
                        <textarea name="description" id="description" rows="3" class="form-control @error('description') is-invalid @enderror" placeholder="Ayrıntıları buraya yazabilirsiniz..." style="resize: vertical; min-height: 72px;" required>{{ old('description') }}</textarea>
                        @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Alt Kontrol Satırı: Ek Dosya (Sol) + Butonlar (Sağ) Tek Satırda -->
                    <div class="col-md-7 d-flex align-items-center gap-2 mt-2">
                        <label class="form-label mb-0 text-nowrap text-secondary" style="font-size: 12px;">
                            <i class="bi bi-paperclip me-1"></i>Ek Dosya / Ekran Görüntüsü:
                        </label>
                        <input type="file" name="attachments[]" class="form-control form-control-sm" multiple style="font-size: 12px;">
                    </div>

                    <div class="col-md-5 d-flex justify-content-end align-items-center gap-2 mt-2">
                        <a href="{{ route('tickets.index', ['module' => $activeModule]) }}" class="btn btn-light btn-sm px-3 fw-semibold">Vazgeç</a>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold" id="submitBtn" style="padding: 7px 22px;" disabled>
                            <i class="bi bi-send me-1"></i>{{ $moduleEnum->btnSubmitText() }}
                        </button>
                    </div>

                </div>

            </div>

        </form>

    </div>
</div>

<script>
var activeModule = @json($activeModule);
var hasManager = @json($hasManager ?? false);
var isManager = @json($isManager ?? false);

function selectTile(el, type, categoryName) {
    document.querySelectorAll('.catalog-item').forEach(function(item) {
        item.classList.remove('active-incident', 'active-service', 'active-admin');
    });

    var typeInput = document.getElementById('ticket_type');
    var catInput = document.getElementById('category');
    var label = document.getElementById('selected_cat_label');
    var badge = document.getElementById('badge_status');
    var targetDept = document.getElementById('target_department_group');
    var targetDeptSelect = document.getElementById('target_department_id');
    var guideBanner = document.getElementById('guide_banner');
    var guideIcon = document.getElementById('guide_icon');
    var guideTitle = document.getElementById('guide_title');
    var guideDesc = document.getElementById('guide_desc');
    var guideTag = document.getElementById('guide_tag');
    var formPanel = document.getElementById('form_panel');
    var submitBtn = document.getElementById('submitBtn');

    typeInput.value = type;
    catInput.value = categoryName;

    // Paneli ve Gönder Butonunu Canlandır
    formPanel.classList.remove('is-locked');
    formPanel.classList.add('is-unlocked');
    submitBtn.disabled = false;

    // Yönlendirme Şeridini Başarı Haline Getir
    guideBanner.className = 'selected-guide-banner';
    guideIcon.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i>';
    guideTitle.innerText = '✅ SEÇİLEN KATEGORİ: ' + categoryName;
    guideTag.className = 'badge bg-success text-white fw-bold px-2.5 py-1';
    guideTag.innerText = 'ADIM 1 TAMAMLANDI';

    label.className = 'text-uppercase text-dark fw-bold';
    label.innerText = 'SEÇİLEN KATEGORİ: ' + categoryName.toUpperCase();

    if (activeModule === 'administrative') {
        // İdari İşler: Onay mekanizması yok, hepsi doğrudan İdari İşler havuzuna düşer
        el.classList.add('active-admin');
        badge.className = 'badge px-2.5 py-1 fw-bold text-white';
        badge.style.backgroundColor = '#0d9488';
        badge.innerText = 'İDARİ İŞLER • ONAYSIZ DOĞRUDAN HAVUZ';
        guideDesc.innerHTML = '<span class="fw-bold" style="color:#0d9488;">🏢 İdari İşler Masası (Onaysız Doğrudan İş Emri)</span> &bull; Lütfen aşağıdaki talep detaylarını doldurunuz.';
    } else if (activeModule === 'erp') {
        // ERP: Ekran ve arızalar 0 aşama onaysız, geliştirme/yetki ise Birim Yöneticisi onaylı
        if (type === 'incident') {
            el.classList.add('active-incident');
            badge.className = 'badge bg-danger px-2.5 py-1 fw-bold';
            badge.innerText = 'ERP ARIZA • 0 AŞAMA (DOĞRUDAN HAVUZ)';
            guideDesc.innerHTML = '<span class="text-danger fw-bold">🔴 ERP Ekran / Hata Bildirimi (Doğrudan ERP Ekibine)</span> &bull; Lütfen talep detaylarını doldurunuz.';
        } else {
            el.classList.add('active-service');
            if (isManager || !hasManager) {
                badge.className = 'badge bg-success px-2.5 py-1 fw-bold';
                badge.innerText = 'ERP GELİŞTİRME • DOĞRUDAN HAVUZ (YÖNETİCİSİZ)';
                guideDesc.innerHTML = '<span class="text-success fw-bold">🟣 ERP Geliştirme / Yetki Talebi (Doğrudan ERP Ekibine)</span> &bull; Lütfen detayları doldurunuz.';
            } else {
                badge.className = 'badge px-2.5 py-1 fw-bold text-white';
                badge.style.backgroundColor = '#7c3aed';
                badge.innerText = 'ERP GELİŞTİRME • BİRİM YÖNETİCİSİ ONAYLI';
                guideDesc.innerHTML = '<span class="fw-bold" style="color:#7c3aed;">🟣 ERP Geliştirme / Yetki (Birim Yöneticisi Onaylı)</span> &bull; Departman yöneticiniz onayladıktan sonra ERP ekibine düşecektir.';
            }
        }
    } else {
        // BT: Mevcut 2 aşamalı kurgu
        if (type === 'incident') {
            el.classList.add('active-incident');
            badge.className = 'badge bg-danger px-2.5 py-1 fw-bold';
            badge.innerText = 'ARIZA • ONAYSIZ DOĞRUDAN İŞ EMRİ';
            guideDesc.innerHTML = '<span class="text-danger fw-bold">🔴 Arıza Bildirimi (Doğrudan BT İş Emri)</span> &bull; Lütfen aşağıdaki talep detaylarını doldurunuz.';
        } else {
            el.classList.add('active-service');
            if (isManager || !hasManager) {
                badge.className = 'badge bg-success px-2.5 py-1 fw-bold';
                badge.innerText = 'HİZMET TALEBİ • DOĞRUDAN BT TARAFI';
                guideDesc.innerHTML = '<span class="text-success fw-bold">🔵 Hizmet Talebi (Doğrudan Yetkili / Onaysız)</span> &bull; Lütfen aşağıdaki talep detaylarını doldurunuz.';
            } else {
                badge.className = 'badge bg-primary px-2.5 py-1 fw-bold';
                badge.innerText = 'HİZMET TALEBİ • YÖNETİCİ ONAYLI';
                guideDesc.innerHTML = '<span class="text-primary fw-bold">🔵 Hizmet Talebi (Birim Yöneticisi Onaylı)</span> &bull; Lütfen aşağıdaki talep detaylarını doldurunuz.';
            }
        }
    }

    var crossDeptCategories = @json($crossDeptCategories ?? []);
    var isCrossDept = (activeModule === 'it') && (
        crossDeptCategories.includes(categoryName) || 
        categoryName.indexOf('Yetki') !== -1 || 
        categoryName.indexOf('Klasör') !== -1
    );

    if (isCrossDept) {
        targetDept.classList.remove('d-none');
        if (targetDeptSelect) {
            targetDeptSelect.setAttribute('required', 'required');
        }
    } else {
        targetDept.classList.add('d-none');
        if (targetDeptSelect) {
            targetDeptSelect.removeAttribute('required');
            targetDeptSelect.value = '';
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var oldCat = @json(old('category', ''));

    if (oldCat) {
        var tiles = document.querySelectorAll('.catalog-item');
        tiles.forEach(function(tile) {
            if (tile.innerText.indexOf(oldCat) !== -1) {
                tile.click();
            }
        });
    }

    // Form Gönderim Güvenlik Kontrolü
    var form = document.getElementById('ticketCreateForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            var cat = document.getElementById('category').value;
            if (!cat) {
                e.preventDefault();
                alert('Lütfen önce yukarıdaki kutulardan talebinize uygun olan bir kategori seçiniz!');
                document.getElementById('guide_banner').scrollIntoView({ behavior: 'smooth' });
                return;
            }

            var targetDeptBox = document.getElementById('target_department_group');
            var targetDeptSelect = document.getElementById('target_department_id');
            if (targetDeptBox && !targetDeptBox.classList.contains('d-none')) {
                if (!targetDeptSelect.value) {
                    e.preventDefault();
                    alert('Seçtiğiniz talep türü çift aşamalı çapraz onay gerektirmektedir. Lütfen erişilmek istenen hedef departmanı seçiniz!');
                    targetDeptSelect.focus();
                    targetDeptBox.scrollIntoView({ behavior: 'smooth' });
                    return;
                }
            }
        });
    }
});
</script>
@endsection
