@extends('layouts.app')

@section('title', "{$user->full_name} — Kullanıcı Profilini Düzenle | BT Talep ve Destek Sistemi")

@section('content')
<form id="userEditForm" method="post" action="{{ route('users.update', $user) }}">
    @csrf
    @method('PUT')

    <!-- Top Hero Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('users.index') }}" class="text-decoration-none text-secondary small fw-bold">
                <i class="bi bi-arrow-left me-1"></i>Kullanıcı Listesine Dön
            </a>
            <div class="d-flex align-items-center gap-3 mt-2">
                <div class="ys-avatar-sm">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <h1 class="ys-page-title mb-0">{{ $user->full_name }}</h1>
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                        <span class="badge bg-light text-dark border">{{ $user->title ?? 'Personel' }}</span>
                        <span class="badge bg-light text-primary border font-monospace">
                            <i class="bi bi-person-badge text-primary me-1"></i>{{ $user->username }}
                        </span>

                        @if($user->is_ldap_user)
                        <span class="badge bg-primary"><i class="bi bi-shield-lock me-1"></i>Active Directory Hesabı</span>
                        @else
                        <span class="badge bg-info text-dark">Yerel Kullanıcı</span>
                        @endif

                        @if($user->is_custom_email)
                        <span class="badge bg-success"><i class="bi bi-lock-fill me-1"></i>Özel E-Posta Kilitli</span>
                        @endif

                        @if($user->status)
                        <span class="badge bg-success">Aktif</span>
                        @else
                        <span class="badge bg-danger">Pasif</span>
                        @endif

                        @if($user->isManager())
                        <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>Birim Yöneticisi</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('custody.user', $user) }}" class="btn btn-outline-dark px-3 py-2 fw-bold shadow-sm" title="Personelin Birleşik Zimmet Dosyası">
                <i class="bi bi-person-vcard me-1"></i>Zimmet Dosyası ({{ $user->unique_custody_count }})
            </a>
            <a href="{{ route('custody.user.print', $user) }}" target="_blank" class="btn btn-outline-secondary px-3 py-2 fw-bold shadow-sm" title="Zimmet Teslim Tutanağını Yazdır">
                <i class="bi bi-printer me-1"></i>Tutanak Yazdır
            </a>
            <button type="submit" class="btn btn-primary px-4 py-2 fw-bold shadow-sm">
                <i class="bi bi-save me-1"></i>Değişiklikleri Kaydet
            </button>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show ys-alert-auto-dismiss" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="row g-4">
        <!-- Left Column (8 Cols) -->
        <div class="col-lg-8">
            <!-- Card 1: Identity & Contact Information -->
            <div class="ys-card mb-4">
                <h4 class="fw-bold mb-4 text-dark"><i class="bi bi-person-lines-fill me-2"></i>Kimlik & İletişim Bilgileri</h4>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Ad <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Soyad</label>
                        <input type="text" name="surname" value="{{ old('surname', $user->surname) }}" class="form-control @error('surname') is-invalid @enderror">
                        @error('surname')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Dahili / Telefon</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" placeholder="Örn: Dahili 4512 veya 0530...">
                        @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Unvan / Pozisyon</label>
                        <input type="text" name="title" value="{{ old('title', $user->title) }}" class="form-control @error('title') is-invalid @enderror" placeholder="Örn: BT Uzmanı, Saha Mühendisi...">
                        @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Email & Custom Email Override Lock Section -->
                    <div class="col-12">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                                <label class="form-label fw-bold text-dark mb-0">
                                    <i class="bi bi-envelope-fill me-1 text-primary"></i>E-Posta Adresi <span class="text-danger">*</span>
                                </label>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="is_custom_email" value="1" id="is_custom_email_switch" {{ old('is_custom_email', $user->is_custom_email) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold small text-dark" for="is_custom_email_switch">
                                        🔒 Özel E-Posta Kilit (AD Sync Ezmesini Engelle)
                                    </label>
                                </div>
                            </div>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control form-control-lg fw-bold text-dark @error('email') is-invalid @enderror" required>
                            <small class="text-muted d-block mt-2">
                                <i class="bi bi-info-circle text-primary me-1"></i>Kilit açık olduğunda Active Directory senkronizasyonu çalışsa dahi bu e-posta adresi korunur.
                            </small>
                            @error('email')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Departman: AD vs Yerel Kontrolü -->
                    <div class="col-12">
                        <label class="form-label fw-bold text-dark">Bağlı Olduğu Departman</label>
                        @if($user->is_ldap_user)
                        <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-diagram-3-fill text-primary fs-5 me-2"></i>
                                <div>
                                    <strong class="text-dark fs-6">{{ $user->department->name ?? 'Departman Atanmadı' }}</strong>
                                    <small class="text-muted d-block">Active Directory OU eşleşmesi ile otomatik yönetilir.</small>
                                </div>
                            </div>
                            <span class="badge bg-white text-secondary border font-monospace px-2.5 py-1.5">
                                <i class="bi bi-lock-fill text-warning me-1"></i>OU={{ $user->department->ldap_ou ?? 'Genel' }}
                            </span>
                        </div>
                        @else
                        <select name="department_id" class="form-select @error('department_id') is-invalid @enderror">
                            <option value="">-- Departman Atanmadı --</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id', $user->department_id) == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('department_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @endif
                    </div>
                </div>
            </div>

            <!-- Card 2: Onay Hiyerarşisi & Yönetici Ataması -->
            <div class="ys-card mb-4">
                <h4 class="fw-bold mb-3 text-dark"><i class="bi bi-person-check-fill me-2"></i>Onay Hiyerarşisi & Yönetici</h4>

                @if($user->isManager())
                <!-- Birim Yöneticisi Rozeti / Bilgilendirmesi -->
                <div class="alert alert-success border-success bg-success-subtle p-3 rounded-3 mb-0">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="bi bi-shield-check text-success fs-5"></i>
                        <h6 class="fw-bold mb-0 text-success">Birim Yöneticisi / Departman Amiri</h6>
                    </div>
                    <p class="small text-dark mb-0">
                        Bu kullanıcı <strong>{{ $user->department->name ?? 'Birim' }}</strong> departmanının amiridir. Açtığı tüm biletler <strong>doğrudan yetkili</strong> kabul edilir ve amir onay sürecine tabi olmadan çözücü havuza aktarılır.
                    </p>
                </div>
                @else
                <!-- Normal Personel İçin Seçici -->
                <div>
                    <label class="form-label fw-bold text-dark">Bağlı Olduğu Onay Amiri</label>
                    <select name="manager_id" class="form-select @error('manager_id') is-invalid @enderror">
                        <option value="">-- Bireysel Yönetici Seçilmedi (Departman Amiri Miras Alınır) --</option>
                        @foreach($managers as $m)
                        <option value="{{ $m->id }}" {{ old('manager_id', $user->manager_id) == $m->id ? 'selected' : '' }}>
                            {{ $m->full_name }} ({{ $m->department->name ?? 'Departman Yok' }} - {{ $m->title ?? 'Yönetici' }})
                        </option>
                        @endforeach
                    </select>

                    <div class="mt-2.5 small">
                        @if($user->manager_id && $user->manager && $user->manager_id !== $user->id)
                        <div class="text-primary fw-medium">
                            <i class="bi bi-person-fill text-primary me-1"></i>Bu personele doğrudan bireysel amir olarak <strong>{{ $user->manager->full_name }}</strong> atanmıştır.
                        </div>
                        @elseif($user->department && $user->department->manager && $user->department->manager_id !== $user->id)
                        <div class="text-secondary">
                            <i class="bi bi-diagram-3-fill me-1 text-primary"></i>Bireysel amir atanmadığı için onaylar otomatik olarak <strong>{{ $user->department->name }}</strong> departman yöneticisi (<strong>{{ $user->department->manager->full_name }}</strong>) onayına gidecektir.
                        </div>
                        @else
                        <div class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>Bu personelin bağlı olduğu departmanda atanmış bir yönetici bulunmuyor.
                        </div>
                        @endif
                    </div>
                    @error('manager_id')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                @endif
            </div>

            <!-- Card 3: Permissions & Account Status -->
            <div class="ys-card mb-4">
                <h4 class="fw-bold mb-3 text-dark"><i class="bi bi-shield-check me-2"></i>Hesap Durumu & Rol Bilgisi</h4>

                <div class="row g-3 align-items-center">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="form-check form-switch mb-1">
                                <input type="hidden" name="status" value="0">
                                <input class="form-check-input" type="checkbox" name="status" value="1" id="status_switch" {{ old('status', $user->status) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold text-dark fs-6" for="status_switch">
                                    Hesap Aktif
                                </label>
                            </div>
                            <small class="text-muted d-block">Pasife alınan kullanıcılar sisteme giriş yapamaz.</small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <label class="fw-bold text-dark fs-6 mb-1 d-block">
                                <i class="bi bi-person-badge text-primary me-1"></i>Sistem Rolü
                            </label>
                            <span class="badge bg-primary fs-6 px-3 py-1">
                                {{ $user->roles->first()?->display_name ?? ($user->isSuperAdmin() ? 'Sistem Yöneticisi' : 'Standart Personel') }}
                            </span>
                            <small class="text-muted d-block mt-1">Rol atamaları yalnızca Süper Admin Yetkilendirme Paneli üzerinden değiştirilebilir.</small>
                        </div>
                    </div>

                    @if($user->isInServiceDepartment())
                    @php
                        $modLabels = [
                            'it' => 'Bilgi Teknolojileri (BT)',
                            'erp' => 'ERP & Kurumsal Sistemler',
                            'administrative' => 'İdari İşler',
                        ];
                        $userModName = $modLabels[$user->getServiceModule()] ?? 'Hizmet Masası';
                    @endphp
                    <div class="col-md-12">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" name="can_handle_tickets" value="1" id="can_handle_switch" {{ old('can_handle_tickets', $user->can_handle_tickets ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold text-dark fs-6" for="can_handle_switch">
                                    <i class="bi bi-headset text-primary me-1"></i>Destek Taleplerini Karşılar ({{ $userModName }} Uzman Havuzu)
                                </label>
                            </div>
                            <small class="text-muted d-block">
                                Bu seçenek <strong>açık</strong> olduğunda personel bağlı olduğu <strong>{{ $userModName }}</strong> uzman havuzunda yer alır, yeni talep e-posta bildirimlerini alır ve bilet atama listesinde görünür.<br>
                                Bu seçenek <strong>kapalı</strong> olduğunda personel biriminde kalır ancak operasyonel bilet çözücüsü sayılmaz, yeni talep e-postaları kendisine iletilmez.
                            </small>
                        </div>
                    </div>
                    @endif
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-primary px-5 py-2 fw-bold fs-6">
                        <i class="bi bi-save me-2"></i>Değişiklikleri Kaydet
                    </button>
                </div>
            </div>

            <!-- Card 4: Personelin Üzerindeki Zimmetler -->
            <div class="ys-card mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h4 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-person-vcard text-primary me-2"></i>Personelin Zimmetli Cihazları (BT & IFS)
                    </h4>
                    <div class="d-flex gap-2">
                        <a href="{{ route('custody.user', $user) }}" class="btn btn-sm btn-outline-primary fw-bold">
                            <i class="bi bi-folder2-open me-1"></i>Tam Zimmet Dosyası
                        </a>
                        <a href="{{ route('custody.user.print', $user) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Zimmet Tutanağı Yazdır">
                            <i class="bi bi-printer me-1"></i>Yazdır
                        </a>
                    </div>
                </div>
                @php
                    $userItAssets = $user->assignedAssets ?? collect();
                    $userIfsItems = $user->other_ifs_items ?? collect();
                @endphp
                @if($userItAssets->isEmpty() && $userIfsItems->isEmpty())
                    <div class="text-center py-4 text-muted small">
                        <i class="bi bi-box-seam fs-3 d-block mb-1 opacity-50"></i>
                        Bu personelin üzerinde henüz kayıtlı BT veya IFS zimmeti bulunmuyor.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table ys-table align-middle mb-0" style="font-size: 13px;">
                            <thead>
                                <tr>
                                    <th>Tür</th>
                                    <th>Etiket / Kod</th>
                                    <th>Cihaz / Ekipman Adı</th>
                                    <th>Seri No</th>
                                    <th>Zimmet Tarihi</th>
                                    <th class="text-end">İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($userItAssets as $asset)
                                    <tr>
                                        <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle">BT Donanım</span></td>
                                        <td><code class="fw-bold text-dark">{{ $asset->asset_tag }}</code></td>
                                        <td>
                                            <strong class="text-dark">{{ $asset->name }}</strong>
                                            @if($asset->brand || $asset->model)
                                                <small class="text-muted d-block">{{ trim($asset->brand . ' ' . $asset->model) }}</small>
                                            @endif
                                        </td>
                                        <td><code>{{ $asset->serial_number ?: '—' }}</code></td>
                                        <td><small class="fw-semibold">{{ $asset->assigned_at?->format('d.m.Y') ?? '—' }}</small></td>
                                        <td class="text-end">
                                            <a href="{{ route('inventory.show', $asset) }}" class="btn btn-sm btn-outline-secondary py-1 px-2" style="font-size: 12px;">Cihaz Kartı</a>
                                        </td>
                                    </tr>
                                @endforeach
                                @foreach($userIfsItems as $ifs)
                                    <tr>
                                        <td><span class="badge" style="background: rgba(124,58,237,0.12); color: #7c3aed;">IFS ERP</span></td>
                                        <td><span class="badge bg-light text-dark border">{{ $ifs->item_code ?: ($ifs->zimmet_no ?: 'IFS') }}</span></td>
                                        <td>
                                            <strong class="text-dark">{{ $ifs->item_name }}</strong>
                                            @if($ifs->aciklama)<small class="text-muted d-block">{{ $ifs->aciklama }}</small>@endif
                                        </td>
                                        <td><code>{{ $ifs->serial_no ?: '—' }}</code></td>
                                        <td><small class="fw-semibold">{{ $ifs->assigned_date?->format('d.m.Y') ?? '—' }}</small></td>
                                        <td class="text-end">
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $ifs->statu_text ?: 'Zimmet Verildi' }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Card 5: Recent Ticket History -->
            <div class="ys-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="fw-bold mb-0 text-dark"><i class="bi bi-headset me-2"></i>Personelin Son Destek Talepleri</h4>
                    <span class="badge bg-light text-secondary border">Son 10 Talep</span>
                </div>
                <div class="table-responsive">
                    <table class="table ys-table align-middle">
                        <thead>
                            <tr>
                                <th>Talep No</th>
                                <th>Konu</th>
                                <th>Kategori</th>
                                <th>Durum</th>
                                <th>Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($user->tickets as $t)
                            <tr>
                                <td>
                                    <a href="{{ route('tickets.show', $t) }}" class="fw-bold text-decoration-none text-primary">
                                        {{ $t->ticket_no }}
                                    </a>
                                </td>
                                <td><span class="text-dark fw-medium">{{ $t->subject }}</span></td>
                                <td><span class="badge bg-light text-dark border">{{ $t->category }}</span></td>
                                <td><span class="badge bg-info text-dark">{{ $t->status }}</span></td>
                                <td><small class="text-secondary">{{ $t->created_at->format('d.m.Y H:i') }}</small></td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-secondary">
                                    <i class="bi bi-inbox text-muted fs-4 d-block mb-1"></i>
                                    Bu personele ait henüz destek talebi bulunmuyor.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Sidebar (4 Cols) -->
        <div class="col-lg-4">
            <!-- Corporate Identity & AD Summary Card -->
            <div class="ys-card mb-4">
                <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-shield-lock me-2 text-primary"></i>Kurumsal Kimlik & Erişim</h5>

                <div class="ys-status-row">
                    <span class="text-secondary">Kimlik Tipi:</span>
                    <strong>{{ $user->is_ldap_user ? 'Active Directory Domain' : 'Yerel Veritabanı' }}</strong>
                </div>

                <div class="ys-status-row">
                    <span class="text-secondary">Domain:</span>
                    <span class="font-monospace text-dark fw-medium">opsdock.local</span>
                </div>

                <div class="ys-status-row">
                    <span class="text-secondary">E-Posta Durumu:</span>
                    @if($user->is_custom_email)
                    <span class="badge bg-success"><i class="bi bi-lock-fill me-1"></i>Özel (Kilitli)</span>
                    @else
                    <span class="badge bg-light text-dark border">Otomatik AD Sync</span>
                    @endif
                </div>

                <div class="ys-status-row">
                    <span class="text-secondary">Son Giriş Tarihi:</span>
                    <strong class="text-dark">{{ $user->last_login_at ? $user->last_login_at->format('d.m.Y H:i') : 'Henüz Giriş Yapmadı' }}</strong>
                </div>

                @if($user->dn)
                <div class="mt-3 pt-3 border-top">
                    <span class="text-secondary small d-block mb-1">Active Directory DN:</span>
                    <div class="p-2 bg-light rounded border text-muted font-monospace small text-break" style="font-size: 11px;">
                        {{ $user->dn }}
                    </div>
                </div>
                @endif
            </div>

            <!-- Direct Reports / Team Card (If has subordinates) -->
            @if($user->directReports->count() > 0)
            <div class="ys-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-people me-2 text-primary"></i>Bağlı Ekibi</h5>
                    <span class="badge bg-primary rounded-pill">{{ $user->directReports->count() }} Personel</span>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach($user->directReports as $sub)
                    <li class="list-group-item bg-transparent px-0 d-flex justify-content-between align-items-center">
                        <div>
                            <a href="{{ route('users.edit', $sub) }}" class="fw-bold text-decoration-none text-dark d-block">
                                {{ $sub->full_name }}
                            </a>
                            <small class="text-secondary">{{ $sub->title ?? 'Personel' }}</small>
                        </div>
                        <a href="{{ route('users.edit', $sub) }}" class="btn btn-sm btn-outline-secondary">
                            İncele
                        </a>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
    </div>
</form>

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
