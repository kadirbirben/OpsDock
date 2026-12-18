@extends('layouts.app')

@section('title', 'Departman Yönetimi')

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <span class="ys-eyebrow">ORGANİZASYON YÖNETİMİ</span>
        <h1 class="ys-page-title">Departman Yönetimi</h1>
        <p class="text-secondary mb-0">Active Directory OU yapısından çekilen kurumsal departmanlar ve yönetici atamaları.</p>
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

<!-- Metric Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-primary"><i class="bi bi-diagram-3"></i></div>
            <strong>{{ $stats['total'] }}</strong>
            <span>Toplam Departman</span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-success"><i class="bi bi-check-circle"></i></div>
            <strong>{{ $stats['active'] }}</strong>
            <span>Aktif Departman</span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-secondary"><i class="bi bi-x-circle"></i></div>
            <strong>{{ $stats['passive'] }}</strong>
            <span>Pasif Departman</span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-warning"><i class="bi bi-person-badge"></i></div>
            <strong>{{ $stats['with_manager'] }}</strong>
            <span>Yöneticisi Atanmış</span>
        </div>
    </div>
</div>

<!-- Filter Bar & Search -->
<div class="ys-card">
    <ul class="nav nav-tabs ys-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link {{ $status === 'all' ? 'active' : '' }}" href="{{ route('departments.index', ['status' => 'all', 'search' => $search]) }}">
                Tüm Departmanlar ({{ $stats['total'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $status === 'active' ? 'active' : '' }}" href="{{ route('departments.index', ['status' => 'active', 'search' => $search]) }}">
                <i class="bi bi-check2-circle text-success me-1"></i>Aktif ({{ $stats['active'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $status === 'passive' ? 'active' : '' }}" href="{{ route('departments.index', ['status' => 'passive', 'search' => $search]) }}">
                <i class="bi bi-slash-circle text-secondary me-1"></i>Pasif ({{ $stats['passive'] }})
            </a>
        </li>
    </ul>

    <!-- Search Form -->
    <form method="get" action="{{ route('departments.index') }}" class="row g-3 mb-4">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="col-md-9">
            <div class="input-group">
                <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                <input type="text" name="search" value="{{ $search }}" class="form-control border-start-0" placeholder="Görünen Ad veya AD Kaynak OU (ldap_ou) ara...">
            </div>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100 fw-bold">
                <i class="bi bi-funnel me-1"></i>Filtrele
            </button>
        </div>
    </form>

    <!-- Table -->
    <div class="table-responsive">
        <table class="table ys-table align-middle">
            <thead>
                <tr>
                    <th>Görünen Ad</th>
                    <th>AD Kaynak OU Değeri (ldap_ou)</th>
                    <th>Departman Yöneticisi</th>
                    <th class="text-center">Personel Sayısı</th>
                    <th class="text-center">Durum</th>
                    <th class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse($departments as $dept)
                <tr>
                    <td>
                        <a href="{{ route('departments.edit', $dept) }}" class="fw-bold text-decoration-none text-dark fs-6">
                            {{ $dept->name }}
                        </a>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark font-monospace border px-2 py-1">
                            <i class="bi bi-hdd-network text-primary me-1"></i>{{ $dept->ldap_ou }}
                        </span>
                    </td>
                    <td>
                        @if($dept->manager)
                        <span class="fw-medium text-dark"><i class="bi bi-person-check text-success me-1"></i>{{ $dept->manager->full_name }}</span>
                        @else
                        <span class="text-muted small">Yönetici Atanmadı</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge bg-primary rounded-pill px-3 py-1">{{ $dept->users_count }} Kişi</span>
                    </td>
                    <td class="text-center">
                        @if($dept->is_active)
                        <span class="badge bg-success">Aktif</span>
                        @else
                        <span class="badge bg-secondary">Pasif</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <a href="{{ route('users.index', ['department_id' => $dept->id]) }}" class="btn btn-sm btn-outline-secondary me-1">
                            <i class="bi bi-people me-1"></i>Personeller ({{ $dept->users_count }})
                        </a>
                        <a href="{{ route('departments.edit', $dept) }}" class="btn btn-sm btn-primary fw-bold">
                            <i class="bi bi-pencil-square me-1"></i>Düzenle
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-secondary">
                        Aranan kriterlere uygun departman bulunamadı.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $departments->links('pagination::bootstrap-5') }}
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        var alerts = document.querySelectorAll('.ys-alert-auto-dismiss');
        alerts.forEach(function(alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 4000);
});
</script>
@endsection
