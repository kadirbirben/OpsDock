@extends('layouts.app')
@section('title', 'Üzerimdeki Zimmetler (BT & IFS)')

@section('content')
<div class="container-fluid py-2">
    <!-- Üst Kurumsal Başlık -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden" style="background: linear-gradient(135deg, #071739 0%, #0f295c 65%, #0284c7 100%); color: #fff;">
        <div class="card-body p-4">
            <div class="row align-items-center g-3">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-4 d-flex align-items-center justify-content-center shadow-sm" style="width: 58px; height: 58px; background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.25);">
                            <i class="bi bi-person-vcard fs-2 text-info"></i>
                        </div>
                        <div>
                            <div class="text-uppercase fw-bold small" style="letter-spacing: 1px; color: #93c5fd;">
                                OpsDock &bull; KİŞİSEL ZİMMET VE ENVANTER KARTI
                            </div>
                            <h3 class="fw-black mb-1">{{ $user->full_name }}</h3>
                            <div class="d-flex flex-wrap align-items-center gap-2 small" style="color: #e2e8f0;">
                                <span><i class="bi bi-envelope-check me-1 text-info"></i>{{ $user->email ?: 'E-posta tanımlı değil' }}</span>
                                <span>&bull;</span>
                                <span><i class="bi bi-building me-1 text-info"></i>{{ $user->department?->name ?? 'Genel Müdürlük' }}</span>
                                @if($user->ifs_person_id)
                                <span>&bull;</span>
                                <span class="badge bg-info bg-opacity-25 text-white border border-info border-opacity-50">IFS ID: {{ $user->ifs_person_id }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="p-2.5 rounded-3" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.18);">
                                <div class="fs-3 fw-black text-white">{{ $totalUniqueCustody }}</div>
                                <div class="small text-white-50 fw-semibold" style="font-size: 11.5px;">Aktif Zimmetler</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2.5 rounded-3" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.18);">
                                <div class="fs-3 fw-black text-info">{{ $myItAssets->count() }}</div>
                                <div class="small text-white-50 fw-semibold" style="font-size: 11.5px;">Kayıtlı Cihaz</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2.5 rounded-3" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.18);">
                                <div class="fs-3 fw-black text-warning">{{ $myReturnedAssignments->count() }}</div>
                                <div class="small text-white-50 fw-semibold" style="font-size: 11.5px;">İade Edilenler</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 1. BÖLÜM: BİRLEŞİK RESMİ ZİMMETLERİM -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-3 p-2 bg-primary-subtle text-primary">
                    <i class="bi bi-shield-check fs-5"></i>
                </span>
                <div>
                    <h5 class="fw-bold mb-0 text-dark">Üzerimdeki Resmi BT & Donanım Zimmetleri</h5>
                    <small class="text-muted">Bilgi Teknolojileri ve IFS ERP kurumsal planlama sistemi üzerinde adınıza kayıtlı aktif zimmetler</small>
                </div>
            </div>
            <span class="badge bg-primary rounded-pill px-3 py-2">{{ $myItAssets->count() }} Cihaz</span>
        </div>
        <div class="card-body p-0">
            @if($myItAssets->isEmpty())
                <div class="text-center py-5 px-3">
                    <div class="mb-2 text-muted"><i class="bi bi-laptop fs-1 opacity-50"></i></div>
                    <h6 class="fw-bold text-secondary mb-1">Üzerinizde Kayıtlı BT Donanım Zimmeti Bulunmuyor</h6>
                    <p class="text-muted small mb-0">BT envanterinde <strong>{{ $user->email }}</strong> adresine zimmetlenmiş aktif bir cihaz kaydı görülmemektedir.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase small text-muted">
                            <tr>
                                <th class="ps-4">Envanter Kodu & Kategori</th>
                                <th>Cihaz / Marka & Model</th>
                                <th>Seri Numarası / IMEI</th>
                                <th>Teslim Tarihi & Veren Yetkili</th>
                                <th>Aksesuar & Zimmet Notları</th>
                                <th>Durum</th>
                                <th class="text-end pe-4">Hızlı İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($myItAssets as $asset)
                                @php
                                    $giver = $asset->matchedIfsItem?->teslim_eden_adi ?? $asset->activeAssignment?->assignedByUser?->full_name;
                                    if (!$giver && $asset->activeAssignment && preg_match('/Teslim Eden:\s*([^|]+)/', $asset->activeAssignment->notes, $m)) {
                                        $giver = trim($m[1]);
                                    }

                                    $giverId = $asset->matchedIfsItem?->teslim_eden;

                                    $assignedDate = $asset->assigned_at 
                                        ? $asset->assigned_at->format('d.m.Y') 
                                        : ($asset->matchedIfsItem?->assigned_date ? $asset->matchedIfsItem->assigned_date->format('d.m.Y') : '—');

                                    $details = $asset->matchedIfsItem?->aciklama;
                                    if (!$details && $asset->activeAssignment && preg_match('/Not:\s*(.+)$/', $asset->activeAssignment->notes, $nm)) {
                                        $details = trim($nm[1]);
                                    }
                                    if (!$details) {
                                        $details = $asset->activeAssignment?->accessories;
                                    }
                                    // Seri no ile birebir aynıysa aksesuar gibi tekrar basma
                                    if ($details === $asset->serial_number) {
                                        $details = null;
                                    }
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2.5">
                                            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: {{ $asset->category?->color ?? '#0284c7' }}15; color: {{ $asset->category?->color ?? '#0284c7' }};">
                                                <i class="bi {{ $asset->category?->icon ?? 'bi-laptop' }} fs-5"></i>
                                            </div>
                                            <div>
                                                <span class="fw-bold text-dark d-block">{{ $asset->asset_tag }}</span>
                                                <small class="text-muted">{{ $asset->category?->name ?? 'BT Ekipmanı' }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $asset->name }}</div>
                                        @if($asset->brand || $asset->model)
                                            <small class="text-muted">{{ trim($asset->brand . ' ' . $asset->model) }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($asset->serial_number)
                                            <code class="px-2 py-1 rounded bg-light border text-dark fw-semibold">{{ $asset->serial_number }}</code>
                                        @elseif($asset->matchedIfsItem?->serial_no)
                                            <code class="px-2 py-1 rounded bg-light border text-dark fw-semibold">{{ $asset->matchedIfsItem->serial_no }}</code>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark">
                                            <i class="bi bi-calendar-check text-success me-1"></i>{{ $assignedDate }}
                                        </div>
                                        @if($giver)
                                            <small class="text-muted d-block">
                                                <i class="bi bi-person-check text-primary me-1"></i>Veren: <strong>{{ $giver }}</strong>
                                                @if($giverId) <span class="text-secondary">(Sicil: {{ $giverId }})</span> @endif
                                            </small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($asset->matchedIfsItem?->zimmet_no)
                                            <span class="badge bg-light text-secondary border mb-1">
                                                <i class="bi bi-hash"></i>IFS #{{ $asset->matchedIfsItem->zimmet_no }}
                                            </span>
                                        @endif
                                        @if($details)
                                            <div class="small text-dark mt-0.5" style="max-width: 320px;">
                                                <i class="bi bi-box-seam text-primary me-1"></i>{{ $details }}
                                            </div>
                                        @else
                                            <span class="text-muted small d-block">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                            <i class="bi bi-check-circle-fill me-1"></i>Zimmet Verildi
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('tickets.create', ['module' => 'it', 'asset_id' => $asset->id]) }}" class="btn btn-sm btn-outline-primary fw-bold rounded-3">
                                            <i class="bi bi-tools me-1"></i>Destek Talebi Aç
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- 2. BÖLÜM: DİĞER / HARİCİ IFS ZİMMETLERİ (Yalnızca BT Envanteri Dışında Kalan Kalem Varsa) -->
    @if(isset($otherIfsItems) && $otherIfsItems->isNotEmpty())
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-3 p-2" style="background: rgba(124,58,237,0.12); color: #7c3aed;">
                    <i class="bi bi-database-check fs-5"></i>
                </span>
                <div>
                    <h5 class="fw-bold mb-0 text-dark">Diğer IFS ERP Zimmet Kalemleri</h5>
                    <small class="text-muted">BT envanteri dışında kalan harici kurumsal zimmet kayıtları</small>
                </div>
            </div>
            <span class="badge rounded-pill px-3 py-2" style="background-color: #7c3aed;">{{ $otherIfsItems->count() }} Kalem</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-muted">
                        <tr>
                            <th class="ps-4">Zimmet No</th>
                            <th>Ekipman Kodu</th>
                            <th>Ekipman Adı</th>
                            <th>Teslim Eden</th>
                            <th>Teslim Tarihi</th>
                            <th>Statü</th>
                            <th class="pe-4">Açıklama / Not</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($otherIfsItems as $ifs)
                            <tr>
                                <td class="ps-4">
                                    <span class="fw-black text-dark">{{ $ifs->zimmet_no ?: '—' }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border fw-bold px-2.5 py-1.5">{{ $ifs->item_code ?: '—' }}</span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $ifs->item_name }}</div>
                                    @if($ifs->aciklama)
                                        <small class="text-muted">{{ $ifs->aciklama }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark">{{ $ifs->teslim_eden_adi ?: '—' }}</div>
                                    @if($ifs->teslim_eden)
                                        <small class="text-muted">Sicil: {{ $ifs->teslim_eden }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="small fw-semibold">{{ $ifs->assigned_date ? $ifs->assigned_date->format('d.m.Y') : '—' }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $ifs->statu_text ?: 'Zimmet Verildi' }}</span>
                                </td>
                                <td class="pe-4">
                                    <small class="text-dark fw-medium">{{ $ifs->notes ?: ($ifs->serial_no ?: '—') }}</small>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- 3. BÖLÜM: YÖNETİCİLER İÇİN EKİBİMİN ZİMMETLERİ -->
    @if($teamMembersWithCustody->isNotEmpty())
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-3 p-2 bg-success-subtle text-success">
                    <i class="bi bi-people-fill fs-5"></i>
                </span>
                <div>
                    <h5 class="fw-bold mb-0 text-dark">Birimimdeki Personelin Zimmet Özeti (Yönetici Görünümü)</h5>
                    <small class="text-muted">Yönettiğiniz departman/birim personellerinin üzerindeki aktif BT ve IFS zimmetleri</small>
                </div>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">{{ $teamMembersWithCustody->count() }} Personel</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-muted">
                        <tr>
                            <th class="ps-4">Personel</th>
                            <th>Departman / Unvan</th>
                            <th>BT Envanter Zimmetleri</th>
                            <th class="text-center">Toplam Tekil Zimmet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($teamMembersWithCustody as $member)
                            @if($member->unique_custody_count > 0)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark">{{ $member->full_name }}</div>
                                    <small class="text-muted">{{ $member->email }}</small>
                                </td>
                                <td>
                                    <div class="small fw-semibold">{{ $member->department?->name ?? '—' }}</div>
                                    <small class="text-muted">{{ $member->title }}</small>
                                </td>
                                <td>
                                    @if($member->assignedAssets->isEmpty())
                                        <span class="text-muted small">Yok</span>
                                    @else
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($member->assignedAssets as $mAsset)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                    <i class="bi {{ $mAsset->category?->icon ?? 'bi-laptop' }} me-1"></i>{{ $mAsset->name }} ({{ $mAsset->asset_tag }})
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary rounded-pill px-2.5 py-1.5 fw-bold">{{ $member->unique_custody_count }}</span>
                                    @if($member->other_ifs_items->isNotEmpty())
                                        <small class="text-muted d-block mt-0.5">+{{ $member->other_ifs_items->count() }} Harici IFS</small>
                                    @endif
                                </td>
                            </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- 4. BÖLÜM: GEÇMİŞTE İADE ETTİĞİM ZİMMETLER -->
    @if($myReturnedAssignments->isNotEmpty())
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge rounded-3 p-2 bg-secondary-subtle text-secondary">
                    <i class="bi bi-clock-history fs-5"></i>
                </span>
                <div>
                    <h5 class="fw-bold mb-0 text-dark">Geçmişte İade Ettiğim / Devrettiğim BT Zimmetleri</h5>
                    <small class="text-muted">Önceden adınıza zimmetlenmiş olup depoya veya başka bir personele teslim edilen cihazlar</small>
                </div>
            </div>
            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2 fw-bold">
                {{ $myReturnedAssignments->count() }} İade Kaydı
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-muted">
                        <tr>
                            <th class="ps-4">Envanter Kodu & Kategori</th>
                            <th>Cihaz / Marka & Model</th>
                            <th>Teslim Tarihi</th>
                            <th>İade Tarihi & Teslim Alan</th>
                            <th class="pe-4">İade Nedeni / Durum</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($myReturnedAssignments as $past)
                        <tr>
                            <td class="ps-4">
                                @if($past->asset?->asset_tag)
                                    <span class="badge bg-light text-dark border fw-bold px-2.5 py-1.5 font-monospace">
                                        {{ $past->asset->asset_tag }}
                                    </span>
                                @else
                                    <span class="badge bg-light text-muted border px-2 py-1">—</span>
                                @endif
                                @if($past->asset?->category)
                                    <small class="text-muted d-block mt-0.5">
                                        <i class="bi {{ $past->asset->category->icon ?? 'bi-laptop' }} me-1"></i>{{ $past->asset->category->name }}
                                    </small>
                                @endif
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $past->asset?->name ?? 'Kayıtlı Cihaz' }}</div>
                                @if($past->asset?->brand || $past->asset?->model)
                                    <small class="text-muted">{{ trim($past->asset->brand . ' ' . $past->asset->model) }}</small>
                                @endif
                                @if($past->asset?->serial_number)
                                    <div class="small text-muted font-monospace mt-0.5">
                                        <i class="bi bi-upc-scan me-1"></i>{{ $past->asset->serial_number }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="small fw-semibold text-dark">
                                    <i class="bi bi-calendar-check text-success me-1"></i>{{ $past->assigned_at?->format('d.m.Y') ?? '—' }}
                                </div>
                            </td>
                            <td>
                                <div class="small fw-semibold text-danger">
                                    <i class="bi bi-calendar-x text-danger me-1"></i>{{ $past->returned_at?->format('d.m.Y') ?? '—' }}
                                </div>
                                @if($past->returnedToUser)
                                    <small class="text-muted d-block mt-0.5">
                                        <i class="bi bi-person-check text-primary me-1"></i>Teslim Alan: <strong>{{ $past->returnedToUser->full_name }}</strong>
                                    </small>
                                @endif
                            </td>
                            <td class="pe-4">
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1.5">
                                    <i class="bi bi-arrow-return-left me-1"></i>{{ $past->return_reason_label }}
                                </span>
                                @if($past->notes)
                                    <div class="small text-muted mt-1" style="max-width: 280px;">
                                        {{ $past->notes }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
