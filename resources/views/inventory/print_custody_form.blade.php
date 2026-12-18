<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Zimmet Teslim Tutanağı — {{ $user->full_name }}</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; margin: 24px; font-size: 13px; }
        .header-box { border: 2px solid #071739; border-radius: 8px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .title { font-size: 18px; font-weight: 900; color: #071739; text-transform: uppercase; }
        .subtitle { font-size: 11px; color: #475569; font-weight: 700; letter-spacing: 0.5px; }
        .info-table, .items-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .info-table td { border: 1px solid #cbd5e1; padding: 8px 12px; }
        .info-label { background: #f8fafc; font-weight: 700; width: 18%; color: #334155; }
        .items-table th { background: #071739; color: #ffffff; font-weight: 700; text-align: left; padding: 9px 10px; font-size: 12px; border: 1px solid #071739; }
        .items-table td { border: 1px solid #cbd5e1; padding: 8px 10px; font-size: 12px; }
        .section-title { font-size: 13.5px; font-weight: 800; color: #071739; margin: 16px 0 8px; text-transform: uppercase; }
        .terms { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px 14px; font-size: 11.5px; line-height: 1.5; margin-top: 14px; }
        .signatures { display: flex; justify-content: space-between; margin-top: 32px; gap: 24px; }
        .sig-box { flex: 1; border: 1px solid #cbd5e1; border-radius: 6px; padding: 14px; min-height: 110px; }
        .sig-title { font-weight: 800; font-size: 12px; color: #071739; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px; margin-bottom: 8px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 8mm; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 16px; display: flex; justify-content: flex-end; gap: 8px;">
        <button onclick="window.print()" style="background: #071739; color: #fff; border: none; padding: 9px 18px; border-radius: 6px; font-weight: 700; cursor: pointer;">
            🖨️ Tutanağı Yazdır / PDF Kaydet
        </button>
    </div>

    <div class="header-box">
        <div>
            <div class="subtitle">OpsDock &bull; BİLGİ TEKNOLOJİLERİ MÜDÜRLÜĞÜ</div>
            <div class="title">DONANIM VE DEMİRBAŞ ZİMMET TESLİM TUTANAĞI</div>
        </div>
        <div style="text-align: right; font-size: 12px;">
            <div><strong>Belge Tarihi:</strong> {{ date('d.m.Y H:i') }}</div>
            <div><strong>Belge No:</strong> ZM-{{ date('Y') }}-{{ str_pad((string)$user->id, 4, '0', STR_PAD_LEFT) }}</div>
        </div>
    </div>

    <table class="info-table">
        <tr>
            <td class="info-label">Personel Adı Soyadı:</td>
            <td><strong>{{ $user->full_name }}</strong></td>
            <td class="info-label">Departman / Birim:</td>
            <td>{{ $user->department?->name ?? 'Genel Müdürlük' }}</td>
        </tr>
        <tr>
            <td class="info-label">Kurumsal E-Posta:</td>
            <td>{{ $user->email ?: $user->username }}</td>
            <td class="info-label">Unvan / Görev:</td>
            <td>{{ $user->title ?: 'Personel' }}</td>
        </tr>
    </table>

    <div class="section-title">1. BT Envanter ve Donanım Zimmet Kalemleri ({{ $itAssets->count() }} Adet)</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 15%;">Envanter Kodu</th>
                <th style="width: 15%;">Kategori</th>
                <th style="width: 25%;">Cihaz Adı / Marka & Model</th>
                <th style="width: 15%;">Seri / IMEI No</th>
                <th style="width: 25%;">Teslim Bilgisi & Aksesuar / Not</th>
            </tr>
        </thead>
        <tbody>
            @forelse($itAssets as $idx => $asset)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $asset->asset_tag }}</strong>
                        @if($asset->matchedIfsItem?->zimmet_no)
                            <div style="font-size: 10px; color: #64748b;">IFS #{{ $asset->matchedIfsItem->zimmet_no }}</div>
                        @endif
                    </td>
                    <td>{{ $asset->category?->name }}</td>
                    <td>{{ $asset->name }} {{ ($asset->brand || $asset->model) ? '(' . trim($asset->brand . ' ' . $asset->model) . ')' : '' }}</td>
                    <td><code>{{ $asset->serial_number ?: ($asset->matchedIfsItem?->serial_no ?: '—') }}</code></td>
                    <td>
                        <div><strong>Tarih:</strong> {{ $asset->assigned_at?->format('d.m.Y') ?? ($asset->matchedIfsItem?->assigned_date?->format('d.m.Y') ?? date('d.m.Y')) }}</div>
                        @if($asset->matchedIfsItem?->teslim_eden_adi || $asset->activeAssignment?->assignedByUser?->full_name)
                            <div style="font-size: 11px; color: #475569;"><strong>Teslim Eden:</strong> {{ $asset->matchedIfsItem?->teslim_eden_adi ?: $asset->activeAssignment?->assignedByUser?->full_name }}</div>
                        @endif
                        @if($asset->matchedIfsItem?->aciklama)
                            <div style="font-size: 11px; margin-top: 3px;"><strong>Not/Aksesuar:</strong> {{ $asset->matchedIfsItem->aciklama }}</div>
                        @elseif($asset->activeAssignment?->accessories)
                            <div style="font-size: 11px; margin-top: 3px;"><strong>Aksesuar:</strong> {{ $asset->activeAssignment->accessories }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align: center; color: #64748b;">Kayıtlı BT donanım zimmeti bulunmamaktadır.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if(isset($otherIfsItems) && $otherIfsItems->isNotEmpty())
    <div class="section-title">2. Diğer IFS ERP Kayıtlı Demirbaş Zimmet Kalemleri ({{ $otherIfsItems->count() }} Adet)</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th style="width: 18%;">IFS Malzeme Kodu</th>
                <th style="width: 36%;">Zimmet Kalemi / Tanımı</th>
                <th style="width: 18%;">Seri No</th>
                <th style="width: 10%;">Miktar</th>
                <th style="width: 12%;">Veriliş Tarihi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($otherIfsItems as $idx => $ifs)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $ifs->item_code ?: 'IFS' }}</strong></td>
                    <td>{{ $ifs->item_name }}</td>
                    <td>{{ $ifs->serial_no ?: '—' }}</td>
                    <td>{{ number_format((float)$ifs->quantity, 0) }} {{ $ifs->unit }}</td>
                    <td>{{ $ifs->assigned_date?->format('d.m.Y') ?? '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="terms">
        <strong>ZİMMET BEYANI VE KULLANIM TAAHHÜTNAMESİ:</strong><br>
        Yukarıda marka, model, seri numarası ve özellikleri belirtilen OpsDock (Enterprise Facility) mülkiyetindeki BT donanım ve ekipmanlarını çalışır ve sağlam durumda teslim aldım. Bu cihazları şirket bilgi güvenliği politikalarına uygun olarak yalnızca şirket işlerinde kullanacağımı, üçüncü kişilere devretmeyeceğimi, görev değişikliği veya işten ayrılış durumunda eksiksiz olarak Bilgi Teknolojileri birimine iade edeceğimi kabul ve beyan ederim.
    </div>

    <div class="signatures">
        <div class="sig-box">
            <div class="sig-title">TESLİM EDEN (BT YETKİLİSİ)</div>
            <div><strong>Ad Soyad:</strong> {{ auth()->user()?->full_name }}</div>
            <div><strong>Tarih:</strong> {{ date('d.m.Y') }}</div>
            <div style="margin-top: 24px; color: #64748b;">İmza:</div>
        </div>
        <div class="sig-box">
            <div class="sig-title">TESLİM ALAN (ZİMMETLİ PERSONEL)</div>
            <div><strong>Ad Soyad:</strong> {{ $user->full_name }}</div>
            <div><strong>E-Posta:</strong> {{ $user->email }}</div>
            <div style="margin-top: 24px; color: #64748b;">İmza:</div>
        </div>
    </div>
</body>
</html>
