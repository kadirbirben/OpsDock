<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Aylık Yazıcı Sayaç Raporu</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; background-color: #f1f5f9; margin: 0; padding: 24px; }
        .email-container { max-width: 680px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; }
        .email-header { background: linear-gradient(135deg, #1e3a8a, #0f172a); padding: 24px 30px; color: #ffffff; }
        .company-name { font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85; }
        .email-title { font-size: 20px; font-weight: 800; margin-top: 4px; margin-bottom: 0; }
        .email-body { padding: 30px; font-size: 14px; line-height: 1.6; color: #334155; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 8px; margin: 15px 0 20px 0; }
        .kpi-cell { background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; text-align: center; }
        .kpi-label { font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .kpi-val { font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 3px; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 12px; }
        .data-table th, .data-table td { border: 1px solid #cbd5e1; padding: 8px 10px; }
        .data-table th { background-color: #1e3a8a; color: #ffffff; text-align: left; }
        .data-table tr.total-row { background-color: #0f172a; color: #ffffff; font-weight: bold; }
        .btn-portal { display: inline-block; background-color: #2563eb; color: #ffffff !important; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: bold; margin-top: 20px; }
        .footer { padding: 20px 30px; background-color: #f8fafc; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <div class="company-name">OpsDock ENTERPRISE A.Ş.</div>
            <h1 class="email-title">Aylık Yazıcı & Fotokopi Sayaç Raporu</h1>
            <div style="font-size: 12px; opacity: 0.8; margin-top: 4px;">
                Dönem: {{ \Carbon\Carbon::create($year, $month, 1)->translatedFormat('F Y') }} (Kesim Günü: 23)
            </div>
        </div>

        <div class="email-body">
            <p>Sayın Yöneticimiz,</p>
            <p>
                <strong>{{ $year }} yılı {{ \Carbon\Carbon::create($year, $month, 1)->translatedFormat('F') }} dönemi</strong> yazıcı ve fotokopi sayaç okumaları tamamlanmış olup aylık kopya tüketim özeti aşağıda bilgilerinize sunulmuştur.
            </p>

            @php
                $monthGrand = $report['monthly_totals']['grand'][$month] ?? 0;
                $monthBw = $report['monthly_totals']['bw'][$month] ?? 0;
                $monthColor = $report['monthly_totals']['color'][$month] ?? 0;
            @endphp

            <table class="kpi-table">
                <tr>
                    <td class="kpi-cell" style="width: 33%;">
                        <div class="kpi-label">Aylık Toplam Kopya</div>
                        <div class="kpi-val">{{ number_format($monthGrand, 0, ',', '.') }}</div>
                    </td>
                    <td class="kpi-cell" style="width: 33%;">
                        <div class="kpi-label">Siyah - Beyaz (S/B)</div>
                        <div class="kpi-val">{{ number_format($monthBw, 0, ',', '.') }}</div>
                    </td>
                    <td class="kpi-cell" style="width: 33%;">
                        <div class="kpi-label">Renkli Baskı</div>
                        <div class="kpi-val" style="color: #2563eb;">{{ number_format($monthColor, 0, ',', '.') }}</div>
                    </td>
                </tr>
            </table>

            <h3 style="font-size: 14px; margin-bottom: 8px; color: #1e3a8a;">Cihaz Bazında Dönem Kullanımı</h3>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Konum / Cihaz</th>
                        <th>Model</th>
                        <th style="text-align: right;">Bu Ay Kopya</th>
                        <th style="text-align: right;">Yıllık Kümülatif</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($report['device_totals'] as $dev)
                        <tr>
                            <td><strong>{{ $dev['printer']->location }}</strong></td>
                            <td>{{ $dev['printer']->model?->name ?? '-' }}</td>
                            <td style="text-align: right; font-weight: bold;">
                                {{ $dev['months'][$month] !== null ? number_format($dev['months'][$month], 0, ',', '.') : '-' }}
                            </td>
                            <td style="text-align: right; color: #64748b;">
                                {{ number_format($dev['year_total'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="2">GENEL TOPLAM</td>
                        <td style="text-align: right; color: #fbbf24;">{{ number_format($monthGrand, 0, ',', '.') }}</td>
                        <td style="text-align: right;">{{ number_format($report['year_grand_total'], 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>

            <p style="margin-top: 15px; font-size: 12.5px; color: #64748b;">
                <i class="bi bi-paperclip"></i> Detaylı 3 sayfalı yönetim raporu (Özet matrisi, cihaz toplamları ve tekil okuma logları) ekteki Excel dosyasında yer almaktadır.
            </p>

            <div style="text-align: center; margin-top: 25px;">
                <a href="{{ route('printers.reports.index', ['year' => $year]) }}" class="btn-portal">
                    OpsDock Sayaç Takip Modülünü Aç →
                </a>
            </div>
        </div>

        <div class="footer">
            Bu e-posta OpsDock Enterprise Yazıcı Sayaç Takip Servisi tarafından otomatik olarak üretilmiştir.<br>
            Tersane Bilgi Teknolojileri Departmanı &bull; &copy; {{ date('Y') }}
        </div>
    </div>
</body>
</html>
