<?php

namespace App\Infrastructure\Documents;

use App\Models\KeputusanPleno;

/**
 * Builds a Word (.doc, HTML-based) Berita Acara Pleno document with the
 * issued verification QR PNG embedded inline as a base64 data URI.
 */
final class BeritaAcaraDocGenerator
{
    public function generate(
        int $tahunAnggaran,
        ?string $nomorSidang,
        string $qrPngBase64,
        string $verificationCode,
        string $verifyUrl,
    ): string {
        $query = KeputusanPleno::query()
            ->with('pelaksana:id,nama_lengkap,jabatan')
            ->forTahunAnggaran($tahunAnggaran)
            ->orderBy('tanggal_rapat')
            ->orderBy('id');

        if ($nomorSidang !== null && $nomorSidang !== '') {
            $query->nomorSidang($nomorSidang);
        }

        $rows = $query->get();

        $bodyRows = '';
        foreach ($rows as $row) {
            $pelaksana = $row->pelaksana?->nama_lengkap ?? ('Akun #'.$row->pelaksana_id);
            $bodyRows .= '<tr>'
                .'<td>'.e($row->kode_pleno).'</td>'
                .'<td>'.e($row->nomor_sidang).'</td>'
                .'<td>'.e($row->tanggal_rapat?->toDateString() ?? '-').'</td>'
                .'<td>'.e($row->isi_keputusan).'</td>'
                .'<td>'.e($pelaksana).'</td>'
                .'<td>'.e($row->tenggat_waktu?->toDateString() ?? '-').'</td>'
                .'<td>'.e($row->status_tindak_lanjut instanceof \BackedEnum ? $row->status_tindak_lanjut->value : (string) $row->status_tindak_lanjut).'</td>'
                .'</tr>';
        }

        if ($bodyRows === '') {
            $bodyRows = '<tr><td colspan="7">Tidak ada keputusan pleno untuk filter ini.</td></tr>';
        }

        $filterLabel = $nomorSidang !== null && $nomorSidang !== '' ? $nomorSidang : 'Seluruh Tahun Anggaran';

        return '<!DOCTYPE html><html><head><meta charset="utf-8">'
            .'<title>Berita Acara Pleno '.$tahunAnggaran.'</title>'
            .'<style>body{font-family:Calibri,Arial,sans-serif;color:#0f172a}table{border-collapse:collapse;width:100%}th,td{border:1px solid #94a3b8;padding:6px;font-size:11pt;vertical-align:top}th{background:#881337;color:#fff}</style>'
            .'</head><body>'
            .'<h1 style="color:#881337">Berita Acara Pleno Bawaslu Kabupaten Bojonegoro</h1>'
            .'<p>Tahun Anggaran: <strong>'.$tahunAnggaran.'</strong> — Cakupan: '.e($filterLabel).'</p>'
            .'<table><thead><tr><th>Kode Pleno</th><th>Nomor Sidang</th><th>Tanggal Rapat</th><th>Isi Keputusan</th><th>Pelaksana</th><th>Tenggat</th><th>Status</th></tr></thead>'
            .'<tbody>'.$bodyRows.'</tbody></table>'
            .'<div style="margin-top:24px">'
            .'<p><strong>Verifikasi Dokumen</strong></p>'
            .'<img src="data:image/png;base64,'.$qrPngBase64.'" width="140" height="140" alt="Kode QR verifikasi">'
            .'<p>Kode: '.e($verificationCode).'<br>Periksa keaslian di: '.e($verifyUrl).'</p>'
            .'</div>'
            .'</body></html>';
    }
}
