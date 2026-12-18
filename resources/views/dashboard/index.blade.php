@extends('layouts.app')

@php
    $roleTitles = [
        'admin'      => 'Kurumsal Komuta & Yönetim Merkezi',
        'specialist' => $moduleEnum->shortLabel() . ' Uzman Operasyon Paneli',
        'manager'    => 'Birim Yöneticisi & Onay Merkezi',
        'employee'   => 'Personel Self-Servis & Talep Merkezi',
    ];
    $pageHeading = $roleTitles[$dashboardRole] ?? 'Dashboard';
@endphp

@section('title', $pageHeading . ' | OpsDock')

@section('content')

{{-- 👑 SUPER ADMIN & BT YÖNETİCİSİ İÇİN ROL GÖRÜNÜMÜ ÖNİZLEME ŞERİDİ --}}
@if($canPreviewRoles)
<div class="ys-card mb-4 py-2.5 px-3 border-primary border-opacity-25" style="background: linear-gradient(90deg, #f0f7ff 0%, #ffffff 100%);">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary px-2.5 py-1.5 fw-bold">
                <i class="bi bi-eye-fill me-1"></i>ROL BAZLI DASHBOARD ÖNİZLEME
            </span>
            <span class="text-secondary small d-none d-md-inline">
                Farklı kullanıcı türlerinin ekranlarını tek tıkla canlı verilerle inceleyebilirsiniz:
            </span>
        </div>
        <div class="btn-group btn-group-sm shadow-sm" role="group" aria-label="Rol Görünümü Seçici">
            <a href="{{ route('dashboard', ['module' => $activeModule, 'view_as' => 'admin']) }}"
               class="btn {{ $dashboardRole === 'admin' ? 'btn-primary fw-bold' : 'btn-outline-secondary bg-white text-dark' }} px-3">
                <i class="bi bi-shield-lock-fill me-1"></i>Yönetici (Admin)
            </a>
            <a href="{{ route('dashboard', ['module' => $activeModule, 'view_as' => 'specialist']) }}"
               class="btn {{ $dashboardRole === 'specialist' ? 'btn-primary fw-bold' : 'btn-outline-secondary bg-white text-dark' }} px-3">
                <i class="bi bi-headset me-1"></i>Uzman ({{ $moduleEnum->shortLabel() }})
            </a>
            <a href="{{ route('dashboard', ['module' => $activeModule, 'view_as' => 'manager']) }}"
               class="btn {{ $dashboardRole === 'manager' ? 'btn-primary fw-bold' : 'btn-outline-secondary bg-white text-dark' }} px-3">
                <i class="bi bi-person-check-fill me-1"></i>Birim Amiri
            </a>
            <a href="{{ route('dashboard', ['module' => $activeModule, 'view_as' => 'employee']) }}"
               class="btn {{ $dashboardRole === 'employee' ? 'btn-primary fw-bold' : 'btn-outline-secondary bg-white text-dark' }} px-3">
                <i class="bi bi-person-workspace me-1"></i>Personel
            </a>
        </div>
    </div>
</div>
@endif

{{-- ÜST BAŞLIK & HIZLI AKSİYON BUTONLARI --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <span class="ys-eyebrow">
            @if($dashboardRole === 'admin')
                OpsDock • TÜM HİZMET MASALARI KONSOLİDE GÖRÜNÜM
            @elseif($dashboardRole === 'specialist')
                {{ mb_strtoupper($moduleEnum->label(), 'UTF-8') }} • UZMAN ÇALIŞMA MASASI
            @elseif($dashboardRole === 'manager')
                {{ mb_strtoupper($user->department?->name ?? 'BİRİM YÖNETİMİ', 'UTF-8') }} • ONAY & TAKİP MERKEZİ
            @else
                HOŞ GELDİNİZ, {{ mb_strtoupper($user->full_name, 'UTF-8') }}
            @endif
        </span>
        <h1 class="ys-page-title mb-1">{{ $pageHeading }}</h1>
        <p class="text-secondary mb-0 small">
            @if($dashboardRole === 'admin')
                BT, Kurumsal ERP ve İdari İşler masalarının anlık operasyonel yükü, onay darboğazları ve altyapı sağlığı.
            @elseif($dashboardRole === 'specialist')
                Üzerinize atanan aktif işler, {{ $moduleEnum->shortLabel() }} havuzunda bekleyen talepler ve ekip içi iş yükü dağılımı.
            @elseif($dashboardRole === 'manager')
                Onayınızı bekleyen personel talepleri ve sorumlu olduğunuz birimin hizmet masası özeti.
            @else
                Açtığınız destek taleplerinin canlı durumu, onay süreçleri ve hızlı talep oluşturma ekranı.
            @endif
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary fw-semibold d-inline-flex align-items-center gap-1.5" href="{{ route('tickets.index', ['module' => $activeModule]) }}">
            <i class="bi bi-list-ul"></i>
            <span>{{ $dashboardRole === 'employee' ? 'Tüm Taleplerim' : 'Talep Listesi' }}</span>
        </a>
        @if($dashboardRole !== 'employee')
        <a class="btn btn-outline-primary fw-semibold d-inline-flex align-items-center gap-1.5" href="{{ route('reports.index', ['module' => $activeModule]) }}">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Faaliyet Raporu</span>
        </a>
        @endif
        <a class="btn btn-primary fw-bold d-inline-flex align-items-center gap-1.5 px-3" href="{{ route('tickets.create', ['module' => $activeModule]) }}">
            <i class="bi bi-plus-lg"></i>
            <span>{{ $moduleEnum->btnNewText() }}</span>
        </a>
    </div>
</div>

@if($user->isInServiceDepartment() && !$user->canManageModule($activeModule) && !$user->isSuperAdmin())
@php
    $ownMod = $user->getServiceModule() ?? 'it';
    $ownModEnum = \App\Enums\ServiceModule::fromSafe($ownMod);
@endphp
<div class="alert alert-info border-info border-opacity-25 d-flex flex-wrap align-items-center justify-content-between gap-2 rounded-3 shadow-sm mb-4 py-2.5 px-3">
    <div class="d-flex align-items-center gap-2 small">
        <i class="bi bi-info-circle-fill fs-5 text-info"></i>
        <span>
            Şu anda <strong>{{ $moduleEnum->label() }}</strong> ekranındasınız. Bu hizmet masasında uzman yetkiniz bulunmadığı için güvenlik gereği yalnızca <strong>kendi açtığınız talepleri</strong> görüntülüyorsunuz.
        </span>
    </div>
    <a href="{{ route('dashboard', ['module' => $ownMod]) }}" class="btn btn-sm btn-info text-white fw-bold px-3">
        <i class="bi {{ $ownModEnum->icon() }} me-1"></i>{{ $ownModEnum->shortLabel() }} Uzman Masama Dön
    </a>
</div>
@endif

{{-- =========================================================================
     1. GÖRÜNÜM: SİSTEM & BT YÖNETİCİSİ KOMUTA MERKEZİ (ADMIN)
   ========================================================================= --}}
@if($dashboardRole === 'admin')

    {{-- 6 ÜST KPI KARTI --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-2">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'all']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-primary"><i class="bi bi-layers-fill"></i></div>
                    <strong>{{ $adminStats['total'] }}</strong>
                    <span>Toplam Kurumsal Talep</span>
                    <small>3 Hizmet Masası Geneli</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-2">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'open_active']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-warning"><i class="bi bi-lightning-charge-fill"></i></div>
                    <strong>{{ $adminStats['open'] }}</strong>
                    <span>Açık & İşlemde</span>
                    <small>{{ $adminStats['in_repair'] }} yapım/onarımda</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-2">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'waiting_manager']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-info"><i class="bi bi-hourglass-split"></i></div>
                    <strong>{{ $adminStats['waiting_manager'] }}</strong>
                    <span>Yönetici Onayında</span>
                    <small>Amir onayı bekleyenler</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-2">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'solved']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-success"><i class="bi bi-check2-circle"></i></div>
                    <strong>{{ $adminStats['solved'] }}</strong>
                    <span>Çözülen & Kapanan</span>
                    <small>%{{ $adminStats['resolution_rate'] }} çözüm oranı</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-2">
            <a href="{{ route('users.index') }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-dark"><i class="bi bi-people-fill"></i></div>
                    <strong>{{ $adminStats['active_users'] }}</strong>
                    <span>Aktif AD Personeli</span>
                    <small>{{ $adminStats['active_depts'] }} aktif departman</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-2">
            <a href="{{ route('audit-logs.index') }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon {{ $adminStats['suspicious_7d'] > 0 ? 'text-danger' : 'text-secondary' }}">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <strong>{{ $adminStats['today_audits'] }}</strong>
                    <span>Bugünkü Denetim Kaydı</span>
                    <small class="{{ $adminStats['suspicious_7d'] > 0 ? 'text-danger fw-bold' : '' }}">
                        Son 7 gün: {{ $adminStats['suspicious_7d'] }} şüpheli
                    </small>
                </div>
            </a>
        </div>
    </div>

    {{-- 3 HİZMET MASASI CANLI KARŞILAŞTIRMA KARTLARI --}}
    <div class="row g-3 mb-4">
        @foreach($moduleSummary as $modKey => $m)
        <div class="col-md-4">
            <div class="ys-card h-100 border-top border-4" style="border-top-color: {{ $m['enum']->iconColor() }} !important;">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                             style="width: 44px; height: 44px; background: {{ $m['enum']->iconColor() }}15; color: {{ $m['enum']->iconColor() }};">
                            <i class="bi {{ $m['enum']->icon() }} fs-4"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark" style="font-size: 16px;">{{ $m['enum']->label() }}</h5>
                            <small class="text-muted">{{ $m['staff_count'] }} Aktif Uzman • %{{ $m['rate'] }} Çözüm</small>
                        </div>
                    </div>
                    <a href="{{ route('tickets.index', ['module' => $modKey]) }}" class="btn btn-sm btn-outline-primary fw-bold">
                        Havuz <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="row g-2 text-center pt-2 border-top">
                    <div class="col-3">
                        <div class="fw-bold fs-5 text-dark">{{ $m['total'] }}</div>
                        <div class="text-muted" style="font-size: 11px;">Toplam</div>
                    </div>
                    <div class="col-3">
                        <div class="fw-bold fs-5 text-primary">{{ $m['open'] }}</div>
                        <div class="text-muted" style="font-size: 11px;">Açık İş</div>
                    </div>
                    <div class="col-3">
                        <div class="fw-bold fs-5 text-warning">{{ $m['waiting_approval'] }}</div>
                        <div class="text-muted" style="font-size: 11px;">Onayda</div>
                    </div>
                    <div class="col-3">
                        <div class="fw-bold fs-5 text-success">{{ $m['solved'] }}</div>
                        <div class="text-muted" style="font-size: 11px;">Çözülen</div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- CANLI GRAFİKLER (SON 6 AY TRENDİ & DURUM DAĞILIMI) --}}
    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="ys-card h-100">
                <div class="ys-card-head">
                    <div>
                        <h3>Aylık Kurumsal Talep Eğilimi (Açılan vs Çözülen)</h3>
                        <small>Son 6 aylık canlı veritabanı istatistiği</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1">Canlı PostgreSQL 18</span>
                </div>
                <canvas id="adminTrendChart" height="105"></canvas>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ys-card h-100">
                <div class="ys-card-head">
                    <div>
                        <h3>Genel Durum Dağılımı</h3>
                        <small>Tüm taleplerin aşama kırılımı</small>
                    </div>
                </div>
                <canvas id="adminStatusChart" height="185"></canvas>
            </div>
        </div>
    </div>

    {{-- SON TALEPLER & SİSTEM SAĞLIĞI --}}
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="ys-card h-100">
                <div class="ys-card-head">
                    <div>
                        <h3>Son Oluşturulan Kurumsal Talepler</h3>
                        <small>3 hizmet masası genelindeki en güncel kayıtlar</small>
                    </div>
                    <a href="{{ route('tickets.index', ['module' => $activeModule]) }}" class="btn btn-sm btn-light border fw-bold">Tümünü Gör</a>
                </div>
                <div class="table-responsive">
                    <table class="table ys-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>No & Modül</th>
                                <th>Talep Eden</th>
                                <th>Konu & Kategori</th>
                                <th>Atanan Uzman</th>
                                <th>Durum</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentTickets as $t)
                            @php
                                $stEnum = \App\Enums\TicketStatus::tryFrom($t->status);
                                $modEnumItem = \App\Enums\ServiceModule::fromSafe($t->module);
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('tickets.show', $t) }}" class="fw-bold text-decoration-none text-primary font-monospace">
                                        {{ $t->ticket_no }}
                                    </a>
                                    <div>
                                        <span class="badge border text-dark bg-light" style="font-size: 10px;">
                                            {{ $modEnumItem->shortLabel() }}
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark" style="font-size: 13px;">{{ $t->requester?->full_name ?? 'Bilinmiyor' }}</div>
                                    <small class="text-muted">{{ $t->department?->name ?? '-' }}</small>
                                </td>
                                <td>
                                    <a href="{{ route('tickets.show', $t) }}" class="text-dark fw-semibold text-decoration-none d-block">
                                        {{ \Illuminate\Support\Str::limit($t->subject, 48) }}
                                    </a>
                                    <small class="text-muted">{{ $t->category }}</small>
                                </td>
                                <td>
                                    @if($t->assignedTo)
                                        <span class="badge bg-info-subtle text-dark border">{{ $t->assignedTo->full_name }}</span>
                                    @else
                                        <span class="text-muted small">Atanmadı</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $stEnum?->badgeClass() ?? 'bg-secondary' }}">
                                        {{ $stEnum?->shortLabel() ?? $t->status }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-secondary py-4">Henüz kayıtlı talep bulunmuyor.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ys-card mb-4">
                <div class="ys-card-head">
                    <div>
                        <h3>Hızlı Yönetim & Konfigürasyon</h3>
                        <small>Sistem yöneticisi araçları</small>
                    </div>
                </div>
                <div class="ys-quick-grid">
                    <a href="{{ route('users.index') }}"><i class="bi bi-people text-primary"></i><span>Kullanıcı Rehberi</span></a>
                    <a href="{{ route('departments.index') }}"><i class="bi bi-diagram-3 text-success"></i><span>Departmanlar</span></a>
                    <a href="{{ route('settings.categories') }}"><i class="bi bi-grid-3x3-gap text-info"></i><span>Hizmet Kataloğu</span></a>
                    <a href="{{ route('audit-logs.index') }}"><i class="bi bi-shield-check text-danger"></i><span>Denetim Logları</span></a>
                    <a href="{{ route('settings.backups') }}"><i class="bi bi-database-down text-warning"></i><span>Veritabanı Yedek</span></a>
                    <a href="{{ route('settings.graph') }}"><i class="bi bi-microsoft text-primary"></i><span>M365 Graph API</span></a>
                </div>
            </div>

            <div class="ys-card">
                <div class="ys-card-head">
                    <div>
                        <h3>Altyapı & Servis Durumu</h3>
                        <small>Canlı bileşen kontrolü</small>
                    </div>
                </div>
                <div class="ys-status-row">
                    <span><i class="ys-dot online"></i>PostgreSQL 18 (Port 5433)</span>
                    <strong class="text-success">Aktif & Bağlı</strong>
                </div>
                <div class="ys-status-row">
                    <span><i class="ys-dot online"></i>Active Directory (192.0.2.10)</span>
                    <strong class="text-success">Senkronize</strong>
                </div>
                <div class="ys-status-row">
                    <span><i class="ys-dot online"></i>M365 E-Posta & Onay Motoru</span>
                    <strong class="text-success">Aktif</strong>
                </div>
                <div class="ys-status-row">
                    <span><i class="ys-dot online"></i>Son Veritabanı Yedeği</span>
                    <strong class="text-dark" style="font-size: 12px;">{{ $adminStats['last_backup'] }}</strong>
                </div>
            </div>
        </div>
    </div>

{{-- =========================================================================
     2. GÖRÜNÜM: HİZMET MASASI UZMANI OPERASYON PANELİ (SPECIALIST)
   ========================================================================= --}}
@elseif($dashboardRole === 'specialist')

    {{-- 6 OPERASYONEL KPI KARTI --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-2">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'my_assigned']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100 border-primary border-opacity-50">
                    <div class="ys-kpi-icon text-primary"><i class="bi bi-person-workspace"></i></div>
                    <strong>{{ $specialistStats['my_active'] }}</strong>
                    <span>Üzerimdeki Açık İşler</span>
                    <small>Bana atanan aktif talepler</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-2">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'assignee' => 'unassigned']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-danger"><i class="bi bi-inbox-fill"></i></div>
                    <strong>{{ $specialistStats['unassigned_pool'] }}</strong>
                    <span>Havuzda Bekleyen</span>
                    <small>Henüz uzman atanmamış</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-2">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'in_repair']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-warning"><i class="bi bi-tools"></i></div>
                    <strong>{{ $specialistStats['in_repair_hold'] }}</strong>
                    <span>Onarımda / Beklemede</span>
                    <small>Servis veya yanıt bekleyen</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-2">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'waiting_manager']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-info"><i class="bi bi-hourglass-split"></i></div>
                    <strong>{{ $specialistStats['waiting_manager'] }}</strong>
                    <span>Amir Onayında</span>
                    <small>Onay sonrası havuza düşecek</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-2">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'solved']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-success"><i class="bi bi-check2-all"></i></div>
                    <strong>{{ $specialistStats['my_solved'] }}</strong>
                    <span>Benim Çözdüklerim</span>
                    <small>Tamamladığım talepler</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-2">
            <div class="ys-kpi h-100">
                <div class="ys-kpi-icon text-dark"><i class="bi bi-speedometer2"></i></div>
                <strong>%{{ $specialistStats['mod_rate'] }}</strong>
                <span>{{ $moduleEnum->shortLabel() }} Çözüm Oranı</span>
                <small>Toplam {{ $specialistStats['mod_total'] }} kayıt</small>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- SOL SÜTUN: HAVUZDA ATAMA BEKLEYENLER & ÜZERİMDEKİ AKTİF İŞLER --}}
        <div class="col-xl-8">
            {{-- HAVUZDA SAHİPSİZ BEKLEYEN TALEPLER --}}
            <div class="ys-card mb-4">
                <div class="ys-card-head">
                    <div>
                        <h3 class="text-danger"><i class="bi bi-inbox-fill me-1.5"></i>Havuzda Atama Bekleyen Talepler ({{ $specialistStats['unassigned_pool'] }})</h3>
                        <small>Henüz hiçbir uzmana atanmamış, müdahale bekleyen {{ $moduleEnum->shortLabel() }} talepleri</small>
                    </div>
                    <a href="{{ route('tickets.index', ['module' => $activeModule, 'assignee' => 'unassigned']) }}" class="btn btn-sm btn-outline-danger fw-bold">
                        Tüm Havuz
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table ys-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Talep No</th>
                                <th>Talep Eden & Birim</th>
                                <th>Konu & Kategori</th>
                                <th>Tarih</th>
                                <th class="text-end">Hızlı İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($unassignedPool as $t)
                            <tr>
                                <td>
                                    <a href="{{ route('tickets.show', $t) }}" class="fw-bold font-monospace text-primary text-decoration-none">
                                        {{ $t->ticket_no }}
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark" style="font-size: 13px;">{{ $t->requester?->full_name ?? '-' }}</div>
                                    <small class="text-muted">{{ $t->department?->name ?? '-' }}</small>
                                </td>
                                <td>
                                    <a href="{{ route('tickets.show', $t) }}" class="fw-semibold text-dark text-decoration-none d-block">
                                        {{ \Illuminate\Support\Str::limit($t->subject, 45) }}
                                    </a>
                                    <small class="text-muted">{{ $t->category }}</small>
                                </td>
                                <td>
                                    <small class="text-secondary">{{ $t->created_at?->format('d.m.Y H:i') }}</small>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <form method="POST" action="{{ route('tickets.assign', $t) }}" class="m-0">
                                            @csrf
                                            <input type="hidden" name="assigned_to" value="{{ $user->id }}">
                                            <button type="submit" class="btn btn-sm btn-primary fw-bold px-2.5">
                                                <i class="bi bi-hand-index-thumb me-1"></i>Üzerime Al
                                            </button>
                                        </form>
                                        <a href="{{ route('tickets.show', $t) }}" class="btn btn-sm btn-light border">Detay</a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-success fw-semibold">
                                    <i class="bi bi-check-circle-fill me-1"></i>Harika! {{ $moduleEnum->shortLabel() }} havuzunda sahipsiz bekleyen talep bulunmuyor.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ÜZERİMDEKİ AKTİF TALEPLER --}}
            <div class="ys-card">
                <div class="ys-card-head">
                    <div>
                        <h3><i class="bi bi-person-check-fill text-primary me-1.5"></i>Üzerimdeki Aktif Talepler ({{ $specialistStats['my_active'] }})</h3>
                        <small>Size atanmış ve çözüm bekleyen açık kayıtlar</small>
                    </div>
                    <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'my_assigned']) }}" class="btn btn-sm btn-light border fw-bold">
                        Tümünü Gör
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table ys-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Talep No</th>
                                <th>Talep Eden</th>
                                <th>Konu</th>
                                <th>Durum</th>
                                <th class="text-end">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($myActiveTickets as $t)
                            @php $stEnum = \App\Enums\TicketStatus::tryFrom($t->status); @endphp
                            <tr>
                                <td class="font-monospace fw-bold text-primary">{{ $t->ticket_no }}</td>
                                <td>
                                    <div class="fw-semibold text-dark" style="font-size: 13px;">{{ $t->requester?->full_name ?? '-' }}</div>
                                    <small class="text-muted">{{ $t->department?->name ?? '-' }}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ \Illuminate\Support\Str::limit($t->subject, 45) }}</div>
                                    <small class="text-muted">{{ $t->category }}</small>
                                </td>
                                <td>
                                    <span class="badge {{ $stEnum?->badgeClass() ?? 'bg-secondary' }}">
                                        {{ $stEnum?->shortLabel() ?? $t->status }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('tickets.show', $t) }}" class="btn btn-sm btn-outline-primary fw-bold">
                                        İşlem Yap <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    Şu anda üzerinizde açık talep bulunmuyor.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- SAĞ SÜTUN: EKİP İŞ YÜKÜ & TOP KATEGORİLER --}}
        <div class="col-xl-4">
            <div class="ys-card mb-4">
                <div class="ys-card-head">
                    <div>
                        <h3>{{ $moduleEnum->shortLabel() }} Ekibi İş Yükü Dağılımı</h3>
                        <small>Uzman bazlı aktif ve çözülen işler</small>
                    </div>
                </div>
                @forelse($workload as $w)
                <div class="d-flex align-items-center justify-content-between py-2.5 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center"
                              style="width: 34px; height: 34px; font-size: 13px;">
                            {{ strtoupper(substr($w['user']->name, 0, 1)) }}
                        </span>
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 13.5px;">
                                {{ $w['user']->full_name }}
                                @if($w['user']->id === $user->id)
                                    <span class="badge bg-primary-subtle text-primary ms-1" style="font-size: 10px;">Siz</span>
                                @endif
                            </div>
                            <small class="text-muted">{{ $w['user']->title ?? 'Uzman' }}</small>
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-warning-subtle text-dark border me-1">{{ $w['active'] }} Açık</span>
                        <span class="badge bg-success-subtle text-success border">{{ $w['solved'] }} Çözüldü</span>
                    </div>
                </div>
                @empty
                <div class="text-muted small py-3 text-center">Aktif uzman bulunamadı.</div>
                @endforelse
            </div>

            <div class="ys-card">
                <div class="ys-card-head">
                    <div>
                        <h3>En Çok Talep Gelen Kategoriler</h3>
                        <small>{{ $moduleEnum->shortLabel() }} masası ilk 5 kategori</small>
                    </div>
                </div>
                @forelse($topCategories as $catName => $cnt)
                @php
                    $pct = $specialistStats['mod_total'] > 0 ? round(($cnt / $specialistStats['mod_total']) * 100) : 0;
                @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                        <span class="text-dark">{{ \Illuminate\Support\Str::limit($catName, 34) }}</span>
                        <span class="text-primary fw-bold">{{ $cnt }} ({{ $pct }}%)</span>
                    </div>
                    <div class="progress" style="height: 7px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: {{ max($pct, 5) }}%"></div>
                    </div>
                </div>
                @empty
                <div class="text-muted small py-3 text-center">Henüz kategori verisi yok.</div>
                @endforelse
            </div>
        </div>
    </div>

{{-- =========================================================================
     3. GÖRÜNÜM: BİRİM YÖNETİCİSİ / DEPARTMAN AMİRİ PANELİ (MANAGER)
   ========================================================================= --}}
@elseif($dashboardRole === 'manager')

    {{-- 4 BİRİM YÖNETİCİSİ KPI KARTI --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'waiting_manager']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100 {{ $managerStats['pending_approvals'] > 0 ? 'border-warning border-2' : '' }}">
                    <div class="ys-kpi-icon text-warning"><i class="bi bi-Stamp-fill bi-patch-check-fill"></i></div>
                    <strong>{{ $managerStats['pending_approvals'] }}</strong>
                    <span>Onayımı Bekleyen Talepler</span>
                    <small>Birim / Çapraz departman onayı</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'open_active']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-primary"><i class="bi bi-folder2-open"></i></div>
                    <strong>{{ $managerStats['dept_open'] }}</strong>
                    <span>Birimimin Açık Talepleri</span>
                    <small>Toplam {{ $managerStats['dept_total'] }} birim talebi</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'solved']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-success"><i class="bi bi-check2-circle"></i></div>
                    <strong>{{ $managerStats['dept_solved'] }}</strong>
                    <span>Birimimde Çözülenler</span>
                    <small>Tamamlanan personel talepleri</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <div class="ys-kpi h-100">
                <div class="ys-kpi-icon text-info"><i class="bi bi-people-fill"></i></div>
                <strong>{{ $managerStats['team_members'] }}</strong>
                <span>Bağlı Birim Personeli</span>
                <small>{{ $user->department?->name ?? 'Birim Yönetimi' }}</small>
            </div>
        </div>
    </div>

    {{-- ONAY BEKLEYEN TALEPLER AKSİYON KARTI --}}
    <div class="ys-card mb-4 border-start border-4 {{ $pendingApprovals->isNotEmpty() ? 'border-warning' : 'border-success' }}">
        <div class="ys-card-head">
            <div>
                <h3 class="mb-0">
                    <i class="bi bi-shield-exclamation text-warning me-2"></i>Onayınızı Bekleyen Personel Talepleri ({{ $pendingApprovals->count() }})
                </h3>
                <small>Onay verdiğiniz talepler doğrudan ilgili uzman ekibin çözüm havuzuna aktarılır.</small>
            </div>
        </div>

        @if($pendingApprovals->isNotEmpty())
        <div class="table-responsive">
            <table class="table ys-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Talep No</th>
                        <th>Talep Eden Personel</th>
                        <th>Kategori & Konu</th>
                        <th>Onay Aşaması</th>
                        <th>Tarih</th>
                        <th class="text-end">Karar / İncele</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingApprovals as $t)
                    <tr>
                        <td class="font-monospace fw-bold text-primary">{{ $t->ticket_no }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $t->requester?->full_name ?? '-' }}</div>
                            <small class="text-muted">{{ $t->department?->name ?? '-' }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $t->subject }}</div>
                            <small class="text-muted">{{ $t->category }}</small>
                        </td>
                        <td>
                            @if(($t->approval_stage ?? 1) == 2)
                                <span class="badge bg-info text-dark">2. Aşama: Hedef Birim Onayı ({{ $t->targetDepartment?->name }})</span>
                            @else
                                <span class="badge bg-warning text-dark">1. Aşama: Birim Yöneticisi Onayı</span>
                            @endif
                        </td>
                        <td><small class="text-secondary">{{ $t->created_at?->format('d.m.Y H:i') }}</small></td>
                        <td class="text-end">
                            <a href="{{ route('tickets.show', $t) }}" class="btn btn-sm btn-warning fw-bold text-dark px-3">
                                <i class="bi bi-check2-square me-1"></i>İncele & Onayla / Reddet
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="alert alert-success border-0 mb-0 d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <span class="fw-semibold">Şu anda onayınızı bekleyen herhangi bir talep bulunmamaktadır.</span>
        </div>
        @endif
    </div>

    {{-- BİRİM PERSONELLERİNİN SON TALEPLERİ & MODÜL ÖZETİ --}}
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="ys-card h-100">
                <div class="ys-card-head">
                    <div>
                        <h3>Birim Personellerinin Son Talepleri</h3>
                        <small>{{ $user->department?->name ?? 'Departmanınız' }} bünyesinde açılan güncel kayıtlar</small>
                    </div>
                    <a href="{{ route('tickets.index', ['module' => $activeModule]) }}" class="btn btn-sm btn-light border fw-bold">Tümünü Gör</a>
                </div>
                <div class="table-responsive">
                    <table class="table ys-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Talep No</th>
                                <th>Personel</th>
                                <th>Konu & Kategori</th>
                                <th>Atanan Uzman</th>
                                <th>Durum</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($deptTickets as $t)
                            @php $stEnum = \App\Enums\TicketStatus::tryFrom($t->status); @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('tickets.show', $t) }}" class="fw-bold font-monospace text-primary text-decoration-none">
                                        {{ $t->ticket_no }}
                                    </a>
                                </td>
                                <td class="fw-semibold text-dark">{{ $t->requester?->full_name ?? '-' }}</td>
                                <td>
                                    <a href="{{ route('tickets.show', $t) }}" class="text-dark fw-semibold text-decoration-none d-block">
                                        {{ \Illuminate\Support\Str::limit($t->subject, 45) }}
                                    </a>
                                    <small class="text-muted">{{ $t->category }}</small>
                                </td>
                                <td>
                                    @if($t->assignedTo)
                                        <span class="badge bg-light text-dark border">{{ $t->assignedTo->full_name }}</span>
                                    @else
                                        <span class="text-muted small">Havuzda</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $stEnum?->badgeClass() ?? 'bg-secondary' }}">
                                        {{ $stEnum?->shortLabel() ?? $t->status }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Birimde henüz talep kaydı bulunmuyor.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ys-card mb-4">
                <div class="ys-card-head">
                    <div>
                        <h3>Hizmet Masası Dağılımı</h3>
                        <small>Biriminizin hangi masalardan destek aldığı</small>
                    </div>
                </div>
                <div class="ys-status-row">
                    <span><i class="bi bi-laptop text-primary me-2"></i>Bilgi Teknolojileri (BT)</span>
                    <strong>{{ $deptByModule['it'] }} Talep</strong>
                </div>
                <div class="ys-status-row">
                    <span><i class="bi bi-database-fill-gear text-purple me-2" style="color:#7c3aed;"></i>Kurumsal ERP</span>
                    <strong>{{ $deptByModule['erp'] }} Talep</strong>
                </div>
                <div class="ys-status-row">
                    <span><i class="bi bi-building-gear text-teal me-2" style="color:#0d9488;"></i>İdari İşler</span>
                    <strong>{{ $deptByModule['administrative'] }} Talep</strong>
                </div>
            </div>

            <div class="ys-card">
                <div class="ys-card-head">
                    <div>
                        <h3>Yönetici Kısayolları</h3>
                        <small>Birim işlemleri ve raporlama</small>
                    </div>
                </div>
                <div class="ys-quick-grid">
                    <a href="{{ route('tickets.create', ['module' => 'it']) }}"><i class="bi bi-laptop text-primary"></i><span>BT Talebi Aç</span></a>
                    <a href="{{ route('tickets.create', ['module' => 'erp']) }}"><i class="bi bi-database-gear" style="color:#7c3aed;"></i><span>ERP Talebi Aç</span></a>
                    <a href="{{ route('tickets.create', ['module' => 'administrative']) }}"><i class="bi bi-building-gear" style="color:#0d9488;"></i><span>İdari Talep Aç</span></a>
                    <a href="{{ route('reports.index', ['module' => $activeModule]) }}"><i class="bi bi-file-earmark-bar-graph text-success"></i><span>Birim Raporu</span></a>
                </div>
            </div>
        </div>
    </div>

{{-- =========================================================================
     4. GÖRÜNÜM: STANDART PERSONEL SELF-SERVİS PANELİ (EMPLOYEE)
   ========================================================================= --}}
@else

    {{-- KULLANICIDAN YANIT BEKLEYEN TALEP UYARISI --}}
    @if($waitingUserReply->isNotEmpty())
    <div class="alert alert-warning border-warning shadow-sm d-flex align-items-center justify-content-between mb-4" style="border-radius: 14px;">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-chat-dots-fill fs-3 text-warning"></i>
            <div>
                <h6 class="fw-bold mb-0 text-dark">Uzman Ekip Sizden Yanıt Bekliyor!</h6>
                <span class="small text-dark">
                    <strong>{{ $waitingUserReply->first()->ticket_no }}</strong> numaralı ({{ $waitingUserReply->first()->subject }}) talebiniz için geri bildiriminiz beklenmektedir.
                </span>
            </div>
        </div>
        <a href="{{ route('tickets.show', $waitingUserReply->first()) }}" class="btn btn-warning fw-bold text-dark btn-sm px-3">
            Yanıt Ver <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    @endif

    {{-- 4 PERSONEL KPI KARTI --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'open_active']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-primary"><i class="bi bi-hourglass-top"></i></div>
                    <strong>{{ $employeeStats['open'] }}</strong>
                    <span>Açık & İşlemdeki Taleplerim</span>
                    <small>Toplam {{ $employeeStats['total'] }} talebim var</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'waiting_manager']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-warning"><i class="bi bi-person-check"></i></div>
                    <strong>{{ $employeeStats['waiting_manager'] }}</strong>
                    <span>Amir Onayı Bekleyen</span>
                    <small>{{ $user->effective_manager?->full_name ?? 'Birim Yöneticisi' }}</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <a href="{{ route('tickets.index', ['module' => $activeModule, 'tab' => 'solved']) }}" class="text-decoration-none text-dark d-block h-100">
                <div class="ys-kpi h-100">
                    <div class="ys-kpi-icon text-success"><i class="bi bi-check2-circle"></i></div>
                    <strong>{{ $employeeStats['solved'] }}</strong>
                    <span>Çözülen Taleplerim</span>
                    <small>Tamamlanan ve arşive alınanlar</small>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl-3">
            <div class="ys-kpi h-100">
                <div class="ys-kpi-icon text-info"><i class="bi bi-diagram-3"></i></div>
                <strong style="font-size: 18px;" class="text-truncate">{{ $user->department?->name ?? 'Genel' }}</strong>
                <span>Bağlı Olduğum Birim</span>
                <small>Onay Amiri: {{ $user->effective_manager?->full_name ?? 'Doğrudan Havuz' }}</small>
            </div>
        </div>
    </div>

    {{-- 3 HİZMET MASASI HIZLI TALEP BAŞLATMA KARTLARI --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="ys-card h-100 d-flex flex-column justify-content-between border-top border-4" style="border-top-color: #0284c7 !important;">
                <div>
                    <div class="d-flex align-items-center gap-2.5 mb-2">
                        <i class="bi bi-laptop fs-3" style="color: #0284c7;"></i>
                        <h5 class="fw-bold mb-0 text-dark">Bilgi Teknolojileri (BT)</h5>
                    </div>
                    <p class="text-secondary small mb-3">
                        Bilgisayar, yazıcı, ağ/internet, e-posta, donanım arızası veya klasör/sistem yetki talepleri.
                    </p>
                </div>
                <a href="{{ route('tickets.create', ['module' => 'it']) }}" class="btn btn-outline-primary w-100 fw-bold">
                    <i class="bi bi-plus-circle me-1"></i>Yeni BT Talebi Aç
                </a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ys-card h-100 d-flex flex-column justify-content-between border-top border-4" style="border-top-color: #7c3aed !important;">
                <div>
                    <div class="d-flex align-items-center gap-2.5 mb-2">
                        <i class="bi bi-database-fill-gear fs-3" style="color: #7c3aed;"></i>
                        <h5 class="fw-bold mb-0 text-dark">Kurumsal ERP & Yazılım</h5>
                    </div>
                    <p class="text-secondary small mb-3">
                        IFS ERP ekran yetkileri, rapor talepleri, süreç hataları ve kurumsal yazılım destek talepleri.
                    </p>
                </div>
                <a href="{{ route('tickets.create', ['module' => 'erp']) }}" class="btn btn-outline-primary w-100 fw-bold">
                    <i class="bi bi-plus-circle me-1"></i>Yeni ERP Talebi Aç
                </a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ys-card h-100 d-flex flex-column justify-content-between border-top border-4" style="border-top-color: #0d9488 !important;">
                <div>
                    <div class="d-flex align-items-center gap-2.5 mb-2">
                        <i class="bi bi-building-gear fs-3" style="color: #0d9488;"></i>
                        <h5 class="fw-bold mb-0 text-dark">İdari İşler & Tesis</h5>
                    </div>
                    <p class="text-secondary small mb-3">
                        Ulaşım/araç tahsisi, ofis bakım-onarım, iklimlendirme, kırtasiye ve tesis hizmet talepleri.
                    </p>
                </div>
                <a href="{{ route('tickets.create', ['module' => 'administrative']) }}" class="btn btn-outline-primary w-100 fw-bold">
                    <i class="bi bi-plus-circle me-1"></i>Yeni İdari Talep Aç
                </a>
            </div>
        </div>
    </div>

    {{-- SON TALEPLERİM TABLOSU --}}
    <div class="ys-card">
        <div class="ys-card-head">
            <div>
                <h3>Son Destek Taleplerim</h3>
                <small>Açtığınız taleplerin güncel işlem ve onay durumu</small>
            </div>
            <a href="{{ route('tickets.index', ['module' => $activeModule]) }}" class="btn btn-sm btn-light border fw-bold">Tüm Taleplerim</a>
        </div>
        <div class="table-responsive">
            <table class="table ys-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Talep No</th>
                        <th>Hizmet Masası</th>
                        <th>Konu & Kategori</th>
                        <th>İlgilenen Uzman</th>
                        <th>Açılış Tarihi</th>
                        <th>Güncel Durum</th>
                        <th class="text-end">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($myTickets as $t)
                    @php
                        $stEnum = \App\Enums\TicketStatus::tryFrom($t->status);
                        $modItem = \App\Enums\ServiceModule::fromSafe($t->module);
                    @endphp
                    <tr>
                        <td class="font-monospace fw-bold text-primary">{{ $t->ticket_no }}</td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                <i class="bi {{ $modItem->icon() }} me-1" style="color: {{ $modItem->iconColor() }};"></i>{{ $modItem->shortLabel() }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('tickets.show', $t) }}" class="fw-semibold text-dark text-decoration-none d-block">
                                {{ $t->subject }}
                            </a>
                            <small class="text-muted">{{ $t->category }}</small>
                        </td>
                        <td>
                            @if($t->assignedTo)
                                <span class="text-dark fw-medium">{{ $t->assignedTo->full_name }}</span>
                            @else
                                <span class="text-muted small">Uzman Ataması Bekliyor</span>
                            @endif
                        </td>
                        <td><small class="text-secondary">{{ $t->created_at?->format('d.m.Y H:i') }}</small></td>
                        <td>
                            <span class="badge {{ $stEnum?->badgeClass() ?? 'bg-secondary' }}">
                                {{ $stEnum?->shortLabel() ?? $t->status }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('tickets.show', $t) }}" class="btn btn-sm btn-outline-primary fw-bold">
                                Görüntüle
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-secondary">
                            <i class="bi bi-ticket-perforated fs-2 d-block mb-2 opacity-50"></i>
                            Henüz açtığınız bir destek talebi bulunmuyor. Yukarıdaki kartlardan yeni talep oluşturabilirsiniz.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endif

@endsection

@push('scripts')
@if($dashboardRole === 'admin')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const trendCtx = document.getElementById('adminTrendChart');
    if (trendCtx && window.Chart) {
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: @json($monthLabels),
                datasets: [
                    {
                        label: 'Açılan Talep',
                        data: @json($chartOpened),
                        backgroundColor: 'rgba(13, 91, 215, 0.82)',
                        borderRadius: 6
                    },
                    {
                        label: 'Çözülen Talep',
                        data: @json($chartSolved),
                        backgroundColor: 'rgba(22, 163, 74, 0.82)',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
            }
        });
    }

    const statusCtx = document.getElementById('adminStatusChart');
    if (statusCtx && window.Chart) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Açık / İşlemde', 'Yönetici Onayında', 'Yapım / Onarımda', 'Çözüldü / Kapandı', 'İptal / Red'],
                datasets: [{
                    data: @json($chartStatus),
                    backgroundColor: ['#0d5bd7', '#eab308', '#d97706', '#16a34a', '#dc2626'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                cutout: '65%',
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});
</script>
@endif
@endpush
