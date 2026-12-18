<?php

namespace App\Http\Controllers;

use App\Models\NotificationSetting;
use App\Services\AuditService;
use Illuminate\Http\Request;

class NotificationSettingController extends Controller
{
    /**
     * Bildirim Ayarları Ekranı
     */
    public function index()
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isItManager() && !$user->isItStaff())) {
            abort(403, 'Bu sayfaya erişim yetkiniz bulunmamaktadır.');
        }

        $settings = NotificationSetting::orderBy('sort_order')->get();

        return view('settings.notifications', compact('settings'));
    }

    /**
     * Bildirimi Aç/Kapat (AJAX Toggle)
     */
    public function toggle(Request $request, NotificationSetting $setting)
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isItManager() && !$user->isItStaff())) {
            return response()->json(['success' => false, 'message' => 'Yetkisiz işlem.'], 403);
        }

        $oldState = $setting->is_enabled;
        $newState = $request->has('is_enabled') 
            ? filter_var($request->input('is_enabled'), FILTER_VALIDATE_BOOLEAN)
            : !$oldState;

        $setting->update(['is_enabled' => $newState]);
        NotificationSetting::clearCache();

        // Denetim kaydı oluştur
        $statusText = $newState ? 'AÇILDI' : 'KAPATILDI';
        AuditService::log(
            'notification_setting.updated',
            "E-Posta Bildirim Ayarı Güncellendi: '{$setting->label}' bildirimi {$statusText}.",
            'system',
            $newState ? 'info' : 'warning',
            $setting,
            ['is_enabled' => $oldState],
            ['is_enabled' => $newState]
        );

        return response()->json([
            'success' => true,
            'is_enabled' => $newState,
            'message' => "{$setting->label} {$statusText}.",
        ]);
    }
}
