@extends('layouts.app')

@section('title', 'Faaliyet & Hizmet Raporları | OpsDock')

@section('content')
<div class="container-fluid px-0">

    <!-- Üst Başlık ve Hızlı İndirme Eylemleri -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 fw-bold">
                    <i class="bi bi-file-earmark-bar-graph me-1"></i> RESMİ RAPORLAMA MODÜLÜ
                </span>
                <span class="text-muted small">|</span>
                <span class="text-muted small fw-semibold">{{ $periodLabel }} Dönemi</span>
            </div>
            <h1 class="h4 fw-bold text-dark mb-0">{{ $meta['title'] }}</h1>
            <p class="text-secondary small mb-0">{{ $meta['subtitle'] }}</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <!-- PDF İndir -->
            <a href="{{ route('reports.export-pdf', ['module' => $selectedModule, 'year' => $selectedYear, 'month' => $selectedMonth]) }}" 
               class="btn btn-danger fw-bold d-inline-flex align-items-center gap-2 shadow-sm px-3 py-2" style="font-size: 13px;">
                <i class="bi bi-file-earmark-pdf-fill fs-6"></i>
                <span>PDF Olarak İndir</span>
            </a>

            <!-- Word İndir -->
            <a href="{{ route('reports.export-word', ['module' => $selectedModule, 'year' => $selectedYear, 'month' => $selectedMonth]) }}" 
               class="btn btn-primary fw-bold d-inline-flex align-items-center gap-2 shadow-sm px-3 py-2" style="font-size: 13px;">
                <i class="bi bi-file-earmark-word-fill fs-6"></i>
                <span>Word (.doc) İndir</span>
            </a>

            <!-- Excel İndir -->
            <a href="{{ route('reports.export-excel', ['module' => $selectedModule, 'year' => $selectedYear, 'month' => $selectedMonth]) }}" 
               class="btn btn-success fw-bold d-inline-flex align-items-center gap-2 shadow-sm px-3 py-2" style="font-size: 13px;">
                <i class="bi bi-file-earmark-excel-fill fs-6"></i>
                <span>Excel (.xls) İndir</span>
            </a>
        </div>
    </div>

    <!-- Ana Çalışma Alanı (İki Sütun: Sol Parametreler, Sağ Canlı A4 Önizleme) -->
    <div class="row g-4">
        
        <!-- SOL SÜTUN: KONTROL FORMU -->
        <div class="col-lg-4 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden sticky-top" style="top: 85px;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-sliders text-primary"></i> Rapor Kapsamı & Filtre
                    </h6>
                </div>
                <div class="card-body p-3">
                    <form method="GET" action="{{ route('reports.index') }}" id="reportFilterForm">
                        
                        <!-- Departman Seçimi -->
                        <div class="mb-3">
                            <label class="form-label text-dark fw-bold small mb-1">
                                <i class="bi bi-building me-1 text-primary"></i> Departman / Modül
                            </label>
                            <select name="module" class="form-select form-select-sm fw-bold border-primary shadow-xs" onchange="document.getElementById('reportFilterForm').submit()">
                                @foreach($allowedModules as $modKey => $modLabel)
                                    <option value="{{ $modKey }}" {{ $selectedModule === $modKey ? 'selected' : '' }}>
                                        {{ $modLabel }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted" style="font-size: 11px;">
                                Seçtiğiniz departmana ait hizmet türleri ve biletler listelenir.
                            </div>
                        </div>

                        <!-- Dönem Seçimi (Ay ve Yıl) -->
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label text-dark fw-bold small mb-1">Dönem (Ay / Yıllık)</label>
                                <select name="month" class="form-select form-select-sm fw-semibold" onchange="document.getElementById('reportFilterForm').submit()">
                                    @php
                                        $monthsList = [
                                            0 => '📅 Tüm Yıl (Yıllık Rapor)',
                                            1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
                                            5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
                                            9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık'
                                        ];
                                    @endphp
                                    @foreach($monthsList as $mNum => $mName)
                                        <option value="{{ $mNum }}" {{ $selectedMonth === $mNum ? 'selected' : '' }}>
                                            {{ $mName }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-5">
                                <label class="form-label text-dark fw-bold small mb-1">Yıl</label>
                                <select name="year" class="form-select form-select-sm" onchange="document.getElementById('reportFilterForm').submit()">
                                    @for($y = now()->year; $y >= now()->year - 3; $y--)
                                        <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                    </form>

                    <!-- Bilgilendirme Notu -->
                    <div class="p-3 bg-light rounded-3 border mt-4">
                        <div class="d-flex align-items-center gap-2 mb-1.5 text-dark fw-bold" style="font-size: 12px;">
                            <i class="bi bi-pen text-primary"></i> 3'lü Resmi İmza Bloğu
                        </div>
                        <p class="text-secondary mb-0" style="font-size: 11px; line-height: 1.5;">
                            Raporun altında <strong>Raporu Hazırlayan</strong>, <strong>Kontrol Eden</strong> ve <strong>Onaylayan</strong> olmak üzere 3 adet resmi onay kutusu yer almaktadır. Çıktı alındığında tükenmez kalemle elle isim ve ıslak imza atılacak şekilde dizayn edilmiştir.
                        </p>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <a href="{{ route('reports.export-pdf', ['module' => $selectedModule, 'year' => $selectedYear, 'month' => $selectedMonth]) }}" class="btn btn-outline-danger btn-sm fw-bold">
                            <i class="bi bi-printer me-1"></i> Doğrudan Yazdır / PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- SAĞ SÜTUN: A4 CANLI ÖNİZLEME -->
        <div class="col-lg-8 col-xl-9">
            
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden bg-white p-4 p-md-5">
                
                <!-- A4 SAYFA İÇERİĞİ -->
                <div class="report-paper mx-auto w-100" style="max-width: 820px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; font-size: 12px; color: #1e293b;">

                    <!-- 1. RESMİ KURUMSAL ANTET -->
                    <div class="p-4 rounded-3 text-white d-flex align-items-center justify-content-between mb-4 shadow-sm" style="background-color: #0f2942;">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-white p-1 rounded shadow-sm d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <img src="{{ asset('assets/img/logo.svg') }}" alt="Logo" class="img-fluid" style="max-height: 42px;">
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-0.5">
                                    <span class="fw-bolder tracking-wider text-uppercase" style="font-size: 15px; letter-spacing: 0.5px;">OpsDock</span>
                                    <span class="badge bg-white bg-opacity-20 text-white border border-white border-opacity-25 text-uppercase fw-bold" style="font-size: 9px;">HİZMETE ÖZEL</span>
                                </div>
                                <h2 class="h6 fw-bold text-warning mb-0 text-uppercase tracking-wide" style="font-size: 13px;">{{ $meta['title'] }}</h2>
                                <div class="text-white-50" style="font-size: 11px;">{{ $meta['subtitle'] }}</div>
                            </div>
                        </div>

                        <div class="text-end bg-black bg-opacity-25 px-3 py-2 rounded-3 border border-white border-opacity-10" style="font-size: 10.5px;">
                            <div><span class="text-white-50">Rapor No:</span> <strong class="text-warning font-monospace">{{ $meta['reportNo'] }}</strong></div>
                            <div><span class="text-white-50">Dönem:</span> <strong class="text-white">{{ $periodLabel }}</strong></div>
                            <div><span class="text-white-50">Rapor Tarihi:</span> <strong class="text-white">{{ $reportDate }}</strong></div>
                        </div>
                    </div>

                    <!-- 2. EXECUTIVE KPI KARTLARI -->
                    <div class="row g-2 mb-4 text-center">
                        <div class="col-3">
                            <div class="p-2.5 rounded-3 border bg-light">
                                <div class="text-muted fw-bold text-uppercase" style="font-size: 10px;">TOPLAM TALEP</div>
                                <div class="h4 fw-black text-dark my-1">{{ $totalCount }} <span class="small text-muted fw-normal" style="font-size: 11px;">Adet</span></div>
                                <div class="text-secondary" style="font-size: 9.5px;">Dönem içi açılan</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-2.5 rounded-3 border bg-success bg-opacity-10 border-success border-opacity-25">
                                <div class="text-success fw-bold text-uppercase" style="font-size: 10px;">ÇÖZÜLEN / KAPALI</div>
                                <div class="h4 fw-black text-success my-1">{{ $solvedCount }} <span class="small text-success fw-normal" style="font-size: 11px;">Adet</span></div>
                                <div class="text-success" style="font-size: 9.5px;">Tamamlanan biletler</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-2.5 rounded-3 border bg-primary bg-opacity-10 border-primary border-opacity-25">
                                <div class="text-primary fw-bold text-uppercase" style="font-size: 10px;">AKTİF İŞLEMDE</div>
                                <div class="h4 fw-black text-primary my-1">{{ $activeCount }} <span class="small text-primary fw-normal" style="font-size: 11px;">Adet</span></div>
                                <div class="text-primary" style="font-size: 9.5px;">Süreç devam eden</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="p-2.5 rounded-3 border bg-warning bg-opacity-10 border-warning border-opacity-25">
                                <div class="text-warning-emphasis fw-bold text-uppercase" style="font-size: 10px;">ÇÖZÜM BAŞARISI</div>
                                <div class="h4 fw-black text-warning-emphasis my-1">%{{ $successRate }}</div>
                                <div class="text-warning-emphasis" style="font-size: 9.5px;">Hedef: %85+</div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. HİZMET TÜRLERİ & TALEP DAĞILIMI TABLOSU -->
                    <div class="card border rounded-3 overflow-hidden mb-4 shadow-xs">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark text-uppercase d-flex align-items-center gap-1.5" style="font-size: 11px;">
                                <i class="bi bi-grid-3x3 text-primary"></i> HİZMET TÜRLERİ & TALEP DAĞILIMI ANALİZİ
                            </span>
                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 10px;">{{ count($categories) }} Hizmet Kalemi</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 11px;">
                                <thead class="table-light text-secondary text-uppercase" style="font-size: 10px;">
                                    <tr>
                                        <th class="ps-3 py-2">Hizmet Türü (Kategori)</th>
                                        <th class="text-end py-2">Talep Adedi</th>
                                        <th class="text-end py-2">Pay (%)</th>
                                        <th class="pe-3 py-2" style="width: 140px;">Dağılım</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($categories as $cat)
                                    <tr>
                                        <td class="ps-3 py-2 fw-semibold text-dark">{{ $cat['name'] }}</td>
                                        <td class="text-end py-2 fw-bold text-primary">{{ $cat['count'] }} Adet</td>
                                        <td class="text-end py-2 fw-bold text-dark">%{{ $cat['percentage'] }}</td>
                                        <td class="pe-3 py-2">
                                            <div class="progress" style="height: 6px;">
                                                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $cat['percentage'] }}%;"></div>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-muted">Bu dönemde kayıtlı talep bulunamadı.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 4. SON İŞLEM GÖREN TALEPLER DÖKÜMÜ -->
                    <div class="card border rounded-3 overflow-hidden mb-4 shadow-xs">
                        <div class="card-header bg-light py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark text-uppercase d-flex align-items-center gap-1.5" style="font-size: 11px;">
                                <i class="bi bi-list-check text-primary"></i> DÖNEM İÇİ İŞLEM GÖREN TALEPLER DÖKÜMÜ
                            </span>
                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 10px;">Son {{ $recentTickets->count() }} Kayıt</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 11px;">
                                <thead class="table-light text-secondary text-uppercase" style="font-size: 10px;">
                                    <tr>
                                        <th class="ps-3 py-2">Bilet No</th>
                                        <th class="py-2">Hizmet Türü</th>
                                        <th class="py-2">Talep Başlığı</th>
                                        <th class="py-2">Talep Eden</th>
                                        <th class="py-2">Durum</th>
                                        <th class="pe-3 py-2 text-end">Tarih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentTickets as $ticket)
                                    <tr>
                                        <td class="ps-3 py-2 font-monospace fw-bold text-primary">{{ $ticket->ticket_no }}</td>
                                        <td class="py-2"><span class="badge bg-light text-dark border">{{ $ticket->category ?: '-' }}</span></td>
                                        <td class="py-2 fw-medium text-dark">{{ Str::limit($ticket->subject, 36) }}</td>
                                        <td class="py-2 text-secondary">{{ $ticket->requester?->full_name ?? 'Bilinmiyor' }}</td>
                                        <td class="py-2">
                                            @if(in_array($ticket->status, ['solved', 'closed']))
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">Çözüldü</span>
                                            @elseif(in_array($ticket->status, ['cancelled', 'rejected']))
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">İptal</span>
                                            @else
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">İşlemde</span>
                                            @endif
                                        </td>
                                        <td class="pe-3 py-2 text-end text-muted">{{ $ticket->created_at ? $ticket->created_at->format('d.m.Y') : '-' }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-3 text-muted">Kayıtlı bilet bulunamadı.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 5. RESMİ 3'LÜ ONAY MATRİSİ (TAMAMEN ELLE İMZA / ISLAK İMZA İÇİN BOŞ) -->
                    <div class="pt-4 border-top border-2 mt-4">
                        <div class="row g-3 text-start">
                            
                            <!-- 1. Sütun: RAPORU HAZIRLAYAN -->
                            <div class="col-4">
                                <div class="p-3 border rounded-3 bg-white d-flex flex-col justify-content-between" style="min-height: 125px;">
                                    <div>
                                        <div class="fw-bold text-dark text-uppercase border-bottom pb-1 mb-2 text-center" style="font-size: 10.5px;">
                                            RAPORU HAZIRLAYAN
                                        </div>
                                        <div class="text-muted" style="font-size: 10px; line-height: 1.8;">
                                            <div>Adı Soyadı: <span class="text-secondary opacity-50">........................................</span></div>
                                            <div>Unvanı: <span class="text-secondary opacity-50">............................................</span></div>
                                        </div>
                                    </div>
                                    <div class="pt-2 border-top border-dashed d-flex justify-content-between align-items-center text-muted" style="font-size: 9px;">
                                        <span>Tarih: ..... / ..... / {{ $selectedYear }}</span>
                                        <span class="fst-italic fw-bold">İmza</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Sütun: KONTROL EDEN -->
                            <div class="col-4">
                                <div class="p-3 border rounded-3 bg-white d-flex flex-col justify-content-between" style="min-height: 125px;">
                                    <div>
                                        <div class="fw-bold text-dark text-uppercase border-bottom pb-1 mb-2 text-center" style="font-size: 10.5px;">
                                            KONTROL EDEN
                                        </div>
                                        <div class="text-muted" style="font-size: 10px; line-height: 1.8;">
                                            <div>Adı Soyadı: <span class="text-secondary opacity-50">........................................</span></div>
                                            <div>Unvanı: <span class="text-secondary opacity-50">............................................</span></div>
                                        </div>
                                    </div>
                                    <div class="pt-2 border-top border-dashed d-flex justify-content-between align-items-center text-muted" style="font-size: 9px;">
                                        <span>Tarih: ..... / ..... / {{ $selectedYear }}</span>
                                        <span class="fst-italic fw-bold">İmza</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Sütun: ONAYLAYAN -->
                            <div class="col-4">
                                <div class="p-3 border rounded-3 bg-white d-flex flex-col justify-content-between" style="min-height: 125px;">
                                    <div>
                                        <div class="fw-bold text-dark text-uppercase border-bottom pb-1 mb-2 text-center" style="font-size: 10.5px;">
                                            ONAYLAYAN
                                        </div>
                                        <div class="text-muted" style="font-size: 10px; line-height: 1.8;">
                                            <div>Adı Soyadı: <span class="text-secondary opacity-50">........................................</span></div>
                                            <div>Unvanı: <span class="text-secondary opacity-50">............................................</span></div>
                                        </div>
                                    </div>
                                    <div class="pt-2 border-top border-dashed d-flex justify-content-between align-items-center text-muted" style="font-size: 9px;">
                                        <span>Tarih: ..... / ..... / {{ $selectedYear }}</span>
                                        <span class="fst-italic fw-bold">Mühür / İmza</span>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Alt Bilgi Notu -->
                        <div class="d-flex justify-content-between align-items-center text-muted pt-2 border-top mt-3" style="font-size: 9px;">
                            <span>Bu rapor OpsDock Hizmet Masası (OpsDock Enterprise) sistemi tarafından otomatik olarak üretilmiştir.</span>
                            <span>Sayfa 1 / 1 • Doğrulama Kodu: {{ $meta['reportNo'] }}</span>
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>

</div>
@endsection
