<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OpsDock - Kurumsal Renkli Baskı Hedefi ve Gerçekleşme Raporu ({{ $year }})</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 10mm 10mm 10mm;
        }
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            background-color: #ffffff;
            margin: 0;
            padding: 15px;
        }
        .report-header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .company-title {
            font-size: 15px;
            font-weight: 800;
            color: #1e3a8a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .report-title {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
        }
        .table-custom {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5px;
            margin-bottom: 12px;
        }
        .table-custom th, .table-custom td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
        }
        .table-custom th {
            background-color: #1e3a8a !important;
            color: #ffffff !important;
            font-weight: 700;
            text-align: center;
        }
        .table-custom td.text-left { text-align: left; }
        .table-custom td.text-right { text-align: right; }
        .table-custom td.text-center { text-align: center; }
        .row-alt { background-color: #f8fafc; }
        .row-grand-total { background-color: #0f172a !important; color: #ffffff !important; font-weight: 800; }
        .kpi-card {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 12px;
            background: #f8fafc;
        }
        .audit-box {
            background: #f0fdf4;
            border-left: 4px solid #059669;
            padding: 8px 12px;
            margin-bottom: 12px;
            border-radius: 4px;
        }
        .signature-block {
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .signature-line {
            border-top: 1px dashed #64748b;
            margin-top: 35px;
            padding-top: 4px;
            font-size: 9px;
            color: #64748b;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .table-custom th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .row-grand-total { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .audit-box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>

    <!-- YAZDIRMA BUTONU -->
    <div class="no-print d-flex justify-content-between align-items-center mb-3 p-2 bg-light border rounded">
        <div>
            <i class="bi bi-info-circle text-primary me-1"></i>
            <span class="text-secondary small">Bu hedef analiz raporu kurumsal bütçe ve toner optimizasyon standartlarına uygun hazırlanmıştır.</span>
        </div>
        <div>
            <button onclick="window.print()" class="btn btn-primary btn-sm px-3 fw-bold">
                <i class="bi bi-printer me-1"></i> Raporu Yazdır / PDF Kaydet
            </button>
            <button onclick="window.close()" class="btn btn-secondary btn-sm px-3 ms-2">
                Kapat
            </button>
        </div>
    </div>

    <!-- ÜST BAŞLIK -->
    <div class="report-header d-flex justify-content-between align-items-center">
        <div>
            <div class="company-title">OpsDock &bull; YAZICI SAYAÇ TAKİP SİSTEMİ (OpsDock)</div>
            <div class="report-title">🎯 KURUMSAL RENKLİ BASKI HEDEFİ VE GERÇEKLEŞME RAPORU ({{ $year }})</div>
            <div class="text-muted small">Politika Kuralı: Toplam Çıktı İçinde En Fazla %{{ $targetReport['target_color_ratio'] }} Renkli Tavanı</div>
        </div>
        <div class="text-end">
            <div class="fw-bold text-dark">Rapor No: OpsDock-TARGET-{{ $year }}</div>
            <div class="text-muted small">Oluşturulma: {{ now()->format('d.m.Y H:i') }}</div>
            <div class="text-muted small">Hazırlayan: Bilgi Teknolojileri Departmanı</div>
        </div>
    </div>

    <!-- KPI ÖZET KARTLARI -->
    @php $totals = $targetReport['totals']; @endphp
    <div class="row g-2 mb-3">
        <div class="col-3">
            <div class="kpi-card">
                <div class="text-muted small text-uppercase fw-bold">Yıllık Toplam Baskı</div>
                <div class="h5 fw-bold text-dark mb-0">{{ number_format($totals['total'], 0, ',', '.') }} sayfa</div>
                <div class="text-muted" style="font-size: 8.5px;">S/B: {{ number_format($totals['bw'], 0, ',', '.') }} | Renkli: {{ number_format($totals['color'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-card">
                <div class="text-muted small text-uppercase fw-bold">Gerçekleşen Renkli Oranı</div>
                <div class="h5 fw-bold {{ $totals['is_compliant'] ? 'text-success' : 'text-danger' }} mb-0">
                    %{{ number_format($totals['color_ratio'], 1) }}
                </div>
                <div class="text-muted" style="font-size: 8.5px;">Hedef Tavan: %{{ $totals['target_color_ratio'] }} (Sapma: {{ ($totals['ratio_deviation'] >= 0 ? '+' : '') . $totals['ratio_deviation'] }} puan)</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-card">
                <div class="text-muted small text-uppercase fw-bold">%{{ $totals['target_color_ratio'] }} Hedef Tavan Sayfası</div>
                <div class="h5 fw-bold text-primary mb-0">{{ number_format($totals['target_color_copies'], 0, ',', '.') }} sayfa</div>
                <div class="text-muted" style="font-size: 8.5px;">Tolerans Dahilindeki Azami Renkli</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-card">
                <div class="text-muted small text-uppercase fw-bold">Net Sayfa Sapması / Uyum</div>
                <div class="h5 fw-bold {{ $totals['copy_deviation'] <= 0 ? 'text-success' : 'text-danger' }} mb-0">
                    {{ ($totals['copy_deviation'] >= 0 ? '+' : '') . number_format($totals['copy_deviation'], 0, ',', '.') }} sayfa
                </div>
                <div class="text-muted" style="font-size: 8.5px;">Uyumlu Ay: {{ $totals['compliant_months'] }} / {{ $totals['active_months'] }} Ay</div>
            </div>
        </div>
    </div>

    <!-- AÇIKLAYICI YÖNETİM & DENETÇİ NOTU -->
    <div class="audit-box">
        <div class="fw-bold text-success mb-1">
            <i class="bi bi-shield-check me-1"></i> YÖNETİCİ & BİLGİLENDİRME DEĞERLENDİRME NOTU
        </div>
        <div class="text-dark" style="font-size: 9.5px; line-height: 1.45;">
            {{ $targetReport['summary_text'] }}
        </div>
    </div>

    <!-- TABLO 1: AYLIK HEDEF VE GERÇEKLEŞME MATRİSİ -->
    <div class="fw-bold text-dark mb-1" style="font-size: 11px;">
        1. AYLIK HEDEF GERÇEKLEŞME VE SAPMA MATRİSİ (12 AY)
    </div>
    <table class="table-custom">
        <thead>
            <tr>
                <th style="width: 80px;">Ay</th>
                <th style="width: 70px;">S/B Baskı</th>
                <th style="width: 70px;">Renkli Baskı</th>
                <th style="width: 75px;">Toplam Baskı</th>
                <th style="width: 65px;">Renkli Oranı (%)</th>
                <th style="width: 75px;">Hedef Tavan (%{{ $targetReport['target_color_ratio'] }})</th>
                <th style="width: 75px;">Sayfa Sapması</th>
                <th style="width: 70px;">Puan Sapması</th>
                <th style="width: 90px;">Uyum Durumu</th>
            </tr>
        </thead>
        <tbody>
            @foreach($targetReport['months'] as $m)
                @php
                    $cDev = $m['copy_deviation'];
                    $rDev = $m['ratio_deviation'];
                @endphp
                <tr class="{{ $loop->even ? 'row-alt' : '' }}">
                    <td class="text-left fw-bold">{{ $m['name'] }}</td>
                    <td class="text-right">{{ number_format($m['bw'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($m['color'], 0, ',', '.') }}</td>
                    <td class="text-right fw-semibold">{{ number_format($m['total'], 0, ',', '.') }}</td>
                    <td class="text-right fw-bold {{ $m['total'] > 0 ? ($m['is_compliant'] ? 'text-success' : 'text-danger') : '' }}">
                        {{ $m['total'] > 0 ? ('%' . number_format($m['color_ratio'], 1)) : '-' }}
                    </td>
                    <td class="text-right">{{ $m['total'] > 0 ? number_format($m['target_color_copies'], 0, ',', '.') : '-' }}</td>
                    <td class="text-right {{ $m['total'] > 0 ? ($cDev <= 0 ? 'text-success' : 'text-danger fw-bold') : '' }}">
                        {{ $m['total'] > 0 ? (($cDev >= 0 ? '+' : '') . number_format($cDev, 0, ',', '.')) : '-' }}
                    </td>
                    <td class="text-right {{ $m['total'] > 0 ? ($rDev <= 0 ? 'text-success' : 'text-danger') : '' }}">
                        {{ $m['total'] > 0 ? (($rDev >= 0 ? '+' : '') . number_format($rDev, 1) . ' puan') : '-' }}
                    </td>
                    <td class="text-center fw-bold {{ $m['total'] > 0 ? ($m['is_compliant'] ? 'text-success' : 'text-danger') : 'text-muted' }}">
                        @if($m['total'] == 0)
                            -
                        @elseif($m['is_compliant'])
                            Uyumlu (Hedef İçi)
                        @else
                            Hedef Aşımı
                        @endif
                    </td>
                </tr>
            @endforeach
            <!-- TOPLAM SATIRI -->
            <tr class="row-grand-total">
                <td class="text-left">GENEL TOPLAM</td>
                <td class="text-right">{{ number_format($totals['bw'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totals['color'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($totals['total'], 0, ',', '.') }}</td>
                <td class="text-right">%{{ number_format($totals['color_ratio'], 1) }}</td>
                <td class="text-right">{{ number_format($totals['target_color_copies'], 0, ',', '.') }}</td>
                <td class="text-right">{{ ($totals['copy_deviation'] >= 0 ? '+' : '') . number_format($totals['copy_deviation'], 0, ',', '.') }}</td>
                <td class="text-right">{{ ($totals['ratio_deviation'] >= 0 ? '+' : '') . number_format($totals['ratio_deviation'], 1) }} puan</td>
                <td class="text-center">{{ $totals['is_compliant'] ? 'Hedefe Uyumlu' : 'Hedef Aşımı' }}</td>
            </tr>
        </tbody>
    </table>

    <!-- TABLO 2: CİHAZ VE LOKASYON BAZLI HEDEF KARNESİ -->
    <div class="fw-bold text-dark mb-1 mt-2" style="font-size: 11px;">
        2. CİHAZ VE LOKASYON BAZLI HEDEF VE SAPMA KARNESİ
    </div>
    <table class="table-custom">
        <thead>
            <tr>
                <th style="width: 140px;">Lokasyon / Birim</th>
                <th style="width: 90px;">Model</th>
                <th style="width: 80px;">Seri No</th>
                <th style="width: 65px;">S/B</th>
                <th style="width: 65px;">Renkli</th>
                <th style="width: 70px;">Toplam</th>
                <th style="width: 65px;">Renkli %</th>
                <th style="width: 75px;">Hedef Tavan (%{{ $targetReport['target_color_ratio'] }})</th>
                <th style="width: 75px;">Sayfa Sapması</th>
                <th style="width: 80px;">Uyum Durumu</th>
            </tr>
        </thead>
        <tbody>
            @foreach($targetReport['devices'] as $d)
                @php
                    $p = $d['printer'];
                    $dDev = $d['copy_deviation'];
                @endphp
                <tr class="{{ $loop->even ? 'row-alt' : '' }}">
                    <td class="text-left fw-semibold">{{ $p->location }}</td>
                    <td class="text-left text-muted">{{ $p->model?->name ?? '-' }}</td>
                    <td class="text-center font-monospace">{{ $p->serial_no }}</td>
                    <td class="text-right">{{ number_format($d['bw'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ $p->has_color ? number_format($d['color'], 0, ',', '.') : '-' }}</td>
                    <td class="text-right fw-semibold">{{ number_format($d['total'], 0, ',', '.') }}</td>
                    <td class="text-right fw-bold">{{ $p->has_color && $d['total'] > 0 ? '%' . number_format($d['color_ratio'], 1) : '-' }}</td>
                    <td class="text-right">{{ $p->has_color && $d['total'] > 0 ? number_format($d['target_color_copies'], 0, ',', '.') : '-' }}</td>
                    <td class="text-right {{ $p->has_color && $d['total'] > 0 ? ($dDev <= 0 ? 'text-success' : 'text-danger fw-bold') : '' }}">
                        {{ $p->has_color && $d['total'] > 0 ? (($dDev >= 0 ? '+' : '') . number_format($dDev, 0, ',', '.')) : '-' }}
                    </td>
                    <td class="text-center fw-bold">
                        @if(!$p->has_color)
                            <span class="text-muted">S/B Cihaz</span>
                        @elseif($d['total'] == 0)
                            <span class="text-muted">-</span>
                        @elseif($d['is_compliant'])
                            <span class="text-success">Uyumlu</span>
                        @else
                            <span class="text-danger">Hedef Aşımı</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- İMZA BÖLÜMÜ -->
    <div class="row signature-block text-center pt-2">
        <div class="col-4">
            <div class="fw-bold text-dark">Raporu Hazırlayan</div>
            <div class="text-muted small">Bilgi Teknolojileri Departmanı</div>
            <div class="signature-line">İmza / Tarih</div>
        </div>
        <div class="col-4">
            <div class="fw-bold text-dark">Kontrol Eden</div>
            <div class="text-muted small">BT Yöneticisi</div>
            <div class="signature-line">İmza / Tarih</div>
        </div>
        <div class="col-4">
            <div class="fw-bold text-dark">Onaylayan</div>
            <div class="text-muted small">Mali İşler & Yönetim</div>
            <div class="signature-line">İmza / Tarih</div>
        </div>
    </div>

</body>
</html>
