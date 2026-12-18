@extends('layouts.app')
@section('title', 'Excel Envanter & Zimmet İçe Aktarma Sihirbazı')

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

    <!-- Üst Başlık -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="text-uppercase fw-bold small text-success" style="letter-spacing: 0.8px;">
                OpsDock &bull; EXCEL VERİ GÖÇÜ VE TOPLU AKTARIM SİHİRBAZI
            </div>
            <h3 class="fw-black mb-0 text-dark">Excel'den Envanter ve Zimmet İçe Aktar</h3>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('inventory.import.template') }}" class="btn btn-outline-success fw-bold rounded-3 shadow-sm">
                <i class="bi bi-download me-1"></i>Örnek Excel Şablonunu İndir (.xls)
            </a>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary fw-bold rounded-3">
                <i class="bi bi-arrow-left me-1"></i>Envanter Havuzuna Dön
            </a>
        </div>
    </div>

    @if(empty($previewMode))
        <!-- ADIM 1: DOSYA YÜKLEME EKRANI -->
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h5 class="fw-bold mb-0"><i class="bi bi-1-circle-fill text-primary me-2"></i>Excel veya CSV Dosyanızı Seçin</h5>
                    </div>
                    <form method="POST" action="{{ route('inventory.import.preview') }}" enctype="multipart/form-data" class="card-body p-4">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">Aktarım Hedefi</label>
                            <select name="import_target" class="form-select">
                                <option value="inventory">💻 BT Envanter Havuzu & Zimmetleri (PC, Laptop, Monitör, Telefon, Hat vb.)</option>
                                <option value="ifs_custody">🏢 IFS ERP Zimmet Tablosu (IFS'ten Dışa Aktarılan Zimmet Excel'i)</option>
                            </select>
                            <small class="text-muted">Mevcut Excel envanter tablolarınızı OpsDock'e taşımak için birinci seçeneği kullanın.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Varsayılan Kategori (Excel'de Kategori Sütunu Yoksa Kullanılır)</label>
                            <select name="default_category_id" class="form-select">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Excel Dosyası (.xlsx, .xls, .csv) <span class="text-danger">*</span></label>
                            <input type="file" name="excel_file" class="form-control form-control-lg" accept=".xlsx,.xls,.csv,.txt" required>
                            <small class="text-muted d-block mt-1">
                                İpucu: Dosyanızda <strong>E-Posta (Mail)</strong> sütunu varsa sistem kullanıcıları Active Directory ile %100 otomatik eşleştirip zimmetlerini bağlar!
                            </small>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg fw-bold rounded-3">
                                <i class="bi bi-magic me-2"></i>Dosyayı Oku ve Sütun Eşleştirmeye Geç &rarr;
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h6 class="fw-bold mb-0"><i class="bi bi-info-circle-fill text-info me-2"></i>Nasıl Çalışır?</h6>
                    </div>
                    <div class="card-body p-4 small text-secondary" style="line-height: 1.65;">
                        <ol class="mb-0 ps-3">
                            <li class="mb-2"><strong>Esnek Sütun Eşleştirme:</strong> Elinizdeki Excel'in sütun sırasını değiştirmenize gerek yoktur. Yükledikten sonra hangi sütunun <em>Seri No, Marka, Model, E-Posta</em> olduğunu ekrandan seçebilirsiniz.</li>
                            <li class="mb-2"><strong>E-Posta ile Otomatik Zimmetleme:</strong> Satırda personelin kurumsal e-postası (<code>ad.soyad@example.com</code>) varsa sistem OpsDock kullanıcısını otomatik bulur ve cihazı o kişiye zimmetler.</li>
                            <li class="mb-2"><strong>Hiçbir Sütun Kaybolmaz (JSONB):</strong> Excel'inizdeki <em>RAM, İşlemci, Bilgisayar Adı, IP, IMEI, PUK Kodu</em> gibi ekstra sütunlar otomatik olarak cihazın <strong>Teknik Özellikleri</strong> alanına kaydedilir.</li>
                            <li><strong>Mükerrer Kayıt Koruması:</strong> Aynı Envanter Kodu veya Seri Numarası sistemde zaten varsa yeni kayıt açmaz, mevcut kaydı günceller.</li>
                        </ol>
                    </div>
                </div>

                @if($recentBatches->isNotEmpty())
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-bottom py-3 px-4">
                        <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Son Excel Aktarımları</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush small">
                            @foreach($recentBatches as $b)
                                <div class="list-group-item px-4 py-2.5">
                                    <div class="d-flex justify-content-between fw-bold text-dark">
                                        <span>{{ $b->file_name }}</span>
                                        <span class="badge bg-success-subtle text-success">+{{ $b->created_count }} / ~{{ $b->updated_count }}</span>
                                    </div>
                                    <div class="text-muted" style="font-size: 11px;">
                                        {{ $b->created_at?->format('d.m.Y H:i') }} &bull; {{ $b->matched_user_count }} e-posta eşleşti
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    @else
        <!-- ADIM 2: SÜTUN EŞLEŞTİRME VE ÖNİZLEME EKRANI -->
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-dark text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="fw-bold mb-0"><i class="bi bi-2-circle-fill text-info me-2"></i>Sütun Eşleştirme ve Veri Önizleme</h5>
                    <small class="text-white-50">Dosya: <strong>{{ $originalFileName }}</strong> &bull; Toplam <strong>{{ $totalRows }}</strong> veri satırı bulundu</small>
                </div>
                <a href="{{ route('inventory.import') }}" class="btn btn-sm btn-outline-light">Farklı Dosya Seç</a>
            </div>
            <form method="POST" action="{{ route('inventory.import.execute') }}" class="card-body p-4">
                @csrf
                <input type="hidden" name="temp_file_name" value="{{ $tempFileName }}">
                <input type="hidden" name="original_file_name" value="{{ $originalFileName }}">
                <input type="hidden" name="import_target" value="{{ $importTarget }}">
                <input type="hidden" name="default_category_id" value="{{ $defaultCategoryId }}">

                <div class="alert alert-info border-0 small mb-4">
                    <i class="bi bi-lightbulb-fill me-1"></i>
                    Sistem Excel başlıklarınızı otomatik tanıdı. Lütfen her sütunun karşılık geleceği alanı kontrol edin ve <strong>"İçe Aktarmayı Başlat"</strong> butonuna tıklayın.
                </div>

                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle small">
                        <thead class="table-light">
                            <tr>
                                @foreach($headers as $colIdx => $headerName)
                                    <th style="min-width: 185px;">
                                        <div class="text-muted text-uppercase mb-1" style="font-size: 10.5px;">Excel Sütunu:</div>
                                        <div class="fw-bold text-dark mb-2">{{ $headerName ?: ('Sütun #' . ($colIdx + 1)) }}</div>
                                        <select name="column_mapping[{{ $colIdx }}]" class="form-select form-select-sm fw-bold border-primary">
                                            @php $detected = $autoMapping[$colIdx] ?? ('spec:' . $headerName); @endphp
                                            <option value="asset_tag" @selected($detected === 'asset_tag')>🏷️ Envanter / Demirbaş Kodu</option>
                                            <option value="serial_number" @selected($detected === 'serial_number')>🔢 Seri Numarası / IMEI</option>
                                            <option value="category" @selected($detected === 'category')>📂 Kategori / Tür</option>
                                            <option value="name" @selected($detected === 'name')>💻 Cihaz / Malzeme Adı</option>
                                            <option value="brand" @selected($detected === 'brand')>🏢 Marka</option>
                                            <option value="model" @selected($detected === 'model')>📦 Model</option>
                                            <option value="assigned_email" @selected($detected === 'assigned_email')>📧 Kurumsal E-Posta (Zimmet Eşleştirme)</option>
                                            <option value="assigned_person_name" @selected($detected === 'assigned_person_name')>👤 Zimmetli Personel Adı</option>
                                            <option value="department" @selected($detected === 'department')>🏛️ Departman / Birim</option>
                                            <option value="location" @selected($detected === 'location')>📍 Konum / Ofis</option>
                                            <option value="status" @selected($detected === 'status')>⚡ Durum (Zimmetli/Depoda/Arızalı)</option>
                                            <option value="ifs_item_code" @selected($detected === 'ifs_item_code')>🔗 IFS Malzeme Kodu</option>
                                            <option value="notes" @selected($detected === 'notes')>📝 Not / Açıklama</option>
                                            <option value="spec:{{ $headerName ?: ('Özellik ' . ($colIdx + 1)) }}" @selected(str_starts_with($detected, 'spec:'))>⚙️ Teknik Özellik: {{ $headerName ?: ('Sütun ' . ($colIdx + 1)) }}</option>
                                            <option value="ignore">🚫 Bu Sütunu Atla</option>
                                        </select>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sampleRows as $sRow)
                                <tr>
                                    @foreach($headers as $colIdx => $h)
                                        <td class="text-truncate" style="max-width: 220px;">{{ $sRow[$colIdx] ?? '' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small">İlk {{ count($sampleRows) }} satır önizleme olarak gösteriliyor. Toplam <strong>{{ $totalRows }}</strong> satır aktarılacak.</span>
                    <button type="submit" class="btn btn-success btn-lg fw-bold px-5 rounded-3 shadow-sm">
                        <i class="bi bi-cloud-arrow-up-fill me-2"></i>{{ $totalRows }} Satırı Şimdi İçe Aktar ve Zimmetleri Eşleştir
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
