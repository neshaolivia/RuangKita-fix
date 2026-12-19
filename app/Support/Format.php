<?php

namespace App\Support;

use Carbon\Carbon;

class Format
{
    public static function rupiah($angka): string
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }

    public static function tanggal($tanggal): string
    {
        return Carbon::parse($tanggal)->translatedFormat('l, d F Y');
    }
}
