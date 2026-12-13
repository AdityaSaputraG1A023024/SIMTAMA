<?php

namespace App\Http\Controllers\Admin;

use App\Models\PersyaratanBerkas;

class PenjadwalanSemhasController extends PenjadwalanTahapController
{
    protected const TAHAP = PersyaratanBerkas::TAHAP_SEMHAS;

    protected const SLUG = 'semhas';
}
