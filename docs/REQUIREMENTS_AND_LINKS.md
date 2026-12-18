# OpsDock — Tüm Gereksinimler ve Resmi İndirme Bağlantıları (TR / EN)
# OpsDock — Complete Requirements & Official Download Links (TR / EN)

> 🇹🇷 Bu dosya, **OpsDock** uygulamasını sıfırdan kurmak, demo modunda denemek veya kurumsal canlı ortamda (Windows IIS / Linux Nginx) çalıştırmak için gereken **tüm yazılım, eklenti, port ve entegrasyon gereksinimlerini resmi indirme bağlantılarıyla** tek yerde toplar.
>
> 🇬🇧 This document consolidates **all software, PHP extensions, ports, and optional integration requirements with official download links** needed to run **OpsDock** locally in Demo Mode or in Production (Windows IIS / Linux Nginx).

---

## 1. Zorunlu Temel Yazılımlar / Core Required Software

| Yazılım / Software | Gerekli Sürüm / Version | Amaç (TR / EN) | Resmi İndirme / Official Link |
| :--- | :--- | :--- | :--- |
| **PHP** | **8.2+** *(8.3 önerilir / recommended)* | Uygulama çalışma zamanı / Application runtime | [Windows PHP (NTS x64)](https://windows.php.net/download/) • [Linux / macOS PHP](https://www.php.net/downloads.php) |
| **Visual C++ Redistributable** *(Sadece Windows)* | **2015–2022 (x64)** | Windows'ta PHP'nin çalışması için zorunlu / Required for PHP on Windows | [Microsoft VC++ x64](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist) |
| **Composer** | **2.x** | PHP paket yöneticisi / PHP dependency manager | [getcomposer.org/download](https://getcomposer.org/download/) |
| **Git** | **2.x** | Kaynak kodu indirmek için / Cloning repository | [git-scm.com/downloads](https://git-scm.com/downloads) |
| **SQLite 3** *(Demo için)* | **3.x** *(PHP ile dahili)* | 2 dakikalık lokal demo / Instant local demo | [sqlite.org](https://www.sqlite.org/) *(PHP `pdo_sqlite` ile gelir)* |
| **PostgreSQL** *(Canlı için önerilen)* | **16 veya 18** | Kurumsal canlı veritabanı / Production database | [postgresql.org/download](https://www.postgresql.org/download/) • [pgAdmin 4](https://www.pgadmin.org/download/) |

---

## 2. Gerekli PHP Eklentileri / Required PHP Extensions

`php.ini` dosyasında (Windows) veya `apt install php8.3-*` ile (Ubuntu) aşağıdaki eklentiler aktif olmalıdır:

### Zorunlu / Mandatory
- `pdo_sqlite` *(Demo / SQLite için)* ve/veya `pdo_pgsql` + `pgsql` *(PostgreSQL için)*
- `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `bcmath`, `curl`, `gd`, `zip`

### İsteğe Bağlı (Sadece İlgili Modül Kullanılacaksa) / Optional
- `ldap` → Active Directory / LDAP kimlik doğrulama ve kullanıcı senkronizasyonu için ([PHP LDAP Docs](https://www.php.net/manual/en/book.ldap.php))
- `snmp` → Ağ yazıcılarının otomatik sayaç okuması için ([PHP SNMP Docs](https://www.php.net/manual/en/book.snmp.php))

### Ortamınızı 5 Saniyede Kontrol Edin / Quick Environment Check
```bash
php -v
composer --version
php -m | grep -E "pdo_sqlite|pdo_pgsql|mbstring|openssl|fileinfo|gd|zip|curl|ldap|snmp"
```
*(Windows PowerShell)*
```powershell
php -v; composer --version; php -m | Select-String "pdo_sqlite|pdo_pgsql|mbstring|openssl|fileinfo|gd|zip|curl|ldap|snmp"
```

---

## 3. Canlı Sunucu (Web Server) Gereksinimleri / Production Web Server

| Ortam / OS | Gerekli Bileşenler / Components | Resmi Bağlantılar / Official Links |
| :--- | :--- | :--- |
| **Windows Server (IIS)** | IIS + CGI (FastCGI) + **IIS URL Rewrite 2.1** + Task Scheduler | [IIS URL Rewrite 2.1](https://www.iis.net/downloads/microsoft/url-rewrite) • [IIS FastCGI Docs](https://learn.microsoft.com/en-us/iis/configuration/system.webserver/fastcgi/) |
| **Ubuntu / Debian (Linux)** | **Nginx** + **PHP 8.3-FPM** + **Certbot (Ücretsiz HTTPS)** + Cron | [Nginx](https://nginx.org/en/download.html) • [Certbot (Let's Encrypt)](https://certbot.eff.org/) |

> **Önerilen `php.ini` Limitleri / Recommended `php.ini` Settings:**
> `upload_max_filesize = 30M` | `post_max_size = 32M` | `memory_limit = 256M` | `max_execution_time = 120`

---

## 4. Kullanılan Açık Kaynak Kütüphaneler / Core Libraries & Stack

`composer install` komutuyla otomatik yüklenir / Installed automatically via `composer install`:

- **Laravel Framework 12:** [laravel.com/docs/12.x](https://laravel.com/docs/12.x)
- **Livewire 3:** [livewire.laravel.com](https://livewire.laravel.com/)
- **Spatie Laravel Permission (RBAC):** [spatie.be/docs/laravel-permission](https://spatie.be/docs/laravel-permission)
- **Spatie Laravel Activitylog:** [spatie.be/docs/laravel-activitylog](https://spatie.be/docs/laravel-activitylog)
- **PhpSpreadsheet (Excel Export/Import):** [phpspreadsheet.readthedocs.io](https://phpspreadsheet.readthedocs.io/)
- **Bootstrap 5.3 & Bootstrap Icons (CDN):** [getbootstrap.com](https://getbootstrap.com/) • [icons.getbootstrap.com](https://icons.getbootstrap.com/)
- **Chart.js (Dashboard Grafikleri):** [chartjs.org](https://www.chartjs.org/)

---

## 5. İsteğe Bağlı Kurumsal Entegrasyonlar / Optional Integrations

| Entegrasyon / Integration | Ne İşe Yarar? (TR / EN) | Resmi Dokümantasyon / Official Links |
| :--- | :--- | :--- |
| **Zabbix (v5.4 – v7.x)** | 3D/2D haritada canlı kamera/switch online-offline durumu & sürükle-bırak havuzu / Live device monitoring & drag-drop pool | [Zabbix Download](https://www.zabbix.com/download) • [Zabbix JSON-RPC API](https://www.zabbix.com/documentation/current/en/manual/api) |
| **Microsoft 365 (SMTP & Graph API)** | Bildirim mailleri, tek tık onay linki ve e-posta yanıt dinleyici / Email notifications & reply-to-approve listener | [Microsoft Entra Admin](https://entra.microsoft.com/) • [Graph Mail API Docs](https://learn.microsoft.com/en-us/graph/api/resources/mail-api-overview) |
| **Active Directory / LDAP** | Kurumsal şifre ile giriş ve 15 dk kullanıcı/departman senkronizasyonu / AD login & user/org sync | [Microsoft AD DS Docs](https://learn.microsoft.com/en-us/windows-server/identity/ad-ds/get-started/virtual-dc/active-directory-domain-services-overview) |
| **SNMP Yazıcı Takibi / Printers** | Aylık siyah-beyaz & renkli sayaç okuma ve matris raporu / Automated monthly counter polling | [Net-SNMP](http://www.net-snmp.org/) • [RFC 3805 Printer MIB](https://datatracker.ietf.org/doc/html/rfc3805) |
| **IFS / SAP / ERP API** | Envanter, personel zimmet ve sözleşme senkronizasyonu / Asset, custody & contract sync | [IFS Docs](https://docs.ifs.com/) • [SAP Integration Suite](https://help.sap.com/docs/integration-suite) |

---

## 6. Ağ Portları & Güvenlik Duvarı Matrisi / Network Ports & Firewall

| Servis / Service | Port & Protokol | Yön / Direction | Zorunlu mu? / Required? |
| :--- | :--- | :--- | :--- |
| Web Arayüzü (HTTP / HTTPS) | `80/TCP`, `443/TCP` (veya özel port) | Gelen / Inbound | Zorunlu / Required |
| PostgreSQL Veritabanı | `5432/TCP` | Lokal / Internal | Canlıda Zorunlu / Production |
| SMTP E-Posta (TLS) | `587/TCP` | Giden / Outbound | Opsiyonel / Optional |
| Microsoft Graph API | `443/TCP` | Giden / Outbound | Opsiyonel / Optional |
| Active Directory (LDAP / LDAPS) | `389/TCP` veya `636/TCP` | Giden / Outbound | Opsiyonel / Optional |
| Zabbix API | `80/TCP` veya `443/TCP` | Giden / Outbound | Opsiyonel / Optional |
| Yazıcı SNMP Okuma | `161/UDP` | Giden / Outbound | Opsiyonel / Optional |

---

## 7. İlgili Kılavuzlar / Related Tutorials
- 📘 **[Kurulum ve Canlı Yayın Rehberi / Installation Guide (TR & EN)](./INSTALLATION.md)**
- 🔌 **[Entegrasyon Rehberi / Integrations Tutorial (TR & EN)](./INTEGRATIONS.md)**
- 🏢 **[ERP (IFS & SAP) Entegrasyon Rehberi / ERP Integration Guide (TR & EN)](./ERP_INTEGRATION.md)**
