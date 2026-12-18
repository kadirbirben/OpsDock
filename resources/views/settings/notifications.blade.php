@extends('layouts.app')

@section('title', 'E-Posta Bildirim Ayarları | OpsDock Hizmet Masası')

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <span class="ys-eyebrow">SİSTEM VE İLETİŞİM</span>
        <h1 class="ys-page-title">E-Posta Bildirim Ayarları</h1>
        <p class="text-secondary mb-0">Sistem genelinde otomatik gönderilen tüm e-posta bildirimlerini açıp kapatabilir, bildirim trafiğini yönetebilirsiniz.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-success" id="btnEnableAll">
            <i class="bi bi-check-all me-1"></i> Tümünü Aç
        </button>
        <button type="button" class="btn btn-outline-danger" id="btnDisableAll">
            <i class="bi bi-slash-circle me-1"></i> Tümünü Kapat
        </button>
    </div>
</div>

<!-- Durum Özeti -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary me-3">
                    <i class="bi bi-envelope-paper fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Toplam Bildirim Türü</span>
                    <h3 class="mb-0 fw-bold">{{ $settings->count() }} Olay</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success me-3">
                    <i class="bi bi-check-circle fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Aktif (Gönderilenler)</span>
                    <h3 class="mb-0 fw-bold text-success" id="activeCount">{{ $settings->where('is_enabled', true)->count() }}</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-danger bg-opacity-10 p-3 text-danger me-3">
                    <i class="bi bi-bell-slash fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Devre Dışı (Susturulanlar)</span>
                    <h3 class="mb-0 fw-bold text-danger" id="passiveCount">{{ $settings->where('is_enabled', false)->count() }}</h3>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bildirim Listesi -->
<div class="card border-0 shadow-sm rounded-3 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;">#</th>
                    <th>Bildirim Olayı & Açıklama</th>
                    <th>İlgili Mail Sınıfı</th>
                    <th style="width: 140px;" class="text-center">Durum</th>
                    <th style="width: 100px;" class="text-end pe-4">Açık / Kapalı</th>
                </tr>
            </thead>
            <tbody>
                @foreach($settings as $setting)
                <tr id="row-{{ $setting->id }}">
                    <td class="text-muted fw-bold">{{ $loop->iteration }}</td>
                    <td>
                        <div class="d-flex align-items-start">
                            <div class="mt-1 me-3">
                                @php
                                    $iconMap = [
                                        'ticket_created' => 'bi-ticket-detailed text-primary',
                                        'it_team_notification' => 'bi-people text-info',
                                        'manager_approval' => 'bi-person-check text-warning',
                                        'ticket_approval_result' => 'bi-clipboard-check text-success',
                                        'ticket_assigned' => 'bi-person-plus text-secondary',
                                        'ticket_comment' => 'bi-chat-left-text text-primary',
                                        'ticket_status_updated' => 'bi-arrow-repeat text-info',
                                        'ticket_solved' => 'bi-check-circle-fill text-success',
                                        'critical_alert' => 'bi-exclamation-octagon-fill text-danger',
                                        'security_alert' => 'bi-shield-exclamation text-danger',
                                    ];
                                    $icon = $iconMap[$setting->event_key] ?? 'bi-envelope text-primary';
                                @endphp
                                <i class="bi {{ $icon }} fs-4"></i>
                            </div>
                            <div>
                                <h6 class="mb-1 fw-bold text-dark">{{ $setting->label }}</h6>
                                <p class="mb-0 text-muted small">{{ $setting->description }}</p>
                            </div>
                        </div>
                    </td>
                    <td>
                        <code class="text-primary bg-light px-2 py-1 rounded small border">{{ $setting->mail_class }}</code>
                    </td>
                    <td class="text-center">
                        <span id="badge-{{ $setting->id }}" class="badge {{ $setting->is_enabled ? 'bg-success bg-opacity-10 text-success border border-success' : 'bg-secondary bg-opacity-10 text-secondary border' }} px-3 py-2">
                            {{ $setting->is_enabled ? 'AKTİF (AÇIK)' : 'KAPALI' }}
                        </span>
                    </td>
                    <td class="text-end pe-4">
                        <div class="form-check form-switch d-inline-block fs-4 mb-0">
                            <input class="form-check-input notif-toggle" 
                                   type="checkbox" 
                                   role="switch" 
                                   data-id="{{ $setting->id }}"
                                   data-label="{{ $setting->label }}"
                                   {{ $setting->is_enabled ? 'checked' : '' }}
                                   style="cursor: pointer;">
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Toast Bildirim Konteyneri -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
    <div id="liveToast" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body fs-6" id="toastMessage">
                İşlem tamamlandı.
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Kapat"></button>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toastEl = document.getElementById('liveToast');
    const toastMsg = document.getElementById('toastMessage');
    const toast = new bootstrap.Toast(toastEl, { delay: 3000 });

    function showToast(message, isSuccess = true) {
        toastEl.className = 'toast align-items-center text-white border-0 ' + (isSuccess ? 'bg-success' : 'bg-danger');
        toastMsg.textContent = message;
        toast.show();
    }

    function updateCounts() {
        const total = document.querySelectorAll('.notif-toggle').length;
        const active = document.querySelectorAll('.notif-toggle:checked').length;
        const passive = total - active;

        document.getElementById('activeCount').textContent = active;
        document.getElementById('passiveCount').textContent = passive;
    }

    // Toggle switch handler
    document.querySelectorAll('.notif-toggle').forEach(function(toggle) {
        toggle.addEventListener('change', function() {
            const settingId = this.getAttribute('data-id');
            const label = this.getAttribute('data-label');
            const isChecked = this.checked;
            const badge = document.getElementById('badge-' + settingId);

            // Optimistic UI
            badge.className = isChecked 
                ? 'badge bg-success bg-opacity-10 text-success border border-success px-3 py-2' 
                : 'badge bg-secondary bg-opacity-10 text-secondary border px-3 py-2';
            badge.textContent = isChecked ? 'AKTİF (AÇIK)' : 'KAPALI';
            updateCounts();

            fetch(`/settings/notifications/${settingId}/toggle`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ is_enabled: isChecked })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, true);
                } else {
                    throw new Error(data.message || 'Hata oluştu');
                }
            })
            .catch(err => {
                // Revert UI on error
                toggle.checked = !isChecked;
                badge.className = !isChecked 
                    ? 'badge bg-success bg-opacity-10 text-success border border-success px-3 py-2' 
                    : 'badge bg-secondary bg-opacity-10 text-secondary border px-3 py-2';
                badge.textContent = !isChecked ? 'AKTİF (AÇIK)' : 'KAPALI';
                updateCounts();
                showToast(err.message || 'Ayar kaydedilemedi!', false);
            });
        });
    });

    // Bulk actions
    document.getElementById('btnEnableAll').addEventListener('click', function() {
        document.querySelectorAll('.notif-toggle').forEach(t => {
            if (!t.checked) {
                t.checked = true;
                t.dispatchEvent(new Event('change'));
            }
        });
    });

    document.getElementById('btnDisableAll').addEventListener('click', function() {
        if (confirm('DİKKAT: Tüm e-posta bildirimlerini kapatmak istediğinize emin misiniz? Onay ve durum mailleri dahil hiçbir e-posta gönderilmeyecektir.')) {
            document.querySelectorAll('.notif-toggle').forEach(t => {
                if (t.checked) {
                    t.checked = false;
                    t.dispatchEvent(new Event('change'));
                }
            });
        }
    });
});
</script>
@endpush
@endsection
