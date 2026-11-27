<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu karyawan hanya boleh punya satu baris absensi per tanggal.
        // Bersihkan duplikat lama dulu (pertahankan catatan paling awal).
        $groups = DB::table('attendances')
            ->select('user_id', 'date', DB::raw('min(id) as keep_id'))
            ->groupBy('user_id', 'date')
            ->get();

        foreach ($groups as $group) {
            DB::table('attendances')
                ->where('user_id', $group->user_id)
                ->where('date', $group->date)
                ->where('id', '!=', $group->keep_id)
                ->delete();
        }

        Schema::table('attendances', function (Blueprint $table) {
            $table->unique(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'date']);
        });
    }
};
