@extends('layouts.app')

@section('title', 'Sistem & Denetim Logları')

@section('content')
@php
    $authUser = auth()->user();
    $canRollback = $authUser && ($authUser->isSuperAdmin() || $authUser->isItManager());
@endphp

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <span class="ys-eyebrow">BT GÜVENLİK & DENETİM MERKEZİ</span>
        <h1 class="ys-page-title">Sistem & Denetim Logları (Audit Trail)</h1>
        <p class="text-secondary mb-0">ISO 27001 uyumlu olay kayıtları, güvenlik radarı, veri değişiklik geçmişi ve geri alma (Rollback) merkezi.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('audit-logs.export', request()->query()) }}" class="btn btn-outline-success fw-bold">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel / CSV İndir
        </a>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show ys-alert-auto-dismiss" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show ys-alert-auto-dismiss" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<!-- Güvenlik Radarı Alarm Banner -->
@if($stats['today_suspicious'] > 0)
<div class="alert alert-danger d-flex align-items-center justify-content-between mb-4 border-2 shadow-sm" style="border-left: 6px solid #dc3545 !important;">
    <div class="d-flex align-items-center">
        <span class="spinner-grow spinner-grow-sm text-danger me-3" role="status"></span>
        <div>
            <strong class="d-block"><i class="bi bi-shield-slash-fill me-1"></i> GÜVENLİK RADARI: Bugün {{ $stats['today_suspicious'] }} adet şüpheli aktivite veya çoklu hatalı giriş tespit edildi!</strong>
            <small class="text-muted">Brute-force şifre denemeleri veya mesai dışı kritik yetki hareketleri radar tarafından işaretlendi.</small>
        </div>
    </div>
    <a href="{{ route('audit-logs.index', ['tab' => 'suspicious']) }}" class="btn btn-sm btn-danger fw-bold">
        <i class="bi bi-radar me-1"></i>Şüpheli Olayları İncele
    </a>
</div>
@endif

<!-- KPI Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-primary"><i class="bi bi-journal-text"></i></div>
            <strong>{{ number_format($stats['total']) }}</strong>
            <span>Toplam Denetim Kaydı</span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-warning"><i class="bi bi-key"></i></div>
            <strong>{{ number_format($stats['auth_fails']) }}</strong>
            <span>Hatalı Giriş Denemesi</span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-info"><i class="bi bi-lightning-charge"></i></div>
            <strong>{{ number_format($stats['critical_changes']) }}</strong>
            <span>Kritik / Değişiklik Logu</span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-danger"><i class="bi bi-shield-exclamation"></i></div>
            <strong>{{ number_format($stats['suspicious']) }}</strong>
            <span>Şüpheli / Tehdit Uyarısı</span>
        </div>
    </div>
</div>

<!-- Main Audit Log Card -->
<div class="ys-card">
    <!-- Category Filter Tabs -->
    <ul class="nav nav-tabs ys-tabs mb-4 flex-nowrap overflow-auto">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('audit-logs.index', array_merge(request()->query(), ['tab' => 'all'])) }}">
                <i class="bi bi-grid-fill me-1"></i>Tümü ({{ $stats['total'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'suspicious' ? 'active text-danger' : '' }}" href="{{ route('audit-logs.index', array_merge(request()->query(), ['tab' => 'suspicious'])) }}">
                <i class="bi bi-shield-exclamation text-danger me-1"></i>Şüpheli & Tehdit ({{ $stats['suspicious'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'auth' ? 'active' : '' }}" href="{{ route('audit-logs.index', array_merge(request()->query(), ['tab' => 'auth'])) }}">
                <i class="bi bi-fingerprint text-primary me-1"></i>Güvenlik & Giriş
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'ticket' ? 'active' : '' }}" href="{{ route('audit-logs.index', array_merge(request()->query(), ['tab' => 'ticket'])) }}">
                <i class="bi bi-ticket-detailed text-success me-1"></i>Talepler
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'user' ? 'active' : '' }}" href="{{ route('audit-logs.index', array_merge(request()->query(), ['tab' => 'user'])) }}">
                <i class="bi bi-people text-info me-1"></i>Kullanıcı & Birim
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'ldap' ? 'active' : '' }}" href="{{ route('audit-logs.index', array_merge(request()->query(), ['tab' => 'ldap'])) }}">
                <i class="bi bi-hdd-network text-secondary me-1"></i>Active Directory
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'mail' ? 'active' : '' }}" href="{{ route('audit-logs.index', array_merge(request()->query(), ['tab' => 'mail'])) }}">
                <i class="bi bi-envelope-check text-warning me-1"></i>E-Posta
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'system' ? 'active' : '' }}" href="{{ route('audit-logs.index', array_merge(request()->query(), ['tab' => 'system'])) }}">
                <i class="bi bi-gear-fill text-muted me-1"></i>Sistem & Rollback
            </a>
        </li>
    </ul>

    <!-- Filter Form -->
    <form method="get" action="{{ route('audit-logs.index') }}" class="row g-2 mb-4">
        <input type="hidden" name="tab" value="{{ $tab }}">
        
        <div class="col-12 col-md-3">
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Kullanıcı, IP, açıklama veya aksiyon..." value="{{ $search }}">
            </div>
        </div>

        <div class="col-6 col-md-2">
            <select name="severity" class="form-select">
                <option value="">Önem: Tümü</option>
                <option value="info" {{ $severity === 'info' ? 'selected' : '' }}>Düşük / Bilgi (Info)</option>
                <option value="warning" {{ $severity === 'warning' ? 'selected' : '' }}>Orta / Uyarı (Warning)</option>
                <option value="danger" {{ $severity === 'danger' ? 'selected' : '' }}>Yüksek / Kritik (Danger)</option>
            </select>
        </div>

        <div class="col-6 col-md-2">
            <input type="date" name="date_from" class="form-control" title="Başlangıç Tarihi" value="{{ $dateFrom }}">
        </div>

        <div class="col-6 col-md-2">
            <input type="date" name="date_to" class="form-control" title="Bitiş Tarihi" value="{{ $dateTo }}">
        </div>

        <div class="col-6 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary fw-bold flex-grow-1">
                <i class="bi bi-funnel-fill me-1"></i>Filtrele
            </button>
            <a href="{{ route('audit-logs.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary" title="Filtreleri Sıfırla">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>

    <!-- Table -->
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="text-uppercase fs-7 text-secondary">
                    <th style="width: 140px;">Zaman</th>
                    <th style="width: 120px;">Kategori</th>
                    <th style="width: 170px;">Aktör / Kullanıcı</th>
                    <th style="width: 110px;">IP Adresi</th>
                    <th>Olay & Açıklama</th>
                    <th style="width: 100px;">Önem</th>
                    <th style="width: 120px;" class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr class="{{ $log->is_suspicious ? 'table-danger-subtle' : '' }}">
                    <td>
                        <div class="fw-semibold text-dark">{{ $log->created_at ? $log->created_at->format('d.m.Y') : '-' }}</div>
                        <small class="text-muted">{{ $log->created_at ? $log->created_at->format('H:i:s') : '' }}</small>
                    </td>
                    <td>
                        {!! $log->category_badge_html !!}
                    </td>
                    <td>
                        <div class="fw-bold text-dark text-truncate" style="max-width: 160px;" title="{{ $log->user_name }}">
                            {{ $log->user_name }}
                        </div>
                        @if($log->user)
                            <small class="text-muted d-block">{{ $log->user->username }}</small>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border font-monospace">{{ $log->ip_address }}</span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                            @if($log->is_suspicious)
                                <span class="badge bg-danger"><i class="bi bi-shield-fill-exclamation me-1"></i>ŞÜPHELİ</span>
                            @endif
                            <span class="badge bg-secondary font-monospace">{{ $log->action }}</span>
                        </div>
                        <div class="text-dark small text-break">{{ $log->description }}</div>
                    </td>
                    <td>
                        {!! $log->severity_badge_html !!}
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-primary btn-sm view-diff-btn" data-id="{{ $log->id }}" title="Detay ve Değişiklik (Diff)">
                                <i class="bi bi-eye"></i> Detay
                            </button>
                            @if($canRollback && !empty($log->old_values) && !empty($log->model_type) && !empty($log->model_id))
                            <button type="button" class="btn btn-outline-warning btn-sm rollback-btn" data-id="{{ $log->id }}" data-desc="{{ $log->description }}" title="Değişikliği Geri Al (Rollback)">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-shield-check display-4 text-secondary mb-2 d-block"></i>
                        <p class="mb-0 fw-semibold">Belirtilen kriterlere uygun denetim kaydı bulunamadı.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    @if($logs->hasPages())
    <div class="mt-4 d-flex justify-content-between align-items-center">
        <small class="text-muted">Toplam <strong>{{ $logs->total() }}</strong> kayıttan <strong>{{ $logs->firstItem() }}-{{ $logs->lastItem() }}</strong> arası listeleniyor.</small>
        {{ $logs->links() }}
    </div>
    @endif
</div>

<!-- Log Detail & Diff Modal -->
<div class="modal fade" id="auditDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="auditModalTitle">
                    <i class="bi bi-search me-1 text-primary"></i> Denetim Kaydı Detayı #<span id="modalLogId"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="modalLoading" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted">Log detayları ve diff analizi yükleniyor...</p>
                </div>
                <div id="modalContent" style="display: none;">
                    <!-- General Metadata Table -->
                    <div class="row g-2 mb-3 small">
                        <div class="col-md-6">
                            <ul class="list-group list-group-flush border rounded">
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Tarih & Saat:</span>
                                    <strong id="modalDate"></strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Kullanıcı / Aktör:</span>
                                    <strong id="modalUser"></strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">IP Adresi:</span>
                                    <span class="badge bg-light text-dark border font-monospace" id="modalIp"></span>
                                </li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="list-group list-group-flush border rounded">
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Kategori / Aksiyon:</span>
                                    <span id="modalCategoryAction"></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Önem Derecesi:</span>
                                    <span id="modalSeverity"></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span class="text-muted">Hedef Model:</span>
                                    <strong id="modalModel"></strong>
                                </li>
                            </ul>
                        </div>
                        <div class="col-12 mt-2">
                            <div class="p-2 rounded bg-light border">
                                <small class="text-muted d-block fw-bold mb-1">Açıklama:</small>
                                <div id="modalDesc" class="text-dark"></div>
                            </div>
                        </div>
                        <div class="col-12" id="modalUserAgentBox">
                            <small class="text-muted d-block font-monospace fs-8" id="modalUserAgent"></small>
                        </div>
                    </div>

                    <!-- Side-by-Side Diff Section -->
                    <div id="diffSection">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="bi bi-arrow-left-right me-1 text-primary"></i> Değişiklik Karşılaştırması (Diff)
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm font-monospace small">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 25%;">Alan Adı</th>
                                        <th style="width: 37.5%;" class="bg-danger-subtle text-danger">Eski Değer (Önceki Durum)</th>
                                        <th style="width: 37.5%;" class="bg-success-subtle text-success">Yeni Değer (Güncel Durum)</th>
                                    </tr>
                                </thead>
                                <tbody id="diffTableBody">
                                    <!-- Dynamic rows -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div id="noDiffSection" class="alert alert-secondary text-center small my-2 py-3" style="display: none;">
                        <i class="bi bi-info-circle me-1"></i>Bu işlem için kayıtlı bir alan değişikliği (diff) bulunmuyor.
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <div id="modalRollbackAction"></div>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

<!-- Rollback Confirmation Modal Form -->
<form id="rollbackForm" method="post" action="" style="display: none;">
    @csrf
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const detailModal = new bootstrap.Modal(document.getElementById('auditDetailModal'));
    const modalLoading = document.getElementById('modalLoading');
    const modalContent = document.getElementById('modalContent');
    const diffSection = document.getElementById('diffSection');
    const noDiffSection = document.getElementById('noDiffSection');
    const diffTableBody = document.getElementById('diffTableBody');
    const modalRollbackAction = document.getElementById('modalRollbackAction');

    document.querySelectorAll('.view-diff-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const logId = this.getAttribute('data-id');
            document.getElementById('modalLogId').textContent = logId;
            
            modalLoading.style.display = 'block';
            modalContent.style.display = 'none';
            diffTableBody.innerHTML = '';
            modalRollbackAction.innerHTML = '';
            detailModal.show();

            fetch(`/audit-logs/${logId}`)
                .then(r => r.json())
                .then(data => {
                    modalLoading.style.display = 'none';
                    modalContent.style.display = 'block';

                    document.getElementById('modalDate').textContent = data.created_at || '-';
                    document.getElementById('modalUser').textContent = data.user_name || '-';
                    document.getElementById('modalIp').textContent = data.ip_address || '-';
                    document.getElementById('modalCategoryAction').innerHTML = `${data.category_badge} <span class="badge bg-secondary font-monospace ms-1">${data.action}</span>`;
                    document.getElementById('modalSeverity').innerHTML = data.severity_badge;
                    document.getElementById('modalModel').textContent = data.model_type ? `${data.model_type} (#${data.model_id})` : 'Yok / Bağımsız';
                    document.getElementById('modalDesc').textContent = data.description || '-';
                    document.getElementById('modalUserAgent').textContent = data.user_agent ? `User-Agent: ${data.user_agent}` : '';

                    if (data.has_diff && (data.old_values || data.new_values)) {
                        diffSection.style.display = 'block';
                        noDiffSection.style.display = 'none';

                        const allKeys = new Set([
                            ...Object.keys(data.old_values || {}),
                            ...Object.keys(data.new_values || {})
                        ]);

                        let rowsHtml = '';
                        allKeys.forEach(key => {
                            const oldVal = data.old_values ? data.old_values[key] : null;
                            const newVal = data.new_values ? data.new_values[key] : null;

                            const formatVal = (v) => {
                                if (v === null || v === undefined) return '<span class="text-muted font-italic">null</span>';
                                if (typeof v === 'boolean') return v ? 'true (aktif)' : 'false (pasif)';
                                if (typeof v === 'object') return `<pre class="mb-0 fs-8">${JSON.stringify(v, null, 2)}</pre>`;
                                return String(v);
                            };

                            const isChanged = JSON.stringify(oldVal) !== JSON.stringify(newVal);

                            rowsHtml += `
                                <tr class="${isChanged ? 'table-warning-subtle' : ''}">
                                    <td class="fw-bold text-dark">${key}</td>
                                    <td class="text-danger bg-danger-subtle">${formatVal(oldVal)}</td>
                                    <td class="text-success bg-success-subtle">${formatVal(newVal)}</td>
                                </tr>
                            `;
                        });

                        diffTableBody.innerHTML = rowsHtml;
                    } else {
                        diffSection.style.display = 'none';
                        noDiffSection.style.display = 'block';
                    }

                    if (data.can_rollback) {
                        modalRollbackAction.innerHTML = `
                            <button type="button" class="btn btn-warning fw-bold" onclick="triggerRollback(${data.id})">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Bu Değişikliği Geri Al (Rollback)
                            </button>
                        `;
                    }
                })
                .catch(err => {
                    modalLoading.innerHTML = `<div class="alert alert-danger">Log detayı yüklenirken bir hata oluştu.</div>`;
                });
        });
    });

    document.querySelectorAll('.rollback-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const logId = this.getAttribute('data-id');
            const desc = this.getAttribute('data-desc');
            triggerRollback(logId, desc);
        });
    });
});

function triggerRollback(logId, desc = '') {
    if (confirm(`DİKKAT: #${logId} nolu denetim kaydındaki değişiklik geri alınacak ve önceki veriler veritabanına geri yüklenecektir.\n\nEmin misiniz?`)) {
        const form = document.getElementById('rollbackForm');
        form.action = `/audit-logs/${logId}/rollback`;
        form.submit();
    }
}
</script>
@endpush
@endsection
