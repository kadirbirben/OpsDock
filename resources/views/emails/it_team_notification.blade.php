<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $emailSubject ?? ($ticket->module_name ?? 'Hizmet Masası') . ' Bildirimi' }} - OpsDock</title>
    <style type="text/css">
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        body { margin: 0; padding: 0; width: 100% !important; background-color: #f1f5f9; font-family: 'Segoe UI', Arial, sans-serif; }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9;">
    <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#f1f5f9" style="table-layout: fixed;">
        <tr>
            <td align="center" style="padding: 16px 8px;">
                <!--[if (gte mso 9)|(IE)]>
                <table width="580" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td>
                <![endif]-->
                <table class="email-container" width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width: 580px; margin: 0 auto; background-color: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.06);">
                    
                    <!-- Top Header -->
                    <tr>
                        <td bgcolor="#071739" style="background-color: #071739; padding: 16px 20px; border-bottom: 3px solid {{ $data['action_badge_color'] ?? '#2563eb' }};">
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td valign="middle" align="left">
                                        <span style="color: #93c5fd; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: block; margin-bottom: 2px;">
                                            OpsDock &bull; {{ mb_strtoupper($ticket->module_name ?? 'HİZMET MASASI', 'UTF-8') }} BİLDİRİMİ
                                        </span>
                                        <span style="color: #ffffff; font-size: 19px; font-weight: 900; letter-spacing: 0.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            {{ $ticket->ticket_no ?? 'OpsDock' }}
                                        </span>
                                    </td>
                                    <td valign="middle" align="right">
                                        <span style="background-color: {{ $data['action_badge_color'] ?? '#2563eb' }}; color: #ffffff; padding: 5px 12px; border-radius: 14px; font-size: 11px; font-weight: 800; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: inline-block; letter-spacing: 0.5px;">
                                            {{ $data['action_badge'] ?? 'BİLDİRİM' }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 20px 22px;">
                            
                            <!-- Action Title Box -->
                            <div style="font-size: 16px; font-weight: 800; color: #0f172a; margin-bottom: 6px; font-family: 'Segoe UI', Arial, sans-serif;">
                                {{ $data['action_title'] ?? 'Destek Talebi Güncellendi' }}
                            </div>

                            <div style="font-size: 13px; color: #475569; line-height: 1.5; margin-bottom: 16px; font-family: 'Segoe UI', Arial, sans-serif;">
                                İşlemi Yapan: <strong>{{ $data['actor_name'] ?? 'Sistem' }}</strong> 
                                @if(!empty($data['actor_role']))
                                    <span style="background-color: #e2e8f0; color: #334155; font-size: 10.5px; font-weight: 700; padding: 2px 6px; border-radius: 6px; margin-left: 4px;">{{ $data['actor_role'] }}</span>
                                @endif
                            </div>

                            <!-- Details Table -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#f8fafc" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid {{ $data['action_badge_color'] ?? '#2563eb' }}; border-radius: 8px; margin-bottom: 18px;">
                                <tr>
                                    <td style="padding: 14px 16px;">
                                        <table width="100%" border="0" cellpadding="4" cellspacing="0" style="font-size: 13px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            @foreach(($data['details'] ?? []) as $label => $val)
                                            <tr>
                                                <td width="32%" valign="top" style="color: #64748b; font-weight: 700; padding: 4px 0;">{{ $label }}:</td>
                                                <td width="68%" valign="top" style="color: #0f172a; font-weight: 600; padding: 4px 0;">
                                                    {!! nl2br(e($val)) !!}
                                                </td>
                                            </tr>
                                            @endforeach
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Action Button -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" style="margin-top: 10px; margin-bottom: 10px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $data['action_url'] ?? url('/tickets') }}" target="_blank" style="background-color: #071739; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-size: 13.5px; font-weight: 800; display: inline-block; font-family: 'Segoe UI', Arial, sans-serif; letter-spacing: 0.3px; border: 1px solid #1e293b; box-shadow: 0 2px 8px rgba(7, 23, 57, 0.2);">
                                            🔍 Talebi Görüntüle ve İşlem Yap &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td bgcolor="#f8fafc" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 14px 20px; text-align: center;">
                            <div style="color: #94a3b8; font-size: 11px; font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.5;">
                                Bu e-posta, OpsDock {{ $ticket->module_name ?? 'Kurumsal Hizmet Masası' }} otomatik bildirim sistemi tarafından iletilmiştir.<br />
                                OpsDock {{ $ticket->module_name ?? 'Hizmet Masası' }} &bull; {{ date('d.m.Y H:i') }}
                            </div>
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
