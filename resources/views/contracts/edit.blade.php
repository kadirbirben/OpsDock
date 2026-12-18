@extends('layouts.app')
@section('title', "Sözleşmeyi Düzenle - {$contract->document_no}")

@section('content')
<div class="container-fluid py-3 px-4">
    <div class="d-flex align-items-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
        <div>
            <a href="{{ route('contracts.show', $contract) }}" class="text-decoration-none text-muted fs-8 fw-semibold d-inline-flex align-items-center gap-1 mb-1">
                <i class="bi bi-arrow-left"></i>
                <span>Sözleşme Detayına Dön</span>
            </a>
            <h4 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-pencil-square text-primary"></i>
                <span>Sözleşmeyi Düzenle: {{ $contract->document_no }}</span>
            </h4>
        </div>
        <div>
            <a href="{{ route('contracts.show', $contract) }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold">
                İptal
            </a>
        </div>
    </div>

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Lütfen aşağıdaki hataları düzeltin:</div>
        <ul class="mb-0 fs-8 ps-3">
            @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <form action="{{ route('contracts.update', $contract) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill text-primary"></i>
                            <span>Temel Sözleşme Bilgileri</span>
                        </h6>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark fs-7">Sözleşme / Belge No <span class="text-danger">*</span></label>
                                <input type="text" name="document_no" class="form-control form-control-sm font-monospace" 
                                       value="{{ old('document_no', $contract->document_no) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark fs-7">Tedarikçi / Lisans Firması <span class="text-danger">*</span></label>
                                <input type="text" name="vendor_name" class="form-control form-control-sm" 
                                       value="{{ old('vendor_name', $contract->vendor_name) }}" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold text-dark fs-7">Sözleşme / Lisans Açıklaması <span class="text-danger">*</span></label>
                                <input type="text" name="document_description" class="form-control form-control-sm" 
                                       value="{{ old('document_description', $contract->document_description) }}" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-7">Tedarikçi Cari No (IFS)</label>
                                <input type="text" name="vendor_no" class="form-control form-control-sm font-monospace" 
                                       value="{{ old('vendor_no', $contract->vendor_no) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-7">Şirket Kodu</label>
                                <input type="text" name="company_code" class="form-control form-control-sm" 
                                       value="{{ old('company_code', $contract->company_code) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-7">Belge Türü</label>
                                <select name="document_type" class="form-select form-select-sm">
                                    <option value="Yazılım Lisansı" {{ old('document_type', $contract->document_type) == 'Yazılım Lisansı' ? 'selected' : '' }}>Yazılım Lisansı</option>
                                    <option value="Bakım & Destek Sözleşmesi" {{ old('document_type', $contract->document_type) == 'Bakım & Destek Sözleşmesi' ? 'selected' : '' }}>Bakım & Destek Sözleşmesi</option>
                                    <option value="Bulut Hizmeti (SaaS)" {{ old('document_type', $contract->document_type) == 'Bulut Hizmeti (SaaS)' ? 'selected' : '' }}>Bulut Hizmeti (SaaS)</option>
                                    <option value="Donanım Garantisi" {{ old('document_type', $contract->document_type) == 'Donanım Garantisi' ? 'selected' : '' }}>Donanım Garantisi</option>
                                    <option value="Danışmanlık Hizmeti" {{ old('document_type', $contract->document_type) == 'Danışmanlık Hizmeti' ? 'selected' : '' }}>Danışmanlık Hizmeti</option>
                                </select>
                            </div>
                        </div>

                        <h6 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                            <i class="bi bi-calendar2-check-fill text-success"></i>
                            <span>Geçerlilik Tarihleri & Maliyet</span>
                        </h6>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark fs-7">Başlangıç Tarihi</label>
                                <input type="date" name="valid_from" class="form-control form-control-sm" 
                                       value="{{ old('valid_from', $contract->valid_from ? \Carbon\Carbon::parse($contract->valid_from)->format('Y-m-d') : '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark fs-7">Bitiş / Yenileme Tarihi <span class="text-danger">*</span></label>
                                <input type="date" name="valid_to" class="form-control form-control-sm" 
                                       value="{{ old('valid_to', $contract->valid_to ? \Carbon\Carbon::parse($contract->valid_to)->format('Y-m-d') : '') }}" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-7">Sözleşme Bedeli</label>
                                <input type="number" step="0.01" min="0" name="amount" class="form-control form-control-sm font-monospace" 
                                       value="{{ old('amount', $contract->amount) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-7">Para Birimi <span class="text-danger">*</span></label>
                                <select name="currency" class="form-select form-select-sm" required>
                                    <option value="TRY" {{ old('currency', $contract->currency) == 'TRY' ? 'selected' : '' }}>TRY (₺)</option>
                                    <option value="USD" {{ old('currency', $contract->currency) == 'USD' ? 'selected' : '' }}>USD ($)</option>
                                    <option value="EUR" {{ old('currency', $contract->currency) == 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                                    <option value="GBP" {{ old('currency', $contract->currency) == 'GBP' ? 'selected' : '' }}>GBP (£)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-7">Lisans Adedi / Kullanıcı Sayısı</label>
                                <input type="number" min="1" name="quantity" class="form-control form-control-sm" 
                                       value="{{ old('quantity', $contract->quantity ?: 1) }}">
                            </div>
                        </div>

                        <h6 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                            <i class="bi bi-tag-fill text-warning"></i>
                            <span>Lisanslama Detayları & Durum</span>
                        </h6>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-7">Lisans Modeli</label>
                                <input type="text" name="license_type" class="form-control form-control-sm" 
                                       value="{{ old('license_type', $contract->license_type) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-7">Lisans Kaynağı / Distribütör</label>
                                <input type="text" name="license_source" class="form-control form-control-sm" 
                                       value="{{ old('license_source', $contract->license_source) }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark fs-7">Durum <span class="text-danger">*</span></label>
                                <select name="status" class="form-select form-select-sm" required>
                                    <option value="active" {{ old('status', $contract->status) == 'active' ? 'selected' : '' }}>Aktif</option>
                                    <option value="cancelled" {{ old('status', $contract->status) == 'cancelled' ? 'selected' : '' }}>İptal / Feshedildi</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold text-dark fs-7">Açıklama / Özel Notlar</label>
                                <textarea name="notes" rows="3" class="form-control form-control-sm">{{ old('notes', $contract->notes) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-light border-top p-3 d-flex align-items-center justify-content-between">
                        <a href="{{ route('contracts.show', $contract) }}" class="btn btn-secondary btn-sm px-3 fw-semibold">
                            İptal
                        </a>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold d-inline-flex align-items-center gap-1.5 shadow-sm">
                            <i class="bi bi-check-lg fs-6"></i>
                            <span>Değişiklikleri Kaydet</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
