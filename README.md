# OpsDock — Open-Source Enterprise IT Management System (ITSM)

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16%2F18-4169E1?logo=postgresql&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-10b981)

> 🇬🇧 **[English](#english-overview)** | 🇹🇷 **[Türkçe](#türkçe-özet)** | 🖼️ **[Screenshots / Ekran Görüntüleri](#screenshots)** | 📋 **[All Requirements & Official Links / Tüm Gereksinimler ve Linkler](./docs/REQUIREMENTS_AND_LINKS.md)**

---

## <a id="screenshots"></a>🖼️ Screenshots / Ekran Görüntüleri

| Executive Dashboard / Yönetim Merkezi | Multi-Portal Hub / Çoklu Hizmet Masası |
| :---: | :---: |
| ![Executive Dashboard](./docs/screenshots/03-dashboard.png) | ![Multi-Portal Hub](./docs/screenshots/02-portal.png) |

| Helpdesk Tickets / Destek Talepleri | 2-Stage Approval Detail / 2 Aşamalı Onay |
| :---: | :---: |
| ![Helpdesk Tickets](./docs/screenshots/04-tickets.png) | ![Ticket Approval Detail](./docs/screenshots/05-ticket-detail.png) |

| 3D/2D Infrastructure & CCTV Map (Zabbix) | IT Asset Inventory / BT Envanter Havuzu |
| :---: | :---: |
| ![Infrastructure Map](./docs/screenshots/10-shipyard-plan.png) | ![IT Inventory](./docs/screenshots/06-inventory.png) |

<details>
<summary><strong>📸 More Screenshots / Daha Fazla Ekran Görüntüsü (Login, Custody, Contracts, Printers, Reports, LDAP)</strong></summary>

| 1-Click Demo Login | Asset Custody / Zimmet Listesi |
| :---: | :---: |
| ![Demo Login](./docs/screenshots/01-login.png) | ![Custody List](./docs/screenshots/07-custody.png) |

| IT Contracts & Licenses / Sözleşmeler | SNMP Printer Counter Tracking / Yazıcı Takip |
| :---: | :---: |
| ![IT Contracts](./docs/screenshots/08-contracts.png) | ![Printer Tracking](./docs/screenshots/09-printers.png) |

| Consolidated Reports (PDF/Word/Excel) | Active Directory / LDAP Settings |
| :---: | :---: |
| ![Reports](./docs/screenshots/11-reports.png) | ![LDAP Settings](./docs/screenshots/12-settings-ldap.png) |

</details>

---

## <a id="english-overview"></a>🇬🇧 English Overview

**OpsDock** is a modular, production-tested **Enterprise IT Management System (ITSM)** built with **Laravel 12**, **PostgreSQL / SQLite**, and **Bootstrap 5**. It unifies Multi-Portal Helpdesk, Two-Stage Manager Approvals, IT Inventory & Custody Tracking, Interactive 3D & 2D Vector Infrastructure / Camera FOV Mapping (with live Zabbix integration), SNMP Printer Counter Tracking, and Audit Logging in a single open-source platform.

### Core Modules
- **Multi-Portal Helpdesk & 2-Stage Approval Engine (`/portal`, `/tickets`):** Isolated IT (`TK-`), ERP (`ERP-`), and Administrative (`ID-`) desks, dynamic service catalog (`single_manager` & `cross_department` approvals), 1-click email token approvals, optional Microsoft Graph reply listener, internal notes, bulk actions, and Excel/PDF/Word exports.
- **Interactive 3D & 2D Camera FOV Infrastructure Map (`/shipyard-plan`):** 3D site map + multi-floor building plans with roll-up health badges, 100% modular 2D vector SVG map with static FOV cones, distance ruler, PNG/PDF/JSON export, and live Zabbix drag-and-drop pool.
- **IT Inventory, Custody & Contracts (`/inventory`, `/custody`, `/contracts`):** Read-only ERP-backed asset/custody registry with printable handover forms and license contract tracking.
- **SNMP Printer Counter Tracking (`/printers`):** Automated monthly mono/color counter polling, consumption matrix, and Excel/PDF reports.
- **Enterprise Governance (`/users`, `/departments`, `/audit-logs`, `/settings/*`):** RBAC (`spatie/laravel-permission`), optional AD/LDAP sync, audit trail, and automated daily backups.

### Prerequisites & Official Download Links
Full checklist (PHP extensions, firewall ports, web servers, integrations): **[docs/REQUIREMENTS_AND_LINKS.md](./docs/REQUIREMENTS_AND_LINKS.md)**
- **PHP 8.2 / 8.3:** [Windows PHP](https://windows.php.net/download/) | [Linux/macOS PHP](https://www.php.net/downloads.php) *(Windows also requires [VC++ Redistributable x64](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist))*
- **Composer 2.x:** [getcomposer.org/download](https://getcomposer.org/download/)
- **Git:** [git-scm.com/downloads](https://git-scm.com/downloads)
- **PostgreSQL 16/18 *(Production)*:** [postgresql.org/download](https://www.postgresql.org/download/) *(Local demo uses built-in SQLite)*
- **Web Server *(Production)*:** [Nginx](https://nginx.org/en/download.html) (Linux) or [IIS URL Rewrite 2.1](https://www.iis.net/downloads/microsoft/url-rewrite) (Windows)

### Quick Start (2-Minute Local Demo)
```bash
git clone https://github.com/kadirbirben/OpsDock.git
cd OpsDock

# Windows:
.\demo.bat

# Linux / macOS:
chmod +x demo.sh && ./demo.sh
```
Open **http://127.0.0.1:8000** and use the **1-Click Role Buttons** on the login page (`DEMO_MODE=true`).  
Reset demo data anytime: `php artisan demo:reset`.

| Demo Role | Email | Password |
| :--- | :--- | :--- |
| **Super Admin / IT Director** | `admin@example.com` | `password` |
| **IT Specialist** | `it@example.com` | `password` |
| **ERP Specialist** | `erp@example.com` | `password` |
| **Department Manager** *(Pending Approvals)* | `manager@example.com` | `password` |
| **Standard Employee** | `user@example.com` | `password` |

---

## <a id="türkçe-özet"></a>🇹🇷 Türkçe Özet

**OpsDock**, **Laravel 12**, **PostgreSQL / SQLite** ve **Bootstrap 5** ile geliştirilmiş, gerçek kurumsal BT operasyonlarından doğan modüler ve açık kaynaklı bir **Kurumsal BT Yönetim Sistemi (ITSM)** platformudur.

### Ana Modüller
- **Çoklu Hizmet Masası (Helpdesk) & 2 Aşamalı Onay Motoru (`/portal`, `/tickets`):** BT (`TK-`), ERP (`ERP-`) ve İdari İşler (`ID-`) masaları; dinamik hizmet kataloğu, tek ve çift aşamalı (çapraz departman) yönetici onayı, e-postadan tek tıkla onay/ret, gizli iç notlar, toplu işlemler ve Excel/PDF/Word raporları.
- **3D & 2D Altyapı / Kamera Görüş Açısı (FOV) Haritası (`/shipyard-plan`):** 3D saha haritası, çok katlı bina kat planları (canlı sağlık rozetli), %100 modüler 2D vektör harita, statik görüş konileri, mesafe ölçüm cetveli, PNG/PDF/JSON çıktı ve canlı Zabbix sürükle-bırak cihaz havuzu.
- **BT Envanter, Zimmet & Lisans Sözleşmeleri (`/inventory`, `/custody`, `/contracts`):** ERP (IFS / SAP) destekli salt okunur cihaz/zimmet takibi, yazdırılabilir zimmet tutanakları ve sözleşme yenileme takibi.
- **SNMP Yazıcı Sayaç Takibi (`/printers`):** Aylık otomatik siyah-beyaz/renkli sayaç okuma, tüketim matrisi ve otomatik Excel/PDF raporlama.
- **Kurumsal Yönetişim (`/users`, `/departments`, `/audit-logs`, `/settings/*`):** Rol/yetki yönetimi, opsiyonel Active Directory/LDAP, denetim logları ve otomatik günlük veritabanı yedekleme.

### Kurulum Gereksinimleri & Hızlı Başlangıç (2 Dakikada Lokal Demo)
Tüm gereksinimler, PHP eklentileri, portlar ve indirme linkleri için: **[docs/REQUIREMENTS_AND_LINKS.md](./docs/REQUIREMENTS_AND_LINKS.md)**
1. **[PHP 8.2/8.3](https://windows.php.net/download/)** + **[Composer 2.x](https://getcomposer.org/download/)** + **[Git](https://git-scm.com/downloads)** kurulu olmalıdır.
2. Projeyi klonlayıp Windows'ta **`.\demo.bat`**, Linux/macOS'ta **`chmod +x demo.sh && ./demo.sh`** çalıştırın.
3. **http://127.0.0.1:8000** adresinde açılan giriş ekranındaki **Tek Tıkla Rol Butonlarıyla** (Super Admin, IT Uzmanı, ERP Uzmanı, Birim Yöneticisi, Personel) şifre girmeden tüm modülleri test edin.

> **Canlı Ortam Güvenlik Notu:** Canlı yayına geçmeden `.env` içinde `DEMO_MODE=false`, `APP_DEBUG=false` ve `APP_ENV=production` yapın.

---

## Documentation & Tutorials / Dokümantasyon ve Kurulum Rehberleri (TR & EN)

- 📋 **[Complete Requirements & Official Download Links / Tüm Gereksinimler ve Linkler](./docs/REQUIREMENTS_AND_LINKS.md)**
- 📘 **[Installation & Production Deployment Guide / Kurulum ve Canlı Yayın Rehberi (Ubuntu Nginx & Windows IIS)](./docs/INSTALLATION.md)**
- 🔌 **[Optional Integrations Tutorial / Entegrasyon Rehberi (LDAP, Microsoft 365 Graph, Zabbix, SNMP)](./docs/INTEGRATIONS.md)**
- 🏢 **[ERP Integration Tutorial / ERP Entegrasyon Rehberi (IFS Applications / IFS Cloud, SAP S/4HANA & Custom ERPs)](./docs/ERP_INTEGRATION.md)**
- 🤝 **[Contributing Guide](./CONTRIBUTING.md)** & 🔒 **[Security Policy](./SECURITY.md)**

## License / Lisans
Released under the [MIT License](./LICENSE).
