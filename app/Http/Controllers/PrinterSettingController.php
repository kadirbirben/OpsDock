<?php

namespace App\Http\Controllers;

use App\Models\PrinterSetting;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PrinterSettingController extends Controller
{
    protected function authorizeSettings(): void
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isItManager() && !$user->hasPermissionTo('printer.settings'))) {
            abort(403, 'Sayaç takip ayarlarını yönetme yetkiniz bulunmamaktadır.');
        }
    }

    public function index()
    {
        $this->authorizeSettings();

        $settings = [
            'cut_day' => PrinterSetting::get('cut_day', 23),
            'poll_time' => PrinterSetting::get('poll_time', '23:55'),
            'retry_days' => PrinterSetting::get('retry_days', 3),
            'mail_report_day' => PrinterSetting::get('mail_report_day', 24),
            'mail_report_time' => PrinterSetting::get('mail_report_time', '09:00'),
            'report_recipients' => PrinterSetting::get('report_recipients', ''),
            'enable_auto_poll' => PrinterSetting::get('enable_auto_poll', '1'),
            'enable_monthly_report_mail' => PrinterSetting::get('enable_monthly_report_mail', '0'),
        ];

        return view('printers.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $this->authorizeSettings();

        $validated = $request->validate([
            'cut_day' => 'required|integer|min:1|max:31',
            'poll_time' => 'required|string',
            'retry_days' => 'required|integer|min:1|max:10',
            'mail_report_day' => 'required|integer|min:1|max:31',
            'mail_report_time' => 'required|string',
            'report_recipients' => 'nullable|string',
            'enable_auto_poll' => 'nullable|boolean',
            'enable_monthly_report_mail' => 'nullable|boolean',
        ]);

        PrinterSetting::set('cut_day', $validated['cut_day']);
        PrinterSetting::set('poll_time', $validated['poll_time']);
        PrinterSetting::set('retry_days', $validated['retry_days']);
        PrinterSetting::set('mail_report_day', $validated['mail_report_day']);
        PrinterSetting::set('mail_report_time', $validated['mail_report_time']);
        PrinterSetting::set('report_recipients', $validated['report_recipients'] ?? '');
        PrinterSetting::set('enable_auto_poll', $request->boolean('enable_auto_poll') ? '1' : '0');
        PrinterSetting::set('enable_monthly_report_mail', $request->boolean('enable_monthly_report_mail') ? '1' : '0');

        AuditService::log('printer.settings.update', 'Yazıcı sayaç takip sistem ayarları güncellendi.');

        return back()->with('success', 'Sayaç takip ayarları başarıyla kaydedildi.');
    }
}
