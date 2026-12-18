<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Talep Durumu Güncellendi - OpsDock</title>
    <style type="text/css">
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        body { margin: 0; padding: 0; width: 100% !important; background-color: #f1f5f9; font-family: 'Segoe UI', Arial, sans-serif; }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; -webkit-font-smoothing: antialiased;">

    @php
        $statusEnum = \App\Enums\TicketStatus::tryFrom($newStatus);
        $oldEnum = \App\Enums\TicketStatus::tryFrom($oldStatus);

        $statusLabels = [
            'new' => \App\Enums\TicketStatus::NEW->label(),
            'assigned' => \App\Enums\TicketStatus::ASSIGNED->label(),
            'in_progress' => \App\Enums\TicketStatus::IN_PROGRESS->label(),
            'in_repair' => \App\Enums\TicketStatus::IN_REPAIR->label(),
            'waiting_user' => \App\Enums\TicketStatus::WAITING_USER->label(),
            'on_hold' => \App\Enums\TicketStatus::ON_HOLD->label(),
            'solved' => \App\Enums\TicketStatus::SOLVED->label(),
            'closed' => \App\Enums\TicketStatus::CLOSED->label(),
            'cancelled' => \App\Enums\TicketStatus::CANCELLED->label(),
        ];

        $badgeColor = $statusEnum?->badgeColor() ?? '#0284c7';

        $badgeText = match($newStatus) {
            'cancelled' => '🚫 TALEP İPTAL EDİLDİ',
            'waiting_user' => '❓ YANITINIZ BEKLENİYOR',
            'in_progress' => '⚙️ İŞLEMDE / İNCELENİYOR',
            'in_repair' => '🛠️ YAPIM VE ONARIM AŞAMASINDA',
            'on_hold' => '⏸️ BEKLEMEYE ALINDI',
            'assigned' => '👤 ATAMA YAPILDI',
            'solved', 'closed' => '✅ TALEP ÇÖZÜLDÜ',
            default => '🔄 DURUM GÜNCELLENDİ',
        };

        $moduleLabel = $ticket->module_enum->shortLabel() ?? 'Uzman';
        $statusMessage = match($newStatus) {
            'cancelled' => "Destek talebiniz {$moduleLabel} ekibimiz tarafından incelenmiş ve <strong>iptal edilmiştir</strong>.",
            'waiting_user' => 'Talebinizin çözümlenebilmesi için sizden <strong>ek bilgi / yanıt</strong> beklenmektedir. Lütfen aşağıdaki açıklamayı inceleyerek panele yanıtınızı iletiniz.',
            'in_progress' => "Destek talebiniz {$moduleLabel} ekibimiz tarafından <strong>işleme alınmış</strong> olup incelenmektedir.",
            'in_repair' => 'Destek talebiniz için gerekli teknik çalışma, parça temini ve <strong>yapım/onarım süreci</strong> başlatılmıştır.',
            'on_hold' => 'Destek talebiniz geçici bir süre için <strong>beklemeye alınmıştır</strong>.',
            'assigned' => 'Destek talebinizin <strong>uzman ataması yapılmıştır</strong>.',
            'solved', 'closed' => 'Destek talebiniz başarıyla <strong>çözümlenmiştir</strong>.',
            default => 'Destek talebinizin durumu güncellenmiştir.',
        };
    @endphp

    <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#f1f5f9" style="table-layout: fixed;">
        <tr>
            <td align="center" style="padding: 16px 8px;">

                <!--[if (gte mso 9)|(IE)]>
                <table width="580" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td>
                <![endif]-->

                <table class="email-container" width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width: 580px; margin: 0 auto; background-color: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 18px rgba(0,0,0,0.06);">
                    
                    <!-- Top Corporate Header -->
                    <tr>
                        <td bgcolor="#071739" style="background-color: #071739; padding: 16px 20px; border-bottom: 3px solid {{ $badgeColor }};">
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td valign="middle" align="left">
                                        <span style="color: #93c5fd; font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: block; margin-bottom: 2px;">
                                            OpsDock &bull; {{ mb_strtoupper($ticket->module_name ?? 'DESTEK', 'UTF-8') }}
                                        </span>
                                        <span style="color: #ffffff; font-size: 20px; font-weight: 900; letter-spacing: 0.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            {{ $ticket->ticket_no }}
                                        </span>
                                    </td>
                                    <td valign="middle" align="right">
                                        <span style="background-color: {{ $badgeColor }}; color: #ffffff; padding: 5px 12px; border-radius: 14px; font-size: 11px; font-weight: 800; text-transform: uppercase; font-family: 'Segoe UI', Arial, sans-serif; display: inline-block;">
                                            {{ $badgeText }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 20px 22px;">
                            
                            <div style="color: #0f172a; font-size: 14.5px; font-family: 'Segoe UI', Arial, sans-serif; margin-bottom: 8px;">
                                Sayın <strong>{{ $user->full_name }}</strong>,
                            </div>

                            <div style="color: #334155; font-size: 13px; line-height: 1.5; font-family: 'Segoe UI', Arial, sans-serif; margin-bottom: 14px;">
                                {!! $statusMessage !!}
                            </div>

                            <!-- Note Box (If note provided by Specialist) -->
                            @if(!empty($note))
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#f8fafc" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid {{ $badgeColor }}; border-radius: 8px; margin-bottom: 16px;">
                                <tr>
                                    <td style="padding: 12px 14px;">
                                        <div style="color: {{ $badgeColor }}; font-size: 11px; font-weight: 800; text-transform: uppercase; margin-bottom: 4px;">
                                            📢 {{ mb_strtoupper($ticket->module_enum->shortLabel() ?? 'UZMAN', 'UTF-8') }} EKİBİ AÇIKLAMASI / GEREKÇE:
                                        </div>
                                        <div style="color: #0f172a; font-size: 13px; font-weight: 600; line-height: 1.45;">
                                            {!! nl2br(e($note)) !!}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            @endif

                            <!-- Ticket Summary Table -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 18px;">
                                <tr>
                                    <td style="padding: 12px 14px;">
                                        <table width="100%" border="0" cellpadding="3" cellspacing="0" style="font-size: 12.5px; font-family: 'Segoe UI', Arial, sans-serif;">
                                            <tr>
                                                <td width="30%" style="color: #64748b; font-weight: 700;">Talep Konusu:</td>
                                                <td width="70%" style="color: #0f172a; font-weight: 800;">{{ $ticket->subject }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Kategori:</td>
                                                <td style="color: #0f172a; font-weight: 600;">{{ $ticket->category }}</td>
                                            </tr>
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">Durum Değişimi:</td>
                                                <td style="color: #0f172a; font-weight: 600;">
                                                    <span style="color: #64748b; text-decoration: line-through;">{{ $statusLabels[$oldStatus] ?? $oldStatus }}</span>
                                                    &rarr; 
                                                    <strong style="color: {{ $badgeColor }};">{{ $statusLabels[$newStatus] ?? $newStatus }}</strong>
                                                </td>
                                            </tr>
                                            @if($actor)
                                            <tr>
                                                <td style="color: #64748b; font-weight: 700;">İşlemi Yapan:</td>
                                                <td style="color: #0f172a; font-weight: 600;">{{ $actor->full_name }} ({{ $actor->role_badge ?? ($ticket->module_enum->shortLabel() . ' Ekibi') }})</td>
                                            </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Action Button -->
                            <table width="100%" border="0" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" bgcolor="#071739" style="background-color: #071739; border-radius: 8px;">
                                        <a href="{{ route('tickets.show', $ticket) }}" target="_blank" style="display: block; padding: 12px 22px; color: #ffffff; font-size: 13.5px; font-weight: 800; text-decoration: none; text-align: center; font-family: 'Segoe UI', Arial, sans-serif; letter-spacing: 0.3px;">
                                            🔍 TALEBİ PANELDE İNCELE {{ $newStatus === 'waiting_user' ? '& YANIT VER' : '' }} &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" bgcolor="#f8fafc" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 10px 16px; color: #94a3b8; font-size: 10.5px; font-family: 'Segoe UI', Arial, sans-serif;">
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
