<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Talep Onaylandı - {{ $ticket->module_name ?? 'Kurumsal Hizmet Masası' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6fb; min-height: 100vh; display: grid; place-items: center; font-family: Inter, Segoe UI, sans-serif; }
        .card-custom { max-width: 550px; width: 100%; border-radius: 20px; border: 1px solid #e2e8f0; box-shadow: 0 15px 35px rgba(15, 23, 42, 0.08); background: #ffffff; padding: 40px; text-align: center; }
        .icon-circle { width: 80px; height: 80px; border-radius: 50%; background: #dcfce7; color: #16a34a; display: grid; place-items: center; margin: 0 auto 20px; font-size: 40px; }
    </style>
</head>
<body>
    <div class="card-custom">
        <div class="icon-circle">
            <i class="bi bi-check-circle-fill"></i>
        </div>
        <span class="badge bg-success mb-2 px-3 py-2">E-POSTA İLE ONAYLANDI</span>
        <h2 class="fw-bold text-dark mb-2">Talep Başarıyla Onaylandı!</h2>
        <p class="text-secondary mb-4">
            <strong>{{ $ticket->ticket_no ?? $ticket->ticket_number }}</strong> numaralı destek talebi e-posta üzerinden onaylanmıştır. Talep, işlem yapılmak üzere {{ $ticket->module_enum->shortLabel() }} Destek ekibimizin sırasına iletilmiştir.
        </p>

        <div class="p-3 bg-light rounded-3 text-start mb-4">
            <div class="d-flex justify-content-between mb-2">
                <span class="text-secondary small">Talep Sahibi:</span>
                <strong class="text-dark">{{ $ticket->requester->full_name }}</strong>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-secondary small">Konu:</span>
                <strong class="text-dark">{{ $ticket->subject }}</strong>
            </div>
            <div class="d-flex justify-content-between">
                <span class="text-secondary small">Onaylayan Yönetici:</span>
                <strong class="text-success"><i class="bi bi-person-check me-1"></i>{{ $manager->full_name }}</strong>
            </div>
        </div>

        <p class="text-muted small mb-0">Teşekkür ederiz. Pencereyi güvenle kapatabilirsiniz.</p>
    </div>
</body>
</html>
