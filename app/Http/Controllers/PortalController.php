<?php

namespace App\Http\Controllers;

use App\Enums\ServiceModule;
use App\Models\Ticket;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    /**
     * 3 Büyük Kutu Giriş Ekranı (Portal Hub)
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        // Her modül için personelin canlı istatistikleri
        $stats = [
            'it' => [
                'open' => Ticket::where('module', 'it')
                    ->where('requester_id', $user->id)
                    ->whereNotIn('status', ['closed', 'cancelled', 'solved'])
                    ->count(),
                'solved' => Ticket::where('module', 'it')
                    ->where('requester_id', $user->id)
                    ->whereIn('status', ['solved', 'closed'])
                    ->count(),
                'pool_pending' => $user->canManageModule('it')
                    ? Ticket::where('module', 'it')->whereNotIn('status', ['closed', 'cancelled', 'solved'])->count()
                    : 0,
            ],
            'erp' => [
                'open' => Ticket::where('module', 'erp')
                    ->where('requester_id', $user->id)
                    ->whereNotIn('status', ['closed', 'cancelled', 'solved'])
                    ->count(),
                'solved' => Ticket::where('module', 'erp')
                    ->where('requester_id', $user->id)
                    ->whereIn('status', ['solved', 'closed'])
                    ->count(),
                'pool_pending' => $user->canManageModule('erp')
                    ? Ticket::where('module', 'erp')->whereNotIn('status', ['closed', 'cancelled', 'solved'])->count()
                    : 0,
            ],
            'administrative' => [
                'open' => Ticket::where('module', 'administrative')
                    ->where('requester_id', $user->id)
                    ->whereNotIn('status', ['closed', 'cancelled', 'solved'])
                    ->count(),
                'solved' => Ticket::where('module', 'administrative')
                    ->where('requester_id', $user->id)
                    ->whereIn('status', ['solved', 'closed'])
                    ->count(),
                'pool_pending' => $user->canManageModule('administrative')
                    ? Ticket::where('module', 'administrative')->whereNotIn('status', ['closed', 'cancelled', 'solved'])->count()
                    : 0,
            ],
        ];

        $totalOpen = $stats['it']['open'] + $stats['erp']['open'] + $stats['administrative']['open'];

        return view('portal.index', compact('stats', 'totalOpen'));
    }

    /**
     * Portala giriş yapıldığında session'a kaydet ve kullanıcı türü bazlı Dashboard'a yönlendir
     */
    public function select(Request $request, string $module)
    {
        $validModule = ServiceModule::tryFrom($module) ? $module : 'it';
        session(['active_portal' => $validModule]);

        return redirect()->route('dashboard', ['module' => $validModule]);
    }
}
