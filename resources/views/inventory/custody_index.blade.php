@extends('layouts.app')
@section('title', 'Genel Zimmet Listesi (BT & IFS)')

@section('content')
<div class="container-fluid py-2">
    @if(session('status'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>{{ session('status') }}</div>
        </div>
    @endif

    <!-- Üst Başlık ve Butonlar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="text-uppercase fw-bold small text-primary" style="letter-spacing: 0.8px;">
                OpsDock &bull; MERKEZİ ZİMMET KONTROL MERKEZİ
            </div>
            <h3 class="fw-black mb-0 text-dark">Genel Zimmet Listesi (BT Envanter & IFS ERP)</h3>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('inventory.ifs.live-sync') }}" class="d-inline">
                @csrf
                <input type="hidden" name="type" value="custody">
                <button type="submit" class="btn btn-outline-primary fw-bold rounded-3 shadow-sm" style="color: #6b21a8; border-color: #c084fc; background: #faf5ff;" title="IFS ERP üzerindeki güncel zimmet kayıtlarını canlı çek ve eşitle">
                    <i class="bi bi-arrow-repeat me-1"></i>IFS'ten Güncelle
                </button>
            </form>
            <form method="POST" action="{{ route('inventory.reconcile-emails') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-secondary fw-bold rounded-3 shadow-sm" title="Bekleyen zimmetleri e-posta adresleri üzerinden kullanıcılarla eşleştir">
                    <i class="bi bi-envelope-check me-1"></i>E-Postaları Eşleştir
                </button>
            </form>
            <a href="{{ route('inventory.export') }}" class="btn btn-success fw-bold rounded-3 shadow-sm">
                <i class="bi bi-file-earmark-excel me-1"></i>Excel'e İndir
            </a>
        </div>
    </div>

    <!-- Özet İstatistik Kartları -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3.5 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Zimmetli Personel</div>
                        <div class="fs-2 fw-black text-dark">{{ $summaryStats['people_with_assets'] }}</div>
                        <small class="text-muted">Aktif zimmeti bulunan çalışan</small>
                    </div>
                    <div class="rounded-4 d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 50px; height: 50px;">
                        <i class="bi bi-people-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3.5 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">BT Donanım Zimmeti</div>
                        <div class="fs-2 fw-black text-success">{{ $summaryStats['total_it_assigned'] }}</div>
                        <small class="text-success fw-semibold">OpsDock BT Envanteri</small>
                    </div>
                    <div class="rounded-4 d-flex align-items-center justify-content-center bg-success-subtle text-success" style="width: 50px; height: 50px;">
                        <i class="bi bi-laptop fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3.5 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">IFS ERP Zimmeti</div>
                        <div class="fs-2 fw-black" style="color: #7c3aed;">{{ $summaryStats['total_ifs_active'] }}</div>
                        <small class="text-muted">IFS'ten senkronize kayıt</small>
                    </div>
                    <div class="rounded-4 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: rgba(124,58,237,0.12); color: #7c3aed;">
                        <i class="bi bi-database-check fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3.5 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-bold text-uppercase">Eşleşme Bekleyen</div>
                        <div class="fs-2 fw-black {{ $summaryStats['unmatched_emails'] > 0 ? 'text-warning' : 'text-secondary' }}">{{ $summaryStats['unmatched_emails'] }}</div>
                        <small class="text-muted">AD hesabı bulunamayan kayıt</small>
                    </div>
                    <div class="rounded-4 d-flex align-items-center justify-content-center bg-warning-subtle text-warning" style="width: 50px; height: 50px;">
                        <i class="bi bi-envelope-exclamation fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Arama ve Sekme Seçici -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('custody.index') }}" class="row g-2 align-items-center">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" value="{{ $search }}" class="form-control border-start-0" placeholder="Personel Adı, E-Posta (ad.soyad@...), Seri No, Cihaz veya IFS Kodu ara...">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="department_id" class="form-select" onchange="this.form.submit()">
                        <option value="">Tüm Departmanlar</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected($deptId == $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-dark fw-bold w-100">Listeyi Filtrele</button>
                    @if($search !== '' || $deptId)
                        <a href="{{ route('custody.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>

            <!-- Sekmeler -->
            <ul class="nav nav-pills gap-2 mt-3 pt-2 border-top">
                <li class="nav-item">
                    <a class="nav-link fw-bold {{ $tab === 'all' || $tab === 'people' ? 'active' : 'bg-light text-dark' }}" href="{{ route('custody.index', ['tab' => 'people', 'search' => $search, 'department_id' => $deptId]) }}">
                        <i class="bi bi-people me-1"></i>Personel Bazlı Zimmet Özeti ({{ $peopleWithCustody->total() }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold {{ $tab === 'it_assets' ? 'active' : 'bg-light text-dark' }}" href="{{ route('custody.index', ['tab' => 'it_assets', 'search' => $search, 'department_id' => $deptId]) }}">
                        <i class="bi bi-laptop me-1"></i>BT Donanım Zimmet Listesi ({{ $itCustodyAssets->total() }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold {{ $tab === 'ifs_items' ? 'active' : 'bg-light text-dark' }}" href="{{ route('custody.index', ['tab' => 'ifs_items', 'search' => $search, 'department_id' => $deptId]) }}">
                        <i class="bi bi-database-check me-1"></i>IFS ERP Zimmet Listesi ({{ $ifsCustodyItems->total() }})
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold {{ $tab === 'offboarding' ? 'active' : ($offboardingCount > 0 ? 'bg-danger text-white' : 'bg-light text-dark') }}" href="{{ route('custody.index', ['tab' => 'offboarding', 'search' => $search, 'department_id' => $deptId]) }}">
                        <i class="bi bi-shield-exclamation me-1"></i>İlişik Kesme & İade Takibi
                        <span class="badge {{ $offboardingCount > 0 ? 'bg-white text-danger' : 'bg-secondary text-white' }} ms-1">{{ $offboardingCount }}</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- SEKME 1: PERSONEL BAZLI ZİMMET LİSTESİ -->
    @if($tab === 'all' || $tab === 'people')
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="fw-bold mb-0"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Personel Bazlı Birleşik Zimmet Tablosu (E-Posta Eşleşmeli)</h6>
        </div>
        <div class="card-body p-0">
            @if($peopleWithCustody->isEmpty())
                <div class="text-center py-5 text-muted">Kriterlere uygun zimmetli personel bulunamadı.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase small text-muted">
                            <tr>
                                <th class="ps-4">Personel & Kurumsal E-Posta</th>
                                <th>Departman / Unvan</th>
                                <th class="text-center">BT Envanter Zimmeti</th>
                                <th class="text-center">IFS ERP Zimmeti</th>
                                <th class="text-center">Toplam Zimmet</th>
                                <th class="text-end pe-4">İşlem & Tutanak</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($peopleWithCustody as $person)
                                <tr>
                                    <td class="ps-4">
                                        <a href="{{ route('custody.user', $person) }}" class="fw-bold text-dark text-decoration-none d-block">{{ $person->full_name }}</a>
                                        <small class="text-muted"><i class="bi bi-envelope me-1"></i>{{ $person->email ?: $person->username }}</small>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark">{{ $person->department?->name ?? '—' }}</div>
                                        <small class="text-muted">{{ $person->title }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1.5 fw-bold">
                                            {{ $person->it_custody_count }} Cihaz
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge px-2.5 py-1.5 fw-bold" style="background: rgba(124,58,237,0.12); color: #7c3aed;">
                                            {{ $person->ifs_custody_count }} IFS Kalemi
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-black text-dark fs-6">{{ $person->unique_custody_count ?? $person->it_custody_count }}</span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('custody.user', $person) }}" class="btn btn-outline-primary fw-bold">
                                                <i class="bi bi-folder2-open me-1"></i>Zimmet Dosyası
                                            </a>
                                            <a href="{{ route('custody.user.print', $person) }}" target="_blank" class="btn btn-outline-dark" title="Zimmet Tutanağı Yazdır">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($peopleWithCustody->hasPages())
                    <div class="card-footer bg-white py-3 px-4">{{ $peopleWithCustody->links() }}</div>
                @endif
            @endif
        </div>
    </div>
    @endif

    <!-- SEKME 2: BT DONANIM ZİMMET LİSTESİ -->
    @if($tab === 'it_assets')
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="fw-bold mb-0"><i class="bi bi-laptop me-2 text-success"></i>Aktif BT Envanter Zimmetleri</h6>
        </div>
        <div class="card-body p-0">
            @if($itCustodyAssets->isEmpty())
                <div class="text-center py-5 text-muted">Aktif BT donanım zimmeti bulunamadı.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase small text-muted">
                            <tr>
                                <th class="ps-4">Zimmetli Kişi & E-Posta</th>
                                <th>Departman</th>
                                <th>Envanter Kodu & Cihaz</th>
                                <th>Seri No</th>
                                <th>Zimmet Tarihi</th>
                                <th class="text-end pe-4">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($itCustodyAssets as $asset)
                                <tr>
                                    <td class="ps-4">
                                        @if($asset->assignedUser)
                                            <a href="{{ route('custody.user', $asset->assignedUser) }}" class="fw-bold text-primary text-decoration-none d-block">{{ $asset->assignedUser->full_name }}</a>
                                            <small class="text-muted">{{ $asset->assignedUser->email }}</small>
                                        @else
                                            <div class="fw-bold text-dark">{{ $asset->holder_display_name }}</div>
                                            <small class="text-warning fw-semibold">{{ $asset->assigned_email ?: 'E-posta eşleşmedi' }}</small>
                                        @endif
                                    </td>
                                    <td class="small">{{ $asset->assignedUser?->department?->name ?? ($asset->department?->name ?? '—') }}</td>
                                    <td>
                                        <a href="{{ route('inventory.show', $asset) }}" class="fw-bold text-dark text-decoration-none d-block">{{ $asset->asset_tag }} — {{ $asset->name }}</a>
                                        <small class="text-muted">{{ $asset->category?->name }}</small>
                                    </td>
                                    <td><code>{{ $asset->serial_number ?: '—' }}</code></td>
                                    <td class="small">{{ $asset->assigned_at?->format('d.m.Y') ?? '—' }}</td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('inventory.show', $asset) }}" class="btn btn-sm btn-outline-secondary">Cihaz Kartı</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($itCustodyAssets->hasPages())
                    <div class="card-footer bg-white py-3 px-4">{{ $itCustodyAssets->links() }}</div>
                @endif
            @endif
        </div>
    </div>
    @endif

    <!-- SEKME 3: IFS ERP ZİMMET LİSTESİ -->
    @if($tab === 'ifs_items')
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <h6 class="fw-bold mb-0"><i class="bi bi-database-check me-2" style="color: #7c3aed;"></i>IFS ERP'den Gelen Zimmet Kayıtları</h6>
        </div>
        <div class="card-body p-0">
            @if($ifsCustodyItems->isEmpty())
                <div class="text-center py-5 text-muted">
                    <p class="mb-0">Henüz IFS ERP zimmet kaydı bulunmuyor.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase small text-muted">
                            <tr>
                                <th class="ps-4">Zimmet No</th>
                                <th>Kişi & Kişi Adı (Eşleşme)</th>
                                <th>Ekipman Kodu & Ekipman Adı</th>
                                <th>Teslim Eden / Onaylayan</th>
                                <th>Teslim Tarihi & Statü</th>
                                <th>Not (Seri / IMEI / Açıklama)</th>
                                <th class="text-end pe-4">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ifsCustodyItems as $ifs)
                                <tr>
                                    <td class="ps-4 fw-black text-dark">{{ $ifs->zimmet_no ?: '—' }}</td>
                                    <td>
                                        @if($ifs->matchedUser)
                                            <a href="{{ route('custody.user', $ifs->matchedUser) }}" class="fw-bold text-primary text-decoration-none d-block">
                                                <i class="bi bi-check-circle-fill text-success me-1"></i>{{ $ifs->ifs_person_id ? $ifs->ifs_person_id . ' — ' : '' }}{{ $ifs->matchedUser->full_name }}
                                            </a>
                                            <small class="text-muted">{{ $ifs->matchedUser->email }}</small>
                                        @else
                                            <div class="fw-bold text-dark">{{ $ifs->ifs_person_id ? $ifs->ifs_person_id . ' — ' : '' }}{{ $ifs->employee_name ?: 'Bilinmeyen' }}</div>
                                            <small class="text-warning fw-semibold"><i class="bi bi-exclamation-circle me-1"></i>{{ $ifs->email ?: 'AD Eşleşmesi Bekliyor' }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border me-1">{{ $ifs->item_code ?: 'IFS' }}</span>
                                        <strong class="text-dark">{{ $ifs->item_name }}</strong>
                                        @if($ifs->taseron_adi)
                                            <div class="small text-muted">{{ $ifs->taseron }} &bull; {{ $ifs->taseron_adi }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark">{{ $ifs->teslim_eden ? $ifs->teslim_eden . ' — ' : '' }}{{ $ifs->teslim_eden_adi ?: '—' }}</div>
                                        @if($ifs->onaylayan_adi)
                                            <small class="text-muted">Onay: {{ $ifs->onaylayan_adi }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="small fw-semibold">{{ $ifs->assigned_date?->format('d.m.Y') ?? '—' }}</div>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $ifs->statu_text ?: 'Zimmet Verildi' }}</span>
                                    </td>
                                    <td style="max-width: 260px;">
                                        <small class="text-dark fw-medium">{{ $ifs->notes ?: ($ifs->serial_no ?: '—') }}</small>
                                    </td>
                                    <td class="text-end pe-4">
                                        @if($ifs->matchedUser)
                                            <a href="{{ route('custody.user', $ifs->matchedUser) }}" class="btn btn-sm btn-outline-primary">Personel Dosyası</a>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">AD Eşleşmesi Bekliyor</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($ifsCustodyItems->hasPages())
                    <div class="card-footer bg-white py-3 px-4">{{ $ifsCustodyItems->links() }}</div>
                @endif
            @endif
        </div>
    </div>
    @endif

    <!-- SEKME 4: İLİŞİK KESME & PASİF PERSONEL ZİMMET KONTROLÜ -->
    @if($tab === 'offboarding')
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <div>
                <h6 class="fw-bold mb-0 text-danger"><i class="bi bi-shield-exclamation me-2"></i>İşten Ayrılan / Pasif Personel Zimmet Güvenlik Takibi (Offboarding)</h6>
                <small class="text-muted">Şirketten veya IFS sisteminden ayrılmış olup üzerinde iade edilmemiş zimmetli BT donanımı bulunan çalışanlar.</small>
            </div>
            <span class="badge {{ $offboardingCount > 0 ? 'bg-danger text-white' : 'bg-success text-white' }} px-3 py-2 fs-6">
                {{ $offboardingCount }} Riskli Kayıt
            </span>
        </div>
        <div class="card-body p-0">
            @if($offboardingUsers->isEmpty())
                <div class="text-center py-5">
                    <div class="rounded-circle bg-success-subtle text-success d-inline-flex p-3 mb-3">
                        <i class="bi bi-shield-check fs-1"></i>
                    </div>
                    <h5 class="fw-bold text-dark">Tüm Ayrılan Personel Zimmetleri Eksiksiz İade Alınmış!</h5>
                    <p class="text-muted small mb-0">Şu anda işten ayrılmış (pasif) olup üzerinde teslim edilmemiş zimmet bulunan hiçbir personel bulunmuyor.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-uppercase text-muted">
                            <tr>
                                <th class="ps-4">Personel / Sicil</th>
                                <th>Departman</th>
                                <th>Durum</th>
                                <th>BT Zimmetleri</th>
                                <th>IFS Zimmetleri</th>
                                <th class="text-end pe-4">Aksiyon</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($offboardingUsers as $u)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">{{ $u->full_name }}</div>
                                        <div class="small text-muted font-monospace">Sicil: {{ $u->employee_no ?: ($u->ifs_person_id ?: '-') }} &bull; {{ $u->email }}</div>
                                    </td>
                                    <td>{{ $u->department?->name ?: '-' }}</td>
                                    <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Pasif / Ayrılmış</span></td>
                                    <td>
                                        <span class="badge bg-primary px-2.5 py-1">{{ $u->assignedAssets->count() }} BT Donanımı</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-purple px-2.5 py-1" style="background-color: #7c3aed; color: #fff;">{{ $u->ifsCustodyItems->count() }} IFS Kaydı</span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('custody.user', $u) }}" class="btn btn-sm btn-outline-danger fw-bold">
                                            <i class="bi bi-eye me-1"></i>Zimmetleri İncele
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
    @endif
</div>
@endsection
