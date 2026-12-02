<?php

namespace App\Enums;

enum TahunAnggaranStatus: string
{
    case Aktif = 'AKTIF';
    case Arsip = 'ARSIP';
    case Rencana = 'RENCANA';
}
