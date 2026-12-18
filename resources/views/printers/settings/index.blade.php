@extends('layouts.app')
@section('title', 'Yazıcı Sayaç Takip Ayarları')

@section('content')
<div class="container-fluid py-2">
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill fs-5 text-success"></i>
            <div class="fw-semibold">{{ session('success') }}</div>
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
                    SİSTEM AYARLARI
                </span>
            </div>
            <h2 class="fw-black text-dark mb-1 tracking-tight" style="font-size: 1.65rem;">Sayaç Takip & Otomasyon Ayarları</h2>
            <p class="text-secondary small mb-0">Aylık kesim günü, SNMP anket zamanlaması, yeniden deneme kuralları ve rapor alıcıları.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom p-3">
                    <h6 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                        <i class="bi bi-sliders text-primary"></i>
                        <span>Sayaç Kesim & SNMP Zamanlama Parametreleri</span>
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('printers.settings.update') }}">
                        @csrf
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Aylık Sayaç Kesim Günü *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-calendar-event"></i></span>
                                    <input type="number" name="cut_day" class="form-control" min="1" max="31" value="{{ $settings['cut_day'] }}" required>
                                    <span class="input-group-text bg-light">. Günü</span>
                                </div>
                                <small class="text-muted">Varsayılan: Her ayın <strong>{{ $settings['cut_day'] }}</strong>'i. Değerler bu tarihe kaydedilir.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Otomatik SNMP Okuma Saati *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-clock"></i></span>
                                    <input type="text" name="poll_time" class="form-control" value="{{ $settings['poll_time'] }}" placeholder="23:55" required>
                                </div>
                                <small class="text-muted">Kesim günü makinelerin taranacağı saat (Örn: <strong>23:55</strong>).</small>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Yeniden Deneme Süresi (Gün) *</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-arrow-repeat"></i></span>
                                    <input type="number" name="retry_days" class="form-control" min="1" max="10" value="{{ $settings['retry_days'] }}" required>
                                    <span class="input-group-text bg-light">Gün</span>
                                </div>
                                <small class="text-muted">Kesim gününde kapalı olan cihazlar saatlik tekrar denenir; bu süre sonunda eksik kuyruğuna düşer.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Otomatik SNMP Görevi</label>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" name="enable_auto_poll" value="1" id="autoPollSwitch" {{ $settings['enable_auto_poll'] == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="autoPollSwitch">Kesim gününde otomatik SNMP okumasını çalıştır</label>
                                </div>
                            </div>
                        </div>

                        <div class="border-top pt-3 mb-4">
                            <h6 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                                <i class="bi bi-envelope-at text-success"></i>
                                <span>Aylık Rapor E-Posta Gönderim Ayarları</span>
                            </h6>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Raporun Gönderileceği Gün *</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-calendar-check"></i></span>
                                        <input type="number" name="mail_report_day" class="form-control" min="1" max="31" value="{{ $settings['mail_report_day'] }}" required>
                                        <span class="input-group-text bg-light">. Günü</span>
                                    </div>
                                    <small class="text-muted">Örn: Kesim gününün ertesi günü (Ayın <strong>24</strong>'ü).</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Gönderim Saati *</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-alarm"></i></span>
                                        <input type="text" name="mail_report_time" class="form-control" value="{{ $settings['mail_report_time'] }}" placeholder="09:00" required>
                                    </div>
                                    <small class="text-muted">Sabah mesai başlangıcı için önerilen: <strong>09:00</strong>.</small>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Rapor Alıcı E-Postaları</label>
                                <textarea name="report_recipients" class="form-control font-monospace" rows="2" placeholder="muhasebe@example.com, it@example.com">{{ $settings['report_recipients'] }}</textarea>
                                <small class="text-muted">Aylık sayaç özet Excel raporunun otomatik iletileceği adresler (virgülle ayırınız).</small>
                            </div>

                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="enable_monthly_report_mail" value="1" id="mailSwitch" {{ $settings['enable_monthly_report_mail'] == '1' ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="mailSwitch">Belirlenen gün ve saatte otomatik e-posta gönderimini etkinleştir</label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary fw-bold px-4 py-2">
                                <i class="bi bi-check2-circle me-1"></i> Ayarları Kaydet
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-light">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Hesaplama Kuralları</h6>
                <ul class="list-unstyled small text-secondary mb-0 d-flex flex-column gap-2.5">
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-check2 text-success mt-0.5"></i>
                        <span>Aylık kopya sayısı veritabanında saklanmaz; SQL <code>LAG()</code> ile bir önceki okumadan dinamik hesaplanır.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-check2 text-success mt-0.5"></i>
                        <span>Aradaki ay okunmamışsa fark bir sonraki okumaya yansıtılır ve "eksik okuma içerir" uyarısı verilir.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-check2 text-success mt-0.5"></i>
                        <span>Sayaç geriye düşerse raporlardan hariç tutulur, hata kuyruğuna aktarılır.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-check2 text-success mt-0.5"></i>
                        <span>Aynı dönemde ikinci okuma eskisi silinmeden otomatik ezilmez.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
