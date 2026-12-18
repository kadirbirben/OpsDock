@extends('layouts.app')
@section('title', 'BT Lisans ve Sözleşme Yönetimi')

@section('content')
<div class="container-fluid py-2">
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    <!-- Üst Başlık ve Hızlı Aksiyonlar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="text-uppercase fw-bold small text-primary" style="letter-spacing: 0.8px;">
                OpsDock &bull; BT YÖNETİMİ & KURUMSAL LİSANSLAMA
            </div>
            <h3 class="fw-black mb-0 text-dark">BT Lisans & Sözleşme Portalı</h3>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-primary fw-bold d-inline-flex align-items-center gap-1.5 rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#createContractModal">
                <i class="bi bi-plus-lg"></i>
                <span>Yeni Sözleşme / Lisans Ekle</span>
            </button>
        </div>
    </div>

    <!-- KPI Kartları -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Toplam Lisans & Sözleşme</div>
                        <h2 class="fw-black text-dark mb-0 mt-1">{{ number_format($stats['total']) }}</h2>
                    </div>
                    <div class="rounded-3 bg-primary-subtle text-primary p-3 fs-3">
                        <i class="bi bi-file-earmark-text-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Aktif Sözleşmeler</div>
                        <h2 class="fw-black text-success mb-0 mt-1">{{ number_format($stats['active']) }}</h2>
                    </div>
                    <div class="rounded-3 bg-success-subtle text-success p-3 fs-3">
                        <i class="bi bi-shield-check"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Yenileme Yaklaşan (≤ 30 Gün)</div>
                        <h2 class="fw-black text-warning mb-0 mt-1">{{ number_format($stats['expiring_soon']) }}</h2>
                    </div>
                    <div class="rounded-3 bg-warning-subtle text-warning p-3 fs-3">
                        <i class="bi bi-alarm-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Süresi Dolanlar</div>
                        <h2 class="fw-black text-danger mb-0 mt-1">{{ number_format($stats['expired']) }}</h2>
                    </div>
                    <div class="rounded-3 bg-danger-subtle text-danger p-3 fs-3">
                        <i class="bi bi-exclamation-octagon-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtreleme Çubuğu -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('contracts.index') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-4">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control bg-light border-start-0" placeholder="Belge no, tanım, tedarikçi ara..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select name="status" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="">Tüm Durumlar</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="expiring_soon" {{ request('status') === 'expiring_soon' ? 'selected' : '' }}>Yenilemesi Yaklaşanlar</option>
                        <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Süresi Dolanlar</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <select name="currency" class="form-select bg-light" onchange="this.form.submit()">
                        <option value="">Tüm Para Birimleri</option>
                        @foreach($currencies as $c)
                            <option value="{{ $c }}" {{ request('currency') === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex gap-2 justify-content-end">
                    <button type="submit" class="btn btn-dark fw-bold px-3">Filtrele</button>
                    @if(request()->hasAny(['search', 'status', 'currency', 'document_type']))
                        <a href="{{ route('contracts.index') }}" class="btn btn-outline-secondary">Temizle</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Sözleşmeler Listesi Tablosu -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light border-bottom text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">Belge / Sözleşme No</th>
                        <th>Belge Tanımı & Lisans Kaynağı</th>
                        <th>Cari / Tedarikçi</th>
                        <th>Geçerlilik Baş.</th>
                        <th>Geçerlilik Bitiş</th>
                        <th>Durum & Kalan Süre</th>
                        <th>Adet</th>
                        <th class="text-end">Tutar</th>
                        <th class="text-end pe-4">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($contracts as $c)
                        <tr>
                            <td class="ps-4">
                                <a href="{{ route('contracts.show', $c) }}" class="fw-bold font-monospace text-primary text-decoration-none">
                                    {{ $c->document_no }}
                                </a>
                                @if($c->company_code)
                                    <span class="badge bg-light text-secondary border ms-1">Şirket: {{ $c->company_code }}</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('contracts.show', $c) }}" class="fw-bold text-dark text-decoration-none d-block">
                                    {{ $c->document_description }}
                                </a>
                                <div class="small text-muted mt-0.5">
                                    <span class="badge bg-secondary-subtle text-secondary me-1">{{ $c->document_type ?: 'Lisans' }}</span>
                                    <span>{{ $c->license_type ?: 'Süreli' }}</span>
                                    @if($c->license_source) &bull; <span class="badge bg-primary-subtle text-primary">{{ $c->license_source }}</span> @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $c->vendor_name }}</div>
                                @if($c->vendor_no)
                                    <small class="text-muted font-monospace">Cari No: {{ $c->vendor_no }}</small>
                                @endif
                            </td>
                            <td class="text-secondary small">
                                {{ $c->valid_from ? $c->valid_from->format('d.m.Y') : '-' }}
                            </td>
                            <td>
                                <span class="fw-bold text-dark">{{ $c->valid_to ? $c->valid_to->format('d.m.Y') : 'Süresiz' }}</span>
                            </td>
                            <td>
                                {!! $c->status_badge !!}
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1 fw-bold">{{ $c->quantity }} Adet</span>
                            </td>
                            <td class="text-end">
                                <span class="fw-bold font-monospace text-primary fs-6">{{ $c->formatted_amount }}</span>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a href="{{ route('contracts.show', $c) }}" class="btn btn-sm btn-outline-primary py-1 px-2" title="Detay">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('contracts.edit', $c) }}" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Düzenle">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5">
                                <div class="py-4">
                                    <div class="display-6 text-muted mb-3"><i class="bi bi-file-earmark-x"></i></div>
                                    <h5 class="fw-bold text-dark">Kayıtlı Sözleşme / Lisans Bulunamadı</h5>
                                    <p class="text-muted small mb-3">IFS ERP üzerinden <code>/api/v1/ifs/contracts-sync</code> ile veri aktarabilir veya elle yeni kayıt ekleyebilirsiniz.</p>
                                    <button type="button" class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#createContractModal">
                                        <i class="bi bi-plus-lg me-1"></i>İlk Sözleşmeyi Ekle
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($contracts->hasPages())
            <div class="p-3 border-top bg-light">
                {{ $contracts->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Yeni Sözleşme Ekle Modal -->
<div class="modal fade" id="createContractModal" tabindex="-1" aria-labelledby="createContractModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold" id="createContractModalLabel"><i class="bi bi-file-earmark-plus text-primary me-2"></i>Yeni BT Sözleşmesi / Lisans Kaydı</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <form method="POST" action="{{ route('contracts.store') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Belge / Sözleşme No *</label>
                            <input type="text" name="document_no" class="form-control" placeholder="Örn: SOZ-2026-001" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Belge Tanımı / Lisans Adı *</label>
                            <input type="text" name="document_description" class="form-control" placeholder="Örn: Microsoft 365 E3 Yıllık Lisans" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Cari / Tedarikçi Adı *</label>
                            <input type="text" name="vendor_name" class="form-control" placeholder="Örn: BilgePenta A.Ş." required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted">Cari Kodu (Varsa)</label>
                            <input type="text" name="vendor_no" class="form-control" placeholder="Örn: 120.01.045">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted">Şirket Kodu</label>
                            <input type="text" name="company_code" class="form-control" value="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Başlangıç Tarihi</label>
                            <input type="date" name="valid_from" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Bitiş Tarihi (Yenileme)</label>
                            <input type="date" name="valid_to" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Lisans Adedi</label>
                            <input type="number" name="quantity" class="form-control" value="1" min="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Tutar</label>
                            <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Döviz Kodu</label>
                            <select name="currency" class="form-select">
                                <option value="TRY">TRY (₺)</option>
                                <option value="USD" selected>USD ($)</option>
                                <option value="EUR">EUR (€)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted">Belge Türü</label>
                            <input type="text" name="document_type" class="form-control" placeholder="Sözleşme / Lisans" value="Lisans">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Lisans Türü</label>
                            <input type="text" name="license_type" class="form-control" placeholder="Abonelik / Yıllık / Süresiz" value="Yıllık">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Lisans Kaynağı</label>
                            <input type="text" name="license_source" class="form-control" placeholder="Örn: Microsoft CSP, IFS ERP vb.">
                        </div>
                        <div class="col-12">
                            <input type="hidden" name="status" value="active">
                            <label class="form-label small fw-bold text-muted">Notlar & Açıklama</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Sözleşme detayları, fatura no veya iletişim kişisi..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
