@extends('layouts.app')
@section('title', $user->full_name . ' — Personel Zimmet Dosyası')

@section('content')
<div class="container-fluid py-2">
    @if(session('status'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>{{ session('status') }}</div>
        </div>
    @endif

    <!-- Üst Başlık & Yazdır Butonu -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('custody.index') }}" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-arrow-left me-1"></i>Genel Zimmet Listesi
            </a>
            <div>
                <div class="text-uppercase fw-bold small text-primary">PERSONEL ZİMMET DOSYASI (BT & IFS BİRLEŞİK)</div>
                <h3 class="fw-black mb-0 text-dark">{{ $user->full_name }}</h3>
                <div class="small text-muted">
                    <i class="bi bi-envelope me-1"></i>{{ $user->email ?: $user->username }}
                    &bull;
                    <i class="bi bi-building ms-1 me-1"></i>{{ $user->department?->name ?? 'Genel' }} ({{ $user->title }})
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('inventory.ifs.live-sync') }}" class="d-inline">
                @csrf
                <input type="hidden" name="type" value="custody">
                <button type="submit" class="btn btn-outline-primary fw-bold rounded-3 shadow-sm" style="color: #6b21a8; border-color: #c084fc; background: #faf5ff;" title="IFS ERP üzerindeki güncel zimmet kayıtlarını canlı çek ve bu sayfayı güncelle">
                    <i class="bi bi-arrow-repeat me-1"></i>IFS'ten Güncelle
                </button>
            </form>
            <a href="{{ route('custody.user.print', $user) }}" target="_blank" class="btn btn-dark fw-bold rounded-3 shadow-sm">
                <i class="bi bi-printer me-1"></i>Zimmet Teslim Tutanağı Yazdır
            </a>
        </div>
    </div>

    <!-- 1. Aktif BT Donanım Zimmetleri -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-laptop me-2 text-primary"></i>Aktif Resmi Zimmetler ({{ $itAssets->count() }})</h6>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill">
                Toplam {{ $totalUniqueCustody ?? $itAssets->count() }} Zimmet
            </span>
        </div>
        <div class="card-body p-0">
            @if($itAssets->isEmpty())
                <div class="text-center py-4 text-muted small">Personelin üzerinde aktif BT donanım zimmeti bulunmuyor.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th class="ps-4">Envanter Kodu & Kategori</th>
                                <th>Cihaz Adı / Marka & Model</th>
                                <th>Seri No / IMEI</th>
                                <th>Zimmet Tarihi & Teslim Eden</th>
                                <th>Aksesuar & IFS Notları</th>
                                <th class="text-end pe-4">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($itAssets as $asset)
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <a href="{{ route('inventory.show', $asset) }}" class="fw-bold text-primary text-decoration-none">{{ $asset->asset_tag }}</a>
                                            @if($asset->matchedIfsItem?->zimmet_no)
                                                <span class="badge bg-purple-subtle text-purple border" style="background-color: #f3e8ff; color: #7c3aed; font-size: 10px;" title="IFS Kurumsal Zimmet No">IFS #{{ $asset->matchedIfsItem->zimmet_no }}</span>
                                            @endif
                                        </div>
                                        <small class="text-muted">{{ $asset->category?->name }}</small>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $asset->name }}</div>
                                        <small class="text-muted">{{ trim($asset->brand . ' ' . $asset->model) }}</small>
                                    </td>
                                    <td><code>{{ $asset->serial_number ?: ($asset->matchedIfsItem?->serial_no ?: '—') }}</code></td>
                                    <td>
                                        <div class="small fw-semibold">{{ $asset->assigned_at?->format('d.m.Y') ?? ($asset->matchedIfsItem?->assigned_date?->format('d.m.Y') ?? '—') }}</div>
                                        <small class="text-muted">
                                            {{ $asset->matchedIfsItem?->teslim_eden_adi ?: ($asset->activeAssignment?->assignedByUser?->full_name ?? 'BT Ekibi') }}
                                        </small>
                                    </td>
                                    <td class="small" style="max-width: 320px;">
                                        @if($asset->matchedIfsItem?->aciklama)
                                            <div class="text-dark">{{ $asset->matchedIfsItem->aciklama }}</div>
                                        @elseif($asset->activeAssignment?->accessories)
                                            <div class="text-dark">{{ $asset->activeAssignment->accessories }}</div>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('inventory.show', $asset) }}" class="btn btn-sm btn-outline-secondary">Cihaz Detayı</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- 2. Harici / Diğer IFS ERP Zimmetleri (BT Envanterinde Olmayanlar) -->
    @if(isset($otherIfsItems) && $otherIfsItems->isNotEmpty())
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="fw-bold mb-0"><i class="bi bi-database-check me-2" style="color: #7c3aed;"></i>Diğer IFS ERP Kayıtlı Demirbaş Zimmetleri ({{ $otherIfsItems->count() }})</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th class="ps-4">Zimmet No</th>
                            <th>Ekipman Kodu</th>
                            <th>Ekipman Adı</th>
                            <th>Teslim Eden / Onaylayan</th>
                            <th>Teslim Tarihi</th>
                            <th>Statü</th>
                            <th class="pe-4">Not (Seri / IMEI / Açıklama)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($otherIfsItems as $ifs)
                            <tr>
                                <td class="ps-4 fw-bold text-dark">{{ $ifs->zimmet_no ?: '—' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $ifs->item_code ?: 'IFS' }}</span></td>
                                <td class="fw-bold text-dark">{{ $ifs->item_name }}</td>
                                <td class="small">{{ $ifs->teslim_eden_adi ?: '—' }}</td>
                                <td class="small">{{ $ifs->assigned_date?->format('d.m.Y') ?? '—' }}</td>
                                <td><span class="badge bg-success-subtle text-success border border-success-subtle">{{ $ifs->statu_text ?: 'Zimmet Verildi' }}</span></td>
                                <td class="pe-4 small text-dark">{{ $ifs->notes ?: ($ifs->serial_no ?: '—') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- 3. Geçmişte İade Alınan Zimmetler -->
    @if($pastAssignments->isNotEmpty())
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="fw-bold mb-0 text-secondary"><i class="bi bi-clock-history me-2"></i>Geçmişte İade Alınan Zimmetler ({{ $pastAssignments->count() }})</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th class="ps-4">Envanter Kodu & Cihaz</th>
                            <th>Veriliş Tarihi</th>
                            <th>İade Tarihi</th>
                            <th>İade Alan</th>
                            <th class="pe-4">İade Nedeni</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pastAssignments as $past)
                            <tr>
                                <td class="ps-4 fw-semibold">{{ $past->asset?->asset_tag }} — {{ $past->asset?->name }}</td>
                                <td class="small">{{ $past->assigned_at?->format('d.m.Y') }}</td>
                                <td class="small">{{ $past->returned_at?->format('d.m.Y') }}</td>
                                <td class="small">{{ $past->returnedToUser?->full_name ?? '—' }}</td>
                                <td class="pe-4"><span class="badge bg-light text-secondary border">{{ $past->return_reason_label }}</span></td>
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
