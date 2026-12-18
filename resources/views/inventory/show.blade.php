@extends('layouts.app')
@section('title', $asset->asset_tag . ' — Cihaz & Zimmet Kartı')

@section('content')
<div class="container-fluid py-2">
    @if(session('status'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>{{ session('status') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    <!-- Üst Gezinme & Başlık -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-arrow-left me-1"></i>Envanter Havuzu
            </a>
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-dark px-2.5 py-1.5">{{ $asset->asset_tag }}</span>
                    <span class="badge rounded-pill px-2.5 py-1.5" style="background: {{ $asset->status_color }}18; color: {{ $asset->status_color }}; border: 1px solid {{ $asset->status_color }}40;">
                        {{ $asset->status_label }}
                    </span>
                </div>
                <h3 class="fw-black mb-0 mt-1 text-dark">{{ $asset->name }}</h3>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background: #f3e8ff; color: #6b21a8; border: 1px solid #d8b4fe;">
                <i class="bi bi-lock-fill me-1"></i>IFS ERP Salt Okunur
            </span>
            @if($asset->assignedUser)
                <a href="{{ route('custody.user.print', $asset->assignedUser) }}" target="_blank" class="btn btn-outline-dark fw-bold rounded-3">
                    <i class="bi bi-printer me-1"></i>Zimmet Tutanağı Yazdır
                </a>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <!-- Sol Sütun: Cihaz Bilgileri & Düzenleme Formu -->
        <div class="col-lg-5">
            <!-- Mevcut Zimmet Durumu Kartı -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold mb-0"><i class="bi bi-person-badge me-2 text-primary"></i>Güncel Zimmet Bilgisi</h6>
                </div>
                <div class="card-body p-4">
                    @if($asset->status === 'assigned')
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fw-black fs-5 text-dark">{{ $asset->holder_display_name }}</div>
                                <div class="text-muted small"><i class="bi bi-envelope me-1"></i>{{ $asset->holder_email_display ?: '—' }}</div>
                                <div class="text-muted small"><i class="bi bi-building me-1"></i>{{ $asset->assignedUser?->department?->name ?? ($asset->department?->name ?? '—') }}</div>
                                @if($asset->assigned_at)
                                    <div class="small text-success fw-semibold mt-1">
                                        <i class="bi bi-calendar-check me-1"></i>Zimmet Tarihi: {{ $asset->assigned_at->format('d.m.Y H:i') }}
                                    </div>
                                @endif
                            </div>
                            @if($asset->assignedUser)
                                <a href="{{ route('custody.user', $asset->assignedUser) }}" class="btn btn-sm btn-outline-primary fw-bold">
                                    Tüm Zimmetleri &rarr;
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="text-muted small">
                            Bu cihaz şu anda herhangi bir personele zimmetli değildir. Durumu: <strong>{{ $asset->status_label }}</strong>.
                        </div>
                    @endif
                </div>
            </div>

            <!-- Cihaz & Teknik Özellik Bilgileri (Salt Okunur — IFS ERP Kaynaklı) -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0"><i class="bi bi-pc-display me-2 text-primary"></i>Cihaz & Teknik Özellik Bilgileri</h6>
                    <span class="badge bg-light text-secondary border small">Salt Okunur</span>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-light border small text-muted d-flex align-items-center gap-2 py-2 px-3 mb-3 rounded-3">
                        <i class="bi bi-info-circle-fill text-primary"></i>
                        <span>Cihaz ve zimmet kayıtları yalnızca <strong>IFS ERP</strong> üzerinden düzenlenir; OpsDock üzerinden değişiklik yapılmaz.</span>
                    </div>

                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="text-muted fw-semibold mb-1">Envanter Kodu</div>
                            <div class="fw-bold text-dark font-monospace">{{ $asset->asset_tag ?: '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted fw-semibold mb-1">Kategori</div>
                            <div class="fw-bold text-dark">{{ $asset->category?->name ?? '—' }}</div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted fw-semibold mb-1">Cihaz / Malzeme Adı</div>
                            <div class="fw-bold text-dark">{{ $asset->name ?: '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted fw-semibold mb-1">Marka</div>
                            <div class="fw-semibold text-dark">{{ $asset->brand ?: '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted fw-semibold mb-1">Model</div>
                            <div class="fw-semibold text-dark">{{ $asset->model ?: '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted fw-semibold mb-1">Seri Numarası / IMEI</div>
                            <div class="font-monospace text-dark">{{ $asset->serial_number ?: '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted fw-semibold mb-1">IFS Demirbaş Kodu</div>
                            <div class="font-monospace text-dark">{{ $asset->ifs_item_code ?: ($asset->ifs_mch_code ?: '—') }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted fw-semibold mb-1">Konum / Ofis</div>
                            <div class="text-dark">{{ $asset->location ?: '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted fw-semibold mb-1">Departman</div>
                            <div class="text-dark">{{ $asset->assignedUser?->department?->name ?? ($asset->department?->name ?? '—') }}</div>
                        </div>

                        @php
                            $existingSpecs = is_array($asset->specs) ? $asset->specs : [];
                        @endphp
                        @if(!empty($existingSpecs))
                            <div class="col-12 pt-2 border-top">
                                <div class="text-muted fw-semibold mb-2">Teknik Özellikler</div>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach($existingSpecs as $sKey => $sVal)
                                        <span class="badge bg-light text-dark border fw-normal px-2.5 py-1.5">
                                            <strong class="text-secondary">{{ $sKey }}:</strong> {{ $sVal }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if($asset->notes)
                            <div class="col-12 pt-2 border-top">
                                <div class="text-muted fw-semibold mb-1">Notlar</div>
                                <div class="text-dark">{{ $asset->notes }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Sağ Sütun: Zimmet Hareket Tarihçesi & Destek Talepleri -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Zimmet & Yaşam Döngüsü Tarihçesi</h6>
                        <small class="text-muted">Bu cihazın bugüne kadar kimlere zimmetlendiği ve ne zaman iade alındığı</small>
                    </div>
                    <span class="badge bg-light text-dark border">{{ $asset->assignments->count() }} Hareket</span>
                </div>
                <div class="card-body p-0">
                    @if($asset->assignments->isEmpty())
                        <div class="text-center py-5 text-muted small">Henüz zimmet hareketi bulunmuyor.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light small text-muted">
                                    <tr>
                                        <th class="ps-4">Personel & E-Posta</th>
                                        <th>Teslim Tarihi & Veren</th>
                                        <th>İade Tarihi & Durumu</th>
                                        <th class="pe-4">Aksesuar / Not</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($asset->assignments as $asg)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-bold text-dark">{{ $asg->user?->full_name ?? $asg->person_name_snapshot }}</div>
                                                <small class="text-muted d-block">{{ $asg->person_email ?: ($asg->user?->email ?? '—') }}</small>
                                                <small class="text-secondary">{{ $asg->department_name_snapshot }}</small>
                                            </td>
                                            <td>
                                                <div class="small fw-semibold text-dark">{{ $asg->assigned_at?->format('d.m.Y H:i') }}</div>
                                                @php
                                                    $giverName = $asg->assignedByUser?->full_name;
                                                    if (!$giverName && $asg->notes && preg_match('/Teslim Eden:\s*([^|]+)/', $asg->notes, $m)) {
                                                        $giverName = trim($m[1]);
                                                    }
                                                @endphp
                                                <small class="text-muted d-block">Veren: {{ $giverName ?? 'Sistem' }}</small>
                                            </td>
                                            <td>
                                                @if(is_null($asg->returned_at))
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif Zimmetli</span>
                                                @else
                                                    <div class="small fw-semibold text-secondary">{{ $asg->returned_at->format('d.m.Y H:i') }}</div>
                                                    <span class="badge bg-light text-secondary border">{{ $asg->return_reason_label }}</span>
                                                    @php
                                                        $takerName = $asg->returnedToUser?->full_name;
                                                        if (!$takerName && $asg->notes && preg_match('/İade Alan:\s*([^|]+)/', $asg->notes, $m)) {
                                                            $takerName = trim($m[1]);
                                                        }
                                                    @endphp
                                                    @if($takerName)
                                                        <small class="text-muted d-block mt-1">İade Alan: {{ $takerName }}</small>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="pe-4">
                                                @if($asg->accessories)
                                                    <div class="small text-dark"><i class="bi bi-bag-check me-1"></i>{{ $asg->accessories }}</div>
                                                @endif
                                                @if($asg->notes)
                                                    <small class="text-muted">{{ $asg->notes }}</small>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Bu Cihaz İçin Açılan Destek Talepleri -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0"><i class="bi bi-ticket-perforated me-2 text-primary"></i>Bu Cihazla İlişkili BT Destek Talepleri</h6>
                    <span class="badge bg-light text-dark border">{{ $asset->tickets->count() }} Bilet</span>
                </div>
                <div class="card-body p-0">
                    @if($asset->tickets->isEmpty())
                        <div class="text-center py-4 text-muted small">Bu cihaz için açılmış arıza veya destek kaydı bulunmuyor.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small text-muted">
                                    <tr>
                                        <th class="ps-4">Talep No</th>
                                        <th>Konu</th>
                                        <th>Talep Sahibi</th>
                                        <th>Durum</th>
                                        <th class="pe-4">Tarih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($asset->tickets as $t)
                                        <tr>
                                            <td class="ps-4"><a href="{{ route('tickets.show', $t) }}" class="fw-bold text-primary text-decoration-none">{{ $t->ticket_no }}</a></td>
                                            <td>{{ $t->subject }}</td>
                                            <td class="small">{{ $t->requester?->full_name }}</td>
                                            <td><span class="badge {{ $t->status_badge_class }}">{{ $t->status_label }}</span></td>
                                            <td class="pe-4 small text-muted">{{ $t->created_at?->format('d.m.Y H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
