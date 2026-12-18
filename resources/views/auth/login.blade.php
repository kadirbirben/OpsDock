<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BT Talep ve Destek Sistemi - OpsDock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('assets/css/theme.css') }}?v={{ @filemtime(public_path('assets/css/theme.css')) ?: time() }}" rel="stylesheet">
    <style>
        .ys-video-container {
            position: relative;
            min-height: 100vh;
            overflow: hidden;
            display: flex;
        }
        .ys-bg-video {
            position: absolute;
            top: 50%;
            left: 50%;
            min-width: 100%;
            min-height: 100%;
            width: auto;
            height: auto;
            transform: translate(-50%, -50%);
            object-fit: cover;
            z-index: 1;
        }
        .ys-video-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(6, 26, 51, 0.84) 0%, rgba(10, 44, 80, 0.74) 50%, rgba(4, 18, 36, 0.94) 100%);
            z-index: 2;
            backdrop-filter: blur(2px);
        }
        .ys-login-layout {
            position: relative;
            z-index: 3;
            width: 100%;
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.25fr 0.85fr;
        }
        .ys-brand-hero {
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 6vw 7vw;
            color: #fff;
        }
        .ys-badge-glow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(35, 169, 242, 0.15);
            border: 1px solid rgba(35, 169, 242, 0.35);
            color: #23a9f2;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.8px;
            padding: 8px 18px;
            border-radius: 30px;
            margin-bottom: 22px;
            width: fit-content;
            backdrop-filter: blur(10px);
        }
        .ys-badge-glow i {
            font-size: 14px;
        }
        .ys-brand-hero h1 {
            font-size: clamp(34px, 4vw, 56px);
            font-weight: 900;
            line-height: 1.15;
            margin: 0 0 16px 0;
            color: #ffffff;
            text-shadow: 0 4px 20px rgba(0,0,0,0.45);
        }
        .ys-brand-hero p {
            max-width: 560px;
            color: rgba(225, 238, 255, 0.9);
            font-size: 17px;
            line-height: 1.6;
            margin-bottom: 30px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }
        .ys-hero-features {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
            margin-top: 5px;
        }
        .ys-hero-feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: #e2f0fc;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.08);
            padding: 10px 18px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(8px);
        }
        .ys-hero-feature-item i {
            color: #23a9f2;
            font-size: 18px;
        }
        .ys-form-wrapper {
            display: grid;
            place-items: center;
            padding: 40px 30px;
        }
        .ys-glass-card {
            width: min(440px, 100%);
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.85);
            border-radius: 24px;
            padding: 36px 34px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
        }
        .ys-glass-card .logo-area {
            text-align: center;
            margin-bottom: 24px;
        }
        .ys-glass-card .logo-area img {
            height: 68px;
            width: auto;
            max-width: 270px;
            object-fit: contain;
            margin-bottom: 16px;
            display: inline-block;
            transition: transform 0.3s ease;
        }
        .ys-glass-card .logo-area img:hover {
            transform: scale(1.02);
        }
        .ys-glass-card h2 {
            font-size: 24px;
            font-weight: 900;
            color: #071d38;
            margin-bottom: 3px;
            letter-spacing: 1px;
        }
        .ys-glass-card p.subtitle {
            color: #64748b;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 22px;
        }
        .ys-input-group {
            position: relative;
            margin-bottom: 18px;
        }
        .ys-input-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
        }
        .ys-input-group .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .ys-input-group .input-wrapper i {
            position: absolute;
            left: 14px;
            color: #94a3b8;
            font-size: 16px;
        }
        .ys-input-group input {
            width: 100%;
            height: 48px;
            padding: 10px 14px 10px 42px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            font-size: 14px;
            color: #0f172a;
            transition: all 0.2s ease;
        }
        .ys-input-group input:focus {
            outline: none;
            background: #ffffff;
            border-color: #23a9f2;
            box-shadow: 0 0 0 4px rgba(35, 169, 242, 0.15);
        }
        .ys-submit-btn {
            width: 100%;
            height: 50px;
            background: linear-gradient(135deg, #0d5bd7 0%, #23a9f2 100%);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            cursor: pointer;
            box-shadow: 0 10px 25px -5px rgba(13, 91, 215, 0.4);
            transition: all 0.25s ease;
            margin-top: 22px;
        }
        .ys-submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -5px rgba(13, 91, 215, 0.55);
        }
        .ys-submit-btn:active {
            transform: translateY(0);
        }
        .ys-ad-info-box {
            margin-top: 20px;
            padding: 12px 14px;
            background: rgba(13, 91, 215, 0.05);
            border: 1px dashed rgba(13, 91, 215, 0.28);
            border-radius: 12px;
            font-size: 12px;
            line-height: 1.5;
            color: #1e40af;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        .ys-ad-info-box i {
            font-size: 18px;
            color: #0d5bd7;
            flex-shrink: 0;
            margin-top: 1px;
        }
        @media (max-width: 991px) {
            .ys-login-layout {
                grid-template-columns: 1fr;
            }
            .ys-brand-hero {
                display: none;
            }
            .ys-form-wrapper {
                min-height: 100vh;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="ys-video-container" style="background: radial-gradient(circle at 20% 25%, #123c73 0%, #071d38 55%, #041022 100%);">
        <!-- Dark Blue Gradient Overlay -->
        <div class="ys-video-overlay"></div>

        <!-- Content Layout -->
        <div class="ys-login-layout">
            <!-- Left Hero Section -->
            <div class="ys-brand-hero">
                <div class="ys-badge-glow">
                    <i class="bi bi-layers-fill"></i> KURUMSAL TALEP VE ÇÖZÜM PLATFORMU
                </div>
                <h1>Kurumsal Destek,<br>Tek Merkezde</h1>
                <p>BT, ERP ve İdari İşler taleplerinizi oluşturun, süreci şeffaflıkla takip edin.</p>
                
                <div class="ys-hero-features">
                    <div class="ys-hero-feature-item">
                        <i class="bi bi-shield-lock-fill"></i> Tek Şifre, Tüm Portallar
                    </div>
                    <div class="ys-hero-feature-item">
                        <i class="bi bi-people-fill"></i> Hızlı ve Şeffaf Onay Süreci
                    </div>
                    <div class="ys-hero-feature-item">
                        <i class="bi bi-stopwatch-fill"></i> Anlık Talep ve SLA Takibi
                    </div>
                </div>
            </div>

            <!-- Right Glassmorphism Login Card -->
            <div class="ys-form-wrapper">
                <div class="ys-glass-card">
                    <div class="logo-area">
                        <img src="{{ asset('assets/img/logo.svg') }}" alt="OpsDock Logo" onerror="this.style.display='none'">
                        <h2>Kurumsal Hizmet Masası</h2>
                        <p class="subtitle">BT &bull; ERP &bull; İdari İşler Portalları</p>
                    </div>

                    @if($errors->any())
                    <div class="alert alert-danger border-0 shadow-sm py-2 px-3 mb-3 d-flex align-items-center gap-2" style="font-size: 13px; border-radius: 10px;">
                        <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                        <div>{{ $errors->first() }}</div>
                    </div>
                    @endif

                    @if(session('success'))
                    <div class="alert alert-success border-0 shadow-sm py-2 px-3 mb-3 d-flex align-items-center gap-2" style="font-size: 13px; border-radius: 10px;">
                        <i class="bi bi-check-circle-fill text-success fs-5"></i>
                        <div>{{ session('success') }}</div>
                    </div>
                    @endif

                    <form method="post" action="{{ route('login.store') }}">
                        @csrf
                        <div class="ys-input-group">
                            <label for="login">Kullanıcı Adı</label>
                            <div class="input-wrapper">
                                <i class="bi bi-person"></i>
                                <input id="login" name="login" value="{{ old('login') }}" placeholder="kullanici.adiniz" required autofocus>
                            </div>
                        </div>

                        <div class="ys-input-group">
                            <label for="password">Şifre</label>
                            <div class="input-wrapper">
                                <i class="bi bi-lock"></i>
                                <input id="password" type="password" name="password" placeholder="••••••••" required>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember" style="border-color: #cbd5e1;">
                                <label class="form-check-label text-secondary" for="remember" style="font-size: 13px;">Beni hatırla</label>
                            </div>
                            <span class="text-secondary" style="font-size: 12px;">Domain: <strong>opsdock.local</strong></span>
                        </div>

                        <button type="submit" class="ys-submit-btn">
                            <span>Sisteme Giriş Yap</span>
                            <i class="bi bi-arrow-right"></i>
                        </button>
                    </form>

                    @if(filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN))
                    <div class="mt-3 p-3 rounded-4 border" style="background: #f3f6fb; border-color: #dce5f2 !important;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold" style="font-size: 12px; color: #071d38;">
                                <i class="bi bi-play-circle-fill text-primary me-1"></i>Demo Simülasyon — Tek Tıkla Giriş
                            </span>
                            <span class="badge bg-primary-subtle text-primary" style="font-size: 10px;">DEMO MODE</span>
                        </div>
                        <div class="d-flex flex-wrap gap-1.5">
                            @foreach([
                                ['role' => 'admin',    'label' => 'Super Admin',  'cls' => 'btn-dark'],
                                ['role' => 'it',       'label' => 'IT Uzmanı',    'cls' => 'btn-primary'],
                                ['role' => 'erp',      'label' => 'ERP Uzmanı',   'cls' => 'btn-outline-primary'],
                                ['role' => 'manager',  'label' => 'Yönetici (Onay)', 'cls' => 'btn-warning text-dark'],
                                ['role' => 'employee', 'label' => 'Personel',     'cls' => 'btn-outline-secondary'],
                            ] as $demo)
                            <form method="post" action="{{ route('login.demo', $demo['role']) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $demo['cls'] }} fw-semibold rounded-3" style="font-size: 11.5px; padding: 4px 10px;">
                                    {{ $demo['label'] }}
                                </button>
                            </form>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <div class="ys-ad-info-box">
                        <i class="bi bi-info-circle-fill"></i>
                        <div>
                            Bilgisayarınızın açılışında kullandığınız kurumsal kullanıcı adı ve şifrenizle giriş yapabilirsiniz.
                        </div>
                    </div>

                    <small class="d-block text-center mt-4 text-muted" style="font-size: 11px;">
                        &copy; 2026 OpsDock &bull; Bilgi Teknolojileri Departmanı
                    </small>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
