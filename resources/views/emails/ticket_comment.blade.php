<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Talebinize Yeni Yanıt Eklendi - OpsDock</title>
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
                        <td bgcolor="#071739" style="background-color: #071739; padding: 14px 18px; border-bottom: 3px solid #0284c7;">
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
                                        <span style="background-color: #0284c7; color: #ffffff; padding: 4px 10px; border-radius: 14px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: inline-block;">
                                            💬 YENİ YANIT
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
                            <div style="color: #334155; font-size: 13px; line-height: 1.5; font-family: 'Segoe UI', Arial, sans-serif; margin-bottom: 12px;">
                                <strong>{{ $ticket->subject }}</strong> konulu destek talebine <strong>{{ $comment->user ? $comment->user->full_name : ($ticket->module_enum->shortLabel() . ' Yetkilisi') }}</strong> tarafından yeni bir yanıt eklenmiştir:
                            </div>

                            <!-- Comment Message Box -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#f8fafc" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #0284c7; border-radius: 6px; margin-bottom: 14px;">
                                <tr>
                                    <td style="padding: 12px 14px;">
                                        <div style="color: #0f172a; font-size: 11px; font-weight: 800; text-transform: uppercase; margin-bottom: 4px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            YENİ MESAJ / YANIT:
                                        </div>
                                        <div style="color: #334155; font-size: 13.5px; line-height: 1.55; font-family: 'Segoe UI', Arial, sans-serif;">
                                            {!! nl2br(e($comment->comment)) !!}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Action Button -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" bgcolor="#2563eb" style="background-color: #2563eb; border-radius: 8px;">
                                        <a href="{{ route('tickets.show', $ticket) }}" target="_blank" style="display: block; padding: 10px 16px; color: #ffffff; font-size: 13.5px; font-weight: 800; text-decoration: none; text-align: center; font-family: 'Segoe UI', Arial, sans-serif;">
                                            💬 YANIT VER / TALEBİ AÇ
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
