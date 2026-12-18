@extends('layouts.app')
@section('title', "{$printer->location} – Yazıcı Detay & Sayaç Geçmişi")

@section('content')
<div class="container-fluid py-2">
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <div class="fw-semibold">{{ session('success') }}</div>
        </div>
    @endif

    <!-- ÜST BREADCRUMB VE AKSİYON ÇUBUĞU -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('printers.index') }}" class="text-secondary text-decoration-none small d-inline-flex align-items-center gap-1">
                    <i class="bi bi-arrow-left"></i> Yazıcı Listesi
                </a>
                <span class="text-muted">&bull;</span>
                <span class="badge bg-light text-dark border fw-bold text-uppercase px-2.5 py-0.5 rounded-pill" style="font-size: 10px;">
                    CİHAZ DETAYI
                </span>
                @if($printer->isActive())
                    <span class="badge bg-success-subtle text-success fw-bold px-2 py-0.5 rounded-pill" style="font-size: 10px;">Aktif</span>
                @elseif($printer->isRetired())
                    <span class="badge bg-secondary-subtle text-secondary fw-bold px-2 py-0.5 rounded-pill" style="font-size: 10px;">İade Edildi</span>
                @endif
            </div>
            <h2 class="fw-black text-dark mb-1 tracking-tight" style="font-size: 1.65rem;">
                {{ $printer->location }}
            </h2>
            <p class="text-secondary small mb-0">
                Model: <strong>{{ $printer->model?->name }}</strong> &bull; Seri No: <code>{{ $printer->serial_no }}</code> &bull; IP: <code>{{ $printer->ip_address ?? 'Tanımsız' }}</code>
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if($printer->ip_address && !$printer->isRetired())
            <form method="POST" action="{{ route('printers.poll-now', $printer) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-success btn-sm fw-bold">
                    <i class="bi bi-broadcast me-1"></i> Şimdi Oku (SNMP)
                </button>
            </form>
            @endif
            <a href="{{ route('printers.reports.index', ['period_type' => 'yearly', 'edit' => 1]) }}" class="btn btn-outline-primary btn-sm fw-bold">
                <i class="bi bi-pencil-square me-1"></i> Sayaç Raporu & Düzenle
            </a>
            @if(auth()->user() && auth()->user()->canManagePrinters())
            <button type="button" class="btn btn-dark btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#editModal">
                <i class="bi bi-pencil me-1"></i> Düzenle
            </button>
            @endif
        </div>
    </div>

    <!-- CİHAZ ÖZET KARTLARI -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="p-3.5 rounded-4 bg-white border shadow-sm h-100">
                <span class="text-uppercase fw-bold text-secondary d-block mb-1" style="font-size: 11px;">Toplam S/B Kopya ({{ $year }})</span>
                <div class="fs-3 fw-bold text-dark">{{ number_format(array_sum($monthlyBw), 0, ',', '.') }}</div>
                <small class="text-muted">{{ $year }} yılı kümülatif S/B baskı</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="p-3.5 rounded-4 bg-white border shadow-sm h-100">
                <span class="text-uppercase fw-bold text-secondary d-block mb-1" style="font-size: 11px;">Toplam Renkli Kopya ({{ $year }})</span>
                <div class="fs-3 fw-bold text-info">{{ number_format(array_sum($monthlyColor), 0, ',', '.') }}</div>
                <small class="text-muted">{{ $year }} yılı kümülatif Renkli baskı</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="p-3.5 rounded-4 bg-white border shadow-sm h-100">
                <span class="text-uppercase fw-bold text-secondary d-block mb-1" style="font-size: 11px;">Genel Toplam Kopya ({{ $year }})</span>
                <div class="fs-3 fw-bold text-primary">{{ number_format(array_sum($monthlyBw) + array_sum($monthlyColor), 0, ',', '.') }}</div>
                <small class="text-muted">S/B + Renkli toplam fatura kopyası</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="p-3.5 rounded-4 bg-white border shadow-sm h-100">
                <span class="text-uppercase fw-bold text-secondary d-block mb-1" style="font-size: 11px;">Aylık Kiralama Bedeli</span>
                <div class="fs-3 fw-bold text-dark">
                    @if($printer->monthly_rent)
                        {{ number_format($printer->monthly_rent, 0) }} {{ $printer->rent_currency }}
                    @else
                        <span class="text-muted fs-5">Kira Yok / Satın Alma</span>
                    @endif
                </div>
                <small class="text-muted">{{ $printer->notes ?: 'Ek not bulunmuyor' }}</small>
            </div>
        </div>
    </div>

    <!-- 12 AYLIK KOPYA DAĞILIM TABLOSU -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
            <h6 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                <i class="bi bi-bar-chart-fill text-primary"></i>
                <span>{{ $year }} Yılı Aylık Kopya Sayısı Dağılımı</span>
            </h6>
            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted">Yıl:</span>
                <select class="form-select form-select-sm" style="width: 100px;" onchange="location.href='?year='+this.value">
                    @for($y = 2024; $y <= 2030; $y++)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered text-center align-middle mb-0" style="font-size: 12.5px;">
                <thead class="bg-light text-secondary">
                    <tr>
                        <th class="text-start ps-3" style="width: 120px;">Sayaç Türü</th>
                        <th>Oca</th><th>Şub</th><th>Mar</th><th>Nis</th><th>May</th><th>Haz</th>
                        <th>Tem</th><th>Ağu</th><th>Eyl</th><th>Eki</th><th>Kas</th><th>Ara</th>
                        <th class="bg-primary-subtle text-primary fw-bold" style="width: 110px;">Toplam</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-start ps-3 fw-bold">Siyah-Beyaz</td>
                        @for($m = 1; $m <= 12; $m++)
                            <td class="{{ $monthlyBw[$m] > 0 ? 'fw-bold text-dark' : 'text-muted' }}">
                                {{ $monthlyBw[$m] > 0 ? number_format($monthlyBw[$m], 0, ',', '.') : '-' }}
                            </td>
                        @endfor
                        <td class="bg-light fw-bold text-primary">{{ number_format(array_sum($monthlyBw), 0, ',', '.') }}</td>
                    </tr>
                    @if($printer->has_color)
                    <tr>
                        <td class="text-start ps-3 fw-bold text-info">Renkli</td>
                        @for($m = 1; $m <= 12; $m++)
                            <td class="{{ $monthlyColor[$m] > 0 ? 'fw-bold text-info' : 'text-muted' }}">
                                {{ $monthlyColor[$m] > 0 ? number_format($monthlyColor[$m], 0, ',', '.') : '-' }}
                            </td>
                        @endfor
                        <td class="bg-light fw-bold text-info">{{ number_format(array_sum($monthlyColor), 0, ',', '.') }}</td>
                    </tr>
                    <tr class="table-light fw-bold">
                        <td class="text-start ps-3">Genel Toplam</td>
                        @for($m = 1; $m <= 12; $m++)
                            @php $tot = $monthlyBw[$m] + $monthlyColor[$m]; @endphp
                            <td class="{{ $tot > 0 ? 'text-dark' : 'text-muted' }}">
                                {{ $tot > 0 ? number_format($tot, 0, ',', '.') : '-' }}
                            </td>
                        @endfor
                        <td class="bg-primary text-white fw-bold">{{ number_format(array_sum($monthlyBw) + array_sum($monthlyColor), 0, ',', '.') }}</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <!-- TÜM OKUMA GEÇMİŞİ TABLOSU -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-white border-bottom p-3">
            <h6 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                <i class="bi bi-clock-history text-secondary"></i>
                <span>Tüm Sayaç Okuma ve Kopya Geçmişi</span>
            </h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-light text-secondary border-bottom">
                    <tr>
                        <th class="ps-3 py-3">Dönem</th>
                        <th>Okuma Tarihi</th>
                        <th>Sayaç Türü</th>
                        <th>İlk Numaratör</th>
                        <th>Son Numaratör</th>
                        <th>Kopya Sayısı</th>
                        <th>Kaynak</th>
                        <th>Açıklama / Not</th>
                        <th class="text-end pe-3">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allReadings as $r)
                    <tr>
                        <td class="ps-3 fw-bold">
                            {{ $r->period_year }} / {{ str_pad($r->period_month, 2, '0', STR_PAD_LEFT) }}
                        </td>
                        <td>{{ $r->read_at?->format('d.m.Y H:i') }}</td>
                        <td>
                            @if($r->isColor())
                                <span class="badge bg-info-subtle text-info border border-info-subtle">Renkli</span>
                            @else
                                <span class="badge bg-dark-subtle text-dark border border-secondary-subtle">S/B</span>
                            @endif
                        </td>
                        <td class="font-monospace">
                            {{ $r->initial_value !== null ? number_format($r->initial_value, 0, ',', '.') : '-' }}
                        </td>
                        <td class="font-monospace fw-bold">
                            {{ number_format($r->value, 0, ',', '.') }}
                        </td>
                        <td>
                            @if($r->copies !== null)
                                @if($r->is_negative)
                                    <span class="badge bg-danger-subtle text-danger fw-bold"><i class="bi bi-exclamation-triangle"></i> {{ number_format($r->copies, 0, ',', '.') }}</span>
                                @else
                                    <span class="badge bg-success-subtle text-success fw-bold">+{{ number_format($r->copies, 0, ',', '.') }}</span>
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($r->source === 'snmp')
                                <span class="badge bg-success-subtle text-success">SNMP</span>
                            @elseif($r->source === 'import')
                                <span class="badge bg-info-subtle text-info">İçe Aktarım</span>
                            @else
                                <span class="badge bg-primary-subtle text-primary">Manuel</span>
                            @endif
                        </td>
                        <td><small class="text-muted">{{ $r->note ?: '-' }}</small></td>
                        <td class="text-end pe-3">
                            @if(auth()->user() && auth()->user()->canWritePrinterReadings())
                            <form method="POST" action="{{ route('printers.readings.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Bu sayaç kaydını silmek istediğinize emin misiniz?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger border-0" title="Sil">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            Bu cihaza ait sayaç kaydı bulunmamaktadır.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- DÜZENLE MODAL -->
@if(auth()->user() && auth()->user()->canManagePrinters())
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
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
                                @foreach(\App\Models\PrinterModel::orderBy('name')->get() as $m)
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
                            <input class="form-check-input" type="checkbox" name="has_color" value="1" id="editHasColor" {{ $printer->has_color ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="editHasColor">Renkli Sayaç Takibi Yapılsın (S/B + Renkli)</label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Envanter No (Opsiyonel)</label>
                        <input type="text" name="inventory_no" class="form-control" value="{{ $printer->inventory_no }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Notlar</label>
                        <textarea name="notes" class="form-control" rows="2">{{ $printer->notes }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-top pt-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
