<?php

namespace App\Enums;

enum ProgramStatus: string
{
    case Perencanaan = 'PERENCANAAN';
    case Berjalan = 'BERJALAN';
    case Tercapai = 'TERCAPAI';
    case PerluAtensi = 'PERLU ATENSI';
}
