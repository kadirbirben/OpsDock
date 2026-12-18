<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gerekçeli Reddet - {{ $ticket->module_name ?? 'Kurumsal Hizmet Masası' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6fb; min-height: 100vh; display: grid; place-items: center; font-family: Inter, Segoe UI, sans-serif; }
        .card-custom { max-width: 550px; width: 100%; border-radius: 20px; border: 1px solid #e2e8f0; box-shadow: 0 15px 35px rgba(15, 23, 42, 0.08); background: #ffffff; padding: 40px; }
        .icon-circle { width: 70px; height: 70px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: grid; place-items: center; margin: 0 auto 20px; font-size: 35px; }
    </style>
</head>
<body>
    <div class="card-custom">
        <div class="text-center mb-4">
            <div class="icon-circle">
                <i class="bi bi-x-circle-fill"></i>
            </div>
            <span class="badge bg-danger mb-2 px-3 py-2">E-POSTA İLE RED İŞLEMİ</span>
            <h2 class="fw-bold text-dark mb-1">Talebi Gerekçeli Reddet</h2>
            <p class="text-secondary small">
                <strong>{{ $ticket->ticket_no ?? $ticket->ticket_number }}</strong> - {{ $ticket->requester->full_name }} personeline ait talep reddedilecektir.
            </p>
        </div>

        <form method="post" action="{{ route('tickets.email-reject', ['token' => $token ?? $ticket->approval_token]) }}">
            @csrf
            <div class="mb-4">
                <label class="form-label fw-bold text-dark">Gerekçeli Red Açıklaması <span class="text-danger">*</span></label>
                <textarea name="approval_note" rows="4" class="form-control" placeholder="Lütfen talebi reddetme nedeninizi yazınız (Örn: Bütçe yetersizliği, talep uygun görülmedi vb.)..." required></textarea>
                <small class="text-muted">Bu açıklama talep sahibine ve {{ $ticket->module_enum->shortLabel() }} ekibine iletilecektir.</small>
            </div>

            <button type="submit" class="btn btn-danger w-100 py-3 fw-bold fs-6">
                <i class="bi bi-x-circle me-2"></i>Talebi Reddet ve İptal Et
            </button>
        </form>
    </div>
</body>
</html>
