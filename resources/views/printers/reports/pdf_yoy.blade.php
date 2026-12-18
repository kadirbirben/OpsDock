<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OpsDock - Yıllık Kıyaslamalı Hizmet ve Performans Analizi ({{ $prevYear }} vs {{ $year }})</title>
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
        .table-custom th.sub-th-prev {
            background-color: #2563eb !important;
            color: #ffffff !important;
        }
        .table-custom th.sub-th-curr {
            background-color: #d97706 !important;
            color: #ffffff !important;
        }
        .table-custom th.sub-th-diff {
            background-color: #475569 !important;
            color: #ffffff !important;
        }
        .table-custom td.text-left { text-align: left; }
        .table-custom td.text-right { text-align: right; }
        .table-custom td.text-center { text-align: center; }
        .row-alt { background-color: #f8fafc; }
        .row-grand-total { background-color: #0f172a !important; color: #ffffff !important; font-weight: 800; }
        .badge-kpi {
            display: inline-block;
            padding: 2px 6px;
            font-size: 8.5px;
            font-weight: 700;
            border-radius: 4px;
        }
        .kpi-card {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 12px;
            background: #f8fafc;
        }
        .audit-box {
            background: #eff6ff;
            border-left: 4px solid #2563eb;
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
            <span class="text-secondary small">Bu rapor yatay A4 formatında yönetici sunumu ve denetim standartlarına uygun hazırlanmıştır.</span>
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
            <div class="report-title">📊 3. YILLIK KIYASLAMALI HİZMET VE PERFORMANS ANALİZİ</div>
            <div class="text-muted small">Karşılaştırma Dönemi: {{ $prevYear }} (Önceki Yıl) vs. {{ $year }} (Cari Yıl)</div>
        </div>
        <div class="text-end">
            <div class="fw-bold text-dark">Rapor No: OpsDock-YOY-{{ $prevYear }}-{{ $year }}</div>
            <div class="text-muted small">Oluşturulma: {{ now()->format('d.m.Y H:i') }}</div>
            <div class="text-muted small">Hazırlayan: Bilgi Teknolojileri Departmanı</div>
        </div>
    </div>

    <!-- KPI ÖZET KARTLARI -->
    <div class="row g-2 mb-3">
        <div class="col-3">
            <div class="kpi-card">
                <div class="text-muted small text-uppercase fw-bold">Cari Yıl ({{ $year }}) Toplam</div>
                <div class="h5 fw-bold text-dark mb-0">{{ number_format($yoyReport['totals']['curr_total'], 0, ',', '.') }} sayfa</div>
                <div class="text-muted" style="font-size: 8.5px;">S/B: {{ number_format($yoyReport['totals']['curr_bw'], 0, ',', '.') }} | Renkli: {{ number_format($yoyReport['totals']['curr_color'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-card">
                <div class="text-muted small text-uppercase fw-bold">Önceki Yıl ({{ $prevYear }}) Toplam</div>
                <div class="h5 fw-bold text-secondary mb-0">{{ number_format($yoyReport['totals']['prev_total'], 0, ',', '.') }} sayfa</div>
                <div class="text-muted" style="font-size: 8.5px;">S/B: {{ number_format($yoyReport['totals']['prev_bw'], 0, ',', '.') }} | Renkli: {{ number_format($yoyReport['totals']['prev_color'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-card">
                <div class="text-muted small text-uppercase fw-bold">Yıllık Hacim Değişimi (YoY)</div>
                @php $cDiff = $yoyReport['totals']['diff_copies']; @endphp
                <div class="h5 fw-bold {{ $cDiff <= 0 ? 'text-success' : 'text-danger' }} mb-0">
                    {{ ($cDiff >= 0 ? '+' : '') . number_format($cDiff, 0, ',', '.') }} sayfa
                </div>
                <div class="text-muted" style="font-size: 8.5px;">Fark Oranı: {{ ($yoyReport['totals']['diff_pct'] >= 0 ? '+' : '') . $yoyReport['totals']['diff_pct'] }}%</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-card">
                <div class="text-muted small text-uppercase fw-bold">Renkli Baskı Oranı Kıyaslaması</div>
                @php $rDiff = $yoyReport['totals']['diff_color_ratio']; @endphp
                <div class="h5 fw-bold {{ $rDiff <= 0 ? 'text-success' : 'text-danger' }} mb-0">
                    %{{ $yoyReport['totals']['prev_color_ratio'] }} &rarr; %{{ $yoyReport['totals']['curr_color_ratio'] }}
                </div>
                <div class="text-muted" style="font-size: 8.5px;">Değişim: {{ ($rDiff > 0 ? '+' : '') . $rDiff }} puan ({{ $rDiff <= 0 ? 'Optimizasyon' : 'Artış' }})</div>
            </div>
        </div>
    </div>

    <!-- YÖNETİCİ & DENETÇİ ANALİZ NOTU -->
    <div class="audit-box">
        <div class="fw-bold text-primary mb-1">
            <i class="bi bi-shield-check me-1"></i> YÖNETİCİ & DENETÇİ ANALİTİK DEĞERLENDİRME NOTU
        </div>
        <div class="text-dark" style="font-size: 9.5px; line-height: 1.45;">
            {{ $yoyReport['summary_text'] }}
        </div>
    </div>

    <!-- TABLO 1: AYLIK KARŞILAŞTIRMALI BASKI MATRİSİ -->
    <div class="fw-bold text-dark mb-1" style="font-size: 11px;">
        1. AYLIK KARŞILAŞTIRMALI BASKI VE RENKLİ ORAN MATRİSİ (12 AY)
    </div>
    <table class="table-custom">
        <thead>
            <tr>
                <th rowspan="2" style="width: 80px;">Ay</th>
                <th colspan="4" class="sub-th-prev">Önceki Yıl ({{ $prevYear }})</th>
                <th colspan="4" class="sub-th-curr">Cari Yıl ({{ $year }})</th>
                <th colspan="3" class="sub-th-diff">Yıllık Değişim (YoY)</th>
            </tr>
            <tr>
                <!-- Önceki Yıl -->
                <th class="sub-th-prev" style="width: 65px;">S/B</th>
                <th class="sub-th-prev" style="width: 65px;">Renkli</th>
                <th class="sub-th-prev" style="width: 70px;">Toplam</th>
                <th class="sub-th-prev" style="width: 60px;">Renkli %</th>
                <!-- Cari Yıl -->
                <th class="sub-th-curr" style="width: 65px;">S/B</th>
                <th class="sub-th-curr" style="width: 65px;">Renkli</th>
                <th class="sub-th-curr" style="width: 70px;">Toplam</th>
                <th class="sub-th-curr" style="width: 60px;">Renkli %</th>
                <!-- Değişim -->
                <th class="sub-th-diff" style="width: 70px;">Kopya Farkı</th>
                <th class="sub-th-diff" style="width: 55px;">Hacim %</th>
                <th class="sub-th-diff" style="width: 65px;">Renkli Farkı</th>
            </tr>
        </thead>
        <tbody>
            @foreach($yoyReport['months'] as $m)
                @php
                    $mDiff = $m['diff_color_ratio'];
                    $cDiffMonth = $m['diff_copies'];
                @endphp
                <tr class="{{ $loop->even ? 'row-alt' : '' }}">
                    <td class="text-left fw-bold">{{ $m['name'] }}</td>
                    <!-- Önceki Yıl -->
                    <td class="text-right">{{ number_format($m['prev_bw'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($m['prev_color'], 0, ',', '.') }}</td>
                    <td class="text-right fw-semibold">{{ number_format($m['prev_total'], 0, ',', '.') }}</td>
                    <td class="text-right">%{{ number_format($m['prev_color_ratio'], 1) }}</td>
                    <!-- Cari Yıl -->
                    <td class="text-right">{{ number_format($m['curr_bw'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($m['curr_color'], 0, ',', '.') }}</td>
                    <td class="text-right fw-semibold">{{ number_format($m['curr_total'], 0, ',', '.') }}</td>
                    <td class="text-right fw-bold text-primary">%{{ number_format($m['curr_color_ratio'], 1) }}</td>
                    <!-- Değişim -->
                    <td class="text-right {{ $cDiffMonth <= 0 ? 'text-success' : 'text-danger' }}">
                        {{ ($cDiffMonth >= 0 ? '+' : '') . number_format($cDiffMonth, 0, ',', '.') }}
                    </td>
                    <td class="text-right">
                        {{ $m['diff_pct'] !== null ? (($m['diff_pct'] >= 0 ? '+' : '') . $m['diff_pct'] . '%') : '-' }}
                    </td>
                    <td class="text-right fw-bold {{ $mDiff !== null ? ($mDiff <= 0 ? 'text-success' : 'text-danger') : '' }}">
                        {{ $mDiff !== null ? (($mDiff > 0 ? '+' : '') . $mDiff . ' puan') : '-' }}
                    </td>
                </tr>
            @endforeach
            <!-- TOPLAM SATIRI -->
            <tr class="row-grand-total">
                <td class="text-left">GENEL TOPLAM</td>
                <!-- Önceki Yıl -->
                <td class="text-right">{{ number_format($yoyReport['totals']['prev_bw'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($yoyReport['totals']['prev_color'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($yoyReport['totals']['prev_total'], 0, ',', '.') }}</td>
                <td class="text-right">%{{ number_format($yoyReport['totals']['prev_color_ratio'], 1) }}</td>
                <!-- Cari Yıl -->
                <td class="text-right">{{ number_format($yoyReport['totals']['curr_bw'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($yoyReport['totals']['curr_color'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($yoyReport['totals']['curr_total'], 0, ',', '.') }}</td>
                <td class="text-right">%{{ number_format($yoyReport['totals']['curr_color_ratio'], 1) }}</td>
                <!-- Değişim -->
                <td class="text-right">
                    {{ ($yoyReport['totals']['diff_copies'] >= 0 ? '+' : '') . number_format($yoyReport['totals']['diff_copies'], 0, ',', '.') }}
                </td>
                <td class="text-right">
                    {{ ($yoyReport['totals']['diff_pct'] >= 0 ? '+' : '') . $yoyReport['totals']['diff_pct'] }}%
                </td>
                <td class="text-right">
                    {{ ($yoyReport['totals']['diff_color_ratio'] > 0 ? '+' : '') . $yoyReport['totals']['diff_color_ratio'] }} puan
                </td>
            </tr>
        </tbody>
    </table>

    <!-- TABLO 2: CİHAZ VE LOKASYON BAZLI KIYASLAMA -->
    <div class="fw-bold text-dark mb-1 mt-2" style="font-size: 11px;">
        2. CİHAZ VE LOKASYON BAZLI YILLIK GELİŞİM VE DAĞILIM MATRİSİ
    </div>
    <table class="table-custom">
        <thead>
            <tr>
                <th rowspan="2" style="width: 140px;">Lokasyon / Birim</th>
                <th rowspan="2" style="width: 90px;">Model</th>
                <th rowspan="2" style="width: 80px;">Seri No</th>
                <th colspan="4" class="sub-th-prev">Önceki Yıl ({{ $prevYear }})</th>
                <th colspan="4" class="sub-th-curr">Cari Yıl ({{ $year }})</th>
                <th colspan="2" class="sub-th-diff">YoY Değişim</th>
            </tr>
            <tr>
                <th class="sub-th-prev" style="width: 55px;">S/B</th>
                <th class="sub-th-prev" style="width: 55px;">Renkli</th>
                <th class="sub-th-prev" style="width: 60px;">Toplam</th>
                <th class="sub-th-prev" style="width: 50px;">Renkli %</th>
                <th class="sub-th-curr" style="width: 55px;">S/B</th>
                <th class="sub-th-curr" style="width: 55px;">Renkli</th>
                <th class="sub-th-curr" style="width: 60px;">Toplam</th>
                <th class="sub-th-curr" style="width: 50px;">Renkli %</th>
                <th class="sub-th-diff" style="width: 65px;">Hacim Farkı</th>
                <th class="sub-th-diff" style="width: 65px;">Renkli Puan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($yoyReport['devices'] as $d)
                @php
                    $p = $d['printer'];
                    $dDiff = $d['diff_color_ratio'];
                @endphp
                <tr class="{{ $loop->even ? 'row-alt' : '' }}">
                    <td class="text-left fw-semibold">{{ $p->location }}</td>
                    <td class="text-left text-muted">{{ $p->model?->name ?? '-' }}</td>
                    <td class="text-center font-monospace">{{ $p->serial_no }}</td>
                    <!-- Önceki Yıl -->
                    <td class="text-right">{{ number_format($d['prev_bw'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ $p->has_color ? number_format($d['prev_color'], 0, ',', '.') : '-' }}</td>
                    <td class="text-right fw-semibold">{{ number_format($d['prev_total'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ $p->has_color && $d['prev_total'] > 0 ? '%' . number_format($d['prev_color_ratio'], 1) : '-' }}</td>
                    <!-- Cari Yıl -->
                    <td class="text-right">{{ number_format($d['curr_bw'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ $p->has_color ? number_format($d['curr_color'], 0, ',', '.') : '-' }}</td>
                    <td class="text-right fw-semibold">{{ number_format($d['curr_total'], 0, ',', '.') }}</td>
                    <td class="text-right fw-bold">{{ $p->has_color && $d['curr_total'] > 0 ? '%' . number_format($d['curr_color_ratio'], 1) : '-' }}</td>
                    <!-- YoY Fark -->
                    <td class="text-right {{ $d['diff_copies'] <= 0 ? 'text-success' : 'text-danger' }}">
                        {{ ($d['diff_copies'] >= 0 ? '+' : '') . number_format($d['diff_copies'], 0, ',', '.') }}
                    </td>
                    <td class="text-right fw-bold {{ $dDiff !== null ? ($dDiff <= 0 ? 'text-success' : 'text-danger') : '' }}">
                        {{ $dDiff !== null ? (($dDiff > 0 ? '+' : '') . $dDiff . ' puan') : '-' }}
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
