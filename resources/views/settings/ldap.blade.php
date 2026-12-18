@extends('layouts.app')

@section('title', 'Active Directory / LDAP Ayarları | BT Destek Sistemi')

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <span class="ys-eyebrow">YÖNETİM & GÜVENLİK</span>
        <h1 class="ys-page-title">Active Directory / LDAP Entegrasyonu</h1>
        <p class="text-secondary mb-0">Kurumsal Active Directory sunucusu, kullanıcı kimlik doğrulama ve hiyerarşi eşleme ayarları.</p>
    </div>
    <form method="post" action="{{ route('settings.ldap.test') }}">
        @csrf
        <button type="submit" class="btn btn-outline-primary btn-lg">
            <i class="bi bi-broadcast me-2"></i>Bağlantıyı Test Et
        </button>
    </form>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<!-- Connection Status Banner -->
<div class="card mb-4 border-0 shadow-sm {{ $connectionStatus['status'] ? 'bg-success bg-opacity-10 text-success' : 'bg-warning bg-opacity-10 text-dark' }}">
    <div class="card-body d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center">
            <i class="bi {{ $connectionStatus['status'] ? 'bi-shield-check text-success' : 'bi-exclamation-triangle text-warning' }} fs-1 me-3"></i>
            <div>
                <h5 class="mb-1 fw-bold">Sunucu Bağlantı Durumu</h5>
                <p class="mb-0 fs-6">{{ $connectionStatus['message'] }}</p>
            </div>
        </div>
        <span class="badge {{ $settings['ldap_enabled'] === 'true' ? 'bg-success' : 'bg-secondary' }} fs-6 px-3 py-2">
            {{ $settings['ldap_enabled'] === 'true' ? 'AD ENTEGRASYONU AKTİF' : 'PASİF' }}
        </span>
    </div>
</div>

<div class="row g-4">
    <!-- Main Form -->
    <div class="col-lg-8">
        <div class="ys-card">
            <form method="post" action="{{ route('settings.ldap.update') }}">
                @csrf

                <div class="mb-4">
                    <label class="form-label fw-bold">LDAP Entegrasyon Durumu</label>
                    <select name="ldap_enabled" class="form-select form-select-lg">
                        <option value="true" {{ $settings['ldap_enabled'] === 'true' ? 'selected' : '' }}>Aktif (Active Directory Kullanıcı Girişi Açık)</option>
                        <option value="false" {{ $settings['ldap_enabled'] === 'false' ? 'selected' : '' }}>Pasif (Sadece Yerel Giriş)</option>
                    </select>
                </div>

                <hr class="my-4">
                <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-server me-2"></i>Active Directory Sunucu Bağlantısı</h5>

                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Sunucu IP / Host Name <span class="text-danger">*</span></label>
                        <input type="text" name="ldap_host" class="form-control" value="{{ $settings['ldap_host'] }}" placeholder="Örn: 192.0.2.10 veya dc1.shipyard.local" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Port <span class="text-danger">*</span></label>
                        <input type="text" name="ldap_port" class="form-control" value="{{ $settings['ldap_port'] }}" placeholder="389 veya 636" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">Bağlantı Tipi / Protokol</label>
                    <select name="ldap_use_tls" class="form-select">
                        <option value="false" {{ $settings['ldap_use_tls'] === 'false' ? 'selected' : '' }}>Standart LDAP (Port 389)</option>
                        <option value="true" {{ $settings['ldap_use_tls'] === 'true' ? 'selected' : '' }}>Güvenli LDAPS / TLS (Port 636)</option>
                    </select>
                </div>

                <hr class="my-4">
                <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-tree me-2"></i>Dizin ve Yetkilendirme (Base & Bind DN)</h5>

                <div class="mb-3">
                    <label class="form-label fw-bold">Base DN (Kullanıcı Kök Dizini) <span class="text-danger">*</span></label>
                    <input type="text" name="ldap_base_dn" class="form-control" value="{{ $settings['ldap_base_dn'] }}" placeholder="OU=ShipyardUsers,dc=example,DC=local">
                    <small class="text-secondary">Active Directory üzerinde kullanıcıların arandığı kök dizin yolu.</small>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Service Account Bind DN (Yetkili Servis Hesabı)</label>
                    <input type="text" name="ldap_bind_dn" class="form-control" value="{{ $settings['ldap_bind_dn'] }}" placeholder="CN=LdapServiceAccount,OU=ServiceAccounts,dc=example,DC=local">
                    <small class="text-secondary">LDAP sunucusuna sorgu atmak için yetkili domain servis hesabı DN adresi.</small>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">Service Account Password (Servis Hesabı Şifresi)</label>
                    <input type="password" name="ldap_bind_password" class="form-control" value="{{ $settings['ldap_bind_password'] }}" placeholder="••••••••••••">
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">Kullanıcı Eşleme Özniteliği (User Attribute)</label>
                    <input type="text" name="ldap_user_attribute" class="form-control" value="{{ $settings['ldap_user_attribute'] }}" placeholder="sAMAccountName">
                    <small class="text-secondary">Active Directory kullanıcı adı alanı (genellikle <code>sAMAccountName</code> veya <code>userPrincipalName</code>).</small>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary btn-lg px-5">
                        <i class="bi bi-save me-2"></i>Ayarları Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Sidebar Info -->
    <div class="col-lg-4">
        <div class="ys-card mb-4">
            <div class="ys-card-head">
                <h3><i class="bi bi-diagram-3 me-2"></i>Active Directory Mimarisi</h3>
            </div>
            <ul class="small text-secondary ps-3 mb-0">
                <li class="mb-3">
                    <strong class="text-dark d-block">Özelleştirilmiş Kimlik Doğrulama:</strong>
                    Domain kullanıcıları Active Directory şifreleriyle doğrudan sisteme giriş yapar.
                </li>
                <li class="mb-3">
                    <strong class="text-dark d-block">Otomatik Senkronizasyon:</strong>
                    Giriş yapan kullanıcının Ad, Soyad, E-posta, Unvan ve Departman verileri Active Directory üzerinden anlık güncellenir.
                </li>
                <li class="mb-3">
                    <strong class="text-dark d-block">Yönetici Hiyerarşisi (Manager DN):</strong>
                    Active Directory üzerindeki <code>manager</code> özniteliği okunarak Yönetici onay hiyerarşisine otomatik bağlanır.
                </li>
            </ul>
        </div>
    </div>
</div>
@endsection
