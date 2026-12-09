<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;


Artisan::command('sikap:reset-penilaian', function () {
    if (! $this->confirm('Hapus SEMUA hasil dan tugas penilaian?')) {
        return;
    }
    foreach (['assessment_scores', 'assessments', 'development_plans', 'idp_plan', 'rekap_nilai_detail',
        'rekap_laporan', 'detail_skor', 'hasil_penilaian', 'penugasan'] as $t) {
        DB::table($t)->delete();
    }
    DB::table('periode')->update(['status' => 'Closed']);
    DB::table('periods')->update(['aktif' => false]);
    $this->info('Data penilaian dikosongkan.');
});
