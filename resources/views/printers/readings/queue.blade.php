@extends('layouts.app')
@section('title', 'Eksik ve Hatalı Okuma Kuyruğu')

@section('content')
<div class="container-fluid py-2">
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <div class="fw-semibold">{{ session('success') }}</div>
        </div>
    @endif

    <!-- ÜST BAŞLIK -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('printers.index') }}" class="text-secondary text-decoration-none small d-inline-flex align-items-center gap-1">
                    <i class="bi bi-arrow-left"></i> Yazıcı Listesi
                </a>
                <span class="text-muted">&bull;</span>
                <span class="badge bg-warning-subtle text-warning fw-bold text-uppercase px-2.5 py-0.5 rounded-pill" style="font-size: 10px;">
                    DENETİM & HATA MERKEZİ
                </span>
            </div>
            <h2 class="fw-black text-dark mb-1 tracking-tight" style="font-size: 1.65rem;">Eksik & Hatalı Okuma Kuyruğu</h2>
            <p class="text-secondary small mb-0">Okunmamış cihazlar, sayacı geriye gidenler ve kart değişimi/sıfırlama düzeltmelerinin operasyonel paneli.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('printers.readings.entry') }}" class="btn btn-primary btn-sm fw-bold">
                <i class="bi bi-pencil-square me-1"></i> Sayaç Girişi
            </a>
            @if(auth()->user() && auth()->user()->canWritePrinterReadings())
            <button type="button" class="btn btn-dark btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#newAdjustmentModal">
                <i class="bi bi-plus-circle me-1"></i> Sayaç Düzeltmesi (Offset) Ekle
            </button>
            @endif
        </div>
    </div>

    <!-- 1. BÖLÜM: BU AY HENÜZ OKUNMAMIŞ CİHAZLAR -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-warning text-dark px-2.5 py-1.5 fw-bold">{{ count($unpolledPrinters) }}</span>
                <h6 class="fw-bold text-dark m-0">Bu Ay ({{ $currentMonth }}/{{ $currentYear }}) Henüz Sayacı Girilmemiş Cihazlar</h6>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-light text-secondary">
                    <tr>
                        <th class="ps-3 py-3">Konum / Yazıcı</th>
                        <th>Model</th>
                        <th>Seri No</th>
                        <th>IP Adresi</th>
                        <th>Eksik Sayaç</th>
                        <th class="text-end pe-3">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($unpolledPrinters as $item)
                    @php $p = $item['printer']; @endphp
                    <tr>
                        <td class="ps-3 fw-bold">
                            <a href="{{ route('printers.show', $p) }}" class="text-dark text-decoration-none">
                                {{ $p->location }}
                            </a>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $p->model?->name }}</span></td>
                        <td><code>{{ $p->serial_no }}</code></td>
                        <td><code>{{ $p->ip_address ?: 'Tanımsız' }}</code></td>
                        <td>
                            @if($item['missing_bw'])
                                <span class="badge bg-secondary-subtle text-secondary me-1">S/B Eksik</span>
                            @endif
                            @if($item['missing_color'])
                                <span class="badge bg-info-subtle text-info">Renkli Eksik</span>
                            @endif
                        </td>
                        <td class="text-end pe-3">
                            <a href="{{ route('printers.readings.entry', ['year' => $currentYear, 'month' => $currentMonth]) }}" class="btn btn-sm btn-outline-primary fw-bold">
                                <i class="bi bi-pencil me-1"></i> Değer Gir
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-success fw-semibold">
                            <i class="bi bi-check-circle fs-4 d-block mb-1"></i>
                            Tebrikler! Bu ay için tüm aktif cihazların sayaç okumaları eksiksiz tamamlanmış.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. BÖLÜM: NEGATİF SAYAC FARKLARI (SAYAÇ GERİYE GİTMİŞ) -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-danger px-2.5 py-1.5 fw-bold">{{ count($negativeReadings) }}</span>
                <h6 class="fw-bold text-dark m-0">Negatif Fark Veren Sayaçlar (Hata Kuyruğu)</h6>
            </div>
            <small class="text-muted">Bu kayıtlar fatura ve özet raporlarına negatif yansımaz; kart değişimi için düzeltme tanımlanmalıdır.</small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-light text-secondary">
                    <tr>
                        <th class="ps-3 py-3">Yazıcı</th>
                        <th>Dönem</th>
                        <th>Tür</th>
                        <th>İlk Numaratör</th>
                        <th>Son Numaratör</th>
                        <th>Fark (Negatif)</th>
                        <th>Kaynak</th>
                        <th class="text-end pe-3">Aksiyon</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($negativeReadings as $nr)
                    <tr class="table-danger table-opacity-10">
                        <td class="ps-3 fw-bold">{{ $nr->printer->location }}</td>
                        <td>{{ $nr->period_year }}/{{ $nr->period_month }}</td>
                        <td>{{ $nr->counter_type === 'bw' ? 'S/B' : 'Renkli' }}</td>
                        <td class="font-monospace">{{ number_format($nr->initial_value, 0, ',', '.') }}</td>
                        <td class="font-monospace fw-bold">{{ number_format($nr->value, 0, ',', '.') }}</td>
                        <td class="text-danger fw-bold font-monospace">{{ number_format($nr->copies, 0, ',', '.') }}</td>
                        <td><span class="badge bg-light text-dark">{{ $nr->source }}</span></td>
                        <td class="text-end pe-3">
                            <button type="button" class="btn btn-sm btn-danger fw-bold" data-bs-toggle="modal" data-bs-target="#newAdjustmentModal" onclick="document.getElementById('adj_printer_id').value='{{ $nr->printer_id }}'; document.getElementById('adj_counter_type').value='{{ $nr->counter_type }}';">
                                <i class="bi bi-tools me-1"></i> Offset Tanımla
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            Kayıtlı hiçbir negatif sayaç farkı bulunmuyor (Tüm okuma sıralamaları sağlıklı).
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. BÖLÜM: SAYAÇ DÜZELTMELERİ (KART DEĞİŞİMİ / SIFIRLAMA) -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-header bg-white border-bottom p-3">
            <h6 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                <i class="bi bi-sliders text-primary"></i>
                <span>Tanımlı Sayaç Düzeltmeleri (Offset Değerleri)</span>
            </h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-light text-secondary">
                    <tr>
                        <th class="ps-3 py-3">Yazıcı</th>
                        <th>Tür</th>
                        <th>Geçerlilik Tarihi</th>
                        <th>Açıklama / Neden</th>
                        <th>Offset (+ / -)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($adjustments as $adj)
                    <tr>
                        <td class="ps-3 fw-bold">{{ $adj->printer->location }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $adj->counter_type === 'bw' ? 'S/B' : 'Renkli' }}</span></td>
                        <td>{{ $adj->effective_from?->format('d.m.Y H:i') }}</td>
                        <td>{{ $adj->reason }}</td>
                        <td><span class="badge bg-primary font-monospace fs-6">+{{ number_format($adj->offset, 0, ',', '.') }}</span></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            Tanımlanmış herhangi bir sayaç düzeltmesi bulunmuyor.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- YENİ OFFSET TANIMLAMA MODALI -->
@if(auth()->user() && auth()->user()->canWritePrinterReadings())
<div class="modal fade" id="newAdjustmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="POST" action="{{ route('printers.readings.adjustments.store') }}">
                @csrf
                <div class="modal-header border-bottom pb-2">
                    <h5 class="modal-title fw-bold">Sayaç Düzeltmesi (Offset) Tanımla</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary mb-3">
                        Anakart değişimi veya fabrika sıfırlaması nedeniyle sayacı geriye düşen cihazlarda kümülatif hesabı düzeltmek için pozitif offset eklenir.
                    </p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Yazıcı Seçiniz *</label>
                        <select name="printer_id" id="adj_printer_id" class="form-select" required>
                            @foreach(\App\Models\Printer::orderBy('location')->get() as $p)
                                <option value="{{ $p->id }}">{{ $p->location }} ({{ $p->serial_no }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Sayaç Türü *</label>
                            <select name="counter_type" id="adj_counter_type" class="form-select" required>
                                <option value="bw">Siyah-Beyaz (S/B)</option>
                                <option value="color">Renkli</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Geçerlilik Tarihi *</label>
                            <input type="datetime-local" name="effective_from" class="form-control" value="{{ date('Y-m-d\TH:i') }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Offset Değeri (Eklenmesi Gereken Kopya Sayısı) *</label>
                        <input type="number" name="offset" class="form-control" placeholder="Örn: 150000" required>
                        <small class="text-muted">Önceki karttaki son sayaç değerini yazınız.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Değişim / Düzeltme Nedeni *</label>
                        <input type="text" name="reason" class="form-control" placeholder="Örn: Anakart değişti, yetkili servis müdahalesi" required>
                    </div>
                </div>
                <div class="modal-footer border-top pt-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Düzeltmeyi Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
