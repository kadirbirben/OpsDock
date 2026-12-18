<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OpsDock - Kurumsal Çözüm Platformu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/theme.css') }}?v={{ @filemtime(public_path('assets/css/theme.css')) ?: time() }}" rel="stylesheet">
    <style>
        :root {
            --icon-it-bg: #e0f2fe;
            --icon-it-border: #bae6fd;
            --icon-it-color: #0284c7;

            --icon-erp-bg: #f3e8ff;
            --icon-erp-border: #e9d5ff;
            --icon-erp-color: #7c3aed;

            --icon-admin-bg: #ccfbf1;
            --icon-admin-border: #99f6e4;
            --icon-admin-color: #0d9488;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--ys-bg);
            color: var(--ys-text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* 1. LACİVERT KURUMSAL ÜST ÇUBUK (ALTERNATIVE 3) */
        .portal-topbar {
            background: linear-gradient(180deg, #061a33, #0a2c50);
            border-bottom: 2px solid var(--ys-blue);
            padding: 12px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            color: #ffffff;
            position: relative;
            z-index: 1050;
        }
        .portal-top-brand {
            display: flex;
            align-items: center;
            gap: 16px;
            text-decoration: none;
            color: #ffffff;
        }
        .portal-brand-img-box {
            background: #ffffff;
            padding: 5px 12px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }
        .portal-brand-img-box img {
            height: 38px;
            object-fit: contain;
        }
        .portal-brand-divider {
            width: 1.5px;
            height: 28px;
            background: rgba(255, 255, 255, 0.25);
        }
        .portal-brand-title {
            font-size: 15px;
            font-weight: 800;
            letter-spacing: 0.8px;
            color: #ffffff;
            text-transform: uppercase;
        }

        .portal-user-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 12px;
            padding: 4px 14px 4px 6px;
            text-align: left;
        }
        .portal-user-avatar-sm {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: linear-gradient(135deg, var(--ys-blue), var(--ys-cyan));
            color: #ffffff;
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 13.5px;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.25);
        }
        .portal-topbar #ysNotificationWrapper {
            margin-right: 0 !important;
        }
        .portal-topbar #ysNotificationDropdown {
            width: 40px;
            height: 40px;
            border-radius: 11px;
        }

        /* Hub Container */
        .hub-container {
            max-width: 1240px;
            margin: 0 auto;
            padding: 36px 20px 60px;
            flex: 1;
            width: 100%;
        }

        /* 2. MERKEZİ LOGO VE HERO ALANI (ALTERNATIVE 3) */
        .hub-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .hero-logo-box {
            display: inline-block;
            background: #ffffff;
            padding: 16px 36px;
            border-radius: 22px;
            border: 1.5px solid var(--ys-border);
            box-shadow: 0 10px 30px rgba(15, 41, 76, 0.08);
            margin-bottom: 22px;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .hero-logo-box:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 38px rgba(15, 41, 76, 0.12);
        }
        .hero-logo-box img {
            height: 56px;
            object-fit: contain;
            display: block;
        }
        .hub-title {
            font-size: 32px;
            font-weight: 900;
            color: var(--ys-navy);
            letter-spacing: -0.6px;
            margin-bottom: 10px;
        }
        .hub-subtitle {
            font-size: 15px;
            color: var(--ys-muted);
            max-width: 680px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* 3 Big Cards */
        .portal-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 28px;
            margin-bottom: 36px;
        }
        @media (max-width: 992px) {
            .portal-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }

        .portal-card {
            background: var(--ys-card);
            border: 1px solid var(--ys-border);
            border-radius: var(--ys-radius);
            box-shadow: var(--ys-shadow);
            overflow: hidden;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            display: flex;
            flex-direction: column;
            text-align: center;
        }
        .portal-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 18px 40px rgba(15, 41, 76, 0.12);
            border-color: #cbd5e1;
        }
        .portal-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #0d5bd7, #23a9f2);
            opacity: 0.85;
        }

        .portal-body {
            padding: 36px 28px 28px;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* Distinct Icon Box Styles */
        .portal-icon-box {
            width: 72px;
            height: 72px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-bottom: 22px;
            transition: all 0.25s ease;
        }
        .portal-card:hover .portal-icon-box {
            transform: scale(1.08);
        }

        .icon-it {
            background: var(--icon-it-bg);
            border: 1px solid var(--icon-it-border);
            color: var(--icon-it-color);
        }
        .portal-card:hover .icon-it {
            background: var(--icon-it-color);
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.3);
        }

        .icon-erp {
            background: var(--icon-erp-bg);
            border: 1px solid var(--icon-erp-border);
            color: var(--icon-erp-color);
        }
        .portal-card:hover .icon-erp {
            background: var(--icon-erp-color);
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(124, 58, 237, 0.3);
        }

        .icon-admin {
            background: var(--icon-admin-bg);
            border: 1px solid var(--icon-admin-border);
            color: var(--icon-admin-color);
        }
        .portal-card:hover .icon-admin {
            background: var(--icon-admin-color);
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(13, 148, 136, 0.3);
        }

        .portal-name {
            font-size: 21px;
            font-weight: 800;
            color: var(--ys-navy);
            margin-bottom: 12px;
            letter-spacing: -0.2px;
        }
        .portal-desc {
            font-size: 13.5px;
            color: var(--ys-muted);
            line-height: 1.6;
            margin-bottom: 24px;
            min-height: 64px;
        }

        /* Stats Bar */
        .portal-stats-bar {
            width: 100%;
            background: #f8fafc;
            border: 1px solid var(--ys-border);
            border-radius: 12px;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: space-around;
            margin-bottom: 24px;
        }
        .p-stat-item {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .p-stat-num {
            font-size: 20px;
            font-weight: 800;
            color: var(--ys-navy);
            line-height: 1.2;
        }
        .p-stat-lbl {
            font-size: 11.5px;
            color: var(--ys-muted);
            font-weight: 600;
            margin-top: 2px;
        }
        .p-stat-divider {
            width: 1px;
            height: 28px;
            background: var(--ys-border);
        }

        /* Button Group */
        .portal-btn-group {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .btn-enter-portal {
            background: linear-gradient(135deg, #0d5bd7, #23a9f2);
            border: 0;
            border-radius: 12px;
            padding: 12px 18px;
            font-weight: 700;
            font-size: 13.5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            color: #fff !important;
            transition: all 0.2s;
            box-shadow: 0 4px 14px rgba(13, 91, 215, 0.22);
        }
        .btn-enter-portal:hover {
            opacity: 0.94;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(13, 91, 215, 0.32);
        }
        .btn-quick-new {
            background: #ffffff;
            border: 1px solid var(--ys-border);
            padding: 11px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            color: var(--ys-navy);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-quick-new:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            color: var(--ys-blue);
        }

        /* Bottom User Panel */
        .hub-footer-panel {
            background: var(--ys-card);
            border: 1px solid var(--ys-border);
            border-radius: 16px;
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--ys-shadow);
        }
        .hub-footer-info {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .hub-user-avatar {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--ys-blue), var(--ys-cyan));
            color: #fff;
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 16px;
        }
    </style>
</head>
<body>
    @php
        $authUser = auth()->user();
    @endphp

    <!-- 1. LACİVERT KURUMSAL ÜST ÇUBUK -->
    <header class="portal-topbar">
        <a href="{{ route('portal') }}" class="portal-top-brand">
            <div class="portal-brand-img-box">
                <img src="{{ asset('assets/img/logo.svg') }}" alt="OpsDock">
            </div>
            <div class="portal-brand-divider"></div>
            <div class="portal-brand-title">KURUMSAL ÇÖZÜM PLATFORMU</div>
        </a>

        <div class="d-flex align-items-center gap-3">
            @if($authUser)
                @include('partials.notifications_dropdown')
                <div class="d-none d-md-flex portal-user-pill text-white">
                    <div class="portal-user-avatar-sm">
                        {{ strtoupper(substr($authUser->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="text-start">
                        <strong class="d-block text-white" style="font-size: 13px; line-height: 1.25;">{{ $authUser->full_name }}</strong>
                        <small class="d-block text-white-50" style="font-size: 11px; line-height: 1.2;">{{ $authUser->role_badge }} &bull; {{ $authUser->department?->name ?? 'Genel' }}</small>
                    </div>
                </div>
                <form method="post" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-light d-flex align-items-center gap-2 px-3 py-2 rounded-3 fw-bold" style="font-size: 12px;" title="Güvenli Çıkış Yap">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Çıkış Yap</span>
                    </button>
                </form>
            @endif
        </div>
    </header>

    <!-- HUB ANA ALANI -->
    <main class="hub-container">
        
        <!-- 2. MERKEZİ LOGO ROZETİ VE ŞIK BAŞLIK -->
        <div class="hub-header">
            <div class="hero-logo-box">
                <img src="{{ asset('assets/img/logo.svg') }}" alt="OpsDock">
            </div>
            <h1 class="hub-title">Kurumsal Hizmet ve Talep Masaları</h1>
            <p class="hub-subtitle">
                Tersanemiz genelindeki tüm bilişim sistemleri, kurumsal ERP yazılımı ve idari işler süreçleriniz için ilgili birim masasını seçiniz.
            </p>
        </div>

        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm border-0 d-flex align-items-center" role="alert" style="border-radius: 12px; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0 !important;">
            <i class="bi bi-check-circle-fill me-2 fs-5 text-success"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Kapat"></button>
        </div>
        @endif

        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm border-0 d-flex align-items-center" role="alert" style="border-radius: 12px;">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Kapat"></button>
        </div>
        @endif

        @php
            $portalNotifs = $authUser ? app(\App\Services\NotificationService::class)->getNotifications($authUser) : ['count' => 0, 'urgent_count' => 0];
        @endphp
        @if($portalNotifs['count'] > 0)
        <div class="alert alert-white border shadow-sm d-flex align-items-center justify-content-between p-3.5 mb-4 rounded-4" 
             style="background: #ffffff; border-left: 5px solid {{ $portalNotifs['urgent_count'] > 0 ? '#dc3545' : '#0d5bd7' }} !important; box-shadow: 0 4px 18px rgba(0,0,0,0.06) !important;">
            <div class="d-flex align-items-center gap-3">
                <div class="d-grid place-items-center rounded-3 {{ $portalNotifs['urgent_count'] > 0 ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' }}" 
                     style="width: 44px; height: 44px; flex-shrink: 0;">
                    <i class="bi bi-bell-fill fs-5"></i>
                </div>
                <div>
                    <strong class="d-block text-dark" style="font-size: 14px;">
                        @if($portalNotifs['urgent_count'] > 0)
                            <span class="text-danger fw-bold"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $portalNotifs['urgent_count'] }} Adet Acil İşlem</span> ve toplam {{ $portalNotifs['count'] }} adet bekleyen bildiriminiz bulunmaktadır.
                        @else
                            {{ $portalNotifs['count'] }} adet yeni bildiriminiz bulunmaktadır.
                        @endif
                    </strong>
                    <small class="text-muted">Sonuçlanan taleplerinizi, onay süreçlerinizi ve güncellemeleri sağ üstteki zil simgesinden inceleyebilirsiniz.</small>
                </div>
            </div>
            <div class="flex-shrink-0 ms-3">
                <button type="button" 
                        onclick="var btn = document.getElementById('ysNotificationDropdown'); if(btn){ btn.click(); window.scrollTo({top: 0, behavior: 'smooth'}); }" 
                        class="btn btn-sm btn-primary fw-bold px-3.5 py-2 rounded-3 d-flex align-items-center gap-1.5 shadow-sm" 
                        style="font-size: 12.5px;">
                    <i class="bi bi-bell"></i>
                    <span>Bildirimleri Aç ({{ $portalNotifs['count'] }})</span>
                </button>
            </div>
        </div>
        @endif

        <div class="portal-grid">
            
            <!-- 1. KUTU: BT TALEP -->
            <div class="portal-card">
                <div class="portal-body">
                    <div class="portal-icon-box icon-it">
                        <i class="bi bi-laptop"></i>
                    </div>
                    <div class="portal-name">BT Talep Portalı</div>
                    <div class="portal-desc">
                        Bilgisayar, çevre birimleri, ağ/internet erişimi, e-posta, yazıcı arızaları, donanım ve yazılım lisans talepleri.
                    </div>

                    <div class="portal-stats-bar">
                        <div class="p-stat-item">
                            <span class="p-stat-num text-primary">{{ $stats['it']['open'] ?? 0 }}</span>
                            <span class="p-stat-lbl">Açık Talebim</span>
                        </div>
                        <div class="p-stat-divider"></div>
                        <div class="p-stat-item">
                            <span class="p-stat-num text-success">{{ $stats['it']['solved'] ?? 0 }}</span>
                            <span class="p-stat-lbl">Çözülen Talebim</span>
                        </div>
                        @if(($stats['it']['pool_pending'] ?? 0) > 0)
                        <div class="p-stat-divider"></div>
                        <div class="p-stat-item">
                            <span class="p-stat-num text-warning">{{ $stats['it']['pool_pending'] }}</span>
                            <span class="p-stat-lbl">Havuzda Bekleyen</span>
                        </div>
                        @endif
                    </div>

                    <div class="portal-btn-group">
                        <a href="{{ route('portal.select', ['module' => 'it']) }}" class="btn-enter-portal">
                            <span>BT Portalı'na Giriş Yap</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                        <a href="{{ route('tickets.create', ['module' => 'it']) }}" class="btn-quick-new">
                            <i class="bi bi-plus-circle text-primary"></i>
                            <span>Yeni BT Talebi Aç</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- 2. KUTU: ERP TALEP -->
            <div class="portal-card">
                <div class="portal-body">
                    <div class="portal-icon-box icon-erp">
                        <i class="bi bi-database-fill-gear"></i>
                    </div>
                    <div class="portal-name">ERP Talep Portalı</div>
                    <div class="portal-desc">
                        ERP modül ve ekran hataları, yeni form/rapor talepleri, veri düzeltme, kullanıcı yetkilendirme ve süreç desteği.
                    </div>

                    <div class="portal-stats-bar">
                        <div class="p-stat-item">
                            <span class="p-stat-num text-primary">{{ $stats['erp']['open'] ?? 0 }}</span>
                            <span class="p-stat-lbl">Açık Talebim</span>
                        </div>
                        <div class="p-stat-divider"></div>
                        <div class="p-stat-item">
                            <span class="p-stat-num text-success">{{ $stats['erp']['solved'] ?? 0 }}</span>
                            <span class="p-stat-lbl">Çözülen Talebim</span>
                        </div>
                        @if(($stats['erp']['pool_pending'] ?? 0) > 0)
                        <div class="p-stat-divider"></div>
                        <div class="p-stat-item">
                            <span class="p-stat-num text-warning">{{ $stats['erp']['pool_pending'] }}</span>
                            <span class="p-stat-lbl">Havuzda Bekleyen</span>
                        </div>
                        @endif
                    </div>

                    <div class="portal-btn-group">
                        <a href="{{ route('portal.select', ['module' => 'erp']) }}" class="btn-enter-portal">
                            <span>ERP Portalı'na Giriş Yap</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                        <a href="{{ route('tickets.create', ['module' => 'erp']) }}" class="btn-quick-new">
                            <i class="bi bi-plus-circle" style="color: #7c3aed;"></i>
                            <span>Yeni ERP Talebi Aç</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- 3. KUTU: İDARİ İŞLER TALEP -->
            <div class="portal-card">
                <div class="portal-body">
                    <div class="portal-icon-box icon-admin">
                        <i class="bi bi-building-gear"></i>
                    </div>
                    <div class="portal-name">İdari İşler Portalı</div>
                    <div class="portal-desc">
                        Bina/ofis bakım ve onarım, tesisat/klima arızaları, araç/servis talebi, kırtasiye, sarf malzeme ve kargo işlemleri.
                    </div>

                    <div class="portal-stats-bar">
                        <div class="p-stat-item">
                            <span class="p-stat-num text-primary">{{ $stats['administrative']['open'] ?? 0 }}</span>
                            <span class="p-stat-lbl">Açık Talebim</span>
                        </div>
                        <div class="p-stat-divider"></div>
                        <div class="p-stat-item">
                            <span class="p-stat-num text-success">{{ $stats['administrative']['solved'] ?? 0 }}</span>
                            <span class="p-stat-lbl">Çözülen Talebim</span>
                        </div>
                        @if(($stats['administrative']['pool_pending'] ?? 0) > 0)
                        <div class="p-stat-divider"></div>
                        <div class="p-stat-item">
                            <span class="p-stat-num text-warning">{{ $stats['administrative']['pool_pending'] }}</span>
                            <span class="p-stat-lbl">Havuzda Bekleyen</span>
                        </div>
                        @endif
                    </div>

                    <div class="portal-btn-group">
                        <a href="{{ route('portal.select', ['module' => 'administrative']) }}" class="btn-enter-portal">
                            <span>İdari İşler Portalı'na Giriş Yap</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                        <a href="{{ route('tickets.create', ['module' => 'administrative']) }}" class="btn-quick-new">
                            <i class="bi bi-plus-circle" style="color: #0d9488;"></i>
                            <span>Yeni İdari Talep Aç</span>
                        </a>
                    </div>
                </div>
            </div>

        </div>

        <!-- KULLANICI ÖZET BİLGİ KARTI -->
        @if($authUser)
        <div class="hub-footer-panel">
            <div class="hub-footer-info">
                <div class="hub-user-avatar">
                    {{ strtoupper(substr($authUser->name ?? 'U', 0, 1)) }}
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <strong style="color: var(--ys-navy); font-size: 15px;">{{ $authUser->full_name }}</strong>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0.5" style="font-size: 11px;">
                            {{ $authUser->role_badge }}
                        </span>
                    </div>
                    <small class="text-muted">
                        {{ $authUser->department_name ?? 'Tersane Personeli' }} &bull; 
                        Sistemde toplam <strong>{{ $totalOpen }}</strong> adet açık talebiniz bulunmaktadır
                    </small>
                </div>
            </div>
            <div>
                <span class="badge bg-light text-muted border px-3 py-2 fw-semibold">
                    <i class="bi bi-shield-check text-success me-1"></i> OpsDock Hizmet Masası v2.0
                </span>
            </div>
        </div>
        @endif

    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
