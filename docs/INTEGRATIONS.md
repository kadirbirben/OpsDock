# OpsDock — Opsiyonel Entegrasyon Rehberi / Optional Integrations Tutorial (TR / EN)

> 📋 **Gerekli PHP eklentileri, portlar ve resmi bağlantılar / Required extensions, ports & official links:** [REQUIREMENTS_AND_LINKS.md](./REQUIREMENTS_AND_LINKS.md)  
> 🏢 **IFS & SAP ERP entegrasyonu için / For IFS & SAP ERP integration:** [ERP_INTEGRATION.md](./ERP_INTEGRATION.md)

## 🇹🇷 Türkçe Özet
Tüm dış entegrasyonlar varsayılan olarak **kapalıdır** ve yalnızca ihtiyacınız olanları etkinleştirebilirsiniz:
1. **Active Directory / LDAP:** `Ayarlar → LDAP / Active Directory` ekranından DC adresi, port (`389`/`636`), Base DN (`DC=example,DC=local`) ve salt okunur bind hesabını girip test edin ([Microsoft AD Docs](https://learn.microsoft.com/en-us/windows-server/identity/ad-ds/get-started/virtual-dc/active-directory-domain-services-overview)).
2. **Microsoft 365 SMTP & Graph API:** `.env` içine SMTP ayarlarını yazın; e-posta yanıtıyla otomatik yönetici onayı için [Microsoft Entra](https://entra.microsoft.com/) üzerinden `Mail.ReadWrite` yetkili uygulama oluşturup `Ayarlar → Microsoft 365 & Graph API` ekranına girin.
3. **Zabbix Canlı Harita (v5.4–v7.x):** [Zabbix](https://www.zabbix.com/download) üzerinden salt okunur API Token oluşturup `Tersane Planı → Ayarlar → Zabbix Bağlantı Ayarları` bölümüne girin; `Düzenle` modunda cihazları haritaya sürükleyin ([Zabbix API Docs](https://www.zabbix.com/documentation/current/en/manual/api)).
4. **SNMP Yazıcı Sayaç Takibi:** PHP `snmp` eklentisini açın, yazıcıları IP ve SNMP community bilgileriyle ekleyin; kesim gününde sistem otomatik sayaç okuyup Excel/PDF rapor üretir ([Net-SNMP](http://www.net-snmp.org/)).

---

## 🇬🇧 English Step-by-Step Guide

All external integrations in **OpsDock** are disabled by default. You can enable only the ones your organization needs.

---

## 1. Active Directory / LDAP Authentication & Sync
1. Log in as **Super Admin** and open **Settings → LDAP / Active Directory** (`/settings/ldap`).
2. Enter your Domain Controller host (`192.0.2.10`), port (`389` or `636` for LDAPS), Base DN (`DC=example,DC=local`), and a read-only Bind Account.
3. Click **Test Connection**, save, and run **Sync Now** (or let the 15-minute scheduler sync users and departments automatically).

---

## 2. Microsoft 365 SMTP & Email Reply Approvals (Graph API)
- **Outbound Emails (SMTP):** Configure `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT=587`, `MAIL_USERNAME`, and `MAIL_PASSWORD` in `.env`.
- **One-Click Email Approval Links:** Work out-of-the-box with SMTP — managers click Approve/Reject directly from email without logging in.
- **Automated Email Reply Listener (Optional):**
  1. Register an Azure AD App with `Mail.ReadWrite` (Application permission) scoped to your Helpdesk mailbox.
  2. Enter `Tenant ID`, `Client ID`, `Client Secret`, and `Mailbox` under **Settings → Microsoft 365 & Graph API** (`/settings/microsoft-graph`).
  3. The scheduler (`opsdock:process-mail-approvals`) checks unread replies every minute and processes manager approvals automatically.

---

## 3. Zabbix Live Infrastructure & Camera FOV Map (v5.4 – v7.x)
1. In Zabbix, create a read-only API Token (**Users → API tokens**).
2. In OpsDock, open **Infrastructure Map** (`/shipyard-plan`) → **Settings → Zabbix Connection**.
3. Enter your Zabbix URL (e.g. `http://192.0.2.15/zabbix`) and paste the API Token, then click **Test Connection** and **Save**.
4. Switch the map to **Edit (`Düzenle`)** mode and drag cameras, switches, P2P antennas, or APs directly from the right-hand **Zabbix Pool** table onto the 3D, Floor Plan, or 2D Vector map.
5. Live online/offline statuses refresh automatically every 5 minutes via `zabbix:sync-shipyard` (and every 60 seconds in the browser).

---

## 4. SNMP Network Printer Counter Tracking
1. Ensure the PHP `snmp` extension is enabled.
2. Open **Printers → Models** (`/printers/models`) to verify or add manufacturer OIDs (Black & White / Color total counters).
3. Add your network printers under **Printers** (`/printers`) with IP address and SNMP community string (`v1` or `v2c`).
4. Configure the monthly billing cut-off day under **Printers → Settings** (`/printers/settings`). The scheduler automatically polls counters and generates monthly Excel/PDF reports.

---

## 5. ERP Inventory & Custody Sync API (Optional)
OpsDock exposes Bearer-token-protected REST endpoints under `/api/v1/ifs/*` (`status`, `sync`, `custody-sync`, `assets-sync`, `contracts-sync`) for pushing asset and employee custody data from an external ERP system. Generate and manage the Bearer token under **Inventory → ERP Sync Settings** (`/inventory/ifs-settings`).
