<?php

namespace App\Http\Controllers;

use App\Support\DataSikap;

class KompetensiController extends Controller
{
    public function index()
    {
        return view('kompetensi', [
            'kompetensi' => array_values(DataSikap::kompetensi()),
            'skor' => DataSikap::skorKompetensi(array_keys(DataSikap::hasil())),
            'level' => DataSikap::level(),
        ]);
    }
}
