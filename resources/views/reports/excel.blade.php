<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

    <style>
        body {
            font-family: Calibri, 'Segoe UI', Arial, sans-serif;
            font-size: 11pt;
            color: #1e293b;
        }
        table {
            border-collapse: collapse;
        }
        .header-title {
            background-color: #0f2942;
            color: #ffffff;
            font-size: 14pt;
            font-weight: bold;
            text-align: center;
            height: 35px;
        }
        .header-sub {
            background-color: #1e3a5a;
            color: #f59e0b;
            font-size: 11pt;
            font-weight: bold;
            text-align: center;
            height: 25px;
        }
        .meta-label {
            background-color: #f1f5f9;
            font-weight: bold;
            border: 1px solid #cbd5e1;
        }
        .meta-val {
            border: 1px solid #cbd5e1;
        }
        .section-title {
            background-color: #0f2942;
            color: #ffffff;
            font-weight: bold;
            font-size: 11pt;
            height: 26px;
        }
        .th-col {
            background-color: #e2e8f0;
            color: #0f172a;
            font-weight: bold;
            border: 1px solid #94a3b8;
            text-align: left;
        }
        .th-col-num {
            background-color: #e2e8f0;
            color: #0f172a;
            font-weight: bold;
            border: 1px solid #94a3b8;
            text-align: right;
        }
        .td-cell {
            border: 1px solid #cbd5e1;
        }
        .td-num {
            border: 1px solid #cbd5e1;
            text-align: right;
        }
        .td-center {
            border: 1px solid #cbd5e1;
            text-align: center;
        }
        .kpi-title {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            font-weight: bold;
            color: #475569;
            font-size: 9pt;
            text-align: center;
        }
        .kpi-number {
            border: 1px solid #cbd5e1;
            font-weight: bold;
            font-size: 14pt;
            text-align: center;
        }
        .sig-header {
            background-color: #f1f5f9;
            border: 1px solid #94a3b8;
            font-weight: bold;
            text-align: center;
            height: 24px;
        }
        .sig-cell {
            border: 1px solid #94a3b8;
            height: 24px;
        }
    </style>
</head>
<body>
    <table>
        <!-- 1. ŞİRKET VE RAPOR BAŞLIĞI -->
        <tr>
            <td colspan="6" class="header-title">OpsDock &bull; HİZMETE ÖZEL</td>
        </tr>
        <tr>
            <td colspan="6" class="header-sub">{{ $meta['title'] }}</td>
        </tr>
        <tr>
            <td colspan="6" style="text-align: center; font-size: 9pt; color: #64748b; height: 20px;">{{ $meta['subtitle'] }}</td>
        </tr>

        <!-- BOŞLUK -->
        <tr><td colspan="6"></td></tr>

        <!-- RAPOR ÜST BİLGİLERİ -->
        <tr>
            <td class="meta-label">Rapor No:</td>
            <td class="meta-val" style="font-weight: bold; color: #0284c7;">{{ $meta['reportNo'] }}</td>
            <td class="meta-label">Raporlama Dönemi:</td>
            <td class="meta-val" style="font-weight: bold;">{{ $periodLabel }}</td>
            <td class="meta-label">Üretim Tarihi:</td>
            <td class="meta-val">{{ $reportDate }}</td>
        </tr>

        <!-- BOŞLUK -->
        <tr><td colspan="6"></td></tr>

        <!-- KPI ÖZET GÖSTERGELERİ -->
        <tr>
            <td colspan="6" class="section-title">&nbsp;TEMEL HİZMET GÖSTERGELERİ (KPI)</td>
        </tr>
        <tr>
            <td colspan="2" class="kpi-title">TOPLAM TALEP</td>
            <td class="kpi-title">ÇÖZÜLEN / KAPALI</td>
            <td class="kpi-title">AKTİF İŞLEMDE</td>
            <td colspan="2" class="kpi-title">ÇÖZÜM BAŞARISI</td>
        </tr>
        <tr>
            <td colspan="2" class="kpi-number" style="color: #0f172a;">{{ $totalCount }}</td>
            <td class="kpi-number" style="color: #15803d; background-color: #f0fdf4;">{{ $solvedCount }}</td>
            <td class="kpi-number" style="color: #1d4ed8; background-color: #eff6ff;">{{ $activeCount }}</td>
            <td colspan="2" class="kpi-number" style="color: #b45309; background-color: #fffbeb;">%{{ $successRate }}</td>
        </tr>

        <!-- BOŞLUK -->
        <tr><td colspan="6"></td></tr>

        <!-- HİZMET TÜRLERİ DAĞILIMI -->
        <tr>
            <td colspan="6" class="section-title">&nbsp;HİZMET TÜRLERİ & TALEP DAĞILIMI ANALİZİ ({{ count($categories) }} Kalem)</td>
        </tr>
        <tr>
            <td class="th-col" style="width: 40px; text-align: center;">#</td>
            <td colspan="3" class="th-col">Hizmet Türü (Kategori)</td>
            <td class="th-col-num">Talep Adedi</td>
            <td class="th-col-num">Yüzdelik Pay (%)</td>
        </tr>
        @forelse($categories as $idx => $cat)
        <tr>
            <td class="td-center">{{ $idx + 1 }}</td>
            <td colspan="3" class="td-cell" style="font-weight: bold;">{{ $cat['name'] }}</td>
            <td class="td-num" style="font-weight: bold; color: #0284c7;">{{ $cat['count'] }}</td>
            <td class="td-num">%{{ $cat['percentage'] }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="6" class="td-center" style="color: #94a3b8;">Kayıt bulunamadı.</td>
        </tr>
        @endforelse

        <!-- BOŞLUK -->
        <tr><td colspan="6"></td></tr>

        <!-- DÖNEM İÇİ İŞLEM GÖREN TALEPLER -->
        <tr>
            <td colspan="6" class="section-title">&nbsp;DÖNEM İÇİ İŞLEM GÖREN TALEPLER LİSTESİ (Son {{ $recentTickets->count() }} Bilet)</td>
        </tr>
        <tr>
            <td class="th-col" style="width: 100px;">Bilet No</td>
            <td class="th-col" style="width: 180px;">Hizmet Türü</td>
            <td colspan="2" class="th-col">Talep Başlığı</td>
            <td class="th-col">Talep Eden</td>
            <td class="th-col" style="text-align: center;">Durum</td>
        </tr>
        @forelse($recentTickets as $ticket)
        <tr>
            <td class="td-cell" style="font-family: Consolas; font-weight: bold; color: #0284c7;">{{ $ticket->ticket_no }}</td>
            <td class="td-cell">{{ $ticket->category ?: '-' }}</td>
            <td colspan="2" class="td-cell">{{ $ticket->subject }}</td>
            <td class="td-cell">{{ $ticket->requester?->full_name ?? 'Bilinmiyor' }}</td>
            <td class="td-center" style="font-weight: bold;">
                @if(in_array($ticket->status, ['solved', 'closed']))
                    Çözüldü
                @elseif(in_array($ticket->status, ['cancelled', 'rejected']))
                    İptal
                @else
                    İşlemde
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" class="td-center" style="color: #94a3b8;">Kayıtlı bilet bulunamadı.</td>
        </tr>
        @endforelse

        <!-- BOŞLUK -->
        <tr><td colspan="6"></td></tr>
        <tr><td colspan="6"></td></tr>

        <!-- 3'LÜ RESMİ İMZA ALANI (TAMAMEN ELLE DOLDURULABİLİR) -->
        <tr>
            <td colspan="2" class="sig-header">RAPORU HAZIRLAYAN</td>
            <td colspan="2" class="sig-header">KONTROL EDEN</td>
            <td colspan="2" class="sig-header">ONAYLAYAN</td>
        </tr>
        <tr>
            <td colspan="2" class="sig-cell">Adı Soyadı: ............................................</td>
            <td colspan="2" class="sig-cell">Adı Soyadı: ............................................</td>
            <td colspan="2" class="sig-cell">Adı Soyadı: ............................................</td>
        </tr>
        <tr>
            <td colspan="2" class="sig-cell">Görevi / Unvanı: ....................................</td>
            <td colspan="2" class="sig-cell">Görevi / Unvanı: ....................................</td>
            <td colspan="2" class="sig-cell">Görevi / Unvanı: ....................................</td>
        </tr>
        <tr>
            <td colspan="2" class="sig-cell" style="height: 40px; vertical-align: bottom;">Tarih: ...../...../{{ now()->year }} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; İmza:</td>
            <td colspan="2" class="sig-cell" style="height: 40px; vertical-align: bottom;">Tarih: ...../...../{{ now()->year }} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; İmza:</td>
            <td colspan="2" class="sig-cell" style="height: 40px; vertical-align: bottom;">Tarih: ...../...../{{ now()->year }} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Mühür / İmza:</td>
        </tr>

        <!-- BOŞLUK -->
        <tr><td colspan="6"></td></tr>
        <tr>
            <td colspan="6" style="font-size: 8pt; color: #94a3b8; border-top: 1px solid #cbd5e1; padding-top: 4px;">
                Bu rapor OpsDock Hizmet Masası (OpsDock Enterprise) sistemi tarafından üretilmiştir. Doğrulama No: {{ $meta['reportNo'] }}
            </td>
        </tr>
    </table>
</body>
</html>
