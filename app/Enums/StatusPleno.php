<?php

namespace App\Enums;

enum StatusPleno: string
{
    case BelumSelesai = 'BELUM SELESAI';
    case Proses = 'PROSES';
    case Selesai = 'SELESAI';
}
