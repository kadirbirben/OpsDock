@extends('layouts.app')
@section('title', 'Yazıcı Modelleri ve SNMP OID Yönetimi')

@section('content')
<div class="container-fluid py-2">
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <div class="fw-semibold">{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
            <div class="fw-semibold">{{ session('error') }}</div>
        </div>
    @endif

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-2 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ route('printers.index') }}" class="text-secondary text-decoration-none small d-inline-flex align-items-center gap-1">
                    <i class="bi bi-arrow-left"></i> Yazıcı Listesi
                </a>
                <span class="text-muted">&bull;</span>
                <span class="badge bg-light text-dark border fw-bold text-uppercase px-2.5 py-0.5 rounded-pill" style="font-size: 10px;">
                    CİHAZ ŞABLONLARI
                </span>
            </div>
            <h2 class="fw-black text-dark mb-1 tracking-tight" style="font-size: 1.65rem;">Yazıcı Modelleri & SNMP OID Havuzu</h2>
            <p class="text-secondary small mb-0">OID'ler kodda sabit tutulmaz; veritabanında model bazlı yönetilir. Yeni bir cihaz filoya girdiğinde modelini bir defa tanımlamak yeterlidir.</p>
        </div>

        <div>
            <button type="button" class="btn btn-primary btn-sm fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#newModelModal">
                <i class="bi bi-plus-circle me-1"></i> Yeni Model Tanımla
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-light text-secondary border-bottom">
                    <tr>
                        <th class="ps-3 py-3">Model Adı</th>
                        <th>Üretici</th>
                        <th>Seri No OID</th>
                        <th>S/B Sayaç OID</th>
                        <th>Renkli Sayaç OID</th>
                        <th class="text-center">Bağlı Cihaz</th>
                        <th class="text-end pe-3">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($models as $model)
                    <tr>
                        <td class="ps-3 fw-bold text-dark fs-6">{{ $model->name }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $model->manufacturer }}</span></td>
                        <td><code class="text-primary">{{ $model->oid_serial ?: '-' }}</code></td>
                        <td><code class="text-dark">{{ $model->oid_total_bw ?: '-' }}</code></td>
                        <td>
                            @if($model->oid_total_color)
                                <code class="text-info">{{ $model->oid_total_color }}</code>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Yalnızca S/B</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge bg-primary-subtle text-primary fw-bold">{{ $model->printers_count }} Cihaz</span>
                        </td>
                        <td class="text-end pe-3">
                            <a href="{{ route('printers.index', ['open_create' => 1, 'selected_model' => $model->id]) }}" class="btn btn-sm btn-primary fw-semibold d-inline-flex align-items-center gap-1 shadow-sm px-2.5 me-1" title="Bu model için yeni fiziksel yazıcı kaydı oluştur">
                                <i class="bi bi-plus-circle"></i> <span>Cihaz Ekle</span>
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModelModal{{ $model->id }}" title="Modeli Düzenle">
                                <i class="bi bi-pencil"></i>
                            </button>
                            @if($model->printers_count === 0)
                            <form method="POST" action="{{ route('printers.models.destroy', $model) }}" class="d-inline" onsubmit="return confirm('Bu modeli silmek istediğinize emin misiniz?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>

                    <!-- DÜZENLE MODALI -->
                    <div class="modal fade" id="editModelModal{{ $model->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4 border-0 shadow">
                                <form method="POST" action="{{ route('printers.models.update', $model) }}">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header border-bottom pb-2">
                                        <h5 class="modal-title fw-bold">Model Düzenle: {{ $model->name }}</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Model Adı *</label>
                                            <input type="text" name="name" class="form-control" value="{{ $model->name }}" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Üretici Marka *</label>
                                            <input type="text" name="manufacturer" class="form-control" value="{{ $model->manufacturer }}" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Seri No OID</label>
                                            <input type="text" name="oid_serial" class="form-control font-monospace" value="{{ $model->oid_serial }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Siyah-Beyaz (S/B) Sayaç OID</label>
                                            <input type="text" name="oid_total_bw" class="form-control font-monospace" value="{{ $model->oid_total_bw }}">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Renkli Sayaç OID (Varsa)</label>
                                            <input type="text" name="oid_total_color" class="form-control font-monospace" value="{{ $model->oid_total_color }}" placeholder="Renkli değilse boş bırakınız">
                                        </div>
                                    </div>
                                    <div class="modal-footer border-top pt-2">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">İptal</button>
                                        <button type="submit" class="btn btn-primary fw-bold">Kaydet</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Tanımlı model bulunamadı.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- YENİ MODEL MODAL -->
<div class="modal fade" id="newModelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="POST" action="{{ route('printers.models.store') }}">
                @csrf
                <div class="modal-header border-bottom pb-2">
                    <h5 class="modal-title fw-bold">Yeni Yazıcı Modeli & OID Tanımla</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Model Adı *</label>
                        <input type="text" name="name" class="form-control" placeholder="Örn: TASKalfa 2554ci, ECOSYS M3145idn" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Üretici Marka *</label>
                        <input type="text" name="manufacturer" class="form-control" value="Kyocera" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Seri No OID</label>
                        <input type="text" name="oid_serial" class="form-control font-monospace" value="1.3.6.1.2.1.43.5.1.1.17.1">
                        <small class="text-muted">Standart MIB: 1.3.6.1.2.1.43.5.1.1.17.1</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Siyah-Beyaz (S/B) Sayaç OID</label>
                        <input type="text" name="oid_total_bw" class="form-control font-monospace" value="1.3.6.1.4.1.1347.43.10.1.1.12.1.1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Renkli Sayaç OID (Varsa)</label>
                        <input type="text" name="oid_total_color" class="form-control font-monospace" placeholder="Örn: 1.3.6.1.4.1.1347.42.3.1.2.1.1.1.3">
                    </div>
                </div>
                <div class="modal-footer border-top pt-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Modeli Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
