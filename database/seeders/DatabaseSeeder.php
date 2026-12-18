<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Department;
use App\Models\ItContract;
use App\Models\NotificationSetting;
use App\Models\Printer;
use App\Models\PrinterModel;
use App\Models\PrinterReading;
use App\Models\ShipyardMap;
use App\Models\ShipyardMapItem;
use App\Models\ShipyardMapLink;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Spatie Roller
        $roles = [
            'super_admin',
            'it_manager',
            'it_specialist',
            'erp_manager',
            'erp_specialist',
            'administrative_manager',
            'administrative_specialist',
            'department_manager',
            'employee',
        ];
        foreach ($roles as $r) {
            Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
        }

        // 2. Demo Departmanlar
        $itDept = Department::firstOrCreate(['code' => 'IT'], [
            'name' => 'Information Technology',
            'description' => 'IT Infrastructure, Support & Security',
            'status' => true,
        ]);
        $erpDept = Department::firstOrCreate(['code' => 'ERP'], [
            'name' => 'ERP & Enterprise Systems',
            'description' => 'ERP Operations & Business Applications',
            'status' => true,
        ]);
        $adminDept = Department::firstOrCreate(['code' => 'ADMIN'], [
            'name' => 'Administrative Affairs',
            'description' => 'Facility & Administrative Services',
            'status' => true,
        ]);
        $engDept = Department::firstOrCreate(['code' => 'ENG'], [
            'name' => 'Operations & Engineering',
            'description' => 'Field Operations & Engineering',
            'status' => true,
        ]);

        // 3. Demo Kullanıcılar (Varsayılan şifre: password)
        $admin = User::firstOrCreate(['email' => 'admin@example.com'], [
            'department_id' => $itDept->id,
            'name' => 'System',
            'surname' => 'Admin',
            'username' => 'admin',
            'password' => Hash::make('password'),
            'title' => 'IT Director',
            'status' => true,
            'is_local_admin' => true,
            'can_handle_tickets' => true,
        ]);
        $admin->syncRoles(['super_admin', 'it_manager']);
        $itDept->update(['manager_id' => $admin->id]);

        $itSpec = User::firstOrCreate(['email' => 'it@example.com'], [
            'department_id' => $itDept->id,
            'manager_id' => $admin->id,
            'name' => 'Alex',
            'surname' => 'Support',
            'username' => 'it.specialist',
            'password' => Hash::make('password'),
            'title' => 'IT Support Specialist',
            'status' => true,
            'can_handle_tickets' => true,
        ]);
        $itSpec->syncRoles(['it_specialist']);

        $erpSpec = User::firstOrCreate(['email' => 'erp@example.com'], [
            'department_id' => $erpDept->id,
            'name' => 'Jordan',
            'surname' => 'ERP',
            'username' => 'erp.specialist',
            'password' => Hash::make('password'),
            'title' => 'ERP Specialist',
            'status' => true,
            'can_handle_tickets' => true,
        ]);
        $erpSpec->syncRoles(['erp_manager', 'erp_specialist']);
        $erpDept->update(['manager_id' => $erpSpec->id]);

        $deptManager = User::firstOrCreate(['email' => 'manager@example.com'], [
            'department_id' => $engDept->id,
            'name' => 'Taylor',
            'surname' => 'Manager',
            'username' => 'dept.manager',
            'password' => Hash::make('password'),
            'title' => 'Operations Manager',
            'status' => true,
            'can_handle_tickets' => false,
        ]);
        $deptManager->syncRoles(['department_manager']);
        $engDept->update(['manager_id' => $deptManager->id]);

        $employee = User::firstOrCreate(['email' => 'user@example.com'], [
            'department_id' => $engDept->id,
            'manager_id' => $deptManager->id,
            'name' => 'Sam',
            'surname' => 'Employee',
            'username' => 'employee',
            'password' => Hash::make('password'),
            'title' => 'Field Engineer',
            'status' => true,
            'can_handle_tickets' => false,
        ]);
        $employee->syncRoles(['employee']);

        // 4. Hizmet Kataloğu Kategorileri
        $categories = [
            ['module' => 'it', 'ticket_type' => 'incident', 'name' => 'Hardware / PC Issue', 'requires_approval' => false, 'approval_scope' => 'single_manager', 'display_order' => 1],
            ['module' => 'it', 'ticket_type' => 'incident', 'name' => 'Network / Wi-Fi / VPN', 'requires_approval' => false, 'approval_scope' => 'single_manager', 'display_order' => 2],
            ['module' => 'it', 'ticket_type' => 'service_request', 'name' => 'New Equipment / Software Request', 'requires_approval' => true, 'approval_scope' => 'single_manager', 'display_order' => 3],
            ['module' => 'it', 'ticket_type' => 'service_request', 'name' => 'Cross-Department Folder / System Access', 'requires_approval' => true, 'approval_scope' => 'cross_department', 'display_order' => 4],
            ['module' => 'erp', 'ticket_type' => 'incident', 'name' => 'ERP Module Error', 'requires_approval' => false, 'approval_scope' => 'single_manager', 'display_order' => 1],
            ['module' => 'erp', 'ticket_type' => 'service_request', 'name' => 'ERP Authorization / Role Change', 'requires_approval' => true, 'approval_scope' => 'single_manager', 'display_order' => 2],
            ['module' => 'administrative', 'ticket_type' => 'incident', 'name' => 'Facility Maintenance', 'requires_approval' => false, 'approval_scope' => 'single_manager', 'display_order' => 1],
            ['module' => 'administrative', 'ticket_type' => 'service_request', 'name' => 'Office Supply / Vehicle Request', 'requires_approval' => true, 'approval_scope' => 'single_manager', 'display_order' => 2],
        ];
        foreach ($categories as $cat) {
            TicketCategory::firstOrCreate(
                ['module' => $cat['module'], 'name' => $cat['name']],
                array_merge($cat, ['is_active' => true])
            );
        }

        // 5. Bildirim Ayarları
        $notifEvents = [
            ['event_key' => 'ticket_created', 'label' => 'Talep Oluşturuldu', 'sort_order' => 1],
            ['event_key' => 'manager_approval', 'label' => 'Yönetici Onayı İstendi', 'sort_order' => 2],
            ['event_key' => 'ticket_approval_result', 'label' => 'Onay / Ret Sonucu', 'sort_order' => 3],
            ['event_key' => 'ticket_assigned', 'label' => 'Uzmana Atandı', 'sort_order' => 4],
            ['event_key' => 'ticket_status_updated', 'label' => 'Durum Güncellendi', 'sort_order' => 5],
            ['event_key' => 'ticket_solved', 'label' => 'Talep Çözüldü / Kapatıldı', 'sort_order' => 6],
            ['event_key' => 'ticket_comment', 'label' => 'Yeni Yanıt Eklendi', 'sort_order' => 7],
        ];
        foreach ($notifEvents as $ev) {
            NotificationSetting::firstOrCreate(
                ['event_key' => $ev['event_key']],
                array_merge($ev, ['is_enabled' => true])
            );
        }

        // 6. Demo Helpdesk Talepleri (Tüm senaryolar: Tek Onay, Çapraz Onay, Açık, İşlemde, Çözüldü)
        if (Ticket::count() === 0) {
            $t1 = Ticket::create([
                'ticket_no' => 'TK-00001',
                'module' => 'it',
                'ticket_type' => 'service_request',
                'requester_id' => $employee->id,
                'department_id' => $engDept->id,
                'category' => 'New Equipment / Software Request',
                'subject' => 'Engineering workstation RAM & CAD license upgrade',
                'description' => 'Requesting 32GB RAM upgrade and CAD viewer license for field project drawings.',
                'priority' => 'normal',
                'status' => 'waiting_manager',
                'approval_status' => 'pending',
                'approval_stage' => 1,
                'approval_token' => Str::random(40),
            ]);
            TicketComment::create([
                'ticket_id' => $t1->id,
                'user_id' => $employee->id,
                'comment' => 'Talep oluşturuldu (1. Aşama Birim Yöneticisi onayına gönderildi).',
                'type' => 'status_change',
                'is_internal' => false,
            ]);

            $t2 = Ticket::create([
                'ticket_no' => 'TK-00002',
                'module' => 'it',
                'ticket_type' => 'service_request',
                'requester_id' => $employee->id,
                'department_id' => $engDept->id,
                'target_department_id' => $erpDept->id,
                'category' => 'Cross-Department Folder / System Access',
                'subject' => 'Read-only access to ERP shared reporting folder',
                'description' => 'Need read-only access to monthly ERP project cost summaries.',
                'priority' => 'normal',
                'status' => 'waiting_manager',
                'approval_status' => 'pending',
                'approval_stage' => 1,
                'approval_token' => Str::random(40),
                'target_approval_token' => Str::random(40),
            ]);
            TicketComment::create([
                'ticket_id' => $t2->id,
                'user_id' => $employee->id,
                'comment' => 'Çift aşamalı çapraz departman onayı başlatıldı (1. Aşama: Birim Yöneticisi -> 2. Aşama: ERP Yöneticisi).',
                'type' => 'status_change',
                'is_internal' => false,
            ]);

            $t3 = Ticket::create([
                'ticket_no' => 'TK-00003',
                'module' => 'it',
                'ticket_type' => 'incident',
                'requester_id' => $employee->id,
                'department_id' => $engDept->id,
                'assigned_to' => $itSpec->id,
                'category' => 'Network / Wi-Fi / VPN',
                'subject' => 'Workshop Bay 2 Wi-Fi intermittent disconnection',
                'description' => 'Access point in Bay 2 drops wireless clients every 15 minutes.',
                'priority' => 'high',
                'status' => 'in_progress',
                'approval_status' => 'not_required',
                'approval_stage' => 1,
            ]);
            TicketComment::create([
                'ticket_id' => $t3->id,
                'user_id' => $itSpec->id,
                'comment' => 'Checking switch uplink port errors and PoE budget on SW-CORE-01.',
                'type' => 'comment',
                'is_internal' => true,
            ]);

            Ticket::create([
                'ticket_no' => 'TK-00004',
                'module' => 'it',
                'ticket_type' => 'incident',
                'requester_id' => $deptManager->id,
                'department_id' => $engDept->id,
                'assigned_to' => $itSpec->id,
                'category' => 'Hardware / PC Issue',
                'subject' => 'Second monitor flickering on docking station',
                'description' => 'Replaced faulty DisplayPort cable and updated dock firmware.',
                'priority' => 'normal',
                'status' => 'solved',
                'approval_status' => 'not_required',
                'approval_stage' => 1,
                'solved_at' => now()->subDay(),
                'resolution_summary' => 'DisplayPort kablosu yenilendi ve dock firmware güncellendi.',
            ]);

            Ticket::create([
                'ticket_no' => 'ERP-00001',
                'module' => 'erp',
                'ticket_type' => 'incident',
                'requester_id' => $employee->id,
                'department_id' => $engDept->id,
                'assigned_to' => $erpSpec->id,
                'category' => 'ERP Module Error',
                'subject' => 'Purchase order PDF export timeout',
                'description' => 'Large purchase orders with 50+ lines time out during PDF export.',
                'priority' => 'high',
                'status' => 'assigned',
                'approval_status' => 'not_required',
                'approval_stage' => 1,
            ]);

            Ticket::create([
                'ticket_no' => 'ID-00001',
                'module' => 'administrative',
                'ticket_type' => 'incident',
                'requester_id' => $employee->id,
                'department_id' => $engDept->id,
                'category' => 'Facility Maintenance',
                'subject' => 'Conference Room B projector mount loose',
                'description' => 'Ceiling bracket needs tightening before Monday briefing.',
                'priority' => 'normal',
                'status' => 'new',
                'approval_status' => 'not_required',
                'approval_stage' => 1,
            ]);
        }

        // 7. Demo BT Envanter & Sözleşmeler
        if (Asset::count() === 0) {
            $catLaptop = AssetCategory::firstOrCreate(['slug' => 'laptop-workstation'], ['name' => 'Laptop / Workstation']);
            $catNet = AssetCategory::firstOrCreate(['slug' => 'network-switch'], ['name' => 'Network Switch']);

            Asset::create([
                'asset_tag' => 'IT-WS-001',
                'serial_number' => 'SN-DEMO-88412',
                'category_id' => $catLaptop->id,
                'name' => 'Dell Precision 5680 Workstation',
                'brand' => 'Dell',
                'model' => 'Precision 5680',
                'status' => 'assigned',
                'operational_status' => 'active',
                'assigned_user_id' => $employee->id,
                'assigned_email' => $employee->email,
                'assigned_person_name' => $employee->full_name,
                'department_id' => $engDept->id,
                'location' => 'Main Hangar — Engineering Office',
            ]);
            Asset::create([
                'asset_tag' => 'IT-SW-001',
                'serial_number' => 'SN-DEMO-99201',
                'category_id' => $catNet->id,
                'name' => 'Cisco Catalyst 9200L 48P PoE+',
                'brand' => 'Cisco',
                'model' => 'C9200L-48P-4X',
                'status' => 'active',
                'operational_status' => 'active',
                'department_id' => $itDept->id,
                'location' => 'Admin Building — Server Room',
            ]);
        }

        if (ItContract::count() === 0) {
            ItContract::create([
                'document_no' => 'CNT-2026-001',
                'document_description' => 'Enterprise Firewall & Endpoint Security Suite',
                'vendor_name' => 'Demo Security Corp.',
                'valid_from' => now()->subMonths(3)->toDateString(),
                'valid_to' => now()->addMonths(9)->toDateString(),
                'amount' => 18500,
                'currency' => 'USD',
                'document_type' => 'License',
                'quantity' => 250,
                'status' => 'active',
            ]);
            ItContract::create([
                'document_no' => 'CNT-2026-002',
                'document_description' => 'Managed Fiber Internet & Backup Link SLA',
                'vendor_name' => 'Demo Telecom',
                'valid_from' => now()->subMonths(6)->toDateString(),
                'valid_to' => now()->addMonths(6)->toDateString(),
                'amount' => 9200,
                'currency' => 'USD',
                'document_type' => 'Service',
                'quantity' => 2,
                'status' => 'active',
            ]);
        }

        // 8. Demo Yazıcılar & 3 Aylık Simüle Sayaç Okumaları
        if (Printer::count() === 0) {
            $pm = PrinterModel::firstOrCreate(['name' => 'Ricoh IM C4500'], [
                'manufacturer' => 'Ricoh',
                'oid_total_bw' => '1.3.6.1.4.1.367.3.2.1.2.19.5.1.9.1',
                'oid_total_color' => '1.3.6.1.4.1.367.3.2.1.2.19.5.1.9.2',
            ]);
            $pr1 = Printer::create([
                'location' => 'Admin Building — 1st Floor',
                'model_id' => $pm->id,
                'serial_no' => 'DEMO-PRN-1001',
                'ip_address' => '192.0.2.51',
                'snmp_version' => 'v2c',
                'snmp_community' => 'public',
                'has_color' => true,
                'status' => 'active',
                'monthly_rent' => 120,
                'rent_currency' => 'USD',
            ]);
            $pr2 = Printer::create([
                'location' => 'Engineering Office — Bay 2',
                'model_id' => $pm->id,
                'serial_no' => 'DEMO-PRN-1002',
                'ip_address' => '192.0.2.52',
                'snmp_version' => 'v2c',
                'snmp_community' => 'public',
                'has_color' => true,
                'status' => 'active',
                'monthly_rent' => 120,
                'rent_currency' => 'USD',
            ]);

            foreach ([3, 2, 1] as $idx => $monthsAgo) {
                $dt = now()->subMonths($monthsAgo);
                foreach ([$pr1, $pr2] as $pIdx => $pr) {
                    PrinterReading::create([
                        'printer_id' => $pr->id,
                        'counter_type' => 'bw',
                        'period_year' => (int) $dt->format('Y'),
                        'period_month' => (int) $dt->format('n'),
                        'read_date' => $dt->format('Y-m-23'),
                        'read_at' => $dt,
                        'value' => 12000 + (($idx + 1) * 1850) + ($pIdx * 2400),
                        'source' => 'manual',
                        'entered_by' => $admin->id,
                    ]);
                    PrinterReading::create([
                        'printer_id' => $pr->id,
                        'counter_type' => 'color',
                        'period_year' => (int) $dt->format('Y'),
                        'period_month' => (int) $dt->format('n'),
                        'read_date' => $dt->format('Y-m-23'),
                        'read_at' => $dt,
                        'value' => 3200 + (($idx + 1) * 620) + ($pIdx * 800),
                        'source' => 'manual',
                        'entered_by' => $admin->id,
                    ]);
                }
            }
        }

        // 9. Demo 3D & 2D Altyapı + Kamera Görüş Açısı Haritası
        if (ShipyardMap::count() === 0) {
            $siteMap = ShipyardMap::create([
                'name' => 'OpsDock — Sample Facility Map (3D)',
                'type' => 'site',
                'image_path' => '/uploads/shipyard-maps/sample-site-map.svg',
                'is_default' => true,
                'created_by' => $admin->id,
            ]);
            $fovMap = ShipyardMap::create([
                'name' => 'OpsDock — Camera FOV Plan (2D Vector)',
                'type' => 'camera_fov',
                'image_path' => '/uploads/shipyard-maps/sample-site-map.svg',
                'is_default' => false,
                'created_by' => $admin->id,
            ]);

            $bAdmin = ShipyardMapItem::create([
                'map_id' => $siteMap->id, 'type' => 'building', 'name' => 'Admin Building', 'code' => 'BLD-ADMIN',
                'x_percent' => 20, 'y_percent' => 28, 'created_by' => $admin->id,
            ]);
            $swCore = ShipyardMapItem::create([
                'map_id' => $siteMap->id, 'type' => 'switch', 'name' => 'SW-CORE-01', 'code' => 'SW-01',
                'x_percent' => 38, 'y_percent' => 35, 'ip_address' => '192.0.2.10', 'zabbix_status' => 'online', 'created_by' => $admin->id,
            ]);
            $camPier1 = ShipyardMapItem::create([
                'map_id' => $siteMap->id, 'type' => 'camera', 'name' => 'CAM-PIER-01', 'code' => 'CAM-01',
                'x_percent' => 66, 'y_percent' => 45, 'ip_address' => '192.0.2.101', 'zabbix_status' => 'online', 'created_by' => $admin->id,
            ]);
            $camPier2 = ShipyardMapItem::create([
                'map_id' => $siteMap->id, 'type' => 'camera', 'name' => 'CAM-HANGAR-02', 'code' => 'CAM-02',
                'x_percent' => 32, 'y_percent' => 62, 'ip_address' => '192.0.2.102', 'zabbix_status' => 'offline', 'created_by' => $admin->id,
            ]);
            ShipyardMapLink::create([
                'map_id' => $siteMap->id, 'from_item_id' => $swCore->id, 'to_item_id' => $camPier1->id,
                'link_type' => 'fiber', 'label' => '1G Fiber',
            ]);
            ShipyardMapLink::create([
                'map_id' => $siteMap->id, 'from_item_id' => $swCore->id, 'to_item_id' => $camPier2->id,
                'link_type' => 'utp', 'label' => 'Cat6 PoE',
            ]);

            // 2D Vektör Harita Demo Direk + Kamera FOV Konileri
            $pole1 = ShipyardMapItem::create([
                'map_id' => $fovMap->id, 'type' => 'pole', 'name' => 'POLE-PIER-01', 'code' => 'P-01',
                'x_percent' => 54, 'y_percent' => 50, 'created_by' => $admin->id,
            ]);
            ShipyardMapItem::create([
                'map_id' => $fovMap->id, 'type' => 'camera', 'name' => 'CAM-PIER-01', 'code' => 'CAM-01',
                'x_percent' => 54, 'y_percent' => 50, 'parent_item_id' => $pole1->id,
                'fov_angle' => 350, 'fov_spread' => 65, 'fov_range' => 16, 'fov_color' => '#38bdf8',
                'ip_address' => '192.0.2.101', 'zabbix_status' => 'online', 'created_by' => $admin->id,
            ]);
            ShipyardMapItem::create([
                'map_id' => $fovMap->id, 'type' => 'p2p', 'name' => 'P2P-DOCK-LINK', 'code' => 'P2P-01',
                'x_percent' => 54, 'y_percent' => 50, 'parent_item_id' => $pole1->id,
                'fov_angle' => 355, 'fov_spread' => 24, 'fov_range' => 26, 'fov_color' => '#a855f7',
                'ip_address' => '192.0.2.150', 'zabbix_status' => 'online', 'created_by' => $admin->id,
            ]);
            ShipyardMapItem::create([
                'map_id' => $fovMap->id, 'type' => 'camera', 'name' => 'CAM-HANGAR-02', 'code' => 'CAM-02',
                'x_percent' => 34, 'y_percent' => 60,
                'fov_angle' => 20, 'fov_spread' => 80, 'fov_range' => 14, 'fov_color' => '#ef4444',
                'ip_address' => '192.0.2.102', 'zabbix_status' => 'offline', 'created_by' => $admin->id,
            ]);
        }
    }
}
