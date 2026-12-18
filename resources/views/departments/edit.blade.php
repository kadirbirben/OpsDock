@extends('layouts.app')

@section('title', "{$department->name} — Departman Düzenle | BT Talep ve Destek Sistemi")

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <a href="{{ route('departments.index') }}" class="text-decoration-none text-secondary small fw-bold">
            <i class="bi bi-arrow-left me-1"></i>Departman Listesine Dön
        </a>
        <div class="d-flex align-items-center gap-3 mt-2">
            <h1 class="ys-page-title mb-0">{{ $department->name }}</h1>
            <span class="badge bg-light text-dark border font-monospace fs-6">
                <i class="bi bi-hdd-network me-1 text-primary"></i>{{ $department->ldap_ou }}
            </span>
            @if($department->is_active)
            <span class="badge bg-success">Aktif</span>
            @else
            <span class="badge bg-secondary">Pasif</span>
            @endif
        </div>
    </div>
    <div>
        <form method="post" action="{{ route('departments.toggle', $department) }}">
            @csrf
            @if($department->is_active)
            <button type="submit" class="btn btn-outline-danger fw-bold">
                <i class="bi bi-slash-circle me-1"></i>Departmanı Pasife Al
            </button>
            @else
            <button type="submit" class="btn btn-outline-success fw-bold">
                <i class="bi bi-check-circle me-1"></i>Departmanı Aktifleştir
            </button>
            @endif
        </form>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show ys-alert-auto-dismiss" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<!-- Top Card: Edit Form -->
<div class="ys-card mb-4">
    <h4 class="fw-bold mb-3 text-dark"><i class="bi bi-pencil-square me-2"></i>Departman Bilgilerini Düzenle</h4>
    <form method="post" action="{{ route('departments.update', $department) }}">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <!-- Görünen Ad -->
            <div class="col-md-6">
                <label class="form-label fw-bold text-dark">Görünen Departman Adı <span class="text-danger">*</span></label>
                <input type="text" name="name" value="{{ old('name', $department->name) }}" class="form-control @error('name') is-invalid @enderror" maxlength="100" required>
                <small class="text-muted">Kullanıcıların ve sistem raporlarının göreceği özelleştirilmiş görünen ad (Sync bu alanı ezmez).</small>
                @error('name')
                <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <!-- AD Kaynak Değeri (ldap_ou) - Readonly -->
            <div class="col-md-6">
                <label class="form-label fw-bold text-secondary">Active Directory Kaynak Değeri (ldap_ou)</label>
                <input type="text" class="form-control font-monospace text-muted bg-light border-secondary-subtle" value="{{ $department->ldap_ou }}" readonly disabled>
                <small class="text-muted"><i class="bi bi-lock-fill me-1 text-warning"></i>Bu alan Active Directory'den otomatik gelir ve hiçbir şekilde düzenlenemez.</small>
            </div>

            <!-- Departman Yöneticisi Select Dropdown -->
            <div class="col-md-6">
                <label class="form-label fw-bold text-dark">Departman Yöneticisi</label>
                <select name="manager_id" class="form-select @error('manager_id') is-invalid @enderror">
                    <option value="">-- Yönetici Seçilmedi --</option>
                    @foreach($allUsers as $u)
                    <option value="{{ $u->id }}" {{ old('manager_id', $department->manager_id) == $u->id ? 'selected' : '' }}>
                        {{ $u->full_name }} ({{ $u->department->name ?? 'Departman Yok' }} - {{ $u->title ?? 'Personel' }})
                    </option>
                    @endforeach
                </select>
                <small class="text-muted">Açılan talep onaylarının yönlendirileceği yetkili birim yöneticisi.</small>
                @error('manager_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <!-- Durum Toggle Switch -->
            <div class="col-md-6 d-flex align-items-center">
                <div class="form-check form-switch mt-3">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active_switch" {{ old('is_active', $department->is_active) ? 'checked' : '' }}>
                    <label class="form-check-label fw-bold text-dark ms-2" for="is_active_switch">
                        Departman Aktif / Kullanılabilir
                    </label>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-4">
            <button type="submit" class="btn btn-primary px-4 py-2 fw-bold">
                <i class="bi bi-save me-1"></i>Değişiklikleri Kaydet
            </button>
        </div>
    </form>
</div>

<!-- Bottom Card: Department Users List -->
<div class="ys-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-people me-2"></i>Departmana Bağlı Personeller</h4>
            <small class="text-secondary">Bu departmana kayıtlı tüm aktif ve pasif kullanıcılar</small>
        </div>
        <span class="badge bg-primary rounded-pill px-3 py-2 fs-6">Toplama {{ $users->total() }} Personel</span>
    </div>

    <div class="table-responsive">
        <table class="table ys-table align-middle">
            <thead>
                <tr>
                    <th>Ad Soyad</th>
                    <th>E-Posta Adresi</th>
                    <th>Unvan</th>
                    <th>Son Giriş Tarihi</th>
                    <th class="text-center">Durum</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td>
                        <a href="{{ route('users.index', ['search' => $user->username]) }}" class="fw-bold text-decoration-none text-primary">
                            {{ $user->full_name }}
                        </a>
                    </td>
                    <td>
                        <span class="text-dark">{{ $user->email }}</span>
                    </td>
                    <td>
                        <span class="text-secondary small">{{ $user->title ?? 'Personel' }}</span>
                    </td>
                    <td>
                        @if($user->last_login_at)
                        <small class="text-dark fw-medium">{{ $user->last_login_at->format('d.m.Y H:i') }}</small>
                        @else
                        <span class="text-muted small">Henüz Giriş Yapmadı</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($user->status)
                        <span class="badge bg-success">Aktif</span>
                        @else
                        <span class="badge bg-secondary">Pasif</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-5 text-secondary">
                        <i class="bi bi-info-circle me-1"></i>Bu departmanda henüz kullanıcı bulunmuyor.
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
