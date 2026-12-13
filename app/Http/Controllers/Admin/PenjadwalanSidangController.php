<?php

namespace App\Http\Controllers\Admin;

use App\Models\PersyaratanBerkas;

class PenjadwalanSidangController extends PenjadwalanTahapController
{
    protected const TAHAP = PersyaratanBerkas::TAHAP_SIDANG;

    protected const SLUG = 'sidang';
}
