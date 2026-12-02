<?php

namespace App\Enums;

enum TahapPencairan: string
{
    case BelumDiajukan = 'Belum Diajukan';
    case PengajuanSpj = 'Pengajuan SPJ';
    case VerifikasiBpp = 'Verifikasi BPP';
    case TerbitSpm = 'Terbit SPM';
    case CairSp2d = 'Cair SP2D';
}
