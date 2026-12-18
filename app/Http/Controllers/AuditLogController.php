<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    /**
     * Audit Log Ana Listesi ve Filtreleme
     */
    public function index(Request $request)
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager() && !$authUser->isItStaff()) {
            abort(403, 'Sistem ve denetim loglarına erişim yetkiniz bulunmamaktadır.');
        }

        $tab = $request->get('tab', 'all');
        $severity = $request->get('severity');
        $search = $request->get('search');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $userId = $request->get('user_id');

        $query = AuditLog::with('user');

        // Kategori / Tab Filtreleri
        if ($tab === 'suspicious') {
            $query->where('is_suspicious', true);
        } elseif ($tab === 'auth') {
            $query->where('category', 'auth');
        } elseif ($tab === 'ticket') {
            $query->where('category', 'ticket');
        } elseif ($tab === 'user') {
            $query->whereIn('category', ['user', 'department']);
        } elseif ($tab === 'ldap') {
            $query->where('category', 'ldap');
        } elseif ($tab === 'mail') {
            $query->where('category', 'mail');
        } elseif ($tab === 'system') {
            $query->where('category', 'system');
        }

        // Önem Derecesi Filtresi
        if (!empty($severity)) {
            $query->where('severity', $severity);
        }

        // Kullanıcı Filtresi
        if (!empty($userId)) {
            $query->where('user_id', $userId);
        }

        // Arama (Aksiyon, Açıklama, Kullanıcı Adı, IP)
        if (!empty($search)) {
            $likeOp = \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('user_name', $likeOp, "%{$search}%")
                    ->orWhere('ip_address', $likeOp, "%{$search}%")
                    ->orWhere('action', $likeOp, "%{$search}%")
                    ->orWhere('description', $likeOp, "%{$search}%");
            });
        }

        // Tarih Aralığı
        if (!empty($dateFrom)) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if (!empty($dateTo)) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $logs = $query->latest('id')->paginate(25)->withQueryString();

        // Radar & KPI İstatistikleri
        $stats = [
            'total' => AuditLog::count(),
            'auth_fails' => AuditLog::where('action', 'auth.login_failed')->count(),
            'suspicious' => AuditLog::where('is_suspicious', true)->count(),
            'critical_changes' => AuditLog::whereIn('severity', ['warning', 'danger'])->count(),
            'today_count' => AuditLog::whereDate('created_at', now()->toDateString())->count(),
            'today_suspicious' => AuditLog::where('is_suspicious', true)->whereDate('created_at', now()->toDateString())->count(),
        ];

        // Filtreleme için kullanıcı listesi
        $adminUsers = User::where('status', true)->orderBy('name')->get();

        return view('audit_logs.index', compact('logs', 'stats', 'tab', 'severity', 'search', 'dateFrom', 'dateTo', 'userId', 'adminUsers'));
    }

    /**
     * Log Detayı ve Değişiklik Karşılaştırma (Diff) JSON API
     */
    public function show(AuditLog $auditLog)
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager() && !$authUser->isItStaff()) {
            abort(403);
        }

        $auditLog->load('user');

        return response()->json([
            'id' => $auditLog->id,
            'user_name' => $auditLog->user_name,
            'ip_address' => $auditLog->ip_address,
            'user_agent' => $auditLog->user_agent,
            'category' => $auditLog->category,
            'category_badge' => $auditLog->category_badge_html,
            'action' => $auditLog->action,
            'severity' => $auditLog->severity,
            'severity_badge' => $auditLog->severity_badge_html,
            'model_type' => $auditLog->model_type ? class_basename($auditLog->model_type) : null,
            'model_id' => $auditLog->model_id,
            'description' => $auditLog->description,
            'old_values' => $auditLog->old_values,
            'new_values' => $auditLog->new_values,
            'has_diff' => !empty($auditLog->old_values) || !empty($auditLog->new_values),
            'is_suspicious' => $auditLog->is_suspicious,
            'created_at' => $auditLog->created_at ? $auditLog->created_at->format('d.m.Y H:i:s') : null,
            'can_rollback' => !empty($auditLog->old_values) && !empty($auditLog->model_type) && !empty($auditLog->model_id),
        ]);
    }

    /**
     * 🔄 Zaman Makinesi: Değişikliği Eski Haline Geri Alır (Rollback)
     */
    public function rollback(AuditLog $auditLog)
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager()) {
            abort(403, 'Geri alma (Rollback) işlemi yalnızca Sistem Yöneticisi yetkisine açıktır.');
        }

        $result = AuditService::rollback($auditLog);

        if ($result['status']) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }

    /**
     * 📥 CSV Dışa Aktarım (ISO 27001 Denetim Raporu)
     */
    public function export(Request $request): StreamedResponse
    {
        $authUser = auth()->user();
        if (!$authUser->isSuperAdmin() && !$authUser->isItManager() && !$authUser->isItStaff()) {
            abort(403, 'Denetim loglarını dışa aktarma yetkiniz bulunmamaktadır.');
        }

        $query = AuditLog::latest('id');

        if ($request->filled('tab') && $request->get('tab') !== 'all') {
            $tab = $request->get('tab');
            if ($tab === 'suspicious') $query->where('is_suspicious', true);
            elseif (in_array($tab, ['auth', 'ticket', 'ldap', 'mail', 'system'])) $query->where('category', $tab);
            elseif ($tab === 'user') $query->whereIn('category', ['user', 'department']);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->get('severity'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->get('user_id'));
        }

        if ($request->filled('search')) {
            $search = $request->get('search');
            $likeOp = \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('user_name', $likeOp, "%{$search}%")
                    ->orWhere('ip_address', $likeOp, "%{$search}%")
                    ->orWhere('action', $likeOp, "%{$search}%")
                    ->orWhere('description', $likeOp, "%{$search}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->get('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->get('date_to'));
        }

        $fileName = 'opsdock_audit_logs_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'ID',
                'Tarih & Saat',
                'Kullanıcı / Aktör',
                'IP Adresi',
                'Kategori',
                'Aksiyon',
                'Önem Derecesi',
                'Şüpheli Durum',
                'Hedef Model',
                'Model ID',
                'Açıklama',
                'Eski Değerler (JSON)',
                'Yeni Değerler (JSON)',
                'User-Agent',
            ], ';');

            $query->chunk(200, function ($logs) use ($handle) {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        $log->id,
                        $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '',
                        $log->user_name,
                        $log->ip_address,
                        $log->category,
                        $log->action,
                        $log->severity,
                        $log->is_suspicious ? 'EVET (ŞÜPHELİ)' : 'HAYIR',
                        $log->model_type ? class_basename($log->model_type) : '',
                        $log->model_id ?? '',
                        $log->description,
                        $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '',
                        $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '',
                        $log->user_agent,
                    ], ';');
                }
            });

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
}
