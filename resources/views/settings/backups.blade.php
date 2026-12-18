@extends('layouts.app')

@section('title', 'Veritabanı Yedekleri & Felaket Kurtarma | OpsDock')

@section('content')
<div class="container-fluid px-0">

    <!-- Üst Başlık ve Manuel Yedek Butonu -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 fw-bold">
                    <i class="bi bi-shield-lock-fill me-1"></i> SİSTEM YÖNETİCİSİ GÜVENLİK MERKEZİ
                </span>
                <span class="text-muted small">|</span>
                <span class="text-muted small fw-semibold">SQLite Veritabanı & Felaket Kurtarma</span>
            </div>
            <h1 class="h4 fw-bold text-dark mb-0">Veritabanı Yedekleri & Arşiv</h1>
            <p class="text-secondary small mb-0">
                Tersane hizmet masası veritabanının anlık snapshot kopyalarını oluşturun, arşivleyin veya güvenli şekilde indirin.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary fw-bold d-inline-flex align-items-center gap-2 shadow-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#uploadBackupModal" style="font-size: 13px;">
                <i class="bi bi-upload"></i>
                <span>Yedek Dosyası Yükle</span>
            </button>
            <form method="POST" action="{{ route('settings.backups.create') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-primary fw-bold d-inline-flex align-items-center gap-2 shadow-sm px-3.5 py-2" style="font-size: 13.5px;">
                    <i class="bi bi-cloud-arrow-down-fill fs-6"></i>
                    <span>Şimdi Manuel Yedek Al</span>
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 d-flex align-items-center mb-4" role="alert" style="border-radius: 10px;">
        <i class="bi bi-check-circle-fill fs-5 me-2.5 text-success"></i>
        <div class="fw-semibold">{{ session('success') }}</div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Kapat"></button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 d-flex align-items-center mb-4" role="alert" style="border-radius: 10px;">
        <i class="bi bi-exclamation-triangle-fill fs-5 me-2.5 text-danger"></i>
        <div class="fw-semibold">{{ session('error') }}</div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Kapat"></button>
    </div>
    @endif

    <!-- CANLI VERİTABANI DURUM KARTLARI -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-primary-subtle text-primary p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-database-fill fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Canlı Veritabanı Boyutu</div>
                        <div class="h4 fw-bold text-dark mb-0">{{ $liveDbSize }} MB</div>
                        <div class="text-success small fw-semibold">
                            <i class="bi bi-check2-circle"></i> {{ $liveDbExists ? 'Aktif & Bağlı' : 'Bağlantı Yok' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-success-subtle text-success p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Son Değişiklik Zamanı</div>
                        <div class="h5 fw-bold text-dark mb-0">{{ $liveDbModified }}</div>
                        <div class="text-muted small">Canlı veri yazma aktif</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 p-3 bg-white">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-info-subtle text-info p-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-archive-fill fs-4"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Mevcut Yedek Sayısı</div>
                        <div class="h4 fw-bold text-dark mb-0">{{ count($backups) }} Adet</div>
                        <div class="text-primary small fw-semibold">
                            <i class="bi bi-calendar2-check"></i> Her gece 02:00 otomatik
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DOSYA YOLU BİLGİLENDİRME ŞERİDİ -->
    <div class="card border-0 shadow-sm rounded-3 mb-4 p-3 bg-light">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 small">
            <div>
                <span class="text-muted fw-bold">Canlı Veritabanı Yolu:</span>
                <code class="text-dark bg-white px-2 py-1 rounded border ms-1">{{ $liveDbPath }}</code>
            </div>
            <div class="text-muted">
                <i class="bi bi-info-circle me-1 text-primary"></i> 30 günden eski otomatik yedekler disk alanı koruması için sistem tarafından otomatik temizlenir.
            </div>
        </div>
    </div>

    <!-- MEVCUT YEDEKLER TABLOSU -->
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                <i class="bi bi-folder2-open text-primary"></i> Yedek Dosyaları Arşivi ({{ count($backups) }} Dosya)
            </h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3" style="width: 40px;">#</th>
                        <th>Yedek Dosya Adı</th>
                        <th>Oluşturulma Tarihi</th>
                        <th>Dosya Boyutu</th>
                        <th class="text-end pe-3">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($backups as $index => $b)
                    <tr>
                        <td class="ps-3 text-muted fw-semibold">{{ $index + 1 }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-file-earmark-binary text-primary fs-5"></i>
                                <span class="fw-bold font-monospace text-dark">{{ $b['filename'] }}</span>
                            </div>
                        </td>
                        <td class="text-secondary fw-semibold">{{ $b['created_at'] }}</td>
                        <td>
                            <span class="badge bg-light text-dark border px-2.5 py-1 fw-bold">
                                {{ $b['size_mb'] }} MB
                            </span>
                        </td>
                        <td class="text-end pe-3">
                            <div class="d-inline-flex align-items-center gap-1.5">
                                <form method="POST" action="{{ route('settings.backups.restore', ['filename' => $b['filename']]) }}" 
                                      class="m-0" onsubmit="return confirm('⚠️ DİKKAT: \'{{ $b['filename'] }}\' yedeğini CANLI VERİTABANINA GERİ YÜKLEMEK üzeresiniz!\n\nCanlı veritabanı bu yedeğin alındığı ana geri dönecektir.\n(İşlem öncesinde mevcut durum otomatik olarak emniyete alınacaktır).\n\nDevam etmek istiyor musunuz?');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-warning text-dark fw-bold d-inline-flex align-items-center gap-1 px-2.5 py-1" title="Bu Yedeği Canlıya Geri Yükle">
                                        <i class="bi bi-arrow-counterclockwise text-danger"></i>
                                        <span>Geri Yükle</span>
                                    </button>
                                </form>

                                <a href="{{ route('settings.backups.download', ['filename' => $b['filename']]) }}" 
                                   class="btn btn-sm btn-outline-primary fw-bold d-inline-flex align-items-center gap-1 px-2.5 py-1" 
                                   title="Yedeği Bilgisayara İndir">
                                    <i class="bi bi-download"></i>
                                    <span>İndir</span>
                                </a>

                                <form method="POST" action="{{ route('settings.backups.destroy', ['filename' => $b['filename']]) }}" 
                                      class="m-0" onsubmit="return confirm('Bu yedek dosyasını silmek istediğinize emin misiniz?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger fw-bold d-inline-flex align-items-center gap-1 px-2 py-1" title="Yedeği Sil">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-archive fs-1 text-secondary opacity-50 d-block mb-2"></i>
                            Henüz oluşturulmuş bir yedek dosyası bulunmuyor. Yukarıdaki "Şimdi Manuel Yedek Al" butonunu kullanarak ilk yedeğinizi oluşturabilirsiniz.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- YEDEK YÜKLEME MODALI -->
    <div class="modal fade" id="uploadBackupModal" tabindex="-1" aria-labelledby="uploadBackupModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <form method="POST" action="{{ route('settings.backups.upload') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header border-bottom">
                        <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" id="uploadBackupModalLabel">
                            <i class="bi bi-cloud-arrow-up-fill text-primary"></i> Dışarıdan Yedek Dosyası Yükle
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="alert alert-info border-0 d-flex gap-2.5 small mb-3">
                            <i class="bi bi-info-circle-fill fs-5 text-primary flex-shrink-0"></i>
                            <div>
                                Bilgisayarınızdaki veya harici bir diskteki <code>.sqlite</code> yedeğini sisteme yükleyip listeden tek tıkla geri yükleyebilirsiniz.
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-dark">SQLite Dosyası Seçiniz (.sqlite veya .db)</label>
                            <input type="file" name="backup_file" class="form-control" accept=".sqlite,.db" required>
                            <div class="form-text small">Maksimum dosya boyutu: 500 MB</div>
                        </div>
                    </div>
                    <div class="modal-footer border-top bg-light">
                        <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Vazgeç</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                            <i class="bi bi-upload me-1"></i> Dosyayı Yükle
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
