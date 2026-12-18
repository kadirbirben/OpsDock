<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>🚨 Güvenlik Radarı Tehdit Alarmı - OpsDock</title>
    <style type="text/css">
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        body { margin: 0; padding: 0; width: 100% !important; background-color: #f1f5f9; font-family: 'Segoe UI', Arial, sans-serif; }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9;">
    <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#f1f5f9" style="table-layout: fixed;">
        <tr>
            <td align="center" style="padding: 14px 6px;">
                <!--[if (gte mso 9)|(IE)]>
                <table width="560" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td>
                <![endif]-->
                <table class="email-container" width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width: 560px; margin: 0 auto; background-color: #ffffff; border: 2px solid #b91c1c; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(185,28,28,0.2);">
                    <!-- Header -->
                    <tr>
                        <td bgcolor="#450a0a" style="background-color: #450a0a; padding: 14px 18px; border-bottom: 3px solid #dc2626;">
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td valign="middle" align="left">
                                        <span style="color: #fca5a5; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: block;">
                                            🛡️ BT GÜVENLİK RADARI
                                        </span>
                                        <span style="color: #ffffff; font-size: 18px; font-weight: 900; letter-spacing: 0.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            ŞÜPHELİ AKTİVİTE / TEHDİT ALARMI
                                        </span>
                                    </td>
                                    <td valign="middle" align="right">
                                        <span style="background-color: #dc2626; color: #ffffff; padding: 4px 10px; border-radius: 14px; font-size: 10.5px; font-weight: 900; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: inline-block;">
                                            🚨 ALARM
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding: 16px 18px;">
                            <div style="color: #991b1b; font-size: 13.5px; font-weight: 700; line-height: 1.5; font-family: 'Segoe UI', Arial, sans-serif; margin-bottom: 12px;">
                                ⚠️ OpsDock Güvenlik Radarı tarafından sisteme yönelik şüpheli oturum / brute-force parola denemesi tespit edilmiştir:
                            </div>

                            <!-- Audit Details Box -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#fef2f2" style="background-color: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #dc2626; border-radius: 6px; margin-bottom: 14px;">
                                <tr>
                                    <td style="padding: 10px 12px;">
                                        <table width="100%" border="0" cellpadding="2" cellspacing="0" style="font-size: 12.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            <tr>
                                                <td width="30%" style="color: #64748b; font-weight: 700;">Hedef Hesap:</td>
                                                <td width="70%" style="color: #0f172a; font-weight: 800;">{{ $auditLog->user_name }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Kaynak IP:</td>
                                                <td style="color: #dc2626; font-weight: 800; font-family: monospace;">{{ $auditLog->ip_address }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Tespit Zamanı:</td>
                                                <td style="color: #0f172a; font-weight: 700;">{{ $auditLog->created_at ? $auditLog->created_at->format('d.m.Y H:i:s') : date('d.m.Y H:i:s') }}</td>
                                            </tr>
                                        </table>
                                        <div style="background-color: #ffffff; border: 1px solid #fecaca; border-radius: 6px; padding: 8px 10px; margin-top: 8px; font-size: 12px; color: #7f1d1d; line-height: 1.45;">
                                            <strong>Olay Açıklaması:</strong><br />
                                            {{ $auditLog->description }}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Action Button -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" bgcolor="#071739" style="background-color: #071739; border-radius: 8px;">
                                        <a href="{{ route('audit-logs.index', ['tab' => 'suspicious']) }}" target="_blank" style="display: block; padding: 11px 16px; color: #ffffff; font-size: 13.5px; font-weight: 800; text-decoration: none; text-align: center; font-family: 'Segoe UI', Arial, sans-serif;">
                                            🛡️ GÜVENLİK RADARINI AÇ & İNCELE
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" bgcolor="#fef2f2" style="background-color: #fef2f2; border-top: 1px solid #fecaca; padding: 8px 15px; color: #991b1b; font-size: 10.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                            OpsDock BT Güvenlik ve Denetim Sistemi &bull; ISO 27001 Uyumlu
                        </td>
                    </tr>
                </table>
                <!--[if (gte mso 9)|(IE)]>
                </td></tr></table>
                <![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
