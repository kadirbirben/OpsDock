@extends('layouts.app')
@section('title', 'Yazıcı Sayaç Raporları - ' . ($periodType === 'yearly' ? $year : ($periodType === 'target' ? "{$year} %30 Hedef Analizi" : ($periodType === 'yoy' ? "{$prevYear} vs {$year} Kıyaslama" : 'Dönem Raporu'))))

@section('content')
<div class="container-fluid py-2">
    @php
        $isTarget = ($periodType === 'target');
        $isYoY = ($periodType === 'yoy');
        $isYearly = ($periodType === 'yearly');

        if ($isTarget) {
            $grandTotal = $report['totals']['total'] ?? 0;
            $bwTotal = $report['totals']['bw'] ?? 0;
            $colorTotal = $report['totals']['color'] ?? 0;
            $bwPercent = $grandTotal > 0 ? round(($bwTotal / $grandTotal) * 100, 1) : 0;
            $colorPercent = $grandTotal > 0 ? round(($colorTotal / $grandTotal) * 100, 1) : 0;
            $topPrinter = null;
            $topPrinterTotal = 0;
        } elseif ($isYoY) {
            $grandTotal = $report['totals']['curr_total'] ?? 0;
            $bwTotal = $report['totals']['curr_bw'] ?? 0;
            $colorTotal = $report['totals']['curr_color'] ?? 0;
            $bwPercent = $grandTotal > 0 ? round(($bwTotal / $grandTotal) * 100, 1) : 0;
            $colorPercent = $grandTotal > 0 ? round(($colorTotal / $grandTotal) * 100, 1) : 0;
            $topPrinter = null;
            $topPrinterTotal = 0;
        } else {
            $grandTotal = $isYearly ? ($report['year_grand_total'] ?? 0) : ($report['grand_total'] ?? 0);
            $bwTotal = $isYearly ? ($report['year_bw_total'] ?? 0) : ($report['total_bw'] ?? 0);
            $colorTotal = $isYearly ? ($report['year_color_total'] ?? 0) : ($report['total_color'] ?? 0);
            $bwPercent = $grandTotal > 0 ? round(($bwTotal / $grandTotal) * 100, 1) : 0;
            $colorPercent = $grandTotal > 0 ? round(($colorTotal / $grandTotal) * 100, 1) : 0;
            $topPrinter = $report['top_printer'] ?? null;
            $topPrinterTotal = $topPrinter ? ($isYearly ? ($topPrinter['year_total'] ?? 0) : ($topPrinter['total_copies'] ?? 0)) : 0;
        }
    @endphp

    <!-- ÜST BAŞLIK VE AKSİYON ÇUBUĞU -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary fw-bold text-uppercase px-2.5 py-1 rounded-pill" style="font-size: 10px; letter-spacing: 0.8px;">
                    OpsDock &bull; YAZICI SAYAÇ TAKİP
                </span>
                <span class="badge bg-info-subtle text-info fw-bold px-2.5 py-1 rounded-pill" style="font-size: 10px;">
                    YÖNETİM RAPORLAMA MERKEZİ
                </span>
            </div>
            <h2 class="fw-black text-dark mb-1 tracking-tight" style="font-size: 1.65rem;">Yıllık & Aylık Sayaç Raporları</h2>
            <p class="text-secondary small mb-0">Tersane genelindeki tüm cihazların günlük, haftalık, aylık ve yıllık kopya kullanım matrisi ve yönetim analizleri.</p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Excel İndir -->
            <a href="{{ route('printers.reports.export-excel', request()->all()) }}" class="btn btn-success fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 shadow-sm" style="background: linear-gradient(135deg, #059669, #10b981) !important; border: 0 !important;">
                <i class="bi bi-file-earmark-excel-fill fs-6"></i>
                <span>Excel İndir (.xlsx)</span>
            </a>

            <!-- Yazdır / PDF -->
            <a href="{{ route('printers.reports.export-pdf', request()->all()) }}" target="_blank" class="btn btn-white bg-white border text-secondary fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 shadow-sm">
                <i class="bi bi-printer-fill text-danger fs-6"></i>
                <span>Yazdır / PDF Raporu</span>
            </a>

            @if(auth()->user() && auth()->user()->canWritePrinterReadings())
                <!-- Canlı SNMP Oku & Raporla -->
                <form method="POST" action="{{ route('printers.reports.poll-live') }}" class="d-inline m-0" onsubmit="this.querySelector('button').disabled = true; this.querySelector('.poll-btn-text').textContent = 'Okunuyor...';">
                    @csrf
                    <input type="hidden" name="period_type" value="{{ $periodType }}">
                    <input type="hidden" name="year" value="{{ $year }}">
                    <input type="hidden" name="prev_year" value="{{ $prevYear }}">
                    <input type="hidden" name="start_date" value="{{ $startDate }}">
                    <input type="hidden" name="end_date" value="{{ $endDate }}">
                    <button type="submit" class="btn btn-primary fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 shadow-sm" title="Ağdaki tüm aktif yazıcıları anında sorgula ve güncel sayaçları kaydet">
                        <i class="bi bi-lightning-charge-fill text-warning fs-6"></i>
                        <span class="poll-btn-text">Şimdi Oku & Raporla</span>
                    </button>
                </form>

                @if($isYearly)
                    <!-- Matris Düzenle (Geçmiş & Manuel) -->
                    <button type="button" id="toggleMatrixEditBtn" class="btn btn-warning text-dark fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 shadow-sm" onclick="toggleMatrixEditMode()">
                        <i class="bi bi-pencil-square fs-6"></i>
                        <span id="toggleMatrixEditBtnText">Matrisi Düzenle (Geçmiş & Manuel)</span>
                    </button>
                @endif
            @endif

            <!-- Ana Havuz -->
            <a href="{{ route('printers.index') }}" class="btn btn-white bg-white border text-secondary fw-bold btn-sm d-inline-flex align-items-center gap-1.5 px-3 py-2 rounded-3 shadow-sm">
                <i class="bi bi-arrow-left"></i>
                <span>Cihaz Havuzu</span>
            </a>
        </div>
    </div>

    <!-- DÖNEM TÜRÜ SEÇİCİ VE DİNAMİK FİLTRE ÇUBUĞU -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white">
        <div class="card-body p-3">
            <div class="row align-items-center g-3">
                <!-- Sol: 4 Ana Dönem Sekmesi -->
                <div class="col-xl-7 col-lg-12">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="{{ route('printers.reports.index', ['period_type' => 'yearly', 'year' => $year]) }}" 
                           class="btn btn-sm {{ $periodType === 'yearly' ? 'btn-primary text-white shadow-sm' : 'btn-light text-secondary border' }} fw-bold rounded-3 px-3 py-2">
                            <i class="bi bi-calendar3 me-1.5"></i> Yıllık Matris (12 Ay)
                        </a>
                        <a href="{{ route('printers.reports.index', ['period_type' => 'target', 'year' => $year]) }}" 
                           class="btn btn-sm {{ $periodType === 'target' ? 'btn-primary text-white shadow-sm' : 'btn-light text-secondary border' }} fw-bold rounded-3 px-3 py-2">
                            <i class="bi bi-bullseye me-1.5 text-warning"></i> %30 Hedef Analizi
                        </a>
                        <a href="{{ route('printers.reports.index', ['period_type' => 'yoy', 'year' => $year, 'prev_year' => $prevYear]) }}" 
                           class="btn btn-sm {{ $periodType === 'yoy' ? 'btn-primary text-white shadow-sm' : 'btn-light text-secondary border' }} fw-bold rounded-3 px-3 py-2">
                            <i class="bi bi-bar-chart-steps me-1.5 text-warning"></i> Yıllık Kıyaslama (YoY)
                        </a>
                        <a href="{{ route('printers.reports.index', ['period_type' => 'custom', 'start_date' => $startDate, 'end_date' => $endDate]) }}" 
                           class="btn btn-sm {{ $periodType === 'custom' ? 'btn-primary text-white shadow-sm' : 'btn-light text-secondary border' }} fw-bold rounded-3 px-3 py-2">
                            <i class="bi bi-sliders me-1.5"></i> Özel Tarih Aralığı
                        </a>
                    </div>
                </div>

                <!-- Sağ: Seçili Döneme Göre Dinamik Form Kontrolleri -->
                <div class="col-xl-5 col-lg-12 text-xl-end">
                    <form method="GET" action="{{ route('printers.reports.index') }}" class="d-inline-flex flex-wrap align-items-center gap-2 m-0 justify-content-xl-end">
                        <input type="hidden" name="period_type" value="{{ $periodType }}">

                        @if($periodType === 'target')
                            <label for="year" class="small fw-bold text-secondary text-nowrap">Dönem Yılı:</label>
                            <select name="year" id="year" class="form-select form-select-sm fw-bold border-secondary-subtle rounded-3" style="width: 120px;" onchange="this.form.submit()">
                                @foreach($availableYears as $y)
                                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }} Yılı</option>
                                @endforeach
                            </select>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 small fw-bold">Hedef: ≤ %30 Renkli</span>
                        @elseif($periodType === 'yoy')
                            <label for="year" class="small fw-bold text-secondary text-nowrap">Cari Yıl:</label>
                            <select name="year" id="year" class="form-select form-select-sm fw-bold border-secondary-subtle rounded-3" style="width: 120px;" onchange="this.form.submit()">
                                @foreach($availableYears as $y)
                                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }} Yılı</option>
                                @endforeach
                            </select>

                            <span class="text-muted fw-bold">vs</span>

                            <label for="prev_year" class="small fw-bold text-secondary text-nowrap">Kıyaslanan Yıl:</label>
                            <select name="prev_year" id="prev_year" class="form-select form-select-sm fw-bold border-secondary-subtle rounded-3" style="width: 120px;" onchange="this.form.submit()">
                                @foreach($availableYears as $y)
                                    <option value="{{ $y }}" {{ $prevYear == $y ? 'selected' : '' }}>{{ $y }} Yılı</option>
                                @endforeach
                            </select>
                        @elseif($periodType === 'yearly')
                            <label for="year" class="small fw-bold text-secondary text-nowrap">Dönem Yılı:</label>
                            <select name="year" id="year" class="form-select form-select-sm fw-bold border-secondary-subtle rounded-3" style="width: 125px;" onchange="this.form.submit()">
                                @foreach($availableYears as $y)
                                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }} Yılı</option>
                                @endforeach
                            </select>
                        @else
                            <label class="small fw-bold text-secondary text-nowrap">Tarih Aralığı:</label>
                            <input type="date" name="start_date" class="form-control form-control-sm border-secondary-subtle rounded-3" style="width: 135px;" value="{{ $startDate ?: date('Y-m-01') }}" required>
                            <span class="text-muted">&ndash;</span>
                            <input type="date" name="end_date" class="form-control form-control-sm border-secondary-subtle rounded-3" style="width: 135px;" value="{{ $endDate ?: date('Y-m-d') }}" required>
                            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-bold d-inline-flex align-items-center gap-1">
                                <i class="bi bi-filter"></i> Filtrele
                            </button>
                        @endif
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI ÖZET KARTLARI -->
    <div class="row g-3 mb-4">
        <!-- Toplam Kopya -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3" style="background: linear-gradient(135deg, #1e3a8a, #3b82f6); color: white;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small text-white-50 fw-semibold text-uppercase tracking-wider">
                        {{ $isTarget ? "Yıllık Toplam Baskı" : ($isYoY ? "Cari Yıl Toplam Kopya" : ($isYearly ? "Yıllık Toplam Kopya" : "Dönem Toplam Kopya")) }}
                    </span>
                    <span class="badge bg-white bg-opacity-20 text-white rounded-pill px-2.5 py-1 small">
                        {{ $isTarget ? ($year . ' Yılı') : ($isYoY ? ($prevYear . ' vs ' . $year) : ($isYearly ? $year : ($report['days_count'] ?? 1) . ' Gün')) }}
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-1">
                    <h3 class="fw-black mb-0" style="font-size: 1.85rem;">{{ number_format($grandTotal, 0, ',', '.') }}</h3>
                    <span class="small text-white-50">baskı</span>
                </div>
                <div class="small text-white-50 d-flex align-items-center gap-1 mt-auto">
                    @if($isTarget)
                        <i class="bi bi-bullseye text-warning"></i>
                        <span>Azami Renkli Tavanı: <strong>{{ number_format($report['totals']['target_color_copies'], 0, ',', '.') }}</strong> sayfa</span>
                    @elseif($isYoY)
                        @php $cDiff = $report['totals']['diff_copies']; @endphp
                        <i class="bi {{ $cDiff <= 0 ? 'bi-arrow-down-circle-fill text-success' : 'bi-arrow-up-circle-fill text-warning' }}"></i>
                        <span>Önceki Yıla Göre: <strong>{{ ($cDiff >= 0 ? '+' : '') . number_format($cDiff, 0, ',', '.') }}</strong> ({{ ($report['totals']['diff_pct'] >= 0 ? '+' : '') . $report['totals']['diff_pct'] }}%)</span>
                    @else
                        <i class="bi bi-graph-up-arrow"></i>
                        <span>Tersane geneli tüm cihazlar</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Siyah-Beyaz -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small text-secondary fw-semibold text-uppercase tracking-wider">Siyah - Beyaz (S/B)</span>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-0.5" style="font-size: 11px;">%{{ $bwPercent }} Pay</span>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-1">
                    <h3 class="fw-black text-dark mb-0" style="font-size: 1.85rem;">{{ number_format($bwTotal, 0, ',', '.') }}</h3>
                    <span class="small text-secondary">sayfa</span>
                </div>
                @if($isTarget)
                    <div class="small text-muted mt-auto">
                        <i class="bi bi-check-circle-fill text-success me-1"></i>
                        <span>Hedeflenen en az %70 pay</span>
                    </div>
                @elseif($isYoY)
                    <div class="small text-muted mt-auto">
                        <span>{{ $prevYear }}: {{ number_format($report['totals']['prev_bw'], 0, ',', '.') }} sayfa</span>
                    </div>
                @else
                    <div class="progress rounded-pill bg-light mt-2" style="height: 6px;">
                        <div class="progress-bar bg-dark" style="width: {{ $bwPercent }}%;"></div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Renkli -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small text-secondary fw-semibold text-uppercase tracking-wider">Renkli Baskı</span>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-0.5" style="font-size: 11px;">%{{ $colorPercent }} Pay</span>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-1">
                    <h3 class="fw-black text-primary mb-0" style="font-size: 1.85rem;">{{ number_format($colorTotal, 0, ',', '.') }}</h3>
                    <span class="small text-secondary">sayfa</span>
                </div>
                @if($isTarget)
                    @php $rDev = $report['totals']['ratio_deviation']; @endphp
                    <div class="small fw-semibold mt-auto {{ $rDev <= 0 ? 'text-success' : 'text-danger' }}">
                        <i class="bi {{ $rDev <= 0 ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }}"></i>
                        <span>Hedef Sapması: {{ ($rDev >= 0 ? '+' : '') . $rDev }} puan (Hedef: ≤ %{{ $report['target_color_ratio'] }})</span>
                    </div>
                @elseif($isYoY)
                    @php $rDiff = $report['totals']['diff_color_ratio']; @endphp
                    <div class="small fw-semibold mt-auto {{ $rDiff <= 0 ? 'text-success' : 'text-danger' }}">
                        <i class="bi {{ $rDiff <= 0 ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }}"></i>
                        <span>YoY: {{ ($rDiff > 0 ? '+' : '') . $rDiff }} puan ({{ $prevYear }}: %{{ $report['totals']['prev_color_ratio'] }})</span>
                    </div>
                @else
                    <div class="progress rounded-pill bg-light mt-2" style="height: 6px;">
                        <div class="progress-bar bg-primary" style="width: {{ $colorPercent }}%;"></div>
                    </div>
                @endif
            </div>
        </div>

        <!-- En Yoğun Cihaz / Hedef Uyumu -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 p-3 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small text-secondary fw-semibold text-uppercase tracking-wider">
                        @if($isTarget)
                            Kurumsal Hedef Uyumu
                        @elseif($isYoY)
                            Kıyaslanan Yıl ({{ $prevYear }})
                        @else
                            {{ $isYearly ? 'En Çok Baskı Alan' : 'Lider Cihaz / Ort.' }}
                        @endif
                    </span>
                    @if($isTarget)
                        <span class="badge {{ $report['totals']['is_compliant'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} rounded-pill px-2 py-0.5" style="font-size: 11px;">
                            {{ $report['totals']['is_compliant'] ? 'Hedefe Uyumlu' : 'Hedef Aşımı' }}
                        </span>
                    @elseif($isYoY)
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-0.5" style="font-size: 11px;">
                            {{ $prevYear }} Bazı
                        </span>
                    @elseif(!$isYearly && isset($report['daily_avg_total']))
                        <span class="badge bg-info-subtle text-info rounded-pill px-2 py-0.5" style="font-size: 11px;">
                            {{ number_format($report['daily_avg_total'], 1, ',', '.') }} / gün
                        </span>
                    @else
                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-0.5" style="font-size: 11px;">Lider Cihaz</span>
                    @endif
                </div>
                @if($isTarget)
                    @php $cDev = $report['totals']['copy_deviation']; @endphp
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <h3 class="fw-black {{ $cDev <= 0 ? 'text-success' : 'text-danger' }} mb-0" style="font-size: 1.85rem;">
                            {{ ($cDev >= 0 ? '+' : '') . number_format($cDev, 0, ',', '.') }}
                        </h3>
                        <span class="small text-secondary">sayfa sapma</span>
                    </div>
                    <div class="small text-muted mt-auto">
                        <i class="bi bi-calendar-check text-success me-1"></i>
                        <span>Uyumlu Ay: <strong>{{ $report['totals']['compliant_months'] }} / {{ $report['totals']['active_months'] }} Ay</strong></span>
                    </div>
                @elseif($isYoY)
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <h3 class="fw-black text-dark mb-0" style="font-size: 1.85rem;">{{ number_format($report['totals']['prev_total'], 0, ',', '.') }}</h3>
                        <span class="small text-secondary">baskı</span>
                    </div>
                    <div class="small text-muted mt-auto">
                        <i class="bi bi-award-fill text-warning me-1"></i>
                        <span>En İyi Optimizasyon: <strong>{{ $report['best_saving_month'] ?? '-' }}</strong> ({{ $report['max_saving_diff'] }} puan)</span>
                    </div>
                @elseif($topPrinter && $topPrinterTotal > 0)
                    <div class="fw-bold text-dark text-truncate" title="{{ $topPrinter['printer']->location }}">
                        {{ $topPrinter['printer']->location }}
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span class="h4 fw-black text-warning-emphasis mb-0">{{ number_format($topPrinterTotal, 0, ',', '.') }}</span>
                        <span class="small text-secondary">kopya</span>
                    </div>
                    <div class="small text-muted text-truncate">{{ $topPrinter['printer']->model?->name }} &bull; {{ $topPrinter['printer']->serial_no }}</div>
                @else
                    <div class="text-secondary small mt-1">Bu dönem için kayıtlı baskı bulunamadı.</div>
                @endif
            </div>
        </div>
    </div>

    <!-- 1. GÖRÜNÜM: %30 HEDEF ANALİZİ VEYA YILLIK KIYASLAMA (YoY) VEYA YILLIK MATRİS -->
    @if($isTarget)
        <!-- GÖRÜNÜM: %30 KURUMSAL HEDEF & KPI ANALİZİ -->

        <!-- CHART KARTI (Slate-900 / Koyu Tema - Aylık Renkli Oranı vs. %30 Hedef Çizgisi) -->
        <div class="card border-0 shadow-lg rounded-4 mb-4 text-white overflow-hidden" style="background: #111827; border: 1px solid #1f2937 !important;">
            <div class="card-header border-0 py-3.5 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="background: #111827;">
                <div>
                    <h5 class="fw-bold text-white mb-1 tracking-tight" style="font-size: 1.2rem;">
                        Monthly Color Printing Ratio vs. 30% Corporate Target Line
                    </h5>
                    <div class="small" style="color: #9ca3af;">
                        {{ $year }} Yılı Aylık Renkli Baskı Oranları ve Kurumsal %30 Tavan Hedefi Takibi
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-block rounded-1" style="width: 14px; height: 14px; background-color: #10b981;"></span>
                        <span class="small fw-semibold" style="color: #cbd5e1;">Hedefe Uyumlu (≤ %30)</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-block rounded-1" style="width: 14px; height: 14px; background-color: #f59e0b;"></span>
                        <span class="small fw-semibold" style="color: #cbd5e1;">Hedef Aşımı (> %30)</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-block border-bottom border-danger border-2" style="width: 18px; border-style: dashed !important;"></span>
                        <span class="small fw-semibold text-danger">%30 Hedef Tavanı</span>
                    </div>
                </div>
            </div>
            <div class="card-body px-4 pb-4 pt-1">
                <div style="height: 320px; position: relative;">
                    <canvas id="targetComparisonChart"></canvas>
                </div>
            </div>
        </div>

        <!-- AÇIKLAYICI YÖNETİM & DENETÇİ DEĞERLENDİRME NOTU -->
        <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #f0fdf4 0%, #eff6ff 100%); border-left: 5px solid #059669 !important;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-success text-white fw-bold px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                            BÜTÇE & OPTİMİZASYON YÖNETİM RAPORU
                        </span>
                        <h6 class="fw-bold text-dark mb-0">🎯 Kurumsal Renkli Baskı Hedefi (%30 Tavan) ve Gerçekleşme Değerlendirmesi</h6>
                    </div>
                    <span class="badge bg-white text-secondary border px-2.5 py-1 rounded-pill small">
                        Dönem: {{ $year }} Yılı
                    </span>
                </div>
                <p class="text-dark mb-0 fw-medium" style="font-size: 13.5px; line-height: 1.6;">
                    {{ $report['summary_text'] }}
                </p>
            </div>
        </div>

        <!-- TABLO 1: AYLIK HEDEF GERÇEKLEŞME VE SAPMA MATRİSİ -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white border-0 py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-black text-dark mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-calendar-check text-primary"></i>
                        <span>1. Aylık Hedef Gerçekleşme ve Sapma Matrisi (12 Ay)</span>
                    </h6>
                    <div class="small text-secondary">Aylar bazında S/B ve Renkli adetler, %30 hedef tavan toleransı ve net sayfa/puan sapmaları</div>
                </div>
                <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill small">12 Ay Hedef Takibi</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap" style="font-size: 12.5px;">
                    <thead class="table-light border-bottom border-top text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                        <tr>
                            <th class="ps-4 align-middle bg-light text-dark fw-bold" style="width: 130px;">Ay</th>
                            <th class="text-end bg-secondary-subtle text-dark fw-bold" style="width: 100px;">S/B Baskı</th>
                            <th class="text-end bg-primary-subtle text-primary fw-bold" style="width: 100px;">Renkli Baskı</th>
                            <th class="text-end bg-light text-dark fw-bold" style="width: 110px;">Toplam Baskı</th>
                            <th class="text-end bg-warning-subtle text-dark fw-bold" style="width: 100px;">Renkli Oranı (%)</th>
                            <th class="text-end bg-light text-dark fw-bold" style="width: 115px;">Hedef Tavan (%{{ $report['target_color_ratio'] }})</th>
                            <th class="text-end bg-light text-dark fw-bold" style="width: 110px;">Sayfa Sapması</th>
                            <th class="text-end bg-light text-dark fw-bold" style="width: 105px;">Puan Sapması</th>
                            <th class="text-center pe-4 bg-light text-dark fw-bold" style="width: 120px;">Uyum Durumu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['months'] as $m)
                            @php
                                $cDev = $m['copy_deviation'];
                                $rDev = $m['ratio_deviation'];
                            @endphp
                            <tr class="{{ $loop->even ? 'bg-light bg-opacity-25' : '' }}">
                                <td class="ps-4 fw-bold text-dark">{{ $m['name'] }}</td>
                                <td class="text-end font-monospace text-secondary">{{ number_format($m['bw'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace text-primary fw-semibold">{{ number_format($m['color'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace fw-bold text-dark">{{ number_format($m['total'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace fw-bold {{ $m['total'] > 0 ? ($m['is_compliant'] ? 'text-success' : 'text-danger') : 'text-muted' }}">
                                    {{ $m['total'] > 0 ? ('%' . number_format($m['color_ratio'], 1)) : '-' }}
                                </td>
                                <td class="text-end font-monospace text-muted">
                                    {{ $m['total'] > 0 ? number_format($m['target_color_copies'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="text-end font-monospace fw-bold {{ $m['total'] > 0 ? ($cDev <= 0 ? 'text-success' : 'text-danger') : 'text-muted' }}">
                                    @if($m['total'] > 0)
                                        {{ ($cDev >= 0 ? '+' : '') . number_format($cDev, 0, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-end font-monospace {{ $m['total'] > 0 ? ($rDev <= 0 ? 'text-success' : 'text-danger') : 'text-muted' }}">
                                    @if($m['total'] > 0)
                                        {{ ($rDev >= 0 ? '+' : '') . number_format($rDev, 1) }} puan
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="text-center pe-4">
                                    @if($m['total'] == 0)
                                        <span class="badge bg-light text-muted border">Kayıt Yok</span>
                                    @elseif($m['is_compliant'])
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                            <i class="bi bi-check-circle me-1"></i> Uyumlu
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1">
                                            <i class="bi bi-exclamation-triangle me-1"></i> Hedef Aşımı
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-dark text-white fw-bold">
                        <tr>
                            <td class="ps-4">GENEL TOPLAM</td>
                            <td class="text-end font-monospace">{{ number_format($report['totals']['bw'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace text-warning">{{ number_format($report['totals']['color'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace">{{ number_format($report['totals']['total'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace text-warning">%{{ number_format($report['totals']['color_ratio'], 1) }}</td>
                            <td class="text-end font-monospace">{{ number_format($report['totals']['target_color_copies'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace {{ $report['totals']['copy_deviation'] <= 0 ? 'text-success' : 'text-danger' }}">
                                {{ ($report['totals']['copy_deviation'] >= 0 ? '+' : '') . number_format($report['totals']['copy_deviation'], 0, ',', '.') }}
                            </td>
                            <td class="text-end font-monospace">
                                {{ ($report['totals']['ratio_deviation'] >= 0 ? '+' : '') . number_format($report['totals']['ratio_deviation'], 1) }} puan
                            </td>
                            <td class="text-center pe-4">
                                <span class="badge {{ $report['totals']['is_compliant'] ? 'bg-success' : 'bg-danger' }} text-white px-3 py-1">
                                    {{ $report['totals']['is_compliant'] ? 'Hedefe Uyumlu' : 'Hedef Aşımı' }}
                                </span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- TABLO 2: CİHAZ VE LOKASYON BAZLI HEDEF KARNESİ -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white border-0 py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-black text-dark mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-printer text-success"></i>
                        <span>2. Cihaz ve Lokasyon Bazlı Hedef ve Sapma Karnesi</span>
                    </h6>
                    <div class="small text-secondary">Tersanedeki tüm cihazların %30 hedef kuralına göre performans ve aşım analizleri</div>
                </div>
                <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill small">{{ count($report['devices']) }} Cihaz</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap" style="font-size: 12.5px;">
                    <thead class="table-light border-bottom border-top text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                        <tr>
                            <th class="ps-4 align-middle bg-light text-dark fw-bold" style="width: 180px;">Lokasyon / Birim</th>
                            <th class="align-middle bg-light text-dark fw-bold" style="width: 130px;">Model & Seri</th>
                            <th class="text-end bg-secondary-subtle text-dark fw-bold" style="width: 90px;">S/B</th>
                            <th class="text-end bg-primary-subtle text-primary fw-bold" style="width: 90px;">Renkli</th>
                            <th class="text-end bg-light text-dark fw-bold" style="width: 100px;">Toplam</th>
                            <th class="text-end bg-warning-subtle text-dark fw-bold" style="width: 95px;">Renkli %</th>
                            <th class="text-end bg-light text-dark fw-bold" style="width: 110px;">Hedef Tavan (%{{ $report['target_color_ratio'] }})</th>
                            <th class="text-end bg-light text-dark fw-bold" style="width: 105px;">Sayfa Sapması</th>
                            <th class="text-center pe-4 bg-light text-dark fw-bold" style="width: 120px;">Hedef Uyumu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['devices'] as $d)
                            @php
                                $p = $d['printer'];
                                $dDev = $d['copy_deviation'];
                            @endphp
                            <tr class="{{ $loop->even ? 'bg-light bg-opacity-25' : '' }}">
                                <td class="ps-4 fw-bold text-dark">
                                    {{ $p->location }}
                                    @if($p->has_color)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 9px;">Renkli</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary ms-1" style="font-size: 9px;">Mono</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-dark fw-semibold" style="font-size: 11.5px;">{{ $p->model?->name ?? '-' }}</div>
                                    <div class="text-muted font-monospace" style="font-size: 10px;">{{ $p->serial_no }}</div>
                                </td>
                                <td class="text-end font-monospace text-secondary">{{ number_format($d['bw'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace text-primary fw-semibold">{{ $p->has_color ? number_format($d['color'], 0, ',', '.') : '-' }}</td>
                                <td class="text-end font-monospace fw-bold text-dark">{{ number_format($d['total'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace fw-bold {{ $p->has_color && $d['total'] > 0 ? ($d['is_compliant'] ? 'text-success' : 'text-danger') : 'text-muted' }}">
                                    {{ $p->has_color && $d['total'] > 0 ? ('%' . number_format($d['color_ratio'], 1)) : '-' }}
                                </td>
                                <td class="text-end font-monospace text-muted">
                                    {{ $p->has_color && $d['total'] > 0 ? number_format($d['target_color_copies'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="text-end font-monospace fw-bold {{ $p->has_color && $d['total'] > 0 ? ($dDev <= 0 ? 'text-success' : 'text-danger') : 'text-muted' }}">
                                    {{ $p->has_color && $d['total'] > 0 ? (($dDev >= 0 ? '+' : '') . number_format($dDev, 0, ',', '.')) : '-' }}
                                </td>
                                <td class="text-center pe-4">
                                    @if(!$p->has_color)
                                        <span class="badge bg-light text-muted border">S/B Cihaz</span>
                                    @elseif($d['total'] == 0)
                                        <span class="badge bg-light text-muted border">Kayıt Yok</span>
                                    @elseif($d['is_compliant'])
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                            <i class="bi bi-check-circle me-1"></i> Uyumlu
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1">
                                            <i class="bi bi-exclamation-triangle me-1"></i> Hedef Aşımı
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($isYoY)
        <!-- 3. GÖRÜNÜM: YILLIK KIYASLAMA (YoY) - ÇİFT BAR GRAFİK + DENETÇİ MATRİSİ -->

        <!-- CHART KARTI (Kullanıcı Referans Görsel Tasarımı - Slate-900 / Karanlık Tema) -->
        <div class="card border-0 shadow-lg rounded-4 mb-4 text-white overflow-hidden" style="background: #111827; border: 1px solid #1f2937 !important;">
            <div class="card-header border-0 py-3.5 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="background: #111827;">
                <div>
                    <h5 class="fw-bold text-white mb-1 tracking-tight" style="font-size: 1.2rem;">
                        Annual Comparative Analysis of Color Printing Ratios (%)
                    </h5>
                    <div class="small" style="color: #9ca3af;">
                        {{ $prevYear }} vs. {{ $year }} Aylık Renkli Baskı Oranlarının Yıllık Kıyaslamalı Analizi
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-block rounded-1" style="width: 14px; height: 14px; background-color: #2563eb;"></span>
                        <span class="small fw-semibold" style="color: #cbd5e1;">Previous Year ({{ $prevYear }})</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-block rounded-1" style="width: 14px; height: 14px; background-color: #f59e0b;"></span>
                        <span class="small fw-semibold" style="color: #cbd5e1;">Current Year ({{ $year }})</span>
                    </div>
                </div>
            </div>
            <div class="card-body px-4 pb-4 pt-1">
                <div style="height: 320px; position: relative;">
                    <canvas id="yoyComparisonChart"></canvas>
                </div>
            </div>
        </div>

        <!-- DENETÇİ & YÖNETİM ANALİTİK DEĞERLENDİRME NOTU -->
        <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: linear-gradient(135deg, #f0fdf4 0%, #eff6ff 100%); border-left: 5px solid #2563eb !important;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary text-white fw-bold px-2.5 py-1 rounded-pill" style="font-size: 11px;">
                            DENETÇİ & YÖNETİM RAPORU
                        </span>
                        <h6 class="fw-bold text-dark mb-0">📊 3. Yıllık Kıyaslamalı Hizmet ve Performans Analizi</h6>
                    </div>
                    <span class="badge bg-white text-secondary border px-2.5 py-1 rounded-pill small">
                        Kıyaslama: {{ $prevYear }} vs. {{ $year }}
                    </span>
                </div>
                <p class="text-dark mb-0 fw-medium" style="font-size: 13.5px; line-height: 1.6;">
                    {{ $report['summary_text'] }}
                </p>
            </div>
        </div>

        <!-- TABLO 1: AYLIK KARŞILAŞTIRMALI BASKI MATRİSİ (12 AY) -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white border-0 py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-black text-dark mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-calendar-range text-primary"></i>
                        <span>1. Aylık Karşılaştırmalı Baskı ve Renkli Oran Matrisi (12 Ay)</span>
                    </h6>
                    <div class="small text-secondary">Aylar bazında S/B ve Renkli adetler, genel toplam ve renkli kullanım oranlarının yıllık değişimi</div>
                </div>
                <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill small">12 Ay Karşılaştırma</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap" style="font-size: 12.5px;">
                    <thead class="table-light border-bottom border-top text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                        <tr>
                            <th rowspan="2" class="ps-4 align-middle bg-light text-dark fw-bold" style="width: 120px;">Ay</th>
                            <th colspan="4" class="text-center text-white py-1.5" style="background-color: #1e40af;">Önceki Yıl ({{ $prevYear }})</th>
                            <th colspan="4" class="text-center text-white py-1.5" style="background-color: #d97706;">Cari Yıl ({{ $year }})</th>
                            <th colspan="3" class="text-center text-white py-1.5" style="background-color: #334155;">Yıllık Değişim (YoY)</th>
                        </tr>
                        <tr>
                            <!-- Prev Year -->
                            <th class="text-end bg-primary-subtle text-primary fw-bold" style="width: 85px;">S/B</th>
                            <th class="text-end bg-primary-subtle text-primary fw-bold" style="width: 85px;">Renkli</th>
                            <th class="text-end bg-primary-subtle text-primary fw-bold" style="width: 95px;">Toplam</th>
                            <th class="text-end bg-primary-subtle text-primary fw-bold" style="width: 80px;">Renkli %</th>
                            <!-- Curr Year -->
                            <th class="text-end bg-warning-subtle text-warning-emphasis fw-bold" style="width: 85px;">S/B</th>
                            <th class="text-end bg-warning-subtle text-warning-emphasis fw-bold" style="width: 85px;">Renkli</th>
                            <th class="text-end bg-warning-subtle text-warning-emphasis fw-bold" style="width: 95px;">Toplam</th>
                            <th class="text-end bg-warning-subtle text-warning-emphasis fw-bold" style="width: 80px;">Renkli %</th>
                            <!-- Delta -->
                            <th class="text-end bg-secondary-subtle text-dark fw-bold" style="width: 95px;">Kopya Fark</th>
                            <th class="text-end bg-secondary-subtle text-dark fw-bold" style="width: 75px;">Hacim %</th>
                            <th class="text-end pe-4 bg-secondary-subtle text-dark fw-bold" style="width: 95px;">Renkli Oran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['months'] as $m)
                            @php
                                $mDiff = $m['diff_color_ratio'];
                                $cDiff = $m['diff_copies'];
                            @endphp
                            <tr class="{{ $loop->even ? 'bg-light bg-opacity-25' : '' }}">
                                <td class="ps-4 fw-bold text-dark">{{ $m['name'] }}</td>
                                <!-- Prev Year -->
                                <td class="text-end font-monospace text-secondary">{{ number_format($m['prev_bw'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace text-secondary">{{ number_format($m['prev_color'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace fw-semibold text-dark">{{ number_format($m['prev_total'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace text-muted">%{{ number_format($m['prev_color_ratio'], 1) }}</td>
                                <!-- Curr Year -->
                                <td class="text-end font-monospace text-dark">{{ number_format($m['curr_bw'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace text-primary fw-semibold">{{ number_format($m['curr_color'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace fw-bold text-dark">{{ number_format($m['curr_total'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace fw-bold text-primary">%{{ number_format($m['curr_color_ratio'], 1) }}</td>
                                <!-- YoY Delta -->
                                <td class="text-end font-monospace fw-bold {{ $cDiff <= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ ($cDiff >= 0 ? '+' : '') . number_format($cDiff, 0, ',', '.') }}
                                </td>
                                <td class="text-end font-monospace {{ $m['diff_pct'] !== null && $m['diff_pct'] <= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $m['diff_pct'] !== null ? (($m['diff_pct'] >= 0 ? '+' : '') . $m['diff_pct'] . '%') : '-' }}
                                </td>
                                <td class="text-end pe-4 font-monospace fw-bold {{ $mDiff !== null ? ($mDiff <= 0 ? 'text-success' : 'text-danger') : '' }}">
                                    @if($mDiff !== null)
                                        <i class="bi {{ $mDiff <= 0 ? 'bi-arrow-down-short' : 'bi-arrow-up-short' }}"></i>
                                        <span>{{ ($mDiff > 0 ? '+' : '') . $mDiff }} puan</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-dark text-white fw-bold">
                        <tr>
                            <td class="ps-4">GENEL TOPLAM</td>
                            <!-- Prev Year -->
                            <td class="text-end font-monospace">{{ number_format($report['totals']['prev_bw'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace">{{ number_format($report['totals']['prev_color'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace">{{ number_format($report['totals']['prev_total'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace text-info">%{{ number_format($report['totals']['prev_color_ratio'], 1) }}</td>
                            <!-- Curr Year -->
                            <td class="text-end font-monospace">{{ number_format($report['totals']['curr_bw'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace">{{ number_format($report['totals']['curr_color'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace text-warning">{{ number_format($report['totals']['curr_total'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace text-warning">%{{ number_format($report['totals']['curr_color_ratio'], 1) }}</td>
                            <!-- YoY Delta -->
                            <td class="text-end font-monospace">
                                {{ ($report['totals']['diff_copies'] >= 0 ? '+' : '') . number_format($report['totals']['diff_copies'], 0, ',', '.') }}
                            </td>
                            <td class="text-end font-monospace">
                                {{ ($report['totals']['diff_pct'] >= 0 ? '+' : '') . $report['totals']['diff_pct'] }}%
                            </td>
                            <td class="text-end pe-4 font-monospace">
                                {{ ($report['totals']['diff_color_ratio'] > 0 ? '+' : '') . $report['totals']['diff_color_ratio'] }} puan
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- TABLO 2: CİHAZ VE LOKASYON BAZLI KIYASLAMA MATRİSİ -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white border-0 py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-black text-dark mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-printer text-success"></i>
                        <span>2. Cihaz ve Lokasyon Bazlı Yıllık Gelişim ve Dağılım Matrisi</span>
                    </h6>
                    <div class="small text-secondary">Tersanedeki her bir cihazın önceki yıla göre toplam hacim ve renkli baskı oranı değişimi</div>
                </div>
                <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill small">{{ count($report['devices']) }} Cihaz</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap" style="font-size: 12.5px;">
                    <thead class="table-light border-bottom border-top text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                        <tr>
                            <th rowspan="2" class="ps-4 align-middle bg-light text-dark fw-bold" style="width: 180px;">Lokasyon / Birim</th>
                            <th rowspan="2" class="align-middle bg-light text-dark fw-bold" style="width: 120px;">Model & Seri</th>
                            <th colspan="4" class="text-center text-white py-1.5" style="background-color: #1e40af;">Önceki Yıl ({{ $prevYear }})</th>
                            <th colspan="4" class="text-center text-white py-1.5" style="background-color: #d97706;">Cari Yıl ({{ $year }})</th>
                            <th colspan="2" class="text-center text-white py-1.5" style="background-color: #334155;">YoY Değişim</th>
                        </tr>
                        <tr>
                            <th class="text-end bg-primary-subtle text-primary fw-bold" style="width: 75px;">S/B</th>
                            <th class="text-end bg-primary-subtle text-primary fw-bold" style="width: 75px;">Renkli</th>
                            <th class="text-end bg-primary-subtle text-primary fw-bold" style="width: 85px;">Toplam</th>
                            <th class="text-end bg-primary-subtle text-primary fw-bold" style="width: 75px;">Renkli %</th>
                            <th class="text-end bg-warning-subtle text-warning-emphasis fw-bold" style="width: 75px;">S/B</th>
                            <th class="text-end bg-warning-subtle text-warning-emphasis fw-bold" style="width: 75px;">Renkli</th>
                            <th class="text-end bg-warning-subtle text-warning-emphasis fw-bold" style="width: 85px;">Toplam</th>
                            <th class="text-end bg-warning-subtle text-warning-emphasis fw-bold" style="width: 75px;">Renkli %</th>
                            <th class="text-end bg-secondary-subtle text-dark fw-bold" style="width: 90px;">Hacim Farkı</th>
                            <th class="text-end pe-4 bg-secondary-subtle text-dark fw-bold" style="width: 90px;">Renkli Puan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($report['devices'] as $d)
                            @php
                                $p = $d['printer'];
                                $dDiff = $d['diff_color_ratio'];
                                $dCopies = $d['diff_copies'];
                            @endphp
                            <tr class="{{ $loop->even ? 'bg-light bg-opacity-25' : '' }}">
                                <td class="ps-4 fw-bold text-dark">
                                    {{ $p->location }}
                                    @if($p->has_color)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 9px;">Renkli</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary ms-1" style="font-size: 9px;">Mono</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-dark fw-semibold" style="font-size: 11.5px;">{{ $p->model?->name ?? '-' }}</div>
                                    <div class="text-muted font-monospace" style="font-size: 10px;">{{ $p->serial_no }}</div>
                                </td>
                                <!-- Prev Year -->
                                <td class="text-end font-monospace text-secondary">{{ number_format($d['prev_bw'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace text-secondary">{{ $p->has_color ? number_format($d['prev_color'], 0, ',', '.') : '-' }}</td>
                                <td class="text-end font-monospace fw-semibold text-dark">{{ number_format($d['prev_total'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace text-muted">{{ $p->has_color && $d['prev_total'] > 0 ? '%' . number_format($d['prev_color_ratio'], 1) : '-' }}</td>
                                <!-- Curr Year -->
                                <td class="text-end font-monospace text-dark">{{ number_format($d['curr_bw'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace text-primary fw-semibold">{{ $p->has_color ? number_format($d['curr_color'], 0, ',', '.') : '-' }}</td>
                                <td class="text-end font-monospace fw-bold text-dark">{{ number_format($d['curr_total'], 0, ',', '.') }}</td>
                                <td class="text-end font-monospace fw-bold text-primary">{{ $p->has_color && $d['curr_total'] > 0 ? '%' . number_format($d['curr_color_ratio'], 1) : '-' }}</td>
                                <!-- YoY Delta -->
                                <td class="text-end font-monospace fw-bold {{ $dCopies <= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ ($dCopies >= 0 ? '+' : '') . number_format($dCopies, 0, ',', '.') }}
                                </td>
                                <td class="text-end pe-4 font-monospace fw-bold {{ $dDiff !== null ? ($dDiff <= 0 ? 'text-success' : 'text-danger') : '' }}">
                                    @if($dDiff !== null)
                                        <i class="bi {{ $dDiff <= 0 ? 'bi-arrow-down-short' : 'bi-arrow-up-short' }}"></i>
                                        <span>{{ ($dDiff > 0 ? '+' : '') . $dDiff }} puan</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    @elseif($isYearly)
        <!-- BİLGİLENDİRME VE AÇIKLAMA NOTU -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white" style="border-left: 5px solid #1e3a8a !important;">
            <div class="card-body p-3.5">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-primary text-white fw-bold px-2.5 py-1 rounded-pill" style="font-size: 10px;">OPERASYONEL KAYIT DEFTERİ</span>
                    <strong class="text-dark small">Yıllık Sayaç ve Sarfiyat Matrisi Bilgilendirme Notu</strong>
                </div>
                <p class="text-secondary small mb-0">Bu matris, tersane bünyesindeki tüm aktif yazıcıların {{ $year }} yılına ait ham siyah-beyaz ve renkli kopya adetlerini gösteren resmi operasyonel kayıt çizelgesidir. Sayaç okumaları arasındaki net farklar baz alınarak cihazların kâğıt ve toner sarfiyatı hesaplanmıştır. Yetkili kullanıcılar <strong>"Matrisi Düzenle"</strong> butonunu kullanarak geçmiş dönemlerdeki sayaç başlangıç ve manuel devir düzeltmelerini gerçekleştirebilir.</p>
            </div>
        </div>

        <!-- GRAFİK KARTI -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 py-3 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-black text-dark mb-0 d-flex align-items-center gap-2">
                        <i class="bi bi-bar-chart-fill text-primary"></i>
                        <span>{{ $year }} Yılı Aylık Baskı Trendi (S/B ve Renkli Dağılımı)</span>
                    </h6>
                    <div class="small text-secondary">Aylar bazında üretilen kopya sayılarının karşılaştırmalı görsel grafiği</div>
                </div>
            </div>
            <div class="card-body px-4 pb-4 pt-1">
                <div style="height: 250px;">
                    <canvas id="monthlyTrendChart"></canvas>
                </div>
            </div>
        </div>

        @php
            $mShort = [1 => 'Oca', 2 => 'Şub', 3 => 'Mar', 4 => 'Nis', 5 => 'May', 6 => 'Haz', 7 => 'Tem', 8 => 'Ağu', 9 => 'Eyl', 10 => 'Eki', 11 => 'Kas', 12 => 'Ara'];
        @endphp

        <style>
            .report-tab-btn {
                color: #475569 !important;
                font-size: 13px;
                transition: all 0.15s ease-in-out;
                border: 0 !important;
            }
            .report-tab-btn:hover {
                color: #0f172a !important;
                background-color: rgba(255, 255, 255, 0.7);
            }
            .report-tab-btn.active {
                background-color: #2563eb !important;
                color: #ffffff !important;
                box-shadow: 0 2px 4px rgba(37, 99, 235, 0.25) !important;
            }
            .report-tab-btn.active i {
                color: #ffffff !important;
            }
            .sticky-col-first {
                position: sticky;
                left: 0;
                z-index: 2;
                background-color: #ffffff;
            }
            .table-hover tbody tr:hover .sticky-col-first {
                background-color: #f8fafc;
            }
            .matrix-cell {
                transition: background-color 0.15s ease;
            }
            .matrix-cell:hover .matrix-cell-view {
                background-color: rgba(59, 130, 246, 0.08);
                border-radius: 4px;
            }
            .matrix-input {
                border: 1px solid #cbd5e1;
                border-radius: 6px;
                font-weight: 600;
                transition: border-color 0.15s, box-shadow 0.15s, background-color 0.15s;
            }
            .matrix-input:focus {
                border-color: #2563eb;
                box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
                background-color: #ffffff !important;
            }
            .matrix-input.is-changed {
                background-color: #fef9c3 !important;
                border-color: #ca8a04 !important;
                color: #854d0e !important;
                font-weight: 700 !important;
            }
            .matrix-input.is-snmp {
                border-left: 3px solid #0284c7 !important;
            }
            .matrix-input.is-negative {
                background-color: #fee2e2 !important;
                border-color: #ef4444 !important;
                color: #991b1b !important;
            }
        </style>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white border-bottom p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <ul class="nav nav-pills p-1 bg-light rounded-3 border d-inline-flex m-0" id="reportTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold px-3 py-1.5 rounded-2 d-inline-flex align-items-center gap-1.5 report-tab-btn" id="matrix-tab" data-bs-toggle="pill" data-bs-target="#matrix" type="button" role="tab" aria-selected="true">
                            <i class="bi bi-table"></i>
                            <span>Sayaç Bazlı Yıllık Matris (S/B & Renkli)</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold px-3 py-1.5 rounded-2 d-inline-flex align-items-center gap-1.5 report-tab-btn" id="device-tab" data-bs-toggle="pill" data-bs-target="#device" type="button" role="tab" aria-selected="false">
                            <i class="bi bi-printer"></i>
                            <span>Cihaz Bazında Toplam (S/B + Renkli)</span>
                        </button>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2 small text-secondary">
                    <span class="d-inline-flex align-items-center gap-1"><span class="badge bg-dark-subtle text-dark">S/B</span> Siyah-Beyaz</span>
                    <span class="d-inline-flex align-items-center gap-1"><span class="badge bg-primary-subtle text-primary">Renkli</span> Renkli</span>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="tab-content" id="reportTabsContent">
                    <!-- TAB 1: SAYAÇ BAZLI MATRİS -->
                    <div class="tab-pane fade show active" id="matrix" role="tabpanel" aria-labelledby="matrix-tab">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle mb-0" style="font-size: 12px; border-color: #E2E8F0;">
                                <thead class="table-light text-secondary text-uppercase fw-bold" style="font-size: 11px; background-color: #F8FAFC;">
                                    <tr>
                                        <th class="ps-3 py-2.5 sticky-col-first" style="min-width: 170px;">Konum / Cihaz</th>
                                        <th style="min-width: 110px;">Model</th>
                                        <th style="min-width: 100px;">Seri No</th>
                                        <th class="text-center" style="width: 65px;">Tür</th>
                                        @for($m = 1; $m <= 12; $m++)
                                            <th class="text-end" style="width: 72px;">{{ $mShort[$m] }}</th>
                                        @endfor
                                        <th class="text-end pe-3 fw-black text-dark" style="min-width: 95px; background-color: #F1F5F9;">Yıllık Toplam</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($report['rows'] as $rIdx => $r)
                                        @php
                                            $p = $r['printer'];
                                            $details = $r['details'] ?? [];
                                            $baseline = $r['baseline_initial'] ?? null;
                                        @endphp
                                        <tr class="{{ $r['label'] === 'Renkli' ? 'bg-light bg-opacity-25' : '' }} matrix-row"
                                            data-row-idx="{{ $rIdx }}"
                                            data-printer-id="{{ $p->id }}"
                                            data-counter-type="{{ $r['counter_type'] }}"
                                            data-baseline="{{ $baseline ?? '' }}">
                                            <td class="ps-3 fw-bold text-dark sticky-col-first">
                                                <a href="{{ route('printers.show', $p) }}" class="text-dark text-decoration-none hover-primary">
                                                    {{ $p->location }}
                                                </a>
                                            </td>
                                            <td class="text-secondary">{{ $p->model?->name ?: '-' }}</td>
                                            <td class="font-monospace text-muted" style="font-size: 11px;">{{ $p->serial_no }}</td>
                                            <td class="text-center">
                                                @if($r['label'] === 'Renkli')
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 10px;">Renkli</span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 10px;">S/B</span>
                                                @endif
                                            </td>
                                            @for($m = 1; $m <= 12; $m++)
                                                @php
                                                    $val = $r['months'][$m];
                                                    $detail = $details[$m] ?? null;
                                                    $counterVal = $detail ? $detail['value'] : '';
                                                    $source = $detail ? $detail['source'] : 'manual';
                                                    $copies = $val !== null ? $val : null;
                                                @endphp
                                                <td class="text-end font-monospace position-relative matrix-cell p-1 {{ $val ? 'text-dark fw-semibold' : 'text-muted text-opacity-50' }}"
                                                    data-month="{{ $m }}"
                                                    data-initial="{{ $detail ? $detail['initial'] : '' }}"
                                                    data-original-val="{{ $counterVal }}"
                                                    data-copies="{{ $copies ?? '' }}"
                                                    data-source="{{ $source }}"
                                                    style="vertical-align: middle;">
                                                    
                                                    {{-- 1. Normal Rapor Görünümü --}}
                                                    <div class="matrix-cell-view d-flex align-items-center justify-content-end gap-1" title="{{ $detail ? ($detail['source'] === 'snmp' ? 'SNMP Sayaç: ' . number_format($detail['value'], 0, ',', '.') : 'Manuel Sayaç: ' . number_format($detail['value'], 0, ',', '.')) : 'Sayaç girilmedi' }}">
                                                        <span class="matrix-copies-text">{{ $copies !== null ? number_format($copies, 0, ',', '.') : '-' }}</span>
                                                        @if($detail)
                                                            @if($detail['source'] === 'snmp')
                                                                <span class="badge bg-info-subtle text-info border border-info-subtle px-1 py-0.5 rounded" style="font-size: 8px;" title="SNMP Otomatik: {{ number_format($detail['value'], 0, ',', '.') }}">
                                                                    <i class="bi bi-hdd-network"></i>
                                                                </span>
                                                            @else
                                                                <span class="badge bg-light text-secondary border px-1 py-0.5 rounded" style="font-size: 8px;" title="Manuel Kayıt: {{ number_format($detail['value'], 0, ',', '.') }}">
                                                                    <i class="bi bi-pencil"></i>
                                                                </span>
                                                            @endif
                                                        @endif
                                                    </div>

                                                    {{-- 2. Düzenleme Görünümü (Input) --}}
                                                    <div class="matrix-cell-edit d-none">
                                                        <input type="number" 
                                                               class="form-control form-control-sm text-end font-monospace p-1 matrix-input {{ $detail && $detail['source'] === 'snmp' ? 'is-snmp' : '' }}" 
                                                               style="font-size: 11px; height: 26px; min-width: 65px;"
                                                               value="{{ $counterVal }}" 
                                                               placeholder="-"
                                                               data-month="{{ $m }}"
                                                               title="{{ $detail ? ($detail['source'] === 'snmp' ? 'SNMP Sayaç: ' . number_format($detail['value'], 0, ',', '.') : 'Manuel Sayaç: ' . number_format($detail['value'], 0, ',', '.')) : 'Sayaç değeri girin' }}"
                                                               min="0">
                                                        <div class="matrix-net-hint text-end font-monospace text-muted mt-0.5" style="font-size: 9px; line-height: 1;">
                                                            {{ $copies !== null ? ('+' . number_format($copies, 0, ',', '.')) : '' }}
                                                        </div>
                                                    </div>
                                                </td>
                                            @endfor
                                            <td class="text-end pe-3 font-monospace fw-bold matrix-row-total {{ $r['label'] === 'Renkli' ? 'text-primary' : 'text-dark' }}" style="background-color: #F8FAFC;">
                                                {{ number_format($r['year_total'], 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="17" class="text-center py-4 text-secondary">
                                                Bu dönem için kayıtlı yazıcı veya okuma bulunamadı.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="table-group-divider fw-bold" style="background-color: #F1F5F9; font-size: 12px;">
                                    <!-- S/B Toplamı -->
                                    <tr>
                                        <td colspan="4" class="ps-3 py-2 text-uppercase text-secondary sticky-col-first">S/B Toplam Baskı</td>
                                        @for($m = 1; $m <= 12; $m++)
                                            <td class="text-end font-monospace text-dark matrix-total-bw-m" data-month="{{ $m }}">{{ number_format($report['monthly_totals']['bw'][$m], 0, ',', '.') }}</td>
                                        @endfor
                                        <td class="text-end pe-3 font-monospace text-dark matrix-total-bw-year">{{ number_format($report['year_bw_total'], 0, ',', '.') }}</td>
                                    </tr>
                                    <!-- Renkli Toplamı -->
                                    <tr>
                                        <td colspan="4" class="ps-3 py-2 text-uppercase text-primary sticky-col-first">Renkli Toplam Baskı</td>
                                        @for($m = 1; $m <= 12; $m++)
                                            <td class="text-end font-monospace text-primary matrix-total-color-m" data-month="{{ $m }}">{{ number_format($report['monthly_totals']['color'][$m], 0, ',', '.') }}</td>
                                        @endfor
                                        <td class="text-end pe-3 font-monospace text-primary matrix-total-color-year">{{ number_format($report['year_color_total'], 0, ',', '.') }}</td>
                                    </tr>
                                    <!-- Genel Toplam -->
                                    <tr style="background-color: #E2E8F0;" class="border-top border-dark border-2">
                                        <td colspan="4" class="ps-3 py-2 text-uppercase text-dark fw-black sticky-col-first" style="background-color: #E2E8F0;">
                                            GENEL TOPLAM (S/B + Renkli)
                                        </td>
                                        @for($m = 1; $m <= 12; $m++)
                                            <td class="text-end font-monospace text-dark fw-black matrix-total-grand-m" data-month="{{ $m }}">{{ number_format($report['monthly_totals']['grand'][$m], 0, ',', '.') }}</td>
                                        @endfor
                                        <td class="text-end pe-3 font-monospace text-dark fw-black fs-6 matrix-total-grand-year" style="background-color: #CBD5E1;">
                                            {{ number_format($report['year_grand_total'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 2: CİHAZ BAZINDA TOPLAM (S/B + RENKLİ) -->
                    <div class="tab-pane fade" id="device" role="tabpanel" aria-labelledby="device-tab">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle mb-0" style="font-size: 12px; border-color: #E2E8F0;">
                                <thead class="table-light text-secondary text-uppercase fw-bold" style="font-size: 11px; background-color: #F8FAFC;">
                                    <tr>
                                        <th class="ps-3 py-2.5 sticky-col-first" style="min-width: 190px;">Konum / Cihaz</th>
                                        <th style="min-width: 120px;">Model</th>
                                        <th style="min-width: 100px;">Seri No</th>
                                        <th class="text-center" style="width: 80px;">Özellik</th>
                                        @for($m = 1; $m <= 12; $m++)
                                            <th class="text-end" style="width: 72px;">{{ $mShort[$m] }}</th>
                                        @endfor
                                        <th class="text-end pe-3 fw-black text-dark" style="min-width: 95px; background-color: #F1F5F9;">Cihaz Toplam</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($report['device_totals'] as $d)
                                        @php $p = $d['printer']; @endphp
                                        <tr>
                                            <td class="ps-3 fw-bold text-dark sticky-col-first">
                                                <a href="{{ route('printers.show', $p) }}" class="text-dark text-decoration-none hover-primary">
                                                    {{ $p->location }}
                                                </a>
                                            </td>
                                            <td class="text-secondary">{{ $p->model?->name ?: '-' }}</td>
                                            <td class="font-monospace text-muted" style="font-size: 11px;">{{ $p->serial_no }}</td>
                                            <td class="text-center">
                                                @if($p->has_color)
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 10px;">Renkli+SB</span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 10px;">S/B Mono</span>
                                                @endif
                                            </td>
                                            @for($m = 1; $m <= 12; $m++)
                                                @php $val = $d['months'][$m]; @endphp
                                                <td class="text-end font-monospace {{ $val ? 'text-dark fw-bold' : 'text-muted text-opacity-50' }}">
                                                    {{ $val !== null ? number_format($val, 0, ',', '.') : '-' }}
                                                </td>
                                            @endfor
                                            <td class="text-end pe-3 font-monospace fw-black text-primary" style="background-color: #F8FAFC;">
                                                {{ number_format($d['year_total'], 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="17" class="text-center py-4 text-secondary">
                                                Kayıtlı veri bulunamadı.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="table-group-divider fw-black" style="background-color: #E2E8F0; font-size: 12px;">
                                    <tr>
                                        <td colspan="4" class="ps-3 py-2 text-uppercase text-dark sticky-col-first" style="background-color: #E2E8F0;">GENEL TOPLAM</td>
                                        @for($m = 1; $m <= 12; $m++)
                                            <td class="text-end font-monospace text-dark">{{ number_format($report['monthly_totals']['grand'][$m], 0, ',', '.') }}</td>
                                        @endfor
                                        <td class="text-end pe-3 font-monospace text-dark fs-6" style="background-color: #CBD5E1;">
                                            {{ number_format($report['year_grand_total'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- BİLGİLENDİRME VE AÇIKLAMA NOTU -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white" style="border-left: 5px solid #0284c7 !important;">
            <div class="card-body p-3.5">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-info text-white fw-bold px-2.5 py-1 rounded-pill" style="font-size: 10px;">DÖNEMSEL KESİM RAPORU</span>
                    <strong class="text-dark small">Tarih Aralığı Tüketim ve Denetim Notu</strong>
                </div>
                <p class="text-secondary small mb-0">Bu rapor, {{ \Carbon\Carbon::parse($report['start_date'])->format('d.m.Y') }} &ndash; {{ \Carbon\Carbon::parse($report['end_date'])->format('d.m.Y') }} tarihleri arasındaki kesim döneminde tersane genelindeki cihazların net sayfa tüketimini ve günlük ortalama baskı yoğunluğunu gösterir. Şirket içi fatura kontrolleri, dönemsel kâğıt-toner tedariki ve birimler arası tüketim denetimleri için resmi referans belgesi niteliğindedir.</p>
            </div>
        </div>

        <!-- 2. GÖRÜNÜM: DÖNEM BAZLI DETAYLI CİHAZ TABLOSU (GÜNLÜK / HAFTALIK / AYLIK / ÖZEL) -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="card-header bg-white border-bottom p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary text-white rounded-pill px-2.5 py-1">
                        <i class="bi bi-calendar-range me-1"></i>
                        {{ \Carbon\Carbon::parse($report['start_date'])->format('d.m.Y') }} &ndash; {{ \Carbon\Carbon::parse($report['end_date'])->format('d.m.Y') }}
                    </span>
                    <span class="text-secondary small fw-semibold">
                        ({{ $report['days_count'] }} Günlük Sayaç Raporu)
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2 small text-secondary">
                    <span class="d-inline-flex align-items-center gap-1"><span class="badge bg-dark-subtle text-dark">S/B</span> Siyah-Beyaz</span>
                    <span class="d-inline-flex align-items-center gap-1"><span class="badge bg-primary-subtle text-primary">Renkli</span> Renkli</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle mb-0" style="font-size: 13px; border-color: #E2E8F0;">
                    <thead class="table-light text-secondary text-uppercase fw-bold" style="font-size: 11px; background-color: #F8FAFC;">
                        <tr>
                            <th class="ps-3 py-3" style="min-width: 190px;">Konum / Cihaz</th>
                            <th style="min-width: 140px;">Model & Seri</th>
                            <th class="text-center bg-light-subtle" colspan="3" style="border-bottom: 2px solid #334155;">
                                <i class="bi bi-circle-fill text-secondary me-1" style="font-size: 8px;"></i> SİYAH - BEYAZ (S/B)
                            </th>
                            <th class="text-center bg-info-subtle" colspan="3" style="border-bottom: 2px solid #0284c7;">
                                <i class="bi bi-palette-fill text-info me-1" style="font-size: 10px;"></i> RENKLİ SAYAÇ
                            </th>
                            <th class="text-end" style="min-width: 110px; background-color: #F1F5F9;">Dönem Toplam</th>
                            <th class="text-end pe-3" style="min-width: 90px;">Günlük Ort.</th>
                        </tr>
                        <tr style="font-size: 10px;">
                            <th></th>
                            <th></th>
                            <th class="text-end text-muted">İlk Sayaç</th>
                            <th class="text-end text-muted">Son Sayaç</th>
                            <th class="text-end text-dark fw-bold">S/B Kopya</th>
                            <th class="text-end text-muted">İlk Sayaç</th>
                            <th class="text-end text-muted">Son Sayaç</th>
                            <th class="text-end text-primary fw-bold">Renkli Kopya</th>
                            <th class="text-end text-dark fw-bold" style="background-color: #F1F5F9;">Kopya Sayısı</th>
                            <th class="text-end pe-3 text-secondary">Sayfa/Gün</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report['devices'] as $d)
                            @php $p = $d['printer']; @endphp
                            <tr>
                                <td class="ps-3 fw-bold text-dark">
                                    <a href="{{ route('printers.show', $p) }}" class="text-dark text-decoration-none hover-primary">
                                        {{ $p->location }}
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold text-secondary">{{ $p->model?->name ?: '-' }}</div>
                                    <div class="font-monospace text-muted" style="font-size: 11px;">{{ $p->serial_no }}</div>
                                </td>

                                <!-- S/B İlk - Son - Fark -->
                                <td class="text-end font-monospace text-muted">
                                    {{ $d['bw_start'] !== null ? number_format($d['bw_start'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="text-end font-monospace text-muted">
                                    {{ $d['bw_end'] !== null ? number_format($d['bw_end'], 0, ',', '.') : '-' }}
                                </td>
                                <td class="text-end font-monospace fw-bold text-dark bg-light-subtle">
                                    {{ number_format($d['bw_copies'], 0, ',', '.') }}
                                </td>

                                <!-- Renkli İlk - Son - Fark -->
                                @if($p->has_color)
                                    <td class="text-end font-monospace text-muted">
                                        {{ $d['color_start'] !== null ? number_format($d['color_start'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="text-end font-monospace text-muted">
                                        {{ $d['color_end'] !== null ? number_format($d['color_end'], 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="text-end font-monospace fw-bold text-primary bg-info-subtle bg-opacity-25">
                                        {{ number_format($d['color_copies'], 0, ',', '.') }}
                                    </td>
                                @else
                                    <td colspan="3" class="text-center text-muted small bg-light bg-opacity-50 font-monospace">
                                        <em>(S/B Cihaz)</em>
                                    </td>
                                @endif

                                <!-- Dönem Toplam ve Günlük Ort. -->
                                <td class="text-end font-monospace fw-black text-dark fs-6" style="background-color: #F8FAFC;">
                                    {{ number_format($d['total_copies'], 0, ',', '.') }}
                                </td>
                                <td class="text-end pe-3 font-monospace text-secondary">
                                    {{ number_format($d['daily_avg'], 1, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-4 text-secondary">
                                    Seçilen tarih aralığında gösterilecek cihaz verisi bulunamadı.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-group-divider fw-black" style="background-color: #E2E8F0; font-size: 13px;">
                        <tr>
                            <td colspan="2" class="ps-3 py-2 text-uppercase text-dark">GENEL TOPLAM</td>
                            <td colspan="2" class="text-end text-muted"></td>
                            <td class="text-end font-monospace text-dark fs-6">{{ number_format($report['total_bw'], 0, ',', '.') }}</td>
                            <td colspan="2" class="text-end text-muted"></td>
                            <td class="text-end font-monospace text-primary fs-6">{{ number_format($report['total_color'], 0, ',', '.') }}</td>
                            <td class="text-end font-monospace text-dark fw-black fs-5" style="background-color: #CBD5E1;">
                                {{ number_format($report['grand_total'], 0, ',', '.') }}
                            </td>
                            <td class="text-end pe-3 font-monospace text-dark">
                                {{ number_format($report['daily_avg_total'] ?? 0, 1, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    {{-- YILLIK MATRİS DÜZENLEME ÇUBUĞU (FLOATING ACTION BAR) --}}
    @if($isYearly)
    <div id="matrixEditBar" class="d-none position-fixed bottom-0 start-50 translate-middle-x mb-4 shadow-lg rounded-4 p-3 bg-dark text-white border border-secondary" style="z-index: 1060; min-width: 480px; max-width: 90vw;">
        <div class="d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2.5">
                <span class="spinner-grow spinner-grow-sm text-warning" role="status"></span>
                <div>
                    <strong class="d-block text-white" style="font-size: 13.5px;">Matris Düzenleme Modu Aktif</strong>
                    <small class="text-white-50" id="matrixChangeCount">Hücrelerde yaptığınız değişiklikler burada takip edilir</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-light px-3 py-1.5 rounded-3 fw-bold" onclick="cancelMatrixEdit()">
                    <i class="bi bi-x-circle me-1"></i> Vazgeç
                </button>
                <button type="button" id="saveMatrixBtn" class="btn btn-sm btn-success px-4 py-1.5 rounded-3 fw-bold d-flex align-items-center gap-1.5 shadow" onclick="saveMatrixChanges()">
                    <i class="bi bi-check2-circle fs-6"></i>
                    <span>Değişiklikleri Kaydet (Ctrl+S)</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Canlı Bildirim Toast Kutusu -->
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
        <div id="matrixToast" class="toast align-items-center text-white bg-success border-0 shadow-lg rounded-4" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center gap-2 py-3" id="matrixToastBody">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <span id="matrixToastText">Değişiklikler başarıyla kaydedildi.</span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>
    @endif
</div>

@push('scripts')
@if($isTarget)
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('targetComparisonChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const actualRatios = @json(array_values(array_map(fn($m) => $m['color_ratio'], $report['months'])));
    const copyDevs = @json(array_values(array_map(fn($m) => $m['copy_deviation'], $report['months'])));
    const totals = @json(array_values(array_map(fn($m) => $m['total'], $report['months'])));

    // Renklendirme: <= 30 Yeşil, > 30 Amber
    const barColors = actualRatios.map((val, idx) => {
        if (totals[idx] === 0) return '#374151';
        return val <= 30.0 ? '#10b981' : '#f59e0b';
    });

    const targetLineData = [30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30];

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: months,
            datasets: [
                {
                    label: '%30 Hedef Tavanı',
                    data: targetLineData,
                    type: 'line',
                    borderColor: '#ef4444',
                    borderWidth: 2,
                    borderDash: [6, 6],
                    pointRadius: 0,
                    fill: false,
                    order: 1
                },
                {
                    label: 'Gerçekleşen Renkli Oranı (%)',
                    data: actualRatios,
                    backgroundColor: barColors,
                    borderRadius: 4,
                    borderSkipped: false,
                    barPercentage: 0.65,
                    order: 2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleColor: '#f8fafc',
                    bodyColor: '#e2e8f0',
                    borderColor: '#475569',
                    borderWidth: 1,
                    padding: 10,
                    callbacks: {
                        label: function (context) {
                            if (context.datasetIndex === 0) {
                                return ` Kurumsal Hedef: %30.0 Tavan`;
                            }
                            const idx = context.dataIndex;
                            const val = context.parsed.y ?? 0;
                            const dev = copyDevs[idx];
                            const devSign = dev >= 0 ? '+' : '';
                            const devText = totals[idx] > 0 
                                ? (val <= 30.0 ? ` (Uyumlu, ${new Intl.NumberFormat('tr-TR').format(Math.abs(dev))} sayfa tasarruf)` : ` (Hedef Aşımı, ${devSign}${new Intl.NumberFormat('tr-TR').format(dev)} sayfa)`)
                                : ' (Kayıt yok)';
                            return ` Gerçekleşen: %${val}${devText}`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Months',
                        color: '#9ca3af',
                        font: { size: 12, weight: 'bold' }
                    },
                    grid: {
                        color: '#1f2937',
                        drawBorder: false
                    },
                    ticks: {
                        color: '#9ca3af',
                        font: { size: 11, weight: '600' }
                    }
                },
                y: {
                    title: {
                        display: true,
                        text: 'Color Usage Ratio (%)',
                        color: '#9ca3af',
                        font: { size: 12, weight: 'bold' }
                    },
                    min: 0,
                    max: 60,
                    ticks: {
                        color: '#9ca3af',
                        font: { size: 11 },
                        stepSize: 10,
                        callback: function (val) {
                            return val + '%';
                        }
                    },
                    grid: {
                        color: '#1f2937',
                        drawBorder: false
                    }
                }
            }
        }
    });
});
</script>
@endif

@if($isYoY)
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('yoyComparisonChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const prevRatios = @json(array_values(array_map(fn($m) => $m['prev_color_ratio'], $report['months'])));
    const currRatios = @json(array_values(array_map(fn($m) => $m['curr_color_ratio'], $report['months'])));
    const prevTotals = @json(array_values(array_map(fn($m) => $m['prev_total'], $report['months'])));
    const currTotals = @json(array_values(array_map(fn($m) => $m['curr_total'], $report['months'])));

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: months,
            datasets: [
                {
                    label: 'Previous Year ({{ $prevYear }})',
                    data: prevRatios,
                    backgroundColor: '#2563eb',
                    hoverBackgroundColor: '#1d4ed8',
                    borderRadius: 4,
                    borderSkipped: false,
                    barPercentage: 0.75,
                    categoryPercentage: 0.7
                },
                {
                    label: 'Current Year ({{ $year }})',
                    data: currRatios,
                    backgroundColor: '#f59e0b',
                    hoverBackgroundColor: '#d97706',
                    borderRadius: 4,
                    borderSkipped: false,
                    barPercentage: 0.75,
                    categoryPercentage: 0.7
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#1e293b',
                    titleColor: '#f8fafc',
                    bodyColor: '#e2e8f0',
                    borderColor: '#475569',
                    borderWidth: 1,
                    padding: 10,
                    callbacks: {
                        label: function (context) {
                            const val = context.parsed.y ?? 0;
                            const idx = context.dataIndex;
                            const isPrev = context.datasetIndex === 0;
                            const tot = isPrev ? prevTotals[idx] : currTotals[idx];
                            return ` ${context.dataset.label}: %${val} (${new Intl.NumberFormat('tr-TR').format(tot)} sayfa)`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Months',
                        color: '#9ca3af',
                        font: { size: 12, weight: 'bold' }
                    },
                    grid: {
                        color: '#1f2937',
                        drawBorder: false
                    },
                    ticks: {
                        color: '#9ca3af',
                        font: { size: 11, weight: '600' }
                    }
                },
                y: {
                    title: {
                        display: true,
                        text: 'Color Usage Ratio (%)',
                        color: '#9ca3af',
                        font: { size: 12, weight: 'bold' }
                    },
                    min: 0,
                    max: 60,
                    ticks: {
                        color: '#9ca3af',
                        font: { size: 11 },
                        stepSize: 10,
                        callback: function (val) {
                            return val + '%';
                        }
                    },
                    grid: {
                        color: '#1f2937',
                        drawBorder: false
                    }
                }
            }
        }
    });
});
</script>
@endif

@if($isYearly && !empty($report['monthly_totals']))
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Tab geçişi düzeltici
    const tabButtons = document.querySelectorAll('.report-tab-btn');
    tabButtons.forEach(btn => {
        btn.addEventListener('shown.bs.tab', function (e) {
            tabButtons.forEach(b => b.classList.remove('active'));
            e.target.classList.add('active');
        });
    });

    // Trend Grafiği
    const canvas = document.getElementById('monthlyTrendChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const months = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    const bwData = @json(array_values($report['monthly_totals']['bw']));
    const colorData = @json(array_values($report['monthly_totals']['color']));
    const grandData = @json(array_values($report['monthly_totals']['grand']));

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: months,
            datasets: [
                {
                    label: 'Siyah-Beyaz (S/B)',
                    data: bwData,
                    backgroundColor: '#334155',
                    borderRadius: 4,
                    borderSkipped: false,
                },
                {
                    label: 'Renkli',
                    data: colorData,
                    backgroundColor: '#3B82F6',
                    borderRadius: 4,
                    borderSkipped: false,
                },
                {
                    label: 'Toplam Trend',
                    data: grandData,
                    type: 'line',
                    borderColor: '#F59E0B',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#F59E0B',
                    pointRadius: 4,
                    tension: 0.3,
                    yAxisID: 'y'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        boxWidth: 12,
                        font: { size: 11, weight: 'bold' }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + new Intl.NumberFormat('tr-TR').format(context.raw) + ' kopya';
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11 } }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(val) {
                            return new Intl.NumberFormat('tr-TR').format(val);
                        },
                        font: { size: 10 }
                    },
                    grid: { color: '#F1F5F9' }
                }
            }
        }
    });
});
</script>
@endif

@if($isYearly)
<script>
// ==========================================
// YILLIK MATRİS İNTERAKTİF DÜZENLEME MOTORU
// ==========================================
let isMatrixEditing = false;

function toggleMatrixEditMode(forceState) {
    if (typeof forceState === 'boolean') {
        isMatrixEditing = forceState;
    } else {
        isMatrixEditing = !isMatrixEditing;
    }

    const views = document.querySelectorAll('.matrix-cell-view');
    const edits = document.querySelectorAll('.matrix-cell-edit');
    const editBar = document.getElementById('matrixEditBar');
    const toggleBtn = document.getElementById('toggleMatrixEditBtn');
    const toggleBtnText = document.getElementById('toggleMatrixEditBtnText');

    if (isMatrixEditing) {
        const matrixTabTrigger = document.getElementById('matrix-tab');
        if (matrixTabTrigger && typeof bootstrap !== 'undefined') {
            const tab = bootstrap.Tab.getOrCreateInstance(matrixTabTrigger);
            tab.show();
        }

        views.forEach(el => el.classList.add('d-none'));
        edits.forEach(el => el.classList.remove('d-none'));
        if (editBar) editBar.classList.remove('d-none');
        if (toggleBtn) {
            toggleBtn.classList.remove('btn-warning');
            toggleBtn.classList.add('btn-outline-danger');
            if (toggleBtnText) toggleBtnText.textContent = 'Düzenlemeden Çık';
        }

        const firstInput = document.querySelector('.matrix-input');
        if (firstInput) {
            firstInput.focus();
        }
    } else {
        views.forEach(el => el.classList.remove('d-none'));
        edits.forEach(el => el.classList.add('d-none'));
        if (editBar) editBar.classList.add('d-none');
        if (toggleBtn) {
            toggleBtn.classList.remove('btn-outline-danger');
            toggleBtn.classList.add('btn-warning');
            if (toggleBtnText) toggleBtnText.textContent = 'Matrisi Düzenle (Geçmiş & Manuel)';
        }
    }
}

function cancelMatrixEdit() {
    const changed = document.querySelectorAll('.matrix-input.is-changed');
    if (changed.length > 0) {
        if (!confirm('Kaydedilmemiş ' + changed.length + ' adet değişiklik var. Vazgeçmek istediğinize emin misiniz?')) {
            return;
        }
    }
    document.querySelectorAll('.matrix-row').forEach(row => {
        row.querySelectorAll('.matrix-cell').forEach(cell => {
            const input = cell.querySelector('.matrix-input');
            if (input) {
                input.value = cell.dataset.originalVal;
                input.classList.remove('is-changed', 'is-negative');
            }
        });
        recalculateMatrixRow(row);
    });
    recalculateMatrixAllColumns();
    updateMatrixChangeCount();
    toggleMatrixEditMode(false);
}

function updateMatrixChangeCount() {
    const changed = document.querySelectorAll('.matrix-input.is-changed');
    const countEl = document.getElementById('matrixChangeCount');
    if (countEl) {
        if (changed.length > 0) {
            countEl.innerHTML = '<span class="text-warning fw-bold">' + changed.length + ' hücre değiştirildi</span> (Kaydedilmeyi bekliyor)';
        } else {
            countEl.textContent = 'Hücrelerde yaptığınız değişiklikler burada takip edilir';
        }
    }
}

function recalculateMatrixRow(row) {
    const baselineStr = row.dataset.baseline;
    let currentBaseline = (baselineStr !== '' && baselineStr !== null && baselineStr !== undefined) ? parseInt(baselineStr) : null;
    let rowCopiesSum = 0;

    for (let m = 1; m <= 12; m++) {
        const cell = row.querySelector('.matrix-cell[data-month="' + m + '"]');
        if (!cell) continue;

        const input = cell.querySelector('.matrix-input');
        const hint = cell.querySelector('.matrix-net-hint');
        const copiesView = cell.querySelector('.matrix-copies-text');
        if (!input) continue;

        const valStr = input.value.trim();
        if (valStr !== '') {
            const val = parseInt(valStr);
            if (currentBaseline !== null && !isNaN(currentBaseline)) {
                const diff = val - currentBaseline;
                if (diff < 0) {
                    input.classList.add('is-negative');
                    if (hint) hint.innerHTML = '<span class="text-danger fw-bold"><i class="bi bi-exclamation-triangle"></i> ' + diff + '</span>';
                    if (copiesView) copiesView.textContent = diff;
                } else {
                    input.classList.remove('is-negative');
                    if (hint) hint.innerHTML = '<span class="text-success fw-bold">+' + new Intl.NumberFormat('tr-TR').format(diff) + '</span>';
                    if (copiesView) copiesView.textContent = new Intl.NumberFormat('tr-TR').format(diff);
                    rowCopiesSum += diff;
                }
            } else {
                input.classList.remove('is-negative');
                if (hint) hint.innerHTML = '<span class="text-muted">(İlk Sayaç)</span>';
                if (copiesView) copiesView.textContent = '0';
            }
            currentBaseline = val;
        } else {
            input.classList.remove('is-negative');
            if (hint) hint.innerHTML = '';
            if (copiesView) copiesView.textContent = '-';
        }

        const originalVal = (cell.dataset.originalVal || '').trim();
        if (valStr !== originalVal) {
            input.classList.add('is-changed');
        } else {
            input.classList.remove('is-changed');
        }
    }

    const rowTotalEl = row.querySelector('.matrix-row-total');
    if (rowTotalEl) {
        rowTotalEl.textContent = new Intl.NumberFormat('tr-TR').format(rowCopiesSum);
    }
}

function recalculateMatrixAllColumns() {
    let grandBwYear = 0;
    let grandColorYear = 0;

    for (let m = 1; m <= 12; m++) {
        let bwColSum = 0;
        let colorColSum = 0;

        document.querySelectorAll('.matrix-row').forEach(row => {
            const type = row.dataset.counterType;
            const baselineStr = row.dataset.baseline;
            let currentBaseline = (baselineStr !== '' && baselineStr !== null) ? parseInt(baselineStr) : null;

            for (let checkM = 1; checkM <= m; checkM++) {
                const cell = row.querySelector('.matrix-cell[data-month="' + checkM + '"]');
                if (!cell) continue;
                const input = cell.querySelector('.matrix-input');
                if (!input) continue;
                const valStr = input.value.trim();
                if (valStr !== '') {
                    const val = parseInt(valStr);
                    if (checkM === m && currentBaseline !== null) {
                        const diff = val - currentBaseline;
                        if (diff > 0) {
                            if (type === 'bw') bwColSum += diff;
                            else if (type === 'color') colorColSum += diff;
                        }
                    }
                    currentBaseline = val;
                }
            }
        });

        const bwFooterCell = document.querySelector('.matrix-total-bw-m[data-month="' + m + '"]');
        if (bwFooterCell) bwFooterCell.textContent = new Intl.NumberFormat('tr-TR').format(bwColSum);

        const colorFooterCell = document.querySelector('.matrix-total-color-m[data-month="' + m + '"]');
        if (colorFooterCell) colorFooterCell.textContent = new Intl.NumberFormat('tr-TR').format(colorColSum);

        const grandFooterCell = document.querySelector('.matrix-total-grand-m[data-month="' + m + '"]');
        if (grandFooterCell) grandFooterCell.textContent = new Intl.NumberFormat('tr-TR').format(bwColSum + colorColSum);

        grandBwYear += bwColSum;
        grandColorYear += colorColSum;
    }

    const bwYearCell = document.querySelector('.matrix-total-bw-year');
    if (bwYearCell) bwYearCell.textContent = new Intl.NumberFormat('tr-TR').format(grandBwYear);

    const colorYearCell = document.querySelector('.matrix-total-color-year');
    if (colorYearCell) colorYearCell.textContent = new Intl.NumberFormat('tr-TR').format(grandColorYear);

    const grandYearCell = document.querySelector('.matrix-total-grand-year');
    if (grandYearCell) grandYearCell.textContent = new Intl.NumberFormat('tr-TR').format(grandBwYear + grandColorYear);
}

function saveMatrixChanges() {
    const changedInputs = document.querySelectorAll('.matrix-input.is-changed');
    if (changedInputs.length === 0) {
        alert('Kaydedilecek bir değişiklik bulunmuyor.');
        return;
    }

    const saveBtn = document.getElementById('saveMatrixBtn');
    const originalBtnHtml = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Kaydediliyor...';

    const changes = [];
    changedInputs.forEach(input => {
        const cell = input.closest('.matrix-cell');
        const row = input.closest('.matrix-row');
        changes.push({
            printer_id: parseInt(row.dataset.printerId),
            counter_type: row.dataset.counterType,
            month: parseInt(cell.dataset.month),
            value: input.value.trim() === '' ? null : parseInt(input.value)
        });
    });

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    fetch("{{ route('printers.readings.matrix-batch') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            year: {{ $year ?? date('Y') }},
            changes: changes
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const toastEl = document.getElementById('matrixToast');
            const toastText = document.getElementById('matrixToastText');
            if (toastText) toastText.textContent = data.message || 'Değişiklikler başarıyla kaydedildi.';
            if (toastEl && typeof bootstrap !== 'undefined') {
                const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
                toast.show();
            }
            setTimeout(() => {
                window.location.href = "{{ route('printers.reports.index', ['period_type' => 'yearly', 'year' => $year ?? date('Y')]) }}";
            }, 750);
        } else {
            alert(data.message || 'Kayıt sırasında bir hata oluştu.');
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalBtnHtml;
        }
    })
    .catch(err => {
        console.error(err);
        alert('Bağlantı hatası: Sunucuya ulaşılamadı veya kayıt başarısız.');
        saveBtn.disabled = false;
        saveBtn.innerHTML = originalBtnHtml;
    });
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.matrix-row').forEach(row => {
        row.querySelectorAll('.matrix-input').forEach(input => {
            input.addEventListener('input', function () {
                recalculateMatrixRow(row);
                recalculateMatrixAllColumns();
                updateMatrixChangeCount();
            });

            input.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                    e.preventDefault();
                    saveMatrixChanges();
                    return;
                }

                const currentCell = input.closest('.matrix-cell');
                const currentMonth = currentCell.dataset.month;
                const currentRow = input.closest('.matrix-row');

                if (e.key === 'Enter' || e.key === 'ArrowDown') {
                    e.preventDefault();
                    let nextRow = currentRow.nextElementSibling;
                    while (nextRow && !nextRow.classList.contains('matrix-row')) {
                        nextRow = nextRow.nextElementSibling;
                    }
                    if (nextRow) {
                        const targetInput = nextRow.querySelector('.matrix-cell[data-month="' + currentMonth + '"] .matrix-input');
                        if (targetInput) {
                            targetInput.focus();
                            targetInput.select();
                        }
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    let prevRow = currentRow.previousElementSibling;
                    while (prevRow && !prevRow.classList.contains('matrix-row')) {
                        prevRow = prevRow.previousElementSibling;
                    }
                    if (prevRow) {
                        const targetInput = prevRow.querySelector('.matrix-cell[data-month="' + currentMonth + '"] .matrix-input');
                        if (targetInput) {
                            targetInput.focus();
                            targetInput.select();
                        }
                    }
                }
            });
        });
    });

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('edit') === '1') {
        toggleMatrixEditMode(true);
    }
});
</script>
@endif
@endpush
@endsection
