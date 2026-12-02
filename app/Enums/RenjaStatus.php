<?php

namespace App\Enums;

enum RenjaStatus: string
{
    case Berjalan = 'BERJALAN';
    case TerlaksanaDanTerserap = 'TERLAKSANA DAN TERSERAP';
    case TerlaksanaBelumTerserap = 'TERLAKSANA BELUM TERSERAP';
    case BelumTerlaksana = 'BELUM TERLAKSANA';
    case PotensiGeser = 'POTENSI GESER';
}
