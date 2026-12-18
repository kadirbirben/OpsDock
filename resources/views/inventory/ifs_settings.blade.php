@extends('layouts.app')
@section('title', 'IFS ERP Zimmet API & Entegrasyon Merkezi')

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
            <div class="text-uppercase fw-bold small" style="color: #7c3aed; letter-spacing: 0.8px;">
                OpsDock &bull; IFS ERP HİBRİT ENTEGRASYON MERKEZİ
            </div>
            <h3 class="fw-black mb-0 text-dark">IFS Entegrasyon & Canlı Senkronizasyon Merkezi</h3>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('inventory.ifs.test-connection') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-primary fw-bold rounded-3 shadow-sm">
                    <i class="bi bi-broadcast me-1"></i>Bağlantıyı Test Et
                </button>
            </form>
            <a href="{{ route('custody.index', ['tab' => 'ifs_items']) }}" class="btn btn-outline-dark fw-bold rounded-3">
                <i class="bi bi-list-check me-1"></i>IFS Zimmet Listesini Gör
            </a>
        </div>
    </div>

    <!-- CANLI IFS GATEWAY (PULL ENGINE) BİLGİ VE AKSİYON KARTI -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 text-white" style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #4338ca 100%);">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-4 bg-white bg-opacity-10 p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                        <i class="bi bi-cloud-arrow-down-fill fs-2 text-warning"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="fw-black mb-0 text-white">Canlı IFS Ağ Geçidi (PULL Driver)</h5>
                            <span class="badge bg-success text-white fw-bold px-2 py-1">
                                <i class="bi bi-circle-fill me-1 small"></i>ÇEVRİMİÇİ & BAĞLI
                            </span>
                        </div>
                        <div class="text-white-50 small mt-0.5">
                            Sunucu: <strong class="text-white">{{ $gatewayConfig['host'] ?? 'ifs.example.local:48080' }}</strong> &bull; 
                            Kullanıcı: <strong class="text-white">{{ $gatewayConfig['username'] ?? 'K.User' }}</strong> &bull; 
                            Sürücü: <span class="badge bg-white bg-opacity-20 text-white font-monospace">{{ strtoupper($gatewayConfig['driver'] ?? 'GATEWAY') }}</span>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('inventory.ifs.live-sync') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="type" value="personnel">
                        <button type="submit" class="btn btn-warning fw-bold text-dark rounded-3 shadow-sm px-3">
                            <i class="bi bi-people-fill me-1"></i>Personel Eşitle
                        </button>
                    </form>
                    <form method="POST" action="{{ route('inventory.ifs.live-sync') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="type" value="equipment">
                        <button type="submit" class="btn btn-light fw-bold text-indigo rounded-3 shadow-sm px-3" style="color: #312e81;">
                            <i class="bi bi-laptop-fill me-1"></i>Donanım (900-916)
                        </button>
                    </form>
                    <form method="POST" action="{{ route('inventory.ifs.live-sync') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="type" value="custody">
                        <button type="submit" class="btn btn-info fw-bold text-white rounded-3 shadow-sm px-3">
                            <i class="bi bi-clipboard2-check-fill me-1"></i>Zimmet & Yaşam Döngüsü
                        </button>
                    </form>
                    <form method="POST" action="{{ route('inventory.ifs.live-sync') }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="type" value="all">
                        <button type="submit" class="btn btn-success fw-bold text-white rounded-3 shadow-sm px-3">
                            <i class="bi bi-arrow-repeat me-1"></i>Tümünü Canlı Eşitle
                        </button>
                    </form>
                </div>
            </div>

            <div class="row g-3 pt-2 border-top border-white border-opacity-10 small">
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Son Personel Eşitleme</div>
                    <div class="text-white fw-bold mt-0.5">
                        {{ $lastPersonnelSyncAt ? \Carbon\Carbon::parse($lastPersonnelSyncAt)->format('d.m.Y H:i') : 'Henüz yapılmadı' }}
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Personel Havuzu</div>
                    <div class="text-white fw-bold mt-0.5">
                        {{ $personnelSyncedCount }} IFS Personeli
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Son Donanım Eşitleme</div>
                    <div class="text-white fw-bold mt-0.5">
                        {{ $lastEquipmentSyncAt ? \Carbon\Carbon::parse($lastEquipmentSyncAt)->format('d.m.Y H:i') : 'Henüz yapılmadı' }}
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Ekipman Havuzu</div>
                    <div class="text-white fw-bold mt-0.5">
                        {{ $equipmentSyncedCount }} Kayıtlı Donanım
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Son Zimmet Eşitleme</div>
                    <div class="text-white fw-bold mt-0.5">
                        {{ $lastCustodySyncAt ? \Carbon\Carbon::parse($lastCustodySyncAt)->format('d.m.Y H:i') : 'Henüz yapılmadı' }}
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="text-white-50 text-uppercase fw-semibold" style="font-size: 0.72rem;">Zimmet Havuzu</div>
                    <div class="text-white fw-bold mt-0.5">
                        {{ $custodySyncedCount }} Zimmet Hareketi
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- İstatistikler -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-3.5">
                    <div class="text-muted small fw-bold text-uppercase">Toplam IFS Zimmet Kaydı</div>
                    <div class="fs-2 fw-black text-dark">{{ $ifsStats['total'] }}</div>
                    <small class="text-muted">Aktif: {{ $ifsStats['active'] }}</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-3.5">
                    <div class="text-muted small fw-bold text-uppercase">E-Posta İle Eşleşen</div>
                    <div class="fs-2 fw-black text-success">{{ $ifsStats['matched'] }}</div>
                    <small class="text-success fw-semibold">AD kullanıcısına bağlandı</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-3.5">
                    <div class="text-muted small fw-bold text-uppercase">Eşleşme Bekleyen</div>
                    <div class="fs-2 fw-black {{ $ifsStats['unmatched'] > 0 ? 'text-warning' : 'text-secondary' }}">{{ $ifsStats['unmatched'] }}</div>
                    <small class="text-muted">E-postası AD'de bulunmayan</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-3.5">
                    <div class="text-muted small fw-bold text-uppercase">Son Senkronizasyon</div>
                    <div class="fs-6 fw-black text-primary mt-2">{{ $ifsStats['last_synced_at'] ? \Carbon\Carbon::parse($ifsStats['last_synced_at'])->format('d.m.Y H:i:s') : 'Henüz veri gelmedi' }}</div>
                    <small class="text-muted">Durum: <strong class="text-success">API Aktif</strong></small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Sol: IFS Ekibine İletilecek Bağlantı Bilgileri -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0"><i class="bi bi-key-fill text-primary me-2"></i>IFS Ekibine İletilecek API Bağlantı Bilgileri</h6>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Hazır & Dinlemede</span>
                </div>
                <div class="card-body p-4">

                    <!-- TEK ANA ENTEGRASYON KAPISI (MASTER API) -->
                    <div class="p-3 mb-4 rounded-3 border-2 border-primary bg-primary-subtle bg-opacity-10" style="border: 2px solid #7c3aed !important; background: linear-gradient(135deg, rgba(124,58,237,0.06), rgba(59,130,246,0.06));">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-primary text-white fw-bold px-2.5 py-1">
                                <i class="bi bi-star-fill me-1 text-warning"></i>TEK ANA ENTEGRASYON KAPISI (MASTER API)
                            </span>
                            <span class="badge bg-success text-white">ÖNERİLEN & EN KOLAY</span>
                        </div>
                        <div class="small text-muted mb-2">
                            IFS danışmanına <strong>sadece bu tek adresi</strong> vermeniz yeterlidir. Zimmet, Envanter (900-916) veya Lisans/Sözleşme verisini buraya POST edebilir. OpsDock verinin türünü otomatik algılar.
                        </div>
                        <div class="input-group mb-1">
                            <span class="input-group-text bg-primary text-white fw-bold">POST</span>
                            <input type="text" class="form-control fw-bold font-monospace bg-white text-dark" value="{{ url('/api/v1/ifs/sync') }}" readonly id="ifsMasterEndpointInput">
                            <button class="btn btn-primary fw-bold" type="button" onclick="navigator.clipboard.writeText(document.getElementById('ifsMasterEndpointInput').value); alert('Tek Ana Entegrasyon URL kopyalandı!')">
                                <i class="bi bi-clipboard"></i> Kopyala
                            </button>
                        </div>
                    </div>

                    <!-- ORTAK GÜVENLİK ANAHTARI -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Ortak Güvenlik Anahtarı (Bearer Token / X-IFS-API-KEY)</label>
                        <div class="input-group">
                            <input type="text" class="form-control font-monospace fw-bold bg-light text-primary" value="{{ $apiToken }}" readonly id="ifsTokenInput">
                            <button class="btn btn-outline-primary fw-bold" type="button" onclick="navigator.clipboard.writeText(document.getElementById('ifsTokenInput').value); alert('API Anahtarı kopyalandı!')">
                                <i class="bi bi-clipboard"></i> Kopyala
                            </button>
                        </div>
                        <small class="text-muted d-block mt-1">
                            HTTP Header: <code>Authorization: Bearer {{ $apiToken }}</code> veya <code>X-IFS-API-KEY: {{ $apiToken }}</code>
                        </small>
                    </div>

                    <!-- AYRI MODÜL UÇLARI (İSTEĞE BAĞLI AKORDEON) -->
                    <div class="card border rounded-3 mb-3">
                        <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#separateEndpointsCollapse">
                            <small class="fw-bold text-secondary mb-0"><i class="bi bi-diagram-3 me-1"></i>Ayrı Modül Uç Noktaları (İsteğe Bağlı / Alternatif)</small>
                            <i class="bi bi-chevron-down text-muted small"></i>
                        </div>
                        <div class="collapse" id="separateEndpointsCollapse">
                            <div class="card-body p-3 bg-white small">
                                <div class="mb-2">
                                    <span class="badge bg-success-subtle text-success me-1">POST</span>
                                    <span class="fw-bold text-dark">Sadece Zimmet:</span>
                                    <code>{{ url('/api/v1/ifs/custody-sync') }}</code>
                                </div>
                                <div class="mb-2">
                                    <span class="badge bg-primary-subtle text-primary me-1">POST</span>
                                    <span class="fw-bold text-dark">Sadece Envanter:</span>
                                    <code>{{ url('/api/v1/ifs/assets-sync') }}</code>
                                </div>
                                <div class="mb-2">
                                    <span class="badge bg-warning-subtle text-warning-emphasis me-1">POST</span>
                                    <span class="fw-bold text-dark">Sadece Lisans & Sözleşmeler:</span>
                                    <code>{{ url('/api/v1/ifs/contracts-sync') }}</code>
                                </div>
                                <div>
                                    <span class="badge bg-secondary-subtle text-secondary me-1">GET</span>
                                    <span class="fw-bold text-dark">Durum & Test:</span>
                                    <code>{{ url('/api/v1/ifs/status') }}</code>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <small class="text-muted">Anahtarın yenilenmesi gerekirse:</small>
                        <form method="POST" action="{{ route('inventory.ifs.regenerate-token') }}" onsubmit="return confirm('Mevcut API anahtarı geçersiz kılınacak ve yeni anahtar üretilecektir. Onaylıyor musunuz?')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger fw-bold">
                                <i class="bi bi-arrow-repeat me-1"></i>Yeni Anahtar Üret
                            </button>
                        </form>
                    </div>

                    <!-- Doküman ve Postman İndirme -->
                    <div class="mt-3 p-3 bg-light rounded-3 border">
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                            <div>
                                <div class="fw-bold text-dark"><i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i>Entegrasyon Teknik Dokümanı (PDF)</div>
                                <small class="text-muted">IFS danışmanlarına iletebileceğiniz detaylı teknik kılavuz (v3.5 - Tek API Ucu).</small>
                            </div>
                            <a href="{{ asset('docs/OpsDock_IFS_Entegrasyon_Rehberi_v35.pdf') }}" target="_blank" class="btn btn-sm btn-outline-danger fw-bold shadow-sm">
                                <i class="bi bi-file-earmark-pdf me-1"></i>PDF İndir
                            </a>
                        </div>
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="fw-bold text-dark"><i class="bi bi-file-earmark-code-fill text-primary me-1"></i>Postman Koleksiyonu (.json)</div>
                                <small class="text-muted">IFS ekibinin Postman'e aktarıp tek tıkla test edebileceği hazır istek paketi.</small>
                            </div>
                            <a href="{{ asset('docs/OpsDock_IFS_Custody_Integration.postman_collection.json') }}" download class="btn btn-sm btn-primary fw-bold shadow-sm">
                                <i class="bi bi-download me-1"></i>İndir (.json)
                            </a>
                        </div>
                    </div>

                    <!-- PL/SQL KOD ÖRNEĞİ BUTONU -->
                    <div class="mt-3">
                        <button class="btn btn-outline-dark w-100 fw-bold btn-sm rounded-3 text-start d-flex justify-content-between align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#plsqlCodeCollapse">
                            <span><i class="bi bi-terminal-fill text-warning me-2"></i>IFS Danışmanı İçin Hazır Oracle / PL/SQL Kodu (UTL_HTTP)</span>
                            <i class="bi bi-chevron-down"></i>
                        </button>
                        <div class="collapse mt-2" id="plsqlCodeCollapse">
                            <div class="card card-body p-3 bg-dark text-light border-0 rounded-3 small">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom border-secondary">
                                    <span class="text-warning font-monospace" style="font-size: 11px;">Oracle PL/SQL / IFS Background Task</span>
                                    <button type="button" class="btn btn-outline-light btn-sm py-0 px-2" style="font-size: 11px;" onclick="navigator.clipboard.writeText(document.getElementById('plsqlCodeBlock').innerText); alert('PL/SQL kodu kopyalandı!')">
                                        <i class="bi bi-clipboard me-1"></i>Kodu Kopyala
                                    </button>
                                </div>
                                <pre id="plsqlCodeBlock" class="m-0 font-monospace text-light" style="font-size: 11px; max-height: 250px; overflow-y: auto;"><code>DECLARE
  v_req       UTL_HTTP.REQ;
  v_resp      UTL_HTTP.RESP;
  v_url       VARCHAR2(256) := '{{ url('/api/v1/ifs/sync') }}';
  v_token     VARCHAR2(128) := 'Bearer {{ $apiToken }}';
  v_json_data CLOB;
  v_buffer    VARCHAR2(32767);
BEGIN
  -- 1. JSON Verisi (Zimmet, Envanter veya Lisans)
  v_json_data := '[{"ZIMMET_NO":"ZIM-001","KISI":"18125","KISI_ADI":"Demo User","EKIPMAN_KODU":"900-PC-01"}]';

  -- 2. İstek Başlatma
  v_req := UTL_HTTP.BEGIN_REQUEST(v_url, 'POST', 'HTTP/1.1');
  UTL_HTTP.SET_HEADER(v_req, 'Content-Type', 'application/json; charset=UTF-8');
  UTL_HTTP.SET_HEADER(v_req, 'Authorization', v_token);
  UTL_HTTP.SET_HEADER(v_req, 'Content-Length', LENGTH(v_json_data));
  UTL_HTTP.WRITE_TEXT(v_req, v_json_data);

  -- 3. Yanıt Alma
  v_resp := UTL_HTTP.GET_RESPONSE(v_req);
  UTL_HTTP.READ_TEXT(v_resp, v_buffer, 32767);
  DBMS_OUTPUT.PUT_LINE('OpsDock Yanıt: ' || v_buffer);
  UTL_HTTP.END_RESPONSE(v_resp);
EXCEPTION
  WHEN OTHERS THEN
    IF v_req.url IS NOT NULL THEN
      UTL_HTTP.END_REQUEST(v_req);
    END IF;
    RAISE;
END;</code></pre>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Eşleştirme Kuralı Özeti -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold mb-0"><i class="bi bi-envelope-check-fill text-success me-2"></i>Active Directory & IFS Kullanıcı Eşleştirme Kuralı</h6>
                </div>
                <div class="card-body p-4 small text-secondary" style="line-height: 1.65;">
                    <p class="mb-2">IFS Zimmet ekranınızdaki <strong>24 orijinal kolon</strong> ile birebir uyumlu çalışır. Eşleştirme şu sırayla otomatik yapılır:</p>
                    <ul class="mb-0">
                        <li><strong>1. E-Posta (Varsa):</strong> Pakette <code>email</code> gönderilirse doğrudan <code>users.email</code> ile eşleşir.</li>
                        <li><strong>2. IFS Kişi Kodu (<code>kisi</code> = <code>18125</code>):</strong> Daha önce eşleşmiş sicil numarasından doğrudan kullanıcıyı bulur.</li>
                        <li><strong>3. IFS Kişi Adı / Teslim Alan Adı (<code>kisi_adi</code> = <code>DEMO USER</code>):</strong> Türkçe karakter duyarsız olarak Active Directory'deki <code>admin.user</code> / <code>Demo User</code> kullanıcısını bulur ve <code>18125</code> sicil kodunu otomatik hafızaya alır!</li>
                    </ul>
                </div>
            </div>
        </div>


        <!-- Sağ: Şemasız Alım Bilgisi + Test Paketi -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-dark text-white py-3 px-4 d-flex align-items-center justify-content-between">
                    <h6 class="fw-bold mb-0"><i class="bi bi-braces text-info me-2"></i>Şema Zorunlu Değil — Tek Adrese Gönderim</h6>
                    <span class="badge bg-primary text-white">POST /api/v1/ifs/sync</span>
                </div>
                <div class="card-body p-4 small text-secondary" style="line-height: 1.65;">
                    <p class="mb-2">IFS ekibi kendi kolon isimleriyle (Örn: <code>ZIMMET_NO</code>, <code>CF$_KISI</code>, <code>MchCode</code>, <code>BelgeNo</code>...) veri gönderebilir. Kabul edilen paket biçimleri:</p>
                    <ul class="mb-3">
                        <li><code>[ {...}, {...} ]</code> — düz dizi (Önerilen)</li>
                        <li><code>{ "value": [...] }</code> — IFS Aurena / OData formatı</li>
                        <li><code>{ "items": [...] }</code>, <code>{ "data": [...] }</code>, <code>{ "records": [...] }</code></li>
                        <li><code>{ "custody": [...], "assets": [...], "contracts": [...] }</code> — çoklu modül paketi</li>
                        <li><code>{ ... }</code> — tekil kayıt</li>
                    </ul>
                    <p class="mb-0">Gelen her satırın <strong>ham hali olduğu gibi saklanır</strong> (<code>raw_payload</code>). Alan eşleştirmesini aşağıdan istediğiniz zaman değiştirebilirsiniz; değişiklik kaydedildiğinde mevcut tüm kayıtlar yeni kurala göre <strong>otomatik yeniden işlenir</strong>.</p>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold mb-0"><i class="bi bi-clipboard-data text-primary me-2"></i>IFS Örnek Çıktısını Yapıştır & Test Et</h6>
                </div>
                <form method="POST" action="{{ route('inventory.ifs.test-payload') }}" class="card-body p-4">
                    @csrf
                    <textarea name="payload" rows="7" class="form-control font-monospace small mb-2" placeholder='IFS ekibinin gönderdiği örnek JSON çıktısını buraya olduğu gibi yapıştırın...'></textarea>
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">Yapıştırılan veri gerçek API çağrısıyla aynı şekilde işlenir ve alanları aşağıda listelenir.</small>
                        <button type="submit" class="btn btn-primary btn-sm fw-bold"><i class="bi bi-play-fill me-1"></i>İşle & Alanları Algıla</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ALAN EŞLEŞTİRME (MAPPING) - AKORDEON -->
    <div class="card border-0 shadow-sm rounded-4 mt-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2" 
             style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#mappingCollapseArea" aria-expanded="false">
            <div>
                <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-sliders2-vertical me-2 text-primary"></i>İleri Düzey Manuel Alan Eşleştirme (İsteğe Bağlı)</h5>
                <small class="text-muted">Normal şartlarda OpsDock tüm IFS kolonlarını %100 otomatik tanır. Sadece özel bir kolon adını değiştirmek isterseniz tıklayıp açın.</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5"><i class="bi bi-magic me-1"></i>Tam Otomatik Eşleşme Aktif</span>
                <i class="bi bi-chevron-down text-muted fs-5"></i>
            </div>
        </div>
        <div class="collapse" id="mappingCollapseArea">
            <div class="card-body p-4 border-bottom bg-light">
                @if(!empty($lastKeys))
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">Son pakette {{ count($lastKeys) }} alan algılandı</span>
                @else
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-2">Henüz IFS'ten paket gelmedi</span>
                @endif
            </div>
            <form method="POST" action="{{ route('inventory.ifs.mapping') }}" class="card-body p-4">
                @csrf
                @if(empty($lastKeys))
                    <div class="alert alert-light border small mb-3">
                        IFS'ten ilk paket geldiğinde (veya yukarıdan örnek yapıştırdığınızda) gelen tüm alan adları burada açılır listede görünecek. O zamana kadar alan adını elle yazabilirsiniz.
                    </div>
                @endif
                <div class="row g-3">
                    @foreach($opsdockFields as $fieldKey => [$fieldLabel, $isCore])
                        @php $current = $fieldMap[$fieldKey] ?? ''; @endphp
                        <div class="col-md-6 col-xl-4">
                            <label class="form-label small fw-bold mb-1 {{ $isCore ? 'text-dark' : 'text-secondary' }}">
                                {{ $fieldLabel }} @if($isCore)<span class="badge bg-primary-subtle text-primary ms-1" style="font-size:9.5px;">Önemli</span>@endif
                            </label>
                            @if(!empty($lastKeys))
                                <select name="map[{{ $fieldKey }}]" class="form-select form-select-sm">
                                    <option value="">— Otomatik algıla —</option>
                                    @foreach($lastKeys as $k)
                                        @php $sampleVal = is_scalar($lastSample[$k] ?? null) ? (string) $lastSample[$k] : ''; @endphp
                                        <option value="{{ $k }}" @selected($current === $k)>{{ $k }}{{ $sampleVal !== '' ? '  →  ' . \Illuminate\Support\Str::limit($sampleVal, 30) : '' }}</option>
                                    @endforeach
                                    @if($current !== '' && !in_array($current, $lastKeys, true))
                                        <option value="{{ $current }}" selected>{{ $current }} (kayıtlı)</option>
                                    @endif
                                </select>
                            @else
                                <input type="text" name="map[{{ $fieldKey }}]" value="{{ $current }}" class="form-control form-control-sm" placeholder="Otomatik (IFS alan adı yazılabilir)">
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-dark fw-bold px-4"><i class="bi bi-save me-1"></i>Eşleştirmeyi Kaydet & Mevcut Kayıtları Yeniden İşle</button>
                </div>
            </form>
        </div>
    </div>

    @if(!empty($lastSample))
    <div class="card border-0 shadow-sm rounded-4 mt-4">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <h6 class="fw-bold mb-0"><i class="bi bi-eye me-2 text-secondary"></i>IFS'ten Gelen Son Ham Kayıt (Örnek)</h6>
        </div>
        <div class="card-body p-0">
            <pre class="bg-dark text-light p-3 m-0 small" style="font-size: 11.5px; max-height: 320px; overflow:auto; border-radius: 0 0 1rem 1rem;"><code>{{ json_encode($lastSample, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</code></pre>
        </div>
    </div>
    @endif
</div>
@endsection
