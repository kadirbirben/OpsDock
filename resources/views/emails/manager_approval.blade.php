<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <!--[if gte mso 9]>
    <xml>
        <o:OfficeDocumentSettings>
            <o:AllowPNG/>
            <o:PixelsPerInch>96</o:PixelsPerInch>
        </o:OfficeDocumentSettings>
    </xml>
    <![endif]-->
    <title>OpsDock - Yönetici Onay Talebi</title>
    <style type="text/css">
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        body { margin: 0; padding: 0; width: 100% !important; background-color: #f1f5f9; font-family: 'Segoe UI', Arial, sans-serif; }
        @media screen and (max-width: 600px) {
            .email-container { width: 100% !important; max-width: 100% !important; }
            .btn-stack { display: block !important; width: 100% !important; margin-bottom: 10px !important; }
            .btn-space { display: none !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; -webkit-font-smoothing: antialiased;">

    @php
        $webApproveUrl = route('tickets.email-approve', ['token' => $token]);
        $webRejectUrl = route('tickets.email-reject-form', ['token' => $token]);
    @endphp

    <!-- Outer Wrapper -->
    <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#f1f5f9" style="table-layout: fixed;">
        <tr>
            <td align="center" style="padding: 16px 8px;">

                <!--[if (gte mso 9)|(IE)]>
                <table width="600" align="center" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td>
                <![endif]-->

                <!-- Main Card Container -->
                <table class="email-container" width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.07);">
                    
                    <!-- Top Corporate Header -->
                    <tr>
                        <td bgcolor="#071739" style="background-color: #071739; padding: 16px 22px; border-bottom: 3px solid #2563eb;">
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td valign="middle" align="left">
                                        <span style="color: #93c5fd; font-size: 10.5px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: block;">
                                            OpsDock &bull; {{ mb_strtoupper($ticket->module_name ?? 'DESTEK', 'UTF-8') }}
                                        </span>
                                        <span style="color: #ffffff; font-size: 22px; font-weight: 900; letter-spacing: 0.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            {{ $ticket->ticket_no }}
                                        </span>
                                    </td>
                                    <td valign="middle" align="right">
                                        @if($stage === 2)
                                        <table border="0" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td bgcolor="#fef08a" style="background-color: #fef08a; border: 1px solid #fde047; padding: 5px 12px; border-radius: 16px; color: #854d0e; font-size: 11px; font-weight: 800; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif;">
                                                    ⏳ 2. Aşama Hedef Onayı
                                                </td>
                                            </tr>
                                        </table>
                                        @else
                                        <table border="0" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td bgcolor="#1e3a8a" style="background-color: #1e3a8a; border: 1px solid #3b82f6; padding: 5px 12px; border-radius: 16px; color: #ffffff; font-size: 11px; font-weight: 800; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif;">
                                                    ⏳ 1. Aşama Yönetici Onayı
                                                </td>
                                            </tr>
                                        </table>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Personal Greeting -->
                    <tr>
                        <td style="padding: 16px 22px 6px 22px;">
                            <div style="color: #0f172a; font-size: 15px; font-family: 'Segoe UI', Arial, sans-serif;">
                                Sayın <strong>{{ $manager->full_name }}</strong>,
                            </div>
                            <div style="color: #475569; font-size: 13px; font-family: 'Segoe UI', Arial, sans-serif; margin-top: 3px;">
                                Bağlı biriminizden aşağıdaki destek talebi onayınızı beklemektedir.
                            </div>
                        </td>
                    </tr>

                    <!-- 🚀 KOCAMAN TEK TIKLA WEB BUTONLARI (ZERO-FRICTION WEB ACTION PANEL) -->
                    <tr>
                        <td style="padding: 10px 22px 14px 22px;">
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#f8fafc" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px;">
                                <tr>
                                    <td>
                                        <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <!-- 🟢 KOCAMAN ONAY BUTONU -->
                                                <td class="btn-stack" width="48%" align="center" bgcolor="#16a34a" style="background-color: #16a34a; border-radius: 8px; box-shadow: 0 2px 6px rgba(22,163,74,0.3);">
                                                    <!--[if mso]>
                                                    <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $webApproveUrl }}" style="height:48px;v-text-anchor:middle;width:250px;" arcsize="18%" stroke="f" fillcolor="#16a34a">
                                                    <w:anchorlock/>
                                                    <center style="color:#ffffff;font-family:Segoe UI, Arial, sans-serif;font-size:15px;font-weight:bold;">🟢 TALEBİ ONAYLA</center>
                                                    </v:roundrect>
                                                    <![endif]-->
                                                    <!--[if !mso]><!-- -->
                                                    <a href="{{ $webApproveUrl }}" target="_blank" style="display: block; padding: 13px 18px; color: #ffffff; font-size: 15px; font-weight: 800; text-decoration: none; text-align: center; font-family: 'Segoe UI', Arial, sans-serif; letter-spacing: 0.5px;">
                                                        🟢 TALEBİ ONAYLA
                                                    </a>
                                                    <!--<![endif]-->
                                                </td>

                                                <td class="btn-space" width="4%" style="font-size: 1px; line-height: 1px;">&nbsp;</td>

                                                <!-- 🔴 KOCAMAN REDDET BUTONU -->
                                                <td class="btn-stack" width="48%" align="center" bgcolor="#dc2626" style="background-color: #dc2626; border-radius: 8px; box-shadow: 0 2px 6px rgba(220,38,38,0.3);">
                                                    <!--[if mso]>
                                                    <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $webRejectUrl }}" style="height:48px;v-text-anchor:middle;width:250px;" arcsize="18%" stroke="f" fillcolor="#dc2626">
                                                    <w:anchorlock/>
                                                    <center style="color:#ffffff;font-family:Segoe UI, Arial, sans-serif;font-size:15px;font-weight:bold;">🔴 GEREKÇELİ REDDET</center>
                                                    </v:roundrect>
                                                    <![endif]-->
                                                    <!--[if !mso]><!-- -->
                                                    <a href="{{ $webRejectUrl }}" target="_blank" style="display: block; padding: 13px 18px; color: #ffffff; font-size: 15px; font-weight: 800; text-decoration: none; text-align: center; font-family: 'Segoe UI', Arial, sans-serif; letter-spacing: 0.5px;">
                                                        🔴 GEREKÇELİ REDDET
                                                    </a>
                                                    <!--<![endif]-->
                                                </td>
                                            </tr>
                                        </table>

                                        <!-- Subtitle & VPN hint -->
                                        <div style="text-align: center; margin-top: 10px; font-size: 11.5px; color: #64748b; font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.4;">
                                            ⚡ <em>Butona tıkladığınızda şifre girmeden tarayıcınızda tek tıkla işlem sonuçlanır.</em>
                                            <div style="margin-top: 2px; color: #475569;">
                                                🔒 Şirket dışındaysanız şirket <strong>VPN</strong>'inizin açık olduğundan emin olunuz.
                                            </div>
                                            <div style="margin-top: 4px; font-size: 11px; color: #94a3b8;">
                                                (Alternatif olarak bu e-postayı doğrudan <strong>"Onaylıyorum"</strong> yazarak yanıtlayabilirsiniz.)
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Ticket Details Card -->
                    <tr>
                        <td style="padding: 0 22px 18px 22px;">
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
                                <tr>
                                    <td bgcolor="#f1f5f9" style="background-color: #f1f5f9; padding: 9px 14px; font-size: 11.5px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: 0.5px;">
                                        📋 TALEP DETAYLARI
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px 14px;">
                                        <table width="100%" border="0" cellpadding="3" cellspacing="0" style="font-size: 12.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            <tr>
                                                <td width="28%" style="color: #64748b; font-weight: 700;">Talep Eden:</td>
                                                <td width="72%" style="color: #0f172a; font-weight: 800;">
                                                    {{ $ticket->requester->full_name }} 
                                                    <span style="font-weight: 500; color: #475569;">({{ $ticket->department->name ?? 'Genel' }} &bull; {{ $ticket->requester->title ?? 'Personel' }})</span>
                                                </td>
                                            </tr>
                                            @if($ticket->targetDepartment)
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Hedef Birim:</td>
                                                <td style="color: #1d4ed8; font-weight: 800;">{{ $ticket->targetDepartment->name }}</td>
                                            </tr>
                                            @endif
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Kategori:</td>
                                                <td style="color: #0f172a; font-weight: 700;">{{ $ticket->category }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Talep Konusu:</td>
                                                <td style="color: #0f172a; font-weight: 800;">{{ $ticket->subject }}</td>
                                            </tr>
                                        </table>

                                        <!-- Description Box -->
                                        <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 12px; margin-top: 10px; font-size: 12.5px; color: #334155; line-height: 1.5;">
                                            <strong style="color: #0f172a; font-size: 11px; text-transform: uppercase; display: block; margin-bottom: 4px;">Açıklama:</strong>
                                            {!! nl2br(e($ticket->description)) !!}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer with Reference Token -->
                    <tr>
                        <td align="center" bgcolor="#f8fafc" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 10px 16px; color: #94a3b8; font-size: 10.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                            <div>Bu e-posta OpsDock BT Yardım Sistemi (OpsDock) tarafından otomatik oluşturulmuştur.</div>
                            <div style="margin-top: 3px; font-family: monospace; color: #cbd5e1; font-size: 9.5px;">
                                REF: [TOKEN:{{ $token }}] &bull; {{ $ticket->ticket_no }}
                            </div>
                        </td>
                    </tr>

                </table>

                <!--[if (gte mso 9)|(IE)]>
                        </td>
                    </tr>
                </table>
                <![endif]-->

            </td>
        </tr>
    </table>

</body>
</html>
