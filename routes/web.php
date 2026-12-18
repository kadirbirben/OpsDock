<?php

use App\Http\Controllers\Api\IfsCustodyApiController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\NotificationSettingController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public E-Posta Üzerinden Yönetici Onay / Red Rotaları (Sisteme Giriş Zorunluluğu Yok)
Route::get('/tickets/email-approve/{token}', [TicketController::class, 'emailApprove'])->name('tickets.email-approve');
Route::get('/tickets/email-reject/{token}', [TicketController::class, 'emailRejectForm'])->name('tickets.email-reject-form');
Route::post('/tickets/email-reject/{token}', [TicketController::class, 'emailReject'])->name('tickets.email-reject');

// IFS ERP Entegrasyon API Uçları (Zimmet, Envanter, Sözleşme - Bearer Token Korumalı)
Route::prefix('api/v1/ifs')->group(function () {
    Route::get('/status', [IfsCustodyApiController::class, 'status'])->name('api.ifs.status');
    Route::match(['get', 'post'], '/sync', [IfsCustodyApiController::class, 'masterSync'])->name('api.ifs.master-sync');
    Route::match(['get', 'post'], '/custody-sync', [IfsCustodyApiController::class, 'syncCustody'])->name('api.ifs.custody-sync');
    Route::match(['get', 'post'], '/assets-sync', [IfsCustodyApiController::class, 'syncAssets'])->name('api.ifs.assets-sync');
    Route::match(['get', 'post'], '/contracts-sync', [IfsCustodyApiController::class, 'syncContracts'])->name('api.ifs.contracts-sync');
    Route::post('/trigger-live-sync', [IfsCustodyApiController::class, 'triggerLiveSync'])->name('api.ifs.trigger-live-sync');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::post('/demo-login/{role}', [AuthController::class, 'demoLogin'])->name('login.demo');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('portal'));
    Route::get('/portal', [PortalController::class, 'index'])->name('portal');
    Route::get('/portal/select/{module}', [PortalController::class, 'select'])->name('portal.select');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Helpdesk / Service Desk Routes
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/export-excel', [TicketController::class, 'exportExcel'])->name('tickets.export-excel');
    Route::post('/tickets/bulk-action', [TicketController::class, 'bulkAction'])->name('tickets.bulk-action');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/transfer-module', [TicketController::class, 'transferModule'])->name('tickets.transfer-module');
    Route::post('/tickets/{ticket}/approve', [TicketController::class, 'approve'])->name('tickets.approve');
    Route::post('/tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
    Route::post('/tickets/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
    Route::post('/tickets/{ticket}/comment', [TicketController::class, 'comment'])->name('tickets.comment');
    Route::get('/attachments/{attachment}', [TicketController::class, 'downloadAttachment'])->name('attachments.download');

    // Faaliyet & Hizmet Raporlama Modülü
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.export-pdf');
    Route::get('/reports/export-word', [ReportController::class, 'exportWord'])->name('reports.export-word');
    Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.export-excel');

    // BT Envanter ve Zimmet Modülü (ITAM & IFS Zimmet — SALT OKUNUR, yalnızca IFS ERP üzerinden yönetilir)
    Route::get('/my-assets', [InventoryController::class, 'myAssets'])->name('inventory.my-assets');
    Route::get('/inventory/my-assets', [InventoryController::class, 'myAssets'])->name('inventory.my-assets.alias');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/export', [InventoryController::class, 'exportExcel'])->name('inventory.export');
    Route::get('/inventory/ifs-settings', [InventoryController::class, 'ifsSettings'])->name('inventory.ifs-settings');
    Route::post('/inventory/ifs-settings/regenerate-token', [InventoryController::class, 'regenerateIfsToken'])->name('inventory.ifs.regenerate-token');
    Route::post('/inventory/ifs-settings/simulate', [InventoryController::class, 'simulateIfsPush'])->name('inventory.ifs.simulate');
    Route::post('/inventory/ifs-settings/mapping', [InventoryController::class, 'saveIfsMapping'])->name('inventory.ifs.mapping');
    Route::post('/inventory/ifs-settings/test-payload', [InventoryController::class, 'testIfsPayload'])->name('inventory.ifs.test-payload');
    Route::post('/inventory/ifs-settings/live-sync', [InventoryController::class, 'triggerLiveSync'])->name('inventory.ifs.live-sync');
    Route::post('/inventory/ifs-settings/test-connection', [InventoryController::class, 'testLiveConnection'])->name('inventory.ifs.test-connection');
    Route::post('/inventory/reconcile-emails', [InventoryController::class, 'reconcileEmails'])->name('inventory.reconcile-emails');
    Route::get('/inventory/{asset}', [InventoryController::class, 'show'])->name('inventory.show')->whereNumber('asset');

    // Genel Zimmet Listesi & Zimmet Tutanakları (BT + IFS — SALT OKUNUR)
    Route::get('/custody', [InventoryController::class, 'custodyIndex'])->name('custody.index');
    Route::get('/custody/users/{user}', [InventoryController::class, 'userCustodyCard'])->name('custody.user');
    Route::get('/custody/users/{user}/print', [InventoryController::class, 'printCustodyForm'])->name('custody.user.print');

    // Tersane Planı & BT Altyapı Haritası Modülü (İnteraktif Saha + Kat Planları + Zabbix)
    Route::prefix('shipyard-plan')->name('shipyard-plan.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ShipyardMapController::class, 'index'])->name('index');
        Route::get('/data', [\App\Http\Controllers\ShipyardMapController::class, 'data'])->name('data');
        Route::post('/maps', [\App\Http\Controllers\ShipyardMapController::class, 'storeMap'])->name('maps.store');
        Route::post('/maps/{map}/update', [\App\Http\Controllers\ShipyardMapController::class, 'updateMap'])->name('maps.update');
        Route::delete('/maps/{map}', [\App\Http\Controllers\ShipyardMapController::class, 'destroyMap'])->name('maps.destroy');
        Route::post('/items', [\App\Http\Controllers\ShipyardMapController::class, 'storeItem'])->name('items.store');
        Route::put('/items/{item}', [\App\Http\Controllers\ShipyardMapController::class, 'updateItem'])->name('items.update');
        Route::delete('/items/{item}', [\App\Http\Controllers\ShipyardMapController::class, 'destroyItem'])->name('items.destroy');
        Route::post('/links', [\App\Http\Controllers\ShipyardMapController::class, 'storeLink'])->name('links.store');
        Route::delete('/links/{link}', [\App\Http\Controllers\ShipyardMapController::class, 'destroyLink'])->name('links.destroy');
        Route::post('/vector-layout', [\App\Http\Controllers\ShipyardMapController::class, 'saveVectorLayout'])->name('vector-layout.save');
        Route::post('/zabbix/settings', [\App\Http\Controllers\ShipyardMapController::class, 'saveZabbixSettings'])->name('zabbix.settings');
        Route::post('/zabbix/test', [\App\Http\Controllers\ShipyardMapController::class, 'testZabbix'])->name('zabbix.test');
        Route::get('/zabbix/hosts', [\App\Http\Controllers\ShipyardMapController::class, 'zabbixHosts'])->name('zabbix.hosts');
        Route::post('/zabbix/sync', [\App\Http\Controllers\ShipyardMapController::class, 'syncZabbix'])->name('zabbix.sync');
        Route::post('/sync-3d-to-2d', [\App\Http\Controllers\ShipyardMapController::class, 'sync3dTo2d'])->name('sync-3d-to-2d');
    });

    // IT Sözleşme ve Lisans Yönetimi
    Route::prefix('contracts')->name('contracts.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ItContractController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\ItContractController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\ItContractController::class, 'store'])->name('store');
        Route::get('/{contract}', [\App\Http\Controllers\ItContractController::class, 'show'])->name('show');
        Route::get('/{contract}/edit', [\App\Http\Controllers\ItContractController::class, 'edit'])->name('edit');
        Route::put('/{contract}', [\App\Http\Controllers\ItContractController::class, 'update'])->name('update');
        Route::delete('/{contract}', [\App\Http\Controllers\ItContractController::class, 'destroy'])->name('destroy');
    });

    // Yazıcı Sayaç Takip Modülü Rotaları
    Route::prefix('printers')->name('printers.')->group(function () {
        Route::get('/', [\App\Http\Controllers\PrinterController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\PrinterController::class, 'store'])->name('store');
        Route::get('/{printer}/show', [\App\Http\Controllers\PrinterController::class, 'show'])->name('show');
        Route::put('/{printer}', [\App\Http\Controllers\PrinterController::class, 'update'])->name('update');
        Route::post('/{printer}/retire', [\App\Http\Controllers\PrinterController::class, 'retire'])->name('retire');
        Route::post('/{printer}/poll-now', [\App\Http\Controllers\PrinterController::class, 'pollNow'])->name('poll-now');

        // Sayaç Girişi ve Kuyruk
        // Sayaç Girişi (Doğrudan Yıllık Matris Düzenleme moduna yönlendirilir)
        Route::get('/readings/entry', function () {
            return redirect()->route('printers.reports.index', ['period_type' => 'yearly', 'edit' => 1]);
        })->name('readings.entry');
        Route::post('/readings/batch', [\App\Http\Controllers\PrinterReadingController::class, 'storeBatch'])->name('readings.batch');
        Route::post('/readings/matrix-batch', [\App\Http\Controllers\PrinterReadingController::class, 'storeMatrixBatch'])->name('readings.matrix-batch');
        Route::get('/readings/queue', [\App\Http\Controllers\PrinterReadingController::class, 'queue'])->name('readings.queue');
        Route::post('/readings/adjustments', [\App\Http\Controllers\PrinterReadingController::class, 'storeAdjustment'])->name('readings.adjustments.store');
        Route::delete('/readings/{reading}', [\App\Http\Controllers\PrinterReadingController::class, 'destroy'])->name('readings.destroy');

        // Raporlar
        Route::get('/reports', [\App\Http\Controllers\PrinterReportController::class, 'index'])->name('reports.index');
        Route::post('/reports/poll-live', [\App\Http\Controllers\PrinterReportController::class, 'pollLive'])->name('reports.poll-live');
        Route::get('/reports/export-excel', [\App\Http\Controllers\PrinterReportController::class, 'exportExcel'])->name('reports.export-excel');
        Route::get('/reports/export-pdf', [\App\Http\Controllers\PrinterReportController::class, 'exportPdf'])->name('reports.export-pdf');

        // Modeller
        Route::get('/models', [\App\Http\Controllers\PrinterModelController::class, 'index'])->name('models.index');
        Route::post('/models', [\App\Http\Controllers\PrinterModelController::class, 'store'])->name('models.store');
        Route::put('/models/{model}', [\App\Http\Controllers\PrinterModelController::class, 'update'])->name('models.update');
        Route::delete('/models/{model}', [\App\Http\Controllers\PrinterModelController::class, 'destroy'])->name('models.destroy');

        // Ayarlar
        Route::get('/settings', [\App\Http\Controllers\PrinterSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [\App\Http\Controllers\PrinterSettingController::class, 'update'])->name('settings.update');
    });

    // Users Management
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
    Route::post('/users/sync-ldap', [UserController::class, 'syncLdap'])->name('users.sync-ldap');

    // Departments Management
    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
    Route::post('/departments/{department}/toggle', [DepartmentController::class, 'toggleActive'])->name('departments.toggle');

    // Audit Logs & Security Radar
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs-export', [AuditLogController::class, 'export'])->name('audit-logs.export');
    Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
    Route::post('/audit-logs/{auditLog}/rollback', [AuditLogController::class, 'rollback'])->name('audit-logs.rollback');

    // Süper Admin Kullanıcı Yetkilendirme Paneli
    Route::prefix('settings/user-permissions')->name('settings.user-permissions.')->group(function () {
        Route::get('/', [\App\Http\Controllers\UserPermissionController::class, 'index'])->name('index');
        Route::post('/{user}/role', [\App\Http\Controllers\UserPermissionController::class, 'updateRole'])->name('update-role');
        Route::post('/{user}/toggle-tickets', [\App\Http\Controllers\UserPermissionController::class, 'toggleTickets'])->name('toggle-tickets');
        Route::post('/bulk-assign', [\App\Http\Controllers\UserPermissionController::class, 'bulkAssign'])->name('bulk-assign');
    });

    // System Settings & LDAP Routes
    Route::get('/settings/ldap', [SettingController::class, 'showLdap'])->name('settings.ldap');
    Route::post('/settings/ldap', [SettingController::class, 'updateLdap'])->name('settings.ldap.update');
    Route::post('/settings/ldap/test', [SettingController::class, 'testLdap'])->name('settings.ldap.test');

    // SQLite Veritabanı Yedekleme & Felaket Kurtarma
    Route::get('/settings/backups', [BackupController::class, 'index'])->name('settings.backups');
    Route::post('/settings/backups/create', [BackupController::class, 'create'])->name('settings.backups.create');
    Route::post('/settings/backups/upload', [BackupController::class, 'upload'])->name('settings.backups.upload');
    Route::post('/settings/backups/{filename}/restore', [BackupController::class, 'restore'])->name('settings.backups.restore');
    Route::get('/settings/backups/{filename}/download', [BackupController::class, 'download'])->name('settings.backups.download');
    Route::delete('/settings/backups/{filename}', [BackupController::class, 'destroy'])->name('settings.backups.destroy');

    // Microsoft 365 Graph API Settings
    Route::get('/settings/microsoft-graph', [SettingController::class, 'showGraph'])->name('settings.graph');
    Route::post('/settings/microsoft-graph', [SettingController::class, 'updateGraph'])->name('settings.graph.update');
    Route::post('/settings/microsoft-graph/test', [SettingController::class, 'testGraph'])->name('settings.graph.test');
    Route::post('/settings/microsoft-graph/sync-now', [SettingController::class, 'syncGraphNow'])->name('settings.graph.sync');

    // E-Posta Bildirim Ayarları
    Route::get('/settings/notifications', [NotificationSettingController::class, 'index'])->name('settings.notifications');
    Route::post('/settings/notifications/{setting}/toggle', [NotificationSettingController::class, 'toggle'])->name('settings.notifications.toggle');

    // Dinamik Hizmet Kataloğu — Kategori & Onay Yönetimi
    Route::get('/settings/categories', [CategoriesController::class, 'index'])->name('settings.categories');
    Route::post('/settings/categories', [CategoriesController::class, 'store'])->name('settings.categories.store');
    Route::put('/settings/categories/{category}', [CategoriesController::class, 'update'])->name('settings.categories.update');
    Route::delete('/settings/categories/{category}', [CategoriesController::class, 'destroy'])->name('settings.categories.destroy');
    Route::post('/settings/categories/{category}/toggle-approval', [CategoriesController::class, 'toggleApproval'])->name('settings.categories.toggle-approval');

    // Canlı Bildirim & Alarm Sistemi
    Route::post('/notifications/dismiss', [\App\Http\Controllers\NotificationController::class, 'dismiss'])->name('notifications.dismiss');
    Route::post('/notifications/dismiss-all', [\App\Http\Controllers\NotificationController::class, 'dismissAll'])->name('notifications.dismiss-all');
    Route::get('/notifications/go', [\App\Http\Controllers\NotificationController::class, 'go'])->name('notifications.go');
    Route::get('/notifications/poll', [\App\Http\Controllers\NotificationController::class, 'poll'])->name('notifications.poll');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
