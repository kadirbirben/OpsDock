@extends('layouts.app')

@section('title', 'Hizmet Kataloğu Yönetimi | OpsDock Hizmet Masası')

@section('content')
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <span class="ys-eyebrow">SİSTEM YÖNETİMİ</span>
        <h1 class="ys-page-title">Hizmet Kataloğu</h1>
        <p class="text-secondary mb-0">Hizmet kalemlerini, onay gereksinimlerini ve kapsamını tek bir ekrandan yönetin. Kod değişikliği gerektirmez.</p>
    </div>
    <button class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalAddCategory">
        <i class="bi bi-plus-lg"></i> Yeni Kategori Ekle
    </button>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-check-circle-fill text-success"></i>
        <div>{{ session('success') }}</div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill text-danger"></i>
        <div>{{ session('error') }}</div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
@endif

{{-- AJAX Bildirim Alanı --}}
<div id="ajaxAlertBox" class="d-none alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
    <i class="bi bi-check-circle-fill text-success"></i>
    <div id="ajaxAlertMsg">Ayar kaydedildi.</div>
    <button type="button" class="btn-close ms-auto" onclick="document.getElementById('ajaxAlertBox').classList.add('d-none')"></button>
</div>

@php
    $moduleLabels = ['it' => 'BT Talep Portalı', 'erp' => 'ERP Talep Portalı', 'administrative' => 'İdari İşler Portalı'];
    $moduleIcons  = ['it' => 'bi-laptop', 'erp' => 'bi-database-fill-gear', 'administrative' => 'bi-building-gear'];
    $typeLabels   = ['incident' => 'Arıza Bildirimi', 'service_request' => 'Hizmet Talebi'];
    $typeIcons    = ['incident' => 'bi-exclamation-triangle', 'service_request' => 'bi-hand-index'];
    $typeBadge    = ['incident' => 'danger', 'service_request' => 'info'];
@endphp

{{-- İstatistik Kartları --}}
<div class="row g-3 mb-4">
    @php
        $allCats = \App\Models\TicketCategory::all();
        $total = $allCats->count();
        $active = $allCats->where('is_active', true)->count();
        $needsApproval = $allCats->where('requires_approval', true)->count();
        $crossDept = $allCats->where('requires_approval', true)->where('approval_scope', 'cross_department')->count();
    @endphp
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary me-3">
                    <i class="bi bi-grid-3x3-gap fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Toplam Hizmet Kalemi</span>
                    <h3 class="mb-0 fw-bold">{{ $total }}</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-success bg-opacity-10 p-3 text-success me-3">
                    <i class="bi bi-check2-circle fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Aktif Hizmetler</span>
                    <h3 class="mb-0 fw-bold">{{ $active }}</h3>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
            <div class="d-flex align-items-center">
                <div class="rounded-circle bg-warning bg-opacity-10 p-3 text-warning me-3">
                    <i class="bi bi-shield-check fs-3"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Onay Zorunlu Hizmetler</span>
                    <h3 class="mb-0 fw-bold">{{ $needsApproval }} <small class="text-muted fw-normal" style="font-size:12px;">({{ $crossDept }} Çift Aşamalı)</small></h3>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Bilgi Kutusu --}}
<div class="alert alert-light border shadow-sm mb-4 p-3 d-flex align-items-start gap-3">
    <i class="bi bi-info-circle text-primary fs-4 mt-0.5"></i>
    <div class="small text-secondary">
        <strong class="text-dark d-block mb-1">Onay Mekanizması Nasıl Çalışır?</strong>
        Her kategorinin yanında bulunan anahtarla yönetici onayını anında açıp kapatabilirsiniz.
        <strong>BT Modülü</strong> için isterseniz <em>"Çapraz (Çift Aşamalı)"</em> onay seçerek, farklı departman için açılan taleplerde hem talep sahibinin hem hedef birim yöneticisinin onayını zorunlu kılabilirsiniz.
        İdari İşler ve ERP modüllerinde onay açılırsa standart birim yöneticisi onayı işletilir.
    </div>
</div>

{{-- Modül Sekmeleri --}}
<ul class="nav nav-tabs mb-3" id="moduleTabs" role="tablist">
    @foreach(['it', 'erp', 'administrative'] as $mod)
    <li class="nav-item" role="presentation">
        <button class="nav-link {{ $loop->first ? 'active' : '' }}"
                id="tab-{{ $mod }}"
                data-bs-toggle="tab"
                data-bs-target="#panel-{{ $mod }}"
                type="button" role="tab">
            <i class="bi {{ $moduleIcons[$mod] }} me-1"></i>{{ $moduleLabels[$mod] }}
            <span class="badge bg-secondary ms-1">
                {{ isset($categories[$mod]) ? collect($categories[$mod])->flatten()->count() : 0 }}
            </span>
        </button>
    </li>
    @endforeach
</ul>

<div class="tab-content" id="moduleTabsContent">
    @foreach(['it', 'erp', 'administrative'] as $mod)
    <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="panel-{{ $mod }}" role="tabpanel">
        @foreach(['incident', 'service_request'] as $type)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <div>
                    <i class="bi {{ $typeIcons[$type] }} me-2 text-{{ $typeBadge[$type] }}"></i>
                    <strong>{{ $typeLabels[$type] }} Kategorileri</strong>
                </div>
                <span class="badge bg-{{ $typeBadge[$type] }} bg-opacity-75">
                    {{ isset($categories[$mod][$type]) ? count($categories[$mod][$type]) : 0 }} kategori
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" width="45">#</th>
                                <th>Kategori Adı</th>
                                <th class="text-center" width="280">Yönetici Onayı & Kapsamı</th>
                                <th class="text-center" width="100">Durum</th>
                                <th class="text-center" width="80">Sıra</th>
                                <th class="text-end pe-3" width="130">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categories[$mod][$type] ?? [] as $cat)
                            <tr class="{{ $cat->is_active ? '' : 'table-secondary text-muted' }}" id="cat-row-{{ $cat->id }}">
                                <td class="ps-3 text-muted fw-semibold">{{ $cat->id }}</td>
                                <td>
                                    <span class="fw-semibold {{ $cat->is_active ? 'text-dark' : 'text-decoration-line-through text-muted' }}">
                                        {{ $cat->name }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex flex-column align-items-center gap-1 py-1">
                                        {{-- Toggle Anahtarı --}}
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="form-check form-switch m-0 p-0 d-flex align-items-center">
                                                <input class="form-check-input approval-toggle" 
                                                       type="checkbox" 
                                                       role="switch"
                                                       style="cursor: pointer; width: 38px; height: 20px;"
                                                       data-cat-id="{{ $cat->id }}"
                                                       data-module="{{ $cat->module }}"
                                                       id="toggleApp{{ $cat->id }}"
                                                       {{ $cat->requires_approval ? 'checked' : '' }}>
                                            </div>
                                            <label class="form-check-label fw-semibold small mb-0" 
                                                   for="toggleApp{{ $cat->id }}" 
                                                   id="labelApp{{ $cat->id }}"
                                                   style="cursor: pointer; font-size: 12.5px; min-width: 100px; text-align: left;">
                                                @if($cat->requires_approval)
                                                    <span class="text-warning"><i class="bi bi-shield-check me-1"></i>Onay Zorunlu</span>
                                                @else
                                                    <span class="text-muted"><i class="bi bi-lightning-charge me-1"></i>Onaysız</span>
                                                @endif
                                            </label>
                                        </div>

                                        {{-- Kapsam Seçimi (Sadece Onay Açıksa Görünür) --}}
                                        <div class="approval-scope-box" id="scopeBox{{ $cat->id }}" style="{{ $cat->requires_approval ? '' : 'display: none;' }}">
                                            @if($cat->module === 'it')
                                                <select class="form-select form-select-sm approval-scope-select" 
                                                        data-cat-id="{{ $cat->id }}"
                                                        id="scopeSelect{{ $cat->id }}"
                                                        style="font-size: 11px; padding: 2px 6px; height: 26px; width: 185px;">
                                                    <option value="manager" {{ $cat->approval_scope === 'manager' ? 'selected' : '' }}>
                                                        👤 Standart (Birim Amiri)
                                                    </option>
                                                    <option value="cross_department" {{ $cat->approval_scope === 'cross_department' ? 'selected' : '' }}>
                                                        ↔️ Çapraz (Çift Aşamalı)
                                                    </option>
                                                </select>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border px-2 py-0.5" style="font-size: 10.5px;">
                                                    <i class="bi bi-person me-1"></i>Birim Amiri Onayı
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if($cat->is_active)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i>Aktif</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-x-circle me-1"></i>Pasif</span>
                                    @endif
                                </td>
                                <td class="text-center text-muted small">{{ $cat->display_order }}</td>
                                <td class="text-end pe-3">
                                    <button class="btn btn-sm btn-outline-secondary me-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEdit{{ $cat->id }}"
                                            title="Düzenle">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" action="{{ route('settings.categories.destroy', $cat) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('{{ $cat->name }} kategorisini silmek istediğinize emin misiniz?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Sil">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>

                            {{-- Düzenleme Modal --}}
                            <div class="modal fade" id="modalEdit{{ $cat->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="{{ route('settings.categories.update', $cat) }}">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header">
                                                <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Kategori Düzenle</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Kategori Adı</label>
                                                    <input type="text" class="form-control" name="name" value="{{ $cat->name }}" required>
                                                </div>
                                                <div class="row g-3 mb-3">
                                                    <div class="col-6">
                                                        <label class="form-label fw-semibold">Sıralama Önceliği</label>
                                                        <input type="number" class="form-control" name="display_order" value="{{ $cat->display_order }}" min="0">
                                                    </div>
                                                    <div class="col-6 d-flex align-items-end">
                                                        <div class="form-check form-switch mb-2">
                                                            <input type="hidden" name="is_active" value="0">
                                                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="act{{ $cat->id }}"
                                                                {{ $cat->is_active ? 'checked' : '' }}>
                                                            <label class="form-check-label fw-semibold" for="act{{ $cat->id }}">Aktif Hizmet</label>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="p-3 bg-light rounded border mb-2">
                                                    <div class="form-check form-switch mb-2">
                                                        <input type="hidden" name="requires_approval" value="0">
                                                        <input class="form-check-input modal-req-toggle" type="checkbox" name="requires_approval" value="1" id="req{{ $cat->id }}"
                                                            data-target-scope="modalScope{{ $cat->id }}"
                                                            {{ $cat->requires_approval ? 'checked' : '' }}>
                                                        <label class="form-check-label fw-semibold" for="req{{ $cat->id }}">Yönetici Onayı Zorunlu</label>
                                                    </div>
                                                    @if($cat->module === 'it')
                                                    <div id="modalScope{{ $cat->id }}" style="{{ $cat->requires_approval ? '' : 'display: none;' }}">
                                                        <label class="form-label small fw-semibold text-muted mb-1">Onay Kapsamı</label>
                                                        <select class="form-select form-select-sm" name="approval_scope">
                                                            <option value="manager" {{ $cat->approval_scope === 'manager' ? 'selected' : '' }}>
                                                                👤 Standart: Sadece Talep Sahibinin Birim Yöneticisi
                                                            </option>
                                                            <option value="cross_department" {{ $cat->approval_scope === 'cross_department' ? 'selected' : '' }}>
                                                                ↔️ Çapraz Departman: Başka Birim Seçilirse Çift Aşamalı Onay
                                                            </option>
                                                        </select>
                                                    </div>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">İptal</button>
                                                <button type="submit" class="btn btn-primary">Kaydet</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-4 d-block mb-2"></i>
                                    Bu tür için henüz kategori tanımlanmamış.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endforeach
</div>

{{-- Yeni Kategori Ekleme Modal --}}
<div class="modal fade" id="modalAddCategory" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('settings.categories.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Yeni Kategori Ekle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Modül <span class="text-danger">*</span></label>
                        <select class="form-select" name="module" id="addCatModule" required>
                            <option value="it">BT Talep Portalı</option>
                            <option value="erp">ERP Talep Portalı</option>
                            <option value="administrative">İdari İşler Portalı</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Talep Türü <span class="text-danger">*</span></label>
                        <select class="form-select" name="ticket_type" required>
                            <option value="incident">Arıza Bildirimi</option>
                            <option value="service_request">Hizmet Talebi</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori Adı <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" placeholder="Örn: Yazıcı Toner Değişimi" required maxlength="200">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Görüntüleme Sırası</label>
                        <input type="number" class="form-control" name="display_order" value="99" min="0">
                    </div>
                    <div class="p-3 bg-light rounded border mb-2">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="requires_approval" value="1" id="newReqApproval">
                            <label class="form-check-label fw-semibold" for="newReqApproval">Yönetici Onayı Zorunlu</label>
                        </div>
                        <div id="newScopeGroup" style="display: none;">
                            <label class="form-label small fw-semibold text-muted mb-1">Onay Kapsamı</label>
                            <select class="form-select form-select-sm" name="approval_scope" id="newApprovalScope">
                                <option value="manager">👤 Standart: Sadece Talep Sahibinin Birim Yöneticisi</option>
                                <option value="cross_department">↔️ Çapraz Departman: Başka Birim Seçilirse Çift Aşamalı Onay</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Ekle</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = '{{ csrf_token() }}';

    // AJAX Bildirim Fonksiyonu
    function showNotification(msg, isSuccess = true) {
        const box = document.getElementById('ajaxAlertBox');
        const text = document.getElementById('ajaxAlertMsg');
        text.textContent = msg;
        box.className = 'alert ' + (isSuccess ? 'alert-success' : 'alert-danger') + ' alert-dismissible fade show d-flex align-items-center gap-2 mb-3';
        box.classList.remove('d-none');
        setTimeout(() => {
            box.classList.add('d-none');
        }, 4000);
    }

    // Toggle ve Scope Değişikliğini Kaydet
    function saveApprovalSetting(catId, isChecked, scopeVal) {
        const url = '/settings/categories/' + catId + '/toggle-approval';
        const label = document.getElementById('labelApp' + catId);
        const scopeBox = document.getElementById('scopeBox' + catId);

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                requires_approval: isChecked ? 1 : 0,
                approval_scope: scopeVal || 'manager'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Etiket güncelle
                if (data.requires_approval) {
                    label.innerHTML = '<span class="text-warning"><i class="bi bi-shield-check me-1"></i>Onay Zorunlu</span>';
                    if (scopeBox) scopeBox.style.display = 'block';
                } else {
                    label.innerHTML = '<span class="text-muted"><i class="bi bi-lightning-charge me-1"></i>Onaysız</span>';
                    if (scopeBox) scopeBox.style.display = 'none';
                }
                showNotification(data.message, true);
            } else {
                showNotification('Ayarlar kaydedilemedi.', false);
            }
        })
        .catch(err => {
            console.error(err);
            showNotification('Bağlantı hatası oluştu.', false);
        });
    }

    // Toggle Switch Değişimi
    document.querySelectorAll('.approval-toggle').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            const catId = this.dataset.catId;
            const scopeSelect = document.getElementById('scopeSelect' + catId);
            const scopeVal = scopeSelect ? scopeSelect.value : 'manager';
            saveApprovalSetting(catId, this.checked, scopeVal);
        });
    });

    // Scope Dropdown Değişimi
    document.querySelectorAll('.approval-scope-select').forEach(function (select) {
        select.addEventListener('change', function () {
            const catId = this.dataset.catId;
            const toggle = document.getElementById('toggleApp' + catId);
            saveApprovalSetting(catId, toggle.checked, this.value);
        });
    });

    // Yeni Kategori Modal Onay Switch Etkileşimi
    const newReqApproval = document.getElementById('newReqApproval');
    const newScopeGroup = document.getElementById('newScopeGroup');
    const addCatModule = document.getElementById('addCatModule');

    function updateNewScopeVisibility() {
        if (newReqApproval.checked && addCatModule.value === 'it') {
            newScopeGroup.style.display = 'block';
        } else {
            newScopeGroup.style.display = 'none';
        }
    }

    if (newReqApproval) newReqApproval.addEventListener('change', updateNewScopeVisibility);
    if (addCatModule) addCatModule.addEventListener('change', updateNewScopeVisibility);

    // Düzenle Modal Onay Switch Etkileşimi
    document.querySelectorAll('.modal-req-toggle').forEach(function (chk) {
        chk.addEventListener('change', function () {
            const targetId = this.dataset.targetScope;
            const targetBox = document.getElementById(targetId);
            if (targetBox) {
                targetBox.style.display = this.checked ? 'block' : 'none';
            }
        });
    });
});
</script>
@endpush
