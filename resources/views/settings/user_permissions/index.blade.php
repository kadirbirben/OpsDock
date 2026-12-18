@extends('layouts.app')

@section('title', 'Kullanıcı Yetkilendirme & Rol Yönetimi')

@section('content')
<div class="container-fluid px-4 py-4" style="max-width: 1600px;">

    <!-- ÜST BİLGİ & BAŞLIK -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-danger text-white px-2 py-1 fs-8 fw-semibold text-uppercase tracking-wider">
                    <i class="bi bi-shield-lock-fill me-1"></i>Süper Admin Özel Yetki Merkezi
                </span>
                <span class="badge bg-light text-secondary border px-2 py-1 fs-8">
                    <i class="bi bi-person-fill-lock me-1"></i>Tekil Yönetim
                </span>
            </div>
            <h2 class="fw-bold text-dark mb-0 fs-3">Kullanıcı Yetkilendirme & Rol Yönetimi</h2>
            <p class="text-muted small mb-0 mt-1">
                Tersane personellerinin sistem rolleri ve çağrı karşılama (çözücü) yetkileri doğrudan bu ekrandan yönetilir.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-2 px-3">
                <i class="bi bi-people"></i>
                <span>Kullanıcı Dizin Rehberi</span>
            </a>
            <a href="{{ route('settings.user-permissions.index') }}" class="btn btn-light btn-sm border d-flex align-items-center gap-2 px-3" title="Listeyi Yenile">
                <i class="bi bi-arrow-clockwise"></i>
                <span>Yenile</span>
            </a>
        </div>
    </div>

    <!-- FLASH MESAJLARI -->
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2 fs-5 align-middle"></i>
        <span>{{ session('success') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Kapat"></button>
    </div>
    @endif

    <!-- KPI STAT KARTLARI -->
    <div class="row g-3 mb-4">
        <!-- Toplam Personel -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100 rounded-3" style="border-left: 4px solid #1e293b !important;">
                <div class="card-body p-3">
                    <div class="text-muted small fw-semibold text-uppercase">Toplam Personel</div>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                        <span class="fs-3 fw-bold text-dark">{{ $stats['total'] }}</span>
                        <span class="small text-muted">Aktif</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- BT Ekibi -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100 rounded-3" style="border-left: 4px solid #7c3aed !important;">
                <div class="card-body p-3">
                    <div class="text-primary small fw-semibold text-uppercase" style="color: #7c3aed !important;">BT Ekibi</div>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                        <span class="fs-3 fw-bold" style="color: #7c3aed;">{{ $stats['it_team'] }}</span>
                        <span class="small text-muted">Müdür & Uzman</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ERP Ekibi -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100 rounded-3" style="border-left: 4px solid #059669 !important;">
                <div class="card-body p-3">
                    <div class="text-success small fw-semibold text-uppercase" style="color: #059669 !important;">ERP / IFS Ekibi</div>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                        <span class="fs-3 fw-bold" style="color: #059669;">{{ $stats['erp_team'] }}</span>
                        <span class="small text-muted">Müdür & Uzman</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- İdari İşler -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100 rounded-3" style="border-left: 4px solid #d97706 !important;">
                <div class="card-body p-3">
                    <div class="text-warning small fw-semibold text-uppercase" style="color: #d97706 !important;">İdari İşler</div>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                        <span class="fs-3 fw-bold" style="color: #d97706;">{{ $stats['admin_team'] }}</span>
                        <span class="small text-muted">Müdür & Uzman</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Departman Amirleri -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100 rounded-3" style="border-left: 4px solid #9333ea !important;">
                <div class="card-body p-3">
                    <div class="small fw-semibold text-uppercase" style="color: #9333ea;">Birim Amirleri</div>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                        <span class="fs-3 fw-bold" style="color: #9333ea;">{{ $stats['dept_managers'] }}</span>
                        <span class="small text-muted">Onay Yetkili</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Standart Personel -->
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card border-0 shadow-sm h-100 rounded-3" style="border-left: 4px solid #64748b !important;">
                <div class="card-body p-3">
                    <div class="text-muted small fw-semibold text-uppercase">Standart Personel</div>
                    <div class="d-flex align-items-baseline gap-2 mt-1">
                        <span class="fs-3 fw-bold text-secondary">{{ $stats['standard_users'] }}</span>
                        <span class="small text-muted">Talep Açıcı</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FİLTRELEME & ARAMA ÇUBUĞU -->
    <div class="card border-0 shadow-sm mb-4 rounded-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('settings.user-permissions.index') }}" class="row g-2 align-items-center">
                <!-- Arama Kutusu -->
                <div class="col-12 col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" 
                               name="search" 
                               value="{{ $search }}" 
                               class="form-control form-control-sm border-start-0 ps-0" 
                               placeholder="İsim, kullanıcı adı, unvan veya sicil ara...">
                    </div>
                </div>

                <!-- Departman Filtresi -->
                <div class="col-12 col-sm-6 col-md-3">
                    <select name="department_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Tüm Departmanlar ({{ count($departments) }})</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ (string)$departmentId === (string)$dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Rol Filtresi -->
                <div class="col-12 col-sm-6 col-md-3">
                    <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Tüm Roller</option>
                        @foreach($assignableRoles as $rKey => $rMeta)
                        <option value="{{ $rKey }}" {{ $roleFilter === $rKey ? 'selected' : '' }}>
                            {{ $rMeta['name'] }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Çözücü Filtresi & Temizle -->
                <div class="col-12 col-md-2 d-flex gap-2">
                    <select name="resolver" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="" {{ !$resolverFilter ? 'selected' : '' }}>Çözücü: Tümü</option>
                        <option value="yes" {{ $resolverFilter === 'yes' ? 'selected' : '' }}>Sadece Çözücüler</option>
                        <option value="no" {{ $resolverFilter === 'no' ? 'selected' : '' }}>Çözücü Olmayanlar</option>
                    </select>

                    @if($search || $departmentId || $roleFilter || $resolverFilter)
                    <a href="{{ route('settings.user-permissions.index') }}" class="btn btn-outline-secondary btn-sm px-2" title="Filtreleri Sıfırla">
                        <i class="bi bi-x-lg"></i>
                    </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- TOPLU İŞLEM BARI (Satır seçildiğinde belirir) -->
    <div id="bulkBar" class="alert alert-dark border-0 shadow-sm py-2 px-3 mb-3 rounded-3 d-none align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary text-white" id="selectedCount">0</span>
            <span class="small fw-semibold text-white">personel seçildi.</span>
        </div>
        <form id="bulkForm" method="POST" action="{{ route('settings.user-permissions.bulk-assign') }}" class="d-flex align-items-center gap-2 mb-0">
            @csrf
            <div id="bulkUserInputs"></div>
            <span class="small text-white-50">Seçilenlere Rol Ata:</span>
            <select name="role" class="form-select form-select-sm" style="width: 220px;" required>
                <option value="">-- Rol Seçin --</option>
                @foreach($assignableRoles as $rKey => $rMeta)
                <option value="{{ $rKey }}">{{ $rMeta['name'] }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary btn-sm fw-semibold px-3">
                <i class="bi bi-check2-circle me-1"></i>Uygula
            </button>
            <button type="button" class="btn btn-outline-light btn-sm" onclick="clearBulkSelection()">İptal</button>
        </form>
    </div>

    <!-- ANA TABLO KARTI -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="permissionsTable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40px;" class="text-center">
                            <input class="form-check-input" type="checkbox" id="checkAll" onclick="toggleSelectAll(this)">
                        </th>
                        <th style="min-width: 260px;">Personel</th>
                        <th style="min-width: 220px;">Departman & Unvan</th>
                        <th style="min-width: 280px;">Sistem Rolü</th>
                        <th style="min-width: 170px;" class="text-center">Talep Çözücü?</th>
                        <th style="width: 80px;" class="text-end pe-3">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    @php
                        // Kullanıcının ana sistem rolünü belirle
                        $userRoleKey = 'user';
                        foreach (array_keys($assignableRoles) as $rKey) {
                            if ($user->hasRole($rKey)) {
                                $userRoleKey = $rKey;
                                break;
                            }
                        }

                        // Active Directory OU Önceliği: Eğer kullanıcı AD'de IT, ERP veya İdari İşler altındaysa otomatik rol belirle
                        if ($userRoleKey === 'user' && !empty($user->dn)) {
                            $normDn = strtolower($user->dn);
                            if (str_contains($normDn, 'ou=it,')) {
                                $userRoleKey = 'it_specialist';
                            } elseif (str_contains($normDn, 'ou=erp')) {
                                $userRoleKey = 'erp_specialist';
                            } elseif (str_contains($normDn, 'ou=administrative')) {
                                $userRoleKey = 'administrative_specialist';
                            }
                        }

                        $roleMeta = $assignableRoles[$userRoleKey] ?? $assignableRoles['user'];
                    @endphp
                    <tr id="row-{{ $user->id }}" data-user-id="{{ $user->id }}">
                        <!-- Checkbox -->
                        <td class="text-center">
                            <input class="form-check-input user-checkbox" 
                                   type="checkbox" 
                                   value="{{ $user->id }}" 
                                   onchange="updateBulkBar()">
                        </td>

                        <!-- Personel Bilgisi -->
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white shadow-sm flex-shrink-0"
                                     style="width: 38px; height: 38px; background-color: {{ $roleMeta['color'] }}; font-size: 14px;">
                                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}{{ mb_strtoupper(mb_substr($user->surname ?? '', 0, 1)) }}
                                </div>
                                <div class="d-flex flex-column min-w-0">
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="fw-bold text-dark text-truncate">{{ $user->full_name }}</span>
                                        @if(!$user->status)
                                        <span class="badge bg-secondary-subtle text-secondary border px-1 fs-9">Pasif</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted d-flex align-items-center gap-2 mt-0">
                                        <span><i class="bi bi-person me-1"></i>{{ $user->username }}</span>
                                        @if($user->employee_no)
                                        <span>• Sicil: {{ $user->employee_no }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Departman & Unvan -->
                        <td>
                            <div class="d-flex flex-column">
                                <span class="fw-semibold text-dark text-truncate" title="{{ $user->department?->name ?? 'Departmansız' }}">
                                    {{ $user->department?->name ?? 'Departmansız' }}
                                </span>
                                <small class="text-muted text-truncate" title="{{ $user->title ?? 'Unvan Yok' }}">
                                    {{ $user->title ?? '-' }}
                                </small>
                            </div>
                        </td>

                        <!-- Sistem Rolü Dropdown (AJAX ile Anında Kayıt) -->
                        <td>
                            <div class="position-relative d-inline-block w-100" style="max-width: 270px;">
                                <select class="form-select form-select-sm role-select fw-semibold" 
                                        data-user-id="{{ $user->id }}"
                                        onchange="changeUserRole({{ $user->id }}, this.value)"
                                        style="border-color: {{ $roleMeta['border'] }}; background-color: {{ $roleMeta['bg'] }}; color: {{ $roleMeta['color'] }};">
                                    @foreach($assignableRoles as $rKey => $rMeta)
                                    <option value="{{ $rKey }}" {{ $userRoleKey === $rKey ? 'selected' : '' }} style="background-color: #fff; color: #1e293b;">
                                        {{ $rMeta['name'] }}
                                    </option>
                                    @endforeach
                                </select>
                                <span class="spinner-border spinner-border-sm text-primary position-absolute top-50 end-0 translate-middle-y me-4 d-none" 
                                      id="spinner-{{ $user->id }}" role="status" style="width: 14px; height: 14px;"></span>
                            </div>
                        </td>

                        <!-- Talep Karşılama (Resolver Switch) -->
                        <td class="text-center" id="resolver-cell-{{ $user->id }}">
                            @php
                                $isServiceStaff = in_array($userRoleKey, ['it_manager', 'it_specialist', 'erp_manager', 'erp_specialist', 'administrative_manager', 'administrative_specialist']);
                            @endphp
                            @if($isServiceStaff)
                            <div class="form-check form-switch d-inline-block mb-0">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       role="switch" 
                                       id="switch-{{ $user->id }}" 
                                       {{ $user->can_handle_tickets ? 'checked' : '' }}
                                       onchange="toggleResolver({{ $user->id }})">
                            </div>
                            <span class="badge {{ $user->can_handle_tickets ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' }} ms-1"
                                  id="badge-resolver-{{ $user->id }}" style="font-size: 11px;">
                                {{ $user->can_handle_tickets ? 'Çözücü' : 'Kapalı' }}
                            </span>
                            @else
                            <span class="text-muted small" title="Standart personel ve birim amirleri bilet havuzunda yer almaz (Sadece talep açabilir).">
                                <i class="bi bi-dash-lg text-secondary opacity-50"></i>
                            </span>
                            @endif
                        </td>

                        <!-- Detay & Hızlı Link -->
                        <td class="text-end pe-3">
                            <a href="{{ route('users.edit', $user) }}" 
                               class="btn btn-light btn-sm border text-secondary p-1 px-2" 
                               title="Kullanıcı Kartını Düzenle" 
                               target="_blank">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-people display-6 d-block text-secondary mb-2 opacity-50"></i>
                            <div class="fw-semibold">Arama kriterlerine uygun personel bulunamadı.</div>
                            <small>Filtreleri temizleyip tekrar arayabilirsiniz.</small>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- SAYFALAMA -->
        @if($users->hasPages())
        <div class="card-footer bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small text-muted">
                Toplam <strong>{{ $users->total() }}</strong> personelden <strong>{{ $users->firstItem() }}-{{ $users->lastItem() }}</strong> arası gösteriliyor.
            </div>
            <div>
                {{ $users->links() }}
            </div>
        </div>
        @endif
    </div>

</div>

<!-- TOAST BİLDİRİM KAPSAYICISI -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    <div id="liveToast" class="toast align-items-center border-0 shadow-lg text-white" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill fs-5" id="toastIcon"></i>
                <span id="toastMessage" class="fw-semibold">İşlem başarıyla gerçekleştirildi.</span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Kapat"></button>
        </div>
    </div>
</div>

<!-- JAVASCRIPT: AJAX İLE ANINDA GÜNCELLEME VE TOAST TETİKLEME -->
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    // Toast Gösterici
    function showToast(message, isSuccess = true) {
        const toastEl = document.getElementById('liveToast');
        const toastMsg = document.getElementById('toastMessage');
        const toastIcon = document.getElementById('toastIcon');

        toastMsg.textContent = message;
        if (isSuccess) {
            toastEl.className = 'toast align-items-center border-0 shadow-lg text-white bg-success';
            toastIcon.className = 'bi bi-check-circle-fill fs-5';
        } else {
            toastEl.className = 'toast align-items-center border-0 shadow-lg text-white bg-danger';
            toastIcon.className = 'bi bi-exclamation-triangle-fill fs-5';
        }

        const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
        toast.show();
    }

    // Rolü AJAX ile Güncelle
    function changeUserRole(userId, newRole) {
        const spinner = document.getElementById(`spinner-${userId}`);
        const select = document.querySelector(`.role-select[data-user-id="${userId}"]`);

        if (spinner) spinner.classList.remove('d-none');

        fetch(`{{ url('settings/user-permissions') }}/${userId}/role`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ role: newRole })
        })
        .then(res => res.json())
        .then(data => {
            if (spinner) spinner.classList.add('d-none');
            if (data.success) {
                showToast(data.message, true);

                // Resolver hücresini dinamik güncelle
                const resolverCell = document.getElementById(`resolver-cell-${userId}`);
                if (resolverCell) {
                    if (data.is_service_role) {
                        resolverCell.innerHTML = `
                            <div class="form-check form-switch d-inline-block mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="switch-${userId}" checked onchange="toggleResolver(${userId})">
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1" id="badge-resolver-${userId}" style="font-size: 11px;">Çözücü</span>
                        `;
                    } else {
                        resolverCell.innerHTML = `
                            <span class="text-muted small" title="Standart personel ve birim amirleri bilet havuzunda yer almaz.">
                                <i class="bi bi-dash-lg text-secondary opacity-50"></i>
                            </span>
                        `;
                    }
                }
            } else {
                showToast(data.message || 'Rol güncellenirken hata oluştu.', false);
            }
        })
        .catch(err => {
            if (spinner) spinner.classList.add('d-none');
            showToast('Sunucu bağlantı hatası oluştu.', false);
            console.error(err);
        });
    }

    // Talep Çözücü Durumunu AJAX ile Güncelle
    function toggleResolver(userId) {
        const badge = document.getElementById(`badge-resolver-${userId}`);
        const checkbox = document.getElementById(`switch-${userId}`);

        fetch(`{{ url('settings/user-permissions') }}/${userId}/toggle-tickets`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (data.can_handle_tickets) {
                    badge.className = 'badge bg-success-subtle text-success border border-success-subtle ms-1';
                    badge.textContent = 'Çözücü';
                } else {
                    badge.className = 'badge bg-light text-muted border ms-1';
                    badge.textContent = 'Kapalı';
                }
                showToast(data.message, true);
            } else {
                checkbox.checked = !checkbox.checked;
                showToast('Yetki güncellenemedi.', false);
            }
        })
        .catch(err => {
            checkbox.checked = !checkbox.checked;
            showToast('Bağlantı hatası.', false);
            console.error(err);
        });
    }

    // Toplu Seçim İşlemleri
    function toggleSelectAll(master) {
        const checkboxes = document.querySelectorAll('.user-checkbox');
        checkboxes.forEach(cb => cb.checked = master.checked);
        updateBulkBar();
    }

    function updateBulkBar() {
        const selected = document.querySelectorAll('.user-checkbox:checked');
        const bulkBar = document.getElementById('bulkBar');
        const selectedCount = document.getElementById('selectedCount');
        const bulkInputs = document.getElementById('bulkUserInputs');

        if (selected.length > 0) {
            bulkBar.classList.remove('d-none');
            bulkBar.classList.add('d-flex');
            selectedCount.textContent = selected.length;

            bulkInputs.innerHTML = '';
            selected.forEach(cb => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'user_ids[]';
                inp.value = cb.value;
                bulkInputs.appendChild(inp);
            });
        } else {
            bulkBar.classList.add('d-none');
            bulkBar.classList.remove('d-flex');
            document.getElementById('checkAll').checked = false;
        }
    }

    function clearBulkSelection() {
        document.querySelectorAll('.user-checkbox').forEach(cb => cb.checked = false);
        document.getElementById('checkAll').checked = false;
        updateBulkBar();
    }
</script>
@endsection
