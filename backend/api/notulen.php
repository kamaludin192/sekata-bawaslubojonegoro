<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $ta = (int)($_GET['ta'] ?? 2026);
    $stmt = $pdo->prepare("
        SELECT *
        FROM notulen_lembar_pleno
        WHERE tahun_anggaran = ?
        ORDER BY id DESC
    ");
    $stmt->execute([$ta]);
    echo json_encode(['status' => 'ok', 'data' => $stmt->fetchAll()]);
    exit;
}

if ($method === 'POST') {
    $user = requireAuth(['Master', 'Admin']);
    $input = json_decode(file_get_contents('php://input'), true);
    if (!verifyCsrfToken($input['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Token CSRF tidak valid']);
        exit;
    }

    $action = $input['action'] ?? 'create';

    if ($action === 'himpun_lembar') {
        $pdo->prepare("UPDATE notulen_lembar_pleno SET status_lembar = 'TERHIMPUN LEMBAR PLENO', nomor_lembar = ? WHERE id = ? AND status_lembar = 'DICATAT NOTULEN'")
            ->execute([$input['nomor_lembar'] ?? 'Lembar Pleno Terpadu', (int)$input['id']]);
        echo json_encode(['status' => 'ok', 'message' => 'Catatan notulen dihimpun ke Lembar Pleno']);
        exit;
    }

    if ($action === 'masuk_pleno') {
        $notulenId = (int)$input['notulen_id'];
        $stmt = $pdo->prepare("SELECT * FROM notulen_lembar_pleno WHERE id = ?");
        $stmt->execute([$notulenId]);
        $butir = $stmt->fetch();
        if (!$butir) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Catatan notulen tidak ditemukan.']);
            exit;
        }

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE notulen_lembar_pleno SET status_lembar = 'MASUK PLENO' WHERE id = ?")->execute([$notulenId]);
        $ins = $pdo->prepare("
            INSERT INTO keputusan_pleno (kode_pleno, tahun_anggaran, notulen_id, asal_usulan, nomor_sidang, tanggal_rapat, isi_keputusan, pelaksana_id, tenggat_waktu, status_tindak_lanjut)
            VALUES (:kode, :ta, :notulen_id, :asal, :sidang, :tgl, :isi, :pelaksana, :tenggat, 'PROSES')
        ");
        $ins->execute([
            ':kode' => $input['kode_pleno'],
            ':ta' => (int)($butir['tahun_anggaran']),
            ':notulen_id' => $notulenId,
            ':asal' => $butir['pengusul_nama'] . ' (' . $butir['jabatan_pengusul'] . ')',
            ':sidang' => $input['nomor_sidang'] ?? $butir['nomor_lembar'],
            ':tgl' => date('Y-m-d'),
            ':isi' => $input['isi_keputusan'] ?? ($butir['pokok_bahasan'] . ' — ' . $butir['catatan_notulen']),
            ':pelaksana' => (int)$input['pelaksana_id'],
            ':tenggat' => $input['tenggat_waktu']
        ]);
        $pdo->commit();
        echo json_encode(['status' => 'ok', 'message' => 'Butir Lembar Pleno resmi dimasukkan menjadi Keputusan Pleno']);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO notulen_lembar_pleno (tahun_anggaran, kode_butir, nomor_lembar, tanggal_catat, pengusul_nama, jabatan_pengusul, pokok_bahasan, catatan_notulen, status_lembar)
        VALUES (:ta, :kode, :lembar, :tgl, :pengusul, :jabatan, :pokok, :catatan, :status)
    ");
    $stmt->execute([
        ':ta' => (int)($input['tahun_anggaran'] ?? 2026),
        ':kode' => $input['kode_butir'] ?? ('NTL-' . date('YmdHis')),
        ':lembar' => $input['nomor_lembar'] ?? ('Lembar Pleno #' . date('m/Y')),
        ':tgl' => $input['tanggal_catat'] ?? date('Y-m-d'),
        ':pengusul' => $input['pengusul_nama'],
        ':jabatan' => $input['jabatan_pengusul'] ?? 'Pimpinan / Sekretariat',
        ':pokok' => $input['pokok_bahasan'],
        ':catatan' => $input['catatan_notulen'],
        ':status' => $input['status_lembar'] ?? 'TERHIMPUN LEMBAR PLENO'
    ]);

    echo json_encode(['status' => 'ok', 'message' => 'Notulen berhasil mencatat usulan ke dalam Lembar Pleno']);
    exit;
}
