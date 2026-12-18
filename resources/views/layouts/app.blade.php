<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title','BT Talep ve Destek Sistemi')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('assets/css/theme.css') }}?v={{ @filemtime(public_path('assets/css/theme.css')) ?: time() }}" rel="stylesheet">
</head>
<body>
    @php
        $authUser = auth()->user();
        $currentMod = session('active_portal', 'it');
        $currentModEnum = \App\Enums\ServiceModule::fromSafe($currentMod);
    @endphp
    <div class="ys-shell">
        <aside class="ys-sidebar">
            <a class="ys-brand" href="{{ route('portal') }}">
                <img src="{{ asset('assets/img/logo.svg') }}">
                <div>
                    <strong>OpsDock</strong>
                    <small>{{ $currentModEnum->tag() }}</small>
                </div>
            </a>
            <nav class="ys-nav">
                @if($authUser)
                <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard', ['module' => $currentMod]) }}" title="Dashboard">
                    <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
                </a>
                @endif
                
                <div class="ys-nav-label">ITSM & DESTEK</div>
                <a class="{{ request()->routeIs('tickets.index') || request()->routeIs('tickets.show') ? 'active' : '' }}" href="{{ route('tickets.index', ['module' => $currentMod]) }}" title="{{ ($authUser && $authUser->canManageModule($currentMod)) ? ($currentModEnum->shortLabel() . ' Destek Masası') : ($currentModEnum->shortLabel() . ' Taleplerim') }}">
                    <i class="bi bi-ticket-perforated"></i><span>{{ ($authUser && $authUser->canManageModule($currentMod)) ? ($currentModEnum->shortLabel() . ' Destek Masası') : ($currentModEnum->shortLabel() . ' Taleplerim') }}</span>
                </a>
                <a class="{{ request()->routeIs('tickets.create') ? 'active' : '' }}" href="{{ route('tickets.create', ['module' => $currentMod]) }}" title="{{ $currentModEnum->btnNewText() }}">
                    <i class="bi bi-plus-circle"></i><span>{{ $currentModEnum->btnNewText() }}</span>
                </a>
                <a class="{{ request()->routeIs('inventory.my-assets') ? 'active' : '' }}" href="{{ route('inventory.my-assets') }}" title="Üzerimdeki Zimmetler (BT & IFS)">
                    <i class="bi bi-person-vcard"></i><span>Zimmetlerim</span>
                </a>

                @if($authUser && ($authUser->canManageModule($currentMod) || $authUser->isSuperAdmin() || $authUser->isManager()))
                <a class="{{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index', ['module' => $currentMod]) }}" title="Faaliyet & Hizmet Raporları">
                    <i class="bi bi-file-earmark-bar-graph"></i><span>Raporlar</span>
                </a>
                @endif

                @if($authUser && $authUser->canManageInventory())
                <div class="ys-nav-label">ENVANTER & ZİMMET (BT)</div>
                <a class="{{ request()->routeIs('inventory.index') || request()->routeIs('inventory.show') ? 'active' : '' }}" href="{{ route('inventory.index') }}" title="BT Envanter Havuzu">
                    <i class="bi bi-pc-display-horizontal"></i><span>BT Envanter Havuzu</span>
                </a>
                <a class="{{ request()->routeIs('custody.*') ? 'active' : '' }}" href="{{ route('custody.index') }}" title="Genel Zimmet Listesi (BT & IFS)">
                    <i class="bi bi-clipboard2-check"></i><span>Genel Zimmet Listesi</span>
                </a>
                <a class="{{ request()->routeIs('contracts.*') ? 'active' : '' }}" href="{{ route('contracts.index') }}" title="BT Lisans & Sözleşmeler">
                    <i class="bi bi-file-earmark-check"></i><span>BT Lisans & Sözleşmeler</span>
                </a>
                <a class="{{ request()->routeIs('shipyard-plan.*') ? 'active' : '' }}" href="{{ route('shipyard-plan.index') }}" title="Tersane Planı & BT Altyapı Haritası">
                    <i class="bi bi-map-fill text-info"></i><span>Tersane Planı</span>
                </a>
                @endif
                
                @if($authUser && $authUser->canViewPrinters())
                <div class="ys-nav-label">YAZICI SAYAÇ TAKİP</div>
                <a class="{{ request()->routeIs('printers.index') || request()->routeIs('printers.show') ? 'active' : '' }}" href="{{ route('printers.index') }}" title="Yazıcı & Fotokopi Listesi">
                    <i class="bi bi-printer"></i><span>Yazıcı Havuzu</span>
                </a>
                <a class="{{ request()->routeIs('printers.reports.*') ? 'active' : '' }}" href="{{ route('printers.reports.index') }}" title="Sayaç & Kopya Raporları">
                    <i class="bi bi-bar-chart-line"></i><span>Sayaç Raporları & Matris</span>
                </a>
                @endif
                
                @if($authUser && ($authUser->isItStaff() || $authUser->isSuperAdmin() || $authUser->isItManager()))
                <div class="ys-nav-label">YÖNETİM & DİZİN</div>
                
                <a class="{{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}" title="Kullanıcı Dizin Rehberi">
                    <i class="bi bi-people"></i><span>Kullanıcı Dizin Rehberi</span>
                </a>

                @if($authUser->isSuperAdmin() || $authUser->isItManager())
                <a class="{{ request()->routeIs('departments.*') ? 'active' : '' }}" href="{{ route('departments.index') }}" title="Departman Yönetimi">
                    <i class="bi bi-diagram-3"></i><span>Departman Yönetimi</span>
                </a>
                {{-- Menü Yetkileri modülü şimdilik devre dışı (kullanıcı talebi) --}}
                @endif

                <a class="{{ request()->routeIs('audit-logs.*') ? 'active' : '' }}" href="{{ route('audit-logs.index') }}" title="Sistem & Denetim Logları">
                    <i class="bi bi-shield-check"></i><span>Sistem & Denetim Logları</span>
                </a>

                @if($authUser->isSuperAdmin() || $authUser->isItManager())
                <a class="{{ request()->routeIs('settings.notifications') ? 'active' : '' }}" href="{{ route('settings.notifications') }}" title="E-Posta Bildirim Ayarları">
                    <i class="bi bi-bell-gear"></i><span>Bildirim Ayarları</span>
                </a>

                <a class="{{ request()->routeIs('settings.categories') ? 'active' : '' }}" href="{{ route('settings.categories') }}" title="Hizmet Kataloğu Yönetimi">
                    <i class="bi bi-grid-3x3-gap"></i><span>Hizmet Kataloğu</span>
                </a>

                <a class="{{ request()->routeIs('settings.graph') ? 'active' : '' }}" href="{{ route('settings.graph') }}" title="Microsoft 365 & Graph API">
                    <i class="bi bi-microsoft"></i><span>Microsoft 365 & Graph API</span>
                </a>
                @endif

                @if($authUser->isSuperAdmin())
                <a class="{{ request()->routeIs('inventory.ifs-settings') ? 'active' : '' }}" href="{{ route('inventory.ifs-settings') }}" title="IFS ERP Entegrasyon & Senkronizasyon">
                    <i class="bi bi-hdd-network-fill text-info"></i><span>IFS ERP Entegrasyonu</span>
                </a>
                <a class="{{ request()->routeIs('settings.user-permissions.*') ? 'active' : '' }}" href="{{ route('settings.user-permissions.index') }}" title="Kullanıcı Yetkilendirme & Rol Yönetimi">
                    <i class="bi bi-shield-lock-fill text-warning"></i><span>Kullanıcı Yetkileri</span>
                </a>
                <a class="{{ request()->routeIs('settings.ldap') ? 'active' : '' }}" href="{{ route('settings.ldap') }}" title="Active Directory / LDAP">
                    <i class="bi bi-shield-lock"></i><span>LDAP / Active Directory</span>
                </a>
                <a class="{{ request()->routeIs('settings.backups') ? 'active' : '' }}" href="{{ route('settings.backups') }}" title="Veritabanı Yedekleri & Arşiv">
                    <i class="bi bi-database-down"></i><span>Veritabanı Yedekleri</span>
                </a>
                @endif
                @endif
            </nav>
            <div class="px-3 pb-2">
                <a href="{{ route('portal') }}" class="btn btn-outline-light w-100 d-flex align-items-center justify-content-center gap-2 mb-2" style="font-size: 12.5px;" title="Ana Portala Dön">
                    <i class="bi bi-grid-3x3-gap-fill"></i><span>Portallara Dön</span>
                </a>
            </div>
            <form method="post" action="{{ route('logout') }}" class="p-3 pt-0">
                @csrf
                <button class="btn btn-outline-light w-100 d-flex align-items-center justify-content-center gap-2" title="Çıkış Yap">
                    <i class="bi bi-box-arrow-right"></i><span>Çıkış Yap</span>
                </button>
            </form>
        </aside>
        <main class="ys-main">
            <header class="ys-topbar">
                <button class="btn ys-icon-btn shadow-sm" id="sidebarToggle" title="Menüyü Daralt / Genişlet"><i class="bi bi-list fs-5"></i></button>
                
                <!-- AKTİF HİZMET MASASI ROZETİ VE DİKKAT ÇEKİCİ DEĞİŞTİR BUTONU -->
                <div class="d-flex align-items-center gap-2 ms-3">
                    <span class="badge bg-light text-dark border px-3 py-2 fw-bold d-flex align-items-center gap-2 shadow-sm" style="font-size: 13px;">
                        <i class="bi {{ $currentModEnum->icon() }}" style="color: {{ $currentModEnum->iconColor() }}; font-size: 16px;"></i>
                        <span>{{ $currentModEnum->label() }}</span>
                    </span>

                    <a href="{{ route('portal') }}" class="btn btn-sm btn-outline-primary fw-bold d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-3 shadow-sm ms-2" style="font-size: 12.5px;" title="Farklı bir hizmet masasına geçmek için tıklayın">
                        <i class="bi bi-grid-3x3-gap-fill text-primary"></i>
                        <span>Hizmet Masasını Değiştir</span>
                    </a>
                </div>

                <div class="ms-auto d-flex align-items-center gap-2">
                    @include('partials.notifications_dropdown')
                    @if($authUser)
                    <div class="ys-user">
                        <span>{{ strtoupper(substr($authUser->name ?? 'U', 0, 1)) }}</span>
                        <div>
                            <strong>{{ $authUser->full_name }}</strong>
                            <small class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 ms-1 fw-bold">
                                {{ $authUser->role_badge }}
                            </small>
                        </div>
                    </div>
                    @endif
                </div>
            </header>
            <section class="ys-content">
                @yield('content')
            </section>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
