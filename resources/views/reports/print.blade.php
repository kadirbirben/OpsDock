<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>{{ $meta['title'] }} - {{ $periodLabel }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm 12mm 15mm;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 10.5px;
            color: #1e293b;
            margin: 0;
            padding: 0;
            background: #ffffff;
            line-height: 1.4;
        }
        .header-box {
            background-color: #0f2942;
            color: #ffffff;
            border-radius: 8px;
            padding: 14px 18px;
            margin-bottom: 16px;
        }
        .brand-title {
            font-size: 15px;
            font-weight: 900;
            letter-spacing: 0.5px;
            margin: 0;
            color: #ffffff;
        }
        .report-title {
            font-size: 12px;
            font-weight: 800;
            color: #f59e0b;
            margin-top: 2px;
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        .report-sub {
            font-size: 10px;
            color: #cbd5e1;
        }
        .badge-sec {
            display: inline-block;
            font-size: 8px;
            font-weight: bold;
            padding: 2px 6px;
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 4px;
            color: #ffffff;
            margin-left: 6px;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin-bottom: 16px;
        }
        .kpi-card {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #f8fafc;
            padding: 8px;
            text-align: center;
        }
        .kpi-lbl {
            font-size: 8.5px;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
        }
        .kpi-val {
            font-size: 18px;
            font-weight: 900;
            color: #0f172a;
            margin-top: 2px;
            margin-bottom: 2px;
        }
        .section-header {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-bottom: none;
            border-top-left-radius: 6px;
            border-top-right-radius: 6px;
            padding: 6px 10px;
            font-size: 10px;
            font-weight: 800;
            color: #0f2942;
            text-transform: uppercase;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 14px;
            border: 1px solid #cbd5e1;
            border-bottom-left-radius: 6px;
            border-bottom-right-radius: 6px;
        }
        .data-table th {
            background: #f8fafc;
            color: #475569;
            font-weight: 800;
            padding: 6px 8px;
            border-bottom: 1px solid #cbd5e1;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
        }
        .data-table td {
            padding: 5.5px 8px;
            border-bottom: 1px solid #f1f5f9;
        }
        .data-table tr:last-child td {
            border-bottom: none;
        }
        .progress-bar-bg {
            width: 100px;
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
            display: inline-block;
        }
        .progress-bar-fill {
            height: 100%;
            background: #0284c7;
            border-radius: 3px;
        }
        .sig-container {
            width: 100%;
            margin-top: 14px;
            border-top: 1.5px solid #94a3b8;
            padding-top: 10px;
        }
        .sig-box {
            width: 31%;
            display: inline-block;
            vertical-align: top;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #ffffff;
            padding: 8px 10px;
            box-sizing: border-box;
            min-height: 100px;
        }
        .sig-box-mid {
            margin-left: 2.5%;
            margin-right: 2.5%;
        }
        .sig-title {
            font-size: 9.5px;
            font-weight: 900;
            text-align: center;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-bottom: 6px;
            color: #0f172a;
            text-transform: uppercase;
        }
        .sig-field {
            font-size: 9px;
            color: #475569;
            margin-bottom: 4px;
        }
        .sig-field span {
            color: #cbd5e1;
        }
        .sig-bottom {
            margin-top: 18px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 4px;
            font-size: 8px;
            color: #64748b;
        }
        .footer-note {
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
            padding-top: 4px;
            margin-top: 8px;
        }
    </style>
</head>
<body>

    <!-- ANTET -->
    <div class="header-box">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 55px; vertical-align: middle;">
                    @if(!empty($logoDataUri))
                        <div style="background: #ffffff; padding: 3px; border-radius: 6px; width: 44px; height: 44px; text-align: center;">
                            <img src="{{ $logoDataUri }}" style="max-height: 38px; max-width: 40px; vertical-align: middle;">
                        </div>
                    @else
                        <div style="background: #ffffff; color: #0f2942; font-weight: 900; font-size: 16px; width: 44px; height: 44px; line-height: 44px; text-align: center; border-radius: 6px;">YS</div>
                    @endif
                </td>
                <td style="vertical-align: middle; padding-left: 10px;">
                    <div class="brand-title">OpsDock <span class="badge-sec">HİZMETE ÖZEL</span></div>
                    <div class="report-title">{{ $meta['title'] }}</div>
                    <div class="report-sub">{{ $meta['subtitle'] }}</div>
                </td>
                <td style="text-align: right; vertical-align: middle; font-size: 9.5px; line-height: 1.5;">
                    <div style="background: rgba(0,0,0,0.25); padding: 6px 10px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.1); display: inline-block; text-align: right;">
                        <div>Rapor No: <strong style="color: #f59e0b;">{{ $meta['reportNo'] }}</strong></div>
                        <div>Dönem: <strong>{{ $periodLabel }}</strong></div>
                        <div>Tarih: <strong>{{ $reportDate }}</strong></div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- 4 KPI KUTUSU -->
    <table class="kpi-table">
        <tr>
            <td style="width: 25%;">
                <div class="kpi-card">
                    <div class="kpi-lbl">Toplam Talep</div>
                    <div class="kpi-val">{{ $totalCount }}</div>
                    <div style="font-size: 8px; color: #94a3b8;">Dönem içi açılan</div>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="kpi-card" style="background: #f0fdf4; border-color: #bbf7d0;">
                    <div class="kpi-lbl" style="color: #166534;">Çözülen / Kapalı</div>
                    <div class="kpi-val" style="color: #15803d;">{{ $solvedCount }}</div>
                    <div style="font-size: 8px; color: #16a34a;">İşlemi tamamlanan</div>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="kpi-card" style="background: #eff6ff; border-color: #bfdbfe;">
                    <div class="kpi-lbl" style="color: #1e40af;">Aktif İşlemde</div>
                    <div class="kpi-val" style="color: #1d4ed8;">{{ $activeCount }}</div>
                    <div style="font-size: 8px; color: #2563eb;">Süreç devam eden</div>
                </div>
            </td>
            <td style="width: 25%;">
                <div class="kpi-card" style="background: #fffbeb; border-color: #fde68a;">
                    <div class="kpi-lbl" style="color: #92400e;">Çözüm Başarısı</div>
                    <div class="kpi-val" style="color: #b45309;">%{{ $successRate }}</div>
                    <div style="font-size: 8px; color: #d97706;">Hedef: %85+</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- HİZMET TÜRLERİ TABLOSU -->
    <div class="section-header">Hizmet Türleri & Talep Dağılımı Analizi ({{ count($categories) }} Kalem)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 45%;">Hizmet Türü (Kategori)</th>
                <th style="text-align: right; width: 20%;">Talep Adedi</th>
                <th style="text-align: right; width: 15%;">Pay (%)</th>
                <th style="text-align: center; width: 20%;">Dağılım</th>
            </tr>
        </thead>
        <tbody>
            @forelse($categories as $cat)
            <tr>
                <td style="font-weight: bold; color: #0f172a;">{{ $cat['name'] }}</td>
                <td style="text-align: right; font-weight: bold; color: #0284c7;">{{ $cat['count'] }} Adet</td>
                <td style="text-align: right; font-weight: bold;">%{{ $cat['percentage'] }}</td>
                <td style="text-align: center;">
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fill" style="width: {{ $cat['percentage'] }}%;"></div>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" style="text-align: center; color: #94a3b8; padding: 10px;">Kayıt bulunamadı.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- SON İŞLEM GÖREN TALEPLER -->
    <div class="section-header">Dönem İçi İşlem Gören Talepler Listesi (Son {{ $recentTickets->count() }} Bilet)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 15%;">Bilet No</th>
                <th style="width: 25%;">Hizmet Türü</th>
                <th style="width: 32%;">Talep Başlığı</th>
                <th style="width: 18%;">Talep Eden</th>
                <th style="text-align: right; width: 10%;">Durum</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recentTickets as $ticket)
            <tr>
                <td style="font-family: monospace; font-weight: bold; color: #0284c7;">{{ $ticket->ticket_no }}</td>
                <td>{{ $ticket->category ?: '-' }}</td>
                <td>{{ Str::limit($ticket->subject, 34) }}</td>
                <td style="color: #64748b;">{{ $ticket->requester?->full_name ?? 'Bilinmiyor' }}</td>
                <td style="text-align: right; font-weight: bold;">
                    @if(in_array($ticket->status, ['solved', 'closed']))
                        <span style="color: #16a34a;">Çözüldü</span>
                    @elseif(in_array($ticket->status, ['cancelled', 'rejected']))
                        <span style="color: #dc2626;">İptal</span>
                    @else
                        <span style="color: #0284c7;">İşlemde</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align: center; color: #94a3b8; padding: 10px;">Kayıtlı bilet bulunamadı.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- 3'LÜ RESMİ İMZA ALANI (TAMAMEN ELLE DOLDURULABİLİR) -->
    <div class="sig-container">
        
        <!-- 1. RAPORU HAZIRLAYAN -->
        <div class="sig-box">
            <div class="sig-title">RAPORU HAZIRLAYAN</div>
            <div class="sig-field">Adı Soyadı: <span>............................................</span></div>
            <div class="sig-field">Görevi / Unvanı: <span>....................................</span></div>
            <div class="sig-bottom">
                <table style="width: 100%;">
                    <tr>
                        <td>Tarih: ...../...../{{ now()->year }}</td>
                        <td style="text-align: right; font-style: italic; font-weight: bold;">İmza</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- 2. KONTROL EDEN -->
        <div class="sig-box sig-box-mid">
            <div class="sig-title">KONTROL EDEN</div>
            <div class="sig-field">Adı Soyadı: <span>............................................</span></div>
            <div class="sig-field">Görevi / Unvanı: <span>....................................</span></div>
            <div class="sig-bottom">
                <table style="width: 100%;">
                    <tr>
                        <td>Tarih: ...../...../{{ now()->year }}</td>
                        <td style="text-align: right; font-style: italic; font-weight: bold;">İmza</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- 3. ONAYLAYAN -->
        <div class="sig-box">
            <div class="sig-title">ONAYLAYAN</div>
            <div class="sig-field">Adı Soyadı: <span>............................................</span></div>
            <div class="sig-field">Görevi / Unvanı: <span>....................................</span></div>
            <div class="sig-bottom">
                <table style="width: 100%;">
                    <tr>
                        <td>Tarih: ...../...../{{ now()->year }}</td>
                        <td style="text-align: right; font-style: italic; font-weight: bold;">Mühür / İmza</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- DİPNOT -->
        <div class="footer-note">
            <table style="width: 100%;">
                <tr>
                    <td>Bu rapor OpsDock Hizmet Masası (OpsDock Enterprise) sistemi tarafından üretilmiştir.</td>
                    <td style="text-align: right;">Sayfa 1 / 1 • Doğrulama Kodu: {{ $meta['reportNo'] }}</td>
                </tr>
            </table>
        </div>

    </div>

</body>
</html>
