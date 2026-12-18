<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Tek bir bildirimi okundu/düşürüldü olarak işaretle
     */
    public function dismiss(Request $request)
    {
        $user = auth()->user();
        $key = $request->input('notification_key');

        if ($user && $key) {
            $this->notificationService->dismiss($user, $key);
        }

        $data = $this->notificationService->getNotifications($user);

        return response()->json([
            'success' => true,
            'count' => $data['count'],
            'urgent_count' => $data['urgent_count'],
        ]);
    }

    /**
     * Tüm aktif bildirimleri tek tıkla düşür / temizle
     */
    public function dismissAll(Request $request)
    {
        $user = auth()->user();
        if ($user) {
            $this->notificationService->dismissAll($user);
        }

        return response()->json([
            'success' => true,
            'count' => 0,
            'urgent_count' => 0,
        ]);
    }

    /**
     * Tıkla & Düşür & Git (Fallback ve doğrudan yönlendirme)
     */
    public function go(Request $request)
    {
        $user = auth()->user();
        $key = $request->query('key');
        $targetUrl = $request->query('url', route('portal'));

        if ($user && $key) {
            $this->notificationService->dismiss($user, $key);
        }

        return redirect()->to($targetUrl);
    }

    /**
     * Arka plan canlı nabız (Polling) kontrolü
     */
    public function poll(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['count' => 0, 'urgent_count' => 0]);
        }

        $data = $this->notificationService->getNotifications($user);

        return response()->json([
            'count' => $data['count'],
            'urgent_count' => $data['urgent_count'],
        ]);
    }
}
