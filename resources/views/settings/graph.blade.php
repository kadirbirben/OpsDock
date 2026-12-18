@extends('layouts.app')

@section('title', 'Microsoft 365 & Graph API Entegrasyon Yönetimi')

@section('content')
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <h4 class="fw-bold mb-1 text-navy d-flex align-items-center gap-2">
                <i class="bi bi-microsoft text-primary"></i> Microsoft 365 & Graph API Yönetimi
            </h4>
            <p class="text-muted small mb-0">E-posta ile tek tıkla onaylama altyapısı, API kimlik bilgileri ve geçerlilik süresi yönetimi</p>
        </div>
        <div class="d-flex gap-2">
            <form action="{{ route('settings.graph.sync') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1 shadow-sm">
                    <i class="bi bi-arrow-repeat"></i> Gelen Kutusunu Şimdi Tara
                </button>
            </form>
            <form action="{{ route('settings.graph.test') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-success btn-sm d-flex align-items-center gap-1 shadow-sm">
                    <i class="bi bi-broadcast"></i> Bağlantıyı Test Et
                </button>
            </form>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <div>{{ session('success') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>{{ session('error') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <!-- Status & Expiry KPI Cards -->
    <div class="row g-3 mb-4">
        <!-- Connection Status -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 {{ $isConnected ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                        <i class="bi {{ $isConnected ? 'bi-shield-check' : 'bi-shield-x' }} fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">API Bağlantı Durumu</div>
                        <div class="fw-bold fs-6 {{ $isConnected ? 'text-success' : 'text-danger' }}">
                            {{ $isConnected ? 'Aktif & Bağlı' : 'Bağlantı Hatası' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Remaining Days / Expiry Counter -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    @php
                        $badgeBg = $daysRemaining > 60 ? 'bg-primary-subtle text-primary' : ($daysRemaining > 15 ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger');
                    @endphp
                    <div class="rounded-3 p-3 {{ $badgeBg }}">
                        <i class="bi bi-calendar-check fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Parola Geçerlilik Süresi</div>
                        <div class="fw-bold fs-6">
                            @if($daysRemaining > 0)
                                <span class="badge {{ $daysRemaining > 60 ? 'bg-primary' : ($daysRemaining > 15 ? 'bg-warning text-dark' : 'bg-danger') }} px-2 py-1">
                                    {{ $daysRemaining }} Gün Kaldı
                                </span>
                            @else
                                <span class="badge bg-danger">Süresi Doldu!</span>
                            @endif
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 11px;">Bitiş: {{ \Carbon\Carbon::parse($expiresAt)->format('d.m.Y') }}</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Target Mailbox -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-info-subtle text-info">
                        <i class="bi bi-mailbox2 fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Hedef Posta Kutusu</div>
                        <div class="fw-bold text-truncate" style="max-width: 170px; font-size: 13.5px;" title="{{ $mailbox }}">
                            {{ $mailbox }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Exchange Policy Isolation -->
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3 bg-secondary-subtle text-secondary">
                        <i class="bi bi-lock-fill fs-3"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Exchange Kısıtlama İlkesi</div>
                        <div class="fw-bold text-success" style="font-size: 13.5px;">
                            🔒 Sadece Helpdesk Kilitli
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($daysRemaining <= 30 && $daysRemaining > 0)
    <div class="alert alert-warning border-warning d-flex align-items-center gap-2 mb-4 shadow-sm" role="alert">
        <i class="bi bi-exclamation-circle-fill fs-4 text-warning"></i>
        <div>
            <strong>Dikkat:</strong> Microsoft Graph API gizli parolasının (Client Secret) süresi <strong>{{ $daysRemaining }} gün</strong> sonra dolacaktır. Lütfen aşağıdaki rehberi takip ederek Azure üzerinden yeni parola üretip formu güncelleyiniz.
        </div>
    </div>
    @elseif($daysRemaining <= 0)
    <div class="alert alert-danger border-danger d-flex align-items-center gap-2 mb-4 shadow-sm" role="alert">
        <i class="bi bi-x-circle-fill fs-4 text-danger"></i>
        <div>
            <strong>Kritik Uyarı:</strong> Microsoft Graph API parolasının süresi dolmuştur! E-posta onaylarını işlemeye devam etmek için lütfen Azure Portal'dan yeni parola oluşturup aşağıya kaydediniz.
        </div>
    </div>
    @endif

    <div class="row g-4">
        <!-- Configuration Form -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="fw-bold mb-0 text-navy d-flex align-items-center gap-2">
                        <i class="bi bi-sliders text-primary"></i> API Kimlik ve Parola Yapılandırması
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('settings.graph.update') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted">Dizin (Tenant) Kimliği</label>
                            <input type="text" name="tenant_id" class="form-control form-control-sm font-monospace" value="{{ old('tenant_id', $tenantId) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted">Uygulama (Client) Kimliği</label>
                            <input type="text" name="client_id" class="form-control form-control-sm font-monospace" value="{{ old('client_id', $clientId) }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-muted">İstemci Gizli Parolası (Client Secret - Value)</label>
                            <div class="input-group input-group-sm">
                                <input type="password" id="secretInput" name="client_secret" class="form-control font-monospace" value="{{ old('client_secret', $clientSecret) }}" required>
                                <button class="btn btn-outline-secondary" type="button" onclick="toggleSecretVisibility()">
                                    <i class="bi bi-eye" id="toggleSecretIcon"></i>
                                </button>
                            </div>
                            <small class="text-muted" style="font-size: 11px;">Azure Portal ➔ Certificates &amp; Secrets ekranındaki "Value" sütunundan alınır.</small>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-muted">Hedef Posta Kutusu</label>
                                <input type="email" name="mailbox" class="form-control form-control-sm" value="{{ old('mailbox', $mailbox) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold small text-muted">Parola Bitiş Tarihi</label>
                                <input type="date" name="expires_at" class="form-control form-control-sm" value="{{ old('expires_at', $expiresAt) }}" required>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                            <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold shadow-sm d-flex align-items-center gap-2">
                                <i class="bi bi-save"></i> Ayarları ve Yeni Parolayı Kaydet
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 2-Year Renewal Guide Box -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 bg-white h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0 text-navy d-flex align-items-center gap-2">
                        <i class="bi bi-shield-lock-fill text-primary"></i> 2 Yıl Sonra Parola Nasıl Yenilenir?
                    </h6>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Tam Rehber</span>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-info border-0 bg-info-subtle small mb-3">
                        <i class="bi bi-info-circle-fill text-info me-1"></i> Süre bittiğinde izinleri veya ayarları baştan yapmanıza gerek yoktur. Yalnızca <strong>Azure Portal</strong>'dan yeni bir parola (Değer) üretip buraya yapıştırmanız yeterlidir:
                    </div>

                    <div class="timeline small">
                        <!-- Step 1 -->
                        <div class="d-flex gap-3 mb-3 pb-2 border-bottom">
                            <div class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 24px; height: 24px;">1</div>
                            <div>
                                <strong class="text-dark">Azure Portal'da Uygulamayı Açın:</strong>
                                <p class="text-muted mb-1 mt-1">
                                    <a href="https://portal.azure.com" target="_blank" class="text-primary text-decoration-none fw-bold">portal.azure.com</a> ➔ <strong>Uygulama kayıtları</strong> ➔ <code>OpsDock Mail Listener</code> seçin.
                                </p>
                                <small class="text-secondary d-block">Sol menüden <strong>"Sertifikalar ve gizli diziler"</strong> sekmesine tıklayın.</small>
                            </div>
                        </div>

                        <!-- Step 2 -->
                        <div class="d-flex gap-3 mb-3 pb-2 border-bottom">
                            <div class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 24px; height: 24px;">2</div>
                            <div>
                                <strong class="text-dark">Yeni İstemci Gizli Dizisi Ekleyin:</strong>
                                <p class="text-muted mb-1 mt-1">
                                    <strong>"+ Yeni istemci gizli dizisi"</strong> butonuna basın. Açılan sağ panelde:
                                </p>
                                <ul class="text-muted ps-3 mb-1" style="font-size: 11.5px;">
                                    <li><strong>Açıklama:</strong> <code>OpsDock</code> yazın.</li>
                                    <li><strong>Süre Sonu:</strong> <code>24 ay</code> <em>(veya Özel)</em> seçin.</li>
                                    <li>Mavi <strong>"Ekle"</strong> butonuna basın.</li>
                                </ul>
                                <small class="text-danger fw-bold d-block">⚠️ Tabloda oluşan "Değer" sütunundaki şifreyi kopyalayın (Gizli Dizi Kimliği DEĞİL, Değer!).</small>
                            </div>
                        </div>

                        <!-- Step 3 -->
                        <div class="d-flex gap-3 mb-0">
                            <div class="badge bg-success rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 24px; height: 24px;">3</div>
                            <div>
                                <strong class="text-dark">OpsDock Paneline Yapıştırıp Kaydedin:</strong>
                                <p class="text-muted mb-1 mt-1">
                                    Soldaki forma yeni şifreyi ve 2 yıl sonrasının tarihini girip <strong>"Ayarları ve Yeni Parolayı Kaydet"</strong>e basın.
                                </p>
                                <small class="text-success fw-bold d-block">✅ "Bağlantıyı Test Et" diyerek yeşil onayı görün. Sistem 2 yıl daha kesintisiz çalışır.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleSecretVisibility() {
    const input = document.getElementById('secretInput');
    const icon = document.getElementById('toggleSecretIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}
</script>
@endsection
