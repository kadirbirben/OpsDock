<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PrinterPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'printer.view' => 'Yazıcıları ve Sayaçları Görüntüleme',
            'printer.manage' => 'Yazıcı ve Model Ekleme/Düzenleme/İade',
            'printer.reading.write' => 'Sayaç Değeri Girme ve Düzeltme',
            'printer.report.export' => 'Sayaç Raporu Görüntüleme ve Excel İndirme',
            'printer.settings' => 'Sayaç Takip Ayarlarını Yönetme',
        ];

        foreach ($permissions as $permName => $label) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        }

        // Rol Eşleştirmeleri
        $rolesWithAll = ['super_admin', 'it_manager'];
        foreach ($rolesWithAll as $rName) {
            $role = Role::firstOrCreate(['name' => $rName, 'guard_name' => 'web']);
            $role->givePermissionTo(array_keys($permissions));
        }

        // BT Uzmanı (Görüntüleme + Sayaç Girişi)
        $itSpecialist = Role::firstOrCreate(['name' => 'it_specialist', 'guard_name' => 'web']);
        $itSpecialist->givePermissionTo(['printer.view', 'printer.reading.write', 'printer.report.export']);

        // Birim / Departman Yöneticisi (Rapor & Export)
        $deptManager = Role::firstOrCreate(['name' => 'department_manager', 'guard_name' => 'web']);
        $deptManager->givePermissionTo(['printer.view', 'printer.report.export']);
    }
}
