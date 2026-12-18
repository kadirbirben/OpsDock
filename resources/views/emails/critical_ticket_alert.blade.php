<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>🚨 Acil Kritik Destek Talebi - OpsDock</title>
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
                <table class="email-container" width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width: 560px; margin: 0 auto; background-color: #ffffff; border: 2px solid #ef4444; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(239,68,68,0.15);">
                    <!-- Header -->
                    <tr>
                        <td bgcolor="#7f1d1d" style="background-color: #7f1d1d; padding: 14px 18px; border-bottom: 3px solid #ef4444;">
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td valign="middle" align="left">
                                        <span style="color: #fca5a5; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: block;">
                                            🚨 ACİL BT MÜDAHALE ALARMI
                                        </span>
                                        <span style="color: #ffffff; font-size: 20px; font-weight: 900; letter-spacing: 0.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            {{ $ticket->ticket_no }}
                                        </span>
                                    </td>
                                    <td valign="middle" align="right">
                                        <span style="background-color: #ef4444; color: #ffffff; padding: 4px 10px; border-radius: 14px; font-size: 10.5px; font-weight: 900; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: inline-block;">
                                            ⚡ KRİTİK SEVİYE
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding: 16px 18px;">
                            <div style="color: #0f172a; font-size: 14px; font-family: 'Segoe UI', Arial, sans-serif; margin-bottom: 8px;">
                                Sayın <strong>{{ $recipient->full_name }}</strong>,
                            </div>
                            <div style="color: #991b1b; font-size: 13.5px; font-weight: 700; line-height: 1.5; font-family: 'Segoe UI', Arial, sans-serif; margin-bottom: 12px;">
                                ⚠️ Sisteme <u>KRİTİK</u> öncelikli acil bir destek / sistem arızası talebi iletilmiştir.
                            </div>

                            <!-- Critical Summary Box -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#fef2f2" style="background-color: #fef2f2; border: 1px solid #fecaca; border-left: 4px solid #ef4444; border-radius: 6px; margin-bottom: 14px;">
                                <tr>
                                    <td style="padding: 10px 12px;">
                                        <table width="100%" border="0" cellpadding="2" cellspacing="0" style="font-size: 12.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            <tr>
                                                <td width="30%" style="color: #64748b; font-weight: 700;">Talep Eden:</td>
                                                <td width="70%" style="color: #0f172a; font-weight: 800;">{{ $ticket->requester->full_name }} ({{ $ticket->department->name ?? 'Genel' }})</td>
                                            </tr>
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Kategori:</td>
                                                <td style="color: #0f172a; font-weight: 800;">{{ $ticket->category }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Talep Konusu:</td>
                                                <td style="color: #991b1b; font-weight: 900;">{{ $ticket->subject }}</td>
                                            </tr>
                                        </table>
                                        <div style="background-color: #ffffff; border: 1px solid #fecaca; border-radius: 6px; padding: 8px 10px; margin-top: 8px; font-size: 12.5px; color: #1e293b; line-height: 1.45;">
                                            <strong style="color: #991b1b; font-size: 11px; text-transform: uppercase;">Arıza / Talep Detayı:</strong>
                                            {!! nl2br(e($ticket->description)) !!}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Action Button -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" bgcolor="#dc2626" style="background-color: #dc2626; border-radius: 8px;">
                                        <a href="{{ route('tickets.show', $ticket) }}" target="_blank" style="display: block; padding: 11px 16px; color: #ffffff; font-size: 14px; font-weight: 900; text-decoration: none; text-align: center; font-family: 'Segoe UI', Arial, sans-serif;">
                                            🚨 TALEBE ANINDA MÜDAHALE ET
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" bgcolor="#fef2f2" style="background-color: #fef2f2; border-top: 1px solid #fecaca; padding: 8px 15px; color: #991b1b; font-size: 10.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                            OpsDock IT Service Desk &bull; Otomatik Acil Durum Uyarısı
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
