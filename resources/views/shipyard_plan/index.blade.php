@extends('layouts.app')
@section('title', 'Tersane Planı — İnteraktif BT Altyapı Haritası')

@section('content')
<div class="container-fluid py-1 px-2" id="shipyardPlanRoot">
    <!-- ÜST KURUMSAL KART BAŞLIK & MOD KONTROLÜ (TARZ 1) -->
    <div class="sp-header-card mb-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- 3D / 2D Görünüm Geçişi -->
            <div class="sp-seg" role="group">
                <button type="button" id="btnViewInfra" class="active" onclick="switchViewMode('infra')">
                    <i class="bi bi-map-fill"></i>3D Saha
                </button>
                <button type="button" id="btnViewCameraFov" onclick="switchViewMode('camera_fov')">
                    <i class="bi bi-camera-video-fill"></i>2D Görüş Açıları
                </button>
            </div>

            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h6 class="fw-bold mb-0" style="color: var(--ys-navy); font-size: 14px;" id="activeMapTitle">OpsDock — BT Altyapı Haritası</h6>
                    <div id="floorSwitcherBar" class="d-none align-items-center gap-1 flex-wrap"></div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-0.5">
                    <span id="zabbixBadge" class="sp-badge-live {{ $zabbixSettings['enabled'] ? '' : 'sp-badge-muted' }}">
                        <span class="sp-sdot {{ $zabbixSettings['enabled'] ? 'on' : '' }}"></span>
                        {{ $zabbixSettings['enabled'] ? 'Zabbix Bağlı' : 'Zabbix Yapılandırılmadı' }}
                    </span>
                    <small id="zabbixLastSyncLabel" class="text-muted" style="font-size: 11px;">
                        @if($zabbixSettings['last_sync_at'])
                            Son kontrol: {{ \Carbon\Carbon::parse($zabbixSettings['last_sync_at'])->format('d.m.Y H:i') }}
                        @endif
                    </small>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Net Görüntüle / Düzenle Mod Anahtarı -->
            <div class="sp-mode-pill" role="group" title="Harita salt okunur görüntüleme veya düzenleme modu">
                <button type="button" id="btnAppViewMode" class="m-view" onclick="setEditMode(false)">
                    <i class="bi bi-eye-fill"></i>Görüntüle
                </button>
                <button type="button" id="btnAppEditMode" onclick="setEditMode(true)">
                    <i class="bi bi-pencil-square"></i>Düzenle
                </button>
            </div>

            <!-- Zabbix Yenile -->
            <button type="button" id="btnSyncZabbix" class="sp-btn sp-btn-soft-blue" onclick="syncZabbixNow()" title="Cihazların canlı çevrimiçi/çevrimdışı durumlarını Zabbix'ten yenile">
                <i class="bi bi-arrow-repeat"></i>Zabbix Yenile
            </button>

            <!-- Tek Temiz Ayarlar Açılır Menüsü -->
            <div class="dropdown">
                <button type="button" class="sp-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-sliders"></i>Ayarlar
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-3 p-1.5" style="min-width: 230px; font-size: 12.5px;">
                    <li>
                        <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" onclick="openZabbixSettingsModal()">
                            <i class="bi bi-plug-fill text-primary"></i>Zabbix Bağlantı Ayarları
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" onclick="openUploadMapModal()">
                            <i class="bi bi-building-gear text-primary"></i>Harita &amp; Kat Planı Yükle
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" onclick="sync3dTo2dNow()">
                            <i class="bi bi-arrow-left-right text-info"></i>3D &rarr; 2D Cihazları Aktar
                        </button>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <button type="button" id="btnToggleLinks" class="dropdown-item rounded-2 py-2 d-flex align-items-center justify-content-between" onclick="toggleLinksVisibility()">
                            <span><i class="bi bi-diagram-3 text-secondary me-2"></i>Bağlantı Çizgileri</span>
                            <span id="linksToggleState" class="badge bg-primary-subtle text-primary">Açık</span>
                        </button>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" onclick="if(state.viewMode!=='camera_fov'){switchViewMode('camera_fov');setTimeout(exportVectorPng,350);}else{exportVectorPng();}">
                            <i class="bi bi-image text-success"></i>2D Harita PNG İndir
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" onclick="if(state.viewMode!=='camera_fov'){switchViewMode('camera_fov');setTimeout(exportVectorPdf,350);}else{exportVectorPdf();}">
                            <i class="bi bi-file-earmark-pdf text-danger"></i>2D Harita PDF İndir
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" onclick="exportVectorJson()">
                            <i class="bi bi-download text-dark"></i>Yerleşim Yedeği (JSON)
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- ANA ÇALIŞMA ALANI: SOL HARİTA KARTI + SAĞ KOMUTA TABLOSU KARTI -->
    <div class="sp-workbench">
        <!-- SOL: HARİTA KARTI -->
        <div class="sp-map-card" id="mapCanvasCol">
            <!-- Harita Üst Filtre & Arama Şeridi -->
            <div class="sp-map-topbar">
                <div class="d-flex flex-wrap align-items-center gap-1.5" style="flex: 1; min-width: 0;">
                    <div class="position-relative" style="min-width: 190px; max-width: 250px; flex: 1;">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-2.5 text-muted" style="font-size: 12px;"></i>
                        <input type="text" id="mapSearchInput" class="form-control form-control-sm ps-4 rounded-3" style="font-size: 12px;" placeholder="Haritada cihaz veya IP ara..." autocomplete="off">
                        <div id="searchResultsDropdown" class="list-group position-absolute w-100 shadow-lg rounded-3 mt-1 d-none" style="z-index: 1050; max-height: 280px; overflow-y: auto;"></div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-1" id="typeFilterBar">
                        <button type="button" class="btn btn-xs sp-filter-pill active" data-type="all" onclick="setTypeFilter('all')">Tümü</button>
                        <button type="button" class="btn btn-xs sp-filter-pill" data-type="camera" onclick="setTypeFilter('camera')"><i class="bi bi-camera-video-fill text-primary me-1"></i>Kamera</button>
                        <button type="button" class="btn btn-xs sp-filter-pill" data-type="switch" onclick="setTypeFilter('switch')"><i class="bi bi-hdd-network-fill text-info me-1"></i>Switch</button>
                        <button type="button" class="btn btn-xs sp-filter-pill" data-type="p2p" onclick="setTypeFilter('p2p')"><i class="bi bi-broadcast-pin text-purple me-1"></i>P2P</button>
                        <button type="button" class="btn btn-xs sp-filter-pill" data-type="ap" onclick="setTypeFilter('ap')"><i class="bi bi-wifi text-success me-1"></i>AP</button>
                        <button type="button" class="btn btn-xs sp-filter-pill" data-type="pole" onclick="setTypeFilter('pole')"><i class="bi bi-signpost-fill text-warning me-1"></i>Direk</button>
                        <button type="button" class="btn btn-xs sp-filter-pill" data-type="building" onclick="setTypeFilter('building')"><i class="bi bi-building-fill text-dark me-1"></i>Bina</button>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-1.5 small fw-bold flex-shrink-0">
                    <span class="badge bg-light text-dark border px-2 py-1" id="statTotal">0 Öğe</span>
                    <span class="sp-badge-live cursor-pointer" onclick="toggleStatusFilter('online')" id="statOnline"><span class="sp-sdot on"></span>0 Online</span>
                    <span class="sp-badge-off cursor-pointer" onclick="toggleStatusFilter('offline')" id="statOffline"><span class="sp-sdot off"></span>0 Offline</span>
                </div>
            </div>

            <!-- DÜZENLEME MODU OPERASYON ŞERİDİ (Sadece Düzenle modunda görünür — Yerel kamera ekleme yok) -->
            <div id="editActionStrip" class="sp-edit-strip sp-edit-only d-none">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi bi-pencil-fill text-info flex-shrink-0"></i>
                    <span class="text-truncate"><strong>Düzenleme Modu</strong> &mdash; Kamera/Switch/P2P'leri sağdaki <strong>Zabbix Havuzu</strong> tablosundan sürükleyin; yapı eklemek için:</span>
                </div>
                <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                    <button type="button" id="btnAddPole" class="sp-strip-btn" onclick="toggleMode('add', 'pole')" title="Haritada tıklayarak yeni direk ekle">
                        <i class="bi bi-plus-lg"></i>Direk
                    </button>
                    <button type="button" id="btnAddBuilding" class="sp-strip-btn" onclick="toggleMode('add', 'building')" title="3D haritada tıklayarak yeni bina/atölye ekle">
                        <i class="bi bi-building-add"></i>Bina
                    </button>
                    <button type="button" id="btnDragMode" class="sp-strip-btn" onclick="toggleMode('drag')" title="3D haritadaki öğeleri sürükleyip taşı">
                        <i class="bi bi-arrows-move"></i>Taşı
                    </button>
                    <button type="button" id="btnLinkMode" class="sp-strip-btn" onclick="toggleMode('link')" title="İki cihaz arasında fiber/UTP/P2P hattı çiz">
                        <i class="bi bi-bezier2"></i>Bağlantı Çiz
                    </button>
                    <button type="button" class="sp-strip-btn sp-strip-done" onclick="setEditMode(false)">
                        <i class="bi bi-check-lg"></i>Bitir
                    </button>
                </div>
            </div>

            <!-- AKTİF ARAÇ İPUCU ŞERİDİ -->
            <div id="modeBanner" class="d-none align-items-center justify-content-between px-3 py-1.5 small" style="background: #eff6ff; color: #1e40af; border-bottom: 1px solid #bfdbfe;">
                <div id="modeBannerText" class="fw-semibold"></div>
                <button type="button" class="btn btn-xs btn-outline-primary fw-bold py-0 px-2" onclick="toggleMode('view')">İptal (ESC)</button>
            </div>

            <!-- HARİTA SAHNESİ -->
            <div class="position-relative bg-dark flex-grow-1 overflow-hidden" id="mapStageWrapper">
                <!-- Zoom & Tam Ekran Kontrolleri -->
                <div class="position-absolute top-0 end-0 m-3 d-flex flex-column gap-1.5" style="z-index: 30;">
                    <button type="button" class="btn btn-light btn-sm shadow-sm fw-bold" onclick="zoomMap(0.25)" title="Yakınlaştır (+)"><i class="bi bi-plus-lg"></i></button>
                    <button type="button" class="btn btn-light btn-sm shadow-sm fw-bold" onclick="zoomMap(-0.25)" title="Uzaklaştır (-)"><i class="bi bi-dash-lg"></i></button>
                    <button type="button" class="btn btn-light btn-sm shadow-sm fw-bold" onclick="resetView()" title="Ekrana Sığdır"><i class="bi bi-arrows-fullscreen"></i></button>
                    <button type="button" class="btn btn-light btn-sm shadow-sm fw-bold" onclick="toggleFullscreen()" title="Tam Ekran"><i class="bi bi-fullscreen"></i></button>
                </div>

                <!-- Sol Alt Lejant -->
                <div class="position-absolute bottom-0 start-0 m-3 px-3 py-1.5 rounded-3 shadow-sm d-none d-md-flex align-items-center gap-3 small" style="z-index: 30; background: rgba(7, 29, 56, 0.86); color: #f8fafc; backdrop-filter: blur(6px); font-size: 11px;">
                    <span><span class="sp-dot bg-success me-1"></span>Online</span>
                    <span><span class="sp-dot bg-danger me-1"></span>Offline</span>
                    <span><span class="sp-dot bg-secondary me-1"></span>Zabbix Yok</span>
                    <span class="text-white-50">|</span>
                    <span style="color: #7dd3fc;"><i class="bi bi-mouse me-1"></i>Tekerlek: Zoom &bull; Sürükle: Kaydır &bull; Binaya Çift Tık: İçeri Gir</span>
                </div>

                <!-- Boş Kat Planı Uyarısı -->
                <div id="emptyFloorNotice" class="position-absolute top-50 start-50 translate-middle text-center text-white p-4 rounded-4 d-none" style="z-index: 25; background: rgba(7, 29, 56, 0.92); max-width: 420px;">
                    <i class="bi bi-layers fs-1 text-info mb-2 d-block"></i>
                    <h5 class="fw-bold mb-1" id="emptyFloorTitle">Bu Bina İçin Henüz Kat Planı Yok</h5>
                    <p class="small text-white-50 mb-3">Kat planı görselini (PNG / JPG / WebP) yükleyerek bina içi kameraları ve switch'leri yerleştirebilirsiniz.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="openUploadMapModal(true)">
                            <i class="bi bi-upload me-1"></i>Kat Planı Yükle
                        </button>
                        <button type="button" class="btn btn-outline-light btn-sm" onclick="goToSiteMap()">
                            <i class="bi bi-arrow-left me-1"></i>Ana Haritaya Dön
                        </button>
                    </div>
                </div>

                <!-- Pan & Zoom Viewport (3D Altyapı Haritası & Bina Kat Planları) -->
                <div id="mapViewport" class="w-100 h-100 overflow-hidden position-relative d-flex align-items-center justify-content-center" style="cursor: grab; user-select: none;">
                    <div id="mapTransformLayer" class="position-relative" style="transform-origin: center center; transition: transform 0.08s ease-out;">
                        <img id="mapBaseImage" src="" alt="Tersane Planı" draggable="false" class="d-block" style="max-width: none; user-select: none; pointer-events: none;">
                        <svg id="mapLinksSvg" viewBox="0 0 100 100" preserveAspectRatio="none" class="position-absolute top-0 start-0 w-100 h-100" style="pointer-events: none; z-index: 15;"></svg>
                        <div id="mapMarkersLayer" class="position-absolute top-0 start-0 w-100 h-100" style="z-index: 20;"></div>
                    </div>
                </div>

                <!-- 100% MODÜLER VEKTÖR SVG SAHNESİ (2D Kamera Görüş Açıları) -->
                <div id="vectorFovStage" class="w-100 h-100 position-relative d-none shipyard-vector-grid overflow-hidden" style="user-select: none;">
                    <!-- Modüler Katman & Yerleşim Araçları (Sol Üst) -->
                    <div class="position-absolute top-0 start-0 m-3 d-flex flex-wrap align-items-center gap-1.5" style="z-index: 30; max-width: calc(100% - 80px);">
                        <button type="button" id="vLayerCones" class="btn btn-xs fw-bold rounded-3 sp-vlayer-btn active" onclick="toggleVectorLayer('cones')" title="Kamera ve anten görüş konilerini göster / gizle">
                            <i class="bi bi-eye me-1"></i>Görüş Konileri
                        </button>
                        <button type="button" id="vLayerFacilities" class="btn btn-xs fw-bold rounded-3 sp-vlayer-btn active" onclick="toggleVectorLayer('facilities')">
                            <i class="bi bi-building me-1"></i>Tesisler
                        </button>
                        <button type="button" id="vLayerShips" class="btn btn-xs fw-bold rounded-3 sp-vlayer-btn active" onclick="toggleVectorLayer('ships')">
                            <i class="bi bi-water me-1"></i>Gemiler
                        </button>
                        <button type="button" id="vLayerScale" class="btn btn-xs fw-bold rounded-3 sp-vlayer-btn active" onclick="toggleVectorLayer('scale')">
                            <i class="bi bi-rulers me-1"></i>Ölçek
                        </button>
                        <button type="button" id="vLayerRuler" class="btn btn-xs fw-bold rounded-3 sp-vlayer-btn" onclick="toggleVectorRuler()">
                            <i class="bi bi-slash-lg me-1"></i>Mesafe Ölç
                        </button>

                        <span class="d-inline-flex align-items-center gap-1.5 sp-edit-only d-none" id="vEditControlsGroup">
                            <span class="text-white-50 mx-0.5">|</span>
                            <button type="button" class="btn btn-xs fw-bold rounded-3 sp-vlayer-btn text-info" onclick="addVectorFacility()" title="Yeni modüler bina/tesis kutusu ekle">
                                <i class="bi bi-plus-square me-1"></i>Tesis
                            </button>
                            <button type="button" class="btn btn-xs fw-bold rounded-3 sp-vlayer-btn text-warning" onclick="addVectorShip()" title="Yeni gemi ekle">
                                <i class="bi bi-plus-circle me-1"></i>Gemi
                            </button>
                            <label class="btn btn-xs fw-bold rounded-3 sp-vlayer-btn text-light mb-0 cursor-pointer" title="Yedeklenmiş JSON yerleşimini geri yükle">
                                <i class="bi bi-upload me-1"></i>JSON Yükle
                                <input type="file" id="vectorJsonImportInput" accept=".json,application/json" class="d-none" onchange="importVectorJson(this)">
                            </label>
                            <button type="button" class="btn btn-xs fw-bold rounded-3 sp-vlayer-btn text-secondary" onclick="resetVectorLayout()" title="Tüm tesis ve gemi konumlarını varsayılana döndür">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                        </span>
                    </div>

                    <svg id="vectorYardSvg" viewBox="0 0 1800 760" class="w-100 h-100 d-block" preserveAspectRatio="xMidYMid meet" style="cursor: grab;">
                        <defs>
                            <pattern id="vDockTruss" width="20" height="20" patternUnits="userSpaceOnUse">
                                <rect width="20" height="20" fill="#0f2342" fill-opacity="0.82" />
                                <path d="M 0 20 L 20 0 M 0 0 L 20 20" stroke="#3b82f6" stroke-width="1" stroke-opacity="0.55" />
                            </pattern>
                            <pattern id="vQuayDeck" width="22" height="22" patternUnits="userSpaceOnUse">
                                <rect width="22" height="22" fill="#162235" />
                                <path d="M 22 0 L 0 0 0 22" fill="none" stroke="#38bdf8" stroke-width="0.55" stroke-opacity="0.22" />
                            </pattern>
                            <g id="vFovDefs"></g>
                        </defs>

                        <g id="vectorWorldGroup">
                            <g id="vYardBaseLayer">
                                <polygon points="0,0 608,0 748,760 0,760" fill="#111827" fill-opacity="0.72" />
                                <polygon points="608,0 1800,0 1800,760 748,760" fill="#081a38" fill-opacity="0.62" />
                                <line x1="608" y1="0" x2="748" y2="760" stroke="#38bdf8" stroke-width="2" stroke-opacity="0.45" stroke-dasharray="8 6" />
                                <g>
                                    <polygon points="32,388 946,292 968,476 680,516 426,562 212,506 42,512"
                                        fill="url(#vQuayDeck)" stroke="#60a5fa" stroke-width="2.2" />
                                    <g stroke="#38bdf8" stroke-width="1" stroke-opacity="0.35">
                                        <line x1="158" y1="375" x2="178" y2="508" />
                                        <line x1="348" y1="355" x2="368" y2="548" />
                                        <line x1="504" y1="338" x2="524" y2="545" />
                                        <line x1="636" y1="324" x2="656" y2="520" />
                                        <line x1="726" y1="315" x2="746" y2="506" />
                                        <line x1="646" y1="412" x2="960" y2="380" stroke-dasharray="6 5" />
                                    </g>
                                    <g stroke="#38bdf8" stroke-width="1.6" opacity="0.6">
                                        <line x1="735" y1="325" x2="942" y2="303" />
                                        <line x1="745" y1="472" x2="962" y2="450" />
                                    </g>
                                </g>
                                <g>
                                    <polygon points="954,378 1400,330 1403,356 957,404" fill="#1e293b" stroke="#f59e0b" stroke-width="1.8" />
                                    <line x1="956" y1="391" x2="1401" y2="343" stroke="#38bdf8" stroke-width="1.2" stroke-dasharray="8 5" />
                                </g>
                                <g>
                                    <polygon points="1400,308 1425,282 1745,248 1756,336 1435,370 1404,352"
                                        fill="url(#vDockTruss)" stroke="#f59e0b" stroke-width="2.2" />
                                    <text x="1580" y="236" text-anchor="middle" fill="#93c5fd" font-size="12" font-weight="700" font-family="monospace">
                                        DRY-DOCK 1 (YÜZER HAVUZ)
                                    </text>
                                </g>
                            </g>
                            <g id="vCranesLayer"></g>
                            <g id="vFacilitiesLayer"></g>
                            <g id="vScaleLayer" font-family="monospace">
                                <line x1="956" y1="316" x2="1398" y2="270" stroke="#f59e0b" stroke-width="1.5" />
                                <rect x="1140" y="278" width="74" height="20" rx="5" fill="#451a03" stroke="#f59e0b" stroke-width="1.2" />
                                <text x="1177" y="292" text-anchor="middle" fill="#fde68a" font-size="11" font-weight="700">275 mt.</text>
                                <line x1="650" y1="548" x2="965" y2="512" stroke="#34d399" stroke-width="1.5" />
                                <rect x="775" y="520" width="74" height="20" rx="5" fill="#064e3b" stroke="#34d399" stroke-width="1.2" />
                                <text x="812" y="534" text-anchor="middle" fill="#a7f3d0" font-size="11" font-weight="700">176 mt.</text>
                            </g>
                            <g id="vShipsLayer"></g>
                            <g id="vConesLayer"></g>
                            <g id="vLinksLayer"></g>
                            <g id="vCamerasLayer"></g>
                            <g id="vEntityHandlesLayer"></g>
                            <g id="vRulerOverlay"></g>
                        </g>
                    </svg>
                </div>
            </div>
        </div>

        <!-- SAĞ: KURUMSAL KOMUTA TABLOSU & DETAY PANELİ (TARZ 1) -->
        <aside class="sp-command-panel" id="rightCommandPanel">
            <!-- 2 Net Sekme: Zabbix Havuzu | Haritadakiler -->
            <div class="sp-panel-tabs">
                <button type="button" class="sp-panel-tab active" id="tabZabbixPool" onclick="switchRightTab('zabbix')">
                    <i class="bi bi-hdd-rack-fill"></i>Zabbix Havuzu
                </button>
                <button type="button" class="sp-panel-tab" id="tabPlacedList" onclick="switchRightTab('placed')">
                    <i class="bi bi-table"></i>Haritadakiler <span class="badge bg-primary-subtle text-primary ms-1" id="placedTabCount">0</span>
                </button>
            </div>

            <!-- SEKME 1: ZABBIX CİHAZ HAVUZU TABLOSU -->
            <div class="sp-panel-pane active" id="paneZabbixPool">
                <div class="sp-pane-controls">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 11px; color: var(--ys-muted);">
                            <span id="zbxProgressLabel">Zabbix yerleşim durumu</span>
                            <span class="fw-bold" style="color: var(--ys-navy);" id="zbxProgressPct">—</span>
                        </div>
                        <div class="sp-progress-track">
                            <div class="sp-progress-fill" id="zbxProgressFill" style="width: 0%;"></div>
                        </div>
                    </div>

                    <div class="d-flex gap-1.5">
                        <div class="position-relative flex-grow-1">
                            <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-2.5 text-muted" style="font-size: 11.5px;"></i>
                            <input type="text" id="zbxPalSearch" class="form-control form-control-sm ps-4" style="font-size: 12px;" placeholder="Cihaz adı veya IP ara..." oninput="renderZabbixPaletteList()">
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary px-2" onclick="loadZabbixPalette(true)" title="Zabbix listesini yenile">
                            <i class="bi bi-arrow-repeat"></i>
                        </button>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <select id="zbxPalGroupFilter" class="form-select form-select-sm flex-grow-1" style="font-size: 11.5px;" onchange="renderZabbixPaletteList()">
                            <option value="all">Tüm Zabbix Grupları</option>
                        </select>
                        <div class="form-check form-switch mb-0 flex-shrink-0">
                            <input class="form-check-input" type="checkbox" id="zbxPalUnplacedOnly" checked onchange="renderZabbixPaletteList()">
                            <label class="form-check-label text-muted" for="zbxPalUnplacedOnly" style="font-size: 11px;">Eklenmemiş</label>
                        </div>
                    </div>
                </div>

                <div class="sp-table-scroll">
                    <table class="sp-table">
                        <thead>
                            <tr>
                                <th style="width: 24px;"></th>
                                <th>Cihaz / IP</th>
                                <th>Tip</th>
                                <th class="text-end">Harita</th>
                            </tr>
                        </thead>
                        <tbody id="zbxPaletteList">
                            <tr><td colspan="4" class="text-center text-muted py-4 small">Zabbix cihazları yükleniyor...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="sp-pane-footer">
                    <span id="zbxPalCount">0 cihaz</span>
                    <span class="fw-semibold" style="color: var(--ys-blue);" id="zbxDragHint">Düzenle modunda sürükle &rarr; bırak</span>
                </div>
            </div>

            <!-- SEKME 2: HARİTADAKİ CİHAZLAR TABLOSU -->
            <div class="sp-panel-pane" id="panePlacedList">
                <div class="sp-pane-controls">
                    <div class="position-relative">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-2.5 text-muted" style="font-size: 11.5px;"></i>
                        <input type="text" id="placedTableSearch" class="form-control form-control-sm ps-4" style="font-size: 12px;" placeholder="Haritadaki cihazı filtrele..." oninput="renderPlacedItemsTable()">
                    </div>
                </div>
                <div class="sp-table-scroll">
                    <table class="sp-table">
                        <thead>
                            <tr>
                                <th style="width: 24px;"></th>
                                <th>Cihaz / IP</th>
                                <th>Tip</th>
                                <th class="text-end">İşlem</th>
                            </tr>
                        </thead>
                        <tbody id="placedItemsTableBody">
                            <tr><td colspan="4" class="text-center text-muted py-4 small">Bu haritada henüz öğe yok.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ALT YERLEŞİK SEÇİLİ ÖĞE DETAY & FOV KARTI (Öğe seçilince açılır, haritayı daraltmaz) -->
            <div class="sp-inspector-dock d-none" id="inspectorCol">
                <div class="sp-inspector-head">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span id="inspIcon" class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 30px; height: 30px;"></span>
                        <div class="min-w-0">
                            <div class="fw-bold text-dark small text-truncate lh-sm" id="inspName">—</div>
                            <small class="text-muted d-block text-truncate" style="font-size: 11px;" id="inspTypeLabel">—</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-sm" onclick="closeInspector()" title="Detayı kapat"></button>
                </div>
                <div class="sp-inspector-body small" id="inspectorBody"></div>
            </div>
        </aside>
    </div>
</div>

<!-- MODAL 1: ÖĞE EKLE / DÜZENLE -->
<div class="modal fade" id="itemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form id="itemForm" class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-dark text-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold" id="itemModalTitle"><i class="bi bi-geo-alt-fill me-2 text-info"></i>Haritaya Öğe Ekle</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="itemId">
                <input type="hidden" id="itemX">
                <input type="hidden" id="itemY">

                <div id="itemModalZabbixOnlyNotice" class="alert alert-info py-2 px-3 small mb-3 d-none">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    <strong>Not:</strong> Kamera, Switch, P2P ve Access Point cihazları yalnızca sağdaki <strong>Zabbix Havuzu</strong> tablosundan sürüklenerek eklenir. Bu form sadece <strong>Direk / Bina / Kabinet</strong> gibi fiziksel yapılar içindir.
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Öğe Tipi <span class="text-danger">*</span></label>
                        <select id="itemType" class="form-select form-select-sm" required>
                            <option value="pole">Direk</option>
                            <option value="building">Bina / Atölye (Kat Planlı)</option>
                            <option value="rack">Rack / Kabinet</option>
                            <option value="other">Diğer Yapısal Öğe</option>
                            <option value="camera" data-zbx-only="1">Kamera (Zabbix)</option>
                            <option value="switch" data-zbx-only="1">Switch (Zabbix)</option>
                            <option value="p2p" data-zbx-only="1">P2P Anten (Zabbix)</option>
                            <option value="ap" data-zbx-only="1">Access Point (Zabbix)</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-bold small">Öğe Adı <span class="text-danger">*</span></label>
                        <input type="text" id="itemName" class="form-control form-control-sm" required placeholder="Örn: CAM-01 Ana Giriş, SW-IDARI-K1">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Kod / Etiket</label>
                        <input type="text" id="itemCode" class="form-control form-control-sm" placeholder="Örn: CAM-01">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Bağlı Olduğu Direk / Switch / Bina</label>
                        <select id="itemParentId" class="form-select form-select-sm">
                            <option value="">— Bağımsız / Yok —</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">IP Adresi</label>
                        <input type="text" id="itemIp" class="form-control form-control-sm font-monospace" placeholder="192.0.2.x">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Port / Hat Bilgisi</label>
                        <input type="text" id="itemPort" class="form-control form-control-sm" placeholder="Örn: Gi1/0/14">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Marka / Model</label>
                        <input type="text" id="itemModel" class="form-control form-control-sm" placeholder="Örn: Hikvision 4MP / Cisco C9200">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">MAC Adresi</label>
                        <input type="text" id="itemMac" class="form-control form-control-sm font-monospace" placeholder="AA:BB:CC:DD:EE:FF">
                    </div>

                    <!-- Zabbix Eşleştirme -->
                    <div class="col-12">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <label class="form-label fw-bold small mb-0"><i class="bi bi-activity text-success me-1"></i>Zabbix Host Eşleştirmesi (Canlı Durum)</label>
                                <button type="button" class="btn btn-xs btn-outline-success fw-bold" onclick="loadZabbixHostsDropdown()">
                                    <i class="bi bi-cloud-download me-1"></i>Zabbix Listesini Getir
                                </button>
                            </div>
                            <select id="itemZabbixHost" class="form-select form-select-sm">
                                <option value="">— Otomatik (IP Adresine Göre Eşleştir) —</option>
                            </select>
                            <small class="text-muted d-block mt-1">IP adresi girerseniz Zabbix yenilemesinde otomatik eşleşir veya buradan manuel host seçebilirsiniz.</small>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold small">Notlar / Konum Açıklaması</label>
                        <textarea id="itemNotes" rows="2" class="form-control form-control-sm" placeholder="Örn: 6 metre direk tepesinde, güney iskeleye bakıyor..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 py-2.5 px-4">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Vazgeç</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold px-4"><i class="bi bi-check-lg me-1"></i>Kaydet</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: HARİTA ALTLIĞI / KAT PLANI YÜKLE -->
<div class="modal fade" id="mapUploadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="mapUploadForm" class="modal-content border-0 shadow rounded-4" enctype="multipart/form-data">
            <div class="modal-header bg-dark text-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold" id="mapUploadModalTitle"><i class="bi bi-layers me-2 text-info"></i>Harita / Kat Planı Yükle</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold small">İşlem Türü</label>
                    <select id="uploadMapType" class="form-select form-select-sm" onchange="toggleUploadBuildingSelect()">
                        <option value="floor">🏢 Seçili Binaya Yeni Kat Planı Ekle</option>
                        <option value="site">🗺️ Tersane Ana Harita Altlığını Değiştir (3D)</option>
                        <option value="camera_fov">📷 Kamera Görüş Açısı Haritasını Değiştir (2D)</option>
                    </select>
                </div>
                <div class="mb-3" id="uploadBuildingGroup">
                    <label class="form-label fw-bold small">Hangi Bina / Atölye?</label>
                    <select id="uploadBuildingId" class="form-select form-select-sm"></select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-8">
                        <label class="form-label fw-bold small">Plan / Kat Adı <span class="text-danger">*</span></label>
                        <input type="text" id="uploadMapName" class="form-control form-control-sm" required placeholder="Örn: Zemin Kat, 1. Kat, 2. Kat">
                    </div>
                    <div class="col-4" id="uploadFloorOrderGroup">
                        <label class="form-label fw-bold small">Kat Sırası</label>
                        <input type="number" id="uploadFloorOrder" class="form-control form-control-sm" value="0">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-bold small">Plan Görseli (PNG, JPG, WebP, SVG) <span class="text-danger">*</span></label>
                    <input type="file" id="uploadMapFile" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.svg" required>
                    <small class="text-muted">Yüksek çözünürlüklü planlar desteklenir (Maks. 25 MB).</small>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 py-2.5 px-4">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">İptal</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold px-4"><i class="bi bi-upload me-1"></i>Yükle ve Uygula</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2B: KAT PLANINI DÜZENLE -->
<div class="modal fade" id="editFloorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editFloorForm" class="modal-content border-0 shadow rounded-4" enctype="multipart/form-data">
            <div class="modal-header bg-dark text-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-warning"></i>Kat Planını Düzenle</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="editFloorId">
                <div class="row g-2 mb-3">
                    <div class="col-8">
                        <label class="form-label fw-bold small">Kat Adı <span class="text-danger">*</span></label>
                        <input type="text" id="editFloorName" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-bold small">Kat Sırası</label>
                        <input type="number" id="editFloorOrder" class="form-control form-control-sm" value="0">
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-bold small">Görseli Değiştir (Opsiyonel)</label>
                    <input type="file" id="editFloorFile" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.svg">
                    <small class="text-muted">Boş bırakırsanız mevcut kat planı görseli korunur.</small>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 py-2.5 px-4">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">İptal</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold px-4">Güncelle</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: BAĞLANTI ÇİZGİSİ OLUŞTUR -->
<div class="modal fade" id="linkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <form id="linkForm" class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-primary text-white border-0 py-2.5 px-3">
                <h6 class="modal-title fw-bold mb-0"><i class="bi bi-bezier2 me-1"></i>Bağlantı Detayı</h6>
                <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" id="linkFromId">
                <input type="hidden" id="linkToId">
                <div class="small fw-semibold text-dark mb-2 p-2 rounded bg-light border" id="linkEndpointsLabel"></div>
                <div class="mb-2">
                    <label class="form-label fw-bold small">Bağlantı Tipi</label>
                    <select id="linkType" class="form-select form-select-sm">
                        <option value="utp">🔵 UTP / Ethernet Kablosu</option>
                        <option value="fiber">🟠 Fiber Optik Hat</option>
                        <option value="p2p">🟣 P2P Kablosuz Link</option>
                        <option value="power">🟡 Enerji Hattı</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-bold small">Etiket (Opsiyonel)</label>
                    <input type="text" id="linkLabel" class="form-control form-control-sm" placeholder="Örn: 1G Fiber / Port 24">
                </div>
            </div>
            <div class="modal-footer bg-light border-0 py-2 px-3">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">İptal</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold">Bağla</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 4: ZABBIX API AYARLARI -->
<div class="modal fade" id="zabbixSettingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="zabbixSettingsForm" class="modal-content border-0 shadow rounded-4">
            <div class="modal-header bg-dark text-white border-0 py-3 px-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-activity me-2 text-success"></i>Zabbix Canlı Durum Ayarları</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="zbxEnabled" {{ $zabbixSettings['enabled'] ? 'checked' : '' }}>
                    <label class="form-check-label fw-bold small" for="zbxEnabled">Zabbix Canlı İzleme Entegrasyonu Aktif</label>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small">Zabbix Sunucu URL <span class="text-danger">*</span></label>
                    <input type="url" id="zbxUrl" class="form-control form-control-sm" value="{{ $zabbixSettings['url'] }}" placeholder="http://192.0.2.x/zabbix">
                    <small class="text-muted">Sistem sonuna <code>/api_jsonrpc.php</code> adresini otomatik ekler.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small">Kimlik Doğrulama Yöntemi</label>
                    <select id="zbxAuthType" class="form-select form-select-sm" onchange="toggleZbxAuthFields()">
                        <option value="token" @selected($zabbixSettings['auth_type'] === 'token')>API Token (Önerilen — Zabbix 5.4+)</option>
                        <option value="credentials" @selected($zabbixSettings['auth_type'] === 'credentials')>Kullanıcı Adı & Şifre</option>
                    </select>
                </div>
                <div class="mb-3" id="zbxTokenGroup">
                    <label class="form-label fw-bold small">Zabbix API Token</label>
                    <input type="password" id="zbxToken" class="form-control form-control-sm font-monospace" placeholder="{{ $zabbixSettings['has_token'] ? '•••••••• (Kayıtlı — değiştirmek için yeni token girin)' : 'Zabbix API Token yapıştırın' }}">
                </div>
                <div class="row g-2 mb-3 d-none" id="zbxCredsGroup">
                    <div class="col-6">
                        <label class="form-label fw-bold small">Kullanıcı Adı</label>
                        <input type="text" id="zbxUsername" class="form-control form-control-sm" value="{{ $zabbixSettings['username'] }}" placeholder="Admin">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold small">Şifre</label>
                        <input type="password" id="zbxPassword" class="form-control form-control-sm" placeholder="{{ $zabbixSettings['has_password'] ? '•••••••• (Kayıtlı)' : 'Şifre' }}">
                    </div>
                </div>
                <div id="zbxTestResult" class="alert small py-2 px-3 d-none mb-0"></div>
            </div>
            <div class="modal-footer bg-light border-0 py-2.5 px-4 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-success btn-sm fw-bold" onclick="testZabbixConnection()">
                    <i class="bi bi-plug me-1"></i>Bağlantıyı Test Et
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Kapat</button>
                    <button type="submit" class="btn btn-dark btn-sm fw-bold px-3">Kaydet</button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
.btn-xs { padding: 0.22rem 0.6rem; font-size: 11.5px; }
.cursor-pointer { cursor: pointer; }
.text-purple { color: #7c3aed !important; }
.sp-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; }

/* ── TARZ 1: OpsDock KURUMSAL KART & KOMUTA TABLOSU ── */
.sp-header-card {
    background: var(--ys-card, #fff);
    border: 1px solid var(--ys-border, #e5eaf1);
    border-radius: var(--ys-radius, 14px);
    box-shadow: var(--ys-shadow, 0 8px 24px rgba(15, 41, 76, .06));
    padding: 10px 14px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.sp-seg {
    display: inline-flex;
    background: #eaf0f8;
    padding: 3px;
    border-radius: 10px;
    border: 1px solid #dce5f2;
    gap: 2px;
}
.sp-seg button {
    border: none;
    background: transparent;
    color: #475569;
    padding: 5px 11px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all .15s ease;
}
.sp-seg button.active {
    background: var(--ys-navy, #071d38);
    color: #fff;
    box-shadow: 0 2px 6px rgba(7, 29, 56, .22);
}

.sp-mode-pill {
    display: inline-flex;
    background: #eaf0f8;
    padding: 3px;
    border-radius: 11px;
    border: 1.5px solid #cbd5e1;
    gap: 3px;
}
.sp-mode-pill button {
    border: none;
    background: transparent;
    padding: 5px 13px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all .16s ease;
}
.sp-mode-pill button.m-view {
    background: var(--ys-navy, #071d38);
    color: #fff;
    box-shadow: 0 2px 8px rgba(7, 29, 56, .25);
}
.sp-mode-pill button.m-edit {
    background: linear-gradient(135deg, var(--ys-blue, #0d5bd7), var(--ys-cyan, #23a9f2));
    color: #fff;
    box-shadow: 0 3px 12px rgba(13, 91, 215, .36);
}

.sp-btn {
    border: 1px solid var(--ys-border, #e5eaf1);
    background: #fff;
    color: var(--ys-text, #182230);
    padding: 6px 12px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all .15s;
}
.sp-btn:hover { background: #f8fafd; border-color: #cbd5e1; }
.sp-btn-soft-blue {
    background: rgba(13, 91, 215, .08);
    color: var(--ys-blue, #0d5bd7);
    border-color: rgba(13, 91, 215, .22);
}
.sp-btn-soft-blue:hover { background: rgba(13, 91, 215, .15); color: var(--ys-blue, #0d5bd7); }

.sp-badge-live {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 9px;
    border-radius: 99px;
    font-size: 11px;
    font-weight: 700;
    background: rgba(16, 185, 129, .12);
    color: #047857;
    border: 1px solid rgba(16, 185, 129, .28);
}
.sp-badge-live.sp-badge-muted {
    background: #f1f5f9;
    color: #64748b;
    border-color: #e2e8f0;
}
.sp-badge-off {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 9px;
    border-radius: 99px;
    font-size: 11px;
    font-weight: 700;
    background: rgba(239, 68, 68, .10);
    color: #b91c1c;
    border: 1px solid rgba(239, 68, 68, .25);
}
.sp-sdot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; background: #94a3b8; flex-shrink: 0; }
.sp-sdot.on { background: #10b981; box-shadow: 0 0 0 3px rgba(16, 185, 129, .18); }
.sp-sdot.off { background: #ef4444; box-shadow: 0 0 0 3px rgba(239, 68, 68, .18); }

/* 2 Sütunlu Ana Çalışma Alanı */
.sp-workbench {
    display: flex;
    gap: 12px;
    height: calc(100vh - 165px);
    min-height: 560px;
}
.sp-map-card {
    flex: 1;
    min-width: 0;
    background: var(--ys-card, #fff);
    border: 1px solid var(--ys-border, #e5eaf1);
    border-radius: var(--ys-radius, 14px);
    box-shadow: var(--ys-shadow, 0 8px 24px rgba(15, 41, 76, .06));
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.sp-map-topbar {
    padding: 8px 12px;
    border-bottom: 1px solid var(--ys-border, #e5eaf1);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    background: #fff;
}
.sp-edit-strip {
    background: linear-gradient(90deg, var(--ys-navy, #071d38), var(--ys-blue, #0d5bd7));
    color: #fff;
    padding: 7px 12px;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    border-bottom: 1px solid rgba(35, 169, 242, .35);
}
.sp-strip-btn {
    border: 1px solid rgba(255, 255, 255, .24);
    background: rgba(255, 255, 255, .11);
    color: #fff;
    padding: 4px 10px;
    border-radius: 7px;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all .15s;
}
.sp-strip-btn:hover, .sp-strip-btn.active {
    background: #fff;
    color: var(--ys-navy, #071d38);
    border-color: #fff;
}
.sp-strip-done {
    background: rgba(16, 185, 129, .24);
    border-color: rgba(16, 185, 129, .55);
}
#mapStageWrapper.sp-stage-editing {
    box-shadow: inset 0 0 0 3px var(--ys-cyan, #23a9f2);
}

/* Sağ Komuta Tablosu Kartı */
.sp-command-panel {
    width: 395px;
    flex-shrink: 0;
    background: var(--ys-card, #fff);
    border: 1px solid var(--ys-border, #e5eaf1);
    border-radius: var(--ys-radius, 14px);
    box-shadow: var(--ys-shadow, 0 8px 24px rgba(15, 41, 76, .06));
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.sp-panel-tabs {
    display: flex;
    background: #f8fafd;
    border-bottom: 1px solid var(--ys-border, #e5eaf1);
    padding: 4px 6px 0;
    gap: 4px;
    flex-shrink: 0;
}
.sp-panel-tab {
    flex: 1;
    border: none;
    background: transparent;
    padding: 8px 6px;
    font-size: 12px;
    font-weight: 700;
    color: var(--ys-muted, #718096);
    cursor: pointer;
    border-bottom: 2.5px solid transparent;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}
.sp-panel-tab.active {
    color: var(--ys-blue, #0d5bd7);
    border-bottom-color: var(--ys-blue, #0d5bd7);
    background: #fff;
    border-radius: 8px 8px 0 0;
}
.sp-panel-pane {
    display: none;
    flex: 1;
    min-height: 0;
    flex-direction: column;
}
.sp-panel-pane.active { display: flex; }
.sp-pane-controls {
    padding: 10px 12px;
    border-bottom: 1px solid var(--ys-border, #e5eaf1);
    background: #fbfcfe;
    display: flex;
    flex-direction: column;
    gap: 7px;
    flex-shrink: 0;
}
.sp-progress-track {
    height: 5px;
    background: #e5eaf1;
    border-radius: 99px;
    overflow: hidden;
}
.sp-progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--ys-blue, #0d5bd7), var(--ys-cyan, #23a9f2));
    border-radius: 99px;
    transition: width .25s ease;
}
.sp-table-scroll {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
}
.sp-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}
.sp-table th {
    text-align: left;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .45px;
    color: var(--ys-muted, #718096);
    padding: 7px 10px;
    background: #f8fafd;
    border-bottom: 1px solid var(--ys-border, #e5eaf1);
    position: sticky;
    top: 0;
    z-index: 2;
}
.sp-table td {
    padding: 7px 10px;
    border-bottom: 1px solid #f0f4f9;
    vertical-align: middle;
}
.sp-table tbody tr:hover td { background: #f3f7fd; }
.sp-table tbody tr.sp-row-selected td { background: rgba(13, 91, 215, .08); }
.sp-t-name { font-weight: 600; color: var(--ys-text, #182230); display: block; line-height: 1.25; max-width: 175px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sp-t-ip { font-size: 10.5px; color: var(--ys-muted, #718096); font-family: ui-monospace, SFMono-Regular, monospace; }
.sp-drag-pill {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 2px 7px;
    border-radius: 6px;
    font-size: 10.5px;
    font-weight: 600;
    background: rgba(13, 91, 215, .09);
    color: var(--ys-blue, #0d5bd7);
    border: 1px dashed rgba(13, 91, 215, .45);
    cursor: grab;
    white-space: nowrap;
}
.sp-drag-pill:hover { background: var(--ys-blue, #0d5bd7); color: #fff; border-style: solid; }
.sp-drag-pill.locked {
    background: #f1f5f9;
    color: #94a3b8;
    border: 1px solid #e2e8f0;
    cursor: pointer;
}
.sp-pane-footer {
    padding: 6px 12px;
    border-top: 1px solid var(--ys-border, #e5eaf1);
    background: #f8fafd;
    font-size: 11px;
    color: var(--ys-muted, #718096);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-shrink: 0;
}

/* Yerleşik Alt İnceleme Kartı */
.sp-inspector-dock {
    border-top: 2px solid var(--ys-blue, #0d5bd7);
    background: #fff;
    display: flex;
    flex-direction: column;
    max-height: 46%;
    flex-shrink: 0;
}
.sp-inspector-head {
    padding: 8px 12px;
    background: #f8fafd;
    border-bottom: 1px solid var(--ys-border, #e5eaf1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.sp-inspector-body {
    padding: 10px 12px;
    overflow-y: auto;
}

@media (max-width: 1199px) {
    .sp-workbench { flex-direction: column; height: auto; }
    .sp-map-card { min-height: 520px; }
    .sp-command-panel { width: 100%; height: 480px; }
}

.sp-filter-pill {
    background: #f8fafd;
    border: 1px solid var(--ys-border, #e5eaf1);
    color: #475569;
    font-weight: 600;
    border-radius: 999px;
}
.sp-filter-pill.active {
    background: var(--ys-navy, #071d38);
    border-color: var(--ys-navy, #071d38);
    color: #fff;
}
.sp-filter-pill.active i { color: #fff !important; }

/* Harita İşaretçileri */
.sp-marker {
    position: absolute;
    transform: translate(-50%, -50%);
    cursor: pointer;
    z-index: 20;
    transition: transform 0.12s ease, box-shadow 0.12s ease;
}
.sp-marker:hover { z-index: 40; transform: translate(-50%, -50%) scale(1.12); }
.sp-marker.selected { z-index: 45; transform: translate(-50%, -50%) scale(1.16); }

.sp-marker-dot {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 13px;
    border: 2.5px solid #fff;
    box-shadow: 0 3px 10px rgba(0,0,0,0.45);
    position: relative;
}

/* Zabbix Durum Halkaları */
.sp-status-ring {
    position: absolute;
    bottom: -3px;
    right: -3px;
    width: 11px;
    height: 11px;
    border-radius: 50%;
    border: 2px solid #fff;
}
.sp-status-online { background: #22c55e; }
.sp-status-offline {
    background: #ef4444;
    animation: spPulseRed 1.5s infinite;
}
.sp-status-unknown { background: #94a3b8; }

@keyframes spPulseRed {
    0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.8); }
    70% { box-shadow: 0 0 0 9px rgba(239, 68, 68, 0); }
    100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}

/* 100% Vektör Tersane & Deniz Pafta Izgarası */
.shipyard-vector-grid {
    background-color: #08111e;
    background-image:
        linear-gradient(to right, rgba(56, 189, 248, 0.05) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(56, 189, 248, 0.05) 1px, transparent 1px),
        linear-gradient(to right, rgba(56, 189, 248, 0.095) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(56, 189, 248, 0.095) 1px, transparent 1px);
    background-size: 30px 30px, 30px 30px, 150px 150px, 150px 150px;
}
.sp-vlayer-btn {
    background: rgba(15, 23, 42, 0.88);
    color: #94a3b8;
    border: 1px solid rgba(100, 116, 139, 0.45);
    backdrop-filter: blur(6px);
}
.sp-vlayer-btn.active {
    background: rgba(14, 165, 233, 0.24);
    color: #e0f2fe;
    border-color: rgba(56, 189, 248, 0.65);
}

/* 2D Kamera Görüş Konisi Stilleri (Statik, Animasyonsuz) */
.sp-fov-cone {
    transition: opacity 0.15s ease;
}
.sp-fov-cone-selected {
    filter: drop-shadow(0 0 6px rgba(56, 189, 248, 0.55));
}
.sp-fov-handle:hover {
    transform-box: fill-box;
    transform-origin: center;
    transform: scale(1.22);
}

/* İnteraktif Bina Kartı İşaretçisi */
.sp-building-pin {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 10px;
    background: rgba(15, 23, 42, 0.88);
    color: #fff;
    border: 2px solid #38bdf8;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.45);
    white-space: nowrap;
    font-size: 11.5px;
    font-weight: 700;
    backdrop-filter: blur(4px);
}
.sp-building-pin:hover {
    background: #0284c7;
    border-color: #fff;
}

.sp-marker-label {
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    margin-top: 3px;
    background: rgba(15, 23, 42, 0.86);
    color: #fff;
    font-size: 10px;
    font-weight: 600;
    padding: 1px 6px;
    border-radius: 4px;
    white-space: nowrap;
    pointer-events: none;
    box-shadow: 0 2px 6px rgba(0,0,0,0.35);
}
</style>

@push('scripts')
<script>
const CSRF_TOKEN = '{{ csrf_token() }}';
const ROUTES = {
    data: '{{ route("shipyard-plan.data") }}',
    storeMap: '{{ route("shipyard-plan.maps.store") }}',
    updateMap: '{{ url("/shipyard-plan/maps") }}',
    destroyMap: '{{ url("/shipyard-plan/maps") }}',
    storeItem: '{{ route("shipyard-plan.items.store") }}',
    updateItem: '{{ url("/shipyard-plan/items") }}',
    destroyItem: '{{ url("/shipyard-plan/items") }}',
    storeLink: '{{ route("shipyard-plan.links.store") }}',
    destroyLink: '{{ url("/shipyard-plan/links") }}',
    vectorLayout: '{{ route("shipyard-plan.vector-layout.save") }}',
    zabbixSettings: '{{ route("shipyard-plan.zabbix.settings") }}',
    zabbixTest: '{{ route("shipyard-plan.zabbix.test") }}',
    zabbixHosts: '{{ route("shipyard-plan.zabbix.hosts") }}',
    zabbixSync: '{{ route("shipyard-plan.zabbix.sync") }}',
    sync3dTo2d: '{{ route("shipyard-plan.sync-3d-to-2d") }}',
};

const TYPE_META = {
    camera:   { label: 'Kamera',          icon: 'bi-camera-video-fill', color: '#2563eb' },
    switch:   { label: 'Switch',          icon: 'bi-hdd-network-fill',  color: '#0891b2' },
    pole:     { label: 'Direk',           icon: 'bi-signpost-fill',     color: '#d97706' },
    building: { label: 'Bina / Atölye',   icon: 'bi-building-fill',     color: '#0f172a' },
    p2p:      { label: 'P2P Anten',       icon: 'bi-broadcast-pin',     color: '#7c3aed' },
    ap:       { label: 'Access Point',    icon: 'bi-wifi',              color: '#059669' },
    rack:     { label: 'Rack / Kabinet',  icon: 'bi-server',            color: '#475569' },
    other:    { label: 'Diğer Öğe',       icon: 'bi-gear-fill',         color: '#64748b' },
};

const LINK_COLORS = {
    utp:   '#3b82f6',
    fiber: '#f97316',
    p2p:   '#a855f7',
    power: '#eab308',
};

let state = {
    maps: [],
    items: [],
    links: [],
    viewMode: 'infra', // 'infra' (3D + binalar) | 'camera_fov' (2D sadece kameralar + görüş açıları)
    editEnabled: false, // false = Görüntüle (Kilitli), true = Düzenle
    activeMapId: null,
    activeBuildingId: null, // null = Ana Tersane Haritası
    selectedItemId: null,
    mode: 'view', // 'view' | 'add' | 'drag' | 'link'
    addPresetType: 'pole',
    linkStartItemId: null,
    showLinks: true,
    typeFilter: 'all',
    statusFilter: 'all',
    zoom: 1,
    panX: 0,
    panY: 0,
    isPanning: false,
    panStartX: 0,
    panStartY: 0,
    draggingItemId: null,
    draggingFovItemId: null,
    draggingFovHandleType: 'tip', // 'tip' | 'spread'
    zabbixHostsCache: null,
};

let itemModalInstance, mapUploadModalInstance, editFloorModalInstance, linkModalInstance, zabbixSettingsModalInstance;

document.addEventListener('DOMContentLoaded', () => {
    itemModalInstance = new bootstrap.Modal(document.getElementById('itemModal'));
    mapUploadModalInstance = new bootstrap.Modal(document.getElementById('mapUploadModal'));
    editFloorModalInstance = new bootstrap.Modal(document.getElementById('editFloorModal'));
    linkModalInstance = new bootstrap.Modal(document.getElementById('linkModal'));
    zabbixSettingsModalInstance = new bootstrap.Modal(document.getElementById('zabbixSettingsModal'));

    toggleZbxAuthFields();
    initViewportEvents();
    initVectorStage();
    initZabbixDragDrop();
    initForms();
    initSearch();
    loadPlanData().then(() => loadZabbixPalette(false));

    // Sayfa açıkken her 60 saniyede bir güncel Zabbix durumlarını sessizce yenile
    setInterval(() => {
        if (document.hidden) return;
        if (state.draggingItemId || state.draggingFovItemId || vState.drag) return;
        if (document.querySelector('.modal.show')) return;
        loadPlanData(true);
    }, 60000);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && state.mode !== 'view') {
            toggleMode('view');
        }
    });
});

async function loadPlanData(preserveActiveMap = true) {
    try {
        const res = await fetch(ROUTES.data, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (!json.success) return;

        state.maps = json.maps || [];
        state.items = json.items || [];
        state.links = json.links || [];
        if (json.vector_layout && typeof json.vector_layout === 'object') {
            if (Array.isArray(json.vector_layout.facilities)) vState.facilities = json.vector_layout.facilities;
            if (Array.isArray(json.vector_layout.ships)) vState.ships = json.vector_layout.ships;
            if (Array.isArray(json.vector_layout.cranes)) vState.cranes = json.vector_layout.cranes;
        }

        if (!preserveActiveMap || !state.activeMapId || !state.maps.find(m => m.id === state.activeMapId)) {
            const siteMap = state.maps.find(m => m.type === 'site') || state.maps[0];
            state.activeMapId = siteMap ? siteMap.id : null;
            state.activeBuildingId = null;
        }

        renderAll();
        if (state.selectedItemId) {
            const stillExists = state.items.find(i => i.id === state.selectedItemId);
            if (stillExists) openInspector(stillExists.id);
            else closeInspector();
        }
    } catch (err) {
        console.error('Tersane planı yüklenemedi:', err);
    }
}

function getActiveMap() {
    return state.maps.find(m => m.id === state.activeMapId) || null;
}

function getBuildingFloors(buildingId) {
    return state.maps
        .filter(m => m.type === 'floor' && Number(m.parent_building_item_id) === Number(buildingId))
        .sort((a, b) => (a.floor_order - b.floor_order) || (a.id - b.id));
}

function setEditMode(enabled) {
    state.editEnabled = Boolean(enabled);
    toggleMode('view');

    const btnView = document.getElementById('btnAppViewMode');
    const btnEdit = document.getElementById('btnAppEditMode');
    if (btnView) btnView.className = state.editEnabled ? '' : 'm-view';
    if (btnEdit) btnEdit.className = state.editEnabled ? 'm-edit' : '';

    document.getElementById('mapStageWrapper')?.classList.toggle('sp-stage-editing', state.editEnabled);

    document.querySelectorAll('.sp-edit-only').forEach(el => {
        el.classList.toggle('d-none', !state.editEnabled);
    });

    // 2D vektör görünümünde Taşı ve Bina butonları gizli (doğrudan sürüklenir / binalar vektör)
    const isCam = state.viewMode === 'camera_fov';
    document.getElementById('btnDragMode')?.classList.toggle('d-none', isCam || !state.editEnabled);
    document.getElementById('btnAddBuilding')?.classList.toggle('d-none', isCam || !state.editEnabled);

    const dragHint = document.getElementById('zbxDragHint');
    if (dragHint) {
        dragHint.textContent = state.editEnabled ? 'Haritaya sürükle → bırak' : 'Sürüklemek için Düzenle moduna geçin';
    }

    renderHeaderAndFloors();
    renderZabbixPaletteList();
    if (state.selectedItemId) {
        openInspector(state.selectedItemId);
    } else if (vState.selectedEntity) {
        openVectorEntityInspector(vState.selectedEntity.kind, vState.selectedEntity.id);
    } else {
        renderAll();
    }
}

function switchViewMode(viewMode) {
    state.viewMode = viewMode;
    state.activeBuildingId = null;
    closeInspector();
    toggleMode('view');

    const btnInfra = document.getElementById('btnViewInfra');
    const btnCam   = document.getElementById('btnViewCameraFov');
    const isCam    = viewMode === 'camera_fov';

    btnInfra?.classList.toggle('active', !isCam);
    btnCam?.classList.toggle('active', isCam);

    document.getElementById('btnLinkMode')?.classList.toggle('d-none', !state.editEnabled);
    document.getElementById('btnDragMode')?.classList.toggle('d-none', isCam || !state.editEnabled);
    document.getElementById('btnAddBuilding')?.classList.toggle('d-none', isCam || !state.editEnabled);
    document.getElementById('typeFilterBar')?.classList.remove('d-none');
    document.querySelector('#typeFilterBar [data-type="building"]')?.classList.toggle('d-none', isCam);

    document.getElementById('mapViewport').classList.toggle('d-none', isCam);
    document.getElementById('vectorFovStage').classList.toggle('d-none', !isCam);

    const targetMap = isCam
        ? state.maps.find(m => m.type === 'camera_fov')
        : state.maps.find(m => m.type === 'site');

    state.activeMapId = targetMap ? targetMap.id : null;
    state.typeFilter = 'all';
    state.statusFilter = 'all';
    document.querySelectorAll('#typeFilterBar .sp-filter-pill').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.type === 'all');
    });
    renderAll();
}

function renderAll() {
    renderHeaderAndFloors();
    renderStats();
    renderPlacedItemsTable();
    if (state.viewMode === 'camera_fov') {
        renderVectorFovStage();
    } else {
        renderCanvas();
    }
    renderZabbixPaletteList();
}

function renderHeaderAndFloors() {
    const titleEl = document.getElementById('activeMapTitle');
    const switcher = document.getElementById('floorSwitcherBar');
    const emptyNotice = document.getElementById('emptyFloorNotice');
    const imgEl = document.getElementById('mapBaseImage');

    if (state.activeBuildingId && state.viewMode === 'infra') {
        const building = state.items.find(i => i.id === state.activeBuildingId);
        const floors = getBuildingFloors(state.activeBuildingId);

        titleEl.innerHTML = `<button type="button" class="btn btn-sm btn-outline-secondary fw-bold me-2" onclick="goToSiteMap()"><i class="bi bi-arrow-left me-1"></i>Ana Harita</button> <i class="bi bi-building text-primary me-1"></i>${escapeHtml(building ? building.name : 'Bina')}`;
        switcher.classList.remove('d-none');
        switcher.classList.add('d-flex');

        let html = '';
        floors.forEach(fl => {
            const activeCls = fl.id === state.activeMapId ? 'btn-dark text-white' : 'btn-outline-secondary bg-white';
            html += `<button type="button" class="btn btn-xs fw-bold rounded-pill ${activeCls}" onclick="switchToMap(${fl.id})">${escapeHtml(fl.name)}</button>`;
        });
        if (state.editEnabled) {
            html += `<button type="button" class="btn btn-xs btn-outline-primary fw-bold rounded-pill bg-white" onclick="openUploadMapModal(true)"><i class="bi bi-plus-lg me-1"></i>Kat Ekle</button>`;
            if (state.activeMapId) {
                html += `<button type="button" class="btn btn-xs btn-outline-warning text-dark fw-bold rounded-pill bg-white" onclick="openEditFloorModal(${state.activeMapId})" title="Aktif katın adını, sırasını veya görselini düzenle"><i class="bi bi-pencil"></i></button>`;
                html += `<button type="button" class="btn btn-xs btn-outline-danger fw-bold rounded-pill bg-white" onclick="deleteActiveFloor(${state.activeMapId})" title="Aktif kat planını sil"><i class="bi bi-trash"></i></button>`;
            }
        }
        switcher.innerHTML = html;

        if (floors.length === 0) {
            emptyNotice.classList.remove('d-none');
            document.getElementById('emptyFloorTitle').textContent = `${building ? building.name : 'Bina'} — Henüz Kat Planı Eklenmedi`;
            imgEl.style.display = 'none';
            return;
        } else {
            emptyNotice.classList.add('d-none');
            imgEl.style.display = 'block';
        }
    } else {
        const activeMap = getActiveMap();
        titleEl.textContent = activeMap ? activeMap.name : 'Tersane Planı';
        switcher.classList.add('d-none');
        switcher.classList.remove('d-flex');
        emptyNotice.classList.add('d-none');
        imgEl.style.display = 'block';
    }

    const activeMap = getActiveMap();
    if (activeMap && imgEl.getAttribute('data-src') !== activeMap.image_path) {
        imgEl.setAttribute('data-src', activeMap.image_path);
        imgEl.onload = () => {
            fitImageToViewport();
            renderFovCones();
        };
        imgEl.src = activeMap.image_path;
    }
}

function renderStats() {
    const mapItems = state.items.filter(i => i.map_id === state.activeMapId);
    const total = mapItems.length;
    const online = mapItems.filter(i => i.zabbix_status === 'online').length;
    const offline = mapItems.filter(i => i.zabbix_status === 'offline').length;

    document.getElementById('statTotal').textContent = `${total} Öğe`;
    document.getElementById('statOnline').innerHTML = `<span class="sp-sdot on"></span>${online} Online`;
    document.getElementById('statOffline').innerHTML = `<span class="sp-sdot off"></span>${offline} Offline`;
    const tabCnt = document.getElementById('placedTabCount');
    if (tabCnt) tabCnt.textContent = total;
}

function renderFovCones() {
    if (state.viewMode === 'camera_fov') {
        renderVectorFovStage();
    }
}

function renderCanvas() {
    const markersLayer = document.getElementById('mapMarkersLayer');
    const linksSvg = document.getElementById('mapLinksSvg');
    renderFovCones();

    if (state.activeBuildingId && getBuildingFloors(state.activeBuildingId).length === 0) {
        markersLayer.innerHTML = '';
        linksSvg.innerHTML = '';
        return;
    }

    const mapItems = state.items.filter(i => i.map_id === state.activeMapId && (state.viewMode !== 'camera_fov' || i.type === 'camera'));
    const filteredItems = mapItems.filter(item => {
        if (state.typeFilter !== 'all' && item.type !== state.typeFilter) return false;
        if (state.statusFilter !== 'all' && item.zabbix_status !== state.statusFilter) return false;
        return true;
    });

    // 1. Render Topology Links (only in infra view)
    if (state.showLinks && state.viewMode !== 'camera_fov') {
        const mapLinks = state.links.filter(l => l.map_id === state.activeMapId);
        let svgHtml = '';
        mapLinks.forEach(link => {
            const from = mapItems.find(i => i.id === link.from_item_id);
            const to = mapItems.find(i => i.id === link.to_item_id);
            if (!from || !to) return;
            const color = link.color || LINK_COLORS[link.link_type] || '#3b82f6';
            const dash = link.link_type === 'p2p' ? '1.2,0.8' : (link.link_type === 'power' ? '0.6,0.6' : '');
            svgHtml += `<line x1="${from.x_percent}" y1="${from.y_percent}" x2="${to.x_percent}" y2="${to.y_percent}" stroke="${color}" stroke-width="0.35" stroke-opacity="0.9" ${dash ? `stroke-dasharray="${dash}"` : ''} vector-effect="non-scaling-stroke" />`;
        });
        linksSvg.innerHTML = svgHtml;
    } else {
        linksSvg.innerHTML = '';
    }

    // 2. Render Markers
    let html = '';
    filteredItems.forEach(item => {
        const meta = TYPE_META[item.type] || TYPE_META.other;
        const isSelected = item.id === state.selectedItemId;
        const isLinkStart = item.id === state.linkStartItemId;

        if (item.type === 'building') {
            const floors = getBuildingFloors(item.id);
            const floorIds = floors.map(f => f.id);
            const insideItems = state.items.filter(i => floorIds.includes(i.map_id));
            const onlineInside = insideItems.filter(i => i.zabbix_status === 'online').length;
            const offlineInside = insideItems.filter(i => i.zabbix_status === 'offline').length;
            const healthPill = insideItems.length > 0
                ? `<span class="badge ${offlineInside > 0 ? 'bg-danger' : 'bg-success'} text-white" style="font-size: 9.5px;" title="Bina içi cihaz sağlığı">${onlineInside}/${insideItems.length}</span>`
                : '';

            html += `
                <div class="sp-marker ${isSelected ? 'selected' : ''}"
                     data-item-id="${item.id}"
                     style="left: ${item.x_percent}%; top: ${item.y_percent}%;"
                     title="${escapeHtml(item.name)} — Çift tıklayarak bina kat planlarına girin">
                    <div class="sp-building-pin ${isLinkStart ? 'border-warning' : ''}">
                        <i class="bi bi-building-fill text-info"></i>
                        <span>${escapeHtml(item.name)}</span>
                        <span class="badge bg-info text-dark" style="font-size: 9.5px;">${floors.length} Kat</span>
                        ${healthPill}
                    </div>
                </div>
            `;
        } else {
            const statusClass = item.zabbix_status === 'online'
                ? 'sp-status-online'
                : (item.zabbix_status === 'offline' ? 'sp-status-offline' : 'sp-status-unknown');
            const bgColor = item.zabbix_status === 'offline' ? '#dc2626' : (item.zabbix_status === 'online' ? '#16a34a' : meta.color);

            html += `
                <div class="sp-marker ${isSelected ? 'selected' : ''}"
                     data-item-id="${item.id}"
                     style="left: ${item.x_percent}%; top: ${item.y_percent}%;"
                     title="${escapeHtml(item.name)} ${item.ip_address ? '(' + item.ip_address + ')' : ''}">
                    <div class="sp-marker-dot" style="background: ${bgColor}; ${isLinkStart ? 'outline: 3px solid #facc15;' : ''}">
                        <i class="bi ${meta.icon}"></i>
                        <span class="sp-status-ring ${statusClass}"></span>
                    </div>
                    <div class="sp-marker-label">${escapeHtml(item.code || item.name)}</div>
                </div>
            `;
        }
    });

    markersLayer.innerHTML = html;
    bindMarkerEvents();
}

function bindMarkerEvents() {
    document.querySelectorAll('#mapMarkersLayer .sp-marker').forEach(el => {
        const itemId = Number(el.dataset.itemId);
        const item = state.items.find(i => i.id === itemId);
        if (!item) return;

        el.addEventListener('mousedown', (e) => {
            if (state.mode === 'drag') {
                e.stopPropagation();
                state.draggingItemId = itemId;
                el.style.cursor = 'grabbing';
            }
        });

        el.addEventListener('click', (e) => {
            e.stopPropagation();
            if (state.mode === 'drag') return;

            if (state.mode === 'link') {
                handleLinkClick(itemId);
                return;
            }

            openInspector(itemId);
        });

        if (item.type === 'building') {
            el.addEventListener('dblclick', (e) => {
                e.stopPropagation();
                if (state.mode === 'view') {
                    enterBuilding(itemId);
                }
            });
        }
    });
}

function initViewportEvents() {
    const viewport = document.getElementById('mapViewport');
    const transformLayer = document.getElementById('mapTransformLayer');

    // Wheel Zoom
    viewport.addEventListener('wheel', (e) => {
        e.preventDefault();
        const delta = e.deltaY < 0 ? 0.15 : -0.15;
        zoomMap(delta);
    }, { passive: false });

    // Panning or Placement
    viewport.addEventListener('mousedown', (e) => {
        if (state.mode === 'add') return;
        if (state.draggingItemId || state.draggingFovItemId) return;
        state.isPanning = true;
        state.panStartX = e.clientX - state.panX;
        state.panStartY = e.clientY - state.panY;
        viewport.style.cursor = 'grabbing';
    });

    window.addEventListener('mousemove', (e) => {
        if (state.draggingFovItemId) {
            const img = document.getElementById('mapBaseImage');
            const rect = img.getBoundingClientRect();
            const cam = state.items.find(i => i.id === state.draggingFovItemId);
            if (!cam || rect.width <= 0 || rect.height <= 0) return;

            const camScreenX = rect.left + (Number(cam.x_percent) / 100) * rect.width;
            const camScreenY = rect.top + (Number(cam.y_percent) / 100) * rect.height;
            const dx = e.clientX - camScreenX;
            const dy = e.clientY - camScreenY;

            let angleDeg = (Math.atan2(dy, dx) * 180) / Math.PI;
            if (angleDeg < 0) angleDeg += 360;

            if (state.draggingFovHandleType === 'spread') {
                // Mevcut bakış yönünden fare açısına olan farkı 2 ile çarp (simetrik görüş genişliği)
                let diff = Math.abs(angleDeg - Number(cam.fov_angle ?? 0));
                if (diff > 180) diff = 360 - diff;
                const newSpread = Math.max(15, Math.min(350, Math.round(diff * 2)));
                cam.fov_spread = newSpread;
                renderFovCones();

                const sprSlider = document.getElementById('fovSpreadSlider');
                const sprVal = document.getElementById('fovSpreadVal');
                if (sprSlider) sprSlider.value = cam.fov_spread;
                if (sprVal) sprVal.textContent = `${cam.fov_spread}°`;
            } else {
                const distPx = Math.sqrt(dx * dx + dy * dy);
                const rangePct = Math.max(2, Math.min(45, (distPx / rect.width) * 100));

                cam.fov_angle = Math.round(angleDeg);
                cam.fov_range = Number(rangePct.toFixed(1));
                renderFovCones();

                const angSlider = document.getElementById('fovAngleSlider');
                const angVal = document.getElementById('fovAngleVal');
                const rngSlider = document.getElementById('fovRangeSlider');
                const rngVal = document.getElementById('fovRangeVal');
                if (angSlider) angSlider.value = cam.fov_angle;
                if (angVal) angVal.textContent = `${cam.fov_angle}°`;
                if (rngSlider) rngSlider.value = cam.fov_range;
                if (rngVal) rngVal.textContent = `${cam.fov_range}%`;
            }
            return;
        }

        if (state.draggingItemId) {
            const rect = document.getElementById('mapBaseImage').getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return;
            const xPct = Math.max(0.5, Math.min(99.5, ((e.clientX - rect.left) / rect.width) * 100));
            const yPct = Math.max(0.5, Math.min(99.5, ((e.clientY - rect.top) / rect.height) * 100));
            const el = document.querySelector(`.sp-marker[data-item-id="${state.draggingItemId}"]`);
            if (el) {
                el.style.left = `${xPct.toFixed(3)}%`;
                el.style.top = `${yPct.toFixed(3)}%`;
            }
            const item = state.items.find(i => i.id === state.draggingItemId);
            if (item) {
                item.x_percent = Number(xPct.toFixed(3));
                item.y_percent = Number(yPct.toFixed(3));
                renderFovCones();
            }
            return;
        }

        if (!state.isPanning) return;
        state.panX = e.clientX - state.panStartX;
        state.panY = e.clientY - state.panStartY;
        applyTransform();
    });

    window.addEventListener('mouseup', async () => {
        if (state.draggingFovItemId) {
            const camId = state.draggingFovItemId;
            state.draggingFovItemId = null;
            const cam = state.items.find(i => i.id === camId);
            if (cam) {
                await saveItemFov(cam.id, cam.fov_angle, cam.fov_spread, cam.fov_range, cam.fov_color);
            }
        }
        if (state.draggingItemId) {
            const movedId = state.draggingItemId;
            state.draggingItemId = null;
            const item = state.items.find(i => i.id === movedId);
            if (item) {
                await saveItemCoordinates(item.id, item.x_percent, item.y_percent);
                renderCanvas();
            }
        }
        if (state.isPanning) {
            state.isPanning = false;
            viewport.style.cursor = state.mode === 'add' ? 'crosshair' : 'grab';
        }
    });

    // Click on empty map area (in 'add' mode places item; in 'view' mode closes inspector)
    viewport.addEventListener('click', (e) => {
        if (state.mode === 'add') {
            const img = document.getElementById('mapBaseImage');
            const rect = img.getBoundingClientRect();
            if (e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom) return;

            const xPct = (((e.clientX - rect.left) / rect.width) * 100).toFixed(3);
            const yPct = (((e.clientY - rect.top) / rect.height) * 100).toFixed(3);
            openItemModal(null, xPct, yPct, state.addPresetType || 'pole');
            return;
        }
        if (state.selectedItemId && !e.target.closest('.sp-marker')) {
            closeInspector();
        }
    });
}

function fitImageToViewport() {
    const viewport = document.getElementById('mapViewport');
    const img = document.getElementById('mapBaseImage');
    if (!img.naturalWidth || !viewport.clientWidth) return;

    const scaleX = viewport.clientWidth / img.naturalWidth;
    const scaleY = viewport.clientHeight / img.naturalHeight;
    state.zoom = Math.min(scaleX, scaleY);
    state.panX = 0;
    state.panY = 0;
    applyTransform();
}

function zoomMap(delta) {
    if (state.viewMode === 'camera_fov') {
        vState.zoom = Math.max(0.5, Math.min(3.5, vState.zoom + delta));
        applyVectorTransform();
        return;
    }
    state.zoom = Math.max(0.2, Math.min(4.0, state.zoom + delta));
    applyTransform();
}

function resetView() {
    if (state.viewMode === 'camera_fov') {
        vState.zoom = 1;
        vState.panX = 0;
        vState.panY = 0;
        applyVectorTransform();
        return;
    }
    fitImageToViewport();
}

function applyTransform() {
    const layer = document.getElementById('mapTransformLayer');
    layer.style.transform = `translate(${state.panX}px, ${state.panY}px) scale(${state.zoom})`;
}

function toggleFullscreen() {
    const el = document.getElementById('mapStageWrapper');
    if (!document.fullscreenElement) {
        el.requestFullscreen?.();
    } else {
        document.exitFullscreen?.();
    }
}

function toggleMode(newMode, presetType = null) {
    if (newMode === 'add' && presetType) {
        if (state.mode === 'add' && state.addPresetType === presetType) {
            state.mode = 'view';
        } else {
            state.mode = 'add';
            state.addPresetType = presetType;
        }
    } else {
        state.mode = (state.mode === newMode && newMode !== 'view') ? 'view' : newMode;
    }
    state.linkStartItemId = null;

    ['btnAddPole', 'btnAddBuilding', 'btnDragMode', 'btnLinkMode'].forEach(id => {
        document.getElementById(id)?.classList.remove('active');
    });

    const banner = document.getElementById('modeBanner');
    const bannerText = document.getElementById('modeBannerText');
    const viewport = document.getElementById('mapViewport');
    const vSvg = document.getElementById('vectorYardSvg');

    if (state.mode === 'add') {
        const isBld = state.addPresetType === 'building';
        document.getElementById(isBld ? 'btnAddBuilding' : 'btnAddPole')?.classList.add('active');
        banner.classList.remove('d-none');
        banner.classList.add('d-flex');
        bannerText.innerHTML = isBld
            ? '<i class="bi bi-building-add me-1"></i> <strong>Bina / Atölye Ekleme:</strong> Haritada eklemek istediğiniz noktaya tıklayın.'
            : '<i class="bi bi-signpost-2-fill me-1"></i> <strong>Direk Ekleme:</strong> Haritada direği yerleştirmek istediğiniz noktaya tıklayın.';
        viewport.style.cursor = 'crosshair';
        if (vSvg) vSvg.style.cursor = 'crosshair';
    } else if (state.mode === 'drag') {
        document.getElementById('btnDragMode')?.classList.add('active');
        banner.classList.remove('d-none');
        banner.classList.add('d-flex');
        bannerText.innerHTML = '<i class="bi bi-arrows-move me-1"></i> <strong>Taşıma Modu:</strong> Herhangi bir öğeyi tutup yeni konumuna sürükleyin, bıraktığınızda otomatik kaydedilir.';
        viewport.style.cursor = 'default';
    } else if (state.mode === 'link') {
        document.getElementById('btnLinkMode')?.classList.add('active');
        banner.classList.remove('d-none');
        banner.classList.add('d-flex');
        bannerText.innerHTML = '<i class="bi bi-bezier2 me-1"></i> <strong>Bağlantı Çizme Modu:</strong> Önce 1. öğeye (ör. Switch/Direk), ardından 2. öğeye (ör. Kamera/P2P) tıklayın.';
        viewport.style.cursor = 'pointer';
    } else {
        banner.classList.add('d-none');
        banner.classList.remove('d-flex');
        viewport.style.cursor = 'grab';
        if (vSvg) vSvg.style.cursor = 'grab';
    }
    if (state.viewMode === 'camera_fov') renderVectorFovStage();
    else renderCanvas();
}

function toggleLinksVisibility() {
    state.showLinks = !state.showLinks;
    const badge = document.getElementById('linksToggleState');
    if (badge) {
        badge.textContent = state.showLinks ? 'Açık' : 'Kapalı';
        badge.className = state.showLinks ? 'badge bg-primary-subtle text-primary' : 'badge bg-secondary-subtle text-secondary';
    }
    if (state.viewMode === 'camera_fov') renderVectorFovStage();
    else renderCanvas();
}

function setTypeFilter(type) {
    state.typeFilter = type;
    document.querySelectorAll('#typeFilterBar .sp-filter-pill').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.type === type);
    });
    if (state.viewMode === 'camera_fov') renderVectorFovStage();
    else renderCanvas();
}

function toggleStatusFilter(status) {
    state.statusFilter = state.statusFilter === status ? 'all' : status;
    if (state.viewMode === 'camera_fov') renderVectorFovStage();
    else renderCanvas();
}

function enterBuilding(buildingId) {
    state.activeBuildingId = Number(buildingId);
    const floors = getBuildingFloors(buildingId);
    state.activeMapId = floors.length > 0 ? floors[0].id : null;
    closeInspector();
    toggleMode('view');
    renderAll();
}

function goToSiteMap() {
    const siteMap = state.maps.find(m => m.type === 'site');
    state.activeBuildingId = null;
    state.activeMapId = siteMap ? siteMap.id : null;
    closeInspector();
    toggleMode('view');
    renderAll();
}

function switchToMap(mapId) {
    state.activeMapId = Number(mapId);
    closeInspector();
    renderAll();
}

function openInspector(itemId) {
    const item = state.items.find(i => i.id === itemId);
    if (!item) return;

    state.selectedItemId = itemId;
    document.getElementById('inspectorCol').classList.remove('d-none');
    updateLayoutColumns();

    const meta = TYPE_META[item.type] || TYPE_META.other;
    const iconEl = document.getElementById('inspIcon');
    iconEl.style.background = `${meta.color}18`;
    iconEl.style.color = meta.color;
    iconEl.innerHTML = `<i class="bi ${meta.icon} fs-6"></i>`;
    document.getElementById('inspName').textContent = item.name;
    document.getElementById('inspTypeLabel').textContent = `${meta.label}${item.code ? ' • ' + item.code : ''}`;

    const parent = item.parent_item_id ? state.items.find(i => i.id === item.parent_item_id) : null;
    const children = state.items.filter(i => i.parent_item_id === item.id);
    const itemLinks = state.links.filter(l => l.from_item_id === item.id || l.to_item_id === item.id);

    const statusBadge = item.zabbix_status === 'online'
        ? '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i>Çevrimiçi (Online)</span>'
        : (item.zabbix_status === 'offline'
            ? '<span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-x-circle-fill me-1"></i>Çevrimdışı (Offline)</span>'
            : '<span class="badge bg-light text-secondary border">Zabbix Eşleşmedi</span>');

    let bodyHtml = '';

    if (item.type === 'building') {
        const floors = getBuildingFloors(item.id);
        bodyHtml += `
            <div class="d-grid gap-2 mb-3">
                <button type="button" class="btn btn-primary btn-sm fw-bold rounded-3" onclick="enterBuilding(${item.id})">
                    <i class="bi bi-door-open me-1"></i>Bina İçine Gir (${floors.length} Kat Planı)
                </button>
                ${state.editEnabled ? `
                <button type="button" class="btn btn-outline-primary btn-sm fw-bold rounded-3" onclick="state.activeBuildingId = ${item.id}; openUploadMapModal(true)">
                    <i class="bi bi-plus-circle me-1"></i>Bu Binaya Kat Planı Yükle
                </button>` : ''}
            </div>
        `;
    }

    if (item.type === 'pole' && state.viewMode === 'camera_fov' && state.editEnabled) {
        bodyHtml += `
            <div class="alert alert-light border small py-2 px-2.5 mb-2.5 d-flex flex-column gap-1.5">
                <div class="text-muted"><i class="bi bi-broadcast text-primary me-1"></i>Bu direğe kamera/anten bağlamak için sağdaki <strong>Zabbix Havuzu</strong> tablosundan cihazı doğrudan bu direğin üzerine sürükleyin (otomatik yapışır).</div>
                <button type="button" class="btn btn-xs btn-outline-primary fw-bold align-self-start" onclick="switchRightTab('zabbix')">
                    <i class="bi bi-hdd-rack-fill me-1"></i>Zabbix Havuzunu Göster
                </button>
            </div>
        `;
    }

    if (['camera', 'p2p'].includes(item.type) && state.viewMode === 'camera_fov' && state.editEnabled) {
        const isAnt = item.type === 'p2p';
        const ang = Math.round(Number(item.fov_angle ?? 0));
        const spr = Math.round(Number(item.fov_spread ?? (isAnt ? 32 : 65)));
        const rng = Number(item.fov_range ?? (isAnt ? 16 : 9));
        const col = item.fov_color || '';
        const presetsHtml = isAnt
            ? `
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="setFovPreset(${item.id}, 32)">32° EST350</button>
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="setFovPreset(${item.id}, 60)">60° Sektör</button>
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="setFovPreset(${item.id}, 110)">110° Sektör</button>
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="setFovPreset(${item.id}, 360)">360° Omni</button>
              `
            : `
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="setFovPreset(${item.id}, 45)">45° Dar</button>
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="setFovPreset(${item.id}, 75)">75° Std</button>
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="setFovPreset(${item.id}, 110)">110° Geniş</button>
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="setFovPreset(${item.id}, 360)">360° PTZ</button>
              `;

        bodyHtml += `
            <div class="mb-3 p-2.5 rounded-3 border bg-light">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold text-dark"><i class="bi ${isAnt ? 'bi-broadcast-pin text-purple' : 'bi-eye-fill text-primary'} me-1"></i>${isAnt ? 'Anten Işın Açısı (RF)' : 'Kamera Görüş Açısı'}</span>
                    <small class="text-muted">Sarı ucu sürükleyin</small>
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted fw-semibold">Bakış Yönü</span>
                        <strong id="fovAngleVal">${ang}°</strong>
                    </div>
                    <input type="range" id="fovAngleSlider" class="form-range" min="0" max="360" step="1" value="${ang}"
                        oninput="updateCameraFovLive(${item.id}, this.value, null, null, null)"
                        onchange="saveItemFovFromState(${item.id})">
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted fw-semibold">Açı Genişliği</span>
                        <strong id="fovSpreadVal">${spr}°</strong>
                    </div>
                    <input type="range" id="fovSpreadSlider" class="form-range" min="10" max="360" step="1" value="${spr}"
                        oninput="updateCameraFovLive(${item.id}, null, this.value, null, null)"
                        onchange="saveItemFovFromState(${item.id})">
                    <div class="d-flex flex-wrap gap-1 mt-1">${presetsHtml}</div>
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <span class="text-muted fw-semibold">Menzil / Mesafe</span>
                        <strong id="fovRangeVal">${Math.round((rng / 100) * V_WIDTH * V_METERS_PER_PX)} m (${rng}%)</strong>
                    </div>
                    <input type="range" id="fovRangeSlider" class="form-range" min="2" max="45" step="0.5" value="${rng}"
                        oninput="updateCameraFovLive(${item.id}, null, null, this.value, null)"
                        onchange="saveItemFovFromState(${item.id})">
                </div>

                <div>
                    <div class="text-muted fw-semibold small mb-1">Koni Rengi</div>
                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                        <button type="button" class="btn btn-xs ${col === '' ? 'btn-dark' : 'btn-outline-secondary bg-white'}" onclick="setFovColor(${item.id}, '')">Otomatik</button>
                        <button type="button" class="btn btn-xs rounded-circle p-0 border" style="width:20px;height:20px;background:#38bdf8;" onclick="setFovColor(${item.id}, '#38bdf8')" title="Mavi"></button>
                        <button type="button" class="btn btn-xs rounded-circle p-0 border" style="width:20px;height:20px;background:#22c55e;" onclick="setFovColor(${item.id}, '#22c55e')" title="Yeşil"></button>
                        <button type="button" class="btn btn-xs rounded-circle p-0 border" style="width:20px;height:20px;background:#f59e0b;" onclick="setFovColor(${item.id}, '#f59e0b')" title="Turuncu"></button>
                        <button type="button" class="btn btn-xs rounded-circle p-0 border" style="width:20px;height:20px;background:#a855f7;" onclick="setFovColor(${item.id}, '#a855f7')" title="Mor"></button>
                        <button type="button" class="btn btn-xs rounded-circle p-0 border" style="width:20px;height:20px;background:#ef4444;" onclick="setFovColor(${item.id}, '#ef4444')" title="Kırmızı"></button>
                    </div>
                </div>
            </div>
        `;
    }

    bodyHtml += `
        <div class="mb-3">
            <div class="text-muted fw-semibold mb-1">Zabbix Canlı Durum</div>
            <div>${statusBadge}</div>
            ${item.zabbix_host_name ? `<small class="text-muted d-block mt-1">Host: <strong>${escapeHtml(item.zabbix_host_name)}</strong></small>` : ''}
        </div>
        <div class="row g-2 mb-3">
            <div class="col-6">
                <div class="text-muted fw-semibold">IP Adresi</div>
                <div class="font-monospace fw-bold text-dark">${escapeHtml(item.ip_address || '—')}</div>
            </div>
            <div class="col-6">
                <div class="text-muted fw-semibold">Port / Hat</div>
                <div class="fw-semibold text-dark">${escapeHtml(item.port_info || '—')}</div>
            </div>
            <div class="col-6">
                <div class="text-muted fw-semibold">Model</div>
                <div class="text-dark">${escapeHtml(item.model_info || '—')}</div>
            </div>
            <div class="col-6">
                <div class="text-muted fw-semibold">MAC</div>
                <div class="font-monospace text-dark">${escapeHtml(item.mac_address || '—')}</div>
            </div>
        </div>
    `;

    if (parent) {
        bodyHtml += `
            <div class="mb-3 p-2 rounded-3 bg-light border">
                <div class="text-muted fw-semibold mb-1">Bağlı Olduğu Direk / Switch</div>
                <a href="javascript:void(0)" class="fw-bold text-primary text-decoration-none" onclick="focusOnItem(${parent.id})">
                    <i class="bi bi-arrow-up-right-circle me-1"></i>${escapeHtml(parent.name)} ${parent.code ? '(' + escapeHtml(parent.code) + ')' : ''}
                </a>
            </div>
        `;
    }

    if (children.length > 0) {
        bodyHtml += `<div class="mb-3"><div class="text-muted fw-semibold mb-1">Bağlı Cihazlar (${children.length})</div><div class="list-group list-group-flush border rounded-3">`;
        children.forEach(ch => {
            const dotCls = ch.zabbix_status === 'online' ? 'bg-success' : (ch.zabbix_status === 'offline' ? 'bg-danger' : 'bg-secondary');
            bodyHtml += `
                <button type="button" class="list-group-item list-group-item-action py-1.5 px-2.5 d-flex align-items-center justify-content-between small" onclick="focusOnItem(${ch.id})">
                    <span><span class="sp-dot ${dotCls} me-1.5"></span>${escapeHtml(ch.name)}</span>
                    <small class="text-muted font-monospace">${escapeHtml(ch.ip_address || '')}</small>
                </button>
            `;
        });
        bodyHtml += `</div></div>`;
    }

    if (itemLinks.length > 0) {
        bodyHtml += `<div class="mb-3"><div class="text-muted fw-semibold mb-1">Topoloji Bağlantıları (${itemLinks.length})</div><div class="d-flex flex-column gap-1">`;
        itemLinks.forEach(l => {
            const otherId = l.from_item_id === item.id ? l.to_item_id : l.from_item_id;
            const other = state.items.find(i => i.id === otherId);
            if (!other) return;
            bodyHtml += `
                <div class="d-flex align-items-center justify-content-between p-1.5 px-2 rounded bg-light border">
                    <span class="small"><strong>${l.link_type.toUpperCase()}</strong> &rarr; ${escapeHtml(other.name)} ${l.label ? '(' + escapeHtml(l.label) + ')' : ''}</span>
                    ${state.editEnabled ? `<button type="button" class="btn btn-xs btn-outline-danger py-0 px-1.5" onclick="deleteLink(${l.id})" title="Bağlantıyı Sil"><i class="bi bi-x"></i></button>` : ''}
                </div>
            `;
        });
        bodyHtml += `</div></div>`;
    }

    if (item.notes) {
        bodyHtml += `<div class="mb-3"><div class="text-muted fw-semibold mb-1">Notlar</div><div class="p-2 rounded bg-light border text-dark">${escapeHtml(item.notes)}</div></div>`;
    }

    if (state.editEnabled) {
        bodyHtml += `
            <div class="d-flex gap-2 pt-2 border-top">
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold flex-fill" onclick="openItemModal(${item.id})"><i class="bi bi-pencil me-1"></i>Düzenle</button>
                <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="deleteItem(${item.id})"><i class="bi bi-trash"></i></button>
            </div>
        `;
    }

    document.getElementById('inspectorBody').innerHTML = bodyHtml;
    if (state.viewMode === 'camera_fov') {
        renderVectorFovStage();
    } else {
        renderCanvas();
    }
}

function closeInspector() {
    state.selectedItemId = null;
    if (typeof vState !== 'undefined') vState.selectedEntity = null;
    document.getElementById('inspectorCol').classList.add('d-none');
    updateLayoutColumns();
    if (state.viewMode === 'camera_fov') {
        renderVectorFovStage();
    } else {
        renderCanvas();
    }
}

function focusOnItem(itemId) {
    const item = state.items.find(i => i.id === itemId);
    if (!item) return;

    const targetMap = state.maps.find(m => m.id === item.map_id);
    if (targetMap) {
        if (targetMap.type === 'camera_fov') {
            switchViewMode('camera_fov');
        } else {
            if (state.viewMode !== 'infra') switchViewMode('infra');
            if (targetMap.type === 'floor') {
                state.activeBuildingId = targetMap.parent_building_item_id;
                state.activeMapId = targetMap.id;
            } else {
                state.activeBuildingId = null;
                state.activeMapId = targetMap.id;
            }
            renderAll();
        }
    }
    openInspector(item.id);
}

function openItemModal(editItemId = null, xPct = 50, yPct = 50, forcedType = null, forcedParentId = null) {
    const form = document.getElementById('itemForm');
    form.reset();

    // Parent dropdown seçenekleri (tüm direk, switch, bina, rack, p2p)
    const parentSelect = document.getElementById('itemParentId');
    let pHtml = '<option value="">— Bağımsız / Yok —</option>';
    state.items
        .filter(i => ['pole', 'switch', 'building', 'rack', 'p2p'].includes(i.type) && i.id !== editItemId)
        .forEach(p => {
            const m = TYPE_META[p.type] || TYPE_META.other;
            pHtml += `<option value="${p.id}">[${m.label}] ${escapeHtml(p.name)} ${p.code ? '(' + escapeHtml(p.code) + ')' : ''}</option>`;
        });
    parentSelect.innerHTML = pHtml;

    const typeSel = document.getElementById('itemType');
    const zbxNotice = document.getElementById('itemModalZabbixOnlyNotice');
    typeSel.disabled = false;

    if (editItemId) {
        const item = state.items.find(i => i.id === editItemId);
        if (!item) return;
        zbxNotice?.classList.add('d-none');
        typeSel.querySelectorAll('option[data-zbx-only="1"]').forEach(opt => opt.hidden = false);
        document.getElementById('itemModalTitle').innerHTML = '<i class="bi bi-pencil-square me-2 text-info"></i>Öğeyi Düzenle';
        document.getElementById('itemId').value = item.id;
        document.getElementById('itemX').value = item.x_percent;
        document.getElementById('itemY').value = item.y_percent;
        typeSel.value = item.type;
        if (['camera', 'switch', 'p2p', 'ap'].includes(item.type)) {
            typeSel.disabled = true;
        }
        document.getElementById('itemName').value = item.name;
        document.getElementById('itemCode').value = item.code || '';
        document.getElementById('itemParentId').value = item.parent_item_id || '';
        document.getElementById('itemIp').value = item.ip_address || '';
        document.getElementById('itemPort').value = item.port_info || '';
        document.getElementById('itemModel').value = item.model_info || '';
        document.getElementById('itemMac').value = item.mac_address || '';
        document.getElementById('itemNotes').value = item.notes || '';

        const zbxSel = document.getElementById('itemZabbixHost');
        if (item.zabbix_host_id) {
            zbxSel.innerHTML = `<option value="">— Otomatik (IP Adresine Göre) —</option><option value="${item.zabbix_host_id}" selected>${escapeHtml(item.zabbix_host_name || item.zabbix_host_id)}</option>`;
        }
    } else {
        // Yerel kamera/switch/P2P/AP ekleme kapalı — sadece fiziksel yapılar (Direk, Bina, Rack) eklenebilir
        zbxNotice?.classList.remove('d-none');
        typeSel.querySelectorAll('option[data-zbx-only="1"]').forEach(opt => opt.hidden = true);
        const safeType = ['pole', 'building', 'rack', 'other'].includes(forcedType) ? forcedType : 'pole';
        document.getElementById('itemModalTitle').innerHTML = safeType === 'building'
            ? '<i class="bi bi-building-add me-2 text-info"></i>Yeni Bina / Atölye Ekle'
            : '<i class="bi bi-signpost-2-fill me-2 text-info"></i>Yeni Yapısal Öğe (Direk / Kabinet) Ekle';
        document.getElementById('itemId').value = '';
        document.getElementById('itemX').value = xPct;
        document.getElementById('itemY').value = yPct;
        typeSel.value = safeType;
        if (forcedParentId) {
            document.getElementById('itemParentId').value = forcedParentId;
        }
    }

    itemModalInstance.show();
}

function handleLinkClick(itemId) {
    if (!state.linkStartItemId) {
        state.linkStartItemId = itemId;
        renderCanvas();
        return;
    }
    if (state.linkStartItemId === itemId) return;

    const from = state.items.find(i => i.id === state.linkStartItemId);
    const to = state.items.find(i => i.id === itemId);
    if (!from || !to) return;

    document.getElementById('linkFromId').value = from.id;
    document.getElementById('linkToId').value = to.id;
    document.getElementById('linkEndpointsLabel').textContent = `${from.name}  ⟷  ${to.name}`;
    document.getElementById('linkLabel').value = '';
    linkModalInstance.show();
}

function initForms() {
    // 1. Öğe Kaydet
    document.getElementById('itemForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('itemId').value;
        const zbxSel = document.getElementById('itemZabbixHost');
        const zbxHostId = zbxSel.value || null;
        const zbxHostName = zbxHostId ? (zbxSel.options[zbxSel.selectedIndex]?.text || '') : null;

        const payload = {
            map_id: state.activeMapId,
            type: document.getElementById('itemType').value,
            name: document.getElementById('itemName').value,
            code: document.getElementById('itemCode').value || null,
            x_percent: Number(document.getElementById('itemX').value),
            y_percent: Number(document.getElementById('itemY').value),
            parent_item_id: document.getElementById('itemParentId').value || null,
            ip_address: document.getElementById('itemIp').value || null,
            port_info: document.getElementById('itemPort').value || null,
            model_info: document.getElementById('itemModel').value || null,
            mac_address: document.getElementById('itemMac').value || null,
            zabbix_host_id: zbxHostId,
            zabbix_host_name: zbxHostName,
            notes: document.getElementById('itemNotes').value || null,
        };

        const url = id ? `${ROUTES.updateItem}/${id}` : ROUTES.storeItem;
        if (id) payload._method = 'PUT';

        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                ...(id ? { 'X-HTTP-Method-Override': 'PUT' } : {}),
            },
            body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (json.success) {
            itemModalInstance.hide();
            toggleMode('view');
            await loadPlanData(true);
            openInspector(json.item.id);
        } else {
            alert(json.message || json.error || 'Kayıt sırasında hata oluştu.');
        }
    });

    // 2. Harita / Kat Planı Yükle
    document.getElementById('mapUploadForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const type = document.getElementById('uploadMapType').value;
        const fd = new FormData();
        fd.append('type', type);
        fd.append('name', document.getElementById('uploadMapName').value);
        fd.append('image', document.getElementById('uploadMapFile').files[0]);

        if (type === 'floor') {
            fd.append('parent_building_item_id', document.getElementById('uploadBuildingId').value);
            fd.append('floor_order', document.getElementById('uploadFloorOrder').value || '0');
        } else {
            const targetMap = state.maps.find(m => m.type === type);
            if (targetMap) fd.append('replace_map_id', targetMap.id);
        }

        const res = await fetch(ROUTES.storeMap, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: fd,
        });
        const json = await res.json();
        if (json.success) {
            mapUploadModalInstance.hide();
            await loadPlanData(true);
            if (json.map.type === 'floor') {
                state.activeBuildingId = Number(json.map.parent_building_item_id);
                state.activeMapId = json.map.id;
            } else {
                state.activeBuildingId = null;
                state.activeMapId = json.map.id;
                document.getElementById('mapBaseImage').removeAttribute('data-src');
            }
            renderAll();
        } else {
            alert(json.message || json.error || 'Harita yüklenemedi.');
        }
    });

    // 2B. Kat Planı Düzenle (Ad / Sıra / Görsel)
    document.getElementById('editFloorForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('editFloorId').value;
        const fd = new FormData();
        fd.append('name', document.getElementById('editFloorName').value);
        fd.append('floor_order', document.getElementById('editFloorOrder').value || '0');
        const fileInput = document.getElementById('editFloorFile');
        if (fileInput.files && fileInput.files[0]) {
            fd.append('image', fileInput.files[0]);
        }

        const res = await fetch(`${ROUTES.updateMap}/${id}/update`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: fd,
        });
        const json = await res.json();
        if (json.success) {
            editFloorModalInstance.hide();
            document.getElementById('mapBaseImage').removeAttribute('data-src');
            await loadPlanData(true);
            renderAll();
        } else {
            alert(json.message || json.error || 'Kat planı güncellenemedi.');
        }
    });

    // 3. Bağlantı Kaydet
    document.getElementById('linkForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = {
            map_id: state.activeMapId,
            from_item_id: Number(document.getElementById('linkFromId').value),
            to_item_id: Number(document.getElementById('linkToId').value),
            link_type: document.getElementById('linkType').value,
            label: document.getElementById('linkLabel').value || null,
        };
        const res = await fetch(ROUTES.storeLink, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (json.success) {
            linkModalInstance.hide();
            state.linkStartItemId = null;
            await loadPlanData(true);
        }
    });

    // 4. Zabbix Ayarlarını Kaydet
    document.getElementById('zabbixSettingsForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = {
            enabled: document.getElementById('zbxEnabled').checked,
            url: document.getElementById('zbxUrl').value,
            auth_type: document.getElementById('zbxAuthType').value,
            api_token: document.getElementById('zbxToken').value,
            username: document.getElementById('zbxUsername').value,
            password: document.getElementById('zbxPassword').value,
        };
        const res = await fetch(ROUTES.zabbixSettings, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (json.success) {
            zabbixSettingsModalInstance.hide();
            const badge = document.getElementById('zabbixBadge');
            badge.className = `badge rounded-pill px-2.5 py-1 fw-semibold ${payload.enabled ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'}`;
            badge.innerHTML = `<i class="bi bi-activity me-1"></i>${payload.enabled ? 'Zabbix Bağlı' : 'Zabbix Pasif'}`;
        }
    });
}

async function saveItemCoordinates(id, x, y) {
    await fetch(`${ROUTES.updateItem}/${id}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'X-HTTP-Method-Override': 'PUT',
        },
        body: JSON.stringify({ _method: 'PUT', x_percent: x, y_percent: y }),
    });
}

function updateCameraFovLive(id, angle, spread, range, color) {
    const cam = state.items.find(i => i.id === id);
    if (!cam) return;
    if (angle !== null) {
        cam.fov_angle = Number(angle);
        const el = document.getElementById('fovAngleVal');
        if (el) el.textContent = `${cam.fov_angle}°`;
    }
    if (spread !== null) {
        cam.fov_spread = Number(spread);
        const el = document.getElementById('fovSpreadVal');
        if (el) el.textContent = `${cam.fov_spread}°`;
    }
    if (range !== null) {
        cam.fov_range = Number(range);
        const el = document.getElementById('fovRangeVal');
        if (el) el.textContent = `${cam.fov_range}%`;
    }
    if (color !== null) {
        cam.fov_color = color || null;
    }
    renderFovCones();
}

async function setFovPreset(id, spreadDeg) {
    updateCameraFovLive(id, null, spreadDeg, null, null);
    const sl = document.getElementById('fovSpreadSlider');
    if (sl) sl.value = spreadDeg;
    await saveItemFovFromState(id);
}

async function setFovColor(id, colorHex) {
    updateCameraFovLive(id, null, null, null, colorHex);
    await saveItemFovFromState(id);
    openInspector(id);
}

async function saveItemFovFromState(id) {
    const cam = state.items.find(i => i.id === id);
    if (!cam) return;
    await saveItemFov(cam.id, cam.fov_angle, cam.fov_spread, cam.fov_range, cam.fov_color);
}

async function saveItemFov(id, angle, spread, range, color) {
    await fetch(`${ROUTES.updateItem}/${id}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'X-HTTP-Method-Override': 'PUT',
        },
        body: JSON.stringify({
            _method: 'PUT',
            fov_angle: Number(angle ?? 0),
            fov_spread: Number(spread ?? 65),
            fov_range: Number(range ?? 9),
            fov_color: color || null,
        }),
    });
}

async function deleteItem(id) {
    if (!confirm('Bu öğeyi haritadan silmek istediğinize emin misiniz?')) return;
    const res = await fetch(`${ROUTES.destroyItem}/${id}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'X-HTTP-Method-Override': 'DELETE',
        },
        body: JSON.stringify({ _method: 'DELETE' }),
    });
    const json = await res.json();
    if (json.success) {
        closeInspector();
        await loadPlanData(true);
    }
}

async function deleteLink(id) {
    const res = await fetch(`${ROUTES.destroyLink}/${id}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'X-HTTP-Method-Override': 'DELETE',
        },
        body: JSON.stringify({ _method: 'DELETE' }),
    });
    const json = await res.json();
    if (json.success) {
        await loadPlanData(true);
    }
}

function openUploadMapModal(forceFloor = false) {
    document.getElementById('mapUploadForm').reset();
    const buildings = state.items.filter(i => i.type === 'building');
    const bSel = document.getElementById('uploadBuildingId');
    bSel.innerHTML = buildings.map(b => `<option value="${b.id}" ${b.id === state.activeBuildingId ? 'selected' : ''}>${escapeHtml(b.name)}</option>`).join('');

    document.getElementById('uploadMapType').value = (forceFloor || state.activeBuildingId)
        ? 'floor'
        : (state.viewMode === 'camera_fov' ? 'camera_fov' : 'site');
    toggleUploadBuildingSelect();
    mapUploadModalInstance.show();
}

function toggleUploadBuildingSelect() {
    const val = document.getElementById('uploadMapType').value;
    const isFloor = val === 'floor';
    document.getElementById('uploadBuildingGroup').classList.toggle('d-none', !isFloor);
    document.getElementById('uploadFloorOrderGroup').classList.toggle('d-none', !isFloor);
    if (val === 'site') {
        document.getElementById('uploadMapName').value = 'OpsDock — Ana Saha Planı';
    } else if (val === 'camera_fov') {
        document.getElementById('uploadMapName').value = 'OpsDock — Kamera Görüş Açıları (2D Plan)';
    }
}

function openZabbixSettingsModal() {
    document.getElementById('zbxTestResult').classList.add('d-none');
    zabbixSettingsModalInstance.show();
}

function toggleZbxAuthFields() {
    const isCreds = document.getElementById('zbxAuthType').value === 'credentials';
    document.getElementById('zbxTokenGroup').classList.toggle('d-none', isCreds);
    document.getElementById('zbxCredsGroup').classList.toggle('d-none', !isCreds);
}

async function testZabbixConnection() {
    const box = document.getElementById('zbxTestResult');
    box.className = 'alert alert-info small py-2 px-3 mb-0';
    box.textContent = 'Zabbix sunucusuna bağlanılıyor...';

    const payload = {
        url: document.getElementById('zbxUrl').value,
        auth_type: document.getElementById('zbxAuthType').value,
        api_token: document.getElementById('zbxToken').value,
        username: document.getElementById('zbxUsername').value,
        password: document.getElementById('zbxPassword').value,
    };

    const res = await fetch(ROUTES.zabbixTest, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
        body: JSON.stringify(payload),
    });
    const json = await res.json();
    if (json.success) {
        box.className = 'alert alert-success small py-2 px-3 mb-0';
        box.textContent = '✅ ' + json.message;
    } else {
        box.className = 'alert alert-danger small py-2 px-3 mb-0';
        box.textContent = '❌ ' + (json.error || 'Bağlantı başarısız.');
    }
}

async function loadZabbixHostsDropdown() {
    const sel = document.getElementById('itemZabbixHost');
    sel.innerHTML = '<option value="">Yükleniyor...</option>';
    const res = await fetch(ROUTES.zabbixHosts, { headers: { 'Accept': 'application/json' } });
    const json = await res.json();
    if (!json.success) {
        sel.innerHTML = '<option value="">— Zabbix bağlantısı kurulamadı —</option>';
        alert('Zabbix host listesi alınamadı: ' + (json.error || 'Ayarları kontrol edin.'));
        return;
    }
    let html = '<option value="">— Otomatik (IP Adresine Göre Eşleştir) —</option>';
    json.hosts.forEach(h => {
        const icon = h.status === 'online' ? '🟢' : (h.status === 'offline' ? '🔴' : '⚪');
        html += `<option value="${h.hostid}">${icon} ${escapeHtml(h.name)} ${h.ip ? '[' + h.ip + ']' : ''}</option>`;
    });
    sel.innerHTML = html;
}

async function syncZabbixNow() {
    const btn = document.getElementById('btnSyncZabbix');
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Kontrol Ediliyor...';

    try {
        const res = await fetch(ROUTES.zabbixSync, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
        });
        const json = await res.json();
        if (json.success) {
            document.getElementById('zabbixLastSyncLabel').textContent = `Son kontrol: ${json.last_sync_at}`;
            await loadPlanData(true);
        } else {
            alert('Zabbix senkronizasyon hatası: ' + (json.error || 'Ayarları kontrol edin.'));
        }
    } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

function initSearch() {
    const input = document.getElementById('mapSearchInput');
    const dd = document.getElementById('searchResultsDropdown');

    input.addEventListener('input', () => {
        const q = input.value.trim().toLowerCase();
        if (q.length < 1) {
            dd.classList.add('d-none');
            return;
        }
        const matches = state.items.filter(i =>
            (i.name || '').toLowerCase().includes(q) ||
            (i.code || '').toLowerCase().includes(q) ||
            (i.ip_address || '').toLowerCase().includes(q) ||
            (i.model_info || '').toLowerCase().includes(q)
        ).slice(0, 10);

        if (matches.length === 0) {
            dd.innerHTML = '<div class="list-group-item small text-muted">Sonuç bulunamadı.</div>';
        } else {
            dd.innerHTML = matches.map(m => {
                const meta = TYPE_META[m.type] || TYPE_META.other;
                const dotCls = m.zabbix_status === 'online' ? 'bg-success' : (m.zabbix_status === 'offline' ? 'bg-danger' : 'bg-secondary');
                return `
                    <button type="button" class="list-group-item list-group-item-action py-1.5 px-2.5 small d-flex align-items-center justify-content-between" onclick="focusOnItem(${m.id}); document.getElementById('searchResultsDropdown').classList.add('d-none');">
                        <span><span class="sp-dot ${dotCls} me-1.5"></span><strong>${escapeHtml(m.name)}</strong> <small class="text-muted">(${meta.label})</small></span>
                        <small class="font-monospace text-muted">${escapeHtml(m.ip_address || m.code || '')}</small>
                    </button>
                `;
            }).join('');
        }
        dd.classList.remove('d-none');
    });

    document.addEventListener('click', (e) => {
        if (!input.contains(e.target) && !dd.contains(e.target)) {
            dd.classList.add('d-none');
        }
    });
}

// =========================================================================
// 100% MODÜLER VEKTÖR SVG MOTORU (2D Kamera Görüş Açıları — Arka Plan Görselsiz)
// viewBox: 1800 x 980 | Ölçek: 1 px ≈ 0.45 m
// =========================================================================
const V_WIDTH = 1800;
const V_HEIGHT = 760;
const V_METERS_PER_PX = 0.45;

const VECTOR_FACILITIES = [
    { id: 'f-hangar',   name: 'Ön İmalat & CNC Hangarı', x: 205, y: 368, w: 136, h: 78, rot: -6, color: '#f59e0b' },
    { id: 'f-idari',    name: 'İdari Bina',              x: 230, y: 486, w: 72,  h: 28, rot: 14, color: '#10b981' },
    { id: 'f-giris',    name: 'Giriş & Eğitim',          x: 196, y: 506, w: 58,  h: 22, rot: 14, color: '#a855f7' },
    { id: 'f-sosyal',   name: 'Sosyal Bina',             x: 368, y: 520, w: 78,  h: 28, rot: 12, color: '#10b981' },
    { id: 'f-bodepo',   name: 'BO Depo',                 x: 454, y: 518, w: 68,  h: 34, rot: -6, color: '#f59e0b' },
    { id: 'f-atolye',   name: 'Boru / Makine / Elk.',    x: 528, y: 508, w: 112, h: 34, rot: -6, color: '#f59e0b' },
    { id: 'f-taseron',  name: 'Taşeron & Yemekhane',     x: 646, y: 492, w: 62,  h: 46, rot: -6, color: '#ef4444' },
    { id: 'f-konteyner',name: '3 Katlı Konteyner',       x: 554, y: 456, w: 74,  h: 28, rot: -6, color: '#0ea5e9' },
    { id: 'f-kompresor',name: 'Kompresör / Trafo',       x: 636, y: 450, w: 50,  h: 32, rot: -6, color: '#f59e0b' },
    { id: 'f-blok',     name: 'Blok / Kızak Alanı',      x: 640, y: 324, w: 86,  h: 82, rot: -6, color: '#ef4444' },
];

const VECTOR_SHIPS = [
    { id: 's-01', name: 'Gemi-01 (Kuzey Dış)',  x: 688,  y: 196, w: 360, h: 42, rot: -6 },
    { id: 's-02', name: 'Gemi-02 (Kuzey İç)',   x: 682,  y: 252, w: 330, h: 38, rot: -6 },
    { id: 's-03', name: 'Gemi-03 (Güney)',      x: 730,  y: 486, w: 230, h: 32, rot: -6 },
    { id: 's-04', name: 'Gemi-04 (İskele K)',   x: 966,  y: 348, w: 125, h: 22, rot: -6 },
    { id: 's-05', name: 'Gemi-05 (İskele G1)',  x: 968,  y: 404, w: 215, h: 28, rot: -6 },
    { id: 's-06', name: 'Gemi-06 (İskele G2)',  x: 976,  y: 438, w: 215, h: 28, rot: -6 },
    { id: 's-07', name: 'Gemi-07 (Havuz K)',    x: 1425, y: 262, w: 145, h: 22, rot: -6 },
    { id: 's-08', name: 'Gemi-08 (Havuz İçi)',  x: 1445, y: 292, w: 210, h: 34, rot: -6 },
    { id: 's-09', name: 'Gemi-09 (Havuz G)',    x: 1265, y: 364, w: 390, h: 52, rot: -6 },
];

const VECTOR_CRANES = [
    { id: 'c-35t', name: '35 TON VİNÇ', x: 790, y: 302, w: 88, h: 20, rot: -6 },
    { id: 'c-70t', name: '70 TON VİNÇ', x: 820, y: 452, w: 88, h: 20, rot: -6 },
];

const vState = {
    layers: { cones: true, facilities: true, ships: true, scale: true },
    facilities: JSON.parse(JSON.stringify(VECTOR_FACILITIES)),
    ships: JSON.parse(JSON.stringify(VECTOR_SHIPS)),
    cranes: JSON.parse(JSON.stringify(VECTOR_CRANES)),
    selectedEntity: null, // { kind: 'facility'|'ship'|'crane', id: string }
    rulerMode: false,
    rulerPts: [],
    zoom: 1,
    panX: 0,
    panY: 0,
    drag: null, // { type: 'pan'|'cam'|'tip'|'spread'|'facility'|'ship'|'crane', id?, offsetX?, offsetY?, moved? }
};

async function saveVectorLayoutToDb() {
    try {
        await fetch(ROUTES.vectorLayout, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({
                facilities: vState.facilities,
                ships: vState.ships,
                cranes: vState.cranes,
            }),
        });
    } catch (e) {
        console.error('Vektör yerleşim kaydedilemedi:', e);
    }
}

function addVectorFacility() {
    const id = 'f-' + Date.now();
    const item = { id, name: 'Yeni Bina / Tesis', x: 1150, y: 440, w: 100, h: 46, rot: 0, color: '#6366f1' };
    vState.facilities.push(item);
    vState.layers.facilities = true;
    document.getElementById('vLayerFacilities')?.classList.add('active');
    renderVectorFovStage();
    openVectorEntityInspector('facility', id);
    saveVectorLayoutToDb();
}

function addVectorShip() {
    const id = 's-' + Date.now();
    const num = vState.ships.length + 1;
    const item = { id, name: `Gemi-${String(num).padStart(2, '0')}`, x: 560, y: 240, w: 105, h: 34, rot: 0 };
    vState.ships.push(item);
    vState.layers.ships = true;
    document.getElementById('vLayerShips')?.classList.add('active');
    renderVectorFovStage();
    openVectorEntityInspector('ship', id);
    saveVectorLayoutToDb();
}

async function resetVectorLayout() {
    if (!confirm('Tüm tesis, bina, gemi ve vinç konumlarını varsayılan yerleşime sıfırlamak istiyor musunuz?')) return;
    vState.facilities = JSON.parse(JSON.stringify(VECTOR_FACILITIES));
    vState.ships = JSON.parse(JSON.stringify(VECTOR_SHIPS));
    vState.cranes = JSON.parse(JSON.stringify(VECTOR_CRANES));
    vState.selectedEntity = null;
    closeInspector();
    renderVectorFovStage();
    await saveVectorLayoutToDb();
}

function findVectorEntity(kind, id) {
    const list = kind === 'facility' ? vState.facilities : (kind === 'ship' ? vState.ships : vState.cranes);
    return list.find(e => e.id === id) || null;
}

function openVectorEntityInspector(kind, id) {
    const ent = findVectorEntity(kind, id);
    if (!ent) return;

    state.selectedItemId = null;
    vState.selectedEntity = { kind, id };
    document.getElementById('inspectorCol').classList.remove('d-none');
    updateLayoutColumns();

    const titleMap = { facility: 'Bina / Tesis (Vektör)', ship: 'Gemi (Vektör)', crane: 'Vinç Etiketi (Vektör)' };
    const iconMap = { facility: 'bi-building-fill', ship: 'bi-water', crane: 'bi-truck-flatbed' };
    const colorMap = { facility: ent.color || '#6366f1', ship: '#ec4899', crane: '#0ea5e9' };

    const iconEl = document.getElementById('inspIcon');
    iconEl.style.background = `${colorMap[kind]}22`;
    iconEl.style.color = colorMap[kind];
    iconEl.innerHTML = `<i class="bi ${iconMap[kind]} fs-6"></i>`;
    document.getElementById('inspName').textContent = ent.name;
    document.getElementById('inspTypeLabel').textContent = titleMap[kind];

    const rot = Math.round(Number(ent.rot || 0));
    if (!state.editEnabled) {
        document.getElementById('inspectorBody').innerHTML = `
            <div class="row g-2 mb-2">
                <div class="col-6"><div class="text-muted fw-semibold">Genişlik</div><div class="fw-bold text-dark">${Math.round(ent.w * V_METERS_PER_PX)} m</div></div>
                <div class="col-6"><div class="text-muted fw-semibold">Yükseklik</div><div class="fw-bold text-dark">${Math.round(ent.h * V_METERS_PER_PX)} m</div></div>
            </div>
            <div class="alert alert-light border small text-muted py-2 px-2.5 mb-0">
                <i class="bi bi-lock-fill me-1"></i>Konum veya şekil değiştirmek için üstten <strong>Düzenle</strong> moduna geçin.
            </div>
        `;
        renderVectorFovStage();
        return;
    }

    let html = `
        <div class="alert alert-light border small text-muted py-1.5 px-2.5 mb-3">
            <i class="bi bi-arrows-move text-primary me-1"></i>Bu öğeyi harita üzerinde doğrudan tutup sürükleyebilirsiniz.
        </div>
        <div class="mb-2.5">
            <label class="form-label fw-bold small mb-1">Ad / Etiket</label>
            <input type="text" class="form-control form-control-sm" value="${escapeHtml(ent.name)}"
                oninput="updateVectorEntityLive('${kind}', '${id}', 'name', this.value)"
                onchange="saveVectorLayoutToDb()">
        </div>
        <div class="row g-2 mb-2.5">
            <div class="col-6">
                <label class="form-label fw-bold small mb-1">Genişlik (px)</label>
                <input type="number" class="form-control form-control-sm" min="30" max="500" value="${Math.round(ent.w)}"
                    oninput="updateVectorEntityLive('${kind}', '${id}', 'w', Number(this.value))"
                    onchange="saveVectorLayoutToDb()">
            </div>
            <div class="col-6">
                <label class="form-label fw-bold small mb-1">Yükseklik (px)</label>
                <input type="number" class="form-control form-control-sm" min="16" max="400" value="${Math.round(ent.h)}"
                    oninput="updateVectorEntityLive('${kind}', '${id}', 'h', Number(this.value))"
                    onchange="saveVectorLayoutToDb()">
            </div>
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between small">
                <span class="text-muted fw-semibold">Dönüş Açısı</span>
                <strong id="vEntRotVal">${rot}°</strong>
            </div>
            <input type="range" class="form-range" min="0" max="360" step="1" value="${rot}"
                oninput="updateVectorEntityLive('${kind}', '${id}', 'rot', Number(this.value)); document.getElementById('vEntRotVal').textContent = this.value + '°';"
                onchange="saveVectorLayoutToDb()">
        </div>
    `;

    if (kind === 'facility') {
        const isPoly = Array.isArray(ent.points) && ent.points.length >= 3;
        html += `
            <div class="mb-3 p-2.5 rounded-3 bg-light border">
                <div class="text-muted fw-semibold small mb-1.5"><i class="bi bi-pentagon-half text-primary me-1"></i>Atölye / Bina Şekli</div>
                <div class="d-flex flex-wrap gap-1 mb-2">
                    <button type="button" class="btn btn-xs ${!isPoly ? 'btn-dark' : 'btn-outline-secondary bg-white'}" onclick="convertFacilityShape('${id}', 'rect')">Dikdörtgen</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="convertFacilityShape('${id}', 'l_shape')">L-Tipi</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="convertFacilityShape('${id}', 'u_shape')">U-Tipi</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary bg-white" onclick="convertFacilityShape('${id}', 'trapezoid')">Yamuk</button>
                    <button type="button" class="btn btn-xs ${isPoly ? 'btn-primary' : 'btn-outline-primary bg-white'}" onclick="convertFacilityShape('${id}', 'poly')">Serbest Köşe</button>
                </div>
                <small class="text-muted d-block" style="font-size:10.5px;">
                    ${isPoly
                        ? 'Mavi köşeleri sürükleyip şekil verin. Kenardaki <strong>+</strong> noktalarına tıklayıp yeni köşe ekleyin, köşeye çift tıklayıp silin.'
                        : 'Harita üzerindeki <strong>sarı köşe karelerinden</strong> boyutlandırın, <strong>yeşil üst noktadan</strong> döndürün.'}
                </small>
            </div>
            <div class="mb-3">
                <div class="text-muted fw-semibold small mb-1">Çerçeve Rengi</div>
                <div class="d-flex gap-1.5">
                    ${['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ec4899', '#ef4444'].map(c =>
                        `<button type="button" class="btn btn-xs rounded-circle p-0 border" style="width:22px;height:22px;background:${c};" onclick="updateVectorEntityLive('facility', '${id}', 'color', '${c}'); saveVectorLayoutToDb();"></button>`
                    ).join('')}
                </div>
            </div>
        `;
    }

    html += `
        <div class="d-grid pt-2 border-top">
            <button type="button" class="btn btn-sm btn-outline-danger fw-bold" onclick="deleteVectorEntity('${kind}', '${id}')">
                <i class="bi bi-trash me-1"></i>Öğeyi Haritadan Sil
            </button>
        </div>
    `;

    document.getElementById('inspectorBody').innerHTML = html;
    renderVectorFovStage();
}

function updateVectorEntityLive(kind, id, field, value) {
    const ent = findVectorEntity(kind, id);
    if (!ent) return;
    ent[field] = value;
    if (field === 'name') {
        document.getElementById('inspName').textContent = value;
    }
    renderVectorFovStage();
}

async function deleteVectorEntity(kind, id) {
    if (!confirm('Bu öğeyi 2D vektör haritadan silmek istediğinize emin misiniz?')) return;
    if (kind === 'facility') vState.facilities = vState.facilities.filter(e => e.id !== id);
    else if (kind === 'ship') vState.ships = vState.ships.filter(e => e.id !== id);
    else vState.cranes = vState.cranes.filter(e => e.id !== id);

    vState.selectedEntity = null;
    closeInspector();
    renderVectorFovStage();
    await saveVectorLayoutToDb();
}

async function convertFacilityShape(id, preset) {
    const f = findVectorEntity('facility', id);
    if (!f) return;
    const w = Math.max(40, Number(f.w || 100));
    const h = Math.max(24, Number(f.h || 50));

    if (preset === 'rect') {
        delete f.points;
    } else if (preset === 'l_shape') {
        f.rot = 0;
        f.points = [
            { dx: 0, dy: 0 },
            { dx: w, dy: 0 },
            { dx: w, dy: Math.round(h * 0.48) },
            { dx: Math.round(w * 0.5), dy: Math.round(h * 0.48) },
            { dx: Math.round(w * 0.5), dy: h },
            { dx: 0, dy: h },
        ];
    } else if (preset === 'u_shape') {
        f.rot = 0;
        f.points = [
            { dx: 0, dy: 0 },
            { dx: Math.round(w * 0.3), dy: 0 },
            { dx: Math.round(w * 0.3), dy: Math.round(h * 0.55) },
            { dx: Math.round(w * 0.7), dy: Math.round(h * 0.55) },
            { dx: Math.round(w * 0.7), dy: 0 },
            { dx: w, dy: 0 },
            { dx: w, dy: h },
            { dx: 0, dy: h },
        ];
    } else if (preset === 'trapezoid') {
        f.rot = 0;
        f.points = [
            { dx: Math.round(w * 0.14), dy: 0 },
            { dx: Math.round(w * 0.86), dy: 0 },
            { dx: w, dy: h },
            { dx: 0, dy: h },
        ];
    } else if (preset === 'poly') {
        if (!Array.isArray(f.points) || f.points.length < 3) {
            const cx = w / 2, cy = h / 2;
            const rad = (Number(f.rot || 0) * Math.PI) / 180;
            const rotPt = (px, py) => ({
                dx: Math.round(cx + (px - cx) * Math.cos(rad) - (py - cy) * Math.sin(rad)),
                dy: Math.round(cy + (px - cx) * Math.sin(rad) + (py - cy) * Math.cos(rad)),
            });
            f.rot = 0;
            f.points = [rotPt(0, 0), rotPt(w, 0), rotPt(w, h), rotPt(0, h)];
        }
    }

    openVectorEntityInspector('facility', id);
    await saveVectorLayoutToDb();
}

function toVectorSvgPoint(clientX, clientY) {
    const svg = document.getElementById('vectorYardSvg');
    const pt = svg.createSVGPoint();
    pt.x = clientX;
    pt.y = clientY;
    const ctm = svg.getScreenCTM();
    if (!ctm) return { x: 900, y: 490 };
    const p = pt.matrixTransform(ctm.inverse());
    return {
        x: (p.x - vState.panX) / vState.zoom,
        y: (p.y - vState.panY) / vState.zoom,
    };
}

function applyVectorTransform() {
    const wg = document.getElementById('vectorWorldGroup');
    if (wg) {
        wg.setAttribute('transform', `translate(${vState.panX} ${vState.panY}) scale(${vState.zoom})`);
    }
}

function toggleVectorLayer(layerKey) {
    vState.layers[layerKey] = !vState.layers[layerKey];
    const btnMap = { cones: 'vLayerCones', facilities: 'vLayerFacilities', ships: 'vLayerShips', scale: 'vLayerScale' };
    document.getElementById(btnMap[layerKey])?.classList.toggle('active', vState.layers[layerKey]);
    renderVectorFovStage();
}

function openEditFloorModal(mapId) {
    const fl = state.maps.find(m => m.id === Number(mapId));
    if (!fl) return;
    document.getElementById('editFloorForm').reset();
    document.getElementById('editFloorId').value = fl.id;
    document.getElementById('editFloorName').value = fl.name;
    document.getElementById('editFloorOrder').value = fl.floor_order ?? 0;
    editFloorModalInstance.show();
}

async function deleteActiveFloor(mapId) {
    const fl = state.maps.find(m => m.id === Number(mapId));
    if (!fl) return;
    if (!confirm(`"${fl.name}" kat planını ve içindeki öğeleri silmek istediğinize emin misiniz?`)) return;
    const res = await fetch(`${ROUTES.destroyMap}/${fl.id}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'X-HTTP-Method-Override': 'DELETE',
        },
        body: JSON.stringify({ _method: 'DELETE' }),
    });
    const json = await res.json();
    if (json.success) {
        await loadPlanData(false);
        if (state.activeBuildingId) {
            enterBuilding(state.activeBuildingId);
        } else {
            renderAll();
        }
    } else {
        alert(json.error || 'Kat planı silinemedi.');
    }
}

// 2D Vektör Haritayı PNG olarak indir
function exportVectorPng() {
    const svg = document.getElementById('vectorYardSvg');
    if (!svg) return;
    const clone = svg.cloneNode(true);
    // Seçili tutamaçları temizle, temiz sunum çıktısı al
    clone.querySelector('#vEntityHandlesLayer')?.replaceChildren();
    clone.querySelectorAll('.v-fov-handle').forEach(el => el.remove());
    clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    clone.setAttribute('width', '2400');
    clone.setAttribute('height', '1014');

    const svgData = new XMLSerializer().serializeToString(clone);
    const svgBlob = new Blob([svgData], { type: 'image/svg+xml;charset=utf-8' });
    const url = URL.createObjectURL(svgBlob);

    const img = new Image();
    img.onload = () => {
        const canvas = document.createElement('canvas');
        canvas.width = 2400;
        canvas.height = 1014;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#08111e';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        URL.revokeObjectURL(url);

        const a = document.createElement('a');
        a.download = `opsdock-2d-plan-${new Date().toISOString().slice(0, 10)}.png`;
        a.href = canvas.toDataURL('image/png');
        a.click();
    };
    img.src = url;
}

// 2D Vektör Haritayı PDF / Yazdır penceresinde aç
function exportVectorPdf() {
    const svg = document.getElementById('vectorYardSvg');
    if (!svg) return;
    const clone = svg.cloneNode(true);
    clone.querySelector('#vEntityHandlesLayer')?.replaceChildren();
    clone.querySelectorAll('.v-fov-handle').forEach(el => el.remove());
    clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    clone.setAttribute('width', '1800');
    clone.setAttribute('height', '760');

    const svgHtml = new XMLSerializer().serializeToString(clone);
    const win = window.open('', '_blank', 'width=1280,height=800');
    if (!win) {
        alert('Lütfen tarayıcı açılır pencere (popup) iznini açın.');
        return;
    }
    const today = new Date().toLocaleDateString('tr-TR');
    win.document.write(`
        <!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>OpsDock — 2D Tersane Planı (${today})</title>
        <style>
            @page { size: A4 landscape; margin: 8mm; }
            body { margin: 0; font-family: Arial, sans-serif; background: #08111e; color: #f8fafc; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .hdr { display: flex; justify-content: space-between; align-items: center; padding: 10px 16px; border-bottom: 1px solid #1e293b; font-size: 13px; }
            .wrap { padding: 10px; }
            svg { width: 100%; height: auto; display: block; background: #08111e; border: 1px solid #1e293b; border-radius: 6px; }
        </style></head><body>
            <div class="hdr"><strong>OpsDock — 2D TERSANE &amp; BT ALTYAPI PLANI</strong><span>Tarih: ${today}</span></div>
            <div class="wrap">${svgHtml}</div>
            <script>setTimeout(() => window.print(), 350);<\/script>
        </body></html>
    `);
    win.document.close();
}

// 2D Vektör Yerleşimini JSON Yedekle
function exportVectorJson() {
    const payload = {
        exported_at: new Date().toISOString(),
        facilities: vState.facilities,
        ships: vState.ships,
        cranes: vState.cranes,
    };
    const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `opsdock-tersane-2d-yerlesim-${new Date().toISOString().slice(0, 10)}.json`;
    a.click();
    URL.revokeObjectURL(url);
}

// JSON Yedeğinden Geri Yükle
async function importVectorJson(input) {
    const file = input.files && input.files[0];
    if (!file) return;
    try {
        const text = await file.text();
        const data = JSON.parse(text);
        if (Array.isArray(data.facilities)) vState.facilities = data.facilities;
        if (Array.isArray(data.ships)) vState.ships = data.ships;
        if (Array.isArray(data.cranes)) vState.cranes = data.cranes;
        renderVectorFovStage();
        await saveVectorLayoutToDb();
        alert('✅ JSON yerleşim yedeği başarıyla yüklendi ve kaydedildi.');
    } catch (err) {
        alert('❌ Geçersiz JSON dosyası: ' + err.message);
    } finally {
        input.value = '';
    }
}

function toggleVectorRuler() {
    vState.rulerMode = !vState.rulerMode;
    vState.rulerPts = [];
    document.getElementById('vLayerRuler')?.classList.toggle('active', vState.rulerMode);
    renderVectorRuler();
}

function renderVectorRuler() {
    const g = document.getElementById('vRulerOverlay');
    if (!g) return;
    if (vState.rulerPts.length === 0) {
        g.innerHTML = '';
        return;
    }
    let html = '';
    vState.rulerPts.forEach(p => {
        html += `<circle cx="${p.x}" cy="${p.y}" r="6" fill="#f59e0b" stroke="#fff" stroke-width="2" />`;
    });
    if (vState.rulerPts.length === 2) {
        const [a, b] = vState.rulerPts;
        const meters = Math.round(Math.hypot(b.x - a.x, b.y - a.y) * V_METERS_PER_PX);
        const mx = (a.x + b.x) / 2;
        const my = (a.y + b.y) / 2;
        html += `
            <line x1="${a.x}" y1="${a.y}" x2="${b.x}" y2="${b.y}" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="8 5" />
            <rect x="${mx - 42}" y="${my - 26}" width="84" height="22" rx="6" fill="#451a03" stroke="#f59e0b" stroke-width="1.5" />
            <text x="${mx}" y="${my - 11}" text-anchor="middle" fill="#fde68a" font-size="12" font-weight="700" font-family="monospace">${meters} m</text>
        `;
    }
    g.innerHTML = html;
}

function initVectorStage() {
    const svg = document.getElementById('vectorYardSvg');
    if (!svg) return;

    svg.addEventListener('wheel', (e) => {
        if (state.viewMode !== 'camera_fov') return;
        e.preventDefault();
        const delta = e.deltaY < 0 ? 0.14 : -0.14;
        vState.zoom = Math.max(0.5, Math.min(3.5, vState.zoom + delta));
        applyVectorTransform();
    }, { passive: false });

    svg.addEventListener('mousedown', (e) => {
        if (state.viewMode !== 'camera_fov') return;
        if (vState.drag) return;

        if (vState.rulerMode) {
            const pt = toVectorSvgPoint(e.clientX, e.clientY);
            if (vState.rulerPts.length >= 2) vState.rulerPts = [];
            vState.rulerPts.push(pt);
            renderVectorRuler();
            return;
        }

        if (state.mode === 'add') {
            const pt = toVectorSvgPoint(e.clientX, e.clientY);
            const xPct = Math.max(0.5, Math.min(99.5, (pt.x / V_WIDTH) * 100)).toFixed(3);
            const yPct = Math.max(0.5, Math.min(99.5, (pt.y / V_HEIGHT) * 100)).toFixed(3);
            openItemModal(null, xPct, yPct, state.addPresetType || 'pole');
            return;
        }

        vState.drag = {
            type: 'pan',
            startX: e.clientX,
            startY: e.clientY,
            origPanX: vState.panX,
            origPanY: vState.panY,
        };
        svg.style.cursor = 'grabbing';
    });

    window.addEventListener('mousemove', (e) => {
        if (!vState.drag || state.viewMode !== 'camera_fov') return;

        if (vState.drag.type === 'pan') {
            const ctm = svg.getScreenCTM();
            const scale = ctm ? ctm.a : 1;
            const dx = e.clientX - vState.drag.startX;
            const dy = e.clientY - vState.drag.startY;
            if (Math.hypot(dx, dy) > 4) vState.drag.moved = true;
            vState.panX = vState.drag.origPanX + dx / scale;
            vState.panY = vState.drag.origPanY + dy / scale;
            applyVectorTransform();
            return;
        }

        const pt = toVectorSvgPoint(e.clientX, e.clientY);

        // Tesis / Bina, Gemi veya Vinç sürükleme
        if (['facility', 'ship', 'crane'].includes(vState.drag.type)) {
            const ent = findVectorEntity(vState.drag.type, vState.drag.id);
            if (!ent) return;
            ent.x = Math.round(pt.x - (vState.drag.offsetX || 0));
            ent.y = Math.round(pt.y - (vState.drag.offsetY || 0));
            vState.drag.moved = true;
            renderVectorFovStage();
            return;
        }

        // Harita üzerinden köşe sürükleyerek ölçeklendirme (Genişlik & Yükseklik)
        if (vState.drag.type === 'ent-resize') {
            const ent = findVectorEntity(vState.drag.kind, vState.drag.id);
            if (!ent) return;
            const cx = vState.drag.cx;
            const cy = vState.drag.cy;
            const rad = -(Number(ent.rot || 0) * Math.PI) / 180;
            const lx = (pt.x - cx) * Math.cos(rad) - (pt.y - cy) * Math.sin(rad);
            const ly = (pt.x - cx) * Math.sin(rad) + (pt.y - cy) * Math.cos(rad);
            const newW = Math.max(24, Math.min(600, Math.round(Math.abs(lx) * 2)));
            const newH = Math.max(16, Math.min(450, Math.round(Math.abs(ly) * 2)));
            ent.w = newW;
            ent.h = newH;
            ent.x = Math.round(cx - newW / 2);
            ent.y = Math.round(cy - newH / 2);
            vState.drag.moved = true;
            renderVectorFovStage();
            return;
        }

        // Harita üzerinden yeşil tutamaçla döndürme
        if (vState.drag.type === 'ent-rotate') {
            const ent = findVectorEntity(vState.drag.kind, vState.drag.id);
            if (!ent) return;
            const cx = ent.x + ent.w / 2;
            const cy = ent.y + ent.h / 2;
            let deg = (Math.atan2(pt.y - cy, pt.x - cx) * 180) / Math.PI + 90;
            deg = Math.round((deg + 360) % 360);
            ent.rot = deg;
            vState.drag.moved = true;
            renderVectorFovStage();
            const rV = document.getElementById('vEntRotVal');
            if (rV) rV.textContent = `${deg}°`;
            return;
        }

        // Serbest çokgen (polygon) köşe noktası sürükleme
        if (vState.drag.type === 'ent-vertex') {
            const ent = findVectorEntity('facility', vState.drag.id);
            if (!ent || !Array.isArray(ent.points) || !ent.points[vState.drag.vertexIdx]) return;
            ent.points[vState.drag.vertexIdx].dx = Math.round(pt.x - ent.x);
            ent.points[vState.drag.vertexIdx].dy = Math.round(pt.y - ent.y);
            vState.drag.moved = true;
            renderVectorFovStage();
            return;
        }

        const cam = state.items.find(i => i.id === vState.drag.id);
        if (!cam) return;

        if (vState.drag.type === 'cam') {
            const newX = Number(Math.max(0.5, Math.min(99.5, (pt.x / V_WIDTH) * 100)).toFixed(3));
            const newY = Number(Math.max(0.5, Math.min(99.5, (pt.y / V_HEIGHT) * 100)).toFixed(3));
            cam.x_percent = newX;
            cam.y_percent = newY;
            // Eğer taşınan bir Direk ise, üzerine takılı tüm kamera ve antenleri birlikte taşı!
            if (cam.type === 'pole') {
                state.items.filter(ch => Number(ch.parent_item_id) === cam.id && ch.map_id === cam.map_id).forEach(ch => {
                    ch.x_percent = newX;
                    ch.y_percent = newY;
                });
            }
            vState.drag.moved = true;
            renderVectorFovStage();
            return;
        }

        const cx = (Number(cam.x_percent) / 100) * V_WIDTH;
        const cy = (Number(cam.y_percent) / 100) * V_HEIGHT;
        const dx = pt.x - cx;
        const dy = pt.y - cy;
        let angleDeg = (Math.atan2(dy, dx) * 180) / Math.PI;
        if (angleDeg < 0) angleDeg += 360;

        if (vState.drag.type === 'tip') {
            const distPx = Math.hypot(dx, dy);
            cam.fov_angle = Math.round(angleDeg);
            cam.fov_range = Number(Math.max(2, Math.min(45, (distPx / V_WIDTH) * 100)).toFixed(1));
            renderVectorFovStage();
            const aS = document.getElementById('fovAngleSlider');
            const aV = document.getElementById('fovAngleVal');
            const rS = document.getElementById('fovRangeSlider');
            const rV = document.getElementById('fovRangeVal');
            if (aS) aS.value = cam.fov_angle;
            if (aV) aV.textContent = `${cam.fov_angle}°`;
            if (rS) rS.value = cam.fov_range;
            if (rV) rV.textContent = `${Math.round((cam.fov_range / 100) * V_WIDTH * V_METERS_PER_PX)} m (${cam.fov_range}%)`;
        } else if (vState.drag.type === 'spread') {
            let diff = Math.abs(angleDeg - Number(cam.fov_angle ?? 0));
            if (diff > 180) diff = 360 - diff;
            cam.fov_spread = Math.max(15, Math.min(350, Math.round(diff * 2)));
            renderVectorFovStage();
            const sS = document.getElementById('fovSpreadSlider');
            const sV = document.getElementById('fovSpreadVal');
            if (sS) sS.value = cam.fov_spread;
            if (sV) sV.textContent = `${cam.fov_spread}°`;
        }
    });

    window.addEventListener('mouseup', async () => {
        if (!vState.drag) return;
        const d = vState.drag;
        vState.drag = null;
        svg.style.cursor = state.mode === 'add' ? 'crosshair' : 'grab';

        if (d.type === 'pan') {
            if (!d.moved && (state.selectedItemId || vState.selectedEntity)) {
                closeInspector();
            }
        } else if (['facility', 'ship', 'crane'].includes(d.type)) {
            if (d.moved) {
                await saveVectorLayoutToDb();
            } else {
                openVectorEntityInspector(d.type, d.id);
            }
        } else if (['ent-resize', 'ent-rotate', 'ent-vertex'].includes(d.type)) {
            if (d.moved) {
                await saveVectorLayoutToDb();
                if (vState.selectedEntity) {
                    openVectorEntityInspector(vState.selectedEntity.kind, vState.selectedEntity.id);
                }
            }
        } else if (d.type === 'cam') {
            if (d.moved) {
                const cam = state.items.find(i => i.id === d.id);
                if (cam) {
                    await saveItemCoordinates(cam.id, cam.x_percent, cam.y_percent);
                    // Direk taşındıysa üzerindeki kamera ve antenlerin koordinatlarını da kaydet
                    if (cam.type === 'pole') {
                        const mounted = state.items.filter(ch => Number(ch.parent_item_id) === cam.id && ch.map_id === cam.map_id);
                        for (const ch of mounted) {
                            await saveItemCoordinates(ch.id, ch.x_percent, ch.y_percent);
                        }
                    }
                }
            } else {
                openInspector(d.id);
            }
        } else if (d.type === 'tip' || d.type === 'spread') {
            const cam = state.items.find(i => i.id === d.id);
            if (cam) await saveItemFov(cam.id, cam.fov_angle, cam.fov_spread, cam.fov_range, cam.fov_color);
        }
    });
}

function renderVectorFovStage() {
    applyVectorTransform();

    // 1. Sürüklenebilir Tesisler & Binalar Katmanı
    const facLayer = document.getElementById('vFacilitiesLayer');
    if (facLayer) {
        facLayer.style.display = vState.layers.facilities ? 'inline' : 'none';
        if (vState.layers.facilities) {
            facLayer.innerHTML = vState.facilities.map(f => {
                const isSel = vState.selectedEntity && vState.selectedEntity.kind === 'facility' && vState.selectedEntity.id === f.id;
                const stroke = isSel ? '#facc15' : (f.color || '#6366f1');
                if (Array.isArray(f.points) && f.points.length >= 3) {
                    const ptsStr = f.points.map(p => `${f.x + p.dx},${f.y + p.dy}`).join(' ');
                    const avgX = f.points.reduce((a, p) => a + (f.x + p.dx), 0) / f.points.length;
                    const avgY = f.points.reduce((a, p) => a + (f.y + p.dy), 0) / f.points.length;
                    return `
                        <g class="v-draggable-entity" data-kind="facility" data-id="${escapeHtml(f.id)}" style="cursor: move;">
                            <polygon points="${ptsStr}" fill="#1e293b" fill-opacity="0.92" stroke="${stroke}" stroke-width="${isSel ? 2.6 : 1.5}" stroke-linejoin="round" />
                            <text x="${avgX}" y="${avgY + 4}" text-anchor="middle" fill="#e2e8f0" font-size="9.5" font-weight="700" style="pointer-events:none;">${escapeHtml(f.name)}</text>
                        </g>
                    `;
                }
                const cx = f.x + f.w / 2;
                const cy = f.y + f.h / 2;
                const rot = Number(f.rot || 0);
                return `
                    <g class="v-draggable-entity" data-kind="facility" data-id="${escapeHtml(f.id)}" transform="rotate(${rot} ${cx} ${cy})" style="cursor: move;">
                        <rect x="${f.x}" y="${f.y}" width="${f.w}" height="${f.h}" rx="5" fill="#1e293b" fill-opacity="0.92" stroke="${stroke}" stroke-width="${isSel ? 2.6 : 1.5}" />
                        <text x="${cx}" y="${cy + 4}" text-anchor="middle" fill="#e2e8f0" font-size="9.5" font-weight="700" style="pointer-events:none;">${escapeHtml(f.name)}</text>
                    </g>
                `;
            }).join('');
        }
    }

    // 2. Sürüklenebilir Gemiler Katmanı
    const shipsLayer = document.getElementById('vShipsLayer');
    if (shipsLayer) {
        shipsLayer.style.display = vState.layers.ships ? 'inline' : 'none';
        if (vState.layers.ships) {
            shipsLayer.innerHTML = vState.ships.map(s => {
                const isSel = vState.selectedEntity && vState.selectedEntity.kind === 'ship' && vState.selectedEntity.id === s.id;
                const bx = s.x + s.w;
                const cx = s.x + s.w / 2;
                const my = s.y + s.h / 2;
                const rot = Number(s.rot || 0);
                const pts = `${s.x},${s.y} ${bx - 16},${s.y} ${bx},${my} ${bx - 16},${s.y + s.h} ${s.x},${s.y + s.h}`;
                return `
                    <g class="v-draggable-entity" data-kind="ship" data-id="${escapeHtml(s.id)}" transform="rotate(${rot} ${cx} ${my})" opacity="${isSel ? '1' : '0.82'}" style="cursor: move;">
                        <polygon points="${pts}" fill="#172554" stroke="${isSel ? '#facc15' : '#ec4899'}" stroke-width="${isSel ? 2.4 : 1.3}" />
                        <text x="${cx - 4}" y="${my + 3}" text-anchor="middle" fill="#fbcfe8" font-size="8.5" font-weight="600" font-family="monospace" style="pointer-events:none;">${escapeHtml(s.name)}</text>
                    </g>
                `;
            }).join('');
        }
    }

    // 2b. Sürüklenebilir Vinç Etiketleri Katmanı
    const cranesLayer = document.getElementById('vCranesLayer');
    if (cranesLayer) {
        cranesLayer.innerHTML = vState.cranes.map(c => {
            const isSel = vState.selectedEntity && vState.selectedEntity.kind === 'crane' && vState.selectedEntity.id === c.id;
            const cx = c.x + c.w / 2;
            const cy = c.y + c.h / 2;
            const rot = Number(c.rot || 0);
            return `
                <g class="v-draggable-entity" data-kind="crane" data-id="${escapeHtml(c.id)}" transform="rotate(${rot} ${cx} ${cy})" style="cursor: move;">
                    <rect x="${c.x}" y="${c.y}" width="${c.w}" height="${c.h}" rx="4" fill="#0c4a6e" stroke="${isSel ? '#facc15' : '#38bdf8'}" stroke-width="${isSel ? 2.2 : 1.1}" />
                    <text x="${cx}" y="${cy + 3.5}" text-anchor="middle" fill="#e0f2fe" font-size="9.5" font-weight="700" font-family="monospace" style="pointer-events:none;">${escapeHtml(c.name)}</text>
                </g>
            `;
        }).join('');
    }

    // Tesis, Gemi ve Vinç sürükleme / tıklama olaylarını bağla
    document.querySelectorAll('#vectorWorldGroup .v-draggable-entity').forEach(el => {
        el.style.cursor = state.editEnabled ? 'move' : 'pointer';
        el.addEventListener('mousedown', (e) => {
            if (state.mode === 'add' || vState.rulerMode) return;
            e.stopPropagation();
            const kind = el.dataset.kind;
            const id = el.dataset.id;
            if (!state.editEnabled) {
                openVectorEntityInspector(kind, id);
                return;
            }
            const ent = findVectorEntity(kind, id);
            if (!ent) return;
            const pt = toVectorSvgPoint(e.clientX, e.clientY);
            vState.drag = {
                type: kind,
                id,
                offsetX: pt.x - ent.x,
                offsetY: pt.y - ent.y,
                moved: false,
            };
        });
    });

    // 3. Ölçek Katmanı
    const scaleLayer = document.getElementById('vScaleLayer');
    if (scaleLayer) {
        scaleLayer.style.display = vState.layers.scale ? 'inline' : 'none';
    }

    // 4. Direkler, Kameralar, Antenler (P2P), Switch, AP ve Görüş Konileri + Topoloji Çizgileri
    const defsG = document.getElementById('vFovDefs');
    const conesG = document.getElementById('vConesLayer');
    const linksG = document.getElementById('vLinksLayer');
    const camsG = document.getElementById('vCamerasLayer');
    if (!defsG || !conesG || !camsG) return;

    const allMapItems = state.items.filter(i => i.map_id === state.activeMapId && i.type !== 'building');
    const mapNodes = allMapItems.filter(i => {
        if (state.typeFilter !== 'all' && i.type !== state.typeFilter) return false;
        if (state.statusFilter !== 'all' && i.type !== 'pole' && i.zabbix_status !== state.statusFilter) return false;
        return true;
    });

    // 4-0. 2D Topoloji Bağlantı Çizgileri
    if (linksG) {
        if (state.showLinks) {
            const mapLinks = state.links.filter(l => l.map_id === state.activeMapId);
            linksG.innerHTML = mapLinks.map(link => {
                const from = allMapItems.find(i => i.id === link.from_item_id);
                const to = allMapItems.find(i => i.id === link.to_item_id);
                if (!from || !to) return '';
                const x1 = (Number(from.x_percent) / 100) * V_WIDTH;
                const y1 = (Number(from.y_percent) / 100) * V_HEIGHT;
                const x2 = (Number(to.x_percent) / 100) * V_WIDTH;
                const y2 = (Number(to.y_percent) / 100) * V_HEIGHT;
                const color = link.color || LINK_COLORS[link.link_type] || '#3b82f6';
                const dash = link.link_type === 'p2p' ? '8 5' : (link.link_type === 'power' ? '4 4' : '');
                return `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${color}" stroke-width="2.2" stroke-opacity="0.88" ${dash ? `stroke-dasharray="${dash}"` : ''} />`;
            }).join('');
        } else {
            linksG.innerHTML = '';
        }
    }

    const poles = mapNodes.filter(i => i.type === 'pole');
    const directionalNodes = mapNodes.filter(i => ['camera', 'p2p'].includes(i.type));
    const infraNodes = mapNodes.filter(i => ['switch', 'ap', 'rack', 'other'].includes(i.type));

    conesG.style.display = vState.layers.cones ? 'inline' : 'none';

    let defsHtml = '';
    let conesHtml = '';
    let camsHtml = '';

    // 4a. Kamera & Anten (P2P) Konileri
    directionalNodes.forEach(cam => {
        const isAnt = cam.type === 'p2p';
        const cx = (Number(cam.x_percent) / 100) * V_WIDTH;
        const cy = (Number(cam.y_percent) / 100) * V_HEIGHT;
        const angle = Number(cam.fov_angle ?? 0);
        const spread = Math.max(10, Math.min(360, Number(cam.fov_spread ?? (isAnt ? 32 : 65))));
        const rangePct = Math.max(2, Math.min(45, Number(cam.fov_range ?? (isAnt ? 16 : 9))));
        const r = (rangePct / 100) * V_WIDTH;
        const rangeMeters = Math.round(r * V_METERS_PER_PX);

        let color = cam.fov_color || '';
        if (!color) {
            if (cam.zabbix_status === 'offline') color = '#ef4444';
            else if (cam.zabbix_status === 'online') color = isAnt ? '#a855f7' : '#22c55e';
            else color = isAnt ? '#a855f7' : '#22d3ee';
        }
        const isSelected = cam.id === state.selectedItemId;
        const gradId = `vGrad_${cam.id}`;
        const dashAttr = isAnt ? 'stroke-dasharray="6 4"' : '';

        defsHtml += `
            <radialGradient id="${gradId}" gradientUnits="userSpaceOnUse" cx="${cx}" cy="${cy}" r="${r}">
                <stop offset="0%" stop-color="${color}" stop-opacity="${isSelected ? '0.62' : '0.42'}" />
                <stop offset="65%" stop-color="${color}" stop-opacity="${isSelected ? '0.24' : '0.14'}" />
                <stop offset="100%" stop-color="${color}" stop-opacity="0.02" />
            </radialGradient>
        `;

        const coneClass = isSelected ? 'sp-fov-cone-selected' : 'sp-fov-cone';
        if (spread >= 359) {
            conesHtml += `<circle class="${coneClass}" cx="${cx}" cy="${cy}" r="${r}" fill="url(#${gradId})" stroke="${color}" stroke-width="${isSelected ? 2.2 : 1.3}" stroke-opacity="0.85" ${dashAttr} />`;
        } else {
            const half = spread / 2;
            const sRad = ((angle - half) * Math.PI) / 180;
            const eRad = ((angle + half) * Math.PI) / 180;
            const x1 = cx + r * Math.cos(sRad);
            const y1 = cy + r * Math.sin(sRad);
            const x2 = cx + r * Math.cos(eRad);
            const y2 = cy + r * Math.sin(eRad);
            const largeArc = spread > 180 ? 1 : 0;

            conesHtml += `<path class="${coneClass}" d="M ${cx} ${cy} L ${x1} ${y1} A ${r} ${r} 0 ${largeArc} 1 ${x2} ${y2} Z" fill="url(#${gradId})" stroke="${color}" stroke-width="${isSelected ? 2.2 : 1.3}" stroke-opacity="0.85" ${dashAttr} />`;
        }

        // Seçili kamera/anten için 3 sürüklenebilir tutamaç + metre etiketi (Sadece Düzenle modunda)
        if (isSelected && state.editEnabled) {
            const cRad = (angle * Math.PI) / 180;
            const hx = cx + r * Math.cos(cRad);
            const hy = cy + r * Math.sin(cRad);
            conesHtml += `
                <line x1="${cx}" y1="${cy}" x2="${hx}" y2="${hy}" stroke="#facc15" stroke-width="1.8" stroke-dasharray="6 4" />
                <rect x="${hx - 24}" y="${hy - 28}" width="48" height="17" rx="4" fill="#0f172a" stroke="#facc15" stroke-width="1" />
                <text x="${hx}" y="${hy - 16}" text-anchor="middle" fill="#fde047" font-size="9.5" font-weight="700" font-family="monospace">${rangeMeters}m</text>
                <circle class="sp-fov-handle v-fov-handle" data-cam-id="${cam.id}" data-handle-type="tip" cx="${hx}" cy="${hy}" r="9" fill="#facc15" stroke="#0f172a" stroke-width="2.2" style="cursor: grab;" />
            `;
            if (spread < 359) {
                const half = spread / 2;
                const a1 = ((angle - half) * Math.PI) / 180;
                const a2 = ((angle + half) * Math.PI) / 180;
                conesHtml += `
                    <circle class="sp-fov-handle v-fov-handle" data-cam-id="${cam.id}" data-handle-type="spread" cx="${cx + r * 0.72 * Math.cos(a1)}" cy="${cy + r * 0.72 * Math.sin(a1)}" r="7.5" fill="#38bdf8" stroke="#0f172a" stroke-width="2" style="cursor: ew-resize;" />
                    <circle class="sp-fov-handle v-fov-handle" data-cam-id="${cam.id}" data-handle-type="spread" cx="${cx + r * 0.72 * Math.cos(a2)}" cy="${cy + r * 0.72 * Math.sin(a2)}" r="7.5" fill="#38bdf8" stroke="#0f172a" stroke-width="2" style="cursor: ew-resize;" />
                `;
            }
        }

        // Eğer bir direğe takılıysa, tıklama kolaylığı için ikonu kendi bakış yönünde +22px kaydırarak çiz
        const isMountedOnPole = cam.parent_item_id && poles.some(p => p.id === Number(cam.parent_item_id));
        const aimRad = (angle * Math.PI) / 180;
        const nx = isMountedOnPole ? cx + 22 * Math.cos(aimRad) : cx;
        const ny = isMountedOnPole ? cy + 22 * Math.sin(aimRad) : cy;

        if (isAnt) {
            // Anten (P2P) elmas ikonu
            const s = isSelected ? 11 : 9;
            camsHtml += `
                <g class="v-cam-node" data-cam-id="${cam.id}" style="cursor: pointer;">
                    <polygon points="${nx},${ny - s} ${nx + s},${ny} ${nx},${ny + s} ${nx - s},${ny}" fill="#0f172a" stroke="${color}" stroke-width="${isSelected ? 2.8 : 2}" />
                    <circle cx="${nx}" cy="${ny}" r="3.5" fill="${color}" />
                    <rect x="${nx - 36}" y="${ny + 12}" width="72" height="15" rx="4" fill="#1e1b4b" fill-opacity="0.92" stroke="${isSelected ? '#facc15' : '#a855f7'}" stroke-width="1" />
                    <text x="${nx}" y="${ny + 22.5}" text-anchor="middle" fill="#f3e8ff" font-size="9" font-weight="700" font-family="monospace">${escapeHtml((cam.code || cam.name).slice(0, 11))}</text>
                </g>
            `;
        } else {
            // Kamera dairesel ikonu
            camsHtml += `
                <g class="v-cam-node" data-cam-id="${cam.id}" style="cursor: pointer;">
                    <circle cx="${nx}" cy="${ny}" r="${isSelected ? 11 : 9.5}" fill="#0f172a" stroke="${color}" stroke-width="${isSelected ? 2.8 : 2}" />
                    <circle cx="${nx}" cy="${ny}" r="4.2" fill="${color}" />
                    <rect x="${nx - 36}" y="${ny + 12}" width="72" height="15" rx="4" fill="#0f172a" fill-opacity="0.92" stroke="${isSelected ? '#facc15' : '#334155'}" stroke-width="1" />
                    <text x="${nx}" y="${ny + 22.5}" text-anchor="middle" fill="#f8fafc" font-size="9" font-weight="700" font-family="monospace">${escapeHtml((cam.code || cam.name).slice(0, 11))}</text>
                </g>
            `;
        }
    });

    // 4b. Direk (Pole) Noktaları (En üstte net görünür)
    poles.forEach(pole => {
        const px = (Number(pole.x_percent) / 100) * V_WIDTH;
        const py = (Number(pole.y_percent) / 100) * V_HEIGHT;
        const isSelected = pole.id === state.selectedItemId;
        const mountedCount = directionalNodes.filter(c => Number(c.parent_item_id) === pole.id).length;

        camsHtml += `
            <g class="v-cam-node" data-cam-id="${pole.id}" style="cursor: ${state.editEnabled ? 'move' : 'pointer'};">
                <rect x="${px - 11}" y="${py - 11}" width="22" height="22" rx="5" fill="#451a03" stroke="${isSelected ? '#facc15' : '#f59e0b'}" stroke-width="${isSelected ? 3 : 2.2}" />
                <circle cx="${px}" cy="${py}" r="4" fill="#fde047" />
                <rect x="${px - 42}" y="${py - 30}" width="84" height="16" rx="4" fill="#451a03" fill-opacity="0.95" stroke="${isSelected ? '#facc15' : '#f59e0b'}" stroke-width="1" />
                <text x="${px}" y="${py - 19}" text-anchor="middle" fill="#fef08a" font-size="9.5" font-weight="700" font-family="monospace">${escapeHtml((pole.code || pole.name).slice(0, 10))}${mountedCount > 0 ? ' [' + mountedCount + ']' : ''}</text>
            </g>
        `;
    });

    // 4c. Switch, AP, Rack ve Diğer Öğeler
    infraNodes.forEach(node => {
        const nx = (Number(node.x_percent) / 100) * V_WIDTH;
        const ny = (Number(node.y_percent) / 100) * V_HEIGHT;
        const isSelected = node.id === state.selectedItemId;
        const isLinkStart = node.id === state.linkStartItemId;
        const meta = TYPE_META[node.type] || TYPE_META.other;
        const color = node.zabbix_status === 'offline' ? '#ef4444' : (node.zabbix_status === 'online' ? '#22c55e' : meta.color);

        camsHtml += `
            <g class="v-cam-node" data-cam-id="${node.id}" style="cursor: ${state.editEnabled ? 'move' : 'pointer'};">
                <rect x="${nx - 11}" y="${ny - 11}" width="22" height="22" rx="6" fill="#0f172a" stroke="${isLinkStart ? '#facc15' : (isSelected ? '#facc15' : color)}" stroke-width="${isSelected || isLinkStart ? 3 : 2}" />
                <circle cx="${nx}" cy="${ny}" r="4.5" fill="${color}" />
                <rect x="${nx - 38}" y="${ny + 13}" width="76" height="15" rx="4" fill="#0f172a" fill-opacity="0.92" stroke="${isSelected ? '#facc15' : color}" stroke-width="1" />
                <text x="${nx}" y="${ny + 23.5}" text-anchor="middle" fill="#f8fafc" font-size="9" font-weight="700" font-family="monospace">${escapeHtml((node.code || node.name).slice(0, 11))}</text>
            </g>
        `;
    });

    defsG.innerHTML = defsHtml;
    conesG.innerHTML = conesHtml;
    camsG.innerHTML = camsHtml;

    // Kamera / Direk / Anten / Switch noktalarını sürükle (Düzenle modunda), bağla (link modunda) veya tıkla
    camsG.querySelectorAll('.v-cam-node').forEach(node => {
        const camId = Number(node.dataset.camId);
        node.addEventListener('mousedown', (e) => {
            if (state.mode === 'add' || vState.rulerMode) return;
            e.stopPropagation();
            if (state.mode === 'link') {
                handleLinkClick(camId);
                return;
            }
            if (!state.editEnabled) {
                openInspector(camId);
                return;
            }
            vState.drag = { type: 'cam', id: camId, moved: false };
        });
    });

    conesG.querySelectorAll('.v-fov-handle').forEach(h => {
        h.addEventListener('mousedown', (e) => {
            e.stopPropagation();
            vState.drag = {
                type: h.dataset.handleType || 'tip',
                id: Number(h.dataset.camId),
            };
        });
    });

    // 5. Seçili Bina / Gemi / Vinç için Harita Üzerinden Ölçeklendirme, Döndürme ve Serbest Köşe Tutamaçları
    renderVectorEntityHandles();
}

function renderVectorEntityHandles() {
    const handlesG = document.getElementById('vEntityHandlesLayer');
    if (!handlesG) return;

    if (!vState.selectedEntity || !state.editEnabled) {
        handlesG.innerHTML = '';
        return;
    }

    const { kind, id } = vState.selectedEntity;
    const ent = findVectorEntity(kind, id);
    if (!ent) {
        handlesG.innerHTML = '';
        return;
    }

    // Serbest çokgen (polygon) köşe tutamaçları + kenar ortası (+ köşe ekle)
    if (kind === 'facility' && Array.isArray(ent.points) && ent.points.length >= 3) {
        let html = '';
        const pts = ent.points;
        for (let i = 0; i < pts.length; i++) {
            const p1 = pts[i];
            const p2 = pts[(i + 1) % pts.length];
            const mx = ent.x + (p1.dx + p2.dx) / 2;
            const my = ent.y + (p1.dy + p2.dy) / 2;
            // Kenar ortası: yeni köşe ekleme noktası
            html += `
                <g class="v-poly-add" data-edge-idx="${i}" style="cursor: copy;">
                    <circle cx="${mx}" cy="${my}" r="6.5" fill="#10b981" fill-opacity="0.9" stroke="#0f172a" stroke-width="1.5" />
                    <text x="${mx}" y="${my + 3.5}" text-anchor="middle" fill="#fff" font-size="10" font-weight="700" style="pointer-events:none;">+</text>
                </g>
            `;
        }
        pts.forEach((p, idx) => {
            const vx = ent.x + p.dx;
            const vy = ent.y + p.dy;
            html += `
                <circle class="v-poly-vertex sp-fov-handle" data-vertex-idx="${idx}" cx="${vx}" cy="${vy}" r="8" fill="#38bdf8" stroke="#0f172a" stroke-width="2.2" style="cursor: grab;">
                    <title>Sürükle: Köşeyi Taşı • Çift Tık: Köşeyi Sil</title>
                </circle>
            `;
        });
        handlesG.innerHTML = html;

        handlesG.querySelectorAll('.v-poly-vertex').forEach(v => {
            const idx = Number(v.dataset.vertexIdx);
            v.addEventListener('mousedown', (e) => {
                e.stopPropagation();
                vState.drag = { type: 'ent-vertex', kind: 'facility', id, vertexIdx: idx, moved: false };
            });
            v.addEventListener('dblclick', async (e) => {
                e.stopPropagation();
                if (ent.points.length <= 3) return;
                ent.points.splice(idx, 1);
                renderVectorFovStage();
                await saveVectorLayoutToDb();
            });
        });

        handlesG.querySelectorAll('.v-poly-add').forEach(btn => {
            btn.addEventListener('mousedown', async (e) => {
                e.stopPropagation();
                const i = Number(btn.dataset.edgeIdx);
                const p1 = ent.points[i];
                const p2 = ent.points[(i + 1) % ent.points.length];
                const newPt = { dx: Math.round((p1.dx + p2.dx) / 2), dy: Math.round((p1.dy + p2.dy) / 2) };
                ent.points.splice(i + 1, 0, newPt);
                renderVectorFovStage();
                await saveVectorLayoutToDb();
            });
        });
        return;
    }

    // Dikdörtgen / Gemi / Vinç için 4 köşe ölçeklendirme karesi + 1 üst döndürme tutamacı
    const cx = ent.x + ent.w / 2;
    const cy = ent.y + ent.h / 2;
    const rot = Number(ent.rot || 0);
    const corners = [
        { x: ent.x, y: ent.y },
        { x: ent.x + ent.w, y: ent.y },
        { x: ent.x + ent.w, y: ent.y + ent.h },
        { x: ent.x, y: ent.y + ent.h },
    ];

    let html = `<g transform="rotate(${rot} ${cx} ${cy})">`;
    // Üst döndürme kolu (yeşil daire)
    html += `
        <line x1="${cx}" y1="${ent.y}" x2="${cx}" y2="${ent.y - 24}" stroke="#22c55e" stroke-width="1.8" stroke-dasharray="3 2" />
        <circle class="v-ent-rotate-handle sp-fov-handle" cx="${cx}" cy="${ent.y - 24}" r="7.5" fill="#22c55e" stroke="#0f172a" stroke-width="2" style="cursor: grab;">
            <title>Sürükle: Döndür</title>
        </circle>
    `;
    // 4 köşe ölçeklendirme tutamacı (sarı kareler)
    corners.forEach(c => {
        html += `
            <rect class="v-ent-resize-handle sp-fov-handle" x="${c.x - 6}" y="${c.y - 6}" width="12" height="12" rx="2" fill="#facc15" stroke="#0f172a" stroke-width="2" style="cursor: nwse-resize;">
                <title>Sürükle: Harita Üzerinden Ölçeklendir</title>
            </rect>
        `;
    });
    html += '</g>';

    handlesG.innerHTML = html;

    handlesG.querySelectorAll('.v-ent-resize-handle').forEach(h => {
        h.addEventListener('mousedown', (e) => {
            e.stopPropagation();
            vState.drag = { type: 'ent-resize', kind, id, cx, cy, moved: false };
        });
    });

    handlesG.querySelectorAll('.v-ent-rotate-handle').forEach(h => {
        h.addEventListener('mousedown', (e) => {
            e.stopPropagation();
            vState.drag = { type: 'ent-rotate', kind, id, moved: false };
        });
    });
}

// =========================================================================
// ZABBIX CİHAZ HAVUZU — SÜRÜKLE & HARİTAYA BIRAK (3D + KAT PLANI + 2D VEKTÖR)
// =========================================================================
let zbxPaletteOpen = false;
let zbxPaletteHosts = [];
let zbxPaletteGroups = {};

function updateLayoutColumns() {
    // Tarz 1: Sağ Komuta Tablosu sabit 395px, alt inceleme kartı yerleşik (haritayı daraltmaz)
}

function switchRightTab(tab) {
    const isZbx = tab === 'zabbix';
    document.getElementById('tabZabbixPool')?.classList.toggle('active', isZbx);
    document.getElementById('tabPlacedList')?.classList.toggle('active', !isZbx);
    document.getElementById('paneZabbixPool')?.classList.toggle('active', isZbx);
    document.getElementById('panePlacedList')?.classList.toggle('active', !isZbx);
    if (!isZbx) renderPlacedItemsTable();
}

function renderPlacedItemsTable() {
    const tbody = document.getElementById('placedItemsTableBody');
    if (!tbody) return;

    const q = (document.getElementById('placedTableSearch')?.value || '').trim().toLowerCase();
    let list = state.items.filter(i => i.map_id === state.activeMapId);

    if (q !== '') {
        list = list.filter(i => `${i.name} ${i.code || ''} ${i.ip_address || ''} ${i.type}`.toLowerCase().includes(q));
    }

    // Offline cihazları en üste sırala
    const rank = s => s === 'offline' ? 0 : (s === 'online' ? 1 : 2);
    list.sort((a, b) => rank(a.zabbix_status) - rank(b.zabbix_status) || a.name.localeCompare(b.name, 'tr'));

    if (list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4 small">Bu haritada eşleşen cihaz yok.</td></tr>';
        return;
    }

    tbody.innerHTML = list.map(item => {
        const meta = TYPE_META[item.type] || TYPE_META.other;
        const dotCls = item.zabbix_status === 'online' ? 'on' : (item.zabbix_status === 'offline' ? 'off' : '');
        const isSel = item.id === state.selectedItemId;
        return `
            <tr class="${isSel ? 'sp-row-selected' : ''}" style="cursor: pointer;" onclick="focusOnItem(${item.id})">
                <td><span class="sp-sdot ${dotCls}"></span></td>
                <td>
                    <span class="sp-t-name" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</span>
                    <span class="sp-t-ip">${escapeHtml(item.ip_address || item.code || '—')}</span>
                </td>
                <td><span class="badge bg-light text-secondary border" style="font-size: 9.5px;">${meta.label}</span></td>
                <td class="text-end">
                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-1.5" style="font-size: 10.5px;">Göster</button>
                </td>
            </tr>
        `;
    }).join('');
}

async function sync3dTo2dNow() {
    if (!confirm('3D Ana Saha haritasındaki direk, kamera, anten, switch ve AP öğeleri 2D Görüş Açısı haritasına aktarılsın mı?\n(2D haritada zaten bulunan cihazlar atlanacaktır.)')) {
        return;
    }
    try {
        const res = await fetch(ROUTES.sync3dTo2d, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
        });
        const json = await res.json();
        if (json.success) {
            await loadPlanData(true);
            alert(json.message || 'Aktarım tamamlandı.');
        } else {
            alert(json.error || 'Aktarım sırasında hata oluştu.');
        }
    } catch (err) {
        alert('Aktarım hatası: ' + err.message);
    }
}

async function toggleZabbixPalette(forceState = null) {
    if (forceState === true) switchRightTab('zabbix');
    if (zbxPaletteHosts.length === 0) {
        await loadZabbixPalette(false);
    } else {
        renderZabbixPaletteList();
    }
}

async function loadZabbixPalette(forceRefresh = false) {
    const listEl = document.getElementById('zbxPaletteList');
    if (!listEl) return;
    if (!forceRefresh && zbxPaletteHosts.length > 0) {
        renderZabbixPaletteList();
        return;
    }

    listEl.innerHTML = '<tr><td colspan="4" class="text-center text-muted small py-4"><span class="spinner-border spinner-border-sm me-1"></span>Zabbix hostları çekiliyor...</td></tr>';

    try {
        const res = await fetch(ROUTES.zabbixHosts, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (!json.success) {
            listEl.innerHTML = `<tr><td colspan="4" class="p-2"><div class="alert alert-danger small mb-0">${escapeHtml(json.error || 'Zabbix hostları alınamadı.')}</div></td></tr>`;
            return;
        }

        zbxPaletteHosts = json.hosts || [];
        zbxPaletteGroups = json.groups || {};

        const grpSel = document.getElementById('zbxPalGroupFilter');
        const prevVal = grpSel.value;
        let gHtml = `<option value="all">Tüm Zabbix Grupları (${zbxPaletteHosts.length})</option>`;
        Object.entries(zbxPaletteGroups).forEach(([gName, cnt]) => {
            gHtml += `<option value="${escapeHtml(gName)}">${escapeHtml(gName)} (${cnt})</option>`;
        });
        grpSel.innerHTML = gHtml;
        if (prevVal && [...grpSel.options].some(o => o.value === prevVal)) {
            grpSel.value = prevVal;
        } else if (zbxPaletteGroups['CAMERA_SAHA']) {
            grpSel.value = 'CAMERA_SAHA';
        }

        // Üst başlıktaki Zabbix rozetini toplam cihaz sayısıyla zenginleştir
        const zBadge = document.getElementById('zabbixBadge');
        if (zBadge && zbxPaletteHosts.length > 0) {
            zBadge.innerHTML = `<span class="sp-sdot on"></span>Zabbix Bağlı (${zbxPaletteHosts.length} Cihaz)`;
            zBadge.classList.remove('sp-badge-muted');
        }

        renderZabbixPaletteList();
    } catch (err) {
        listEl.innerHTML = `<tr><td colspan="4" class="p-2"><div class="alert alert-danger small mb-0">Bağlantı hatası: ${escapeHtml(err.message)}</div></td></tr>`;
    }
}

function renderZabbixPaletteList() {
    const listEl = document.getElementById('zbxPaletteList');
    if (!listEl) return;

    const grp = document.getElementById('zbxPalGroupFilter')?.value || 'all';
    const q = (document.getElementById('zbxPalSearch')?.value || '').trim().toLowerCase();
    const unplacedOnly = document.getElementById('zbxPalUnplacedOnly')?.checked ?? true;

    const placedHostIds = new Set(
        state.items
            .filter(i => i.map_id === state.activeMapId && i.zabbix_host_id)
            .map(i => String(i.zabbix_host_id))
    );
    const placedIps = new Set(
        state.items
            .filter(i => i.map_id === state.activeMapId && i.ip_address)
            .map(i => String(i.ip_address).trim())
    );

    // Seçili grup için canlı yerleştirme ilerleme çubuğu
    const groupHosts = zbxPaletteHosts.filter(h => grp === 'all' || (h.groups || []).includes(grp));
    const placedInGroup = groupHosts.filter(h => placedHostIds.has(String(h.hostid)) || (h.ip && placedIps.has(String(h.ip).trim()))).length;
    const pct = groupHosts.length > 0 ? Math.round((placedInGroup / groupHosts.length) * 100) : 0;
    const progLbl = document.getElementById('zbxProgressLabel');
    const progPct = document.getElementById('zbxProgressPct');
    const progFill = document.getElementById('zbxProgressFill');
    if (progLbl) progLbl.innerHTML = `<strong>${escapeHtml(grp === 'all' ? 'Tüm Gruplar' : grp)}</strong> yerleşimi`;
    if (progPct) progPct.textContent = `${placedInGroup} / ${groupHosts.length} (%${pct})`;
    if (progFill) progFill.style.width = `${pct}%`;

    const filtered = groupHosts.filter(h => {
        const isPlaced = placedHostIds.has(String(h.hostid)) || (h.ip && placedIps.has(String(h.ip).trim()));
        if (unplacedOnly && isPlaced) return false;
        if (q !== '') {
            const hay = `${h.name} ${h.host} ${h.ip} ${(h.groups || []).join(' ')}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });

    const cntEl = document.getElementById('zbxPalCount');
    if (cntEl) cntEl.textContent = `${filtered.length} cihaz listeleniyor`;

    if (filtered.length === 0) {
        listEl.innerHTML = '<tr><td colspan="4" class="text-center text-muted small py-4">Eşleşen cihaz bulunamadı.</td></tr>';
        return;
    }

    const visible = filtered.slice(0, 140);
    const canDrag = state.editEnabled;
    listEl.innerHTML = visible.map(h => {
        const isPlaced = placedHostIds.has(String(h.hostid)) || (h.ip && placedIps.has(String(h.ip).trim()));
        const dotCls = h.status === 'online' ? 'on' : (h.status === 'offline' ? 'off' : '');
        const meta = TYPE_META[h.suggested_type] || TYPE_META.camera;
        return `
            <tr class="zbx-drag-card" draggable="${canDrag ? 'true' : 'false'}" data-host-id="${escapeHtml(h.hostid)}" style="${isPlaced ? 'opacity: 0.55;' : ''}">
                <td><span class="sp-sdot ${dotCls}"></span></td>
                <td>
                    <span class="sp-t-name" title="${escapeHtml(h.name)}">${escapeHtml(h.name)}</span>
                    <span class="sp-t-ip">${escapeHtml(h.ip || 'IP yok')}</span>
                </td>
                <td><span class="badge bg-light text-secondary border" style="font-size: 9.5px;">${meta.label}</span></td>
                <td class="text-end">
                    ${isPlaced
                        ? '<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 9.5px;">Haritada</span>'
                        : (canDrag
                            ? '<span class="sp-drag-pill"><i class="bi bi-grip-vertical"></i>Sürükle</span>'
                            : '<span class="sp-drag-pill locked" onclick="setEditMode(true)" title="Sürüklemek için Düzenle moduna geçin"><i class="bi bi-lock-fill"></i>Düzenle</span>')}
                </td>
            </tr>
        `;
    }).join('') + (filtered.length > 140 ? `<tr><td colspan="4" class="text-center small text-muted py-2">+${filtered.length - 140} cihaz daha (arama ile daraltın)</td></tr>` : '');

    if (canDrag) {
        listEl.querySelectorAll('.zbx-drag-card').forEach(row => {
            row.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData('text/zabbix-host-id', row.dataset.hostId);
                e.dataTransfer.effectAllowed = 'copy';
            });
        });
    }
}

function initZabbixDragDrop() {
    const targets = [
        document.getElementById('mapViewport'),
        document.getElementById('vectorFovStage'),
    ].filter(Boolean);

    targets.forEach(target => {
        target.addEventListener('dragover', (e) => {
            if (!e.dataTransfer.types.includes('text/zabbix-host-id')) return;
            e.preventDefault();
            e.dataTransfer.dropEffect = 'copy';
            target.style.outline = '3px dashed #38bdf8';
            target.style.outlineOffset = '-3px';
        });

        target.addEventListener('dragleave', () => {
            target.style.outline = '';
        });

        target.addEventListener('drop', async (e) => {
            target.style.outline = '';
            const hostId = e.dataTransfer.getData('text/zabbix-host-id');
            if (!hostId) return;
            e.preventDefault();

            const host = zbxPaletteHosts.find(h => String(h.hostid) === String(hostId));
            if (!host || !state.activeMapId) return;

            let xPct = 50, yPct = 50, parentId = null;

            if (state.viewMode === 'camera_fov') {
                const pt = toVectorSvgPoint(e.clientX, e.clientY);
                xPct = Number(Math.max(0.5, Math.min(99.5, (pt.x / V_WIDTH) * 100)).toFixed(3));
                yPct = Number(Math.max(0.5, Math.min(99.5, (pt.y / V_HEIGHT) * 100)).toFixed(3));

                // Yakında bir Direk varsa (45px içinde) otomatik o direğe bağla!
                const poles = state.items.filter(i => i.map_id === state.activeMapId && i.type === 'pole');
                let bestDist = 45;
                poles.forEach(p => {
                    const px = (Number(p.x_percent) / 100) * V_WIDTH;
                    const py = (Number(p.y_percent) / 100) * V_HEIGHT;
                    const d = Math.hypot(pt.x - px, pt.y - py);
                    if (d < bestDist) {
                        bestDist = d;
                        parentId = p.id;
                        xPct = Number(p.x_percent);
                        yPct = Number(p.y_percent);
                    }
                });
            } else {
                const img = document.getElementById('mapBaseImage');
                const rect = img.getBoundingClientRect();
                if (rect.width <= 0 || rect.height <= 0) return;
                xPct = Number(Math.max(0.5, Math.min(99.5, ((e.clientX - rect.left) / rect.width) * 100)).toFixed(3));
                yPct = Number(Math.max(0.5, Math.min(99.5, ((e.clientY - rect.top) / rect.height) * 100)).toFixed(3));
            }

            await dropZabbixHostOnMap(host, xPct, yPct, parentId);
        });
    });
}

async function dropZabbixHostOnMap(host, xPct, yPct, parentId = null) {
    const itemType = host.suggested_type || 'camera';
    const isAnt = itemType === 'p2p';
    const payload = {
        map_id: state.activeMapId,
        type: itemType,
        name: host.name,
        code: host.name.length <= 24 ? host.name : host.name.slice(0, 24),
        x_percent: xPct,
        y_percent: yPct,
        fov_angle: 0,
        fov_spread: isAnt ? 32 : 65,
        fov_range: isAnt ? 16 : 9,
        parent_item_id: parentId,
        ip_address: host.ip || null,
        zabbix_host_id: String(host.hostid),
        zabbix_host_name: host.name,
        zabbix_status: host.status || 'unknown',
        notes: (host.groups && host.groups.length) ? `Zabbix Grubu: ${host.groups.join(', ')}` : null,
    };

    try {
        const res = await fetch(ROUTES.storeItem, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (json.success) {
            await loadPlanData(true);
            renderZabbixPaletteList();
            openInspector(json.item.id);
        } else {
            alert(json.message || json.error || 'Zabbix cihazı haritaya eklenemedi.');
        }
    } catch (err) {
        alert('Ekleme hatası: ' + err.message);
    }
}

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
}
</script>
@endpush
@endsection
