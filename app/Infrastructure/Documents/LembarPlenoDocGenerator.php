<?php

namespace App\Infrastructure\Documents;

use App\Models\NotulenLembarPleno;

/**
 * Builds a Word (.doc, HTML-based) Lembar Pleno document with the issued
 * verification QR PNG embedded inline as a base64 data URI.
 */
final class LembarPlenoDocGenerator
{
    public function generate(
        int $tahunAnggaran,
        ?string $nomorLembar,
        string $qrPngBase64,
        string $verificationCode,
        string $verifyUrl,
    ): string {
        $query = NotulenLembarPleno::query()
            ->forTahunAnggaran($tahunAnggaran)
            ->orderBy('tanggal_catat')
            ->orderBy('id');

        if ($nomorLembar !== null && $nomorLembar !== '') {
            $query->nomorLembar($nomorLembar);
        }

        $rows = $query->get();

        $bodyRows = '';
        foreach ($rows as $row) {
            $bodyRows .= '<tr>'
                .'<td>'.e($row->kode_butir).'</td>'
                .'<td>'.e($row->nomor_lembar).'</td>'
                .'<td>'.e($row->tanggal_catat?->toDateString() ?? '-').'</td>'
                .'<td>'.e($row->pengusul_nama).' ('.e($row->jabatan_pengusul).')</td>'
                .'<td><strong>'.e($row->pokok_bahasan).'</strong><br>'.e($row->catatan_notulen).'</td>'
                .'<td>'.e($row->status_lembar instanceof \BackedEnum ? $row->status_lembar->value : (string) $row->status_lembar).'</td>'
                .'</tr>';
        }

        if ($bodyRows === '') {
            $bodyRows = '<tr><td colspan="6">Tidak ada butir notulen untuk filter ini.</td></tr>';
        }

        $filterLabel = $nomorLembar !== null && $nomorLembar !== '' ? $nomorLembar : 'Seluruh Tahun Anggaran';

        return $this->document($tahunAnggaran, $filterLabel, $bodyRows, $qrPngBase64, $verificationCode, $verifyUrl);
    }

    private function document(
        int $tahunAnggaran,
        string $filterLabel,
        string $bodyRows,
        string $qrPngBase64,
        string $verificationCode,
        string $verifyUrl,
    ): string {
        return '<!DOCTYPE html><html><head><meta charset="utf-8">'
            .'<title>Lembar Pleno '.$tahunAnggaran.'</title>'
            .'<style>body{font-family:Calibri,Arial,sans-serif;color:#0f172a}table{border-collapse:collapse;width:100%}th,td{border:1px solid #94a3b8;padding:6px;font-size:11pt;vertical-align:top}th{background:#881337;color:#fff}</style>'
            .'</head><body>'
            .'<h1 style="color:#881337">Lembar Pleno Bawaslu Kabupaten Bojonegoro</h1>'
            .'<p>Tahun Anggaran: <strong>'.$tahunAnggaran.'</strong> — Cakupan: '.e($filterLabel).'</p>'
            .'<table><thead><tr><th>Kode Butir</th><th>Nomor Lembar</th><th>Tanggal Catat</th><th>Pengusul</th><th>Pokok Bahasan &amp; Catatan</th><th>Status</th></tr></thead>'
            .'<tbody>'.$bodyRows.'</tbody></table>'
            .$this->qrBlock($qrPngBase64, $verificationCode, $verifyUrl)
            .'</body></html>';
    }

    private function qrBlock(string $qrPngBase64, string $verificationCode, string $verifyUrl): string
    {
        return '<div style="margin-top:24px">'
            .'<p><strong>Verifikasi Dokumen</strong></p>'
            .'<img src="data:image/png;base64,'.$qrPngBase64.'" width="140" height="140" alt="Kode QR verifikasi">'
            .'<p>Kode: '.e($verificationCode).'<br>Periksa keaslian di: '.e($verifyUrl).'</p>'
            .'</div>';
    }
}
