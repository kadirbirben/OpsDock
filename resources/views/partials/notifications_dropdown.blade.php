@php
    $notifData = app(\App\Services\NotificationService::class)->getNotifications();
    $notifCount = $notifData['count'] ?? 0;
    $urgentCount = $notifData['urgent_count'] ?? 0;
    $items = $notifData['items'] ?? [];
    $historyItems = $notifData['history_items'] ?? [];
@endphp

<div class="dropdown me-2" id="ysNotificationWrapper" data-csrf="{{ csrf_token() }}">
    <!-- ZİL BUTONU -->
    <button class="btn ys-icon-btn shadow-sm position-relative d-flex align-items-center justify-content-center border" 
            type="button" 
            id="ysNotificationDropdown" 
            data-bs-toggle="dropdown" 
            data-bs-auto-close="outside"
            aria-expanded="false" 
            title="Bildirimler ve Alarmlar"
            style="cursor: pointer; transition: all 0.2s; background: #ffffff;">
        <i id="ysNotifBellIcon" class="bi bi-bell-fill fs-5 {{ $urgentCount > 0 ? 'text-danger' : ($notifCount > 0 ? 'text-primary' : 'text-secondary') }}"></i>
        
        <span id="ysNotifBadge" 
              class="position-absolute top-0 start-100 translate-middle badge rounded-pill {{ $urgentCount > 0 ? 'bg-danger' : 'bg-primary' }} shadow-sm {{ $notifCount > 0 ? '' : 'd-none' }}" 
              style="font-size: 10px; padding: 4px 6px; font-weight: 800; border: 2px solid #ffffff;">
            {{ $notifCount > 99 ? '99+' : ($notifCount > 0 ? $notifCount : '') }}
        </span>
    </button>

    <!-- AÇILIR PANEL -->
    <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-0 mt-2" 
         aria-labelledby="ysNotificationDropdown" 
         style="width: 400px; max-width: 94vw; z-index: 1060; overflow: hidden; box-shadow: 0 16px 45px rgba(0,0,0,0.18) !important;">
        
        <!-- Header -->
        <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-bell-fill text-primary fs-5"></i>
                <span class="fw-bold text-dark" style="font-size: 14.5px;">Bildirimler & Alarmlar</span>
                <span id="ysNotifHeaderCount" class="badge {{ $urgentCount > 0 ? 'bg-danger' : 'bg-primary' }} text-white px-2 py-0.5 rounded-pill fw-bold {{ $notifCount > 0 ? '' : 'd-none' }}" style="font-size: 11px;">
                    {{ $notifCount }}
                </span>
            </div>
            
            <div id="ysNotifClearBtnWrapper" class="{{ $notifCount > 0 ? '' : 'd-none' }}">
                <button type="button" 
                        onclick="ysDismissAllNotifications(event)" 
                        class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 px-2.5 py-1 rounded-3" 
                        style="font-size: 11.5px; font-weight: 600;" 
                        title="Tümünü okundu sayarak temizle">
                    <i class="bi bi-check2-all text-primary"></i>
                    <span>Tümünü Temizle</span>
                </button>
            </div>
        </div>

        <!-- Body / Items List -->
        <div id="ysNotifItemsContainer" class="list-group list-group-flush" style="max-height: 400px; overflow-y: auto;">
            @forelse($items as $item)
            <div class="list-group-item p-3 border-bottom d-flex align-items-start gap-3 ys-notif-item position-relative" 
                 id="notif_item_{{ $item['id'] }}" 
                 data-key="{{ $item['id'] }}"
                 onclick="ysHandleNotificationClick(event, '{{ $item['id'] }}', '{{ $item['url'] }}')"
                 style="cursor: pointer; background-color: {{ !empty($item['is_urgent']) ? '#fff8f8' : '#ffffff' }}; transition: all 0.2s;">
                
                <!-- İkon -->
                <div class="flex-shrink-0 d-grid place-items-center rounded-3 {{ !empty($item['is_urgent']) ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-light text-primary border' }}" 
                     style="width: 40px; height: 40px;">
                    <i class="bi {{ $item['icon'] }} fs-5"></i>
                </div>

                <!-- İçerik -->
                <div class="flex-grow-1 min-w-0 pe-3">
                    <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                        <span class="fw-bold text-dark text-truncate" style="font-size: 13px;">
                            {{ $item['title'] }}
                        </span>
                        @if(!empty($item['badge']))
                        <span class="badge {{ $item['badge_class'] ?? 'bg-light text-dark' }} px-1.5 py-0.5" style="font-size: 10px; font-weight: 700;">
                            {{ $item['badge'] }}
                        </span>
                        @endif
                    </div>
                    
                    <div class="text-secondary mb-1" style="font-size: 12px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                        {{ $item['message'] }}
                    </div>
                    
                    <div class="text-muted d-flex align-items-center gap-1" style="font-size: 11px;">
                        <i class="bi bi-clock"></i>
                        <span>{{ $item['time'] }}</span>
                    </div>
                </div>

                <!-- Bireysel Kapat/Düşür Butonu (X) -->
                <button type="button" 
                        onclick="ysDismissSingleNotification(event, '{{ $item['id'] }}')" 
                        class="btn btn-sm btn-link text-secondary p-0 position-absolute top-0 end-0 m-2 opacity-50 hover-opacity-100" 
                        title="Bu bildirimi düşür/temizle"
                        style="width: 26px; height: 26px; display: grid; place-items: center; border-radius: 50%;">
                    <i class="bi bi-x-lg" style="font-size: 12px;"></i>
                </button>
            </div>
            @empty
            <div id="ysNotifEmptyState" class="p-4 text-center text-muted">
                <i class="bi bi-bell-slash fs-1 text-secondary opacity-50 d-block mb-2"></i>
                <div class="fw-bold text-dark" style="font-size: 14px;">Aktif Bildiriminiz Yok</div>
                <small class="text-muted">Tüm destek talepleriniz ve onay süreçleriniz güncel durumdadır.</small>
            </div>
            @endforelse

            <!-- Boş Durum Şablonu (Dinamik temizleme için gizli) -->
            <div id="ysNotifEmptyTemplate" class="p-4 text-center text-muted d-none">
                <i class="bi bi-bell-slash fs-1 text-secondary opacity-50 d-block mb-2"></i>
                <div class="fw-bold text-dark" style="font-size: 14px;">Aktif Bildiriminiz Yok</div>
                <small class="text-muted">Tüm bildirimleriniz temizlendi. Süreçleriniz günceldir.</small>
            </div>
        </div>

        <!-- Footer -->
        <div class="p-2.5 bg-light border-top text-center">
            @php
                $activeMod = session('active_portal', 'it');
            @endphp
            <a href="{{ route('tickets.index', ['module' => $activeMod]) }}" 
               class="btn btn-sm btn-link text-primary fw-bold text-decoration-none py-1" 
               style="font-size: 12.5px;">
                <span>Tüm Destek Taleplerimi Görüntüle</span>
                <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</div>

<script>
(function() {
    function getCsrfToken() {
        var wrapper = document.getElementById('ysNotificationWrapper');
        return wrapper ? wrapper.getAttribute('data-csrf') : '';
    }

    function updateBadge(count, urgentCount) {
        var badge = document.getElementById('ysNotifBadge');
        var headerCount = document.getElementById('ysNotifHeaderCount');
        var bellIcon = document.getElementById('ysNotifBellIcon');
        var clearBtn = document.getElementById('ysNotifClearBtnWrapper');

        if (count > 0) {
            if (badge) {
                badge.textContent = count > 99 ? '99+' : count;
                badge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill shadow-sm ' + 
                    (urgentCount > 0 ? 'bg-danger' : 'bg-primary');
                badge.classList.remove('d-none');
            }
            if (headerCount) {
                headerCount.textContent = count;
                headerCount.className = 'badge text-white px-2 py-0.5 rounded-pill fw-bold ' + 
                    (urgentCount > 0 ? 'bg-danger' : 'bg-primary');
                headerCount.classList.remove('d-none');
            }
            if (bellIcon) {
                bellIcon.className = 'bi bi-bell-fill fs-5 ' + (urgentCount > 0 ? 'text-danger' : 'text-primary');
            }
            if (clearBtn) {
                clearBtn.classList.remove('d-none');
            }
        } else {
            if (badge) {
                badge.textContent = '';
                badge.classList.add('d-none');
            }
            if (headerCount) {
                headerCount.textContent = '0';
                headerCount.classList.add('d-none');
            }
            if (clearBtn) clearBtn.classList.add('d-none');
            if (bellIcon) {
                bellIcon.className = 'bi bi-bell-fill fs-5 text-secondary';
            }
            showEmptyState();
        }
    }

    function showEmptyState() {
        var container = document.getElementById('ysNotifItemsContainer');
        var emptyTemplate = document.getElementById('ysNotifEmptyTemplate');
        if (container && emptyTemplate) {
            container.innerHTML = emptyTemplate.outerHTML;
            var newEmpty = container.querySelector('#ysNotifEmptyTemplate');
            if (newEmpty) {
                newEmpty.classList.remove('d-none');
            }
        }
    }

    // 1. TEKİL BİLDİRİMİ DÜŞÜR (X BUTONU)
    window.ysDismissSingleNotification = function(event, key) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }

        var itemEl = document.getElementById('notif_item_' + key);
        if (itemEl) {
            itemEl.style.opacity = '0';
            itemEl.style.transform = 'translateX(20px)';
            setTimeout(function() {
                if (itemEl.parentNode) {
                    itemEl.parentNode.removeChild(itemEl);
                }
                var remaining = document.querySelectorAll('.ys-notif-item').length;
                if (remaining === 0) {
                    showEmptyState();
                }
            }, 200);
        }

        fetch('{{ route("notifications.dismiss") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            },
            body: JSON.stringify({ notification_key: key })
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                updateBadge(data.count, data.urgent_count);
            }
        })
        .catch(function(err) {
            console.error('Bildirim düşürme hatası:', err);
        });
    };

    // 2. BİLDİRİME TIKLAYIP GİT & DÜŞÜR
    window.ysHandleNotificationClick = function(event, key, url) {
        if (event) {
            event.preventDefault();
        }

        // Anında arkada düşür
        fetch('{{ route("notifications.dismiss") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            },
            body: JSON.stringify({ notification_key: key })
        })
        .finally(function() {
            // Kullanıcıyı hedefe gecikmeden yönlendir
            window.location.href = url;
        });
    };

    // 3. TÜMÜNÜ TEMİZLE / OKUNDU SAY
    window.ysDismissAllNotifications = function(event) {
        if (event) {
            event.stopPropagation();
            event.preventDefault();
        }

        var items = document.querySelectorAll('.ys-notif-item');
        items.forEach(function(item) {
            item.style.opacity = '0';
        });

        setTimeout(function() {
            showEmptyState();
            updateBadge(0, 0);
        }, 200);

        fetch('{{ route("notifications.dismiss-all") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            }
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            updateBadge(0, 0);
        })
        .catch(function(err) {
            console.error('Tümünü temizleme hatası:', err);
        });
    };

    // 4. CANLI NABIZ (45 saniyede bir arka planda kontrol et)
    setInterval(function() {
        fetch('{{ route("notifications.poll") }}', {
            headers: { 'Accept': 'application/json' }
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (typeof data.count !== 'undefined') {
                var currentBadge = document.getElementById('ysNotifBadge');
                var currentCount = currentBadge && !currentBadge.classList.contains('d-none') ? parseInt(currentBadge.textContent) || 0 : 0;
                if (data.count !== currentCount) {
                    updateBadge(data.count, data.urgent_count);
                }
            }
        })
        .catch(function(err) {
            // sessiz geç
        });
    }, 45000);
})();
</script>
