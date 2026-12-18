<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Yönetici Onay Sonucu - OpsDock</title>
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
                <table class="email-container" width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width: 560px; margin: 0 auto; background-color: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.06);">
                    <!-- Header -->
                    <tr>
                        <td bgcolor="#071739" style="background-color: #071739; padding: 14px 18px; border-bottom: 3px solid {{ $isApproved ? '#16a34a' : '#dc2626' }};">
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td valign="middle" align="left">
                                        <span style="color: #93c5fd; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: block;">
                                            OpsDock &bull; {{ mb_strtoupper($ticket->module_name ?? 'DESTEK', 'UTF-8') }}
                                        </span>
                                        <span style="color: #ffffff; font-size: 20px; font-weight: 900; letter-spacing: 0.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            {{ $ticket->ticket_no }}
                                        </span>
                                    </td>
                                    <td valign="middle" align="right">
                                        @if($isApproved)
                                        <span style="background-color: #16a34a; color: #ffffff; padding: 4px 10px; border-radius: 14px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: inline-block;">
                                            ✅ ONAYLANDI
                                        </span>
                                        @else
                                        <span style="background-color: #dc2626; color: #ffffff; padding: 4px 10px; border-radius: 14px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: inline-block;">
                                            ❌ REDDEDİLDİ
                                        </span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding: 16px 18px;">
                            <div style="color: #0f172a; font-size: 14px; font-family: 'Segoe UI', Arial, sans-serif; margin-bottom: 8px;">
                                Sayın <strong>{{ $ticket->requester->full_name }}</strong>,
                            </div>
                            <div style="color: #334155; font-size: 13px; line-height: 1.5; font-family: 'Segoe UI', Arial, sans-serif; margin-bottom: 12px;">
                                @if($isApproved)
                                    Açmış olduğunuz destek talebi yöneticiniz <strong>{{ $manager->full_name }}</strong> tarafından <strong style="color: #16a34a;">ONAYLANMIŞTIR</strong>. Talebiniz {{ $ticket->module_enum->shortLabel() }} ekibinin işlem kuyruğuna alınmıştır.
                                @else
                                    Açmış olduğunuz destek talebi yöneticiniz <strong>{{ $manager->full_name }}</strong> tarafından <strong style="color: #dc2626;">REDDEDİLMİŞTİR</strong>.
                                @endif
                            </div>

                            <!-- Decision Details Box -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#f8fafc" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid {{ $isApproved ? '#16a34a' : '#dc2626' }}; border-radius: 6px; margin-bottom: 14px;">
                                <tr>
                                    <td style="padding: 10px 12px;">
                                        <table width="100%" border="0" cellpadding="2" cellspacing="0" style="font-size: 12.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            <tr>
                                                <td width="30%" style="color: #64748b; font-weight: 700;">Talep Konusu:</td>
                                                <td width="70%" style="color: #0f172a; font-weight: 800;">{{ $ticket->subject }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Karar Veren:</td>
                                                <td style="color: #0f172a; font-weight: 800;">{{ $manager->full_name }}</td>
                                            </tr>
                                            @if(!empty($note))
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Yönetici Notu:</td>
                                                <td style="color: {{ $isApproved ? '#16a34a' : '#dc2626' }}; font-weight: 800;">{{ $note }}</td>
                                            </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Action Button -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" bgcolor="#2563eb" style="background-color: #2563eb; border-radius: 8px;">
                                        <a href="{{ route('tickets.show', $ticket) }}" target="_blank" style="display: block; padding: 10px 16px; color: #ffffff; font-size: 13.5px; font-weight: 800; text-decoration: none; text-align: center; font-family: 'Segoe UI', Arial, sans-serif;">
                                            🔍 TALEBİ PANELDE GÖRÜNTÜLE
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" bgcolor="#f8fafc" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 8px 15px; color: #94a3b8; font-size: 10.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                            OpsDock {{ $ticket->module_name ?? 'Kurumsal Hizmet Masası' }} &bull; © {{ date('Y') }}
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
