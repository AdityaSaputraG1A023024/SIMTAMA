<?php

namespace App\Http\Controllers\Admin;

use App\Models\PersyaratanBerkas;

class PenjadwalanSemproController extends PenjadwalanTahapController
{
    protected const TAHAP = PersyaratanBerkas::TAHAP_SEMPRO;

    protected const SLUG = 'sempro';
}
