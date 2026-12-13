<?php

namespace App\Http\Controllers\Admin;

use App\Models\PersyaratanBerkas;

class PenjadwalanEvaluasiPublikasiController extends PenjadwalanTahapController
{
    protected const TAHAP = PersyaratanBerkas::TAHAP_EVALUASI_PUBLIKASI;

    protected const SLUG = 'evaluasi-publikasi';
}
