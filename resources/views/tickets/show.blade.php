@extends('layouts.app')

@section('title', "{$ticket->ticket_no} - {$ticket->subject} | BT Talep ve Destek Sistemi")

@section('content')
@php
    $authUser = auth()->user();
@endphp
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <a href="{{ route('tickets.index', ['module' => $ticket->module]) }}" class="text-decoration-none text-secondary small fw-bold">
            <i class="bi bi-arrow-left me-1"></i>{{ $ticket->module_enum->shortLabel() }} Destek Taleplerine Dön
        </a>
        <div class="d-flex align-items-center gap-2 mt-2 flex-wrap">
            <h1 class="ys-page-title mb-0">{{ $ticket->ticket_no }}</h1>
            <span class="badge bg-light text-dark border fs-6 d-inline-flex align-items-center gap-1.5 shadow-sm">
                <i class="bi {{ $ticket->module_enum->icon() }}" style="color: {{ $ticket->module_enum->iconColor() }}; font-size: 16px;"></i>
                <span>{{ $ticket->module_name }}</span>
            </span>
            @if($ticket->isServiceRequest())
            <span class="badge bg-primary text-white fs-6"><i class="bi bi-box-seam me-1"></i>Hizmet Talebi</span>
            @else
            <span class="badge bg-danger text-white fs-6"><i class="bi bi-exclamation-octagon me-1"></i>Arıza Bildirimi</span>
            @endif
            <span class="badge bg-light text-dark border fs-6">{{ $ticket->category }}</span>

            @if($ticket->targetDepartment)
            <span class="badge bg-primary"><i class="bi bi-diagram-3 me-1"></i>Çapraz Departman Onaylı</span>
            @endif
        </div>
        <h3 class="fw-bold text-dark mt-2 mb-0">{{ $ticket->subject }}</h3>
    </div>
    <div class="text-end">
        <span class="text-secondary small d-block">Oluşturulma Tarihi:</span>
        <strong class="text-dark">{{ $ticket->created_at->format('d.m.Y H:i') }}</strong>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if(session('warning'))
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('warning') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong>Lütfen formu kontrol ediniz:</strong>
    <ul class="mb-0 mt-1">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<!-- Manager Approval Banner if waiting -->
@if($ticket->status === 'waiting_manager')
<div class="alert alert-warning border-warning p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            @if($ticket->approval_stage === 2)
            <h5 class="alert-heading mb-1 fw-bold text-primary"><i class="bi bi-hourglass-split me-2"></i>2. Aşama Hedef Departman Yöneticisi Onayı Bekleniyor</h5>
            <p class="mb-0 small text-dark">
                1. Aşama onaylanmıştır. Talebin tamamlanması için <strong>{{ $ticket->targetDepartment->name ?? 'Hedef Departman' }}</strong> yöneticisi e-posta uygunluk onayı bekleniyor.
            </p>
            @else
            <h5 class="alert-heading mb-1 fw-bold"><i class="bi bi-hourglass-split me-2"></i>1. Aşama Yönetici Onayı Bekleniyor</h5>
            <p class="mb-0 small text-dark">
                Bu talep <strong>{{ $ticket->requester->department->name ?? 'İlgili Departman' }}</strong> birim yöneticisi onayına sunulmıştır.
                @if($ticket->approval_token)
                <span class="text-primary fw-bold"><i class="bi bi-envelope-check me-1"></i>Yöneticiye e-posta üzerinden tek tıkla onay linki iletilmiştir.</span>
                @endif
            </p>
            @endif
        </div>
        @if($authUser->canApproveTicket($ticket))
        <div class="d-flex gap-2 ms-3">
            <form method="post" action="{{ route('tickets.approve', $ticket) }}">
                @csrf
                <input type="hidden" name="action" value="approve">
                <button type="submit" class="btn btn-success fw-bold px-3">
                    <i class="bi bi-check-circle me-1"></i>Sistemden Onayla
                </button>
            </form>
            <form method="post" action="{{ route('tickets.approve', $ticket) }}">
                @csrf
                <input type="hidden" name="action" value="reject">
                <button type="submit" class="btn btn-outline-danger fw-bold px-3">
                    <i class="bi bi-x-circle me-1"></i>Reddet
                </button>
            </form>
        </div>
        @endif
    </div>
</div>
@endif

<!-- Solved Banner -->
@if(in_array($ticket->status, ['solved', 'closed']))
<div class="ys-card mb-4 bg-light border-success">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold text-success mb-1"><i class="bi bi-check-circle-fill me-2"></i>Destek Talebi Çözüldü</h5>
            @if($ticket->resolution_summary)
            <p class="mb-0 small text-dark"><strong>Çözüm Özeti:</strong> {{ $ticket->resolution_summary }}</p>
            @endif
            @if($ticket->solved_at)
            <small class="text-muted d-block mt-1"><i class="bi bi-clock-history me-1"></i>Çözüm Tarihi: {{ $ticket->solved_at->format('d.m.Y') }}</small>
            @endif
        </div>
    </div>
</div>
@endif

<div class="row g-4">
    <!-- Left Column: Conversation Timeline -->
    <div class="col-lg-8">
        <!-- Initial Description Box -->
        <div class="ys-card mb-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="ys-avatar-sm">
                        {{ strtoupper(substr($ticket->requester->name, 0, 1)) }}
                    </div>
                    <div>
                        <strong class="text-dark fs-6">{{ $ticket->requester->full_name }}</strong>
                        <small class="text-secondary d-block">{{ $ticket->requester->title ?? 'Talep Sahibi' }} • {{ $ticket->department->name ?? 'Departman' }}</small>
                    </div>
                </div>
                <span class="badge bg-light text-secondary">Talep Açılışı</span>
            </div>
            <div class="p-3 bg-light rounded-3 text-dark mb-3">
                {!! nl2br(e($ticket->description)) !!}
            </div>

            <!-- Initial Attachments -->
            @if($ticket->attachments->count() > 0)
            <div class="border-top pt-3">
                <span class="text-secondary small fw-bold d-block mb-2"><i class="bi bi-paperclip me-1"></i>Eklenti Dosyaları ({{ $ticket->attachments->count() }}):</span>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($ticket->attachments as $att)
                    <a href="{{ route('attachments.download', $att) }}" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-arrow-down"></i>
                        <span>{{ $att->filename }}</span>
                        <small class="text-muted">({{ round($att->file_size / 1024, 1) }} KB)</small>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        <!-- Comments & Activity Timeline -->
        <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-chat-left-text me-2"></i>İşlem & Onay Zaman Tüneli</h5>
        <div class="ys-timeline mb-4">
            @foreach($ticket->comments as $comment)
            <!-- İÇ NOTLARI SADECE İLGİLİ MODÜL UZMANLARI GÖREBİLİR -->
            @if(!$comment->is_internal || ($authUser && ($authUser->canManageModule($ticket->module) || $authUser->isSuperAdmin())))
            <div class="ys-card mb-3 p-3 {{ $comment->is_internal ? 'bg-warning-subtle border-warning' : '' }}">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <strong class="text-dark">{{ $comment->user->full_name ?? 'Sistem / Yönlendirici' }}</strong>
                        @if($comment->type === 'approval')
                        <span class="badge bg-success"><i class="bi bi-check2-all me-1"></i>Yönetici Onay Logu</span>
                        @elseif($comment->type === 'assignment')
                        <span class="badge bg-info text-dark">Atama</span>
                        @elseif($comment->type === 'status_change')
                        <span class="badge bg-secondary">Durum Değişimi</span>
                        @endif

                        @if($comment->is_internal)
                        <span class="badge bg-warning text-dark"><i class="bi bi-eye-slash-fill me-1"></i>{{ $moduleEnum->shortLabel() }} İÇ NOTU (Kullanıcı Göremez)</span>
                        @endif
                    </div>
                    <small class="text-secondary">{{ $comment->created_at->format('d.m.Y H:i') }}</small>
                </div>
                <div class="text-dark">
                    {!! nl2br(e($comment->comment)) !!}
                </div>
            </div>
            @endif
            @endforeach
        </div>

        <!-- Reply Form (Only for open/active tickets) -->
        @if(!in_array($ticket->status, ['solved', 'closed', 'cancelled']))
        <div class="ys-card">
            <h5 class="fw-bold mb-3"><i class="bi bi-reply me-2"></i>Yanıt / Mesaj Ekle</h5>
            <form method="post" action="{{ route('tickets.comment', $ticket) }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <textarea name="comment" rows="4" class="form-control" placeholder="Açıklama veya ek bilgi yazınız..." required></textarea>
                </div>
                <div class="row g-3 align-items-center mb-3">
                    <div class="col-md-7">
                        <input type="file" name="attachments[]" class="form-control form-control-sm" multiple>
                    </div>
                    @if($authUser && ($authUser->canManageModule($ticket->module) || $authUser->isSuperAdmin()))
                    <div class="col-md-5 text-end">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="is_internal" value="1" id="is_internal">
                            <label class="form-check-label small fw-bold text-secondary" for="is_internal">
                                İç Not (Sadece {{ $moduleEnum->shortLabel() }} Ekibi Görsün)
                            </label>
                        </div>
                    </div>
                    @endif
                </div>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary px-4 fw-bold">
                        <i class="bi bi-send me-1"></i>Yanıtı Gönder
                    </button>
                </div>
            </form>
        </div>
        @else
        <div class="ys-card bg-light border text-center py-4">
            <i class="bi bi-lock-fill fs-4 text-secondary d-block mb-1"></i>
            <strong class="text-dark d-block">Bu Destek Talebi Kapatılmıştır</strong>
            <small class="text-secondary">Çözümlenmiş, kapatılmış veya iptal edilmiş taleplere yeni yorum ve yanıt eklenemez.</small>
        </div>
        @endif
    </div>

    <!-- Right Column: Control & Metadata Sidebar -->
    <div class="col-lg-4">
        <!-- Status & Assignment Controls (FOR MODULE SPECIALISTS) -->
        @if($authUser->canManageModule($ticket->module))
        @if(in_array($ticket->status, ['solved', 'closed', 'cancelled']))
        <!-- Locked Solved Box -->
        <div class="ys-card mb-4" style="background: #fafbfc; border: 1px solid #e2e8f0;">
            <div class="d-flex align-items-center gap-2 mb-3">
                <div class="badge bg-secondary-subtle text-dark p-2 rounded-3 fs-5">
                    <i class="bi bi-lock-fill"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-0 text-dark">
                        @if($ticket->status === 'cancelled')
                            Talep İptal Edilmiştir
                        @else
                            Talep Çözümlenmiştir
                        @endif
                    </h5>
                    <small class="text-secondary">Bu talep kapatılmış ve arşive alınmıştır.</small>
                </div>
            </div>

            <div class="p-3 bg-white rounded-3 border mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-secondary small fw-semibold">Kapatılma Tarihi:</span>
                    <strong class="text-dark small">
                        {{ $ticket->solved_at ? $ticket->solved_at->format('d.m.Y') : ($ticket->closed_at ? $ticket->closed_at->format('d.m.Y') : $ticket->updated_at->format('d.m.Y')) }}
                    </strong>
                </div>
                @if($ticket->resolution_summary)
                <div class="pt-2 border-top">
                    <span class="text-secondary small d-block fw-semibold mb-1">Çözüm Özeti:</span>
                    <p class="mb-0 text-dark small" style="white-space: pre-wrap;">{{ $ticket->resolution_summary }}</p>
                </div>
                @endif
            </div>

            <div class="alert alert-light border py-2 px-3 mb-0 small text-muted d-flex align-items-center gap-2">
                <i class="bi bi-info-circle text-secondary"></i> Kapatılan taleplerin durumu kilitlidir, değiştirilemez.
            </div>
        </div>
        @else
        <!-- Status Control Box -->
        <div class="ys-card mb-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-sliders me-2"></i>Talep Durumunu Güncelle</h5>
            <form method="post" action="{{ route('tickets.status', $ticket) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small text-secondary fw-bold">Güncel Durum:</label>
                    <select name="status" class="form-select" onchange="toggleResolutionBox(this.value)">
                        @if($ticket->status === 'new')
                        <option value="new" selected disabled>Yeni Talep (Seçim Yapınız)</option>
                        @endif
                        <option value="assigned" {{ $ticket->status === 'assigned' ? 'selected' : '' }}>Talep Ataması yapılmıştır.</option>
                        <option value="in_progress" {{ $ticket->status === 'in_progress' ? 'selected' : '' }}>Talep İşlemde / İnceleniyor</option>
                        <option value="in_repair" {{ $ticket->status === 'in_repair' ? 'selected' : '' }}>Yapım ve Onarım Aşamasındadır</option>
                        <option value="waiting_user" {{ $ticket->status === 'waiting_user' ? 'selected' : '' }}>Kullanıcıdan Yanıt Bekleniyor</option>
                        <option value="on_hold" {{ $ticket->status === 'on_hold' ? 'selected' : '' }}>Talep Beklemeye Alınmıştır</option>
                        <option value="solved" {{ in_array($ticket->status, ['solved', 'closed']) ? 'selected' : '' }}>Talep Çözülmüştür</option>
                        <option value="cancelled" {{ $ticket->status === 'cancelled' ? 'selected' : '' }}>Talep İptal Edilmiştir</option>
                    </select>
                </div>

                <!-- Çözüm & Kapatma Tarihi ve Açıklama Kutusu -->
                <div class="mb-3" id="resolution_box" style="display: {{ in_array($ticket->status, ['solved', 'closed', 'cancelled']) ? 'block' : 'none' }};">
                    <div class="mb-3 p-3 bg-light rounded border">
                        <label class="form-label small text-secondary fw-bold">
                            <i class="bi bi-calendar-event me-1 text-primary"></i>Çözüm / Kapatılma Tarihi:
                        </label>
                        <input type="date" name="resolved_at" class="form-control form-control-sm" min="{{ $ticket->created_at->format('Y-m-d') }}" value="{{ old('resolved_at', $ticket->solved_at ? $ticket->solved_at->format('Y-m-d') : now()->format('Y-m-d')) }}">
                        <small class="text-muted d-block mt-1">Talebin fiilen kapatıldığı tarihi seçiniz (Açılış tarihi {{ $ticket->created_at->format('d.m.Y') }} öncesi seçilemez).</small>
                    </div>

                    <label class="form-label small text-dark fw-bold">
                        <span class="text-danger">*</span> Çözüm Özeti / Açıklama:
                    </label>
                    <textarea name="resolution_summary" id="resolution_summary" rows="3" class="form-control @error('resolution_summary') is-invalid @enderror" placeholder="Yapılan işlem ve çözüm adımlarını açıklayın..." {{ in_array($ticket->status, ['solved', 'closed', 'cancelled']) ? 'required' : '' }}>{{ old('resolution_summary', $ticket->resolution_summary) }}</textarea>
                    @error('resolution_summary')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-outline-primary w-100 fw-bold">
                    <i class="bi bi-save me-1"></i>Durumu Güncelle
                </button>
            </form>
        </div>

        <!-- Assignment Box -->
        <div class="ys-card mb-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-person-gear me-2"></i>{{ $ticket->module_enum->shortLabel() }} Uzmanı Atama</h5>
            <form method="post" action="{{ route('tickets.assign', $ticket) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small text-secondary fw-bold">Atanan Personel:</label>
                    <select name="assigned_to" class="form-select" required>
                        <option value="">-- Uzman Seçiniz --</option>
                        @foreach($itSpecialists as $tech)
                        <option value="{{ $tech->id }}" {{ $ticket->assigned_to === $tech->id ? 'selected' : '' }}>
                            {{ $tech->full_name }} ({{ $tech->title ?? $ticket->module_enum->shortLabel() }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-outline-secondary w-100 fw-bold">
                    <i class="bi bi-person-check me-1"></i>Personel Atamasını Kaydet
                </button>
            </form>
        </div>

        <!-- Talebi Başka Modüle Aktar (Transfer) Box -->
        <div class="ys-card mb-4" style="border-left: 4px solid #f59e0b;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-arrow-left-right me-1 text-warning"></i>Modül Transferi</h6>
                <span class="badge bg-warning-subtle text-warning border px-2 py-0.5" style="font-size: 11px;">Yanlış Talep Yönlendirme</span>
            </div>
            <p class="small text-muted mb-3">Bu talep farklı bir hizmet masasını ilgilendiriyorsa, ilgili uzman havuzuna aktarabilirsiniz.</p>
            <button type="button" class="btn btn-sm btn-outline-warning text-dark w-100 fw-bold d-flex align-items-center justify-content-center gap-1.5" data-bs-toggle="modal" data-bs-target="#transferModal">
                <i class="bi bi-shuffle"></i>
                <span>Talebi Başka Modüle Aktar</span>
            </button>
        </div>
        @endif
        @endif

        <!-- Meta Details Box -->
        <div class="ys-card">
            <h5 class="fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Detaylar</h5>
            <div class="ys-status-row">
                <span class="text-secondary">Talep Durumu:</span>
                @if($ticket->status === 'new')
                <span class="badge bg-primary">Yeni Talep</span>
                @elseif($ticket->status === 'assigned')
                <span class="badge bg-info text-dark">Talep Ataması yapılmıştır.</span>
                @elseif($ticket->status === 'in_progress')
                <span class="badge bg-warning text-dark">Talep İşlemde / İnceleniyor</span>
                @elseif($ticket->status === 'in_repair')
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Yapım ve Onarım Aşamasındadır</span>
                @elseif($ticket->status === 'waiting_user')
                <span class="badge bg-secondary">Kullanıcıdan Yanıt Bekleniyor</span>
                @elseif($ticket->status === 'on_hold')
                <span class="badge bg-dark">Talep Beklemeye Alınmıştır</span>
                @elseif($ticket->status === 'solved' || $ticket->status === 'closed')
                <span class="badge bg-success">Talep Çözülmüştür</span>
                @elseif($ticket->status === 'cancelled')
                <span class="badge bg-danger">Talep İptal Edilmiştir</span>
                @else
                <span class="badge bg-secondary">{{ $ticket->status }}</span>
                @endif
            </div>

            <div class="ys-status-row">
                <span class="text-secondary">Talep Sahibi:</span>
                <strong>{{ $ticket->requester->full_name }}</strong>
            </div>

            <div class="ys-status-row">
                <span class="text-secondary">Personel Departmanı:</span>
                <strong>{{ $ticket->department->name ?? 'Atanmadı' }}</strong>
            </div>

            @if($ticket->asset)
            <div class="ys-status-row">
                <span class="text-secondary">İlgili Zimmetli Cihaz:</span>
                @if(auth()->user()->canManageInventory())
                    <a href="{{ route('inventory.show', $ticket->asset) }}" class="fw-bold text-primary text-decoration-none">
                        <i class="bi bi-laptop me-1"></i>{{ $ticket->asset->asset_tag }} — {{ $ticket->asset->name }}
                    </a>
                @else
                    <strong class="text-primary"><i class="bi bi-laptop me-1"></i>{{ $ticket->asset->asset_tag }} — {{ $ticket->asset->name }}</strong>
                @endif
            </div>
            @endif

            @if($ticket->targetDepartment)
            <div class="ys-status-row">
                <span class="text-secondary">Erişilecek Hedef Departman:</span>
                <strong class="text-primary">{{ $ticket->targetDepartment->name }}</strong>
            </div>
            @endif

            <div class="ys-status-row">
                <span class="text-secondary">Onay Akış Aşaması:</span>
                @if($ticket->approval_stage === 2)
                <span class="badge bg-primary">2. Aşama (Hedef Yönetici)</span>
                @elseif($ticket->approval_stage === 3 || $ticket->approval_status === 'approved')
                <span class="badge bg-success">Tüm Onaylar Tamamlandı</span>
                @elseif($ticket->approval_status === 'pending')
                <span class="badge bg-warning text-dark">1. Aşama (Yönetici)</span>
                @elseif($ticket->approval_status === 'rejected')
                <span class="badge bg-danger">Reddedildi</span>
                @else
                <span class="badge bg-secondary">Gerekmiyor</span>
                @endif
            </div>

            @if($ticket->approver)
            <div class="ys-status-row">
                <span class="text-secondary">1. Onaylayan (Yönetici):</span>
                <strong>{{ $ticket->approver->full_name }}</strong>
            </div>
            @endif

            @if($ticket->targetApprover)
            <div class="ys-status-row">
                <span class="text-secondary">2. Onaylayan (Hedef Yönetici):</span>
                <strong>{{ $ticket->targetApprover->full_name }}</strong>
            </div>
            @endif

            @if($ticket->assignedTo)
            <div class="ys-status-row">
                <span class="text-secondary">İlgilenen Uzman:</span>
                <strong class="text-dark">{{ $ticket->assignedTo->full_name }}</strong>
            </div>
            @endif

            @if($ticket->solved_at)
            <div class="ys-status-row">
                <span class="text-secondary">Çözülme / Kapatılma Tarihi:</span>
                <strong class="text-success">{{ $ticket->solved_at->format('d.m.Y') }}</strong>
            </div>
            @endif
        </div>

        @if($ticket->module === 'it' && auth()->user()->canManageInventory())
        <!-- Talep Sahibinin Zimmetli Cihazları Kartı (Sadece BT Uzmanları Görür) -->
        <div class="ys-card mt-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-vcard text-primary me-2"></i>Personelin Zimmetli Cihazları</h6>
                <a href="{{ route('custody.user', $ticket->requester) }}" class="btn btn-sm btn-outline-primary py-0 px-2 small fw-bold">Tüm Dosya</a>
            </div>
            @php
                $reqAssets = $ticket->requester?->assignedAssets ?? collect();
                $reqIfs = $ticket->requester?->other_ifs_items ?? collect();
            @endphp
            @if($reqAssets->isEmpty() && $reqIfs->isEmpty())
                <div class="small text-muted">Bu personelin üzerinde kayıtlı BT veya IFS zimmeti bulunmuyor.</div>
            @else
                <div class="d-flex flex-column gap-2">
                    @foreach($reqAssets as $ra)
                        <a href="{{ route('inventory.show', $ra) }}" class="p-2 rounded-3 bg-light border text-decoration-none d-block">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark small"><i class="bi {{ $ra->category?->icon ?? 'bi-laptop' }} text-primary me-1"></i>{{ $ra->name }}</span>
                                <span class="badge bg-white text-dark border" style="font-size: 10px;">{{ $ra->asset_tag }}</span>
                            </div>
                            <div class="text-muted" style="font-size: 11px;">
                                S/N: {{ $ra->serial_number ?: '—' }}
                                @if(!empty($ra->specs['Hostname'])) &bull; Host: <strong>{{ $ra->specs['Hostname'] }}</strong> @endif
                                @if(!empty($ra->specs['IP Adresi'])) &bull; IP: <strong>{{ $ra->specs['IP Adresi'] }}</strong> @endif
                            </div>
                        </a>
                    @endforeach
                    @foreach($reqIfs->take(3) as $rIfs)
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold text-dark small"><i class="bi bi-database-check me-1" style="color:#7c3aed;"></i>{{ $rIfs->item_name }}</span>
                                <span class="badge bg-white text-secondary border" style="font-size: 10px;">IFS</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        @endif
    </div>
</div>

<!-- Modal: Transfer Module -->
@if($authUser->canManageModule($ticket->module) || $authUser->isSuperAdmin())
<div class="modal fade" id="transferModal" tabindex="-1" aria-labelledby="transferModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning-subtle text-dark">
                <h5 class="modal-title fw-bold" id="transferModalLabel">
                    <i class="bi bi-arrow-left-right me-2"></i>Talebi Başka Hizmet Masasına Aktar
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <form method="post" action="{{ route('tickets.transfer-module', $ticket) }}">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        Şu anki modül: <strong>{{ $ticket->module_name }} ({{ $ticket->ticket_no }})</strong>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Hedef Hizmet Masası <span class="text-danger">*</span></label>
                        <select name="target_module" class="form-select" required>
                            <option value="">-- Hedef Modül Seçiniz --</option>
                            @if($ticket->module !== 'it')
                            <option value="it">💻 BT Destek Masası (Bilgi Teknolojileri)</option>
                            @endif
                            @if($ticket->module !== 'erp')
                            <option value="erp">⚙️ ERP Destek Masası (Yazılım & Raporlama)</option>
                            @endif
                            @if($ticket->module !== 'administrative')
                            <option value="administrative">🏢 İdari İşler Masası (Bina Bakım, Araç vb.)</option>
                            @endif
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Transfer Nedeni / Not (İsteğe Bağlı)</label>
                        <textarea name="transfer_reason" rows="3" class="form-control" placeholder="Talebin neden transfer edildiğini belirtiniz (örn: Sorun SAP / ERP ekranı ile ilgilidir)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold">
                        <i class="bi bi-check2-circle me-1"></i>Transferi Gerçekleştir
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<script>
function toggleResolutionBox(status) {
    var box = document.getElementById('resolution_box');
    var summaryInput = document.getElementById('resolution_summary');
    if (status === 'solved' || status === 'closed' || status === 'cancelled') {
        box.style.display = 'block';
        if (summaryInput) summaryInput.required = true;
    } else {
        box.style.display = 'none';
        if (summaryInput) summaryInput.required = false;
    }
}
</script>
@endsection
