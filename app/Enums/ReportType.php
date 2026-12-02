<?php

namespace App\Enums;

enum ReportType: string
{
    case RenjaRekap = 'renja_rekap';
    case LembarPleno = 'lembar_pleno';
    case BeritaAcaraPleno = 'berita_acara_pleno';
    case AnggaranRingkasan = 'anggaran_ringkasan';
}
