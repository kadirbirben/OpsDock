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
        .th-col {
            background-color: #0f2942;
            color: #ffffff;
            font-weight: bold;
            border: 1px solid #94a3b8;
            text-align: left;
            height: 28px;
        }
        .td-cell {
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }
        .td-mono {
            border: 1px solid #cbd5e1;
            font-family: Consolas, monospace;
            font-weight: bold;
            color: #0284c7;
        }
        .td-center {
            border: 1px solid #cbd5e1;
            text-align: center;
        }
    </style>
</head>
<body>
    <table>
        <!-- 1. ŞİRKET VE LİSTE BAŞLIĞI -->
        <tr>
            <td colspan="10" class="header-title">OpsDock &bull; HİZMET MASASI BİLET LİSTESİ</td>
        </tr>
        <tr>
            <td colspan="10" class="header-sub">{{ $moduleEnum->tag() }} &bull; FİLTRELENMİŞ BİLET DÖKÜMÜ</td>
        </tr>

        <!-- BOŞLUK -->
        <tr><td colspan="10"></td></tr>

        <!-- FİLTRE VE DÖKÜM BİLGİLERİ -->
        <tr>
            <td class="meta-label">Hizmet Masası:</td>
            <td class="meta-val" style="font-weight: bold;">{{ $moduleEnum->label() }}</td>
            <td class="meta-label">Kategori Filtresi:</td>
            <td class="meta-val">{{ $category ?: 'Tümü' }}</td>
            <td class="meta-label">Tarih Filtresi:</td>
            <td class="meta-val">{{ $dateRange === 'custom' ? ($startDate . ' - ' . $endDate) : strtoupper($dateRange) }}</td>
            <td class="meta-label">Döküm Tarihi:</td>
            <td class="meta-val">{{ now()->format('d.m.Y H:i') }}</td>
            <td class="meta-label">Toplam Kayıt:</td>
            <td class="meta-val" style="font-weight: bold; color: #0284c7;">{{ $tickets->count() }} Adet</td>
        </tr>

        <!-- BOŞLUK -->
        <tr><td colspan="10"></td></tr>

        <!-- BİLETLER TABLOSU -->
        <tr>
            <th class="th-col" style="width: 110px;">Bilet No</th>
            <th class="th-col" style="width: 140px;">Kategori</th>
            <th class="th-col" style="width: 260px;">Talep Başlığı</th>
            <th class="th-col" style="width: 150px;">Talep Eden</th>
            <th class="th-col" style="width: 150px;">Departman</th>
            <th class="th-col" style="width: 150px;">Atanan Uzman</th>
            <th class="th-col" style="width: 120px; text-align: center;">Durum</th>
            <th class="th-col" style="width: 120px; text-align: center;">Açılış Tarihi</th>
            <th class="th-col" style="width: 120px; text-align: center;">Kapanış Tarihi</th>
            <th class="th-col" style="width: 250px;">Çözüm Özeti</th>
        </tr>
        @forelse($tickets as $t)
        <tr>
            <td class="td-mono">{{ $t->ticket_no }}</td>
            <td class="td-cell">{{ $t->category ?: '-' }}</td>
            <td class="td-cell" style="font-weight: bold;">{{ $t->subject }}</td>
            <td class="td-cell">{{ $t->requester?->full_name ?? 'Bilinmiyor' }}</td>
            <td class="td-cell">{{ $t->department?->name ?? '-' }}</td>
            <td class="td-cell">{{ $t->assignedTo?->full_name ?? 'Atanmamış' }}</td>
            <td class="td-center" style="font-weight: bold;">
                {{ \App\Enums\TicketStatus::getLabel($t->status) }}
            </td>
            <td class="td-center">{{ $t->created_at ? $t->created_at->format('d.m.Y H:i') : '-' }}</td>
            <td class="td-center">{{ $t->solved_at ? \Carbon\Carbon::parse($t->solved_at)->format('d.m.Y H:i') : ($t->closed_at ? \Carbon\Carbon::parse($t->closed_at)->format('d.m.Y H:i') : '-') }}</td>
            <td class="td-cell">{{ $t->resolution_summary ?: '-' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="10" class="td-center" style="padding: 15px; color: #94a3b8;">Belirtilen filtrelere uygun bilet bulunamadı.</td>
        </tr>
        @endforelse

        <!-- BOŞLUK -->
        <tr><td colspan="10"></td></tr>
        <tr>
            <td colspan="10" style="font-size: 8pt; color: #94a3b8; border-top: 1px solid #cbd5e1; padding-top: 4px;">
                Bu liste OpsDock Hizmet Masası (OpsDock Enterprise) sistemi tarafından anlık olarak üretilmiştir.
            </td>
        </tr>
    </table>
</body>
</html>
