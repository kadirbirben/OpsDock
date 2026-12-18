@extends('layouts.app')
@section('title', 'BT Donanım & Envanter Havuzu')

@section('content')
<div class="container-fluid py-2">
    @if(session('status'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <div class="fw-semibold">{{ session('status') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
            <div class="fw-semibold">{{ session('error') }}</div>
        </div>
    @endif

    <!-- ÜST BAŞLIK VE PROFESYONEL AKSİYON ÇUBUĞU -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary fw-bold text-uppercase px-2.5 py-1 rounded-pill" style="font-size: 10px; letter-spacing: 0.8px;">
                    OpsDock &bull; VARLIK YÖNETİMİ (ITAM)
                </span>
                <span class="d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded-pill bg-success-subtle text-success fw-bold" style="font-size: 10.5px;">
                    <span class="d-inline-block rounded-circle bg-success" style="width: 6px; height: 6px;"></span>
                    IFS ERP 900-916 Entegre
                </span>
            </div>
            <h2 class="fw-black text-dark mb-1 tracking-tight" style="font-size: 1.65rem;">BT Envanter & Donanım Havuzu</h2>
            <p class="text-secondary small mb-0">Tersane genelindeki tüm bilgisayar, ağ, telefon ve çevre birimlerinin merkezi yaşam döngüsü takibi.</p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="POST" action="{{ route('inventory.ifs.live-sync') }}" class="d-inline">
                @csrf
                <input type="hidden" name="type" value="equipment">
                <button type="submit" class="btn btn-white bg-white border fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 shadow-sm" style="color: #6b21a8; border-color: #e9d5ff !important;" title="IFS ERP üzerindeki 900-916 IT donanım listesini hemen tara ve güncelle">
                    <i class="bi bi-arrow-repeat" style="color: #7c3aed;"></i>
                    <span>IFS'ten Güncelle</span>
                </button>
            </form>
            <a href="{{ route('custody.index') }}" class="btn btn-white bg-white border text-secondary fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 shadow-sm">
                <i class="bi bi-person-vcard text-primary"></i>
                <span>Zimmet Listesi</span>
            </a>
            <a href="{{ route('inventory.export') }}" class="btn btn-white bg-white border text-secondary fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 shadow-sm" title="Mevcut envanteri Excel olarak indir">
                <i class="bi bi-file-earmark-excel text-success"></i>
                <span>Excel'e Aktar (.xls)</span>
            </a>
        </div>
    </div>

    <!-- YÖNETİCİ KPI KARTLARI (EXECUTIVE METRIC TILES) -->
    <div class="row g-3 mb-4">
        <!-- Kart 1: Toplam Envanter -->
        <div class="col-6 col-xl-3">
            <a href="{{ route('inventory.index') }}" class="text-decoration-none d-block h-100">
                <div class="kpi-card p-3.5 rounded-4 bg-white border shadow-sm h-100 position-relative overflow-hidden">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="kpi-label text-uppercase fw-bold text-secondary">Toplam Envanter</span>
                        <div class="kpi-icon-box rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center">
                            <i class="bi bi-pc-display-horizontal fs-5"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <div class="kpi-value fw-black text-dark tracking-tight">{{ number_format($stats['total']) }}</div>
                        <span class="badge bg-light text-muted border fw-semibold" style="font-size: 10px;">17 Kategori</span>
                    </div>
                    <div class="text-muted small d-flex align-items-center gap-1">
                        <i class="bi bi-layers-fill text-primary" style="font-size: 11px;"></i>
                        <span>Kayıtlı donanım & cihaz</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- Kart 2: Zimmetli (Aktif) -->
        <div class="col-6 col-xl-3">
            <a href="{{ route('inventory.index', ['status' => 'assigned']) }}" class="text-decoration-none d-block h-100">
                <div class="kpi-card p-3.5 rounded-4 bg-white border shadow-sm h-100 position-relative overflow-hidden">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="kpi-label text-uppercase fw-bold text-success">Zimmetli (Aktif)</span>
                        <div class="kpi-icon-box rounded-3 bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center">
                            <i class="bi bi-person-check-fill fs-5"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <div class="kpi-value fw-black text-success tracking-tight">{{ number_format($stats['assigned']) }}</div>
                        @php $assignedRate = $stats['total'] > 0 ? round(($stats['assigned'] / $stats['total']) * 100) : 0; @endphp
                        <span class="badge bg-success-subtle text-success fw-bold" style="font-size: 10px;">%{{ $assignedRate }} Kullanımda</span>
                    </div>
                    <div class="text-muted small d-flex align-items-center gap-1">
                        <i class="bi bi-check2-circle text-success" style="font-size: 11px;"></i>
                        <span>Personele teslim edilmiş</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- Kart 3: BT Depoda (Boşta) -->
        <div class="col-6 col-xl-3">
            <a href="{{ route('inventory.index', ['status' => 'in_stock']) }}" class="text-decoration-none d-block h-100">
                <div class="kpi-card p-3.5 rounded-4 bg-white border shadow-sm h-100 position-relative overflow-hidden">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="kpi-label text-uppercase fw-bold text-primary">Depoda (Boşta)</span>
                        <div class="kpi-icon-box rounded-3 bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center">
                            <i class="bi bi-box-seam-fill fs-5"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <div class="kpi-value fw-black text-primary tracking-tight">{{ number_format($stats['in_stock']) }}</div>
                        <span class="badge bg-primary-subtle text-primary fw-bold" style="font-size: 10px;">Dağıtıma Hazır</span>
                    </div>
                    <div class="text-muted small d-flex align-items-center gap-1">
                        <i class="bi bi-lightning-charge-fill text-warning" style="font-size: 11px;"></i>
                        <span>Zimmetlenmeye hazır stok</span>
                    </div>
                </div>
            </a>
        </div>

        <!-- Kart 4: Arızalı / Servis -->
        <div class="col-6 col-xl-3">
            <a href="{{ route('inventory.index', ['status' => 'in_repair']) }}" class="text-decoration-none d-block h-100">
                <div class="kpi-card p-3.5 rounded-4 bg-white border shadow-sm h-100 position-relative overflow-hidden">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="kpi-label text-uppercase fw-bold text-warning">Arızalı / Serviste</span>
                        <div class="kpi-icon-box rounded-3 bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center">
                            <i class="bi bi-tools fs-5"></i>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <div class="kpi-value fw-black text-warning tracking-tight">{{ number_format($stats['in_repair']) }}</div>
                        <span class="badge bg-light text-secondary border fw-semibold" style="font-size: 10px;">Hurda: {{ $stats['retired'] }}</span>
                    </div>
                    <div class="text-muted small d-flex align-items-center gap-1">
                        <i class="bi bi-wrench-adjustable text-secondary" style="font-size: 11px;"></i>
                        <span>Bakım veya servis bekleyen</span>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- KATEGORİ GEZGİNİ (17 RESMİ IFS KATEGORİSİ - ŞIK YATAY ÇUBUK) -->
    <div class="category-nav-wrapper p-2.5 mb-3 bg-white border rounded-4 shadow-sm position-relative">
        <div class="d-flex align-items-center justify-content-between px-1 mb-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-dark text-white rounded-pill px-2 py-0.5 small" style="font-size: 10px;">IFS 900-916</span>
                <span class="fw-bold small text-dark">Donanım Sınıfları & Kategoriler</span>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button type="button" class="btn btn-sm btn-light border py-0 px-2 rounded-2 text-muted" onclick="scrollCategoryNav(-200)" title="Sola Kaydır">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <button type="button" class="btn btn-sm btn-light border py-0 px-2 rounded-2 text-muted" onclick="scrollCategoryNav(200)" title="Sağa Kaydır">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>

        <div class="category-pills-container no-scrollbar d-flex align-items-center gap-2 overflow-x-auto pb-1" id="categoryPillsNav">
            <!-- Tümü Pili -->
            <a href="{{ route('inventory.index', request()->except('category_id')) }}" 
               class="category-pill text-decoration-none d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill {{ !request('category_id') ? 'active' : '' }}">
                <i class="bi bi-grid-fill"></i>
                <span class="fw-bold">Tümü</span>
                <span class="category-pill-count">{{ $stats['total'] }}</span>
            </a>

            @foreach($categories as $cat)
                @if($cat->ifs_object_no)
                    @php $isActive = request('category_id') == $cat->id; @endphp
                    <a href="{{ route('inventory.index', array_merge(request()->all(), ['category_id' => $cat->id])) }}" 
                       class="category-pill text-decoration-none d-inline-flex align-items-center gap-1.5 px-3 py-1.5 rounded-pill {{ $isActive ? 'active' : '' }}">
                        <span class="category-code">{{ $cat->ifs_object_no }}</span>
                        <i class="bi {{ $cat->icon }}"></i>
                        <span class="category-name">{{ trim(explode('(', $cat->name)[0]) }}</span>
                        <span class="category-pill-count">{{ $cat->assets_count }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </div>

    <!-- GELİŞMİŞ ARAMA VE FİLTRELEME ÇUBUĞU -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('inventory.index') }}" class="row g-2 align-items-center">
                <div class="col-lg-4 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0 ps-0" placeholder="Envanter Kodu, Seri No, Marka/Model, Personel, IP, IMEI...">
                        @if(request('search'))
                            <a href="{{ route('inventory.index', request()->except('search')) }}" class="input-group-text bg-light text-muted border-start-0"><i class="bi bi-x-circle"></i></a>
                        @endif
                    </div>
                </div>

                <div class="col-lg-2 col-md-3">
                    <select name="category_id" class="form-select" onchange="this.form.submit()">
                        <option value="">— Tüm Kategoriler —</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>
                                {{ $cat->ifs_object_no ? '['.$cat->ifs_object_no.'] ' : '' }}{{ $cat->name }} ({{ $cat->assets_count }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-3">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">— Tüm Durumlar —</option>
                        <option value="assigned" @selected(request('status') === 'assigned')>🟢 Zimmetli (Kullanımda)</option>
                        <option value="in_stock" @selected(request('status') === 'in_stock')>🔵 Depoda (Boşta)</option>
                        <option value="in_repair" @selected(request('status') === 'in_repair')>🟠 Arızalı / Serviste</option>
                        <option value="retired" @selected(request('status') === 'retired')>⚫ Hurda / Kullanım Dışı</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <select name="department_id" class="form-select" onchange="this.form.submit()">
                        <option value="">— Tüm Departmanlar —</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 d-flex gap-1.5">
                    <button type="submit" class="btn btn-dark fw-bold w-100 rounded-3">
                        <i class="bi bi-funnel-fill me-1"></i>Filtrele
                    </button>
                    @if(request()->hasAny(['search', 'category_id', 'status', 'department_id']))
                        <a href="{{ route('inventory.index') }}" class="btn btn-outline-danger rounded-3" title="Filtreleri Sıfırla">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- ANA İÇERİK ALANI: TABLO -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
        @if($assets->isEmpty())
            <div class="text-center py-5 px-3">
                <div class="mb-3">
                    <i class="bi bi-inbox fs-1 text-muted opacity-50"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Envanter Kaydı Bulunmuyor</h5>
                <p class="text-muted small mb-0">Henüz listelenmiş bir donanım veya cihaz bulunmamaktadır.</p>
            </div>
        @else
            <!-- ENVANTER TABLOSU (DOLU DURUM) -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 enterprise-table">
                    <thead class="table-light text-uppercase small text-muted border-bottom">
                        <tr>
                            <th class="ps-4 py-3">Cihaz Kodu & Kategori</th>
                            <th class="py-3">Ekipman Tanımı / Marka & Model</th>
                            <th class="py-3">Seri Numarası & Özellikler</th>
                            <th class="py-3">Durum</th>
                            <th class="py-3">Zimmetli Personel & İletişim</th>
                            <th class="py-3">Departman & Lokasyon</th>
                            <th class="text-end pe-4 py-3">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assets as $asset)
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-2.5">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: {{ $asset->category?->color ?? '#0284c7' }}15; color: {{ $asset->category?->color ?? '#0284c7' }};">
                                            <i class="bi {{ $asset->category?->icon ?? 'bi-laptop' }} fs-5"></i>
                                        </div>
                                        <div>
                                            <a href="{{ route('inventory.show', $asset) }}" class="fw-bold text-dark text-decoration-none d-block font-monospace">{{ $asset->asset_tag }}</a>
                                            <small class="badge bg-light text-secondary border fw-normal" style="font-size: 10px;">
                                                {{ $asset->category?->ifs_object_no ? '['.$asset->category->ifs_object_no.'] ' : '' }}{{ $asset->category?->name ?? 'Genel' }}
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="{{ route('inventory.show', $asset) }}" class="fw-bold text-dark text-decoration-none d-block">{{ $asset->name }}</a>
                                    @if($asset->brand || $asset->model)
                                        <small class="text-muted">{{ trim($asset->brand . ' ' . $asset->model) }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($asset->serial_number)
                                        <code class="px-2 py-0.5 rounded bg-light border text-dark fw-semibold d-inline-block mb-1">{{ $asset->serial_number }}</code>
                                    @else
                                        <span class="text-muted small d-block">—</span>
                                    @endif
                                    @if(!empty($asset->specs) && is_array($asset->specs))
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach(array_slice($asset->specs, 0, 2, true) as $k => $v)
                                                <span class="badge bg-light text-secondary border fw-normal" style="font-size: 10px;">{{ $k }}: {{ $v }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge rounded-pill px-2.5 py-1.5 fw-bold" style="background: {{ $asset->status_color }}18; color: {{ $asset->status_color }}; border: 1px solid {{ $asset->status_color }}40;">
                                        {{ $asset->status_label }}
                                    </span>
                                </td>
                                <td>
                                    @if($asset->status === 'assigned')
                                        @if($asset->assignedUser)
                                            <a href="{{ route('custody.user', $asset->assignedUser) }}" class="fw-bold text-primary text-decoration-none d-block">
                                                <i class="bi bi-person-check me-1"></i>{{ $asset->assignedUser->full_name }}
                                            </a>
                                            <small class="text-muted">{{ $asset->assignedUser->email }}</small>
                                        @else
                                            <div class="fw-semibold text-dark">{{ $asset->holder_display_name }}</div>
                                            @if($asset->assigned_email)
                                                <small class="text-warning fw-semibold"><i class="bi bi-envelope-exclamation me-1"></i>{{ $asset->assigned_email }}</small>
                                            @endif
                                        @endif
                                    @else
                                        <span class="text-muted small">— (Depoda / Boşta)</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark">{{ $asset->assignedUser?->department?->name ?? ($asset->department?->name ?? '—') }}</div>
                                    @if($asset->location)
                                        <small class="text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $asset->location }}</small>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('inventory.show', $asset) }}" class="btn btn-sm btn-outline-secondary" title="Detay & Zimmet Tarihçesi">
                                        <i class="bi bi-eye me-1"></i>Detay
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($assets->hasPages())
                <div class="card-footer bg-white border-top py-3 px-4 d-flex align-items-center justify-content-between">
                    <small class="text-muted">Toplam <strong>{{ $assets->total() }}</strong> cihaz listeleniyor.</small>
                    <div>{{ $assets->links() }}</div>
                </div>
            @endif
        @endif
    </div>
</div>

<style>
/* ÖZEL KURUMSAL ENTEGRASYON & ENVANTER STİLLERİ */
.tracking-tight { letter-spacing: -0.03em; }

/* KPI KARTLARI */
.kpi-card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    border-color: #e5eaf1 !important;
}
.kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08) !important;
}
.kpi-label {
    font-size: 11px;
    letter-spacing: 0.6px;
}
.kpi-value {
    font-size: 2rem;
    line-height: 1;
}
.kpi-icon-box {
    width: 40px;
    height: 40px;
}

/* KATEGORİ GEZGİNİ PİLLERİ (NO SCROLLBAR) */
.no-scrollbar::-webkit-scrollbar {
    display: none !important;
}
.no-scrollbar {
    -ms-overflow-style: none !important;
    scrollbar-width: none !important;
}

.category-nav-wrapper {
    background: #ffffff;
    border-color: #e5eaf1 !important;
}
.category-pill {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #475569;
    font-size: 12px;
    white-space: nowrap;
    transition: all 0.15s ease-in-out;
}
.category-pill:hover {
    background: #f1f5f9;
    color: #0f172a;
    border-color: #cbd5e1;
    transform: translateY(-1px);
}
.category-pill.active {
    background: #0f172a !important;
    color: #ffffff !important;
    border-color: #0f172a !important;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
}
.category-code {
    font-size: 10px;
    font-weight: 800;
    font-family: Consolas, monospace;
    opacity: 0.85;
}
.category-name {
    font-weight: 600;
}
.category-pill-count {
    background: rgba(0, 0, 0, 0.06);
    padding: 1px 6px;
    border-radius: 20px;
    font-size: 10.5px;
    font-weight: 700;
}
.category-pill.active .category-pill-count {
    background: rgba(255, 255, 255, 0.25);
    color: #fff;
}

/* ONBOARDING HUB KARTLARI */
.onboarding-card {
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    border-color: #e5eaf1 !important;
}
.onboarding-card:hover {
    transform: translateY(-3px);
    border-color: #cbd5e1 !important;
    box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.08) !important;
}

/* TABLO STİLİ */
.enterprise-table thead th {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.6px;
    background-color: #f8fafc;
    color: #475569;
}
.enterprise-table tbody tr {
    transition: background-color 0.15s ease;
}
.enterprise-table tbody tr:hover {
    background-color: #f8fafc;
}
</style>

@push('scripts')
<script>
function scrollCategoryNav(offset) {
    const el = document.getElementById('categoryPillsNav');
    if (el) {
        el.scrollBy({ left: offset, behavior: 'smooth' });
    }
}
</script>
@endpush
@endsection
