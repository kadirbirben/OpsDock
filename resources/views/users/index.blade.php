@extends('layouts.app')

@section('title', 'Kullanıcı Dizin Rehberi')

@section('content')
@php
    $authUser = auth()->user();
    $canManage = $authUser && ($authUser->isSuperAdmin() || $authUser->isItManager());
@endphp

<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <span class="ys-eyebrow">KURUMSAL DİZİN & KULLANICILAR</span>
        <h1 class="ys-page-title">Kullanıcı Dizin Rehberi</h1>
        <p class="text-secondary mb-0">Active Directory entegreli şirket personeli, unvanları ve birim yöneticileri.</p>
    </div>
    @if($canManage)
    <div class="d-flex gap-2">
        <form method="post" action="{{ route('users.sync-ldap') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary fw-bold">
                <i class="bi bi-arrow-repeat me-1"></i>Active Directory Senkronizasyon
            </button>
        </form>
        <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#newUserModal">
            <i class="bi bi-person-plus-fill me-1"></i>Yeni Kullanıcı Ekle
        </button>
    </div>
    @endif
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
            <div class="ys-kpi-icon text-primary"><i class="bi bi-people"></i></div>
            <strong>{{ $stats['total_users'] }}</strong>
            <span>Toplam Personel</span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-success"><i class="bi bi-person-check"></i></div>
            <strong>{{ $stats['active_users'] }}</strong>
            <span>Aktif Kullanıcılar</span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-secondary"><i class="bi bi-person-x"></i></div>
            <strong>{{ $stats['passive_users'] }}</strong>
            <span>Pasif Kullanıcılar</span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="ys-kpi">
            <div class="ys-kpi-icon text-info"><i class="bi bi-shield-lock"></i></div>
            <strong>{{ $stats['ldap_users'] }}</strong>
            <span>Active Directory Hesabı</span>
        </div>
    </div>
</div>

<!-- Main User Directory Card -->
<div class="ys-card">
    <!-- Status Filter Tabs -->
    <ul class="nav nav-tabs ys-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link {{ $status === 'all' ? 'active' : '' }}" href="{{ route('users.index', ['status' => 'all', 'search' => $search, 'department_id' => $departmentId]) }}">
                Tüm Kullanıcılar ({{ $stats['total_users'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $status === 'active' ? 'active' : '' }}" href="{{ route('users.index', ['status' => 'active', 'search' => $search, 'department_id' => $departmentId]) }}">
                <i class="bi bi-check2-circle text-success me-1"></i>Aktif ({{ $stats['active_users'] }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $status === 'passive' ? 'active' : '' }}" href="{{ route('users.index', ['status' => 'passive', 'search' => $search, 'department_id' => $departmentId]) }}">
                <i class="bi bi-slash-circle text-secondary me-1"></i>Pasif ({{ $stats['passive_users'] }})
            </a>
        </li>
    </ul>

    <!-- Search & Filter Bar -->
    <form method="get" action="{{ route('users.index') }}" class="row g-3 mb-4">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search"></i></span>
                <input type="text" name="search" value="{{ $search }}" class="form-control border-start-0" placeholder="Ad, soyad, kullanıcı adı veya unvan ara...">
            </div>
        </div>
        <div class="col-md-4">
            <select name="department_id" class="form-select">
                <option value="">-- Tüm Departmanlar --</option>
                @foreach($departments as $d)
                <option value="{{ $d->id }}" {{ $departmentId == $d->id ? 'selected' : '' }}>
                    {{ $d->name }} ({{ $d->users_count }} Kişi)
                </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1 fw-bold">
                <i class="bi bi-funnel me-1"></i>Filtrele
            </button>
            @if($departmentId || $search)
            <a href="{{ route('users.index', ['status' => $status]) }}" class="btn btn-outline-danger" title="Filtreleri Temizle">
                <i class="bi bi-x-circle"></i>
            </a>
            @endif
        </div>
    </form>

    <!-- Users Table -->
    <div class="table-responsive">
        <table class="table ys-table align-middle">
            <thead>
                <tr>
                    <th style="min-width: 200px;">Ad Soyad</th>
                    <th>Kullanıcı Adı & E-Posta</th>
                    <th>Unvan</th>
                    <th>Departman</th>
                    <th>Bağlı Olduğu Yönetici</th>
                    <th class="text-center">Zimmet</th>
                    <th class="text-center">Durum</th>
                    @if($canManage)
                    <th class="text-end" style="min-width: 220px;">İşlem</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr class="{{ $user->status ? '' : 'table-light text-muted' }}">
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="ys-avatar-sm me-3 {{ $user->status ? '' : 'opacity-50' }}">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                @if($canManage)
                                <a href="{{ route('users.edit', $user) }}" class="fw-bold text-decoration-none {{ $user->status ? 'text-dark' : 'text-secondary' }}">
                                    {{ $user->full_name }}
                                </a>
                                @else
                                <strong class="{{ $user->status ? 'text-dark' : 'text-secondary' }}">{{ $user->full_name }}</strong>
                                @endif
                                
                                @if($user->isSuperAdmin())
                                <span class="badge bg-danger ms-1">SİSTEM YÖNETİCİSİ</span>
                                @endif
                                @if($user->isInServiceDepartment() && !$user->canHandleTickets())
                                <span class="badge bg-secondary-subtle text-secondary border ms-1" title="Operasyonel Destek Havuzunda Yer Almaz"><i class="bi bi-headset-vr me-1"></i>Çözücü Değil</span>
                                @endif
                                @if($user->is_custom_email)
                                <span class="badge bg-success ms-1" title="Özel E-Posta Korumalı"><i class="bi bi-lock-fill"></i></span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="fw-medium {{ $user->status ? 'text-primary' : 'text-secondary' }}">{{ $user->username }}</div>
                        @if($user->email)
                        <small class="text-secondary">{{ $user->email }}</small>
                        @else
                        <small class="text-muted fst-italic"><i class="bi bi-dash me-1"></i>E-Posta Tanımsız</small>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-light text-secondary border fw-normal px-2.5 py-1.5">
                            {{ $user->title ?? '-' }}
                        </span>
                    </td>
                    <td>
                        <strong>{{ $user->department->name ?? 'Atanmadı' }}</strong>
                    </td>
                    <td>
                        @if($user->isManager())
                        <div class="d-flex flex-column">
                            <span class="text-dark fw-bold"><i class="bi bi-person-badge-fill text-primary me-1"></i>Departman Yöneticisi</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-1.5 py-0.5 mt-0.5 fw-medium" style="font-size: 10px; width: fit-content;">
                                <i class="bi bi-shield-check me-1"></i>Doğrudan Yetkili (Onaysız)
                            </span>
                        </div>
                        @elseif($user->manager_id && $user->manager && $user->manager_id !== $user->id)
                        <div class="d-flex flex-column">
                            <span class="text-dark fw-semibold"><i class="bi bi-person-fill text-primary me-1"></i>{{ $user->manager->full_name }}</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-1.5 py-0.5 mt-0.5 fw-medium" style="font-size: 10px; width: fit-content;">Bireysel Yönetici</span>
                        </div>
                        @elseif($user->department && $user->department->manager && $user->department->manager_id !== $user->id)
                        <div class="d-flex flex-column">
                            <span class="text-dark fw-semibold"><i class="bi bi-diagram-3-fill text-secondary me-1"></i>{{ $user->department->manager->full_name }}</span>
                            <span class="badge bg-light text-secondary border px-1.5 py-0.5 mt-0.5 fw-medium" style="font-size: 10px; width: fit-content;">{{ $user->department->name }} Md. (Miras)</span>
                        </div>
                        @else
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fw-normal"><i class="bi bi-exclamation-triangle me-1"></i>Yönetici Atanmadı</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @php
                            $totCustody = $user->unique_custody_count ?? (($user->assigned_assets_count ?? 0) + ($user->ifs_custody_items_count ?? 0));
                            $itCustody = $user->it_custody_count ?? ($user->assigned_assets_count ?? 0);
                            $extraIfs = $user->other_ifs_count ?? 0;
                        @endphp
                        @if($totCustody > 0)
                            <a href="{{ route('custody.user', $user) }}" class="btn btn-sm btn-light border py-1 px-2 text-decoration-none d-inline-flex align-items-center gap-1.5 shadow-2xs" title="Personelin Zimmet Dosyasını Aç">
                                <span class="badge bg-primary rounded-pill px-1.5">{{ $totCustody }}</span>
                                <span class="small fw-semibold text-dark">
                                    @if($extraIfs > 0)
                                        {{ $itCustody }} BT + {{ $extraIfs }} Harici IFS
                                    @elseif($itCustody > 0)
                                        {{ $itCustody }} Cihaz
                                    @else
                                        {{ $totCustody }} Kalem
                                    @endif
                                </span>
                            </a>
                        @else
                            <a href="{{ route('custody.user', $user) }}" class="text-muted small text-decoration-none d-inline-flex align-items-center gap-1 opacity-75" title="Zimmet Atanmadı - Dosyayı Aç">
                                <i class="bi bi-dash-circle text-secondary"></i>
                                <span>Yok</span>
                            </a>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($user->status)
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5">
                            <i class="bi bi-check2-circle me-1"></i>Aktif
                        </span>
                        @else
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1.5">
                            <i class="bi bi-slash-circle me-1"></i>Pasif
                        </span>
                        @endif
                    </td>
                    @if($canManage)
                    <td class="text-end">
                        <div class="d-inline-flex gap-1.5 align-items-center">
                            <a href="{{ route('custody.user', $user) }}" class="btn btn-sm btn-outline-dark fw-medium" title="Personel Zimmet Kartı">
                                <i class="bi bi-person-vcard me-1"></i>Zimmet
                            </a>
                            <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary fw-medium" title="Düzenle">
                                <i class="bi bi-pencil-square me-1"></i>Düzenle
                            </a>
                            
                            @if($user->id !== $authUser->id)
                            <form method="post" action="{{ route('users.toggle', $user) }}" class="d-inline" onsubmit="return confirm('{{ $user->full_name }} kullanıcısını {{ $user->status ? 'pasife almak' : 'aktif etmek' }} istediğinize emin misiniz?');">
                                @csrf
                                @if($user->status)
                                <button type="submit" class="btn btn-sm btn-outline-danger fw-medium" title="Hesabı Pasife Al">
                                    <i class="bi bi-person-x me-1"></i>Pasife Al
                                </button>
                                @else
                                <button type="submit" class="btn btn-sm btn-outline-success fw-medium" title="Hesabı Aktifleştir">
                                    <i class="bi bi-person-check me-1"></i>Aktif Et
                                </button>
                                @endif
                            </form>
                            @endif
                        </div>
                    </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $canManage ? 8 : 7 }}" class="text-center py-5 text-secondary">
                        <i class="bi bi-search fs-3 d-block mb-2 text-muted"></i>
                        Kriterlere uygun kullanıcı bulunamadı.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $users->links('pagination::bootstrap-5') }}
    </div>
</div>

<!-- Modal: New User (Only for Admins/Managers) -->
@if($canManage)
<div class="modal fade" id="newUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="{{ route('users.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-2"></i>Yeni Yerel Kullanıcı Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Ad <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Soyad</label>
                            <input type="text" name="surname" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Kullanıcı Adı <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">E-Posta Adresi</label>
                            <input type="email" name="email" class="form-control" placeholder="ad.soyad@example.net">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Departman</label>
                            <select name="department_id" class="form-select">
                                <option value="">-- Departman Seçiniz --</option>
                                @foreach($departments as $d)
                                <option value="{{ $d->id }}">{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Unvan / Pozisyon</label>
                            <input type="text" name="title" class="form-control" placeholder="Örn: BT Uzmanı">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Giriş Şifresi <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required minlength="6">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Kullanıcıyı Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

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
