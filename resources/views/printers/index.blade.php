@extends('layouts.app')
@section('title', 'Yazıcı Sayaç Takip & Numaratör Yönetimi')

@section('content')
<div class="container-fluid py-2">
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <div class="fw-semibold">{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
            <div class="fw-semibold">{{ session('error') }}</div>
        </div>
    @endif

    <!-- ÜST BAŞLIK VE AKSİYON ÇUBUĞU -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary fw-bold text-uppercase px-2.5 py-1 rounded-pill" style="font-size: 10px; letter-spacing: 0.8px;">
                    OpsDock &bull; YAZICI SAYAÇ TAKİP
                </span>
                <span class="d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded-pill bg-success-subtle text-success fw-bold" style="font-size: 10.5px;">
                    <span class="d-inline-block rounded-circle bg-success" style="width: 6px; height: 6px;"></span>
                    SNMP v2c Otomatik Okuma Aktif
                </span>
            </div>
            <h2 class="fw-black text-dark mb-1 tracking-tight" style="font-size: 1.65rem;">Yazıcı & Fotokopi Sayaç Takip Havuzu</h2>
            <p class="text-secondary small mb-0">Tersane genelindeki yazıcıların aylık S/B ve Renkli numaratörleri, kopya hesaplamaları ve kiralama takip paneli.</p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('printers.reports.index') }}" class="btn btn-primary fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3.5 py-2 rounded-3 shadow-sm" style="background: linear-gradient(135deg, #0284c7, #2563eb) !important; border: 0 !important;" title="Sayaç Raporları & Yıllık Matris">
                <i class="bi bi-bar-chart-line fs-6"></i>
                <span>Sayaç Raporları & Matris</span>
            </a>
            <a href="{{ route('printers.settings.index') }}" class="btn btn-white bg-white border text-secondary fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 shadow-sm" title="Sayaç, Mail ve Otomasyon Ayarları">
                <i class="bi bi-gear-fill text-secondary"></i>
                <span>Ayarlar</span>
            </a>
            @if(auth()->user() && auth()->user()->canManagePrinters())
            <button type="button" class="btn btn-dark fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3.5 py-2 rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#newPrinterModal">
                <i class="bi bi-plus-circle-fill text-warning"></i>
                <span>Yeni Yazıcı Ekle</span>
            </button>
            @endif
        </div>
    </div>

    <!-- METRİK KARTLARI -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="p-3.5 rounded-4 bg-white border shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase fw-bold text-secondary" style="font-size: 11px;">Toplam Cihaz</span>
                    <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-2">
                        <i class="bi bi-printer-fill fs-5"></i>
                    </div>
                </div>
                <div class="fs-3 fw-bold text-dark">{{ $stats['total'] }}</div>
                <small class="text-muted">Kayıtlı toplam yazıcı filosu</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-3.5 rounded-4 bg-white border shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase fw-bold text-secondary" style="font-size: 11px;">Aktif Yazıcılar</span>
                    <div class="rounded-3 bg-success bg-opacity-10 text-success p-2">
                        <i class="bi bi-check-circle-fill fs-5"></i>
                    </div>
                </div>
                <div class="fs-3 fw-bold text-success">{{ $stats['active'] }}</div>
                <small class="text-muted">Aylık takibi yapılan cihazlar</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-3.5 rounded-4 bg-white border shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase fw-bold text-secondary" style="font-size: 11px;">Renkli Sayaçlı</span>
                    <div class="rounded-3 bg-info bg-opacity-10 text-info p-2">
                        <i class="bi bi-palette-fill fs-5"></i>
                    </div>
                </div>
                <div class="fs-3 fw-bold text-info">{{ $stats['color'] }}</div>
                <small class="text-muted">S/B + Renkli çift sayaçlı</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="p-3.5 rounded-4 bg-white border shadow-sm h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-uppercase fw-bold text-secondary" style="font-size: 11px;">İade / Arşiv</span>
                    <div class="rounded-3 bg-secondary bg-opacity-10 text-secondary p-2">
                        <i class="bi bi-archive-fill fs-5"></i>
                    </div>
                </div>
                <div class="fs-3 fw-bold text-secondary">{{ $stats['retired'] }}</div>
                <small class="text-muted">Geçmişi korunan eski cihazlar</small>
            </div>
        </div>
    </div>

    <!-- FİLTRELEME FORMU -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('printers.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" placeholder="Konum, Seri No, IP Adresi veya Envanter No ara..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Tüm Durumlar</option>
                        <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Yalnızca Aktif Cihazlar</option>
                        <option value="retired" {{ $status === 'retired' ? 'selected' : '' }}>İade Edilenler (Arşiv)</option>
                        <option value="passive" {{ $status === 'passive' ? 'selected' : '' }}>Pasif</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="model_id" class="form-select form-select-sm">
                        <option value="">Tüm Modeller</option>
                        @foreach($models as $m)
                            <option value="{{ $m->id }}" {{ $modelId == $m->id ? 'selected' : '' }}>{{ $m->name }} ({{ $m->manufacturer }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100 fw-bold">Filtrele</button>
                    @if(!empty($search) || $status !== 'all' || !empty($modelId))
                        <a href="{{ route('printers.index') }}" class="btn btn-sm btn-outline-secondary" title="Sıfırla"><i class="bi bi-x"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- YAZICI TABLOSU -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-light text-secondary border-bottom">
                    <tr>
                        <th class="ps-3 py-3" style="width: 220px;">Konum & Cihaz</th>
                        <th>Model</th>
                        <th>Seri No</th>
                        <th>IP & SNMP</th>
                        <th>Tür</th>
                        <th>Durum</th>
                        <th>Aylık Kira</th>
                        <th>Son Okuma (Numaratör)</th>
                        <th>Son SNMP Yanıtı</th>
                        <th class="text-end pe-3" style="width: 140px;">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($printers as $printer)
                    <tr class="{{ $printer->isRetired() ? 'bg-light opacity-75' : '' }}">
                        <td class="ps-3">
                            <a href="{{ route('printers.show', $printer) }}" class="fw-bold text-dark text-decoration-none d-flex align-items-center gap-2">
                                <i class="bi bi-printer fs-5 {{ $printer->has_color ? 'text-info' : 'text-secondary' }}"></i>
                                <span>{{ $printer->location }}</span>
                            </a>
                            @if($printer->inventory_no)
                                <small class="text-muted d-block">Env: {{ $printer->inventory_no }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $printer->model?->name ?? 'Belirtilmedi' }}</span>
                        </td>
                        <td>
                            <code class="text-primary fw-bold">{{ $printer->serial_no }}</code>
                        </td>
                        <td>
                            @if($printer->ip_address)
                                <span class="d-inline-flex align-items-center gap-1 text-dark">
                                    <i class="bi bi-hdd-network text-muted"></i>
                                    <code>{{ $printer->ip_address }}</code>
                                </span>
                            @else
                                <span class="badge bg-light text-muted">IP Tanımsız</span>
                            @endif
                        </td>
                        <td>
                            @if($printer->has_color)
                                <span class="badge bg-info-subtle text-info border border-info-subtle fw-semibold">
                                    <i class="bi bi-palette-fill me-1"></i>S/B + Renkli
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle fw-semibold">
                                    Siyah-Beyaz
                                </span>
                            @endif
                        </td>
                        <td>
                            @if($printer->isActive())
                                <span class="badge bg-success-subtle text-success fw-bold px-2 py-1 rounded-pill">Aktif</span>
                            @elseif($printer->isRetired())
                                <span class="badge bg-secondary-subtle text-secondary fw-bold px-2 py-1 rounded-pill" title="İade Tarihi: {{ $printer->retired_at?->format('d.m.Y') }}">İade Edildi</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning fw-bold px-2 py-1 rounded-pill">Pasif</span>
                            @endif
                        </td>
                        <td>
                            @if($printer->monthly_rent)
                                <span class="fw-semibold text-dark">{{ number_format($printer->monthly_rent, 0) }} {{ $printer->rent_currency }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($printer->last_bw)
                                <div>
                                    <small class="text-muted">S/B:</small> <span class="fw-bold">{{ number_format($printer->last_bw->value, 0, ',', '.') }}</span>
                                    @if($printer->last_color)
                                        <small class="text-info ms-1">Renkli:</small> <span class="fw-bold text-info">{{ number_format($printer->last_color->value, 0, ',', '.') }}</span>
                                    @endif
                                </div>
                                <small class="text-muted" style="font-size: 11px;">Dönem: {{ $printer->last_bw->period_year }}/{{ str_pad($printer->last_bw->period_month, 2, '0', STR_PAD_LEFT) }} ({{ $printer->last_bw->source }})</small>
                            @else
                                <span class="badge bg-light text-muted">Okuma Yok</span>
                            @endif
                        </td>
                        <td>
                            @if($printer->latest_poll)
                                @if($printer->latest_poll->success)
                                    <span class="badge bg-success-subtle text-success d-inline-flex align-items-center gap-1" title="{{ $printer->latest_poll->polled_at?->format('d.m.Y H:i') }}">
                                        <i class="bi bi-check-circle-fill"></i> {{ $printer->latest_poll->duration_ms }}ms
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger d-inline-flex align-items-center gap-1" title="{{ $printer->latest_poll->error_message }}">
                                        <i class="bi bi-x-circle-fill"></i> Hata
                                    </span>
                                @endif
                            @else
                                <span class="badge bg-light text-muted">Anket Yok</span>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            <div class="btn-group btn-group-sm">
                                @if($printer->ip_address && !$printer->isRetired())
                                <form method="POST" action="{{ route('printers.poll-now', $printer) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary" title="Şimdi Oku (SNMP)">
                                        <i class="bi bi-broadcast"></i>
                                    </button>
                                </form>
                                @endif
                                <a href="{{ route('printers.show', $printer) }}" class="btn btn-outline-secondary" title="Detay & Grafikler">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if(auth()->user() && auth()->user()->canManagePrinters())
                                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editPrinterModal{{ $printer->id }}" title="Düzenle">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                @if(!$printer->isRetired())
                                <form method="POST" action="{{ route('printers.retire', $printer) }}" class="d-inline" onsubmit="return confirm('Bu yazıcıyı İade Edildi durumuna almak istediğinize emin misiniz? (Geçmiş sayaç kayıtları korunacaktır)');">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger" title="İade Et / Arşive Al">
                                        <i class="bi bi-box-arrow-left"></i>
                                    </button>
                                </form>
                                @endif
                                @endif
                            </div>
                        </td>
                    </tr>

                    <!-- DÜZENLE MODALI -->
                    @if(auth()->user() && auth()->user()->canManagePrinters())
                    <div class="modal fade" id="editPrinterModal{{ $printer->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4 border-0 shadow">
                                <form method="POST" action="{{ route('printers.update', $printer) }}">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header border-bottom pb-2">
                                        <h5 class="modal-title fw-bold">Yazıcı Kartı Düzenle</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Konum / Bölüm Adı *</label>
                                            <input type="text" name="location" class="form-control" value="{{ $printer->location }}" required>
                                        </div>
                                        <div class="row g-2 mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Model *</label>
                                                <select name="model_id" class="form-select" required>
                                                    @foreach($models as $m)
                                                        <option value="{{ $m->id }}" {{ $printer->model_id == $m->id ? 'selected' : '' }}>{{ $m->name }} ({{ $m->manufacturer }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Seri Numarası *</label>
                                                <input type="text" name="serial_no" class="form-control" value="{{ $printer->serial_no }}" required>
                                            </div>
                                        </div>
                                        <div class="row g-2 mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">IP Adresi</label>
                                                <input type="text" name="ip_address" class="form-control" value="{{ $printer->ip_address }}" placeholder="192.0.2.x">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">SNMP Community</label>
                                                <input type="password" name="snmp_community" class="form-control" placeholder="Değiştirmek istemiyorsanız boş bırakın">
                                            </div>
                                        </div>
                                        <div class="row g-2 mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Durum *</label>
                                                <select name="status" class="form-select" required>
                                                    <option value="active" {{ $printer->status === 'active' ? 'selected' : '' }}>Aktif</option>
                                                    <option value="passive" {{ $printer->status === 'passive' ? 'selected' : '' }}>Pasif</option>
                                                    <option value="retired" {{ $printer->status === 'retired' ? 'selected' : '' }}>İade Edildi (Arşiv)</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Aylık Kira & Para Birimi</label>
                                                <div class="input-group">
                                                    <input type="number" step="0.01" name="monthly_rent" class="form-control" value="{{ $printer->monthly_rent }}" placeholder="68">
                                                    <input type="text" name="rent_currency" class="form-control" style="max-width: 70px;" value="{{ $printer->rent_currency }}">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="has_color" value="1" id="editHasColor{{ $printer->id }}" {{ $printer->has_color ? 'checked' : '' }}>
                                                <label class="form-check-label fw-semibold" for="editHasColor{{ $printer->id }}">Renkli Sayaç Takibi Yapılsın (S/B + Renkli)</label>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Envanter No (Opsiyonel Serbest Metin)</label>
                                            <input type="text" name="inventory_no" class="form-control" value="{{ $printer->inventory_no }}" placeholder="ENV-PRN-001">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Notlar</label>
                                            <textarea name="notes" class="form-control" rows="2">{{ $printer->notes }}</textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-top pt-2">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">İptal</button>
                                        <button type="submit" class="btn btn-primary fw-bold">Değişiklikleri Kaydet</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endif

                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <i class="bi bi-printer fs-1 text-secondary opacity-50 d-block mb-2"></i>
                            Kriterlere uygun kayıtlı yazıcı bulunamadı.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($printers->hasPages())
        <div class="p-3 border-top">
            {{ $printers->links() }}
        </div>
        @endif
    </div>
</div>

<!-- YENİ YAZICI EKLE MODALI -->
@if(auth()->user() && auth()->user()->canManagePrinters())
<div class="modal fade" id="newPrinterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="POST" action="{{ route('printers.store') }}">
                @csrf
                <div class="modal-header border-bottom pb-2">
                    <h5 class="modal-title fw-bold"><i class="bi bi-printer-fill text-primary me-2"></i>Yeni Yazıcı / Fotokopi Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Konum / Bölüm Adı *</label>
                        <input type="text" name="location" class="form-control" placeholder="Örn: Sosyal Bina 2. Kat, Satınalma" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <label class="form-label fw-semibold mb-0">Model *</label>
                                <a href="{{ route('printers.models.index') }}" class="small text-primary text-decoration-none fw-semibold" target="_blank" title="Yeni bir model veya OID tanımla">
                                    <i class="bi bi-plus"></i> Yeni Model Tanımla
                                </a>
                            </div>
                            <select name="model_id" id="newPrinterModelSelect" class="form-select" required onchange="handleModelChange(this)">
                                <option value="">Model Seçiniz...</option>
                                @foreach($models as $m)
                                    @php
                                        $isSelected = (request('selected_model') == $m->id) || (old('model_id') == $m->id);
                                    @endphp
                                    <option value="{{ $m->id }}" data-has-color="{{ $m->oid_total_color ? '1' : '0' }}" {{ $isSelected ? 'selected' : '' }}>
                                        {{ $m->name }} ({{ $m->manufacturer }}) {{ $m->oid_total_color ? '• Renkli' : '• S/B' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Seri Numarası *</label>
                            <input type="text" name="serial_no" class="form-control" placeholder="Örn: H563253901" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">IP Adresi</label>
                            <input type="text" name="ip_address" class="form-control" placeholder="192.0.2.x">
                            <small class="text-muted">Ağda değilse boş bırakabilirsiniz</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">SNMP Community</label>
                            <input type="text" name="snmp_community" class="form-control" value="public">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Aylık Kira Bedeli</label>
                            <div class="input-group">
                                <input type="number" step="0.01" name="monthly_rent" class="form-control" placeholder="68">
                                <input type="text" name="rent_currency" class="form-control" style="max-width: 70px;" value="EUR">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Envanter No (Opsiyonel)</label>
                            <input type="text" name="inventory_no" class="form-control" placeholder="ENV-PRN-001">
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="has_color" value="1" id="newHasColor" checked>
                            <label class="form-check-label fw-semibold" for="newHasColor">Renkli Sayaç Takibi Yapılsın (S/B + Renkli)</label>
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <span class="fw-bold text-dark d-block mb-1" style="font-size: 12px;">BAŞLANGIÇ AÇILIŞ NUMARATÖRLERİ (OPSİYONEL)</span>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="small text-muted">İlk S/B Numaratör</label>
                                <input type="number" name="initial_bw" class="form-control form-control-sm" placeholder="0">
                            </div>
                            <div class="col-6">
                                <label class="small text-muted">İlk Renkli Numaratör</label>
                                <input type="number" name="initial_color" class="form-control form-control-sm" placeholder="0">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Notlar</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Cihaz kiralama sözleşmesi veya diğer açıklamalar..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top pt-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Yazıcıyı Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
function handleModelChange(selectEl) {
    if (!selectEl) return;
    const selectedOpt = selectEl.options[selectEl.selectedIndex];
    if (!selectedOpt) return;
    const hasColor = selectedOpt.getAttribute('data-has-color');
    const colorCheckbox = document.getElementById('newHasColor');
    if (colorCheckbox && hasColor !== null && hasColor !== '') {
        colorCheckbox.checked = (hasColor === '1');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    @if(request('open_create'))
        const modalEl = document.getElementById('newPrinterModal');
        if (modalEl) {
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
            const modelSelect = document.getElementById('newPrinterModelSelect');
            if (modelSelect) {
                handleModelChange(modelSelect);
            }
        }
    @endif
});
</script>
@endpush
@endsection
