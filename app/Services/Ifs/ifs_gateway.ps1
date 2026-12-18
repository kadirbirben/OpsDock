[CmdletBinding()]
param (
    [Parameter(Mandatory=$true)]
    [string]$Action,

    [string]$HostUrl = "https://ifs.example.local:48080",
    [string]$Username = "",
    [string]$Password = "",
    [string]$BinPath = "",
    [int]$Limit = 0,
    [switch]$ActiveOnly,
    [switch]$WithUserIdOnly,
    [string]$Query = ""
)

# Output UTF-8
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

# Locate bin path
if ([string]::IsNullOrWhiteSpace($BinPath)) {
    $BinPath = Join-Path $PSScriptRoot "bin"
}

$accessProviderDll = Join-Path $BinPath "Ifs.Fnd.AccessProvider.dll"
if (-not (Test-Path $accessProviderDll)) {
    $out = @{
        success = $false
        error   = "IFS Access Provider DLL not found at: $accessProviderDll"
    }
    $out | ConvertTo-Json -Depth 5
    exit 1
}

# Load assemblies safely (handles local paths and UNC network shares)
$dlls = @("Ifs.Fnd.Buffer.dll", "Ifs.Fnd.Data.dll", "Ifs.Fnd.Core.dll", "Ifs.Fnd.AccessProvider.dll")
foreach ($dll in $dlls) {
    $p = Join-Path $BinPath $dll
    if (Test-Path $p) {
        try {
            $bytes = [System.IO.File]::ReadAllBytes($p)
            [System.Reflection.Assembly]::Load($bytes) | Out-Null
        } catch {
            # Fallback to LoadFrom
            try { [System.Reflection.Assembly]::LoadFrom($p) | Out-Null } catch {}
        }
    }
}

# Create connection
try {
    $conn = New-Object Ifs.Fnd.AccessProvider.FndConnection($HostUrl, $Username, $Password)
    $conn.IgnoreCertificateValidation = $true
    $conn.InteractiveMode = $false
    $conn.SuppressFeedbackMessages = $true
} catch {
    $out = @{
        success = $false
        error   = "Failed to initialize IFS connection: $($_.Exception.Message)"
    }
    $out | ConvertTo-Json -Depth 5
    exit 1
}

function Execute-IfsQuery ([string]$sql) {
    try {
        $cmd = New-Object Ifs.Fnd.AccessProvider.PLSQL.FndPLSQLSelectCommand($conn, $sql)
        $dt = $cmd.ExecuteReader()
        
        $colNames = @()
        for ($i = 0; $i -lt $dt.Columns.Count; $i++) {
            $colNames += $dt.Columns[$i].Name
        }
        
        $rows = @()
        foreach ($r in $dt.Rows) {
            $obj = [ordered]@{}
            foreach ($col in $colNames) {
                try {
                    $key = $col.ToLowerInvariant()
                    $val = $r.Item($col)
                    if ($null -ne $val) {
                        $obj[$key] = $val.ToString()
                    } else {
                        $obj[$key] = $null
                    }
                } catch {
                    $obj[$key] = $null
                }
            }
            $rows += [PSCustomObject]$obj
        }
        
        return @{
            success = $true
            count   = $rows.Count
            data    = $rows
        }
    } catch {
        $msg = $_.Exception.Message
        $curr = $_.Exception.InnerException
        while ($null -ne $curr) {
            if (-not [string]::IsNullOrWhiteSpace($curr.Message)) {
                $msg += " | " + $curr.Message
            }
            $curr = $curr.InnerException
        }
        return @{
            success = $false
            error   = $msg
        }
    }
}

switch ($Action.ToLower()) {
    "test-connection" {
        $res = Execute-IfsQuery "SELECT USER, SYSDATE FROM DUAL"
        if ($res.success) {
            $u = $res.data[0].user
            $res.message = "IFS connection successful! Connected as user: $u"
        }
        $res | ConvertTo-Json -Depth 5
    }

    "fetch-personnel" {
        $whereClauses = @()
        if ($ActiveOnly) {
            $whereClauses += "inactive = 'FALSE'"
        }
        if ($WithUserIdOnly) {
            $whereClauses += "user_id IS NOT NULL"
        }
        $whereStr = ""
        if ($whereClauses.Count -gt 0) {
            $whereStr = "WHERE " + ($whereClauses -join " AND ")
        }
        
        $limitStr = ""
        if ($Limit -gt 0) {
            if ($whereStr -eq "") {
                $limitStr = "WHERE ROWNUM <= $Limit"
            } else {
                $limitStr = "AND ROWNUM <= $Limit"
            }
        }
        
        $sql = "SELECT person_id, name, first_name, last_name, title, user_id, inactive, creation_date FROM person_info $whereStr $limitStr ORDER BY CASE WHEN user_id IS NOT NULL THEN 0 ELSE 1 END, person_id ASC"
        $res = Execute-IfsQuery $sql
        $res | ConvertTo-Json -Depth 5
    }

    "fetch-equipment" {
        $limitStr = ""
        if ($Limit -gt 0) {
            $limitStr = "AND ROWNUM <= $Limit"
        }
        $itCategories = "'900','901','902','903','904','905','906','907','908','909','910','911','912','913','914','915','916'"
        $sql = "SELECT contract, mch_code, mch_name, sup_mch_code, serial_no, part_no, group_id, category_id, cost_center, mch_loc, purch_date, purch_price, note, operational_status FROM equipment_object WHERE sup_mch_code IN ($itCategories) $limitStr ORDER BY sup_mch_code ASC, mch_code ASC"
        $res = Execute-IfsQuery $sql
        $res | ConvertTo-Json -Depth 5
    }

    "fetch-custody" {
        $limitStr = ""
        if ($Limit -gt 0) {
            $limitStr = "AND ROWNUM <= $Limit"
        }
        $itCategories = "'900','901','902','903','904','905','906','907','908','909','910','911','912','913','914','915','916'"
        $sql = "SELECT z.debit_no, z.contract, z.person_id, z.person_name, z.mch_code, z.equipment_code, z.equipment_name, z.delivery_id, z.delivery_name, z.receiver_id, z.receiver_name, z.approver_id, z.approver_name, z.delivery_date, z.returner_id, z.returner_name, z.return_receipient_id, z.return_receipient_name, z.return_date, z.note, z.serial_no, z.objstate, z.state FROM asyst_zimmet z WHERE EXISTS (SELECT 1 FROM equipment_object e WHERE e.mch_code = z.mch_code AND e.sup_mch_code IN ($itCategories)) $limitStr ORDER BY z.debit_no DESC"
        $res = Execute-IfsQuery $sql
        $res | ConvertTo-Json -Depth 5
    }

    "raw-query" {
        if ([string]::IsNullOrWhiteSpace($Query)) {
            @{ success = $false; error = "Query parameter is required for raw-query" } | ConvertTo-Json
            exit 1
        }
        $res = Execute-IfsQuery $Query
        $res | ConvertTo-Json -Depth 5
    }

    default {
        @{ success = $false; error = "Unknown action: $Action" } | ConvertTo-Json
        exit 1
    }
}
