@extends('layouts.app')
@section('title', "Sayaç Girişi – " . \Carbon\Carbon::parse($selectedDate)->format('d.m.Y'))

@section('content')
<div class="container-fluid py-2">
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <div class="fw-semibold">{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-4 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
            <div class="fw-semibold">{{ session('error') }}</div>
        </div>
    @endif

    <!-- BAŞLIK VE TARİH SEÇİCİ -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('printers.index') }}" class="text-secondary text-decoration-none small d-inline-flex align-items-center gap-1">
                    <i class="bi bi-arrow-left"></i> Yazıcı Listesi
                </a>
                <span class="text-muted">&bull;</span>
                <span class="badge bg-primary-subtle text-primary fw-bold text-uppercase px-2.5 py-0.5 rounded-pill" style="font-size: 10px;">
                    GÜNLÜK & AYLIK SAYAÇ GİRİŞİ
                </span>
            </div>
            <h2 class="fw-black text-dark mb-1 tracking-tight" style="font-size: 1.65rem;">
                Sayaç Numaratör Girişi – {{ \Carbon\Carbon::parse($selectedDate)->format('d.m.Y') }}
            </h2>
            <p class="text-secondary small mb-0">
                Seçtiğiniz tarihe ait <strong>S/B ve Renkli</strong> sayaçları tek ekrandan kolayca girin. İlk numaratör seçilen tarihten önceki son kayıttan otomatik çekilir, net fark anlık hesaplanır.
            </p>
        </div>

        <!-- TARİH SEÇİM FORMU VE KISAYOLLAR -->
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('printers.reports.index', ['year' => $year]) }}" class="btn btn-outline-secondary btn-sm fw-semibold d-inline-flex align-items-center gap-1.5 rounded-3 shadow-sm bg-white" target="_blank" title="Raporları Görüntüle">
                <i class="bi bi-table text-primary"></i> Raporları Gör
            </a>

            <!-- Tarih Seçici -->
            <form method="GET" action="{{ route('printers.readings.entry') }}" class="d-flex align-items-center gap-2 m-0 bg-white p-2 rounded-4 border shadow-sm" id="periodForm">
                <label class="small text-secondary fw-bold text-nowrap ms-1">
                    <i class="bi bi-calendar3 text-primary me-1"></i>Okuma Tarihi:
                </label>
                <input type="date" name="date" class="form-control form-control-sm fw-bold border-0 bg-light" style="width: 140px;" value="{{ $selectedDate }}" onchange="this.form.submit()">
            </form>
        </div>
    </div>

    <!-- HIZLI TARİH KISAYOLLARI VE REHBER -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-1.5">
            <span class="small text-muted fw-bold me-1">Hızlı Seçim:</span>
            <a href="{{ route('printers.readings.entry', ['date' => date('Y-m-d')]) }}" class="btn btn-sm {{ $selectedDate === date('Y-m-d') ? 'btn-primary text-white' : 'btn-outline-secondary bg-white' }} rounded-pill px-3 py-1 font-monospace" style="font-size: 12px;">
                Bugün ({{ date('d.m') }})
            </a>
            <a href="{{ route('printers.readings.entry', ['date' => date('Y-m-d', strtotime('-1 day'))]) }}" class="btn btn-sm {{ $selectedDate === date('Y-m-d', strtotime('-1 day')) ? 'btn-primary text-white' : 'btn-outline-secondary bg-white' }} rounded-pill px-3 py-1 font-monospace" style="font-size: 12px;">
                Dün ({{ date('d.m', strtotime('-1 day')) }})
            </a>
            <a href="{{ route('printers.readings.entry', ['date' => date('Y-m-23')]) }}" class="btn btn-sm {{ $selectedDate === date('Y-m-23') ? 'btn-primary text-white' : 'btn-outline-secondary bg-white' }} rounded-pill px-3 py-1 font-monospace" style="font-size: 12px;">
                23 {{ $months[(int)date('n')] }} (Aylık Kesim)
            </a>
        </div>
        <div class="small text-muted">
            <i class="bi bi-info-circle text-primary me-1"></i>Eski tarihlere sayaç girdiğinizde geçmiş raporlar ve farklar otomatik güncellenir.
        </div>
    </div>

    <!-- SAYAÇ VE FARK REHBERİ -->
    <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%); border-left: 4px solid #3b82f6 !important;">
        <div class="card-body p-3">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <div class="d-flex align-items-start gap-2.5">
                        <div class="rounded-3 bg-primary text-white p-2 mt-0.5">
                            <i class="bi bi-calculator fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Sayaç & Kopya Hesaplama Rehberi</h6>
                            <p class="text-secondary small mb-0 leading-relaxed">
                                Formül: <strong>Net Kopya = Son Numaratör - İlk Numaratör</strong>.<br>
                                • <strong>İlk Numaratör:</strong> <code>{{ $selectedDate }}</code> tarihinden önceki en son kaydedilen sayaçtır (otomatik gelir).<br>
                                • <strong>Açılış Sayacı (İlk Kez Girilen Cihazlar):</strong> Daha önce sayaç kaydı yoksa açılış kutucuğu görünür (sıfır cihaz için <code>0</code>, devir makinesi ise sayaçtaki başlangıç değeri).
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-inline-flex flex-column align-items-lg-end">
                        <span class="badge bg-white text-primary border shadow-sm px-3 py-2 fw-bold mb-1" style="font-size: 13px;">
                            <i class="bi bi-calendar-check me-1"></i> Okuma Günü: {{ \Carbon\Carbon::parse($selectedDate)->format('d.m.Y') }}
                        </span>
                        <small class="text-muted">Kaydedilen veriler Günlük / Haftalık / Aylık ve Yıllık raporlara anında yansır.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- GİRİŞ FORMU -->
    <form method="POST" action="{{ route('printers.readings.batch') }}" id="batchReadingForm">
        @csrf
        <input type="hidden" name="date" value="{{ $selectedDate }}">
        <input type="hidden" name="year" value="{{ $year }}">
        <input type="hidden" name="month" value="{{ $month }}">

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="readingTable" style="font-size: 13px;">
                    <thead class="bg-light text-secondary border-bottom">
                        <tr>
                            <th class="ps-3 py-3" style="min-width: 240px; width: 22%;">Cihaz & Lokasyon</th>
                            <th style="min-width: 320px; width: 34%;">
                                <div class="d-flex align-items-center gap-1.5 text-dark fw-bold">
                                    <i class="bi bi-circle-fill text-secondary" style="font-size: 9px;"></i>
                                    SİYAH-BEYAZ (S/B) SAYAÇ
                                </div>
                                <small class="text-muted fw-normal" style="font-size: 11px;">[İlk Numaratör] ➔ [Son Numaratör] = [Net S/B Kopya]</small>
                            </th>
                            <th style="min-width: 320px; width: 34%;">
                                <div class="d-flex align-items-center gap-1.5 text-info fw-bold">
                                    <i class="bi bi-palette-fill" style="font-size: 12px;"></i>
                                    RENKLİ SAYAÇ
                                </div>
                                <small class="text-muted fw-normal" style="font-size: 11px;">[İlk Numaratör] ➔ [Son Numaratör] = [Net Renkli Kopya]</small>
                            </th>
                            <th class="text-center" style="min-width: 140px; width: 10%;">Cihaz Toplamı</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($printerItems as $index => $item)
                        @php
                            $printer = $item['printer'];
                            $bw = $item['bw'];
                            $color = $item['color'];
                            $bwKey = $bw['key'];
                            $colorKey = $color ? $color['key'] : null;
                            $hasColor = (bool)$printer->has_color;
                        @endphp
                        <tr class="printer-row" data-printer-id="{{ $printer->id }}">
                            <!-- 1. CİHAZ & LOKASYON -->
                            <td class="ps-3 py-3 align-top border-end">
                                <div class="d-flex flex-column gap-1">
                                    <a href="{{ route('printers.show', $printer) }}" target="_blank" class="fw-bold text-dark text-decoration-none fs-6 hover-primary">
                                        {{ $printer->location }}
                                    </a>
                                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                                        <span class="badge bg-light text-dark border">{{ $printer->model?->name ?: 'Model Tanımsız' }}</span>
                                        @if($hasColor)
                                            <span class="badge bg-info-subtle text-info border border-info-subtle fw-semibold">Renkli</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary fw-semibold">S/B Mono</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted font-monospace mt-1">
                                        <span>Seri: <strong class="text-dark">{{ $printer->serial_no }}</strong></span>
                                        @if($printer->ip_address)
                                            <span class="d-block text-secondary">IP: {{ $printer->ip_address }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- 2. SİYAH-BEYAZ (S/B) SAYAÇ GRUBU -->
                            <td class="py-3 align-top border-end bg-light-subtle">
                                <div class="p-2.5 rounded-3 bg-white border shadow-2xs">
                                    <div class="row g-2 align-items-center mb-2">
                                        <!-- İlk Numaratör -->
                                        <div class="col-5">
                                            <label class="form-label text-muted fw-semibold mb-1" style="font-size: 11px;">
                                                İlk Numaratör
                                            </label>
                                            @if($bw['initial'] !== null)
                                                <div class="font-monospace fw-bold text-dark fs-6 bg-light p-1.5 rounded border text-end" id="initial_display_{{ $bwKey }}" data-val="{{ $bw['initial'] }}">
                                                    {{ number_format($bw['initial'], 0, ',', '.') }}
                                                </div>
                                                <small class="text-success d-block mt-0.5" style="font-size: 10px;">
                                                    <i class="bi bi-check-circle"></i> Önceki sayaç
                                                </small>
                                            @else
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-warning-subtle text-warning-emphasis fw-bold px-1.5" style="font-size: 10px;" title="Geçmiş kayıt bulunamadığı için açılış sayacı giriniz">Açılış</span>
                                                    <input type="number" 
                                                           name="initials[{{ $bwKey }}]" 
                                                           id="initial_input_{{ $bwKey }}" 
                                                           class="form-control form-control-sm font-monospace initial-input text-end border-warning" 
                                                           value="0" 
                                                           placeholder="0"
                                                           data-key="{{ $bwKey }}">
                                                </div>
                                                <small class="text-warning-emphasis d-block mt-0.5" style="font-size: 10px;">
                                                    <i class="bi bi-info-circle"></i> Açılış / Kurulum sayacı
                                                </small>
                                            @endif
                                        </div>

                                        <div class="col-1 text-center text-muted fw-bold">➔</div>

                                        <!-- Son Numaratör -->
                                        <div class="col-6">
                                            <label class="form-label text-dark fw-bold mb-1" style="font-size: 11px;">
                                                Son Numaratör *
                                            </label>
                                            <input type="number" 
                                                   name="readings[{{ $bwKey }}]" 
                                                   id="input_{{ $bwKey }}"
                                                   class="form-control form-control-sm font-monospace fw-bold reading-input text-end {{ $bw['current'] !== null ? 'bg-light' : 'border-primary' }}"
                                                   style="font-size: 14px;"
                                                   value="{{ $bw['current'] }}"
                                                   data-key="{{ $bwKey }}"
                                                   data-counter-type="bw"
                                                   data-printer-id="{{ $printer->id }}"
                                                   placeholder="Son Sayaç Gir..."
                                                   tabindex="{{ ($index * 2) + 1 }}">
                                            @if($bw['existing'])
                                                <small class="text-muted d-block mt-0.5" style="font-size: 10px;">
                                                    Kaynak: <span class="badge bg-secondary-subtle text-secondary py-0 px-1">{{ strtoupper($bw['source']) }}</span>
                                                </small>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Kopya Sonucu ve Not -->
                                    <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                        <span class="small text-secondary fw-semibold">Net S/B Kopya:</span>
                                        <div id="diff_{{ $bwKey }}">
                                            @if($bw['copies'] !== null)
                                                @if($bw['copies'] < 0)
                                                    <span class="badge bg-danger-subtle text-danger fw-bold"><i class="bi bi-exclamation-triangle"></i> {{ number_format($bw['copies'], 0, ',', '.') }}</span>
                                                @else
                                                    <span class="badge bg-success-subtle text-success fw-bold font-monospace fs-6">+{{ number_format($bw['copies'], 0, ',', '.') }}</span>
                                                @endif
                                            @else
                                                <span class="badge bg-light text-muted">-</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <input type="text" name="notes[{{ $bwKey }}]" class="form-control form-control-sm" style="font-size: 11px;" value="{{ $bw['note'] }}" placeholder="Not ekle (örn: kart değişti, toner vs)...">
                                    </div>
                                </div>
                            </td>

                            <!-- 3. RENKLİ SAYAÇ GRUBU -->
                            <td class="py-3 align-top border-end">
                                @if($hasColor && $color)
                                <div class="p-2.5 rounded-3 bg-white border shadow-2xs">
                                    <div class="row g-2 align-items-center mb-2">
                                        <!-- İlk Numaratör -->
                                        <div class="col-5">
                                            <label class="form-label text-muted fw-semibold mb-1" style="font-size: 11px;">
                                                İlk Numaratör
                                            </label>
                                            @if($color['initial'] !== null)
                                                <div class="font-monospace fw-bold text-dark fs-6 bg-light p-1.5 rounded border text-end" id="initial_display_{{ $colorKey }}" data-val="{{ $color['initial'] }}">
                                                    {{ number_format($color['initial'], 0, ',', '.') }}
                                                </div>
                                                <small class="text-success d-block mt-0.5" style="font-size: 10px;">
                                                    <i class="bi bi-check-circle"></i> Önceki sayaç
                                                </small>
                                            @else
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-warning-subtle text-warning-emphasis fw-bold px-1.5" style="font-size: 10px;" title="Geçmiş kayıt bulunamadığı için açılış sayacı giriniz">Açılış</span>
                                                    <input type="number" 
                                                           name="initials[{{ $colorKey }}]" 
                                                           id="initial_input_{{ $colorKey }}" 
                                                           class="form-control form-control-sm font-monospace initial-input text-end border-warning" 
                                                           value="0" 
                                                           placeholder="0"
                                                           data-key="{{ $colorKey }}">
                                                </div>
                                                <small class="text-warning-emphasis d-block mt-0.5" style="font-size: 10px;">
                                                    <i class="bi bi-info-circle"></i> Açılış / Kurulum sayacı
                                                </small>
                                            @endif
                                        </div>

                                        <div class="col-1 text-center text-muted fw-bold">➔</div>

                                        <!-- Son Numaratör -->
                                        <div class="col-6">
                                            <label class="form-label text-dark fw-bold mb-1" style="font-size: 11px;">
                                                Son Numaratör *
                                            </label>
                                            <input type="number" 
                                                   name="readings[{{ $colorKey }}]" 
                                                   id="input_{{ $colorKey }}"
                                                   class="form-control form-control-sm font-monospace fw-bold reading-input text-end {{ $color['current'] !== null ? 'bg-light' : 'border-info' }}"
                                                   style="font-size: 14px;"
                                                   value="{{ $color['current'] }}"
                                                   data-key="{{ $colorKey }}"
                                                   data-counter-type="color"
                                                   data-printer-id="{{ $printer->id }}"
                                                   placeholder="Son Sayaç Gir..."
                                                   tabindex="{{ ($index * 2) + 2 }}">
                                            @if($color['existing'])
                                                <small class="text-muted d-block mt-0.5" style="font-size: 10px;">
                                                    Kaynak: <span class="badge bg-secondary-subtle text-secondary py-0 px-1">{{ strtoupper($color['source']) }}</span>
                                                </small>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Kopya Sonucu ve Not -->
                                    <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                        <span class="small text-secondary fw-semibold">Net Renkli Kopya:</span>
                                        <div id="diff_{{ $colorKey }}">
                                            @if($color['copies'] !== null)
                                                @if($color['copies'] < 0)
                                                    <span class="badge bg-danger-subtle text-danger fw-bold"><i class="bi bi-exclamation-triangle"></i> {{ number_format($color['copies'], 0, ',', '.') }}</span>
                                                @else
                                                    <span class="badge bg-info-subtle text-info fw-bold font-monospace fs-6">+{{ number_format($color['copies'], 0, ',', '.') }}</span>
                                                @endif
                                            @else
                                                <span class="badge bg-light text-muted">-</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <input type="text" name="notes[{{ $colorKey }}]" class="form-control form-control-sm" style="font-size: 11px;" value="{{ $color['note'] }}" placeholder="Not ekle (örn: renkli kalibrasyon)...">
                                    </div>
                                </div>
                                @else
                                <div class="h-100 d-flex flex-column align-items-center justify-content-center p-3 rounded-3 bg-light text-muted">
                                    <i class="bi bi-dash-circle fs-4 opacity-50 mb-1"></i>
                                    <span class="small fw-semibold">Renkli Baskı Özelliği Yok</span>
                                    <small style="font-size: 10.5px;">(Yalnızca S/B sayaç tutulur)</small>
                                </div>
                                @endif
                            </td>

                            <!-- 4. CİHAZ TOPLAM KOPYASI -->
                            <td class="text-center align-middle py-3 pe-3">
                                <div class="p-2 rounded-3 bg-light border">
                                    <span class="text-uppercase fw-bold text-secondary d-block mb-1" style="font-size: 10px;">Toplam Kopya</span>
                                    <div class="fs-5 fw-black text-primary font-monospace" id="dev_total_{{ $printer->id }}">
                                        @php
                                            $tot = null;
                                            if ($bw['copies'] !== null || ($color && $color['copies'] !== null)) {
                                                $tot = ($bw['copies'] ?? 0) + ($color['copies'] ?? 0);
                                            }
                                        @endphp
                                        @if($tot !== null)
                                            {{ number_format($tot, 0, ',', '.') }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </div>
                                    <small class="text-muted" style="font-size: 10px;">S/B + Renkli</small>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="bi bi-printer fs-1 text-secondary opacity-50 d-block mb-2"></i>
                                Sistemde kayıtlı aktif yazıcı bulunmamaktadır.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <!-- SAYFA ALTI CANLI ÖZET VE KAYDET BAR -->
            <div class="card-footer bg-white border-top p-3.5 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2 px-3 py-1.5 rounded-3 bg-light border">
                        <span class="small text-secondary fw-semibold">Toplam S/B Kopya:</span>
                        <span class="fw-bold text-dark font-monospace" id="grandBwCopies">0</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 px-3 py-1.5 rounded-3 bg-light border">
                        <span class="small text-secondary fw-semibold">Toplam Renkli Kopya:</span>
                        <span class="fw-bold text-info font-monospace" id="grandColorCopies">0</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 px-3 py-1.5 rounded-3 bg-primary bg-opacity-10 border border-primary border-opacity-25">
                        <span class="small text-primary fw-bold">Dönem Genel Toplam:</span>
                        <span class="fw-black text-primary font-monospace fs-6" id="grandTotalCopies">0</span>
                    </div>
                </div>

                @if(auth()->user() && auth()->user()->canWritePrinterReadings())
                <div class="d-flex align-items-center gap-2">
                    <button type="reset" class="btn btn-outline-secondary btn-sm px-3 rounded-3">Geri Al</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4 py-2.5 rounded-3 shadow-sm d-inline-flex align-items-center gap-2" style="background: linear-gradient(135deg, #0284c7, #2563eb) !important; border: 0 !important;">
                        <i class="bi bi-check2-circle fs-5"></i> Tüm Sayaçları ve Açılışları Kaydet
                    </button>
                </div>
                @endif
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function getInitialValue(key) {
        // Önce elle girilebilir açılış inputu var mı kontrol et
        const initialInput = document.getElementById('initial_input_' + key);
        if (initialInput && initialInput.value !== '') {
            return parseInt(initialInput.value, 10);
        }

        // Yoksa statik devir span'ı kontrol et
        const initialDisplay = document.getElementById('initial_display_' + key);
        if (initialDisplay && initialDisplay.dataset.val !== '') {
            return parseInt(initialDisplay.dataset.val, 10);
        }

        return null;
    }

    function calculateDiffForKey(key) {
        const input = document.getElementById('input_' + key);
        const diffEl = document.getElementById('diff_' + key);
        if (!input || !diffEl) return null;

        const initialVal = getInitialValue(key);
        const currentVal = input.value !== '' ? parseInt(input.value, 10) : null;

        if (initialVal === null) {
            diffEl.innerHTML = '<span class="badge bg-warning-subtle text-warning-emphasis">Açılış Giriniz</span>';
            return null;
        }

        if (currentVal === null || isNaN(currentVal)) {
            diffEl.innerHTML = '<span class="text-muted">-</span>';
            return null;
        }

        const diff = currentVal - initialVal;
        if (diff < 0) {
            diffEl.innerHTML = '<span class="badge bg-danger-subtle text-danger fw-bold"><i class="bi bi-exclamation-triangle"></i> ' + diff.toLocaleString('tr-TR') + ' (Hata!)</span>';
        } else if (diff === 0) {
            diffEl.innerHTML = '<span class="badge bg-light text-muted font-monospace">0 (Kullanılmadı)</span>';
        } else {
            const isColor = input.dataset.counterType === 'color';
            const badgeClass = isColor ? 'bg-info-subtle text-info' : 'bg-success-subtle text-success';
            diffEl.innerHTML = '<span class="badge ' + badgeClass + ' fw-bold font-monospace fs-6">+' + diff.toLocaleString('tr-TR') + '</span>';
        }

        return diff;
    }

    function updateAllCalculations() {
        let grandBw = 0;
        let grandColor = 0;

        document.querySelectorAll('.printer-row').forEach(function(row) {
            const printerId = row.dataset.printerId;
            const bwKey = printerId + '_bw';
            const colorKey = printerId + '_color';

            const bwDiff = calculateDiffForKey(bwKey);
            const colorDiff = calculateDiffForKey(colorKey);

            // Cihaz Toplamı
            const devTotalEl = document.getElementById('dev_total_' + printerId);
            if (devTotalEl) {
                let devTotal = 0;
                let hasAny = false;
                if (bwDiff !== null && !isNaN(bwDiff)) {
                    devTotal += (bwDiff >= 0 ? bwDiff : 0);
                    hasAny = true;
                    if (bwDiff > 0) grandBw += bwDiff;
                }
                if (colorDiff !== null && !isNaN(colorDiff)) {
                    devTotal += (colorDiff >= 0 ? colorDiff : 0);
                    hasAny = true;
                    if (colorDiff > 0) grandColor += colorDiff;
                }

                if (hasAny) {
                    devTotalEl.textContent = devTotal.toLocaleString('tr-TR');
                    devTotalEl.classList.remove('text-muted');
                    devTotalEl.classList.add('text-primary');
                } else {
                    devTotalEl.innerHTML = '<span class="text-muted">-</span>';
                }
            }
        });

        // Genel Toplamlar
        const grandBwEl = document.getElementById('grandBwCopies');
        const grandColorEl = document.getElementById('grandColorCopies');
        const grandTotalEl = document.getElementById('grandTotalCopies');

        if (grandBwEl) grandBwEl.textContent = grandBw.toLocaleString('tr-TR');
        if (grandColorEl) grandColorEl.textContent = grandColor.toLocaleString('tr-TR');
        if (grandTotalEl) grandTotalEl.textContent = (grandBw + grandColor).toLocaleString('tr-TR');
    }

    // Input dinleyicileri
    document.querySelectorAll('.reading-input, .initial-input').forEach(function(el) {
        el.addEventListener('input', updateAllCalculations);
        el.addEventListener('change', updateAllCalculations);
    });

    // Sayfa açılışında ilk hesaplamayı yap
    updateAllCalculations();
});
</script>
@endsection
