<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
<head>
    <meta charset="utf-8">
    <title>{{ $meta['title'] }} - {{ $periodLabel }}</title>
    <!--[if gte mso 9]>
    <xml>
        <w:WordDocument>
            <w:View>Print</w:View>
            <w:Zoom>100</w:Zoom>
            <w:DoNotOptimizeForBrowser/>
        </w:WordDocument>
    </xml>
    <![endif]-->
    <style>
        @page Section1 {
            size: 595.3pt 841.9pt; /* A4 portrait */
            margin: 1.0in 1.0in 1.0in 1.0in;
            mso-header-margin: 36.0pt;
            mso-footer-margin: 36.0pt;
            mso-paper-source: 0;
        }
        div.Section1 {
            page: Section1;
        }
        body {
            font-family: 'Segoe UI', Calibri, Arial, sans-serif;
            font-size: 10pt;
            color: #1e293b;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        table {
            border-collapse: collapse;
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }
        .header-table {
            width: 100%;
            background-color: #0f2942;
            color: #ffffff;
            margin-bottom: 18px;
        }
        .brand-title {
            font-size: 13pt;
            font-weight: bold;
            color: #ffffff;
            margin: 0;
        }
        .report-title {
            font-size: 11pt;
            font-weight: bold;
            color: #f59e0b;
            margin-top: 3px;
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        .report-sub {
            font-size: 9pt;
            color: #cbd5e1;
        }
        .kpi-table {
            width: 100%;
            margin-bottom: 18px;
        }
        .kpi-box {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 10px;
            text-align: center;
        }
        .kpi-lbl {
            font-size: 8pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
        }
        .kpi-val {
            font-size: 16pt;
            font-weight: bold;
            color: #0f172a;
            margin: 4px 0;
        }
        .section-header {
            background-color: #0f2942;
            color: #ffffff;
            font-size: 9.5pt;
            font-weight: bold;
            padding: 6px 10px;
            text-transform: uppercase;
            margin-top: 14px;
        }
        .data-table {
            width: 100%;
            margin-bottom: 16px;
            border: 1px solid #cbd5e1;
        }
        .data-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 8.5pt;
            font-weight: bold;
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            text-align: left;
            text-transform: uppercase;
        }
        .data-table td {
            font-size: 9pt;
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .sig-table {
            width: 100%;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .sig-box {
            border: 1px solid #94a3b8;
            padding: 10px 12px;
            background-color: #ffffff;
            vertical-align: top;
            width: 32%;
        }
        .sig-title {
            font-size: 9pt;
            font-weight: bold;
            text-align: center;
            color: #0f172a;
            padding-bottom: 5px;
            border-bottom: 1px solid #cbd5e1;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .sig-field {
            font-size: 8.5pt;
            color: #334155;
            margin-bottom: 5px;
        }
        .sig-footer {
            margin-top: 24px;
            border-top: 1px dashed #94a3b8;
            padding-top: 5px;
            font-size: 8pt;
            color: #475569;
        }
    </style>
</head>
<body>
<div class="Section1">

    <!-- ÜST ANTET / BAŞLIK -->
    <table class="header-table" cellpadding="10" cellspacing="0">
        <tr>
            <td style="width: 50px; vertical-align: middle; text-align: center;">
                @if(!empty($logoDataUri))
                    <img src="{{ $logoDataUri }}" style="max-height: 40px; max-width: 46px;">
                @else
                    <div style="background-color: #ffffff; color: #0f2942; font-weight: bold; font-size: 14pt; width: 40px; height: 40px; line-height: 40px; text-align: center; border-radius: 4px;">YS</div>
                @endif
            </td>
            <td style="vertical-align: middle; padding-left: 8px;">
                <div class="brand-title">OpsDock &bull; HİZMETE ÖZEL</div>
                <div class="report-title">{{ $meta['title'] }}</div>
                <div class="report-sub">{{ $meta['subtitle'] }}</div>
            </td>
            <td style="text-align: right; vertical-align: middle; font-size: 8.5pt; color: #ffffff;">
                <div>Rapor No: <strong style="color: #f59e0b;">{{ $meta['reportNo'] }}</strong></div>
                <div>Dönem: <strong>{{ $periodLabel }}</strong></div>
                <div>Tarih: <strong>{{ $reportDate }}</strong></div>
            </td>
        </tr>
    </table>

    <!-- 4 TEMEL KPI GÖSTERGESİ -->
    <table class="kpi-table" cellpadding="6" cellspacing="6">
        <tr>
            <td class="kpi-box" style="width: 25%;">
                <div class="kpi-lbl">Toplam Talep</div>
                <div class="kpi-val">{{ $totalCount }}</div>
                <div style="font-size: 7.5pt; color: #64748b;">Dönem İçi Oluşan</div>
            </td>
            <td class="kpi-box" style="width: 25%; background-color: #f0fdf4; border-color: #86efac;">
                <div class="kpi-lbl" style="color: #166534;">Çözülen / Kapalı</div>
                <div class="kpi-val" style="color: #15803d;">{{ $solvedCount }}</div>
                <div style="font-size: 7.5pt; color: #16a34a;">İşlemi Tamamlanan</div>
            </td>
            <td class="kpi-box" style="width: 25%; background-color: #eff6ff; border-color: #93c5fd;">
                <div class="kpi-lbl" style="color: #1e40af;">Aktif İşlemde</div>
                <div class="kpi-val" style="color: #1d4ed8;">{{ $activeCount }}</div>
                <div style="font-size: 7.5pt; color: #2563eb;">Süreç Devam Eden</div>
            </td>
            <td class="kpi-box" style="width: 25%; background-color: #fffbeb; border-color: #fde68a;">
                <div class="kpi-lbl" style="color: #92400e;">Çözüm Başarısı</div>
                <div class="kpi-val" style="color: #b45309;">%{{ $successRate }}</div>
                <div style="font-size: 7.5pt; color: #d97706;">Hedef: %85+</div>
            </td>
        </tr>
    </table>

    <!-- HİZMET TÜRLERİ VE TALEP DAĞILIMI -->
    <div class="section-header">Hizmet Türleri & Talep Dağılımı Analizi ({{ count($categories) }} Kalem)</div>
    <table class="data-table" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th style="width: 55%;">Hizmet Türü (Kategori)</th>
                <th style="text-align: right; width: 25%;">Talep Adedi</th>
                <th style="text-align: right; width: 20%;">Pay (%)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($categories as $cat)
            <tr>
                <td style="font-weight: bold; color: #0f172a;">{{ $cat['name'] }}</td>
                <td style="text-align: right; font-weight: bold; color: #0284c7;">{{ $cat['count'] }} Adet</td>
                <td style="text-align: right; font-weight: bold;">%{{ $cat['percentage'] }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="3" style="text-align: center; color: #94a3b8; padding: 10px;">Kayıt bulunamadı.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- DÖNEM İÇİ İŞLEM GÖREN TALEPLER -->
    <div class="section-header">Dönem İçi İşlem Gören Talepler (Son {{ $recentTickets->count() }} Bilet)</div>
    <table class="data-table" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th style="width: 16%;">Bilet No</th>
                <th style="width: 26%;">Hizmet Türü</th>
                <th style="width: 32%;">Talep Başlığı</th>
                <th style="width: 16%;">Talep Eden</th>
                <th style="text-align: right; width: 10%;">Durum</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recentTickets as $ticket)
            <tr>
                <td style="font-family: 'Consolas', monospace; font-weight: bold; color: #0284c7;">{{ $ticket->ticket_no }}</td>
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

    <br>

    <!-- 3'LÜ RESMİ İMZA ALANI (TAMAMEN ELLE DOLDURULABİLİR) -->
    <table class="sig-table" cellpadding="0" cellspacing="12">
        <tr>
            <!-- 1. RAPORU HAZIRLAYAN -->
            <td class="sig-box">
                <div class="sig-title">RAPORU HAZIRLAYAN</div>
                <div class="sig-field">Adı Soyadı: ............................................</div>
                <div class="sig-field">Görevi / Unvanı: ....................................</div>
                <div class="sig-footer">
                    <table style="width: 100%; border: none;">
                        <tr>
                            <td style="font-size: 8pt; border: none; padding: 0;">Tarih: ...../...../{{ now()->year }}</td>
                            <td style="text-align: right; font-style: italic; font-weight: bold; font-size: 8pt; border: none; padding: 0;">İmza</td>
                        </tr>
                    </table>
                </div>
            </td>

            <!-- 2. KONTROL EDEN -->
            <td class="sig-box">
                <div class="sig-title">KONTROL EDEN</div>
                <div class="sig-field">Adı Soyadı: ............................................</div>
                <div class="sig-field">Görevi / Unvanı: ....................................</div>
                <div class="sig-footer">
                    <table style="width: 100%; border: none;">
                        <tr>
                            <td style="font-size: 8pt; border: none; padding: 0;">Tarih: ...../...../{{ now()->year }}</td>
                            <td style="text-align: right; font-style: italic; font-weight: bold; font-size: 8pt; border: none; padding: 0;">İmza</td>
                        </tr>
                    </table>
                </div>
            </td>

            <!-- 3. ONAYLAYAN -->
            <td class="sig-box">
                <div class="sig-title">ONAYLAYAN</div>
                <div class="sig-field">Adı Soyadı: ............................................</div>
                <div class="sig-field">Görevi / Unvanı: ....................................</div>
                <div class="sig-footer">
                    <table style="width: 100%; border: none;">
                        <tr>
                            <td style="font-size: 8pt; border: none; padding: 0;">Tarih: ...../...../{{ now()->year }}</td>
                            <td style="text-align: right; font-style: italic; font-weight: bold; font-size: 8pt; border: none; padding: 0;">Mühür / İmza</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div style="font-size: 8pt; color: #94a3b8; border-top: 1px solid #cbd5e1; padding-top: 6px; margin-top: 14px;">
        <table style="width: 100%; border: none;">
            <tr>
                <td style="border: none; padding: 0; color: #94a3b8; font-size: 8pt;">Bu rapor OpsDock Hizmet Masası (OpsDock Enterprise) sistemi tarafından üretilmiştir.</td>
                <td style="border: none; padding: 0; text-align: right; color: #94a3b8; font-size: 8pt;">Doğrulama No: {{ $meta['reportNo'] }}</td>
            </tr>
        </table>
    </div>

</div>
</body>
</html>
