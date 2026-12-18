@extends('layouts.app')
@section('title', "Sözleşme Detayı - {$contract->document_no}")

@section('content')
<div class="container-fluid py-3 px-4">
    <!-- Üst Başlık & Aksiyonlar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
        <div>
            <a href="{{ route('contracts.index') }}" class="text-decoration-none text-muted fs-8 fw-semibold d-inline-flex align-items-center gap-1 mb-1">
                <i class="bi bi-arrow-left"></i>
                <span>Sözleşme Listesine Dön</span>
            </a>
            <div class="d-flex align-items-center gap-2 mt-1">
                <h4 class="fw-bold mb-0 text-dark">{{ $contract->document_no }}</h4>
                <span class="badge {{ $contract->status === 'active' ? 'bg-success' : 'bg-secondary' }} px-2.5 py-1">
                    {{ $contract->status === 'active' ? 'Aktif' : 'İptal' }}
                </span>
                @if($contract->isExpired())
                <span class="badge bg-danger px-2.5 py-1"><i class="bi bi-x-circle me-1"></i>Süresi Doldu</span>
                @elseif($contract->isExpiringSoon(30))
                <span class="badge bg-warning text-dark px-2.5 py-1"><i class="bi bi-alarm me-1"></i>Yenileme Yaklaştı ({{ $contract->daysUntilExpiration() }} Gün)</span>
                @endif
            </div>
            <div class="text-muted fs-7 mt-1">{{ $contract->document_description }}</div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('contracts.edit', $contract) }}" class="btn btn-outline-primary btn-sm px-3 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-xs">
                <i class="bi bi-pencil-square"></i>
                <span>Düzenle</span>
            </a>
            <form action="{{ route('contracts.destroy', $contract) }}" method="POST" onsubmit="return confirm('Bu sözleşmeyi silmek istediğinize emin misiniz?');" class="m-0">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm px-3 fw-semibold d-inline-flex align-items-center gap-1.5 shadow-xs">
                    <i class="bi bi-trash"></i>
                    <span>Sil</span>
                </button>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <!-- Sol Panel: Temel Bilgiler & Maliyet -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h6 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                    <i class="bi bi-file-text-fill text-primary"></i>
                    <span>Sözleşme & Lisans Parametreleri</span>
                </h6>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted fs-8 fw-semibold">Tedarikçi Firma</div>
                        <div class="fw-bold text-dark fs-7 mt-0.5">{{ $contract->vendor_name }}</div>
                        @if($contract->vendor_no)
                        <div class="text-muted fs-9 font-monospace">Cari No: {{ $contract->vendor_no }}</div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted fs-8 fw-semibold">Belge Türü</div>
                        <div class="fw-bold text-dark fs-7 mt-0.5">{{ $contract->document_type ?: 'Belirtilmedi' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted fs-8 fw-semibold">Lisans Modeli</div>
                        <div class="text-dark fs-7 mt-0.5">{{ $contract->license_type ?: 'Standart' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted fs-8 fw-semibold">Lisans Kaynağı</div>
                        <div class="text-dark fs-7 mt-0.5">{{ $contract->license_source ?: 'Doğrudan' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted fs-8 fw-semibold">Kullanıcı / Lisans Adedi</div>
                        <div class="text-dark fs-7 mt-0.5 fw-bold">{{ $contract->quantity ?: 1 }} Adet</div>
                    </div>
                </div>

                @if($contract->notes)
                <div class="mt-4 pt-3 border-top">
                    <div class="text-muted fs-8 fw-semibold mb-1">Açıklama & Özel Şartlar</div>
                    <div class="p-3 bg-light rounded-3 text-dark fs-7">{{ $contract->notes }}</div>
                </div>
                @endif
            </div>
        </div>

        <!-- Sağ Panel: Süre & Bütçe Kartı -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h6 class="fw-bold text-dark mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                    <i class="bi bi-cash-stack text-success"></i>
                    <span>Mali Bilgiler & Geçerlilik</span>
                </h6>

                <div class="mb-3">
                    <div class="text-muted fs-8 fw-semibold">Sözleşme Bedeli</div>
                    <div class="fs-4 fw-bold text-dark mt-0.5">
                        {{ number_format($contract->amount, 2) }} {{ $contract->currency }}
                    </div>
                </div>

                <div class="mb-3">
                    <div class="text-muted fs-8 fw-semibold">Başlangıç Tarihi</div>
                    <div class="fw-semibold text-dark fs-7">
                        {{ $contract->valid_from ? \Carbon\Carbon::parse($contract->valid_from)->format('d.m.Y') : '—' }}
                    </div>
                </div>

                <div class="mb-3">
                    <div class="text-muted fs-8 fw-semibold">Bitiş / Yenileme Tarihi</div>
                    <div class="fw-bold {{ $contract->isExpired() ? 'text-danger' : ($contract->isExpiringSoon(30) ? 'text-warning' : 'text-dark') }} fs-6">
                        {{ $contract->valid_to ? \Carbon\Carbon::parse($contract->valid_to)->format('d.m.Y') : '—' }}
                    </div>
                    @if($contract->valid_to)
                    <small class="text-muted fs-8">
                        ({{ \Carbon\Carbon::parse($contract->valid_to)->diffForHumans() }})
                    </small>
                    @endif
                </div>

                <div class="pt-3 border-top text-muted fs-8">
                    <div>Kayıt Tarihi: {{ $contract->created_at->format('d.m.Y H:i') }}</div>
                    <div>Son Güncelleme: {{ $contract->updated_at->format('d.m.Y H:i') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
