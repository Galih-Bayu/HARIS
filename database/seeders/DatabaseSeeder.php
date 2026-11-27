<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Buat Roles (firstOrCreate agar seeder aman dijalankan ulang saat deploy)
        $hrdRole = Role::firstOrCreate(['name' => 'HRD', 'guard_name' => 'web']);
        $karyawanRole = Role::firstOrCreate(['name' => 'Karyawan', 'guard_name' => 'web']);

        // 2. Buat User HRD
        $hrd = User::firstOrCreate(
            ['email' => 'hrd@hris.com'],
            [
                'name' => 'Pak HRD',
                'password' => Hash::make('password'),
                'sisa_cuti' => 12,
            ]
        );
        $hrd->assignRole($hrdRole);

        // 3. Buat User Karyawan
        $karyawan = User::firstOrCreate(
            ['email' => 'karyawan@hris.com'],
            [
                'name' => 'Budi Karyawan',
                'password' => Hash::make('password'),
                'sisa_cuti' => 12,
            ]
        );
        $karyawan->assignRole($karyawanRole);
    }
}
