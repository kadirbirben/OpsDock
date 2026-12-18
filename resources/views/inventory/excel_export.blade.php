<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
</head>
<body>
    <h3>OpsDock — BT ENVANTER VE ZİMMET LİSTESİ ({{ date('d.m.Y H:i') }})</h3>
    <table border="1">
        <thead>
            <tr style="background-color: #071739; color: #ffffff; font-weight: bold;">
                <th>Kaynak</th>
                <th>Envanter / IFS Kodu</th>
                <th>Kategori</th>
                <th>Cihaz / Malzeme Adı</th>
                <th>Marka</th>
                <th>Model</th>
                <th>Seri Numarası</th>
                <th>Durum</th>
                <th>Zimmetli Personel</th>
                <th>Kurumsal E-Posta</th>
                <th>Departman</th>
                <th>Konum</th>
                <th>Zimmet Tarihi</th>
                <th>Teknik Özellikler / Notlar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($assets as $a)
                <tr>
                    <td>BT Envanter</td>
                    <td>{{ $a->asset_tag }}</td>
                    <td>{{ $a->category?->name }}</td>
                    <td>{{ $a->name }}</td>
                    <td>{{ $a->brand }}</td>
                    <td>{{ $a->model }}</td>
                    <td>{{ $a->serial_number }}</td>
                    <td>{{ $a->status_label }}</td>
                    <td>{{ $a->holder_display_name }}</td>
                    <td>{{ $a->holder_email_display }}</td>
                    <td>{{ $a->assignedUser?->department?->name ?? $a->department?->name }}</td>
                    <td>{{ $a->location }}</td>
                    <td>{{ $a->assigned_at?->format('d.m.Y') }}</td>
                    <td>
                        @if(!empty($a->specs) && is_array($a->specs))
                            @foreach($a->specs as $k => $v) {{ $k }}: {{ $v }}; @endforeach
                        @endif
                        {{ $a->notes }}
                    </td>
                </tr>
            @endforeach
            @foreach($ifsItems as $ifs)
                <tr>
                    <td>IFS ERP</td>
                    <td>{{ $ifs->item_code }}</td>
                    <td>{{ $ifs->category_name }}</td>
                    <td>{{ $ifs->item_name }}</td>
                    <td>—</td>
                    <td>—</td>
                    <td>{{ $ifs->serial_no }}</td>
                    <td>Aktif Zimmet</td>
                    <td>{{ $ifs->holder_display_name }}</td>
                    <td>{{ $ifs->matchedUser?->email ?? $ifs->email }}</td>
                    <td>{{ $ifs->matchedUser?->department?->name ?? $ifs->department_name }}</td>
                    <td>—</td>
                    <td>{{ $ifs->assigned_date?->format('d.m.Y') }}</td>
                    <td>{{ $ifs->notes }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
