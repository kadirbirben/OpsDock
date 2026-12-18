# OpsDock — ERP Entegrasyon Rehberi (IFS, SAP & Özel ERP) / ERP Integration Tutorial (TR / EN)

> 📋 **Tüm gereksinimler ve resmi bağlantılar / All requirements & links:** [REQUIREMENTS_AND_LINKS.md](./REQUIREMENTS_AND_LINKS.md) • [IFS Docs](https://docs.ifs.com/) • [SAP Integration Suite](https://help.sap.com/docs/integration-suite)

## 🇹🇷 Türkçe Özet
OpsDock, **BT Envanteri**, **Personel Zimmetleri** ve **Sözleşmeleri** arayüzde salt okunur tutar; tek veri kaynağı ERP sisteminizdir. **IFS Applications 10 / IFS Cloud**, **SAP (S/4HANA / ECC / CPI)** veya herhangi bir ERP sistemi aşağıdaki Bearer Token korumalı standart JSON uçlarına veri gönderebilir:
- `POST /api/v1/ifs/custody-sync` → Personel zimmet senkronizasyonu *(ERP'de iade edilen cihaz sonraki tam aktarımda otomatik zimmetten düşer)*
- `POST /api/v1/ifs/assets-sync` → BT cihaz / demirbaş kataloğu
- `POST /api/v1/ifs/contracts-sync` → Yazılım lisans ve bakım sözleşmeleri
- `POST /api/v1/ifs/sync` → Üçünü tek JSON isteğinde gönderen Master Sync
- **Token Üretme:** `Envanter → IFS / ERP Ayarları` (`/inventory/ifs-settings`) ekranından Bearer Token oluşturup `Authorization: Bearer <TOKEN>` başlığıyla gönderin.
- **IFS 10 Tek Oturum Koruması:** Lisans çakışmasını (`FndLicenseException`) önlemek için eşzamanlı oturum açmayın; `Cache::lock` (Mutex) ile seri senkronizasyon kullanın.
- **SAP Entegrasyonu:** SAP Integration Suite (CPI), ABAP (`CL_HTTP_CLIENT`) veya OData köprüsüyle aşağıdaki **IFS ↔ SAP (`PA0001-PERNR`, `PA0105`, `EQUI-EQUNR`, `ANLA`, `ILOA-TPLNR`)** eşleştirme tablosunu kullanarak aynı JSON formatında veri gönderebilirsiniz.

---

## 🇬🇧 English Step-by-Step Guide

OpsDock keeps **IT Inventory**, **Employee Custody (Zimmet)**, and **IT Contracts** strictly **read-only** inside the UI so your ERP system remains the single source of truth. Any ERP (**IFS Applications 10 / IFS Cloud**, **SAP S/4HANA / ECC**, **Oracle ERP**, **Odoo**, or custom SQL/Middleware) can push data into OpsDock through its **Bearer-Token-protected REST API**.

---

## 1. Architecture Overview

```text
[ IFS / SAP / Any ERP ]
        │
        │  HTTPS POST (Authorization: Bearer <API_TOKEN>, Content-Type: application/json)
        ▼
[ OpsDock REST API: /api/v1/ifs/* ]
        ├── /status          (GET)  → Health & last sync statistics
        ├── /custody-sync    (POST) → Employee custody (zimmet) sync + automatic return/unassign
        ├── /assets-sync     (POST) → IT assets & equipment catalog sync
        ├── /contracts-sync  (POST) → Software licenses & vendor contracts sync
        └── /sync            (POST) → Master sync (all 3 sections in one payload)
```

### Generating Your API Token
1. Log in as **Super Admin** and open **Inventory → ERP Sync Settings** (`/inventory/ifs-settings`).
2. Click **Regenerate Bearer Token** (or set `IFS_API_TOKEN` in `.env`).
3. Include the header in every ERP request:
   ```http
   Authorization: Bearer YOUR_GENERATED_TOKEN
   Content-Type: application/json
   Accept: application/json
   ```

---

## 2. Standard JSON Payload Examples

### 2.1. Employee Custody Sync (`POST /api/v1/ifs/custody-sync`)
```json
{
  "items": [
    {
      "EmpNo": "10452",
      "PersonId": "10452",
      "Email": "sam.employee@example.com",
      "FullName": "Sam Employee",
      "PropertyCode": "IT-LAPTOP",
      "PropertyValue": "Dell Precision 5680",
      "SerialNo": "SN-DEMO-88412",
      "ValidFrom": "2026-01-15",
      "ValidTo": null,
      "Note": "Issued by IT"
    }
  ]
}
```
> **Automatic Return / Unassign:** When an employee returns an item in your ERP and it is no longer present in the next full sync batch (or its `ValidTo` expires), OpsDock automatically marks the custody item as returned/unassigned.

### 2.2. IT Assets Sync (`POST /api/v1/ifs/assets-sync`)
```json
{
  "items": [
    {
      "MchCode": "IT-SW-001",
      "MchName": "Cisco Catalyst 9200L 48P",
      "SupMchCode": "SERVER-ROOM-01",
      "GroupId": "NETWORK",
      "SerialNo": "SN-DEMO-99201",
      "PartNo": "C9200L-48P-4X",
      "OperationalStatus": "IN_OPERATION",
      "Location": "Admin Building — Server Room"
    }
  ]
}
```

### 2.3. Master Sync (`POST /api/v1/ifs/sync`)
Send custody, assets, and contracts together in one request:
```json
{
  "custody": [ /* ... */ ],
  "assets": [ /* ... */ ],
  "contracts": [ /* ... */ ]
}
```

---

## 3. IFS Applications 10 / IFS Cloud Integration

### Option A: IFS Cloud (OData / Projection API) — Recommended
Create a scheduled script (PowerShell, Python, or Node.js) that queries your IFS OData Projections (`EquipmentObject`, `EmployeeProperty`, `ContractManagement`) and posts the JSON directly to OpsDock:
```bash
curl -X POST "https://itsm.example.com/api/v1/ifs/custody-sync" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d @custody_export.json
```

### Option B: IFS Applications 10 (.NET Access Provider / Gateway)
If your IFS 10 instance uses a licensed single-user service account:
- **Never open parallel IFS sessions** (prevents `FndLicenseException`).
- Route scheduled CLI syncs through a single serialized endpoint guarded by `Cache::lock('ifs_gateway_mutex', 120)` so manual UI syncs and cron jobs never collide.
- Place vendor `.NET` assemblies strictly on the private deployment server (never commit proprietary `.dll` files to Git).

---

## 4. SAP (S/4HANA / ECC / Integration Suite) Integration

OpsDock does not require SAP-specific code changes — SAP pushes the exact same JSON schema to `/api/v1/ifs/*` using any of these standard SAP methods:

1. **SAP Integration Suite (CPI) / SAP PI-PO:** Configure an HTTP Receiver Adapter pointing to `https://itsm.example.com/api/v1/ifs/sync` with `Authorization: Bearer <TOKEN>`.
2. **SAP ABAP Scheduled Job (`SM36` + `CL_HTTP_CLIENT`):** Query HR/EAM/Asset tables, serialize via `/ui2/cl_json=>serialize`, and `POST` to OpsDock.
3. **Middleware Bridge (Python / Node.js via SAP OData or RFC):** Pull from SAP OData services (`API_EQUIPMENT`, `API_FIXEDASSET`, HR Employee API) and push to OpsDock every 15–30 minutes.

### Field Mapping Reference (IFS ↔ SAP ↔ OpsDock)

| Concept | IFS Field | SAP Table / Field | OpsDock JSON Key |
| :--- | :--- | :--- | :--- |
| Employee ID | `EMP_NO` / `PERSON_ID` | `PA0001-PERNR` | `EmpNo` / `PersonId` |
| Employee Email | `COMM_METHOD (E_MAIL)` | `PA0105-USRID_LONG` (Subtype `0010`) | `Email` |
| Asset / Equipment Code | `MCH_CODE` | `EQUI-EQUNR` or `ANLA-ANLN1` | `MchCode` |
| Asset Name | `MCH_NAME` | `EQKT-EQKTX` or `ANLA-TXT50` | `MchName` |
| Serial Number | `SERIAL_NO` | `EQUI-SERNR` | `SerialNo` |
| Department / Cost Center | `ORG_CODE` | `PA0001-KOSTL` / `ORGEH` | `OrgCode` |
| Location | `LOCATION_ID` | `ILOA-TPLNR` (Functional Location) | `Location` |

---

## 5. Testing Without an ERP (Built-in Simulator)
In **Inventory → ERP Sync Settings** (`/inventory/ifs-settings`), you can test custom JSON payloads directly from the browser using the **Test Payload** and **Simulate Push** tools before connecting your live IFS or SAP instance.
