<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OpsDock - Yazıcı Sayaç Takip Raporu ({{ $year }})</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 10mm 10mm 10mm;
        }
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #1e293b;
            background-color: #ffffff;
            margin: 0;
            padding: 15px;
        }
        .report-header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .company-title {
            font-size: 16px;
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
            font-size: 10px;
            margin-bottom: 15px;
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
        .row-total-bw { background-color: #e2e8f0; font-weight: 700; }
        .row-total-color { background-color: #e2e8f0; font-weight: 700; color: #1e3a8a; }
        .row-grand-total { background-color: #0f172a !important; color: #ffffff !important; font-weight: 800; font-size: 11px; }
        .kpi-box {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 12px;
            background-color: #f8fafc;
        }
        .kpi-title { font-size: 9px; text-transform: uppercase; color: #64748b; font-weight: 600; }
        .kpi-value { font-size: 15px; font-weight: 800; color: #0f172a; }
        .signature-block {
            margin-top: 25px;
            page-break-inside: avoid;
        }
        .signature-line {
            border-top: 1px dashed #64748b;
            margin-top: 40px;
            padding-top: 5px;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .table-custom th {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .row-grand-total {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <!-- YAZDIRMA AKSİYON BUTONLARI (Yazıcıda Gizlenir) -->
    <div class="no-print d-flex align-items-center justify-content-between p-3 mb-3 bg-light border rounded-3">
        <div>
            <span class="fw-bold text-dark fs-6"><i class="bi bi-printer me-1 text-primary"></i> Yazıcı Sayaç Raporu Çıktı Önizleme</span>
            <span class="text-muted small ms-2">({{ $year }} Yılı Kesim Özeti)</span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary btn-sm fw-bold px-3 py-1.5 shadow-sm">
                <i class="bi bi-printer-fill me-1"></i> Sayfayı Yazdır / PDF Kaydet
            </button>
            <button onclick="window.close()" class="btn btn-outline-secondary btn-sm px-3 py-1.5">
                Kapat
            </button>
        </div>
    </div>

    <!-- BAŞLIK BÖLÜMÜ -->
    <div class="report-header d-flex justify-content-between align-items-end">
        <div>
            <div class="company-title">OpsDock ENTERPRISE A.Ş.</div>
            <div class="report-title">Bilgi Teknolojileri Departmanı &bull; Yazıcı / Fotokopi Sayaç & Kopya Yıllık Raporu</div>
        </div>
        <div class="text-end" style="font-size: 9.5px; color: #475569;">
            <div><strong>Rapor Yılı:</strong> {{ $year }}</div>
            <div><strong>Oluşturulma:</strong> {{ now()->format('d.m.Y H:i') }}</div>
            <div><strong>Sistem:</strong> OpsDock Enterprise v2.4</div>
        </div>
    </div>

    <!-- ÖZET KPI KUTUCUKLARI -->
    <div class="row g-2 mb-3">
        <div class="col-3">
            <div class="kpi-box">
                <div class="kpi-title">Genel Toplam Kopya</div>
                <div class="kpi-value">{{ number_format($report['year_grand_total'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-box">
                <div class="kpi-title">Siyah - Beyaz (S/B) Toplamı</div>
                <div class="kpi-value">{{ number_format($report['year_bw_total'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-box">
                <div class="kpi-title">Renkli Baskı Toplamı</div>
                <div class="kpi-value text-primary">{{ number_format($report['year_color_total'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-3">
            <div class="kpi-box">
                <div class="kpi-title">En Yoğun Cihaz</div>
                <div class="kpi-value text-dark" style="font-size: 13px;">
                    {{ $report['top_printer'] ? $report['top_printer']['printer']->location : '-' }}
                    <span class="small text-muted fw-normal">({{ $report['top_printer'] ? number_format($report['top_printer']['year_total'], 0, ',', '.') : 0 }})</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 1. TABLO: SAYAÇ BAZLI YILLIK MATRİS -->
    <div class="fw-bold mb-1" style="font-size: 11px; color: #1e3a8a;">
        1. SAYAÇ BAZINDA AYLIK KOPYA DAĞILIMI (SİYAH-BEYAZ VE RENKLİ)
    </div>
    <table class="table-custom">
        <thead>
            <tr>
                <th class="text-left" style="width: 150px;">Konum / Cihaz</th>
                <th class="text-left" style="width: 90px;">Model</th>
                <th class="text-center" style="width: 80px;">Seri No</th>
                <th class="text-center" style="width: 50px;">Tür</th>
                @for($m = 1; $m <= 12; $m++)
                    <th class="text-right" style="width: 48px;">{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('M') }}</th>
                @endfor
                <th class="text-right" style="width: 65px;">Toplam</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['rows'] as $r)
                @php $p = $r['printer']; @endphp
                <tr class="{{ $r['label'] === 'Renkli' ? 'row-alt' : '' }}">
                    <td class="text-left fw-semibold">{{ $p->location }}</td>
                    <td class="text-left">{{ $p->model?->name ?? '-' }}</td>
                    <td class="text-center font-monospace">{{ $p->serial_no }}</td>
                    <td class="text-center">{{ $r['label'] }}</td>
                    @for($m = 1; $m <= 12; $m++)
                        <td class="text-right">
                            {{ $r['months'][$m] !== null ? number_format($r['months'][$m], 0, ',', '.') : '-' }}
                        </td>
                    @endfor
                    <td class="text-right fw-bold">{{ number_format($r['year_total'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <!-- S/B Toplamı -->
            <tr class="row-total-bw">
                <td colspan="4" class="text-left">TOPLAM – Siyah/Beyaz</td>
                @for($m = 1; $m <= 12; $m++)
                    <td class="text-right">
                        {{ $report['monthly_totals']['bw'][$m] > 0 ? number_format($report['monthly_totals']['bw'][$m], 0, ',', '.') : '-' }}
                    </td>
                @endfor
                <td class="text-right">{{ number_format($report['year_bw_total'], 0, ',', '.') }}</td>
            </tr>
            <!-- Renkli Toplamı -->
            <tr class="row-total-color">
                <td colspan="4" class="text-left">TOPLAM – Renkli</td>
                @for($m = 1; $m <= 12; $m++)
                    <td class="text-right">
                        {{ $report['monthly_totals']['color'][$m] > 0 ? number_format($report['monthly_totals']['color'][$m], 0, ',', '.') : '-' }}
                    </td>
                @endfor
                <td class="text-right">{{ number_format($report['year_color_total'], 0, ',', '.') }}</td>
            </tr>
            <!-- Genel Toplam -->
            <tr class="row-grand-total">
                <td colspan="4" class="text-left text-uppercase">GENEL TOPLAM</td>
                @for($m = 1; $m <= 12; $m++)
                    <td class="text-right">
                        {{ $report['monthly_totals']['grand'][$m] > 0 ? number_format($report['monthly_totals']['grand'][$m], 0, ',', '.') : '-' }}
                    </td>
                @endfor
                <td class="text-right">{{ number_format($report['year_grand_total'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <!-- 2. TABLO: CİHAZ BAZINDA TOPLAM -->
    <div class="fw-bold mb-1 mt-3" style="font-size: 11px; color: #1e3a8a;">
        2. CİHAZ BAZINDA YILLIK KOPYA DAĞILIMI (SİYAH-BEYAZ + RENKLİ BİRLEŞİK)
    </div>
    <table class="table-custom">
        <thead>
            <tr>
                <th class="text-left" style="width: 170px;">Konum / Cihaz</th>
                <th class="text-left" style="width: 100px;">Model</th>
                <th class="text-center" style="width: 90px;">Seri No</th>
                @for($m = 1; $m <= 12; $m++)
                    <th class="text-right" style="width: 50px;">{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('M') }}</th>
                @endfor
                <th class="text-right" style="width: 70px;">Yıllık Toplam</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['device_totals'] as $dev)
                @php $p = $dev['printer']; @endphp
                <tr>
                    <td class="text-left fw-semibold">{{ $p->location }}</td>
                    <td class="text-left">{{ $p->model?->name ?? '-' }}</td>
                    <td class="text-center font-monospace">{{ $p->serial_no }}</td>
                    @for($m = 1; $m <= 12; $m++)
                        <td class="text-right">
                            {{ $dev['months'][$m] !== null ? number_format($dev['months'][$m], 0, ',', '.') : '-' }}
                        </td>
                    @endfor
                    <td class="text-right fw-bold">{{ number_format($dev['year_total'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="row-grand-total">
                <td colspan="3" class="text-left text-uppercase">GENEL TOPLAM</td>
                @for($m = 1; $m <= 12; $m++)
                    <td class="text-right">
                        {{ $report['monthly_totals']['grand'][$m] > 0 ? number_format($report['monthly_totals']['grand'][$m], 0, ',', '.') : '-' }}
                    </td>
                @endfor
                <td class="text-right">{{ number_format($report['year_grand_total'], 0, ',', '.') }}</td>
            </tr>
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
